
<?php
$enrollment = $enrollment ?? [];
$students = $students ?? [];
$sections = $sections ?? [];
$semesters = $semesters ?? [];
$subjects = $subjects ?? [];
$selectedSubjects = $selectedSubjects ?? [];

$selectedSubjects = array_map('intval', $selectedSubjects);
?>

<div class="container">
    <h2>Edit Enrollment</h2>

    <form action="/AIS/enrollments/update" method="POST">

        <input
            type="hidden"
            name="enrollment_id"
            value="<?= (int) ($enrollment['enrollment_id'] ?? 0) ?>"
        >

        <div class="form-group">
            <label>Student</label>

            <select name="student_id" class="form-control" required>
                <option value="">Select Student</option>

                <?php foreach ($students as $student): ?>
                    <option
                        value="<?= (int) $student['student_id'] ?>"
                        <?= (int) $student['student_id'] === (int) ($enrollment['student_id'] ?? 0) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $student['student_number'] . ' - ' .
                            $student['first_name'] . ' ' .
                            $student['last_name']
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Section</label>

            <select name="section_id" class="form-control" required>
                <option value="">Select Section</option>

                <?php foreach ($sections as $section): ?>
                    <option
                        value="<?= (int) $section['section_id'] ?>"
                        <?= (int) $section['section_id'] === (int) ($enrollment['section_id'] ?? 0) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($section['section_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Semester</label>

            <select name="semester_id" class="form-control" required>
                <option value="">Select Semester</option>

                <?php foreach ($semesters as $semester): ?>
                    <option
                        value="<?= (int) $semester['semester_id'] ?>"
                        <?= (int) $semester['semester_id'] === (int) ($enrollment['semester_id'] ?? 0) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($semester['semester_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <hr>

        <h3>Select Subjects</h3>

        <?php if (!empty($subjects)): ?>

            <?php foreach ($subjects as $subject): ?>
                <div class="form-check">
                    <label>
                        <input
                            type="checkbox"
                            name="subjects[]"
                            value="<?= (int) $subject['subject_id'] ?>"
                            <?= in_array(
                                (int) $subject['subject_id'],
                                $selectedSubjects,
                                true
                            ) ? 'checked' : '' ?>
                        >

                        <?= htmlspecialchars($subject['subject_code']) ?>
                        -
                        <?= htmlspecialchars($subject['subject_name']) ?>

                        (<?= htmlspecialchars((string) $subject['units']) ?> units)
                    </label>
                </div>
            <?php endforeach; ?>

        <?php else: ?>

            <p>No active subjects available.</p>

        <?php endif; ?>

        <br>

        <button type="submit" class="btn btn-primary">
            Save Changes
        </button>

        <a
            href="/AIS/enrollments/show?id=<?= (int) ($enrollment['enrollment_id'] ?? 0) ?>"
            class="btn btn-secondary"
        >
            Cancel
        </a>

    </form>
</div>
