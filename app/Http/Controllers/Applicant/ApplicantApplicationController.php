
<?php

class ApplicantApplicationController extends \BaseController
{
    private \Applicant $applicant;

    public function __construct()
    {
        $this->applicant = new \Applicant();
    }

    /**
     * Display the application form.
     */
    public function create(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) $_SESSION['user_id'];

        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            $departmentId = $this->readPositiveInt(
                $_GET['department_id'] ?? null
            );

            $departments = $this->applicant->getActiveDepartments();

            $programs = $departmentId > 0
                ? $this->applicant->getProgramsByDepartment($departmentId)
                : [];

            $csrfToken = $this->getOrCreateCsrfToken(
                'applicant_application_csrf'
            );

            $this->view('applicant/application_create', [
                'title' => 'Start Application - AIS',
                'profile' => $profile,
                'departments' => $departments,
                'programs' => $programs,
                'selectedDepartment' => $departmentId,
                'selectedApplicantType' => 'first_year',
                'csrfToken' => $csrfToken
            ]);

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Create Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to load the application form.');
        }
    }

    /**
     * Store a new draft application.
     */
    public function store(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) $_SESSION['user_id'];

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $submittedToken = $_POST['csrf_token'] ?? null;
        $sessionToken = $_SESSION['applicant_application_csrf'] ?? null;

        if (!$this->isValidCsrfToken($submittedToken, $sessionToken)) {
            http_response_code(419);
            exit('Invalid or expired form token. Please refresh the page.');
        }

        $departmentId = $this->readPositiveInt(
            $_POST['department_id'] ?? null
        );

        $programId = $this->readPositiveInt(
            $_POST['program_id'] ?? null
        );

        $applicantType = $_POST['applicant_type'] ?? '';

        if (!is_string($applicantType)) {
            $applicantType = '';
        } else {
            $applicantType = trim($applicantType);
        }

        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            if (!in_array(
                $applicantType,
                ['first_year', 'transferee'],
                true
            )) {
                $this->showFormError(
                    $userId,
                    'Please select a valid applicant type.',
                    $departmentId,
                    $applicantType
                );

                return;
            }

            if ($departmentId <= 0 || $programId <= 0) {
                $this->showFormError(
                    $userId,
                    'Please select a department and program.',
                    $departmentId,
                    $applicantType
                );

                return;
            }

            if (!$this->applicant->isValidProgram(
                $departmentId,
                $programId
            )) {
                $this->showFormError(
                    $userId,
                    'The selected program does not belong to the selected department.',
                    $departmentId,
                    $applicantType
                );

                return;
            }

            $nextToken = bin2hex(random_bytes(32));

            $applicationId = $this->applicant->createApplication(
                (int) $profile['applicant_id'],
                $departmentId,
                $programId,
                $applicantType
            );

            if ($applicationId <= 0) {
                throw new RuntimeException(
                    'Application creation failed.'
                );
            }

            $this->recordApplicantAudit(
                $userId,
                'CREATE',
                'Created draft application ID: ' . $applicationId
                . ', Department ID: ' . $departmentId
                . ', Program ID: ' . $programId
                . ', Applicant Type: ' . $applicantType
            );

            $_SESSION['applicant_application_csrf'] = $nextToken;

            header(
                'Location: /AIS/applicant-portal/application/show?id='
                . $applicationId . '&created=1'
            );

            exit;

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Store Error: ' . $e->getMessage()
            );

            $this->showFormError(
                $userId,
                'Unable to create your application. Please try again.',
                $departmentId,
                $applicantType
            );
        }
    }

    /**
     * Display one application owned by the logged-in applicant.
     */
    public function show(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) $_SESSION['user_id'];

        $applicationId = $this->readPositiveInt(
            $_GET['id'] ?? null
        );

        if ($applicationId <= 0) {
            http_response_code(400);
            exit('Invalid application ID.');
        }

        try {
            $application = $this->applicant->findApplication(
                $applicationId
            );

            if (
                !$application ||
                (int) $application['user_id'] !== $userId
            ) {
                http_response_code(404);
                exit('Application not found.');
            }

            // Retrieve the application status timeline.
            $history = $this->applicant->getApplicationHistory(
                $applicationId
            );

            $csrfToken = $this->getOrCreateCsrfToken(
                'applicant_application_submit_csrf'
            );

            $success = $_SESSION['applicant_application_success'] ?? '';
            $error = $_SESSION['applicant_application_error'] ?? '';

            unset(
                $_SESSION['applicant_application_success'],
                $_SESSION['applicant_application_error']
            );

            $this->view('applicant/application_show', [
                'title' => 'My Application - AIS',
                'application' => $application,
                'history' => $history,
                'csrfToken' => $csrfToken,
                'success' => $success,
                'error' => $error
            ]);

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Show Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to display the application.');
        }
    }

    /**
     * Submit a draft or returned application.
     */
    public function submit(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) $_SESSION['user_id'];

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $applicationId = $this->readPositiveInt(
            $_POST['application_id'] ?? null
        );

        $submittedToken = $_POST['csrf_token'] ?? null;

        $sessionToken = $_SESSION[
            'applicant_application_submit_csrf'
        ] ?? null;

        if (!$this->isValidCsrfToken($submittedToken, $sessionToken)) {
            http_response_code(419);
            exit('Invalid or expired form token. Please refresh the page.');
        }

        if ($applicationId <= 0) {
            http_response_code(400);
            exit('Invalid application ID.');
        }

        try {
            $submitted = $this->applicant->submitApplication(
                $applicationId,
                $userId
            );

            if ($submitted !== true) {
                throw new RuntimeException(
                    'Application submission was unsuccessful.'
                );
            }

            $this->recordApplicantAudit(
                $userId,
                'SUBMIT',
                'Submitted application ID: ' . $applicationId
                . ', New Status: submitted'
            );

            $this->notifyApplicationReviewers($applicationId);

            $_SESSION['applicant_application_success'] =
                'Your application has been submitted successfully. The Registrar can now review your requirements.';

            $_SESSION['applicant_application_submit_csrf'] =
                bin2hex(random_bytes(32));

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Submit Error: ' . $e->getMessage()
            );

            $_SESSION['applicant_application_error'] =
                'Unable to submit your application. Please check your requirements and try again.';
        }

        header(
            'Location: /AIS/applicant-portal/application/show?id='
            . $applicationId
        );

        exit;
    }

    /**
     * Send a notification to active Super Administrators and Registrars.
     */
    private function notifyApplicationReviewers(
        int $applicationId
    ): void {
        try {
            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT user_id
                FROM users
                WHERE role_id IN (1, 2)
                  AND account_status = 'active'
            ");

            $stmt->execute();

            $reviewerIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

            $notification = new \Notification();

            $applicantUsername = (string) (
                $_SESSION['username'] ?? 'Applicant'
            );

            foreach ($reviewerIds as $reviewerId) {
                $reviewerId = (int) $reviewerId;

                if ($reviewerId <= 0) {
                    continue;
                }

                $notification->create(
                    $reviewerId,
                    'New Application Submitted',
                    'A new application has been submitted and is ready for review. '
                    . 'Applicant: ' . $applicantUsername
                    . '. Application ID: ' . $applicationId,
                    'application_submitted'
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Application Submission Notification Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Redisplay the form with an error message.
     */
    private function showFormError(
        int $userId,
        string $message,
        int $departmentId,
        string $applicantType = 'first_year'
    ): void {
        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            $departments = $this->applicant->getActiveDepartments();

            $programs = $departmentId > 0
                ? $this->applicant->getProgramsByDepartment($departmentId)
                : [];

            if (!in_array(
                $applicantType,
                ['first_year', 'transferee'],
                true
            )) {
                $applicantType = 'first_year';
            }

            $csrfToken = $this->getOrCreateCsrfToken(
                'applicant_application_csrf'
            );

            $this->view('applicant/application_create', [
                'title' => 'Start Application - AIS',
                'profile' => $profile,
                'departments' => $departments,
                'programs' => $programs,
                'selectedDepartment' => $departmentId,
                'selectedApplicantType' => $applicantType,
                'csrfToken' => $csrfToken,
                'errors' => [$message]
            ]);

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Form Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to display the application form.');
        }
    }

    /**
     * Return active programs for the selected department.
     */
    public function programs(): void
    {
        \AuthMiddleware::handle(7);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        $departmentId = $this->readPositiveInt(
            $_GET['department_id'] ?? null
        );

        if ($departmentId <= 0) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Invalid department.'
            ]);

            return;
        }

        try {
            $programs = $this->applicant->getProgramsByDepartment(
                $departmentId
            );

            echo json_encode(
                $programs,
                JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_THROW_ON_ERROR
            );

        } catch (Throwable $e) {
            error_log(
                'Applicant Programs Error: ' . $e->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'error' => 'Unable to load programs.'
            ]);
        }
    }

    /**
     * Validate a CSRF token.
     */
    private function isValidCsrfToken(
        mixed $submittedToken,
        mixed $sessionToken
    ): bool {
        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken)
        ) {
            return false;
        }

        if (
            !preg_match('/\A[a-f0-9]{64}\z/', $submittedToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $sessionToken)
        ) {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Create or retrieve a valid session CSRF token.
     */
    private function getOrCreateCsrfToken(string $sessionKey): string
    {
        $existingToken = $_SESSION[$sessionKey] ?? null;

        if (
            is_string($existingToken) &&
            preg_match('/\A[a-f0-9]{64}\z/', $existingToken)
        ) {
            return $existingToken;
        }

        $token = bin2hex(random_bytes(32));

        $_SESSION[$sessionKey] = $token;

        return $token;
    }

    /**
     * Convert a scalar positive integer input safely.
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
            !preg_match('/\A[0-9]+\z/', $value)
        ) {
            return 0;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false ? 0 : (int) $validated;
    }

    /**
     * Record applicant application activity in audit logs.
     */
    private function recordApplicantAudit(
        int $userId,
        string $action,
        string $description
    ): void {
        try {
            $username = (string) (
                $_SESSION['username']
                ?? $_SESSION['user_name']
                ?? 'Applicant'
            );

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'Applicant Applications',
                $description
            );

        } catch (Throwable $e) {
            error_log(
                'Applicant Application Audit Error: ' . $e->getMessage()
            );
        }
    }
}
