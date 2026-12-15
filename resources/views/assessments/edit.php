<?php
/**
 * @var array<string, mixed>|null $assessment
 * @var array<int, array<string, mixed>>|null $enrollments
 */

$assessment = isset($assessment) && is_array($assessment) ? $assessment : [];
$enrollments = isset($enrollments) && is_array($enrollments) ? $enrollments : [];
$csrfToken = \Csrf::token();

$assessmentId = (int) ($assessment['assessment_id'] ?? 0);
$selectedEnrollmentId = (int) ($assessment['enrollment_id'] ?? 0);
$initialAmount = (float) ($assessment['total_amount'] ?? 0);

function assessmentEditEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Extract unique sections for quick filtering
$uniqueSections = [];
foreach ($enrollments as $item) {
    $sec = trim((string) ($item['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }
}
ksort($uniqueSections);

?>

<style>
    .ae-wrapper {
        --ae-surface: #ffffff;
        --ae-border: #e2e8f0;
        --ae-text: #0f172a;
        --ae-muted: #64748b;
        --ae-primary: #2563eb;
        --ae-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--ae-text);
        font-family: inherit;
    }

    /* Header Card */
    .ae-header-card {
        background: var(--ae-surface);
        border: 1px solid var(--ae-border);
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

    .ae-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ae-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ae-text);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ae-id-badge {
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid #bfdbfe;
    }

    .ae-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ae-muted);
    }

    /* Main Form Card */
    .ae-card {
        background: var(--ae-surface);
        border: 1px solid var(--ae-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .ae-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Filter & Search Panel */
    .ae-filter-panel {
        background: #f8fafc;
        border: 1px solid var(--ae-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .ae-filter-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 10px;
    }

    .ae-search-box {
        position: relative;
    }

    .ae-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ae-input,
    .ae-select,
    .ae-textarea {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--ae-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ae-search-input {
        padding-left: 33px;
    }

    .ae-input:focus,
    .ae-select:focus,
    .ae-textarea:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ae-filter-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        font-size: 12px;
        color: var(--ae-muted);
    }

    .ae-reset-link {
        background: none;
        border: 0;
        padding: 0;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: none;
    }

    .ae-reset-link:hover {
        text-decoration: underline;
    }

    /* Form Groups */
    .ae-group {
        margin-bottom: 20px;
    }

    .ae-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .ae-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--ae-muted);
    }

    /* Selected Enrollment Preview Pill */
    .ae-selected-preview {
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

    .ae-selected-preview.is-visible {
        display: flex;
    }

    /* 2-Column Amount & Date Row */
    .ae-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    /* Currency Input Wrapper */
    .ae-currency-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .ae-currency-symbol {
        position: absolute;
        left: 13px;
        font-size: 15px;
        font-weight: 700;
        color: #475569;
        pointer-events: none;
    }

    .ae-amount-input {
        padding-left: 30px;
        font-size: 16px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .ae-amount-preview {
        margin-top: 6px;
        font-size: 12px;
        color: var(--ae-muted);
    }

    .ae-amount-preview strong {
        color: #15803d;
        font-variant-numeric: tabular-nums;
    }

    /* Buttons */
    .ae-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .ae-btn {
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

    .ae-btn-primary {
        background: var(--ae-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ae-btn-primary:hover {
        background: var(--ae-primary-hover);
    }

    .ae-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ae-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .ae-filter-grid,
        .ae-two-col {
            grid-template-columns: 1fr;
        }
        .ae-wrapper {
            padding: 0 12px 20px;
        }
        .ae-card {
            padding: 18px;
        }
    }
</style>

<div class="ae-wrapper">

    <!-- Header -->
    <div class="ae-header-card">
        <div>
            <div class="ae-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="ae-title">
                Edit Assessment
                <?php if ($assessmentId > 0): ?>
                    <span class="ae-id-badge">#<?= $assessmentId ?></span>
                <?php endif; ?>
            </h2>
            <p class="ae-subtitle">Update student enrollment assignment, assessed amount, date, or remarks.</p>
        </div>

        <a href="/AIS/assessments" class="ae-btn ae-btn-outline">
            &larr; Back to Assessment List
        </a>
    </div>

    <!-- Main Form Card -->
    <div class="ae-card">
        <form
            action="/AIS/assessments/update?id=<?= $assessmentId ?>"
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= assessmentEditEscape($csrfToken) ?>"
            >

            <!-- Step 1: Student Enrollment -->
            <div class="ae-section-title">1. Student Enrollment</div>

            <?php if (!empty($enrollments)): ?>
                <div class="ae-filter-panel">
                    <div class="ae-filter-grid">
                        <div class="ae-search-box">
                            <span class="ae-search-icon">&#128269;</span>
                            <input
                                type="text"
                                id="aeStudentSearch"
                                class="ae-input ae-search-input"
                                placeholder="Search student name, ID, section, or enrollment #..."
                                autocomplete="off"
                            >
                        </div>

                        <div>
                            <select id="aeSectionFilter" class="ae-select" aria-label="Filter by Section">
                                <option value="">All Sections</option>
                                <?php foreach ($uniqueSections as $sec): ?>
                                    <option value="<?= assessmentEditEscape($sec) ?>">
                                        <?= assessmentEditEscape($sec) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ae-filter-meta">
                        <span id="aeMatchCounter">
                            Showing <?= count($enrollments) ?> enrolled student(s)
                        </span>
                        <button type="button" id="aeResetFilters" class="ae-reset-link">
                            Reset Filters
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="ae-group">
                <label class="ae-label" for="enrollment_id">
                    <span>Student Enrollment <span style="color:#dc2626;">*</span></span>
                    <span class="ae-label-hint">Required</span>
                </label>

                <select
                    name="enrollment_id"
                    id="enrollment_id"
                    class="ae-select"
                    required
                >
                    <option value="">-- Select Enrollment --</option>

                    <?php foreach ($enrollments as $enrollment): ?>
                        <?php
                        $enrollmentId = (int) ($enrollment['enrollment_id'] ?? 0);
                        $studentNumber = trim((string) ($enrollment['student_number'] ?? ''));
                        $studentName = trim(
                            ($enrollment['first_name'] ?? '') . ' ' .
                            ($enrollment['last_name'] ?? '')
                        );
                        $sectionCode = trim((string) ($enrollment['section_code'] ?? ''));

                        $searchBlob = strtolower(
                            $enrollmentId . ' ' .
                            $studentNumber . ' ' .
                            $studentName . ' ' .
                            $sectionCode
                        );
                        ?>

                        <option
                            value="<?= $enrollmentId ?>"
                            data-search="<?= assessmentEditEscape($searchBlob) ?>"
                            data-section="<?= assessmentEditEscape($sectionCode) ?>"
                            data-student-name="<?= assessmentEditEscape($studentName) ?>"
                            data-student-number="<?= assessmentEditEscape($studentNumber) ?>"
                            data-enrollment-id="<?= $enrollmentId ?>"
                            <?= $enrollmentId === $selectedEnrollmentId ? 'selected' : '' ?>
                        >
                            <?= assessmentEditEscape(
                                $studentNumber . ' - ' .
                                $studentName . ' - ' .
                                $sectionCode
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Selected Record Confirmation Pill -->
                <div id="aeSelectedPreview" class="ae-selected-preview">
                    <div>
                        <strong id="aePreviewStudent"></strong>
                        <span id="aePreviewNumber" style="opacity:0.85;"></span>
                    </div>
                    <div>
                        <span id="aePreviewSection" style="font-weight:600;"></span> &bull;
                        <span>Enrollment <strong id="aePreviewEnrollId"></strong></span>
                    </div>
                </div>
            </div>

            <!-- Step 2: Assessment Details -->
            <div class="ae-section-title" style="margin-top: 24px;">2. Assessment Details</div>

            <div class="ae-two-col">
                <div>
                    <label class="ae-label" for="total_amount">
                        <span>Total Assessment Amount <span style="color:#dc2626;">*</span></span>
                        <span class="ae-label-hint">PHP (&#8369;)</span>
                    </label>

                    <div class="ae-currency-wrap">
                        <span class="ae-currency-symbol">&#8369;</span>
                        <input
                            type="number"
                            name="total_amount"
                            id="total_amount"
                            class="ae-input ae-amount-input"
                            placeholder="0.00"
                            min="0.01"
                            max="9999999999.99"
                            step="0.01"
                            value="<?= assessmentEditEscape((string) ($assessment['total_amount'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div class="ae-amount-preview">
                        Formatted Total: <strong id="aeFormattedAmount">&#8369;<?= number_format($initialAmount, 2) ?></strong>
                    </div>
                </div>

                <div>
                    <label class="ae-label" for="assessment_date">
                        <span>Assessment Date <span style="color:#dc2626;">*</span></span>
                        <span class="ae-label-hint">Required</span>
                    </label>

                    <input
                        type="date"
                        name="assessment_date"
                        id="assessment_date"
                        class="ae-input"
                        value="<?= assessmentEditEscape($assessment['assessment_date'] ?? '') ?>"
                        required
                    >
                </div>
            </div>

            <div class="ae-group">
                <label class="ae-label" for="remarks">
                    <span>Remarks</span>
                    <span class="ae-label-hint">Optional</span>
                </label>

                <textarea
                    name="remarks"
                    id="remarks"
                    class="ae-textarea"
                    rows="3"
                    placeholder="Enter assessment remarks (optional)"
                ><?= assessmentEditEscape($assessment['remarks'] ?? '') ?></textarea>
            </div>

            <!-- Actions -->
            <div class="ae-actions">
                <button type="submit" class="ae-btn ae-btn-primary">
                    Update Assessment
                </button>

                <a href="/AIS/assessments" class="ae-btn ae-btn-outline">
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
    const searchInput = document.getElementById('aeStudentSearch');
    const sectionFilter = document.getElementById('aeSectionFilter');
    const selectEl = document.getElementById('enrollment_id');
    const matchCounter = document.getElementById('aeMatchCounter');
    const resetBtn = document.getElementById('aeResetFilters');

    const previewBox = document.getElementById('aeSelectedPreview');
    const previewStudent = document.getElementById('aePreviewStudent');
    const previewNumber = document.getElementById('aePreviewNumber');
    const previewSection = document.getElementById('aePreviewSection');
    const previewEnrollId = document.getElementById('aePreviewEnrollId');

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
        previewEnrollId.textContent = selectedOption.dataset.enrollmentId
            ? `#${selectedOption.dataset.enrollmentId}`
            : '';
        previewBox.classList.add('is-visible');
    }

    function applyEnrollmentFilters() {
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
                ? 'No matching students found'
                : `Showing ${visibleCount} of ${allOptions.length} enrolled student(s)`;
        }

        updateSelectedPreview();
    }

    if (searchInput) searchInput.addEventListener('input', applyEnrollmentFilters);
    if (sectionFilter) sectionFilter.addEventListener('change', applyEnrollmentFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (sectionFilter) sectionFilter.value = '';
            applyEnrollmentFilters();
        });
    }

    if (selectEl) {
        selectEl.addEventListener('change', updateSelectedPreview);
        // Initialize confirmation pill for pre-selected enrollment on page load
        updateSelectedPreview();
    }

    // ------------------------------------------
    // 2. Live Formatted Peso Amount Preview
    // ------------------------------------------
    const amountInput = document.getElementById('total_amount');
    const formattedAmount = document.getElementById('aeFormattedAmount');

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