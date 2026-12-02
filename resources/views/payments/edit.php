
<?php
$payment = $payment ?? [];
$assessments = $assessments ?? [];
?>

<div class="container">

    <h2>Edit Payment</h2>

    <form
        action="/AIS/payments/update?id=<?= (int) ($payment['payment_id'] ?? 0) ?>"
        method="POST"
    >

        <div>
            <label for="assessment_id">Student Assessment:</label>

            <select name="assessment_id" id="assessment_id" required>
                <option value="">Select Assessment</option>

                <?php foreach ($assessments as $assessment): ?>
                    <option
                        value="<?= (int) $assessment['assessment_id'] ?>"
                        <?= (int) ($payment['assessment_id'] ?? 0) === (int) $assessment['assessment_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $assessment['student_number'] . ' - ' .
                            $assessment['first_name'] . ' ' .
                            $assessment['last_name'] . ' - ' .
                            $assessment['section_code'] . ' - ₱' .
                            number_format((float) $assessment['total_amount'], 2)
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <div>
            <label for="amount_paid">Amount Paid:</label>

            <input
                type="number"
                name="amount_paid"
                id="amount_paid"
                min="0.01"
                max="9999999999.99"
                step="0.01"
                value="<?= htmlspecialchars((string) ($payment['amount_paid'] ?? '')) ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="payment_reference">Payment Reference:</label>

            <input
                type="text"
                name="payment_reference"
                id="payment_reference"
                maxlength="100"
                value="<?= htmlspecialchars($payment['payment_reference'] ?? '') ?>"
                placeholder="Optional"
            >
        </div>

        <br>

        <div>
            <label for="payment_date">Payment Date:</label>

            <input
                type="datetime-local"
                name="payment_date"
                id="payment_date"
                value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($payment['payment_date'] ?? 'now'))) ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="payment_method">Payment Method:</label>

            <select name="payment_method" id="payment_method" required>
                <option value="">Select Payment Method</option>

                <?php
                $methods = [
                    'Cash',
                    'Bank Transfer',
                    'GCash',
                    'Maya',
                    'Credit Card',
                    'Debit Card'
                ];
                ?>

                <?php foreach ($methods as $method): ?>
                    <option
                        value="<?= htmlspecialchars($method) ?>"
                        <?= ($payment['payment_method'] ?? '') === $method ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($method) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <button type="submit">Update Payment</button>

        <a href="/AIS/payments">Cancel</a>

    </form>

</div>
