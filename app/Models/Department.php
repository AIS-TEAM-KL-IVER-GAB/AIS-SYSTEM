<?php


class Department
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all departments
    public function getAll(): array
    {
        $sql = "SELECT * FROM departments
                ORDER BY department_id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    // Find department by ID
    public function find(int $id): array|false
    {
        $sql = "SELECT * FROM departments
                WHERE department_id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }


    // Create new department
public function create(array $data): bool
{
    $sql = "INSERT INTO departments
            (department_code, department_name, description)
            VALUES
            (:department_code, :department_name, :description)";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':department_code' => $data['department_code'],
        ':department_name' => $data['department_name'],
        ':description' => $data['description'] ?: null
    ]);
}

// Update department
public function update(int $id, array $data): bool
{
    $sql = "UPDATE departments SET
                department_code = :department_code,
                department_name = :department_name,
                description = :description
            WHERE department_id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':department_code' => $data['department_code'],
        ':department_name' => $data['department_name'],
        ':description' => $data['description'] ?: null,
        ':id' => $id
    ]);
}
// Delete department
public function delete(int $id): bool
{
    $sql = "DELETE FROM departments
            WHERE department_id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':id' => $id
    ]);
}


}
