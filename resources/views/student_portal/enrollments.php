<?php
/** @var string|null $title */
/** @var array $enrollments */
/** @var array|false|null $student */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$enrollments = is_array($enrollments ?? null) ? $enrollments : [];
$student = is_array($student ?? null) ? $student : [];
$flashSuccess = $flashSuccess ?? ($_SESSION['flash_success'] ?? null);
$flashError = $flashError ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$firstNonEmpty = static function (array $row, array $keys, array $fallbackRow = []): string {
    foreach ([$row, $fallbackRow] as $src) {
        if (!is_array($src) || empty($src)) {
            continue;
        }
        foreach ($keys as $key) {
            if (array_key_exists($key, $src) && $src[$key] !== null) {
                $val = trim((string) $src[$key]);
                if ($val !== '') {
                    return $val;
                }
            }
        }
    }
    return '';
};

$formatDateDisplay = static function (string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($raw);
    if ($ts !== false) {
        return date('M d, Y', $ts);
    }
    return $raw;
};

$totalRecords = count($enrollments);
$officiallyEnrolledCount = 0;
$inProgressCount = 0;

foreach ($enrollments as $rec) {
    $st = strtolower(trim((string) (
        $rec['enrollment_status']
        ?? $rec['status']
        ?? ''
    )));
    if (
        str_contains($st, 'officially enrolled') ||
        str_contains($st, 'enrolled') ||
        str_contains($st, 'approved')
    ) {
        $officiallyEnrolledCount++;
    } elseif (
        str_contains($st, 'enlist') ||
        str_contains($st, 'schedul') ||
        str_contains($st, 'pending') ||
        str_contains($st, 'assess')
    ) {
        $inProgressCount++;
    }
}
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

<section class="ais-page" aria-labelledby="student-enrollments-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-enrollments-heading"><?= $e($title ?? 'My Enrollment') ?></h1>
            <p>View your academic term enrollment records, status, and enlistment dates</p>
        </div>
        <div class="ais-ccs-banner-actions">
            <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
            <a href="/student-portal/profile" class="ais-ccs-btn-ghost">My Profile</a>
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
            <div class="ais-ccs-stat-label">Total Term Records</div>
            <div class="ais-ccs-stat-value"><?= $e($totalRecords) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Officially Enrolled</div>
            <div class="ais-ccs-stat-value"><?= $e($officiallyEnrolledCount) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">In Progress / Enlisted</div>
            <div class="ais-ccs-stat-value"><?= $e($inProgressCount) ?></div>
        </div>
    </div>

    <div class="ais-ccs-card">
        <h2 class="ais-ccs-card-title">Enrollment Records</h2>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Academic Year / Semester</th>
                        <th scope="col">Program / Year</th>
                        <th scope="col">Enrollment Status</th>
                        <th scope="col">Date Enlisted</th>
                        <th scope="col">Date Enrolled</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($enrollments)): ?>
                        <?php foreach ($enrollments as $row): ?>
                            <?php
                            $termLabel = $firstNonEmpty($row, ['term_label', 'academic_term']);
                            if ($termLabel === '') {
                                $sy = $firstNonEmpty($row, ['school_year', 'sy', 'academic_year']);
                                $sem = $firstNonEmpty($row, ['semester_name', 'semester', 'term_name']);
                                $termLabel = trim("{$sy}, {$sem}", ', ');
                            }

                            $progCode = $firstNonEmpty(
                                $row,
                                ['program_code', 'course_code', 'program', 'program_name'],
                                $student
                            );
                            $yrLvl = $firstNonEmpty(
                                $row,
                                ['year_level', 'current_year_level', 'yr_level', 'year'],
                                $student
                            );
                            $yrFormatted = $yrLvl !== ''
                                ? (stripos($yrLvl, 'year') === 0 ? $yrLvl : "Year {$yrLvl}")
                                : '';
                            $progYrLabel = trim(implode(' — ', array_filter([
                                $progCode !== '' ? strtoupper($progCode) : '',
                                $yrFormatted,
                            ])), ' —');

                            $rawStatus = $firstNonEmpty($row, ['enrollment_status', 'status']);
                            if ($rawStatus === '') {
                                $rawStatus = 'Not Enlisted';
                            }
                            $statusLower = strtolower($rawStatus);
                            $badgeClass = match (true) {
                                str_contains($statusLower, 'officially enrolled'),
                                str_contains($statusLower, 'enrolled'),
                                str_contains($statusLower, 'approved') => 'status-active',
                                str_contains($statusLower, 'enlist'),
                                str_contains($statusLower, 'schedul'),
                                str_contains($statusLower, 'pending'),
                                str_contains($statusLower, 'assess') => 'status-pending',
                                default => 'status-inactive',
                            };

                            $enlistedRaw = $firstNonEmpty($row, [
                                'date_enlisted',
                                'enlisted_at',
                                'enlisted_date',
                                'date_applied',
                                'created_at',
                            ]);
                            $enrolledRaw = $firstNonEmpty($row, [
                                'date_enrolled',
                                'enrolled_at',
                                'enrolled_date',
                                'date_approved',
                                'approved_at',
                                'updated_at',
                            ]);

                            $dateEnlisted = $formatDateDisplay($enlistedRaw);
                            $dateEnrolled = $formatDateDisplay($enrolledRaw);
                            ?>
                            <tr>
                                <td><strong><?= $e($termLabel !== '' ? $termLabel : 'N/A') ?></strong></td>
                                <td><?= $e($progYrLabel !== '' ? $progYrLabel : '—') ?></td>
                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($rawStatus) ?>
                                    </span>
                                </td>
                                <td><?= $e($dateEnlisted !== '' ? $dateEnlisted : '—') ?></td>
                                <td><?= $e($dateEnrolled !== '' ? $dateEnrolled : '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-cell">No enrollment records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>