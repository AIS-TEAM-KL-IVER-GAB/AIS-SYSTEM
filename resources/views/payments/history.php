
<?php
$payments = $payments ?? [];
?>

<div class="container">

    <h2>Payment History</h2>

    <p>List of all recorded student payments.</p>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>Receipt Number</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Amount Paid</th>
                <th>Payment Method</th>
                <th>Payment Date</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($payments)): ?>

                <tr>
                    <td colspan="8">No payment history found.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($payments as $payment): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($payment['receipt_number'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['student_number'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['student_name'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['section_code'] ?? '') ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) $payment['amount_paid'], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['payment_method'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['payment_date'] ?? '') ?>
                        </td>

                        <td>
                            <a href="/AIS/payments/receipt?id=<?= (int) $payment['payment_id'] ?>"
                               target="_blank">
                                Print Receipt
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

    <br>

    <a href="/AIS/payments">Back to Payment Management</a>

</div>
