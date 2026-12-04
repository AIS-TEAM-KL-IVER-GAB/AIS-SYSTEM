
<?php

class AdminSeeder
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function run(): void
    {
        // Find the Super Administrator role.
        $roleStmt = $this->db->prepare(
            "SELECT role_id FROM roles
             WHERE role_name = :role_name
             LIMIT 1"
        );

        $roleStmt->execute([
            ':role_name' => 'Super Administrator'
        ]);

        $role = $roleStmt->fetch(PDO::FETCH_ASSOC);

        if (!$role) {
            throw new RuntimeException(
                'Super Administrator role not found. Run RoleSeeder first.'
            );
        }

        $roleId = (int) $role['role_id'];

        // Preserve an existing Super Administrator account.
        $existingStmt = $this->db->prepare(
            "SELECT user_id, username
             FROM users
             WHERE role_id = :role_id
             LIMIT 1"
        );

        $existingStmt->execute([
            ':role_id' => $roleId
        ]);

        $existingAdmin = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingAdmin) {
            echo "Super Administrator already exists: "
                . $existingAdmin['username']
                . ". No changes made.\n";
            return;
        }

        // Credentials are required only when no administrator exists.
        $username = trim((string) getenv('AIS_ADMIN_USERNAME'));
        $email = trim((string) getenv('AIS_ADMIN_EMAIL'));
        $password = (string) getenv('AIS_ADMIN_PASSWORD');

        if ($username === '' || $email === '' || $password === '') {
            throw new RuntimeException(
                'Set AIS_ADMIN_USERNAME, AIS_ADMIN_EMAIL, and AIS_ADMIN_PASSWORD.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid administrator email.');
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Administrator password must be at least 12 characters.'
            );
        }

        // Prevent username or email conflicts.
        $checkStmt = $this->db->prepare(
            "SELECT user_id FROM users
             WHERE username = :username OR email = :email
             LIMIT 1"
        );

        $checkStmt->execute([
            ':username' => $username,
            ':email' => $email
        ]);

        if ($checkStmt->fetch()) {
            throw new RuntimeException(
                'Username or email is already being used.'
            );
        }

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $insertStmt = $this->db->prepare(
            "INSERT INTO users
                (role_id, username, email, password, account_status)
             VALUES
                (:role_id, :username, :email, :password, 'active')"
        );

        $insertStmt->execute([
            ':role_id' => $roleId,
            ':username' => $username,
            ':email' => $email,
            ':password' => $hashedPassword
        ]);

        echo "Initial Super Administrator created successfully.\n";
    }
}
