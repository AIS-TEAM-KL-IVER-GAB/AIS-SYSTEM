
<?php

class ApplicantDocument
{
    private PDO $db;

    private const REQUIRED_DOCUMENTS = [
        'birth_certificate',
        'form_138',
        'good_moral',
        'transfer_credentials',
        'id_picture',
    ];

    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_MIMES = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ];

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get required documents according to applicant type.
     */
    public function getRequiredDocuments(
        string $applicantType = 'first_year'
    ): array {
        if ($applicantType === 'transferee') {
            return self::REQUIRED_DOCUMENTS;
        }

        if ($applicantType !== 'first_year') {
            return [];
        }

        return array_values(array_filter(
            self::REQUIRED_DOCUMENTS,
            static fn ($document) =>
                $document !== 'transfer_credentials'
        ));
    }

    /**
     * Get application applicant type.
     */
    public function getApplicationType(int $applicationId): string|false
    {
        if ($applicationId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT applicant_type
            FROM applicant_applications
            WHERE application_id = ?
            LIMIT 1
        ");

        $stmt->execute([$applicationId]);

        $type = $stmt->fetchColumn();

        if ($type === false) {
            return false;
        }

        return in_array(
            $type,
            ['first_year', 'transferee'],
            true
        ) ? $type : false;
    }

    /**
     * Check whether a document is required for this application.
     */
    public function isRequiredForApplication(
        int $applicationId,
        string $documentType
    ): bool {
        $applicantType = $this->getApplicationType($applicationId);

        if ($applicantType === false) {
            return false;
        }

        return in_array(
            $documentType,
            $this->getRequiredDocuments($applicantType),
            true
        );
    }

    /**
     * Get all uploaded documents.
     * Newest records appear first.
     */
    public function getByApplication(int $applicationId): array
    {
        if ($applicationId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT *
            FROM applicant_documents
            WHERE application_id = ?
            ORDER BY document_id DESC, uploaded_at DESC
        ");

        $stmt->execute([$applicationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get the latest uploaded version of a document type.
     */
    public function findByType(
        int $applicationId,
        string $documentType
    ): array|false {
        if (
            $applicationId <= 0 ||
            !in_array($documentType, self::REQUIRED_DOCUMENTS, true)
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT *
            FROM applicant_documents
            WHERE application_id = ?
              AND document_type = ?
            ORDER BY document_id DESC, uploaded_at DESC
            LIMIT 1
        ");

        $stmt->execute([$applicationId, $documentType]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check whether applicant owns the application.
     */
    public function applicantOwnsApplication(
        int $applicationId,
        int $userId
    ): bool {
        if ($applicationId <= 0 || $userId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM applicant_applications aa
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            WHERE aa.application_id = ?
              AND ap.user_id = ?
        ");

        $stmt->execute([$applicationId, $userId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Check whether another upload is allowed.
     *
     * Only draft and returned applications may upload.
     * Missing or rejected documents may be uploaded.
     * Pending and approved documents cannot be replaced.
     *
     * The create() method performs the authoritative check
     * inside a transaction.
     */
    public function canUpload(
        int $applicationId,
        string $documentType
    ): bool {
        if (
            $applicationId <= 0 ||
            !in_array($documentType, self::REQUIRED_DOCUMENTS, true)
        ) {
            return false;
        }

        $applicationStmt = $this->db->prepare("
            SELECT application_status
            FROM applicant_applications
            WHERE application_id = ?
            LIMIT 1
        ");

        $applicationStmt->execute([$applicationId]);

        $applicationStatus = $applicationStmt->fetchColumn();

        if (
            !in_array(
                $applicationStatus,
                ['draft', 'returned'],
                true
            )
        ) {
            return false;
        }

        if (
            !$this->isRequiredForApplication(
                $applicationId,
                $documentType
            )
        ) {
            return false;
        }

        $latest = $this->findByType(
            $applicationId,
            $documentType
        );

        if ($latest === false) {
            return true;
        }

        return $latest['document_status'] === 'rejected';
    }

    /**
     * Validate an uploaded file.
     */
    public function validateUpload(array $file): array
    {
        if (
            !isset($file['error']) ||
            !is_int($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            return [
                'valid' => false,
                'message' => 'Invalid upload. Please try again.'
            ];
        }

        if (
            !isset($file['size']) ||
            !is_numeric($file['size']) ||
            (int) $file['size'] <= 0 ||
            (int) $file['size'] > self::MAX_FILE_SIZE
        ) {
            return [
                'valid' => false,
                'message' => 'File must not exceed 5 MB.'
            ];
        }

        if (
            !isset($file['tmp_name']) ||
            !is_string($file['tmp_name']) ||
            $file['tmp_name'] === '' ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            return [
                'valid' => false,
                'message' => 'Invalid uploaded file.'
            ];
        }

        $originalName = $file['name'] ?? '';

        if (
            !is_string($originalName) ||
            $originalName === ''
        ) {
            return [
                'valid' => false,
                'message' => 'Invalid filename.'
            ];
        }

        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (
            !is_string($mime) ||
            !isset(self::ALLOWED_MIMES[$mime]) ||
            !in_array(
                $extension,
                self::ALLOWED_MIMES[$mime],
                true
            )
        ) {
            return [
                'valid' => false,
                'message' => 'Only PDF, JPG, JPEG, and PNG files are allowed.'
            ];
        }

        return [
            'valid' => true,
            'mime_type' => $mime,
            'extension' => $extension
        ];
    }

    /**
     * Save uploaded document metadata.
     *
     * Application is locked first to serialize uploads,
     * document reviews, and application approval.
     *
     * Previous uploads are retained as history.
     * The newest document_id becomes the current version.
     */
    public function create(
        int $applicationId,
        string $documentType,
        string $originalFilename,
        string $storedFilename,
        string $mimeType,
        int $fileSize
    ): int {
        if ($applicationId <= 0) {
            throw new InvalidArgumentException(
                'Invalid application.'
            );
        }

        if (
            !in_array($documentType, self::REQUIRED_DOCUMENTS, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid document type.'
            );
        }

        $originalFilename = basename($originalFilename);

        if (
            $originalFilename === '' ||
            strlen($originalFilename) > 255
        ) {
            throw new InvalidArgumentException(
                'Invalid original filename.'
            );
        }

        if (
            !preg_match(
                '/\A[a-f0-9]{48}\.(pdf|jpg|jpeg|png)\z/D',
                $storedFilename
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid stored filename.'
            );
        }

        if (
            $fileSize <= 0 ||
            $fileSize > self::MAX_FILE_SIZE
        ) {
            throw new InvalidArgumentException(
                'Invalid document file size.'
            );
        }

        $extension = strtolower(
            pathinfo($storedFilename, PATHINFO_EXTENSION)
        );

        if (
            !isset(self::ALLOWED_MIMES[$mimeType]) ||
            !in_array(
                $extension,
                self::ALLOWED_MIMES[$mimeType],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Document MIME type and extension do not match.'
            );
        }

        if (
            $documentType === 'id_picture' &&
            !in_array(
                $mimeType,
                ['image/jpeg', 'image/png'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'The ID picture must be a JPG or PNG image.'
            );
        }

        if ($this->db->inTransaction()) {
            throw new RuntimeException(
                'Document upload cannot start inside another transaction.'
            );
        }

        try {
            $this->db->beginTransaction();

            /*
             * Lock the application first.
             * This follows the same lock order required by
             * document review and application approval.
             */
            $applicationStmt = $this->db->prepare("
                SELECT
                    application_id,
                    applicant_type,
                    application_status
                FROM applicant_applications
                WHERE application_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $applicationStmt->execute([$applicationId]);

            $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException(
                    'Applicant application not found.'
                );
            }

            if (!in_array(
                $application['application_status'],
                ['draft', 'returned'],
                true
            )) {
                throw new RuntimeException(
                    'This application is not available for document upload.'
                );
            }

            $applicantType = $application['applicant_type'];

            if (!in_array(
                $applicantType,
                ['first_year', 'transferee'],
                true
            )) {
                throw new RuntimeException(
                    'Invalid applicant type.'
                );
            }

            if (!in_array(
                $documentType,
                $this->getRequiredDocuments($applicantType),
                true
            )) {
                throw new InvalidArgumentException(
                    'This document is not required for this application.'
                );
            }

            /*
             * Lock the latest document after locking the application.
             */
            $latestStmt = $this->db->prepare("
                SELECT
                    document_id,
                    document_status
                FROM applicant_documents
                WHERE application_id = ?
                  AND document_type = ?
                ORDER BY document_id DESC
                LIMIT 1
                FOR UPDATE
            ");

            $latestStmt->execute([
                $applicationId,
                $documentType
            ]);

            $latest = $latestStmt->fetch(PDO::FETCH_ASSOC);

            /*
             * A new upload is allowed only when there is no
             * previous document or the latest one was rejected.
             */
            if (
                $latest &&
                $latest['document_status'] !== 'rejected'
            ) {
                throw new RuntimeException(
                    'This document is pending or already approved and cannot be replaced.'
                );
            }

            $insert = $this->db->prepare("
                INSERT INTO applicant_documents (
                    application_id,
                    document_type,
                    original_filename,
                    stored_filename,
                    mime_type,
                    file_size,
                    document_status
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");

            $insert->execute([
                $applicationId,
                $documentType,
                $originalFilename,
                $storedFilename,
                $mimeType,
                $fileSize
            ]);

            $documentId = (int) $this->db->lastInsertId();

            if ($documentId <= 0) {
                throw new RuntimeException(
                    'Document record was not created.'
                );
            }

            $this->db->commit();

            return $documentId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Check whether every required latest document is approved.
     */
    public function areAllDocumentsApproved(int $applicationId): bool
    {
        if ($applicationId <= 0) {
            return false;
        }

        $applicantType = $this->getApplicationType($applicationId);

        if ($applicantType === false) {
            return false;
        }

        $requiredDocuments = $this->getRequiredDocuments(
            $applicantType
        );

        if ($requiredDocuments === []) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT
                d.document_type,
                d.document_status
            FROM applicant_documents d
            INNER JOIN (
                SELECT
                    document_type,
                    MAX(document_id) AS latest_id
                FROM applicant_documents
                WHERE application_id = ?
                GROUP BY document_type
            ) latest
                ON latest.latest_id = d.document_id
            WHERE d.application_id = ?
        ");

        $stmt->execute([
            $applicationId,
            $applicationId
        ]);

        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $latestStatuses = [];

        foreach ($documents as $document) {
            $latestStatuses[$document['document_type']] =
                $document['document_status'];
        }

        foreach ($requiredDocuments as $required) {
            if (
                !isset($latestStatuses[$required]) ||
                $latestStatuses[$required] !== 'approved'
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Find a document only if it belongs to the given user.
     */
    public function findOwnedDocument(
        int $documentId,
        int $userId
    ): array|false {
        if ($documentId <= 0 || $userId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT
                ad.document_id,
                ad.application_id,
                ad.original_filename,
                ad.stored_filename,
                ad.mime_type,
                ad.file_size,
                ad.document_status,
                ad.uploaded_at
            FROM applicant_documents ad
            INNER JOIN applicant_applications aa
                ON aa.application_id = ad.application_id
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            WHERE ad.document_id = ?
              AND ap.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $documentId,
            $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
