
<?php
/** @var string $title */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Add New Subject</h1>
            <p>Enter the details of the new academic subject.</p>
        </div>
    </div>

    <div class="students-table-container">

        <form action="/AIS/subjects/store" method="POST">

            <div class="form-group">
                <label for="subject_code">Subject Code</label>
                <input
                    type="text"
                    id="subject_code"
                    name="subject_code"
                    required
                >
            </div>

            <div class="form-group">
                <label for="subject_name">Subject Name</label>
                <input
                    type="text"
                    id="subject_name"
                    name="subject_name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="units">Units</label>
                <input
                    type="number"
                    id="units"
                    name="units"
                    step="0.1"
                    min="0"
                    max="20"
                    value="3.0"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                ></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <button type="submit" class="add-student-button">
                Save Subject
            </button>

            <a href="/AIS/subjects">Cancel</a>

        </form>

    </div>

</section>
