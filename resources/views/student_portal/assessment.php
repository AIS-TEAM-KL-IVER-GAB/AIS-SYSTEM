
<?php
$assessments = $assessments ?? [];

function assessmentEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="container" style="padding: 20px;">

    <h2>My Assessment</h2>

    <p>View your assessed school fees, payments, and remaining balance.</p>

    <?php if (empty($assessments)): ?>

        <div style="padding:20px; border:1px solid #ddd; border-radius:8px;">
            <h3>No Assessment Available</h3>
            <p>Your assessment of fees will appear here once it has been created.</p>
        </div>

    <?php else: ?>

        <?php foreach ($assessments as $assessment): ?>

            <?php
                $totalAmount = (float) $assessment['total_amount'];
                $totalPaid = (float) $assessment['total_paid'];
                $remainingBalance = (float) $assessment['remaining_balance'];

                if ($remainingBalance <= 0) {
                    $paymentStatus = 'PAID';
                } elseif ($totalPaid > 0) {
                    $paymentStatus = 'PARTIAL';
                } else {
                    $paymentStatus = 'UNPAID';
                }
            ?>

            <div style="
                border:1px solid #ddd;
                border-radius:10px;
                padding:20px;
                margin-bottom:25px;
            ">

                <h3>
                    <?= assessmentEscape($assessment['school_year']) ?>
                    -
                    <?= assessmentEscape($assessment['semester_name']) ?>
                </h3>

                <p>
                    <strong>Section:</strong>
                    <?= assessmentEscape($assessment['section_code']) ?>
                </p>

                <p>
                    <strong>Assessment Date:</strong>
                    <?= assessmentEscape($assessment['assessment_date']) ?>
                </p>

                <hr>

                <table style="width:100%; border-collapse:collapse;">

                    <tr>
                        <td style="padding:10px;">
                            Total Assessment
                        </td>
                        <td style="padding:10px; text-align:right;">
                            <strong>
                                ₱<?= number_format($totalAmount, 2) ?>
                            </strong>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:10px;">
                            Total Paid
                        </td>
                        <td style="padding:10px; text-align:right;">
                            <strong>
                                ₱<?= number_format($totalPaid, 2) ?>
                            </strong>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:10px;">
                            Remaining Balance
                        </td>
                        <td style="padding:10px; text-align:right;">
                            <strong>
                                ₱<?= number_format($remainingBalance, 2) ?>
                            </strong>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:10px;">
                            Payment Status
                        </td>
                        <td style="padding:10px; text-align:right;">
                            <strong>
                                <?= assessmentEscape($paymentStatus) ?>
                            </strong>
                        </td>
                    </tr>

                </table>

                <?php if (!empty($assessment['remarks'])): ?>

                    <hr>

                    <p>
                        <strong>Remarks:</strong>
                        <?= nl2br(assessmentEscape($assessment['remarks'])) ?>
                    </p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
