
<?php

class NotificationController extends \BaseController
{
    private \Notification $notificationModel;

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->notificationModel = new \Notification();
    }

    /**
     * Generate or retrieve CSRF token.
     */
    private function getCsrfToken(): string
    {
        $token = $_SESSION['notification_csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {
            $token = bin2hex(random_bytes(32));

            $_SESSION['notification_csrf_token'] = $token;
        }

        return $token;
    }

    /**
     * Validate CSRF token.
     */
    private function validateCsrfToken(): bool
    {
        $sessionToken =
            $_SESSION['notification_csrf_token'] ?? null;

        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $sessionToken) ||
            !is_string($submittedToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $submittedToken)
        ) {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Get authenticated user's ID.
     */
    private function getUserId(): int
    {
        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        return $userId !== false && $userId > 0
            ? (int) $userId
            : 0;
    }

    /**
     * Validate positive integer.
     */
    private function readPositiveInt(mixed $value): int
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return 0;
        }

        if (
            is_string($value) &&
            !preg_match('/\A[1-9][0-9]*\z/', $value)
        ) {
            return 0;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false
            ? 0
            : (int) $validated;
    }

    /**
     * Validate CSRF token for POST actions.
     */
    private function requireValidCsrfToken(): void
    {
        if (!$this->validateCsrfToken()) {
            http_response_code(419);
            exit('Invalid security token. Please refresh the page and try again.');
        }
    }

    /**
     * Display notifications.
     */
    public function index(): void
    {
        $userId = $this->getUserId();

        if ($userId <= 0) {
            http_response_code(401);
            exit('Unauthorized access.');
        }

        try {
            $notifications = $this->notificationModel->getByUser(
                $userId,
                100
            );

            $unreadCount = $this->notificationModel->countUnread(
                $userId
            );

            $this->view('notifications.index', [
                'title' => '\Notification Center',
                'notifications' => $notifications,
                'unreadCount' => $unreadCount,
                'csrfToken' => $this->getCsrfToken()
            ]);

        } catch (\Throwable $e) {
            error_log(
                '\Notification index error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to load notifications. Please try again.');
        }
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(): void
    {
        $this->requireValidCsrfToken();

        $userId = $this->getUserId();

        $notificationId = $this->readPositiveInt(
            $_POST['notification_id'] ?? null
        );

        if ($userId <= 0 || $notificationId <= 0) {
            http_response_code(400);
            exit('Invalid notification information.');
        }

        try {
            $this->notificationModel->markAsRead(
                $notificationId,
                $userId
            );

            header('Location: /AIS/notifications');
            exit;

        } catch (\Throwable $e) {
            error_log(
                'Mark notification as read error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to update notification.');
        }
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): void
    {
        $this->requireValidCsrfToken();

        $userId = $this->getUserId();

        if ($userId <= 0) {
            http_response_code(401);
            exit('Unauthorized access.');
        }

        try {
            $this->notificationModel->markAllAsRead($userId);

            header('Location: /AIS/notifications');
            exit;

        } catch (\Throwable $e) {
            error_log(
                'Mark all notifications as read error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to update notifications.');
        }
    }

    /**
     * Delete one notification belonging to the logged-in user.
     */
    public function delete(): void
    {
        $this->requireValidCsrfToken();

        $userId = $this->getUserId();

        $notificationId = $this->readPositiveInt(
            $_POST['notification_id'] ?? null
        );

        if ($userId <= 0 || $notificationId <= 0) {
            http_response_code(400);
            exit('Invalid notification information.');
        }

        try {
            $this->notificationModel->delete(
                $notificationId,
                $userId
            );

            header('Location: /AIS/notifications');
            exit;

        } catch (\Throwable $e) {
            error_log(
                'Delete notification error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to delete notification.');
        }
    }
}
