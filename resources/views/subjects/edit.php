<?php
/** @var string $title */
/** @var array $subject */
/** @var array $errors */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$subject = $subject ?? [];
$errors = $errors ?? [];
$subjectId = (int) ($subject['subject_id'] ?? 0);
$code = trim((string) ($subject['subject_code'] ?? ''));
$name = trim((string) ($subject['subject_name'] ?? ''));
$units = $subject['units'] ?? '1';
$description = (string) ($subject['description'] ?? '');
$status = strtolower(trim((string) ($subject['status'] ?? 'active')));
if (!in_array($status, ['active', 'inactive'], true)) {
    $status = 'active';
}
?>

<section class="ais-page" aria-labelledby="edit-subject-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/subjects" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Subjects</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="edit-subject-heading"><?= $e($title ?? 'Edit Subject') ?></h1>
            <p>Update the details of this academic subject.</p>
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

    <form action="/AIS/subjects/update" method="POST" class="ais-form-card" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <input
            type="hidden"
            name="subject_id"
            value="<?= $subjectId ?>"
        >

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Subject Identity</h2>
                    <p>Update the subject code, title, and credit unit load.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="subject_code">
                        Subject Code <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="subject_code"
                        name="subject_code"
                        class="<?= isset($errors['subject_code']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($code) ?>"
                        maxlength="30"
                        autocomplete="off"
                        required
                    >
                    <span class="form-help">Short course code, such as CS101 or MATH201.</span>
                    <?php if (isset($errors['subject_code'])): ?>
                        <span class="form-error"><?= $e($errors['subject_code']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject_name">
                        Subject Name <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="subject_name"
                        name="subject_name"
                        class="<?= isset($errors['subject_name']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($name) ?>"
                        maxlength="150"
                        required
                    >
                    <span class="form-help">Official course or subject title.</span>
                    <?php if (isset($errors['subject_name'])): ?>
                        <span class="form-error"><?= $e($errors['subject_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="units">
                        Units <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="number"
                        id="units"
                        name="units"
                        step="0.1"
                        min="1"
                        max="21"
                        class="<?= isset($errors['units']) ? 'is-invalid' : '' ?>"
                        value="<?= $e((string) $units) ?>"
                        required
                    >
                    <span class="form-help">Allowed range: 1 to 21 units.</span>
                    <?php if (isset($errors['units'])): ?>
                        <span class="form-error"><?= $e($errors['units']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Syllabus Summary &amp; Status</h2>
                    <p>Add an optional course description and set availability status.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="500"
                        class="<?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                    ><?= $e($description) ?></textarea>
                    <span class="form-help">Optional overview of topics, prerequisites, or lab focus.</span>
                    <?php if (isset($errors['description'])): ?>
                        <span class="form-error"><?= $e($errors['description']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="status">
                        Status <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="status"
                        name="status"
                        class="<?= isset($errors['status']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <span class="form-help">Inactive subjects stay archived without appearing as active offerings.</span>
                    <?php if (isset($errors['status'])): ?>
                        <span class="form-error"><?= $e($errors['status']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/subjects" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update Subject</button>
        </div>

    </form>

</section>