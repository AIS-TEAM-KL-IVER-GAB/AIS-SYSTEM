
<?php

class PaymentController extends \BaseController
{
    private \Payment $paymentModel;

    public function __construct()
    {
        $this->paymentModel = new \Payment();
    }

    // Display Payments
    public function index(): void
    {
        $payments = $this->paymentModel->getAll();

        $this->view('payments/index', [
            'title' => 'Payment Management',
            'payments' => $payments
        ]);
    }

    // Add Payment Page
    public function create(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $paymentToken = bin2hex(random_bytes(32));
        $_SESSION['payment_create_token'] = $paymentToken;

        $assessments = $this->paymentModel->getAssessments();

        $this->view('payments/create', [
            'title' => 'Add Payment',
            'assessments' => $assessments,
            'paymentToken' => $paymentToken
        ]);
    }

    // Store Payment
    public function store(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Validate one-time submission token
        $submittedToken = $_POST['payment_token'] ?? '';
        $sessionToken = $_SESSION['payment_create_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $submittedToken === '' ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(409);
            exit(
                'Duplicate or invalid payment submission. ' .
                'Please open the Add Payment page again.'
            );
        }

        $data = $this->getFormData();

        if ($data['assessment_id'] <= 0) {
            echo "Invalid payment: Please select an assessment.";
            return;
        }

        if (
            !is_numeric($data['cash_received']) ||
            (float) $data['cash_received'] <= 0 ||
            (float) $data['cash_received'] > 9999999999.99
        ) {
            echo "Invalid payment: Please enter a valid cash amount.";
            return;
        }

        $remainingBalance = $this->paymentModel->getRemainingBalance(
            $data['assessment_id']
        );

        if ($remainingBalance === null || $remainingBalance <= 0) {
            echo "Invalid payment: No remaining balance found.";
            return;
        }

        // Calculate using cents to avoid floating-point errors
        $balanceCents = (int) round($remainingBalance * 100);
        $cashCents = (int) round((float) $data['cash_received'] * 100);

        $appliedCents = min($cashCents, $balanceCents);
        $changeCents = max(0, $cashCents - $appliedCents);

        $data['amount_paid'] = $appliedCents / 100;
        $data['cash_received'] = $cashCents / 100;
        $data['change_amount'] = $changeCents / 100;

        if (!$this->validate($data)) {
            echo "Invalid payment information. Please check all required fields.";
            return;
        }

        try {
            // Consume token before saving to prevent duplicate submission
            unset($_SESSION['payment_create_token']);

            // Save the session change before database insertion
            session_write_close();

            $saved = $this->paymentModel->create($data);

            if (!$saved) {
                http_response_code(500);
                exit('Unable to save payment. Please try again.');
            }

            // AUDIT LOG: CREATE PAYMENT
            $this->recordPaymentAudit(
                'CREATE',
                'Created payment for Assessment ID: ' .
                $data['assessment_id'] .
                ', Amount Paid: ' .
                number_format((float) $data['amount_paid'], 2) .
                ', Payment Method: ' .
                $data['payment_method']
            );

            // NOTIFICATION: PAYMENT RECEIVED
            $this->notifyStudentPayment(
                (int) $data['assessment_id'],
                (float) $data['amount_paid']
            );

            header('Location: /AIS/payments');
            exit;

        } catch (PDOException $e) {
            http_response_code(500);
            echo '<h3>Unable to Save Payment</h3>';
            echo '<p>Please check the payment reference and database.</p>';
            echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
        }
    }

    // Edit Payment Page
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        $payment = $this->paymentModel->find($id);

        if (!$payment) {
            header('Location: /AIS/payments');
            exit;
        }

        $assessments = $this->paymentModel->getAssessments();

        $this->view('payments/edit', [
            'title' => 'Edit Payment',
            'payment' => $payment,
            'assessments' => $assessments
        ]);
    }

    // Update Payment
    public function update(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        $existingPayment = $this->paymentModel->find($id);

        if ($id <= 0 || !$existingPayment) {
            header('Location: /AIS/payments');
            exit;
        }

        $paymentDateInput = trim($_POST['payment_date'] ?? '');

        $date = DateTime::createFromFormat(
            'Y-m-d\TH:i',
            $paymentDateInput
        );

        if (!$date || $date->format('Y-m-d\TH:i') !== $paymentDateInput) {
            echo "Invalid payment date.";
            return;
        }

        $data = [
            'assessment_id' => (int) ($_POST['assessment_id'] ?? 0),
            'amount_paid' => trim($_POST['amount_paid'] ?? ''),
            'cash_received' => $existingPayment['cash_received'],
            'change_amount' => $existingPayment['change_amount'],
            'payment_reference' => trim(
                $_POST['payment_reference'] ?? ''
            ) ?: $existingPayment['payment_reference'],
            'payment_date' => $date->format('Y-m-d H:i:s'),
            'payment_method' => trim($_POST['payment_method'] ?? '')
        ];

        if (!$this->validate($data)) {
            echo "Invalid payment information.";
            return;
        }

        $remainingBalance = $this->paymentModel->getRemainingBalance(
            $data['assessment_id'],
            $id
        );

        if (
            $remainingBalance === null ||
            (float) $data['amount_paid'] > $remainingBalance
        ) {
            echo "Invalid payment: Amount exceeds the remaining balance.";
            return;
        }

        try {
            $updated = $this->paymentModel->update($id, $data);

            if (!$updated) {
                echo "Unable to update payment.";
                return;
            }

            // AUDIT LOG: UPDATE PAYMENT
            $this->recordPaymentAudit(
                'UPDATE',
                'Updated Payment ID: ' . $id .
                ', Previous Amount: ' .
                number_format((float) $existingPayment['amount_paid'], 2) .
                ', New Amount: ' .
                number_format((float) $data['amount_paid'], 2) .
                ', Assessment ID: ' .
                $data['assessment_id']
            );

            header('Location: /AIS/payments');
            exit;

        } catch (PDOException $e) {
            http_response_code(500);
            echo '<h3>Unable to Update Payment</h3>';
            echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
        }
    }

    // Delete Payment
    public function delete(): void
    {
        $id = (int) ($_POST['payment_id'] ?? 0);

        if ($id > 0) {
            $existingPayment = $this->paymentModel->find($id);

            if ($existingPayment) {
                $deleted = $this->paymentModel->delete($id);

                if ($deleted) {
                    $this->recordPaymentAudit(
                        'DELETE',
                        'Deleted Payment ID: ' . $id .
                        ', Assessment ID: ' .
                        $existingPayment['assessment_id'] .
                        ', Amount Paid: ' .
                        number_format(
                            (float) $existingPayment['amount_paid'],
                            2
                        )
                    );
                }
            }
        }

        header('Location: /AIS/payments');
        exit;
    }

    // Notify student after successful payment
    private function notifyStudentPayment(
        int $assessmentId,
        float $amountPaid
    ): void {
        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT
                    s.user_id,
                    a.total_amount,
                    COALESCE(SUM(p.amount_paid), 0) AS total_paid
                FROM assessments a
                INNER JOIN enrollments e
                    ON a.enrollment_id = e.enrollment_id
                INNER JOIN students s
                    ON e.student_id = s.student_id
                LEFT JOIN payments p
                    ON a.assessment_id = p.assessment_id
                WHERE a.assessment_id = ?
                GROUP BY
                    s.user_id,
                    a.total_amount
                LIMIT 1
            ");

            $stmt->execute([$assessmentId]);

            $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$assessment || (int) $assessment['user_id'] <= 0) {
                return;
            }

            $userId = (int) $assessment['user_id'];
            $totalAmount = (float) $assessment['total_amount'];
            $totalPaid = (float) $assessment['total_paid'];

            $remainingBalance = max(0, $totalAmount - $totalPaid);

            if ($totalPaid >= $totalAmount) {
                $status = 'FULLY PAID';
            } else {
                $status = 'PARTIAL PAYMENT';
            }

            $message =
                'Your payment of PHP ' .
                number_format($amountPaid, 2) .
                ' has been received for Assessment #' .
                $assessmentId .
                '. Payment Status: ' .
                $status .
                '. Total Paid: PHP ' .
                number_format($totalPaid, 2) .
                '. Remaining Balance: PHP ' .
                number_format($remainingBalance, 2) .
                '. Please check your Student Portal.';

            $notification = new \Notification();

            $notification->create(
                $userId,
                'Payment Received',
                $message,
                'payment'
            );

        } catch (\Throwable $e) {
            error_log(
                'Payment notification error: ' .
                $e->getMessage()
            );
        }
    }

    // Record Payment Audit Log
    private function recordPaymentAudit(
        string $action,
        string $description
    ): void {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                (string) $username,
                $action,
                'Payments',
                $description
            );

        } catch (\Throwable $e) {
            error_log(
                'Payment audit logging error: ' .
                $e->getMessage()
            );
        }
    }

    // Get Form Data
    private function getFormData(): array
    {
        return [
            'assessment_id' => (int) ($_POST['assessment_id'] ?? 0),
            'amount_paid' => trim($_POST['amount_paid'] ?? ''),
            'cash_received' => trim($_POST['cash_received'] ?? ''),
            'change_amount' => 0,
            'payment_reference' => trim($_POST['payment_reference'] ?? '') ?: null,
            'payment_method' => trim($_POST['payment_method'] ?? '')
        ];
    }

    // Validate Form Data
    private function validate(array $data): bool
    {
        if ($data['assessment_id'] <= 0) {
            return false;
        }

        if (
            !is_numeric($data['amount_paid']) ||
            (float) $data['amount_paid'] <= 0 ||
            (float) $data['amount_paid'] > 9999999999.99
        ) {
            return false;
        }

        if (
            !is_numeric($data['cash_received']) ||
            (float) $data['cash_received'] <= 0 ||
            (float) $data['cash_received'] > 9999999999.99
        ) {
            return false;
        }

        if ($data['payment_method'] === '') {
            return false;
        }

        return true;
    }
}
