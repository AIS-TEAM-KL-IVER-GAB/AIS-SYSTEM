
<div class="container">

    <h2>Grade Management</h2>

    <p>Manage and monitor student grades.</p>

    <p>
        <a href="/AIS/grades/create">Encode New Grade</a>
    </p>

    <?php if (empty($grades)): ?>

        <p>No grades found.</p>

    <?php else: ?>

        <table border="1" cellpadding="8" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Student Number</th>
                    <th>Student Name</th>
                    <th>Section</th>
                    <th>Subject</th>
                    <th>Midterm</th>
                    <th>Final</th>
                    <th>Term Grade</th>
                    <th>Grade Figure</th>
                    <th>Remarks</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($grades as $index => $grade): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($grade['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $grade['first_name'] . ' ' .
                                $grade['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['section_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['subject_code']) ?>
                            -
                            <?= htmlspecialchars($grade['subject_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['midterm'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['final'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['final_grade'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['grade_figure'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($grade['remarks'] ?? '-') ?>
                        </td>

                        <td>
                            <a href="/AIS/grades/edit?id=<?= (int) $grade['grade_id'] ?>">
                                Edit
                            </a>

                            |

                            <form
                                action="/AIS/grades/delete?id=<?= (int) $grade['grade_id'] ?>"
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this grade?');"
                            >
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>
