
<?php
/** @var string $title */
/** @var array $student */
/** @var array $enrollmentHistory */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Student Details</h1>
            <p>View complete student information and enrollment history.</p>
        </div>
    </div>

    <div class="student-details">

        <h2>Personal Information</h2>

        <p>
            <strong>Student Number:</strong>
            <?= htmlspecialchars($student['student_number']) ?>
        </p>

        <p>
            <strong>First Name:</strong>
            <?= htmlspecialchars($student['first_name']) ?>
        </p>

        <p>
            <strong>Middle Name:</strong>
            <?= htmlspecialchars($student['middle_name'] ?? 'N/A') ?>
        </p>

        <p>
            <strong>Last Name:</strong>
            <?= htmlspecialchars($student['last_name']) ?>
        </p>

        <p>
            <strong>Birth Date:</strong>
            <?= htmlspecialchars($student['birth_date'] ?? 'N/A') ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars($student['email'] ?? 'N/A') ?>
        </p>

        <p>
            <strong>Contact Number:</strong>
            <?= htmlspecialchars($student['contact_number'] ?? 'N/A') ?>
        </p>

        <h2>Academic Information</h2>

        <p>
            <strong>Program Code:</strong>
            <?= htmlspecialchars($student['program_code']) ?>
        </p>

        <p>
            <strong>Program Name:</strong>
            <?= htmlspecialchars($student['program_name']) ?>
        </p>

        <p>
            <strong>Department:</strong>
            <?= htmlspecialchars($student['department_name']) ?>
        </p>

        <p>
            <strong>Student Status:</strong>
            <?= htmlspecialchars($student['student_status']) ?>
        </p>

        <h2>Enrollment History</h2>

        <?php if (!empty($enrollmentHistory)): ?>

            <div style="overflow-x: auto;">

                <table>
                    <thead>
                        <tr>
                            <th>School Year</th>
                            <th>Semester</th>
                            <th>Section</th>
                            <th>Enrolled Subjects</th>
                            <th>Enrollment Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($enrollmentHistory as $history): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($history['school_year'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($history['semester_name'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($history['section_code'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($history['enrolled_subjects'] ?? 'No subjects') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        date(
                                            'M d, Y',
                                            strtotime($history['enrollment_date'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($history['enrollment_status'])
                                    ) ?>
                                </td>

                                <td>
                                    <a href="/AIS/enrollments/show?id=<?= (int) $history['enrollment_id'] ?>">
                                        View Details
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No enrollment history found for this student.</p>

        <?php endif; ?>

        <br>

        <a href="/AIS/students">Back to Students</a>

    </div>

</section>
