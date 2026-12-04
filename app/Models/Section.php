
<?php


class Section
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function getAll(): array
    {
        $sql = "SELECT
                    sections.*,
                    programs.program_code,
                    programs.program_name,
                    school_years.school_year,
                    semesters.semester_name
                FROM sections
                INNER JOIN programs
                    ON sections.program_id = programs.program_id
                INNER JOIN school_years
                    ON sections.school_year_id = school_years.school_year_id
                INNER JOIN semesters
                    ON sections.semester_id = semesters.semester_id
                ORDER BY sections.section_id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
public function find(int $id): ?array
{
    $sql = "SELECT
                sections.*,
                programs.program_code,
                programs.program_name,
                school_years.school_year,
                semesters.semester_name
            FROM sections
            INNER JOIN programs
                ON sections.program_id = programs.program_id
            INNER JOIN school_years
                ON sections.school_year_id = school_years.school_year_id
            INNER JOIN semesters
                ON sections.semester_id = semesters.semester_id
            WHERE sections.section_id = ?";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$id]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ?: null;
} 
public function create(array $data): bool
{
    $sql = "INSERT INTO sections (
                program_id,
                school_year_id,
                semester_id,
                section_code,
                year_level,
                capacity
            ) VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        $data['program_id'],
        $data['school_year_id'],
        $data['semester_id'],
        $data['section_code'],
        $data['year_level'],
        $data['capacity']
    ]);
}

public function update(int $id, array $data): bool
{
    $sql = "UPDATE sections SET
                program_id = ?,
                school_year_id = ?,
                semester_id = ?,
                section_code = ?,
                year_level = ?,
                capacity = ?
            WHERE section_id = ?";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        $data['program_id'],
        $data['school_year_id'],
        $data['semester_id'],
        $data['section_code'],
        $data['year_level'],
        $data['capacity'],
        $id
    ]);
}

public function delete(int $id): bool
{
    $sql = "DELETE FROM sections WHERE section_id = ?";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([$id]);
}

/**
 * Get available sections for a student.
 * Only active programs, school years, and semesters
 * are included. Sections must have available capacity.
 */
public function getAvailableForStudent(int $studentId): array
{
    $sql = "
        SELECT
            sec.section_id,
            sec.section_code,
            sec.year_level,
            sec.capacity,
            p.program_code,
            p.program_name,
            sy.school_year,
            sem.semester_name,
            (
                SELECT COUNT(*)
                FROM enrollments e
                WHERE e.section_id = sec.section_id
                  AND e.enrollment_status IN ('pending', 'approved')
            ) AS enrolled_count

        FROM sections sec

        INNER JOIN students s
            ON s.program_id = sec.program_id

        INNER JOIN programs p
            ON p.program_id = sec.program_id

        INNER JOIN school_years sy
            ON sy.school_year_id = sec.school_year_id

        INNER JOIN semesters sem
            ON sem.semester_id = sec.semester_id

        WHERE s.student_id = :student_id
          AND p.program_status = 'active'
          AND sy.status = 'active'
          AND sem.status = 'active'
          AND sec.capacity > (
                SELECT COUNT(*)
                FROM enrollments e
                WHERE e.section_id = sec.section_id
                  AND e.enrollment_status IN ('pending', 'approved')
          )
          AND NOT EXISTS (
                SELECT 1
                FROM enrollments existing
                WHERE existing.student_id = s.student_id
                  AND existing.semester_id = sec.semester_id
                  AND existing.enrollment_status IN ('pending', 'approved')
          )

        ORDER BY
            sy.start_date ASC,
            sem.start_date ASC,
            sec.year_level ASC,
            sec.section_code ASC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':student_id' => $studentId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

}
