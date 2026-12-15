<?php
/**
 * @var array<int, array<string, mixed>>|null $schoolYears
 * @var array<int, array<string, mixed>>|null $semesters
 * @var array<int, array<string, mixed>>|null $programs
 * @var array<int, array<string, mixed>>|null $enrollments
 * @var int|null $totalEnrollments
 * @var int|null $approved
 * @var int|null $pending
 * @var int|null $rejected
 * @var int|null $cancelled
 * @var int|null $selectedSchoolYear
 * @var int|null $selectedSemester
 * @var int|null $selectedProgram
 * @var string|null $selectedStatus
 */

$schoolYears = isset($schoolYears) && is_array($schoolYears) ? $schoolYears : [];
$semesters = isset($semesters) && is_array($semesters) ? $semesters : [];
$programs = isset($programs) && is_array($programs) ? $programs : [];
$enrollments = isset($enrollments) && is_array($enrollments) ? $enrollments : [];

$totalEnrollments = isset($totalEnrollments) ? (int) $totalEnrollments : count($enrollments);
$approved = isset($approved) ? (int) $approved : 0;
$pending = isset($pending) ? (int) $pending : 0;
$rejected = isset($rejected) ? (int) $rejected : 0;
$cancelled = isset($cancelled) ? (int) $cancelled : 0;

$selectedSchoolYear = isset($selectedSchoolYear) ? (int) $selectedSchoolYear : 0;
$selectedSemester = isset($selectedSemester) ? (int) $selectedSemester : 0;
$selectedProgram = isset($selectedProgram) ? (int) $selectedProgram : 0;
$selectedStatus = isset($selectedStatus) ? (string) $selectedStatus : '';

function enrollmentReportEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function enrollmentReportStatusClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'approved' => 'er-status-approved',
        'pending' => 'er-status-pending',
        'rejected' => 'er-status-rejected',
        'cancelled' => 'er-status-cancelled',
        default => 'er-status-neutral',
    };
}

$approvalRate = $totalEnrollments > 0
    ? round(($approved / $totalEnrollments) * 100, 1)
    : null;

// Resolve active filter labels for print header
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

$activeProgramLabel = 'All Programs';
foreach ($programs as $prog) {
    if ((int) ($prog['program_id'] ?? 0) === $selectedProgram) {
        $activeProgramLabel = (string) ($prog['program_code'] ?? $activeProgramLabel);
        break;
    }
}

$activeStatusLabel = $selectedStatus !== ''
    ? ucfirst($selectedStatus)
    : 'All Statuses';

$hasServerFilters = $selectedSchoolYear > 0
    || $selectedSemester > 0
    || $selectedProgram > 0
    || $selectedStatus !== '';

?>

<style>
    .er-wrapper {
        --er-surface: #ffffff;
        --er-border: #e2e8f0;
        --er-text: #0f172a;
        --er-muted: #64748b;
        --er-primary: #2563eb;
        --er-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--er-text);
        font-family: inherit;
    }

    /* Header Card */
    .er-header-card {
        background: var(--er-surface);
        border: 1px solid var(--er-border);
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

    .er-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .er-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--er-text);
    }

    .er-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--er-muted);
    }

    /* Buttons */
    .er-btn {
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

    .er-btn-primary {
        background: var(--er-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .er-btn-primary:hover {
        background: var(--er-primary-hover);
    }

    .er-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .er-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Server Filter Card */
    .er-filter-card {
        background: var(--er-surface);
        border: 1px solid var(--er-border);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .er-filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
        align-items: end;
        margin: 0;
    }

    .er-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .er-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .er-select,
    .er-input {
        width: 100%;
        padding: 8.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--er-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .er-select:focus,
    .er-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .er-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Interactive Summary Strip */
    .er-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .er-stat-card {
        background: var(--er-surface);
        border: 1px solid var(--er-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        text-align: left;
        cursor: pointer;
        transition: all 0.15s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        font-family: inherit;
    }

    .er-stat-card:hover {
        border-color: #94a3b8;
        transform: translateY(-1px);
    }

    .er-stat-card.is-active {
        border-color: #2563eb;
        background: #f8fafc;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
    }

    .er-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--er-muted);
    }

    .er-stat-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        flex-wrap: wrap;
    }

    .er-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--er-text);
        font-variant-numeric: tabular-nums;
    }

    .er-stat-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: #15803d;
        background: #dcfce7;
        padding: 2px 7px;
        border-radius: 999px;
    }

    /* Main Table Card */
    .er-table-card {
        background: var(--er-surface);
        border: 1px solid var(--er-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Client Search Toolbar */
    .er-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--er-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .er-search-box {
        position: relative;
        flex: 1 1 260px;
        max-width: 380px;
    }

    .er-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .er-search-input {
        padding-left: 33px;
    }

    .er-result-count {
        font-size: 12.5px;
        color: var(--er-muted);
        white-space: nowrap;
    }

    /* Table */
    .er-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .er-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 920px;
        font-size: 13.5px;
    }

    .er-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--er-border);
        white-space: nowrap;
    }

    .er-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--er-text);
    }

    .er-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .er-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .er-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Stacked Cell Info */
    .er-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .er-cell-secondary {
        font-size: 12px;
        color: var(--er-muted);
        display: block;
        margin-top: 2px;
    }

    .er-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 11.5px;
        padding: 2.5px 7.5px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .er-program-pill {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    /* Status Badges */
    .er-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .er-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .er-status-approved {
        background: #dcfce7;
        color: #15803d;
    }

    .er-status-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .er-status-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .er-status-cancelled {
        background: #f1f5f9;
        color: #475569;
    }

    .er-status-neutral {
        background: #f1f5f9;
        color: #475569;
    }

    /* Empty State */
    .er-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--er-muted);
    }

    .er-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .er-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--er-text);
    }

    .er-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print-Only Header */
    .er-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .er-wrapper {
            padding: 12px;
        }
        .er-header-card {
            padding: 16px;
        }
    }

    @media print {
        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        nav,
        header,
        footer,
        .er-header-card,
        .er-filter-card,
        .er-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }

        .er-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .er-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .er-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .er-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .er-stats-grid {
            display: grid !important;
            grid-template-columns: repeat(5, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 10px !important;
        }

        .er-stat-card {
            display: flex !important;
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
            padding: 6px 10px !important;
        }

        .er-stat-value {
            font-size: 14px !important;
        }

        .er-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .er-table-wrapper {
            overflow: visible !important;
        }

        .er-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .er-table th,
        .er-table td {
            font-size: 9px !important;
            padding: 5px 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .er-pill,
        .er-badge {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 9px !important;
            color: #000000 !important;
        }

        .er-badge::before {
            display: none !important;
        }
    }
</style>

<div class="er-wrapper">

    <!-- Print-Only Official Report Header -->
    <div class="er-print-header">
        <h1>Academic Information System — Student Enrollment Report</h1>
        <div class="er-print-meta">
            <strong>School Year:</strong> <?= enrollmentReportEscape($activeSyLabel) ?> &bull;
            <strong>Semester:</strong> <?= enrollmentReportEscape($activeSemLabel) ?> &bull;
            <strong>Program:</strong> <?= enrollmentReportEscape($activeProgramLabel) ?> &bull;
            <strong>Status:</strong> <?= enrollmentReportEscape($activeStatusLabel) ?> &bull;
            <strong>Generated:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Screen Header -->
    <div class="er-header-card">
        <div>
            <div class="er-eyebrow">Academic Reports</div>
            <h2 class="er-title">Student Enrollment Report</h2>
            <p class="er-subtitle">Enrollment summary and student registration records across academic terms.</p>
        </div>

        <button
            type="button"
            onclick="window.print()"
            class="er-btn er-btn-primary"
        >
            &#128424; Print Report
        </button>
    </div>

    <!-- Server-Side Filters -->
    <div class="er-filter-card">
        <form
            method="GET"
            action="/AIS/reports/enrollment"
            class="er-filter-form"
            id="enrollmentFilterForm"
        >
            <div class="er-field">
                <label class="er-label" for="school_year_id">School Year</label>
                <select name="school_year_id" id="school_year_id" class="er-select">
                    <option value="0">All School Years</option>
                    <?php foreach ($schoolYears as $schoolYear): ?>
                        <?php $syId = (int) ($schoolYear['school_year_id'] ?? 0); ?>
                        <option
                            value="<?= $syId ?>"
                            <?= $selectedSchoolYear === $syId ? 'selected' : '' ?>
                        >
                            <?= enrollmentReportEscape($schoolYear['school_year'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="er-field">
                <label class="er-label" for="semester_id">Semester</label>
                <select name="semester_id" id="semester_id" class="er-select">
                    <option value="0">All Semesters</option>
                    <?php foreach ($semesters as $semester): ?>
                        <?php $semId = (int) ($semester['semester_id'] ?? 0); ?>
                        <option
                            value="<?= $semId ?>"
                            <?= $selectedSemester === $semId ? 'selected' : '' ?>
                        >
                            <?= enrollmentReportEscape($semester['semester_name'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="er-field">
                <label class="er-label" for="program_id">Program</label>
                <select name="program_id" id="program_id" class="er-select">
                    <option value="0">All Programs</option>
                    <?php foreach ($programs as $program): ?>
                        <?php $progId = (int) ($program['program_id'] ?? 0); ?>
                        <option
                            value="<?= $progId ?>"
                            <?= $selectedProgram === $progId ? 'selected' : '' ?>
                        >
                            <?= enrollmentReportEscape($program['program_code'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="er-field">
                <label class="er-label" for="status">Enrollment Status</label>
                <select name="status" id="status" class="er-select">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>
                        Pending
                    </option>
                    <option value="approved" <?= $selectedStatus === 'approved' ? 'selected' : '' ?>>
                        Approved
                    </option>
                    <option value="rejected" <?= $selectedStatus === 'rejected' ? 'selected' : '' ?>>
                        Rejected
                    </option>
                    <option value="cancelled" <?= $selectedStatus === 'cancelled' ? 'selected' : '' ?>>
                        Cancelled
                    </option>
                </select>
            </div>

            <?php if ($hasServerFilters): ?>
                <div class="er-filter-actions">
                    <a href="/AIS/reports/enrollment" class="er-btn er-btn-outline">
                        Reset Filters
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Interactive Summary Strip -->
    <div class="er-stats-grid">
        <button type="button" class="er-stat-card is-active" data-quick-status="">
            <span class="er-stat-label">Total Enrollments</span>
            <div class="er-stat-row">
                <span class="er-stat-value"><?= $totalEnrollments ?></span>
            </div>
        </button>

        <button type="button" class="er-stat-card" data-quick-status="approved">
            <span class="er-stat-label">Approved</span>
            <div class="er-stat-row">
                <span class="er-stat-value" style="color:#15803d;"><?= $approved ?></span>
                <?php if ($approvalRate !== null): ?>
                    <span class="er-stat-pill"><?= $approvalRate ?>%</span>
                <?php endif; ?>
            </div>
        </button>

        <button type="button" class="er-stat-card" data-quick-status="pending">
            <span class="er-stat-label">Pending</span>
            <div class="er-stat-row">
                <span class="er-stat-value" style="color:#b45309;"><?= $pending ?></span>
            </div>
        </button>

        <button type="button" class="er-stat-card" data-quick-status="rejected">
            <span class="er-stat-label">Rejected</span>
            <div class="er-stat-row">
                <span class="er-stat-value" style="color:#b91c1c;"><?= $rejected ?></span>
            </div>
        </button>

        <button type="button" class="er-stat-card" data-quick-status="cancelled">
            <span class="er-stat-label">Cancelled</span>
            <div class="er-stat-row">
                <span class="er-stat-value" style="color:#475569;"><?= $cancelled ?></span>
            </div>
        </button>
    </div>

    <!-- Enrollment Records Table Card -->
    <div class="er-table-card">
        <?php if (empty($enrollments)): ?>

            <div class="er-empty">
                <div class="er-empty-icon">&#128218;</div>
                <h3>No Enrollment Records Found</h3>
                <p>No student enrollment records matched the selected school year, semester, program, or status filters.</p>
            </div>

        <?php else: ?>

            <!-- Instant Client-Side Search Toolbar -->
            <div class="er-toolbar">
                <div class="er-search-box">
                    <span class="er-search-icon">&#128269;</span>
                    <input
                        type="text"
                        id="erSearchInput"
                        class="er-input er-search-input"
                        placeholder="Search student number, name, program, or section..."
                        autocomplete="off"
                    >
                </div>

                <span id="erResultCount" class="er-result-count">
                    Showing <?= count($enrollments) ?> record(s)
                </span>
            </div>

            <div class="er-table-wrapper">
                <table class="er-table" id="erEnrollmentTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Program / Section / Year</th>
                            <th>Academic Term</th>
                            <th>Enrollment Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($enrollments as $index => $enrollment): ?>
                            <?php
                            $studentNumber = trim((string) ($enrollment['student_number'] ?? ''));
                            $middleName = trim((string) ($enrollment['middle_name'] ?? ''));
                            $fullName = trim(
                                ($enrollment['first_name'] ?? '')
                                . ' '
                                . ($middleName !== '' ? $middleName . ' ' : '')
                                . ($enrollment['last_name'] ?? '')
                            );

                            $programCode = trim((string) ($enrollment['program_code'] ?? ''));
                            $sectionCode = trim((string) ($enrollment['section_code'] ?? ''));
                            $yearLevel = (int) ($enrollment['year_level'] ?? 0);
                            $semesterName = trim((string) ($enrollment['semester_name'] ?? ''));
                            $schoolYear = trim((string) ($enrollment['school_year'] ?? ''));

                            $rawDate = trim((string) ($enrollment['enrollment_date'] ?? ''));
                            $dateTs = $rawDate !== '' ? strtotime($rawDate) : false;

                            $rawStatus = trim((string) ($enrollment['enrollment_status'] ?? ''));
                            $statusKey = strtolower($rawStatus);
                            $statusDisplay = $rawStatus !== '' ? ucfirst($rawStatus) : 'Unknown';

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $fullName . ' ' .
                                $programCode . ' ' .
                                $sectionCode . ' ' .
                                $yearLevel . ' ' .
                                $semesterName . ' ' .
                                $schoolYear . ' ' .
                                $statusDisplay
                            );
                            ?>

                            <tr
                                data-search="<?= enrollmentReportEscape($searchHaystack) ?>"
                                data-status="<?= enrollmentReportEscape($statusKey) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="er-cell-primary">
                                        <?= enrollmentReportEscape($fullName) ?>
                                    </span>
                                    <span class="er-cell-secondary">
                                        <?= enrollmentReportEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <div style="display:flex;flex-wrap:wrap;gap:5px;align-items:center;">
                                        <?php if ($programCode !== ''): ?>
                                            <span class="er-pill er-program-pill">
                                                <?= enrollmentReportEscape($programCode) ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($sectionCode !== ''): ?>
                                            <span class="er-pill">
                                                <?= enrollmentReportEscape($sectionCode) ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($yearLevel > 0): ?>
                                            <span class="er-pill">
                                                Year <?= $yearLevel ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="er-cell-primary" style="font-size:13px;">
                                        <?= enrollmentReportEscape($schoolYear) ?>
                                    </span>
                                    <span class="er-cell-secondary">
                                        <?= enrollmentReportEscape($semesterName) ?>
                                    </span>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($dateTs !== false): ?>
                                        <span class="er-cell-primary" style="font-size:13px;font-weight:500;">
                                            <?= date('M d, Y', $dateTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">
                                            <?= enrollmentReportEscape($rawDate !== '' ? $rawDate : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="er-badge <?= enrollmentReportStatusClass($statusKey) ?>">
                                        <?= enrollmentReportEscape($statusDisplay) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="erNoMatchRow" style="display: none;">
                            <td colspan="6" class="er-empty" style="padding: 32px;">
                                <strong>No matching enrollment records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or selecting a different status card.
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
    document.querySelectorAll('#enrollmentFilterForm select').forEach(function (select) {
        select.addEventListener('change', function () {
            document.getElementById('enrollmentFilterForm').submit();
        });
    });

    // 2. Client-side search & summary card quick filter
    const searchInput = document.getElementById('erSearchInput');
    const statCards = Array.from(document.querySelectorAll('.er-stat-card[data-quick-status]'));
    const table = document.getElementById('erEnrollmentTable');
    const resultCount = document.getElementById('erResultCount');
    const noMatchRow = document.getElementById('erNoMatchRow');

    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));
    let activeQuickStatus = '';

    function filterEnrollments() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowStatus = row.getAttribute('data-status') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesStatus = !activeQuickStatus || rowStatus === activeQuickStatus;

            if (matchesSearch && matchesStatus) {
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

    if (searchInput) {
        searchInput.addEventListener('input', filterEnrollments);
    }

    statCards.forEach(function (card) {
        card.addEventListener('click', function () {
            activeQuickStatus = card.getAttribute('data-quick-status') || '';
            statCards.forEach(function (c) {
                c.classList.toggle('is-active', c === card);
            });
            filterEnrollments();
        });
    });
});
</script>