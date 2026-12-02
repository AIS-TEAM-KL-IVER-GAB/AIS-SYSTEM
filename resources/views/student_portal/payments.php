
<?php
$payments = $payments ?? [];

function studentPaymentEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="container" style="padding:20px;">

    <h2>My Payments</h2>

    <p>View your payment history, receipt numbers, and payment details.</p>

    <?php if (empty($payments)): ?>

        <div style="border:1px solid #ddd; border-radius:8px; padding:20px;">
            <h3>No Payment Records</h3>
            <p>Your payment records will appear here once a payment has been recorded.</p>
        </div>

    <?php else: ?>

        <div style="overflow-x:auto;">

            <table style="width:100%; border-collapse:collapse;">

                <thead>
                    <tr style="background:#f3f4f6;">
                        <th style="padding:12px; border:1px solid #ddd;">Receipt Number</th>
                        <th style="padding:12px; border:1px solid #ddd;">School Year</th>
                        <th style="padding:12px; border:1px solid #ddd;">Semester</th>
                        <th style="padding:12px; border:1px solid #ddd;">Payment Date</th>
                        <th style="padding:12px; border:1px solid #ddd;">Payment Method</th>
                        <th style="padding:12px; border:1px solid #ddd;">Reference</th>
                        <th style="padding:12px; border:1px solid #ddd;">Amount Paid</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($payments as $payment): ?>

                        <tr>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['receipt_number']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['school_year']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['semester_name']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['payment_date']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['payment_method']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd;">
                                <?= studentPaymentEscape($payment['payment_reference']) ?>
                            </td>

                            <td style="padding:10px; border:1px solid #ddd; text-align:right;">
                                <strong>
                                    ₱<?= number_format((float) $payment['amount_paid'], 2) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <br>

        <h3>Payment Summary</h3>

        <?php
            $totalPayments = array_sum(
                array_map(
                    fn($payment) => (float) $payment['amount_paid'],
                    $payments
                )
            );
        ?>

        <div style="padding:20px; border:1px solid #ddd; border-radius:8px;">

            <p>
                <strong>Total Recorded Payments:</strong>
                ₱<?= number_format($totalPayments, 2) ?>
            </p>

            <p>
                <strong>Number of Transactions:</strong>
                <?= count($payments) ?>
            </p>

        </div>

    <?php endif; ?>

</div>
