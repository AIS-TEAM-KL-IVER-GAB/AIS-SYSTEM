
<?php

class ApplicantDocumentController extends \BaseController
{
    private \Applicant $applicant;
    private \ApplicantDocument $documents;

    private const DOCUMENT_LABELS = [
        'birth_certificate' => 'Birth Certificate',
        'form_138' => 'Form 138',
        'good_moral' => 'Good Moral Certificate',
        'transfer_credentials' => 'Transfer Credentials',
        'id_picture' => 'ID Picture',
    ];

    public function __construct()
    {
        $this->applicant = new \Applicant();
        $this->documents = new \ApplicantDocument();
    }

    /**
     * Validate a positive integer input.
     */
    private function readPositiveInt(mixed $value): int
    {
        if (!is_string($value) && !is_int($value)) {
            return 0;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '' || !preg_match('/\A[0-9]+\z/D', $value)) {
                return 0;
            }
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false ? 0 : $validated;
    }

    /**
     * Validate CSRF tokens.
     */
    private function isValidCsrfToken(
        mixed $submittedToken,
        mixed $sessionToken
    ): bool {
        return is_string($submittedToken)
            && is_string($sessionToken)
            && preg_match('/\A[a-f0-9]{64}\z/D', $submittedToken) === 1
            && preg_match('/\A[a-f0-9]{64}\z/D', $sessionToken) === 1
            && hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Check whether the application allows document uploads.
     */
    private function canEditDocuments(array $application): bool
    {
        return in_array(
            $application['application_status'] ?? '',
            ['draft', 'returned'],
            true
        );
    }

    /**
     * Display document upload page.
     */
    public function index(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $applicationId = $this->readPositiveInt(
            $_GET['id'] ?? null
        );

        if ($userId <= 0 || $applicationId <= 0) {
            http_response_code(404);
            exit('Application not found.');
        }

        try {
            // Verify application ownership.
            if (!$this->documents->applicantOwnsApplication(
                $applicationId,
                $userId
            )) {
                http_response_code(404);
                exit('Application not found.');
            }

            $application = $this->applicant->findApplication(
                $applicationId
            );

            if (!$application) {
                http_response_code(404);
                exit('Application not found.');
            }

            if (!$this->canEditDocuments($application)) {
                http_response_code(403);
                exit(
                    'Documents can only be uploaded while the application is in Draft or Returned status.'
                );
            }

            $applicantType = $application['applicant_type']
                ?? 'first_year';

            $requiredDocuments = $this->documents->getRequiredDocuments(
                $applicantType
            );

            if (!isset($_SESSION['applicant_document_csrf'])
                || !is_string($_SESSION['applicant_document_csrf'])
                || preg_match(
                    '/\A[a-f0-9]{64}\z/D',
                    $_SESSION['applicant_document_csrf']
                ) !== 1
            ) {
                $_SESSION['applicant_document_csrf'] =
                    bin2hex(random_bytes(32));
            }

            $uploadedDocuments = $this->documents->getByApplication(
                $applicationId
            );

            // Show only document types required for this applicant.
            $documentLabels = array_intersect_key(
                self::DOCUMENT_LABELS,
                array_flip($requiredDocuments)
            );

            $errors = $_SESSION['applicant_document_errors'] ?? [];
            $success = $_SESSION['applicant_document_success'] ?? '';

            unset(
                $_SESSION['applicant_document_errors'],
                $_SESSION['applicant_document_success']
            );

            $this->view('applicant/documents', [
                'title' => 'Upload Requirements - AIS',
                'application' => $application,
                'applicantType' => $applicantType,
                'requiredDocuments' => $requiredDocuments,
                'uploadedDocuments' => $uploadedDocuments,
                'documentLabels' => $documentLabels,
                'csrfToken' => $_SESSION['applicant_document_csrf'],
                'errors' => is_array($errors) ? $errors : [],
                'success' => is_string($success) ? $success : ''
            ]);

        } catch (Throwable $e) {
            error_log(
                'Applicant Document Index Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to load the document upload page.');
        }
    }

    /**
     * Upload or replace one required document.
     */
    public function upload(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if ($userId <= 0) {
            http_response_code(403);
            exit('Unauthorized request.');
        }

        $submittedToken = $_POST['csrf_token'] ?? null;
        $sessionToken = $_SESSION['applicant_document_csrf'] ?? null;

        if (!$this->isValidCsrfToken(
            $submittedToken,
            $sessionToken
        )) {
            http_response_code(419);
            exit(
                'Invalid or expired form token. Please refresh the page.'
            );
        }

        // Reject malformed application IDs instead of casting arrays.
        $applicationId = $this->readPositiveInt(
            $_POST['application_id'] ?? null
        );

        if ($applicationId <= 0) {
            http_response_code(400);
            exit('Invalid application information.');
        }

        // Reject arrays and malformed document type values.
        $rawDocumentType = $_POST['document_type'] ?? null;

        if (!is_string($rawDocumentType)) {
            $this->redirectWithError(
                $applicationId,
                'Invalid document type.'
            );
        }

        $documentType = trim($rawDocumentType);

        try {
            // Verify application ownership.
            if (!$this->documents->applicantOwnsApplication(
                $applicationId,
                $userId
            )) {
                http_response_code(404);
                exit('Application not found.');
            }

            $application = $this->applicant->findApplication(
                $applicationId
            );

            if (!$application) {
                http_response_code(404);
                exit('Application not found.');
            }

            // Only Draft and Returned applications may upload documents.
            if (!$this->canEditDocuments($application)) {
                http_response_code(403);
                exit(
                    'This application is not available for document uploads.'
                );
            }

            // Validate document type.
            if (!isset(self::DOCUMENT_LABELS[$documentType])) {
                $this->redirectWithError(
                    $applicationId,
                    'Invalid document type.'
                );
            }

            // Verify that the document is required for this applicant type.
            if (!$this->documents->isRequiredForApplication(
                $applicationId,
                $documentType
            )) {
                $this->redirectWithError(
                    $applicationId,
                    'This document is not required for your applicant type.'
                );
            }

            // Only missing or rejected documents may be uploaded.
            if (!$this->documents->canUpload(
                $applicationId,
                $documentType
            )) {
                $this->redirectWithError(
                    $applicationId,
                    'This document cannot be replaced because it is already pending review or approved.'
                );
            }

            // Validate uploaded file structure.
            if (
                !isset($_FILES['document']) ||
                !is_array($_FILES['document'])
            ) {
                $this->redirectWithError(
                    $applicationId,
                    'Please select a file.'
                );
            }

            $file = $_FILES['document'];

            $validation = $this->documents->validateUpload($file);

            if (
                !is_array($validation) ||
                empty($validation['valid'])
            ) {
                $message = is_array($validation)
                    && isset($validation['message'])
                    && is_string($validation['message'])
                    ? $validation['message']
                    : 'Invalid uploaded file.';

                $this->redirectWithError(
                    $applicationId,
                    $message
                );
            }

            // Ensure the validated extension and MIME type exist.
            if (
                !isset($validation['extension'], $validation['mime_type']) ||
                !is_string($validation['extension']) ||
                !is_string($validation['mime_type'])
            ) {
                $this->redirectWithError(
                    $applicationId,
                    'Invalid uploaded file.'
                );
            }

            // Prepare private storage directory.
            $uploadDirectory = BASE_PATH
                . '/storage/applicant_documents';

            if (
                !is_dir($uploadDirectory) &&
                !mkdir($uploadDirectory, 0750, true) &&
                !is_dir($uploadDirectory)
            ) {
                error_log(
                    'Unable to create applicant document directory.'
                );

                $this->redirectWithError(
                    $applicationId,
                    'Unable to prepare the upload directory.'
                );
            }

            if (!is_writable($uploadDirectory)) {
                $this->redirectWithError(
                    $applicationId,
                    'The upload directory is not available.'
                );
            }

            /*
             * Generate stored filename and replacement CSRF token
             * before moving the uploaded file or inserting the DB row.
             */
            $storedFilename = bin2hex(random_bytes(24))
                . '.' . $validation['extension'];

            $newCsrfToken = bin2hex(random_bytes(32));

            $destination = $uploadDirectory
                . DIRECTORY_SEPARATOR
                . $storedFilename;

            // Move uploaded file into private storage.
            if (!move_uploaded_file(
                $file['tmp_name'],
                $destination
            )) {
                $this->redirectWithError(
                    $applicationId,
                    'Unable to save the uploaded file.'
                );
            }

            /*
             * Only database creation is inside this cleanup block.
             * If insertion fails, remove the physical file.
             */
            try {
                $newDocumentId = $this->documents->create(
                    $applicationId,
                    $documentType,
                    basename((string) $file['name']),
                    $storedFilename,
                    $validation['mime_type'],
                    (int) $file['size']
                );

                if (!is_int($newDocumentId) || $newDocumentId <= 0) {
                    throw new RuntimeException(
                        'Document record was not created.'
                    );
                }

            } catch (Throwable $e) {
                if (is_file($destination) && !unlink($destination)) {
                    error_log(
                        'Unable to remove uploaded file after database failure: '
                        . $destination
                    );
                }

                throw $e;
            }

            // Record activity after successful database insertion.
            $this->recordApplicantDocumentAudit(
                $userId,
                'UPLOAD',
                'Applicant Documents',
                'Uploaded document: '
                . self::DOCUMENT_LABELS[$documentType]
                . ', Application ID: ' . $applicationId
                . ', Document ID: ' . $newDocumentId
            );

            $_SESSION['applicant_document_success'] =
                'Document uploaded successfully. Your latest file is now pending Registrar review.';

            // Rotate the upload CSRF token after successful upload.
            $_SESSION['applicant_document_csrf'] = $newCsrfToken;

            header(
                'Location: /AIS/applicant-portal/application/documents?id='
                . $applicationId
            );
            exit;

        } catch (Throwable $e) {
            // Log technical details privately; never expose them to applicants.
            error_log(
                'Applicant Document Upload Error: ' . $e->getMessage()
            );

            $this->redirectWithError(
                $applicationId,
                'Unable to upload your document. Please check the file and try again.'
            );
        }
    }

    /**
     * Record applicant document activity.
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
                ?? 'Applicant'
            );

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                $module,
                $description
            );

        } catch (Throwable $e) {
            error_log(
                'Applicant Document Audit Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Redirect back to document upload page with an error.
     */
    private function redirectWithError(
        int $applicationId,
        string $message
    ): void {
        $_SESSION['applicant_document_errors'] = [$message];

        header(
            'Location: /AIS/applicant-portal/application/documents?id='
            . $applicationId
        );
        exit;
    }
}
