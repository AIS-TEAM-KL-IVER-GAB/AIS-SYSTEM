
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

        return in_array($type, ['first_year', 'transferee'], true)
            ? $type
            : false;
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
        if (!in_array($documentType, self::REQUIRED_DOCUMENTS, true)) {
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
     * Missing, pending, and rejected documents may be uploaded.
     * Approved documents cannot be replaced.
     */
    public function canUpload(
        int $applicationId,
        string $documentType
    ): bool {
        if (
            !in_array($documentType, self::REQUIRED_DOCUMENTS, true) ||
            !$this->isRequiredForApplication(
                $applicationId,
                $documentType
            )
        ) {
            return false;
        }

        $latest = $this->findByType($applicationId, $documentType);

        if ($latest === false) {
            return true;
        }

        return in_array(
            $latest['document_status'],
            ['pending', 'rejected'],
            true
        );
    }

    /**
     * Validate an uploaded file.
     */
    public function validateUpload(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return [
                'valid' => false,
                'message' => 'Invalid upload.'
            ];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [
                'valid' => false,
                'message' => 'File upload failed. Please try again.'
            ];
        }

        if (
            !isset($file['size']) ||
            $file['size'] <= 0 ||
            $file['size'] > self::MAX_FILE_SIZE
        ) {
            return [
                'valid' => false,
                'message' => 'File must not exceed 5 MB.'
            ];
        }

        if (
            empty($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            return [
                'valid' => false,
                'message' => 'Invalid uploaded file.'
            ];
        }

        $extension = strtolower(
            pathinfo($file['name'] ?? '', PATHINFO_EXTENSION)
        );

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (
            !isset(self::ALLOWED_MIMES[$mime]) ||
            !in_array($extension, self::ALLOWED_MIMES[$mime], true)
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
        if (!$this->isRequiredForApplication(
            $applicationId,
            $documentType
        )) {
            throw new InvalidArgumentException(
                'This document is not required for this application.'
            );
        }

        if (!$this->canUpload($applicationId, $documentType)) {
            throw new RuntimeException(
                'This document has already been approved or cannot be replaced.'
            );
        }

        $stmt = $this->db->prepare("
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

        $stmt->execute([
            $applicationId,
            $documentType,
            $originalFilename,
            $storedFilename,
            $mimeType,
            $fileSize
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Check whether every required latest document is approved.
     */
    public function areAllDocumentsApproved(int $applicationId): bool
    {
        $applicantType = $this->getApplicationType($applicationId);

        if ($applicantType === false) {
            return false;
        }

        $requiredDocuments = $this->getRequiredDocuments($applicantType);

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

        $stmt->execute([$applicationId, $applicationId]);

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
