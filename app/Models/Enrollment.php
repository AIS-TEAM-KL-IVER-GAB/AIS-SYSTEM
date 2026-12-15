<?php

class Enrollment
{
    private PDO $db;

    private const LEGACY_REQUIRED_DOCUMENTS = [
        'birth_certificate',
        'form_138',
        'good_moral',
        'transfer_credentials',
        'id_picture'
    ];

    private const MAX_DOCUMENT_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_DOCUMENT_MIMES = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png']
    ];

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // ==================================================
    // PRIVATE VALIDATION HELPERS
    // ==================================================

    private function parsePositiveInteger(
        $value,
        string $field
    ): int {
        if (
            !is_int($value) &&
            !(
                is_string($value) &&
                preg_match('/\A[1-9][0-9]*\z/', $value)
            )
        ) {
            throw new RuntimeException(
                'Invalid ' . $field . '.'
            );
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($validated === false) {
            throw new RuntimeException(
                'Invalid ' . $field . '.'
            );
        }

        return (int) $validated;
    }

    /**
- Validate section, student, duplicate enrollment,
- and section capacity while holding the required locks.
     *
- Lock order:
- section -> student -> duplicate enrollment.
     */
    private function validateEnrollmentSelection(
        int $studentId,
        int $sectionId,
        int $semesterId,
        int $excludeEnrollmentId = 0
    ): array {
        if (
            !$this->db->inTransaction() ||
            $studentId <= 0 ||
            $sectionId <= 0 ||
            $semesterId <= 0 ||
            $excludeEnrollmentId < 0
        ) {
            throw new RuntimeException(
                'Invalid enrollment selection.'
            );
        }

        $sectionStmt = $this->db->prepare("
            SELECT
                sec.section_id,
                sec.program_id,
                sec.school_year_id,
                sec.semester_id,
                sec.year_level,
                sec.capacity,
                sem.semester_name,
                sy.status AS school_year_status,
                sem.status AS semester_status,
                sem.school_year_id AS semester_school_year_id,
                p.program_status
            FROM sections sec
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            INNER JOIN semesters sem
                ON sem.semester_id = sec.semester_id
            INNER JOIN programs p
                ON p.program_id = sec.program_id
            WHERE sec.section_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $sectionStmt->execute([$sectionId]);

        $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

        if (!$section) {
            throw new RuntimeException(
                'Selected section does not exist.'
            );
        }

        if (
            (int) $section['semester_id'] !== $semesterId
        ) {
            throw new RuntimeException(
                'Selected section does not belong to the selected semester.'
            );
        }

        if (
            $section['school_year_status'] !== 'active' ||
            $section['semester_status'] !== 'active' ||
            $section['program_status'] !== 'active'
        ) {
            throw new RuntimeException(
                'The selected section is not available because its program, school year, or semester is inactive.'
            );
        }

        if (
            (int) $section['school_year_id'] !==
            (int) $section['semester_school_year_id']
        ) {
            throw new RuntimeException(
                'The selected section has an inconsistent school year and semester.'
            );
        }

        $studentStmt = $this->db->prepare("
            SELECT program_id
            FROM students
            WHERE student_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $studentStmt->execute([$studentId]);

        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            throw new RuntimeException(
                'Selected student does not exist.'
            );
        }

        if (
            (int) $student['program_id'] !==
            (int) $section['program_id']
        ) {
            throw new RuntimeException(
                'The selected section does not match the student program.'
            );
        }

        $duplicateStmt = $this->db->prepare("
            SELECT enrollment_id
            FROM enrollments
            WHERE student_id = ?
              AND semester_id = ?
              AND enrollment_status IN ('pending', 'approved')
              AND enrollment_id != ?
            LIMIT 1
            FOR UPDATE
        ");

        $duplicateStmt->execute([
            $studentId,
            $semesterId,
            $excludeEnrollmentId
        ]);

        if ($duplicateStmt->fetchColumn()) {
            throw new RuntimeException(
                'The student already has a pending or approved enrollment for this semester.'
            );
        }

        $capacityStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM enrollments
            WHERE section_id = ?
              AND enrollment_status IN ('pending', 'approved')
              AND enrollment_id != ?
        ");

        $capacityStmt->execute([
            $sectionId,
            $excludeEnrollmentId
        ]);

        $currentEnrollment = (int) $capacityStmt->fetchColumn();

        if (
            $section['capacity'] === null ||
            (int) $section['capacity'] <= 0 ||
            $currentEnrollment >= (int) $section['capacity']
        ) {
            throw new RuntimeException(
                'The selected section is already full.'
            );
        }

        return $section;
    }

    /**
     * Validate that every selected subject belongs to the
     * section program, year level, and semester curriculum.
     */
    private function validateSubjectsAgainstCurriculum(
        array $subjectIds,
        array $section
    ): void {
        if (empty($subjectIds)) {
            throw new RuntimeException(
                'Please select at least one subject.'
            );
        }

        foreach (['program_id', 'year_level', 'semester_name'] as $field) {
            if (
                !array_key_exists($field, $section) ||
                $section[$field] === null ||
                $section[$field] === ''
            ) {
                throw new RuntimeException(
                    'Unable to verify the selected section curriculum.'
                );
            }
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($subjectIds), '?')
        );

        $stmt = $this->db->prepare("
            SELECT DISTINCT c.subject_id
            FROM curriculum c
            INNER JOIN subjects s
                ON s.subject_id = c.subject_id
            WHERE c.program_id = ?
              AND c.year_level = ?
              AND c.semester_name = ?
              AND s.status = 'active'
              AND c.subject_id IN ($placeholders)
        ");

        $stmt->execute(array_merge(
            [
                (int) $section['program_id'],
                $section['year_level'],
                $section['semester_name']
            ],
            $subjectIds
        ));

        $validIds = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        $expectedIds = array_map('intval', $subjectIds);

        sort($validIds);
        sort($expectedIds);

        if ($validIds !== $expectedIds) {
            throw new RuntimeException(
                'One or more selected subjects do not belong to the curriculum for this program, year level, and semester.'
            );
        }
    }

    /**
- Validate and normalize selected subject IDs.
     */
    private function normalizeSubjectIds(array $subjects): array
    {
        if (empty($subjects)) {
            throw new RuntimeException(
                'Please select at least one subject.'
            );
        }

        $subjectIds = [];

        foreach ($subjects as $subjectId) {
            $subjectIds[] = $this->parsePositiveInteger(
                $subjectId,
                'subject selection'
            );
        }

        $subjectIds = array_values(
            array_unique($subjectIds)
        );

        if (empty($subjectIds)) {
            throw new RuntimeException(
                'Please select at least one valid subject.'
            );
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($subjectIds), '?')
        );

        $stmt = $this->db->prepare("
            SELECT subject_id
            FROM subjects
            WHERE status = 'active'
              AND subject_id IN ($placeholders)
        ");

        $stmt->execute($subjectIds);

        $validIds = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        sort($validIds);

        $expectedIds = $subjectIds;
        sort($expectedIds);

        if ($validIds !== $expectedIds) {
            throw new RuntimeException(
                'One or more selected subjects are invalid or inactive.'
            );
        }

        return $subjectIds;
    }

    /**
- Validate legacy student document metadata.
     *
- Legacy documents use 32 hexadecimal characters.
- Applicant documents use a different filename format.
     */
    private function validateLegacyDocuments(
        array $documents
    ): array {
        if (
            count($documents) !==
            count(self::LEGACY_REQUIRED_DOCUMENTS)
        ) {
            throw new RuntimeException(
                'All five required documents must be uploaded.'
            );
        }

        $validatedDocuments = [];
        $seenTypes = [];

        foreach ($documents as $document) {
            if (!is_array($document)) {
                throw new RuntimeException(
                    'Invalid document information.'
                );
            }

            foreach ([
                'document_type',
                'original_filename',
                'stored_filename',
                'mime_type',
                'file_size'
            ] as $field) {
                if (!array_key_exists($field, $document)) {
                    throw new RuntimeException(
                        'Incomplete document information.'
                    );
                }
            }

            $type = $document['document_type'];

            if (
                !is_string($type) ||
                !in_array(
                    $type,
                    self::LEGACY_REQUIRED_DOCUMENTS,
                    true
                ) ||
                isset($seenTypes[$type])
            ) {
                throw new RuntimeException(
                    'Invalid or duplicate document type.'
                );
            }

            $originalFilename = $document['original_filename'];
            $storedFilename = $document['stored_filename'];
            $mimeType = $document['mime_type'];

            if (
                !is_string($originalFilename) ||
                !is_string($storedFilename) ||
                !is_string($mimeType) ||
                trim($originalFilename) === '' ||
                trim($storedFilename) === '' ||
                trim($mimeType) === ''
            ) {
                throw new RuntimeException(
                    'Invalid document information.'
                );
            }

            if (
                strlen($originalFilename) > 255 ||
                strlen($storedFilename) > 255 ||
                strlen($mimeType) > 100
            ) {
                throw new RuntimeException(
                    'Document information exceeds the allowed length.'
                );
            }

            if (
                basename($originalFilename) !== $originalFilename ||
                preg_match('/[\x00-\x1F\x7F]/', $originalFilename)
            ) {
                throw new RuntimeException(
                    'Invalid original document filename.'
                );
            }

            if (!preg_match(
                '/\A[a-f0-9]{32}\.(pdf|jpg|jpeg|png)\z/',
                $storedFilename
            )) {
                throw new RuntimeException(
                    'Invalid stored document filename.'
                );
            }

            $extension = strtolower(
                pathinfo(
                    $storedFilename,
                    PATHINFO_EXTENSION
                )
            );

            if (
                !isset(self::ALLOWED_DOCUMENT_MIMES[$mimeType]) ||
                !in_array(
                    $extension,
                    self::ALLOWED_DOCUMENT_MIMES[$mimeType],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Document MIME type and extension do not match.'
                );
            }

            if (
                $type === 'id_picture' &&
                !in_array(
                    $mimeType,
                    ['image/jpeg', 'image/png'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'The ID picture must be a JPG or PNG image.'
                );
            }

            $fileSize = filter_var(
                $document['file_size'],
                FILTER_VALIDATE_INT,
                ['options' => [
                    'min_range' => 1,
                    'max_range' => self::MAX_DOCUMENT_SIZE
                ]]
            );

            if ($fileSize === false) {
                throw new RuntimeException(
                    'Invalid document file size.'
                );
            }

            $seenTypes[$type] = true;

            $validatedDocuments[] = [
                'document_type' => $type,
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'mime_type' => $mimeType,
                'file_size' => $fileSize
            ];
        }

        foreach (self::LEGACY_REQUIRED_DOCUMENTS as $type) {
            if (!isset($seenTypes[$type])) {
                throw new RuntimeException(
                    'A required document is missing.'
                );
            }
        }

        return $validatedDocuments;
    }

    // ==================================================
    // GET ALL ENROLLMENTS
    // ==================================================

    public function getAll(): array
    {
        $sql = "
            SELECT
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
            ORDER BY enrollments.enrollment_id DESC
        ";

        return $this->db->query($sql)->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    // ==================================================
    // CREATE STUDENT APPLICATION
    // ==================================================

    public function createStudentApplication(
        int $studentId,
        int $sectionId,
        array $documents
    ): int {
        $studentId = $this->parsePositiveInteger(
            $studentId,
            'student ID'
        );

        $sectionId = $this->parsePositiveInteger(
            $sectionId,
            'section ID'
        );

        $validatedDocuments = $this->validateLegacyDocuments(
            $documents
        );

        try {
            $this->db->beginTransaction();

            $sectionStmt = $this->db->prepare("
                SELECT
                    sec.section_id,
                    sec.program_id,
                    sec.semester_id,
                    sec.capacity,
                    sec.school_year_id,
                    sy.status AS school_year_status,
                    sem.status AS semester_status,
                    sem.school_year_id AS semester_school_year_id,
                    p.program_status
                FROM sections sec
                INNER JOIN school_years sy
                    ON sy.school_year_id = sec.school_year_id
                INNER JOIN semesters sem
                    ON sem.semester_id = sec.semester_id
                INNER JOIN programs p
                    ON p.program_id = sec.program_id
                WHERE sec.section_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $sectionStmt->execute([$sectionId]);

            $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

            if (!$section) {
                throw new RuntimeException(
                    'Selected section does not exist.'
                );
            }

            if (
                $section['school_year_status'] !== 'active' ||
                $section['semester_status'] !== 'active' ||
                $section['program_status'] !== 'active'
            ) {
                throw new RuntimeException(
                    'The selected section is not available.'
                );
            }

            if (
                (int) $section['school_year_id'] !==
                (int) $section['semester_school_year_id']
            ) {
                throw new RuntimeException(
                    'The selected section has an inconsistent school year and semester.'
                );
            }

            $studentStmt = $this->db->prepare("
                SELECT program_id
                FROM students
                WHERE student_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $studentStmt->execute([$studentId]);

            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                throw new RuntimeException(
                    'Selected student does not exist.'
                );
            }

            if (
                (int) $student['program_id'] !==
                (int) $section['program_id']
            ) {
                throw new RuntimeException(
                    'The selected section does not match the student program.'
                );
            }

            if ($this->hasExistingEnrollment(
                $studentId,
                (int) $section['semester_id']
            )) {
                throw new RuntimeException(
                    'The student already has a pending or approved enrollment for this semester.'
                );
            }

            if ($this->isSectionFull($sectionId)) {
                throw new RuntimeException(
                    'The selected section is already full.'
                );
            }

            $insertEnrollment = $this->db->prepare("
                INSERT INTO enrollments (
                    student_id,
                    section_id,
                    semester_id,
                    enrollment_date,
                    enrollment_status
                )
                VALUES (?, ?, ?, NOW(), 'pending')
            ");

            $insertEnrollment->execute([
                $studentId,
                $sectionId,
                (int) $section['semester_id']
            ]);

            $enrollmentId = (int) $this->db->lastInsertId();

            if ($enrollmentId <= 0) {
                throw new RuntimeException(
                    'Unable to create enrollment record.'
                );
            }

            $documentStmt = $this->db->prepare("
                INSERT INTO student_documents (
                    enrollment_id,
                    document_type,
                    original_filename,
                    stored_filename,
                    mime_type,
                    file_size,
                    document_status,
                    uploaded_at
                )
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");

            foreach ($validatedDocuments as $document) {
                $documentStmt->execute([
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

    // ==================================================
    // DROPDOWN DATA
    // ==================================================

    public function getStudents(): array
    {
        $stmt = $this->db->query("
            SELECT
                student_id,
                student_number,
                first_name,
                last_name,
                program_id
            FROM students
            ORDER BY last_name ASC, first_name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSections(): array
    {
        $stmt = $this->db->query("
            SELECT
                sec.section_id,
                sec.section_code,
                sec.program_id,
                sec.semester_id,
                sec.school_year_id,
                sec.year_level,
                sec.capacity,
                p.program_name,
                sem.semester_name,
                sy.school_year
            FROM sections sec
            INNER JOIN programs p
                ON p.program_id = sec.program_id
            INNER JOIN semesters sem
                ON sem.semester_id = sec.semester_id
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            ORDER BY sec.section_code ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSemesters(): array
    {
        $stmt = $this->db->query("
            SELECT
                semester_id,
                semester_name,
                school_year_id,
                status
            FROM semesters
            ORDER BY semester_id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSubjects(): array
    {
        $stmt = $this->db->query("
            SELECT
                subject_id,
                subject_code,
                subject_name,
                units
            FROM subjects
            WHERE status = 'active'
            ORDER BY subject_code ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==================================================
    // CREATE MANUAL ENROLLMENT
    // ==================================================

    public function create(array $data): bool
    {
        $studentId = $this->parsePositiveInteger(
            $data['student_id'] ?? null,
            'student ID'
        );

        $sectionId = $this->parsePositiveInteger(
            $data['section_id'] ?? null,
            'section ID'
        );

        $semesterId = $this->parsePositiveInteger(
            $data['semester_id'] ?? null,
            'semester ID'
        );

        $subjectIds = $this->normalizeSubjectIds(
            $data['subjects'] ?? []
        );

        try {
            $this->db->beginTransaction();

            $section = $this->validateEnrollmentSelection(
                $studentId,
                $sectionId,
                $semesterId
            );

            $this->validateSubjectsAgainstCurriculum(
                $subjectIds,
                $section
            );

            $insert = $this->db->prepare("
                INSERT INTO enrollments (
                    student_id,
                    section_id,
                    semester_id,
                    enrollment_date,
                    enrollment_status
                )
                VALUES (?, ?, ?, NOW(), 'pending')
            ");

            $insert->execute([
                $studentId,
                $sectionId,
                $semesterId
            ]);

            $enrollmentId = (int) $this->db->lastInsertId();

            if ($enrollmentId <= 0) {
                throw new RuntimeException(
                    'Unable to create enrollment.'
                );
            }

            $detailStmt = $this->db->prepare("
                INSERT INTO enrollment_details (
                    enrollment_id,
                    subject_id
                )
                VALUES (?, ?)
            ");

            foreach ($subjectIds as $subjectId) {
                $detailStmt->execute([
                    $enrollmentId,
                    $subjectId
                ]);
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
 * Create a pending enrollment from an approved application.
 *
 * Used by the Academic Administrator's Section Assignment module.
 * The Registrar will still approve or reject the pending enrollment.
 */
public function createFromApprovedApplication(
    int $applicationId,
    int $sectionId,
    int $semesterId,
    int $yearLevel
): int {
    if (
        $applicationId <= 0 ||
        $sectionId <= 0 ||
        $semesterId <= 0 ||
        $yearLevel < 1 ||
        $yearLevel > 6
    ) {
        throw new RuntimeException(
            'Invalid application or section assignment information.'
        );
    }

    try {
        $this->db->beginTransaction();

        /*
         * Lock and retrieve the approved application.
         */
        $applicationStmt = $this->db->prepare("
            SELECT
                aa.application_id,
                aa.applicant_id,
                aa.program_id,
                aa.application_status,
                aa.reviewed_at,
                ap.user_id,
                s.student_id,
                s.program_id AS student_program_id
            FROM applicant_applications aa
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            INNER JOIN students s
                ON s.user_id = ap.user_id
            WHERE aa.application_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $applicationStmt->execute([$applicationId]);

        $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

        if (!$application) {
            throw new RuntimeException(
                'Approved application or Student record could not be found.'
            );
        }

        if ($application['application_status'] !== 'approved') {
            throw new RuntimeException(
                'Only approved applications can be assigned to a section.'
            );
        }

        if (
            (int) $application['program_id'] !==
            (int) $application['student_program_id']
        ) {
            throw new RuntimeException(
                'The Student program does not match the approved application.'
            );
        }

        /*
         * Only the latest approved application of the applicant
         * may be used for section assignment.
         */
        $latestApplicationStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM applicant_applications newer
            WHERE newer.applicant_id = ?
              AND newer.application_status = 'approved'
              AND (
                    newer.reviewed_at > ?
                    OR (
                        newer.reviewed_at = ?
                        AND newer.application_id > ?
                    )
              )
        ");

        $latestApplicationStmt->execute([
            (int) $application['applicant_id'],
            $application['reviewed_at'],
            $application['reviewed_at'],
            $applicationId
        ]);

        if ((int) $latestApplicationStmt->fetchColumn() > 0) {
            throw new RuntimeException(
                'This is not the latest approved application for this applicant.'
            );
        }

        /*
         * Prevent duplicate enrollment records for this application.
         */
        $existingStmt = $this->db->prepare("
            SELECT enrollment_id
            FROM enrollments
            WHERE source_application_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $existingStmt->execute([$applicationId]);

        if ($existingStmt->fetchColumn()) {
            throw new RuntimeException(
                'This application already has an enrollment record.'
            );
        }

        $studentId = (int) $application['student_id'];

        /*
         * Reuse the existing enrollment validation:
         * - active school year
         * - active semester
         * - active program
         * - correct student program
         * - matching semester
         * - duplicate enrollment prevention
         * - section capacity
         */
        $section = $this->validateEnrollmentSelection(
            $studentId,
            $sectionId,
            $semesterId
        );

        if (
            (int) $section['program_id'] !==
            (int) $application['program_id']
        ) {
            throw new RuntimeException(
                'The selected section does not match the approved application program.'
            );
        }

        if ((int) $section['year_level'] !== $yearLevel) {
            throw new RuntimeException(
                'The selected section does not match the assigned year level.'
            );
        }

        /*
         * Create the pending enrollment.
         * source_application_id links it to the approved application.
         */
        $insertStmt = $this->db->prepare("
            INSERT INTO enrollments (
                student_id,
                source_application_id,
                section_id,
                semester_id,
                enrollment_date,
                enrollment_status
            )
            VALUES (?, ?, ?, ?, NOW(), 'pending')
        ");

        $insertStmt->execute([
            $studentId,
            $applicationId,
            $sectionId,
            $semesterId
        ]);

        $enrollmentId = (int) $this->db->lastInsertId();

        if ($enrollmentId <= 0) {
            throw new RuntimeException(
                'Unable to create the pending enrollment.'
            );
        }

        /*
         * Assign the subjects scheduled for the selected section.
         * Existing method validates the curriculum and inserts
         * enrollment_details.
         */
        $this->assignScheduledSubjects($enrollmentId);

        $this->db->commit();

        return $enrollmentId;

    } catch (Throwable $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        throw $e;
    }
}

    // ==================================================
    // FIND ENROLLMENT
    // ==================================================

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                e.*,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code,
                sem.semester_name
            FROM enrollments e
            INNER JOIN students s
                ON s.student_id = e.student_id
            INNER JOIN sections sec
                ON sec.section_id = e.section_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            WHERE e.enrollment_id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // ==================================================
    // ENROLLMENT SUBJECTS
    // ==================================================

    public function getEnrollmentSubjects(
        int $enrollmentId
    ): array {
        if ($enrollmentId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                ed.enrollment_detail_id,
                ed.subject_id,
                sub.subject_code,
                sub.subject_name,
                sub.units
            FROM enrollment_details ed
            INNER JOIN subjects sub
                ON sub.subject_id = ed.subject_id
            WHERE ed.enrollment_id = ?
            ORDER BY sub.subject_code ASC
        ");

        $stmt->execute([$enrollmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==================================================
    // UPDATE ENROLLMENT STATUS
    // ==================================================

   
public function updateStatus(
    int $id,
    string $status
): bool {
    $id = $this->parsePositiveInteger(
        $id,
        'enrollment ID'
    );

    $allowedStatuses = [
        'approved',
        'rejected',
        'cancelled'
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        throw new RuntimeException(
            'Invalid enrollment status.'
        );
    }

    $snapshotStmt = $this->db->prepare("
        SELECT
            enrollment_id,
            student_id,
            section_id,
            semester_id,
            enrollment_status,
            source_application_id
        FROM enrollments
        WHERE enrollment_id = ?
        LIMIT 1
    ");

    $snapshotStmt->execute([$id]);

    $snapshot = $snapshotStmt->fetch(PDO::FETCH_ASSOC);

    if (!$snapshot) {
        throw new RuntimeException(
            'Enrollment record not found.'
        );
    }

    if ($snapshot['enrollment_status'] !== 'pending') {
        throw new RuntimeException(
            'Only pending enrollments can be updated.'
        );
    }

    try {
        $this->db->beginTransaction();

        if ($status === 'approved') {
            $this->validateEnrollmentSelection(
                (int) $snapshot['student_id'],
                (int) $snapshot['section_id'],
                (int) $snapshot['semester_id'],
                $id
            );
        }

        $enrollmentStmt = $this->db->prepare("
            SELECT
                enrollment_id,
                student_id,
                section_id,
                semester_id,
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
            throw new RuntimeException(
                'Enrollment record no longer exists.'
            );
        }

        if (
            (int) $enrollment['student_id'] !==
                (int) $snapshot['student_id'] ||
            (int) $enrollment['section_id'] !==
                (int) $snapshot['section_id'] ||
            (int) $enrollment['semester_id'] !==
                (int) $snapshot['semester_id'] ||
            $enrollment['enrollment_status'] !== 'pending' ||
            $enrollment['source_application_id'] !=
                $snapshot['source_application_id']
        ) {
            throw new RuntimeException(
                'The enrollment record changed while you were processing it. Please refresh and try again.'
            );
        }

        if ($status === 'approved') {
            $this->validateDocumentsForApproval(
                $id,
                $enrollment
            );

            /*
             * Regular enrollments still receive their
             * scheduled subjects during approval.
             *
             * Approved-applicant enrollments already
             * received their subjects during section
             * assignment, so do not assign them again.
             */
            if (
                empty($enrollment['source_application_id'])
            ) {
                $this->assignScheduledSubjects($id);
            }
        }

        $updateStmt = $this->db->prepare("
            UPDATE enrollments
            SET enrollment_status = ?
            WHERE enrollment_id = ?
              AND enrollment_status = 'pending'
        ");

        $updateStmt->execute([
            $status,
            $id
        ]);

        if ($updateStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to update enrollment status.'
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
- Validate documents required before approval.
     */
    private function validateDocumentsForApproval(
        int $enrollmentId,
        array $enrollment
    ): void {
        if (
            !empty($enrollment['source_application_id'])
        ) {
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
                (int) $enrollment['source_application_id']
            ]);

            $application = $applicationStmt->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$application) {
                throw new RuntimeException(
                    'The source applicant application could not be found.'
                );
            }

            $requiredDocuments = [
                'birth_certificate',
                'form_138',
                'good_moral',
                'id_picture'
            ];

            if (
                $application['applicant_type'] === 'transferee'
            ) {
                $requiredDocuments[] = 'transfer_credentials';
            } elseif (
                $application['applicant_type'] !== 'first_year'
            ) {
                throw new RuntimeException(
                    'Invalid applicant type.'
                );
            }

            $documentStmt = $this->db->prepare("
                SELECT
                    document_type,
                    document_status
                FROM applicant_documents
                WHERE application_id = ?
                  AND document_id IN (
                      SELECT MAX(document_id)
                      FROM applicant_documents
                      WHERE application_id = ?
                      GROUP BY document_type
                  )
                FOR UPDATE
            ");

            $documentStmt->execute([
                (int) $application['application_id'],
                (int) $application['application_id']
            ]);

            $documents = $documentStmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $approvedTypes = [];

            foreach ($documents as $document) {
                if ($document['document_status'] === 'approved') {
                    $approvedTypes[$document['document_type']] = true;
                }
            }

            foreach ($requiredDocuments as $requiredType) {
                if (!isset($approvedTypes[$requiredType])) {
                    throw new RuntimeException(
                        'All required applicant documents must be approved before enrollment approval.'
                    );
                }
            }

            return;
        }

        $documentStmt = $this->db->prepare("
            SELECT
                document_type,
                document_status
            FROM student_documents
            WHERE enrollment_id = ?
            FOR UPDATE
        ");

        $documentStmt->execute([$enrollmentId]);

        $documents = $documentStmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        $approvedTypes = [];

        foreach ($documents as $document) {
            if ($document['document_status'] === 'approved') {
                $approvedTypes[$document['document_type']] = true;
            }
        }

        foreach (self::LEGACY_REQUIRED_DOCUMENTS as $requiredType) {
            if (!isset($approvedTypes[$requiredType])) {
                throw new RuntimeException(
                    'All five required student documents must be approved before enrollment approval.'
                );
            }
        }
    }

    /**
- Assign subjects scheduled for the selected section.
     */
    private function assignScheduledSubjects(
        int $enrollmentId
    ): void {
        $scheduleStmt = $this->db->prepare("
            SELECT DISTINCT subject_id
            FROM class_schedules
            WHERE section_id = ?
            ORDER BY subject_id ASC
        ");

        $sectionStmt = $this->db->prepare("
            SELECT
                sec.section_id,
                sec.program_id,
                sec.year_level,
                sem.semester_name
            FROM enrollments e
            INNER JOIN sections sec
                ON sec.section_id = e.section_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            WHERE e.enrollment_id = ?
            LIMIT 1
        ");

        $sectionStmt->execute([$enrollmentId]);

        $section = $sectionStmt->fetch(PDO::FETCH_ASSOC);

        if (!$section) {
            throw new RuntimeException(
                'Enrollment section could not be found.'
            );
        }

        $scheduleStmt->execute([
            (int) $section['section_id']
        ]);

        $subjectIds = array_map(
            'intval',
            $scheduleStmt->fetchAll(PDO::FETCH_COLUMN)
        );

        if (empty($subjectIds)) {
            throw new RuntimeException(
                'No scheduled subjects are available for this section.'
            );
        }

        $subjectIds = $this->normalizeSubjectIds($subjectIds);

        $this->validateSubjectsAgainstCurriculum(
            $subjectIds,
            $section
        );

        $existingStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM enrollment_details
            WHERE enrollment_id = ?
        ");

        $existingStmt->execute([$enrollmentId]);

        if ((int) $existingStmt->fetchColumn() > 0) {
            throw new RuntimeException(
                'Enrollment subjects have already been assigned.'
            );
        }

        $insertStmt = $this->db->prepare("
            INSERT INTO enrollment_details (
                enrollment_id,
                subject_id
            )
            VALUES (?, ?)
        ");

        foreach ($subjectIds as $subjectId) {
            $insertStmt->execute([
                $enrollmentId,
                $subjectId
            ]);
        }
    }

    // ==================================================
    // DUPLICATE ENROLLMENT CHECKS
    // ==================================================

    public function hasExistingEnrollment(
        int $studentId,
        int $semesterId
    ): bool {
        if ($studentId <= 0 || $semesterId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM enrollments
            WHERE student_id = ?
              AND semester_id = ?
              AND enrollment_status IN ('pending', 'approved')
        ");

        $stmt->execute([
            $studentId,
            $semesterId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasOtherEnrollment(
        int $currentEnrollmentId,
        int $studentId,
        int $semesterId
    ): bool {
        if (
            $currentEnrollmentId <= 0 ||
            $studentId <= 0 ||
            $semesterId <= 0
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM enrollments
            WHERE student_id = ?
              AND semester_id = ?
              AND enrollment_status IN ('pending', 'approved')
              AND enrollment_id != ?
        ");

        $stmt->execute([
            $studentId,
            $semesterId,
            $currentEnrollmentId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // ==================================================
    // SECTION AND PROGRAM VALIDATION
    // ==================================================

    public function sectionMatchesSemester(
        int $sectionId,
        int $semesterId
    ): bool {
        if ($sectionId <= 0 || $semesterId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM sections sec
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            INNER JOIN semesters sem
                ON sem.semester_id = sec.semester_id
            INNER JOIN programs p
                ON p.program_id = sec.program_id
            WHERE sec.section_id = ?
              AND sec.semester_id = ?
              AND sec.school_year_id = sem.school_year_id
              AND sy.status = 'active'
              AND sem.status = 'active'
              AND p.program_status = 'active'
        ");

        $stmt->execute([
            $sectionId,
            $semesterId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function studentProgramMatchesSection(
        int $studentId,
        int $sectionId
    ): bool {
        if ($studentId <= 0 || $sectionId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM students s
            INNER JOIN sections sec
                ON sec.program_id = s.program_id
            WHERE s.student_id = ?
              AND sec.section_id = ?
        ");

        $stmt->execute([
            $studentId,
            $sectionId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function isSectionFull(
        int $sectionId,
        int $excludeEnrollmentId = 0
    ): bool {
        if ($sectionId <= 0 || $excludeEnrollmentId < 0) {
            return true;
        }

        $sectionStmt = $this->db->prepare("
            SELECT capacity
            FROM sections
            WHERE section_id = ?
            LIMIT 1
        ");

        $sectionStmt->execute([$sectionId]);

        $capacity = $sectionStmt->fetchColumn();

        if (
            $capacity === false ||
            $capacity === null ||
            (int) $capacity <= 0
        ) {
            return true;
        }

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM enrollments
            WHERE section_id = ?
              AND enrollment_status IN ('pending', 'approved')
              AND enrollment_id != ?
        ");

        $countStmt->execute([
            $sectionId,
            $excludeEnrollmentId
        ]);

        return (int) $countStmt->fetchColumn() >= (int) $capacity;
    }

    // ==================================================
    // GET ENROLLMENT SUBJECT IDS
    // ==================================================

    public function getEnrollmentSubjectIds(
        int $enrollmentId
    ): array {
        if ($enrollmentId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT subject_id
            FROM enrollment_details
            WHERE enrollment_id = ?
            ORDER BY subject_id ASC
        ");

        $stmt->execute([$enrollmentId]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    // ==================================================
    // UPDATE ENROLLMENT
    // ==================================================

    public function update(
        int $id,
        array $data
    ): bool {
        $id = $this->parsePositiveInteger(
            $id,
            'enrollment ID'
        );

        $studentId = $this->parsePositiveInteger(
            $data['student_id'] ?? null,
            'student ID'
        );

        $sectionId = $this->parsePositiveInteger(
            $data['section_id'] ?? null,
            'section ID'
        );

        $semesterId = $this->parsePositiveInteger(
            $data['semester_id'] ?? null,
            'semester ID'
        );

        $subjectIds = $this->normalizeSubjectIds(
            $data['subjects'] ?? []
        );

        $snapshotStmt = $this->db->prepare("
            SELECT
                enrollment_id,
                student_id,
                section_id,
                semester_id,
                enrollment_status,
                source_application_id
            FROM enrollments
            WHERE enrollment_id = ?
            LIMIT 1
        ");

        $snapshotStmt->execute([$id]);

        $snapshot = $snapshotStmt->fetch(PDO::FETCH_ASSOC);

        if (!$snapshot) {
            throw new RuntimeException(
                'Enrollment record not found.'
            );
        }

        if ($snapshot['enrollment_status'] !== 'pending') {
            throw new RuntimeException(
                'Only pending enrollments can be edited.'
            );
        }

        if (
            !empty($snapshot['source_application_id'])
        ) {
            throw new RuntimeException(
                'Applicant-generated enrollments cannot be edited here.'
            );
        }

        try {
            $this->db->beginTransaction();

            $section = $this->validateEnrollmentSelection(
                $studentId,
                $sectionId,
                $semesterId,
                $id
            );

            $this->validateSubjectsAgainstCurriculum(
                $subjectIds,
                $section
            );

            $enrollmentStmt = $this->db->prepare("
                SELECT
                    enrollment_id,
                    student_id,
                    section_id,
                    semester_id,
                    enrollment_status,
                    source_application_id
                FROM enrollments
                WHERE enrollment_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $enrollmentStmt->execute([$id]);

            $current = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                throw new RuntimeException(
                    'Enrollment record no longer exists.'
                );
            }

            if (
                (int) $current['student_id'] !==
                    (int) $snapshot['student_id'] ||
                (int) $current['section_id'] !==
                    (int) $snapshot['section_id'] ||
                (int) $current['semester_id'] !==
                    (int) $snapshot['semester_id'] ||
                $current['enrollment_status'] !== 'pending' ||
                $current['source_application_id'] !==
                    $snapshot['source_application_id'] ||
                !empty($current['source_application_id'])
            ) {
                throw new RuntimeException(
                    'The enrollment record changed while you were editing it. Please refresh and try again.'
                );
            }

            $updateStmt = $this->db->prepare("
                UPDATE enrollments
                SET
                    student_id = ?,
                    section_id = ?,
                    semester_id = ?
                WHERE enrollment_id = ?
                  AND enrollment_status = 'pending'
                  AND source_application_id IS NULL
            ");

            $updateStmt->execute([
                $studentId,
                $sectionId,
                $semesterId,
                $id
            ]);

            $verifyStmt = $this->db->prepare("
                SELECT
                    student_id,
                    section_id,
                    semester_id
                FROM enrollments
                WHERE enrollment_id = ?
                LIMIT 1
            ");

            $verifyStmt->execute([$id]);

            $verified = $verifyStmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$verified ||
                (int) $verified['student_id'] !== $studentId ||
                (int) $verified['section_id'] !== $sectionId ||
                (int) $verified['semester_id'] !== $semesterId
            ) {
                throw new RuntimeException(
                    'Unable to verify the updated enrollment information.'
                );
            }

            $deleteDetails = $this->db->prepare("
                DELETE FROM enrollment_details
                WHERE enrollment_id = ?
            ");

            $deleteDetails->execute([$id]);

            $insertDetails = $this->db->prepare("
                INSERT INTO enrollment_details (
                    enrollment_id,
                    subject_id
                )
                VALUES (?, ?)
            ");

            foreach ($subjectIds as $subjectId) {
                $insertDetails->execute([
                    $id,
                    $subjectId
                ]);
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

    // ==================================================
    // STUDENT ENROLLMENT HISTORY
    // ==================================================

    public function getStudentHistory(
        int $studentId
    ): array {
        if ($studentId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                e.enrollment_id,
                e.student_id,
                e.section_id,
                e.semester_id,
                e.enrollment_date,
                e.enrollment_status,
                sec.section_code,
                sem.semester_name,
                sy.school_year
            FROM enrollments e
            INNER JOIN sections sec
                ON sec.section_id = e.section_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            WHERE e.student_id = ?
            ORDER BY
                e.enrollment_date DESC,
                e.enrollment_id DESC
        ");

        $stmt->execute([$studentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==================================================
    // STUDENT PORTAL ENROLLMENTS
    // ==================================================

    public function getMyEnrollments(
        int $userId
    ): array {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                e.enrollment_id,
                e.source_application_id,
                e.enrollment_date,
                e.enrollment_status,
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                s.program_id,
                p.program_code,
                p.program_name,
                sec.section_code,
                sec.year_level,
                sem.semester_name,
                sy.school_year
            FROM students s
            INNER JOIN enrollments e
                ON e.student_id = s.student_id
            INNER JOIN sections sec
                ON sec.section_id = e.section_id
            LEFT JOIN programs p
                ON p.program_id = COALESCE(sec.program_id, s.program_id)
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            WHERE s.user_id = ?
            ORDER BY
                e.enrollment_date DESC,
                e.enrollment_id DESC
        ");

        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            if (empty($row['date_enlisted']) && !empty($row['enrollment_date'])) {
                $row['date_enlisted'] = $row['enrollment_date'];
            }

            if (
                empty($row['date_enrolled']) &&
                strtolower((string) ($row['enrollment_status'] ?? '')) === 'approved' &&
                !empty($row['enrollment_date'])
            ) {
                $row['date_enrolled'] = $row['enrollment_date'];
            }
        }
        unset($row);

        return $rows;
    }

    // ==================================================
    // FACULTY STUDENT ENROLLMENTS
    // ==================================================

    public function getStudentsByFacultyUserId(
        int $userId
    ): array {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT DISTINCT
                s.student_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.program_id,
                sec.section_id,
                sec.section_code,
                e.enrollment_id,
                e.semester_id,
                sem.semester_name,
                sy.school_year
            FROM students s
            INNER JOIN enrollments e
                ON e.student_id = s.student_id
            INNER JOIN sections sec
                ON sec.section_id = e.section_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            INNER JOIN school_years sy
                ON sy.school_year_id = sec.school_year_id
            INNER JOIN class_schedules cs
                ON cs.section_id = sec.section_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE f.user_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                s.last_name ASC,
                s.first_name ASC
        ");

        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}