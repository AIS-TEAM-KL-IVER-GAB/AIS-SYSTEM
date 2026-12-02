<?php
/** @var array $programs */
/** @var array $schoolYears */
/** @var array $semesters */
?>
<div class="container">
    <h2>Add New Section</h2>

    <form action="/AIS/sections/store" method="POST">

        <div class="mb-3">
            <label>Program</label>
            <select name="program_id" class="form-control" required>
                <option value="">Select Program</option>

                <?php foreach ($programs as $program): ?>
                    <option value="<?= $program['program_id'] ?>">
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
                <option value="">Select School Year</option>

                <?php foreach ($schoolYears as $schoolYear): ?>
                    <option value="<?= $schoolYear['school_year_id'] ?>">
                        <?= htmlspecialchars($schoolYear['school_year']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Semester</label>
            <select name="semester_id" class="form-control" required>
                <option value="">Select Semester</option>

                <?php foreach ($semesters as $semester): ?>
                    <option value="<?= $semester['semester_id'] ?>">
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
                   required>
        </div>

        <div class="mb-3">
            <label>Year Level</label>
            <select name="year_level" class="form-control" required>
                <option value="">Select Year Level</option>
                <option value="1">1st Year</option>
                <option value="2">2nd Year</option>
                <option value="3">3rd Year</option>
                <option value="4">4th Year</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Capacity</label>
            <input type="number"
                   name="capacity"
                   class="form-control"
                   min="1"
                   value="40"
                   required>
        </div>

        <button type="submit" class="btn btn-primary">
            Save Section
        </button>

        <a href="/AIS/sections" class="btn btn-secondary">
            Cancel
        </a>

    </form>
</div>