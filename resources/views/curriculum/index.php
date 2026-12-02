
<?php
/** @var array $curriculums */
?>

<section class="students-container">
    <div class="students-header">
        <div>
            <h1>Curriculum Management</h1>
            <p>Manage subjects assigned to each program, year level, and semester.</p>
        </div>

        <a href="/AIS/curriculum/create" class="btn btn-primary">
            Add Curriculum
        </a>
    </div>

    <div class="student-details">
        <?php if (!empty($curriculums)): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Program</th>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Units</th>
                            <th>Year Level</th>
                            <th>Semester</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($curriculums as $index => $curriculum): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($curriculum['program_code']) ?>
                                    -
                                    <?= htmlspecialchars($curriculum['program_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($curriculum['subject_code']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($curriculum['subject_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string) $curriculum['units']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string) $curriculum['year_level']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($curriculum['semester_name']) ?>
                                </td>

                                <td>
                                    <a href="/AIS/curriculum/edit?id=<?= (int) $curriculum['curriculum_id'] ?>">
                                        Edit
                                    </a>

                                    <form
                                        action="/AIS/curriculum/delete"
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this curriculum record?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="curriculum_id"
                                            value="<?= (int) $curriculum['curriculum_id'] ?>"
                                        >

                                        <button type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No curriculum records found.</p>
            <p>Click Add Curriculum to create your first curriculum record.</p>
        <?php endif; ?>
    </div>
</section>
