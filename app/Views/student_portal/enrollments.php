
<?php
$enrollments = $enrollments ?? [];
$availableSections = $availableSections ?? [];
$student = $student ?? null;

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
            Apply for enrollment, submit required documents,
            and view your enrollment records.
        </p>
    </div>

    <!-- ENROLLMENT FLASH MESSAGE -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= enrollmentEscape($messageType ?? 'success') ?> alert-dismissible fade show">
            <?= enrollmentEscape($message) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>


    <!-- ENROLLMENT APPLICATION FORM -->
    <?php if ($student && !empty($availableSections)): ?>

        <div class="card shadow-sm border-0 mb-4">

            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-file-earmark-plus me-2"></i>
                    Enrollment Application
                </h5>
            </div>

            <div class="card-body">

                <form
                    action="/AIS/student-portal/enrollments/apply"
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="document_csrf_token"
                        value="<?= enrollmentEscape($documentCsrfToken ?? '') ?>"
                    >

                   
<h6 class="fw-bold mb-3">
    Required Document Status
</h6>

<?php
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
?>

<div class="row g-3 mb-4">

    <?php foreach ($documentLabels as $type => $label): ?>

        <?php
        $document = $latestDocuments[$type] ?? null;
        $documentStatus = strtolower(
            $document['document_status'] ?? 'not uploaded'
        );

        $documentBadge = match ($documentStatus) {
            'approved' => 'success',
            'pending' => 'warning',
            'rejected' => 'danger',
            default => 'secondary'
        };
        ?>

        <div class="col-md-6">

            <div class="border rounded p-3 h-100">

                <div class="d-flex justify-content-between align-items-center gap-2">

                    <strong>
                        <?= enrollmentEscape($label) ?>
                    </strong>

                    <span class="badge bg-<?= enrollmentEscape($documentBadge) ?>">
                        <?= enrollmentEscape(ucwords($documentStatus)) ?>
                    </span>

                </div>

                <?php if ($document): ?>

                    <small class="text-muted d-block mt-2">
                        Uploaded:
                        <?= enrollmentEscape($document['uploaded_at'] ?? '') ?>
                    </small>

                <?php else: ?>

                    <small class="text-muted d-block mt-2">
                        No document uploaded.
                    </small>

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

</div>


                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <label class="form-label">
                                Student Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= enrollmentEscape(
                                    trim(
                                        ($student['first_name'] ?? '') . ' ' .
                                        ($student['middle_name'] ?? '') . ' ' .
                                        ($student['last_name'] ?? '')
                                    )
                                ) ?>"
                                readonly
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Program
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= enrollmentEscape(
                                    ($student['program_code'] ?? '') . ' - ' .
                                    ($student['program_name'] ?? '')
                                ) ?>"
                                readonly
                            >
                        </div>

                    </div>

                    <hr>

                    <h6 class="fw-bold mb-3">
                        Select Available Section
                    </h6>

                    <div class="mb-4">

                        <label class="form-label">
                            Section <span class="text-danger">*</span>
                        </label>

                        <select
                            name="section_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Select Section --
                            </option>

                            <?php foreach ($availableSections as $section): ?>

                                <option value="<?= (int) $section['section_id'] ?>">

                                    <?= enrollmentEscape($section['section_code']) ?>
                                    - Year <?= (int) $section['year_level'] ?>
                                    |
                                    <?= enrollmentEscape($section['semester_name']) ?>
                                    |
                                    <?= enrollmentEscape($section['school_year']) ?>
                                    |
                                    Slots:
                                    <?= (int) $section['enrolled_count'] ?>
                                    /
                                    <?= (int) $section['capacity'] ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Only available sections under your program
                            and active semester are displayed.
                        </small>

                    </div>

                    <hr>

                    <h6 class="fw-bold mb-2">
                        Required Enrollment Documents
                    </h6>

                    <p class="text-muted small">
                        Upload all five required documents.
                        Accepted formats are PDF, JPG, JPEG, and PNG.
                        Maximum file size is 5 MB per document.
                        ID Picture must be JPG, JPEG, or PNG.
                    </p>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                1. Birth Certificate
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="file"
                                name="documents[birth_certificate]"
                                class="form-control"
                                accept=".pdf,.jpg,.jpeg,.png"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                2. Form 138 / Report Card
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="file"
                                name="documents[form_138]"
                                class="form-control"
                                accept=".pdf,.jpg,.jpeg,.png"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                3. Good Moral Certificate
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="file"
                                name="documents[good_moral]"
                                class="form-control"
                                accept=".pdf,.jpg,.jpeg,.png"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                4. Transfer Credentials
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="file"
                                name="documents[transfer_credentials]"
                                class="form-control"
                                accept=".pdf,.jpg,.jpeg,.png"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                5. ID Picture
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="file"
                                name="documents[id_picture]"
                                class="form-control"
                                accept=".jpg,.jpeg,.png"
                                required
                            >
                        </div>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-end">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <i class="bi bi-send me-2"></i>
                            Submit Enrollment Application
                        </button>

                    </div>

                </form>

            </div>
        </div>

    <?php elseif ($student): ?>

        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>
            There are currently no available sections for your
            program and active semester.
        </div>

    <?php endif; ?>


    <!-- ENROLLMENT HISTORY -->
    <div class="mb-3">
        <h4 class="fw-bold">Enrollment History</h4>
        <p class="text-muted">
            View your previous and current enrollment records.
        </p>
    </div>

    <?php if (empty($enrollments)): ?>

        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">

                <h4 class="text-muted">
                    No Enrollment Records
                </h4>

                <p class="text-muted mb-0">
                    You currently have no enrollment records.
                </p>

            </div>
        </div>

    <?php else: ?>

        <?php foreach ($enrollments as $enrollment): ?>

            <?php
            $status = (string) (
                $enrollment['enrollment_status'] ?? 'unknown'
            );

            $statusClass = enrollmentStatusClass($status);
            ?>

            <div class="card shadow-sm border-0 mb-4">

                <div class="card-header bg-white py-3">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                        <div>
                            <h5 class="mb-1 fw-bold">
                                <?= enrollmentEscape(
                                    $enrollment['school_year'] ?? ''
                                ) ?>
                            </h5>

                            <div class="text-muted">
                                <?= enrollmentEscape(
                                    $enrollment['semester_name'] ?? ''
                                ) ?>
                            </div>
                        </div>

                        <span class="badge bg-<?= enrollmentEscape($statusClass) ?> px-3 py-2">
                            <?= enrollmentEscape(ucfirst($status)) ?>
                        </span>

                    </div>

                </div>

                <div class="card-body">

                    <div class="row g-3 mb-4">

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Enrollment Date
                                </small>

                                <strong>
                                    <?= enrollmentEscape(
                                        $enrollment['enrollment_date'] ?? ''
                                    ) ?>
                                </strong>

                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Section
                                </small>

                                <strong>
                                    <?= enrollmentEscape(
                                        $enrollment['section_code'] ?? 'Not assigned'
                                    ) ?>
                                </strong>

                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Total Units
                                </small>

                                <strong>
                                    <?= enrollmentEscape(
                                        $enrollment['total_units'] ?? 0
                                    ) ?>
                                    Units
                                </strong>

                            </div>
                        </div>

                    </div>

                    <h6 class="fw-bold mb-3">
                        Enrolled Subjects
                    </h6>

                    <?php if (!empty($enrollment['enrolled_subjects'])): ?>

                        <div class="border rounded p-3">
                            <?= enrollmentEscape(
                                $enrollment['enrolled_subjects']
                            ) ?>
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
