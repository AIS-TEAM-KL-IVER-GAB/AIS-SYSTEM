<?php
/** @var string|null $title */
/** @var array $programs */
/** @var array $subjects */
/** @var array $errors */
/** @var array $old */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$programs = $programs ?? [];
$subjects = $subjects ?? [];
$errors = $errors ?? [];
$old = $old ?? [];

$oldProgramId = (int) ($old['program_id'] ?? 0);
$oldSubjectId = (int) ($old['subject_id'] ?? 0);
$oldYearLevel = (int) ($old['year_level'] ?? 0);
$oldSemester = trim((string) ($old['semester_name'] ?? ''));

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

<section class="ais-page" aria-labelledby="add-curriculum-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/curriculum" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Curriculum</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="add-curriculum-heading"><?= $e($title ?? 'Add Curriculum') ?></h1>
            <p>Assign a subject to a program, year level, and semester.</p>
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

    <form action="/AIS/curriculum/store" method="POST" class="ais-form-card" novalidate>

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
                    <p>Choose the target academic program and the subject to assign.</p>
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
                                <?= $oldProgramId === $progId ? 'selected' : '' ?>
                            >
                                <?= $e($progLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Degree or academic program receiving this subject.</span>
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
                                <?= $oldSubjectId === $subjId ? 'selected' : '' ?>
                            >
                                <?= $e($subjLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Subject code, title, and unit load.</span>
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
                    <p>Set the year level and term in which the subject is offered.</p>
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
                                <?= $oldYearLevel === $year ? 'selected' : '' ?>
                            >
                                <?= $year ?><?= $ordinalSuffix($year) ?> Year
                            </option>
                        <?php endfor; ?>
                    </select>
                    <span class="form-help">Academic year level (1st to 5th Year).</span>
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
                                <?= $oldSemester === $semester ? 'selected' : '' ?>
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
            <button type="submit" class="btn-primary">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                </svg>
                <span>Save Curriculum</span>
            </button>
        </div>

    </form>

</section>