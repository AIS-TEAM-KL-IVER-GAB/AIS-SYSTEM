<?php
/**
 * @var array<int, array<string, mixed>>|null $assessments
 * @var string|null $paymentToken
 */

$assessments = isset($assessments) && is_array($assessments) ? $assessments : [];
$paymentToken = isset($paymentToken) ? (string) $paymentToken : '';

function paymentCreateEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Extract unique sections for quick filtering
$uniqueSections = [];
foreach ($assessments as $item) {
    $sec = trim((string) ($item['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }
}
ksort($uniqueSections);

$methods = [
    'Cash',
    'Bank Transfer',
    'GCash',
    'Maya',
    'Credit Card',
    'Debit Card',
];

?>

<style>
    .pc-wrapper {
        --pc-surface: #ffffff;
        --pc-border: #e2e8f0;
        --pc-text: #0f172a;
        --pc-muted: #64748b;
        --pc-primary: #2563eb;
        --pc-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--pc-text);
        font-family: inherit;
    }

    /* Header Card */
    .pc-header-card {
        background: var(--pc-surface);
        border: 1px solid var(--pc-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .pc-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .pc-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--pc-text);
    }

    .pc-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--pc-muted);
    }

    /* Main Form Card */
    .pc-card {
        background: var(--pc-surface);
        border: 1px solid var(--pc-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .pc-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Filter & Search Panel */
    .pc-filter-panel {
        background: #f8fafc;
        border: 1px solid var(--pc-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .pc-filter-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 10px;
    }

    .pc-search-box {
        position: relative;
    }

    .pc-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .pc-input,
    .pc-select {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--pc-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pc-search-input {
        padding-left: 33px;
    }

    .pc-input:focus,
    .pc-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .pc-filter-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        font-size: 12px;
        color: var(--pc-muted);
    }

    .pc-reset-link {
        background: none;
        border: 0;
        padding: 0;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: none;
    }

    .pc-reset-link:hover {
        text-decoration: underline;
    }

    /* Form Groups */
    .pc-group {
        margin-bottom: 20px;
    }

    .pc-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .pc-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--pc-muted);
    }

    /* Selected Assessment Preview Pill */
    .pc-selected-preview {
        display: none;
        margin-top: 10px;
        padding: 10px 14px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        font-size: 13px;
        color: #166534;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pc-selected-preview.is-visible {
        display: flex;
    }

    /* POS Live Metrics Strip */
    .pc-pos-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        background: #f8fafc;
        border: 1px solid var(--pc-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 20px;
    }

    .pc-pos-box {
        background: #ffffff;
        border: 1px solid var(--pc-border);
        border-radius: 8px;
        padding: 12px 14px;
    }

    .pc-pos-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--pc-muted);
        margin-bottom: 4px;
    }

    .pc-pos-readonly {
        width: 100%;
        border: 0;
        background: transparent;
        padding: 0;
        font-size: 19px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: #0f172a;
        outline: none;
        font-family: inherit;
    }

    .pc-pos-readonly.is-balance {
        color: #b91c1c;
    }

    .pc-pos-readonly.is-applied {
        color: #15803d;
    }

    .pc-pos-readonly.is-change {
        color: #1d4ed8;
    }

    /* 2-Column Payment Inputs */
    .pc-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    /* Currency Input Wrapper + Exact Button */
    .pc-currency-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .pc-currency-symbol {
        position: absolute;
        left: 13px;
        font-size: 15px;
        font-weight: 700;
        color: #475569;
        pointer-events: none;
    }

    .pc-cash-input {
        padding-left: 30px;
        padding-right: 104px;
        font-size: 17px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .pc-exact-btn {
        position: absolute;
        right: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        padding: 5px 9px;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .pc-exact-btn:hover:not(:disabled) {
        background: #dbeafe;
        border-color: #93c5fd;
    }

    .pc-exact-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    /* Empty Warning */
    .pc-empty-warning {
        margin-top: 8px;
        padding: 10px 12px;
        background: #fefce8;
        border: 1px solid #fef08a;
        border-radius: 8px;
        font-size: 13px;
        color: #854d0e;
    }

    /* Buttons */
    .pc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .pc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .pc-btn-primary {
        background: var(--pc-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .pc-btn-primary:hover {
        background: var(--pc-primary-hover);
    }

    .pc-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .pc-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .pc-filter-grid,
        .pc-pos-grid,
        .pc-two-col {
            grid-template-columns: 1fr;
        }
        .pc-wrapper {
            padding: 0 12px 20px;
        }
        .pc-card {
            padding: 18px;
        }
    }
</style>

<div class="pc-wrapper">

    <!-- Header -->
    <div class="pc-header-card">
        <div>
            <div class="pc-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="pc-title">Add Payment</h2>
            <p class="pc-subtitle">Select a student assessment, enter cash received, and generate an official receipt.</p>
        </div>

        <a href="/AIS/payments" class="pc-btn pc-btn-outline">
            &larr; Back to Payment List
        </a>
    </div>

    <!-- Main Form Card -->
    <div class="pc-card">
        <form action="/AIS/payments/store" method="POST" id="paymentForm">

            <input
                type="hidden"
                name="payment_token"
                value="<?= paymentCreateEscape($paymentToken) ?>"
            >

            <!-- Step 1: Locate & Select Assessment -->
            <div class="pc-section-title">1. Select Student Assessment</div>

            <?php if (!empty($assessments)): ?>
                <div class="pc-filter-panel">
                    <div class="pc-filter-grid">
                        <div class="pc-search-box">
                            <span class="pc-search-icon">&#128269;</span>
                            <input
                                type="text"
                                id="pcStudentSearch"
                                class="pc-input pc-search-input"
                                placeholder="Search student name, ID, section, or assessment #..."
                                autocomplete="off"
                            >
                        </div>

                        <div>
                            <select id="pcSectionFilter" class="pc-select" aria-label="Filter by Section">
                                <option value="">All Sections</option>
                                <?php foreach ($uniqueSections as $sec): ?>
                                    <option value="<?= paymentCreateEscape($sec) ?>">
                                        <?= paymentCreateEscape($sec) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="pc-filter-meta">
                        <span id="pcMatchCounter">
                            Showing <?= count($assessments) ?> assessment record(s)
                        </span>
                        <button type="button" id="pcResetFilters" class="pc-reset-link">
                            Reset Filters
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="pc-group">
                <label class="pc-label" for="assessment_id">
                    <span>Student Assessment <span style="color:#dc2626;">*</span></span>
                    <span class="pc-label-hint">Required</span>
                </label>

                <select name="assessment_id" id="assessment_id" class="pc-select" required>
                    <option value="">-- Select Assessment --</option>

                    <?php foreach ($assessments as $assessment): ?>
                        <?php
                        $assessmentId = (int) ($assessment['assessment_id'] ?? 0);
                        $studentNumber = trim((string) ($assessment['student_number'] ?? ''));
                        $studentName = trim(
                            ($assessment['first_name'] ?? '') . ' ' .
                            ($assessment['last_name'] ?? '')
                        );
                        $sectionCode = trim((string) ($assessment['section_code'] ?? ''));
                        $balance = (float) ($assessment['remaining_balance'] ?? 0);
                        $isFullyPaid = $balance <= 0;

                        $searchBlob = strtolower(
                            $assessmentId . ' ' .
                            $studentNumber . ' ' .
                            $studentName . ' ' .
                            $sectionCode
                        );
                        ?>

                        <option
                            value="<?= $assessmentId ?>"
                            data-balance="<?= paymentCreateEscape((string) $balance) ?>"
                            data-search="<?= paymentCreateEscape($searchBlob) ?>"
                            data-section="<?= paymentCreateEscape($sectionCode) ?>"
                            data-student-name="<?= paymentCreateEscape($studentName) ?>"
                            data-student-number="<?= paymentCreateEscape($studentNumber) ?>"
                            data-assessment-id="<?= $assessmentId ?>"
                            <?= $isFullyPaid ? 'disabled' : '' ?>
                        >
                            <?= paymentCreateEscape(
                                $studentNumber . ' - ' .
                                $studentName . ' - ' .
                                $sectionCode .
                                ($isFullyPaid
                                    ? ' - FULLY PAID (₱0.00)'
                                    : ' - Balance: ₱' . number_format($balance, 2))
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Selected Record Confirmation Pill -->
                <div id="pcSelectedPreview" class="pc-selected-preview">
                    <div>
                        <strong id="pcPreviewStudent"></strong>
                        <span id="pcPreviewNumber" style="opacity:0.85;"></span>
                    </div>
                    <div>
                        <span id="pcPreviewSection" style="font-weight:600;"></span> &bull;
                        <span>Assessment <strong id="pcPreviewAssessId"></strong></span>
                    </div>
                </div>

                <?php if (empty($assessments)): ?>
                    <div class="pc-empty-warning">
                        No student assessments are currently available for payment.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Live POS Breakdown -->
            <div class="pc-section-title" style="margin-top: 24px;">2. Payment Summary &amp; Computation</div>

            <div class="pc-pos-grid">
                <div class="pc-pos-box">
                    <label class="pc-pos-label" for="remaining_balance">Remaining Balance</label>
                    <input
                        type="text"
                        id="remaining_balance"
                        class="pc-pos-readonly is-balance"
                        value="₱0.00"
                        readonly
                    >
                </div>

                <div class="pc-pos-box">
                    <label class="pc-pos-label" for="amount_applied_display">Amount Applied</label>
                    <input
                        type="text"
                        id="amount_applied_display"
                        class="pc-pos-readonly is-applied"
                        value="₱0.00"
                        readonly
                    >
                    <input
                        type="hidden"
                        name="amount_paid"
                        id="amount_paid"
                        value=""
                    >
                </div>

                <div class="pc-pos-box">
                    <label class="pc-pos-label" for="change_display">Change / Sukli</label>
                    <input
                        type="text"
                        id="change_display"
                        class="pc-pos-readonly is-change"
                        value="₱0.00"
                        readonly
                    >
                </div>
            </div>

            <!-- Step 3: Cash & Method -->
            <div class="pc-two-col">
                <div>
                    <label class="pc-label" for="cash_received">
                        <span>Cash Received <span style="color:#dc2626;">*</span></span>
                        <span class="pc-label-hint">PHP (&#8369;)</span>
                    </label>

                    <div class="pc-currency-wrap">
                        <span class="pc-currency-symbol">&#8369;</span>
                        <input
                            type="text"
                            name="cash_received"
                            id="cash_received"
                            class="pc-input pc-cash-input"
                            inputmode="decimal"
                            placeholder="0.00"
                            autocomplete="off"
                            required
                        >
                        <button
                            type="button"
                            id="pcExactBtn"
                            class="pc-exact-btn"
                            title="Fill exact remaining balance"
                            disabled
                        >
                            Exact
                        </button>
                    </div>
                </div>

                <div>
                    <label class="pc-label" for="payment_method">
                        <span>Payment Method <span style="color:#dc2626;">*</span></span>
                        <span class="pc-label-hint">Required</span>
                    </label>

                    <select name="payment_method" id="payment_method" class="pc-select" required>
                        <option value="">-- Select Payment Method --</option>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= paymentCreateEscape($method) ?>">
                                <?= paymentCreateEscape($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Actions -->
            <div class="pc-actions">
                <button type="submit" class="pc-btn pc-btn-primary">
                    Save Payment
                </button>

                <a href="/AIS/payments" class="pc-btn pc-btn-outline">
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ------------------------------------------
    // 1. Live Search & Section Filtering
    // ------------------------------------------
    const searchInput = document.getElementById('pcStudentSearch');
    const sectionFilter = document.getElementById('pcSectionFilter');
    const assessmentSelect = document.getElementById('assessment_id');
    const matchCounter = document.getElementById('pcMatchCounter');
    const resetBtn = document.getElementById('pcResetFilters');

    const previewBox = document.getElementById('pcSelectedPreview');
    const previewStudent = document.getElementById('pcPreviewStudent');
    const previewNumber = document.getElementById('pcPreviewNumber');
    const previewSection = document.getElementById('pcPreviewSection');
    const previewAssessId = document.getElementById('pcPreviewAssessId');

    const allOptions = assessmentSelect
        ? Array.from(assessmentSelect.options).slice(1)
        : [];

    // ------------------------------------------
    // 2. POS Payment Computation Elements
    // ------------------------------------------
    const cashReceived = document.getElementById('cash_received');
    const exactBtn = document.getElementById('pcExactBtn');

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

    function syncSelectedAssessment() {
        const selectedOption = assessmentSelect.options[assessmentSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            remainingBalance = 0;
            remainingDisplay.value = formatMoney(0);
            if (exactBtn) exactBtn.disabled = true;
            if (previewBox) previewBox.classList.remove('is-visible');
            calculatePayment();
            return;
        }

        remainingBalance = parseFloat(selectedOption.dataset.balance || 0);
        remainingDisplay.value = formatMoney(remainingBalance);

        if (exactBtn) {
            exactBtn.disabled = remainingBalance <= 0;
        }

        if (previewBox) {
            previewStudent.textContent = selectedOption.dataset.studentName || '';
            previewNumber.textContent = selectedOption.dataset.studentNumber
                ? `(${selectedOption.dataset.studentNumber})`
                : '';
            previewSection.textContent = selectedOption.dataset.section || '';
            previewAssessId.textContent = selectedOption.dataset.assessmentId
                ? `#${selectedOption.dataset.assessmentId}`
                : '';
            previewBox.classList.add('is-visible');
        }

        calculatePayment();
    }

    function applyAssessmentFilters() {
        if (!assessmentSelect) return;

        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectedSection = sectionFilter ? sectionFilter.value : '';
        const currentSelectedValue = assessmentSelect.value;

        const hasActiveFilter = query !== '' || selectedSection !== '';
        if (resetBtn) {
            resetBtn.style.display = hasActiveFilter ? 'inline' : 'none';
        }

        const placeholder = assessmentSelect.options[0];
        assessmentSelect.innerHTML = '';
        assessmentSelect.appendChild(placeholder);

        let visibleCount = 0;
        let stillContainsSelected = false;

        allOptions.forEach(function (opt) {
            const optSearch = opt.dataset.search || '';
            const optSection = opt.dataset.section || '';

            const matchesSearch = !query || optSearch.includes(query);
            const matchesSection = !selectedSection || optSection === selectedSection;

            if (matchesSearch && matchesSection) {
                assessmentSelect.appendChild(opt);
                visibleCount++;
                if (opt.value === currentSelectedValue) {
                    stillContainsSelected = true;
                }
            }
        });

        assessmentSelect.value = stillContainsSelected ? currentSelectedValue : '';

        if (matchCounter) {
            matchCounter.textContent = visibleCount === 0
                ? 'No matching assessments found'
                : `Showing ${visibleCount} of ${allOptions.length} assessment record(s)`;
        }

        syncSelectedAssessment();
    }

    if (searchInput) searchInput.addEventListener('input', applyAssessmentFilters);
    if (sectionFilter) sectionFilter.addEventListener('change', applyAssessmentFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (sectionFilter) sectionFilter.value = '';
            applyAssessmentFilters();
        });
    }

    if (exactBtn) {
        exactBtn.addEventListener('click', function () {
            if (remainingBalance > 0) {
                cashReceived.value = remainingBalance.toFixed(2);
                formatCashInput();
                cashReceived.focus();
            }
        });
    }

    assessmentSelect.addEventListener('change', syncSelectedAssessment);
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