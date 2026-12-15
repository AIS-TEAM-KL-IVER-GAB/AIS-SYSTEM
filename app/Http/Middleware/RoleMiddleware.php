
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
        // Verify authentication first.
        \AuthMiddleware::handle();

        // Get the authenticated user's role from the session.
        $currentRoleId = $_SESSION['role_id'] ?? null;

        // Reject an invalid session role.
        if (
            !is_int($currentRoleId) &&
            !(is_string($currentRoleId) && ctype_digit($currentRoleId))
        ) {
            self::denyAccess();
        }

        $currentRoleId = (int) $currentRoleId;

        if ($currentRoleId <= 0) {
            self::denyAccess();
        }

        // Normalize and validate allowed role IDs.
        $normalizedRoleIds = [];

        foreach ($allowedRoleIds as $roleId) {
            if (
                !is_int($roleId) &&
                !(is_string($roleId) && ctype_digit($roleId))
            ) {
                continue;
            }

            $roleId = (int) $roleId;

            if ($roleId > 0) {
                $normalizedRoleIds[] = $roleId;
            }
        }

        $normalizedRoleIds = array_unique($normalizedRoleIds);

        // An empty or invalid role list grants no access.
        if (
            empty($normalizedRoleIds) ||
            !in_array($currentRoleId, $normalizedRoleIds, true)
        ) {
            self::denyAccess();
        }
    }

    /**
     * Display a 403 response and stop execution.
     */
    private static function denyAccess(): void
    {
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
