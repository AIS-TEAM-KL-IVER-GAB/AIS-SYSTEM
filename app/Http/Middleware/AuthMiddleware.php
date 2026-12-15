
<?php

class AuthMiddleware
{
    /**
     * Authenticate the current session and optionally enforce a role.
     */
    public static function handle(?int $requiredRoleId = null): void
    {
        // Start the session if it has not started yet.
        if (session_status() === PHP_SESSION_NONE) {
            if (!session_start()) {
                self::serviceUnavailable();
            }
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::serviceUnavailable();
        }

        // Validate authenticated user ID.
        $userId = self::parseInteger($_SESSION['user_id'] ?? null);

        if ($userId === null || $userId <= 0) {
            self::invalidateSession();
        }

        $now = time();

        $loginTime = $_SESSION['login_time'] ?? null;
        $lastActivity = $_SESSION['last_activity'] ?? null;

        // Validate session timestamps.
        if (
            !is_int($loginTime) ||
            !is_int($lastActivity) ||
            $loginTime <= 0 ||
            $lastActivity <= 0 ||
            $loginTime > $now ||
            $lastActivity > $now ||
            $lastActivity < $loginTime
        ) {
            self::invalidateSession();
        }

        // Validate configured timeout values.
        $idleTimeout = defined('AIS_SESSION_IDLE_TIMEOUT')
            ? self::parseInteger(AIS_SESSION_IDLE_TIMEOUT)
            : null;

        $absoluteTimeout = defined('AIS_SESSION_ABSOLUTE_TIMEOUT')
            ? self::parseInteger(AIS_SESSION_ABSOLUTE_TIMEOUT)
            : null;

        if (
            $idleTimeout === null ||
            $absoluteTimeout === null ||
            $idleTimeout <= 0 ||
            $absoluteTimeout <= 0
        ) {
            self::serviceUnavailable();
        }

        // Enforce idle timeout.
        if (($now - $lastActivity) > $idleTimeout) {
            self::invalidateSession();
        }

        // Enforce absolute session lifetime.
        if (($now - $loginTime) > $absoluteTimeout) {
            self::invalidateSession();
        }

        // Reject invalid middleware configuration.
        if (
            $requiredRoleId !== null &&
            $requiredRoleId <= 0
        ) {
            self::denyAccess();
        }

        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT
                    user_id,
                    role_id,
                    account_status,
                    session_version
                FROM users
                WHERE user_id = :user_id
                LIMIT 1
            ");

            $stmt->execute([
                'user_id' => $userId
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Reject deleted or inactive accounts.
            if (
                !$user ||
                ($user['account_status'] ?? null) !== 'active'
            ) {
                self::invalidateSession();
            }

            // Strictly validate database and session versions.
            $databaseVersion = self::parseInteger(
                $user['session_version'] ?? null
            );

            $sessionVersion = self::parseInteger(
                $_SESSION['session_version'] ?? null
            );

            if (
                $databaseVersion === null ||
                $sessionVersion === null ||
                $databaseVersion < 0 ||
                $sessionVersion < 0 ||
                $sessionVersion !== $databaseVersion
            ) {
                self::invalidateSession();
            }

            // Strictly validate database role.
            $databaseRoleId = self::parseInteger(
                $user['role_id'] ?? null
            );

            if (
                $databaseRoleId === null ||
                $databaseRoleId <= 0
            ) {
                self::invalidateSession();
            }

            // Always refresh role from the database.
            $_SESSION['role_id'] = $databaseRoleId;

            // Enforce required role, if provided.
            if (
                $requiredRoleId !== null &&
                $databaseRoleId !== $requiredRoleId
            ) {
                self::denyAccess();
            }

            // Refresh idle activity timestamp.
            $_SESSION['last_activity'] = $now;

        } catch (Throwable $e) {

            error_log(
                'Authentication middleware error: ' .
                $e->getMessage()
            );

            self::serviceUnavailable();
        }
    }

    /**
     * Accept only actual integers or digit-only integer strings.
     */
    private static function parseInteger($value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (
            !is_string($value) ||
            $value === '' ||
            !ctype_digit($value)
        ) {
            return null;
        }

        $parsed = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        return $parsed === false ? null : $parsed;
    }

    /**
     * Display a 403 response and stop execution.
     */
    private static function denyAccess(): void
    {
        http_response_code(403);

        exit(
            '<!DOCTYPE html>' .
            '<html lang="en">' .
            '<head>' .
            '<meta charset="UTF-8">' .
            '<meta name="viewport" content="width=device-width, initial-scale=1.0">' .
            '<title>403 - Access Denied</title>' .
            '</head>' .
            '<body style="font-family: Arial, sans-serif; text-align: center; padding: 60px;">' .
            '<h1>403 - Access Denied</h1>' .
            '<p>You are not authorized to access this page.</p>' .
            '<a href="/AIS/dashboard">Return to Dashboard</a>' .
            '</body>' .
            '</html>'
        );
    }

    /**
     * Destroy the current session and redirect to login.
     */
    private static function invalidateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {

            $_SESSION = [];

            if (ini_get('session.use_cookies')) {

                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax'
                    ]
                );
            }

            session_destroy();
        }

        header('Location: /AIS/login');
        exit;
    }

    /**
     * Handle authentication service failures.
     */
    private static function serviceUnavailable(): void
    {
        http_response_code(503);

        exit(
            'Authentication service is temporarily unavailable.'
        );
    }
}
