
<?php


class Program
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all programs with department information
    public function getAll(): array
    {
        $sql = "SELECT
                    p.*,
                    d.department_name,
                    d.department_code
                FROM programs p
                INNER JOIN departments d
                    ON p.department_id = d.department_id
                ORDER BY p.program_id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    // Find program by ID
    public function find(int $id): array|false
    {
        $sql = "SELECT *
                FROM programs
                WHERE program_id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    // Get all departments
    public function getDepartments(): array
    {
        $sql = "SELECT *
                FROM departments
                ORDER BY department_name ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    // Create new program
public function create(array $data): bool
{
    $sql = "INSERT INTO programs
            (department_id, program_code, program_name, degree_type, program_status)
            VALUES
            (:department_id, :program_code, :program_name, :degree_type, :program_status)";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':department_id' => $data['department_id'],
        ':program_code' => $data['program_code'],
        ':program_name' => $data['program_name'],
        ':degree_type' => $data['degree_type'] ?: null,
        ':program_status' => $data['program_status']
    ]);
}

 // Update existing program
public function update(int $id, array $data): bool
{
    $sql = "UPDATE programs SET
                department_id = :department_id,
                program_code = :program_code,
                program_name = :program_name,
                degree_type = :degree_type,
                program_status = :program_status
            WHERE program_id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':department_id' => $data['department_id'],
        ':program_code' => $data['program_code'],
        ':program_name' => $data['program_name'],
        ':degree_type' => $data['degree_type'] ?: null,
        ':program_status' => $data['program_status'],
        ':id' => $id
    ]);
}


    // Delete existing program
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM programs
                WHERE program_id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id
        ]);
    }


}
