
<?php

class RoleMiddleware
{
    /**
     * Check whether the logged-in user has an allowed role.
     *
     * Example:
     * RoleMiddleware::handle([1, 2]);
     */
    public static function handle(array $allowedRoleIds): void
    {
        // First verify that the user is authenticated
        \AuthMiddleware::handle();

        // Get current user's role
        $currentRoleId = (int) ($_SESSION['role_id'] ?? 0);

        // Normalize allowed role IDs
        $allowedRoleIds = array_map('intval', $allowedRoleIds);

        // Check permission
        if (!in_array($currentRoleId, $allowedRoleIds, true)) {
            http_response_code(403);

            echo '<!DOCTYPE html>';
            echo '<html lang="en">';
            echo '<head>';
            echo '<meta charset="UTF-8">';
            echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
            echo '<title>403 - Access Denied</title>';
            echo '</head>';
            echo '<body style="font-family: Arial, sans-serif; text-align: center; padding: 60px;">';

            echo '<h1>403 - Access Denied</h1>';
            echo '<h3>You do not have permission to access this module.</h3>';
            echo '<p>Please contact your system administrator if you need access.</p>';
            echo '<a href="/AIS/dashboard">Return to Dashboard</a>';

            echo '</body>';
            echo '</html>';

            exit;
        }
    }
}
