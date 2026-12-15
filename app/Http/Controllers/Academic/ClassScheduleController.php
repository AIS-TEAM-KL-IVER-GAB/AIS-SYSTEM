<?php

class ClassScheduleController extends \BaseController
{
    private \ClassSchedule $schedule;

    public function __construct()
    {
        $this->schedule = new \ClassSchedule();
    }

    // Display schedules based on user role
    public function index(): void
    {
        \AuthMiddleware::handle();

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        // Super Administrator and Academic Administrator
        // can view all schedules.
        if (in_array($roleId, [1, 3], true)) {
            $schedules = $this->schedule->getAll();
        }

        // Faculty can only view assigned schedules.
        elseif ($roleId === 4) {
            if ($userId <= 0) {
                http_response_code(403);
                echo "Access denied. Invalid Faculty account.";
                return;
            }

            $schedules = $this->schedule->getByFacultyUserId($userId);
        }

        else {
            http_response_code(403);
            echo "Access denied.";
            return;
        }

        $this->view('class_schedules/index', [
            'schedules' => $schedules
        ]);
    }

    // Display create form
    public function create(): void
    {
        \AuthMiddleware::handle();
        $this->requireScheduleManagementAccess();

        $this->view('class_schedules/create', [
            'sections' => $this->schedule->getSections(),
            'subjects' => $this->schedule->getSubjects(),
            'faculty' => $this->schedule->getFaculty(),
            'errors' => [],
            'old' => []
        ]);
    }

    // Save new schedule
    public function store(): void
    {
        \AuthMiddleware::handle();
        $this->requireScheduleManagementAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $data = $this->getFormData();
        $errors = $this->validateErrors($data);

        if (empty($errors) && $this->schedule->hasConflict(
            $data['section_id'],
            $data['faculty_id'],
            $data['room'],
            $data['days'],
            $data['start_time'],
            $data['end_time']
        )) {
            $errors['conflict'] = "Schedule conflict detected. Please check section, faculty, room, selected days, and time.";
        }

        if (!empty($errors)) {
            http_response_code(422);
            $this->view('class_schedules/create', [
                'sections' => $this->schedule->getSections(),
                'subjects' => $this->schedule->getSubjects(),
                'faculty' => $this->schedule->getFaculty(),
                'errors' => $errors,
                'old' => $data
            ]);
            return;
        }

        $this->schedule->create($data);

        $this->recordScheduleAudit(
            'CREATE',
            $this->buildScheduleDescription(
                'Created class schedule',
                $data
            )
        );

        header('Location: /AIS/class-schedules');
        exit;
    }

    // Display edit form
    public function edit(): void
    {
        \AuthMiddleware::handle();
        $this->requireScheduleManagementAccess();

        $id = (int) ($_GET['id'] ?? 0);

        $schedule = $this->schedule->find($id);

        if (!$schedule) {
            http_response_code(404);
            echo "Schedule not found.";
            return;
        }

        $this->view('class_schedules/edit', [
            'schedule' => $schedule,
            'sections' => $this->schedule->getSections(),
            'subjects' => $this->schedule->getSubjects(),
            'faculty' => $this->schedule->getFaculty(),
            'errors' => []
        ]);
    }

    // Update schedule
    public function update(): void
    {
        \AuthMiddleware::handle();
        $this->requireScheduleManagementAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        $existing = $this->schedule->find($id);

        if (!$existing) {
            http_response_code(404);
            echo "Schedule not found.";
            return;
        }

        $data = $this->getFormData();
        $errors = $this->validateErrors($data);

        if (empty($errors) && $this->schedule->hasConflict(
            $data['section_id'],
            $data['faculty_id'],
            $data['room'],
            $data['days'],
            $data['start_time'],
            $data['end_time'],
            $id
        )) {
            $errors['conflict'] = "Schedule conflict detected. Please check section, faculty, room, selected days, and time.";
        }

        if (!empty($errors)) {
            http_response_code(422);
            $formState = array_merge($existing, $data, ['schedule_id' => $id]);
            $this->view('class_schedules/edit', [
                'schedule' => $formState,
                'sections' => $this->schedule->getSections(),
                'subjects' => $this->schedule->getSubjects(),
                'faculty' => $this->schedule->getFaculty(),
                'errors' => $errors
            ]);
            return;
        }

        $this->schedule->update($id, $data);

        $this->recordScheduleAudit(
            'UPDATE',
            $this->buildScheduleDescription(
                'Updated class schedule #' . $id,
                $data
            )
        );

        header('Location: /AIS/class-schedules');
        exit;
    }

    // Delete schedule
    public function delete(): void
    {
        \AuthMiddleware::handle();
        $this->requireScheduleManagementAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        // CSRF protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo "Invalid CSRF token.";
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $existing = $this->schedule->find($id);

            $this->schedule->delete($id);

            if ($existing) {
                $this->recordScheduleAudit(
                    'DELETE',
                    $this->buildScheduleDescription(
                        'Deleted class schedule #' . $id,
                        $existing
                    )
                );
            }
        }

        header('Location: /AIS/class-schedules');
        exit;
    }

    // Only Super Administrator and Academic Administrator
    // can create, edit, update, and delete schedules.
    private function requireScheduleManagementAccess(): void
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        if (!in_array($roleId, [1, 3], true)) {
            http_response_code(403);
            echo "Access denied. You are not allowed to manage class schedules.";
            exit;
        }
    }

    // Get submitted form data
    private function getFormData(): array
    {
        $allowedDays = [
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ];

        $submittedDays = $_POST['days'] ?? [];

        if (!is_array($submittedDays)) {
            $submittedDays = [];
        }

        $days = array_values(array_unique(array_filter(
            $submittedDays,
            function ($day) use ($allowedDays) {
                return is_string($day)
                    && in_array($day, $allowedDays, true);
            }
        )));

        return [
            'section_id' => (int) ($_POST['section_id'] ?? 0),
            'subject_id' => (int) ($_POST['subject_id'] ?? 0),
            'faculty_id' => (int) ($_POST['faculty_id'] ?? 0),
            'room' => trim((string) ($_POST['room'] ?? '')),
            'days' => $days,
            'start_time' => trim((string) ($_POST['start_time'] ?? '')),
            'end_time' => trim((string) ($_POST['end_time'] ?? ''))
        ];
    }

    // Validate schedule information and return field-keyed messages
    private function validateErrors(array $data): array
    {
        $allowedDays = [
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ];

        $errors = [];

        if ($data['section_id'] <= 0) {
            $errors['section_id'] = 'Please select a section.';
        }

        if ($data['subject_id'] <= 0) {
            $errors['subject_id'] = 'Please select a subject.';
        }

        if ($data['faculty_id'] <= 0) {
            $errors['faculty_id'] = 'Please select a faculty member.';
        }

        if (empty($data['days']) || count(array_diff($data['days'], $allowedDays)) > 0) {
            $errors['days'] = 'Please select at least one valid day of the week.';
        }

        if ($data['start_time'] === '') {
            $errors['start_time'] = 'Please enter a start time.';
        }

        if ($data['end_time'] === '') {
            $errors['end_time'] = 'Please enter an end time.';
        }

        if ($data['start_time'] !== '' && $data['end_time'] !== '' && $data['start_time'] >= $data['end_time']) {
            $errors['end_time'] = 'End time must be later than start time.';
        }

        return $errors;
    }

    // Build a readable schedule activity description
    private function buildScheduleDescription(
        string $label,
        array $data
    ): string {
        $days = $data['days'] ?? [];

        if (!is_array($days)) {
            $days = [];
        }

        return $label .
            ' | Section ID: ' . ($data['section_id'] ?? 'N/A') .
            ' | Subject ID: ' . ($data['subject_id'] ?? 'N/A') .
            ' | Faculty ID: ' . ($data['faculty_id'] ?? 'N/A') .
            ' | Room: ' . ($data['room'] ?? 'N/A') .
            ' | Days: ' . implode(', ', $days) .
            ' | Time: ' .
            ($data['start_time'] ?? 'N/A') .
            ' - ' .
            ($data['end_time'] ?? 'N/A');
    }

    // Record class schedule activities in audit logs
    private function recordScheduleAudit(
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
                'Class Schedules',
                $description
            );

        } catch (\Throwable $auditError) {
            error_log(
                'Class schedule audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}