<?php
/** @var string|null $title */
/** @var array $schedules */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$schedules = $schedules ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$roleId = (int) ($_SESSION['role_id'] ?? 0);
$canManageSchedules = in_array($roleId, [1, 3], true);

$pageTitle = $title ?? ($roleId === 4 ? 'My Assigned Classes' : 'Class Scheduling');
$pageSubtitle = $roleId === 4
    ? 'View your assigned class sections, rooms, and meeting times.'
    : 'Manage class timetables, assigned faculty, rooms, and meeting schedules.';

$formatTime = static function (?string $timeVal): string {
    $raw = trim((string) ($timeVal ?? ''));
    if ($raw === '') {
        return 'N/A';
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('h:i A', $ts) : $raw;
};

$normalizeDays = static function (?string $rawDays): string {
    $raw = trim((string) ($rawDays ?? ''));
    if ($raw === '') {
        return 'N/A';
    }

    $dayMap = [
        'm' => ['order' => 1, 'short' => 'Mon', 'code' => 'M'],
        'mon' => ['order' => 1, 'short' => 'Mon', 'code' => 'M'],
        'monday' => ['order' => 1, 'short' => 'Mon', 'code' => 'M'],
        't' => ['order' => 2, 'short' => 'Tue', 'code' => 'T'],
        'tue' => ['order' => 2, 'short' => 'Tue', 'code' => 'T'],
        'tues' => ['order' => 2, 'short' => 'Tue', 'code' => 'T'],
        'tuesday' => ['order' => 2, 'short' => 'Tue', 'code' => 'T'],
        'w' => ['order' => 3, 'short' => 'Wed', 'code' => 'W'],
        'wed' => ['order' => 3, 'short' => 'Wed', 'code' => 'W'],
        'wednesday' => ['order' => 3, 'short' => 'Wed', 'code' => 'W'],
        'th' => ['order' => 4, 'short' => 'Thu', 'code' => 'Th'],
        'thu' => ['order' => 4, 'short' => 'Thu', 'code' => 'Th'],
        'thur' => ['order' => 4, 'short' => 'Thu', 'code' => 'Th'],
        'thurs' => ['order' => 4, 'short' => 'Thu', 'code' => 'Th'],
        'thursday' => ['order' => 4, 'short' => 'Thu', 'code' => 'Th'],
        'f' => ['order' => 5, 'short' => 'Fri', 'code' => 'F'],
        'fri' => ['order' => 5, 'short' => 'Fri', 'code' => 'F'],
        'friday' => ['order' => 5, 'short' => 'Fri', 'code' => 'F'],
        'sat' => ['order' => 6, 'short' => 'Sat', 'code' => 'Sat'],
        'saturday' => ['order' => 6, 'short' => 'Sat', 'code' => 'Sat'],
        'sun' => ['order' => 7, 'short' => 'Sun', 'code' => 'Sun'],
        'sunday' => ['order' => 7, 'short' => 'Sun', 'code' => 'Sun'],
    ];

    $normalizedInput = strtolower($raw);
    if ($normalizedInput === 'mwf') {
        return 'MWF';
    }
    if ($normalizedInput === 'tth' || $normalizedInput === 'mth') {
        return 'TTh';
    }
    if ($normalizedInput === 'mw') {
        return 'MW';
    }
    if ($normalizedInput === 'tthsat') {
        return 'TThSat';
    }

    $parts = preg_split('/\s*[,\/&+-]\s*|\s+/', $normalizedInput) ?: [];
    $found = [];

    foreach ($parts as $part) {
        $token = trim($part);
        if ($token !== '' && isset($dayMap[$token])) {
            $meta = $dayMap[$token];
            $found[$meta['order']] = $meta;
        }
    }

    if (empty($found)) {
        return $raw;
    }

    ksort($found);
    $codes = array_column($found, 'code');
    $shorts = array_column($found, 'short');

    if ($codes === ['M', 'W', 'F']) {
        return 'MWF';
    }
    if ($codes === ['T', 'Th']) {
        return 'TTh';
    }
    if ($codes === ['M', 'W']) {
        return 'MW';
    }
    if ($codes === ['T', 'Th', 'Sat']) {
        return 'TThSat';
    }

    return implode(', ', $shorts);
};

$totalSchedules = count($schedules);
$distinctRooms = [];
$distinctDays = [];

foreach ($schedules as $item) {
    $roomVal = trim((string) ($item['room'] ?? ''));
    if ($roomVal !== '') {
        $distinctRooms[$roomVal] = true;
    }
    $daysLabel = $normalizeDays($item['days'] ?? null);
    if ($daysLabel !== 'N/A') {
        $distinctDays[$daysLabel] = true;
    }
}

$roomCount = count($distinctRooms);
$colCount = $canManageSchedules ? 10 : 9;
?>

<section class="ais-page" aria-labelledby="class-schedule-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="class-schedule-heading"><?= $e($pageTitle) ?></h1>
            <p><?= $e($pageSubtitle) ?></p>
        </div>

        <?php if ($canManageSchedules): ?>
            <a href="/AIS/class-schedules/create" class="btn-primary">
                + Add Class Schedule
            </a>
        <?php endif; ?>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= $e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="ais-stats-grid" aria-label="Schedule summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">CL</div>
            <div>
                <span class="stat-label"><?= $roleId === 4 ? 'Assigned Classes' : 'Total Schedules' ?></span>
                <span class="stat-value"><?= $totalSchedules ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">RM</div>
            <div>
                <span class="stat-label">Rooms Used</span>
                <span class="stat-value"><?= $roomCount ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">DY</div>
            <div>
                <span class="stat-label">Day Patterns</span>
                <span class="stat-value"><?= count($distinctDays) ?></span>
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
                    id="scheduleSearch"
                    placeholder="Search section, subject, faculty, or room..."
                    aria-label="Search class schedules"
                >
            </div>

            <div class="ais-filters">
                <select id="scheduleDayFilter" class="filter-select" aria-label="Filter by meeting days">
                    <option value="">All Days</option>
                    <?php foreach (array_keys($distinctDays) as $dayOption): ?>
                        <option value="<?= $e(strtolower($dayOption)) ?>">
                            <?= $e($dayOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="schedulesTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Section</th>
                        <th scope="col">Subject Code</th>
                        <th scope="col">Subject Name</th>
                        <th scope="col">Faculty</th>
                        <th scope="col">Room</th>
                        <th scope="col">Days</th>
                        <th scope="col">Start Time</th>
                        <th scope="col">End Time</th>
                        <?php if ($canManageSchedules): ?>
                            <th scope="col" class="col-actions">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($schedules)): ?>

                        <?php foreach ($schedules as $index => $schedule): ?>
                            <?php
                            $scheduleId = (int) ($schedule['schedule_id'] ?? 0);
                            $sectionCode = trim((string) ($schedule['section_code'] ?? ''));
                            $subjectCode = trim((string) ($schedule['subject_code'] ?? ''));
                            $subjectName = trim((string) ($schedule['subject_name'] ?? ''));
                            $facultyName = trim(
                                trim((string) ($schedule['first_name'] ?? '')) . ' ' .
                                trim((string) ($schedule['last_name'] ?? ''))
                            );
                            $room = trim((string) ($schedule['room'] ?? ''));
                            $daysLabel = $normalizeDays($schedule['days'] ?? null);
                            $startFormatted = $formatTime($schedule['start_time'] ?? null);
                            $endFormatted = $formatTime($schedule['end_time'] ?? null);
                            $actionTarget = trim("{$sectionCode} {$subjectCode}");
                            ?>
                            <tr data-days="<?= $e(strtolower($daysLabel)) ?>">
                                <td><?= (int) $index + 1 ?></td>

                                <td>
                                    <span class="code-badge"><?= $e($sectionCode !== '' ? $sectionCode : 'N/A') ?></span>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $e($subjectCode !== '' ? $subjectCode : 'N/A') ?></span>
                                </td>

                                <td>
                                    <strong><?= $e($subjectName !== '' ? $subjectName : 'N/A') ?></strong>
                                </td>

                                <td>
                                    <?= $e($facultyName !== '' ? $facultyName : 'Unassigned') ?>
                                </td>

                                <td>
                                    <?= $e($room !== '' ? $room : 'TBA') ?>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $e($daysLabel) ?></span>
                                </td>

                                <td><?= $e($startFormatted) ?></td>

                                <td><?= $e($endFormatted) ?></td>

                                <?php if ($canManageSchedules): ?>
                                    <td class="col-actions">
                                        <div class="action-group">
                                            <a
                                                href="/AIS/class-schedules/edit?id=<?= $scheduleId ?>"
                                                class="btn-action btn-edit"
                                                aria-label="Edit <?= $e($actionTarget) ?>"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                action="/AIS/class-schedules/delete?id=<?= $scheduleId ?>"
                                                method="POST"
                                                class="inline-form"
                                                onsubmit="return confirm('Are you sure you want to delete this schedule?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $e(\Csrf::token()) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn-action btn-danger-soft"
                                                    aria-label="Delete <?= $e($actionTarget) ?>"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="<?= $colCount ?>" class="empty-cell">
                                <?php if ($roleId === 4): ?>
                                    No classes have been assigned to you yet.
                                <?php else: ?>
                                    No class schedules found.
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="scheduleCountLabel">
                Showing <?= $totalSchedules ?> of <?= $totalSchedules ?> <?= $totalSchedules === 1 ? 'schedule' : 'schedules' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('scheduleSearch');
    const dayFilter = document.getElementById('scheduleDayFilter');
    const table = document.getElementById('schedulesTable');
    const countLabel = document.getElementById('scheduleCountLabel');
    if (!searchInput || !dayFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-days]'));
    const totalCount = rows.length;

    function applyFilter() {
        const term = searchInput.value.trim().toLowerCase();
        const selectedDay = dayFilter.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesText = !term || row.textContent.toLowerCase().includes(term);
            const matchesDay = !selectedDay || row.dataset.days === selectedDay;
            const showRow = matchesText && matchesDay;
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleCount++;
        });

        if (countLabel) {
            const noun = visibleCount === 1 ? 'schedule' : 'schedules';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    dayFilter.addEventListener('change', applyFilter);
})();
</script>