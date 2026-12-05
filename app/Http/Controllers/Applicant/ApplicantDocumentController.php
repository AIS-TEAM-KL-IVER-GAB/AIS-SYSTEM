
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
     * Check whether the application allows document uploads.
     *
     * Draft and Returned applications may upload or replace documents.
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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $applicationId = (int) ($_GET['id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        if (
            $applicationId <= 0 ||
            !$this->documents->applicantOwnsApplication(
                $applicationId,
                $userId
            )
        ) {
            http_response_code(404);
            exit('Application not found.');
        }

        try {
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

            $applicantType = $application['applicant_type'] ?? 'first_year';

            $requiredDocuments = $this->documents->getRequiredDocuments(
                $applicantType
            );

            if (empty($_SESSION['applicant_document_csrf'])) {
                $_SESSION['applicant_document_csrf'] =
                    bin2hex(random_bytes(32));
            }

            $uploadedDocuments = $this->documents->getByApplication(
                $applicationId
            );

            // Show only the document types required for this applicant.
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
                'errors' => $errors,
                'success' => $success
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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $documentType = trim(
            (string) ($_POST['document_type'] ?? '')
        );

        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['applicant_document_csrf'] ?? '';

        // CSRF validation.
        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit(
                'Invalid or expired form token. Please refresh the page.'
            );
        }

        // Verify application ownership.
        if (
            $applicationId <= 0 ||
            !$this->documents->applicantOwnsApplication(
                $applicationId,
                $userId
            )
        ) {
            http_response_code(404);
            exit('Application not found.');
        }

        try {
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

            // Missing, pending, and rejected documents may be uploaded.
            // Approved documents cannot be replaced.
            if (!$this->documents->canUpload(
                $applicationId,
                $documentType
            )) {
                $this->redirectWithError(
                    $applicationId,
                    'This document has already been approved and cannot be replaced.'
                );
            }

            // Check uploaded file.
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

            if (!$validation['valid']) {
                $this->redirectWithError(
                    $applicationId,
                    $validation['message']
                );
            }

            // Store files outside the public directory.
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

            $storedFilename = bin2hex(random_bytes(24))
                . '.' . $validation['extension'];

            $destination = $uploadDirectory
                . '/' . $storedFilename;

            if (!move_uploaded_file(
                $file['tmp_name'],
                $destination
            )) {
                $this->redirectWithError(
                    $applicationId,
                    'Unable to save the uploaded file.'
                );
            }

            try {
                $newDocumentId = $this->documents->create(
                    $applicationId,
                    $documentType,
                    basename($file['name']),
                    $storedFilename,
                    $validation['mime_type'],
                    (int) $file['size']
                );

                if ($newDocumentId <= 0) {
                    throw new RuntimeException(
                        'Document record was not created.'
                    );
                }

                $this->recordApplicantDocumentAudit(
                    $userId,
                    'UPLOAD',
                    'Applicant Documents',
                    'Uploaded document: '
                    . (self::DOCUMENT_LABELS[$documentType] ?? $documentType)
                    . ', Application ID: ' . $applicationId
                    . ', Document ID: ' . $newDocumentId
                );

                $_SESSION['applicant_document_success'] =
                    'Document uploaded successfully. Your latest file is now pending Registrar review.';

                // Rotate the upload CSRF token after successful upload.
                $_SESSION['applicant_document_csrf'] =
                    bin2hex(random_bytes(32));

                header(
                    'Location: /AIS/applicant-portal/application/documents?id='
                    . $applicationId
                );
                exit;

            } catch (Throwable $e) {
                // Remove the physical file if its database record failed.
                if (is_file($destination)) {
                    unlink($destination);
                }

                throw $e;
            }

        } catch (RuntimeException $e) {
            error_log(
                'Applicant Document Upload Error: ' . $e->getMessage()
            );

            $this->redirectWithError(
                $applicationId,
                $e->getMessage()
            );

        } catch (Throwable $e) {
            error_log(
                'Applicant Document Upload Error: ' . $e->getMessage()
            );

            $this->redirectWithError(
                $applicationId,
                'Unable to save document information. Please try again.'
            );
        }
    }

    /**
     * Redirect back to document upload page with an error.
     */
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

        } catch (\Throwable $e) {
            error_log(
                'Applicant Document Audit Error: '
                . $e->getMessage()
            );
        }
    }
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


