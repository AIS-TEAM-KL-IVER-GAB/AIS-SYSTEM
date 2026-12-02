
<?php
/** @var string $title */
/** @var array $departments */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Department Management</h1>
            <p>Manage and view department records.</p>
        </div>

        <a href="/AIS/departments/create" class="add-student-button">
            + Add New Department
        </a>
    </div>

    <div class="students-table-container">
        <table>
            <thead>
                <tr>
                    <th>Department Code</th>
                    <th>Department Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($departments)): ?>

                    <?php foreach ($departments as $department): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($department['department_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($department['department_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($department['description'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <a href="/AIS/departments/edit?id=<?= (int) $department['department_id'] ?>">
                                    Edit
                                </a>
                                <form
    action="/AIS/departments/delete"
    method="POST"
    onsubmit="return confirm('Are you sure you want to delete this department?');"
    style="display: inline;"
>
    <input
        type="hidden"
        name="department_id"
        value="<?= (int) $department['department_id'] ?>"
    >

    <button type="submit">Delete</button>
</form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">No department records found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>
