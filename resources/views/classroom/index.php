<?php
/**
 * @var array<int, array<string, mixed>>|null $classes
 * @var string|null $userRole
 * @var string|null $pageTitle
 */
$classes = is_array($classes ?? null) ? $classes : [];
$userRole = $userRole ?? 'student';
$pageTitle = $pageTitle ?? 'My Classes';

if (!function_exists('classroomEscape')) {
    function classroomEscape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$formatClassroomTime = static function (string $val): string {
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

$totalClasses = count($classes);
$totalStudents = 0;
$seenRooms = [];
$uniqueSections = [];
$uniqueDays = [];

foreach ($classes as $c) {
    $totalStudents += (int) ($c['student_count'] ?? 0);

    $rm = trim((string) ($c['room'] ?? ''));
    if ($rm !== '') {
        $seenRooms[strtolower($rm)] = true;
    }

    $sec = trim((string) ($c['section_code'] ?? ''));
    if ($sec !== '' && strtoupper($sec) !== 'N/A') {
        $uniqueSections[$sec] = $sec;
    }

    $dy = trim((string) ($c['days'] ?? ''));
    if ($dy !== '') {
        $uniqueDays[$dy] = $dy;
    }
}

$roomsCount = count($seenRooms);
$sectionsCount = count($uniqueSections);
ksort($uniqueSections);
ksort($uniqueDays);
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

.ais-ccs-banner h1,
.ais-ccs-banner h2 {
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

.ais-ccs-banner-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.ais-ccs-role-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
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
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: 16px;
    margin-bottom: 20px;
}

.ais-ccs-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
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
    font-variant-numeric: tabular-nums;
}

/* Filter Toolbar */
.ais-ccs-toolbar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}

.ais-ccs-toolbar-left {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    flex: 1;
}

.ais-ccs-search-wrap {
    position: relative;
    flex: 1 1 240px;
    max-width: 360px;
}

.ais-ccs-search-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 13px;
    pointer-events: none;
}

.ais-ccs-input,
.ais-ccs-select {
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
}

.ais-ccs-search-input {
    width: 100%;
    padding-left: 33px;
}

.ais-ccs-input:focus,
.ais-ccs-select:focus {
    outline: none;
    border-color: var(--ais-primary, #1f3c88);
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.ais-ccs-count-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
}

.ais-ccs-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: 20px;
}

.ais-ccs-card-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid var(--ais-primary, #1f3c88);
    border-radius: 14px;
    padding: 20px;
    height: 100%;
    display: grid;
    grid-template-rows: auto minmax(2.7em, auto) 1fr auto;
    gap: 12px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
}

.ais-ccs-card-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(31, 60, 136, 0.12);
    border-color: #cbd5e1;
    border-top-color: #2b54b8;
}

.ais-ccs-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.ais-ccs-code-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: var(--ais-primary, #1f3c88);
    background: rgba(31, 60, 136, 0.09);
    padding: 4px 10px;
    border-radius: 7px;
}

.ais-ccs-section-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 7px;
}

.ais-ccs-card-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
    align-self: start;
}

.ais-ccs-detail-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    display: grid;
    align-content: start;
    gap: 8px;
}

.ais-ccs-detail-line {
    display: grid;
    grid-template-columns: 96px minmax(0, 1fr);
    align-items: baseline;
    gap: 10px;
    font-size: 13px;
}

.ais-ccs-detail-key {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #64748b;
    font-weight: 600;
    white-space: nowrap;
}

.ais-ccs-detail-key i {
    color: var(--ais-primary, #1f3c88);
}

.ais-ccs-detail-val {
    color: #0f172a;
    font-weight: 600;
    text-align: left;
    overflow-wrap: anywhere;
}

.ais-ccs-detail-empty {
    font-size: 12.5px;
    color: #94a3b8;
    font-style: italic;
}

.ais-ccs-card-actions {
    align-self: end;
    padding-top: 2px;
}

.ais-ccs-btn-open {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    padding: 10px 14px;
    border-radius: 9px;
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 100%);
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    border: 0;
    transition: opacity 0.15s ease;
}

.ais-ccs-btn-open:hover {
    opacity: 0.94;
    color: #ffffff;
}

.ais-ccs-empty-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 48px 24px;
    text-align: center;
}
</style>

<div class="container-fluid py-3">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Classroom</span>
            <h2><?= classroomEscape($pageTitle) ?></h2>
            <p>
                <?= $userRole === 'faculty'
                    ? 'Manage your classes and connect with your students.'
                    : 'View your enrolled classes and access learning materials.' ?>
            </p>
        </div>

        <div class="ais-ccs-banner-right">
            <span class="ais-ccs-role-pill">
                <i class="bi <?= $userRole === 'faculty' ? 'bi-person-workspace' : 'bi-person-badge' ?>"></i>
                <?= $userRole === 'faculty' ? 'Faculty' : 'Student' ?>
            </span>
            <?php if ($userRole !== 'faculty'): ?>
                <a href="/AIS/student-portal/class-schedule" class="ais-ccs-btn-ghost">
                    <i class="bi bi-calendar-week"></i>
                    My Schedule
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="ais-ccs-stats-grid">
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label"><?= $userRole === 'faculty' ? 'Assigned Classes' : 'Enrolled Classes' ?></div>
            <div class="ais-ccs-stat-value"><?= $totalClasses ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Active Sections</div>
            <div class="ais-ccs-stat-value"><?= $sectionsCount ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Assigned Rooms</div>
            <div class="ais-ccs-stat-value"><?= $roomsCount ?></div>
        </div>
        <?php if ($userRole === 'faculty'): ?>
            <div class="ais-ccs-stat-card">
                <div class="ais-ccs-stat-label">Total Students</div>
                <div class="ais-ccs-stat-value"><?= $totalStudents ?></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($classes)): ?>
        <div class="ais-ccs-empty-card">
            <div class="mb-3">
                <i class="bi bi-easel2 display-4 text-muted"></i>
            </div>
            <h5 class="fw-bold mb-1">No Classes Available</h5>
            <p class="text-muted mb-0">
                <?= $userRole === 'faculty'
                    ? 'You currently have no assigned classes.'
                    : 'You do not have any approved enrolled classes yet.' ?>
            </p>
        </div>
    <?php else: ?>
        <?php if ($totalClasses > 1): ?>
            <div class="ais-ccs-toolbar">
                <div class="ais-ccs-toolbar-left">
                    <div class="ais-ccs-search-wrap">
                        <i class="bi bi-search ais-ccs-search-icon"></i>
                        <input
                            type="text"
                            id="aisCcsSearchInput"
                            class="ais-ccs-input ais-ccs-search-input"
                            placeholder="Search subject, section, room, or instructor..."
                            autocomplete="off"
                        >
                    </div>

                    <?php if (count($uniqueSections) > 1): ?>
                        <select id="aisCcsSectionFilter" class="ais-ccs-select" aria-label="Filter by Section">
                            <option value="">All Sections</option>
                            <?php foreach ($uniqueSections as $secOption): ?>
                                <option value="<?= classroomEscape($secOption) ?>">
                                    <?= classroomEscape($secOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <?php if (count($uniqueDays) > 1): ?>
                        <select id="aisCcsDayFilter" class="ais-ccs-select" aria-label="Filter by Day">
                            <option value="">All Days</option>
                            <?php foreach ($uniqueDays as $dayOption): ?>
                                <option value="<?= classroomEscape($dayOption) ?>">
                                    <?= classroomEscape($dayOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <span id="aisCcsVisibleCount" class="ais-ccs-count-label">
                    Showing <?= $totalClasses ?> class(es)
                </span>
            </div>
        <?php endif; ?>

        <div class="ais-ccs-cards-grid" id="aisCcsCardsGrid">
            <?php foreach ($classes as $class): ?>
                <?php
                $scheduleId = (int) ($class['schedule_id'] ?? 0);
                $subjectCode = trim((string) ($class['subject_code'] ?? ''));
                $subjectName = trim((string) ($class['subject_name'] ?? 'Untitled Subject'));
                $sectionCode = trim((string) ($class['section_code'] ?? 'N/A'));

                $facultyName = trim(
                    ($class['faculty_first_name'] ?? '') . ' ' .
                    ($class['faculty_last_name'] ?? '')
                );

                $studentCount = (int) ($class['student_count'] ?? 0);
                $days = trim((string) ($class['days'] ?? ''));
                $startFmt = $formatClassroomTime((string) ($class['start_time'] ?? ''));
                $endFmt = $formatClassroomTime((string) ($class['end_time'] ?? ''));
                $timeText = ($startFmt !== '' || $endFmt !== '')
                    ? $startFmt . (($startFmt !== '' && $endFmt !== '') ? ' - ' : '') . $endFmt
                    : '';
                $room = trim((string) ($class['room'] ?? ''));

                $hasAnyDetail = ($userRole === 'student' && $facultyName !== '')
                    || $days !== ''
                    || $timeText !== ''
                    || $room !== ''
                    || $userRole === 'faculty';

                $searchBlob = strtolower(
                    $subjectCode . ' ' .
                    $subjectName . ' ' .
                    $sectionCode . ' ' .
                    $facultyName . ' ' .
                    $days . ' ' .
                    $room
                );
                ?>

                <article
                    class="ais-ccs-card-item"
                    data-search="<?= classroomEscape($searchBlob) ?>"
                    data-section="<?= classroomEscape($sectionCode) ?>"
                    data-day="<?= classroomEscape($days) ?>"
                >
                    <div class="ais-ccs-card-top">
                        <span class="ais-ccs-code-badge">
                            <i class="bi bi-journal-code"></i>
                            <?= classroomEscape($subjectCode !== '' ? $subjectCode : 'SUBJECT') ?>
                        </span>
                        <span class="ais-ccs-section-badge">
                            <i class="bi bi-people"></i>
                            <?= classroomEscape($sectionCode) ?>
                        </span>
                    </div>

                    <h3 class="ais-ccs-card-title">
                        <?= classroomEscape($subjectName) ?>
                    </h3>

                    <div class="ais-ccs-detail-box">
                        <?php if ($userRole === 'student' && $facultyName !== ''): ?>
                            <div class="ais-ccs-detail-line">
                                <span class="ais-ccs-detail-key"><i class="bi bi-person-badge"></i> Instructor</span>
                                <span class="ais-ccs-detail-val"><?= classroomEscape($facultyName) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($days !== ''): ?>
                            <div class="ais-ccs-detail-line">
                                <span class="ais-ccs-detail-key"><i class="bi bi-calendar3"></i> Day(s)</span>
                                <span class="ais-ccs-detail-val"><?= classroomEscape($days) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($timeText !== ''): ?>
                            <div class="ais-ccs-detail-line">
                                <span class="ais-ccs-detail-key"><i class="bi bi-clock"></i> Time</span>
                                <span class="ais-ccs-detail-val"><?= classroomEscape($timeText) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($room !== ''): ?>
                            <div class="ais-ccs-detail-line">
                                <span class="ais-ccs-detail-key"><i class="bi bi-geo-alt"></i> Room</span>
                                <span class="ais-ccs-detail-val"><?= classroomEscape($room) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($userRole === 'faculty'): ?>
                            <div class="ais-ccs-detail-line">
                                <span class="ais-ccs-detail-key"><i class="bi bi-people"></i> Enrolled</span>
                                <span class="ais-ccs-detail-val"><?= $studentCount ?> student(s)</span>
                            </div>
                        <?php endif; ?>

                        <?php if (!$hasAnyDetail): ?>
                            <div class="ais-ccs-detail-empty">
                                Schedule and room details pending.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ais-ccs-card-actions">
                        <a
                            href="/AIS/classroom/show?id=<?= $scheduleId ?>"
                            class="ais-ccs-btn-open"
                        >
                            <i class="bi bi-box-arrow-in-right"></i>
                            Open Classroom
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="ais-ccs-empty-card" id="aisCcsNoMatchCard" style="display: none;">
            <h5 class="fw-bold mb-1">No Matching Classes Found</h5>
            <p class="text-muted mb-0">Try adjusting your search input or clearing the section/day filter.</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('aisCcsSearchInput');
    const sectionFilter = document.getElementById('aisCcsSectionFilter');
    const dayFilter = document.getElementById('aisCcsDayFilter');
    const grid = document.getElementById('aisCcsCardsGrid');
    const visibleCountLabel = document.getElementById('aisCcsVisibleCount');
    const noMatchCard = document.getElementById('aisCcsNoMatchCard');

    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.ais-ccs-card-item[data-search]'));

    function filterClassCards() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const section = sectionFilter ? sectionFilter.value : '';
        const day = dayFilter ? dayFilter.value : '';
        let visibleCount = 0;

        cards.forEach(function (card) {
            const blob = card.getAttribute('data-search') || '';
            const cardSec = card.getAttribute('data-section') || '';
            const cardDay = card.getAttribute('data-day') || '';

            const matchesQuery = !query || blob.includes(query);
            const matchesSec = !section || cardSec === section;
            const matchesDay = !day || cardDay === day;

            if (matchesQuery && matchesSec && matchesDay) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (visibleCountLabel) {
            visibleCountLabel.textContent = `Showing ${visibleCount} of ${cards.length} class(es)`;
        }

        if (noMatchCard) {
            noMatchCard.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    if (searchInput) searchInput.addEventListener('input', filterClassCards);
    if (sectionFilter) sectionFilter.addEventListener('change', filterClassCards);
    if (dayFilter) dayFilter.addEventListener('change', filterClassCards);
});
</script>