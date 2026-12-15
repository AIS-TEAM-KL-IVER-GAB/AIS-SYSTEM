<?php

class Student
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function getAll(): array
    {
        $sql = "SELECT
                    s.*,
                    p.program_code,
                    p.program_name,
                    d.department_name
                FROM students s
                INNER JOIN programs p
                    ON s.program_id = p.program_id
                LEFT JOIN departments d
                    ON p.department_id = d.department_id
                ORDER BY s.student_id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): array|false
    {
        $stmt =$this->db->prepare(
            "SELECT *
             FROM students
             WHERE student_id = :id
             LIMIT 1"
        );

        $stmt->execute([':id' =>$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPrograms(): array
    {
        $sql = "SELECT
                    program_id,
                    program_code,
                    program_name
                FROM programs
                WHERE program_status = 'active'
                ORDER BY program_name ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): bool
    {
        $sql = "INSERT INTO students (
                    program_id,
                    student_number,
                    first_name,
                    middle_name,
                    last_name,
                    birth_date,
                    email,
                    contact_number,
                    student_status
                ) VALUES (
                    :program_id,
                    :student_number,
                    :first_name,
                    :middle_name,
                    :last_name,
                    :birth_date,
                    :email,
                    :contact_number,
                    :student_status
                )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':program_id' => $data['program_id'],
            ':student_number' => $data['student_number'],
            ':first_name' => $data['first_name'],
            ':middle_name' => ($data['middle_name'] ?? '') !== ''
                ? $data['middle_name'] : null,
            ':last_name' => $data['last_name'],
            ':birth_date' => ($data['birth_date'] ?? '') !== ''
                ? $data['birth_date'] : null,
            ':email' => ($data['email'] ?? '') !== ''
                ? $data['email'] : null,
            ':contact_number' => ($data['contact_number'] ?? '') !== ''
                ? $data['contact_number'] : null,
            ':student_status' => $data['student_status']
        ]);
    }

    public function getStudentDetails(int $id): array|false
    {
        $sql = "SELECT
                    s.*,
                    p.program_code,
                    p.program_name,
                    d.department_name
                FROM students s
                INNER JOIN programs p
                    ON s.program_id = p.program_id
                LEFT JOIN departments d
                    ON p.department_id = d.department_id
                WHERE s.student_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' =>$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update(int $id, array$data): bool
    {
        $sql = "UPDATE students SET
                    program_id = :program_id,
                    student_number = :student_number,
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    birth_date = :birth_date,
                    email = :email,
                    contact_number = :contact_number,
                    student_status = :student_status
                WHERE student_id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':program_id' => $data['program_id'],
            ':student_number' => $data['student_number'],
            ':first_name' => $data['first_name'],
            ':middle_name' => ($data['middle_name'] ?? '') !== ''
                ? $data['middle_name'] : null,
            ':last_name' => $data['last_name'],
            ':birth_date' => ($data['birth_date'] ?? '') !== ''
                ? $data['birth_date'] : null,
            ':email' => ($data['email'] ?? '') !== ''
                ? $data['email'] : null,
            ':contact_number' => ($data['contact_number'] ?? '') !== ''
                ? $data['contact_number'] : null,
            ':student_status' => $data['student_status'],
            ':id' => $id
        ]);
    }

    public function deactivate(int $id): bool
    {
        $sql = "UPDATE students
                SET student_status = 'inactive'
                WHERE student_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' =>$id]);
    }

    public function getMyProfile(int $userId): array|false
    {
        $sql = "SELECT
                    s.*,
                    p.program_code,
                    p.program_name,
                    d.department_name
                FROM students s
                INNER JOIN programs p
                    ON s.program_id = p.program_id
                LEFT JOIN departments d
                    ON p.department_id = d.department_id
                WHERE s.user_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' =>$userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update only the logged-in student's editable profile fields.
     *
     * Protected fields:
     * - first_name
     * - last_name
     * - student_number
     * - program_id
     * - student_status
     * - user_id
     */
    public function updateMyProfile(int $userId, array$data): bool
    {
        $sql = "UPDATE students SET
                    middle_name = :middle_name,
                    birth_date = :birth_date,
                    email = :email,
                    contact_number = :contact_number,
                    profile_picture = :profile_picture,

                    sex_at_birth = :sex_at_birth,
                    birth_place = :birth_place,
                    civil_status = :civil_status,
                    sexual_orientation = :sexual_orientation,
                    gender_identity = :gender_identity,
                    citizenship = :citizenship,
                    religion = :religion,

                    region = :region,
                    province = :province,
                    city = :city,
                    barangay = :barangay,
                    house_lot_no = :house_lot_no,
                    street = :street,
                    zip_code = :zip_code

                WHERE user_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':middle_name' => ($data['middle_name'] ?? '') !== ''
                ? $data['middle_name'] : null,

            ':birth_date' => ($data['birth_date'] ?? '') !== ''
                ? $data['birth_date'] : null,

            ':email' => ($data['email'] ?? '') !== ''
                ? $data['email'] : null,

            ':contact_number' => ($data['contact_number'] ?? '') !== ''
                ? $data['contact_number'] : null,

            ':profile_picture' => ($data['profile_picture'] ?? '') !== ''
                ? $data['profile_picture'] : null,

            ':sex_at_birth' => ($data['sex_at_birth'] ?? '') !== ''
                ? $data['sex_at_birth'] : null,

            ':birth_place' => ($data['birth_place'] ?? '') !== ''
                ? $data['birth_place'] : null,

            ':civil_status' => ($data['civil_status'] ?? '') !== ''
                ? $data['civil_status'] : null,

            ':sexual_orientation' => ($data['sexual_orientation'] ?? '') !== ''
                ? $data['sexual_orientation'] : null,

            ':gender_identity' => ($data['gender_identity'] ?? '') !== ''
                ? $data['gender_identity'] : null,

            ':citizenship' => ($data['citizenship'] ?? '') !== ''
                ? $data['citizenship'] : null,

            ':religion' => ($data['religion'] ?? '') !== ''
                ? $data['religion'] : null,

            ':region' => ($data['region'] ?? '') !== ''
                ? $data['region'] : null,

            ':province' => ($data['province'] ?? '') !== ''
                ? $data['province'] : null,

            ':city' => ($data['city'] ?? '') !== ''
                ? $data['city'] : null,

            ':barangay' => ($data['barangay'] ?? '') !== ''
                ? $data['barangay'] : null,

            ':house_lot_no' => ($data['house_lot_no'] ?? '') !== ''
                ? $data['house_lot_no'] : null,

            ':street' => ($data['street'] ?? '') !== ''
                ? $data['street'] : null,

            ':zip_code' => ($data['zip_code'] ?? '') !== ''
                ? $data['zip_code'] : null,

            ':user_id' => $userId
        ]);
    }
}