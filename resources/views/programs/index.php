
<?php
/** @var string $title */
/** @var array $programs */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Program Management</h1>
            <p>Manage and view academic programs.</p>
        </div>

        <a href="/AIS/programs/create" class="add-student-button">
            + Add New Program
        </a>
    </div>

    <div class="students-table-container">
        <table>
            <thead>
                <tr>
                    <th>Program Code</th>
                    <th>Program Name</th>
                    <th>Degree Type</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($programs)): ?>

                    <?php foreach ($programs as $program): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($program['program_code']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($program['program_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($program['degree_type'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($program['department_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($program['program_status']) ?>
                            </td>

                            <td>
                                <a href="/AIS/programs/edit?id=<?= (int) $program['program_id'] ?>">
                                    Edit
                                </a>

                                <form action="/AIS/programs/delete" method="POST" style="display: inline;">
                                    <input
                                        type="hidden"
                                        name="program_id"
                                        value="<?= (int) $program['program_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        onclick="return confirm('Are you sure you want to delete this program?');"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No program records found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>
