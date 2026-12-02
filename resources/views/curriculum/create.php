
<?php
/** @var array $programs */
/** @var array $subjects */
?>

<section class="students-container">
    <div class="students-header">
        <div>
            <h1>Add Curriculum</h1>
            <p>Assign a subject to a program, year level, and semester.</p>
        </div>
    </div>

    <div class="student-details">
        <form action="/AIS/curriculum/store" method="POST">

            <div class="form-group">
                <label for="program_id">Program</label>
                <select name="program_id" id="program_id" required>
                    <option value="">Select Program</option>

                    <?php foreach ($programs as $program): ?>
                        <option value="<?= (int) $program['program_id'] ?>">
                            <?= htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="subject_id">Subject</label>
                <select name="subject_id" id="subject_id" required>
                    <option value="">Select Subject</option>

                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= (int) $subject['subject_id'] ?>">
                            <?= htmlspecialchars(
                                $subject['subject_code'] . ' - ' .
                                $subject['subject_name'] . ' (' .
                                $subject['units'] . ' units)'
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="year_level">Year Level</label>
                <select name="year_level" id="year_level" required>
                    <option value="">Select Year Level</option>
                    <option value="1">1st Year</option>
                    <option value="2">2nd Year</option>
                    <option value="3">3rd Year</option>
                    <option value="4">4th Year</option>
                    <option value="5">5th Year</option>
                </select>
            </div>

            <div class="form-group">
                <label for="semester_name">Semester</label>
                <select name="semester_name" id="semester_name" required>
                    <option value="">Select Semester</option>
                    <option value="1st Semester">1st Semester</option>
                    <option value="2nd Semester">2nd Semester</option>
                    <option value="Summer">Summer</option>
                </select>
            </div>

            <button type="submit">Save Curriculum</button>

            <a href="/AIS/curriculum">Cancel</a>
        </form>
    </div>
</section>
