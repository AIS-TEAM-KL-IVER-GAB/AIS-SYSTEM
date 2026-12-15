<?php

$application = $application ?? [];
$documents = $documents ?? [];
$history = $history ?? [];
$csrfToken = $csrfToken ?? '';
$successMessage = $successMessage ?? null;
$errorMessage = $errorMessage ?? null;

$documentLabels = [
    'birth_certificate' => 'Birth Certificate',
    'form_138' => 'Form 138',
    'good_moral' => 'Good Moral Certificate',
    'transfer_credentials' => 'Transfer Credentials',
    'id_picture' => 'ID Picture',
];

$requiredTypes = [
    'birth_certificate',
    'form_138',
    'good_moral',
    'id_picture',
];

if (($application['applicant_type'] ?? '') === 'transferee') {
    $requiredTypes[] = 'transfer_credentials';
}

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatName = static function (array $data): string {
    $parts = [
        $data['first_name'] ?? '',
        $data['middle_name'] ?? '',
        $data['last_name'] ?? '',
    ];

    return trim(implode(' ', array_filter(
        $parts,
        static fn ($part) => trim((string) $part) !== ''
    )));
};

/*
|--------------------------------------------------------------------------
| Latest Document Per Type
|--------------------------------------------------------------------------
*/

$latestByType = [];

foreach ($documents as $document) {
    $documentType = (string) ($document['document_type'] ?? '');

    if ($documentType !== '') {
        $latestByType[$documentType] = $document;
    }
}

$applicantName = $formatName($application);

$isTransferee = ($application['applicant_type'] ?? '') === 'transferee';
$applicantType = $isTransferee ? 'Transferee' : 'First-Year';

$rawApplicationStatus = (string) ($application['application_status'] ?? '');
$applicationStatus = ucwords(str_replace('_', ' ', $rawApplicationStatus));
$appStatusSlug = str_replace('_', '-', strtolower($rawApplicationStatus));

$applicationId = (int) ($application['application_id'] ?? 0);

$approvedCount = 0;
$pendingCount = 0;
$rejectedCount = 0;
$missingCount = 0;

foreach ($requiredTypes as $type) {
    $document = $latestByType[$type] ?? null;

    if (!$document) {
        $missingCount++;
        continue;
    }

    $documentStatus = (string) ($document['document_status'] ?? '');

    if ($documentStatus === 'approved') {
        $approvedCount++;
    } elseif ($documentStatus === 'pending') {
        $pendingCount++;
    } elseif ($documentStatus === 'rejected') {
        $rejectedCount++;
    }
}

$totalRequired = count($requiredTypes);

/*
|--------------------------------------------------------------------------
| Application Actions
|--------------------------------------------------------------------------
*/

$canReturnForCorrection = in_array(
    $rawApplicationStatus,
    ['submitted', 'under_review'],
    true
) && $rejectedCount > 0;

$canApproveApplication = in_array(
    $rawApplicationStatus,
    ['submitted', 'under_review'],
    true
)
    && $approvedCount === $totalRequired
    && $pendingCount === 0
    && $rejectedCount === 0
    && $missingCount === 0;

$isApplicationApproved = $rawApplicationStatus === 'approved';

?>

<style>
.doc-show-page,
.doc-show-page * {
    box-sizing: border-box;
}

.doc-show-page {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 8px 0 40px;
}

/* PAGE HEADER */
.doc-show-page .show-hero {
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

.doc-show-page .hero-eyebrow {
    display: block;
    color: #3b63c9;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 1.4px;
    margin-bottom: 4px;
    text-transform: uppercase;
}

.doc-show-page .show-hero h2 {
    margin: 0 0 4px;
    color: #1f3c88;
    font-size: 23px;
    font-weight: 800;
}

.doc-show-page .show-hero p {
    margin: 0;
    color: #64748b;
    font-size: 13.5px;
}

.doc-show-page .btn-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
}

.doc-show-page .btn-back:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}

/* FLASH ALERTS */
.doc-show-page .flash-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 18px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 600;
}

.doc-show-page .flash-banner.is-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #15803d;
}

.doc-show-page .flash-banner.is-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.doc-show-page .flash-close {
    border: 0;
    background: transparent;
    color: inherit;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    opacity: 0.75;
}

.doc-show-page .flash-close:hover {
    opacity: 1;
}

/* SECTION CARDS */
.doc-show-page .section-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

.doc-show-page .section-card.border-primary-accent {
    border-top: 4px solid #1f3c88;
}

.doc-show-page .section-card.border-success-accent {
    border-top: 4px solid #16a34a;
}

.doc-show-page .section-card.border-danger-accent {
    border-top: 4px solid #dc2626;
}

.doc-show-page .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 16px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.doc-show-page .card-head h5 {
    margin: 0;
    color: #0f172a;
    font-size: 16px;
    font-weight: 800;
}

.doc-show-page .card-head.is-danger h5 {
    color: #b91c1c;
}

.doc-show-page .card-head small {
    display: block;
    margin-top: 2px;
    color: #64748b;
    font-size: 12.5px;
}

.doc-show-page .card-body-pad {
    padding: 20px 22px;
}

/* APPLICANT INFO GRID */
.doc-show-page .info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.doc-show-page .info-item {
    padding: 12px 14px;
    background: #f8fafc;
    border: 1px solid #eef2f7;
    border-radius: 10px;
}

.doc-show-page .info-item.span-2 {
    grid-column: span 2;
}

.doc-show-page .info-label {
    display: block;
    color: #64748b;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
}

.doc-show-page .info-value {
    color: #0f172a;
    font-size: 14px;
    font-weight: 750;
    overflow-wrap: anywhere;
}

.doc-show-page .mono-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
    color: #1f3c88;
}

/* 5-COLUMN KPI SUMMARY */
.doc-show-page .kpi-grid-5 {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.doc-show-page .kpi-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #1f3c88;
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
}

.doc-show-page .kpi-box.is-approved { border-top-color: #16a34a; background: #f0fdf4; }
.doc-show-page .kpi-box.is-pending  { border-top-color: #2563eb; background: #eff6ff; }
.doc-show-page .kpi-box.is-rejected { border-top-color: #dc2626; background: #fef2f2; }
.doc-show-page .kpi-box.is-missing  { border-top-color: #d97706; background: #fffbeb; }

.doc-show-page .kpi-box .kpi-label {
    display: block;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 6px;
}

.doc-show-page .kpi-box .kpi-num {
    color: #0f172a;
    font-size: 26px;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.doc-show-page .kpi-box.is-approved .kpi-num { color: #15803d; }
.doc-show-page .kpi-box.is-pending  .kpi-num { color: #1d4ed8; }
.doc-show-page .kpi-box.is-rejected .kpi-num { color: #b91c1c; }
.doc-show-page .kpi-box.is-missing  .kpi-num { color: #b45309; }

/* PILLS / BADGES */
.doc-show-page .pill {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 750;
    white-space: nowrap;
}

.doc-show-page .pill-approved { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.doc-show-page .pill-pending  { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.doc-show-page .pill-rejected { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
.doc-show-page .pill-missing  { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

.doc-show-page .pill-type-freshman   { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
.doc-show-page .pill-type-transferee { background: #f5f3ff; color: #6d28d9; border: 1px solid #ede9fe; }

/* DOCUMENT REVIEW ITEM CARDS */
.doc-show-page .doc-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.doc-show-page .doc-item-card {
    display: grid;
    grid-template-columns: 230px 1fr 1.25fr;
    align-items: start;
    gap: 18px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.doc-show-page .doc-item-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}

.doc-show-page .doc-title {
    display: block;
    color: #0f172a;
    font-size: 14.5px;
    font-weight: 800;
    margin-bottom: 8px;
}

.doc-show-page .doc-filename {
    color: #1e293b;
    font-size: 13.5px;
    font-weight: 700;
    overflow-wrap: anywhere;
    margin-bottom: 4px;
}

.doc-show-page .doc-meta {
    color: #64748b;
    font-size: 12px;
    line-height: 1.5;
}

.doc-show-page .review-box {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px dashed #e2e8f0;
}

.doc-show-page .form-label-sm {
    display: block;
    margin-bottom: 6px;
    color: #1e293b;
    font-size: 12.5px;
    font-weight: 700;
}

.doc-show-page .textarea-field {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    color: #0f172a;
    resize: vertical;
    margin-bottom: 10px;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.doc-show-page .textarea-field:focus {
    outline: none;
    border-color: #1f3c88;
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.doc-show-page .btn-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.doc-show-page .btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 700;
    font-family: inherit;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.2s ease;
}

.doc-show-page .btn-preview {
    background: #eff6ff;
    color: #1d4ed8;
    border-color: #bfdbfe;
}

.doc-show-page .btn-preview:hover {
    background: #dbeafe;
}

.doc-show-page .btn-approve {
    background: #16a34a;
    color: #ffffff;
}

.doc-show-page .btn-approve:hover {
    background: #15803d;
}

.doc-show-page .btn-reject {
    background: #dc2626;
    color: #ffffff;
}

.doc-show-page .btn-reject:hover {
    background: #b91c1c;
}

.doc-show-page .btn-primary-lg {
    padding: 11px 18px;
    background: #1f3c88;
    color: #ffffff;
    font-size: 13.5px;
}

.doc-show-page .btn-primary-lg:hover {
    background: #172e6b;
}

.doc-show-page .status-note {
    margin-top: 10px;
    font-size: 12.5px;
    font-weight: 600;
    line-height: 1.5;
}

.doc-show-page .status-note.is-success { color: #15803d; }
.doc-show-page .status-note.is-danger  { color: #b91c1c; }

/* CALLOUT BANNERS */
.doc-show-page .callout {
    padding: 16px 18px;
    border-radius: 10px;
    font-size: 13.5px;
    line-height: 1.6;
    margin-bottom: 14px;
}

.doc-show-page .callout:last-child {
    margin-bottom: 0;
}

.doc-show-page .callout.is-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.doc-show-page .callout.is-warning {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
}

.doc-show-page .callout.is-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e3a8a;
}

.doc-show-page .callout h6 {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 800;
}

.doc-show-page .callout ul,
.doc-show-page .action-checklist {
    margin: 8px 0 0;
    padding-left: 20px;
    color: #334155;
    font-size: 13.5px;
    line-height: 1.65;
}

/* HISTORY TABLE */
.doc-show-page .table-responsive {
    width: 100%;
    overflow-x: auto;
}

.doc-show-page .history-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 820px;
}

.doc-show-page .history-table th {
    padding: 11px 14px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    color: #475569;
    font-size: 11.5px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    text-align: left;
    white-space: nowrap;
}

.doc-show-page .history-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    font-size: 13px;
    vertical-align: middle;
}

.doc-show-page .history-table tbody tr:last-child td {
    border-bottom: 0;
}

.doc-show-page .history-table tbody tr:hover {
    background: #f8faff;
}

/* RESPONSIVE */
@media (max-width: 960px) {
    .doc-show-page .info-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doc-show-page .info-item.span-2 {
        grid-column: span 1;
    }

    .doc-show-page .kpi-grid-5 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .doc-show-page .doc-item-card {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 640px) {
    .doc-show-page .info-grid,
    .doc-show-page .kpi-grid-5 {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="container doc-show-page">

    <!-- Header -->
    <div class="show-hero">
        <div>
            <span class="hero-eyebrow">REGISTRAR &amp; ADMISSIONS</span>
            <h2>Applicant Documents</h2>
            <p>Review the applicant's submitted requirements and document history.</p>
        </div>

        <a href="/applicant-document-reviews" class="btn-back">
            &larr; Back to Applicant List
        </a>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($successMessage)): ?>
        <div class="flash-banner is-success" role="alert">
            <span><?= $escape($successMessage) ?></span>
            <button type="button" class="flash-close" onclick="this.parentElement.remove();" aria-label="Close">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="flash-banner is-error" role="alert">
            <span><?= $escape($errorMessage) ?></span>
            <button type="button" class="flash-close" onclick="this.parentElement.remove();" aria-label="Close">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Applicant Information -->
    <div class="section-card">
        <div class="card-head">
            <div>
                <h5>Applicant Information</h5>
                <small>Personal and program details for this admission application.</small>
            </div>

            <span class="pill <?= $isApplicationApproved ? 'pill-approved' : 'pill-pending' ?>">
                <?= $escape($applicationStatus) ?>
            </span>
        </div>

        <div class="card-body-pad">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Applicant Name</span>
                    <div class="info-value"><?= $escape($applicantName) ?></div>
                </div>

                <div class="info-item">
                    <span class="info-label">Application Number</span>
                    <div class="info-value mono-code">
                        <?= $escape($application['application_number'] ?? '—') ?>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Applicant Type</span>
                    <div class="info-value">
                        <span class="pill <?= $isTransferee ? 'pill-type-transferee' : 'pill-type-freshman' ?>">
                            <?= $escape($applicantType) ?>
                        </span>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Email Address</span>
                    <div class="info-value">
                        <?= $escape($application['applicant_email'] ?? '—') ?>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Contact Number</span>
                    <div class="info-value">
                        <?= $escape($application['contact_number'] ?? 'Not provided') ?>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Date Submitted</span>
                    <div class="info-value">
                        <?php if (!empty($application['submitted_at'])): ?>
                            <?php $submittedTimestamp = strtotime((string) $application['submitted_at']); ?>
                            <?= $submittedTimestamp !== false
                                ? $escape(date('M d, Y h:i A', $submittedTimestamp))
                                : 'Not available' ?>
                        <?php else: ?>
                            Not available
                        <?php endif; ?>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Department</span>
                    <div class="info-value">
                        <?= $escape($application['department_name'] ?? 'Not assigned') ?>
                    </div>
                </div>

                <div class="info-item span-2">
                    <span class="info-label">Program</span>
                    <div class="info-value">
                        <?= $escape($application['program_name'] ?? 'Not assigned') ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Document Summary -->
    <div class="kpi-grid-5">
        <div class="kpi-box">
            <span class="kpi-label">Required Documents</span>
            <div class="kpi-num"><?= $totalRequired ?></div>
        </div>

        <div class="kpi-box is-approved">
            <span class="kpi-label">Approved</span>
            <div class="kpi-num"><?= $approvedCount ?></div>
        </div>

        <div class="kpi-box is-pending">
            <span class="kpi-label">Pending</span>
            <div class="kpi-num"><?= $pendingCount ?></div>
        </div>

        <div class="kpi-box is-rejected">
            <span class="kpi-label">Rejected</span>
            <div class="kpi-num"><?= $rejectedCount ?></div>
        </div>

        <div class="kpi-box is-missing">
            <span class="kpi-label">Missing</span>
            <div class="kpi-num"><?= $missingCount ?></div>
        </div>
    </div>

    <!-- Required Documents -->
    <div class="section-card">
        <div class="card-head">
            <div>
                <h5>Required Documents</h5>
                <small>Only the latest uploaded version of each requirement can be reviewed.</small>
            </div>
        </div>

        <div class="card-body-pad">
            <div class="doc-list">
                <?php foreach ($requiredTypes as $type): ?>
                    <?php
                    $document = $latestByType[$type] ?? null;
                    $label = $documentLabels[$type] ?? 'Applicant Document';
                    $status = (string) ($document['document_status'] ?? 'missing');

                    $statusLabels = [
                        'approved' => 'Approved',
                        'pending'  => 'Pending Review',
                        'rejected' => 'Rejected',
                        'missing'  => 'Not Uploaded',
                    ];

                    $statusPillClasses = [
                        'approved' => 'pill-approved',
                        'pending'  => 'pill-pending',
                        'rejected' => 'pill-rejected',
                        'missing'  => 'pill-missing',
                    ];

                    $statusLabel = $statusLabels[$status] ?? 'Unknown Status';
                    $statusPillClass = $statusPillClasses[$status] ?? 'pill-missing';

                    $documentId = (int) ($document['document_id'] ?? 0);
                    $previewUrl = '/applicant-document-reviews/preview?id=' . $documentId;

                    $uploadedAt = $document['uploaded_at'] ?? null;
                    $uploadedTimestamp = $uploadedAt ? strtotime((string) $uploadedAt) : false;

                    $formattedDate = $uploadedTimestamp !== false
                        ? date('M d, Y h:i A', $uploadedTimestamp)
                        : 'Not available';

                    $fileSize = (int) ($document['file_size'] ?? 0);
                    $fileSizeLabel = $fileSize > 0
                        ? number_format($fileSize / 1024, 2) . ' KB'
                        : 'Unknown';
                    ?>

                    <div class="doc-item-card">
                        <!-- Column 1: Document Title & Status -->
                        <div>
                            <span class="doc-title"><?= $escape($label) ?></span>
                            <span class="pill <?= $escape($statusPillClass) ?>">
                                <?= $escape($statusLabel) ?>
                            </span>
                        </div>

                        <!-- Column 2: File Details -->
                        <div>
                            <?php if ($document): ?>
                                <div class="doc-filename">
                                    <?= $escape($document['original_filename'] ?? '') ?>
                                </div>
                                <div class="doc-meta">
                                    Uploaded: <?= $escape($formattedDate) ?><br>
                                    File size: <?= $escape($fileSizeLabel) ?>
                                </div>
                            <?php else: ?>
                                <div class="doc-meta">No uploaded document found.</div>
                            <?php endif; ?>
                        </div>

                        <!-- Column 3: Preview & Review Form -->
                        <div>
                            <?php if ($document): ?>
                                <div class="btn-row">
                                    <a
                                        href="<?= $escape($previewUrl) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn-action btn-preview"
                                    >
                                        Preview Document &nearr;
                                    </a>
                                </div>

                                <?php if ($status === 'pending'): ?>
                                    <form
                                        method="POST"
                                        action="/applicant-document-reviews/review"
                                        class="review-box"
                                        onsubmit="return validateDocumentReview(this, event);"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="document_id"
                                            value="<?= $documentId ?>"
                                        >

                                        <label class="form-label-sm">Review Remarks</label>

                                        <textarea
                                            name="remarks"
                                            class="textarea-field"
                                            rows="2"
                                            maxlength="2000"
                                            placeholder="Enter remarks (required when rejecting)..."
                                        ></textarea>

                                        <div class="btn-row">
                                            <button
                                                type="submit"
                                                name="review_status"
                                                value="approved"
                                                class="btn-action btn-approve"
                                            >
                                                &#10003; Approve
                                            </button>

                                            <button
                                                type="submit"
                                                name="review_status"
                                                value="rejected"
                                                class="btn-action btn-reject"
                                            >
                                                &times; Reject
                                            </button>
                                        </div>
                                    </form>

                                <?php elseif ($status === 'approved'): ?>
                                    <div class="status-note is-success">
                                        &#10003; This document has already been approved.
                                    </div>

                                <?php elseif ($status === 'rejected'): ?>
                                    <div class="status-note is-danger">
                                        This document was rejected. The applicant may upload a replacement after the application is returned for correction.
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <div class="doc-meta">No document available for preview or review.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Final Application Approval -->
    <div class="section-card <?= $isApplicationApproved ? 'border-success-accent' : 'border-primary-accent' ?>">
        <div class="card-head">
            <div>
                <h5>Final Application Approval</h5>
                <small>Convert approved applicant into an official Student account.</small>
            </div>
        </div>

        <div class="card-body-pad">
            <?php if ($isApplicationApproved): ?>
                <div class="callout is-success">
                    <h6>&#10003; Application Approved</h6>
                    <p style="margin: 0 0 8px;">
                        This application has already received final approval. The student record has been created and the applicant account converted to a Student account.
                    </p>
                    <p style="margin: 0;">
                        The institutional email address generated by AIS uses the <strong>@ais.edu.ph</strong> domain. The actual mailbox is not yet activated or provisioned.
                    </p>
                </div>

            <?php elseif ($canApproveApplication): ?>
                <div class="callout is-success">
                    <strong>All requirements are approved.</strong> The application is eligible for final Registrar approval.
                </div>

                <p style="margin: 0 0 6px; font-weight: 750; color: #0f172a; font-size: 13.5px;">
                    Actions performed after final approval:
                </p>
                <ul class="action-checklist" style="margin-bottom: 16px;">
                    <li>Create a Student record linked to the applicant's existing user account.</li>
                    <li>Generate a unique Student Number in the format <code>YYYY-XXXXXX</code>.</li>
                    <li>Generate an institutional email address using <strong>@ais.edu.ph</strong>.</li>
                    <li>Change the account role from Applicant to Student.</li>
                    <li>Change the application status to Approved.</li>
                </ul>

                <div class="callout is-warning">
                    <strong>Important:</strong> The applicant's personal Gmail and password will remain the login credentials. The generated <strong>@ais.edu.ph</strong> address will be saved in the Student record, but it will not be an active mailbox until an actual email provider and domain service are configured.
                </div>

                <form
                    method="POST"
                    action="/applicant-document-reviews/approve-application"
                    onsubmit="return confirmFinalApplicationApproval(this);"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="application_id"
                        value="<?= $applicationId ?>"
                    >

                    <button type="submit" class="btn-action btn-primary-lg">
                        &#10003; Approve Application and Create Student Account
                    </button>
                </form>

            <?php else: ?>
                <div class="callout is-warning">
                    <strong>Final approval is not yet available.</strong>
                    <p style="margin: 4px 0 6px;">
                        The Registrar must ensure that all required documents are uploaded and approved before approving this application.
                    </p>
                    <ul>
                        <li>Approved: <strong><?= $approvedCount ?> / <?= $totalRequired ?></strong></li>
                        <li>Pending: <strong><?= $pendingCount ?></strong></li>
                        <li>Rejected: <strong><?= $rejectedCount ?></strong></li>
                        <li>Missing: <strong><?= $missingCount ?></strong></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Return for Correction -->
    <?php if ($canReturnForCorrection): ?>
        <div class="section-card border-danger-accent">
            <div class="card-head is-danger">
                <div>
                    <h5>Return Application for Correction</h5>
                    <small>Send rejected requirements back to the applicant for re-upload.</small>
                </div>
            </div>

            <div class="card-body-pad">
                <p style="margin: 0 0 12px; color: #334155; font-size: 13.5px;">
                    One or more required documents have been rejected. You may return this application to the applicant so they can upload replacement documents.
                </p>

                <div class="callout is-warning">
                    <strong>Important:</strong> Returning the application changes its status to <strong>Returned</strong>. The applicant can then replace rejected or pending documents and submit the application again.
                </div>

                <form
                    method="POST"
                    action="/applicant-document-reviews/return"
                    onsubmit="return confirmReturnApplication(this);"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="application_id"
                        value="<?= $applicationId ?>"
                    >

                    <div style="margin-bottom: 14px;">
                        <label class="form-label-sm">
                            Correction Instructions <span style="color: #dc2626;">*</span>
                        </label>

                        <textarea
                            name="remarks"
                            class="textarea-field"
                            rows="4"
                            maxlength="2000"
                            required
                            placeholder="Explain which documents need correction and what the applicant must do."
                        ></textarea>

                        <small style="color: #64748b; font-size: 12px;">Maximum of 2,000 characters.</small>
                    </div>

                    <button type="submit" class="btn-action btn-reject">
                        &larr; Return for Correction
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Complete Upload and Review History -->
    <div class="section-card">
        <div class="card-head">
            <div>
                <h5>Document Upload and Review History</h5>
                <small>Previous uploads are retained for auditing and reference.</small>
            </div>
        </div>

        <div class="card-body-pad">
            <?php if (empty($history)): ?>
                <div class="callout is-info">
                    No document upload history is available.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Document Type</th>
                                <th>Filename</th>
                                <th>Upload Date</th>
                                <th>Document Status</th>
                                <th>Reviewer</th>
                                <th>Review Status</th>
                                <th>Remarks</th>
                                <th>Review Date</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($history as $item): ?>
                                <?php
                                $historyType = (string) ($item['document_type'] ?? '');
                                $historyLabel = $documentLabels[$historyType] ?? 'Applicant Document';
                                $historyStatus = (string) ($item['document_status'] ?? '');
                                $reviewStatus = (string) ($item['review_status'] ?? '');

                                $historyUploadedAt = !empty($item['uploaded_at'])
                                    ? strtotime((string) $item['uploaded_at'])
                                    : false;

                                $historyReviewedAt = !empty($item['reviewed_at'])
                                    ? strtotime((string) $item['reviewed_at'])
                                    : false;
                                ?>
                                <tr>
                                    <td><strong><?= $escape($historyLabel) ?></strong></td>
                                    <td><?= $escape($item['original_filename'] ?? '') ?></td>
                                    <td style="white-space: nowrap;">
                                        <?= $historyUploadedAt !== false
                                            ? $escape(date('M d, Y h:i A', $historyUploadedAt))
                                            : 'Not available' ?>
                                    </td>
                                    <td>
                                        <span class="pill pill-<?= $escape(strtolower($historyStatus ?: 'missing')) ?>">
                                            <?= $escape($historyStatus !== '' ? ucfirst($historyStatus) : 'Unknown') ?>
                                        </span>
                                    </td>
                                    <td><?= $escape($item['reviewer_username'] ?? '—') ?></td>
                                    <td><?= $reviewStatus !== '' ? $escape(ucfirst($reviewStatus)) : '—' ?></td>
                                    <td><?= $escape($item['remarks'] ?? '—') ?></td>
                                    <td style="white-space: nowrap;">
                                        <?= $historyReviewedAt !== false
                                            ? $escape(date('M d, Y h:i A', $historyReviewedAt))
                                            : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</section>

<script>
function validateDocumentReview(form, event) {
    const submitter = event ? event.submitter : null;

    if (!submitter || !submitter.value) {
        return confirm('Submit this document review?');
    }

    const status = submitter.value;
    const remarks = form.querySelector('textarea[name="remarks"]');

    if (status === 'rejected' && (!remarks || !remarks.value.trim())) {
        alert('Remarks are required when rejecting a document.');
        if (remarks) {
            remarks.focus();
        }
        return false;
    }

    if (status === 'approved') {
        return confirm('Are you sure you want to approve this document?');
    }

    if (status === 'rejected') {
        return confirm('Are you sure you want to reject this document?');
    }

    return false;
}

function confirmReturnApplication(form) {
    const remarks = form.querySelector('textarea[name="remarks"]');

    if (!remarks || !remarks.value.trim()) {
        alert('Please provide correction instructions for the applicant.');
        if (remarks) {
            remarks.focus();
        }
        return false;
    }

    return confirm(
        'Are you sure you want to return this application to the applicant for correction?'
    );
}

function confirmFinalApplicationApproval(form) {
    return confirm(
        'FINAL APPLICATION APPROVAL\n\n'
        + 'This action will:\n'
        + '- Create a Student record\n'
        + '- Generate a Student Number\n'
        + '- Generate an @ais.edu.ph institutional email address\n'
        + '- Change the account role from Applicant to Student\n'
        + '- Mark the application as Approved\n\n'
        + 'The applicant will use the existing personal Gmail and password to log in.\n\n'
        + 'Are you sure you want to continue?'
    );
}
</script>