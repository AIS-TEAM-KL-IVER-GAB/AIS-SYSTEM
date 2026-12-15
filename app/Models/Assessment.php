
<?php

class Assessment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get all assessments.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                a.*,
                e.enrollment_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code
            FROM assessments a
            INNER JOIN enrollments e
                ON a.enrollment_id = e.enrollment_id
            INNER JOIN students s
                ON e.student_id = s.student_id
            INNER JOIN sections sec
                ON e.section_id = sec.section_id
            ORDER BY a.assessment_date DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get approved enrollments.
     */
    public function getEnrollments(): array
    {
        $sql = "
            SELECT
                e.enrollment_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code
            FROM enrollments e
            INNER JOIN students s
                ON e.student_id = s.student_id
            INNER JOIN sections sec
                ON e.section_id = sec.section_id
            WHERE e.enrollment_status = 'approved'
            ORDER BY s.last_name ASC, s.first_name ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find assessment.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM assessments
            WHERE assessment_id = ?
        ");

        $stmt->execute([$id]);

        $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

        return $assessment ?: null;
    }

    /**
     * Create assessment.
     */
    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO assessments (
                enrollment_id,
                total_amount,
                assessment_date,
                remarks
            ) VALUES (?, ?, ?, ?)
        ");

        return $stmt->execute([
            $data['enrollment_id'],
            $data['total_amount'],
            $data['assessment_date'],
            $data['remarks']
        ]);
    }

    /**
     * Update assessment.
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE assessments
            SET
                enrollment_id = ?,
                total_amount = ?,
                assessment_date = ?,
                remarks = ?
            WHERE assessment_id = ?
        ");

        return $stmt->execute([
            $data['enrollment_id'],
            $data['total_amount'],
            $data['assessment_date'],
            $data['remarks'],
            $id
        ]);
    }

    /**
     * Delete assessment.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM assessments
            WHERE assessment_id = ?
        ");

        return $stmt->execute([$id]);
    }

    /**
     * Get assessments belonging to the logged-in student.
     */
    public function getMyAssessments(int $userId): array
    {
        $sql = "
            SELECT
                a.assessment_id,
                a.total_amount,
                a.assessment_date,
                a.remarks,
                e.enrollment_id,
                e.enrollment_status,
                sec.section_code,
                sem.semester_name,
                sy.school_year,

                COALESCE(p.total_paid, 0) AS total_paid,

                (
                    a.total_amount - COALESCE(p.total_paid, 0)
                ) AS remaining_balance

            FROM students s

            INNER JOIN enrollments e
                ON s.student_id = e.student_id

            INNER JOIN assessments a
                ON e.enrollment_id = a.enrollment_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            LEFT JOIN (
                SELECT
                    assessment_id,
                    SUM(amount_paid) AS total_paid
                FROM payments
                GROUP BY assessment_id
            ) p
                ON a.assessment_id = p.assessment_id

            WHERE s.user_id = ?

            ORDER BY
                sy.school_year DESC,
                sem.semester_name DESC,
                a.assessment_date DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
