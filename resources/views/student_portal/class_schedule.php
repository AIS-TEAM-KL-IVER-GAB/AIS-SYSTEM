<?php
/** @var string|null $title */
/** @var array $schedules */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$schedules = is_array($schedules ?? null) ? $schedules : [];
$flashSuccess = $flashSuccess ?? ($_SESSION['flash_success'] ?? null);
$flashError = $flashError ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$formatSingleTime = static function (string $val): string {
    $val = trim($val);
    if ($val === '') {
        return '';
    }

    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $val)) {
        $dt = \DateTime::createFromFormat('H:i:s', strlen($val) === 5 ? $val . ':00' : $val);
        if ($dt instanceof \DateTime) {
            return $dt->format('g:i A');
        }
    }

    $tz = new \DateTimeZone('Asia/Manila');
    $ts = strtotime($val);
    if ($ts !== false) {
        return (new \DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('g:i A');
    }

    return $val;
};

$formatTimeSlot = static function (array $row) use ($formatSingleTime): string {
    $directSlot = trim((string) (
        $row['time_slot']
        ?? $row['schedule_time']
        ?? $row['class_time']
        ?? $row['time_range']
        ?? $row['sched_time']
        ?? ''
    ));
    if ($directSlot !== '') {
        return $directSlot;
    }

    $startRaw = trim((string) (
        $row['start_time']
        ?? $row['time_start']
        ?? $row['schedule_start']
        ?? $row['sched_start']
        ?? ''
    ));
    $endRaw = trim((string) (
        $row['end_time']
        ?? $row['time_end']
        ?? $row['schedule_end']
        ?? $row['sched_end']
        ?? ''
    ));

    $startFmt = $formatSingleTime($startRaw);
    $endFmt = $formatSingleTime($endRaw);

    if ($startFmt !== '' && $endFmt !== '') {
        return "{$startFmt} - {$endFmt}";
    }

    return $startFmt !== '' ? $startFmt : ($endFmt !== '' ? $endFmt : '—');
};

$totalClasses = count($schedules);
$totalUnits = 0.0;
$seenRooms = [];

foreach ($schedules as $row) {
    $u = $row['units'] ?? $row['credit_units'] ?? $row['credits'] ?? 0;
    if (is_numeric($u)) {
        $totalUnits += (float) $u;
    }

    $rm = trim((string) (
        $row['room_code']
        ?? $row['room_name']
        ?? $row['room']
        ?? $row['location']
        ?? ''
    ));
    if ($rm !== '') {
        $seenRooms[strtolower($rm)] = true;
    }
}
$roomsCount = count($seenRooms);
?>

<style>
.ais-ccs-banner {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 55%, #3c6fe0 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 6px 18px rgba(31, 60, 136, 0.16);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.ais-ccs-banner-eyebrow {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    margin-bottom: 6px;
}

.ais-ccs-banner h1 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-ccs-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
}

.ais-ccs-banner-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.ais-ccs-btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.35);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease;
}

.ais-ccs-btn-ghost:hover {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

.ais-ccs-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}

.ais-ccs-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
}

.ais-ccs-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 6px;
}

.ais-ccs-stat-value {
    font-size: 24px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
    line-height: 1.1;
}

.ais-ccs-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 22px;
}

.ais-ccs-card-title {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}
</style>

<section class="ais-page" aria-labelledby="student-schedule-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-schedule-heading"><?= $e($title ?? 'My Class Schedule') ?></h1>
            <p>View your enrolled subjects, schedule days, class hours, rooms, and instructors</p>
        </div>
        <div class="ais-ccs-banner-actions">
            <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
            <a href="/classroom" class="ais-ccs-btn-ghost">Virtual Classroom</a>
        </div>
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

    <div class="ais-ccs-stats-grid">
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Scheduled Subjects</div>
            <div class="ais-ccs-stat-value"><?= $e($totalClasses) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Total Units</div>
            <div class="ais-ccs-stat-value"><?= $e(rtrim(rtrim(number_format($totalUnits, 2, '.', ''), '0'), '.') ?: '0') ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Assigned Rooms</div>
            <div class="ais-ccs-stat-value"><?= $e($roomsCount) ?></div>
        </div>
    </div>

    <div class="ais-ccs-card">
        <h2 class="ais-ccs-card-title">Class Schedule</h2>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Subject Code</th>
                        <th scope="col">Subject / Section</th>
                        <th scope="col">Day(s)</th>
                        <th scope="col">Time</th>
                        <th scope="col">Room</th>
                        <th scope="col">Instructor</th>
                        <th scope="col">Units</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($schedules)): ?>
                        <?php foreach ($schedules as $row): ?>
                            <?php
                            $subjCode = trim((string) (
                                $row['subject_code']
                                ?? $row['course_code']
                                ?? $row['code']
                                ?? ''
                            ));
                            $subjName = trim((string) (
                                $row['subject_name']
                                ?? $row['course_title']
                                ?? $row['subject_title']
                                ?? $row['name']
                                ?? ''
                            ));
                            $sectionName = trim((string) (
                                $row['section_code']
                                ?? $row['section_name']
                                ?? $row['section']
                                ?? ''
                            ));
                            $subjDisplay = $sectionName !== '' && $subjName !== ''
                                ? "{$subjName} ({$sectionName})"
                                : ($subjName !== '' ? $subjName : ($sectionName !== '' ? $sectionName : 'N/A'));

                            $daysLabel = trim((string) (
                                $row['days']
                                ?? $row['day_of_week']
                                ?? $row['schedule_days']
                                ?? $row['day']
                                ?? ''
                            ));

                            $timeLabel = $formatTimeSlot($row);

                            $roomLabel = trim((string) (
                                $row['room_code']
                                ?? $row['room_name']
                                ?? $row['room']
                                ?? $row['location']
                                ?? ''
                            ));

                            $instructorLabel = trim((string) (
                                $row['instructor_name']
                                ?? $row['faculty_name']
                                ?? $row['teacher_name']
                                ?? $row['instructor']
                                ?? ''
                            ));

                            $unitsRaw = $row['units'] ?? $row['credit_units'] ?? $row['credits'] ?? '';
                            $unitsDisplay = ($unitsRaw !== '' && $unitsRaw !== null) ? (string) $unitsRaw : '—';
                            ?>
                            <tr>
                                <td><span class="code-badge"><?= $e($subjCode !== '' ? $subjCode : 'N/A') ?></span></td>
                                <td><strong><?= $e($subjDisplay) ?></strong></td>
                                <td><?= $e($daysLabel !== '' ? $daysLabel : '—') ?></td>
                                <td><?= $e($timeLabel) ?></td>
                                <td><?= $e($roomLabel !== '' ? $roomLabel : 'TBA') ?></td>
                                <td><?= $e($instructorLabel !== '' ? $instructorLabel : 'TBA') ?></td>
                                <td><?= $e($unitsDisplay) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-cell">No class schedule available for the current term.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>