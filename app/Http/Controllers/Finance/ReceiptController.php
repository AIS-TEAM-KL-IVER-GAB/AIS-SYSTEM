
<?php


use Dompdf\Dompdf;
use Dompdf\Options;

class ReceiptController extends \BaseController
{
    private \Payment $paymentModel;

    public function __construct()
    {
        $this->paymentModel = new \Payment();
    }

    public function generate(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid payment ID.');
        }

        $payment = $this->paymentModel->find($id);

        if (!$payment) {
            http_response_code(404);
            exit('Payment record not found.');
        }

        // Load student and assessment information
        $db = \Database::connect();

        $stmt = $db->prepare("
            SELECT
                p.payment_id,
                p.receipt_number,
                p.amount_paid,
                p.cash_received,
                p.change_amount,
                p.payment_reference,
                p.payment_date,
                p.payment_method,

                a.assessment_id,
                a.total_amount,

                s.student_number,
                s.first_name,
                s.last_name,

                sec.section_code

            FROM payments p

            INNER JOIN assessments a
                ON p.assessment_id = a.assessment_id

            INNER JOIN enrollments e
                ON a.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            WHERE p.payment_id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$receipt) {
            http_response_code(404);
            exit('Receipt information not found.');
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);

        $escape = static function ($value): string {
            return htmlspecialchars(
                (string) ($value ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );
        };

        $money = static function ($value): string {
            return 'PHP ' . number_format((float) $value, 2);
        };

        $studentName = trim(
            $receipt['first_name'] . ' ' . $receipt['last_name']
        );

        $paymentDate = date(
            'F d, Y h:i A',
            strtotime($receipt['payment_date'])
        );

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">

            <style>
                body {
                    font-family: DejaVu Sans, sans-serif;
                    font-size: 12px;
                    color: #222;
                }

                .receipt {
                    width: 100%;
                    border: 1px solid #333;
                    padding: 25px;
                }

                .header {
                    text-align: center;
                    border-bottom: 2px solid #333;
                    padding-bottom: 12px;
                    margin-bottom: 20px;
                }

                .header h1 {
                    margin: 0;
                    font-size: 20px;
                }

                .header p {
                    margin: 5px 0;
                }

                .receipt-title {
                    text-align: center;
                    font-size: 17px;
                    font-weight: bold;
                    margin: 20px 0;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                }

                td {
                    padding: 8px;
                    border-bottom: 1px solid #ddd;
                }

                .label {
                    font-weight: bold;
                    width: 40%;
                }

                .total {
                    font-size: 14px;
                    font-weight: bold;
                }

                .footer {
                    text-align: center;
                    margin-top: 35px;
                }
            </style>
        </head>

        <body>

        <div class="receipt">

            <div class="header">
                <h1>ACADEMIC INFORMATION SYSTEM</h1>
                <p>AIS Management Portal</p>
                <p>OFFICIAL PAYMENT RECEIPT</p>
            </div>

            <div class="receipt-title">
                OFFICIAL RECEIPT
            </div>

            <table>
                <tr>
                    <td class="label">Receipt Number</td>
                    <td>' . $escape($receipt['receipt_number']) . '</td>
                </tr>

                <tr>
                    <td class="label">Payment Date</td>
                    <td>' . $escape($paymentDate) . '</td>
                </tr>

                <tr>
                    <td class="label">Student Number</td>
                    <td>' . $escape($receipt['student_number']) . '</td>
                </tr>

                <tr>
                    <td class="label">Student Name</td>
                    <td>' . $escape($studentName) . '</td>
                </tr>

                <tr>
                    <td class="label">Section</td>
                    <td>' . $escape($receipt['section_code']) . '</td>
                </tr>

                <tr>
                    <td class="label">Assessment ID</td>
                    <td>' . $escape($receipt['assessment_id']) . '</td>
                </tr>

                <tr>
                    <td class="label">Total Assessment</td>
                    <td>' . $money($receipt['total_amount']) . '</td>
                </tr>

                <tr>
                    <td class="label">Amount Applied</td>
                    <td>' . $money($receipt['amount_paid']) . '</td>
                </tr>

                <tr>
                    <td class="label">Cash Received</td>
                    <td>' . $money($receipt['cash_received']) . '</td>
                </tr>

                <tr>
                    <td class="label">Change / Sukli</td>
                    <td>' . $money($receipt['change_amount']) . '</td>
                </tr>

                <tr>
                    <td class="label">Payment Method</td>
                    <td>' . $escape($receipt['payment_method']) . '</td>
                </tr>

                <tr>
                    <td class="label">Reference Number</td>
                    <td>' . $escape($receipt['payment_reference'] ?: 'N/A') . '</td>
                </tr>
            </table>

            <div class="footer">
                <p>Thank you for your payment!</p>
                <p>This is a computer-generated receipt.</p>
            </div>

        </div>

        </body>
        </html>
        ';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'Official-Receipt-' .
            preg_replace('/[^A-Za-z0-9_-]/', '', $receipt['receipt_number']) .
            '.pdf';

// Remove any previous output that could corrupt the PDF.
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Display PDF directly in the browser.
$dompdf->stream($filename, [
    'Attachment' => false
]);

exit;
    }
}
