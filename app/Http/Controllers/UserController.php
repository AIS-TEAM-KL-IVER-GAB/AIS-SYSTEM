
<?php

class UserController extends \BaseController
{
    private \User $userModel;

    public function __construct()
    {
        $this->userModel = new \User();
    }

    // ==========================================
    // DISPLAY ALL USERS
    // ==========================================
    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $users = $this->userModel->getAll();

        $this->view('users.index', [
            'title' => 'User Management',
            'users' => $users,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }

    // ==========================================
    // DISPLAY CREATE USER FORM
    // ==========================================
    public function create(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $roles = $this->userModel->getRoles();
        $availableFaculty = $this->userModel->getAvailableFaculty();

        $this->view('users.create', [
            'title' => 'Add New User',
            'roles' => $roles,
            'availableFaculty' => $availableFaculty,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }

    // ==========================================
    // CREATE USER ACCOUNT
    // ==========================================
    public function store(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        // CSRF validation
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit('Invalid security token. Please refresh the page.');
        }

        // Form values
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $facultyId = (int) ($_POST['faculty_id'] ?? 0);
        $accountStatus = $_POST['account_status'] ?? 'active';

        // Basic validation
        if (
            $username === '' ||
            $password === '' ||
            $roleId <= 0 ||
            !in_array($accountStatus, ['active', 'inactive', 'locked'], true)
        ) {
            http_response_code(422);
            exit('Please provide valid user information.');
        }

        if (strlen($username) > 100 || strlen($password) < 8) {
            http_response_code(422);
            exit('Username or password does not meet the requirements.');
        }

        if ($email !== '' && (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        )) {
            http_response_code(422);
            exit('Please provide a valid email address.');
        }

        if ($roleId === 4 && $facultyId <= 0) {
            http_response_code(422);
            exit('Please select a Faculty record for this account.');
        }

        if ($roleId !== 4 && $facultyId > 0) {
            http_response_code(422);
            exit('Faculty record is only required for Faculty accounts.');
        }

        $db = \Database::connect();

        try {
            $db->beginTransaction();

            // Verify role
            $roleStmt = $db->prepare("
                SELECT role_id, role_name
                FROM roles
                WHERE role_id = :role_id
                LIMIT 1
            ");

            $roleStmt->execute(['role_id' => $roleId]);
            $role = $roleStmt->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                throw new RuntimeException('Selected role does not exist.');
            }

            if (
                $roleId === 4 &&
                $role['role_name'] !== 'Faculty'
            ) {
                throw new RuntimeException('Invalid Faculty role configuration.');
            }

            // Verify and lock available Faculty record
            if ($roleId === 4) {
                $facultyStmt = $db->prepare("
                    SELECT faculty_id
                    FROM faculty
                    WHERE faculty_id = :faculty_id
                    AND user_id IS NULL
                    LIMIT 1
                    FOR UPDATE
                ");

                $facultyStmt->execute([
                    'faculty_id' => $facultyId
                ]);

                if (!$facultyStmt->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException(
                        'Selected Faculty record is unavailable or already linked.'
                    );
                }
            }

            // Check duplicate username
            $check = $db->prepare("
                SELECT user_id
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $check->execute(['username' => $username]);

            if ($check->fetch()) {
                throw new RuntimeException('Username is already taken.');
            }

            // Check duplicate email
            if ($email !== '') {
                $check = $db->prepare("
                    SELECT user_id
                    FROM users
                    WHERE email = :email
                    LIMIT 1
                ");

                $check->execute(['email' => $email]);

                if ($check->fetch()) {
                    throw new RuntimeException(
                        'Email address is already registered.'
                    );
                }
            }

            // Hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException('Password hashing failed.');
            }

            // Insert user account
            // session_version automatically defaults to 1.
            $stmt = $db->prepare("
                INSERT INTO users (
                    role_id,
                    username,
                    email,
                    password,
                    account_status
                ) VALUES (
                    :role_id,
                    :username,
                    :email,
                    :password,
                    :account_status
                )
            ");

            $stmt->execute([
                'role_id' => $roleId,
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'password' => $hashedPassword,
                'account_status' => $accountStatus
            ]);

            $newUserId = (int) $db->lastInsertId();

            // Link Faculty record to new User account
            if ($roleId === 4) {
                $linkStmt = $db->prepare("
                    UPDATE faculty
                    SET user_id = :user_id
                    WHERE faculty_id = :faculty_id
                    AND user_id IS NULL
                ");

                $linkStmt->execute([
                    'user_id' => $newUserId,
                    'faculty_id' => $facultyId
                ]);

                if ($linkStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Unable to link the Faculty record.'
                    );
                }
            }

            $db->commit();

            // Record audit log
            $this->recordUserAudit(
                'CREATE',
                "Created user account | User ID: {$newUserId} | Username: {$username} | Role: {$role['role_name']} | Status: {$accountStatus}"
            );

            header('Location: /AIS/users');
            exit;

        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($e->getMessage());

            if ($e instanceof RuntimeException) {
                http_response_code(422);
                exit($e->getMessage());
            }

            http_response_code(500);
            exit('Unable to create user. Please try again.');
        }
    }

    // ==========================================
    // DISPLAY EDIT USER FORM
    // ==========================================
    public function edit(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $user = $this->userModel->find($id);

        if (!$user) {
            http_response_code(404);
            echo 'User not found.';
            return;
        }

        $roles = $this->userModel->getRoles();

        $this->view('users.edit', [
            'title' => 'Edit User',
            'user' => $user,
            'roles' => $roles,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }

    // ==========================================
    // UPDATE USER ACCOUNT
    // ==========================================
    public function update(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        // CSRF validation
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit('Invalid security token. Please refresh the page.');
        }

        // Form values
        $userId = (int) ($_POST['user_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $accountStatus = $_POST['account_status'] ?? '';

        // Basic validation
        if (
            $userId <= 0 ||
            $username === '' ||
            $roleId <= 0 ||
            !in_array($accountStatus, ['active', 'inactive', 'locked'], true)
        ) {
            http_response_code(422);
            exit('Please provide valid user information.');
        }

        if (strlen($username) > 100) {
            http_response_code(422);
            exit('Username must not exceed 100 characters.');
        }

        if ($password !== '' && strlen($password) < 8) {
            http_response_code(422);
            exit('Password must contain at least 8 characters.');
        }

        if ($email !== '' && (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        )) {
            http_response_code(422);
            exit('Please provide a valid email address.');
        }

        // Prevent changing own administrator access
        if ($userId === (int) ($_SESSION['user_id'] ?? 0)) {
            $currentUser = $this->userModel->find($userId);

            if (
                !$currentUser ||
                $roleId !== (int) $currentUser['role_id'] ||
                $accountStatus !== $currentUser['account_status']
            ) {
                http_response_code(403);
                exit('You cannot change your own role or account status.');
            }
        }

        try {
            $db = \Database::connect();

            $db->beginTransaction();

            // Get existing user and lock the record
            $checkUser = $db->prepare("
                SELECT
                    user_id,
                    username,
                    role_id,
                    account_status
                FROM users
                WHERE user_id = :user_id
                LIMIT 1
                FOR UPDATE
            ");

            $checkUser->execute(['user_id' => $userId]);
            $existingUser = $checkUser->fetch(PDO::FETCH_ASSOC);

            if (!$existingUser) {
                throw new RuntimeException('User not found.');
            }

            // Check existing Faculty link
            $facultyCheck = $db->prepare("
                SELECT faculty_id
                FROM faculty
                WHERE user_id = :user_id
                LIMIT 1
                FOR UPDATE
            ");

            $facultyCheck->execute(['user_id' => $userId]);
            $linkedFaculty = $facultyCheck->fetch(PDO::FETCH_ASSOC);

            // Do not detach a linked Faculty account
            if ($linkedFaculty && $roleId !== 4) {
                throw new RuntimeException(
                    'This account is linked to a Faculty record. Its Faculty role cannot be changed.'
                );
            }

            // Do not convert an unrelated account into Faculty
            if (
                $roleId === 4 &&
                (int) $existingUser['role_id'] !== 4 &&
                !$linkedFaculty
            ) {
                throw new RuntimeException(
                    'Create a Faculty account through the Add New User form and select an available Faculty record.'
                );
            }

            // Verify role
            $checkRole = $db->prepare("
                SELECT role_id, role_name
                FROM roles
                WHERE role_id = :role_id
                LIMIT 1
            ");

            $checkRole->execute(['role_id' => $roleId]);
            $updatedRole = $checkRole->fetch(PDO::FETCH_ASSOC);

            if (!$updatedRole) {
                throw new RuntimeException('Selected role does not exist.');
            }

            // Protect the last active Super Administrator
            $isRemovingActiveAdmin =
                (int) $existingUser['role_id'] === 1 &&
                $existingUser['account_status'] === 'active' &&
                (
                    $roleId !== 1 ||
                    $accountStatus !== 'active'
                );

            if ($isRemovingActiveAdmin) {
                // Serialize changes affecting the Super Administrator role.
                $adminRoleLock = $db->prepare("
                    SELECT role_id
                    FROM roles
                    WHERE role_id = 1
                    FOR UPDATE
                ");

                $adminRoleLock->execute();

                $adminCount = $db->prepare("
                    SELECT COUNT(*)
                    FROM users
                    WHERE role_id = 1
                    AND account_status = 'active'
                ");

                $adminCount->execute();

                if ((int) $adminCount->fetchColumn() <= 1) {
                    throw new RuntimeException(
                        'Cannot remove or deactivate the last active Super Administrator.'
                    );
                }
            }

            // Check duplicate username
            $checkUsername = $db->prepare("
                SELECT user_id
                FROM users
                WHERE username = :username
                AND user_id != :user_id
                LIMIT 1
            ");

            $checkUsername->execute([
                'username' => $username,
                'user_id' => $userId
            ]);

            if ($checkUsername->fetch()) {
                throw new RuntimeException('Username is already taken.');
            }

            // Check duplicate email
            if ($email !== '') {
                $checkEmail = $db->prepare("
                    SELECT user_id
                    FROM users
                    WHERE email = :email
                    AND user_id != :user_id
                    LIMIT 1
                ");

                $checkEmail->execute([
                    'email' => $email,
                    'user_id' => $userId
                ]);

                if ($checkEmail->fetch()) {
                    throw new RuntimeException(
                        'Email address is already registered.'
                    );
                }
            }

            // Determine whether existing sessions must be invalidated.
            $securityChange =
                $password !== '' ||
                $roleId !== (int) $existingUser['role_id'] ||
                $accountStatus !== $existingUser['account_status'];

            // Increment session_version only for security-related changes.
            $sessionVersionSql = $securityChange
                ? ', session_version = session_version + 1'
                : '';

            // Update password only when provided
            if ($password !== '') {
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {
                    throw new RuntimeException('Password hashing failed.');
                }

                $sql = "
                    UPDATE users
                    SET
                        username = :username,
                        email = :email,
                        password = :password,
                        role_id = :role_id,
                        account_status = :account_status
                        {$sessionVersionSql}
                    WHERE user_id = :user_id
                ";

                $stmt = $db->prepare($sql);

                $stmt->execute([
                    'username' => $username,
                    'email' => $email !== '' ? $email : null,
                    'password' => $hashedPassword,
                    'role_id' => $roleId,
                    'account_status' => $accountStatus,
                    'user_id' => $userId
                ]);

            } else {
                $sql = "
                    UPDATE users
                    SET
                        username = :username,
                        email = :email,
                        role_id = :role_id,
                        account_status = :account_status
                        {$sessionVersionSql}
                    WHERE user_id = :user_id
                ";

                $stmt = $db->prepare($sql);

                $stmt->execute([
                    'username' => $username,
                    'email' => $email !== '' ? $email : null,
                    'role_id' => $roleId,
                    'account_status' => $accountStatus,
                    'user_id' => $userId
                ]);
            }

            $db->commit();

            // Record audit log
            $oldUsername = $existingUser['username'];
            $oldRoleId = (int) $existingUser['role_id'];
            $oldStatus = $existingUser['account_status'];

            $this->recordUserAudit(
                'UPDATE',
                "Updated user account | User ID: {$userId} | Username: {$oldUsername} -> {$username} | Role ID: {$oldRoleId} -> {$roleId} | Status: {$oldStatus} -> {$accountStatus}"
            );

            header('Location: /AIS/users');
            exit;

        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log($e->getMessage());

            if ($e instanceof RuntimeException) {
                http_response_code(422);
                exit($e->getMessage());
            }

            http_response_code(500);
            exit('Unable to update user. Please try again.');
        }
    }

    // ==========================================
    // DEACTIVATE USER ACCOUNT
    // ==========================================
    public function deactivate(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        // CSRF validation
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit('Invalid security token. Please refresh the page.');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(400);
            exit('Invalid user ID.');
        }

        // Prevent deactivating own account
        if ($userId === (int) ($_SESSION['user_id'] ?? 0)) {
            http_response_code(403);
            exit('You cannot deactivate your own account.');
        }

        try {
            $db = \Database::connect();

            $db->beginTransaction();

            // Lock target user
            $stmt = $db->prepare("
                SELECT
                    user_id,
                    username,
                    role_id,
                    account_status
                FROM users
                WHERE user_id = :user_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute(['user_id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new RuntimeException('User not found.');
            }

            // Protect the last active Super Administrator
            if (
                (int) $user['role_id'] === 1 &&
                $user['account_status'] === 'active'
            ) {
                // Serialize changes affecting the Super Administrator role.
                $adminRoleLock = $db->prepare("
                    SELECT role_id
                    FROM roles
                    WHERE role_id = 1
                    FOR UPDATE
                ");

                $adminRoleLock->execute();

                $adminCount = $db->prepare("
                    SELECT COUNT(*)
                    FROM users
                    WHERE role_id = 1
                    AND account_status = 'active'
                ");

                $adminCount->execute();

                if ((int) $adminCount->fetchColumn() <= 1) {
                    throw new RuntimeException(
                        'Cannot deactivate the last active Super Administrator.'
                    );
                }
            }

            // Deactivate account and invalidate existing sessions.
            $update = $db->prepare("
                UPDATE users
                SET
                    account_status = 'inactive',
                    session_version = session_version + 1
                WHERE user_id = :user_id
            ");

            $update->execute(['user_id' => $userId]);

            $db->commit();

            if ($update->rowCount() > 0) {
                $this->recordUserAudit(
                    'DEACTIVATE',
                    "Deactivated user account | User ID: {$userId} | Username: {$user['username']} | Previous status: {$user['account_status']}"
                );
            }

            header('Location: /AIS/users');
            exit;

        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log($e->getMessage());

            if ($e instanceof RuntimeException) {
                http_response_code(
                    $e->getMessage() === 'User not found.' ? 404 : 409
                );

                exit($e->getMessage());
            }

            http_response_code(500);
            exit('Unable to deactivate user. Please try again.');
        }
    }

    // ==========================================
    // RECORD USER AUDIT LOG
    // ==========================================
    private function recordUserAudit(
        string $action,
        string $description
    ): void {
        try {
            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'User Management',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'User management audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}
