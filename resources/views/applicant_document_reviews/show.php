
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

$latestByType = [];

foreach ($documents as $document) {
    $latestByType[$document['document_type']] = $document;
}

$applicantName = $formatName($application);

$applicantType = ($application['applicant_type'] ?? '') === 'transferee'
    ? 'Transferee'
    : 'First-Year';

$rawApplicationStatus = (string) (
    $application['application_status'] ?? ''
);

$applicationStatus = ucwords(str_replace(
    '_',
    ' ',
    $rawApplicationStatus
));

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

    if ($document['document_status'] === 'approved') {
        $approvedCount++;
    } elseif ($document['document_status'] === 'pending') {
        $pendingCount++;
    } elseif ($document['document_status'] === 'rejected') {
        $rejectedCount++;
    }
}

$totalRequired = count($requiredTypes);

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

<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h2 class="mb-1">Applicant Documents</h2>

            <p class="text-muted mb-0">
                Review the applicant's submitted requirements and document history.
            </p>
        </div>

        <a
            href="/AIS/applicant-document-reviews"
            class="btn btn-outline-secondary"
        >
            <i class="bi bi-arrow-left"></i>
            Back to Applicant List
        </a>

    </div>

    <!-- Flash Messages -->
    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $escape($successMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $escape($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Applicant Information -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-light">
            <h5 class="mb-0">Applicant Information</h5>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-4">
                    <small class="text-muted d-block">Applicant Name</small>
                    <strong><?= $escape($applicantName) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Application Number</small>
                    <strong>
                        <?= $escape($application['application_number'] ?? '') ?>
                    </strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Applicant Type</small>
                    <strong><?= $escape($applicantType) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Email Address</small>
                    <strong>
                        <?= $escape($application['applicant_email'] ?? '') ?>
                    </strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Contact Number</small>
                    <strong>
                        <?= $escape($application['contact_number'] ?? 'Not provided') ?>
                    </strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Application Status</small>
                    <span class="badge <?= $isApplicationApproved ? 'bg-success' : 'bg-secondary' ?>">
                        <?= $escape($applicationStatus) ?>
                    </span>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block">Department</small>
                    <strong>
                        <?= $escape($application['department_name'] ?? 'Not assigned') ?>
                    </strong>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block">Program</small>
                    <strong>
                        <?= $escape($application['program_name'] ?? 'Not assigned') ?>
                    </strong>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block">Date Submitted</small>
                    <strong>
                        <?php if (!empty($application['submitted_at'])): ?>
                            <?= $escape(date(
                                'M d, Y h:i A',
                                strtotime($application['submitted_at'])
                            )) ?>
                        <?php else: ?>
                            Not available
                        <?php endif; ?>
                    </strong>
                </div>

            </div>

        </div>

    </div>

    <!-- Document Summary -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-lg">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Required Documents</small>
                    <h3 class="mb-0"><?= $totalRequired ?></h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Approved</small>
                    <h3 class="text-success mb-0"><?= $approvedCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Pending</small>
                    <h3 class="text-warning mb-0"><?= $pendingCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Rejected</small>
                    <h3 class="text-danger mb-0"><?= $rejectedCount ?></h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Missing</small>
                    <h3 class="mb-0"><?= $missingCount ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Required Documents -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-light">
            <h5 class="mb-0">Required Documents</h5>

            <small class="text-muted">
                Only the latest uploaded version of each requirement can be reviewed.
            </small>
        </div>

        <div class="card-body">

            <?php foreach ($requiredTypes as $type): ?>

                <?php
                $document = $latestByType[$type] ?? null;

                $label = $documentLabels[$type] ?? 'Applicant Document';

                $status = $document['document_status'] ?? 'missing';

                $statusLabels = [
                    'approved' => 'Approved',
                    'pending' => 'Pending Review',
                    'rejected' => 'Rejected',
                    'missing' => 'Not Uploaded',
                ];

                $statusClasses = [
                    'approved' => 'bg-success',
                    'pending' => 'bg-warning text-dark',
                    'rejected' => 'bg-danger',
                    'missing' => 'bg-secondary',
                ];

                $documentId = (int) ($document['document_id'] ?? 0);

                $previewUrl = '/AIS/applicant-document-reviews/preview?id='
                    . $documentId;

                $uploadedAt = $document['uploaded_at'] ?? null;

                $formattedDate = $uploadedAt
                    ? date('M d, Y h:i A', strtotime($uploadedAt))
                    : 'Not available';

                $fileSize = (int) ($document['file_size'] ?? 0);

                $fileSizeLabel = $fileSize > 0
                    ? number_format($fileSize / 1024, 2) . ' KB'
                    : 'Unknown';
                ?>

                <div class="border rounded p-3 mb-3">

                    <div class="row align-items-center g-3">

                        <div class="col-lg-3">

                            <strong><?= $escape($label) ?></strong>

                            <div class="mt-2">
                                <span class="badge <?= $statusClasses[$status] ?>">
                                    <?= $escape($statusLabels[$status]) ?>
                                </span>
                            </div>

                        </div>

                        <div class="col-lg-4">

                            <?php if ($document): ?>

                                <div class="fw-semibold">
                                    <?= $escape($document['original_filename']) ?>
                                </div>

                                <small class="text-muted">
                                    Uploaded: <?= $escape($formattedDate) ?>
                                </small>

                                <br>

                                <small class="text-muted">
                                    File size: <?= $escape($fileSizeLabel) ?>
                                </small>

                            <?php else: ?>

                                <span class="text-muted">
                                    No uploaded document found.
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="col-lg-5">

                            <?php if ($document): ?>

                                <div class="d-flex flex-wrap gap-2">

                                    <a
                                        href="<?= $escape($previewUrl) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-outline-primary btn-sm"
                                    >
                                        <i class="bi bi-eye"></i>
                                        Preview
                                    </a>

                                </div>

                                <?php if ($status === 'pending'): ?>

                                    <form
                                        method="POST"
                                        action="/AIS/applicant-document-reviews/review"
                                        class="mt-3"
                                        onsubmit="return validateDocumentReview(this);"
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

                                        <label class="form-label fw-semibold">
                                            Review Remarks
                                        </label>

                                        <textarea
                                            name="remarks"
                                            class="form-control mb-2"
                                            rows="2"
                                            maxlength="2000"
                                            placeholder="Enter remarks. Required when rejecting."
                                        ></textarea>

                                        <div class="d-flex flex-wrap gap-2">

                                            <button
                                                type="submit"
                                                name="review_status"
                                                value="approved"
                                                class="btn btn-success btn-sm"
                                            >
                                                <i class="bi bi-check-circle"></i>
                                                Approve
                                            </button>

                                            <button
                                                type="submit"
                                                name="review_status"
                                                value="rejected"
                                                class="btn btn-danger btn-sm"
                                            >
                                                <i class="bi bi-x-circle"></i>
                                                Reject
                                            </button>

                                        </div>

                                    </form>

                                <?php elseif ($status === 'approved'): ?>

                                    <small class="text-success d-block mt-2">
                                        This document has already been approved.
                                    </small>

                                <?php elseif ($status === 'rejected'): ?>

                                    <small class="text-danger d-block mt-2">
                                        This document was rejected. The applicant
                                        may upload a replacement after the
                                        application is returned for correction.
                                    </small>

                                <?php endif; ?>

                            <?php else: ?>

                                <span class="text-muted">
                                    No document available for preview or review.
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- Final Application Approval -->
    <div class="card shadow-sm mb-4 <?= $isApplicationApproved ? 'border-success' : 'border-primary' ?>">

        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="bi bi-mortarboard"></i>
                Final Application Approval
            </h5>
        </div>

        <div class="card-body">

            <?php if ($isApplicationApproved): ?>

                <div class="alert alert-success mb-0">
                    <h5 class="alert-heading">
                        <i class="bi bi-check-circle-fill"></i>
                        Application Approved
                    </h5>

                    <p class="mb-2">
                        This application has already received final approval.
                        The student record should have been created and the
                        applicant account converted to a Student account.
                    </p>

                    <p class="mb-0">
                        The institutional email address generated by AIS uses
                        the <strong>@ais.edu.ph</strong> domain. The actual
                        mailbox is not yet activated or provisioned.
                    </p>
                </div>

            <?php elseif ($canApproveApplication): ?>

                <div class="alert alert-success">
                    <strong>All requirements are approved.</strong>
                    The application is eligible for final Registrar approval.
                </div>

                <h6>Actions performed after final approval:</h6>

                <ul>
                    <li>Create a Student record linked to the applicant's existing user account.</li>
                    <li>Generate a unique Student Number in the format YYYY-XXXXXX.</li>
                    <li>Generate an institutional email address using @ais.edu.ph.</li>
                    <li>Change the account role from Applicant to Student.</li>
                    <li>Change the application status to Approved.</li>
                </ul>

                <div class="alert alert-warning">
                    <strong>Important:</strong>
                    The applicant's personal Gmail and password will remain
                    the login credentials. The generated @ais.edu.ph address
                    will be saved in the Student record, but it will not be
                    an active mailbox until an actual email provider and
                    domain service are configured.
                </div>

                <form
                    method="POST"
                    action="/AIS/applicant-document-reviews/approve-application"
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

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-check-circle-fill"></i>
                        Approve Application and Create Student Account
                    </button>

                </form>

            <?php else: ?>

                <div class="alert alert-warning mb-0">

                    <strong>Final approval is not yet available.</strong>

                    <p class="mb-2">
                        The Registrar must ensure that all required documents
                        are uploaded and approved before approving this application.
                    </p>

                    <ul class="mb-0">
                        <li>Approved: <?= $approvedCount ?> / <?= $totalRequired ?></li>
                        <li>Pending: <?= $pendingCount ?></li>
                        <li>Rejected: <?= $rejectedCount ?></li>
                        <li>Missing: <?= $missingCount ?></li>
                    </ul>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- Return for Correction -->
    <?php if ($canReturnForCorrection): ?>

        <div class="card border-danger shadow-sm mb-4">

            <div class="card-header bg-light">
                <h5 class="mb-0 text-danger">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Return Application for Correction
                </h5>
            </div>

            <div class="card-body">

                <p>
                    One or more required documents have been rejected.
                    You may return this application to the applicant so
                    they can upload replacement documents.
                </p>

                <div class="alert alert-warning">
                    <strong>Important:</strong>
                    Returning the application changes its status to
                    <strong>Returned</strong>. The applicant can then
                    replace rejected or pending documents and submit
                    the application again.
                </div>

                <form
                    method="POST"
                    action="/AIS/applicant-document-reviews/return"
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

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Correction Instructions
                            <span class="text-danger">*</span>
                        </label>

                        <textarea
                            name="remarks"
                            class="form-control"
                            rows="4"
                            maxlength="2000"
                            required
                            placeholder="Explain which documents need correction and what the applicant must do."
                        ></textarea>

                        <small class="text-muted">
                            Maximum of 2,000 characters.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-danger"
                    >
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Return for Correction
                    </button>

                </form>

            </div>

        </div>

    <?php endif; ?>

    <!-- Complete Upload and Review History -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-light">
            <h5 class="mb-0">Document Upload and Review History</h5>

            <small class="text-muted">
                Previous uploads are retained for auditing and reference.
            </small>
        </div>

        <div class="card-body">

            <?php if (empty($history)): ?>

                <div class="alert alert-info mb-0">
                    No document upload history is available.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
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
                                $historyType = (string) (
                                    $item['document_type'] ?? ''
                                );

                                $historyLabel = $documentLabels[$historyType]
                                    ?? 'Applicant Document';

                                $historyStatus = (string) (
                                    $item['document_status'] ?? ''
                                );

                                $reviewStatus = (string) (
                                    $item['review_status'] ?? ''
                                );
                                ?>

                                <tr>

                                    <td>
                                        <?= $escape($historyLabel) ?>
                                    </td>

                                    <td>
                                        <?= $escape($item['original_filename'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($item['uploaded_at'])): ?>
                                            <?= $escape(date(
                                                'M d, Y h:i A',
                                                strtotime($item['uploaded_at'])
                                            )) ?>
                                        <?php else: ?>
                                            Not available
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= $escape(ucfirst($historyStatus)) ?>
                                    </td>

                                    <td>
                                        <?= $escape($item['reviewer_username'] ?? '—') ?>
                                    </td>

                                    <td>
                                        <?= $reviewStatus !== ''
                                            ? $escape(ucfirst($reviewStatus))
                                            : '—' ?>
                                    </td>

                                    <td>
                                        <?= $escape($item['remarks'] ?? '—') ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($item['reviewed_at'])): ?>
                                            <?= $escape(date(
                                                'M d, Y h:i A',
                                                strtotime($item['reviewed_at'])
                                            )) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>
function validateDocumentReview(form) {

    const submitter = document.activeElement;

    if (!submitter || !submitter.value) {
        return confirm('Submit this document review?');
    }

    const status = submitter.value;

    const remarks = form.querySelector(
        'textarea[name="remarks"]'
    );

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

    const remarks = form.querySelector(
        'textarea[name="remarks"]'
    );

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
