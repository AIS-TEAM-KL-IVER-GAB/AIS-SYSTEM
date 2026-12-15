
<?php

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all users with their assigned roles
    public function getAll(): array
    {
        $sql = "
            SELECT
                u.user_id,
                u.role_id,
                u.username,
                u.email,
                u.account_status,
                u.created_at,
                r.role_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.role_id
            ORDER BY u.user_id DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Find user by ID
    public function find(int $userId): ?array
    {
        $sql = "
            SELECT
                user_id,
                role_id,
                username,
                email,
                account_status,
                created_at
            FROM users
            WHERE user_id = :user_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    // Get available roles
    public function getRoles(): array
    {
        $stmt = $this->db->query("
            SELECT role_id, role_name
            FROM roles
            ORDER BY role_id ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get faculty records without linked user accounts
    public function getAvailableFaculty(): array
    {
        $sql = "
            SELECT
                faculty_id,
                employee_number,
                first_name,
                last_name
            FROM faculty
            WHERE user_id IS NULL
            ORDER BY last_name, first_name
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
