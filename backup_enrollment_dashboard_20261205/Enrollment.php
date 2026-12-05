
<?php

class Enrollment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all enrollments
    public function getAll(): array
    {
        $sql = "SELECT
                    enrollments.*,
                    students.student_number,
                    students.first_name,
                    students.last_name,
                    sections.section_code,
                    semesters.semester_name
                FROM enrollments
                INNER JOIN students
                    ON enrollments.student_id = students.student_id
                INNER JOIN sections
                    ON enrollments.section_id = sections.section_id
                INNER JOIN semesters
                    ON enrollments.semester_id = semesters.semester_id
                ORDER BY enrollments.enrollment_id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a legacy student enrollment application.
     * Subjects will only be assigned after Registrar approval.
     */
    public function createStudentApplication(
        int $studentId,
        int $sectionId,
        array $documents
    ): int {
        $requiredDocuments = [
            'birth_certificate',
            'form_138',
            'good_moral',
            'transfer_credentials',
            'id_picture',
        ];

        try {
            $documentTypes = array_column($documents, 'document_type');

            sort($documentTypes);
            $expectedTypes = $requiredDocuments;
            sort($expectedTypes);

            if ($documentTypes !== $expectedTypes || count($documents) !== 5) {
                throw new RuntimeException(
                    'All five required documents must be uploaded.'
                );
            }

            $this->db->beginTransaction();

            $sectionStmt = $this->db->prepare("
                SELECT
                    sec.section_id,
                    sec.program_id,
                    sec.semester_id,
                    sec.capacity
                FROM sections sec
                INNER JOIN school_years sy
                    ON sy.school_year_id = sec.school_year_id
                INNER JOIN semesters sem
                    ON sem.semester_id = sec.semester_id
                INNER JOIN programs p
                    ON p.program_id = sec.program_id
                WHERE sec.section_id = ?
                  AND sy.status = 'active'
                  AND sem.status = 'active'
                  AND p.program_status = 'active'
                LIMIT 1
                FOR UPDATE
            ");

            $sectionStmt->execute([$sectionId]);
            $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

            if (!$section) {
                throw new RuntimeException(
                    'The selected section is not available.'
                );
            }

            $studentStmt = $this->db->prepare("
                SELECT program_id
                FROM students
                WHERE student_id = ?
                LIMIT 1
            ");

            $studentStmt->execute([$studentId]);
            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$student ||
                (int) $student['program_id'] !==
                (int) $section['program_id']
            ) {
                throw new RuntimeException(
                    'The selected section does not match your program.'
                );
            }

            $semesterId = (int) $section['semester_id'];

            if ($this->hasExistingEnrollment($studentId, $semesterId)) {
                throw new RuntimeException(
                    'You already have an enrollment for this semester.'
                );
            }

            $capacity = $section['capacity'];

            $countStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM enrollments
                WHERE section_id = ?
                  AND enrollment_status IN ('pending', 'approved')
            ");

            $countStmt->execute([$sectionId]);
            $enrolledCount = (int) $countStmt->fetchColumn();

            if (
                $capacity === null ||
                $enrolledCount >= (int) $capacity
            ) {
                throw new RuntimeException(
                    'The selected section is already full.'
                );
            }

            $insert = $this->db->prepare("
                INSERT INTO enrollments (
                    student_id,
                    section_id,
                    semester_id,
                    enrollment_date,
                    enrollment_status
                ) VALUES (
                    ?, ?, ?, CURRENT_TIMESTAMP, 'pending'
                )
            ");

            $insert->execute([
                $studentId,
                $sectionId,
                $semesterId
            ]);

            $enrollmentId = (int) $this->db->lastInsertId();

            $documentInsert = $this->db->prepare("
                INSERT INTO student_documents (
                    enrollment_id,
                    document_type,
                    original_filename,
                    stored_filename,
                    mime_type,
                    file_size,
                    document_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, 'pending'
                )
            ");

            foreach ($documents as $document) {
                $documentInsert->execute([
                    $enrollmentId,
                    $document['document_type'],
                    $document['original_filename'],
                    $document['stored_filename'],
                    $document['mime_type'],
                    $document['file_size']
                ]);
            }

            $this->db->commit();

            return $enrollmentId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Get all students
    public function getStudents(): array
    {
        $sql = "SELECT
                    student_id,
                    student_number,
                    first_name,
                    last_name
                FROM students
                ORDER BY last_name ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all sections
    public function getSections(): array
    {
        $sql = "SELECT
                    section_id,
                    section_code
                FROM sections
                ORDER BY section_code ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all semesters
    public function getSemesters(): array
    {
        $sql = "SELECT
                    semester_id,
                    semester_name
                FROM semesters
                ORDER BY semester_id ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get active subjects
    public function getSubjects(): array
    {
        $sql = "SELECT
                    subject_id,
                    subject_code,
                    subject_name,
                    units
                FROM subjects
                WHERE status = 'active'
                ORDER BY subject_code ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Create manual enrollment
    public function create(array $data): bool
    {
        try {
            $this->db->beginTransaction();

            $sql = "INSERT INTO enrollments (
                        student_id,
                        section_id,
                        semester_id,
                        enrollment_date,
                        enrollment_status
                    ) VALUES (?, ?, ?, CURRENT_TIMESTAMP, ?)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['student_id'],
                $data['section_id'],
                $data['semester_id'],
                $data['enrollment_status']
            ]);

            $enrollmentId = (int) $this->db->lastInsertId();

            $sql = "INSERT INTO enrollment_details (
                        enrollment_id,
                        subject_id
                    ) VALUES (?, ?)";

            $stmt = $this->db->prepare($sql);

            foreach ($data['subjects'] as $subjectId) {
                $stmt->execute([
                    $enrollmentId,
                    $subjectId
                ]);
            }

            $this->db->commit();

            return true;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Find enrollment by ID
    public function find(int $id): ?array
    {
        $sql = "SELECT
                    enrollments.*,
                    students.student_number,
                    students.first_name,
                    students.middle_name,
                    students.last_name,
                    students.email,
                    sections.section_code,
                    semesters.semester_name
                FROM enrollments
                INNER JOIN students
                    ON enrollments.student_id = students.student_id
                INNER JOIN sections
                    ON enrollments.section_id = sections.section_id
                INNER JOIN semesters
                    ON enrollments.semester_id = semesters.semester_id
                WHERE enrollments.enrollment_id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Get subjects under an enrollment
    public function getEnrollmentSubjects(int $enrollmentId): array
    {
        $sql = "SELECT
                    subjects.subject_code,
                    subjects.subject_name,
                    subjects.units
                FROM enrollment_details
                INNER JOIN subjects
                    ON enrollment_details.subject_id = subjects.subject_id
                WHERE enrollment_details.enrollment_id = ?
                ORDER BY subjects.subject_code ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$enrollmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update enrollment status.
     *
     * New applicant enrollments validate documents from
     * applicant_documents using source_application_id.
     *
     * Legacy enrollments continue validating student_documents.
     *
     * Subjects are assigned from class_schedules only
     * after Registrar approval.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $allowedStatuses = [
            'pending',
            'approved',
            'rejected',
            'cancelled'
        ];

        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $enrollmentStmt = $this->db->prepare("
                SELECT
                    enrollment_id,
                    section_id,
                    enrollment_status,
                    source_application_id
                FROM enrollments
                WHERE enrollment_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $enrollmentStmt->execute([$id]);
            $enrollment = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$enrollment) {
                throw new RuntimeException('Enrollment not found.');
            }

            if ($status === 'approved') {
                if ($enrollment['enrollment_status'] !== 'pending') {
                    throw new RuntimeException(
                        'Only pending enrollments can be approved.'
                    );
                }

                $sourceApplicationId =
                    $enrollment['source_application_id'];

                if ($sourceApplicationId !== null) {
                    // NEW APPLICANT WORKFLOW:
                    // Validate applicant documents.

                    $applicationStmt = $this->db->prepare("
                        SELECT
                            application_id,
                            applicant_type
                        FROM applicant_applications
                        WHERE application_id = ?
                        LIMIT 1
                        FOR UPDATE
                    ");

                    $applicationStmt->execute([
                        (int) $sourceApplicationId
                    ]);

                    $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$application) {
                        throw new RuntimeException(
                            'The linked applicant application could not be found.'
                        );
                    }

                    $requiredDocuments = [
                        'birth_certificate',
                        'form_138',
                        'good_moral',
                        'id_picture'
                    ];

                    if ($application['applicant_type'] === 'transferee') {
                        $requiredDocuments[] = 'transfer_credentials';
                    }

                    $documentStmt = $this->db->prepare("
                        SELECT document_status
                        FROM applicant_documents
                        WHERE application_id = ?
                          AND document_type = ?
                        ORDER BY document_id DESC
                        LIMIT 1
                        FOR UPDATE
                    ");

                    foreach ($requiredDocuments as $documentType) {
                        $documentStmt->execute([
                            (int) $sourceApplicationId,
                            $documentType
                        ]);

                        $document = $documentStmt->fetch(PDO::FETCH_ASSOC);

                        if (
                            !$document ||
                            $document['document_status'] !== 'approved'
                        ) {
                            throw new RuntimeException(
                                'Cannot approve enrollment. The latest applicant document "' .
                                $documentType .
                                '" is missing or has not been approved.'
                            );
                        }
                    }

                } else {
                    // LEGACY ENROLLMENT:
                    // Preserve student_documents validation.

                    $requiredDocuments = [
                        'birth_certificate',
                        'form_138',
                        'good_moral',
                        'transfer_credentials',
                        'id_picture'
                    ];

                    $documentStmt = $this->db->prepare("
                        SELECT document_status
                        FROM student_documents
                        WHERE enrollment_id = ?
                          AND document_type = ?
                        ORDER BY document_id DESC
                        LIMIT 1
                        FOR UPDATE
                    ");

                    foreach ($requiredDocuments as $documentType) {
                        $documentStmt->execute([$id, $documentType]);
                        $document = $documentStmt->fetch(PDO::FETCH_ASSOC);

                        if (
                            !$document ||
                            $document['document_status'] !== 'approved'
                        ) {
                            throw new RuntimeException(
                                'Cannot approve enrollment. The latest required document "' .
                                $documentType .
                                '" is missing or has not been approved.'
                            );
                        }
                    }
                }

                // Retrieve subjects scheduled for this section.
                $subjectStmt = $this->db->prepare("
                    SELECT DISTINCT subject_id
                    FROM class_schedules
                    WHERE section_id = ?
                    ORDER BY subject_id
                ");

                $subjectStmt->execute([
                    (int) $enrollment['section_id']
                ]);

                $assignedSubjects = $subjectStmt->fetchAll(PDO::FETCH_COLUMN);

                if (empty($assignedSubjects)) {
                    throw new RuntimeException(
                        'Cannot approve enrollment. No subjects have been assigned to this section yet.'
                    );
                }

                // Replace old/manual subject selections.
                $deleteSubjectsStmt = $this->db->prepare("
                    DELETE FROM enrollment_details
                    WHERE enrollment_id = ?
                ");

                $deleteSubjectsStmt->execute([$id]);

                $insertSubjectStmt = $this->db->prepare("
                    INSERT INTO enrollment_details (
                        enrollment_id,
                        subject_id
                    ) VALUES (?, ?)
                ");

                foreach ($assignedSubjects as $subjectId) {
                    $insertSubjectStmt->execute([
                        $id,
                        (int) $subjectId
                    ]);
                }
            }

            // Update status after all approval checks pass.
            $updateStmt = $this->db->prepare("
                UPDATE enrollments
                SET enrollment_status = ?
                WHERE enrollment_id = ?
            ");

            $updateStmt->execute([$status, $id]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Check existing pending or approved enrollment
    public function hasExistingEnrollment(
        int $studentId,
        int $semesterId
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM enrollments
                WHERE student_id = ?
                  AND semester_id = ?
                  AND enrollment_status IN ('pending', 'approved')";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $studentId,
            $semesterId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Check duplicate enrollment excluding current enrollment
    public function hasOtherEnrollment(
        int $currentEnrollmentId,
        int $studentId,
        int $semesterId
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM enrollments
                WHERE student_id = ?
                  AND semester_id = ?
                  AND enrollment_status IN ('pending', 'approved')
                  AND enrollment_id != ?";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $studentId,
            $semesterId,
            $currentEnrollmentId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Check if section belongs to selected semester
    public function sectionMatchesSemester(
        int $sectionId,
        int $semesterId
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM sections
                WHERE section_id = ?
                  AND semester_id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $sectionId,
            $semesterId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Check if student's program matches section's program
    public function studentProgramMatchesSection(
        int $studentId,
        int $sectionId
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM students
                INNER JOIN sections
                    ON students.program_id = sections.program_id
                WHERE students.student_id = ?
                  AND sections.section_id = ?";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $studentId,
            $sectionId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Check if section has reached its capacity
    public function isSectionFull(
        int $sectionId,
        int $excludeEnrollmentId = 0
    ): bool {
        $sql = "SELECT
                    sections.capacity,
                    (
                        SELECT COUNT(*)
                        FROM enrollments
                        WHERE enrollments.section_id = sections.section_id
                          AND enrollments.enrollment_status
                              IN ('pending', 'approved')
                          AND (
                              ? = 0
                              OR enrollments.enrollment_id != ?
                          )
                    ) AS current_enrollment
                FROM sections
                WHERE sections.section_id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $excludeEnrollmentId,
            $excludeEnrollmentId,
            $sectionId
        ]);

        $section = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$section) {
            return true;
        }

        return (int) $section['current_enrollment']
            >= (int) $section['capacity'];
    }

    // Get selected subject IDs
    public function getEnrollmentSubjectIds(int $enrollmentId): array
    {
        $sql = "SELECT subject_id
                FROM enrollment_details
                WHERE enrollment_id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$enrollmentId]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    // Update pending enrollment and its subjects
    public function update(int $id, array $data): bool
    {
        try {
            $this->db->beginTransaction();

            $check = $this->db->prepare(
                "SELECT enrollment_id
                 FROM enrollments
                 WHERE enrollment_id = ?
                   AND enrollment_status = 'pending'
                 FOR UPDATE"
            );

            $check->execute([$id]);

            if (!$check->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }

            $sql = "UPDATE enrollments
                    SET student_id = ?,
                        section_id = ?,
                        semester_id = ?
                    WHERE enrollment_id = ?
                      AND enrollment_status = 'pending'";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['student_id'],
                $data['section_id'],
                $data['semester_id'],
                $id
            ]);

            $sql = "DELETE FROM enrollment_details
                    WHERE enrollment_id = ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);

            $sql = "INSERT INTO enrollment_details (
                        enrollment_id,
                        subject_id
                    ) VALUES (?, ?)";

            $stmt = $this->db->prepare($sql);

            foreach ($data['subjects'] as $subjectId) {
                $stmt->execute([
                    $id,
                    $subjectId
                ]);
            }

            $this->db->commit();

            return true;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Get complete enrollment history of a student
    public function getStudentHistory(int $studentId): array
    {
        $sql = "SELECT
                    enrollments.enrollment_id,
                    enrollments.enrollment_date,
                    enrollments.enrollment_status,
                    sections.section_code,
                    semesters.semester_name,
                    school_years.school_year,
                    GROUP_CONCAT(
                        DISTINCT CONCAT(
                            subjects.subject_code,
                            ' - ',
                            subjects.subject_name
                        )
                        ORDER BY subjects.subject_code
                        SEPARATOR ', '
                    ) AS enrolled_subjects
                FROM enrollments
                INNER JOIN sections
                    ON enrollments.section_id = sections.section_id
                INNER JOIN semesters
                    ON enrollments.semester_id = semesters.semester_id
                INNER JOIN school_years
                    ON semesters.school_year_id = school_years.school_year_id
                LEFT JOIN enrollment_details
                    ON enrollments.enrollment_id = enrollment_details.enrollment_id
                LEFT JOIN subjects
                    ON enrollment_details.subject_id = subjects.subject_id
                WHERE enrollments.student_id = ?
                GROUP BY
                    enrollments.enrollment_id,
                    enrollments.enrollment_date,
                    enrollments.enrollment_status,
                    sections.section_code,
                    semesters.semester_name,
                    school_years.school_year
                ORDER BY enrollments.enrollment_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$studentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // STUDENT PORTAL: MY ENROLLMENT
    // ==========================================


public function getMyEnrollments(int $userId): array
{
    $sql = "
        SELECT
            enrollments.enrollment_id,
            enrollments.source_application_id,
            enrollments.enrollment_date,
            enrollments.enrollment_status,

            applicant_applications.applicant_type,

            sections.section_code,
            semesters.semester_name,
            school_years.school_year,

            GROUP_CONCAT(
                DISTINCT CONCAT(
                    subjects.subject_code,
                    ' - ',
                    subjects.subject_name,
                    ' (',
                    subjects.units,
                    ' units)'
                )
                ORDER BY subjects.subject_code
                SEPARATOR ', '
            ) AS enrolled_subjects,

            COALESCE(SUM(subjects.units), 0) AS total_units

        FROM students

        INNER JOIN enrollments
            ON students.student_id = enrollments.student_id

        LEFT JOIN applicant_applications
            ON enrollments.source_application_id =
               applicant_applications.application_id

        INNER JOIN sections
            ON enrollments.section_id = sections.section_id

        INNER JOIN semesters
            ON enrollments.semester_id = semesters.semester_id

        INNER JOIN school_years
            ON semesters.school_year_id = school_years.school_year_id

        LEFT JOIN enrollment_details
            ON enrollments.enrollment_id =
               enrollment_details.enrollment_id

        LEFT JOIN subjects
            ON enrollment_details.subject_id = subjects.subject_id

        WHERE students.user_id = ?

        GROUP BY
            enrollments.enrollment_id,
            enrollments.source_application_id,
            enrollments.enrollment_date,
            enrollments.enrollment_status,
            applicant_applications.applicant_type,
            sections.section_code,
            semesters.semester_name,
            school_years.school_year

        ORDER BY enrollments.enrollment_date DESC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    // ==========================================
    // FACULTY: GET MY ASSIGNED STUDENTS
    // ==========================================

    public function getStudentsByFacultyUserId(int $userId): array
    {
        $sql = "
            SELECT DISTINCT
                s.student_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.email,
                sec.section_code,
                sub.subject_code,
                sub.subject_name,
                e.enrollment_status,
                e.enrollment_id

            FROM faculty f

            INNER JOIN class_schedules cs
                ON cs.faculty_id = f.faculty_id

            INNER JOIN sections sec
                ON cs.section_id = sec.section_id

            INNER JOIN subjects sub
                ON cs.subject_id = sub.subject_id

            INNER JOIN enrollments e
                ON e.section_id = cs.section_id

            INNER JOIN enrollment_details ed
                ON ed.enrollment_id = e.enrollment_id
                AND ed.subject_id = cs.subject_id

            INNER JOIN students s
                ON s.student_id = e.student_id

            WHERE f.user_id = ?
              AND e.enrollment_status = 'approved'

            ORDER BY
                sec.section_code ASC,
                sub.subject_code ASC,
                s.last_name ASC,
                s.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
