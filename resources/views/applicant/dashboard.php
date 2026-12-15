<?php

/**
 * Variables supplied by ApplicantPortalController.
 *
 * @var array $profile
 * @var array $applications
 * @var string $email
 * @var array $statusCounts
 * @var array $documentStats
 * @var array $applicationProgress
 * @var array $pendingRequirements
 * @var array $recentUpdates
 * @var array $nextSteps
 */

$profile = $profile ?? [];
$applications = is_array($applications ?? null) ? $applications : [];

$statusCounts = $statusCounts ?? [];
$documentStats = $documentStats ?? [];
$applicationProgress = $applicationProgress ?? [];
$pendingRequirements = $pendingRequirements ?? [];
$recentUpdates = $recentUpdates ?? [];
$nextSteps = $nextSteps ?? [];

$fullName = trim(
    ($profile['first_name'] ?? '') . ' ' .
    ($profile['middle_name'] ?? '') . ' ' .
    ($profile['last_name'] ?? '')
);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$totalApplications = count($applications);

$totalRequired = (int) ($documentStats['required'] ?? 0);
$totalUploaded = (int) ($documentStats['uploaded'] ?? 0);
$totalMissing  = (int) ($documentStats['missing'] ?? 0);
$totalPending  = (int) ($documentStats['pending'] ?? 0);
$totalApproved = (int) ($documentStats['approved'] ?? 0);
$totalRejected = (int) ($documentStats['rejected'] ?? 0);

$documentCompletion = $totalRequired > 0
    ? min(100, (int) round(($totalApproved / $totalRequired) * 100))
    : 0;

// Determine current step highlight for the Enrollment Process guide
$hasContact = !empty(trim((string) ($profile['contact_number'] ?? '')));
$hasApp     = $totalApplications > 0;
$hasDocs    = ($totalUploaded + $totalApproved) > 0;

$currentStep = 1;
if ($hasContact) $currentStep = 2;
if ($hasApp)     $currentStep = 3;
if ($hasDocs)    $currentStep = 4;

// Use the latest application's status to move past "Submit Application".
// getMyApplications() orders by application_id DESC, so index 0 is the latest.
$latestStatus = (string) ($applications[0]['application_status'] ?? '');

$statusStepMap = [
    'submitted'    => 5, // Submit done, waiting for Registrar evaluation
    'under_review' => 5,
    'rejected'     => 5, // Evaluation finished
    'approved'     => 6, // Waiting for / receiving student access
];

if (isset($statusStepMap[$latestStatus])) {
    $currentStep = $statusStepMap[$latestStatus];
}

// A returned application must be fixed and resubmitted.
if ($latestStatus === 'returned') {
    $currentStep = 4;
}

$enrollmentSteps = [
    1 => ['title' => 'Personal Info', 'desc' => 'Complete your personal and contact details.'],
    2 => ['title' => 'Program Choice', 'desc' => 'Select your preferred department and program.'],
    3 => ['title' => 'Upload Documents', 'desc' => 'Upload the required admission documents.'],
    4 => ['title' => 'Submit Application', 'desc' => 'Submit your application for Registrar evaluation.'],
    5 => ['title' => 'Evaluation', 'desc' => 'Wait for the Registrar application decision.'],
    6 => ['title' => 'Student Access', 'desc' => 'Receive your student number and portal access.'],
];
?>

<style>
.applicant-dashboard,
.applicant-dashboard * {
    box-sizing: border-box;
}

.applicant-dashboard {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding-bottom: 32px;
}

/* PAGE HEADER */
.applicant-dashboard .applicant-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 20px 24px;
    background: linear-gradient(120deg, #ffffff 0%, #f4f7ff 100%);
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1f3c88;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(31, 60, 136, 0.04);
}

.applicant-dashboard .hero-eyebrow {
    display: block;
    color: #3b63c9;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 1.4px;
    margin-bottom: 4px;
}

.applicant-dashboard .applicant-hero h2 {
    margin: 0 0 4px;
    color: #1f3c88;
    font-size: 24px;
    font-weight: 800;
}

.applicant-dashboard .applicant-hero p {
    margin: 0;
    color: #64748b;
    font-size: 13.5px;
}

.applicant-dashboard .hero-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #dce5f5;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
}

.applicant-dashboard .hero-status-pill .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2563eb;
}

/* CARDS */
.applicant-dashboard .dashboard-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 22px 24px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

.applicant-dashboard .card-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #eef2f7;
}

.applicant-dashboard .card-kicker {
    display: block;
    color: #3b63c9;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.2px;
    margin-bottom: 3px;
    text-transform: uppercase;
}

.applicant-dashboard h3 {
    color: #1e293b;
    margin: 0;
    font-size: 17px;
    font-weight: 750;
}

.applicant-dashboard .section-description {
    color: #64748b;
    font-size: 13px;
    margin: 4px 0 0;
}

/* 1. ENROLLMENT PROCESS (TOP PRIORITY STEPPER) */
.applicant-dashboard .process-card {
    border-top: 4px solid #1f3c88;
}

.applicant-dashboard .process-steps-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    gap: 14px;
}

.applicant-dashboard .process-step-box {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    transition: border-color 0.2s ease, background-color 0.2s ease;
}

.applicant-dashboard .process-step-box.is-current {
    background: #f4f7ff;
    border-color: #bfd2f7;
}

.applicant-dashboard .process-step-box.is-done {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.applicant-dashboard .step-number {
    flex: 0 0 28px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e2e8f0;
    color: #334155;
    font-size: 12px;
    font-weight: 800;
}

.applicant-dashboard .process-step-box.is-current .step-number {
    background: #1f3c88;
    color: #ffffff;
}

.applicant-dashboard .process-step-box.is-done .step-number {
    background: #16a34a;
    color: #ffffff;
}

.applicant-dashboard .step-content strong {
    display: block;
    color: #0f172a;
    font-size: 13.5px;
    font-weight: 750;
    margin-bottom: 3px;
}

.applicant-dashboard .step-content p {
    margin: 0;
    color: #64748b;
    font-size: 12px;
    line-height: 1.5;
}

/* 2. BALANCED 2-COLUMN ROW: NEXT STEPS + PERSONAL INFORMATION */
.applicant-dashboard .applicant-two-col {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: 20px;
}

.applicant-dashboard .applicant-two-col > .dashboard-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
}

.applicant-dashboard .card-body-fill {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.applicant-dashboard .card-footer-action {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
}

/* PERSONAL INFO ALIGNED KEY-VALUE ROWS */
.applicant-dashboard .info-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.applicant-dashboard .info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 10px;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 13.5px;
}

.applicant-dashboard .info-row:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.applicant-dashboard .info-row span {
    color: #64748b;
    font-weight: 600;
}

.applicant-dashboard .info-row strong {
    color: #0f172a;
    font-weight: 700;
    text-align: right;
    overflow-wrap: anywhere;
}

.applicant-dashboard .info-row strong.is-muted {
    color: #94a3b8;
    font-weight: 600;
}

/* NEXT STEPS LIST & EMPTY STATE */
.applicant-dashboard .next-step-list {
    display: flex;
    flex-direction: column;
}

.applicant-dashboard .next-step-item {
    padding: 12px 0;
    border-bottom: 1px solid #e2e8f0;
}

.applicant-dashboard .next-step-item:first-child { padding-top: 0; }
.applicant-dashboard .next-step-item:last-child  { padding-bottom: 0; border-bottom: 0; }

.applicant-dashboard .item-title {
    color: #1e293b;
    font-weight: 700;
    font-size: 14px;
}

.applicant-dashboard .item-meta {
    color: #64748b;
    font-size: 12.5px;
    margin-top: 4px;
    line-height: 1.5;
}

.applicant-dashboard .item-link {
    display: inline-block;
    margin-top: 7px;
    color: #1d4ed8;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
}

.applicant-dashboard .item-link:hover {
    text-decoration: underline;
}

.applicant-dashboard .empty-state {
    color: #475569;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
    padding: 18px;
    font-size: 13.5px;
    line-height: 1.55;
}

/* 3. DOCUMENT SUBMISSION STATUS KPI GRID */
.applicant-dashboard .applicant-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.applicant-dashboard .applicant-kpi {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #1f3c88;
    border-radius: 12px;
    padding: 16px 18px;
    min-width: 0;
}

.applicant-dashboard .applicant-kpi.kpi-approved { border-top-color: #16a34a; background: #f0fdf4; }
.applicant-dashboard .applicant-kpi.kpi-pending  { border-top-color: #2563eb; background: #eff6ff; }
.applicant-dashboard .applicant-kpi.kpi-rejected { border-top-color: #dc2626; background: #fef2f2; }
.applicant-dashboard .applicant-kpi.kpi-missing  { border-top-color: #d97706; background: #fffbeb; }

.applicant-dashboard .applicant-kpi .kpi-label {
    color: #475569;
    font-size: 12.5px;
    font-weight: 700;
    margin-bottom: 6px;
}

.applicant-dashboard .applicant-kpi .kpi-value {
    color: #0f172a;
    font-size: 27px;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.applicant-dashboard .kpi-approved .kpi-value { color: #15803d; }
.applicant-dashboard .kpi-pending  .kpi-value { color: #1d4ed8; }
.applicant-dashboard .kpi-rejected .kpi-value { color: #b91c1c; }
.applicant-dashboard .kpi-missing  .kpi-value { color: #b45309; }

.applicant-dashboard .progress-box {
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #eef2f7;
}

.applicant-dashboard .progress-label-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 13px;
    color: #1e293b;
}

.applicant-dashboard .progress-track {
    height: 9px;
    width: 100%;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
}

.applicant-dashboard .progress-fill {
    height: 100%;
    border-radius: 20px;
    background: linear-gradient(90deg, #1f3c88, #3b63c9);
    transition: width 0.35s ease;
}

/* PRIMARY CTA BUTTON */
.applicant-dashboard .primary-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: #1f3c88;
    color: #ffffff;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: background-color 0.2s ease, transform 0.2s ease;
}

.applicant-dashboard .primary-link:hover {
    background: #172f6c;
    transform: translateY(-1px);
}

/* RESPONSIVE */
@media (max-width: 960px) {
    .applicant-dashboard .process-steps-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .applicant-dashboard .applicant-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 720px) {
    .applicant-dashboard .applicant-two-col {
        grid-template-columns: 1fr;
    }

    .applicant-dashboard .process-steps-grid {
        grid-template-columns: 1fr;
    }

    .applicant-dashboard .dashboard-card,
    .applicant-dashboard .applicant-hero {
        padding: 16px;
    }
}
</style>

<section class="container applicant-dashboard">

    <!-- PAGE HEADER -->
    <div class="applicant-hero">
        <div>
            <span class="hero-eyebrow">ADMISSIONS &amp; ENROLLMENT</span>
            <h2>Applicant Portal</h2>
            <p>Welcome, <strong><?= $escape($fullName !== '' ? $fullName : ($email ?? 'Applicant')) ?></strong>!</p>
        </div>

        <div class="hero-status-pill">
            <span class="dot" aria-hidden="true"></span>
            <span>Step <?= $currentStep ?> of 6 &bull; <?= $escape($enrollmentSteps[$currentStep]['title']) ?></span>
        </div>
    </div>

    <!-- 1. ENROLLMENT PROCESS (MOVED TO TOP AS VISUAL STEPPER) -->
    <div class="dashboard-card process-card">
        <div class="card-header-row">
            <div>
                <span class="card-kicker">ADMISSION GUIDE</span>
                <h3>Enrollment Process</h3>
                <p class="section-description">Follow these 6 steps to complete your admission and get student portal access.</p>
            </div>
        </div>

        <div class="process-steps-grid">
            <?php foreach ($enrollmentSteps as $stepNum => $stepInfo): ?>
                <?php
                    $stepClass = '';
                    if ($stepNum < $currentStep) {
                        $stepClass = 'is-done';
                    } elseif ($stepNum === $currentStep) {
                        $stepClass = 'is-current';
                    }
                ?>
                <div class="process-step-box <?= $stepClass ?>">
                    <span class="step-number">
                        <?= $stepNum < $currentStep ? '&#10003;' : $stepNum ?>
                    </span>
                    <div class="step-content">
                        <strong><?= $escape($stepInfo['title']) ?></strong>
                        <p><?= $escape($stepInfo['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2. BALANCED 2-COLUMN ROW: NEXT STEPS & PERSONAL INFORMATION -->
    <div class="applicant-two-col">

        <!-- NEXT STEPS -->
        <div class="dashboard-card">
            <div>
                <div class="card-header-row">
                    <div>
                        <span class="card-kicker">ACTION REQUIRED</span>
                        <h3>Next Steps</h3>
                        <p class="section-description">Recommended actions based on your current application status.</p>
                    </div>
                </div>

                <div class="card-body-fill">
                    <?php if (empty($applications)): ?>
                        <div class="empty-state">
                            Start your admission application to select your preferred department and program and begin the enrollment process.
                        </div>
                    <?php elseif (empty($nextSteps)): ?>
                        <div class="empty-state">
                            No additional action is currently required. Please check your application regularly for Registrar updates.
                        </div>
                    <?php else: ?>
                        <div class="next-step-list">
                            <?php foreach ($nextSteps as $step): ?>
                                <div class="next-step-item">
                                    <div class="item-title"><?= $escape($step['application_number']) ?></div>
                                    <div class="item-meta"><?= $escape($step['message']) ?></div>
                                    <a class="item-link" href="<?= $escape($step['url']) ?>">
                                        <?= $escape($step['action']) ?> &rarr;
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($applications)): ?>
                <div class="card-footer-action">
                    <a href="/applicant-portal/application/create" class="primary-link">
                        Start Application &rarr;
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- PERSONAL INFORMATION -->
        <div class="dashboard-card">
            <div>
                <div class="card-header-row">
                    <div>
                        <span class="card-kicker">APPLICANT PROFILE</span>
                        <h3>Personal Information</h3>
                        <p class="section-description">Make sure your contact details are accurate before submitting.</p>
                    </div>
                </div>

                <div class="info-list">
                    <div class="info-row">
                        <span>Full Name</span>
                        <strong><?= $escape($fullName !== '' ? $fullName : 'Not set') ?></strong>
                    </div>

                    <div class="info-row">
                        <span>Email Address</span>
                        <strong><?= $escape($email ?? 'Not set') ?></strong>
                    </div>

                    <div class="info-row">
                        <span>Contact Number</span>
                        <strong class="<?= $hasContact ? '' : 'is-muted' ?>">
                            <?= $escape($hasContact ? $profile['contact_number'] : 'Not yet provided') ?>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="card-footer-action">
                <a href="/applicant-portal/profile" class="primary-link">
                    Complete / Update Personal Information
                </a>
            </div>
        </div>

    </div>

    <!-- 3. DOCUMENT SUBMISSION STATUS -->
    <div class="dashboard-card">
        <div class="card-header-row">
            <div>
                <span class="card-kicker">REQUIREMENTS TRACKER</span>
                <h3>Document Submission Status</h3>
                <p class="section-description">Summary of your required admission documents and their latest review status.</p>
            </div>
        </div>

        <div class="applicant-kpi-grid">
            <div class="applicant-kpi kpi-approved">
                <div class="kpi-label">Approved</div>
                <div class="kpi-value"><?= $totalApproved ?></div>
            </div>

            <div class="applicant-kpi kpi-pending">
                <div class="kpi-label">Pending Review</div>
                <div class="kpi-value"><?= $totalPending ?></div>
            </div>

            <div class="applicant-kpi kpi-rejected">
                <div class="kpi-label">Rejected</div>
                <div class="kpi-value"><?= $totalRejected ?></div>
            </div>

            <div class="applicant-kpi kpi-missing">
                <div class="kpi-label">Missing</div>
                <div class="kpi-value"><?= $totalMissing ?></div>
            </div>
        </div>

        <div class="progress-box">
            <div class="progress-label-row">
                <strong>Overall Document Approval</strong>
                <strong><?= $documentCompletion ?>%</strong>
            </div>

            <div class="progress-track">
                <div class="progress-fill" style="width: <?= $documentCompletion ?>%;"></div>
            </div>

            <p class="section-description" style="margin-top: 8px;">
                Percentage of required documents that have been approved by the Registrar.
            </p>
        </div>
    </div>

</section>