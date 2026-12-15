
<?php

class Classroom
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    private function normalizeActivityDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $date = trim($date);

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d\TH:i',
            'Y-m-d H:i'
        ];

        foreach ($formats as $format) {
            $parsed = DateTime::createFromFormat('!' . $format, $date);
            $errors = DateTime::getLastErrors();

            if (
                $parsed !== false &&
                (
                    $errors === false ||
                    (
                        $errors['warning_count'] === 0 &&
                        $errors['error_count'] === 0
                    )
                )
            ) {
                return $parsed->format('Y-m-d H:i:s');
            }
        }

        return null;
    }

    public function getFacultyClasses(int $facultyUserId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.room,
                cs.start_time,
                cs.end_time,
                s.section_code,
                s.year_level,
                sub.subject_code,
                sub.subject_name,
                f.first_name AS faculty_first_name,
                f.last_name AS faculty_last_name,
                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days,
                (
                    SELECT COUNT(DISTINCT e.student_id)
                    FROM enrollments e
                    INNER JOIN enrollment_details ed
                        ON ed.enrollment_id = e.enrollment_id
                    WHERE e.section_id = cs.section_id
                      AND ed.subject_id = cs.subject_id
                      AND e.enrollment_status = 'approved'
                ) AS student_count
            FROM class_schedules cs
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            INNER JOIN sections s
                ON s.section_id = cs.section_id
            INNER JOIN subjects sub
                ON sub.subject_id = cs.subject_id
            WHERE f.user_id = ?
            ORDER BY
                s.section_code ASC,
                sub.subject_code ASC,
                cs.start_time ASC
        ");

        $stmt->execute([$facultyUserId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStudentClasses(int $studentUserId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.room,
                cs.start_time,
                cs.end_time,
                s.section_code,
                s.year_level,
                sub.subject_code,
                sub.subject_name,
                f.first_name AS faculty_first_name,
                f.last_name AS faculty_last_name,
                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days
            FROM students st
            INNER JOIN enrollments e
                ON e.student_id = st.student_id
            INNER JOIN enrollment_details ed
                ON ed.enrollment_id = e.enrollment_id
            INNER JOIN class_schedules cs
                ON cs.section_id = e.section_id
               AND cs.subject_id = ed.subject_id
            INNER JOIN sections s
                ON s.section_id = cs.section_id
            INNER JOIN subjects sub
                ON sub.subject_id = cs.subject_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE st.user_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                sub.subject_code ASC,
                cs.start_time ASC
        ");

        $stmt->execute([$studentUserId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findClassroom(int $scheduleId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.faculty_id,
                cs.room,
                cs.start_time,
                cs.end_time,
                s.section_code,
                s.year_level,
                sub.subject_code,
                sub.subject_name,
                sub.description AS subject_description,
                f.user_id AS faculty_user_id,
                f.first_name AS faculty_first_name,
                f.last_name AS faculty_last_name,
                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days
            FROM class_schedules cs
            INNER JOIN sections s
                ON s.section_id = cs.section_id
            INNER JOIN subjects sub
                ON sub.subject_id = cs.subject_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE cs.schedule_id = ?
            LIMIT 1
        ");

        $stmt->execute([$scheduleId]);

        $classroom = $stmt->fetch(PDO::FETCH_ASSOC);

        return $classroom ?: null;
    }

    public function facultyOwnsClassroom(
        int $scheduleId,
        int $facultyUserId
    ): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM class_schedules cs
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE cs.schedule_id = ?
              AND f.user_id = ?
        ");

        $stmt->execute([
            $scheduleId,
            $facultyUserId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function studentHasClassroomAccess(
        int $scheduleId,
        int $studentUserId
    ): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM students st
            INNER JOIN enrollments e
                ON e.student_id = st.student_id
            INNER JOIN enrollment_details ed
                ON ed.enrollment_id = e.enrollment_id
            INNER JOIN class_schedules cs
                ON cs.section_id = e.section_id
               AND cs.subject_id = ed.subject_id
            WHERE cs.schedule_id = ?
              AND st.user_id = ?
              AND e.enrollment_status = 'approved'
        ");

        $stmt->execute([
            $scheduleId,
            $studentUserId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function createPost(array $data): int|false
    {
        $allowedTypes = [
            'announcement',
            'discussion'
        ];

        $postType = $data['post_type'] ?? 'announcement';
        $title = trim($data['title'] ?? '');
        $content = trim($data['content'] ?? '');

        if (
            empty($data['schedule_id']) ||
            empty($data['author_user_id']) ||
            $title === '' ||
            $content === '' ||
            !in_array($postType, $allowedTypes, true)
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO classroom_posts (
                schedule_id,
                author_user_id,
                post_type,
                title,
                content
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $success = $stmt->execute([
            (int) $data['schedule_id'],
            (int) $data['author_user_id'],
            $postType,
            $title,
            $content
        ]);

        return $success
            ? (int) $this->db->lastInsertId()
            : false;
    }

    public function getPosts(int $scheduleId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                cp.post_id,
                cp.schedule_id,
                cp.author_user_id,
                cp.post_type,
                cp.title,
                cp.content,
                cp.is_pinned,
                cp.created_at,
                cp.updated_at,
                u.username,
                u.role_id
            FROM classroom_posts cp
            INNER JOIN users u
                ON u.user_id = cp.author_user_id
            WHERE cp.schedule_id = ?
            ORDER BY
                cp.is_pinned DESC,
                cp.created_at DESC,
                cp.post_id DESC
        ");

        $stmt->execute([$scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPost(int $postId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                cp.*,
                u.username,
                u.role_id
            FROM classroom_posts cp
            INNER JOIN users u
                ON u.user_id = cp.author_user_id
            WHERE cp.post_id = ?
            LIMIT 1
        ");

        $stmt->execute([$postId]);

        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        return $post ?: null;
    }

    public function updatePost(
        int $postId,
        int $authorUserId,
        string $title,
        string $content
    ): bool {
        $title = trim($title);
        $content = trim($content);

        if ($title === '' || $content === '') {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE classroom_posts
            SET
                title = ?,
                content = ?
            WHERE post_id = ?
              AND author_user_id = ?
        ");

        return $stmt->execute([
            $title,
            $content,
            $postId,
            $authorUserId
        ]);
    }

    public function setPostPinned(
        int $postId,
        int $authorUserId,
        bool $isPinned
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE classroom_posts
            SET is_pinned = ?
            WHERE post_id = ?
              AND author_user_id = ?
        ");

        return $stmt->execute([
            $isPinned ? 1 : 0,
            $postId,
            $authorUserId
        ]);
    }

    public function deletePost(
        int $postId,
        int $authorUserId
    ): bool {
        $stmt = $this->db->prepare("
            DELETE FROM classroom_posts
            WHERE post_id = ?
              AND author_user_id = ?
        ");

        return $stmt->execute([
            $postId,
            $authorUserId
        ]);
    }

    public function createActivity(array $data): int|false
    {
        $allowedTypes = [
            'assignment',
            'quiz',
            'project',
            'other'
        ];

        $allowedStatuses = [
            'draft',
            'published',
            'closed'
        ];

        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');

        $activityType = $data['activity_type'] ?? 'assignment';
        $activityStatus = $data['activity_status'] ?? 'draft';

        if (
            empty($data['schedule_id']) ||
            empty($data['created_by']) ||
            $title === '' ||
            !in_array($activityType, $allowedTypes, true) ||
            !in_array($activityStatus, $allowedStatuses, true)
        ) {
            return false;
        }

        $totalPoints = $data['total_points'] ?? null;

        if ($totalPoints !== null && $totalPoints !== '') {
            if (
                !is_numeric($totalPoints) ||
                !is_finite((float) $totalPoints) ||
                (float) $totalPoints <= 0
            ) {
                return false;
            }

            $totalPoints = (float) $totalPoints;
        } else {
            $totalPoints = null;
        }

        $availableFrom = $this->normalizeActivityDate(
            $data['available_from'] ?? null
        );

        $dueAt = $this->normalizeActivityDate(
            $data['due_at'] ?? null
        );

        if (
            !empty($data['available_from']) &&
            $availableFrom === null
        ) {
            return false;
        }

        if (
            !empty($data['due_at']) &&
            $dueAt === null
        ) {
            return false;
        }

        if (
            $availableFrom !== null &&
            $dueAt !== null &&
            strtotime($dueAt) < strtotime($availableFrom)
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO classroom_activities (
                schedule_id,
                created_by,
                title,
                description,
                activity_type,
                total_points,
                available_from,
                due_at,
                allow_late_submission,
                activity_status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $success = $stmt->execute([
            (int) $data['schedule_id'],
            (int) $data['created_by'],
            $title,
            $description !== '' ? $description : null,
            $activityType,
            $totalPoints,
            $availableFrom,
            $dueAt,
            !empty($data['allow_late_submission']) ? 1 : 0,
            $activityStatus
        ]);

        return $success
            ? (int) $this->db->lastInsertId()
            : false;
    }

    public function getActivities(
        int $scheduleId,
        bool $publishedOnly = false
    ): array {
        $sql = "
            SELECT
                ca.*,
                u.username AS creator_username,
                (
                    SELECT COUNT(*)
                    FROM classroom_submissions csu
                    WHERE csu.activity_id = ca.activity_id
                ) AS submission_count
            FROM classroom_activities ca
            INNER JOIN users u
                ON u.user_id = ca.created_by
            WHERE ca.schedule_id = ?
        ";

        if ($publishedOnly) {
            $sql .= "
                AND ca.activity_status = 'published'
                AND (
                    ca.available_from IS NULL
                    OR ca.available_from <= NOW()
                )
            ";
        }

        $sql .= "
            ORDER BY
                ca.due_at IS NULL ASC,
                ca.due_at ASC,
                ca.created_at DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findActivity(int $activityId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                ca.*,
                u.username AS creator_username
            FROM classroom_activities ca
            INNER JOIN users u
                ON u.user_id = ca.created_by
            WHERE ca.activity_id = ?
            LIMIT 1
        ");

        $stmt->execute([$activityId]);

        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        return $activity ?: null;
    }

    public function updateActivity(
        int $activityId,
        int $createdBy,
        array $data
    ): bool {
        $allowedTypes = [
            'assignment',
            'quiz',
            'project',
            'other'
        ];

        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $activityType = $data['activity_type'] ?? 'assignment';

        if (
            $title === '' ||
            !in_array($activityType, $allowedTypes, true)
        ) {
            return false;
        }

        $totalPoints = $data['total_points'] ?? null;

        if ($totalPoints !== null && $totalPoints !== '') {
            if (
                !is_numeric($totalPoints) ||
                !is_finite((float) $totalPoints) ||
                (float) $totalPoints <= 0
            ) {
                return false;
            }

            $totalPoints = (float) $totalPoints;
        } else {
            $totalPoints = null;
        }

        $availableFrom = $this->normalizeActivityDate(
            $data['available_from'] ?? null
        );

        $dueAt = $this->normalizeActivityDate(
            $data['due_at'] ?? null
        );

        if (
            !empty($data['available_from']) &&
            $availableFrom === null
        ) {
            return false;
        }

        if (
            !empty($data['due_at']) &&
            $dueAt === null
        ) {
            return false;
        }

        if (
            $availableFrom !== null &&
            $dueAt !== null &&
            strtotime($dueAt) < strtotime($availableFrom)
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE classroom_activities
            SET
                title = ?,
                description = ?,
                activity_type = ?,
                total_points = ?,
                available_from = ?,
                due_at = ?,
                allow_late_submission = ?
            WHERE activity_id = ?
              AND created_by = ?
        ");

        return $stmt->execute([
            $title,
            $description !== '' ? $description : null,
            $activityType,
            $totalPoints,
            $availableFrom,
            $dueAt,
            !empty($data['allow_late_submission']) ? 1 : 0,
            $activityId,
            $createdBy
        ]);
    }

    public function setActivityStatus(
        int $activityId,
        int $createdBy,
        string $status
    ): bool {
        $allowedStatuses = [
            'draft',
            'published',
            'closed'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE classroom_activities
            SET activity_status = ?
            WHERE activity_id = ?
              AND created_by = ?
        ");

        return $stmt->execute([
            $status,
            $activityId,
            $createdBy
        ]);
    }

    public function getStudentActivities(
        int $scheduleId,
        int $studentUserId
    ): array {
        if (
            !$this->studentHasClassroomAccess(
                $scheduleId,
                $studentUserId
            )
        ) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                ca.*,
                csu.submission_id,
                csu.submission_status,
                csu.submitted_at,
                csu.score,
                csu.feedback,
                csu.graded_at
            FROM classroom_activities ca
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN students st
                ON st.user_id = ?
            LEFT JOIN classroom_submissions csu
                ON csu.activity_id = ca.activity_id
               AND csu.student_id = st.student_id
            WHERE ca.schedule_id = ?
              AND ca.activity_status = 'published'
              AND (
                  ca.available_from IS NULL
                  OR ca.available_from <= NOW()
              )
            ORDER BY
                ca.due_at IS NULL ASC,
                ca.due_at ASC,
                ca.created_at DESC
        ");

        $stmt->execute([
            $studentUserId,
            $scheduleId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStudentSubmission(
        int $activityId,
        int $studentUserId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT
                csu.*,
                ca.title AS activity_title,
                ca.total_points,
                ca.due_at,
                ca.schedule_id
            FROM classroom_submissions csu
            INNER JOIN classroom_activities ca
                ON ca.activity_id = csu.activity_id
            INNER JOIN students st
                ON st.student_id = csu.student_id
            WHERE csu.activity_id = ?
              AND st.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $activityId,
            $studentUserId
        ]);

        $submission = $stmt->fetch(PDO::FETCH_ASSOC);

        return $submission ?: null;
    }

    public function saveSubmission(array $data): int|false
    {
        $activityId = (int) ($data['activity_id'] ?? 0);
        $studentUserId = (int) ($data['student_user_id'] ?? 0);

        $submissionText = trim($data['submission_text'] ?? '');

        $originalFilename = $data['original_filename'] ?? null;
        $storedFilename = $data['stored_filename'] ?? null;
        $mimeType = $data['mime_type'] ?? null;
        $fileSize = $data['file_size'] ?? null;

        if ($activityId <= 0 || $studentUserId <= 0) {
            return false;
        }

        if (
            $submissionText === '' &&
            empty($storedFilename)
        ) {
            return false;
        }

        if (
            !empty($storedFilename) &&
            (
                empty($originalFilename) ||
                empty($mimeType) ||
                !is_numeric($fileSize) ||
                (int) $fileSize <= 0
            )
        ) {
            return false;
        }

        $activity = $this->findActivity($activityId);

        if (
            !$activity ||
            $activity['activity_status'] !== 'published'
        ) {
            return false;
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (
            !$this->studentHasClassroomAccess(
                $scheduleId,
                $studentUserId
            )
        ) {
            return false;
        }

        if (
            $activity['available_from'] !== null &&
            strtotime($activity['available_from']) > time()
        ) {
            return false;
        }

        $isLate = (
            $activity['due_at'] !== null &&
            strtotime($activity['due_at']) < time()
        );

        if (
            $isLate &&
            (int) $activity['allow_late_submission'] !== 1
        ) {
            return false;
        }

        $studentStmt = $this->db->prepare("
            SELECT student_id
            FROM students
            WHERE user_id = ?
            LIMIT 1
        ");

        $studentStmt->execute([$studentUserId]);

        $studentId = $studentStmt->fetchColumn();

        if (!$studentId) {
            return false;
        }

        $status = $isLate ? 'late' : 'submitted';

        $existingStmt = $this->db->prepare("
            SELECT
                submission_id,
                submission_status
            FROM classroom_submissions
            WHERE activity_id = ?
              AND student_id = ?
            LIMIT 1
        ");

        $existingStmt->execute([
            $activityId,
            (int) $studentId
        ]);

        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            if ($existing['submission_status'] !== 'returned') {
                return false;
            }

            $stmt = $this->db->prepare("
                UPDATE classroom_submissions
                SET
                    submission_text = ?,
                    original_filename = ?,
                    stored_filename = ?,
                    mime_type = ?,
                    file_size = ?,
                    submission_status = ?,
                    submitted_at = NOW(),
                    score = NULL,
                    feedback = NULL,
                    graded_by = NULL,
                    graded_at = NULL
                WHERE submission_id = ?
                  AND student_id = ?
                  AND submission_status = 'returned'
            ");

            $success = $stmt->execute([
                $submissionText !== '' ? $submissionText : null,
                $originalFilename,
                $storedFilename,
                $mimeType,
                $fileSize !== null ? (int) $fileSize : null,
                $status,
                (int) $existing['submission_id'],
                (int) $studentId
            ]);

            return $success
                ? (int) $existing['submission_id']
                : false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO classroom_submissions (
                activity_id,
                student_id,
                submission_text,
                original_filename,
                stored_filename,
                mime_type,
                file_size,
                submission_status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $success = $stmt->execute([
            $activityId,
            (int) $studentId,
            $submissionText !== '' ? $submissionText : null,
            $originalFilename,
            $storedFilename,
            $mimeType,
            $fileSize !== null ? (int) $fileSize : null,
            $status
        ]);

        return $success
            ? (int) $this->db->lastInsertId()
            : false;
    }

    public function getActivitySubmissions(
        int $activityId,
        int $facultyUserId
    ): array {
        $stmt = $this->db->prepare("
            SELECT
                csu.*,
                st.student_number,
                st.first_name,
                st.middle_name,
                st.last_name,
                st.email AS student_email,
                ca.title AS activity_title,
                ca.total_points,
                ca.due_at
            FROM classroom_submissions csu
            INNER JOIN classroom_activities ca
                ON ca.activity_id = csu.activity_id
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            INNER JOIN students st
                ON st.student_id = csu.student_id
            WHERE csu.activity_id = ?
              AND f.user_id = ?
            ORDER BY
                csu.submitted_at DESC,
                st.last_name ASC,
                st.first_name ASC
        ");

        $stmt->execute([
            $activityId,
            $facultyUserId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findSubmissionForFaculty(
        int $submissionId,
        int $facultyUserId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT
                csu.*,
                st.student_number,
                st.first_name,
                st.middle_name,
                st.last_name,
                ca.title AS activity_title,
                ca.total_points,
                ca.schedule_id
            FROM classroom_submissions csu
            INNER JOIN students st
                ON st.student_id = csu.student_id
            INNER JOIN classroom_activities ca
                ON ca.activity_id = csu.activity_id
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE csu.submission_id = ?
              AND f.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $submissionId,
            $facultyUserId
        ]);

        $submission = $stmt->fetch(PDO::FETCH_ASSOC);

        return $submission ?: null;
    }

    public function reviewSubmission(
        int $submissionId,
        int $facultyUserId,
        string $status,
        ?float $score = null,
        ?string $feedback = null
    ): bool {
        $allowedStatuses = [
            'graded',
            'returned'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $feedback = $feedback !== null
            ? trim($feedback)
            : null;

        if ($status === 'returned' && ($feedback === null || $feedback === '')) {
            return false;
        }

        if ($status === 'graded') {
            if (
                $score === null ||
                !is_finite($score) ||
                $score < 0
            ) {
                return false;
            }
        } else {
            $score = null;
        }

        $submission = $this->findSubmissionForFaculty(
            $submissionId,
            $facultyUserId
        );

        if (!$submission) {
            return false;
        }

        if (
            !in_array(
                $submission['submission_status'],
                ['submitted', 'late'],
                true
            )
        ) {
            return false;
        }

        if ($status === 'graded') {
            if (
                $submission['total_points'] === null ||
                $score > (float) $submission['total_points']
            ) {
                return false;
            }
        }

        $stmt = $this->db->prepare("
            UPDATE classroom_submissions
            SET
                submission_status = ?,
                score = ?,
                feedback = ?,
                graded_by = ?,
                graded_at = NOW()
            WHERE submission_id = ?
        ");

        return $stmt->execute([
            $status,
            $score,
            $feedback !== '' ? $feedback : null,
            $facultyUserId,
            $submissionId
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CLASSROOM RESOURCES
    |--------------------------------------------------------------------------
    */

    /**
     * Create a resource record for an uploaded classroom file.
     *
     * The controller must validate and physically store the file first.
     */
    public function createResource(array $data): int|false
    {
        $scheduleId = (int) ($data['schedule_id'] ?? 0);
        $uploadedBy = (int) ($data['uploaded_by'] ?? 0);

        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');

        $originalFilename = trim($data['original_filename'] ?? '');
        $storedFilename = trim($data['stored_filename'] ?? '');
        $mimeType = trim($data['mime_type'] ?? '');
        $fileSize = $data['file_size'] ?? null;

        if (
            $scheduleId <= 0 ||
            $uploadedBy <= 0 ||
            $title === '' ||
            mb_strlen($title) > 200 ||
            $originalFilename === '' ||
            $storedFilename === '' ||
            $mimeType === '' ||
            strlen($originalFilename) > 255 ||
            strlen($storedFilename) > 255 ||
            strlen($mimeType) > 150 ||
            !is_numeric($fileSize) ||
            (int) $fileSize <= 0
        ) {
            return false;
        }

        if (
            !$this->facultyOwnsClassroom(
                $scheduleId,
                $uploadedBy
            )
        ) {
            return false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO classroom_resources (
                schedule_id,
                uploaded_by,
                title,
                description,
                original_filename,
                stored_filename,
                mime_type,
                file_size
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $success = $stmt->execute([
            $scheduleId,
            $uploadedBy,
            $title,
            $description !== '' ? $description : null,
            $originalFilename,
            $storedFilename,
            $mimeType,
            (int) $fileSize
        ]);

        return $success
            ? (int) $this->db->lastInsertId()
            : false;
    }

    /**
     * Get all learning resources for a classroom.
     */
    public function getResources(int $scheduleId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                cr.resource_id,
                cr.schedule_id,
                cr.uploaded_by,
                cr.title,
                cr.description,
                cr.original_filename,
                cr.stored_filename,
                cr.mime_type,
                cr.file_size,
                cr.created_at,
                u.username AS uploader_username
            FROM classroom_resources cr
            INNER JOIN users u
                ON u.user_id = cr.uploaded_by
            WHERE cr.schedule_id = ?
            ORDER BY
                cr.created_at DESC,
                cr.resource_id DESC
        ");

        $stmt->execute([$scheduleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find one classroom resource.
     */
    public function findResource(int $resourceId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                cr.*,
                u.username AS uploader_username
            FROM classroom_resources cr
            INNER JOIN users u
                ON u.user_id = cr.uploaded_by
            WHERE cr.resource_id = ?
            LIMIT 1
        ");

        $stmt->execute([$resourceId]);

        $resource = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resource ?: null;
    }

    /**
     * Delete a resource record uploaded by the specified faculty user.
     *
     * The controller is responsible for deleting the physical file
     * after confirming that this method successfully deletes the record.
     */
    public function deleteResource(
        int $resourceId,
        int $uploadedBy
    ): bool {
        $stmt = $this->db->prepare("
            DELETE FROM classroom_resources
            WHERE resource_id = ?
              AND uploaded_by = ?
        ");

        return $stmt->execute([
            $resourceId,
            $uploadedBy
        ]);

    }


    /*
    |--------------------------------------------------------------------------
    | CLASSROOM MESSAGES
    |--------------------------------------------------------------------------
    */

    /**
     * Check whether a user is an approved student or the assigned faculty
     * member of the specified classroom.
     */
    private function userCanAccessClassroom(
        int $scheduleId,
        int $userId
    ): bool {
        if ($scheduleId <= 0 || $userId <= 0) {
            return false;
        }

        if ($this->facultyOwnsClassroom($scheduleId, $userId)) {
            return true;
        }

        return $this->studentHasClassroomAccess(
            $scheduleId,
            $userId
        );
    }

    /**
     * Send a classroom message.
     *
     * A null recipient_user_id means the message is visible
     * to everyone in the classroom.
     */
    public function sendMessage(array $data): int|false
    {
        $scheduleId = (int) ($data['schedule_id'] ?? 0);
        $senderUserId = (int) ($data['sender_user_id'] ?? 0);

        $recipientValue = $data['recipient_user_id'] ?? null;

        $recipientUserId = (
            $recipientValue !== null &&
            $recipientValue !== ''
        )
            ? (int) $recipientValue
            : null;

        $messageContent = trim(
            $data['message_content'] ?? ''
        );

        if (
            $scheduleId <= 0 ||
            $senderUserId <= 0 ||
            $messageContent === '' ||
            mb_strlen($messageContent) > 5000
        ) {
            return false;
        }

        if (
            !$this->userCanAccessClassroom(
                $scheduleId,
                $senderUserId
            )
        ) {
            return false;
        }

        if ($recipientUserId !== null) {
            if (
                $recipientUserId <= 0 ||
                $recipientUserId === $senderUserId ||
                !$this->userCanAccessClassroom(
                    $scheduleId,
                    $recipientUserId
                )
            ) {
                return false;
            }
        }

        $stmt = $this->db->prepare("
            INSERT INTO classroom_messages (
                schedule_id,
                sender_user_id,
                recipient_user_id,
                message_content
            )
            VALUES (?, ?, ?, ?)
        ");

        $success = $stmt->execute([
            $scheduleId,
            $senderUserId,
            $recipientUserId,
            $messageContent
        ]);

        return $success
            ? (int) $this->db->lastInsertId()
            : false;
    }

    /**
     * Retrieve classroom messages visible to the specified user.
     *
     * Class-wide messages are visible to all classroom members.
     * Direct messages are visible only to their sender and recipient.
     */
    public function getMessages(
        int $scheduleId,
        int $userId
    ): array {
        if (
            !$this->userCanAccessClassroom(
                $scheduleId,
                $userId
            )
        ) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                cm.message_id,
                cm.schedule_id,
                cm.sender_user_id,
                cm.recipient_user_id,
                cm.message_content,
                cm.sent_at,
                cm.read_at,
                sender.username AS sender_username,
                recipient.username AS recipient_username
            FROM classroom_messages cm
            INNER JOIN users sender
                ON sender.user_id = cm.sender_user_id
            LEFT JOIN users recipient
                ON recipient.user_id = cm.recipient_user_id
            WHERE cm.schedule_id = ?
              AND (
                    cm.recipient_user_id IS NULL
                    OR cm.sender_user_id = ?
                    OR cm.recipient_user_id = ?
              )
            ORDER BY
                cm.sent_at ASC,
                cm.message_id ASC
        ");

        $stmt->execute([
            $scheduleId,
            $userId,
            $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count unread direct messages received by a user
     * in a particular classroom.
     */
    public function getUnreadMessageCount(
        int $scheduleId,
        int $userId
    ): int {
        if (
            !$this->userCanAccessClassroom(
                $scheduleId,
                $userId
            )
        ) {
            return 0;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM classroom_messages
            WHERE schedule_id = ?
              AND recipient_user_id = ?
              AND read_at IS NULL
        ");

        $stmt->execute([
            $scheduleId,
            $userId
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mark a direct message as read.
     *
     * Only the intended recipient can mark the message as read.
     */
    public function markMessageRead(
        int $messageId,
        int $recipientUserId
    ): bool {
        if ($messageId <= 0 || $recipientUserId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE classroom_messages
            SET read_at = NOW()
            WHERE message_id = ?
              AND recipient_user_id = ?
              AND read_at IS NULL
        ");

        return $stmt->execute([
            $messageId,
            $recipientUserId
        ]);
    }

    /**
     * Find a message that the specified classroom member can access.
     */
    public function findMessage(
        int $messageId,
        int $userId
    ): ?array {
        if ($messageId <= 0 || $userId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                cm.*,
                sender.username AS sender_username,
                recipient.username AS recipient_username
            FROM classroom_messages cm
            INNER JOIN users sender
                ON sender.user_id = cm.sender_user_id
            LEFT JOIN users recipient
                ON recipient.user_id = cm.recipient_user_id
            WHERE cm.message_id = ?
              AND (
                    cm.sender_user_id = ?
                    OR cm.recipient_user_id = ?
                    OR (
                        cm.recipient_user_id IS NULL
                        AND EXISTS (
                            SELECT 1
                            FROM class_schedules cs
                            WHERE cs.schedule_id = cm.schedule_id
                              AND (
                                  EXISTS (
                                      SELECT 1
                                      FROM faculty f
                                      WHERE f.faculty_id = cs.faculty_id
                                        AND f.user_id = ?
                                  )
                                  OR EXISTS (
                                      SELECT 1
                                      FROM students st
                                      INNER JOIN enrollments e
                                          ON e.student_id = st.student_id
                                      INNER JOIN enrollment_details ed
                                          ON ed.enrollment_id = e.enrollment_id
                                      WHERE st.user_id = ?
                                        AND e.section_id = cs.section_id
                                        AND ed.subject_id = cs.subject_id
                                        AND e.enrollment_status = 'approved'
                                  )
                              )
                        )
                    )
              )
            LIMIT 1
        ");

        $stmt->execute([
            $messageId,
            $userId,
            $userId,
            $userId,
            $userId
        ]);

        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        return $message ?: null;
    }

}
