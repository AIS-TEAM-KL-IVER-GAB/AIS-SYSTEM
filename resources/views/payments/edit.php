<?php
/**
 * @var array<string, mixed>|null $payment
 * @var array<int, array<string, mixed>>|null $assessments
 */

$payment = isset($payment) && is_array($payment) ? $payment : [];
$assessments = isset($assessments) && is_array($assessments) ? $assessments : [];
$csrfToken = \Csrf::token();

$paymentId = (int) ($payment['payment_id'] ?? 0);
$selectedAssessmentId = (int) ($payment['assessment_id'] ?? 0);
$initialAmountPaid = (float) ($payment['amount_paid'] ?? 0);
$receiptNumber = trim((string) ($payment['receipt_number'] ?? ''));

function paymentEditEscape($value): string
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

$rawDate = trim((string) ($payment['payment_date'] ?? ''));
$dateTs = $rawDate !== '' ? strtotime($rawDate) : time();
$formattedDateTimeLocal = $dateTs !== false
    ? date('Y-m-d\TH:i', $dateTs)
    : date('Y-m-d\TH:i');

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
    .pe-wrapper {
        --pe-surface: #ffffff;
        --pe-border: #e2e8f0;
        --pe-text: #0f172a;
        --pe-muted: #64748b;
        --pe-primary: #2563eb;
        --pe-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--pe-text);
        font-family: inherit;
    }

    /* Header Card */
    .pe-header-card {
        background: var(--pe-surface);
        border: 1px solid var(--pe-border);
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

    .pe-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .pe-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--pe-text);
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pe-id-badge {
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid #bfdbfe;
    }

    .pe-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--pe-muted);
    }

    .pe-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    /* Main Form Card */
    .pe-card {
        background: var(--pe-surface);
        border: 1px solid var(--pe-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .pe-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Filter & Search Panel */
    .pe-filter-panel {
        background: #f8fafc;
        border: 1px solid var(--pe-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .pe-filter-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 10px;
    }

    .pe-search-box {
        position: relative;
    }

    .pe-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .pe-input,
    .pe-select {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--pe-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pe-search-input {
        padding-left: 33px;
    }

    .pe-input:focus,
    .pe-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .pe-filter-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        font-size: 12px;
        color: var(--pe-muted);
    }

    .pe-reset-link {
        background: none;
        border: 0;
        padding: 0;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: none;
    }

    .pe-reset-link:hover {
        text-decoration: underline;
    }

    /* Form Groups */
    .pe-group {
        margin-bottom: 20px;
    }

    .pe-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .pe-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--pe-muted);
    }

    /* Selected Assessment Preview Pill */
    .pe-selected-preview {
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

    .pe-selected-preview.is-visible {
        display: flex;
    }

    /* 2-Column Grid */
    .pe-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    /* Currency Input Wrapper */
    .pe-currency-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .pe-currency-symbol {
        position: absolute;
        left: 13px;
        font-size: 15px;
        font-weight: 700;
        color: #475569;
        pointer-events: none;
    }

    .pe-amount-input {
        padding-left: 30px;
        font-size: 16px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .pe-amount-preview {
        margin-top: 6px;
        font-size: 12px;
        color: var(--pe-muted);
    }

    .pe-amount-preview strong {
        color: #15803d;
        font-variant-numeric: tabular-nums;
    }

    /* Buttons */
    .pe-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .pe-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .pe-btn-primary {
        background: var(--pe-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .pe-btn-primary:hover {
        background: var(--pe-primary-hover);
    }

    .pe-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .pe-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .pe-btn-receipt {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .pe-btn-receipt:hover {
        background: #dbeafe;
        border-color: #93c5fd;
    }

    @media (max-width: 700px) {
        .pe-filter-grid,
        .pe-two-col {
            grid-template-columns: 1fr;
        }
        .pe-wrapper {
            padding: 0 12px 20px;
        }
        .pe-card {
            padding: 18px;
        }
    }
</style>

<div class="pe-wrapper">

    <!-- Header -->
    <div class="pe-header-card">
        <div>
            <div class="pe-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="pe-title">
                Edit Payment
                <?php if ($receiptNumber !== ''): ?>
                    <span class="pe-id-badge"><?= paymentEditEscape($receiptNumber) ?></span>
                <?php elseif ($paymentId > 0): ?>
                    <span class="pe-id-badge">#<?= $paymentId ?></span>
                <?php endif; ?>
            </h2>
            <p class="pe-subtitle">Modify payment details, linked student assessment, transaction date, or payment method.</p>
        </div>

        <div class="pe-header-actions">
            <?php if ($paymentId > 0): ?>
                <a
                    href="/AIS/payments/receipt?id=<?= $paymentId ?>"
                    target="_blank"
                    class="pe-btn pe-btn-receipt"
                >
                    &#128424; Print Receipt
                </a>
            <?php endif; ?>

            <a href="/AIS/payments" class="pe-btn pe-btn-outline">
                &larr; Back to Payments
            </a>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="pe-card">
        <form
            action="/AIS/payments/update?id=<?= $paymentId ?>"
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= paymentEditEscape($csrfToken) ?>"
            >

            <!-- Step 1: Student Assessment -->
            <div class="pe-section-title">1. Student Assessment</div>

            <?php if (!empty($assessments)): ?>
                <div class="pe-filter-panel">
                    <div class="pe-filter-grid">
                        <div class="pe-search-box">
                            <span class="pe-search-icon">&#128269;</span>
                            <input
                                type="text"
                                id="peStudentSearch"
                                class="pe-input pe-search-input"
                                placeholder="Search student name, ID, section, or assessment #..."
                                autocomplete="off"
                            >
                        </div>

                        <div>
                            <select id="peSectionFilter" class="pe-select" aria-label="Filter by Section">
                                <option value="">All Sections</option>
                                <?php foreach ($uniqueSections as $sec): ?>
                                    <option value="<?= paymentEditEscape($sec) ?>">
                                        <?= paymentEditEscape($sec) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="pe-filter-meta">
                        <span id="peMatchCounter">
                            Showing <?= count($assessments) ?> assessment record(s)
                        </span>
                        <button type="button" id="peResetFilters" class="pe-reset-link">
                            Reset Filters
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="pe-group">
                <label class="pe-label" for="assessment_id">
                    <span>Student Assessment <span style="color:#dc2626;">*</span></span>
                    <span class="pe-label-hint">Required</span>
                </label>

                <select name="assessment_id" id="assessment_id" class="pe-select" required>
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
                        $totalAssessment = (float) ($assessment['total_amount'] ?? 0);
                        $formattedAssessmentAmt = '₱' . number_format($totalAssessment, 2);

                        $searchBlob = strtolower(
                            $assessmentId . ' ' .
                            $studentNumber . ' ' .
                            $studentName . ' ' .
                            $sectionCode
                        );
                        ?>

                        <option
                            value="<?= $assessmentId ?>"
                            data-search="<?= paymentEditEscape($searchBlob) ?>"
                            data-section="<?= paymentEditEscape($sectionCode) ?>"
                            data-student-name="<?= paymentEditEscape($studentName) ?>"
                            data-student-number="<?= paymentEditEscape($studentNumber) ?>"
                            data-assessment-id="<?= $assessmentId ?>"
                            data-assessment-total="<?= paymentEditEscape($formattedAssessmentAmt) ?>"
                            <?= $selectedAssessmentId === $assessmentId ? 'selected' : '' ?>
                        >
                            <?= paymentEditEscape(
                                $studentNumber . ' - ' .
                                $studentName . ' - ' .
                                $sectionCode . ' - ' .
                                $formattedAssessmentAmt
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Selected Record Confirmation Pill -->
                <div id="peSelectedPreview" class="pe-selected-preview">
                    <div>
                        <strong id="pePreviewStudent"></strong>
                        <span id="pePreviewNumber" style="opacity:0.85;"></span>
                    </div>
                    <div>
                        <span id="pePreviewSection" style="font-weight:600;"></span> &bull;
                        <span>Assessment <strong id="pePreviewAssessId"></strong></span> &bull;
                        <span>Total: <strong id="pePreviewAssessTotal"></strong></span>
                    </div>
                </div>
            </div>

            <!-- Step 2: Payment Transaction Details -->
            <div class="pe-section-title" style="margin-top: 24px;">2. Payment Transaction Details</div>

            <div class="pe-two-col">
                <div>
                    <label class="pe-label" for="amount_paid">
                        <span>Amount Paid <span style="color:#dc2626;">*</span></span>
                        <span class="pe-label-hint">PHP (&#8369;)</span>
                    </label>

                    <div class="pe-currency-wrap">
                        <span class="pe-currency-symbol">&#8369;</span>
                        <input
                            type="number"
                            name="amount_paid"
                            id="amount_paid"
                            class="pe-input pe-amount-input"
                            min="0.01"
                            max="9999999999.99"
                            step="0.01"
                            value="<?= paymentEditEscape((string) ($payment['amount_paid'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div class="pe-amount-preview">
                        Formatted Amount: <strong id="peFormattedAmount">&#8369;<?= number_format($initialAmountPaid, 2) ?></strong>
                    </div>
                </div>

                <div>
                    <label class="pe-label" for="payment_date">
                        <span>Payment Date &amp; Time <span style="color:#dc2626;">*</span></span>
                        <span class="pe-label-hint">Required</span>
                    </label>

                    <input
                        type="datetime-local"
                        name="payment_date"
                        id="payment_date"
                        class="pe-input"
                        value="<?= paymentEditEscape($formattedDateTimeLocal) ?>"
                        required
                    >
                </div>
            </div>

            <div class="pe-two-col">
                <div>
                    <label class="pe-label" for="payment_method">
                        <span>Payment Method <span style="color:#dc2626;">*</span></span>
                        <span class="pe-label-hint">Required</span>
                    </label>

                    <select name="payment_method" id="payment_method" class="pe-select" required>
                        <option value="">-- Select Payment Method --</option>

                        <?php foreach ($methods as $method): ?>
                            <option
                                value="<?= paymentEditEscape($method) ?>"
                                <?= ($payment['payment_method'] ?? '') === $method ? 'selected' : '' ?>
                            >
                                <?= paymentEditEscape($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="pe-label" for="payment_reference">
                        <span>Payment Reference</span>
                        <span class="pe-label-hint">Optional</span>
                    </label>

                    <input
                        type="text"
                        name="payment_reference"
                        id="payment_reference"
                        class="pe-input"
                        maxlength="100"
                        value="<?= paymentEditEscape($payment['payment_reference'] ?? '') ?>"
                        placeholder="e.g. GCash Ref #, Bank Trace ID..."
                    >
                </div>
            </div>

            <!-- Actions -->
            <div class="pe-actions">
                <button type="submit" class="pe-btn pe-btn-primary">
                    Update Payment
                </button>

                <a href="/AIS/payments" class="pe-btn pe-btn-outline">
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
    const searchInput = document.getElementById('peStudentSearch');
    const sectionFilter = document.getElementById('peSectionFilter');
    const selectEl = document.getElementById('assessment_id');
    const matchCounter = document.getElementById('peMatchCounter');
    const resetBtn = document.getElementById('peResetFilters');

    const previewBox = document.getElementById('peSelectedPreview');
    const previewStudent = document.getElementById('pePreviewStudent');
    const previewNumber = document.getElementById('pePreviewNumber');
    const previewSection = document.getElementById('pePreviewSection');
    const previewAssessId = document.getElementById('pePreviewAssessId');
    const previewAssessTotal = document.getElementById('pePreviewAssessTotal');

    const allOptions = selectEl
        ? Array.from(selectEl.options).slice(1)
        : [];

    function updateSelectedPreview() {
        if (!selectEl || !previewBox) return;

        const selectedOption = selectEl.options[selectEl.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            previewBox.classList.remove('is-visible');
            return;
        }

        previewStudent.textContent = selectedOption.dataset.studentName || '';
        previewNumber.textContent = selectedOption.dataset.studentNumber
            ? `(${selectedOption.dataset.studentNumber})`
            : '';
        previewSection.textContent = selectedOption.dataset.section || '';
        previewAssessId.textContent = selectedOption.dataset.assessmentId
            ? `#${selectedOption.dataset.assessmentId}`
            : '';
        previewAssessTotal.textContent = selectedOption.dataset.assessmentTotal || '';
        previewBox.classList.add('is-visible');
    }

    function applyAssessmentFilters() {
        if (!selectEl) return;

        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectedSection = sectionFilter ? sectionFilter.value : '';
        const currentSelectedValue = selectEl.value;

        const hasActiveFilter = query !== '' || selectedSection !== '';
        if (resetBtn) {
            resetBtn.style.display = hasActiveFilter ? 'inline' : 'none';
        }

        const placeholder = selectEl.options[0];
        selectEl.innerHTML = '';
        selectEl.appendChild(placeholder);

        let visibleCount = 0;
        let stillContainsSelected = false;

        allOptions.forEach(function (opt) {
            const optSearch = opt.dataset.search || '';
            const optSection = opt.dataset.section || '';

            const matchesSearch = !query || optSearch.includes(query);
            const matchesSection = !selectedSection || optSection === selectedSection;

            if (matchesSearch && matchesSection) {
                selectEl.appendChild(opt);
                visibleCount++;
                if (opt.value === currentSelectedValue) {
                    stillContainsSelected = true;
                }
            }
        });

        selectEl.value = stillContainsSelected ? currentSelectedValue : '';

        if (matchCounter) {
            matchCounter.textContent = visibleCount === 0
                ? 'No matching assessments found'
                : `Showing ${visibleCount} of ${allOptions.length} assessment record(s)`;
        }

        updateSelectedPreview();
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

    if (selectEl) {
        selectEl.addEventListener('change', updateSelectedPreview);
        // Initialize confirmation pill for pre-selected assessment on page load
        updateSelectedPreview();
    }

    // ------------------------------------------
    // 2. Live Formatted Peso Amount Preview
    // ------------------------------------------
    const amountInput = document.getElementById('amount_paid');
    const formattedAmount = document.getElementById('peFormattedAmount');

    if (amountInput && formattedAmount) {
        amountInput.addEventListener('input', function () {
            const val = parseFloat(amountInput.value);
            if (!Number.isFinite(val) || val < 0) {
                formattedAmount.textContent = '₱0.00';
                return;
            }
            formattedAmount.textContent = '₱' + val.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        });
    }
});
</script>