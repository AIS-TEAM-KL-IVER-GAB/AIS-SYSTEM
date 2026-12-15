<?php
/** @var string|null $title */
/** @var array $sections */
/** @var array $subjects */
/** @var array $faculty */
/** @var array $errors */
/** @var array $old */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$sections = $sections ?? [];
$subjects = $subjects ?? [];
$faculty = $faculty ?? [];
$errors = $errors ?? [];
$old = $old ?? [];

$oldSectionId = (int) ($old['section_id'] ?? 0);
$oldSubjectId = (int) ($old['subject_id'] ?? 0);
$oldFacultyId = (int) ($old['faculty_id'] ?? 0);
$oldRoom = trim((string) ($old['room'] ?? ''));

$days = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
    'Sunday',
];

$rawOldDays = $old['days'] ?? [];
if (is_string($rawOldDays)) {
    $oldDays = array_filter(array_map('trim', explode(',', $rawOldDays)));
} elseif (is_array($rawOldDays)) {
    $oldDays = array_map('trim', $rawOldDays);
} else {
    $oldDays = [];
}

$oldStartTime = substr(trim((string) ($old['start_time'] ?? '')), 0, 5);
$oldEndTime = substr(trim((string) ($old['end_time'] ?? '')), 0, 5);
?>

<section class="ais-page" aria-labelledby="add-schedule-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/class-schedules" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Class Schedules</span>
            </a>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="add-schedule-heading"><?= $e($title ?? 'Add Class Schedule') ?></h1>
            <p>Assign a subject and faculty member to a section with meeting days and hours.</p>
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

    <form action="/AIS/class-schedules/store" method="POST" class="ais-form-card" novalidate>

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
                    <h2>Class &amp; Faculty Assignment</h2>
                    <p>Choose the section, subject, faculty member, and room for this schedule.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="section_id">
                        Section <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="section_id"
                        name="section_id"
                        class="<?= isset($errors['section_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $section): ?>
                            <?php $secId = (int) ($section['section_id'] ?? 0); ?>
                            <option
                                value="<?= $secId ?>"
                                <?= $oldSectionId === $secId ? 'selected' : '' ?>
                            >
                                <?= $e($section['section_code'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Target student section for this class.</span>
                    <?php if (isset($errors['section_id'])): ?>
                        <span class="form-error"><?= $e($errors['section_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject_id">
                        Subject <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="subject_id"
                        name="subject_id"
                        class="<?= isset($errors['subject_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $subject): ?>
                            <?php
                            $subjId = (int) ($subject['subject_id'] ?? 0);
                            $subjCode = trim((string) ($subject['subject_code'] ?? ''));
                            $subjName = trim((string) ($subject['subject_name'] ?? ''));
                            $subjLabel = ($subjCode !== '' && $subjName !== '')
                                ? "{$subjCode} - {$subjName}"
                                : ($subjCode !== '' ? $subjCode : $subjName);
                            ?>
                            <option
                                value="<?= $subjId ?>"
                                <?= $oldSubjectId === $subjId ? 'selected' : '' ?>
                            >
                                <?= $e($subjLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Course code and title being scheduled.</span>
                    <?php if (isset($errors['subject_id'])): ?>
                        <span class="form-error"><?= $e($errors['subject_id']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="faculty_id">
                        Faculty <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="faculty_id"
                        name="faculty_id"
                        class="<?= isset($errors['faculty_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Faculty</option>
                        <?php foreach ($faculty as $member): ?>
                            <?php
                            $facId = (int) ($member['faculty_id'] ?? 0);
                            $empNum = trim((string) ($member['employee_number'] ?? ''));
                            $fullName = trim(
                                trim((string) ($member['first_name'] ?? '')) . ' ' .
                                trim((string) ($member['last_name'] ?? ''))
                            );
                            $facLabel = $empNum !== '' ? "{$empNum} - {$fullName}" : $fullName;
                            ?>
                            <option
                                value="<?= $facId ?>"
                                <?= $oldFacultyId === $facId ? 'selected' : '' ?>
                            >
                                <?= $e($facLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Instructor assigned to teach this class.</span>
                    <?php if (isset($errors['faculty_id'])): ?>
                        <span class="form-error"><?= $e($errors['faculty_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="room">Room</label>
                    <input
                        type="text"
                        id="room"
                        name="room"
                        class="<?= isset($errors['room']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldRoom) ?>"
                        placeholder="e.g., ROOM 506"
                        maxlength="60"
                    >
                    <span class="form-help">Classroom or lab assignment (optional).</span>
                    <?php if (isset($errors['room'])): ?>
                        <span class="form-error"><?= $e($errors['room']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Days &amp; Time Slot</h2>
                    <p>Select one or more meeting days and specify start and end times.</p>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 18px;">
                <label>Days of Week <span class="req" aria-hidden="true">*</span></label>
                <span class="form-help">Select one or more days when this class meets.</span>
                <div style="display: flex; flex-wrap: wrap; gap: 10px 18px; margin-top: 6px;">
                    <?php foreach ($days as $day): ?>
                        <?php $dayId = 'create_day_' . strtolower($day); ?>
                        <label for="<?= $e($dayId) ?>" style="display: inline-flex; align-items: center; gap: 7px; font-weight: 500; cursor: pointer;">
                            <input
                                type="checkbox"
                                id="<?= $e($dayId) ?>"
                                name="days[]"
                                value="<?= $e($day) ?>"
                                <?= in_array($day, $oldDays, true) ? 'checked' : '' ?>
                                style="width: auto;"
                            >
                            <span><?= $e($day) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['days'])): ?>
                    <span class="form-error"><?= $e($errors['days']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="start_time">
                        Start Time <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="time"
                        id="start_time"
                        name="start_time"
                        class="<?= isset($errors['start_time']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldStartTime) ?>"
                        required
                    >
                    <?php if (isset($errors['start_time'])): ?>
                        <span class="form-error"><?= $e($errors['start_time']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="end_time">
                        End Time <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="time"
                        id="end_time"
                        name="end_time"
                        class="<?= isset($errors['end_time']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldEndTime) ?>"
                        required
                    >
                    <?php if (isset($errors['end_time'])): ?>
                        <span class="form-error"><?= $e($errors['end_time']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/class-schedules" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save Schedule</button>
        </div>

    </form>

</section>