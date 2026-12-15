<?php
/**
 * @var array<int, array<string, mixed>>|null $programs
 * @var array<int, array<string, mixed>>|null $students
 * @var int|null $totalStudents
 * @var int|null $selectedProgram
 * @var int|string|null $selectedYearLevel
 * @var string|null $selectedStatus
 */

$programs = isset($programs) && is_array($programs) ? $programs : [];
$students = isset($students) && is_array($students) ? $students : [];
$totalStudents = isset($totalStudents) ? (int) $totalStudents : count($students);

$selectedProgram = isset($selectedProgram) ? (int) $selectedProgram : 0;
$selectedYearLevel = isset($selectedYearLevel) ? (string) $selectedYearLevel : '';
$selectedStatus = isset($selectedStatus) ? (string) $selectedStatus : '';

function masterlistEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function masterlistStatusClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'regular' => 'ml-status-regular',
        'irregular' => 'ml-status-irregular',
        'graduated' => 'ml-status-graduated',
        'transferred' => 'ml-status-transferred',
        'inactive' => 'ml-status-inactive',
        default => 'ml-status-neutral',
    };
}

// Compute status breakdown from loaded students
$regularCount = 0;
$irregularCount = 0;
$otherStatusCount = 0;

foreach ($students as $st) {
    $s = strtolower(trim((string) ($st['student_status'] ?? '')));
    if ($s === 'regular') {
        $regularCount++;
    } elseif ($s === 'irregular') {
        $irregularCount++;
    } else {
        $otherStatusCount++;
    }
}

// Resolve active filter labels for print header
$activeProgramLabel = 'All Programs';
foreach ($programs as $prog) {
    if ((int) ($prog['program_id'] ?? 0) === $selectedProgram) {
        $activeProgramLabel = (string) ($prog['program_code'] ?? $activeProgramLabel);
        break;
    }
}

$activeYearLabel = $selectedYearLevel !== ''
    ? 'Year ' . $selectedYearLevel
    : 'All Year Levels';

$activeStatusLabel = $selectedStatus !== ''
    ? ucfirst($selectedStatus)
    : 'All Statuses';

$hasServerFilters = $selectedProgram > 0 || $selectedYearLevel !== '' || $selectedStatus !== '';

?>

<style>
    .ml-wrapper {
        --ml-surface: #ffffff;
        --ml-border: #e2e8f0;
        --ml-text: #0f172a;
        --ml-muted: #64748b;
        --ml-primary: #2563eb;
        --ml-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--ml-text);
        font-family: inherit;
    }

    /* Header Card */
    .ml-header-card {
        background: var(--ml-surface);
        border: 1px solid var(--ml-border);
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

    .ml-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ml-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ml-text);
    }

    .ml-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ml-muted);
    }

    .ml-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Buttons */
    .ml-btn {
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

    .ml-btn-primary {
        background: var(--ml-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ml-btn-primary:hover {
        background: var(--ml-primary-hover);
    }

    .ml-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ml-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Server Filter Card */
    .ml-filter-card {
        background: var(--ml-surface);
        border: 1px solid var(--ml-border);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .ml-filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 14px;
        align-items: end;
        margin: 0;
    }

    .ml-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .ml-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .ml-select,
    .ml-input {
        width: 100%;
        padding: 8.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--ml-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .ml-select:focus,
    .ml-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ml-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Summary Strip */
    .ml-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .ml-stat-card {
        background: var(--ml-surface);
        border: 1px solid var(--ml-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .ml-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--ml-muted);
    }

    .ml-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--ml-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .ml-table-card {
        background: var(--ml-surface);
        border: 1px solid var(--ml-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Client Search Toolbar */
    .ml-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--ml-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .ml-search-box {
        position: relative;
        flex: 1 1 260px;
        max-width: 380px;
    }

    .ml-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ml-search-input {
        padding-left: 33px;
    }

    .ml-result-count {
        font-size: 12.5px;
        color: var(--ml-muted);
        white-space: nowrap;
    }

    /* Table */
    .ml-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .ml-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 960px;
        font-size: 13.5px;
    }

    .ml-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--ml-border);
        white-space: nowrap;
    }

    .ml-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--ml-text);
    }

    .ml-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .ml-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .ml-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ml-center {
        text-align: center !important;
    }

    /* Stacked Cell Info */
    .ml-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .ml-cell-secondary {
        font-size: 12px;
        color: var(--ml-muted);
        display: block;
        margin-top: 2px;
    }

    .ml-student-num {
        font-weight: 700;
        color: #1e3a8a;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .ml-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .ml-program-pill {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .ml-na {
        color: #94a3b8;
        font-size: 12.5px;
    }

    /* Status Badges */
    .ml-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .ml-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .ml-status-regular {
        background: #dcfce7;
        color: #15803d;
    }

    .ml-status-irregular {
        background: #fef3c7;
        color: #b45309;
    }

    .ml-status-graduated {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .ml-status-transferred {
        background: #f3e8ff;
        color: #7e22ce;
    }

    .ml-status-inactive {
        background: #fee2e2;
        color: #b91c1c;
    }

    .ml-status-neutral {
        background: #f1f5f9;
        color: #475569;
    }

    /* Empty State */
    .ml-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--ml-muted);
    }

    .ml-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .ml-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--ml-text);
    }

    .ml-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print-Only Report Header */
    .ml-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .ml-wrapper {
            padding: 12px;
        }
        .ml-header-card {
            padding: 16px;
        }
    }

    @media print {
        nav,
        .ml-header-card,
        .ml-filter-card,
        .ml-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
        }

        .ml-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .ml-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .ml-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .ml-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .ml-stats-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 10px !important;
        }

        .ml-stat-card {
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
            padding: 6px 10px !important;
        }

        .ml-stat-value {
            font-size: 14px !important;
        }

        .ml-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .ml-table-wrapper {
            overflow: visible !important;
        }

        .ml-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .ml-table th,
        .ml-table td {
            font-size: 9px !important;
            padding: 5px 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .ml-pill,
        .ml-badge {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 9px !important;
            color: #000000 !important;
        }

        .ml-badge::before {
            display: none !important;
        }
    }
</style>

<div class="ml-wrapper">

    <!-- Print-Only Official Header -->
    <div class="ml-print-header">
        <h1>Academic Information System — Student Masterlist Report</h1>
        <div class="ml-print-meta">
            <strong>Program:</strong> <?= masterlistEscape($activeProgramLabel) ?> &bull;
            <strong>Year Level:</strong> <?= masterlistEscape($activeYearLabel) ?> &bull;
            <strong>Status:</strong> <?= masterlistEscape($activeStatusLabel) ?> &bull;
            <strong>Generated:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Screen Header -->
    <div class="ml-header-card">
        <div>
            <div class="ml-eyebrow">Academic Reports</div>
            <h2 class="ml-title">Student Masterlist Report</h2>
            <p class="ml-subtitle">Complete directory of students filtered by program, year level, and enrollment status.</p>
        </div>

        <div class="ml-header-actions">
            <button
                type="button"
                onclick="window.print()"
                class="ml-btn ml-btn-primary"
            >
                &#128424; Print Masterlist
            </button>
        </div>
    </div>

    <!-- Server-Side Report Filters -->
    <div class="ml-filter-card">
        <form
            method="GET"
            action="/AIS/reports/masterlist"
            class="ml-filter-form"
            id="masterlistFilterForm"
        >
            <div class="ml-field">
                <label class="ml-label" for="program_id">Program</label>
                <select name="program_id" id="program_id" class="ml-select">
                    <option value="0">All Programs</option>
                    <?php foreach ($programs as $program): ?>
                        <?php $progId = (int) ($program['program_id'] ?? 0); ?>
                        <option
                            value="<?= $progId ?>"
                            <?= $selectedProgram === $progId ? 'selected' : '' ?>
                        >
                            <?= masterlistEscape($program['program_code'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ml-field">
                <label class="ml-label" for="year_level">Year Level</label>
                <select name="year_level" id="year_level" class="ml-select">
                    <option value="">All Year Levels</option>
                    <?php for ($year = 1; $year <= 5; $year++): ?>
                        <option
                            value="<?= $year ?>"
                            <?= $selectedYearLevel === (string) $year ? 'selected' : '' ?>
                        >
                            Year <?= $year ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="ml-field">
                <label class="ml-label" for="student_status">Student Status</label>
                <select name="student_status" id="student_status" class="ml-select">
                    <option value="">All Statuses</option>
                    <option value="regular" <?= $selectedStatus === 'regular' ? 'selected' : '' ?>>
                        Regular
                    </option>
                    <option value="irregular" <?= $selectedStatus === 'irregular' ? 'selected' : '' ?>>
                        Irregular
                    </option>
                    <option value="graduated" <?= $selectedStatus === 'graduated' ? 'selected' : '' ?>>
                        Graduated
                    </option>
                    <option value="transferred" <?= $selectedStatus === 'transferred' ? 'selected' : '' ?>>
                        Transferred
                    </option>
                    <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <?php if ($hasServerFilters): ?>
                <div class="ml-filter-actions">
                    <a href="/AIS/reports/masterlist" class="ml-btn ml-btn-outline">
                        Reset Filters
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Summary Strip -->
    <div class="ml-stats-grid">
        <div class="ml-stat-card">
            <span class="ml-stat-label">Total Students</span>
            <span class="ml-stat-value"><?= $totalStudents ?></span>
        </div>

        <div class="ml-stat-card">
            <span class="ml-stat-label">Regular</span>
            <span class="ml-stat-value" style="color:#15803d;"><?= $regularCount ?></span>
        </div>

        <div class="ml-stat-card">
            <span class="ml-stat-label">Irregular</span>
            <span class="ml-stat-value" style="color:#b45309;"><?= $irregularCount ?></span>
        </div>

        <div class="ml-stat-card">
            <span class="ml-stat-label">Graduated / Others</span>
            <span class="ml-stat-value" style="color:#1d4ed8;"><?= $otherStatusCount ?></span>
        </div>
    </div>

    <!-- Table Card -->
    <div class="ml-table-card">
        <?php if (empty($students)): ?>

            <div class="ml-empty">
                <div class="ml-empty-icon">&#128101;</div>
                <h3>No Students Found</h3>
                <p>No student records matched the selected program, year level, or status filters.</p>
            </div>

        <?php else: ?>

            <!-- Instant Client-Side Search Toolbar -->
            <div class="ml-toolbar">
                <div class="ml-search-box">
                    <span class="ml-search-icon">&#128269;</span>
                    <input
                        type="text"
                        id="mlSearchInput"
                        class="ml-input ml-search-input"
                        placeholder="Search student number, name, section, email, or contact..."
                        autocomplete="off"
                    >
                </div>

                <span id="mlResultCount" class="ml-result-count">
                    Showing <?= count($students) ?> student(s)
                </span>
            </div>

            <div class="ml-table-wrapper">
                <table class="ml-table" id="mlMasterlistTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student Number</th>
                            <th>Full Name</th>
                            <th>Program</th>
                            <th class="ml-center">Year Level</th>
                            <th>Section</th>
                            <th>Contact Information</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <?php
                            $studentNumber = trim((string) ($student['student_number'] ?? ''));
                            $fullName = trim(
                                ($student['last_name'] ?? '') . ', ' .
                                ($student['first_name'] ?? '') . ' ' .
                                ($student['middle_name'] ?? '')
                            );
                            $programCode = trim((string) ($student['program_code'] ?? ''));
                            $yearLevel = trim((string) ($student['year_level'] ?? ''));
                            $sectionCode = trim((string) ($student['section_code'] ?? ''));
                            $email = trim((string) ($student['email'] ?? ''));
                            $contactNumber = trim((string) ($student['contact_number'] ?? ''));
                            $rawStatus = trim((string) ($student['student_status'] ?? ''));
                            $statusDisplay = $rawStatus !== '' ? ucfirst($rawStatus) : 'Unknown';

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $fullName . ' ' .
                                $programCode . ' ' .
                                $sectionCode . ' ' .
                                $email . ' ' .
                                $contactNumber . ' ' .
                                $statusDisplay
                            );
                            ?>

                            <tr data-search="<?= masterlistEscape($searchHaystack) ?>">
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="ml-student-num">
                                        <?= masterlistEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="ml-cell-primary">
                                        <?= masterlistEscape($fullName) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($programCode !== ''): ?>
                                        <span class="ml-pill ml-program-pill">
                                            <?= masterlistEscape($programCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="ml-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td class="ml-center">
                                    <?php if ($yearLevel !== ''): ?>
                                        <span class="ml-pill">
                                            Year <?= masterlistEscape($yearLevel) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="ml-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="ml-pill">
                                            <?= masterlistEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="ml-na">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($email !== ''): ?>
                                        <span class="ml-cell-primary" style="font-size:13px;font-weight:500;">
                                            <?= masterlistEscape($email) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="ml-na">No email</span>
                                    <?php endif; ?>

                                    <?php if ($contactNumber !== ''): ?>
                                        <span class="ml-cell-secondary">
                                            <?= masterlistEscape($contactNumber) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="ml-badge <?= masterlistStatusClass($rawStatus) ?>">
                                        <?= masterlistEscape($statusDisplay) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="mlNoMatchRow" style="display: none;">
                            <td colspan="8" class="ml-empty" style="padding: 32px;">
                                <strong>No matching student records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input to view all filtered students.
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
    document.querySelectorAll('#masterlistFilterForm select').forEach(function (select) {
        select.addEventListener('change', function () {
            document.getElementById('masterlistFilterForm').submit();
        });
    });

    // 2. Instant client-side search filter
    const searchInput = document.getElementById('mlSearchInput');
    const table = document.getElementById('mlMasterlistTable');
    const resultCount = document.getElementById('mlResultCount');
    const noMatchRow = document.getElementById('mlNoMatchRow');

    if (!searchInput || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    searchInput.addEventListener('input', function () {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            if (!query || rowSearch.includes(query)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} student(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    });
});
</script>