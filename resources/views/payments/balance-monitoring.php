
<?php
$assessments = $assessments ?? [];

$totalAssessment = 0;
$totalPaid = 0;
$totalBalance = 0;

foreach ($assessments as $assessment) {
    $totalAssessment += (float) $assessment['total_amount'];
    $totalPaid += (float) $assessment['total_paid'];
    $totalBalance += (float) $assessment['remaining_balance'];
}
?>

<div class="container">

    <h2>Balance Monitoring</h2>

    <div>
        <h3>Total Assessment</h3>
        <p>₱<?= number_format($totalAssessment, 2) ?></p>
    </div>

    <div>
        <h3>Total Paid</h3>
        <p>₱<?= number_format($totalPaid, 2) ?></p>
    </div>

    <div>
        <h3>Total Outstanding Balance</h3>
        <p>₱<?= number_format($totalBalance, 2) ?></p>
    </div>

    <hr>

    <h3>Student Balance Records</h3>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Total Assessment</th>
                <th>Total Paid</th>
                <th>Remaining Balance</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($assessments)): ?>

                <tr>
                    <td colspan="7">No balance records found.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($assessments as $assessment): ?>

                    <?php
                    $balance = (float) $assessment['remaining_balance'];
                    $paid = (float) $assessment['total_paid'];

                    if ($balance <= 0) {
                        $status = 'PAID';
                    } elseif ($paid > 0) {
                        $status = 'PARTIAL';
                    } else {
                        $status = 'UNPAID';
                    }
                    ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($assessment['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $assessment['first_name'] . ' ' .
                                $assessment['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($assessment['section_code']) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) $assessment['total_amount'], 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format($paid, 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format($balance, 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($status) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

    <br>

    <a href="/AIS/payments">Back to Payment Management</a>

</div>
