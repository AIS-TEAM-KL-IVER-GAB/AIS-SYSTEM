<?php
/**
 * @var array<int, array<string, mixed>>|null $students
 */

$students = isset($students) && is_array($students) ? $students : [];

function standingEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function standingBadgeClass(string $standing): string
{
    $normalized = strtolower(trim($standing));

    if (
        str_contains($normalized, 'good') ||
        str_contains($normalized, 'dean') ||
        str_contains($normalized, 'honor') ||
        str_contains($normalized, 'regular')
    ) {
        return 'as-badge-good';
    }

    if (
        str_contains($normalized, 'warning') ||
        str_contains($normalized, 'probation') ||
        str_contains($normalized, 'conditional')
    ) {
        return 'as-badge-warning';
    }

    if (
        str_contains($normalized, 'fail') ||
        str_contains($normalized, 'dismiss') ||
        str_contains($normalized, 'disqualif') ||
        str_contains($normalized, 'deficient')
    ) {
        return 'as-badge-danger';
    }

    return 'as-badge-neutral';
}

// Extract unique sections, standings, and summary counts
$uniqueSections = [];
$uniqueStandings = [];
$summaryCounts = [
    'total' => count($students),
    'good' => 0,
    'warning' => 0,
    'danger' => 0,
];

foreach ($students as $st) {
    $sec = trim((string) ($st['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }

    $standingLabel = trim((string) ($st['academic_standing'] ?? ''));
    if ($standingLabel !== '') {
        $uniqueStandings[$standingLabel] = $standingLabel;
        $badgeClass = standingBadgeClass($standingLabel);

        if ($badgeClass === 'as-badge-good') {
            $summaryCounts['good']++;
        } elseif ($badgeClass === 'as-badge-warning') {
            $summaryCounts['warning']++;
        } elseif ($badgeClass === 'as-badge-danger') {
            $summaryCounts['danger']++;
        }
    }
}

ksort($uniqueSections);
ksort($uniqueStandings);

?>

<style>
    .as-wrapper {
        --as-surface: #ffffff;
        --as-border: #e2e8f0;
        --as-text: #0f172a;
        --as-muted: #64748b;
        --as-primary: #2563eb;
        padding: 24px;
        color: var(--as-text);
        font-family: inherit;
    }

    /* Header Card */
    .as-header-card {
        background: var(--as-surface);
        border: 1px solid var(--as-border);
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

    .as-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .as-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--as-text);
    }

    .as-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--as-muted);
    }

    /* Buttons */
    .as-btn {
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

    .as-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .as-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Summary Strip */
    .as-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .as-stat-card {
        background: var(--as-surface);
        border: 1px solid var(--as-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .as-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--as-muted);
    }

    .as-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--as-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .as-card {
        background: var(--as-surface);
        border: 1px solid var(--as-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .as-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--as-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .as-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .as-search-box {
        position: relative;
        flex: 1 1 240px;
        max-width: 340px;
    }

    .as-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .as-input,
    .as-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--as-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .as-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .as-input:focus,
    .as-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .as-result-count {
        font-size: 12.5px;
        color: var(--as-muted);
        white-space: nowrap;
    }

    /* Table */
    .as-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .as-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 880px;
        font-size: 13.5px;
    }

    .as-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--as-border);
        white-space: nowrap;
    }

    .as-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--as-text);
    }

    .as-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .as-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .as-table tbody tr:last-child td {
        border-bottom: none;
    }

    .as-center {
        text-align: center !important;
        font-variant-numeric: tabular-nums;
    }

    /* Stacked Cell Info */
    .as-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .as-cell-secondary {
        font-size: 12px;
        color: var(--as-muted);
        display: block;
        margin-top: 2px;
    }

    .as-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }

    /* Subject Metric Pills */
    .as-count-pill {
        display: inline-block;
        min-width: 28px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 700;
        text-align: center;
    }

    .as-count-total {
        background: #f1f5f9;
        color: #334155;
    }

    .as-count-passed {
        background: #ecfdf5;
        color: #047857;
    }

    .as-count-failed {
        background: #fef2f2;
        color: #b91c1c;
    }

    .as-count-inc {
        background: #fffbeb;
        color: #b45309;
    }

    .as-count-zero {
        color: #94a3b8;
        font-weight: 500;
    }

    /* Academic Standing Badges */
    .as-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .as-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .as-badge-good {
        background: #dcfce7;
        color: #15803d;
    }

    .as-badge-warning {
        background: #fef3c7;
        color: #b45309;
    }

    .as-badge-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .as-badge-neutral {
        background: #f1f5f9;
        color: #475569;
    }

    /* Empty State */
    .as-empty {
        text-align: center;
        padding: 52px 20px;
        color: var(--as-muted);
    }

    .as-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.75;
    }

    .as-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--as-text);
    }

    .as-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .as-wrapper {
            padding: 12px;
        }
        .as-header-card {
            padding: 16px;
        }
    }
</style>

<div class="as-wrapper">

    <!-- Header -->
    <div class="as-header-card">
        <div>
            <div class="as-eyebrow">Student Performance</div>
            <h2 class="as-title">Academic Standing</h2>
            <p class="as-subtitle">Monitor subject completion counts and overall academic standing of enrolled students.</p>
        </div>

        <a href="/AIS/grades" class="as-btn as-btn-outline">
            &larr; Back to Grade Management
        </a>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($students)): ?>
        <div class="as-stats-grid">
            <div class="as-stat-card">
                <span class="as-stat-label">Total Enrolled Students</span>
                <span class="as-stat-value"><?= (int) $summaryCounts['total'] ?></span>
            </div>

            <div class="as-stat-card">
                <span class="as-stat-label">Good / Honor Standing</span>
                <span class="as-stat-value" style="color:#15803d;"><?= (int) $summaryCounts['good'] ?></span>
            </div>

            <div class="as-stat-card">
                <span class="as-stat-label">Warning / Probation</span>
                <span class="as-stat-value" style="color:#b45309;"><?= (int) $summaryCounts['warning'] ?></span>
            </div>

            <div class="as-stat-card">
                <span class="as-stat-label">Deficient / Critical</span>
                <span class="as-stat-value" style="color:#b91c1c;"><?= (int) $summaryCounts['danger'] ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="as-card">
        <?php if (empty($students)): ?>

            <div class="as-empty">
                <div class="as-empty-icon">&#127891;</div>
                <h3>No Approved Enrolled Students</h3>
                <p>There are currently no approved enrolled students available to evaluate.</p>
            </div>

        <?php else: ?>

            <!-- Search & Filter Toolbar -->
            <div class="as-toolbar">
                <div class="as-filter-left">
                    <div class="as-search-box">
                        <span class="as-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="asSearchInput"
                            class="as-input as-search-input"
                            placeholder="Search student name, ID, or section..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="asSectionFilter" class="as-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= standingEscape($sec) ?>">
                                <?= standingEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="asStandingFilter" class="as-select" aria-label="Filter by Academic Standing">
                        <option value="">All Standings</option>
                        <?php foreach ($uniqueStandings as $standingOption): ?>
                            <option value="<?= standingEscape($standingOption) ?>">
                                <?= standingEscape($standingOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="asResultCount" class="as-result-count">
                    Showing <?= count($students) ?> student(s)
                </span>
            </div>

            <div class="as-table-wrapper">
                <table class="as-table" id="asStandingTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th class="as-center">Total Subjects</th>
                            <th class="as-center">Passed</th>
                            <th class="as-center">Failed</th>
                            <th class="as-center">Incomplete</th>
                            <th>Academic Standing</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <?php
                            $studentNumber = trim((string) ($student['student_number'] ?? ''));
                            $studentName = trim(
                                ($student['first_name'] ?? '') . ' ' .
                                ($student['last_name'] ?? '')
                            );
                            $sectionCode = trim((string) ($student['section_code'] ?? ''));

                            $totalSubjects = (int) ($student['total_subjects'] ?? 0);
                            $passedSubjects = (int) ($student['passed_subjects'] ?? 0);
                            $failedSubjects = (int) ($student['failed_subjects'] ?? 0);
                            $incompleteSubjects = (int) ($student['incomplete_subjects'] ?? 0);

                            $standing = trim((string) ($student['academic_standing'] ?? 'N/A'));
                            $standingClass = standingBadgeClass($standing);

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $standing
                            );
                            ?>

                            <tr
                                data-search="<?= standingEscape($searchHaystack) ?>"
                                data-section="<?= standingEscape($sectionCode) ?>"
                                data-standing="<?= standingEscape($standing) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="as-cell-primary">
                                        <?= standingEscape($studentName) ?>
                                    </span>
                                    <span class="as-cell-secondary">
                                        <?= standingEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="as-section-pill">
                                        <?= standingEscape($sectionCode) ?>
                                    </span>
                                </td>

                                <td class="as-center">
                                    <span class="as-count-pill as-count-total">
                                        <?= $totalSubjects ?>
                                    </span>
                                </td>

                                <td class="as-center">
                                    <?php if ($passedSubjects > 0): ?>
                                        <span class="as-count-pill as-count-passed">
                                            <?= $passedSubjects ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="as-count-zero">0</span>
                                    <?php endif; ?>
                                </td>

                                <td class="as-center">
                                    <?php if ($failedSubjects > 0): ?>
                                        <span class="as-count-pill as-count-failed">
                                            <?= $failedSubjects ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="as-count-zero">0</span>
                                    <?php endif; ?>
                                </td>

                                <td class="as-center">
                                    <?php if ($incompleteSubjects > 0): ?>
                                        <span class="as-count-pill as-count-inc">
                                            <?= $incompleteSubjects ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="as-count-zero">0</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="as-badge <?= $standingClass ?>">
                                        <?= standingEscape($standing) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="asNoMatchRow" style="display: none;">
                            <td colspan="8" class="as-empty" style="padding: 32px;">
                                <strong>No matching student records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the section/standing filter.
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
    const searchInput = document.getElementById('asSearchInput');
    const sectionFilter = document.getElementById('asSectionFilter');
    const standingFilter = document.getElementById('asStandingFilter');
    const table = document.getElementById('asStandingTable');
    const resultCount = document.getElementById('asResultCount');
    const noMatchRow = document.getElementById('asNoMatchRow');

    if (!searchInput || !sectionFilter || !standingFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterStudents() {
        const query = searchInput.value.trim().toLowerCase();
        const section = sectionFilter.value;
        const standing = standingFilter.value;
        let visibleCount = 0;

        rows.forEach((row) => {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowSection = row.getAttribute('data-section') || '';
            const rowStanding = row.getAttribute('data-standing') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesSection = !section || rowSection === section;
            const matchesStanding = !standing || rowStanding === standing;

            if (matchesSearch && matchesSection && matchesStanding) {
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
    }

    searchInput.addEventListener('input', filterStudents);
    sectionFilter.addEventListener('change', filterStudents);
    standingFilter.addEventListener('change', filterStudents);
});
</script>