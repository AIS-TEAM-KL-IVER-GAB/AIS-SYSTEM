<?php
/** @var string $title */
/** @var array $student */
/** @var array $programs */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$student  = $student ?? [];
$programs = $programs ?? [];

$fullName = trim(preg_replace('/\s+/', ' ',
    ($student['first_name'] ?? '') . ' ' .
    ($student['last_name'] ?? '')
));
$statuses = ['regular', 'irregular', 'graduated', 'transferred'];
?>

<section class="student-form-container">

    <!-- Top Breadcrumb & Header -->
    <div class="page-header">
        <div>
            <a href="/AIS/students" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Student Management</span>
            </a>
            <span class="page-eyebrow">ACADEMIC RECORDS</span>
            <h1>Edit Student<?= $fullName !== '' ? ': ' . $e($fullName) : '' ?></h1>
            <p>Update student personal details, program assignment, and enrollment status.</p>
        </div>

        <a href="/AIS/students/show?id=<?= (int) ($student['student_id'] ?? 0) ?>" class="btn-secondary">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
            </svg>
            <span>View Profile</span>
        </a>
    </div>

    <form action="/AIS/students/update?id=<?= (int) ($student['student_id'] ?? 0) ?>" method="POST" class="student-form-card">

        <!-- CSRF Protection -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >

        <!-- Section 1: Personal & Contact Information -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Personal &amp; Contact Information</h2>
                    <p>Full name, birth date, and contact details.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="first_name">First Name <span class="req">*</span></label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="<?= $e($student['first_name'] ?? '') ?>"
                        placeholder="e.g., Juan"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        value="<?= $e($student['middle_name'] ?? '') ?>"
                        placeholder="e.g., Santos"
                    >
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name <span class="req">*</span></label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="<?= $e($student['last_name'] ?? '') ?>"
                        placeholder="e.g., Dela Cruz"
                        required
                    >
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="birth_date">Birth Date</label>
                    <input
                        type="date"
                        id="birth_date"
                        name="birth_date"
                        value="<?= $e($student['birth_date'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= $e($student['email'] ?? '') ?>"
                        placeholder="student@ais.edu.ph"
                    >
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input
                        type="text"
                        id="contact_number"
                        name="contact_number"
                        value="<?= $e($student['contact_number'] ?? '') ?>"
                        placeholder="e.g., 09171234567"
                    >
                </div>
            </div>
        </div>

        <!-- Section 2: Academic Information -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Academic Details</h2>
                    <p>Student ID number, degree program, and enrollment classification.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="student_number">Student Number <span class="req">*</span></label>
                    <input
                        type="text"
                        id="student_number"
                        name="student_number"
                        value="<?= $e($student['student_number'] ?? '') ?>"
                        placeholder="e.g., 2026-123456"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="program_id">Program <span class="req">*</span></label>
                    <select id="program_id" name="program_id" required>
                        <?php foreach ($programs as $program): ?>
                            <option
                                value="<?= (int) $program['program_id'] ?>"
                                <?= (int) ($student['program_id'] ?? 0) === (int) $program['program_id'] ? 'selected' : '' ?>
                            >
                                <?= $e($program['program_code'] . ' - ' . $program['program_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="student_status">Student Status <span class="req">*</span></label>
                    <select id="student_status" name="student_status" required>
                        <?php foreach ($statuses as $status): ?>
                            <option
                                value="<?= $e($status) ?>"
                                <?= ($student['student_status'] ?? '') === $status ? 'selected' : '' ?>
                            >
                                <?= $e(ucfirst($status)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-footer">
            <a href="/AIS/students" class="btn-secondary">Cancel</a>
            <button type="submit" class="add-student-button">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
                <span>Update Student</span>
            </button>
        </div>

    </form>

</section>

<style>
.student-form-container {
    --ease-fluid: cubic-bezier(0.22, 1, 0.36, 1);
    width: 100%;
    padding: 8px 0 28px;
}

.page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 20px;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 650;
    color: #5b6e8c;
    text-decoration: none;
    transition: color 0.2s var(--ease-fluid), transform 0.2s var(--ease-fluid);
}

.back-link:hover {
    color: #1f3c88;
    transform: translateX(-3px);
}

.page-eyebrow {
    display: block;
    color: #8296b8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 5px;
}

.page-header h1 {
    margin: 0 0 4px;
    color: #1f3c88;
    font-size: 27px;
    font-weight: 750;
    letter-spacing: -0.5px;
}

.page-header p {
    margin: 0;
    color: #788397;
    font-size: 14px;
}

.student-form-card {
    width: 100%;
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(31, 60, 136, 0.05);
    overflow: hidden;
}

.form-section {
    padding: 24px 28px;
    border-bottom: 1px solid #edf0f5;
}

.form-section:last-of-type {
    border-bottom: none;
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
}

.section-step {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #edf3ff;
    color: #1f3c88;
    font-size: 13px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.section-heading h2 {
    margin: 0 0 2px;
    font-size: 17px;
    color: #1e293b;
}

.section-heading p {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}

.form-grid {
    display: grid;
    gap: 18px;
    margin-bottom: 16px;
}

.form-grid:last-child {
    margin-bottom: 0;
}

.form-grid-3 {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-group label {
    font-size: 13px;
    font-weight: 650;
    color: #334155;
}

.form-group .req {
    color: #dc2626;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 13px;
    font-size: 13.5px;
    font-family: inherit;
    color: #1e293b;
    background: #ffffff;
    border: 1px solid #dce3ee;
    border-radius: 10px;
    outline: none;
    transition: border-color 0.2s var(--ease-fluid), box-shadow 0.2s var(--ease-fluid);
}

.form-group input:hover,
.form-group select:hover {
    border-color: #b8c7e0;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #1f3c88;
    box-shadow: 0 0 0 3.5px rgba(31, 60, 136, 0.12);
}

.form-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    padding: 16px 28px;
    background: #f8fafd;
    border-top: 1px solid #edf0f5;
}

.add-student-button,
.btn-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    font-size: 13.5px;
    font-weight: 650;
    font-family: inherit;
    border-radius: 10px;
    text-decoration: none !important;
    cursor: pointer;
    transition:
        transform 0.22s var(--ease-fluid),
        background-color 0.22s var(--ease-fluid),
        box-shadow 0.22s var(--ease-fluid);
}

.add-student-button {
    background: #1f3c88;
    color: #ffffff !important;
    border: 1px solid #1f3c88;
    box-shadow: 0 4px 12px rgba(31, 60, 136, 0.2);
}

.add-student-button:hover {
    background: #172e6b;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(31, 60, 136, 0.26);
}

.add-student-button:active {
    transform: translateY(0) scale(0.98);
}

.btn-secondary {
    background: #ffffff;
    color: #334155 !important;
    border: 1px solid #dce3ee;
}

.btn-secondary:hover {
    background: #f1f5f9;
    transform: translateY(-1px);
}

@media (max-width: 900px) {
    .form-grid-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .form-grid-3 {
        grid-template-columns: 1fr;
    }

    .form-section {
        padding: 20px;
    }

    .form-footer {
        padding: 14px 20px;
    }
}
</style>