
<?php

$schoolYears = $schoolYears ?? [];
$semesters = $semesters ?? [];
$programs = $programs ?? [];
$enrollments = $enrollments ?? [];

$totalEnrollments = $totalEnrollments ?? 0;
$approved = $approved ?? 0;
$pending = $pending ?? 0;
$rejected = $rejected ?? 0;
$cancelled = $cancelled ?? 0;

$selectedSchoolYear = $selectedSchoolYear ?? 0;
$selectedSemester = $selectedSemester ?? 0;
$selectedProgram = $selectedProgram ?? 0;
$selectedStatus = $selectedStatus ?? '';

?>

<div class="container">

    <div class="report-header">
        <div>
            <h2>Student Enrollment Report</h2>
            <p>Enrollment summary and student records</p>
        </div>

        <button type="button" onclick="window.print()" class="print-btn">
            Print Report
        </button>
    </div>

    <!-- FILTERS -->

    
<form method="GET" action="/AIS/reports/enrollment" id="enrollmentFilterForm">

    <div class="filters" style="display:flex; flex-wrap:wrap; gap:15px; align-items:end;">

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
            <label for="status">Enrollment Status</label>

            <select name="status" id="status">
                <option value="">All Statuses</option>

                <option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>
                    Pending
                </option>

                <option value="approved" <?= $selectedStatus === 'approved' ? 'selected' : '' ?>>
                    Approved
                </option>

                <option value="rejected" <?= $selectedStatus === 'rejected' ? 'selected' : '' ?>>
                    Rejected
                </option>

                <option value="cancelled" <?= $selectedStatus === 'cancelled' ? 'selected' : '' ?>>
                    Cancelled
                </option>
            </select>
        </div>

        <div>
            <a href="/AIS/reports/enrollment">Reset</a>
        </div>

    </div>

</form>


    <!-- SUMMARY CARDS -->

    <div class="summary-grid">

        <div class="summary-card total">
            <h3>Total Enrollments</h3>
            <div class="summary-number">
                <?= (int) $totalEnrollments ?>
            </div>
        </div>

        <div class="summary-card approved">
            <h3>Approved</h3>
            <div class="summary-number">
                <?= (int) $approved ?>
            </div>
        </div>

        <div class="summary-card pending">
            <h3>Pending</h3>
            <div class="summary-number">
                <?= (int) $pending ?>
            </div>
        </div>

        <div class="summary-card rejected">
            <h3>Rejected</h3>
            <div class="summary-number">
                <?= (int) $rejected ?>
            </div>
        </div>

        <div class="summary-card cancelled">
            <h3>Cancelled</h3>
            <div class="summary-number">
                <?= (int) $cancelled ?>
            </div>
        </div>

    </div>

    <!-- ENROLLMENT TABLE -->

    <div class="table-container">

        <h3>Enrollment Records</h3>

        <table class="report-table">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Number</th>
                    <th>Student Name</th>
                    <th>Program</th>
                    <th>Section</th>
                    <th>Year Level</th>
                    <th>Semester</th>
                    <th>School Year</th>
                    <th>Enrollment Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($enrollments)): ?>

                    <tr>
                        <td colspan="10" class="empty-row">
                            No enrollment records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($enrollments as $index => $enrollment): ?>

                        <?php
                        $middleName = trim(
                            $enrollment['middle_name'] ?? ''
                        );

                        $fullName = trim(
                            $enrollment['first_name']
                            . ' '
                            . ($middleName !== '' ? $middleName . ' ' : '')
                            . $enrollment['last_name']
                        );

                        $statusClass = strtolower(
                            $enrollment['enrollment_status']
                        );
                        ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($enrollment['student_number']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($fullName) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['program_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['section_code']) ?>
                            </td>

                            <td>
                                <?= (int) $enrollment['year_level'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['semester_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['school_year']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    date(
                                        'M d, Y',
                                        strtotime($enrollment['enrollment_date'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <span class="status-badge <?= htmlspecialchars($statusClass) ?>">
                                    <?= htmlspecialchars(
                                        ucfirst($enrollment['enrollment_status'])
                                    ) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<style>

    .container {
        max-width: 1400px;
        margin: 20px auto;
        padding: 20px;
    }

    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .report-header h2 {
        margin-bottom: 5px;
    }

    .report-header p {
        color: #666;
        margin-top: 0;
    }

    .print-btn,
    .filter-btn,
    .reset-btn {
        padding: 10px 16px;
        border: none;
        border-radius: 5px;
        text-decoration: none;
        cursor: pointer;
        font-size: 14px;
    }

    .print-btn {
        background: #333;
        color: white;
    }

    .filter-form {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }

    .filter-grid label {
        display: block;
        margin-bottom: 7px;
        font-weight: bold;
    }

    .filter-grid select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        box-sizing: border-box;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        align-items: center;
    }

    .filter-btn {
        background: #1d4ed8;
        color: white;
    }

    .reset-btn {
        background: #e5e7eb;
        color: #333;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .summary-card {
        padding: 20px;
        border: 1px solid #ddd;
        border-radius: 8px;
        background: #fff;
    }

    .summary-card h3 {
        font-size: 15px;
        margin: 0 0 10px;
    }

    .summary-number {
        font-size: 30px;
        font-weight: bold;
    }

    .summary-card.total {
        border-left: 5px solid #333;
    }

    .summary-card.approved {
        border-left: 5px solid #16a34a;
    }

    .summary-card.pending {
        border-left: 5px solid #d97706;
    }

    .summary-card.rejected {
        border-left: 5px solid #dc2626;
    }

    .summary-card.cancelled {
        border-left: 5px solid #6b7280;
    }

    .table-container {
        background: white;
        padding: 20px;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow-x: auto;
    }

    .report-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
        min-width: 1000px;
    }

    .report-table th,
    .report-table td {
        padding: 12px;
        border: 1px solid #ddd;
        text-align: left;
    }

    .report-table th {
        background: #f3f4f6;
    }

    .report-table tbody tr:nth-child(even) {
        background: #fafafa;
    }

    .empty-row {
        text-align: center !important;
        padding: 30px !important;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }

    .status-badge.approved {
        background: #dcfce7;
        color: #166534;
    }

    .status-badge.pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-badge.rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-badge.cancelled {
        background: #e5e7eb;
        color: #374151;
    }

    @media print {

        nav,
        header,
        footer,
        .filter-form,
        .print-btn,
        .reset-btn,
        .filter-btn {
            display: none !important;
        }

        body {
            background: white !important;
        }

        .container {
            max-width: none;
            margin: 0;
            padding: 0;
        }

        .table-container,
        .summary-card {
            border: 1px solid #999;
        }

        .report-table {
            min-width: 0;
            font-size: 9px;
        }

        .report-table th,
        .report-table td {
            padding: 5px;
        }

        .summary-grid {
            grid-template-columns: repeat(5, 1fr);
        }

        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

    }

</style>



<script>
document.querySelectorAll('#enrollmentFilterForm select').forEach(function(select) {
    select.addEventListener('change', function() {
        document.getElementById('enrollmentFilterForm').submit();
    });
});
</script>
