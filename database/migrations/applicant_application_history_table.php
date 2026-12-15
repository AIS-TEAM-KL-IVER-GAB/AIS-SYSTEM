
<?php

/**
 * Migration: Create applicant application history table.
 */

return function (PDO $db): void {

    $db->exec("
        CREATE TABLE IF NOT EXISTS applicant_application_history (
            history_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            application_id INT(11) NOT NULL,
            previous_status VARCHAR(30) DEFAULT NULL,
            new_status VARCHAR(30) NOT NULL,
            changed_by INT(11) DEFAULT NULL,
            remarks TEXT DEFAULT NULL,
            changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_app_history_application (application_id),
            INDEX idx_app_history_status (new_status),
            INDEX idx_app_history_changed_by (changed_by),
            INDEX idx_app_history_changed_at (changed_at),

            CONSTRAINT fk_app_history_application
                FOREIGN KEY (application_id)
                REFERENCES applicant_applications(application_id)
                ON DELETE CASCADE
                ON UPDATE CASCADE,

            CONSTRAINT fk_app_history_user
                FOREIGN KEY (changed_by)
                REFERENCES users(user_id)
                ON DELETE SET NULL
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    echo "Applicant application history table migration completed.\n";
};
