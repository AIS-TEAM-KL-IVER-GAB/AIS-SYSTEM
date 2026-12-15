<?php
/** @var string|null $title */
/** @var array|null $schedule */
/** @var array $students */
/** @var string $attendanceDate */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$schedule = $schedule ?? [];
$students = $students ?? [];
$attendanceDate = $attendanceDate ?? date('Y-m-d');
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

if (!function_exists('attendanceEscape')) {
    function attendanceEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

$allowedStatuses = ['present', 'late', 'absent', 'excused'];
$totalStudents = count($students);
$presentCount = 0;
$absentOrLateCount = 0;

foreach ($students as $st) {
    $stVal = strtolower(trim((string) ($st['attendance_status'] ?? 'present')));
    if (!in_array($stVal, $allowedStatuses, true)) {
        $stVal = 'present';
    }
    if ($stVal === 'present') {
        $presentCount++;
    } elseif ($stVal === 'late' || $stVal === 'absent') {
        $absentOrLateCount++;
    }
}
?>

<section class="ais-page" aria-labelledby="take-attendance-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/attendance" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Attendance Management</span>
            </a>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="take-attendance-heading"><?= attendanceEscape($title ?? 'Take Attendance') ?></h1>
            <p>Record daily student attendance status and remarks for the selected class schedule.</p>
        </div>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= attendanceEscape($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= attendanceEscape($flashError) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($schedule)): ?>
        <div class="ais-stats-grid" aria-label="Class schedule details">
            <div class="stat-card">
                <div class="stat-icon stat-blue" aria-hidden="true">SC</div>
                <div>
                    <span class="stat-label">Section</span>
                    <span class="stat-value"><?= attendanceEscape($sectionCode !== '' ? $sectionCode : 'N/A') ?></span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-green" aria-hidden="true">SB</div>
                <div>
                    <span class="stat-label">Subject</span>
                    <span class="stat-value" style="font-size: 16px;">
                        <?= attendanceEscape(trim("{$subjectCode} - {$subjectName}", ' -')) ?>
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-amber" aria-hidden="true">FC</div>
                <div>
                    <span class="stat-label">Faculty</span>
                    <span class="stat-value" style="font-size: 16px;">
                        <?= attendanceEscape($facultyName !== '' ? $facultyName : 'Unassigned') ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="ais-table-card">
        <div class="ais-toolbar">
            <form method="GET" action="/AIS/attendance/take" class="ais-filters" style="gap: 10px;">
                <input
                    type="hidden"
                    name="schedule_id"
                    value="<?= $scheduleId ?>"
                >

                <label for="date" class="filter-select" style="cursor: default; background: #f8fafd;">
                    Attendance Date
                </label>

                <input
                    type="date"
                    id="date"
                    name="date"
                    class="filter-select"
                    value="<?= attendanceEscape($attendanceDate) ?>"
                    required
                >

                <button type="submit" class="btn-secondary" style="padding: 8px 14px;">
                    Load Students
                </button>
            </form>

            <?php if (!empty($students)): ?>
                <div class="ais-filters" style="gap: 8px;">
                    <span class="tag-badge" id="presentCounter">Present: <?= $presentCount ?></span>
                    <span class="tag-badge" id="alertCounter">Late / Absent: <?= $absentOrLateCount ?></span>
                    <button type="button" id="markAllPresentBtn" class="btn-secondary" style="padding: 7px 12px;">
                        Mark All Present
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($students)): ?>
            <form method="POST" action="/AIS/attendance/store">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= attendanceEscape(\Csrf::token()) ?>"
                >

                <input
                    type="hidden"
                    name="schedule_id"
                    value="<?= $scheduleId ?>"
                >

                <input
                    type="hidden"
                    name="attendance_date"
                    value="<?= attendanceEscape($attendanceDate) ?>"
                >

                <div class="ais-table-wrap">
                    <table id="attendanceTable" class="ais-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Student Number</th>
                                <th scope="col">Student Name</th>
                                <th scope="col">Attendance Status</th>
                                <th scope="col">Remarks</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($students as $index => $student): ?>
                                <?php
                                $detailId = (int) ($student['enrollment_detail_id'] ?? 0);
                                $currentStatus = strtolower(trim((string) ($student['attendance_status'] ?? 'present')));
                                if (!in_array($currentStatus, $allowedStatuses, true)) {
                                    $currentStatus = 'present';
                                }
                                $currentRemarks = (string) ($student['remarks'] ?? '');

                                $lastName = trim((string) ($student['last_name'] ?? ''));
                                $firstName = trim((string) ($student['first_name'] ?? ''));
                                $middleName = trim((string) ($student['middle_name'] ?? ''));
                                $nameBase = ($lastName !== '' && $firstName !== '')
                                    ? "{$lastName}, {$firstName}"
                                    : ($lastName !== '' ? $lastName : $firstName);
                                $studentName = trim($nameBase . ($middleName !== '' ? " {$middleName}" : ''));
                                ?>
                                <tr>
                                    <td><?= (int) $index + 1 ?></td>

                                    <td>
                                        <span class="code-badge"><?= attendanceEscape($student['student_number'] ?? '') ?></span>
                                    </td>

                                    <td>
                                        <strong><?= attendanceEscape($studentName !== '' ? $studentName : 'N/A') ?></strong>
                                    </td>

                                    <td>
                                        <select
                                            name="attendance[<?= $detailId ?>][status]"
                                            class="filter-select attendance-status-select"
                                            aria-label="Attendance status for <?= attendanceEscape($studentName) ?>"
                                            required
                                        >
                                            <option value="present" <?= $currentStatus === 'present' ? 'selected' : '' ?>>Present</option>
                                            <option value="late" <?= $currentStatus === 'late' ? 'selected' : '' ?>>Late</option>
                                            <option value="absent" <?= $currentStatus === 'absent' ? 'selected' : '' ?>>Absent</option>
                                            <option value="excused" <?= $currentStatus === 'excused' ? 'selected' : '' ?>>Excused</option>
                                        </select>
                                    </td>

                                    <td>
                                        <input
                                            type="text"
                                            name="attendance[<?= $detailId ?>][remarks]"
                                            class="filter-select"
                                            style="width: 100%; max-width: 320px; font-weight: 400; cursor: text;"
                                            value="<?= attendanceEscape($currentRemarks) ?>"
                                            maxlength="255"
                                            placeholder="Optional remarks"
                                        >
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="ais-table-footer">
                    <span>Total Enrolled Students: <strong><?= $totalStudents ?></strong></span>
                    <span>Attendance Date: <strong><?= attendanceEscape($attendanceDate) ?></strong></span>
                </div>

                <div class="form-footer">
                    <a href="/AIS/attendance" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Save Attendance</button>
                </div>

            </form>
        <?php else: ?>
            <div class="empty-cell">
                No approved students found for this class schedule.
            </div>
        <?php endif; ?>
    </div>

</section>

<script>
(function () {
    const selects = Array.from(document.querySelectorAll('.attendance-status-select'));
    const markAllBtn = document.getElementById('markAllPresentBtn');
    const presentCounter = document.getElementById('presentCounter');
    const alertCounter = document.getElementById('alertCounter');
    if (selects.length === 0) return;

    function updateCounters() {
        let present = 0;
        let lateOrAbsent = 0;

        selects.forEach((sel) => {
            if (sel.value === 'present') {
                present++;
            } else if (sel.value === 'late' || sel.value === 'absent') {
                lateOrAbsent++;
            }
        });

        if (presentCounter) {
            presentCounter.textContent = `Present: ${present}`;
        }
        if (alertCounter) {
            alertCounter.textContent = `Late / Absent: ${lateOrAbsent}`;
        }
    }

    selects.forEach((sel) => {
        sel.addEventListener('change', updateCounters);
    });

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function () {
            selects.forEach((sel) => {
                sel.value = 'present';
            });
            updateCounters();
        });
    }
})();
</script>