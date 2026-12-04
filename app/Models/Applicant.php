
<?php

class Applicant
{
    private PDO $db;

    private const REQUIRED_DOCUMENTS = [
        'birth_certificate',
        'form_138',
        'good_moral',
        'transfer_credentials',
        'id_picture',
    ];

    private const DOCUMENT_LABELS = [
        'birth_certificate' => 'Birth Certificate',
        'form_138' => 'Form 138',
        'good_moral' => 'Good Moral Certificate',
        'transfer_credentials' => 'Transfer Credentials',
        'id_picture' => 'ID Picture',
    ];

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function getRequiredDocuments(
        string $applicantType = 'first_year'
    ): array {
        if (!in_array($applicantType, ['first_year', 'transferee'], true)) {
            throw new InvalidArgumentException('Invalid applicant type.');
        }

        if ($applicantType === 'first_year') {
            return array_values(array_filter(
                self::REQUIRED_DOCUMENTS,
                fn ($document) => $document !== 'transfer_credentials'
            ));
        }

        return self::REQUIRED_DOCUMENTS;
    }

    public function getActiveDepartments(): array
    {
        $stmt = $this->db->query("
            SELECT department_id, department_code, department_name
            FROM departments
            ORDER BY department_name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProgramsByDepartment(int $departmentId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                program_id,
                department_id,
                program_code,
                program_name,
                degree_type
            FROM programs
            WHERE department_id = ?
              AND program_status = 'active'
            ORDER BY program_name ASC
        ");

        $stmt->execute([$departmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isValidProgram(
        int $departmentId,
        int $programId
    ): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM programs
            WHERE program_id = ?
              AND department_id = ?
              AND program_status = 'active'
        ");

        $stmt->execute([$programId, $departmentId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function findByUserId(int $userId): array|false
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM applicant_profiles
            WHERE user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createProfile(int $userId, array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO applicant_profiles (
                user_id,
                first_name,
                middle_name,
                last_name
            ) VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $userId,
            trim($data['first_name']),
            trim($data['middle_name'] ?? '') ?: null,
            trim($data['last_name'])
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE applicant_profiles
            SET
                first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                birth_date = :birth_date,
                contact_number = :contact_number,
                sex_at_birth = :sex_at_birth,
                birth_place = :birth_place,
                civil_status = :civil_status,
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
            LIMIT 1
        ");

        return $stmt->execute([
            ':first_name' => trim($data['first_name']),
            ':middle_name' => trim($data['middle_name'] ?? '') ?: null,
            ':last_name' => trim($data['last_name']),
            ':birth_date' => $data['birth_date'] ?: null,
            ':contact_number' => trim($data['contact_number'] ?? '') ?: null,
            ':sex_at_birth' => $data['sex_at_birth'] ?: null,
            ':birth_place' => trim($data['birth_place'] ?? '') ?: null,
            ':civil_status' => $data['civil_status'] ?: null,
            ':citizenship' => trim($data['citizenship'] ?? '') ?: null,
            ':religion' => trim($data['religion'] ?? '') ?: null,
            ':region' => trim($data['region'] ?? '') ?: null,
            ':province' => trim($data['province'] ?? '') ?: null,
            ':city' => trim($data['city'] ?? '') ?: null,
            ':barangay' => trim($data['barangay'] ?? '') ?: null,
            ':house_lot_no' => trim($data['house_lot_no'] ?? '') ?: null,
            ':street' => trim($data['street'] ?? '') ?: null,
            ':zip_code' => trim($data['zip_code'] ?? '') ?: null,
            ':user_id' => $userId
        ]);
    }

    public function createApplication(
        int $applicantId,
        int $departmentId,
        int $programId,
        string $applicantType = 'first_year'
    ): int {
        if (!in_array($applicantType, ['first_year', 'transferee'], true)) {
            throw new InvalidArgumentException('Invalid applicant type.');
        }

        if (!$this->isValidProgram($departmentId, $programId)) {
            throw new RuntimeException(
                'Invalid department or program selection.'
            );
        }

        $applicationNumber = 'APP-' . date('Ymd')
            . '-' . strtoupper(bin2hex(random_bytes(4)));

        $stmt = $this->db->prepare("
            INSERT INTO applicant_applications (
                applicant_id,
                department_id,
                program_id,
                applicant_type,
                application_number,
                application_status
            ) VALUES (?, ?, ?, ?, ?, 'draft')
        ");

        $stmt->execute([
            $applicantId,
            $departmentId,
            $programId,
            $applicantType,
            $applicationNumber
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Submit an application after validating all latest required uploads.
     *
     * Pending and approved documents are accepted.
     * Missing or rejected latest documents prevent submission.
     */
    public function submitApplication(
        int $applicationId,
        int $userId
    ): bool {
        if ($applicationId <= 0 || $userId <= 0) {
            throw new RuntimeException('Invalid application information.');
        }

        try {
            $this->db->beginTransaction();

            // Lock the application and verify ownership.
            $stmt = $this->db->prepare("
                SELECT
                    aa.application_id,
                    aa.applicant_type,
                    aa.application_status
                FROM applicant_applications aa
                INNER JOIN applicant_profiles ap
                    ON ap.applicant_id = aa.applicant_id
                WHERE aa.application_id = ?
                  AND ap.user_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$applicationId, $userId]);

            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException('Application not found.');
            }

            $status = $application['application_status'];

            if (!in_array($status, ['draft', 'returned'], true)) {
                throw new RuntimeException(
                    'Only Draft or Returned applications can be submitted.'
                );
            }

            $applicantType = $application['applicant_type'] ?? 'first_year';
            $requiredDocuments = $this->getRequiredDocuments($applicantType);

            // Fetch only the latest version of each uploaded document type.
            $documentStmt = $this->db->prepare("
                SELECT
                    d.document_type,
                    d.document_status
                FROM applicant_documents d
                INNER JOIN (
                    SELECT
                        document_type,
                        MAX(document_id) AS latest_id
                    FROM applicant_documents
                    WHERE application_id = ?
                    GROUP BY document_type
                ) latest
                    ON latest.latest_id = d.document_id
                WHERE d.application_id = ?
            ");

            $documentStmt->execute([
                $applicationId,
                $applicationId
            ]);

            $latestDocuments = [];

            foreach ($documentStmt->fetchAll(PDO::FETCH_ASSOC) as $document) {
                $latestDocuments[$document['document_type']] =
                    $document['document_status'];
            }

            $missingDocuments = [];

            foreach ($requiredDocuments as $documentType) {
                $latestStatus = $latestDocuments[$documentType] ?? null;

                if (
                    $latestStatus === null ||
                    $latestStatus === 'rejected'
                ) {
                    $missingDocuments[] =
                        self::DOCUMENT_LABELS[$documentType] ?? $documentType;
                }
            }

            if (!empty($missingDocuments)) {
                throw new RuntimeException(
                    'Please upload or replace the following required documents: '
                    . implode(', ', $missingDocuments)
                    . '.'
                );
            }

            // Change status only after every required document is validated.
            $updateStmt = $this->db->prepare("
                UPDATE applicant_applications
                SET
                    application_status = 'submitted',
                    submitted_at = CURRENT_TIMESTAMP
                WHERE application_id = ?
                  AND application_status IN ('draft', 'returned')
            ");

            $updateStmt->execute([$applicationId]);

            if ($updateStmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'The application could not be submitted. Please refresh and try again.'
                );
            }

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function findApplication(int $applicationId): array|false
    {
        $stmt = $this->db->prepare("
            SELECT
                aa.*,
                ap.user_id,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                d.department_name,
                p.program_code,
                p.program_name
            FROM applicant_applications aa
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            INNER JOIN departments d
                ON d.department_id = aa.department_id
            INNER JOIN programs p
                ON p.program_id = aa.program_id
            WHERE aa.application_id = ?
            LIMIT 1
        ");

        $stmt->execute([$applicationId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getMyApplications(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                aa.*,
                d.department_name,
                p.program_code,
                p.program_name
            FROM applicant_applications aa
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            INNER JOIN departments d
                ON d.department_id = aa.department_id
            INNER JOIN programs p
                ON p.program_id = aa.program_id
            WHERE ap.user_id = ?
            ORDER BY aa.application_id DESC
        ");

        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReviewQueue(): array
    {
        $stmt = $this->db->query("
            SELECT
                aa.*,
                ap.user_id,
                ap.first_name,
                ap.middle_name,
                ap.last_name,
                d.department_name,
                p.program_code,
                p.program_name
            FROM applicant_applications aa
            INNER JOIN applicant_profiles ap
                ON ap.applicant_id = aa.applicant_id
            INNER JOIN departments d
                ON d.department_id = aa.department_id
            INNER JOIN programs p
                ON p.program_id = aa.program_id
            WHERE aa.application_status IN (
                'submitted',
                'under_review',
                'returned'
            )
            ORDER BY aa.submitted_at ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
