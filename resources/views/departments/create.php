
<?php
/** @var string $title */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Add New Department</h1>
            <p>Enter the department information below.</p>
        </div>
    </div>

    <form action="/AIS/departments/store" method="POST">

        <div class="form-group">
            <label for="department_code">Department Code</label>
            <input
                type="text"
                id="department_code"
                name="department_code"
                placeholder="e.g. CCS"
                required
            >
        </div>

        <div class="form-group">
            <label for="department_name">Department Name</label>
            <input
                type="text"
                id="department_name"
                name="department_name"
                placeholder="Enter department name"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                placeholder="Enter department description"
                rows="4"
            ></textarea>
        </div>

        <button type="submit" class="add-student-button">
            Save Department
        </button>

        <a href="/AIS/departments">Cancel</a>

    </form>

</section>
