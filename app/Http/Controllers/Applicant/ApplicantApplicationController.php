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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            $departmentId = (int) ($_GET['department_id'] ?? 0);
            $departments = $this->applicant->getActiveDepartments();

            $programs = $departmentId > 0
                ? $this->applicant->getProgramsByDepartment($departmentId)
                : [];

            if (empty($_SESSION['applicant_application_csrf'])) {
                $_SESSION['applicant_application_csrf'] =
                    bin2hex(random_bytes(32));
            }

            $this->view('applicant/application_create', [
                'title' => 'Start Application - AIS',
                'profile' => $profile,
                'departments' => $departments,
                'programs' => $programs,
                'selectedDepartment' => $departmentId,
                'selectedApplicantType' => 'first_year',
                'csrfToken' => $_SESSION['applicant_application_csrf']
            ]);

        } catch (Throwable $e) {
            error_log('Applicant Application Create Error: ' . $e->getMessage());

            http_response_code(500);
            exit('Unable to load the application form.');
        }
    }

    /**
     * Store a new draft application.
     */
    public function store(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['applicant_application_csrf'] ?? '';

        if (
            $sessionToken === '' ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit('Invalid or expired form token. Please refresh the page.');
        }

        $departmentId = (int) ($_POST['department_id'] ?? 0);
        $programId = (int) ($_POST['program_id'] ?? 0);
        $applicantType = trim(
            (string) ($_POST['applicant_type'] ?? '')
        );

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

            if (!$this->applicant->isValidProgram($departmentId, $programId)) {
                $this->showFormError(
                    $userId,
                    'The selected program does not belong to the selected department.',
                    $departmentId,
                    $applicantType
                );
                return;
            }

            $applicationId = $this->applicant->createApplication(
                (int) $profile['applicant_id'],
                $departmentId,
                $programId,
                $applicantType
            );

            // Record successful application creation.
            if ($applicationId > 0) {
                $this->recordApplicantAudit(
                    $userId,
                    'CREATE',
                    'Created draft application ID: ' . $applicationId
                    . ', Department ID: ' . $departmentId
                    . ', Program ID: ' . $programId
                    . ', Applicant Type: ' . $applicantType
                );
            }

            $_SESSION['applicant_application_csrf'] =
                bin2hex(random_bytes(32));

            header(
                'Location: /AIS/applicant-portal/application/show?id='
                . $applicationId . '&created=1'
            );
            exit;

        } catch (Throwable $e) {
            error_log('Applicant Application Store Error: ' . $e->getMessage());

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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $applicationId = (int) ($_GET['id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        if ($applicationId <= 0) {
            http_response_code(400);
            exit('Invalid application ID.');
        }

        try {
            $application = $this->applicant->findApplication($applicationId);

            if (
                !$application ||
                (int) $application['user_id'] !== $userId
            ) {
                http_response_code(404);
                exit('Application not found.');
            }

            if (empty($_SESSION['applicant_application_submit_csrf'])) {
                $_SESSION['applicant_application_submit_csrf'] =
                    bin2hex(random_bytes(32));
            }

            $success = $_SESSION['applicant_application_success'] ?? '';
            $error = $_SESSION['applicant_application_error'] ?? '';

            unset(
                $_SESSION['applicant_application_success'],
                $_SESSION['applicant_application_error']
            );

            $this->view('applicant/application_show', [
                'title' => 'My Application - AIS',
                'application' => $application,
                'csrfToken' => $_SESSION['applicant_application_submit_csrf'],
                'success' => $success,
                'error' => $error
            ]);

        } catch (Throwable $e) {
            error_log('Applicant Application Show Error: ' . $e->getMessage());

            http_response_code(500);
            exit('Unable to display the application.');
        }
    }

    /**
     * Submit a draft or returned application.
     */
    public function submit(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            header('Location: /AIS/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['applicant_application_submit_csrf'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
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

            // Record only successful submissions.
            if ($submitted === true) {
                $this->recordApplicantAudit(
                    $userId,
                    'SUBMIT',
                    'Submitted application ID: ' . $applicationId
                    . ', New Status: submitted'
                );
            }

            $_SESSION['applicant_application_success'] =
                'Your application has been submitted successfully. The Registrar can now review your requirements.';

            // Rotate the token after successful submission.
            $_SESSION['applicant_application_submit_csrf'] =
                bin2hex(random_bytes(32));

        } catch (RuntimeException $e) {
            $_SESSION['applicant_application_error'] = $e->getMessage();

        } catch (Throwable $e) {
            error_log('Applicant Application Submit Error: ' . $e->getMessage());

            $_SESSION['applicant_application_error'] =
                'Unable to submit your application. Please try again.';
        }

        header(
            'Location: /AIS/applicant-portal/application/show?id='
            . $applicationId
        );
        exit;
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
        $profile = $this->applicant->findByUserId($userId);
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

        if (empty($_SESSION['applicant_application_csrf'])) {
            $_SESSION['applicant_application_csrf'] =
                bin2hex(random_bytes(32));
        }

        $this->view('applicant/application_create', [
            'title' => 'Start Application - AIS',
            'profile' => $profile ?: [],
            'departments' => $departments,
            'programs' => $programs,
            'selectedDepartment' => $departmentId,
            'selectedApplicantType' => $applicantType,
            'csrfToken' => $_SESSION['applicant_application_csrf'],
            'errors' => [$message]
        ]);
    }

    /**
     * Return active programs for the selected department.
     */
    public function programs(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        header('Content-Type: application/json; charset=utf-8');

        $departmentId = (int) ($_GET['department_id'] ?? 0);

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

            echo json_encode($programs);

        } catch (Throwable $e) {
            error_log('Applicant Programs Error: ' . $e->getMessage());

            http_response_code(500);
            echo json_encode([
                'error' => 'Unable to load programs.'
            ]);
        }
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
