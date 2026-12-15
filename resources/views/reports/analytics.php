<?php
/**
 * @var int|null $totalEnrollments
 * @var int|null $approvedEnrollments
 * @var int|null $pendingEnrollments
 * @var int|null $rejectedEnrollments
 * @var int|null $cancelledEnrollments
 * @var array<int, array<string, mixed>>|null $programAnalytics
 * @var array<int, array<string, mixed>>|null $yearLevelAnalytics
 * @var array<int, array<string, mixed>>|null $schoolYearAnalytics
 * @var array<int, array<string, mixed>>|null $semesterAnalytics
 */

$totalEnrollments = isset($totalEnrollments) ? (int) $totalEnrollments : 0;
$approvedEnrollments = isset($approvedEnrollments) ? (int) $approvedEnrollments : 0;
$pendingEnrollments = isset($pendingEnrollments) ? (int) $pendingEnrollments : 0;
$rejectedEnrollments = isset($rejectedEnrollments) ? (int) $rejectedEnrollments : 0;
$cancelledEnrollments = isset($cancelledEnrollments) ? (int) $cancelledEnrollments : 0;

$programAnalytics = isset($programAnalytics) && is_array($programAnalytics) ? $programAnalytics : [];
$yearLevelAnalytics = isset($yearLevelAnalytics) && is_array($yearLevelAnalytics) ? $yearLevelAnalytics : [];
$schoolYearAnalytics = isset($schoolYearAnalytics) && is_array($schoolYearAnalytics) ? $schoolYearAnalytics : [];
$semesterAnalytics = isset($semesterAnalytics) && is_array($semesterAnalytics) ? $semesterAnalytics : [];

function analyticsEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function analyticsBarWidth(float $value, float $max): float
{
    if ($max <= 0) {
        return 0.0;
    }

    return max(0.0, min(100.0, ($value / $max) * 100));
}

$statusData = [
    'Approved' => [
        'count' => $approvedEnrollments,
        'color' => '#16a34a',
        'badgeBg' => '#dcfce7',
        'badgeText' => '#15803d',
    ],
    'Pending' => [
        'count' => $pendingEnrollments,
        'color' => '#d97706',
        'badgeBg' => '#fef3c7',
        'badgeText' => '#b45309',
    ],
    'Rejected' => [
        'count' => $rejectedEnrollments,
        'color' => '#dc2626',
        'badgeBg' => '#fee2e2',
        'badgeText' => '#b91c1c',
    ],
    'Cancelled' => [
        'count' => $cancelledEnrollments,
        'color' => '#64748b',
        'badgeBg' => '#f1f5f9',
        'badgeText' => '#475569',
    ],
];

$approvalRate = $totalEnrollments > 0
    ? round(($approvedEnrollments / $totalEnrollments) * 100, 1)
    : null;

// Pre-compute max values for proportional bars
$maxProgram = 0;
foreach ($programAnalytics as $item) {
    $maxProgram = max($maxProgram, (int) ($item['total_enrollments'] ?? 0));
}

$maxYear = 0;
foreach ($yearLevelAnalytics as $item) {
    $maxYear = max($maxYear, (int) ($item['total_enrollments'] ?? 0));
}

$maxSchoolYear = 0;
foreach ($schoolYearAnalytics as $item) {
    $maxSchoolYear = max($maxSchoolYear, (int) ($item['total_enrollments'] ?? 0));
}

$maxSemester = 0;
foreach ($semesterAnalytics as $item) {
    $maxSemester = max($maxSemester, (int) ($item['total_enrollments'] ?? 0));
}

?>

<style>
    .aa-wrapper {
        --aa-surface: #ffffff;
        --aa-border: #e2e8f0;
        --aa-text: #0f172a;
        --aa-muted: #64748b;
        --aa-primary: #2563eb;
        --aa-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--aa-text);
        font-family: inherit;
    }

    /* Header Card */
    .aa-header-card {
        background: var(--aa-surface);
        border: 1px solid var(--aa-border);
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

    .aa-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .aa-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--aa-text);
    }

    .aa-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--aa-muted);
    }

    /* Buttons */
    .aa-btn {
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

    .aa-btn-primary {
        background: var(--aa-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .aa-btn-primary:hover {
        background: var(--aa-primary-hover);
    }

    /* Summary Strip */
    .aa-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }

    .aa-stat-card {
        background: var(--aa-surface);
        border: 1px solid var(--aa-border);
        border-radius: 10px;
        padding: 15px 18px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .aa-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--aa-muted);
    }

    .aa-stat-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        flex-wrap: wrap;
    }

    .aa-stat-value {
        font-size: 24px;
        font-weight: 700;
        color: var(--aa-text);
        font-variant-numeric: tabular-nums;
    }

    .aa-stat-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: #15803d;
        background: #dcfce7;
        padding: 2px 7px;
        border-radius: 999px;
    }

    /* 2-Column Analytics Grid */
    .aa-panels-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
        gap: 18px;
        margin-bottom: 18px;
    }

    .aa-panel {
        background: var(--aa-surface);
        border: 1px solid var(--aa-border);
        border-radius: 12px;
        padding: 20px 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }

    .aa-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 10px;
        padding-bottom: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid #f1f5f9;
    }

    .aa-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: var(--aa-text);
    }

    .aa-panel-meta {
        font-size: 12px;
        color: var(--aa-muted);
    }

    /* Bar Rows */
    .aa-bar-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .aa-bar-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .aa-bar-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        font-size: 13.5px;
    }

    .aa-bar-label {
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .aa-bar-sublabel {
        font-size: 12px;
        font-weight: 400;
        color: var(--aa-muted);
    }

    .aa-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .aa-bar-metric {
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .aa-pct-tag {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--aa-muted);
        background: #f1f5f9;
        padding: 1.5px 7px;
        border-radius: 999px;
    }

    .aa-track {
        width: 100%;
        height: 10px;
        background: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
    }

    .aa-fill {
        height: 100%;
        border-radius: 999px;
        background: #2563eb;
        transition: width 0.25s ease;
    }

    .aa-empty-note {
        padding: 28px 16px;
        text-align: center;
        color: var(--aa-muted);
        font-size: 13.5px;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px dashed #cbd5e1;
    }

    /* Print-Only Header */
    .aa-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .aa-wrapper {
            padding: 12px;
        }
        .aa-panels-grid {
            grid-template-columns: 1fr;
        }
    }

    @media print {
        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        nav,
        header,
        footer,
        .aa-header-card,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }

        .aa-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .aa-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .aa-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .aa-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .aa-stats-grid {
            grid-template-columns: repeat(5, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 12px !important;
        }

        .aa-stat-card {
            padding: 8px 10px !important;
            box-shadow: none !important;
        }

        .aa-stat-value {
            font-size: 15px !important;
        }

        .aa-panels-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px !important;
        }

        .aa-panel {
            padding: 12px 14px !important;
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>

<div class="aa-wrapper">

    <!-- Print-Only Official Report Header -->
    <div class="aa-print-header">
        <h1>Academic Information System — Academic &amp; Enrollment Analytics</h1>
        <div class="aa-print-meta">
            <strong>Total Enrollments:</strong> <?= number_format($totalEnrollments) ?> &bull;
            <strong>Generated:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Screen Header -->
    <div class="aa-header-card">
        <div>
            <div class="aa-eyebrow">Academic Intelligence</div>
            <h2 class="aa-title">Academic / Enrollment Analytics</h2>
            <p class="aa-subtitle">Enrollment statistics, status distribution, and multi-term academic trends.</p>
        </div>

        <button
            type="button"
            onclick="window.print()"
            class="aa-btn aa-btn-primary"
        >
            &#128424; Print Analytics Report
        </button>
    </div>

    <!-- Summary KPI Cards -->
    <div class="aa-stats-grid">
        <div class="aa-stat-card">
            <span class="aa-stat-label">Total Enrollments</span>
            <div class="aa-stat-row">
                <span class="aa-stat-value"><?= number_format($totalEnrollments) ?></span>
            </div>
        </div>

        <div class="aa-stat-card">
            <span class="aa-stat-label">Approved</span>
            <div class="aa-stat-row">
                <span class="aa-stat-value" style="color:#15803d;">
                    <?= number_format($approvedEnrollments) ?>
                </span>
                <?php if ($approvalRate !== null): ?>
                    <span class="aa-stat-pill"><?= $approvalRate ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="aa-stat-card">
            <span class="aa-stat-label">Pending</span>
            <div class="aa-stat-row">
                <span class="aa-stat-value" style="color:#b45309;">
                    <?= number_format($pendingEnrollments) ?>
                </span>
            </div>
        </div>

        <div class="aa-stat-card">
            <span class="aa-stat-label">Rejected</span>
            <div class="aa-stat-row">
                <span class="aa-stat-value" style="color:#b91c1c;">
                    <?= number_format($rejectedEnrollments) ?>
                </span>
            </div>
        </div>

        <div class="aa-stat-card">
            <span class="aa-stat-label">Cancelled</span>
            <div class="aa-stat-row">
                <span class="aa-stat-value" style="color:#475569;">
                    <?= number_format($cancelledEnrollments) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Row 1: Status Distribution & Program Breakdown -->
    <div class="aa-panels-grid">

        <!-- Enrollment Status Distribution -->
        <div class="aa-panel">
            <div class="aa-panel-header">
                <h3 class="aa-panel-title">Enrollment Status Distribution</h3>
                <span class="aa-panel-meta">Share of total</span>
            </div>

            <div class="aa-bar-list">
                <?php foreach ($statusData as $status => $meta): ?>
                    <?php
                    $count = (int) $meta['count'];
                    $percentage = analyticsBarWidth((float) $count, (float) $totalEnrollments);
                    ?>

                    <div class="aa-bar-item">
                        <div class="aa-bar-top">
                            <span class="aa-bar-label">
                                <span
                                    class="aa-dot"
                                    style="background: <?= analyticsEscape($meta['color']) ?>;"
                                ></span>
                                <?= analyticsEscape($status) ?>
                            </span>

                            <span class="aa-bar-metric">
                                <?= number_format($count) ?>
                                <span
                                    class="aa-pct-tag"
                                    style="background:<?= analyticsEscape($meta['badgeBg']) ?>;color:<?= analyticsEscape($meta['badgeText']) ?>;"
                                >
                                    <?= number_format($percentage, 1) ?>%
                                </span>
                            </span>
                        </div>

                        <div class="aa-track">
                            <div
                                class="aa-fill"
                                style="width: <?= number_format($percentage, 2) ?>%; background: <?= analyticsEscape($meta['color']) ?>;"
                            ></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Enrollment per Program -->
        <div class="aa-panel">
            <div class="aa-panel-header">
                <h3 class="aa-panel-title">Enrollment per Program</h3>
                <span class="aa-panel-meta"><?= count($programAnalytics) ?> program(s)</span>
            </div>

            <?php if (empty($programAnalytics)): ?>
                <div class="aa-empty-note">No program analytics data available.</div>
            <?php else: ?>
                <div class="aa-bar-list">
                    <?php foreach ($programAnalytics as $item): ?>
                        <?php
                        $count = (int) ($item['total_enrollments'] ?? 0);
                        $width = analyticsBarWidth((float) $count, (float) $maxProgram);
                        $share = $totalEnrollments > 0
                            ? round(($count / $totalEnrollments) * 100, 1)
                            : 0.0;
                        $programCode = trim((string) ($item['program_code'] ?? ''));
                        $programName = trim((string) ($item['program_name'] ?? ''));
                        ?>

                        <div class="aa-bar-item">
                            <div class="aa-bar-top">
                                <span class="aa-bar-label">
                                    <?= analyticsEscape($programCode !== '' ? $programCode : 'Unknown') ?>
                                    <?php if ($programName !== ''): ?>
                                        <span class="aa-bar-sublabel">
                                            — <?= analyticsEscape($programName) ?>
                                        </span>
                                    <?php endif; ?>
                                </span>

                                <span class="aa-bar-metric">
                                    <?= number_format($count) ?>
                                    <span class="aa-pct-tag"><?= number_format($share, 1) ?>%</span>
                                </span>
                            </div>

                            <div class="aa-track">
                                <div
                                    class="aa-fill"
                                    style="width: <?= number_format($width, 2) ?>%; background: #2563eb;"
                                ></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Row 2: Year Level, School Year, & Semester Trends -->
    <div class="aa-panels-grid">

        <!-- Enrollment per Year Level -->
        <div class="aa-panel">
            <div class="aa-panel-header">
                <h3 class="aa-panel-title">Enrollment per Year Level</h3>
                <span class="aa-panel-meta">Student distribution</span>
            </div>

            <?php if (empty($yearLevelAnalytics)): ?>
                <div class="aa-empty-note">No year-level data available.</div>
            <?php else: ?>
                <div class="aa-bar-list">
                    <?php foreach ($yearLevelAnalytics as $item): ?>
                        <?php
                        $count = (int) ($item['total_enrollments'] ?? 0);
                        $width = analyticsBarWidth((float) $count, (float) $maxYear);
                        $share = $totalEnrollments > 0
                            ? round(($count / $totalEnrollments) * 100, 1)
                            : 0.0;
                        ?>

                        <div class="aa-bar-item">
                            <div class="aa-bar-top">
                                <span class="aa-bar-label">
                                    Year <?= analyticsEscape((string) ($item['year_level'] ?? '')) ?>
                                </span>

                                <span class="aa-bar-metric">
                                    <?= number_format($count) ?>
                                    <span class="aa-pct-tag"><?= number_format($share, 1) ?>%</span>
                                </span>
                            </div>

                            <div class="aa-track">
                                <div
                                    class="aa-fill"
                                    style="width: <?= number_format($width, 2) ?>%; background: #0284c7;"
                                ></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Enrollment per School Year -->
        <div class="aa-panel">
            <div class="aa-panel-header">
                <h3 class="aa-panel-title">Enrollment per School Year</h3>
                <span class="aa-panel-meta">Annual trend</span>
            </div>

            <?php if (empty($schoolYearAnalytics)): ?>
                <div class="aa-empty-note">No school year data available.</div>
            <?php else: ?>
                <div class="aa-bar-list">
                    <?php foreach ($schoolYearAnalytics as $item): ?>
                        <?php
                        $count = (int) ($item['total_enrollments'] ?? 0);
                        $width = analyticsBarWidth((float) $count, (float) $maxSchoolYear);
                        ?>

                        <div class="aa-bar-item">
                            <div class="aa-bar-top">
                                <span class="aa-bar-label">
                                    <?= analyticsEscape((string) ($item['school_year'] ?? '')) ?>
                                </span>

                                <span class="aa-bar-metric">
                                    <?= number_format($count) ?>
                                </span>
                            </div>

                            <div class="aa-track">
                                <div
                                    class="aa-fill"
                                    style="width: <?= number_format($width, 2) ?>%; background: #4f46e5;"
                                ></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Row 3: Full-Width Semester Trend -->
    <div class="aa-panel">
        <div class="aa-panel-header">
            <h3 class="aa-panel-title">Enrollment per Semester</h3>
            <span class="aa-panel-meta">Term-by-term comparison</span>
        </div>

        <?php if (empty($semesterAnalytics)): ?>
            <div class="aa-empty-note">No semester data available.</div>
        <?php else: ?>
            <div class="aa-bar-list">
                <?php foreach ($semesterAnalytics as $item): ?>
                    <?php
                    $count = (int) ($item['total_enrollments'] ?? 0);
                    $width = analyticsBarWidth((float) $count, (float) $maxSemester);
                    ?>

                    <div class="aa-bar-item">
                        <div class="aa-bar-top">
                            <span class="aa-bar-label">
                                <?= analyticsEscape((string) ($item['school_year'] ?? '')) ?>
                                &mdash;
                                <?= analyticsEscape((string) ($item['semester_name'] ?? '')) ?>
                            </span>

                            <span class="aa-bar-metric">
                                <?= number_format($count) ?>
                            </span>
                        </div>

                        <div class="aa-track">
                            <div
                                class="aa-fill"
                                style="width: <?= number_format($width, 2) ?>%; background: #0d9488;"
                            ></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>