
<?php

class ApplicantDocumentReview
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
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
     * Automatically create a pending enrollment for eligible
     * first-year applicants.
     *
     * This method runs inside the admission approval transaction.
     */
    private function createAutomaticPendingEnrollment(
        int $applicationId,
        int $studentId,
        int $programId,
        string $applicantType
    ): array {
        // Transferees must undergo evaluation first.
        if ($applicantType !== 'first_year') {
            return [
                'enrollment_created' => false,
                'enrollment_id' => null,
                'section_code' => null,
                'school_year' => null,
                'semester_name' => null,
                'enrollment_notice' =>
                    'Admission approved. Automatic enrollment was skipped '
                    . 'because transferee applicants require Registrar evaluation.'
            ];
        }

        /*
         * Find an eligible first-year section.
         *
         * Requirements:
         * 1. Active school year.
         * 2. Active semester belonging to that school year.
         * 3. Matching program and year level.
         * 4. Available section capacity.
         * 5. Curriculum has subjects.
         * 6. All curriculum subjects are scheduled.
         * 7. No extra subjects are scheduled outside the curriculum.
         */
        $sectionStmt = $this->db->prepare("
            SELECT
                s.section_id,
                s.section_code,
                s.capacity,
                s.semester_id,
                sem.semester_name,
                sy.school_year

            FROM sections s

            INNER JOIN school_years sy
                ON sy.school_year_id = s.school_year_id

            INNER JOIN semesters sem
                ON sem.semester_id = s.semester_id
               AND sem.school_year_id = sy.school_year_id

            WHERE sy.status = 'active'
              AND sem.status = 'active'

              AND s.program_id = ?
              AND s.year_level = 1

              AND s.capacity IS NOT NULL
              AND s.capacity > 0

              -- Section must have available capacity.
              AND (
                  SELECT COUNT(*)
                  FROM enrollments e
                  WHERE e.section_id = s.section_id
                    AND e.enrollment_status IN ('pending', 'approved')
              ) < s.capacity

              -- Curriculum must contain subjects.
              AND EXISTS (
                  SELECT 1
                  FROM curriculum c
                  WHERE c.program_id = s.program_id
                    AND c.year_level = s.year_level
                    AND c.semester_name = sem.semester_name
              )

              -- Every curriculum subject must be scheduled.
              AND NOT EXISTS (
                  SELECT 1
                  FROM curriculum c

                  LEFT JOIN class_schedules cs
                      ON cs.section_id = s.section_id
                     AND cs.subject_id = c.subject_id

                  WHERE c.program_id = s.program_id
                    AND c.year_level = s.year_level
                    AND c.semester_name = sem.semester_name
                    AND cs.schedule_id IS NULL
              )

              -- No extra scheduled subject outside the curriculum.
              AND NOT EXISTS (
                  SELECT 1
                  FROM class_schedules cs

                  LEFT JOIN curriculum c
                      ON c.program_id = s.program_id
                     AND c.year_level = s.year_level
                     AND c.semester_name = sem.semester_name
                     AND c.subject_id = cs.subject_id

                  WHERE cs.section_id = s.section_id
                    AND c.subject_id IS NULL
              )

            ORDER BY
                s.section_code ASC,
                s.section_id ASC

            LIMIT 1
            FOR UPDATE
        ");

        $sectionStmt->execute([$programId]);

        $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

        if (!$section) {
            return [
                'enrollment_created' => false,
                'enrollment_id' => null,
                'section_code' => null,
                'school_year' => null,
                'semester_name' => null,
                'enrollment_notice' =>
                    'Admission approved, but no eligible section is currently '
                    . 'available. Please assign a section manually after checking '
                    . 'the active academic period, section capacity, curriculum, '
                    . 'and class schedules.'
            ];
        }

        // Create pending enrollment.
        // Registrar approval is still required.
        $insertEnrollment = $this->db->prepare("
            INSERT INTO enrollments (
                student_id,
                source_application_id,
                section_id,
                semester_id,
                enrollment_date,
                enrollment_status
            ) VALUES (
                ?,
                ?,
                ?,
                ?,
                CURRENT_TIMESTAMP,
                'pending'
            )
        ");

        $insertEnrollment->execute([
            $studentId,
            $applicationId,
            (int) $section['section_id'],
            (int) $section['semester_id']
        ]);

        $enrollmentId = (int) $this->db->lastInsertId();

        return [
            'enrollment_created' => true,
            'enrollment_id' => $enrollmentId,
            'section_code' => $section['section_code'],
            'school_year' => $section['school_year'],
            'semester_name' => $section['semester_name'],
            'enrollment_notice' =>
                'A pending enrollment was automatically created for section '
                . $section['section_code']
                . '. Final enrollment approval is still required from the Registrar.'
        ];
    }

    /**
     * Final approval of an applicant application.
     *
     * Creates the student record, changes the account role,
     * creates a pending enrollment when eligible, and approves
     * the application in one database transaction.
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

            // Lock application to prevent concurrent final approval.
            $stmt = $this->db->prepare("
                SELECT
                    application_id,
                    applicant_id,
                    applicant_type,
                    application_status,
                    department_id,
                    program_id
                FROM applicant_applications
                WHERE application_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$applicationId]);

            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException(
                    'Applicant application not found.'
                );
            }

            // Handle repeated approval without creating another enrollment.
            if ($application['application_status'] === 'approved') {
                $existingStmt = $this->db->prepare("
                    SELECT
                        student_number,
                        email
                    FROM students
                    WHERE user_id = (
                        SELECT user_id
                        FROM applicant_profiles
                        WHERE applicant_id = ?
                    )
                    LIMIT 1
                ");

                $existingStmt->execute([
                    (int) $application['applicant_id']
                ]);

                $existingStudent = $existingStmt->fetch(
                    PDO::FETCH_ASSOC
                );

                if (!$existingStudent) {
                    throw new RuntimeException(
                        'This application is already approved, '
                        . 'but its student record could not be found. '
                        . 'Please contact the system administrator.'
                    );
                }

                $this->db->commit();

                return [
                    'student_number' => $existingStudent['student_number'],
                    'institutional_email' => $existingStudent['email'],
                    'already_approved' => true,
                    'enrollment_created' => false,
                    'enrollment_id' => null,
                    'section_code' => null,
                    'school_year' => null,
                    'semester_name' => null,
                    'enrollment_notice' =>
                        'This application was already approved. '
                        . 'Automatic enrollment was not repeated.'
                ];
            }

            if (!in_array(
                $application['application_status'],
                ['submitted', 'under_review'],
                true
            )) {
                throw new RuntimeException(
                    'Only submitted or under-review applications '
                    . 'can receive final approval.'
                );
            }

            // Lock applicant profile and associated user.
            $profileStmt = $this->db->prepare("
                SELECT
                    ap.*,
                    u.user_id,
                    u.role_id,
                    u.account_status

                FROM applicant_profiles ap

                INNER JOIN users u
                    ON u.user_id = ap.user_id

                WHERE ap.applicant_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $profileStmt->execute([
                (int) $application['applicant_id']
            ]);

            $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);

            if (!$profile) {
                throw new RuntimeException(
                    'Applicant profile or user account not found.'
                );
            }

            $userId = (int) $profile['user_id'];

            if ((int) $profile['role_id'] !== 7) {
                throw new RuntimeException(
                    'This account is no longer an Applicant account.'
                );
            }

            if ($profile['account_status'] !== 'active') {
                throw new RuntimeException(
                    'The applicant account is not active.'
                );
            }

            // Verify Student role exists.
            $roleStmt = $this->db->prepare("
                SELECT role_id
                FROM roles
                WHERE role_id = 5
                LIMIT 1
            ");

            $roleStmt->execute();

            if (!$roleStmt->fetchColumn()) {
                throw new RuntimeException(
                    'Student role (Role ID 5) is not configured.'
                );
            }

            // Verify the selected program belongs to the department
            // and is currently active.
            $programStmt = $this->db->prepare("
                SELECT program_id
                FROM programs
                WHERE program_id = ?
                  AND department_id = ?
                  AND program_status = 'active'
                LIMIT 1
                FOR UPDATE
            ");

            $programStmt->execute([
                (int) $application['program_id'],
                (int) $application['department_id']
            ]);

            if (!$programStmt->fetchColumn()) {
                throw new RuntimeException(
                    'The selected program is invalid or inactive.'
                );
            }

            // Confirm all latest required documents are approved.
            $documentModel = new \ApplicantDocument();

            if (!$documentModel->areAllDocumentsApproved(
                $applicationId
            )) {
                throw new RuntimeException(
                    'Final approval is not allowed. '
                    . 'All latest required documents must be approved first.'
                );
            }

            // Prevent duplicate student records.
            $existingStmt = $this->db->prepare("
                SELECT student_id
                FROM students
                WHERE user_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $existingStmt->execute([$userId]);

            if ($existingStmt->fetchColumn()) {
                throw new RuntimeException(
                    'A student record is already linked to this account.'
                );
            }

            // Generate a unique Student Number.
            // Format: YYYY-XXXXXX
            $studentNumber = null;

            for ($attempt = 0; $attempt < 20; $attempt++) {
                $candidate = date('Y')
                    . '-'
                    . random_int(100000, 999999);

                $numberStmt = $this->db->prepare("
                    SELECT student_id
                    FROM students
                    WHERE student_number = ?
                    LIMIT 1
                ");

                $numberStmt->execute([$candidate]);

                if (!$numberStmt->fetchColumn()) {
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

            // Generate institutional email address.
            // This does not create an actual email mailbox.
            $institutionalEmail = $studentNumber . '@ais.edu.ph';

            // Create student record and link it to the existing user.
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
                    student_status,
                    sex_at_birth,
                    birth_place,
                    civil_status,
                    citizenship,
                    religion,
                    region,
                    province,
                    city,
                    barangay,
                    house_lot_no,
                    street,
                    zip_code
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
                    'regular',
                    :sex_at_birth,
                    :birth_place,
                    :civil_status,
                    :citizenship,
                    :religion,
                    :region,
                    :province,
                    :city,
                    :barangay,
                    :house_lot_no,
                    :street,
                    :zip_code
                )
            ");

            $insertStudent->execute([
                ':user_id' => $userId,
                ':program_id' => (int) $application['program_id'],
                ':student_number' => $studentNumber,
                ':first_name' => $profile['first_name'],
                ':middle_name' => $profile['middle_name'] ?: null,
                ':last_name' => $profile['last_name'],
                ':birth_date' => $profile['birth_date'] ?: null,
                ':email' => $institutionalEmail,
                ':contact_number' => $profile['contact_number'] ?: null,
                ':sex_at_birth' => $profile['sex_at_birth'] ?: null,
                ':birth_place' => $profile['birth_place'] ?: null,
                ':civil_status' => $profile['civil_status'] ?: null,
                ':citizenship' => $profile['citizenship'] ?: null,
                ':religion' => $profile['religion'] ?: null,
                ':region' => $profile['region'] ?: null,
                ':province' => $profile['province'] ?: null,
                ':city' => $profile['city'] ?: null,
                ':barangay' => $profile['barangay'] ?: null,
                ':house_lot_no' => $profile['house_lot_no'] ?: null,
                ':street' => $profile['street'] ?: null,
                ':zip_code' => $profile['zip_code'] ?: null
            ]);

            $studentId = (int) $this->db->lastInsertId();

            if ($studentId <= 0) {
                throw new RuntimeException(
                    'Unable to retrieve the newly created student record.'
                );
            }

            // Automatically create a pending enrollment when eligible.
            // Transferees are skipped until Registrar evaluation.
            $enrollmentResult = $this->createAutomaticPendingEnrollment(
                $applicationId,
                $studentId,
                (int) $application['program_id'],
                (string) $application['applicant_type']
            );

            // Change Applicant role to Student.
            // The personal Gmail login address remains unchanged.
            $updateUser = $this->db->prepare("
                UPDATE users
                SET role_id = 5
                WHERE user_id = ?
                  AND role_id = 7
            ");

            $updateUser->execute([$userId]);

            if ($updateUser->rowCount() !== 1) {
                throw new RuntimeException(
                    'Unable to convert Applicant account to Student account.'
                );
            }

            // Finalize application approval.
            $updateApplication = $this->db->prepare("
                UPDATE applicant_applications
                SET
                    application_status = 'approved',
                    reviewed_by = ?,
                    reviewed_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP
                WHERE application_id = ?
                  AND application_status IN ('submitted', 'under_review')
            ");

            $updateApplication->execute([
                $reviewerUserId,
                $applicationId
            ]);

            if ($updateApplication->rowCount() !== 1) {
                throw new RuntimeException(
                    'Unable to finalize applicant application approval.'
                );
            }

            $this->db->commit();

            return [
                'student_number' => $studentNumber,
                'institutional_email' => $institutionalEmail,
                'already_approved' => false,

                'enrollment_created' =>
                    $enrollmentResult['enrollment_created'],

                'enrollment_id' =>
                    $enrollmentResult['enrollment_id'],

                'section_code' =>
                    $enrollmentResult['section_code'],

                'school_year' =>
                    $enrollmentResult['school_year'],

                'semester_name' =>
                    $enrollmentResult['semester_name'],

                'enrollment_notice' =>
                    $enrollmentResult['enrollment_notice']
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
