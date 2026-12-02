
<div class="container">

    <h2>Enrollment Management</h2>

    <p>
        <a href="/AIS/enrollments/create" class="btn btn-primary">
            Add New Enrollment
        </a>
    </p>

    <table class="table table-bordered table-striped">

        <thead>
            <tr>
                <th>ID</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Semester</th>
                <th>Enrollment Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($enrollments)): ?>

                <?php foreach ($enrollments as $enrollment): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($enrollment['enrollment_id']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($enrollment['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $enrollment['first_name'] . ' ' .
                                $enrollment['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($enrollment['section_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($enrollment['semester_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($enrollment['enrollment_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($enrollment['enrollment_status']) ?>
                        </td>

                        <td>
                            <a
                                href="/AIS/enrollments/show?id=<?= urlencode((string) $enrollment['enrollment_id']) ?>"
                                class="btn btn-info"
                            >
                                View
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="text-center">
                        No enrollment records found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>
