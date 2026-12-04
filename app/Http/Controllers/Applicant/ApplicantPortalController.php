
<?php

class ApplicantPortalController extends \BaseController
{
    private \Applicant $applicant;

    public function __construct()
    {
        $this->applicant = new \Applicant();
    }

    public function index(): void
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

            $applications = $this->applicant->getMyApplications($userId);

            $this->view('applicant/dashboard', [
                'title' => 'Applicant Portal - AIS',
                'profile' => $profile,
                'applications' => $applications,
                'email' => $_SESSION['email'] ?? ''
            ]);

        } catch (Throwable $e) {
            error_log('Applicant Portal Error: ' . $e->getMessage());

            http_response_code(500);
            exit('Unable to load the Applicant Portal. Please try again later.');
        }
    }
}
