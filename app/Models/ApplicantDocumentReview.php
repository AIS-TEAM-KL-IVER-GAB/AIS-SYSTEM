<?php

class ApplicantDocumentReview
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Record an application status change.
     * This method must run inside an active database transaction.
     */
    private function recordApplicationHistory(
        int $applicationId,
        ?string $previousStatus,
        string $newStatus,
        int $changedBy,
        ?string $remarks = null
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO applicant_application_history (
                application_id,
                previous_status,
                new_status,
                changed_by,
                remarks
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $applicationId,
            $previousStatus,
            $newStatus,
            $changedBy,
            $remarks
        ]);
    }

    /**
     * Get one row per applicant application.
     */
    public function getPendingApplicationQueue(): array
    {
        $sql = "
            SELECT
                aa.application_id,
                aa.application_number,
                aa.applicant_type,
                aa.application_status,
                aa.submitted_at,

                ap.applicant_id,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                ap.contact_number,

                u.email AS applicant_email,

                d.department_id,
                d.department_name,

                p.program_id,
                p.program_name,
                p.program_code,

                COALESCE(document_stats.uploaded_documents, 0)
                    AS uploaded_documents,

                COALESCE(document_stats.pending_documents, 0)
                    AS pending_documents,

                COALESCE(document_stats.approved_documents, 0)
                    AS approved_documents,

                COALESCE(document_stats.rejected_documents, 0)
                    AS rejected_documents,

                CASE
                    WHEN aa.applicant_type = 'transferee' THEN 5
                    ELSE 4
                END AS required_documents

            FROM applicant_applications aa

            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id

            INNER JOIN users u
                ON u.user_id = ap.user_id

            LEFT JOIN departments d
                ON d.department_id = aa.department_id

            LEFT JOIN programs p
                ON p.program_id = aa.program_id

            LEFT JOIN (
                SELECT
                    ad.application_id,

                    COUNT(*) AS uploaded_documents,

                    SUM(
                        CASE
                            WHEN ad.document_status = 'pending'
                            THEN 1 ELSE 0
                        END
                    ) AS pending_documents,

                    SUM(
                        CASE
                            WHEN ad.document_status = 'approved'
                            THEN 1 ELSE 0
                        END
                    ) AS approved_documents,

                    SUM(
                        CASE
                            WHEN ad.document_status = 'rejected'
                            THEN 1 ELSE 0
                        END
                    ) AS rejected_documents

                FROM applicant_documents ad

                INNER JOIN (
                    SELECT
                        application_id,
                        document_type,
                        MAX(document_id) AS latest_document_id
                    FROM applicant_documents
                    GROUP BY application_id, document_type
                ) latest
                    ON latest.latest_document_id = ad.document_id

                INNER JOIN applicant_applications app
                    ON app.application_id = ad.application_id

                WHERE (
                    app.applicant_type = 'transferee'
                    OR ad.document_type <> 'transfer_credentials'
                )

                GROUP BY ad.application_id

            ) document_stats
                ON document_stats.application_id = aa.application_id

            WHERE aa.application_status IN (
                'submitted',
                'under_review',
                'returned'
            )

            ORDER BY
                d.department_name ASC,
                ap.last_name ASC,
                ap.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find one application for Registrar document review.
     */
    public function getApplicationForReview(
        int $applicationId
    ): array|false {
        $stmt = $this->db->prepare("
            SELECT
                aa.application_id,
                aa.application_number,
                aa.applicant_type,
                aa.application_status,
                aa.submitted_at,
                aa.created_at,

                ap.applicant_id,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                ap.birth_date,
                ap.contact_number,
                ap.sex_at_birth,
                ap.birth_place,
                ap.civil_status,
                ap.citizenship,
                ap.region,
                ap.province,
                ap.city,
                ap.barangay,
                ap.house_lot_no,
                ap.street,
                ap.zip_code,

                u.email AS applicant_email,

                d.department_id,
                d.department_name,

                p.program_id,
                p.program_name,
                p.program_code

            FROM applicant_applications aa

            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id

            INNER JOIN users u
                ON u.user_id = ap.user_id

            LEFT JOIN departments d
                ON d.department_id = aa.department_id

            LEFT JOIN programs p
                ON p.program_id = aa.program_id

            WHERE aa.application_id = ?
            LIMIT 1
        ");

        $stmt->execute([$applicationId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get only the latest uploaded version of each required document.
     */
    public function getLatestApplicationDocuments(
        int $applicationId
    ): array {
        $stmt = $this->db->prepare("
            SELECT
                ad.document_id,
                ad.application_id,
                ad.document_type,
                ad.original_filename,
                ad.stored_filename,
                ad.mime_type,
                ad.file_size,
                ad.document_status,
                ad.uploaded_at

            FROM applicant_documents ad

            INNER JOIN applicant_applications aa
                ON aa.application_id = ad.application_id

            INNER JOIN (
                SELECT
                    application_id,
                    document_type,
                    MAX(document_id) AS latest_document_id
                FROM applicant_documents
                WHERE application_id = ?
                GROUP BY application_id, document_type
            ) latest
                ON latest.latest_document_id = ad.document_id

            WHERE ad.application_id = ?

              AND (
                  aa.applicant_type = 'transferee'
                  OR ad.document_type <> 'transfer_credentials'
              )

            ORDER BY
                CASE ad.document_type
                    WHEN 'birth_certificate' THEN 1
                    WHEN 'form_138' THEN 2
                    WHEN 'good_moral' THEN 3
                    WHEN 'transfer_credentials' THEN 4
                    WHEN 'id_picture' THEN 5
                    ELSE 6
                END ASC
        ");

        $stmt->execute([
            $applicationId,
            $applicationId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get pending latest applicant document uploads.
     */
    public function getPendingReviewQueue(): array
    {
        $sql = "
            SELECT
                ad.document_id,
                ad.application_id,
                ad.document_type,
                ad.original_filename,
                ad.stored_filename,
                ad.mime_type,
                ad.file_size,
                ad.document_status,
                ad.uploaded_at,

                aa.application_number,
                aa.applicant_type,
                aa.application_status,

                ap.applicant_id,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                ap.contact_number,

                u.email AS applicant_email,

                d.department_name,
                p.program_name

            FROM applicant_documents ad

            INNER JOIN applicant_applications aa
                ON aa.application_id = ad.application_id

            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id

            INNER JOIN users u
                ON u.user_id = ap.user_id

            LEFT JOIN departments d
                ON d.department_id = aa.department_id

            LEFT JOIN programs p
                ON p.program_id = aa.program_id

            INNER JOIN (
                SELECT
                    application_id,
                    document_type,
                    MAX(document_id) AS latest_document_id
                FROM applicant_documents
                GROUP BY application_id, document_type
            ) latest
                ON latest.latest_document_id = ad.document_id

            WHERE ad.document_status = 'pending'

              AND aa.application_status IN (
                  'submitted',
                  'under_review',
                  'returned'
              )

              AND (
                  aa.applicant_type = 'transferee'
                  OR ad.document_type <> 'transfer_credentials'
              )

            ORDER BY
                ad.uploaded_at ASC,
                ap.last_name ASC,
                ap.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find one applicant document.
     */
    public function find(int $documentId): array|false
    {
        $stmt = $this->db->prepare("
            SELECT
                ad.*,
                aa.application_number,
                aa.applicant_type,
                aa.application_status,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                u.email AS applicant_email

            FROM applicant_documents ad

            INNER JOIN applicant_applications aa
                ON aa.application_id = ad.application_id

            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id

            INNER JOIN users u
                ON u.user_id = ap.user_id

            WHERE ad.document_id = ?
            LIMIT 1
        ");

        $stmt->execute([$documentId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get review history for one applicant document.
     */
    public function getReviewHistory(int $documentId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                r.*,
                u.username,
                u.email AS reviewer_email

            FROM applicant_document_reviews r

            INNER JOIN users u
                ON u.user_id = r.reviewer_user_id

            WHERE r.document_id = ?

            ORDER BY r.review_id DESC
        ");

        $stmt->execute([$documentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all document upload versions and their review history.
     */
    public function getApplicationDocumentHistory(
        int $applicationId
    ): array {
        $stmt = $this->db->prepare("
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

            WHERE ad.application_id = ?

            ORDER BY
                ad.document_type ASC,
                ad.document_id DESC,
                r.review_id DESC
        ");

        $stmt->execute([$applicationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Approve or reject the latest uploaded applicant document.
     */
    public function review(
        int $documentId,
        int $reviewerUserId,
        string $status,
        ?string $remarks = null
    ): bool {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException(
                'Invalid document review status.'
            );
        }

        if ($documentId <= 0 || $reviewerUserId <= 0) {
            throw new InvalidArgumentException(
                'Invalid document or reviewer information.'
            );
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
                    application_id,
                    document_type,
                    document_status
                FROM applicant_documents
                WHERE document_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$documentId]);

            $document = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$document) {
                throw new RuntimeException(
                    'Applicant document not found.'
                );
            }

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

            $applicationStmt->execute([
                (int) $document['application_id']
            ]);

            $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException(
                    'Applicant application not found.'
                );
            }

            if (!in_array(
                $application['application_status'],
                ['submitted', 'under_review', 'returned'],
                true
            )) {
                throw new RuntimeException(
                    'This application is not available for document review.'
                );
            }

            $documentModel = new \ApplicantDocument();

            if (!$documentModel->isRequiredForApplication(
                (int) $document['application_id'],
                (string) $document['document_type']
            )) {
                throw new RuntimeException(
                    'This document is not required for this applicant type.'
                );
            }

            $latestStmt = $this->db->prepare("
                SELECT MAX(document_id)
                FROM applicant_documents
                WHERE application_id = ?
                  AND document_type = ?
            ");

            $latestStmt->execute([
                (int) $document['application_id'],
                $document['document_type']
            ]);

            $latestDocumentId = (int) $latestStmt->fetchColumn();

            if ($latestDocumentId !== $documentId) {
                throw new RuntimeException(
                    'This is an outdated document version. '
                    . 'Only the latest uploaded document can be reviewed.'
                );
            }

            if ($document['document_status'] !== 'pending') {
                throw new RuntimeException(
                    'This document has already been reviewed.'
                );
            }

            $update = $this->db->prepare("
                UPDATE applicant_documents
                SET document_status = ?
                WHERE document_id = ?
                  AND document_status = 'pending'
            ");

            $update->execute([
                $status,
                $documentId
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Document review could not be completed.'
                );
            }

            $insert = $this->db->prepare("
                INSERT INTO applicant_document_reviews (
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
                $remarks !== '' ? $remarks : null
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
     * Return an application for document correction.
     */
    public function returnForCorrection(
        int $applicationId,
        int $reviewerUserId,
        string $remarks
    ): bool {
        $remarks = trim($remarks);

        if ($applicationId <= 0 || $reviewerUserId <= 0) {
            throw new InvalidArgumentException(
                'Invalid application or reviewer information.'
            );
        }

        if ($remarks === '') {
            throw new RuntimeException(
                'Remarks are required when returning an application.'
            );
        }

        try {
            $this->db->beginTransaction();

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
                ['submitted', 'under_review'],
                true
            )) {
                throw new RuntimeException(
                    'Only submitted or under-review applications '
                    . 'can be returned for correction.'
                );
            }

            $rejectedStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM applicant_documents ad

                INNER JOIN (
                    SELECT
                        application_id,
                        document_type,
                        MAX(document_id) AS latest_document_id
                    FROM applicant_documents
                    WHERE application_id = ?
                    GROUP BY application_id, document_type
                ) latest
                    ON latest.latest_document_id = ad.document_id

                WHERE ad.application_id = ?
                  AND ad.document_status = 'rejected'
                  AND (
                      ? = 'transferee'
                      OR ad.document_type <> 'transfer_credentials'
                  )
            ");

            $rejectedStmt->execute([
                $applicationId,
                $applicationId,
                $application['applicant_type']
            ]);

            $rejectedCount = (int) $rejectedStmt->fetchColumn();

            if ($rejectedCount < 1) {
                throw new RuntimeException(
                    'This application cannot be returned because '
                    . 'there are no rejected latest required documents.'
                );
            }

            $update = $this->db->prepare("
                UPDATE applicant_applications
                SET
                    application_status = 'returned',
                    reviewed_by = ?,
                    reviewed_at = CURRENT_TIMESTAMP,
                    remarks = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE application_id = ?
                  AND application_status IN ('submitted', 'under_review')
            ");

            $update->execute([
                $reviewerUserId,
                $remarks,
                $applicationId
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Application could not be returned for correction.'
                );
            }

            // Record application status history in the same transaction.
            $this->recordApplicationHistory(
                $applicationId,
                (string) $application['application_status'],
                'returned',
                $reviewerUserId,
                $remarks
            );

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
     * Check whether all latest required documents are approved.
     */
    public function areAllDocumentsApproved(
        int $applicationId
    ): bool {
        $documentModel = new \ApplicantDocument();

        return $documentModel->areAllDocumentsApproved(
            $applicationId
        );
    }

        /**
     * Approve an applicant and convert the existing account
     * into a Student account.
     *
     * IMPORTANT:
     * This method does NOT create an enrollment record.
     * Section assignment is handled separately by the
     * Academic Administrator.
     */
    public function approveApplication(
        int $applicationId,
        int $reviewerUserId
    ): array {
        if ($applicationId <= 0 || $reviewerUserId <= 0) {
            throw new InvalidArgumentException(
                'Invalid application or reviewer information.'
            );
        }

        try {
            $this->db->beginTransaction();

            /*
             * Lock the application and retrieve applicant details.
             */
            $applicationStmt = $this->db->prepare("
                SELECT
                    aa.application_id,
                    aa.applicant_id,
                    aa.program_id,
                    aa.application_number,
                    aa.applicant_type,
                    aa.application_status,

                    ap.user_id,
                    ap.first_name,
                    ap.middle_name,
                    ap.last_name,
                    ap.birth_date,
                    ap.contact_number,

                    u.role_id,
                    u.account_status

                FROM applicant_applications aa

                INNER JOIN applicant_profiles ap
                    ON ap.applicant_id = aa.applicant_id

                INNER JOIN users u
                    ON u.user_id = ap.user_id

                WHERE aa.application_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $applicationStmt->execute([$applicationId]);

            $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException(
                    'Applicant application could not be found.'
                );
            }

            $userId = (int) $application['user_id'];

            /*
             * Check whether this application was already approved.
             */
            if ($application['application_status'] === 'approved') {
                $existingStmt = $this->db->prepare("
                    SELECT
                        student_id,
                        student_number,
                        email
                    FROM students
                    WHERE user_id = ?
                    LIMIT 1
                    FOR UPDATE
                ");

                $existingStmt->execute([$userId]);

                $existingStudent = $existingStmt->fetch(
                    PDO::FETCH_ASSOC
                );

                if (!$existingStudent) {
                    throw new RuntimeException(
                        'This application is marked approved, '
                        . 'but its Student record is missing. '
                        . 'Please investigate the existing records.'
                    );
                }

                $this->db->commit();

                return [
                    'already_approved' => true,
                    'student_id' => (int) $existingStudent['student_id'],
                    'student_number' => (string) $existingStudent['student_number'],
                    'institutional_email' => (string) $existingStudent['email'],
                    'enrollment_created' => false,
                    'enrollment_notice' =>
                        'No enrollment was created. '
                        . 'The student is awaiting Academic Administrator '
                        . 'section assignment.'
                ];
            }

            if (!in_array(
                $application['application_status'],
                ['submitted', 'under_review'],
                true
            )) {
                throw new RuntimeException(
                    'Only submitted or under-review applications '
                    . 'can be approved.'
                );
            }

            if (
                (string) $application['account_status'] !== 'active'
            ) {
                throw new RuntimeException(
                    'The applicant account is not active.'
                );
            }

            if ((int) $application['role_id'] !== 7) {
                throw new RuntimeException(
                    'The account is not registered as an Applicant.'
                );
            }

            /*
             * Verify all latest required documents.
             */
            $documentModel = new \ApplicantDocument();

            if (!$documentModel->areAllDocumentsApproved(
                $applicationId
            )) {
                throw new RuntimeException(
                    'Cannot approve this application. '
                    . 'All latest required documents must be approved first.'
                );
            }

            /*
             * Prevent duplicate Student records for this account.
             */
            $existingStudentStmt = $this->db->prepare("
                SELECT student_id, student_number
                FROM students
                WHERE user_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $existingStudentStmt->execute([$userId]);

            if ($existingStudentStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new RuntimeException(
                    'This applicant already has a Student record. '
                    . 'No duplicate Student account was created.'
                );
            }

            /*
             * Generate a unique student number.
             * Format: YYYY-######
             */
            $studentNumber = null;

            $numberCheck = $this->db->prepare("
                SELECT COUNT(*)
                FROM students
                WHERE student_number = ?
            ");

            for ($attempt = 0; $attempt < 20; $attempt++) {
                $candidate = date('Y')
                    . '-'
                    . str_pad(
                        (string) random_int(0, 999999),
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                $numberCheck->execute([$candidate]);

                if ((int) $numberCheck->fetchColumn() === 0) {
                    $studentNumber = $candidate;
                    break;
                }
            }

            if ($studentNumber === null) {
                throw new RuntimeException(
                    'Unable to generate a unique Student Number. '
                    . 'Please try again.'
                );
            }

            $institutionalEmail =
                $studentNumber . '@ais.edu.ph';

            /*
             * Create the Student record using the existing user account.
             */
            $insertStudent = $this->db->prepare("
                INSERT INTO students (
                    user_id,
                    program_id,
                    student_number,
                    first_name,
                    middle_name,
                    last_name,
                    birth_date,
                    email,
                    contact_number,
                    student_status
                ) VALUES (
                    :user_id,
                    :program_id,
                    :student_number,
                    :first_name,
                    :middle_name,
                    :last_name,
                    :birth_date,
                    :email,
                    :contact_number,
                    'regular'
                )
            ");

            $insertStudent->execute([
                ':user_id' => $userId,
                ':program_id' => (int) $application['program_id'],
                ':student_number' => $studentNumber,
                ':first_name' => $application['first_name'],
                ':middle_name' =>
                    ($application['middle_name'] ?? '') !== ''
                        ? $application['middle_name']
                        : null,
                ':last_name' => $application['last_name'],
                ':birth_date' =>
                    ($application['birth_date'] ?? '') !== ''
                        ? $application['birth_date']
                        : null,
                ':email' => $institutionalEmail,
                ':contact_number' =>
                    ($application['contact_number'] ?? '') !== ''
                        ? $application['contact_number']
                        : null
            ]);

            $studentId = (int) $this->db->lastInsertId();

            /*
             * Convert the existing Applicant account to Student.
             */
            $updateUser = $this->db->prepare("
                UPDATE users
                SET role_id = 5
                WHERE user_id = ?
                  AND role_id = 7
                  AND account_status = 'active'
            ");

            $updateUser->execute([$userId]);

            if ($updateUser->rowCount() !== 1) {
                throw new RuntimeException(
                    'Applicant account could not be converted '
                    . 'to a Student account.'
                );
            }

            /*
             * Approve the application.
             */
            $remarks = 'Application approved by Registrar. '
                . 'Student account created. '
                . 'Awaiting Academic Administrator section assignment.';

            $updateApplication = $this->db->prepare("
                UPDATE applicant_applications
                SET
                    application_status = 'approved',
                    reviewed_by = ?,
                    reviewed_at = CURRENT_TIMESTAMP,
                    remarks = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE application_id = ?
                  AND application_status IN (
                      'submitted',
                      'under_review'
                  )
            ");

            $updateApplication->execute([
                $reviewerUserId,
                $remarks,
                $applicationId
            ]);

            if ($updateApplication->rowCount() !== 1) {
                throw new RuntimeException(
                    'Application approval could not be completed.'
                );
            }

            /*
             * Record application history.
             */
            $this->recordApplicationHistory(
                $applicationId,
                (string) $application['application_status'],
                'approved',
                $reviewerUserId,
                $remarks
            );

            /*
             * Commit all changes together.
             *
             * No enrollment INSERT is performed here.
             */
            $this->db->commit();

            return [
                'already_approved' => false,
                'student_id' => $studentId,
                'student_number' => $studentNumber,
                'institutional_email' => $institutionalEmail,
                'enrollment_created' => false,
                'enrollment_notice' =>
                    'No enrollment was created. '
                    . 'The approved student is now awaiting '
                    . 'Academic Administrator section assignment.'
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

/**
 * Get approved applicants waiting for Academic Administrator
 * section assignment.
 *
 * Only the latest approved application per applicant is shown.
 * Applications that already have an enrollment are excluded.
 */
public function getPendingSectionAssignmentQueue(): array
{
    $stmt = $this->db->prepare("
        SELECT
            aa.application_id,
            aa.application_number,
            aa.applicant_type,
            aa.application_status,
            aa.reviewed_at,
            aa.created_at,

            ap.applicant_id,
            ap.user_id,

            s.student_id,
            s.student_number,
            s.first_name,
            s.middle_name,
            s.last_name,
            s.program_id,

            p.program_code,
            p.program_name,

            d.department_name

        FROM applicant_applications aa

        INNER JOIN applicant_profiles ap
            ON ap.applicant_id = aa.applicant_id

        INNER JOIN students s
            ON s.user_id = ap.user_id

        INNER JOIN programs p
            ON p.program_id = aa.program_id

        INNER JOIN departments d
            ON d.department_id = aa.department_id

        WHERE aa.application_status = 'approved'

          /*
           * Exclude applications that already have
           * an enrollment record.
           */
          AND NOT EXISTS (
              SELECT 1
              FROM enrollments e
              WHERE e.source_application_id = aa.application_id
          )

          /*
           * Show only the latest approved application
           * belonging to this applicant.
           */
          AND NOT EXISTS (
              SELECT 1
              FROM applicant_applications newer
              WHERE newer.applicant_id = aa.applicant_id
                AND newer.application_status = 'approved'
                AND (
                    COALESCE(newer.reviewed_at, newer.created_at)
                        > COALESCE(aa.reviewed_at, aa.created_at)

                    OR (
                        COALESCE(newer.reviewed_at, newer.created_at)
                            = COALESCE(aa.reviewed_at, aa.created_at)
                        AND newer.application_id > aa.application_id
                    )
                )
          )

        ORDER BY
            aa.reviewed_at ASC,
            aa.application_id ASC
    ");

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

}