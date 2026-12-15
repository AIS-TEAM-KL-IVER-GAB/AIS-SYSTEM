<?php
/**
 * @var array<int, array<string, mixed>>|null $schoolYears
 * @var array<int, array<string, mixed>>|null $semesters
 * @var array<int, array<string, mixed>>|null $programs
 * @var array<int, array<string, mixed>>|null $grades
 * @var int|null $totalRecords
 * @var int|null $gradedRecords
 * @var int|null $passedRecords
 * @var int|null $failedRecords
 * @var int|null $selectedSchoolYear
 * @var int|null $selectedSemester
 * @var int|null $selectedProgram
 */

$schoolYears = isset($schoolYears) && is_array($schoolYears) ? $schoolYears : [];
$semesters = isset($semesters) && is_array($semesters) ? $semesters : [];
$programs = isset($programs) && is_array($programs) ? $programs : [];
$grades = isset($grades) && is_array($grades) ? $grades : [];

$totalRecords = isset($totalRecords) ? (int) $totalRecords : 0;
$gradedRecords = isset($gradedRecords) ? (int) $gradedRecords : 0;
$passedRecords = isset($passedRecords) ? (int) $passedRecords : 0;
$failedRecords = isset($failedRecords) ? (int) $failedRecords : 0;

$selectedSchoolYear = isset($selectedSchoolYear) ? (int) $selectedSchoolYear : 0;
$selectedSemester = isset($selectedSemester) ? (int) $selectedSemester : 0;
$selectedProgram = isset($selectedProgram) ? (int) $selectedProgram : 0;

function gradeReportEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function gradeReportRemarkClass(?string $remarks): string
{
    $normalized = strtolower(trim((string) ($remarks ?? '')));
    if ($normalized === '' || $normalized === 'n/a') {
        return 'gr-remark-neutral';
    }
    if (str_contains($normalized, 'pass')) {
        return 'gr-remark-passed';
    }
    if (str_contains($normalized, 'fail') || str_contains($normalized, 'drop')) {
        return 'gr-remark-failed';
    }
    return 'gr-remark-warning';
}

function gradeReportRemarkCategory(?string $remarks): string
{
    $normalized = strtolower(trim((string) ($remarks ?? '')));
    if ($normalized === '' || $normalized === 'n/a') {
        return 'UNGRADED';
    }
    if (str_contains($normalized, 'pass')) {
        return 'PASSED';
    }
    if (str_contains($normalized, 'fail') || str_contains($normalized, 'drop')) {
        return 'FAILED';
    }
    return 'OTHER';
}

// Resolve selected filter labels for print header
$activeSyLabel = 'All School Years';
foreach ($schoolYears as $sy) {
    if ((int) ($sy['school_year_id'] ?? 0) === $selectedSchoolYear) {
        $activeSyLabel = (string) ($sy['school_year'] ?? $activeSyLabel);
        break;
    }
}

$activeSemLabel = 'All Semesters';
foreach ($semesters as $sem) {
    if ((int) ($sem['semester_id'] ?? 0) === $selectedSemester) {
        $activeSemLabel = (string) ($sem['semester_name'] ?? $activeSemLabel);
        break;
    }
}

$activeProgLabel = 'All Programs';
foreach ($programs as $prog) {
    if ((int) ($prog['program_id'] ?? 0) === $selectedProgram) {
        $activeProgLabel = (string) ($prog['program_code'] ?? $activeProgLabel);
        break;
    }
}

$hasServerFilters = $selectedSchoolYear > 0 || $selectedSemester > 0 || $selectedProgram > 0;
$passRate = $gradedRecords > 0
    ? round(($passedRecords / $gradedRecords) * 100, 1)
    : null;

?>

<style>
    .gr-wrapper {
        --gr-surface: #ffffff;
        --gr-border: #e2e8f0;
        --gr-text: #0f172a;
        --gr-muted: #64748b;
        --gr-primary: #2563eb;
        --gr-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--gr-text);
        font-family: inherit;
    }

    /* Header Card */
    .gr-header-card {
        background: var(--gr-surface);
        border: 1px solid var(--gr-border);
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

    .gr-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .gr-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--gr-text);
    }

    .gr-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--gr-muted);
    }

    .gr-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Buttons */
    .gr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .gr-btn-primary {
        background: var(--gr-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .gr-btn-primary:hover {
        background: var(--gr-primary-hover);
    }

    .gr-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .gr-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Server Filter Card */
    .gr-filter-card {
        background: var(--gr-surface);
        border: 1px solid var(--gr-border);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .gr-filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 14px;
        align-items: end;
        margin: 0;
    }

    .gr-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .gr-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .gr-select,
    .gr-input {
        width: 100%;
        padding: 8.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--gr-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .gr-select:focus,
    .gr-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .gr-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Summary Strip */
    .gr-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .gr-stat-card {
        background: var(--gr-surface);
        border: 1px solid var(--gr-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .gr-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--gr-muted);
    }

    .gr-stat-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
    }

    .gr-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--gr-text);
        font-variant-numeric: tabular-nums;
    }

    .gr-stat-sub {
        font-size: 12px;
        font-weight: 600;
        color: #15803d;
        background: #dcfce7;
        padding: 1px 7px;
        border-radius: 999px;
    }

    /* Main Table Card */
    .gr-table-card {
        background: var(--gr-surface);
        border: 1px solid var(--gr-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Client Search Toolbar */
    .gr-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--gr-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .gr-toolbar-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .gr-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .gr-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .gr-search-input {
        padding-left: 33px;
    }

    .gr-result-count {
        font-size: 12.5px;
        color: var(--gr-muted);
        white-space: nowrap;
    }

    /* Table */
    .gr-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .gr-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1120px;
        font-size: 13px;
    }

    .gr-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 11px 12px;
        text-align: left;
        border-bottom: 1px solid var(--gr-border);
        white-space: nowrap;
    }

    .gr-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--gr-text);
    }

    .gr-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .gr-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .gr-table tbody tr:last-child td {
        border-bottom: none;
    }

    .gr-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }

    .gr-num-strong {
        font-weight: 700;
        color: #0f172a;
    }

    .gr-center {
        text-align: center !important;
    }

    /* Stacked Cell Info */
    .gr-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .gr-cell-secondary {
        font-size: 11.5px;
        color: var(--gr-muted);
        display: block;
        margin-top: 2px;
    }

    .gr-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 11.5px;
        padding: 2px 7px;
        border-radius: 5px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    /* Remark Badges */
    .gr-remark {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .gr-remark-passed {
        background: #dcfce7;
        color: #15803d;
    }

    .gr-remark-failed {
        background: #fee2e2;
        color: #b91c1c;
    }

    .gr-remark-warning {
        background: #fef3c7;
        color: #b45309;
    }

    .gr-remark-neutral {
        background: #f1f5f9;
        color: #64748b;
        font-weight: 500;
    }

    .gr-na {
        color: #94a3b8;
        font-size: 12px;
    }

    /* Empty State */
    .gr-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--gr-muted);
    }

    .gr-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .gr-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--gr-text);
    }

    .gr-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print-Only Report Banner */
    .gr-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .gr-wrapper {
            padding: 12px;
        }
        .gr-header-card {
            padding: 16px;
        }
    }

    @media print {
        nav,
        .gr-header-card,
        .gr-filter-card,
        .gr-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            color: #000000 !important;
            background: #ffffff !important;
        }

        .gr-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .gr-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .gr-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .gr-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .gr-stats-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 10px !important;
        }

        .gr-stat-card {
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
            padding: 6px 10px !important;
        }

        .gr-stat-value {
            font-size: 14px !important;
        }

        .gr-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .gr-table-wrapper {
            overflow: visible !important;
        }

        .gr-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .gr-table th,
        .gr-table td {
            font-size: 8.5px !important;
            padding: 4px 5px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .gr-cell-secondary {
            font-size: 7.5px !important;
        }

        .gr-pill,
        .gr-remark {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 8.5px !important;
            color: #000000 !important;
        }
    }
</style>

<div class="gr-wrapper">

    <!-- Print-Only Official Header -->
    <div class="gr-print-header">
        <h1>Academic Information System — Student Grade Report</h1>
        <div class="gr-print-meta">
            <strong>School Year:</strong> <?= gradeReportEscape($activeSyLabel) ?> &bull;
            <strong>Semester:</strong> <?= gradeReportEscape($activeSemLabel) ?> &bull;
            <strong>Program:</strong> <?= gradeReportEscape($activeProgLabel) ?> &bull;
            <strong>Generated:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Screen Header -->
    <div class="gr-header-card">
        <div>
            <div class="gr-eyebrow">Academic Reports</div>
            <h2 class="gr-title">Grade Report</h2>
            <p class="gr-subtitle">Filter, review, and print official academic performance records across terms and programs.</p>
        </div>

        <div class="gr-header-actions">
            <button
                type="button"
                onclick="window.print()"
                class="gr-btn gr-btn-primary"
            >
                &#128424; Print Grade Report
            </button>
        </div>
    </div>

    <!-- Server-Side Report Filters -->
    <div class="gr-filter-card">
        <form
            method="GET"
            action="/AIS/reports/grades"
            id="gradeReportFilterForm"
            class="gr-filter-form"
        >
            <div class="gr-field">
                <label class="gr-label" for="school_year_id">School Year</label>
                <select name="school_year_id" id="school_year_id" class="gr-select">
                    <option value="0">All School Years</option>
                    <?php foreach ($schoolYears as $schoolYear): ?>
                        <?php $syId = (int) ($schoolYear['school_year_id'] ?? 0); ?>
                        <option
                            value="<?= $syId ?>"
                            <?= $selectedSchoolYear === $syId ? 'selected' : '' ?>
                        >
                            <?= gradeReportEscape($schoolYear['school_year'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="gr-field">
                <label class="gr-label" for="semester_id">Semester</label>
                <select name="semester_id" id="semester_id" class="gr-select">
                    <option value="0">All Semesters</option>
                    <?php foreach ($semesters as $semester): ?>
                        <?php $semId = (int) ($semester['semester_id'] ?? 0); ?>
                        <option
                            value="<?= $semId ?>"
                            <?= $selectedSemester === $semId ? 'selected' : '' ?>
                        >
                            <?= gradeReportEscape($semester['semester_name'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="gr-field">
                <label class="gr-label" for="program_id">Program</label>
                <select name="program_id" id="program_id" class="gr-select">
                    <option value="0">All Programs</option>
                    <?php foreach ($programs as $program): ?>
                        <?php $progId = (int) ($program['program_id'] ?? 0); ?>
                        <option
                            value="<?= $progId ?>"
                            <?= $selectedProgram === $progId ? 'selected' : '' ?>
                        >
                            <?= gradeReportEscape($program['program_code'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($hasServerFilters): ?>
                <div class="gr-filter-actions">
                    <a href="/AIS/reports/grades" class="gr-btn gr-btn-outline">
                        Reset Filters
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Summary Strip -->
    <div class="gr-stats-grid">
        <div class="gr-stat-card">
            <span class="gr-stat-label">Total Records</span>
            <div class="gr-stat-row">
                <span class="gr-stat-value"><?= $totalRecords ?></span>
            </div>
        </div>

        <div class="gr-stat-card">
            <span class="gr-stat-label">Graded</span>
            <div class="gr-stat-row">
                <span class="gr-stat-value" style="color:#1d4ed8;"><?= $gradedRecords ?></span>
            </div>
        </div>

        <div class="gr-stat-card">
            <span class="gr-stat-label">Passed</span>
            <div class="gr-stat-row">
                <span class="gr-stat-value" style="color:#15803d;"><?= $passedRecords ?></span>
                <?php if ($passRate !== null): ?>
                    <span class="gr-stat-sub"><?= $passRate ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="gr-stat-card">
            <span class="gr-stat-label">Failed</span>
            <div class="gr-stat-row">
                <span class="gr-stat-value" style="color:#b91c1c;"><?= $failedRecords ?></span>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="gr-table-card">
        <?php if (empty($grades)): ?>

            <div class="gr-empty">
                <div class="gr-empty-icon">&#128202;</div>
                <h3>No Grade Records Found</h3>
                <p>No student grade records matched the selected school year, semester, or program.</p>
            </div>

        <?php else: ?>

            <!-- Instant Client-Side Search & Remarks Filter -->
            <div class="gr-toolbar">
                <div class="gr-toolbar-left">
                    <div class="gr-search-box">
                        <span class="gr-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="grSearchInput"
                            class="gr-input gr-search-input"
                            placeholder="Search student, ID, section, or subject..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="grRemarkFilter" class="gr-select" style="width:auto;" aria-label="Filter by Remarks">
                        <option value="">All Remarks</option>
                        <option value="PASSED">Passed</option>
                        <option value="FAILED">Failed</option>
                        <option value="UNGRADED">Ungraded / N/A</option>
                    </select>
                </div>

                <span id="grResultCount" class="gr-result-count">
                    Showing <?= count($grades) ?> record(s)
                </span>
            </div>

            <div class="gr-table-wrapper">
                <table class="gr-table" id="grReportTable">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Student</th>
                            <th>Program / Sec</th>
                            <th>Year</th>
                            <th>Subject</th>
                            <th class="gr-num">Units</th>
                            <th class="gr-num">Prelim</th>
                            <th class="gr-num">Midterm</th>
                            <th class="gr-num">Final</th>
                            <th class="gr-num">Term Grade</th>
                            <th class="gr-num">Figure</th>
                            <th>Remarks</th>
                            <th>Term</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($grades as $index => $grade): ?>
                            <?php
                            $studentNumber = trim((string) ($grade['student_number'] ?? ''));
                            $studentName = trim(
                                ($grade['last_name'] ?? '') . ', ' .
                                ($grade['first_name'] ?? '') . ' ' .
                                ($grade['middle_name'] ?? '')
                            );
                            $programCode = trim((string) ($grade['program_code'] ?? ''));
                            $sectionCode = trim((string) ($grade['section_code'] ?? ''));
                            $yearLevel = trim((string) ($grade['year_level'] ?? ''));
                            $subjectCode = trim((string) ($grade['subject_code'] ?? ''));
                            $subjectName = trim((string) ($grade['subject_name'] ?? ''));
                            $semesterName = trim((string) ($grade['semester_name'] ?? ''));
                            $schoolYear = trim((string) ($grade['school_year'] ?? ''));

                            $rawRemarks = $grade['remarks'] ?? null;
                            $remarkDisplay = ($rawRemarks !== null && trim((string) $rawRemarks) !== '')
                                ? (string) $rawRemarks
                                : 'N/A';
                            $remarkCategory = gradeReportRemarkCategory($remarkDisplay);

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $programCode . ' ' .
                                $sectionCode . ' ' .
                                $subjectCode . ' ' .
                                $subjectName
                            );
                            ?>

                            <tr
                                data-search="<?= gradeReportEscape($searchHaystack) ?>"
                                data-remark="<?= gradeReportEscape($remarkCategory) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="gr-cell-primary">
                                        <?= gradeReportEscape($studentName) ?>
                                    </span>
                                    <span class="gr-cell-secondary">
                                        <?= gradeReportEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="gr-cell-primary">
                                        <?= gradeReportEscape($programCode) ?>
                                    </span>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="gr-cell-secondary">
                                            <?= gradeReportEscape($sectionCode) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="gr-center">
                                    <?php if ($yearLevel !== ''): ?>
                                        <span class="gr-pill">
                                            <?= gradeReportEscape($yearLevel) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="gr-na">—</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="gr-cell-primary">
                                        <?= gradeReportEscape($subjectCode) ?>
                                    </span>
                                    <span class="gr-cell-secondary">
                                        <?= gradeReportEscape($subjectName) ?>
                                    </span>
                                </td>

                                <td class="gr-num">
                                    <?= gradeReportEscape((string) ($grade['units'] ?? '')) ?>
                                </td>

                                <td class="gr-num">
                                    <?php if (($grade['prelim'] ?? null) !== null): ?>
                                        <?= gradeReportEscape((string) $grade['prelim']) ?>
                                    <?php else: ?>
                                        <span class="gr-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td class="gr-num">
                                    <?php if (($grade['midterm'] ?? null) !== null): ?>
                                        <?= gradeReportEscape((string) $grade['midterm']) ?>
                                    <?php else: ?>
                                        <span class="gr-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td class="gr-num">
                                    <?php if (($grade['final'] ?? null) !== null): ?>
                                        <?= gradeReportEscape((string) $grade['final']) ?>
                                    <?php else: ?>
                                        <span class="gr-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td class="gr-num gr-num-strong">
                                    <?php if (($grade['final_grade'] ?? null) !== null): ?>
                                        <?= gradeReportEscape((string) $grade['final_grade']) ?>
                                    <?php else: ?>
                                        <span class="gr-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td class="gr-num gr-num-strong">
                                    <?php if (($grade['grade_figure'] ?? null) !== null): ?>
                                        <?= gradeReportEscape((string) $grade['grade_figure']) ?>
                                    <?php else: ?>
                                        <span class="gr-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="gr-remark <?= gradeReportRemarkClass($remarkDisplay) ?>">
                                        <?= gradeReportEscape($remarkDisplay) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="gr-cell-primary" style="font-size:12px;">
                                        <?= gradeReportEscape($semesterName) ?>
                                    </span>
                                    <span class="gr-cell-secondary">
                                        <?= gradeReportEscape($schoolYear) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="grNoMatchRow" style="display: none;">
                            <td colspan="13" class="gr-empty" style="padding: 32px;">
                                <strong>No matching records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search term or changing the remarks filter.
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-submit server-side filter dropdowns
    document.querySelectorAll('#gradeReportFilterForm select').forEach(function (select) {
        select.addEventListener('change', function () {
            document.getElementById('gradeReportFilterForm').submit();
        });
    });

    // 2. Instant client-side search & remarks filter
    const searchInput = document.getElementById('grSearchInput');
    const remarkFilter = document.getElementById('grRemarkFilter');
    const table = document.getElementById('grReportTable');
    const resultCount = document.getElementById('grResultCount');
    const noMatchRow = document.getElementById('grNoMatchRow');

    if (!searchInput || !remarkFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterReportRows() {
        const query = searchInput.value.trim().toLowerCase();
        const remark = remarkFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowRemark = row.getAttribute('data-remark') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesRemark = !remark || rowRemark === remark;

            if (matchesSearch && matchesRemark) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} record(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterReportRows);
    remarkFilter.addEventListener('change', filterReportRows);
});
</script>