<?php
/** @var string $title */
/** @var array $programs */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Add New Student</h1>
            <p>Enter the student's information below.</p>
        </div>
    </div>

    <form action="/AIS/students/store" method="POST">

        <div class="form-group">
            <label for="student_number">Student Number</label>
            <input
                type="text"
                id="student_number"
                name="student_number"
                required
            >
        </div>

        <div class="form-group">
            <label for="first_name">First Name</label>
            <input
                type="text"
                id="first_name"
                name="first_name"
                required
            >
        </div>

        <div class="form-group">
            <label for="middle_name">Middle Name</label>
            <input
                type="text"
                id="middle_name"
                name="middle_name"
            >
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input
                type="text"
                id="last_name"
                name="last_name"
                required
            >
        </div>

        <div class="form-group">
            <label for="birth_date">Birth Date</label>
            <input
                type="date"
                id="birth_date"
                name="birth_date"
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
            >
        </div>

        <div class="form-group">
            <label for="contact_number">Contact Number</label>
            <input
                type="text"
                id="contact_number"
                name="contact_number"
            >
        </div>

        <div class="form-group">
            <label for="program_id">Program</label>
            <select id="program_id" name="program_id" required>
                <option value="">Select Program</option>

                <?php foreach ($programs as $program): ?>
                    <option value="<?= htmlspecialchars((string) $program['program_id']) ?>">
                        <?= htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="form-group">
            <label for="student_status">Student Status</label>
            <select id="student_status" name="student_status" required>
                <option value="regular">Regular</option>
                <option value="irregular">Irregular</option>
                <option value="graduated">Graduated</option>
                <option value="transferred">Transferred</option>
            </select>
        </div>

        <button type="submit" class="add-student-button">
            Save Student
        </button>

        <a href="/AIS/students">Cancel</a>

    </form>

</section>