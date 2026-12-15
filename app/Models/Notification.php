
<?php

class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Create a notification for a specific user.
     */
    public function create(
        int $userId,
        string $title,
        string $message,
        string $type = 'general'
    ): bool {
        if ($userId <= 0 || trim($title) === '' || trim($message) === '') {
            return false;
        }

        $sql = "
            INSERT INTO notifications (
                user_id,
                title,
                message,
                notification_type
            ) VALUES (
                :user_id,
                :title,
                :message,
                :notification_type
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'user_id' => $userId,
            'title' => trim($title),
            'message' => trim($message),
            'notification_type' => trim($type) !== ''
                ? trim($type)
                : 'general',
        ]);
    }

    /**
     * Get notifications belonging to a specific user.
     */
    public function getByUser(int $userId, int $limit = 20): array
    {
        if ($userId <= 0) {
            return [];
        }

        $limit = max(1, min($limit, 100));

        $sql = "
            SELECT
                notification_id,
                user_id,
                title,
                message,
                notification_type,
                is_read,
                created_at,
                read_at
            FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC, notification_id DESC
            LIMIT {$limit}
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count unread notifications for a user.
     */
    public function countUnread(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $sql = "
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = :user_id
              AND is_read = 0
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        $sql = "
            UPDATE notifications
            SET
                is_read = 1,
                read_at = CURRENT_TIMESTAMP
            WHERE notification_id = :notification_id
              AND user_id = :user_id
              AND is_read = 0
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'notification_id' => $notificationId,
            'user_id' => $userId,
        ]);
    }

    /**
     * Mark all notifications as read for a specific user.
     */
    public function markAllAsRead(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $sql = "
            UPDATE notifications
            SET
                is_read = 1,
                read_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
              AND is_read = 0
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'user_id' => $userId,
        ]);
    }

    /**
     * Delete one notification owned by a specific user.
     */
    public function delete(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        $sql = "
            DELETE FROM notifications
            WHERE notification_id = :notification_id
              AND user_id = :user_id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'notification_id' => $notificationId,
            'user_id' => $userId,
        ]);
    }
}
