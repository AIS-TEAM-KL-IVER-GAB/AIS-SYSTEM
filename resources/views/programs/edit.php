<?php
/** @var string $title */
/** @var array $program */
/** @var array $departments */
/** @var array $errors */

$departments = $departments ?? [];
$errors = $errors ?? [];
$programId = (int) ($program['program_id'] ?? 0);
$currentDeptId = (int) ($program['department_id'] ?? 0);
$currentStatus = strtolower(trim((string) ($program['program_status'] ?? 'active')));
if (!in_array($currentStatus, ['active', 'inactive'], true)) {
    $currentStatus = 'active';
}
?>

<section class="ais-page" aria-labelledby="edit-program-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/programs" class="back-link">&larr; Back to Programs</a>
            <span class="page-eyebrow">Academic Information System</span>
            <h1 id="edit-program-heading"><?= htmlspecialchars($title ?? 'Edit Program', ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Update academic program details, department assignment, and availability status.</p>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please review and fix the following errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="/AIS/programs/update?id=<?= $programId ?>" method="POST" class="ais-form-card" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Program Identity</h2>
                    <p>Set the program code, full title, and credential classification.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="program_code">
                        Program Code <span class="req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="program_code"
                        name="program_code"
                        class="<?= isset($errors['program_code']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($program['program_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="30"
                        required
                    >
                    <span class="form-help">Short identifier, such as BSCS or BSECE.</span>
                    <?php if (isset($errors['program_code'])): ?>
                        <span class="form-error"><?= htmlspecialchars($errors['program_code'], ENT_QUOTES, 'UTF-8') ?></span>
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
                        value="<?= htmlspecialchars($program['program_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="150"
                        required
                    >
                    <span class="form-help">Official full name of the academic program.</span>
                    <?php if (isset($errors['program_name'])): ?>
                        <span class="form-error"><?= htmlspecialchars($errors['program_name'], ENT_QUOTES, 'UTF-8') ?></span>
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
                        value="<?= htmlspecialchars($program['degree_type'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="50"
                    >
                    <datalist id="degreeTypeSuggestions">
                        <option value="Bachelor">
                        <option value="Associate">
                        <option value="Diploma">
                        <option value="Certificate">
                        <option value="Master">
                    </datalist>
                    <span class="form-help">Optional credential level (for example, Bachelor).</span>
                    <?php if (isset($errors['degree_type'])): ?>
                        <span class="form-error"><?= htmlspecialchars($errors['degree_type'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Department &amp; Status</h2>
                    <p>Assign the owning college department and set whether the program is open.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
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
                                <?= $currentDeptId === $deptId ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($deptLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['department_id'])): ?>
                        <span class="form-error"><?= htmlspecialchars($errors['department_id'], ENT_QUOTES, 'UTF-8') ?></span>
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
                        <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <span class="form-help">Inactive programs remain in records but can be hidden from active selection.</span>
                    <?php if (isset($errors['program_status'])): ?>
                        <span class="form-error"><?= htmlspecialchars($errors['program_status'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <a href="/AIS/programs" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update Program</button>
        </div>

    </form>

</section>