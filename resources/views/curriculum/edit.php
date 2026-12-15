<?php
/** @var string|null $title */
/** @var array $curriculum */
/** @var array $programs */
/** @var array $subjects */
/** @var array $errors */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$curriculum = $curriculum ?? [];
$programs = $programs ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];

$curriculumId = (int) ($curriculum['curriculum_id'] ?? 0);
$selectedProgramId = (int) ($curriculum['program_id'] ?? 0);
$selectedSubjectId = (int) ($curriculum['subject_id'] ?? 0);
$selectedYearLevel = (int) ($curriculum['year_level'] ?? 0);
$selectedSemester = trim((string) ($curriculum['semester_name'] ?? ''));

$semesters = [
    '1st Semester',
    '2nd Semester',
    'Summer',
];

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

<section class="ais-page" aria-labelledby="edit-curriculum-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/curriculum" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Curriculum</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="edit-curriculum-heading"><?= $e($title ?? 'Edit Curriculum') ?></h1>
            <p>Update the subject assignment for this curriculum.</p>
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

    <form
        action="/AIS/curriculum/update?id=<?= $curriculumId ?>"
        method="POST"
        class="ais-form-card"
        novalidate
    >

        <!-- CSRF Protection -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Program &amp; Subject</h2>
                    <p>Select the academic program and the subject to include in the curriculum.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="program_id">
                        Program <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="program_id"
                        id="program_id"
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
                    <span class="form-help">Target degree or academic program.</span>
                    <?php if (isset($errors['program_id'])): ?>
                        <span class="form-error"><?= $e($errors['program_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject_id">
                        Subject <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="subject_id"
                        id="subject_id"
                        class="<?= isset($errors['subject_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $subject): ?>
                            <?php
                            $subjId = (int) ($subject['subject_id'] ?? 0);
                            $subjCode = trim((string) ($subject['subject_code'] ?? ''));
                            $subjName = trim((string) ($subject['subject_name'] ?? ''));
                            $rawUnits = $subject['units'] ?? 0;
                            $unitsLabel = is_numeric($rawUnits)
                                ? (floor((float) $rawUnits) == (float) $rawUnits
                                    ? (string) (int) $rawUnits
                                    : rtrim(rtrim(number_format((float) $rawUnits, 2, '.', ''), '0'), '.'))
                                : (string) $rawUnits;
                            $subjBase = ($subjCode !== '' && $subjName !== '')
                                ? "{$subjCode} - {$subjName}"
                                : ($subjCode !== '' ? $subjCode : $subjName);
                            $subjLabel = "{$subjBase} ({$unitsLabel} units)";
                            ?>
                            <option
                                value="<?= $subjId ?>"
                                <?= $selectedSubjectId === $subjId ? 'selected' : '' ?>
                            >
                                <?= $e($subjLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Course code, title, and credit units.</span>
                    <?php if (isset($errors['subject_id'])): ?>
                        <span class="form-error"><?= $e($errors['subject_id']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Year Level &amp; Semester</h2>
                    <p>Specify when this subject is scheduled in the program track.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="year_level">
                        Year Level <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="year_level"
                        id="year_level"
                        class="<?= isset($errors['year_level']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Year Level</option>
                        <?php for ($year = 1; $year <= 5; $year++): ?>
                            <option
                                value="<?= $year ?>"
                                <?= $selectedYearLevel === $year ? 'selected' : '' ?>
                            >
                                <?= $year ?><?= $ordinalSuffix($year) ?> Year
                            </option>
                        <?php endfor; ?>
                    </select>
                    <span class="form-help">Academic year (1st to 5th Year).</span>
                    <?php if (isset($errors['year_level'])): ?>
                        <span class="form-error"><?= $e($errors['year_level']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="semester_name">
                        Semester <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="semester_name"
                        id="semester_name"
                        class="<?= isset($errors['semester_name']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Semester</option>
                        <?php foreach ($semesters as $semester): ?>
                            <option
                                value="<?= $e($semester) ?>"
                                <?= $selectedSemester === $semester ? 'selected' : '' ?>
                            >
                                <?= $e($semester) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Term offering within the academic year.</span>
                    <?php if (isset($errors['semester_name'])): ?>
                        <span class="form-error"><?= $e($errors['semester_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/curriculum" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update Curriculum</button>
        </div>

    </form>

</section>