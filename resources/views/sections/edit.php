<?php
/** @var string|null $title */
/** @var array $section */
/** @var array $programs */
/** @var array $schoolYears */
/** @var array $semesters */
/** @var array $errors */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$section = $section ?? [];
$programs = $programs ?? [];
$schoolYears = $schoolYears ?? [];
$semesters = $semesters ?? [];
$errors = $errors ?? [];

$sectionId = (int) ($section['section_id'] ?? 0);
$selectedProgramId = (int) ($section['program_id'] ?? 0);
$selectedSchoolYearId = (int) ($section['school_year_id'] ?? 0);
$selectedSemesterId = (int) ($section['semester_id'] ?? 0);
$sectionCode = trim((string) ($section['section_code'] ?? ''));
$selectedYearLevel = (int) ($section['year_level'] ?? 1);
$capacity = (int) ($section['capacity'] ?? 40);
if ($capacity < 1) {
    $capacity = 40;
}

$ordinalSuffix = static function (int $num): string {
    $mod100 = $num % 100;
    if ($mod100 >= 11 && $mod100 <= 13) {
        return 'th';
    }
    return match ($num % 10) {
        1 => 'st',
        2 => 'nd',
        3 => 'rd',
        default => 'th',
    };
};
?>

<section class="ais-page" aria-labelledby="edit-section-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/sections" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Sections</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="edit-section-heading"><?= $e($title ?? 'Edit Section') ?></h1>
            <p>Update the program, term, code, year level, and capacity of this section.</p>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please review and fix the following errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="/AIS/sections/update" method="POST" class="ais-form-card" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <input
            type="hidden"
            name="section_id"
            value="<?= $sectionId ?>"
        >

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Program &amp; Academic Term</h2>
                    <p>Select the program, school year, and semester for this section.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="program_id">
                        Program <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="program_id"
                        name="program_id"
                        class="<?= isset($errors['program_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Program</option>
                        <?php foreach ($programs as $program): ?>
                            <?php
                            $progId = (int) ($program['program_id'] ?? 0);
                            $progCode = trim((string) ($program['program_code'] ?? ''));
                            $progName = trim((string) ($program['program_name'] ?? ''));
                            $progLabel = ($progCode !== '' && $progName !== '')
                                ? "{$progCode} - {$progName}"
                                : ($progCode !== '' ? $progCode : $progName);
                            ?>
                            <option
                                value="<?= $progId ?>"
                                <?= $selectedProgramId === $progId ? 'selected' : '' ?>
                            >
                                <?= $e($progLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Academic program associated with this section.</span>
                    <?php if (isset($errors['program_id'])): ?>
                        <span class="form-error"><?= $e($errors['program_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="school_year_id">
                        School Year <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="school_year_id"
                        name="school_year_id"
                        class="<?= isset($errors['school_year_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select School Year</option>
                        <?php foreach ($schoolYears as $schoolYear): ?>
                            <?php $syId = (int) ($schoolYear['school_year_id'] ?? 0); ?>
                            <option
                                value="<?= $syId ?>"
                                <?= $selectedSchoolYearId === $syId ? 'selected' : '' ?>
                            >
                                <?= $e($schoolYear['school_year'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Active or scheduled academic year.</span>
                    <?php if (isset($errors['school_year_id'])): ?>
                        <span class="form-error"><?= $e($errors['school_year_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="semester_id">
                        Semester <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="semester_id"
                        name="semester_id"
                        class="<?= isset($errors['semester_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Semester</option>
                        <?php foreach ($semesters as $semester): ?>
                            <?php $semId = (int) ($semester['semester_id'] ?? 0); ?>
                            <option
                                value="<?= $semId ?>"
                                <?= $selectedSemesterId === $semId ? 'selected' : '' ?>
                            >
                                <?= $e($semester['semester_name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Term offering within the school year.</span>
                    <?php if (isset($errors['semester_id'])): ?>
                        <span class="form-error"><?= $e($errors['semester_id']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Section Details &amp; Capacity</h2>
                    <p>Set the section code, student year level, and maximum seat limit.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="section_code">
                        Section Code <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="section_code"
                        name="section_code"
                        class="<?= isset($errors['section_code']) ? 'is-invalid' : '' ?>"
                        maxlength="50"
                        value="<?= $e($sectionCode) ?>"
                        required
                    >
                    <span class="form-help">Short class block identifier, such as BSCS-3A.</span>
                    <?php if (isset($errors['section_code'])): ?>
                        <span class="form-error"><?= $e($errors['section_code']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="year_level">
                        Year Level <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="year_level"
                        name="year_level"
                        class="<?= isset($errors['year_level']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Year Level</option>
                        <?php for ($year = 1; $year <= 4; $year++): ?>
                            <option
                                value="<?= $year ?>"
                                <?= $selectedYearLevel === $year ? 'selected' : '' ?>
                            >
                                <?= $year ?><?= $ordinalSuffix($year) ?> Year
                            </option>
                        <?php endfor; ?>
                    </select>
                    <span class="form-help">Target student year level (1st to 4th Year).</span>
                    <?php if (isset($errors['year_level'])): ?>
                        <span class="form-error"><?= $e($errors['year_level']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="capacity">
                        Capacity <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="number"
                        id="capacity"
                        name="capacity"
                        class="<?= isset($errors['capacity']) ? 'is-invalid' : '' ?>"
                        min="1"
                        max="500"
                        value="<?= $e((string) $capacity) ?>"
                        required
                    >
                    <span class="form-help">Maximum student slots allowed in this section.</span>
                    <?php if (isset($errors['capacity'])): ?>
                        <span class="form-error"><?= $e($errors['capacity']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/sections" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update Section</button>
        </div>

    </form>

</section>