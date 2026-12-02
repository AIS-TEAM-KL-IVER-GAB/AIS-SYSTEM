
<?php


class Subject
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all subjects
    public function getAll(): array
    {
        $sql = "SELECT *
                FROM subjects
                ORDER BY subject_id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    // Find subject by ID
    public function find(int $id): array|false
    {
        $sql = "SELECT *
                FROM subjects
                WHERE subject_id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    // Create new subject
    public function create(array $data): bool
    {
        $sql = "INSERT INTO subjects
                (subject_code, subject_name, units, description, status)
                VALUES
                (:subject_code, :subject_name, :units, :description, :status)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':subject_code' => $data['subject_code'],
            ':subject_name' => $data['subject_name'],
            ':units' => $data['units'],
            ':description' => $data['description'],
            ':status' => $data['status']
        ]);
    }
    // Update existing subject
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE subjects
                SET subject_code = :subject_code,
                    subject_name = :subject_name,
                    units = :units,
                    description = :description,
                    status = :status
                WHERE subject_id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':subject_code' => $data['subject_code'],
            ':subject_name' => $data['subject_name'],
            ':units' => $data['units'],
            ':description' => $data['description'],
            ':status' => $data['status'],
            ':id' => $id
        ]);
    }
    // Delete subject
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM subjects
                WHERE subject_id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id
        ]);
    }


}
