
<?php

class AuthController extends \BaseController
{
    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->view('auth/login', [
                'title' => 'Login - KIG Technologies | AIS'
            ]);
            return;
        }

        $identifier = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $this->view('auth/login', [
                'title' => 'Login - KIG Technologies | AIS',
                'error' => 'Please enter your username/email and password.'
            ]);
            return;
        }

        try {
            $db = \Database::connect();

            $sql = "SELECT user_id, role_id, username, email,
                           password, account_status
                    FROM users
                    WHERE username = :username
                       OR email = :email
                    LIMIT 1";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':username' => $identifier,
                ':email' => $identifier
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Check if account exists.
            if (!$user) {
                $this->view('auth/login', [
                    'title' => 'Login - KIG Technologies | AIS',
                    'error' => 'Account not found. Please check your username/email.'
                ]);
                return;
            }

            // Check password.
            if (!password_verify($password, $user['password'])) {
                $this->view('auth/login', [
                    'title' => 'Login - KIG Technologies | AIS',
                    'error' => 'Username or password was incorrect. Please try again.'
                ]);
                return;
            }

            // Check account status.
            if ($user['account_status'] !== 'active') {
                $this->view('auth/login', [
                    'title' => 'Login - KIG Technologies | AIS',
                    'error' => 'Your account is not active. Please contact the administrator.'
                ]);
                return;
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['role_id'] = (int) $user['role_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            // Record successful login.
            try {
                $auditLog = new AuditLog();

                $auditLog->log(
                    (int) $user['user_id'],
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

            if ((int) $user['role_id'] === 7) {
                header('Location: /AIS/applicant-portal');
            } else {
                header('Location: /AIS/dashboard');
            }

            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->view('auth/login', [
                'title' => 'Login - KIG Technologies | AIS',
                'error' => 'Something went wrong. Please try again.'
            ]);
        }
    }

    public function logout(): void
    {
        // TEMPORARY DIAGNOSTIC.
        // Confirms whether the logout method is called.
        file_put_contents(
            BASE_PATH . '/logout_debug.txt',
            date('Y-m-d H:i:s') . " - LOGOUT METHOD CALLED\n",
            FILE_APPEND
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Capture user information before destroying the session.
        $userId = isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;

        $username = $_SESSION['username'] ?? 'System';

        // Record logout activity.
        if ($userId !== null) {
            try {
                $auditLog = new AuditLog();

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
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Destroy session.
        session_destroy();

        // Redirect to login.
        header('Location: /AIS/login');
        exit;
    }
}
