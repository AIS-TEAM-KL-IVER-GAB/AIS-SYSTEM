
<?php


class Curriculum
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all curriculum records
    public function getAll(): array
    {
        $sql = "SELECT
                    curriculum.curriculum_id,
                    curriculum.program_id,
                    curriculum.subject_id,
                    curriculum.year_level,
                    curriculum.semester_name,
                    programs.program_code,
                    programs.program_name,
                    subjects.subject_code,
                    subjects.subject_name,
                    subjects.units
                FROM curriculum
                INNER JOIN programs
                    ON curriculum.program_id = programs.program_id
                INNER JOIN subjects
                    ON curriculum.subject_id = subjects.subject_id
                ORDER BY
                    programs.program_code,
                    curriculum.year_level,
                    curriculum.semester_name,
                    subjects.subject_code";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get available programs
    public function getPrograms(): array
    {
        $stmt = $this->db->query(
            "SELECT program_id, program_code, program_name
             FROM programs
             ORDER BY program_code"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get available subjects
    public function getSubjects(): array
    {
        $stmt = $this->db->query(
            "SELECT subject_id, subject_code, subject_name, units
             FROM subjects
             ORDER BY subject_code"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Find one curriculum record
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM curriculum
             WHERE curriculum_id = ?
             LIMIT 1"
        );

        $stmt->execute([$id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Check duplicate subject in the same curriculum placement
    public function exists(
        int $programId,
        int $subjectId,
        int $yearLevel,
        string $semesterName,
        int $excludeId = 0
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM curriculum
                WHERE program_id = ?
                  AND subject_id = ?
                  AND year_level = ?
                  AND semester_name = ?
                  AND curriculum_id != ?";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            $programId,
            $subjectId,
            $yearLevel,
            $semesterName,
            $excludeId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // Create curriculum record
    public function create(array $data): bool
    {
        $sql = "INSERT INTO curriculum
                    (program_id, subject_id, year_level, semester_name)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['program_id'],
            $data['subject_id'],
            $data['year_level'],
            $data['semester_name']
        ]);
    }

    // Update curriculum record
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE curriculum
                SET program_id = ?,
                    subject_id = ?,
                    year_level = ?,
                    semester_name = ?
                WHERE curriculum_id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['program_id'],
            $data['subject_id'],
            $data['year_level'],
            $data['semester_name'],
            $id
        ]);
    }

    // Delete curriculum record
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM curriculum
             WHERE curriculum_id = ?"
        );

        return $stmt->execute([$id]);
    }
}
