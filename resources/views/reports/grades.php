
<?php
$schoolYears = $schoolYears ?? [];
$semesters = $semesters ?? [];
$programs = $programs ?? [];
$grades = $grades ?? [];

$totalRecords = $totalRecords ?? 0;
$gradedRecords = $gradedRecords ?? 0;
$passedRecords = $passedRecords ?? 0;
$failedRecords = $failedRecords ?? 0;

$selectedSchoolYear = $selectedSchoolYear ?? 0;
$selectedSemester = $selectedSemester ?? 0;
$selectedProgram = $selectedProgram ?? 0;
?>

<div class="container">

    <h2>Grade Report</h2>
    <p>Academic performance report of students.</p>

    <style>
        .grade-report-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: end;
            padding: 20px;
            background: #f4f4f4;
            border-radius: 8px;
            margin: 20px 0;
        }

        .grade-report-filters div {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .grade-report-filters select {
            min-width: 180px;
            padding: 8px;
        }

        .grade-report-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 20px 0;
        }

        .grade-report-summary > div {
            flex: 1;
            min-width: 150px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .grade-report-summary h3 {
            margin-top: 0;
        }

        .grade-report-table-wrapper {
            overflow-x: auto;
        }

        .grade-report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .grade-report-table th,
        .grade-report-table td {
            border: 1px solid #ddd;
            padding: 9px;
            text-align: left;
        }

        .grade-report-table th {
            background: #f2f2f2;
        }

        .grade-report-table tr:nth-child(even) {
            background: #fafafa;
        }

        .grade-report-actions {
            margin-bottom: 20px;
        }

        .grade-report-actions button {
            padding: 10px 16px;
            cursor: pointer;
        }

        .grade-report-empty {
            text-align: center;
            padding: 20px;
        }

        @media print {
            nav,
            .grade-report-filters,
            .grade-report-actions,
            button,
            a {
                display: none !important;
            }

            body {
                color: black !important;
                background: white !important;
            }

            .container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .grade-report-table th,
            .grade-report-table td {
                font-size: 9px;
                padding: 5px;
            }

            .grade-report-summary > div {
                border: none;
                padding: 5px;
            }
        }
    </style>

    <!-- Filters -->
    <form method="GET"
          action="/AIS/reports/grades"
          id="gradeReportFilterForm"
          class="grade-report-filters">

        <div>
            <label for="school_year_id">School Year</label>

            <select name="school_year_id" id="school_year_id">
                <option value="0">All School Years</option>

                <?php foreach ($schoolYears as $schoolYear): ?>
                    <option
                        value="<?= (int) $schoolYear['school_year_id'] ?>"
                        <?= (int) $selectedSchoolYear === (int) $schoolYear['school_year_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($schoolYear['school_year']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="semester_id">Semester</label>

            <select name="semester_id" id="semester_id">
                <option value="0">All Semesters</option>

                <?php foreach ($semesters as $semester): ?>
                    <option
                        value="<?= (int) $semester['semester_id'] ?>"
                        <?= (int) $selectedSemester === (int) $semester['semester_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($semester['semester_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="program_id">Program</label>

            <select name="program_id" id="program_id">
                <option value="0">All Programs</option>

                <?php foreach ($programs as $program): ?>
                    <option
                        value="<?= (int) $program['program_id'] ?>"
                        <?= (int) $selectedProgram === (int) $program['program_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($program['program_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <a href="/AIS/reports/grades">Reset</a>
        </div>

    </form>

    <!-- Summary -->
    <div class="grade-report-summary">

        <div>
            <h3>Total Records</h3>
            <p><?= (int) $totalRecords ?></p>
        </div>

        <div>
            <h3>Graded</h3>
            <p><?= (int) $gradedRecords ?></p>
        </div>

        <div>
            <h3>Passed</h3>
            <p><?= (int) $passedRecords ?></p>
        </div>

        <div>
            <h3>Failed</h3>
            <p><?= (int) $failedRecords ?></p>
        </div>

    </div>

    <!-- Print -->
    <div class="grade-report-actions">
        <button type="button" onclick="window.print()">
            Print Grade Report
        </button>
    </div>

    <!-- Table -->
    <div class="grade-report-table-wrapper">

        <table class="grade-report-table">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Number</th>
                    <th>Student Name</th>
                    <th>Program</th>
                    <th>Section</th>
                    <th>Year</th>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Units</th>
                    <th>Prelim</th>
                    <th>Midterm</th>
                    <th>Final</th>
                    <th>Term Grade</th>
                    <th>Grade Figure</th>
                    <th>Remarks</th>
                    <th>Semester</th>
                    <th>School Year</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($grades)): ?>

                    <tr>
                        <td colspan="17" class="grade-report-empty">
                            No grade records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($grades as $index => $grade): ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($grade['student_number'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $grade['last_name'] . ', ' .
                                    $grade['first_name'] . ' ' .
                                    ($grade['middle_name'] ?? '')
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['program_code'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['section_code'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['year_level'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['subject_code'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['subject_name'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string) ($grade['units'] ?? '')) ?>
                            </td>

                            <td>
                                <?= $grade['prelim'] !== null
                                    ? htmlspecialchars((string) $grade['prelim'])
                                    : 'N/A' ?>
                            </td>

                            <td>
                                <?= $grade['midterm'] !== null
                                    ? htmlspecialchars((string) $grade['midterm'])
                                    : 'N/A' ?>
                            </td>

                            <td>
                                <?= $grade['final'] !== null
                                    ? htmlspecialchars((string) $grade['final'])
                                    : 'N/A' ?>
                            </td>

                            <td>
                                <?= $grade['final_grade'] !== null
                                    ? htmlspecialchars((string) $grade['final_grade'])
                                    : 'N/A' ?>
                            </td>

                            <td>
                                <?= $grade['grade_figure'] !== null
                                    ? htmlspecialchars((string) $grade['grade_figure'])
                                    : 'N/A' ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['remarks'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['semester_name'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($grade['school_year'] ?? '') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<script>
document.querySelectorAll('#gradeReportFilterForm select').forEach(function(select) {
    select.addEventListener('change', function() {
        document.getElementById('gradeReportFilterForm').submit();
    });
});
</script>
