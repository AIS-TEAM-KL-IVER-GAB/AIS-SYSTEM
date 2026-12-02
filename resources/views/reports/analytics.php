<?php

$totalEnrollments = $totalEnrollments ?? 0;
$approvedEnrollments = $approvedEnrollments ?? 0;
$pendingEnrollments = $pendingEnrollments ?? 0;
$rejectedEnrollments = $rejectedEnrollments ?? 0;
$cancelledEnrollments = $cancelledEnrollments ?? 0;

$programAnalytics = $programAnalytics ?? [];
$yearLevelAnalytics = $yearLevelAnalytics ?? [];
$schoolYearAnalytics = $schoolYearAnalytics ?? [];
$semesterAnalytics = $semesterAnalytics ?? [];

$statusData = [
    'Approved' => $approvedEnrollments,
    'Pending' => $pendingEnrollments,
    'Rejected' => $rejectedEnrollments,
    'Cancelled' => $cancelledEnrollments
];

function analyticsBarWidth(float $value, float $max): float
{
    if ($max <= 0) {
        return 0;
    }

    return min(100, ($value / $max) * 100);
}

?>

<div class="container">

    <h2>Academic / Enrollment Analytics</h2>

    <p>Enrollment statistics, distribution and academic trends</p>

    <!-- SUMMARY CARDS -->

    <div style="
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
        gap:15px;
        margin-bottom:30px;
    ">

        <div style="border:1px solid #ddd;padding:20px;border-radius:10px;">
            <h4>Total Enrollments</h4>
            <h2><?= number_format($totalEnrollments) ?></h2>
        </div>

        <div style="border:1px solid #ddd;padding:20px;border-radius:10px;">
            <h4>Approved</h4>
            <h2><?= number_format($approvedEnrollments) ?></h2>
        </div>

        <div style="border:1px solid #ddd;padding:20px;border-radius:10px;">
            <h4>Pending</h4>
            <h2><?= number_format($pendingEnrollments) ?></h2>
        </div>

        <div style="border:1px solid #ddd;padding:20px;border-radius:10px;">
            <h4>Rejected</h4>
            <h2><?= number_format($rejectedEnrollments) ?></h2>
        </div>

        <div style="border:1px solid #ddd;padding:20px;border-radius:10px;">
            <h4>Cancelled</h4>
            <h2><?= number_format($cancelledEnrollments) ?></h2>
        </div>

    </div>


<!-- ENROLLMENT STATUS -->

<div class="analytics-status-card">

    <h3>Enrollment Status Distribution</h3>

    <?php foreach ($statusData as $status => $count): ?>

        <?php
        $percentage = $totalEnrollments > 0
            ? ($count / $totalEnrollments) * 100
            : 0;

        $percentage = max(0, min(100, $percentage));
        ?>

        <div class="analytics-status-item">

            <div class="analytics-status-header">

                <strong>
                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>
                    <?= number_format($count) ?>
                    (<?= number_format($percentage, 1) ?>%)
                </span>

            </div>

            <div class="analytics-progress-track">

                <progress
                    class="analytics-progress"
                    value="<?= htmlspecialchars((string) $percentage, ENT_QUOTES, 'UTF-8') ?>"
                    max="100">
                    <?= number_format($percentage, 1) ?>%
                </progress>

            </div>

        </div>

    <?php endforeach; ?>

</div>



<!-- ENROLLMENT STATUS -->

<div class="analytics-status-card">

    <h3>Enrollment Status Distribution</h3>

    <?php foreach ($statusData as $status => $count): ?>

        <?php
        $percentage = $totalEnrollments > 0
            ? ($count / $totalEnrollments) * 100
            : 0;

        $percentage = max(0, min(100, $percentage));
        ?>

        <div class="analytics-status-item">

            <div class="analytics-status-header">

                <strong>
                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>
                    <?= number_format($count) ?>
                    (<?= number_format($percentage, 1) ?>%)
                </span>

            </div>

            <div class="analytics-progress-track">

                <progress
                    class="analytics-progress"
                    value="<?= htmlspecialchars((string) $percentage, ENT_QUOTES, 'UTF-8') ?>"
                    max="100">
                    <?= number_format($percentage, 1) ?>%
                </progress>

            </div>

        </div>

    <?php endforeach; ?>

</div>



<!-- YEAR LEVEL ANALYTICS -->

<div class="analytics-status-card">

    <h3>Enrollment per Year Level</h3>

    <?php
    $maxYear = 0;

    foreach ($yearLevelAnalytics as $item) {
        $maxYear = max(
            $maxYear,
            (int) $item['total_enrollments']
        );
    }
    ?>

    <?php if (empty($yearLevelAnalytics)): ?>

        <p>No year-level data available.</p>

    <?php else: ?>

        <?php foreach ($yearLevelAnalytics as $item): ?>

            <?php
            $count = (int) $item['total_enrollments'];

            $width = $maxYear > 0
                ? ($count / $maxYear) * 100
                : 0;

            $width = max(0, min(100, $width));
            ?>

            <div class="analytics-status-item">

                <div class="analytics-status-header">

                    <strong>
                        Year <?= htmlspecialchars(
                            (string) $item['year_level'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>

                    <span>
                        <?= number_format($count) ?>
                    </span>

                </div>

                <div class="analytics-progress-track">

                    <progress
                        class="analytics-progress"
                        value="<?= htmlspecialchars(
                            (string) $width,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        max="100">
                        <?= number_format($width, 1) ?>%
                    </progress>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>



<!-- SCHOOL YEAR ANALYTICS -->

<div class="analytics-status-card">

    <h3>Enrollment per School Year</h3>

    <?php
    $maxSchoolYear = 0;

    foreach ($schoolYearAnalytics as $item) {
        $maxSchoolYear = max(
            $maxSchoolYear,
            (int) $item['total_enrollments']
        );
    }
    ?>

    <?php if (empty($schoolYearAnalytics)): ?>

        <p>No school year data available.</p>

    <?php else: ?>

        <?php foreach ($schoolYearAnalytics as $item): ?>

            <?php
            $count = (int) $item['total_enrollments'];

            $width = $maxSchoolYear > 0
                ? ($count / $maxSchoolYear) * 100
                : 0;

            $width = max(0, min(100, $width));
            ?>

            <div class="analytics-status-item">

                <div class="analytics-status-header">

                    <strong>
                        <?= htmlspecialchars(
                            (string) $item['school_year'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>

                    <span>
                        <?= number_format($count) ?>
                    </span>

                </div>

                <div class="analytics-progress-track">

                    <progress
                        class="analytics-progress"
                        value="<?= htmlspecialchars(
                            (string) $width,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        max="100">
                        <?= number_format($width, 1) ?>%
                    </progress>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>



<!-- SEMESTER ANALYTICS -->

<div class="analytics-status-card">

    <h3>Enrollment per Semester</h3>

    <?php
    $maxSemester = 0;

    foreach ($semesterAnalytics as $item) {
        $maxSemester = max(
            $maxSemester,
            (int) $item['total_enrollments']
        );
    }
    ?>

    <?php if (empty($semesterAnalytics)): ?>

        <p>No semester data available.</p>

    <?php else: ?>

        <?php foreach ($semesterAnalytics as $item): ?>

            <?php
            $count = (int) $item['total_enrollments'];

            $width = $maxSemester > 0
                ? ($count / $maxSemester) * 100
                : 0;

            $width = max(0, min(100, $width));
            ?>

            <div class="analytics-status-item">

                <div class="analytics-status-header">

                    <strong>
                        <?= htmlspecialchars(
                            (string) $item['school_year'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        -

                        <?= htmlspecialchars(
                            (string) $item['semester_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>

                    <span>
                        <?= number_format($count) ?>
                    </span>

                </div>

                <div class="analytics-progress-track">

                    <progress
                        class="analytics-progress"
                        value="<?= htmlspecialchars(
                            (string) $width,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        max="100">
                        <?= number_format($width, 1) ?>%
                    </progress>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>


    <!-- PRINT -->

    <div style="margin-bottom:20px;">

        <button type="button" onclick="window.print()">
            Print Analytics Report
        </button>

    </div>

</div>

<style>

@media print {

    nav,
    button,
    a {
        display:none !important;
    }

    body {
        font-size:11px;
    }

    .container {
        width:100%;
        max-width:100%;
    }

    h2 {
        font-size:18px;
    }

    h3 {
        font-size:14px;
    }

}



/* ENROLLMENT STATUS DISTRIBUTION */

.analytics-status-card {
    border: 1px solid #ddd;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.analytics-status-item {
    margin-bottom: 20px;
}

.analytics-status-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    gap: 10px;
}

.analytics-progress-track {
    width: 100%;
}

.analytics-progress {
    appearance: none;
    -webkit-appearance: none;
    display: block;
    width: 100%;
    height: 22px;
    border: none;
    border-radius: 5px;
    overflow: hidden;
    background: #eee;
}

.analytics-progress::-webkit-progress-bar {
    background: #eee;
    border-radius: 5px;
}

.analytics-progress::-webkit-progress-value {
    background: #64748b;
    border-radius: 5px;
}

.analytics-progress::-moz-progress-bar {
    background: #64748b;
    border-radius: 5px;
}



</style>