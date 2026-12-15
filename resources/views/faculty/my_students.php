<?php
/**
 * @var array<int, array<string, mixed>>|null $students
 */

$students = isset($students) && is_array($students) ? $students : [];

function facultyStudentEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function facultyStudentStatusClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'approved' => 'fs-status-approved',
        'pending' => 'fs-status-pending',
        'rejected' => 'fs-status-rejected',
        'cancelled' => 'fs-status-cancelled',
        default => 'fs-status-approved',
    };
}

// Compute summary counts & unique filter options
$totalRecords = count($students);
$uniqueStudentNumbers = [];
$uniqueSections = [];
$uniqueSubjects = [];

foreach ($students as $row) {
    $stuNo = trim((string) ($row['student_number'] ?? ''));
    if ($stuNo !== '') {
        $uniqueStudentNumbers[$stuNo] = true;
    }

    $secCode = trim((string) ($row['section_code'] ?? ''));
    if ($secCode !== '') {
        $uniqueSections[$secCode] = $secCode;
    }

    $subCode = trim((string) ($row['subject_code'] ?? ''));
    $subName = trim((string) ($row['subject_name'] ?? ''));
    if ($subCode !== '') {
        $uniqueSubjects[$subCode] = $subName !== ''
            ? $subCode . ' - ' . $subName
            : $subCode;
    }
}

ksort($uniqueSections);
ksort($uniqueSubjects);

$uniqueStudentCount = count($uniqueStudentNumbers) > 0
    ? count($uniqueStudentNumbers)
    : $totalRecords;

?>

<style>
    .fs-wrapper {
        --fs-surface: #ffffff;
        --fs-border: #e2e8f0;
        --fs-text: #0f172a;
        --fs-muted: #64748b;
        --fs-primary: #2563eb;
        --fs-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--fs-text);
        font-family: inherit;
    }

    /* Header Card */
    .fs-header-card {
        background: var(--fs-surface);
        border: 1px solid var(--fs-border);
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

    .fs-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .fs-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .fs-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--fs-text);
    }

    .fs-total-badge {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-size: 12px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }

    .fs-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--fs-muted);
    }

    /* Buttons */
    .fs-btn {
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

    .fs-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .fs-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Summary Strip */
    .fs-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .fs-stat-card {
        background: var(--fs-surface);
        border: 1px solid var(--fs-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .fs-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--fs-muted);
    }

    .fs-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--fs-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .fs-table-card {
        background: var(--fs-surface);
        border: 1px solid var(--fs-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .fs-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--fs-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .fs-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .fs-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .fs-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .fs-input,
    .fs-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--fs-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .fs-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .fs-input:focus,
    .fs-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .fs-result-count {
        font-size: 12.5px;
        color: var(--fs-muted);
        white-space: nowrap;
    }

    /* Table */
    .fs-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .fs-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 820px;
        font-size: 13.5px;
    }

    .fs-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--fs-border);
        white-space: nowrap;
    }

    .fs-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--fs-text);
    }

    .fs-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .fs-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .fs-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Stacked Cell Info */
    .fs-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .fs-cell-secondary {
        font-size: 12px;
        color: var(--fs-muted);
        display: block;
        margin-top: 2px;
    }

    .fs-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .fs-subject-pill {
        display: inline-block;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
        font-size: 11.5px;
        padding: 2px 7.5px;
        border-radius: 6px;
        border: 1px solid #bfdbfe;
        margin-bottom: 3px;
    }

    /* Status Badges */
    .fs-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .fs-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .fs-status-approved {
        background: #dcfce7;
        color: #15803d;
    }

    .fs-status-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .fs-status-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .fs-status-cancelled {
        background: #f1f5f9;
        color: #475569;
    }

    /* Empty State */
    .fs-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--fs-muted);
    }

    .fs-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .fs-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--fs-text);
    }

    .fs-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print-Only Header */
    .fs-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .fs-wrapper {
            padding: 12px;
        }
        .fs-header-card {
            padding: 16px;
        }
    }

    @media print {
        nav,
        header,
        footer,
        .fs-header-card,
        .fs-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }

        .fs-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .fs-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .fs-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .fs-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .fs-stats-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 10px !important;
        }

        .fs-stat-card {
            padding: 6px 10px !important;
            box-shadow: none !important;
        }

        .fs-stat-value {
            font-size: 14px !important;
        }

        .fs-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .fs-table-wrapper {
            overflow: visible !important;
        }

        .fs-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .fs-table th,
        .fs-table td {
            font-size: 9px !important;
            padding: 5px 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .fs-section-pill,
        .fs-subject-pill,
        .fs-badge {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 9px !important;
            color: #000000 !important;
        }

        .fs-badge::before {
            display: none !important;
        }
    }
</style>

<div class="fs-wrapper">

    <!-- Print-Only Roster Header -->
    <div class="fs-print-header">
        <h1>Academic Information System — Faculty Class Roster</h1>
        <div class="fs-print-meta">
            <strong>Total Records:</strong> <?= $totalRecords ?> &bull;
            <strong>Unique Students:</strong> <?= $uniqueStudentCount ?> &bull;
            <strong>Printed:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Header -->
    <div class="fs-header-card">
        <div>
            <div class="fs-eyebrow">Faculty Portal</div>
            <div class="fs-title-row">
                <h2 class="fs-title">My Students</h2>
                <span class="fs-total-badge">
                    Total Records: <?= $totalRecords ?>
                </span>
            </div>
            <p class="fs-subtitle">Students currently enrolled in your assigned classes and sections.</p>
        </div>

        <?php if (!empty($students)): ?>
            <button
                type="button"
                onclick="window.print()"
                class="fs-btn fs-btn-outline"
            >
                &#128424; Print Class Roster
            </button>
        <?php endif; ?>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($students)): ?>
        <div class="fs-stats-grid">
            <div class="fs-stat-card">
                <span class="fs-stat-label">Total Records</span>
                <span class="fs-stat-value"><?= $totalRecords ?></span>
            </div>

            <div class="fs-stat-card">
                <span class="fs-stat-label">Unique Students</span>
                <span class="fs-stat-value" style="color:#15803d;"><?= $uniqueStudentCount ?></span>
            </div>

            <div class="fs-stat-card">
                <span class="fs-stat-label">Assigned Sections</span>
                <span class="fs-stat-value" style="color:#2563eb;"><?= count($uniqueSections) ?></span>
            </div>

            <div class="fs-stat-card">
                <span class="fs-stat-label">Assigned Subjects</span>
                <span class="fs-stat-value" style="color:#4f46e5;"><?= count($uniqueSubjects) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="fs-table-card">
        <?php if (empty($students)): ?>

            <div class="fs-empty">
                <div class="fs-empty-icon">&#127891;</div>
                <h3>No Assigned Students Found</h3>
                <p>No approved students are currently enrolled in your assigned classes.</p>
            </div>

        <?php else: ?>

            <!-- Instant Search & Class Filter Toolbar -->
            <div class="fs-toolbar">
                <div class="fs-filter-left">
                    <div class="fs-search-box">
                        <span class="fs-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="fsSearchInput"
                            class="fs-input fs-search-input"
                            placeholder="Search student number, name, section, or subject..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="fsSectionFilter" class="fs-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $section): ?>
                            <option value="<?= facultyStudentEscape($section) ?>">
                                <?= facultyStudentEscape($section) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="fsSubjectFilter" class="fs-select" aria-label="Filter by Subject">
                        <option value="">All Subjects</option>
                        <?php foreach ($uniqueSubjects as $code => $label): ?>
                            <option value="<?= facultyStudentEscape($code) ?>">
                                <?= facultyStudentEscape($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="fsResultCount" class="fs-result-count">
                    Showing <?= $totalRecords ?> student record(s)
                </span>
            </div>

            <div class="fs-table-wrapper">
                <table class="fs-table" id="fsStudentsTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th>Enrollment Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <?php
                            $studentNumber = trim((string) ($student['student_number'] ?? ''));
                            $middleName = trim((string) ($student['middle_name'] ?? ''));

                            $fullName = trim(
                                ($student['last_name'] ?? '') . ', ' .
                                ($student['first_name'] ?? '') . ' ' .
                                $middleName
                            );

                            $sectionCode = trim((string) ($student['section_code'] ?? ''));
                            $subjectCode = trim((string) ($student['subject_code'] ?? ''));
                            $subjectName = trim((string) ($student['subject_name'] ?? ''));
                            $statusRaw = trim((string) ($student['enrollment_status'] ?? ''));
                            $statusLabel = $statusRaw !== '' ? strtoupper($statusRaw) : 'APPROVED';

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $fullName . ' ' .
                                $sectionCode . ' ' .
                                $subjectCode . ' ' .
                                $subjectName . ' ' .
                                $statusLabel
                            );
                            ?>

                            <tr
                                data-search="<?= facultyStudentEscape($searchHaystack) ?>"
                                data-section="<?= facultyStudentEscape($sectionCode) ?>"
                                data-subject="<?= facultyStudentEscape($subjectCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="fs-cell-primary">
                                        <?= facultyStudentEscape($fullName) ?>
                                    </span>
                                    <span class="fs-cell-secondary">
                                        <?= facultyStudentEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="fs-section-pill">
                                            <?= facultyStudentEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">&mdash;</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($subjectCode !== ''): ?>
                                        <span class="fs-subject-pill">
                                            <?= facultyStudentEscape($subjectCode) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="fs-cell-secondary" style="margin-top:0;">
                                        <?= facultyStudentEscape($subjectName) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="fs-badge <?= facultyStudentStatusClass($statusRaw) ?>">
                                        <?= facultyStudentEscape($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="fsNoMatchRow" style="display: none;">
                            <td colspan="5" class="fs-empty" style="padding: 32px;">
                                <strong>No matching student records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the section/subject filter.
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
    const searchInput = document.getElementById('fsSearchInput');
    const sectionFilter = document.getElementById('fsSectionFilter');
    const subjectFilter = document.getElementById('fsSubjectFilter');
    const table = document.getElementById('fsStudentsTable');
    const resultCount = document.getElementById('fsResultCount');
    const noMatchRow = document.getElementById('fsNoMatchRow');

    if (!searchInput || !sectionFilter || !subjectFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterFacultyStudents() {
        const query = searchInput.value.trim().toLowerCase();
        const section = sectionFilter.value;
        const subject = subjectFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowSection = row.getAttribute('data-section') || '';
            const rowSubject = row.getAttribute('data-subject') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesSection = !section || rowSection === section;
            const matchesSubject = !subject || rowSubject === subject;

            if (matchesSearch && matchesSection && matchesSubject) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} student record(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterFacultyStudents);
    sectionFilter.addEventListener('change', filterFacultyStudents);
    subjectFilter.addEventListener('change', filterFacultyStudents);
});
</script>