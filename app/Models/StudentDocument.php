
<?php

class StudentDocument
{
    private PDO $db;

    private const REQUIRED_DOCUMENTS = [
        'birth_certificate',
        'form_138',
        'good_moral',
        'transfer_credentials',
        'id_picture',
    ];

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get all required document types.
     */
    public function getRequiredDocuments(): array
    {
        return self::REQUIRED_DOCUMENTS;
    }

    /**
     * Save a new student document upload.
     */
    public function create(array $data): int
    {
        $enrollmentId = filter_var(
            $data['enrollment_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $documentType = $data['document_type'] ?? null;
        $originalFilename = $data['original_filename'] ?? null;
        $storedFilename = $data['stored_filename'] ?? null;
        $mimeType = $data['mime_type'] ?? null;

        $fileSize = filter_var(
            $data['file_size'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 1,
                'max_range' => 5 * 1024 * 1024
            ]]
        );

        if ($enrollmentId === false) {
            throw new RuntimeException('Invalid enrollment ID.');
        }

        if (
            !is_string($documentType) ||
            !in_array(
                $documentType,
                self::REQUIRED_DOCUMENTS,
                true
            )
        ) {
            throw new RuntimeException('Invalid document type.');
        }

        if (
            !is_string($originalFilename) ||
            trim($originalFilename) === '' ||
            strlen($originalFilename) > 255 ||
            basename($originalFilename) !== $originalFilename ||
            preg_match('/[\x00-\x1F\x7F]/', $originalFilename)
        ) {
            throw new RuntimeException('Invalid original filename.');
        }

        if (
            !is_string($storedFilename) ||
            !preg_match(
                '/\A[a-f0-9]{32}\.(pdf|jpg|jpeg|png)\z/',
                $storedFilename
            )
        ) {
            throw new RuntimeException('Invalid stored filename.');
        }

        $allowedMimes = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
        ];

        if (
            !is_string($mimeType) ||
            !isset($allowedMimes[$mimeType])
        ) {
            throw new RuntimeException('Invalid document MIME type.');
        }

        $extension = strtolower(
            pathinfo($storedFilename, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, $allowedMimes[$mimeType], true)) {
            throw new RuntimeException(
                'Document MIME type and extension do not match.'
            );
        }

        if (
            $documentType === 'id_picture' &&
            !in_array($mimeType, ['image/jpeg', 'image/png'], true)
        ) {
            throw new RuntimeException(
                'The ID picture must be a JPG or PNG image.'
            );
        }

        if ($fileSize === false) {
            throw new RuntimeException('Invalid document file size.');
        }

        $sql = "
            INSERT INTO student_documents (
                enrollment_id,
                document_type,
                original_filename,
                stored_filename,
                mime_type,
                file_size,
                document_status
            ) VALUES (
                :enrollment_id,
                :document_type,
                :original_filename,
                :stored_filename,
                :mime_type,
                :file_size,
                'pending'
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':enrollment_id' => $enrollmentId,
            ':document_type' => $documentType,
            ':original_filename' => $originalFilename,
            ':stored_filename' => $storedFilename,
            ':mime_type' => $mimeType,
            ':file_size' => $fileSize,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Get latest student document for each document type.
     */
    public function getLatestDocuments(int $enrollmentId): array
    {
        if ($enrollmentId <= 0) {
            return [];
        }

        $sql = "
            SELECT sd.*
            FROM student_documents sd
            INNER JOIN (
                SELECT
                    document_type,
                    MAX(document_id) AS latest_document_id
                FROM student_documents
                WHERE enrollment_id = :enrollment_id
                GROUP BY document_type
            ) latest
                ON latest.latest_document_id = sd.document_id
            ORDER BY sd.document_type ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':enrollment_id' => $enrollmentId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get student document upload and review history.
     */
    public function getDocumentHistory(int $enrollmentId): array
    {
        if ($enrollmentId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                sd.*,
                dr.review_id,
                dr.reviewer_user_id,
                dr.review_status,
                dr.remarks,
                dr.reviewed_at
            FROM student_documents sd
            LEFT JOIN document_reviews dr
                ON dr.document_id = sd.document_id
            WHERE sd.enrollment_id = :enrollment_id
            ORDER BY
                sd.document_type ASC,
                sd.document_id DESC,
                dr.reviewed_at DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':enrollment_id' => $enrollmentId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get latest applicant document for each document type.
     */
    public function getLatestApplicantDocuments(
        int $applicationId
    ): array {
        if ($applicationId <= 0) {
            return [];
        }

        $sql = "
            SELECT ad.*
            FROM applicant_documents ad
            INNER JOIN (
                SELECT
                    document_type,
                    MAX(document_id) AS latest_document_id
                FROM applicant_documents
                WHERE application_id = :application_id
                GROUP BY document_type
            ) latest
                ON latest.latest_document_id = ad.document_id
            ORDER BY ad.document_type ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':application_id' => $applicationId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get applicant document upload and review history.
     */
    public function getApplicantDocumentHistory(
        int $applicationId
    ): array {
        if ($applicationId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                ad.*,
                r.review_id,
                r.reviewer_user_id,
                r.review_status,
                r.remarks,
                r.reviewed_at,
                u.username AS reviewer_username
            FROM applicant_documents ad
            LEFT JOIN applicant_document_reviews r
                ON r.document_id = ad.document_id
            LEFT JOIN users u
                ON u.user_id = r.reviewer_user_id
            WHERE ad.application_id = :application_id
            ORDER BY
                ad.document_type ASC,
                ad.document_id DESC,
                r.review_id DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':application_id' => $applicationId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check whether all five latest student uploads are approved.
     */
    public function hasAllRequiredDocumentsApproved(
        int $enrollmentId
    ): bool {
        if ($enrollmentId <= 0) {
            return false;
        }

        $documents = $this->getLatestDocuments($enrollmentId);

        $latestStatuses = [];

        foreach ($documents as $document) {
            $latestStatuses[$document['document_type']] =
                $document['document_status'];
        }

        foreach (self::REQUIRED_DOCUMENTS as $type) {
            if (($latestStatuses[$type] ?? null) !== 'approved') {
                return false;
            }
        }

        return true;
    }

    /**
     * Review a student enrollment document.
     *
     * Only the latest pending upload can be reviewed.
     */
    public function review(
        int $documentId,
        int $reviewerUserId,
        string $status,
        ?string $remarks = null
    ): bool {
        if ($documentId <= 0) {
            throw new RuntimeException('Invalid document ID.');
        }

        if ($reviewerUserId <= 0) {
            throw new RuntimeException('Invalid reviewer ID.');
        }

        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Invalid document review status.');
        }

        $remarks = trim((string) $remarks);

        if (mb_strlen($remarks) > 2000) {
            throw new RuntimeException(
                'Remarks must not exceed 2000 characters.'
            );
        }

        if ($status === 'rejected' && $remarks === '') {
            throw new RuntimeException(
                'Remarks are required when rejecting a document.'
            );
        }

        try {
            $this->db->beginTransaction();

            // Lock the document record.
            $stmt = $this->db->prepare("
                SELECT
                    document_id,
                    enrollment_id,
                    document_type,
                    document_status
                FROM student_documents
                WHERE document_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$documentId]);

            $document = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$document) {
                throw new RuntimeException('Document not found.');
            }

            // Only pending documents can be reviewed.
            if ($document['document_status'] !== 'pending') {
                throw new RuntimeException(
                    'This document has already been reviewed.'
                );
            }

            // Verify that this is the latest uploaded version.
            $latestStmt = $this->db->prepare("
                SELECT MAX(document_id)
                FROM student_documents
                WHERE enrollment_id = ?
                  AND document_type = ?
            ");

            $latestStmt->execute([
                (int) $document['enrollment_id'],
                $document['document_type'],
            ]);

            $latestDocumentId = (int) $latestStmt->fetchColumn();

            if ($latestDocumentId !== $documentId) {
                throw new RuntimeException(
                    'This document is an old upload. Only the latest uploaded document can be reviewed.'
                );
            }

            // Update only a document that is still pending.
            $update = $this->db->prepare("
                UPDATE student_documents
                SET document_status = ?
                WHERE document_id = ?
                  AND document_status = 'pending'
            ");

            $update->execute([
                $status,
                $documentId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The document could not be reviewed. Please refresh and try again.'
                );
            }

            // Record review history in the same transaction.
            $insert = $this->db->prepare("
                INSERT INTO document_reviews (
                    document_id,
                    reviewer_user_id,
                    review_status,
                    remarks
                ) VALUES (?, ?, ?, ?)
            ");

            $insert->execute([
                $documentId,
                $reviewerUserId,
                $status,
                $remarks !== '' ? $remarks : null,
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Find a student document belonging to a specific student account.
     */
    public function findForStudent(
        int $documentId,
        int $userId
    ): array|false {
        if ($documentId <= 0 || $userId <= 0) {
            return false;
        }

        $sql = "
            SELECT
                sd.*,
                e.enrollment_status
            FROM student_documents sd
            INNER JOIN enrollments e
                ON e.enrollment_id = sd.enrollment_id
            INNER JOIN students s
                ON s.student_id = e.student_id
            WHERE sd.document_id = :document_id
              AND s.user_id = :user_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':document_id' => $documentId,
            ':user_id' => $userId,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get pending latest student enrollment documents.
     */
    public function getPendingReviewQueue(): array
    {
        $sql = "
            SELECT
                sd.document_id,
                sd.enrollment_id,
                sd.document_type,
                sd.original_filename,
                sd.mime_type,
                sd.file_size,
                sd.document_status,
                sd.uploaded_at,

                e.enrollment_status,

                s.student_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,

                sec.section_code,
                sec.year_level

            FROM student_documents sd

            INNER JOIN enrollments e
                ON e.enrollment_id = sd.enrollment_id

            INNER JOIN students s
                ON s.student_id = e.student_id

            LEFT JOIN sections sec
                ON sec.section_id = e.section_id

            INNER JOIN (
                SELECT
                    enrollment_id,
                    document_type,
                    MAX(document_id) AS latest_document_id
                FROM student_documents
                GROUP BY enrollment_id, document_type
            ) latest
                ON latest.latest_document_id = sd.document_id

            WHERE sd.document_status = 'pending'

            ORDER BY
                sd.uploaded_at ASC,
                s.last_name ASC,
                s.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a student document for authorized Registrar review.
     */
    public function find(int $documentId): array|false
    {
        if ($documentId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT *
            FROM student_documents
            WHERE document_id = :document_id
            LIMIT 1
        ");

        $stmt->execute([
            ':document_id' => $documentId,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
