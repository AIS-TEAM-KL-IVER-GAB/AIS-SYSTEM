
<?php
/** @var string $title */
/** @var array $subject */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Edit Subject</h1>
            <p>Update the details of this academic subject.</p>
        </div>
    </div>

    <div class="students-table-container">

        <form action="/AIS/subjects/update" method="POST">

            <input
                type="hidden"
                name="subject_id"
                value="<?= (int) $subject['subject_id'] ?>"
            >

            <div class="form-group">
                <label for="subject_code">Subject Code</label>
                <input
                    type="text"
                    id="subject_code"
                    name="subject_code"
                    value="<?= htmlspecialchars($subject['subject_code']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="subject_name">Subject Name</label>
                <input
                    type="text"
                    id="subject_name"
                    name="subject_name"
                    value="<?= htmlspecialchars($subject['subject_name']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="units">Units (1–21 only)</label>
                <input
                    type="number"
                    id="units"
                    name="units"
                    step="0.1"
                    min="1"
                    max="21"
                    value="<?= htmlspecialchars((string) $subject['units']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                ><?= htmlspecialchars($subject['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option
                        value="active"
                        <?= $subject['status'] === 'active' ? 'selected' : '' ?>
                    >
                        Active
                    </option>

                    <option
                        value="inactive"
                        <?= $subject['status'] === 'inactive' ? 'selected' : '' ?>
                    >
                        Inactive
                    </option>
                </select>
            </div>

            <button type="submit" class="add-student-button">
                Update Subject
            </button>

            <a href="/AIS/subjects">Cancel</a>

        </form>

    </div>

</section>
