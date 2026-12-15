<?php
/** @var string $title */
/** @var array $enrollment */
/** @var array $subjects */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$enrollment = $enrollment ?? [];
$subjects   = $subjects ?? [];

$fullName = trim(preg_replace('/\s+/', ' ',
    ($enrollment['first_name'] ?? '') . ' ' .
    ($enrollment['middle_name'] ?? '') . ' ' .
    ($enrollment['last_name'] ?? '')
));

$status       = trim((string) ($enrollment['enrollment_status'] ?? 'pending'));
$statusLower  = strtolower($status);
$enrollmentId = (int) ($enrollment['enrollment_id'] ?? 0);
$csrfToken    = \Csrf::token();

$badgeClass = match ($statusLower) {
    'approved', 'enrolled', 'active' => 'status-active',
    'pending'                        => 'status-pending',
    default                          => 'status-dropped',
};

$dateFormatted = !empty($enrollment['enrollment_date'])
    ? date('F j, Y', strtotime((string) $enrollment['enrollment_date']))
    : 'N/A';

$totalUnits = 0.0;
foreach ($subjects as $sub) {
    $totalUnits += (float) ($sub['units'] ?? 0);
}
?>

<section class="ais-page">

    <!-- Top Breadcrumb & Header -->
    <div class="page-header">
        <div>
            <a href="/AIS/enrollments" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Enrollments</span>
            </a>
            <span class="page-eyebrow">ENROLLMENT RECORD</span>
            <h1>Enrollment Details<?= $enrollmentId > 0 ? ' #' . $enrollmentId : '' ?></h1>
            <p>Review student assignment, approval status, and enrolled subject load.</p>
        </div>

        <span class="status-badge <?= $badgeClass ?>" style="font-size: 13px; padding: 6px 14px;">
            <span class="status-dot"></span>
            <?= $e(ucfirst($status)) ?>
        </span>
    </div>

    <!-- Approval / Processing Action Banner -->
    <div class="enrollment-action-bar <?= $statusLower === 'pending' ? 'is-pending' : 'is-processed' ?>">
        <?php if ($statusLower === 'pending'): ?>
            <div class="action-bar-info">
                <span class="action-bar-title">Pending Enrollment Review</span>
                <span class="action-bar-sub">Choose an action below to edit, approve, reject, or cancel this enrollment request.</span>
            </div>

            <div class="action-bar-buttons">
                <a href="/AIS/enrollments/edit?id=<?= $enrollmentId ?>" class="btn-secondary">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    <span>Edit Enrollment</span>
                </a>

                <!-- Approve Enrollment -->
                <form
                    action="/AIS/enrollments/update-status"
                    method="POST"
                    class="inline-form"
                    onsubmit="return confirm('Are you sure you want to approve this enrollment?');"
                >
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="enrollment_id" value="<?= $enrollmentId ?>">
                    <input type="hidden" name="enrollment_status" value="approved">
                    <button type="submit" class="btn-approve">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 6L9 17l-5-5"/>
                        </svg>
                        <span>Approve</span>
                    </button>
                </form>

                <!-- Reject Enrollment -->
                <form
                    action="/AIS/enrollments/update-status"
                    method="POST"
                    class="inline-form"
                    onsubmit="return confirm('Are you sure you want to reject this enrollment?');"
                >
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="enrollment_id" value="<?= $enrollmentId ?>">
                    <input type="hidden" name="enrollment_status" value="rejected">
                    <button type="submit" class="btn-reject">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                        <span>Reject</span>
                    </button>
                </form>

                <!-- Cancel Enrollment -->
                <form
                    action="/AIS/enrollments/update-status"
                    method="POST"
                    class="inline-form"
                    onsubmit="return confirm('Are you sure you want to cancel this enrollment?');"
                >
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="enrollment_id" value="<?= $enrollmentId ?>">
                    <input type="hidden" name="enrollment_status" value="cancelled">
                    <button type="submit" class="btn-cancel-warn">
                        <span>Cancel Enrollment</span>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="action-bar-info">
                <span class="action-bar-title">This enrollment has already been processed.</span>
                <span class="action-bar-sub">Current status: <strong><?= $e(ucfirst($status)) ?></strong></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Two-Column Student & Enrollment Information -->
    <div class="detail-grid-2">

        <!-- Student Information -->
        <div class="detail-card">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Student Information</h2>
                    <p>Enrollee profile and contact details.</p>
                </div>
            </div>

            <dl class="detail-list">
                <div>
                    <dt>Student Number</dt>
                    <dd><span class="code-badge"><?= $e($enrollment['student_number'] ?? 'N/A') ?></span></dd>
                </div>
                <div>
                    <dt>Student Name</dt>
                    <dd><?= $e($fullName !== '' ? $fullName : 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>
                        <?php if (!empty($enrollment['email'])): ?>
                            <a href="mailto:<?= $e($enrollment['email']) ?>" style="color: #1f3c88; text-decoration: none;">
                                <?= $e($enrollment['email']) ?>
                            </a>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Enrollment Information -->
        <div class="detail-card">
            <div class="section-heading">
                <span class="section-step">02</span>
                <div>
                    <h2>Enrollment Information</h2>
                    <p>Assigned section, term, and filing date.</p>
                </div>
            </div>

            <dl class="detail-list">
                <div>
                    <dt>Enrollment ID</dt>
                    <dd style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #1e3a8a;">
                        #<?= $enrollmentId ?>
                    </dd>
                </div>
                <div>
                    <dt>Section</dt>
                    <dd><span class="tag-badge"><?= $e($enrollment['section_code'] ?? 'N/A') ?></span></dd>
                </div>
                <div>
                    <dt>Semester</dt>
                    <dd><?= $e($enrollment['semester_name'] ?? 'N/A') ?></dd>
                </div>
                <div>
                    <dt>Enrollment Date</dt>
                    <dd><?= $e($dateFormatted) ?></dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd>
                        <span class="status-badge <?= $badgeClass ?>">
                            <span class="status-dot"></span>
                            <?= $e(ucfirst($status)) ?>
                        </span>
                    </dd>
                </div>
            </dl>
        </div>

    </div>

    <!-- Enrolled Subjects Card -->
    <div class="ais-table-card">
        <div class="ais-toolbar">
            <div class="section-heading" style="margin-bottom: 0;">
                <span class="section-step">03</span>
                <div>
                    <h2>Enrolled Subjects</h2>
                    <p>Official subject load registered under this enrollment.</p>
                </div>
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <span class="load-pill"><strong><?= count($subjects) ?></strong> Subject(s)</span>
                <span class="load-pill load-pill-blue"><strong><?= number_format($totalUnits, 1) ?></strong> Total Units</span>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th style="width: 64px;">No.</th>
                        <th style="width: 170px;">Subject Code</th>
                        <th>Subject Name</th>
                        <th style="width: 120px; text-align: right;">Units</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($subjects)): ?>
                        <?php $number = 1; ?>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td style="font-weight: 700; color: #64748b;"><?= $number++ ?></td>
                                <td><span class="code-badge"><?= $e($subject['subject_code'] ?? '') ?></span></td>
                                <td style="font-weight: 600; color: #1e293b;"><?= $e($subject['subject_name'] ?? '') ?></td>
                                <td style="text-align: right; font-weight: 650; color: #334155;">
                                    <?= $e(number_format((float) ($subject['units'] ?? 0), 1)) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-cell">No subjects found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>

                <?php if (!empty($subjects)): ?>
                    <tfoot>
                        <tr class="total-units-row">
                            <th colspan="3">Total Units</th>
                            <th style="text-align: right;"><?= number_format($totalUnits, 1) ?></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

</section>

<style>
.enrollment-action-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 16px 22px;
    margin-bottom: 20px;
    border-radius: 14px;
    border: 1px solid #e6eaf0;
}

.enrollment-action-bar.is-pending {
    background: #fffbeb;
    border-color: #fde68a;
}

.enrollment-action-bar.is-processed {
    background: #f8fafd;
    border-color: #e2e8f0;
}

.action-bar-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.action-bar-title {
    font-size: 14.5px;
    font-weight: 750;
    color: #1e293b;
}

.action-bar-sub {
    font-size: 13px;
    color: #64748b;
}

.action-bar-buttons {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.btn-approve,
.btn-reject,
.btn-cancel-warn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 650;
    font-family: inherit;
    border-radius: 10px;
    cursor: pointer;
    border: 1px solid transparent;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.2s ease, box-shadow 0.2s ease;
}

.btn-approve {
    background: #16a34a;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(22, 163, 74, 0.22);
}

.btn-approve:hover {
    background: #15803d;
    transform: translateY(-1px);
}

.btn-reject {
    background: #dc2626;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(220, 38, 38, 0.2);
}

.btn-reject:hover {
    background: #b91c1c;
    transform: translateY(-1px);
}

.btn-cancel-warn {
    background: #ffffff;
    color: #92400e;
    border-color: #fcd34d;
}

.btn-cancel-warn:hover {
    background: #fef3c7;
    transform: translateY(-1px);
}

.load-pill {
    padding: 6px 12px;
    font-size: 12.5px;
    color: #334155;
    background: #f1f5f9;
    border-radius: 999px;
}

.load-pill-blue {
    color: #1f3c88;
    background: #edf3ff;
}

.total-units-row th {
    padding: 14px 16px;
    font-size: 13.5px;
    font-weight: 750;
    color: #1f3c88;
    background: #f3f7ff;
    border-top: 2px solid #dbe6fa;
}
</style>