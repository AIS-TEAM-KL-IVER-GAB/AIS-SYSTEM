
<?php
/**
 * Variables provided by ApplicantDocumentController::index()
 *
 * @var array $application
 * @var array $uploadedDocuments
 * @var array $documentLabels
 * @var string $csrfToken
 * @var array $errors
 * @var string $success
 */

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Documents are ordered newest first by document_id.
$uploadedByType = [];

foreach ($uploadedDocuments as $document) {
    if (!isset($uploadedByType[$document['document_type']])) {
        $uploadedByType[$document['document_type']] = $document;
    }
}

$applicationId = (int) $application['application_id'];
?>

<style>
.document-page {
    max-width: 950px;
    margin: 25px auto;
    padding: 25px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

.document-page h2 {
    color: #1e293b;
    margin-bottom: 8px;
}

.document-intro {
    color: #64748b;
    margin-bottom: 22px;
}

.document-item {
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 18px;
    margin-bottom: 15px;
}

.document-item h3 {
    font-size: 16px;
    margin: 0 0 10px;
    color: #334155;
}

.document-item form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 15px;
}

.document-item input[type="file"] {
    flex: 1;
    min-width: 200px;
}

.document-item button {
    border: 0;
    border-radius: 6px;
    padding: 10px 16px;
    background: #1d4ed8;
    color: white;
    cursor: pointer;
}

.document-item button:hover {
    background: #1e40af;
}

.document-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.document-status.pending {
    background: #fef3c7;
    color: #92400e;
}

.document-status.approved {
    background: #dcfce7;
    color: #166534;
}

.document-status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.document-status.missing {
    background: #e2e8f0;
    color: #475569;
}

.document-message {
    color: #64748b;
    font-size: 14px;
    margin-top: 10px;
}

.alert-error {
    padding: 12px 15px;
    background: #fee2e2;
    color: #991b1b;
    border-radius: 6px;
    margin-bottom: 15px;
}

.alert-success {
    padding: 12px 15px;
    background: #dcfce7;
    color: #166534;
    border-radius: 6px;
    margin-bottom: 15px;
}

.document-actions {
    margin-top: 25px;
}

.document-actions a {
    display: inline-block;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 6px;
    background: #64748b;
    color: white;
}

.document-actions a:hover {
    background: #475569;
}

@media (max-width: 600px) {
    .document-page {
        margin: 12px;
        padding: 18px;
    }

    .document-item form {
        align-items: stretch;
        flex-direction: column;
    }

    .document-item button {
        width: 100%;
    }
}
</style>

<div class="document-page">

    <h2>Applicant Document Requirements</h2>

    <p class="document-intro">
        Application No:
        <strong><?= $escape($application['application_number']) ?></strong>
    </p>

    <p>
        Please upload all five required documents.
        Accepted formats: PDF, JPG, JPEG, PNG.
        Maximum file size: 5 MB per document.
    </p>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert-error">
                <?= $escape($error) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert-success">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($documentLabels as $type => $label): ?>

        <?php
        $uploaded = $uploadedByType[$type] ?? null;

        $status = $uploaded['document_status'] ?? 'missing';

        $canUpload = (
            $uploaded === null ||
            $status === 'rejected'
        );
        ?>

        <div class="document-item">

            <h3><?= $escape($label) ?></h3>

            <?php if ($uploaded): ?>

                <p>
                    Uploaded file:
                    <strong>
                        <?= $escape($uploaded['original_filename']) ?>
                    </strong>
                </p>

                <p>
                    Status:
                    <span class="document-status <?= $escape($status) ?>">
                        <?= $escape($status) ?>
                    </span>
                </p>

                <?php if ($status === 'pending'): ?>

                    <p class="document-message">
                        Your document is waiting for Registrar review.
                        Please wait for the review result before uploading again.
                    </p>

                <?php elseif ($status === 'approved'): ?>

                    <p class="document-message">
                        Your document has been approved. No further upload is needed.
                    </p>

                <?php elseif ($status === 'rejected'): ?>

                    <p class="document-message">
                        Your document was rejected. Please upload a corrected version.
                    </p>

                <?php endif; ?>

            <?php else: ?>

                <p>
                    <span class="document-status missing">
                        Not yet uploaded
                    </span>
                </p>

                <p class="document-message">
                    Please upload this required document.
                </p>

            <?php endif; ?>

            <?php if ($canUpload): ?>

                <form
                    action="/AIS/applicant-portal/application/documents/upload"
                    method="POST"
                    enctype="multipart/form-data"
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

                    <input
                        type="hidden"
                        name="document_type"
                        value="<?= $escape($type) ?>"
                    >

                    <input
                        type="file"
                        name="document"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                    >

                    <button type="submit">
                        <?= $status === 'rejected'
                            ? 'Upload Corrected Document'
                            : 'Upload Document' ?>
                    </button>

                </form>

            <?php endif; ?>

        </div>

    <?php endforeach; ?>

    <div class="document-actions">
        <a href="/AIS/applicant-portal/application/show?id=<?= $applicationId ?>">
            Back to Application Details
        </a>
    </div>

</div>
