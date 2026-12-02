<?php $grades = $grades ?? []; ?>

<div class="container">

    <h2>Report of Grades</h2>

    <p>View the academic grades of enrolled students.</p>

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
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Midterm</th>
                <th>Final</th>
                <th>Term Grade</th>
                <th>Grade Figure</th>
                <th>Remarks</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($grades)): ?>

                <?php foreach ($grades as $index => $grade): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($grade['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $grade['first_name'] . ' ' . $grade['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['section_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['subject_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['subject_name']) ?>
                        </td>

                        <td><?= number_format((float) $grade['midterm'], 2) ?></td>

                        <td><?= number_format((float) $grade['final'], 2) ?></td>

                        <td><?= number_format((float) $grade['final_grade'], 2) ?></td>

                        <td><?= number_format((float) $grade['grade_figure'], 2) ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($grade['remarks'] ?? '') ?>
                            </strong>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="11" align="center">
                        No grade records found.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>

</div>