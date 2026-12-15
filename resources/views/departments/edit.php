<?php
/** @var string $title */
/** @var array $department */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$department = $department ?? [];
$deptId     = (int) ($department['department_id'] ?? 0);
$deptCode   = (string) ($department['department_code'] ?? '');
?>

<section class="ais-page">

    <!-- Top Breadcrumb & Header -->
    <div class="page-header">
        <div>
            <a href="/AIS/departments" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Departments</span>
            </a>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1>Edit Department<?= $deptCode !== '' ? ': ' . $e($deptCode) : '' ?></h1>
            <p>Update department code, official name, and description.</p>
        </div>
    </div>

    <form action="/AIS/departments/update?id=<?= $deptId ?>" method="POST" class="ais-form-card">

        <!-- CSRF Protection -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <!-- Section 1: Department Details -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Department Information</h2>
                    <p>Modify the department code, full name, or overview below.</p>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="department_code">Department Code <span class="req">*</span></label>
                    <input
                        type="text"
                        id="department_code"
                        name="department_code"
                        value="<?= $e($deptCode) ?>"
                        placeholder="e.g., CCS"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="department_name">Department Name <span class="req">*</span></label>
                    <input
                        type="text"
                        id="department_name"
                        name="department_name"
                        value="<?= $e($department['department_name'] ?? '') ?>"
                        placeholder="e.g., College of Computer Studies"
                        required
                    >
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        placeholder="Enter department description, mandate, or offered academic areas..."
                        rows="4"
                    ><?= $e($department['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-footer">
            <a href="/AIS/departments" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
                <span>Update Department</span>
            </button>
        </div>

    </form>

</section>