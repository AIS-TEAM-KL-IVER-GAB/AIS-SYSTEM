<?php
/** @var string $title */
/** @var array $student */
/** @var array $enrollmentHistory */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$student           = $student ?? [];
$enrollmentHistory = $enrollmentHistory ?? [];

$fullName = trim(preg_replace('/\s+/', ' ',
    ($student['first_name'] ?? '') . ' ' .
    ($student['middle_name'] ?? '') . ' ' .
    ($student['last_name'] ?? '')
));

$initial    = strtoupper(substr($fullName !== '' ? $fullName : 'S', 0, 1));
$rawStatus  = trim((string) ($student['student_status'] ?? 'Regular'));
$isInactive = (strtolower($rawStatus) === 'inactive');

$birthDateFormatted = !empty($student['birth_date'])
    ? date('F j, Y', strtotime((string) $student['birth_date']))
    : 'N/A';
?>

<section class="student-show-container">

    <!-- Top Navigation & Actions -->
    <div class="page-header">
        <div>
            <a href="/AIS/students" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Students</span>
            </a>
            <span class="page-eyebrow">ACADEMIC RECORDS</span>
            <h1>Student Details</h1>
            <p>View complete student information and enrollment history.</p>
        </div>

        <div class="header-actions">
            <a href="/AIS/students/edit?id=<?= (int) ($student['student_id'] ?? 0) ?>" class="btn-primary">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                <span>Edit Student</span>
            </a>
        </div>
    </div>

    <!-- Profile Hero Banner -->
    <div class="profile-hero-card">
        <div class="profile-identity">
            <div class="profile-avatar-lg"><?= $e($initial) ?></div>
            <div>
                <div class="profile-badges">
                    <span class="id-pill"><?= $e($student['student_number'] ?? 'N/A') ?></span>
                    <span class="status-pill-badge <?= $isInactive ? 'is-inactive' : 'is-regular' ?>">
                        <span class="dot"></span>
                        <?= $e(ucfirst($rawStatus)) ?>
                    </span>
                </div>
                <h2><?= $e($fullName !== '' ? $fullName : 'Unnamed Student') ?></h2>
                <p>
                    <?= $e($student['program_code'] ?? '') ?>
                    <?php if (!empty($student['department_name'])): ?>
                        &bull; <?= $e($student['department_name']) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Two-Column Information Cards -->
    <div class="profile-grid">

        <!-- Personal Information -->
        <div class="detail-card">
            <div class="card-heading">
                <span class="card-step">01</span>
                <h2>Personal Information</h2>
            </div>

            <dl class="detail-list">
                <div>
                    <dt>Student Number</dt>
                    <dd class="mono"><?= $e($student['student_number'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>First Name</dt>
                    <dd><?= $e($student['first_name'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Middle Name</dt>
                    <dd><?= $e(!empty($student['middle_name']) ? $student['middle_name'] : 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Last Name</dt>
                    <dd><?= $e($student['last_name'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Birth Date</dt>
                    <dd><?= $e($birthDateFormatted) ?></dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>
                        <?php if (!empty($student['email'])): ?>
                            <a href="mailto:<?= $e($student['email']) ?>" class="inline-link">
                                <?= $e($student['email']) ?>
                            </a>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt>Contact Number</dt>
                    <dd><?= $e(!empty($student['contact_number']) ? $student['contact_number'] : 'N/A') ?></dd>
                </div>
            </dl>
        </div>

        <!-- Academic Information -->
        <div class="detail-card">
            <div class="card-heading">
                <span class="card-step">02</span>
                <h2>Academic Information</h2>
            </div>

            <dl class="detail-list">
                <div>
                    <dt>Program Code</dt>
                    <dd><span class="program-badge"><?= $e($student['program_code'] ?? 'N/A') ?></span></dd>
                </div>
                <div>
                    <dt>Program Name</dt>
                    <dd><?= $e($student['program_name'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Department</dt>
                    <dd><?= $e($student['department_name'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Student Status</dt>
                    <dd>
                        <span class="status-badge <?= $isInactive ? 'status-inactive' : 'status-regular' ?>">
                            <span class="status-dot"></span>
                            <?= $e(ucfirst($rawStatus)) ?>
                        </span>
                    </dd>
                </div>
            </dl>
        </div>

    </div>

    <!-- Enrollment History Card -->
    <div class="history-card">
        <div class="history-header">
            <div class="card-heading" style="margin:0;">
                <span class="card-step">03</span>
                <div>
                    <h2>Enrollment History</h2>
                    <p>Recorded academic terms, sections, and subject loads.</p>
                </div>
            </div>
            <span class="history-count"><?= count($enrollmentHistory) ?> Record<?= count($enrollmentHistory) === 1 ? '' : 's' ?></span>
        </div>

        <?php if (!empty($enrollmentHistory)): ?>

            <div class="history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>School Year</th>
                            <th>Semester</th>
                            <th>Section</th>
                            <th>Enrolled Subjects</th>
                            <th>Enrollment Date</th>
                            <th>Status</th>
                            <th class="col-actions">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($enrollmentHistory as $history): ?>
                            <?php
                            $enrStatus = trim((string) ($history['enrollment_status'] ?? 'Enrolled'));
                            $enrLower  = strtolower($enrStatus);
                            $enrClass  = ($enrLower === 'dropped' || $enrLower === 'cancelled' || $enrLower === 'inactive')
                                ? 'status-inactive'
                                : 'status-regular';
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= $e($history['school_year'] ?? 'N/A') ?></td>
                                <td><?= $e($history['semester_name'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="section-badge"><?= $e($history['section_code'] ?? 'N/A') ?></span>
                                </td>
                                <td class="cell-subjects"><?= $e($history['enrolled_subjects'] ?? 'No subjects') ?></td>
                                <td class="text-nowrap">
                                    <?= !empty($history['enrollment_date'])
                                        ? $e(date('M d, Y', strtotime((string) $history['enrollment_date'])))
                                        : 'N/A' ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $enrClass ?>">
                                        <span class="status-dot"></span>
                                        <?= $e(ucfirst($enrStatus)) ?>
                                    </span>
                                </td>
                                <td class="col-actions">
                                    <a
                                        href="/AIS/enrollments/show?id=<?= (int) ($history['enrollment_id'] ?? 0) ?>"
                                        class="btn-view-details"
                                    >
                                        <span>View Details</span>
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M7 17L17 7M7 7h10v10"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="history-empty">
                <p>No enrollment history found for this student.</p>
            </div>

        <?php endif; ?>
    </div>

</section>

<style>
.student-show-container {
    --ease-fluid: cubic-bezier(0.22, 1, 0.36, 1);
    width: 100%;
    padding: 8px 0 36px;
}

/* HEADER */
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

.btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    background: #1f3c88;
    color: #ffffff !important;
    font-size: 13.5px;
    font-weight: 650;
    border-radius: 10px;
    text-decoration: none !important;
    box-shadow: 0 4px 12px rgba(31, 60, 136, 0.2);
    transition:
        transform 0.22s var(--ease-fluid),
        background-color 0.22s var(--ease-fluid),
        box-shadow 0.22s var(--ease-fluid);
}

.btn-primary:hover {
    background: #172e6b;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(31, 60, 136, 0.26);
}

.btn-primary:active {
    transform: translateY(0) scale(0.98);
}

/* PROFILE HERO BANNER */
.profile-hero-card {
    background: linear-gradient(120deg, #1e3a8a, #3258bd);
    color: #ffffff;
    border-radius: 16px;
    padding: 26px 30px;
    margin-bottom: 20px;
    box-shadow: 0 10px 24px rgba(30, 58, 138, 0.14);
}

.profile-identity {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.profile-avatar-lg {
    width: 66px;
    height: 66px;
    border-radius: 50%;
    background: #ffffff;
    color: #1f3c88;
    font-size: 26px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.profile-badges {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.id-pill {
    padding: 3px 10px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    font-weight: 700;
    background: rgba(255, 255, 255, 0.18);
    border-radius: 6px;
    color: #ffffff;
}

.status-pill-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 999px;
}

.status-pill-badge.is-regular {
    background: #dcfce7;
    color: #166534;
}

.status-pill-badge.is-regular .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #16a34a;
}

.status-pill-badge.is-inactive {
    background: #f1f5f9;
    color: #475569;
}

.status-pill-badge.is-inactive .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #94a3b8;
}

.profile-hero-card h2 {
    margin: 0 0 4px;
    font-size: 24px;
    color: #ffffff;
}

.profile-hero-card p {
    margin: 0;
    font-size: 14px;
    color: #dbeafe;
}

/* TWO-COLUMN GRID */
.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.detail-card,
.history-card {
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(31, 60, 136, 0.05);
}

.detail-card {
    padding: 24px 26px;
}

.card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.card-step {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    background: #edf3ff;
    color: #1f3c88;
    font-size: 12.5px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.card-heading h2 {
    margin: 0;
    font-size: 17px;
    color: #1f3c88;
}

.card-heading p {
    margin: 2px 0 0;
    font-size: 13px;
    color: #64748b;
}

.detail-list {
    margin: 0;
    border-top: 1px solid #edf0f5;
}

.detail-list > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 11px 0;
    border-bottom: 1px dashed #edf0f5;
    font-size: 13.5px;
}

.detail-list > div:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.detail-list dt {
    color: #64748b;
    font-weight: 600;
}

.detail-list dd {
    margin: 0;
    color: #1e293b;
    font-weight: 650;
    text-align: right;
}

.detail-list dd.mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    color: #1e3a8a;
}

.inline-link {
    color: #1f3c88;
    text-decoration: none;
}

.inline-link:hover {
    text-decoration: underline;
}

.program-badge {
    display: inline-block;
    padding: 3px 9px;
    font-size: 12px;
    font-weight: 700;
    color: #3730a3;
    background: #eef2ff;
    border-radius: 6px;
}

/* STATUS BADGES */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 999px;
    white-space: nowrap;
}

.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

.status-regular {
    color: #166534;
    background: #dcfce7;
}

.status-regular .status-dot {
    background: #16a34a;
}

.status-inactive {
    color: #475569;
    background: #f1f5f9;
}

.status-inactive .status-dot {
    background: #94a3b8;
}

/* ENROLLMENT HISTORY */
.history-card {
    overflow: hidden;
}

.history-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 20px 26px;
    border-bottom: 1px solid #edf0f5;
}

.history-count {
    padding: 4px 11px;
    font-size: 12px;
    font-weight: 700;
    color: #1f3c88;
    background: #edf3ff;
    border-radius: 999px;
}

.history-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13.5px;
}

.history-table thead th {
    padding: 13px 16px;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #5b6e8c;
    background: #f8fafd;
    border-bottom: 1px solid #e6eaf0;
    white-space: nowrap;
}

.history-table tbody tr {
    border-bottom: 1px solid #f0f3f8;
    transition: background-color 0.18s var(--ease-fluid);
}

.history-table tbody tr:last-child {
    border-bottom: none;
}

.history-table tbody tr:hover {
    background-color: #f6f9ff;
}

.history-table td {
    padding: 13px 16px;
    color: #334155;
    vertical-align: middle;
}

.fw-semibold {
    font-weight: 650;
    color: #1e293b;
}

.text-nowrap {
    white-space: nowrap;
}

.section-badge {
    display: inline-block;
    padding: 3px 9px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    font-weight: 650;
    color: #1e3a8a;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    border-radius: 6px;
    white-space: nowrap;
}

.cell-subjects {
    max-width: 280px;
    color: #475569;
}

.col-actions {
    text-align: right;
    white-space: nowrap;
}

.btn-view-details {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 650;
    color: #1f3c88;
    background: #edf3ff;
    border: 1px solid #d6e4ff;
    border-radius: 8px;
    text-decoration: none !important;
    transition:
        transform 0.18s var(--ease-fluid),
        background-color 0.18s var(--ease-fluid),
        color 0.18s var(--ease-fluid);
}

.btn-view-details:hover {
    background: #1f3c88;
    color: #ffffff !important;
    transform: translateY(-1px);
}

.history-empty {
    padding: 34px 24px;
    text-align: center;
    color: #64748b;
    font-size: 14px;
}

.history-empty p {
    margin: 0;
}

@media (max-width: 900px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .detail-list > div {
        flex-direction: column;
        align-items: flex-start;
        gap: 3px;
    }

    .detail-list dd {
        text-align: left;
    }
}
</style>