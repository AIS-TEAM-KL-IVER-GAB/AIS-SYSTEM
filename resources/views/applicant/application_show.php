
<?php

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$fullName = trim(
    ($application['first_name'] ?? '') . ' ' .
    ($application['middle_name'] ?? '') . ' ' .
    ($application['last_name'] ?? '')
);

$status = strtolower(
    $application['application_status'] ?? 'draft'
);

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'under_review' => 'Under Review',
    'returned' => 'Returned',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
];

$statusLabel = $statusLabels[$status] ?? ucfirst($status);

$applicationId = (int) ($application['application_id'] ?? 0);

$canEdit = in_array($status, ['draft', 'returned'], true);

$csrfToken = $csrfToken ?? '';
$success = $success ?? '';
$error = $error ?? '';

?>

<style>
.application-details {
    max-width: 850px;
    margin: 25px auto;
    padding: 25px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

.application-details h2 {
    margin-bottom: 8px;
    color: #1f2937;
}

.application-number {
    color: #64748b;
    margin-bottom: 25px;
}

.application-info {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.info-item {
    padding: 15px;
    background: #f8fafc;
    border-radius: 8px;
}

.info-item small {
    display: block;
    color: #64748b;
    margin-bottom: 6px;
}

.info-item strong {
    color: #1e293b;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: #e2e8f0;
    color: #334155;
    font-size: 13px;
    font-weight: 700;
}

.status.approved {
    background: #dcfce7;
    color: #166534;
}

.status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.status.submitted,
.status.under_review {
    background: #dbeafe;
    color: #1e40af;
}

.status.returned {
    background: #fef3c7;
    color: #92400e;
}

.remarks {
    margin-top: 20px;
    padding: 18px;
    background: #fffbeb;
    border-left: 4px solid #f59e0b;
    border-radius: 6px;
}

.alert {
    margin: 18px 0;
    padding: 14px 16px;
    border-radius: 7px;
    line-height: 1.5;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.application-actions {
    margin-top: 25px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.application-actions a,
.application-actions button {
    display: inline-block;
    padding: 10px 16px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    background: #1d4ed8;
    color: white;
    font-size: 14px;
    cursor: pointer;
    font-family: inherit;
}

.application-actions button.submit-button {
    background: #15803d;
}

.application-actions a:hover,
.application-actions button:hover {
    opacity: .9;
}

.application-actions a.secondary {
    background: #64748b;
}

.application-actions a.upload-button {
    background: #0f766e;
}

.submit-form {
    display: inline;
    margin: 0;
}

.submission-note {
    margin-top: 20px;
    padding: 15px;
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    border-radius: 6px;
    color: #1e40af;
    line-height: 1.5;
}

@media (max-width: 600px) {
    .application-info {
        grid-template-columns: 1fr;
    }

    .application-details {
        margin: 12px;
        padding: 18px;
    }

    .application-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .application-actions a,
    .application-actions button {
        text-align: center;
        width: 100%;
    }

    .submit-form {
        display: block;
        width: 100%;
    }
}
</style>

<div class="application-details">

    <h2>Application Details</h2>

    <p class="application-number">
        Application No:
        <strong>
            <?= $escape($application['application_number'] ?? '') ?>
        </strong>
    </p>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <div class="application-info">

        <div class="info-item">
            <small>Applicant Name</small>
            <strong><?= $escape($fullName) ?></strong>
        </div>

        <div class="info-item">
            <small>Application Status</small>
            <span class="status <?= $escape($status) ?>">
                <?= $escape($statusLabel) ?>
            </span>
        </div>

        <div class="info-item">
            <small>Department</small>
            <strong>
                <?= $escape($application['department_name'] ?? '') ?>
            </strong>
        </div>

        <div class="info-item">
            <small>Program</small>
            <strong>
                <?= $escape($application['program_name'] ?? '') ?>
            </strong>
        </div>

        <div class="info-item">
            <small>Date Created</small>
            <strong>
                <?= $escape($application['created_at'] ?? '') ?>
            </strong>
        </div>

        <div class="info-item">
            <small>Date Submitted</small>
            <strong>
                <?= !empty($application['submitted_at'])
                    ? $escape($application['submitted_at'])
                    : 'Not yet submitted' ?>
            </strong>
        </div>

    </div>

    <?php if (!empty($application['remarks'])): ?>

        <div class="remarks">
            <strong>Registrar Remarks</strong>

            <p>
                <?= nl2br($escape($application['remarks'])) ?>
            </p>
        </div>

    <?php endif; ?>

    <?php if ($canEdit): ?>

        <div class="submission-note">
            <strong>Before submitting:</strong>
            Upload all required documents first. Your application will
            be sent to the Registrar for evaluation after submission.
        </div>

    <?php endif; ?>

    <div class="application-actions">

        <?php if ($canEdit && $applicationId > 0): ?>

            <a
                href="/AIS/applicant-portal/application/documents?id=<?= $applicationId ?>"
                class="upload-button"
            >
                Upload Requirements
            </a>

            <form
                action="/AIS/applicant-portal/application/submit"
                method="POST"
                class="submit-form"
                onsubmit="return confirm('Are you sure you want to submit this application to the Registrar?');"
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
                    class="submit-button"
                >
                    Submit Application
                </button>
            </form>

        <?php endif; ?>

        <a href="/AIS/applicant-portal">
            Back to Applicant Portal
        </a>

        <a
            href="/AIS/applicant-portal/application/create"
            class="secondary"
        >
            Create Another Application
        </a>

    </div>

</div>
