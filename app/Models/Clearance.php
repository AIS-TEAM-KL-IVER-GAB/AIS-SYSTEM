<?php

class Clearance
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get the active school year and semester.
     * Uses the same selection logic as the Student Portal.
     */
    public function getActiveTerm(): ?array
    {
        $stmt = $this->db->query("
            SELECT
                sem.semester_id,
                sem.semester_name,
                sy.school_year_id,
                sy.school_year
            FROM semesters sem
            INNER JOIN school_years sy
                ON sy.school_year_id = sem.school_year_id
            ORDER BY
                CASE
                    WHEN LOWER(COALESCE(sem.status, '')) IN ('active', 'current', 'open') THEN 0
                    WHEN LOWER(COALESCE(sy.status, '')) IN ('active', 'current', 'open') THEN 1
                    ELSE 2
                END,
                sy.school_year DESC,
                sem.semester_id DESC
            LIMIT 1
        ");

        $term = $stmt->fetch(PDO::FETCH_ASSOC);

        return $term ?: null;
    }

    /**
     * Get active clearance offices.
     */
    public function getActiveOffices(): array
    {
        $stmt = $this->db->query("
            SELECT
                clearance_office_id,
                office_name,
                room_location,
                sort_order
            FROM clearance_offices
            WHERE is_active = 1
            ORDER BY sort_order ASC, clearance_office_id ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get student clearance records for a specific term.
     */
    public function getRecords(
        int $schoolYearId,
        int $semesterId,
        array $filters = []
    ): array {
        $sql = "
            SELECT
                s.student_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.student_status,
                p.program_code,
                p.program_name,
                d.department_name,
                co.clearance_office_id,
                co.office_name,
                co.room_location,
                COALESCE(
                    sc.status,
                    'not_yet_cleared'
                ) AS clearance_status,
                sc.remarks,
                sc.cleared_at,
                sc.updated_at
            FROM students s
            LEFT JOIN programs p
                ON p.program_id = s.program_id
            LEFT JOIN departments d
                ON d.department_id = p.department_id
            CROSS JOIN clearance_offices co
            LEFT JOIN student_clearances sc
                ON sc.student_id = s.student_id
                AND sc.clearance_office_id = co.clearance_office_id
                AND sc.school_year_id = ?
                AND sc.semester_id = ?
            WHERE co.is_active = 1
        ";

        $params = [
            $schoolYearId,
            $semesterId
        ];

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $sql .= "
                AND (
                    s.student_number LIKE ?
                    OR s.first_name LIKE ?
                    OR s.middle_name LIKE ?
                    OR s.last_name LIKE ?
                    OR CONCAT_WS(
                        ' ',
                        s.first_name,
                        s.middle_name,
                        s.last_name
                    ) LIKE ?
                )
            ";

            $keyword = '%' . $search . '%';

            for ($i = 0; $i < 5; $i++) {
                $params[] = $keyword;
            }
        }

        $officeId = (int) ($filters['office_id'] ?? 0);

        if ($officeId > 0) {
            $sql .= " AND co.clearance_office_id = ?";
            $params[] = $officeId;
        }

        $status = (string) ($filters['status'] ?? '');

        if (in_array(
            $status,
            ['cleared', 'not_yet_cleared'],
            true
        )) {
            $sql .= " AND COALESCE(sc.status, 'not_yet_cleared') = ?";
            $params[] = $status;
        }

        $sql .= "
            ORDER BY
                s.student_number ASC,
                co.sort_order ASC,
                co.clearance_office_id ASC
            LIMIT 1000
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a student.
     */
    public function findStudent(int $studentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                student_id,
                student_number,
                first_name,
                middle_name,
                last_name,
                student_status
            FROM students
            WHERE student_id = ?
            LIMIT 1
        ");

        $stmt->execute([$studentId]);

        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        return $student ?: null;
    }

    /**
     * Find an active clearance office.
     */
    public function findActiveOffice(int $officeId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                clearance_office_id,
                office_name
            FROM clearance_offices
            WHERE clearance_office_id = ?
              AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([$officeId]);

        $office = $stmt->fetch(PDO::FETCH_ASSOC);

        return $office ?: null;
    }

    /**
     * Find an existing clearance record for a student and term.
     */
    public function findClearance(
        int $studentId,
        int $officeId,
        int $schoolYearId,
        int $semesterId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT
                clearance_id,
                status,
                remarks,
                cleared_at
            FROM student_clearances
            WHERE student_id = ?
              AND clearance_office_id = ?
              AND school_year_id = ?
              AND semester_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $studentId,
            $officeId,
            $schoolYearId,
            $semesterId
        ]);

        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        return $record ?: null;
    }

    /**
     * Create or update a clearance record.
     *
     * The existing unique key prevents duplicate records
     * for the same student, office, school year and semester.
     */
    public function saveClearance(
        int $studentId,
        int $officeId,
        int $schoolYearId,
        int $semesterId,
        string $status,
        ?string $remarks
    ): bool {
        if (!in_array(
            $status,
            ['cleared', 'not_yet_cleared'],
            true
        )) {
            return false;
        }

        $clearedAt = $status === 'cleared'
            ? date('Y-m-d H:i:s')
            : null;

        $stmt = $this->db->prepare("
            INSERT INTO student_clearances (
                student_id,
                clearance_office_id,
                school_year_id,
                semester_id,
                status,
                remarks,
                cleared_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                remarks = VALUES(remarks),
                cleared_at = VALUES(cleared_at)
        ");

        return $stmt->execute([
            $studentId,
            $officeId,
            $schoolYearId,
            $semesterId,
            $status,
            $remarks,
            $clearedAt
        ]);
    }
}