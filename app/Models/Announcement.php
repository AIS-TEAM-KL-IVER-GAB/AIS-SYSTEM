
<?php

class Announcement
{
    private PDO $db;

    private const ALLOWED_STATUSES = [
        'draft',
        'published',
        'archived'
    ];

    private const ALLOWED_AUDIENCE_TYPES = [
        'all',
        'role',
        'program',
        'department'
    ];

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get all announcements for administration.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "
            SELECT
                a.*,
                u.username AS creator_username
            FROM announcements a
            LEFT JOIN users u
                ON u.user_id = a.created_by
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($filters['status'])) {
            if (!in_array(
                $filters['status'],
                self::ALLOWED_STATUSES,
                true
            )) {
                return [];
            }

            $sql .= " AND a.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['category'])) {
            $sql .= " AND a.category = :category";
            $params[':category'] = $filters['category'];
        }

        if (!empty($filters['search'])) {
            $sql .= "
                AND (
                    a.title LIKE :search_title
                    OR a.message LIKE :search_message
                )
            ";

            $search = '%' . trim($filters['search']) . '%';

            $params[':search_title'] = $search;
            $params[':search_message'] = $search;
        }

        $sql .= "
            ORDER BY
                a.created_at DESC,
                a.announcement_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find one announcement.
     */
    public function find(int $id): array|false
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
            SELECT
                a.*,
                u.username AS creator_username
            FROM announcements a
            LEFT JOIN users u
                ON u.user_id = a.created_by
            WHERE a.announcement_id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get audience records for an announcement.
     */
    public function getAudiences(int $announcementId): array
    {
        if ($announcementId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                aa.*,
                r.role_name,
                p.program_code,
                p.program_name,
                d.department_code,
                d.department_name
            FROM announcement_audiences aa
            LEFT JOIN roles r
                ON r.role_id = aa.role_id
            LEFT JOIN programs p
                ON p.program_id = aa.program_id
            LEFT JOIN departments d
                ON d.department_id = aa.department_id
            WHERE aa.announcement_id = :announcement_id
            ORDER BY aa.audience_id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':announcement_id' => $announcementId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get announcements visible to a logged-in user.
     *
     * Role targeting applies to all users with that role.
     * Program and department targeting applies to student
     * accounts linked through students.user_id.
     */
    
public function getVisibleToUser(
    int $userId,
    int $limit = 20
): array {
    if ($userId <= 0) {
        return [];
    }

    $limit = max(1, min($limit, 100));

    $sql = "
        SELECT DISTINCT
            a.announcement_id,
            a.title,
            a.message,
            a.category,
            a.status,
            a.start_date,
            a.end_date,
            a.published_at,
            a.created_at,
            u.username AS creator_username
        FROM announcements AS a

        INNER JOIN users AS cu
            ON cu.user_id = :user_id

        LEFT JOIN users AS u
            ON u.user_id = a.created_by

        LEFT JOIN students AS s
            ON s.user_id = cu.user_id

        WHERE a.status = 'published'

          AND (
                a.start_date IS NULL
                OR a.start_date <= CURRENT_TIMESTAMP
          )

          AND (
                a.end_date IS NULL
                OR a.end_date >= CURRENT_TIMESTAMP
          )

          AND EXISTS (
                SELECT 1
                FROM announcement_audiences AS aa

                WHERE aa.announcement_id = a.announcement_id

                  AND (
                        aa.audience_type = 'all'

                        OR (
                            aa.audience_type = 'role'
                            AND aa.role_id = cu.role_id
                        )

                        OR (
                            aa.audience_type = 'program'
                            AND aa.program_id = s.program_id
                        )

                        OR (
                            aa.audience_type = 'department'
                            AND aa.department_id = (
                                SELECT p.department_id
                                FROM programs AS p
                                WHERE p.program_id = s.program_id
                                LIMIT 1
                            )
                        )
                  )
          )

        ORDER BY
            a.published_at DESC,
            a.announcement_id DESC

        LIMIT {$limit}
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        ':user_id' => $userId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    /**
     * Create an announcement and its audience records.
     *
     * Expected audiences:
     * [
     *     ['type' => 'all'],
     *     ['type' => 'role', 'role_id' => 2],
     *     ['type' => 'program', 'program_id' => 4],
     *     ['type' => 'department', 'department_id' => 1]
     * ]
     *
     * Returns the new announcement ID or false.
     */
    public function create(array $data): int|false
    {
        $validated = $this->validateData($data);

        if ($validated === false) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $sql = "
                INSERT INTO announcements (
                    title,
                    message,
                    category,
                    status,
                    start_date,
                    end_date,
                    published_at,
                    created_by
                ) VALUES (
                    :title,
                    :message,
                    :category,
                    :status,
                    :start_date,
                    :end_date,
                    :published_at,
                    :created_by
                )
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':title' => $validated['title'],
                ':message' => $validated['message'],
                ':category' => $validated['category'],
                ':status' => $validated['status'],
                ':start_date' => $validated['start_date'],
                ':end_date' => $validated['end_date'],
                ':published_at' => $validated['status'] === 'published'
                    ? date('Y-m-d H:i:s')
                    : null,
                ':created_by' => $validated['created_by']
            ]);

            $announcementId = (int) $this->db->lastInsertId();

            $this->insertAudiences(
                $announcementId,
                $validated['audiences']
            );

            $this->db->commit();

            return $announcementId;

        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Announcement creation error: ' .
                $error->getMessage()
            );

            return false;
        }
    }

    /**
     * Update an announcement and replace its audiences.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || !$this->find($id)) {
            return false;
        }

        $validated = $this->validateData($data);

        if ($validated === false) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $sql = "
                UPDATE announcements SET
                    title = :title,
                    message = :message,
                    category = :category,
                    status = :status,
                    start_date = :start_date,
                    end_date = :end_date,

                    published_at = CASE
                        WHEN :published_status = 'published'
                        THEN COALESCE(
                            published_at,
                            CURRENT_TIMESTAMP
                        )
                        ELSE NULL
                    END

                WHERE announcement_id = :id
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':title' => $validated['title'],
                ':message' => $validated['message'],
                ':category' => $validated['category'],
                ':status' => $validated['status'],
                ':start_date' => $validated['start_date'],
                ':end_date' => $validated['end_date'],
                ':published_status' => $validated['status'],
                ':id' => $id
            ]);

            $delete = $this->db->prepare("
                DELETE FROM announcement_audiences
                WHERE announcement_id = :id
            ");

            $delete->execute([':id' => $id]);

            $this->insertAudiences(
                $id,
                $validated['audiences']
            );

            $this->db->commit();

            return true;

        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Announcement update error: ' .
                $error->getMessage()
            );

            return false;
        }
    }

    /**
     * Publish an announcement.
     */
    public function publish(int $id): bool
    {
        return $this->changeStatus($id, 'published');
    }

    /**
     * Archive an announcement.
     */
    public function archive(int $id): bool
    {
        return $this->changeStatus($id, 'archived');
    }

    /**
     * Return an announcement to draft status.
     */
    public function unpublish(int $id): bool
    {
        return $this->changeStatus($id, 'draft');
    }

    /**
     * Change announcement status.
     */
    private function changeStatus(
        int $id,
        string $status
    ): bool {
        if (
            $id <= 0 ||
            !in_array($status, self::ALLOWED_STATUSES, true)
        ) {
            return false;
        }

        $sql = "
            UPDATE announcements
            SET
                status = :status,
                published_at = CASE
                    WHEN :published_status = 'published'
                    THEN COALESCE(
                        published_at,
                        CURRENT_TIMESTAMP
                    )
                    ELSE NULL
                END
            WHERE announcement_id = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':published_status' => $status,
            ':id' => $id
        ]);
    }

    /**
     * Delete an announcement.
     * Its audiences are removed through ON DELETE CASCADE.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            DELETE FROM announcements
            WHERE announcement_id = :id
        ");

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get audience selection options.
     */
    public function getAudienceOptions(): array
    {
        return [
            'roles' => $this->db->query("
                SELECT role_id, role_name
                FROM roles
                ORDER BY role_id ASC
            ")->fetchAll(PDO::FETCH_ASSOC),

            'programs' => $this->db->query("
                SELECT
                    program_id,
                    program_code,
                    program_name,
                    department_id
                FROM programs
                WHERE program_status = 'active'
                ORDER BY program_name ASC
            ")->fetchAll(PDO::FETCH_ASSOC),

            'departments' => $this->db->query("
                SELECT
                    department_id,
                    department_code,
                    department_name
                FROM departments
                ORDER BY department_name ASC
            ")->fetchAll(PDO::FETCH_ASSOC)
        ];
    }

    /**
     * Validate announcement information and audiences.
     */
    private function validateData(array $data): array|false
    {
        $title = trim((string) ($data['title'] ?? ''));
        $message = trim((string) ($data['message'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'General'));
        $status = trim((string) ($data['status'] ?? 'draft'));

        $createdBy = isset($data['created_by'])
            ? (int) $data['created_by']
            : 0;

        if (
            $title === '' ||
            mb_strlen($title) > 150 ||
            $message === '' ||
            mb_strlen($category) > 50 ||
            $category === '' ||
            !in_array($status, self::ALLOWED_STATUSES, true)
        ) {
            return false;
        }

        if ($createdBy <= 0) {
            return false;
        }

        $userCheck = $this->db->prepare("
            SELECT COUNT(*)
            FROM users
            WHERE user_id = :id
        ");

        $userCheck->execute([':id' => $createdBy]);

        if ((int) $userCheck->fetchColumn() !== 1) {
            return false;
        }

        $startDate = $this->normalizeDate(
            $data['start_date'] ?? null
        );

        $endDate = $this->normalizeDate(
            $data['end_date'] ?? null
        );

        if (
            ($data['start_date'] ?? null) !== null &&
            trim((string) $data['start_date']) !== '' &&
            $startDate === false
        ) {
            return false;
        }

        if (
            ($data['end_date'] ?? null) !== null &&
            trim((string) $data['end_date']) !== '' &&
            $endDate === false
        ) {
            return false;
        }

        if (
            $startDate !== null &&
            $endDate !== null &&
            $startDate > $endDate
        ) {
            return false;
        }

        $audiences = $this->validateAudiences(
            $data['audiences'] ?? []
        );

        if ($audiences === false) {
            return false;
        }

        return [
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'created_by' => $createdBy,
            'audiences' => $audiences
        ];
    }

    /**
     * Normalize optional date values.
     */
    private function normalizeDate(mixed $value): string|null|false
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            (string) $value
        );

        $errors = \DateTimeImmutable::getLastErrors();

        if (
            !$date ||
            (
                $errors !== false &&
                (
                    $errors['warning_count'] > 0 ||
                    $errors['error_count'] > 0
                )
            ) ||
            $date->format('Y-m-d H:i:s') !== (string) $value
        ) {
            return false;
        }

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Validate audience entries and referenced records.
     */
    private function validateAudiences(array $audiences): array|false
    {
        if (empty($audiences)) {
            return false;
        }

        $validated = [];
        $seen = [];

        foreach ($audiences as $audience) {
            if (!is_array($audience)) {
                return false;
            }

            $type = trim((string) ($audience['type'] ?? ''));

            if (!in_array(
                $type,
                self::ALLOWED_AUDIENCE_TYPES,
                true
            )) {
                return false;
            }

            $record = [
                'type' => $type,
                'role_id' => null,
                'program_id' => null,
                'department_id' => null
            ];

            if ($type === 'all') {
                if (count($audiences) !== 1) {
                    return false;
                }
            } elseif ($type === 'role') {
                $id = (int) ($audience['role_id'] ?? 0);

                if (!$this->recordExists('roles', 'role_id', $id)) {
                    return false;
                }

                $record['role_id'] = $id;

            } elseif ($type === 'program') {
                $id = (int) ($audience['program_id'] ?? 0);

                if (!$this->recordExists('programs', 'program_id', $id)) {
                    return false;
                }

                $record['program_id'] = $id;

            } elseif ($type === 'department') {
                $id = (int) ($audience['department_id'] ?? 0);

                if (!$this->recordExists(
                    'departments',
                    'department_id',
                    $id
                )) {
                    return false;
                }

                $record['department_id'] = $id;
            }

            $key = $type . ':' . (
                $record['role_id'] ??
                $record['program_id'] ??
                $record['department_id'] ??
                'all'
            );

            if (isset($seen[$key])) {
                return false;
            }

            $seen[$key] = true;
            $validated[] = $record;
        }

        return $validated;
    }

    /**
     * Check whether a referenced record exists.
     */
    private function recordExists(
        string $table,
        string $column,
        int $id
    ): bool {
        $allowed = [
            'roles' => 'role_id',
            'programs' => 'program_id',
            'departments' => 'department_id'
        ];

        if (
            $id <= 0 ||
            !isset($allowed[$table]) ||
            $allowed[$table] !== $column
        ) {
            return false;
        }

        $sql = "
            SELECT COUNT(*)
            FROM {$table}
            WHERE {$column} = :id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return (int) $stmt->fetchColumn() === 1;
    }

    /**
     * Insert validated audience records.
     */
    private function insertAudiences(
        int $announcementId,
        array $audiences
    ): void {
        $sql = "
            INSERT INTO announcement_audiences (
                announcement_id,
                audience_type,
                role_id,
                program_id,
                department_id
            ) VALUES (
                :announcement_id,
                :audience_type,
                :role_id,
                :program_id,
                :department_id
            )
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($audiences as $audience) {
            $stmt->execute([
                ':announcement_id' => $announcementId,
                ':audience_type' => $audience['type'],
                ':role_id' => $audience['role_id'],
                ':program_id' => $audience['program_id'],
                ':department_id' => $audience['department_id']
            ]);
        }
    }
}
