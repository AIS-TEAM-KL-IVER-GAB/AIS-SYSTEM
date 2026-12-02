
<?php
$programs = $programs ?? [];
$students = $students ?? [];
$totalStudents = $totalStudents ?? 0;

$selectedProgram = $selectedProgram ?? 0;
$selectedYearLevel = $selectedYearLevel ?? '';
$selectedStatus = $selectedStatus ?? '';
?>

<div class="container">

    <h2>Student Masterlist Report</h2>
    <p>Complete list of students with program, year level, and student status.</p>

    <style>
        .masterlist-container {
            margin-top: 20px;
        }

        .masterlist-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f4f4f4;
            border-radius: 8px;
        }

        .masterlist-filters div {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .masterlist-filters select {
            min-width: 180px;
            padding: 8px;
        }

        .masterlist-summary {
            margin-bottom: 20px;
            padding: 20px;
            background: #e8f2ff;
            border-radius: 8px;
        }

        .masterlist-table-wrapper {
            overflow-x: auto;
        }

        .masterlist-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .masterlist-table th,
        .masterlist-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        .masterlist-table th {
            background: #f2f2f2;
        }

        .masterlist-table tr:nth-child(even) {
            background: #fafafa;
        }

        .masterlist-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .masterlist-actions button {
            padding: 10px 16px;
            cursor: pointer;
        }

        .masterlist-empty {
            padding: 20px;
            text-align: center;
        }

        @media print {
            nav,
            .masterlist-filters,
            .masterlist-actions,
            button,
            a {
                display: none !important;
            }

            body {
                background: white !important;
                color: black !important;
            }

            .container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .masterlist-table th,
            .masterlist-table td {
                font-size: 10px;
                padding: 5px;
            }

            .masterlist-summary {
                background: white !important;
                padding: 5px 0;
            }

            h2 {
                text-align: center;
            }
        }
    </style>

    <div class="masterlist-container">

        
<!-- Filters -->
<form method="GET" action="/AIS/reports/masterlist"
      class="masterlist-filters" id="masterlistFilterForm">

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
        <label for="year_level">Year Level</label>

        <select name="year_level" id="year_level">
            <option value="">All Year Levels</option>

            <?php for ($year = 1; $year <= 5; $year++): ?>
                <option
                    value="<?= $year ?>"
                    <?= (string) $selectedYearLevel === (string) $year ? 'selected' : '' ?>
                >
                    Year <?= $year ?>
                </option>
            <?php endfor; ?>
        </select>
    </div>

    <div>
        <label for="student_status">Student Status</label>

        <select name="student_status" id="student_status">
            <option value="">All Statuses</option>

            <option value="regular"
                <?= $selectedStatus === 'regular' ? 'selected' : '' ?>>
                Regular
            </option>

            <option value="irregular"
                <?= $selectedStatus === 'irregular' ? 'selected' : '' ?>>
                Irregular
            </option>

            <option value="graduated"
                <?= $selectedStatus === 'graduated' ? 'selected' : '' ?>>
                Graduated
            </option>

            <option value="transferred"
                <?= $selectedStatus === 'transferred' ? 'selected' : '' ?>>
                Transferred
            </option>

            <option value="inactive"
                <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>
                Inactive
            </option>
        </select>
    </div>

    <div style="align-self: end;">
        <a href="/AIS/reports/masterlist">Reset</a>
    </div>

</form>


        <!-- Summary -->
        <div class="masterlist-summary">
            <h3>Total Students: <?= (int) $totalStudents ?></h3>
        </div>

        <!-- Actions -->
        <div class="masterlist-actions">
            <button type="button" onclick="window.print()">
                Print Masterlist
            </button>
        </div>

        <!-- Table -->
        <div class="masterlist-table-wrapper">

            <table class="masterlist-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Number</th>
                        <th>Full Name</th>
                        <th>Program</th>
                        <th>Year Level</th>
                        <th>Section</th>
                        <th>Email</th>
                        <th>Contact Number</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($students)): ?>

                        <tr>
                            <td colspan="9" class="masterlist-empty">
                                No students found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($students as $index => $student): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($student['student_number'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $student['last_name'] . ', ' .
                                        $student['first_name'] . ' ' .
                                        ($student['middle_name'] ?? '')
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($student['program_code'] ?? '') ?>
                                </td>

                                <td>
                                    <?= !empty($student['year_level'])
                                        ? htmlspecialchars($student['year_level'])
                                        : 'N/A' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($student['section_code'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($student['email'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($student['contact_number'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($student['student_status'] ?? '')
                                    ) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script>
document.querySelectorAll('#masterlistFilterForm select').forEach(function(select) {
    select.addEventListener('change', function() {
        document.getElementById('masterlistFilterForm').submit();
    });
});
</script>
