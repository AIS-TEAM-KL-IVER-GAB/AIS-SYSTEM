
<div class="container">
    <h2>Section Management</h2>

    <p>
        <a href="/AIS/sections/create" class="btn btn-primary">
            Add New Section
        </a>
    </p>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Section Code</th>
                <th>Program</th>
                <th>School Year</th>
                <th>Semester</th>
                <th>Year Level</th>
                <th>Capacity</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($sections)): ?>

                <?php foreach ($sections as $section): ?>
                    <tr>
                        <td><?= htmlspecialchars($section['section_id']) ?></td>

                        <td><?= htmlspecialchars($section['section_code']) ?></td>

                        <td>
                            <?= htmlspecialchars($section['program_code']) ?>
                            - 
                            <?= htmlspecialchars($section['program_name']) ?>
                        </td>

                        <td><?= htmlspecialchars($section['school_year']) ?></td>

                        <td><?= htmlspecialchars($section['semester_name']) ?></td>

                        <td><?= htmlspecialchars($section['year_level']) ?></td>

                        <td><?= htmlspecialchars($section['capacity']) ?></td>

                        <td>
                            <a href="/AIS/sections/edit?id=<?= $section['section_id'] ?>"
                               class="btn btn-warning btn-sm">
                                Edit
                            </a>

                            <form action="/AIS/sections/delete"
                                  method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this section?');">

                                <input type="hidden"
                                       name="section_id"
                                       value="<?= $section['section_id'] ?>">

                                <button type="submit" class="btn btn-danger btn-sm">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="text-center">
                        No sections found.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>
</div>
