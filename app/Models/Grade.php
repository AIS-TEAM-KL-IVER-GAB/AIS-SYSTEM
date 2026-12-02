
<?php

class Grade
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get all grades.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                g.*,
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code
            FROM grades g
            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id
            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id
            INNER JOIN students s
                ON e.student_id = s.student_id
            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id
            INNER JOIN sections sec
                ON e.section_id = sec.section_id
            ORDER BY s.last_name, s.first_name, sub.subject_code
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get academic standing of approved enrolled students.
     *
     * If $facultyUserId is supplied, show only students
     * enrolled in subjects assigned to that faculty.
     */
    public function getAcademicStanding(?int $facultyUserId = null): array
    {
        $sql = "
            SELECT
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code,

                COUNT(DISTINCT ed.enrollment_detail_id)
                    AS total_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.remarks = 'PASSED'
                    THEN ed.enrollment_detail_id
                END) AS passed_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.remarks = 'FAILED'
                    THEN ed.enrollment_detail_id
                END) AS failed_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.remarks = 'INCOMPLETE'
                    THEN ed.enrollment_detail_id
                END) AS incomplete_subjects,

                CASE
                    WHEN COUNT(DISTINCT CASE
                        WHEN g.remarks = 'INCOMPLETE'
                        THEN ed.enrollment_detail_id
                    END) > 0
                    THEN 'INCOMPLETE'

                    WHEN COUNT(DISTINCT CASE
                        WHEN g.remarks = 'FAILED'
                        THEN ed.enrollment_detail_id
                    END) > 0
                    THEN 'AT RISK'

                    ELSE 'GOOD STANDING'
                END AS academic_standing

            FROM students s

            INNER JOIN enrollments e
                ON s.student_id = e.student_id

            INNER JOIN enrollment_details ed
                ON e.enrollment_id = ed.enrollment_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            LEFT JOIN grades g
                ON ed.enrollment_detail_id = g.enrollment_detail_id

            WHERE e.enrollment_status = 'approved'
        ";

        $params = [];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= "
            GROUP BY
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code

            ORDER BY
                s.last_name ASC,
                s.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get approved enrollment subjects for grade encoding.
     */
    public function getEnrolledSubjects(): array
    {
        $sql = "
            SELECT
                ed.enrollment_detail_id,
                e.enrollment_id,
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_id,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code,
                sem.semester_name,
                sy.school_year
            FROM enrollment_details ed
            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id
            INNER JOIN students s
                ON e.student_id = s.student_id
            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id
            INNER JOIN sections sec
                ON e.section_id = sec.section_id
            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id
            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id
            WHERE e.enrollment_status = 'approved'
            ORDER BY s.last_name, s.first_name, sub.subject_code
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find grade by ID.
     */
    public function find(int $id): ?array
    {
        $sql = "
            SELECT *
            FROM grades
            WHERE grade_id = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Find grade by enrollment detail ID.
     */
    public function findByEnrollmentDetail(int $enrollmentDetailId): ?array
    {
        $sql = "
            SELECT *
            FROM grades
            WHERE enrollment_detail_id = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$enrollmentDetailId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Create grade.
     */
    public function create(array $data): bool
    {
        $midterm = isset($data['midterm']) && $data['midterm'] !== ''
            ? (float) $data['midterm']
            : null;

        $final = isset($data['final']) && $data['final'] !== ''
            ? (float) $data['final']
            : null;

        $finalGrade = null;
        $gradeFigure = null;
        $remarks = 'INCOMPLETE';

        if ($midterm !== null && $final !== null) {
            $finalGrade = round(($midterm * 0.50) + ($final * 0.50), 2);
            $gradeFigure = $finalGrade;
            $remarks = $finalGrade <= 3.00 ? 'PASSED' : 'FAILED';
        }

        $sql = "
            INSERT INTO grades (
                enrollment_detail_id,
                midterm,
                final,
                final_grade,
                grade_figure,
                remarks
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['enrollment_detail_id'],
            $midterm,
            $final,
            $finalGrade,
            $gradeFigure,
            $remarks
        ]);
    }

    /**
     * Update grade.
     */
    public function update(int $id, array $data): bool
    {
        $midterm = isset($data['midterm']) && $data['midterm'] !== ''
            ? (float) $data['midterm']
            : null;

        $final = isset($data['final']) && $data['final'] !== ''
            ? (float) $data['final']
            : null;

        $finalGrade = null;
        $gradeFigure = null;
        $remarks = 'INCOMPLETE';

        if ($midterm !== null && $final !== null) {
            $finalGrade = round(($midterm * 0.50) + ($final * 0.50), 2);
            $gradeFigure = $finalGrade;
            $remarks = $finalGrade <= 3.00 ? 'PASSED' : 'FAILED';
        }

        $sql = "
            UPDATE grades
            SET
                midterm = ?,
                final = ?,
                final_grade = ?,
                grade_figure = ?,
                remarks = ?
            WHERE grade_id = ?
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $midterm,
            $final,
            $finalGrade,
            $gradeFigure,
            $remarks,
            $id
        ]);
    }

    /**
     * Delete grade.
     */
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM grades
            WHERE grade_id = ?
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Get grades of the logged-in student.
     */
    public function getMyGrades(int $userId): array
    {
        $sql = "
            SELECT
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code,
                sem.semester_name,
                sy.school_year,
                e.enrollment_status,
                g.midterm,
                g.final,
                g.final_grade,
                g.grade_figure,
                g.remarks
            FROM students s
            INNER JOIN enrollments e
                ON s.student_id = e.student_id
            INNER JOIN enrollment_details ed
                ON e.enrollment_id = ed.enrollment_id
            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id
            INNER JOIN sections sec
                ON e.section_id = sec.section_id
            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id
            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id
            LEFT JOIN grades g
                ON ed.enrollment_detail_id = g.enrollment_detail_id
            WHERE s.user_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                sy.school_year DESC,
                sem.semester_name DESC,
                sub.subject_code ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
