<?php
/** @var string|null $title */
/** @var array|null $schedule */
/** @var array $history */
/** @var array $summary */

$schedule = $schedule ?? [];
$history = $history ?? [];
$summary = $summary ?? [];

if (!function_exists('attendanceHistoryEscape')) {
    function attendanceHistoryEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$totals = [
    'present' => 0,
    'absent'  => 0,
    'late'    => 0,
    'excused' => 0,
];

foreach ($summary as $item) {
    $status = strtolower(trim((string) ($item['attendance_status'] ?? '')));
    if (isset($totals[$status])) {
        $totals[$status] = (int) ($item['total'] ?? 0);
    }
}

$scheduleId = (int) ($schedule['schedule_id'] ?? 0);
$sectionCode = trim((string) ($schedule['section_code'] ?? ''));
$subjectCode = trim((string) ($schedule['subject_code'] ?? ''));
$subjectName = trim((string) ($schedule['subject_name'] ?? ''));
$facultyName = trim(
    trim((string) ($schedule['first_name'] ?? '')) . ' ' .
    trim((string) ($schedule['last_name'] ?? ''))
);

$totalRecords = count($history);
$todayDate = date('Y-m-d');
?>

<section class="ais-page" aria-labelledby="attendance-history-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/attendance" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Attendance Management</span>
            </a>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="attendance-history-heading"><?= attendanceHistoryEscape($title ?? 'Attendance History') ?></h1>
            <p>
                <?php if (!empty($schedule)): ?>
                    <strong><?= attendanceHistoryEscape($sectionCode) ?></strong>
                    <?php if ($subjectCode !== '' || $subjectName !== ''): ?>
                        &mdash; <?= attendanceHistoryEscape(trim("{$subjectCode} - {$subjectName}", ' -')) ?>
                    <?php endif; ?>
                    <?php if ($facultyName !== ''): ?>
                        (<?= attendanceHistoryEscape($facultyName) ?>)
                    <?php endif; ?>
                <?php else: ?>
                    Review recorded attendance logs and status totals for this class schedule.
                <?php endif; ?>
            </p>
        </div>

        <div class="action-group">
            <a href="/AIS/attendance" class="btn-secondary">All Classes</a>
            <a
                href="/AIS/attendance/take?schedule_id=<?= $scheduleId ?>&date=<?= urlencode($todayDate) ?>"
                class="btn-primary"
            >
                Take Attendance
            </a>
        </div>
    </header>

    <div class="ais-stats-grid" aria-label="Attendance status summary">
        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">PR</div>
            <div>
                <span class="stat-label">Present</span>
                <span class="stat-value"><?= $totals['present'] ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-slate" aria-hidden="true">AB</div>
            <div>
                <span class="stat-label">Absent</span>
                <span class="stat-value"><?= $totals['absent'] ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">LT</div>
            <div>
                <span class="stat-label">Late</span>
                <span class="stat-value"><?= $totals['late'] ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">EX</div>
            <div>
                <span class="stat-label">Excused</span>
                <span class="stat-value"><?= $totals['excused'] ?></span>
            </div>
        </div>
    </div>

    <div class="ais-table-card">
        <div class="ais-toolbar">
            <div class="ais-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                    type="search"
                    id="historySearch"
                    placeholder="Search student, number, date, or remarks..."
                    aria-label="Search attendance history"
                >
            </div>

            <div class="ais-filters">
                <input
                    type="date"
                    id="historyDateFilter"
                    class="filter-select"
                    aria-label="Filter by attendance date"
                >

                <select id="historyStatusFilter" class="filter-select" aria-label="Filter by attendance status">
                    <option value="">All Statuses</option>
                    <option value="present">Present</option>
                    <option value="absent">Absent</option>
                    <option value="late">Late</option>
                    <option value="excused">Excused</option>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="historyTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Attendance Date</th>
                        <th scope="col">Student Number</th>
                        <th scope="col">Student Name</th>
                        <th scope="col">Status</th>
                        <th scope="col">Remarks</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($history)): ?>

                        <?php foreach ($history as $index => $record): ?>
                            <?php
                            $attDate = trim((string) ($record['attendance_date'] ?? ''));
                            $studentNum = trim((string) ($record['student_number'] ?? ''));

                            $lastName = trim((string) ($record['last_name'] ?? ''));
                            $firstName = trim((string) ($record['first_name'] ?? ''));
                            $middleName = trim((string) ($record['middle_name'] ?? ''));
                            $nameBase = ($lastName !== '' && $firstName !== '')
                                ? "{$lastName}, {$firstName}"
                                : ($lastName !== '' ? $lastName : $firstName);
                            $studentName = trim($nameBase . ($middleName !== '' ? " {$middleName}" : ''));

                            $rawStatus = strtolower(trim((string) ($record['attendance_status'] ?? '')));
                            $badgeClass = match ($rawStatus) {
                                'present' => 'status-active',
                                'late', 'excused' => 'status-pending',
                                'absent' => 'status-inactive',
                                default => 'status-inactive',
                            };
                            $remarks = trim((string) ($record['remarks'] ?? ''));
                            ?>
                            <tr
                                data-date="<?= attendanceHistoryEscape($attDate) ?>"
                                data-status="<?= attendanceHistoryEscape($rawStatus) ?>"
                            >
                                <td><?= (int) $index + 1 ?></td>

                                <td><?= attendanceHistoryEscape($attDate !== '' ? $attDate : 'N/A') ?></td>

                                <td>
                                    <span class="code-badge"><?= attendanceHistoryEscape($studentNum !== '' ? $studentNum : 'N/A') ?></span>
                                </td>

                                <td>
                                    <strong><?= attendanceHistoryEscape($studentName !== '' ? $studentName : 'N/A') ?></strong>
                                </td>

                                <td>
                                    <span class="status-badge <?= attendanceHistoryEscape($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= attendanceHistoryEscape($rawStatus !== '' ? ucfirst($rawStatus) : 'Unknown') ?>
                                    </span>
                                </td>

                                <td><?= attendanceHistoryEscape($remarks !== '' ? $remarks : '—') ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-cell">No attendance records found.</td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="historyCountLabel">
                Showing <?= $totalRecords ?> of <?= $totalRecords ?> <?= $totalRecords === 1 ? 'record' : 'records' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('historySearch');
    const dateFilter = document.getElementById('historyDateFilter');
    const statusFilter = document.getElementById('historyStatusFilter');
    const table = document.getElementById('historyTable');
    const countLabel = document.getElementById('historyCountLabel');
    if (!searchInput || !dateFilter || !statusFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-status]'));
    const totalCount = rows.length;

    function applyFilter() {
        const term = searchInput.value.trim().toLowerCase();
        const selectedDate = dateFilter.value.trim();
        const selectedStatus = statusFilter.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesText = !term || row.textContent.toLowerCase().includes(term);
            const matchesDate = !selectedDate || row.dataset.date === selectedDate;
            const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
            const showRow = matchesText && matchesDate && matchesStatus;
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleCount++;
        });

        if (countLabel) {
            const noun = visibleCount === 1 ? 'record' : 'records';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    dateFilter.addEventListener('change', applyFilter);
    statusFilter.addEventListener('change', applyFilter);
})();
</script>