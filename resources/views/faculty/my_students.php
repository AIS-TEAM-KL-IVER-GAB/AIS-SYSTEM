
<?php

$students = $students ?? [];

function facultyStudentEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>My Students</h2>
            <p class="text-muted mb-0">
                Students enrolled in your assigned classes.
            </p>
        </div>

        <span class="badge bg-primary fs-6">
            Total Records: <?= count($students) ?>
        </span>
    </div>

    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Assigned Students</h5>
        </div>

        <div class="card-body">

            <?php if (empty($students)): ?>

                <div class="alert alert-info mb-0">
                    No approved students are currently enrolled
                    in your assigned classes.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped table-hover align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student Number</th>
                                <th>Student Name</th>
                                <th>Section</th>
                                <th>Subject</th>
                                <th>Enrollment Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($students as $index => $student): ?>

                                <?php
                                $middleName = trim(
                                    (string) ($student['middle_name'] ?? '')
                                );

                                $fullName = trim(
                                    ($student['last_name'] ?? '') . ', ' .
                                    ($student['first_name'] ?? '') . ' ' .
                                    $middleName
                                );

                                $status = strtoupper(
                                    (string) ($student['enrollment_status'] ?? '')
                                );
                                ?>

                                <tr>
                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <?= facultyStudentEscape(
                                            $student['student_number'] ?? ''
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= facultyStudentEscape($fullName) ?>
                                    </td>

                                    <td>
                                        <?= facultyStudentEscape(
                                            $student['section_code'] ?? ''
                                        ) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= facultyStudentEscape(
                                                $student['subject_code'] ?? ''
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?= facultyStudentEscape(
                                                $student['subject_name'] ?? ''
                                            ) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            <?= facultyStudentEscape($status) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>
    </div>

</div>
