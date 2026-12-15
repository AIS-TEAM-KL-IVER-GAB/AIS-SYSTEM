
<?php

class SectionAssignmentController extends \BaseController
{
    private \ApplicantDocumentReview $applicationModel;
    private \Enrollment $enrollmentModel;
    private \Section $sectionModel;
    private \SchoolYear $schoolYearModel;
    private \Semester $semesterModel;

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->applicationModel = new \ApplicantDocumentReview();
        $this->enrollmentModel = new \Enrollment();
        $this->sectionModel = new \Section();
        $this->schoolYearModel = new \SchoolYear();
        $this->semesterModel = new \Semester();
    }

    /**
     * Display approved applicants waiting for section assignment.
     */
    public function index(): void
    {
        $this->view('section_assignments/index', [
            'applications' => $this->applicationModel
                ->getPendingSectionAssignmentQueue(),

            'sections' => $this->sectionModel->getAll(),

            'schoolYears' => $this->schoolYearModel->getAll(),

            'semesters' => $this->semesterModel->getAll(),

            'message' => trim($_GET['message'] ?? ''),
            'error' => trim($_GET['error'] ?? '')
        ]);
    }

    /**
     * Assign an approved applicant to a school year,
     * semester, year level, and section.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/section-assignments');
            exit;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $schoolYearId = (int) ($_POST['school_year_id'] ?? 0);
        $semesterId = (int) ($_POST['semester_id'] ?? 0);
        $yearLevel = (int) ($_POST['year_level'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);

        if (
            $applicationId <= 0 ||
            $schoolYearId <= 0 ||
            $semesterId <= 0 ||
            $yearLevel < 1 ||
            $yearLevel > 6 ||
            $sectionId <= 0
        ) {
            $this->redirectWithError('Please complete all assignment fields.');
        }

        try {
            /*
             * Confirm that the application is still waiting
             * for section assignment.
             */
            $applications = $this->applicationModel
                ->getPendingSectionAssignmentQueue();

            $application = null;

            foreach ($applications as $row) {
                if ((int) $row['application_id'] === $applicationId) {
                    $application = $row;
                    break;
                }
            }

            if (!$application) {
                $this->redirectWithError(
                    'This application is no longer available for assignment.'
                );
            }

            /*
             * Validate the selected school year.
             */
            $schoolYears = $this->schoolYearModel->getAll();
            $schoolYearExists = false;

            foreach ($schoolYears as $schoolYear) {
                if (
                    (int) $schoolYear['school_year_id'] === $schoolYearId
                ) {
                    $schoolYearExists = true;
                    break;
                }
            }

            if (!$schoolYearExists) {
                $this->redirectWithError('Invalid school year selected.');
            }

            /*
             * Validate that the semester belongs to
             * the selected school year.
             */
            $semesters = $this->semesterModel->getAll();
            $semester = null;

            foreach ($semesters as $row) {
                if ((int) $row['semester_id'] === $semesterId) {
                    $semester = $row;
                    break;
                }
            }

            if (
                !$semester ||
                (int) $semester['school_year_id'] !== $schoolYearId
            ) {
                $this->redirectWithError(
                    'The selected semester does not belong to the selected school year.'
                );
            }

            /*
             * Validate the selected section.
             */
            $sections = $this->sectionModel->getAll();
            $section = null;

            foreach ($sections as $row) {
                if ((int) $row['section_id'] === $sectionId) {
                    $section = $row;
                    break;
                }
            }

            if (!$section) {
                $this->redirectWithError('Selected section was not found.');
            }

            if (
                (int) $section['program_id']
                    !== (int) $application['program_id'] ||

                (int) $section['school_year_id'] !== $schoolYearId ||

                (int) $section['semester_id'] !== $semesterId ||

                (int) $section['year_level'] !== $yearLevel
            ) {
                $this->redirectWithError(
                    'The selected section does not match the applicant, school year, semester, or year level.'
                );
            }

            /*
             * Create the pending enrollment.
             *
             * The Enrollment model performs the final
             * database validation and transaction.
             */
            $enrollmentId = $this->enrollmentModel
                ->createFromApprovedApplication(
                    $applicationId,
                    $sectionId,
                    $semesterId,
                    $yearLevel
                );

            $this->recordAssignmentAudit(
                'CREATE',
                'Created enrollment #' . $enrollmentId
                . ' from approved application #'
                . $applicationId
                . ' | Student: '
                . ($application['student_number'] ?? 'N/A')
                . ' | Section: '
                . ($section['section_code'] ?? 'N/A')
                . ' | School Year ID: '
                . $schoolYearId
                . ' | Semester ID: '
                . $semesterId
                . ' | Year Level: '
                . $yearLevel
            );

            header(
                'Location: /AIS/section-assignments?message='
                . rawurlencode(
                    'Section assignment successful. Pending enrollment has been created.'
                )
            );
            exit;

                } catch (\Throwable $error) {
            error_log(
                "\n========== SECTION ASSIGNMENT ERROR ==========\n"
                . "Message: " . $error->getMessage() . "\n"
                . "File: " . $error->getFile() . "\n"
                . "Line: " . $error->getLine() . "\n"
                . "Trace: " . $error->getTraceAsString() . "\n"
                . "===============================================\n"
            );

            $this->redirectWithError(
                'Unable to complete the assignment. Please verify the selected records and try again.'
            );
        }
    }

    private function redirectWithError(string $message): void
    {
        header(
            'Location: /AIS/section-assignments?error='
            . rawurlencode($message)
        );
        exit;
    }

    private function recordAssignmentAudit(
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
                'Section Assignments',
                $description
            );
        } catch (\Throwable $auditError) {
            error_log(
                'Section assignment audit error: '
                . $auditError->getMessage()
            );
        }
    }
}
