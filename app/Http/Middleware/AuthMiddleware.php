<?php

class AuthMiddleware
{
    public static function handle(?int $requiredRoleId = null): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /AIS/login');
            exit;
        }

        // Check required role, if specified
        if (
            $requiredRoleId !== null &&
            (int) ($_SESSION['role_id'] ?? 0) !== $requiredRoleId
        ) {
            http_response_code(403);

            echo '<h2>403 - Access Denied</h2>';
            echo '<p>You are not authorized to access this page.</p>';

            exit;
        }
    }
}
