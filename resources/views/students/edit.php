<?php
/** @var string $title */
/** @var array $student */
/** @var array $programs */
?>

<section class="students-container">

    <div class="students-header">
        <div>
            <h1>Edit Student</h1>
            <p>Update student information.</p>
        </div>
    </div>

    <form action="/AIS/students/update?id=<?= (int) $student['student_id'] ?>" method="POST">

        <div class="form-group">
            <label for="student_number">Student Number</label>
            <input
                type="text"
                id="student_number"
                name="student_number"
                value="<?= htmlspecialchars($student['student_number']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="first_name">First Name</label>
            <input
                type="text"
                id="first_name"
                name="first_name"
                value="<?= htmlspecialchars($student['first_name']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="middle_name">Middle Name</label>
            <input
                type="text"
                id="middle_name"
                name="middle_name"
                value="<?= htmlspecialchars($student['middle_name'] ?? '') ?>"
            >
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input
                type="text"
                id="last_name"
                name="last_name"
                value="<?= htmlspecialchars($student['last_name']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="birth_date">Birth Date</label>
            <input
                type="date"
                id="birth_date"
                name="birth_date"
                value="<?= htmlspecialchars($student['birth_date'] ?? '') ?>"
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($student['email'] ?? '') ?>"
            >
        </div>

        <div class="form-group">
            <label for="contact_number">Contact Number</label>
            <input
                type="text"
                id="contact_number"
                name="contact_number"
                value="<?= htmlspecialchars($student['contact_number'] ?? '') ?>"
            >
        </div>

        <div class="form-group">
            <label for="program_id">Program</label>
            <select id="program_id" name="program_id" required>
                <?php foreach ($programs as $program): ?>
                    <option
                        value="<?= (int) $program['program_id'] ?>"
                        <?= (int) $student['program_id'] === (int) $program['program_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="student_status">Student Status</label>
            <select id="student_status" name="student_status" required>
                <?php
                $statuses = ['regular', 'irregular', 'graduated', 'transferred'];
                foreach ($statuses as $status):
                ?>
                    <option
                        value="<?= $status ?>"
                        <?= $student['student_status'] === $status ? 'selected' : '' ?>
                    >
                        <?= ucfirst($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="add-student-button">
            Update Student
        </button>

        <a href="/AIS/students">Cancel</a>

    </form>

</section>