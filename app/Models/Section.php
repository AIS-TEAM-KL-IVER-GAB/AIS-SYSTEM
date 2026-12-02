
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

}
