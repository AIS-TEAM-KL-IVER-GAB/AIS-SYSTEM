
<?php
$students = $students ?? [];
$sections = $sections ?? [];
$semesters = $semesters ?? [];
$subjects = $subjects ?? [];
?>

<div class="container">
    <h2>New Student Enrollment</h2>

    <form action="/AIS/enrollments/store" method="POST">

        <!-- Student -->
        <div class="mb-3">
            <label>Student</label>

            <select name="student_id" class="form-control" required>
                <option value="">Select Student</option>

                <?php foreach ($students as $student): ?>
                    <option value="<?= htmlspecialchars($student['student_id']) ?>">
                        <?= htmlspecialchars($student['student_number']) ?>
                        -
                        <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Section -->
        <div class="mb-3">
            <label>Section</label>

            <select name="section_id" class="form-control" required>
                <option value="">Select Section</option>

                <?php foreach ($sections as $section): ?>
                    <option value="<?= htmlspecialchars($section['section_id']) ?>">
                        <?= htmlspecialchars($section['section_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Semester -->
        <div class="mb-3">
            <label>Semester</label>

            <select name="semester_id" class="form-control" required>
                <option value="">Select Semester</option>

                <?php foreach ($semesters as $semester): ?>
                    <option value="<?= htmlspecialchars($semester['semester_id']) ?>">
                        <?= htmlspecialchars($semester['semester_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Subjects -->
        <div class="mb-3">
            <label>Subjects</label>

            <?php if (!empty($subjects)): ?>

                <?php foreach ($subjects as $subject): ?>
                    <div>
                        <label>
                            <input
                                type="checkbox"
                                name="subjects[]"
                                value="<?= htmlspecialchars($subject['subject_id']) ?>"
                            >

                            <?= htmlspecialchars($subject['subject_code']) ?>
                            -
                            <?= htmlspecialchars($subject['subject_name']) ?>

                            (<?= htmlspecialchars($subject['units']) ?> units)
                        </label>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <p>No active subjects available.</p>
            <?php endif; ?>
        </div>

        <!-- Buttons -->
        <button type="submit" class="btn btn-primary">
            Submit Enrollment
        </button>

        <a href="/AIS/enrollments" class="btn btn-secondary">
            Cancel
        </a>

    </form>
</div>
