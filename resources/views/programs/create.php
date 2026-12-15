<?php
/** @var string $title */
/** @var array $departments */
/** @var array $errors */
/** @var array $old */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$departments = $departments ?? [];
$errors = $errors ?? [];
$old = $old ?? [];

$oldCode = trim((string) ($old['program_code'] ?? ''));
$oldName = trim((string) ($old['program_name'] ?? ''));
$oldDeptId = (int) ($old['department_id'] ?? 0);
$oldDegree = trim((string) ($old['degree_type'] ?? ''));
$oldStatus = strtolower(trim((string) ($old['program_status'] ?? 'active')));
if (!in_array($oldStatus, ['active', 'inactive'], true)) {
    $oldStatus = 'active';
}
?>

<section class="ais-page" aria-labelledby="add-program-heading">

    <!-- Top Breadcrumb & Header -->
    <header class="page-header">
        <div>
            <a href="/AIS/programs" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Programs</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="add-program-heading"><?= $e($title ?? 'Add New Program') ?></h1>
            <p>Create a new academic program under a department.</p>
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

    <form action="/AIS/programs/store" method="POST" class="ais-form-card" novalidate>

        <!-- CSRF Protection -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <!-- Section 1: Program Details -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Program Details</h2>
                    <p>Enter the program code and full academic program title.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="program_code">
                        Program Code <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="program_code"
                        name="program_code"
                        class="<?= isset($errors['program_code']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldCode) ?>"
                        placeholder="e.g., BSIT"
                        maxlength="30"
                        autocomplete="off"
                        required
                    >
                    <span class="form-help">Short identifier, such as BSCS or BSIT.</span>
                    <?php if (isset($errors['program_code'])): ?>
                        <span class="form-error"><?= $e($errors['program_code']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="program_name">
                        Program Name <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="program_name"
                        name="program_name"
                        class="<?= isset($errors['program_name']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldName) ?>"
                        placeholder="e.g., Bachelor of Science in Information Technology"
                        maxlength="150"
                        required
                    >
                    <span class="form-help">Official full name of the academic program.</span>
                    <?php if (isset($errors['program_name'])): ?>
                        <span class="form-error"><?= $e($errors['program_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Section 2: Department, Degree Type & Status -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Classification &amp; Availability</h2>
                    <p>Assign the owning department, degree level, and active status.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="department_id">
                        Department <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="department_id"
                        name="department_id"
                        class="<?= isset($errors['department_id']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $department): ?>
                            <?php
                            $deptId = (int) ($department['department_id'] ?? 0);
                            $deptCode = trim((string) ($department['department_code'] ?? ''));
                            $deptName = trim((string) ($department['department_name'] ?? ''));
                            $deptLabel = $deptCode !== '' ? "{$deptCode} - {$deptName}" : $deptName;
                            ?>
                            <option
                                value="<?= $deptId ?>"
                                <?= $oldDeptId === $deptId ? 'selected' : '' ?>
                            >
                                <?= $e($deptLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['department_id'])): ?>
                        <span class="form-error"><?= $e($errors['department_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="degree_type">Degree Type</label>
                    <input
                        type="text"
                        id="degree_type"
                        name="degree_type"
                        list="degreeTypeSuggestions"
                        class="<?= isset($errors['degree_type']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($oldDegree) ?>"
                        placeholder="e.g., Bachelor"
                        maxlength="50"
                    >
                    <datalist id="degreeTypeSuggestions">
                        <option value="Bachelor">
                        <option value="Associate">
                        <option value="Diploma">
                        <option value="Certificate">
                        <option value="Master">
                    </datalist>
                    <span class="form-help">Optional credential level.</span>
                    <?php if (isset($errors['degree_type'])): ?>
                        <span class="form-error"><?= $e($errors['degree_type']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="program_status">
                        Program Status <span class="req" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="program_status"
                        name="program_status"
                        class="<?= isset($errors['program_status']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="active" <?= $oldStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $oldStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <span class="form-help">Active programs are open for selection.</span>
                    <?php if (isset($errors['program_status'])): ?>
                        <span class="form-error"><?= $e($errors['program_status']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-footer">
            <a href="/AIS/programs" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                </svg>
                <span>Save Program</span>
            </button>
        </div>

    </form>

</section>