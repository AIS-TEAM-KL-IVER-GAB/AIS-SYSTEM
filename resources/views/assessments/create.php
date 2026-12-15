<?php
/**
 * @var array<int, array<string, mixed>>|null $enrollments
 */

$enrollments = isset($enrollments) && is_array($enrollments) ? $enrollments : [];
$csrfToken = \Csrf::token();

function assessmentCreateEscape($value): string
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
    .ac-wrapper {
        --ac-surface: #ffffff;
        --ac-border: #e2e8f0;
        --ac-text: #0f172a;
        --ac-muted: #64748b;
        --ac-primary: #2563eb;
        --ac-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--ac-text);
        font-family: inherit;
    }

    /* Header Card */
    .ac-header-card {
        background: var(--ac-surface);
        border: 1px solid var(--ac-border);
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

    .ac-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ac-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ac-text);
    }

    .ac-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ac-muted);
    }

    /* Main Form Card */
    .ac-card {
        background: var(--ac-surface);
        border: 1px solid var(--ac-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .ac-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Filter & Search Panel */
    .ac-filter-panel {
        background: #f8fafc;
        border: 1px solid var(--ac-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .ac-filter-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 10px;
    }

    .ac-search-box {
        position: relative;
    }

    .ac-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ac-input,
    .ac-select,
    .ac-textarea {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--ac-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ac-search-input {
        padding-left: 33px;
    }

    .ac-input:focus,
    .ac-select:focus,
    .ac-textarea:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ac-filter-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        font-size: 12px;
        color: var(--ac-muted);
    }

    .ac-reset-link {
        background: none;
        border: 0;
        padding: 0;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: none;
    }

    .ac-reset-link:hover {
        text-decoration: underline;
    }

    /* Form Groups */
    .ac-group {
        margin-bottom: 20px;
    }

    .ac-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .ac-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--ac-muted);
    }

    /* Selected Enrollment Preview Pill */
    .ac-selected-preview {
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

    .ac-selected-preview.is-visible {
        display: flex;
    }

    /* 2-Column Amount & Date Row */
    .ac-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    /* Currency Input Wrapper */
    .ac-currency-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .ac-currency-symbol {
        position: absolute;
        left: 13px;
        font-size: 15px;
        font-weight: 700;
        color: #475569;
        pointer-events: none;
    }

    .ac-amount-input {
        padding-left: 30px;
        font-size: 16px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .ac-amount-preview {
        margin-top: 6px;
        font-size: 12px;
        color: var(--ac-muted);
    }

    .ac-amount-preview strong {
        color: #15803d;
        font-variant-numeric: tabular-nums;
    }

    /* Empty Warning */
    .ac-empty-warning {
        margin-top: 8px;
        padding: 10px 12px;
        background: #fefce8;
        border: 1px solid #fef08a;
        border-radius: 8px;
        font-size: 13px;
        color: #854d0e;
    }

    /* Buttons */
    .ac-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .ac-btn {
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

    .ac-btn-primary {
        background: var(--ac-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ac-btn-primary:hover {
        background: var(--ac-primary-hover);
    }

    .ac-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ac-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .ac-filter-grid,
        .ac-two-col {
            grid-template-columns: 1fr;
        }
        .ac-wrapper {
            padding: 0 12px 20px;
        }
        .ac-card {
            padding: 18px;
        }
    }
</style>

<div class="ac-wrapper">

    <!-- Header -->
    <div class="ac-header-card">
        <div>
            <div class="ac-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="ac-title">Create Assessment</h2>
            <p class="ac-subtitle">Assign a tuition and fee assessment record to an enrolled student.</p>
        </div>

        <a href="/AIS/assessments" class="ac-btn ac-btn-outline">
            &larr; Back to Assessment List
        </a>
    </div>

    <!-- Main Form Card -->
    <div class="ac-card">
        <form action="/AIS/assessments/store" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= assessmentCreateEscape($csrfToken) ?>"
            >

            <!-- Step 1: Locate & Select Student Enrollment -->
            <div class="ac-section-title">1. Select Student Enrollment</div>

            <?php if (!empty($enrollments)): ?>
                <div class="ac-filter-panel">
                    <div class="ac-filter-grid">
                        <div class="ac-search-box">
                            <span class="ac-search-icon">&#128269;</span>
                            <input
                                type="text"
                                id="acStudentSearch"
                                class="ac-input ac-search-input"
                                placeholder="Search student name, ID, section, or enrollment #..."
                                autocomplete="off"
                            >
                        </div>

                        <div>
                            <select id="acSectionFilter" class="ac-select" aria-label="Filter by Section">
                                <option value="">All Sections</option>
                                <?php foreach ($uniqueSections as $sec): ?>
                                    <option value="<?= assessmentCreateEscape($sec) ?>">
                                        <?= assessmentCreateEscape($sec) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ac-filter-meta">
                        <span id="acMatchCounter">
                            Showing <?= count($enrollments) ?> enrolled student(s)
                        </span>
                        <button type="button" id="acResetFilters" class="ac-reset-link">
                            Reset Filters
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="ac-group">
                <label class="ac-label" for="enrollment_id">
                    <span>Student Enrollment <span style="color:#dc2626;">*</span></span>
                    <span class="ac-label-hint">Required</span>
                </label>

                <select
                    name="enrollment_id"
                    id="enrollment_id"
                    class="ac-select"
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
                            data-search="<?= assessmentCreateEscape($searchBlob) ?>"
                            data-section="<?= assessmentCreateEscape($sectionCode) ?>"
                            data-student-name="<?= assessmentCreateEscape($studentName) ?>"
                            data-student-number="<?= assessmentCreateEscape($studentNumber) ?>"
                            data-enrollment-id="<?= $enrollmentId ?>"
                        >
                            <?= assessmentCreateEscape(
                                $studentNumber . ' - ' .
                                $studentName . ' - ' .
                                $sectionCode
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Selected Record Confirmation Pill -->
                <div id="acSelectedPreview" class="ac-selected-preview">
                    <div>
                        <strong id="acPreviewStudent"></strong>
                        <span id="acPreviewNumber" style="opacity:0.85;"></span>
                    </div>
                    <div>
                        <span id="acPreviewSection" style="font-weight:600;"></span> &bull;
                        <span>Enrollment <strong id="acPreviewEnrollId"></strong></span>
                    </div>
                </div>

                <?php if (empty($enrollments)): ?>
                    <div class="ac-empty-warning">
                        No eligible student enrollments are currently available for fee assessment.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Assessment Details -->
            <div class="ac-section-title" style="margin-top: 24px;">2. Assessment Details</div>

            <div class="ac-two-col">
                <div>
                    <label class="ac-label" for="total_amount">
                        <span>Total Assessment Amount <span style="color:#dc2626;">*</span></span>
                        <span class="ac-label-hint">PHP (&#8369;)</span>
                    </label>

                    <div class="ac-currency-wrap">
                        <span class="ac-currency-symbol">&#8369;</span>
                        <input
                            type="number"
                            name="total_amount"
                            id="total_amount"
                            class="ac-input ac-amount-input"
                            placeholder="0.00"
                            min="0.01"
                            max="9999999999.99"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="ac-amount-preview">
                        Formatted Total: <strong id="acFormattedAmount">&#8369;0.00</strong>
                    </div>
                </div>

                <div>
                    <label class="ac-label" for="assessment_date">
                        <span>Assessment Date <span style="color:#dc2626;">*</span></span>
                        <span class="ac-label-hint">Required</span>
                    </label>

                    <input
                        type="date"
                        name="assessment_date"
                        id="assessment_date"
                        class="ac-input"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>
            </div>

            <div class="ac-group">
                <label class="ac-label" for="remarks">
                    <span>Remarks</span>
                    <span class="ac-label-hint">Optional</span>
                </label>

                <textarea
                    name="remarks"
                    id="remarks"
                    class="ac-textarea"
                    rows="3"
                    placeholder="Enter tuition breakdown notes, scholarship discount remarks, or assessment details..."
                ></textarea>
            </div>

            <!-- Actions -->
            <div class="ac-actions">
                <button type="submit" class="ac-btn ac-btn-primary">
                    Save Assessment
                </button>

                <a href="/AIS/assessments" class="ac-btn ac-btn-outline">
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
    const searchInput = document.getElementById('acStudentSearch');
    const sectionFilter = document.getElementById('acSectionFilter');
    const selectEl = document.getElementById('enrollment_id');
    const matchCounter = document.getElementById('acMatchCounter');
    const resetBtn = document.getElementById('acResetFilters');

    const previewBox = document.getElementById('acSelectedPreview');
    const previewStudent = document.getElementById('acPreviewStudent');
    const previewNumber = document.getElementById('acPreviewNumber');
    const previewSection = document.getElementById('acPreviewSection');
    const previewEnrollId = document.getElementById('acPreviewEnrollId');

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
    }

    // ------------------------------------------
    // 2. Live Formatted Peso Amount Preview
    // ------------------------------------------
    const amountInput = document.getElementById('total_amount');
    const formattedAmount = document.getElementById('acFormattedAmount');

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