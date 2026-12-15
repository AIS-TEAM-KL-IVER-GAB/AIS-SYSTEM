
<?php

class AuthController extends \BaseController
{
    private const CSRF_SESSION_KEY = 'auth_csrf_token';

    public function login(): void
    {
        $this->startSession();

        $method = $_SERVER['REQUEST_METHOD'] ?? '';

        if ($method === 'GET') {
            $this->showLogin();
            return;
        }

        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: GET, POST');
            exit('Method Not Allowed.');
        }

        // Validate CSRF token.
        $csrfToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($csrfToken) ||
            !\Csrf::validate(
                $csrfToken,
                self::CSRF_SESSION_KEY
            )
        ) {
            http_response_code(419);

            $this->showLogin(
                'Your login session expired. Please try again.'
            );

            return;
        }

        $identifier = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (
            !is_string($identifier) ||
            !is_string($password)
        ) {
            $this->showLogin(
                'Please enter your username/email and password.'
            );

            return;
        }

        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            $this->showLogin(
                'Please enter your username/email and password.'
            );

            return;
        }

        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT
                    user_id,
                    role_id,
                    username,
                    email,
                    password,
                    account_status,
                    session_version
                FROM users
                WHERE username = :username
                   OR email = :email
                LIMIT 1
            ");

            $stmt->execute([
                'username' => $identifier,
                'email' => $identifier
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Validate credentials and account status.
            if (
                !$user ||
                !isset($user['password']) ||
                !is_string($user['password']) ||
                !password_verify($password, $user['password']) ||
                ($user['account_status'] ?? null) !== 'active'
            ) {
                $this->showLogin(
                    'Invalid username/email or password.'
                );

                return;
            }

            // Strictly validate database values.
            $userId = self::parseInteger(
                $user['user_id'] ?? null
            );

            $roleId = self::parseInteger(
                $user['role_id'] ?? null
            );

            $sessionVersion = self::parseInteger(
                $user['session_version'] ?? null
            );

            if (
                $userId === null ||
                $userId <= 0 ||
                $roleId === null ||
                $roleId <= 0 ||
                $sessionVersion === null ||
                $sessionVersion < 0
            ) {
                $this->showLogin(
                    'Unable to complete login. Please contact the administrator.'
                );

                return;
            }

            // Validate account identity fields.
            // Email is optional and may be NULL.
            if (
                !isset($user['username']) ||
                !is_string($user['username']) ||
                trim($user['username']) === '' ||
                !array_key_exists('email', $user) ||
                (
                    $user['email'] !== null &&
                    !is_string($user['email'])
                )
            ) {
                $this->showLogin(
                    'Unable to complete login. Please contact the administrator.'
                );

                return;
            }

            // Upgrade password hash when necessary.
            if (
                password_needs_rehash(
                    $user['password'],
                    PASSWORD_DEFAULT
                )
            ) {
                $newHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($newHash === false) {
                    throw new RuntimeException(
                        'Password rehash failed.'
                    );
                }

                $rehash = $db->prepare("
                    UPDATE users
                    SET password = :new_password
                    WHERE user_id = :user_id
                      AND password = :old_password
                ");

                $rehash->execute([
                    'new_password' => $newHash,
                    'user_id' => $userId,
                    'old_password' => $user['password']
                ]);

                if ($rehash->rowCount() !== 1) {
                    $this->showLogin(
                        'Unable to complete login. Please try again.'
                    );

                    return;
                }
            }

            // Regenerate session ID after successful authentication.
            if (!session_regenerate_id(true)) {
                throw new RuntimeException(
                    'Session regeneration failed.'
                );
            }

            $now = time();

            // Initialize authenticated session.
            $_SESSION['user_id'] = $userId;
            $_SESSION['role_id'] = $roleId;
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            $_SESSION['session_version'] = $sessionVersion;
            $_SESSION['login_time'] = $now;
            $_SESSION['last_activity'] = $now;

            // Rotate authentication CSRF token.
            \Csrf::rotate(self::CSRF_SESSION_KEY);

            // Record successful login.
            try {
                $auditLog = new \AuditLog();

                $auditLog->log(
                    $userId,
                    $user['username'],
                    'LOGIN',
                    'Auth',
                    'User successfully logged in.'
                );

            } catch (Throwable $auditError) {
                error_log(
                    'Login audit error: ' .
                    $auditError->getMessage()
                );
            }

            // Redirect based on account role.
            if ($roleId === 7) {
                header('Location: /AIS/applicant-portal');
            } else {
                header('Location: /AIS/welcome');
            }

            exit;

        } catch (Throwable $e) {
            error_log(
                'Login error: ' . $e->getMessage()
            );

            http_response_code(500);

            $this->showLogin(
                'Something went wrong. Please try again.'
            );
        }
    }

    public function logout(): void
    {
        $this->startSession();

        // Logout must use POST.
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method Not Allowed.');
        }

        // Get submitted CSRF token.
        $csrfToken = $_POST['csrf_token'] ?? null;

        // Validate CSRF token.
        if (
            !is_string($csrfToken) ||
            !\Csrf::validate(
                $csrfToken,
                self::CSRF_SESSION_KEY
            )
        ) {
            http_response_code(419);
            exit('Invalid security token. Please refresh the page.');
        }

        // Capture user information before destroying the session.
        $userId = self::parseInteger(
            $_SESSION['user_id'] ?? null
        );

        $username = (
            isset($_SESSION['username']) &&
            is_string($_SESSION['username'])
        )
            ? $_SESSION['username']
            : 'System';

        // Record logout activity.
        if ($userId !== null && $userId > 0) {
            try {
                $auditLog = new \AuditLog();

                $auditLog->log(
                    $userId,
                    $username,
                    'LOGOUT',
                    'Auth',
                    'User successfully logged out.'
                );

            } catch (Throwable $auditError) {
                error_log(
                    'Logout audit error: ' .
                    $auditError->getMessage()
                );
            }
        }

        // Clear session data.
        $_SESSION = [];

        // Remove session cookie.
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

        header('Location: /AIS/login');
        exit;
    }

    /**
     * Start and verify the PHP session.
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!session_start()) {
                self::serviceUnavailable();
            }
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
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
     * Display login page with a valid CSRF token.
     */
    private function showLogin(?string $error = null): void
    {
        $this->view('auth/login', [
            'title' => 'Login - KIG Technologies | AIS',
            'error' => $error,
            'csrfToken' => \Csrf::token(
                self::CSRF_SESSION_KEY
            )
        ]);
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
