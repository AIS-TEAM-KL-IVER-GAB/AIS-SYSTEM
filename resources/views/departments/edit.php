
<?php
/** @var string $title */
/** @var array $department */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Edit Department</h1>
            <p>Update department information.</p>
        </div>
    </div>

    <form action="/AIS/departments/update?id=<?= (int) $department['department_id'] ?>" method="POST">

        <div class="form-group">
            <label for="department_code">Department Code</label>
            <input
                type="text"
                id="department_code"
                name="department_code"
                value="<?= htmlspecialchars($department['department_code']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="department_name">Department Name</label>
            <input
                type="text"
                id="department_name"
                name="department_name"
                value="<?= htmlspecialchars($department['department_name']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
            ><?= htmlspecialchars($department['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="add-student-button">
            Update Department
        </button>

        <a href="/AIS/departments">Cancel</a>

    </form>

</section>
