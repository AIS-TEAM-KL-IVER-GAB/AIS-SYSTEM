
<?php
$assessments = $assessments ?? [];
$paymentToken = $paymentToken ?? '';
?>

<div class="container">

    <h2>Add Payment</h2>

    <form action="/AIS/payments/store" method="POST" id="paymentForm">

        <input
            type="hidden"
            name="payment_token"
            value="<?= htmlspecialchars($paymentToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <div>
            <label for="assessment_id">Student Assessment:</label>

            <select name="assessment_id" id="assessment_id" required>
                <option value="">Select Assessment</option>

                <?php foreach ($assessments as $assessment): ?>
                    <option
                        value="<?= (int) $assessment['assessment_id'] ?>"
                        data-balance="<?= htmlspecialchars((string) $assessment['remaining_balance']) ?>"
                        <?= (float) $assessment['remaining_balance'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $assessment['student_number'] . ' - ' .
                            $assessment['first_name'] . ' ' .
                            $assessment['last_name'] . ' - ' .
                            $assessment['section_code'] .
                            ' - Balance: ₱' .
                            number_format((float) $assessment['remaining_balance'], 2)
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <div>
            <label>Remaining Balance:</label>
            <input type="text" id="remaining_balance" value="₱0.00" readonly>
        </div>

        <br>

        <div>
            <label for="cash_received">Cash Received:</label>
            <input
                type="text"
                name="cash_received"
                id="cash_received"
                inputmode="decimal"
                placeholder="0.00"
                autocomplete="off"
                required
            >
        </div>

        <br>

        <div>
            <label>Amount Applied:</label>
            <input type="text" id="amount_applied_display" value="₱0.00" readonly>

            <input
                type="hidden"
                name="amount_paid"
                id="amount_paid"
                value=""
            >
        </div>

        <br>

        <div>
            <label>Change / Sukli:</label>
            <input type="text" id="change_display" value="₱0.00" readonly>
        </div>

        <br>

        <div>
            <label for="payment_method">Payment Method:</label>

            <select name="payment_method" id="payment_method" required>
                <option value="">Select Payment Method</option>
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="GCash">GCash</option>
                <option value="Maya">Maya</option>
                <option value="Credit Card">Credit Card</option>
                <option value="Debit Card">Debit Card</option>
            </select>
        </div>

        <br>

        <button type="submit">Save Payment</button>

        <a href="/AIS/payments">Cancel</a>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const assessmentSelect = document.getElementById('assessment_id');
    const cashReceived = document.getElementById('cash_received');

    const remainingDisplay = document.getElementById('remaining_balance');
    const appliedDisplay = document.getElementById('amount_applied_display');
    const changeDisplay = document.getElementById('change_display');

    const amountPaidInput = document.getElementById('amount_paid');
    const paymentForm = document.getElementById('paymentForm');

    let remainingBalance = 0;

    function formatMoney(amount) {
        return '₱' + amount.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function getCashValue() {
        const cleanedValue = cashReceived.value.replace(/,/g, '');
        return parseFloat(cleanedValue) || 0;
    }

    function formatCashInput() {
        let value = cashReceived.value.replace(/,/g, '');

        // Numbers and one decimal point only
        value = value.replace(/[^\d.]/g, '');

        const parts = value.split('.');
        let wholeNumber = parts[0];
        const decimalNumber = parts.length > 1
            ? parts.slice(1).join('').slice(0, 2)
            : '';

        wholeNumber = wholeNumber.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        cashReceived.value = parts.length > 1
            ? wholeNumber + '.' + decimalNumber
            : wholeNumber;

        calculatePayment();
    }

    function calculatePayment() {

        const cash = Math.round(getCashValue() * 100) / 100;

        const balanceCents = Math.round(remainingBalance * 100);
        const cashCents = Math.round(cash * 100);

        const appliedCents = Math.min(cashCents, balanceCents);
        const changeCents = Math.max(cashCents - balanceCents, 0);

        const applied = appliedCents / 100;
        const change = changeCents / 100;

        appliedDisplay.value = formatMoney(applied);
        changeDisplay.value = formatMoney(change);

        amountPaidInput.value = applied > 0
            ? applied.toFixed(2)
            : '';
    }

    assessmentSelect.addEventListener('change', function () {

        const selectedOption = this.options[this.selectedIndex];

        remainingBalance = parseFloat(
            selectedOption.dataset.balance || 0
        );

        remainingDisplay.value = formatMoney(remainingBalance);

        calculatePayment();
    });

    cashReceived.addEventListener('input', formatCashInput);

    paymentForm.addEventListener('submit', function (event) {

        const cash = getCashValue();

        if (remainingBalance <= 0 || cash <= 0) {
            event.preventDefault();
            alert('Please select an assessment and enter a valid cash amount.');
            return;
        }

        if (!amountPaidInput.value) {
            event.preventDefault();
            alert('Invalid payment amount.');
            return;
        }

        // Remove commas before submitting to PHP
        cashReceived.value = cash.toFixed(2);
    });

});
</script>
