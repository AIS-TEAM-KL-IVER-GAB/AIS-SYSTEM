
<?php

class AuditLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Record an audit log.
     */
    public function log(
        ?int $userId,
        string $username,
        string $action,
        string $module,
        string $description
    ): bool {
        $sql = "
            INSERT INTO audit_logs
            (
                user_id,
                action,
                module,
                description,
                ip_address
            )
            VALUES
            (
                :user_id,
                :action,
                :module,
                :description,
                :ip_address
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':module' => $module,
            ':description' => $description,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    }

    /**
     * Retrieve audit logs with filters.
     */
    public function getAll(array $filters = []): array
    {
        $sql = "
            SELECT
                al.audit_id,
                al.user_id,
                u.username,
                al.action,
                al.module,
                al.description,
                al.ip_address,
                al.created_at
            FROM audit_logs al
            LEFT JOIN users u
                ON al.user_id = u.user_id
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($filters['user'])) {
            $sql .= " AND u.username = :username";
            $params[':username'] = $filters['user'];
        }

        if (!empty($filters['action'])) {
            $sql .= " AND al.action = :action";
            $params[':action'] = $filters['action'];
        }

        if (!empty($filters['module'])) {
            $sql .= " AND al.module = :module";
            $params[':module'] = $filters['module'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(al.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(al.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $sql .= " ORDER BY al.audit_id DESC LIMIT 500";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve dropdown filter options.
     */
    public function getFilterOptions(): array
    {
        return [
            'users' => $this->db
                ->query("
                    SELECT DISTINCT u.username
                    FROM audit_logs al
                    INNER JOIN users u
                        ON al.user_id = u.user_id
                    WHERE u.username IS NOT NULL
                    ORDER BY u.username
                ")
                ->fetchAll(PDO::FETCH_COLUMN),

            'actions' => $this->db
                ->query("
                    SELECT DISTINCT action
                    FROM audit_logs
                    WHERE action IS NOT NULL
                    ORDER BY action
                ")
                ->fetchAll(PDO::FETCH_COLUMN),

            'modules' => $this->db
                ->query("
                    SELECT DISTINCT module
                    FROM audit_logs
                    WHERE module IS NOT NULL
                    ORDER BY module
                ")
                ->fetchAll(PDO::FETCH_COLUMN)
        ];
    }
}
