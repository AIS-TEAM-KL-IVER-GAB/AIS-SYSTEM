<?php
/**
 * @var array<int, array<string, mixed>>|null $enrolledSubjects
 */

$enrolledSubjects = isset($enrolledSubjects) && is_array($enrolledSubjects)
    ? $enrolledSubjects
    : [];

$csrfToken = \Csrf::token();

function gradeCreateEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Extract unique sections and subjects for quick filter dropdowns
$uniqueSections = [];
$uniqueSubjects = [];

foreach ($enrolledSubjects as $item) {
    $sec = trim((string) ($item['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }

    $subCode = trim((string) ($item['subject_code'] ?? ''));
    $subName = trim((string) ($item['subject_name'] ?? ''));
    if ($subCode !== '') {
        $uniqueSubjects[$subCode] = $subName !== ''
            ? $subCode . ' - ' . $subName
            : $subCode;
    }
}

ksort($uniqueSections);
ksort($uniqueSubjects);

?>

<style>
    .gc-wrapper {
        --gc-surface: #ffffff;
        --gc-border: #e2e8f0;
        --gc-text: #0f172a;
        --gc-muted: #64748b;
        --gc-primary: #2563eb;
        --gc-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--gc-text);
        font-family: inherit;
    }

    /* Header Card */
    .gc-header-card {
        background: var(--gc-surface);
        border: 1px solid var(--gc-border);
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

    .gc-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .gc-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--gc-text);
    }

    .gc-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--gc-muted);
    }

    /* Notice Banner */
    .gc-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-left: 4px solid #2563eb;
        border-radius: 8px;
        padding: 12px 15px;
        margin-bottom: 18px;
        font-size: 13px;
        color: #1e3a8a;
        line-height: 1.45;
    }

    /* Main Form Card */
    .gc-card {
        background: var(--gc-surface);
        border: 1px solid var(--gc-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .gc-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Filter & Search Panel */
    .gc-filter-panel {
        background: #f8fafc;
        border: 1px solid var(--gc-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .gc-filter-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr;
        gap: 10px;
    }

    .gc-search-box {
        position: relative;
    }

    .gc-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .gc-input,
    .gc-select {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--gc-text);
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .gc-search-input {
        padding-left: 33px;
    }

    .gc-input:focus,
    .gc-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .gc-filter-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        font-size: 12px;
        color: var(--gc-muted);
    }

    .gc-reset-link {
        background: none;
        border: 0;
        padding: 0;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: none;
    }

    .gc-reset-link:hover {
        text-decoration: underline;
    }

    /* Form Groups */
    .gc-group {
        margin-bottom: 20px;
    }

    .gc-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .gc-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--gc-muted);
    }

    /* Selected Preview Box */
    .gc-selected-preview {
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

    .gc-selected-preview.is-visible {
        display: flex;
    }

    /* 2-Column Grade Inputs */
    .gc-grades-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    .gc-grade-input {
        font-size: 16px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        padding: 11px 14px;
    }

    /* Live Computation Box */
    .gc-computation {
        background: #f8fafc;
        border: 1px solid var(--gc-border);
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 22px;
    }

    .gc-comp-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .gc-comp-title {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .gc-formula-pill {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #e2e8f0;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .gc-metrics-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .gc-metric-box {
        background: #ffffff;
        border: 1px solid var(--gc-border);
        border-radius: 8px;
        padding: 12px 14px;
        text-align: center;
    }

    .gc-metric-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--gc-muted);
        margin-bottom: 4px;
    }

    .gc-metric-value {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }

    .gc-remark-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
    }

    .gc-remark-passed {
        background: #dcfce7;
        color: #15803d;
    }

    .gc-remark-failed {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Buttons */
    .gc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 4px;
        border-top: 1px solid #f1f5f9;
    }

    .gc-btn {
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

    .gc-btn-primary {
        background: var(--gc-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .gc-btn-primary:hover {
        background: var(--gc-primary-hover);
    }

    .gc-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .gc-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .gc-empty-warning {
        margin-top: 8px;
        padding: 10px 12px;
        background: #fefce8;
        border: 1px solid #fef08a;
        border-radius: 8px;
        font-size: 13px;
        color: #854d0e;
    }

    @media (max-width: 700px) {
        .gc-filter-grid,
        .gc-grades-grid,
        .gc-metrics-grid {
            grid-template-columns: 1fr;
        }
        .gc-wrapper {
            padding: 0 12px 20px;
        }
        .gc-card {
            padding: 18px;
        }
    }
</style>

<div class="gc-wrapper">

    <!-- Header -->
    <div class="gc-header-card">
        <div>
            <div class="gc-eyebrow">Grade Encoding</div>
            <h2 class="gc-title">Encode Student Grade</h2>
            <p class="gc-subtitle">Select an enrolled student and enter their midterm and final ratings.</p>
        </div>

        <a href="/AIS/grades" class="gc-btn gc-btn-outline">
            &larr; Back to Grade List
        </a>
    </div>

    <!-- Draft Notice -->
    <div class="gc-notice">
        <span>&#9432;</span>
        <div>
            <strong>Draft Notice:</strong> This grade will be saved as a <strong>Draft</strong>. It will not become an official student grade until submitted and approved by the <strong>Academic Administrator</strong>.
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="gc-card">
        <form action="/AIS/grades/store" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= gradeCreateEscape($csrfToken) ?>"
            >

            <!-- Step 1: Filter & Select Student -->
            <div class="gc-section-title">1. Find Student &amp; Subject</div>

            <?php if (!empty($enrolledSubjects)): ?>
                <div class="gc-filter-panel">
                    <div class="gc-filter-grid">
                        <div class="gc-search-box">
                            <span class="gc-search-icon">&#128269;</span>
                            <input
                                type="text"
                                id="gcStudentSearch"
                                class="gc-input gc-search-input"
                                placeholder="Search student name or ID..."
                                autocomplete="off"
                            >
                        </div>

                        <div>
                            <select id="gcSectionFilter" class="gc-select" aria-label="Filter by Section">
                                <option value="">All Sections</option>
                                <?php foreach ($uniqueSections as $sec): ?>
                                    <option value="<?= gradeCreateEscape($sec) ?>">
                                        <?= gradeCreateEscape($sec) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <select id="gcSubjectFilter" class="gc-select" aria-label="Filter by Subject">
                                <option value="">All Subjects</option>
                                <?php foreach ($uniqueSubjects as $code => $label): ?>
                                    <option value="<?= gradeCreateEscape($code) ?>">
                                        <?= gradeCreateEscape($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="gc-filter-meta">
                        <span id="gcMatchCounter">
                            Showing <?= count($enrolledSubjects) ?> eligible record(s)
                        </span>
                        <button type="button" id="gcResetFilters" class="gc-reset-link">
                            Reset Filters
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="gc-group">
                <label class="gc-label" for="enrollment_detail_id">
                    <span>Student - Subject <span style="color:#dc2626;">*</span></span>
                    <span class="gc-label-hint">Required</span>
                </label>

                <select
                    name="enrollment_detail_id"
                    id="enrollment_detail_id"
                    class="gc-select"
                    required
                >
                    <option value="">
                        -- Select Student and Subject --
                    </option>

                    <?php foreach ($enrolledSubjects as $item): ?>
                        <?php
                        $detailId = (int) ($item['enrollment_detail_id'] ?? 0);
                        $studentNumber = trim((string) ($item['student_number'] ?? ''));
                        $studentName = trim(
                            ($item['first_name'] ?? '') . ' ' .
                            ($item['last_name'] ?? '')
                        );
                        $sectionCode = trim((string) ($item['section_code'] ?? ''));
                        $subjectCode = trim((string) ($item['subject_code'] ?? ''));
                        $subjectName = trim((string) ($item['subject_name'] ?? ''));

                        $searchBlob = strtolower(
                            $studentNumber . ' ' .
                            $studentName . ' ' .
                            $sectionCode . ' ' .
                            $subjectCode . ' ' .
                            $subjectName
                        );
                        ?>

                        <option
                            value="<?= $detailId ?>"
                            data-search="<?= gradeCreateEscape($searchBlob) ?>"
                            data-section="<?= gradeCreateEscape($sectionCode) ?>"
                            data-subject="<?= gradeCreateEscape($subjectCode) ?>"
                            data-student-name="<?= gradeCreateEscape($studentName) ?>"
                            data-student-number="<?= gradeCreateEscape($studentNumber) ?>"
                            data-subject-full="<?= gradeCreateEscape($subjectCode . ' - ' . $subjectName) ?>"
                        >
                            <?= gradeCreateEscape($studentNumber) ?> - <?= gradeCreateEscape($studentName) ?> | <?= gradeCreateEscape($sectionCode) ?> | <?= gradeCreateEscape($subjectCode) ?> - <?= gradeCreateEscape($subjectName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Selected Record Confirmation Pill -->
                <div id="gcSelectedPreview" class="gc-selected-preview">
                    <div>
                        <strong id="gcPreviewStudent"></strong>
                        <span id="gcPreviewNumber" style="opacity:0.85;"></span>
                    </div>
                    <div>
                        <span id="gcPreviewSection" style="font-weight:600;"></span> &bull;
                        <span id="gcPreviewSubject"></span>
                    </div>
                </div>

                <?php if (empty($enrolledSubjects)): ?>
                    <div class="gc-empty-warning">
                        No eligible enrolled students are currently available for grade encoding.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Enter Grades -->
            <div class="gc-section-title" style="margin-top: 24px;">2. Enter Term Ratings</div>

            <div class="gc-grades-grid">
                <div>
                    <label class="gc-label" for="midterm">
                        <span>Midterm Grade <span style="color:#dc2626;">*</span></span>
                        <span class="gc-label-hint">0 – 100</span>
                    </label>
                    <input
                        type="number"
                        name="midterm"
                        id="midterm"
                        class="gc-input gc-grade-input"
                        placeholder="e.g. 88.50"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                    >
                </div>

                <div>
                    <label class="gc-label" for="final">
                        <span>Final Grade <span style="color:#dc2626;">*</span></span>
                        <span class="gc-label-hint">0 – 100</span>
                    </label>
                    <input
                        type="number"
                        name="final"
                        id="final"
                        class="gc-input gc-grade-input"
                        placeholder="e.g. 91.00"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                    >
                </div>
            </div>

            <!-- Live Grade Computation Preview -->
            <div class="gc-computation">
                <div class="gc-comp-header">
                    <h3 class="gc-comp-title">Live Grade Computation</h3>
                    <span class="gc-formula-pill">Formula: (Midterm &times; 50%) + (Final &times; 50%)</span>
                </div>

                <div class="gc-metrics-grid">
                    <div class="gc-metric-box">
                        <span class="gc-metric-label">Computed Term Grade</span>
                        <span id="term_grade" class="gc-metric-value">--</span>
                    </div>

                    <div class="gc-metric-box">
                        <span class="gc-metric-label">Grade Figure</span>
                        <span id="grade_figure" class="gc-metric-value">--</span>
                    </div>

                    <div class="gc-metric-box">
                        <span class="gc-metric-label">Remarks</span>
                        <span id="remarks" class="gc-metric-value">--</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="gc-actions">
                <button
                    type="submit"
                    class="gc-btn gc-btn-primary"
                >
                    Save as Draft
                </button>

                <a
                    href="/AIS/grades"
                    class="gc-btn gc-btn-outline"
                >
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ------------------------------------------
    // 1. Live Search & Dropdown Filtering
    // ------------------------------------------
    const searchInput = document.getElementById('gcStudentSearch');
    const sectionFilter = document.getElementById('gcSectionFilter');
    const subjectFilter = document.getElementById('gcSubjectFilter');
    const selectEl = document.getElementById('enrollment_detail_id');
    const matchCounter = document.getElementById('gcMatchCounter');
    const resetBtn = document.getElementById('gcResetFilters');

    const previewBox = document.getElementById('gcSelectedPreview');
    const previewStudent = document.getElementById('gcPreviewStudent');
    const previewNumber = document.getElementById('gcPreviewNumber');
    const previewSection = document.getElementById('gcPreviewSection');
    const previewSubject = document.getElementById('gcPreviewSubject');

    // Cache original options (excluding placeholder at index 0)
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
        previewSubject.textContent = selectedOption.dataset.subjectFull || '';
        previewBox.classList.add('is-visible');
    }

    function applyStudentFilters() {
        if (!selectEl) return;

        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectedSection = sectionFilter ? sectionFilter.value : '';
        const selectedSubject = subjectFilter ? subjectFilter.value : '';
        const currentSelectedValue = selectEl.value;

        const hasActiveFilter = query !== '' || selectedSection !== '' || selectedSubject !== '';
        if (resetBtn) {
            resetBtn.style.display = hasActiveFilter ? 'inline' : 'none';
        }

        // Rebuild select options cleanly (works across all browsers including Safari)
        const placeholder = selectEl.options[0];
        selectEl.innerHTML = '';
        selectEl.appendChild(placeholder);

        let visibleCount = 0;
        let stillContainsSelected = false;

        allOptions.forEach((opt) => {
            const optSearch = opt.dataset.search || '';
            const optSection = opt.dataset.section || '';
            const optSubject = opt.dataset.subject || '';

            const matchesSearch = !query || optSearch.includes(query);
            const matchesSection = !selectedSection || optSection === selectedSection;
            const matchesSubject = !selectedSubject || optSubject === selectedSubject;

            if (matchesSearch && matchesSection && matchesSubject) {
                selectEl.appendChild(opt);
                visibleCount++;
                if (opt.value === currentSelectedValue) {
                    stillContainsSelected = true;
                }
            }
        });

        if (stillContainsSelected) {
            selectEl.value = currentSelectedValue;
        } else {
            selectEl.value = '';
        }

        if (matchCounter) {
            matchCounter.textContent = visibleCount === 0
                ? 'No matching students found'
                : `Showing ${visibleCount} of ${allOptions.length} eligible record(s)`;
        }

        updateSelectedPreview();
    }

    if (searchInput) searchInput.addEventListener('input', applyStudentFilters);
    if (sectionFilter) sectionFilter.addEventListener('change', applyStudentFilters);
    if (subjectFilter) subjectFilter.addEventListener('change', applyStudentFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (sectionFilter) sectionFilter.value = '';
            if (subjectFilter) subjectFilter.value = '';
            applyStudentFilters();
        });
    }

    if (selectEl) {
        selectEl.addEventListener('change', updateSelectedPreview);
    }

    // ------------------------------------------
    // 2. Live Grade Calculation
    // ------------------------------------------
    const midtermInput = document.getElementById('midterm');
    const finalInput = document.getElementById('final');

    const termGradeDisplay = document.getElementById('term_grade');
    const gradeFigureDisplay = document.getElementById('grade_figure');
    const remarksDisplay = document.getElementById('remarks');

    function calculateGrade() {

        const midterm = parseFloat(midtermInput.value);
        const final = parseFloat(finalInput.value);

        if (
            midtermInput.value === '' ||
            finalInput.value === '' ||
            !Number.isFinite(midterm) ||
            !Number.isFinite(final) ||
            midterm < 0 || midterm > 100 ||
            final < 0 || final > 100
        ) {
            termGradeDisplay.textContent = '--';
            gradeFigureDisplay.textContent = '--';
            remarksDisplay.innerHTML = '--';
            return;
        }

        const termGrade = (midterm * 0.50) + (final * 0.50);
        const conversionGrade = Math.round(termGrade);

        let gradeFigure;

        if (conversionGrade >= 96) {
            gradeFigure = '1.00';
        } else if (conversionGrade >= 94) {
            gradeFigure = '1.25';
        } else if (conversionGrade >= 91) {
            gradeFigure = '1.50';
        } else if (conversionGrade >= 89) {
            gradeFigure = '1.75';
        } else if (conversionGrade >= 86) {
            gradeFigure = '2.00';
        } else if (conversionGrade >= 83) {
            gradeFigure = '2.25';
        } else if (conversionGrade >= 80) {
            gradeFigure = '2.50';
        } else if (conversionGrade >= 77) {
            gradeFigure = '2.75';
        } else if (conversionGrade >= 75) {
            gradeFigure = '3.00';
        } else {
            gradeFigure = '5.00';
        }

        termGradeDisplay.textContent = termGrade.toFixed(2);
        gradeFigureDisplay.textContent = gradeFigure;

        const isPassed = conversionGrade >= 75;
        remarksDisplay.innerHTML = isPassed
            ? '<span class="gc-remark-badge gc-remark-passed">PASSED</span>'
            : '<span class="gc-remark-badge gc-remark-failed">FAILED</span>';
    }

    midtermInput.addEventListener('input', calculateGrade);
    finalInput.addEventListener('input', calculateGrade);

});
</script>