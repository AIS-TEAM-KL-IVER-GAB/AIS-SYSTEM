
<?php

$viewData = get_defined_vars();

$enrollments = $viewData['enrollments'] ?? [];
$documentCsrfToken = (string) ($viewData['documentCsrfToken'] ?? '');

function enrollmentEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function enrollmentStatusClass(string $status): string
{
    return match (strtolower($status)) {
        'approved' => 'success',
        'pending' => 'warning',
        'rejected' => 'danger',
        'cancelled' => 'secondary',
        default => 'primary'
    };
}

?>

<div class="container-fluid py-4">

    <div class="mb-4">
        <h2 class="fw-bold">My Enrollment</h2>

        <p class="text-muted">
            View your enrollment records, required documents,
            subjects, section, semester and enrollment status.
        </p>
    </div>

    <?php if (empty($enrollments)): ?>

        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">

                <h4 class="text-muted">No Enrollment Records</h4>

                <p class="text-muted mb-0">
                    You currently have no enrollment records.
                    Please contact the Registrar for assistance.
                </p>

            </div>
        </div>

    <?php else: ?>

        <?php foreach ($enrollments as $enrollment): ?>

            <?php
            $status = strtolower(
                (string) ($enrollment['enrollment_status'] ?? 'unknown')
            );

            $statusClass = enrollmentStatusClass($status);

            $documentLabels = [
                'birth_certificate' => 'Birth Certificate',
                'form_138' => 'Form 138 / Report Card',
                'good_moral' => 'Good Moral Certificate',
                'transfer_credentials' => 'Transfer Credentials',
                'id_picture' => 'ID Picture',
            ];

            $latestDocuments = [];

            foreach (($enrollment['latest_documents'] ?? []) as $document) {
                $latestDocuments[$document['document_type']] = $document;
            }

            $canReupload = $status === 'pending';

            $applicantType = strtolower(
                (string) ($enrollment['applicant_type'] ?? '')
            );

            $isFirstYearApplicant = $applicantType === 'first_year';

            $documentSource = $enrollment['document_source'] ?? 'student';
            ?>

            <div class="card shadow-sm border-0 mb-4">

                <!-- Enrollment Header -->
                <div class="card-header bg-white py-3">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                        <div>
                            <h5 class="mb-1 fw-bold">
                                <?= enrollmentEscape($enrollment['school_year'] ?? '') ?>
                            </h5>

                            <div class="text-muted">
                                <?= enrollmentEscape($enrollment['semester_name'] ?? '') ?>
                            </div>
                        </div>

                        <span class="badge bg-<?= enrollmentEscape($statusClass) ?> px-3 py-2">
                            <?= enrollmentEscape(ucfirst($status)) ?>
                        </span>

                    </div>

                </div>

                <div class="card-body">

                    <!-- Enrollment Information -->
                    <div class="row g-3 mb-4">

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Enrollment Date
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['enrollment_date'] ?? '') ?>
                                </strong>

                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Section
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['section_code'] ?? 'Not assigned') ?>
                                </strong>

                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Total Units
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['total_units'] ?? 0) ?>
                                    Units
                                </strong>

                            </div>
                        </div>

                    </div>

                    <!-- Required Document Status -->
                    <div class="border rounded p-3 mb-4">

                        <h6 class="fw-bold mb-3">
                            Required Document Status
                        </h6>

                        <div class="row g-3">

                            <?php foreach ($documentLabels as $type => $label): ?>

                                <?php
                                $document = $latestDocuments[$type] ?? null;

                                $notRequired = (
                                    $type === 'transfer_credentials'
                                    && $isFirstYearApplicant
                                );

                                if ($notRequired) {

                                    $documentStatus = 'not required';
                                    $documentBadge = 'secondary';

                                } else {

                                    $documentStatus = strtolower(
                                        (string) (
                                            $document['document_status'] ?? 'not uploaded'
                                        )
                                    );

                                    $documentBadge = match ($documentStatus) {
                                        'approved' => 'success',
                                        'pending' => 'warning',
                                        'rejected' => 'danger',
                                        default => 'secondary',
                                    };
                                }
                                ?>

                                <div class="col-md-6">

                                    <div class="border rounded p-3 h-100">

                                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-2">

                                            <strong>
                                                <?= enrollmentEscape($label) ?>
                                            </strong>

                                            <span class="badge bg-<?= enrollmentEscape($documentBadge) ?>">
                                                <?= enrollmentEscape(ucwords($documentStatus)) ?>
                                            </span>

                                        </div>

                                        <?php if ($notRequired): ?>

                                            <small class="text-muted d-block">
                                                Not required for first-year applicants.
                                            </small>

                                        <?php elseif ($document): ?>

                                            <small class="text-muted d-block mb-2">
                                                <?= enrollmentEscape($document['original_filename'] ?? 'Uploaded document') ?>
                                            </small>

                                            <?php if (!empty($document['uploaded_at'])): ?>

                                                <small class="text-muted d-block mb-2">
                                                    Uploaded:
                                                    <?= enrollmentEscape($document['uploaded_at']) ?>
                                                </small>

                                            <?php endif; ?>

                                            <!-- View and Download Applicant Documents -->
                                            <?php if (
                                                $documentSource === 'applicant'
                                                && !empty($document['document_id'])
                                            ): ?>

                                                <div class="d-flex flex-wrap gap-2 mt-3 mb-2">

                                                    <a
                                                        href="/AIS/student-portal/documents/view?id=<?= urlencode((string) $document['document_id']) ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="btn btn-sm btn-outline-primary"
                                                    >
                                                        <i class="bi bi-eye me-1"></i>
                                                        View Document
                                                    </a>

                                                    <a
                                                        href="/AIS/student-portal/documents/download?id=<?= urlencode((string) $document['document_id']) ?>"
                                                        class="btn btn-sm btn-outline-success"
                                                    >
                                                        <i class="bi bi-download me-1"></i>
                                                        Download
                                                    </a>

                                                </div>

                                            <?php endif; ?>

                                            <!-- Legacy Student Document Re-upload -->
                                            <?php if (
                                                $documentStatus === 'rejected'
                                                && $canReupload
                                                && $documentSource === 'student'
                                            ): ?>

                                                <form
                                                    action="/AIS/student-portal/documents/reupload"
                                                    method="POST"
                                                    enctype="multipart/form-data"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="document_csrf_token"
                                                        value="<?= enrollmentEscape($documentCsrfToken) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="document_id"
                                                        value="<?= (int) $document['document_id'] ?>"
                                                    >

                                                    <label class="form-label small fw-semibold">
                                                        Upload Replacement Document
                                                    </label>

                                                    <input
                                                        type="file"
                                                        name="document_file"
                                                        class="form-control form-control-sm mb-2"
                                                        accept=".pdf,.jpg,.jpeg,.png"
                                                        required
                                                    >

                                                    <small class="text-muted d-block mb-2">
                                                        Maximum file size: 5 MB.
                                                    </small>

                                                    <button
                                                        type="submit"
                                                        class="btn btn-warning btn-sm"
                                                    >
                                                        <i class="bi bi-upload me-1"></i>
                                                        Re-upload Document
                                                    </button>

                                                </form>

                                            <?php elseif (
                                                $documentStatus === 'rejected'
                                                && $canReupload
                                                && $documentSource === 'applicant'
                                            ): ?>

                                                <small class="text-muted d-block mt-2">
                                                    Please contact the Registrar to replace this applicant document.
                                                </small>

                                            <?php elseif (
                                                $documentStatus === 'rejected'
                                                && !$canReupload
                                            ): ?>

                                                <small class="text-danger d-block mt-2">
                                                    Re-upload is unavailable because this enrollment is no longer pending.
                                                </small>

                                            <?php endif; ?>

                                        <?php else: ?>

                                            <small class="text-muted d-block">
                                                No document uploaded.
                                            </small>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <!-- Enrolled Subjects -->
                    <h6 class="fw-bold mb-3">
                        Enrolled Subjects
                    </h6>

                    <?php if (!empty($enrollment['enrolled_subjects'])): ?>

                        <div class="border rounded p-3">
                            <?= enrollmentEscape($enrollment['enrolled_subjects']) ?>
                        </div>

                    <?php else: ?>

                        <p class="text-muted">
                            No subjects listed for this enrollment.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
