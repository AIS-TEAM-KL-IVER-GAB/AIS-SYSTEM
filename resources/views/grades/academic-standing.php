
<?php $students = $students ?? []; ?>

<div class="container">

    <h2>Academic Standing</h2>

    <p>Monitor the academic performance and standing of enrolled students.</p>

    <p>
        <a href="/AIS/grades">Back to Grade Management</a>
    </p>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>#</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Total Subjects</th>
                <th>Passed</th>
                <th>Failed</th>
                <th>Incomplete</th>
                <th>Academic Standing</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($students)): ?>

                <?php foreach ($students as $index => $student): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($student['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $student['first_name'] . ' ' .
                                $student['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($student['section_code']) ?>
                        </td>

                        <td>
                            <?= (int) $student['total_subjects'] ?>
                        </td>

                        <td>
                            <?= (int) $student['passed_subjects'] ?>
                        </td>

                        <td>
                            <?= (int) $student['failed_subjects'] ?>
                        </td>

                        <td>
                            <?= (int) $student['incomplete_subjects'] ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($student['academic_standing']) ?>
                            </strong>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" align="center">
                        No approved enrolled students found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>
