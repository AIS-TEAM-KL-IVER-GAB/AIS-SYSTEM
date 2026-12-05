
<?php

class ApplicantProfileController extends \BaseController
{
    private \Applicant $applicant;

    /**
     * Record applicant profile activity.
     */
    private function recordApplicantProfileAudit(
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
                'Applicant Profile',
                $description
            );

        } catch (\Throwable $e) {
            error_log(
                'Applicant Profile Audit Error: '
                . $e->getMessage()
            );
        }
    }
    public function __construct()
    {
        $this->applicant = new \Applicant();
    }

    /**
     * Display applicant personal information form.
     */
    public function edit(): void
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

            if (empty($_SESSION['applicant_profile_csrf'])) {
                $_SESSION['applicant_profile_csrf'] = bin2hex(random_bytes(32));
            }

            $this->view('applicant/profile', [
                'title' => 'Personal Information - AIS',
                'profile' => $profile,
                'email' => $_SESSION['email'] ?? '',
                'csrfToken' => $_SESSION['applicant_profile_csrf']
            ]);

        } catch (Throwable $e) {
            error_log('Applicant Profile Error: ' . $e->getMessage());

            http_response_code(500);
            exit('Unable to load personal information.');
        }
    }

    /**
     * Save applicant personal information.
     */
    public function update(): void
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
        $sessionToken = $_SESSION['applicant_profile_csrf'] ?? '';

        if (
            $sessionToken === '' ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit('Invalid or expired form token. Please refresh the page.');
        }

        $fields = [
            'first_name',
            'middle_name',
            'last_name',
            'birth_date',
            'contact_number',
            'sex_at_birth',
            'birth_place',
            'civil_status',
            'citizenship',
            'religion',
            'region',
            'province',
            'city',
            'barangay',
            'house_lot_no',
            'street',
            'zip_code'
        ];

        $data = [];

        foreach ($fields as $field) {
            $data[$field] = trim((string) ($_POST[$field] ?? ''));
        }

        $errors = [];

        if ($data['first_name'] === '') {
            $errors[] = 'First name is required.';
        }

        if ($data['last_name'] === '') {
            $errors[] = 'Last name is required.';
        }

        if (strlen($data['first_name']) > 100) {
            $errors[] = 'First name must not exceed 100 characters.';
        }

        if (strlen($data['middle_name']) > 100) {
            $errors[] = 'Middle name must not exceed 100 characters.';
        }

        if (strlen($data['last_name']) > 100) {
            $errors[] = 'Last name must not exceed 100 characters.';
        }

        if ($data['birth_date'] !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $data['birth_date']);

            if (
                !$date ||
                $date->format('Y-m-d') !== $data['birth_date'] ||
                $date > new DateTime('today')
            ) {
                $errors[] = 'Please provide a valid birth date.';
            }
        }

        if ($errors) {
            $profile = array_merge(
                $this->applicant->findByUserId($userId) ?: [],
                $data
            );

            $this->view('applicant/profile', [
                'title' => 'Personal Information - AIS',
                'profile' => $profile,
                'email' => $_SESSION['email'] ?? '',
                'csrfToken' => $sessionToken,
                'errors' => $errors
            ]);

            return;
        }

        try {
            $this->applicant->updateProfile($userId, $data);

            $this->recordApplicantProfileAudit(
                $userId,
                'UPDATE',
                'Updated applicant personal information.'
            );

            $_SESSION['applicant_profile_csrf'] = bin2hex(random_bytes(32));

            header('Location: /AIS/applicant-portal/profile?updated=1');
            exit;

        } catch (Throwable $e) {
            error_log('Applicant Profile Update Error: ' . $e->getMessage());

            $profile = array_merge(
                $this->applicant->findByUserId($userId) ?: [],
                $data
            );

            $this->view('applicant/profile', [
                'title' => 'Personal Information - AIS',
                'profile' => $profile,
                'email' => $_SESSION['email'] ?? '',
                'csrfToken' => $sessionToken,
                'errors' => [
                    'Unable to save your information. Please try again.'
                ]
            ]);
        }
    }
}


