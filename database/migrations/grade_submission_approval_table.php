
<?php

return function (PDO $db): void {

    /*
     * Add grade submission and approval fields.
     * New grades will default to Draft.
     */
    $db->exec("
        ALTER TABLE grades
            ADD COLUMN submission_status
                ENUM('Draft', 'Submitted', 'Approved', 'Returned')
                NOT NULL DEFAULT 'Draft'
                AFTER encoded_at,

            ADD COLUMN submitted_at
                DATETIME DEFAULT NULL
                AFTER submission_status,

            ADD COLUMN reviewed_by
                INT(11) DEFAULT NULL
                AFTER submitted_at,

            ADD COLUMN reviewed_at
                DATETIME DEFAULT NULL
                AFTER reviewed_by,

            ADD COLUMN review_remarks
                TEXT DEFAULT NULL
                AFTER reviewed_at,

            ADD INDEX idx_grades_submission_status
                (submission_status),

            ADD INDEX idx_grades_reviewed_by
                (reviewed_by),

            ADD CONSTRAINT fk_grades_reviewed_by
                FOREIGN KEY (reviewed_by)
                REFERENCES users(user_id)
                ON DELETE SET NULL
                ON UPDATE CASCADE
    ");

    /*
     * Preserve all existing grade records as Approved.
     */
    $db->exec("
        UPDATE grades
        SET submission_status = 'Approved'
    ");

    /*
     * Create grade submission history.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS grade_submission_history (
            history_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

            grade_id INT(11) NOT NULL,

            previous_status
                ENUM('Draft', 'Submitted', 'Approved', 'Returned')
                DEFAULT NULL,

            new_status
                ENUM('Draft', 'Submitted', 'Approved', 'Returned')
                NOT NULL,

            changed_by INT(11) DEFAULT NULL,

            remarks TEXT DEFAULT NULL,

            changed_at TIMESTAMP
                NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_grade_history_grade (grade_id),
            INDEX idx_grade_history_status (new_status),
            INDEX idx_grade_history_user (changed_by),
            INDEX idx_grade_history_date (changed_at),

            CONSTRAINT fk_grade_history_grade
                FOREIGN KEY (grade_id)
                REFERENCES grades(grade_id)
                ON DELETE CASCADE
                ON UPDATE CASCADE,

            CONSTRAINT fk_grade_history_user
                FOREIGN KEY (changed_by)
                REFERENCES users(user_id)
                ON DELETE SET NULL
                ON UPDATE CASCADE

        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    /*
     * Record the initial Approved status of existing grades.
     */
    $db->exec("
        INSERT INTO grade_submission_history (
            grade_id,
            previous_status,
            new_status,
            changed_by,
            remarks
        )
        SELECT
            grade_id,
            NULL,
            'Approved',
            NULL,
            'Existing grade retained as approved during workflow migration.'
        FROM grades
    ");

    echo "Grade submission and approval migration completed successfully.\n";
};
