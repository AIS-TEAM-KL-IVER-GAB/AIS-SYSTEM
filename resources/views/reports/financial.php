<?php

$financialRecords = $financialRecords ?? [];
$schoolYears = $schoolYears ?? [];
$semesters = $semesters ?? [];
$programs = $programs ?? [];

$totalAssessments = $totalAssessments ?? 0;
$totalAssessed = $totalAssessed ?? 0;
$totalCollected = $totalCollected ?? 0;
$totalBalance = $totalBalance ?? 0;

$paidCount = $paidCount ?? 0;
$partialCount = $partialCount ?? 0;
$unpaidCount = $unpaidCount ?? 0;

$selectedSchoolYear = $selectedSchoolYear ?? 0;
$selectedSemester = $selectedSemester ?? 0;
$selectedProgram = $selectedProgram ?? 0;

function financialFormat(float $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

?>

<div class="container">

    <h2>Financial Report</h2>

    <p>Financial summary, assessment records and payment balances</p>

    <!-- FILTERS -->
    <form method="GET"
          action="/AIS/reports/financial"
          id="financialFilterForm">

        <div style="
            display:flex;
            flex-wrap:wrap;
            gap:15px;
            margin-bottom:20px;
        ">

            <div>
                <label>School Year</label><br>

                <select name="school_year_id">
                    <option value="0">All School Years</option>

                    <?php foreach ($schoolYears as $sy): ?>
                        <option
                            value="<?= (int) $sy['school_year_id'] ?>"
                            <?= $selectedSchoolYear == $sy['school_year_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($sy['school_year']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Semester</label><br>

                <select name="semester_id">
                    <option value="0">All Semesters</option>

                    <?php foreach ($semesters as $sem): ?>
                        <option
                            value="<?= (int) $sem['semester_id'] ?>"
                            <?= $selectedSemester == $sem['semester_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($sem['semester_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Program</label><br>

                <select name="program_id">
                    <option value="0">All Programs</option>

                    <?php foreach ($programs as $program): ?>
                        <option
                            value="<?= (int) $program['program_id'] ?>"
                            <?= $selectedProgram == $program['program_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($program['program_code']) ?>
                            -
                            <?= htmlspecialchars($program['program_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="align-self:end;">
                <a href="/AIS/reports/financial">
                    Reset Filters
                </a>
            </div>

        </div>

    </form>

    <!-- SUMMARY CARDS -->
    <div style="
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
        gap:15px;
        margin-bottom:25px;
    ">

        <div style="
            border:1px solid #ddd;
            padding:20px;
            border-radius:10px;
        ">
            <h4>Total Assessments</h4>

            <h2><?= number_format($totalAssessments) ?></h2>
        </div>

        <div style="
            border:1px solid #ddd;
            padding:20px;
            border-radius:10px;
        ">
            <h4>Total Assessed</h4>

            <h2><?= financialFormat($totalAssessed) ?></h2>
        </div>

        <div style="
            border:1px solid #ddd;
            padding:20px;
            border-radius:10px;
        ">
            <h4>Total Collected</h4>

            <h2><?= financialFormat($totalCollected) ?></h2>
        </div>

        <div style="
            border:1px solid #ddd;
            padding:20px;
            border-radius:10px;
        ">
            <h4>Outstanding Balance</h4>

            <h2><?= financialFormat($totalBalance) ?></h2>
        </div>

    </div>

    <!-- PAYMENT STATUS SUMMARY -->
    <div style="
        display:flex;
        flex-wrap:wrap;
        gap:20px;
        margin-bottom:25px;
    ">

        <div style="
            border:1px solid #ddd;
            padding:15px;
            border-radius:8px;
        ">
            <strong>Paid:</strong>
            <?= number_format($paidCount) ?>
        </div>

        <div style="
            border:1px solid #ddd;
            padding:15px;
            border-radius:8px;
        ">
            <strong>Partial:</strong>
            <?= number_format($partialCount) ?>
        </div>

        <div style="
            border:1px solid #ddd;
            padding:15px;
            border-radius:8px;
        ">
            <strong>Unpaid:</strong>
            <?= number_format($unpaidCount) ?>
        </div>

    </div>

    <!-- PRINT BUTTON -->
    <div style="margin-bottom:20px;">

        <button type="button" onclick="window.print()">
            Print Financial Report
        </button>

    </div>

    <!-- FINANCIAL RECORDS TABLE -->
    <div style="overflow-x:auto;">

        <table style="
            width:100%;
            border-collapse:collapse;
            min-width:1200px;
        ">

            <thead>

                <tr style="background:#f2f2f2;">

                    <th style="padding:10px;border:1px solid #ddd;">
                        Student Number
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Student Name
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Program
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Year
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Section
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        School Year
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Semester
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Assessment Date
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Assessed Amount
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Amount Paid
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Balance
                    </th>

                    <th style="padding:10px;border:1px solid #ddd;">
                        Status
                    </th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($financialRecords)): ?>

                    <tr>
                        <td colspan="12"
                            style="padding:20px;text-align:center;border:1px solid #ddd;">

                            No financial records found.

                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($financialRecords as $record): ?>

                        <?php

                        $assessed = (float) $record['total_amount'];
                        $paid = (float) $record['total_paid'];
                        $balance = (float) $record['remaining_balance'];

                        if ($balance <= 0) {
                            $status = 'PAID';
                        } elseif ($paid > 0) {
                            $status = 'PARTIAL';
                        } else {
                            $status = 'UNPAID';
                        }

                        $fullName = trim(
                            $record['first_name'] . ' ' .
                            ($record['middle_name'] ?? '') . ' ' .
                            $record['last_name']
                        );

                        ?>

                        <tr>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['student_number']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($fullName) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['program_code']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars((string) $record['year_level']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['section_code']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['school_year']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['semester_name']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($record['assessment_date']) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;text-align:right;">
                                <?= financialFormat($assessed) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;text-align:right;">
                                <?= financialFormat($paid) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;text-align:right;">
                                <?= financialFormat(max(0, $balance)) ?>
                            </td>

                            <td style="padding:10px;border:1px solid #ddd;">
                                <?= htmlspecialchars($status) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- AUTOMATIC FILTER -->
<script>

document.querySelectorAll('#financialFilterForm select').forEach(function(select) {

    select.addEventListener('change', function() {

        document.getElementById('financialFilterForm').submit();

    });

});

</script>

<!-- PRINT STYLES -->
<style>

@media print {

    nav,
    button,
    form,
    a {
        display:none !important;
    }

    body {
        font-size:10px;
    }

    .container {
        width:100%;
        max-width:100%;
    }

    table {
        font-size:9px;
    }

    th,
    td {
        padding:5px !important;
    }

    h2 {
        font-size:16px;
    }

}

</style>