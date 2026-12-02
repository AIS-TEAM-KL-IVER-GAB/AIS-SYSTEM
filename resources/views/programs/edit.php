
<?php
/** @var string $title */
/** @var array $program */
/** @var array $departments */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Edit Program</h1>
            <p>Update academic program information.</p>
        </div>
    </div>

    <div class="students-table-container" style="padding: 25px;">

        <form action="/AIS/programs/update?id=<?= (int) $program['program_id'] ?>" method="POST">

            <div class="form-group">
                <label for="program_code">Program Code</label>
                <input
                    type="text"
                    id="program_code"
                    name="program_code"
                    value="<?= htmlspecialchars($program['program_code']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="program_name">Program Name</label>
                <input
                    type="text"
                    id="program_name"
                    name="program_name"
                    value="<?= htmlspecialchars($program['program_name']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="department_id">Department</label>

                <select id="department_id" name="department_id" required>
                    <option value="">Select Department</option>

                    <?php foreach ($departments as $department): ?>
                        <option
                            value="<?= (int) $department['department_id'] ?>"
                            <?= (int) $program['department_id'] === (int) $department['department_id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($department['department_code']) ?>
                            -
                            <?= htmlspecialchars($department['department_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="degree_type">Degree Type</label>
                <input
                    type="text"
                    id="degree_type"
                    name="degree_type"
                    value="<?= htmlspecialchars($program['degree_type'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="program_status">Program Status</label>

                <select id="program_status" name="program_status" required>
                    <option value="active" <?= $program['program_status'] === 'active' ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="inactive" <?= $program['program_status'] === 'inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="add-student-button">
                    Update Program
                </button>

                <a href="/AIS/programs" class="cancel-button">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</section>
