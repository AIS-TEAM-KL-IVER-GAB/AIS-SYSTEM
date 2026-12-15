
<?php

class AssessmentController extends \BaseController
{
    private \Assessment $assessment;

    public function __construct()
    {
        $this->assessment = new \Assessment();
    }

    // Display all assessments
    public function index(): void
    {
        \AuthMiddleware::handle();

        $assessments = $this->assessment->getAll();

        $this->view('assessments/index', [
            'title' => 'Assessment of Fees',
            'assessments' => $assessments
        ]);
    }

    // Show create assessment form
    public function create(): void
    {
        \AuthMiddleware::handle();

        $enrollments = $this->assessment->getEnrollments();

        $this->view('assessments/create', [
            'title' => 'Create Assessment',
            'enrollments' => $enrollments
        ]);
    }

    // Save assessment
    public function store(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
            return;
        }

        $created = $this->assessment->create($data);

        if ($created) {
            $this->recordAssessmentAudit(
                'CREATE',
                'Created assessment for Enrollment ID: ' .
                $data['enrollment_id'] .
                ', Total Amount: ' .
                number_format((float) $data['total_amount'], 2) .
                ', Assessment Date: ' .
                $data['assessment_date']
            );
        }

        header('Location: /AIS/assessments');
        exit;
    }

    // Show edit assessment form
    public function edit(): void
    {
        \AuthMiddleware::handle();

        $id = (int) ($_GET['id'] ?? 0);

        $assessment = $this->assessment->find($id);

        if (!$assessment) {
            http_response_code(404);
            echo "Assessment record not found.";
            return;
        }

        $enrollments = $this->assessment->getEnrollments();

        $this->view('assessments/edit', [
            'title' => 'Edit Assessment',
            'assessment' => $assessment,
            'enrollments' => $enrollments
        ]);
    }

    // Update assessment
    public function update(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        $existingAssessment = $this->assessment->find($id);

        if (!$existingAssessment) {
            http_response_code(404);
            echo "Assessment record not found.";
            return;
        }

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
            return;
        }

        $updated = $this->assessment->update($id, $data);

        if ($updated) {
            $this->recordAssessmentAudit(
                'UPDATE',
                'Updated Assessment ID: ' . $id .
                ', Previous Amount: ' .
                number_format((float) ($existingAssessment['total_amount'] ?? 0), 2) .
                ', New Amount: ' .
                number_format((float) $data['total_amount'], 2) .
                ', Enrollment ID: ' .
                $data['enrollment_id']
            );
        }

        header('Location: /AIS/assessments');
        exit;
    }

    // Delete assessment
    public function delete(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $existingAssessment = $this->assessment->find($id);

            if ($existingAssessment) {
                $deleted = $this->assessment->delete($id);

                if ($deleted) {
                    $this->recordAssessmentAudit(
                        'DELETE',
                        'Deleted Assessment ID: ' . $id .
                        ', Enrollment ID: ' .
                        ($existingAssessment['enrollment_id'] ?? 'N/A') .
                        ', Total Amount: ' .
                        number_format((float) ($existingAssessment['total_amount'] ?? 0), 2)
                    );
                }
            }
        }

        header('Location: /AIS/assessments');
        exit;
    }

    // Record assessment activity
    private function recordAssessmentAudit(
        string $action,
        string $description
    ): void {
        try {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'Assessments',
                $description
            );
        } catch (\Throwable $auditError) {
            error_log(
                'Assessment audit error: ' .
                $auditError->getMessage()
            );
        }
    }

    // Get submitted form data
    private function getFormData(): array
    {
        return [
            'enrollment_id' => (int) ($_POST['enrollment_id'] ?? 0),
            'total_amount' => trim($_POST['total_amount'] ?? ''),
            'assessment_date' => trim($_POST['assessment_date'] ?? ''),
            'remarks' => trim($_POST['remarks'] ?? '')
        ];
    }

    // Validate assessment data
    private function validate(array $data): ?string
    {
        if ($data['enrollment_id'] <= 0) {
            return "Please select an enrollment.";
        }

        if (
            $data['total_amount'] === '' ||
            !is_numeric($data['total_amount']) ||
            (float) $data['total_amount'] <= 0
        ) {
            return "Assessment amount must be greater than zero.";
        }

        if ((float) $data['total_amount'] > 9999999999.99) {
            return "Assessment amount is too large.";
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $data['assessment_date']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $data['assessment_date']
        ) {
            return "Please enter a valid assessment date.";
        }

        return null;
    }
}
