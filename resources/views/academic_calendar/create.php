<?php
/** @var string|null $title */
/** @var array $schoolYears */
/** @var array $errors */
/** @var array $old */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$schoolYears = $schoolYears ?? [];
$errors = $errors ?? [];
$old = $old ?? [];

$oldSchoolYearId = (int) ($old['school_year_id'] ?? 0);
$oldEventTitle = trim((string) ($old['event_title'] ?? ''));
$oldDescription = (string) ($old['description'] ?? '');
$oldEventType = trim((string) ($old['event_type'] ?? ''));
$oldStartDate = trim((string) ($old['start_date'] ?? ''));
$oldEndDate = trim((string) ($old['end_date'] ?? ''));
$oldStatus = strtolower(trim((string) ($old['status'] ?? 'active')));
if (!in_array($oldStatus, ['active', 'inactive'], true)) {
    $oldStatus = 'active';
}

$eventTypes = [
    'Enrollment',
    'Classes',
    'Examination',
    'Holiday',
    'School Activity',
    'Deadline',
    'Other',
];
?>

<section class="ais-page" aria-labelledby="add-event-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/academic-calendar" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Academic Calendar</span>
            </a>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="add-event-heading"><?= $e($title ?? 'Add Academic Event') ?></h1>
            <p>Schedule a new academic event, term milestone, exam window, or holiday.</p>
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

    <form action="/AIS/academic-calendar/store" method="POST" class="ais-form-card" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Event Identity &amp; Classification</h2>
                    <p>Select the school year, enter the event title, and choose its type and status.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="school_year_id">
                        School Year <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="school_year_id"
                        id="school_year_id"
                        class="<?= isset($errors['school_year_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select School Year</option>
                        <?php foreach ($schoolYears as $schoolYear): ?>
                            <?php $syId = (int) ($schoolYear['school_year_id'] ?? 0); ?>
                            <option
                                value="<?= $syId ?>"
                                <?= $oldSchoolYearId === $syId ? 'selected' : '' ?>
                            >
                                <?= $e($schoolYear['school_year'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Academic year for this calendar entry.</span>
                    <?php if (isset($errors['school_year_id'])): ?>
                        <span class="form-error"><?= $e($errors['school_year_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="event_title">
                        Event Title <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        name="event_title"
                        id="event_title"
                        class="<?= isset($errors['event_title']) ? 'is-invalid' : '' ?>"
                        maxlength="150"
                        value="<?= $e($oldEventTitle) ?>"
                        placeholder="e.g., 1st Semester Enrollment Period"
                        required
                    >
                    <span class="form-help">Clear title shown on the academic calendar (max 150 characters).</span>
                    <?php if (isset($errors['event_title'])): ?>
                        <span class="form-error"><?= $e($errors['event_title']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="event_type">
                        Event Type <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="event_type"
                        id="event_type"
                        class="<?= isset($errors['event_type']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Event Type</option>
                        <?php foreach ($eventTypes as $type): ?>
                            <option
                                value="<?= $e($type) ?>"
                                <?= $oldEventType === $type ? 'selected' : '' ?>
                            >
                                <?= $e($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Category such as Enrollment, Examination, or Holiday.</span>
                    <?php if (isset($errors['event_type'])): ?>
                        <span class="form-error"><?= $e($errors['event_type']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="status">
                        Status <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="status"
                        id="status"
                        class="<?= isset($errors['status']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="active" <?= $oldStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $oldStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <span class="form-help">Active events are visible for the academic term.</span>
                    <?php if (isset($errors['status'])): ?>
                        <span class="form-error"><?= $e($errors['status']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Dates &amp; Description</h2>
                    <p>Set the start and end dates and include optional event details.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="start_date">
                        Start Date <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        class="<?= isset($errors['start_date']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldStartDate) ?>"
                        required
                    >
                    <?php if (isset($errors['start_date'])): ?>
                        <span class="form-error"><?= $e($errors['start_date']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="end_date">
                        End Date <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        class="<?= isset($errors['end_date']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldEndDate) ?>"
                        required
                    >
                    <?php if (isset($errors['end_date'])): ?>
                        <span class="form-error"><?= $e($errors['end_date']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group" style="margin-top: 16px;">
                <label for="description">Description</label>
                <textarea
                    name="description"
                    id="description"
                    rows="4"
                    maxlength="1000"
                    placeholder="Optional notes, venue, or schedule guidelines..."
                    class="<?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                ><?= $e($oldDescription) ?></textarea>
                <span class="form-help">Optional details shown for reference.</span>
                <?php if (isset($errors['description'])): ?>
                    <span class="form-error"><?= $e($errors['description']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/academic-calendar" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save Event</button>
        </div>

    </form>

</section>