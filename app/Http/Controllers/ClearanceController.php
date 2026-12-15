<?php

class ClearanceController extends \BaseController
{
    private \Clearance $clearanceModel;

    private const ROLE_REGISTRAR = 2;
    private const CSRF_SESSION_KEY = 'clearance_management_csrf_token';

    public function __construct()
    {
        \AuthMiddleware::handle();

        $roleId = filter_var(
            $_SESSION['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($roleId !== self::ROLE_REGISTRAR) {
            http_response_code(403);
            exit('Only the Registrar can manage student clearances.');
        }

        $this->clearanceModel = new \Clearance();
    }

    /**
     * Display Registrar Clearance Management.
     */
    public function index(): void
    {
        $activeTerm = $this->clearanceModel->getActiveTerm();

        $schoolYearId = (int) ($activeTerm['school_year_id'] ?? 0);
        $semesterId = (int) ($activeTerm['semester_id'] ?? 0);

        $termLabel = $activeTerm
            ? trim(
                ($activeTerm['school_year'] ?? '') .
                ' - ' .
                ($activeTerm['semester_name'] ?? '')
            )
            : 'No active term configured';

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'office_id' => (int) ($_GET['office_id'] ?? 0),
            'status' => (string) ($_GET['status'] ?? ''),
        ];

        if (function_exists('mb_substr')) {
            $filters['search'] = mb_substr(
                $filters['search'],
                0,
                100
            );
        } else {
            $filters['search'] = substr(
                $filters['search'],
                0,
                100
            );
        }

        if (!in_array(
            $filters['status'],
            ['', 'cleared', 'not_yet_cleared'],
            true
        )) {
            $filters['status'] = '';
        }

        $offices = $this->clearanceModel->getActiveOffices();

        $records = [];

        if ($schoolYearId > 0 && $semesterId > 0) {
            $records = $this->clearanceModel->getRecords(
                $schoolYearId,
                $semesterId,
                $filters
            );
        }

        $clearedCount = 0;
        $pendingCount = 0;

        foreach ($records as $record) {
            if (($record['clearance_status'] ?? '') === 'cleared') {
                $clearedCount++;
            } else {
                $pendingCount++;
            }
        }

        $successMessage = $_SESSION['clearance_success'] ?? null;
        $errorMessage = $_SESSION['clearance_error'] ?? null;

        unset(
            $_SESSION['clearance_success'],
            $_SESSION['clearance_error']
        );

        $this->view('clearance/index', [
            'title' => 'Clearance Management - AIS',
            'activeTerm' => $activeTerm,
            'termLabel' => $termLabel,
            'offices' => $offices,
            'records' => $records,
            'filters' => $filters,
            'clearedCount' => $clearedCount,
            'pendingCount' => $pendingCount,
            'csrfToken' => \Csrf::token(self::CSRF_SESSION_KEY),
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    /**
     * Update a student's clearance status.
     */
    public function update(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($submittedToken) ||
            !\Csrf::validate(
                $submittedToken,
                self::CSRF_SESSION_KEY
            )
        ) {
            http_response_code(419);
            exit('Invalid or expired security token. Please refresh the page.');
        }

        $studentId = $this->readPositiveInt(
            $_POST['student_id'] ?? null
        );

        $officeId = $this->readPositiveInt(
            $_POST['clearance_office_id'] ?? null
        );

        $status = $_POST['status'] ?? '';

        $remarks = trim((string) ($_POST['remarks'] ?? ''));

        if (
            $studentId <= 0 ||
            $officeId <= 0 ||
            !in_array(
                $status,
                ['cleared', 'not_yet_cleared'],
                true
            )
        ) {
            $this->redirectWithMessage(
                'error',
                'Invalid clearance information. Please try again.'
            );
        }

        $remarksLength = function_exists('mb_strlen')
            ? mb_strlen($remarks, 'UTF-8')
            : strlen($remarks);

        if ($remarksLength > 255) {
            $this->redirectWithMessage(
                'error',
                'Remarks must not exceed 255 characters.'
            );
        }

        $activeTerm = $this->clearanceModel->getActiveTerm();

        $schoolYearId = (int) ($activeTerm['school_year_id'] ?? 0);
        $semesterId = (int) ($activeTerm['semester_id'] ?? 0);

        if ($schoolYearId <= 0 || $semesterId <= 0) {
            $this->redirectWithMessage(
                'error',
                'No active school year and semester are configured.'
            );
        }

        $student = $this->clearanceModel->findStudent($studentId);

        if (!$student) {
            $this->redirectWithMessage(
                'error',
                'Student record was not found.'
            );
        }

        $office = $this->clearanceModel->findActiveOffice($officeId);

        if (!$office) {
            $this->redirectWithMessage(
                'error',
                'The selected clearance office is unavailable.'
            );
        }

        $existingRecord = $this->clearanceModel->findClearance(
            $studentId,
            $officeId,
            $schoolYearId,
            $semesterId
        );

        $previousStatus = $existingRecord['status']
            ?? 'not_yet_cleared';

        try {
            $saved = $this->clearanceModel->saveClearance(
                $studentId,
                $officeId,
                $schoolYearId,
                $semesterId,
                $status,
                $remarks !== '' ? $remarks : null
            );

            if (!$saved) {
                $this->redirectWithMessage(
                    'error',
                    'Unable to save the clearance record.'
                );
            }

            $studentNumber = (string) (
                $student['student_number'] ?? 'N/A'
            );

            $studentName = trim(implode(' ', array_filter([
                $student['first_name'] ?? '',
                $student['middle_name'] ?? '',
                $student['last_name'] ?? '',
            ])));

            $termLabel = trim(
                ($activeTerm['school_year'] ?? '') .
                ' - ' .
                ($activeTerm['semester_name'] ?? '')
            );

            $description = sprintf(
                'Student %s (%s), Office: %s, Status: %s to %s, Term: %s. Remarks: %s',
                $studentNumber,
                $studentName,
                $office['office_name'],
                $previousStatus,
                $status,
                $termLabel,
                $remarks !== '' ? $remarks : 'None'
            );

            // Audit failures must not interrupt clearance updates.
            try {
                $auditLog = new \AuditLog();

                $auditLog->log(
                    (int) $_SESSION['user_id'],
                    (string) ($_SESSION['username'] ?? 'Registrar'),
                    'UPDATE',
                    'Clearance Management',
                    $description
                );
            } catch (\Throwable $auditError) {
                error_log(
                    'Clearance audit error: ' .
                    $auditError->getMessage()
                );
            }

            $this->redirectWithMessage(
                'success',
                'Clearance status successfully updated.'
            );

        } catch (\Throwable $e) {
            error_log(
                'Clearance update error: ' .
                $e->getMessage()
            );

            $this->redirectWithMessage(
                'error',
                'Unable to update clearance. Please try again.'
            );
        }
    }

    /**
     * Validate a positive integer input.
     */
    private function readPositiveInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : 0;
        }

        if (
            !is_string($value) ||
            !preg_match('/\A[1-9][0-9]*\z/', $value)
        ) {
            return 0;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false
            ? 0
            : (int) $validated;
    }

    /**
     * Redirect with a one-time session message.
     */
    private function redirectWithMessage(
        string $type,
        string $message
    ): never {
        if ($type === 'success') {
            $_SESSION['clearance_success'] = $message;
        } else {
            $_SESSION['clearance_error'] = $message;
        }

        header('Location: /AIS/clearance');
        exit;
    }
}