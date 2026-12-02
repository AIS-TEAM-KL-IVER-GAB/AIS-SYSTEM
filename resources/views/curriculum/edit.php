
<?php
/** @var array $curriculum */
/** @var array $programs */
/** @var array $subjects */
?>

<section class="students-container">
    <div class="students-header">
        <div>
            <h1>Edit Curriculum</h1>
            <p>Update the subject assignment for this curriculum.</p>
        </div>
    </div>

    <div class="student-details">
        <form action="/AIS/curriculum/update?id=<?= (int) $curriculum['curriculum_id'] ?>" method="POST">

            <div class="form-group">
                <label for="program_id">Program</label>
                <select name="program_id" id="program_id" required>
                    <option value="">Select Program</option>

                    <?php foreach ($programs as $program): ?>
                        <option
                            value="<?= (int) $program['program_id'] ?>"
                            <?= (int) $curriculum['program_id'] === (int) $program['program_id'] ? 'selected' : '' ?>
                        >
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
                        <option
                            value="<?= (int) $subject['subject_id'] ?>"
                            <?= (int) $curriculum['subject_id'] === (int) $subject['subject_id'] ? 'selected' : '' ?>
                        >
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

                    <?php for ($year = 1; $year <= 5; $year++): ?>
                        <option
                            value="<?= $year ?>"
                            <?= (int) $curriculum['year_level'] === $year ? 'selected' : '' ?>
                        >
                            <?= $year ?><?= $year === 1 ? 'st' : ($year === 2 ? 'nd' : ($year === 3 ? 'rd' : 'th')) ?> Year
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="semester_name">Semester</label>
                <select name="semester_name" id="semester_name" required>
                    <option value="">Select Semester</option>

                    <?php
                    $semesters = [
                        '1st Semester',
                        '2nd Semester',
                        'Summer'
                    ];
                    ?>

                    <?php foreach ($semesters as $semester): ?>
                        <option
                            value="<?= htmlspecialchars($semester) ?>"
                            <?= $curriculum['semester_name'] === $semester ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($semester) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit">Update Curriculum</button>

            <a href="/AIS/curriculum">Cancel</a>
        </form>
    </div>
</section>
