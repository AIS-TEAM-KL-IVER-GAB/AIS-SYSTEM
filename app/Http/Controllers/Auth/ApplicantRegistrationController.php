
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

    /**
     * Handle applicant registration.
     */
    public function register(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Display registration form.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (
                empty($_SESSION['applicant_registration_token']) ||
                !is_string($_SESSION['applicant_registration_token'])
            ) {
                $_SESSION['applicant_registration_token'] =
                    bin2hex(random_bytes(32));
            }

            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'csrfToken' => $_SESSION['applicant_registration_token']
            ]);

            return;
        }

        // Reject unsupported request methods.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed.');
        }

        // Validate CSRF token.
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

        // Collect form inputs.
        $firstName = $_POST['first_name'] ?? '';
        $middleName = $_POST['middle_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validate input types.
        if (
            !is_string($firstName) ||
            !is_string($middleName) ||
            !is_string($lastName) ||
            !is_string($email) ||
            !is_string($password) ||
            !is_string($confirmPassword)
        ) {
            http_response_code(400);

            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'error' => 'Invalid registration information. Please try again.',
                'csrfToken' => $sessionToken
            ]);

            return;
        }

        // Normalize text inputs.
        $firstName = trim($firstName);
        $middleName = trim($middleName);
        $lastName = trim($lastName);
        $email = strtolower(trim($email));

        $formData = [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'email' => $email
        ];

        // Display validation errors safely.
        $showError = function (string $message) use ($formData): void {
            $this->view('auth/register', [
                'title' => 'Applicant Registration - AIS',
                'error' => $message,
                'formData' => $formData,
                'csrfToken' => $_SESSION['applicant_registration_token'] ?? ''
            ]);
        };

        // Required fields validation.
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

        // Name length validation.
        if (
            mb_strlen($firstName) > 100 ||
            mb_strlen($middleName) > 100 ||
            mb_strlen($lastName) > 100
        ) {
            $showError('Name fields must not exceed 100 characters.');
            return;
        }

        // Email length validation.
        if (strlen($email) > 150) {
            $showError('Email address must not exceed 150 characters.');
            return;
        }

        // Email format validation.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $showError('Please enter a valid email address.');
            return;
        }

        // Require personal Gmail address.
        if (substr(strrchr($email, '@') ?: '', 1) !== 'gmail.com') {
            $showError('Please use your personal Gmail address.');
            return;
        }

        // Password validation.
        if (strlen($password) < 8) {
            $showError('Password must contain at least 8 characters.');
            return;
        }

        if ($password !== $confirmPassword) {
            $showError('Passwords do not match.');
            return;
        }

        $db = null;

        try {
            $db = \Database::connect();

            // Confirm Applicant role exists.
            $roleStmt = $db->prepare("
                SELECT role_id
                FROM roles
                WHERE role_id = ?
                LIMIT 1
            ");

            $roleStmt->execute([
                self::APPLICANT_ROLE_ID
            ]);

            if (!$roleStmt->fetchColumn()) {
                throw new RuntimeException(
                    'Applicant role is not configured.'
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

            // Generate unique username.
            $emailName = strstr($email, '@', true);

            $baseUsername = preg_replace(
                '/[^a-z0-9_]/',
                '',
                strtolower($emailName)
            );

            $baseUsername = substr(
                $baseUsername ?: 'applicant',
                0,
                85
            );

            $username = $baseUsername . '_' . bin2hex(random_bytes(4));

            // Secure password hash.
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException(
                    'Unable to secure the password.'
                );
            }

            // Begin database transaction.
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

            // Create corresponding Applicant profile.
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

            // Commit registration.
            $db->commit();

            // Record registration audit.
            $this->recordApplicantRegistrationAudit(
                $userId,
                $username
            );

            // Remove registration token after success.
            unset($_SESSION['applicant_registration_token']);

            header('Location: /AIS/login?registered=1');
            exit;

        } catch (PDOException $e) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Applicant registration database error: '
                . $e->getMessage()
            );

            $showError(
                'Unable to complete registration. Please try again later.'
            );

        } catch (\Throwable $e) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log(
                'Applicant registration system error: '
                . $e->getMessage()
            );

            $showError(
                'Unable to complete registration. Please try again later.'
            );
        }
    }
}
