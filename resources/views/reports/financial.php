<?php
/**
 * @var array<int, array<string, mixed>>|null $financialRecords
 * @var array<int, array<string, mixed>>|null $schoolYears
 * @var array<int, array<string, mixed>>|null $semesters
 * @var array<int, array<string, mixed>>|null $programs
 * @var int|null $totalAssessments
 * @var float|int|null $totalAssessed
 * @var float|int|null $totalCollected
 * @var float|int|null $totalBalance
 * @var int|null $paidCount
 * @var int|null $partialCount
 * @var int|null $unpaidCount
 * @var int|null $selectedSchoolYear
 * @var int|null $selectedSemester
 * @var int|null $selectedProgram
 */

$financialRecords = isset($financialRecords) && is_array($financialRecords) ? $financialRecords : [];
$schoolYears = isset($schoolYears) && is_array($schoolYears) ? $schoolYears : [];
$semesters = isset($semesters) && is_array($semesters) ? $semesters : [];
$programs = isset($programs) && is_array($programs) ? $programs : [];

$totalAssessments = isset($totalAssessments) ? (int) $totalAssessments : count($financialRecords);
$totalAssessed = isset($totalAssessed) ? (float) $totalAssessed : 0.0;
$totalCollected = isset($totalCollected) ? (float) $totalCollected : 0.0;
$totalBalance = isset($totalBalance) ? (float) $totalBalance : 0.0;

$paidCount = isset($paidCount) ? (int) $paidCount : 0;
$partialCount = isset($partialCount) ? (int) $partialCount : 0;
$unpaidCount = isset($unpaidCount) ? (int) $unpaidCount : 0;

$selectedSchoolYear = isset($selectedSchoolYear) ? (int) $selectedSchoolYear : 0;
$selectedSemester = isset($selectedSemester) ? (int) $selectedSemester : 0;
$selectedProgram = isset($selectedProgram) ? (int) $selectedProgram : 0;

function financialEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function financialFormat(float $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function financialStatusClass(string $status): string
{
    return match (strtoupper(trim($status))) {
        'PAID' => 'fr-status-paid',
        'PARTIAL' => 'fr-status-partial',
        default => 'fr-status-unpaid',
    };
}

$collectionRate = $totalAssessed > 0
    ? round(($totalCollected / $totalAssessed) * 100, 1)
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
        $activeProgramLabel = trim(
            ($prog['program_code'] ?? '') . ' - ' . ($prog['program_name'] ?? '')
        );
        break;
    }
}

$hasServerFilters = $selectedSchoolYear > 0 || $selectedSemester > 0 || $selectedProgram > 0;

?>

<style>
    .fr-wrapper {
        --fr-surface: #ffffff;
        --fr-border: #e2e8f0;
        --fr-text: #0f172a;
        --fr-muted: #64748b;
        --fr-primary: #2563eb;
        --fr-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--fr-text);
        font-family: inherit;
    }

    /* Header Card */
    .fr-header-card {
        background: var(--fr-surface);
        border: 1px solid var(--fr-border);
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

    .fr-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .fr-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--fr-text);
    }

    .fr-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--fr-muted);
    }

    /* Buttons */
    .fr-btn {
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

    .fr-btn-primary {
        background: var(--fr-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .fr-btn-primary:hover {
        background: var(--fr-primary-hover);
    }

    .fr-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .fr-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Server Filter Card */
    .fr-filter-card {
        background: var(--fr-surface);
        border: 1px solid var(--fr-border);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .fr-filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
        gap: 14px;
        align-items: end;
        margin: 0;
    }

    .fr-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .fr-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .fr-select,
    .fr-input {
        width: 100%;
        padding: 8.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--fr-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .fr-select:focus,
    .fr-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .fr-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Summary Strip */
    .fr-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }

    .fr-stat-card {
        background: var(--fr-surface);
        border: 1px solid var(--fr-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .fr-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--fr-muted);
    }

    .fr-stat-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        flex-wrap: wrap;
    }

    .fr-stat-value {
        font-size: 21px;
        font-weight: 700;
        color: var(--fr-text);
        font-variant-numeric: tabular-nums;
    }

    .fr-stat-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: #15803d;
        background: #dcfce7;
        padding: 2px 7px;
        border-radius: 999px;
    }

    /* Status Breakdown Bar */
    .fr-status-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }

    .fr-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--fr-surface);
        border: 1px solid var(--fr-border);
        border-radius: 999px;
        padding: 7px 14px;
        font-size: 12.5px;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .fr-status-chip:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }

    .fr-status-chip.is-active {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .fr-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    /* Main Table Card */
    .fr-table-card {
        background: var(--fr-surface);
        border: 1px solid var(--fr-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Client Search Toolbar */
    .fr-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--fr-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .fr-toolbar-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .fr-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .fr-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .fr-search-input {
        padding-left: 33px;
    }

    .fr-result-count {
        font-size: 12.5px;
        color: var(--fr-muted);
        white-space: nowrap;
    }

    /* Table */
    .fr-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .fr-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1020px;
        font-size: 13.5px;
    }

    .fr-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--fr-border);
        white-space: nowrap;
    }

    .fr-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--fr-text);
    }

    .fr-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .fr-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .fr-table tbody tr:last-child td {
        border-bottom: none;
    }

    .fr-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
        white-space: nowrap;
    }

    .fr-num-paid {
        font-weight: 700;
        color: #15803d;
    }

    .fr-num-balance {
        font-weight: 700;
        color: #b91c1c;
    }

    .fr-num-zero {
        color: #94a3b8;
    }

    /* Stacked Cell Info */
    .fr-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .fr-cell-secondary {
        font-size: 12px;
        color: var(--fr-muted);
        display: block;
        margin-top: 2px;
    }

    .fr-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 11.5px;
        padding: 2.5px 7px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .fr-program-pill {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    /* Status Badges */
    .fr-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .fr-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .fr-status-paid {
        background: #dcfce7;
        color: #15803d;
    }

    .fr-status-partial {
        background: #fef3c7;
        color: #b45309;
    }

    .fr-status-unpaid {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Empty State */
    .fr-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--fr-muted);
    }

    .fr-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .fr-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--fr-text);
    }

    .fr-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print-Only Header */
    .fr-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .fr-wrapper {
            padding: 12px;
        }
        .fr-header-card {
            padding: 16px;
        }
    }

    @media print {
        nav,
        .fr-header-card,
        .fr-filter-card,
        .fr-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }

        .fr-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .fr-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .fr-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .fr-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .fr-stats-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 8px !important;
        }

        .fr-stat-card {
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
            padding: 6px 10px !important;
        }

        .fr-stat-value {
            font-size: 13px !important;
        }

        .fr-status-bar {
            margin-bottom: 10px !important;
            gap: 8px !important;
        }

        .fr-status-chip {
            box-shadow: none !important;
            padding: 4px 10px !important;
            font-size: 10px !important;
        }

        .fr-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .fr-table-wrapper {
            overflow: visible !important;
        }

        .fr-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .fr-table th,
        .fr-table td {
            font-size: 8.5px !important;
            padding: 4px 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .fr-pill,
        .fr-badge {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 8.5px !important;
            color: #000000 !important;
        }

        .fr-badge::before {
            display: none !important;
        }
    }
</style>

<div class="fr-wrapper">

    <!-- Print-Only Official Report Header -->
    <div class="fr-print-header">
        <h1>Academic Information System — Financial Report</h1>
        <div class="fr-print-meta">
            <strong>School Year:</strong> <?= financialEscape($activeSyLabel) ?> &bull;
            <strong>Semester:</strong> <?= financialEscape($activeSemLabel) ?> &bull;
            <strong>Program:</strong> <?= financialEscape($activeProgramLabel) ?> &bull;
            <strong>Generated:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Screen Header -->
    <div class="fr-header-card">
        <div>
            <div class="fr-eyebrow">Billing &amp; Financial Reports</div>
            <h2 class="fr-title">Financial Report</h2>
            <p class="fr-subtitle">Comprehensive summary of student assessments, collections, and outstanding balances.</p>
        </div>

        <button
            type="button"
            onclick="window.print()"
            class="fr-btn fr-btn-primary"
        >
            &#128424; Print Financial Report
        </button>
    </div>

    <!-- Server-Side Filters -->
    <div class="fr-filter-card">
        <form
            method="GET"
            action="/AIS/reports/financial"
            class="fr-filter-form"
            id="financialFilterForm"
        >
            <div class="fr-field">
                <label class="fr-label" for="school_year_id">School Year</label>
                <select name="school_year_id" id="school_year_id" class="fr-select">
                    <option value="0">All School Years</option>
                    <?php foreach ($schoolYears as $sy): ?>
                        <?php $syId = (int) ($sy['school_year_id'] ?? 0); ?>
                        <option
                            value="<?= $syId ?>"
                            <?= $selectedSchoolYear === $syId ? 'selected' : '' ?>
                        >
                            <?= financialEscape($sy['school_year'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="fr-field">
                <label class="fr-label" for="semester_id">Semester</label>
                <select name="semester_id" id="semester_id" class="fr-select">
                    <option value="0">All Semesters</option>
                    <?php foreach ($semesters as $sem): ?>
                        <?php $semId = (int) ($sem['semester_id'] ?? 0); ?>
                        <option
                            value="<?= $semId ?>"
                            <?= $selectedSemester === $semId ? 'selected' : '' ?>
                        >
                            <?= financialEscape($sem['semester_name'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="fr-field">
                <label class="fr-label" for="program_id">Program</label>
                <select name="program_id" id="program_id" class="fr-select">
                    <option value="0">All Programs</option>
                    <?php foreach ($programs as $program): ?>
                        <?php $progId = (int) ($program['program_id'] ?? 0); ?>
                        <option
                            value="<?= $progId ?>"
                            <?= $selectedProgram === $progId ? 'selected' : '' ?>
                        >
                            <?= financialEscape(
                                ($program['program_code'] ?? '') . ' - ' .
                                ($program['program_name'] ?? '')
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($hasServerFilters): ?>
                <div class="fr-filter-actions">
                    <a href="/AIS/reports/financial" class="fr-btn fr-btn-outline">
                        Reset Filters
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Primary Financial Summary Cards -->
    <div class="fr-stats-grid">
        <div class="fr-stat-card">
            <span class="fr-stat-label">Total Assessments</span>
            <div class="fr-stat-row">
                <span class="fr-stat-value"><?= number_format($totalAssessments) ?></span>
            </div>
        </div>

        <div class="fr-stat-card">
            <span class="fr-stat-label">Total Assessed</span>
            <div class="fr-stat-row">
                <span class="fr-stat-value"><?= financialFormat($totalAssessed) ?></span>
            </div>
        </div>

        <div class="fr-stat-card">
            <span class="fr-stat-label">Total Collected</span>
            <div class="fr-stat-row">
                <span class="fr-stat-value" style="color:#15803d;">
                    <?= financialFormat($totalCollected) ?>
                </span>
                <?php if ($collectionRate !== null): ?>
                    <span class="fr-stat-pill"><?= $collectionRate ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="fr-stat-card">
            <span class="fr-stat-label">Outstanding Balance</span>
            <div class="fr-stat-row">
                <span class="fr-stat-value" style="color:#b91c1c;">
                    <?= financialFormat($totalBalance) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Interactive Payment Status Breakdown -->
    <div class="fr-status-bar">
        <button type="button" class="fr-status-chip is-active" data-quick-status="">
            <span>All Records:</span>
            <strong><?= number_format($totalAssessments) ?></strong>
        </button>

        <button type="button" class="fr-status-chip" data-quick-status="PAID">
            <span class="fr-dot" style="background:#16a34a;"></span>
            <span>Paid:</span>
            <strong><?= number_format($paidCount) ?></strong>
        </button>

        <button type="button" class="fr-status-chip" data-quick-status="PARTIAL">
            <span class="fr-dot" style="background:#d97706;"></span>
            <span>Partial:</span>
            <strong><?= number_format($partialCount) ?></strong>
        </button>

        <button type="button" class="fr-status-chip" data-quick-status="UNPAID">
            <span class="fr-dot" style="background:#dc2626;"></span>
            <span>Unpaid:</span>
            <strong><?= number_format($unpaidCount) ?></strong>
        </button>
    </div>

    <!-- Financial Records Table Card -->
    <div class="fr-table-card">
        <?php if (empty($financialRecords)): ?>

            <div class="fr-empty">
                <div class="fr-empty-icon">&#128202;</div>
                <h3>No Financial Records Found</h3>
                <p>No assessment or payment records matched the selected school year, semester, or program filters.</p>
            </div>

        <?php else: ?>

            <!-- Instant Search & Status Filter Toolbar -->
            <div class="fr-toolbar">
                <div class="fr-toolbar-left">
                    <div class="fr-search-box">
                        <span class="fr-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="frSearchInput"
                            class="fr-input fr-search-input"
                            placeholder="Search student number, name, program, or section..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="frStatusFilter" class="fr-select" style="width:auto;min-width:155px;" aria-label="Filter by Status">
                        <option value="">All Statuses</option>
                        <option value="PAID">Paid</option>
                        <option value="PARTIAL">Partial</option>
                        <option value="UNPAID">Unpaid</option>
                    </select>
                </div>

                <span id="frResultCount" class="fr-result-count">
                    Showing <?= count($financialRecords) ?> record(s)
                </span>
            </div>

            <div class="fr-table-wrapper">
                <table class="fr-table" id="frFinancialTable">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Student</th>
                            <th>Program / Year / Section</th>
                            <th>Academic Term</th>
                            <th>Assessment Date</th>
                            <th class="fr-num">Assessed Amount</th>
                            <th class="fr-num">Amount Paid</th>
                            <th class="fr-num">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($financialRecords as $index => $record): ?>
                            <?php
                            $assessed = (float) ($record['total_amount'] ?? 0);
                            $paid = (float) ($record['total_paid'] ?? 0);
                            $balance = (float) ($record['remaining_balance'] ?? 0);
                            $displayBalance = max(0, $balance);

                            if ($balance <= 0) {
                                $status = 'PAID';
                            } elseif ($paid > 0) {
                                $status = 'PARTIAL';
                            } else {
                                $status = 'UNPAID';
                            }

                            $studentNumber = trim((string) ($record['student_number'] ?? ''));
                            $fullName = trim(
                                ($record['first_name'] ?? '') . ' ' .
                                ($record['middle_name'] ?? '') . ' ' .
                                ($record['last_name'] ?? '')
                            );
                            $programCode = trim((string) ($record['program_code'] ?? ''));
                            $yearLevel = trim((string) ($record['year_level'] ?? ''));
                            $sectionCode = trim((string) ($record['section_code'] ?? ''));
                            $schoolYear = trim((string) ($record['school_year'] ?? ''));
                            $semesterName = trim((string) ($record['semester_name'] ?? ''));

                            $rawDate = trim((string) ($record['assessment_date'] ?? ''));
                            $dateTs = $rawDate !== '' ? strtotime($rawDate) : false;

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $fullName . ' ' .
                                $programCode . ' ' .
                                $yearLevel . ' ' .
                                $sectionCode . ' ' .
                                $schoolYear . ' ' .
                                $semesterName . ' ' .
                                $status
                            );
                            ?>

                            <tr
                                data-search="<?= financialEscape($searchHaystack) ?>"
                                data-status="<?= financialEscape($status) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="fr-cell-primary">
                                        <?= financialEscape($fullName) ?>
                                    </span>
                                    <span class="fr-cell-secondary">
                                        <?= financialEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;align-items:center;">
                                        <?php if ($programCode !== ''): ?>
                                            <span class="fr-pill fr-program-pill">
                                                <?= financialEscape($programCode) ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($yearLevel !== ''): ?>
                                            <span class="fr-pill">
                                                Yr <?= financialEscape($yearLevel) ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($sectionCode !== ''): ?>
                                            <span class="fr-pill">
                                                <?= financialEscape($sectionCode) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="fr-cell-primary" style="font-size:13px;">
                                        <?= financialEscape($schoolYear) ?>
                                    </span>
                                    <span class="fr-cell-secondary">
                                        <?= financialEscape($semesterName) ?>
                                    </span>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($dateTs !== false): ?>
                                        <span class="fr-cell-primary" style="font-size:13px;font-weight:500;">
                                            <?= date('M d, Y', $dateTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="fr-num-zero">
                                            <?= financialEscape($rawDate !== '' ? $rawDate : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="fr-num">
                                    <?= financialFormat($assessed) ?>
                                </td>

                                <td class="fr-num <?= $paid > 0 ? 'fr-num-paid' : 'fr-num-zero' ?>">
                                    <?= financialFormat($paid) ?>
                                </td>

                                <td class="fr-num <?= $displayBalance > 0 ? 'fr-num-balance' : 'fr-num-zero' ?>">
                                    <?= financialFormat($displayBalance) ?>
                                </td>

                                <td>
                                    <span class="fr-badge <?= financialStatusClass($status) ?>">
                                        <?= financialEscape($status) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="frNoMatchRow" style="display: none;">
                            <td colspan="9" class="fr-empty" style="padding: 32px;">
                                <strong>No matching financial records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the status filter.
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
    document.querySelectorAll('#financialFilterForm select').forEach(function (select) {
        select.addEventListener('change', function () {
            document.getElementById('financialFilterForm').submit();
        });
    });

    // 2. Client-side search & status filter
    const searchInput = document.getElementById('frSearchInput');
    const statusFilter = document.getElementById('frStatusFilter');
    const quickChips = Array.from(document.querySelectorAll('.fr-status-chip'));
    const table = document.getElementById('frFinancialTable');
    const resultCount = document.getElementById('frResultCount');
    const noMatchRow = document.getElementById('frNoMatchRow');

    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function syncQuickChips(activeStatus) {
        quickChips.forEach(function (chip) {
            const chipStatus = chip.getAttribute('data-quick-status') || '';
            chip.classList.toggle('is-active', chipStatus === activeStatus);
        });
    }

    function filterFinancialRecords() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const status = statusFilter ? statusFilter.value : '';
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowStatus = row.getAttribute('data-status') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesStatus = !status || rowStatus === status;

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

        syncQuickChips(status);
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterFinancialRecords);
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', filterFinancialRecords);
    }

    quickChips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            const targetStatus = chip.getAttribute('data-quick-status') || '';
            if (statusFilter) {
                statusFilter.value = targetStatus;
            }
            filterFinancialRecords();
        });
    });
});
</script>