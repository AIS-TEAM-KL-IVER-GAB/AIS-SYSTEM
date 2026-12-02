
<?php $assessments = $assessments ?? []; ?>

<div class="container">

    <h2>Assessment of Fees</h2>

    <p>Manage student assessments and monitor assessed amounts.</p>

    <p>
        <a href="/AIS/assessments/create">Create New Assessment</a>
    </p>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>#</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Section</th>
                <th>Enrollment ID</th>
                <th>Total Amount</th>
                <th>Assessment Date</th>
                <th>Remarks</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($assessments)): ?>

                <?php foreach ($assessments as $index => $assessment): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($assessment['student_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $assessment['first_name'] . ' ' .
                                $assessment['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($assessment['section_code']) ?>
                        </td>

                        <td>
                            <?= (int) $assessment['enrollment_id'] ?>
                        </td>

                        <td>
                            ₱<?= number_format((float) $assessment['total_amount'], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($assessment['assessment_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($assessment['remarks'] ?? '') ?>
                        </td>

                        <td>
                            <a href="/AIS/assessments/edit?id=<?= (int) $assessment['assessment_id'] ?>">
                                Edit
                            </a>

                            |

                            <form
                                action="/AIS/assessments/delete?id=<?= (int) $assessment['assessment_id'] ?>"
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this assessment?');"
                            >
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" align="center">
                        No assessment records found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>
