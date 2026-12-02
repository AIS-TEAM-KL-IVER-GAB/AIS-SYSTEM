
<?php
/** @var string $title */
/** @var array $subjects */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Subject Management</h1>
            <p>Manage and view academic subjects.</p>
        </div>

        <a href="/AIS/subjects/create" class="add-student-button">
            + Add New Subject
        </a>
    </div>

    <div class="students-table-container">
        <table>
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Units</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($subjects)): ?>

                    <?php foreach ($subjects as $subject): ?>
                        <tr>

                            <td>
                                <?= htmlspecialchars($subject['subject_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string) $subject['units']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($subject['description'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($subject['status']) ?>
                            </td>

                            <td>
                                <a href="/AIS/subjects/edit?id=<?= (int) $subject['subject_id'] ?>">
                                    Edit
                                </a>

                                <form
                                    action="/AIS/subjects/delete"
                                    method="POST"
                                    style="display: inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this subject?');"
                                >
                                    <input
                                        type="hidden"
                                        name="subject_id"
                                        value="<?= (int) $subject['subject_id'] ?>"
                                    >

                                    <button type="submit">
                                        Delete
                                    </button>
                                </form>
                            </td>

                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No subject records found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>
