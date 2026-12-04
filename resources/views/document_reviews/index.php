
<?php
/**
 * Variables provided by DocumentReviewController
 *
 * @var array $documents
 * @var string $csrfToken
 */

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};
?>

<div class="container">

    <h2>Document Review Management</h2>

    <p>
        Review the documents submitted by students for enrollment.
    </p>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= $escape($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?= $escape($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>Student Number</th>
                    <th>Student Name</th>
                    <th>Section</th>
                    <th>Document Type</th>
                    <th>Filename</th>
                    <th>Upload Date</th>
                    <th>Review Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($documents)): ?>

                    <?php foreach ($documents as $document): ?>

                        <?php
                            $middleName = trim(
                                (string) ($document['middle_name'] ?? '')
                            );

                            $studentName = trim(
                                (string) ($document['first_name'] ?? '') . ' ' .
                                $middleName . ' ' .
                                (string) ($document['last_name'] ?? '')
                            );

                            $documentType = ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    (string) ($document['document_type'] ?? '')
                                )
                            );

                            $documentId = (int) ($document['document_id'] ?? 0);

                            $filename = (string) (
                                $document['original_filename'] ?? ''
                            );

                            $mimeType = strtolower(
                                (string) ($document['mime_type'] ?? '')
                            );

                            $isPreviewable = in_array(
                                $mimeType,
                                [
                                    'application/pdf',
                                    'image/jpeg',
                                    'image/png'
                                ],
                                true
                            );
                        ?>

                        <tr>

                            <td>
                                <?= $escape($document['student_number'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= $escape($studentName) ?>
                            </td>

                            <td>
                                <?= $escape($document['section_code'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= $escape($documentType) ?>
                            </td>

                            <td>

                                <div>
                                    <?= $escape($filename) ?>
                                </div>

                                <?php if ($isPreviewable && $documentId > 0): ?>

                                    <a
                                        href="/AIS/document-reviews/preview?id=<?= $documentId ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-primary btn-sm mt-2"
                                    >
                                        View Document
                                    </a>

                                <?php else: ?>

                                    <span class="text-muted">
                                        Preview unavailable
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $escape($document['uploaded_at'] ?? '') ?>
                            </td>

                            <td style="min-width: 250px;">

                                <form
                                    method="POST"
                                    action="/AIS/document-reviews/review"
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

                                    <div class="mb-2">

                                        <label>
                                            Remarks
                                        </label>

                                        <textarea
                                            name="remarks"
                                            class="form-control"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Enter remarks if rejecting..."
                                        ></textarea>

                                    </div>

                                    <button
                                        type="submit"
                                        name="review_status"
                                        value="approved"
                                        class="btn btn-success btn-sm"
                                        onclick="return confirm('Approve this document?');"
                                    >
                                        Approve
                                    </button>

                                    <button
                                        type="submit"
                                        name="review_status"
                                        value="rejected"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Reject this document?');"
                                    >
                                        Reject
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">
                            No pending documents for review.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
