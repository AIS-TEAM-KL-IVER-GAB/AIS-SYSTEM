<?php
/** @var string|null $title */
/** @var array $grades */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$grades = is_array($grades ?? null) ? $grades : [];
$flashSuccess = $flashSuccess ?? ($_SESSION['flash_success'] ?? null);
$flashError = $flashError ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$totalSubjects = count($grades);
$totalUnits = 0.0;
$weightedGradeSum = 0.0;
$gradedCount = 0;

foreach ($grades as $row) {
    $u = $row['units'] ?? $row['credit_units'] ?? $row['credits'] ?? 0;
    $unitVal = is_numeric($u) ? (float) $u : 0.0;
    $totalUnits += $unitVal;

    $gRaw = $row['final_grade'] ?? $row['grade'] ?? $row['numeric_grade'] ?? '';
    if (is_numeric($gRaw) && $unitVal > 0) {
        $gradeNum = (float) $gRaw;
        $weightedGradeSum += ($gradeNum * $unitVal);
        $gradedCount++;
    }
}

$gwaDisplay = ($gradedCount > 0 && $totalUnits > 0)
    ? number_format($weightedGradeSum / $totalUnits, 2)
    : '—';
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

<section class="ais-page" aria-labelledby="student-grades-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-grades-heading"><?= $e($title ?? 'My Grades') ?></h1>
            <p>View your subject grades, credit units, term records, and remarks</p>
        </div>
        <div class="ais-ccs-banner-actions">
            <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
            <a href="/student-portal/enrollments" class="ais-ccs-btn-ghost">My Enrollment</a>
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
            <div class="ais-ccs-stat-label">Subjects Listed</div>
            <div class="ais-ccs-stat-value"><?= $e($totalSubjects) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Total Units</div>
            <div class="ais-ccs-stat-value"><?= $e(rtrim(rtrim(number_format($totalUnits, 2, '.', ''), '0'), '.') ?: '0') ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Computed GWA</div>
            <div class="ais-ccs-stat-value"><?= $e($gwaDisplay) ?></div>
        </div>
    </div>

    <div class="ais-ccs-card">
        <h2 class="ais-ccs-card-title">Academic Grades</h2>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Term</th>
                        <th scope="col">Subject Code</th>
                        <th scope="col">Subject Description</th>
                        <th scope="col">Units</th>
                        <th scope="col">Grade</th>
                        <th scope="col">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($grades)): ?>
                        <?php foreach ($grades as $row): ?>
                            <?php
                            $termLabel = trim((string) ($row['term_label'] ?? ''));
                            if ($termLabel === '') {
                                $sy = trim((string) ($row['school_year'] ?? ''));
                                $sem = trim((string) ($row['semester_name'] ?? ''));
                                $termLabel = trim("{$sy}, {$sem}", ', ');
                            }

                            $subjCode = trim((string) ($row['subject_code'] ?? $row['course_code'] ?? $row['code'] ?? ''));
                            $subjName = trim((string) ($row['subject_name'] ?? $row['course_title'] ?? $row['subject_title'] ?? $row['name'] ?? ''));
                            $unitsRaw = $row['units'] ?? $row['credit_units'] ?? $row['credits'] ?? '';
                            $unitsDisplay = ($unitsRaw !== '' && $unitsRaw !== null) ? (string) $unitsRaw : '—';

                            $gradeRaw = trim((string) ($row['final_grade'] ?? $row['grade'] ?? $row['numeric_grade'] ?? ''));
                            $gradeDisplay = $gradeRaw !== '' ? $gradeRaw : '—';

                            $remarksRaw = trim((string) ($row['remarks'] ?? $row['status'] ?? ''));
                            if ($remarksRaw === '' && $gradeRaw !== '') {
                                if (is_numeric($gradeRaw)) {
                                    $remarksRaw = ((float) $gradeRaw <= 3.0) ? 'Passed' : 'Failed';
                                } else {
                                    $remarksRaw = ucwords(str_replace('_', ' ', strtolower($gradeRaw)));
                                }
                            }
                            if ($remarksRaw === '') {
                                $remarksRaw = 'Pending';
                            }

                            $remLower = strtolower($remarksRaw);
                            $badgeClass = match (true) {
                                str_contains($remLower, 'pass'),
                                str_contains($remLower, 'credit'),
                                str_contains($remLower, 'inc') && false => 'status-active',
                                str_contains($remLower, 'fail'),
                                str_contains($remLower, 'drop') => 'status-inactive',
                                default => 'status-pending',
                            };
                            ?>
                            <tr>
                                <td><?= $e($termLabel !== '' ? $termLabel : '—') ?></td>
                                <td><span class="code-badge"><?= $e($subjCode !== '' ? $subjCode : 'N/A') ?></span></td>
                                <td><strong><?= $e($subjName !== '' ? $subjName : 'N/A') ?></strong></td>
                                <td><?= $e($unitsDisplay) ?></td>
                                <td><strong><?= $e($gradeDisplay) ?></strong></td>
                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($remarksRaw) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-cell">No grade records available yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>