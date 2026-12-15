<?php

class RoleSeeder
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function run(): void
    {
        $roles = [
            [
                'role_name' => 'Super Administrator',
                'description' => 'Has full access to all system modules and settings.'
            ],
            [
                'role_name' => 'Registrar',
                'description' => 'Manages student records, applications, and enrollment.'
            ],
            [
                'role_name' => 'Academic Administrator',
                'description' => 'Manages academic programs, curriculum, and academic records.'
            ],
            [
                'role_name' => 'Faculty',
                'description' => 'Manages assigned classes, attendance, and student grades.'
            ],
            [
                'role_name' => 'Student',
                'description' => 'Accesses personal academic and enrollment information.'
            ],
            [
                'role_name' => 'Cashier',
                'description' => 'Manages student assessments, payments, and receipts.'
            ],
            [
                'role_name' => 'Applicant',
                'description' => 'Manages admission applications and required documents.'
            ]
        ];

        $sql = "
            INSERT IGNORE INTO roles (role_name, description)
            VALUES (:role_name, :description)
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($roles as $role) {
            $stmt->execute([
                ':role_name' => $role['role_name'],
                ':description' => $role['description']
            ]);
        }

        echo "Role seeding completed successfully.\n";
    }
}