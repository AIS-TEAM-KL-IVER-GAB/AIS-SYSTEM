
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

    // Create enrollment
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

    // Update enrollment status
    public function updateStatus(int $id, string $status): bool
    {
        $allowedStatuses = [
            'pending',
            'approved',
            'rejected',
            'cancelled'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $sql = "UPDATE enrollments
                SET enrollment_status = ?
                WHERE enrollment_id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([$status, $id]);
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

        // Treat a nonexistent section as unavailable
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

            // Lock and verify pending enrollment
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

            // Update enrollment information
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

            // Delete previous subjects
            $sql = "DELETE FROM enrollment_details
                    WHERE enrollment_id = ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);

            // Insert updated subjects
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
    // Retrieves only the enrollments linked to
    // the logged-in user's student account.
    // ==========================================

    public function getMyEnrollments(int $userId): array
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

                WHERE students.user_id = ?

                GROUP BY
                    enrollments.enrollment_id,
                    enrollments.enrollment_date,
                    enrollments.enrollment_status,
                    sections.section_code,
                    semesters.semester_name,
                    school_years.school_year

                ORDER BY enrollments.enrollment_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // FACULTY: GET MY ASSIGNED STUDENTS
    // Shows only students enrolled in subjects
    // assigned to the logged-in Faculty account.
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
