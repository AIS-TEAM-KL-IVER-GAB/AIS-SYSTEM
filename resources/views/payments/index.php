
<?php $payments = $payments ?? []; ?>

<div class="container">

    <h2>Payment Management</h2>

    <p>Manage student payments and monitor payment records.</p>

    <p>
        <a href="/AIS/payments/create">Create New Payment</a>
    </p>

    <table border="1" cellpadding="8" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>#</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Receipt Number</th>
                <th>Assessment ID</th>
                <th>Total Assessment</th>
                <th>Amount Applied</th>
                <th>Cash Received</th>
                <th>Change / Sukli</th>
                <th>Total Paid</th>
                <th>Remaining Balance</th>
                <th>Payment Status</th>
                <th>Payment Date</th>
                <th>Payment Method</th>
                <th>Reference</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($payments)): ?>

                <tr>
                    <td colspan="17" align="center">
                        No payment records found.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($payments as $index => $payment): ?>

                    <tr>

                        <td>
                            <?= $index + 1 ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['student_number'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                ($payment['first_name'] ?? '') . ' ' .
                                ($payment['last_name'] ?? '')
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['section_code'] ?? '') ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($payment['receipt_number'] ?? 'Not Available') ?>
                            </strong>
                        </td>

                        <td>
                            <?= (int) ($payment['assessment_id'] ?? 0) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['total_amount'] ?? 0), 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['amount_paid'] ?? 0), 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['cash_received'] ?? 0), 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['change_amount'] ?? 0), 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['total_paid'] ?? 0), 2) ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) ($payment['remaining_balance'] ?? 0), 2) ?>
                        </td>

                        <td>
                            <?php if (($payment['payment_status'] ?? '') === 'PAID'): ?>

                                <strong style="color: green;">
                                    PAID
                                </strong>

                            <?php elseif (($payment['payment_status'] ?? '') === 'PARTIAL'): ?>

                                <strong style="color: orange;">
                                    PARTIAL
                                </strong>

                            <?php else: ?>

                                <strong style="color: red;">
                                    UNPAID
                                </strong>

                            <?php endif; ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['payment_date'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['payment_method'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($payment['payment_reference'] ?? '') ?>
                        </td>

                        <td>

                            <a
                                href="/AIS/payments/receipt?id=<?= (int) $payment['payment_id'] ?>"
                                target="_blank"
                            >
                                Print Receipt
                            </a>

                            <br><br>

                            <a href="/AIS/payments/edit?id=<?= (int) $payment['payment_id'] ?>">
                                Edit
                            </a>

                            <br><br>

                            <form
                                action="/AIS/payments/delete"
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this payment?');"
                            >

                                <input
                                    type="hidden"
                                    name="payment_id"
                                    value="<?= (int) $payment['payment_id'] ?>"
                                >

                                <button type="submit">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

</div>
