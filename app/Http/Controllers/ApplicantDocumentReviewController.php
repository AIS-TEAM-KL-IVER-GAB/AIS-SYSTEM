
<?php

class ApplicantDocumentReviewController extends \BaseController
{
    private \ApplicantDocumentReview $reviewModel;

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->reviewModel = new \ApplicantDocumentReview();
    }

    /**
     * Record applicant document review audit logs.
     * Audit failures must not interrupt the main process.
     */
    private function recordApplicantDocumentAudit(
        int $userId,
        string $action,
        string $module,
        string $description
    ): void {
        try {
            $username = (string) (
                $_SESSION['username']
                ?? $_SESSION['user_name']
                ?? 'Reviewer'
            );

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                $module,
                $description
            );

        } catch (\Throwable $e) {
            error_log(
                'Applicant Document Review Audit Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Allow Super Administrator and Registrar only.
     */
    private function checkReviewerAccess(): bool
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        if (!in_array($roleId, [1, 2], true)) {
            http_response_code(403);
            echo 'You are not authorized to access Applicant Document Review.';
            return false;
        }

        return true;
    }

    /**
     * Generate or retrieve the review CSRF token.
     */
    private function getCsrfToken(): string
    {
        if (empty($_SESSION['applicant_document_review_csrf_token'])) {
            $_SESSION['applicant_document_review_csrf_token'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['applicant_document_review_csrf_token'];
    }

    /**
     * Notify the applicant after successful application approval.
     *
     * Notification errors must not interrupt the approval process.
     */
    private function notifyApplicantOfApproval(
        int $applicationId,
        string $studentNumber,
        string $institutionalEmail
    ): void {
        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT ap.user_id
                FROM applicant_applications aa
                INNER JOIN applicant_profiles ap
                    ON ap.applicant_id = aa.applicant_id
                WHERE aa.application_id = ?
                LIMIT 1
            ");

            $stmt->execute([$applicationId]);

            $applicantUserId = (int) $stmt->fetchColumn();

            if ($applicantUserId <= 0) {
                throw new \RuntimeException(
                    'Applicant user account could not be found.'
                );
            }

            $notification = new \Notification();

            $created = $notification->create(
                $applicantUserId,
                'Application Approved',
                'Congratulations! Your application has been approved. '
                . 'Your Student Number is ' . $studentNumber . '. '
                . 'Your institutional email address is '
                . $institutionalEmail . '. '
                . 'Please check your Student Portal for the next steps.',
                'application_approved'
            );

            if (!$created) {
                error_log(
                    'Application Approval Notification Error: '
                    . 'Notification could not be saved for application ID '
                    . $applicationId
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Application Approval Notification Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Notify the applicant when an application is returned
     * for correction.
     *
     * Notification errors must not interrupt the return process.
     */
    private function notifyApplicantOfCorrection(
        int $applicationId,
        string $remarks
    ): void {
        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT ap.user_id
                FROM applicant_applications aa
                INNER JOIN applicant_profiles ap
                    ON ap.applicant_id = aa.applicant_id
                WHERE aa.application_id = ?
                LIMIT 1
            ");

            $stmt->execute([$applicationId]);

            $applicantUserId = (int) $stmt->fetchColumn();

            if ($applicantUserId <= 0) {
                throw new \RuntimeException(
                    'Applicant user account could not be found.'
                );
            }

            $notification = new \Notification();

            $created = $notification->create(
                $applicantUserId,
                'Application Returned for Correction',
                'Your application has been returned for correction. '
                . 'Please review the following remarks from the reviewer: '
                . $remarks
                . ' Please log in to your Applicant Portal and complete '
                . 'the required corrections before resubmitting your application.',
                'application_returned_for_correction'
            );

            if (!$created) {
                error_log(
                    'Application Correction Notification Error: '
                    . 'Notification could not be saved for application ID '
                    . $applicationId
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Application Correction Notification Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Notify the applicant after one of their documents
     * has been successfully approved or rejected.
     *
     * Notification errors must not interrupt document review.
     */
    private function notifyApplicantOfDocumentReview(
        int $applicationId,
        string $documentType,
        string $status,
        string $remarks
    ): void {
        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT ap.user_id
                FROM applicant_applications aa
                INNER JOIN applicant_profiles ap
                    ON ap.applicant_id = aa.applicant_id
                WHERE aa.application_id = ?
                LIMIT 1
            ");

            $stmt->execute([$applicationId]);

            $applicantUserId = (int) $stmt->fetchColumn();

            if ($applicantUserId <= 0) {
                throw new \RuntimeException(
                    'Applicant user account could not be found.'
                );
            }

            $documentLabel = ucwords(
                str_replace('_', ' ', $documentType)
            );

            if ($status === 'approved') {
                $title = 'Applicant Document Approved';

                $message =
                    'Your ' . $documentLabel
                    . ' document has been approved by the reviewer.';

                if ($remarks !== '') {
                    $message .= ' Reviewer remarks: ' . $remarks;
                }

                $notificationType = 'applicant_document_approved';

            } else {
                $title = 'Applicant Document Rejected';

                $message =
                    'Your ' . $documentLabel
                    . ' document has been rejected by the reviewer.';

                if ($remarks !== '') {
                    $message .= ' Reviewer remarks: ' . $remarks;
                }

                $message .=
                    ' Please log in to your Applicant Portal, review the remarks, '
                    . 'and upload the correct document.';

                $notificationType = 'applicant_document_rejected';
            }

            $notification = new \Notification();

            $created = $notification->create(
                $applicantUserId,
                $title,
                $message,
                $notificationType
            );

            if (!$created) {
                error_log(
                    'Applicant Document Review Notification Error: '
                    . 'Notification could not be saved for document ID '
                    . $applicationId
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Applicant Document Review Notification Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Display one row per applicant application.
     */
    public function index(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        $applications = $this->reviewModel
            ->getPendingApplicationQueue();

        $this->view('applicant_document_reviews/index', [
            'applications' => $applications,
            'csrfToken' => $this->getCsrfToken()
        ]);
    }

    /**
     * Display the documents of one applicant application.
     */
    public function show(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        $applicationId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$applicationId || $applicationId < 1) {
            http_response_code(400);
            echo 'Invalid application ID.';
            return;
        }

        $application = $this->reviewModel
            ->getApplicationForReview((int) $applicationId);

        if (!$application) {
            http_response_code(404);
            echo 'Applicant application not found.';
            return;
        }

        $documents = $this->reviewModel
            ->getLatestApplicationDocuments((int) $applicationId);

        $history = $this->reviewModel
            ->getApplicationDocumentHistory((int) $applicationId);

        $successMessage =
            $_SESSION['applicant_document_review_success'] ?? null;

        $errorMessage =
            $_SESSION['applicant_document_review_error'] ?? null;

        unset(
            $_SESSION['applicant_document_review_success'],
            $_SESSION['applicant_document_review_error']
        );

        $this->view('applicant_document_reviews/show', [
            'application' => $application,
            'documents' => $documents,
            'history' => $history,
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage
        ]);
    }

    /**
     * Securely preview a private applicant document.
     */
    public function preview(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        $documentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$documentId || $documentId < 1) {
            http_response_code(400);
            exit('Invalid document ID.');
        }

        $document = $this->reviewModel->find((int) $documentId);

        if (!$document) {
            http_response_code(404);
            exit('Document not found.');
        }

        $storedFilename = (string) ($document['stored_filename'] ?? '');

        $databaseMime = strtolower(
            trim((string) ($document['mime_type'] ?? ''))
        );

        if (!preg_match(
            '/\A[a-f0-9]{32,100}\.(pdf|jpg|png)\z/i',
            $storedFilename
        )) {
            http_response_code(404);
            exit('Invalid document file.');
        }

        $allowedMimeTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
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

        $storageDirectory = BASE_PATH
            . '/storage/applicant_documents';

        $realStorageDirectory = realpath($storageDirectory);

        if ($realStorageDirectory === false) {
            http_response_code(404);
            exit('Applicant document storage is unavailable.');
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

        $storagePrefix = rtrim(
            $realStorageDirectory,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

        if (!str_starts_with($realFilePath, $storagePrefix)) {
            http_response_code(403);
            exit('Access to this file is not allowed.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $actualMime = $finfo->file($realFilePath);

        if ($actualMime !== $databaseMime) {
            http_response_code(415);
            exit('Document file validation failed.');
        }

        $fileSize = filesize($realFilePath);

        if ($fileSize === false) {
            http_response_code(500);
            exit('Unable to read document file.');
        }

        while (ob_get_level() > 0) {
            if (!ob_end_clean()) {
                break;
            }
        }

        if (headers_sent()) {
            error_log(
                'Applicant document preview: headers already sent.'
            );
            exit;
        }

        header('Content-Type: ' . $databaseMime);
        header('Content-Length: ' . $fileSize);

        header(
            'Content-Disposition: inline; filename="applicant-document.'
            . $extension . '"'
        );

        header('X-Content-Type-Options: nosniff');

        header(
            'Cache-Control: private, no-store, no-cache, must-revalidate'
        );

        header('Pragma: no-cache');
        header('X-Frame-Options: SAMEORIGIN');

        readfile($realFilePath);
        exit;
    }

    /**
     * Approve or reject an applicant document.
     */
    public function review(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/applicant-document-reviews');
            exit;
        }

        $sessionToken =
            $_SESSION['applicant_document_review_csrf_token'] ?? '';

        $submittedToken =
            $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit('Invalid or expired request token. Please try again.');
        }

        $documentId = filter_var(
            $_POST['document_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $status = trim(
            (string) ($_POST['review_status'] ?? '')
        );

        $remarks = trim(
            (string) ($_POST['remarks'] ?? '')
        );

        $reviewerUserId = (int) ($_SESSION['user_id'] ?? 0);

        if (
            !$documentId ||
            $documentId < 1 ||
            $reviewerUserId <= 0 ||
            !in_array($status, ['approved', 'rejected'], true)
        ) {
            http_response_code(422);
            exit('Invalid applicant document review information.');
        }

        if ($status === 'rejected' && $remarks === '') {
            http_response_code(422);
            exit('Remarks are required when rejecting a document.');
        }

        $document = $this->reviewModel->find((int) $documentId);

        if (!$document) {
            http_response_code(404);
            exit('Applicant document not found.');
        }

        $applicationId = (int) $document['application_id'];
        $documentType = (string) ($document['document_type'] ?? 'Unknown');

        try {
            $reviewed = $this->reviewModel->review(
                (int) $documentId,
                $reviewerUserId,
                $status,
                $remarks
            );

            if (!$reviewed) {
                throw new RuntimeException(
                    'The applicant document review could not be saved.'
                );
            }

            $this->recordApplicantDocumentAudit(
                $reviewerUserId,
                'REVIEW',
                'Applicant Document Reviews',
                'Reviewed document ID: ' . (int) $documentId
                . ', Application ID: ' . $applicationId
                . ', Document Type: ' . $documentType
                . ', Review Status: ' . strtoupper($status)
            );

            // Automatically notify the applicant after successful review.
            $this->notifyApplicantOfDocumentReview(
                $applicationId,
                $documentType,
                $status,
                $remarks
            );

            $_SESSION['applicant_document_review_success'] =
                'Document review has been saved successfully.';

        } catch (RuntimeException $e) {
            $_SESSION['applicant_document_review_error'] =
                $e->getMessage();

        } catch (Throwable $e) {
            error_log(
                'Applicant document review error: ' . $e->getMessage()
            );

            $_SESSION['applicant_document_review_error'] =
                'Unable to process applicant document review. Please try again.';
        }

        header(
            'Location: /AIS/applicant-document-reviews/show?id='
            . $applicationId
        );
        exit;
    }

    /**
     * Return an application to the applicant for corrections.
     */
    public function returnForCorrection(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/applicant-document-reviews');
            exit;
        }

        $sessionToken =
            $_SESSION['applicant_document_review_csrf_token'] ?? '';

        $submittedToken =
            $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit('Invalid or expired request token. Please try again.');
        }

        $applicationId = filter_var(
            $_POST['application_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $remarks = trim(
            (string) ($_POST['remarks'] ?? '')
        );

        $reviewerUserId = (int) ($_SESSION['user_id'] ?? 0);

        if (
            !$applicationId ||
            $applicationId < 1 ||
            $reviewerUserId <= 0
        ) {
            http_response_code(422);
            exit('Invalid application review information.');
        }

        if ($remarks === '') {
            $_SESSION['applicant_document_review_error'] =
                'Please provide the corrections required by the applicant.';

            header(
                'Location: /AIS/applicant-document-reviews/show?id='
                . $applicationId
            );
            exit;
        }

        if (mb_strlen($remarks) > 2000) {
            $_SESSION['applicant_document_review_error'] =
                'Remarks must not exceed 2,000 characters.';

            header(
                'Location: /AIS/applicant-document-reviews/show?id='
                . $applicationId
            );
            exit;
        }

        try {
            $returned = $this->reviewModel->returnForCorrection(
                (int) $applicationId,
                $reviewerUserId,
                $remarks
            );

            if (!$returned) {
                throw new RuntimeException(
                    'The application could not be returned for correction.'
                );
            }

            $this->recordApplicantDocumentAudit(
                $reviewerUserId,
                'RETURN',
                'Applicant Applications',
                'Returned application ID: ' . (int) $applicationId
                . ' to the applicant for correction.'
            );

            $_SESSION['applicant_document_review_success'] =
                'Application returned to the applicant for correction.';

            // Automatically notify the applicant after successful return.
            $this->notifyApplicantOfCorrection(
                (int) $applicationId,
                $remarks
            );

        } catch (RuntimeException $e) {
            $_SESSION['applicant_document_review_error'] =
                $e->getMessage();

        } catch (Throwable $e) {
            error_log(
                'Return applicant application error: ' . $e->getMessage()
            );

            $_SESSION['applicant_document_review_error'] =
                'Unable to return the application. Please try again.';
        }

        header(
            'Location: /AIS/applicant-document-reviews/show?id='
            . (int) $applicationId
        );
        exit;
    }

     /**
     * Approve an applicant and convert the account
     * into a Student account.
     *
     * Enrollment will be created later by the
     * Academic Administrator after section assignment.
     */
    public function approveApplication(): void
    {
        if (!$this->checkReviewerAccess()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/applicant-document-reviews');
            exit;
        }

        $sessionToken =
            $_SESSION['applicant_document_review_csrf_token'] ?? '';

        $submittedToken =
            $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken) ||
            !is_string($submittedToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit('Invalid or expired request token. Please try again.');
        }

        $applicationId = filter_var(
            $_POST['application_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $reviewerUserId = (int) ($_SESSION['user_id'] ?? 0);

        if (
            !$applicationId ||
            $applicationId < 1 ||
            $reviewerUserId <= 0
        ) {
            http_response_code(422);
            exit('Invalid application approval information.');
        }

        try {
            $result = $this->reviewModel->approveApplication(
                (int) $applicationId,
                $reviewerUserId
            );

            $studentNumber =
                (string) ($result['student_number'] ?? '');

            $institutionalEmail =
                (string) ($result['institutional_email'] ?? '');

            if (!empty($result['already_approved'])) {
                $_SESSION['applicant_document_review_success'] =
                    'This application was already approved. '
                    . 'Student Number: ' . $studentNumber
                    . '. Institutional Email: ' . $institutionalEmail
                    . '. The student is awaiting Academic Administrator '
                    . 'section assignment. No duplicate student or enrollment '
                    . 'record was created.';

            } else {
                $auditDescription =
                    'Approved application ID: '
                    . (int) $applicationId
                    . ', Student Number: '
                    . $studentNumber
                    . ', Institutional Email: '
                    . $institutionalEmail
                    . ', Student account created, '
                    . 'awaiting Academic Administrator section assignment. '
                    . 'No enrollment created during approval.';

                $this->recordApplicantDocumentAudit(
                    $reviewerUserId,
                    'APPROVE',
                    'Applicant Applications',
                    $auditDescription
                );

                $message =
                    'Application approved successfully. '
                    . 'Student Number: ' . $studentNumber
                    . '. Institutional Email: ' . $institutionalEmail
                    . '. The applicant account has been converted '
                    . 'to a Student account. '
                    . 'The institutional email address is generated in AIS, '
                    . 'but the actual mailbox has not yet been activated. '
                    . 'The student is now awaiting the Academic Administrator '
                    . 'to assign the school year, semester, year level, '
                    . 'and section. No enrollment has been created yet.';

                $_SESSION['applicant_document_review_success'] =
                    $message;

                // Notify the applicant after successful approval.
                $this->notifyApplicantOfApproval(
                    (int) $applicationId,
                    $studentNumber,
                    $institutionalEmail
                );
            }

        } catch (RuntimeException $e) {
            $_SESSION['applicant_document_review_error'] =
                $e->getMessage();

        } catch (Throwable $e) {
            error_log(
                'Final applicant application approval error: '
                . $e->getMessage()
            );

            $_SESSION['applicant_document_review_error'] =
                'Unable to approve the application. '
                . 'Please check the application and try again.';
        }

        header(
            'Location: /AIS/applicant-document-reviews/show?id='
            . (int) $applicationId
        );
        exit;
    }
}
