
<?php

class ApplicantRegistrationController extends \BaseController
{
    private const APPLICANT_ROLE_ID = 7;

    /**
     * Record successful applicant registration.
     */
    private function recordApplicantRegistrationAudit(
        int $userId,
        string $username
    ): void {
        try {
            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                'CREATE',
                'Applicant Registration',
                'Created a new applicant account.'
            );

        } catch (\Throwable $e) {
            error_log(
                'Applicant Registration Audit Error: '
                . $e->getMessage()
            );
        }
    }
    public function register(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (empty($_SESSION['applicant_registration_token'])) {
                $_SESSION['applicant_registration_token'] =
                    bin2hex(random_bytes(32));
            }

            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'csrfToken' => $_SESSION['applicant_registration_token']
            ]);

            return;
        }

        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['applicant_registration_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);

            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'error' => 'Invalid or expired registration request. Please try again.'
            ]);

            return;
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $middleName = trim($_POST['middle_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $formData = [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'email' => $email
        ];

        $showError = function (string $message) use ($formData): void {
            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'error' => $message,
                'formData' => $formData,
                'csrfToken' => $_SESSION['applicant_registration_token'] ?? ''
            ]);
        };

        if (
            $firstName === '' ||
            $lastName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            $showError('Please complete all required fields.');
            return;
        }

        if (
            mb_strlen($firstName) > 100 ||
            mb_strlen($middleName) > 100 ||
            mb_strlen($lastName) > 100
        ) {
            $showError('Name fields must not exceed 100 characters.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $showError('Please enter a valid email address.');
            return;
        }

        // Applicant registration currently requires a personal Gmail address.
        if (substr(strrchr($email, '@') ?: '', 1) !== 'gmail.com') {
            $showError('Please use your personal Gmail address.');
            return;
        }

        if (strlen($password) < 8) {
            $showError('Password must contain at least 8 characters.');
            return;
        }

        if ($password !== $confirmPassword) {
            $showError('Passwords do not match.');
            return;
        }

        try {
            $db = \Database::connect();

            // Confirm that Applicant role exists.
            $roleStmt = $db->prepare("
                SELECT role_id
                FROM roles
                WHERE role_id = ?
                LIMIT 1
            ");

            $roleStmt->execute([self::APPLICANT_ROLE_ID]);

            if (!$roleStmt->fetchColumn()) {
                throw new RuntimeException(
                    'Applicant role is not configured. Please contact the administrator.'
                );
            }

            // Check duplicate email.
            $emailStmt = $db->prepare("
                SELECT user_id
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $emailStmt->execute([$email]);

            if ($emailStmt->fetchColumn()) {
                $showError('This Gmail address is already registered.');
                return;
            }

            // Generate a unique username from the Gmail address.
            $emailName = strstr($email, '@', true);
            $baseUsername = preg_replace(
                '/[^a-z0-9_]/',
                '',
                strtolower($emailName)
            );

            $baseUsername = substr($baseUsername ?: 'applicant', 0, 85);

            $username = $baseUsername . '_' . bin2hex(random_bytes(4));

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException('Unable to secure the password.');
            }

            $db->beginTransaction();

            // Create Applicant user account.
            $userStmt = $db->prepare("
                INSERT INTO users (
                    role_id,
                    username,
                    email,
                    password,
                    account_status
                ) VALUES (?, ?, ?, ?, 'active')
            ");

            $userStmt->execute([
                self::APPLICANT_ROLE_ID,
                $username,
                $email,
                $hashedPassword
            ]);

            $userId = (int) $db->lastInsertId();

            // Create the corresponding Applicant profile.
            $profileStmt = $db->prepare("
                INSERT INTO applicant_profiles (
                    user_id,
                    first_name,
                    middle_name,
                    last_name
                ) VALUES (?, ?, ?, ?)
            ");

            $profileStmt->execute([
                $userId,
                $firstName,
                $middleName !== '' ? $middleName : null,
                $lastName
            ]);

            $db->commit();

            $this->recordApplicantRegistrationAudit(
                $userId,
                $username
            );

            // Rotate registration token after successful registration.
            unset($_SESSION['applicant_registration_token']);

            header('Location: /AIS/login?registered=1');
            exit;

        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Applicant registration error: ' . $e->getMessage());

            $showError(
                'Unable to complete registration. Please check your information and try again.'
            );

        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Applicant registration error: ' . $e->getMessage());

            $showError($e->getMessage());
        }
    }
}

