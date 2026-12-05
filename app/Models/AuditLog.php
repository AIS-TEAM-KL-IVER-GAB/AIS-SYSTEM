<?php

class AuditLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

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
                user_id, username, action, module,
                description, ip_address, user_agent
            )
            VALUES
            (
                :user_id, :username, :action, :module,
                :description, :ip_address, :user_agent
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':user_id' => $userId,
            ':username' => $username,
            ':action' => $action,
            ':module' => $module,
            ':description' => $description,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
        ]);
    }

    public function getAll(array $filters = []): array
    {
        $sql = "SELECT * FROM audit_logs WHERE 1=1";
        $params = [];

        if (!empty($filters['user'])) {
            $sql .= " AND username = :username";
            $params[':username'] = $filters['user'];
        }

        if (!empty($filters['action'])) {
            $sql .= " AND action = :action";
            $params[':action'] = $filters['action'];
        }

        if (!empty($filters['module'])) {
            $sql .= " AND module = :module";
            $params[':module'] = $filters['module'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $sql .= " ORDER BY audit_id DESC LIMIT 500";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFilterOptions(): array
    {
        return [
            'users' => $this->db
                ->query("SELECT DISTINCT username FROM audit_logs ORDER BY username")
                ->fetchAll(PDO::FETCH_COLUMN),

            'actions' => $this->db
                ->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")
                ->fetchAll(PDO::FETCH_COLUMN),

            'modules' => $this->db
                ->query("SELECT DISTINCT module FROM audit_logs ORDER BY module")
                ->fetchAll(PDO::FETCH_COLUMN)
        ];
    }
}
