
<?php

return function (PDO $db): void {

    /*
     * Classroom posts and announcements.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS classroom_posts (
            post_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            schedule_id INT(11) NOT NULL,
            author_user_id INT(11) NOT NULL,
            post_type ENUM('announcement', 'discussion')
                NOT NULL DEFAULT 'announcement',
            title VARCHAR(200) NOT NULL,
            content TEXT NOT NULL,
            is_pinned TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_classroom_posts_schedule (schedule_id),
            INDEX idx_classroom_posts_author (author_user_id),
            INDEX idx_classroom_posts_created (created_at),

            CONSTRAINT fk_classroom_posts_schedule
                FOREIGN KEY (schedule_id)
                REFERENCES class_schedules(schedule_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_posts_author
                FOREIGN KEY (author_user_id)
                REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    /*
     * Classroom activities and assignments.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS classroom_activities (
            activity_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            schedule_id INT(11) NOT NULL,
            created_by INT(11) NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT DEFAULT NULL,
            activity_type ENUM('assignment', 'quiz', 'project', 'other')
                NOT NULL DEFAULT 'assignment',
            total_points DECIMAL(8,2) DEFAULT NULL,
            available_from DATETIME DEFAULT NULL,
            due_at DATETIME DEFAULT NULL,
            allow_late_submission TINYINT(1) NOT NULL DEFAULT 0,
            activity_status ENUM('draft', 'published', 'closed')
                NOT NULL DEFAULT 'draft',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_classroom_activities_schedule (schedule_id),
            INDEX idx_classroom_activities_creator (created_by),
            INDEX idx_classroom_activities_status (activity_status),
            INDEX idx_classroom_activities_due (due_at),

            CONSTRAINT fk_classroom_activities_schedule
                FOREIGN KEY (schedule_id)
                REFERENCES class_schedules(schedule_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_activities_creator
                FOREIGN KEY (created_by)
                REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    /*
     * Classroom learning resources.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS classroom_resources (
            resource_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            schedule_id INT(11) NOT NULL,
            uploaded_by INT(11) NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT DEFAULT NULL,
            original_filename VARCHAR(255) NOT NULL,
            stored_filename VARCHAR(255) NOT NULL,
            mime_type VARCHAR(150) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_classroom_resources_schedule (schedule_id),
            INDEX idx_classroom_resources_uploader (uploaded_by),

            CONSTRAINT fk_classroom_resources_schedule
                FOREIGN KEY (schedule_id)
                REFERENCES class_schedules(schedule_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_resources_uploader
                FOREIGN KEY (uploaded_by)
                REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    /*
     * Student activity submissions.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS classroom_submissions (
            submission_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            activity_id BIGINT UNSIGNED NOT NULL,
            student_id INT(11) NOT NULL,
            submission_text TEXT DEFAULT NULL,
            original_filename VARCHAR(255) DEFAULT NULL,
            stored_filename VARCHAR(255) DEFAULT NULL,
            mime_type VARCHAR(150) DEFAULT NULL,
            file_size BIGINT UNSIGNED DEFAULT NULL,
            submission_status ENUM('submitted', 'late', 'graded', 'returned')
                NOT NULL DEFAULT 'submitted',
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            score DECIMAL(8,2) DEFAULT NULL,
            feedback TEXT DEFAULT NULL,
            graded_by INT(11) DEFAULT NULL,
            graded_at DATETIME DEFAULT NULL,

            UNIQUE KEY uq_classroom_submission_activity_student
                (activity_id, student_id),

            INDEX idx_classroom_submissions_student (student_id),
            INDEX idx_classroom_submissions_status (submission_status),
            INDEX idx_classroom_submissions_grader (graded_by),

            CONSTRAINT fk_classroom_submissions_activity
                FOREIGN KEY (activity_id)
                REFERENCES classroom_activities(activity_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_submissions_student
                FOREIGN KEY (student_id)
                REFERENCES students(student_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_submissions_grader
                FOREIGN KEY (graded_by)
                REFERENCES users(user_id)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    /*
     * Classroom messages.
     */
    $db->exec("
        CREATE TABLE IF NOT EXISTS classroom_messages (
            message_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            schedule_id INT(11) NOT NULL,
            sender_user_id INT(11) NOT NULL,
            recipient_user_id INT(11) DEFAULT NULL,
            message_content TEXT NOT NULL,
            sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME DEFAULT NULL,

            INDEX idx_classroom_messages_schedule (schedule_id),
            INDEX idx_classroom_messages_sender (sender_user_id),
            INDEX idx_classroom_messages_recipient (recipient_user_id),
            INDEX idx_classroom_messages_sent (sent_at),

            CONSTRAINT fk_classroom_messages_schedule
                FOREIGN KEY (schedule_id)
                REFERENCES class_schedules(schedule_id)
                ON DELETE CASCADE ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_messages_sender
                FOREIGN KEY (sender_user_id)
                REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,

            CONSTRAINT fk_classroom_messages_recipient
                FOREIGN KEY (recipient_user_id)
                REFERENCES users(user_id)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_general_ci
    ");

    echo "Virtual Classroom database migration completed successfully.\n";
};
