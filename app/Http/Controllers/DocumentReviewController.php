
<?php

class DocumentReviewController extends \BaseController
{
    private \StudentDocument $documentModel;

    private const REVIEWER_ROLES = [1, 2];

    private const MAX_DOCUMENT_SIZE = 5242880;

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->documentModel = new \StudentDocument();
    }

    /**
     * Verify authorized reviewer access.
     */
    private function checkReviewerAccess(): bool
    {
        $roleId = filter_var(
            $_SESSION['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $roleId === false ||
            !in_array((int) $roleId, self::REVIEWER_ROLES, true)
        ) {
            http_response_code(403);
            exit('You are not authorized to access Document Review.');
        }

        return true;
    }

    /**
     * Generate or retrieve a valid CSRF token.
     */
    private function getCsrfToken(): string
    {
        $token = $_SESSION['document_review_csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {
            $token = bin2hex(random_bytes(32));

            $_SESSION['document_review_csrf_token'] = $token;
        }

        return $token;
    }

    /**
     * Validate submitted CSRF token.
     */
    private function validateCsrfToken(
        mixed $submittedToken
    ): bool {
        $sessionToken =
            $_SESSION['document_review_csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $sessionToken) ||
            !is_string($submittedToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $submittedToken)
        ) {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Validate a positive integer.
     */
    private function readPositiveInt(mixed $value): int
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return 0;
        }

        if (
            is_string($value) &&
            !preg_match('/\A[1-9][0-9]*\z/', $value)
        ) {
            return 0;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false
            ? 0
            : (int) $validated;
    }

    /**
     * Automatically notify the student after document review.
     *
     * Notification errors must not interrupt the document review.
     */
    private function notifyStudentOfDocumentReview(
        int $documentId,
        string $status,
        string $remarks
    ): void {
        try {
            $db = \Database::connect();

            // Find the student account that owns this document.
            $stmt = $db->prepare("
                SELECT
                    s.user_id,
                    sd.document_type
                FROM student_documents sd
                INNER JOIN enrollments e
                    ON e.enrollment_id = sd.enrollment_id
                INNER JOIN students s
                    ON s.student_id = e.student_id
                WHERE sd.document_id = ?
                LIMIT 1
            ");

            $stmt->execute([$documentId]);

            $document = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$document) {
                throw new \RuntimeException(
                    'Student account for the reviewed document could not be found.'
                );
            }

            $studentUserId = (int) ($document['user_id'] ?? 0);

            if ($studentUserId <= 0) {
                throw new \RuntimeException(
                    'Invalid student user account ID.'
                );
            }

            $documentType = (string) (
                $document['document_type'] ?? 'document'
            );

            $documentLabel = ucwords(
                str_replace('_', ' ', $documentType)
            );

            if ($status === 'approved') {
                $title = 'Student Document Approved';

                $message = 'Your '
                    . $documentLabel
                    . ' document has been approved by the Registrar.';

                if ($remarks !== '') {
                    $message .= ' Reviewer remarks: ' . $remarks;
                }

                $notificationType = 'student_document_approved';

            } else {
                $title = 'Student Document Rejected';

                $message = 'Your '
                    . $documentLabel
                    . ' document has been rejected by the Registrar.';

                $message .= ' Reviewer remarks: ' . $remarks;

                $message .= ' Please review the remarks and upload '
                    . 'a corrected document through your Student Portal.';

                $notificationType = 'student_document_rejected';
            }

            $notification = new \Notification();

            $created = $notification->create(
                $studentUserId,
                $title,
                $message,
                $notificationType
            );

            if (!$created) {
                error_log(
                    'Student Document Notification Error: '
                    . 'Notification could not be saved for document ID '
                    . $documentId
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Student Document Notification Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Display pending document review queue.
     */
    public function index(): void
    {
        $this->checkReviewerAccess();

        $csrfToken = $this->getCsrfToken();

        try {
            $documents = $this->documentModel->getPendingReviewQueue();

            $this->view('document_reviews/index', [
                'documents' => $documents,
                'csrfToken' => $csrfToken
            ]);

        } catch (Throwable $e) {
            error_log(
                'Document review queue error: ' . $e->getMessage()
            );

            http_response_code(500);

            echo 'Unable to load the document review queue. Please try again.';
        }
    }

    /**
     * Securely preview a private student document.
     *
     * URL:
     * /AIS/document-reviews/preview?id=1
     */
    public function preview(): void
    {
        $this->checkReviewerAccess();

        $documentId = $this->readPositiveInt(
            $_GET['id'] ?? null
        );

        if ($documentId <= 0) {
            http_response_code(400);
            exit('Invalid document ID.');
        }

        try {
            $document = $this->documentModel->find($documentId);

            if (!$document) {
                http_response_code(404);
                exit('Document not found.');
            }

            $storedFilename = $document['stored_filename'] ?? '';

            $databaseMime = strtolower(
                trim((string) ($document['mime_type'] ?? ''))
            );

            // Validate stored filename.
            if (
                !is_string($storedFilename) ||
                !preg_match(
                    '/\A[a-f0-9]{32}\.(pdf|jpg|jpeg|png)\z/',
                    $storedFilename
                )
            ) {
                http_response_code(404);
                exit('Invalid document file.');
            }

            $allowedMimeTypes = [
                'pdf' => 'application/pdf',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
            ];

            $extension = strtolower(
                pathinfo($storedFilename, PATHINFO_EXTENSION)
            );

            if (
                !isset($allowedMimeTypes[$extension]) ||
                $databaseMime !== $allowedMimeTypes[$extension]
            ) {
                http_response_code(415);
                exit('Unsupported document type.');
            }

            // Private document storage.
            $storageDirectory = BASE_PATH
                . '/storage/app/student_documents';

            $realStorageDirectory = realpath($storageDirectory);

            if (
                $realStorageDirectory === false ||
                !is_dir($realStorageDirectory)
            ) {
                http_response_code(404);
                exit('Document storage is unavailable.');
            }

            $candidatePath = $realStorageDirectory
                . DIRECTORY_SEPARATOR
                . $storedFilename;

            $realFilePath = realpath($candidatePath);

            if (
                $realFilePath === false ||
                !is_file($realFilePath) ||
                !is_readable($realFilePath)
            ) {
                http_response_code(404);
                exit('Document file not found.');
            }

            // Confirm that the resolved file is inside storage.
            $storagePrefix = rtrim(
                $realStorageDirectory,
                DIRECTORY_SEPARATOR
            ) . DIRECTORY_SEPARATOR;

            if (!str_starts_with($realFilePath, $storagePrefix)) {
                http_response_code(403);
                exit('Access to this file is not allowed.');
            }

            // Validate actual file size.
            $fileSize = filesize($realFilePath);

            if (
                $fileSize === false ||
                $fileSize <= 0 ||
                $fileSize > self::MAX_DOCUMENT_SIZE
            ) {
                http_response_code(404);
                exit('Invalid document file.');
            }

            // Verify actual MIME type.
            $finfo = new \finfo(FILEINFO_MIME_TYPE);

            $actualMime = $finfo->file($realFilePath);

            if (
                $actualMime === false ||
                $actualMime !== $databaseMime
            ) {
                http_response_code(415);
                exit('Document file validation failed.');
            }

            if (headers_sent()) {
                error_log(
                    'Document preview failed because headers were already sent.'
                );

                exit;
            }

            // Remove any buffered output before sending the file.
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: ' . $actualMime);
            header('Content-Length: ' . $fileSize);

            header(
                'Content-Disposition: inline; filename="student-document.'
                . $extension . '"'
            );

            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('X-Frame-Options: SAMEORIGIN');

            readfile($realFilePath);
            exit;

        } catch (Throwable $e) {
            error_log(
                'Document preview error: ' . $e->getMessage()
            );

            http_response_code(500);

            exit('Unable to preview this document.');
        }
    }

    /**
     * Approve or reject a student document.
     */
    public function review(): void
    {
        $this->checkReviewerAccess();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed.');
        }

        // Validate CSRF token.
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (!$this->validateCsrfToken($submittedToken)) {
            http_response_code(419);

            exit(
                'Invalid or expired request token. '
                . 'Please refresh the page and try again.'
            );
        }

        // Validate document ID.
        $documentId = $this->readPositiveInt(
            $_POST['document_id'] ?? null
        );

        // Validate reviewer ID.
        $reviewerUserId = $this->readPositiveInt(
            $_SESSION['user_id'] ?? null
        );

        // Validate status and remarks.
        $rawStatus = $_POST['review_status'] ?? null;
        $rawRemarks = $_POST['remarks'] ?? '';

        if (
            $documentId <= 0 ||
            $reviewerUserId <= 0 ||
            !is_string($rawStatus) ||
            !is_string($rawRemarks)
        ) {
            http_response_code(422);
            exit('Invalid document review information.');
        }

        $status = trim($rawStatus);
        $remarks = trim($rawRemarks);

        if (!in_array($status, ['approved', 'rejected'], true)) {
            http_response_code(422);
            exit('Invalid document review status.');
        }

        if (mb_strlen($remarks, 'UTF-8') > 2000) {
            http_response_code(422);
            exit('Remarks must not exceed 2,000 characters.');
        }

        if ($status === 'rejected' && $remarks === '') {
            http_response_code(422);
            exit('Remarks are required when rejecting a document.');
        }

        try {
            $result = $this->documentModel->review(
                $documentId,
                $reviewerUserId,
                $status,
                $remarks
            );

            if ($result !== true) {
                http_response_code(422);
                exit('Unable to process this document review.');
            }

            // Automatically notify the student after successful review.
            $this->notifyStudentOfDocumentReview(
                $documentId,
                $status,
                $remarks
            );

            // Rotate CSRF token after successful review.
            $_SESSION['document_review_csrf_token'] =
                bin2hex(random_bytes(32));

            header('Location: /AIS/document-reviews');
            exit;

        } catch (PDOException $e) {
            // Never expose database errors to users.
            error_log(
                'Document review database error: ' . $e->getMessage()
            );

            http_response_code(500);

            echo 'Unable to process document review. Please try again.';

        } catch (RuntimeException $e) {
            // Model validation errors are safe to display.
            http_response_code(422);

            echo '<h3>Document Review Not Allowed</h3>';

            echo '<p>' . htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            ) . '</p>';

            echo '<p><a href="/AIS/document-reviews">'
                . 'Back to Document Review</a></p>';

        } catch (Throwable $e) {
            error_log(
                'Document review error: ' . $e->getMessage()
            );

            http_response_code(500);

            echo 'Unable to process document review. Please try again.';
        }
    }
}
