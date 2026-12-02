<?php
/** @var string $title */
/** @var array $students */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Student Management</h1>
            <p>Manage and view student records.</p>
        </div>

        <a href="/AIS/students/create" class="add-student-button">
            + Add New Student
        </a>
    </div>

    <div class="students-table-container">
        <table>
            <thead>
                <tr>
                    <th>Student Number</th>
                    <th>Full Name</th>
                    <th>Program</th>
                    <th>Department</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($students)): ?>

                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($student['student_number']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $student['first_name'] . ' ' .
                                    ($student['middle_name'] ?? '') . ' ' .
                                    $student['last_name']
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['program_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['department_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['email'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($student['student_status']) ?>
                            </td>

                            <td>
                                <a href="/AIS/students/show?id=<?= (int) $student['student_id'] ?>">
                                    view
                                </a>
                                <a href="/AIS/students/edit?id=<?= (int) $student['student_id'] ?>">
                                    Edit
                                </a>
                                <form
                                    action="/AIS/students/delete"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this student?');"
                                    style="display: inline;"
                                >
                            <input
                                     type="hidden"
                                     name="student_id"
                                     value="<?= (int) $student['student_id'] ?>"
                             >

    <button type="submit">Delete</button>
</form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No student records found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>