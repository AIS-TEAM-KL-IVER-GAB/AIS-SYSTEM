
<?php

/**
 * Migration: Create or update audit_logs table.
 */

return function (PDO $db): void {

    // Create table if it does not exist.
    $db->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT(11) DEFAULT NULL,
            username VARCHAR(100) NOT NULL DEFAULT 'System',
            action VARCHAR(30) NOT NULL,
            module VARCHAR(100) NOT NULL,
            description TEXT DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_audit_user (user_id),
            INDEX idx_audit_action (action),
            INDEX idx_audit_module (module),
            INDEX idx_audit_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Check existing columns.
    $columns = $db->query("SHOW COLUMNS FROM audit_logs")
                  ->fetchAll(PDO::FETCH_COLUMN);

    // Add username if missing.
    if (!in_array('username', $columns, true)) {
        $db->exec("
            ALTER TABLE audit_logs
            ADD COLUMN username VARCHAR(100)
            NOT NULL DEFAULT 'System'
            AFTER user_id
        ");
    }

    // Add user_agent if missing.
    if (!in_array('user_agent', $columns, true)) {
        $db->exec("
            ALTER TABLE audit_logs
            ADD COLUMN user_agent VARCHAR(255)
            DEFAULT NULL
            AFTER ip_address
        ");
    }

    echo "Audit logs table migration completed.\n";
};
