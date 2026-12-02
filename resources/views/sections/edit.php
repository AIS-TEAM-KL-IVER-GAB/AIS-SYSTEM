<?php
/** @var array $section */
/** @var array $programs */
/** @var array $schoolYears */
/** @var array $semesters */
?>
<div class="container">
    <h2>Edit Section</h2>

    <form action="/AIS/sections/update" method="POST">

        <input type="hidden"
               name="section_id"
               value="<?= $section['section_id'] ?>">

        <div class="mb-3">
            <label>Program</label>
            <select name="program_id" class="form-control" required>
                <?php foreach ($programs as $program): ?>
                    <option value="<?= $program['program_id'] ?>"
                        <?= $section['program_id'] == $program['program_id'] ? 'selected' : '' ?>>

                        <?= htmlspecialchars($program['program_code']) ?>
                        -
                        <?= htmlspecialchars($program['program_name']) ?>

                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>School Year</label>
            <select name="school_year_id" class="form-control" required>
                <?php foreach ($schoolYears as $schoolYear): ?>
                    <option value="<?= $schoolYear['school_year_id'] ?>"
                        <?= $section['school_year_id'] == $schoolYear['school_year_id'] ? 'selected' : '' ?>>

                        <?= htmlspecialchars($schoolYear['school_year']) ?>

                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Semester</label>
            <select name="semester_id" class="form-control" required>
                <?php foreach ($semesters as $semester): ?>
                    <option value="<?= $semester['semester_id'] ?>"
                        <?= $section['semester_id'] == $semester['semester_id'] ? 'selected' : '' ?>>

                        <?= htmlspecialchars($semester['semester_name']) ?>

                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Section Code</label>
            <input type="text"
                   name="section_code"
                   class="form-control"
                   maxlength="50"
                   value="<?= htmlspecialchars($section['section_code']) ?>"
                   required>
        </div>

        <div class="mb-3">
            <label>Year Level</label>
            <select name="year_level" class="form-control" required>
                <?php for ($year = 1; $year <= 4; $year++): ?>
                    <option value="<?= $year ?>"
                        <?= $section['year_level'] == $year ? 'selected' : '' ?>>
                        <?= $year ?><?= $year == 1 ? 'st' : ($year == 2 ? 'nd' : ($year == 3 ? 'rd' : 'th')) ?> Year
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Capacity</label>
            <input type="number"
                   name="capacity"
                   class="form-control"
                   min="1"
                   value="<?= htmlspecialchars($section['capacity'] ?? 40) ?>"
                   required>
        </div>

        <button type="submit" class="btn btn-primary">
            Update Section
        </button>

        <a href="/AIS/sections" class="btn btn-secondary">
            Cancel
        </a>

    </form>
</div>