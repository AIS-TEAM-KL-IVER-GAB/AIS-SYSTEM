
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
            ':enrollment_id' => $data['enrollment_id'],
            ':document_type' => $data['document_type'],
            ':original_filename' => $data['original_filename'],
            ':stored_filename' => $data['stored_filename'],
            ':mime_type' => $data['mime_type'],
            ':file_size' => $data['file_size'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Get latest student document for each document type.
     */
    public function getLatestDocuments(int $enrollmentId): array
    {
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
     *
     * Applicant documents are stored separately from
     * student enrollment documents.
     */
    public function getLatestApplicantDocuments(
        int $applicationId
    ): array {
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
     *
     * This method is retained for the legacy enrollment workflow.
     */
    public function hasAllRequiredDocumentsApproved(
        int $enrollmentId
    ): bool {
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
     */
    public function review(
        int $documentId,
        int $reviewerUserId,
        string $status,
        ?string $remarks = null
    ): bool {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }

        $remarks = trim((string) $remarks);

        if ($status === 'rejected' && $remarks === '') {
            throw new RuntimeException(
                'Remarks are required when rejecting a document.'
            );
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT
                    document_id,
                    enrollment_id,
                    document_type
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

            $update = $this->db->prepare("
                UPDATE student_documents
                SET document_status = ?
                WHERE document_id = ?
            ");

            $update->execute([
                $status,
                $documentId,
            ]);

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
