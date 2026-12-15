<?php

class AcademicCalendarController extends \BaseController
{
    private \AcademicCalendar $calendar;

    private const EVENT_TYPES = [
        'Enrollment',
        'Classes',
        'Examination',
        'Holiday',
        'School Activity',
        'Deadline',
        'Other',
    ];

    private const EVENT_STATUSES = [
        'active',
        'inactive',
    ];

    public function __construct()
    {
        $this->calendar = new \AcademicCalendar();
    }

    /**
     * Display all academic calendar events.
     */
    public function index(): void
    {
        \AuthMiddleware::handle();

        try {
            $events = $this->calendar->getAll();

            $this->view('academic_calendar/index', [
                'title' => 'Academic Calendar',
                'events' => $events,
                'flashSuccess' => $_SESSION['academic_calendar_success'] ?? null,
                'flashError' => $_SESSION['academic_calendar_error'] ?? null,
            ]);

            unset(
                $_SESSION['academic_calendar_success'],
                $_SESSION['academic_calendar_error']
            );
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar list error: ' . $e->getMessage()
            );

            http_response_code(500);

            $this->view('academic_calendar/index', [
                'title' => 'Academic Calendar',
                'events' => [],
                'flashError' => 'Unable to load academic calendar events.',
            ]);
        }
    }

    /**
     * Show create form.
     */
    public function create(): void
    {
        \AuthMiddleware::handle();

        try {
            $schoolYears = $this->calendar->getSchoolYears();

            $this->view('academic_calendar/create', [
                'title' => 'Add Academic Event',
                'schoolYears' => $schoolYears,
                'errors' => [],
                'old' => [],
            ]);
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar create form error: ' .
                $e->getMessage()
            );

            http_response_code(500);

            $this->view('academic_calendar/create', [
                'title' => 'Add Academic Event',
                'schoolYears' => [],
                'errors' => [
                    '_general' => 'Unable to load school year options.',
                ],
                'old' => [],
            ]);
        }
    }

    /**
     * Save a new academic event.
     */
    public function store(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrfRequest()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = $this->getFormData();

        try {
            $schoolYears = $this->calendar->getSchoolYears();
            $errors = $this->validate($data, $schoolYears);

            if (!empty($errors)) {
                http_response_code(422);

                $this->view('academic_calendar/create', [
                    'title' => 'Add Academic Event',
                    'schoolYears' => $schoolYears,
                    'errors' => $errors,
                    'old' => $data,
                ]);

                return;
            }

            $created = $this->calendar->create($data);

            if (!$created) {
                throw new \RuntimeException(
                    'Academic event creation returned false.'
                );
            }

            $this->recordCalendarAudit(
                'CREATE',
                'Created academic event: ' . $data['event_title']
            );

            $_SESSION['academic_calendar_success'] =
                'Academic event created successfully.';

            header('Location: /AIS/academic-calendar');
            exit;
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar create error: ' . $e->getMessage()
            );

            http_response_code(500);

            $this->view('academic_calendar/create', [
                'title' => 'Add Academic Event',
                'schoolYears' => $this->getSchoolYearsSafely(),
                'errors' => [
                    '_general' => 'Unable to save the academic event. Please try again.',
                ],
                'old' => $data,
            ]);
        }
    }

    /**
     * Show edit form.
     */
    public function edit(): void
    {
        \AuthMiddleware::handle();

        $id = $this->getRequestedId();

        if ($id <= 0) {
            http_response_code(400);
            echo 'Invalid academic event ID.';
            return;
        }

        try {
            $event = $this->calendar->find($id);

            if (!$event) {
                http_response_code(404);
                echo 'Academic event not found.';
                return;
            }

            $schoolYears = $this->calendar->getSchoolYears();

            $this->view('academic_calendar/edit', [
                'title' => 'Edit Academic Event',
                'event' => $event,
                'schoolYears' => $schoolYears,
                'errors' => [],
            ]);
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar edit form error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'Unable to load the academic event.';
        }
    }

    /**
     * Update an existing academic event.
     */
    public function update(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrfRequest()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = $this->getRequestedId();

        if ($id <= 0) {
            http_response_code(400);
            echo 'Invalid academic event ID.';
            return;
        }

        $existingEvent = null;
        $data = $this->getFormData();

        try {
            $existingEvent = $this->calendar->find($id);

            if (!$existingEvent) {
                http_response_code(404);
                echo 'Academic event not found.';
                return;
            }

            $schoolYears = $this->calendar->getSchoolYears();
            $errors = $this->validate($data, $schoolYears);

            if (!empty($errors)) {
                http_response_code(422);

                $eventForView = array_merge(
                    $existingEvent,
                    $data
                );

                $this->view('academic_calendar/edit', [
                    'title' => 'Edit Academic Event',
                    'event' => $eventForView,
                    'schoolYears' => $schoolYears,
                    'errors' => $errors,
                ]);

                return;
            }

            $updated = $this->calendar->update($id, $data);

            if (!$updated) {
                throw new \RuntimeException(
                    'Academic event update returned false.'
                );
            }

            $this->recordCalendarAudit(
                'UPDATE',
                'Updated academic event: ' . $data['event_title']
            );

            $_SESSION['academic_calendar_success'] =
                'Academic event updated successfully.';

            header('Location: /AIS/academic-calendar');
            exit;
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar update error: ' . $e->getMessage()
            );

            http_response_code(500);

            if ($existingEvent !== null) {
                $eventForView = array_merge(
                    $existingEvent,
                    $data
                );

                $this->view('academic_calendar/edit', [
                    'title' => 'Edit Academic Event',
                    'event' => $eventForView,
                    'schoolYears' => $this->getSchoolYearsSafely(),
                    'errors' => [
                        '_general' => 'Unable to update the academic event. Please try again.',
                    ],
                ]);

                return;
            }

            echo 'Unable to update the academic event.';
        }
    }

    /**
     * Delete an academic event.
     */
    public function delete(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrfRequest()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = $this->getRequestedId();

        if ($id <= 0) {
            http_response_code(400);
            echo 'Invalid academic event ID.';
            return;
        }

        try {
            $event = $this->calendar->find($id);

            if (!$event) {
                http_response_code(404);
                echo 'Academic event not found.';
                return;
            }

            $deleted = $this->calendar->delete($id);

            if (!$deleted) {
                throw new \RuntimeException(
                    'Academic event deletion returned false.'
                );
            }

            $eventTitle = $event['event_title'] ?? 'Unknown event';

            $this->recordCalendarAudit(
                'DELETE',
                'Deleted academic event: ' . $eventTitle
            );

            $_SESSION['academic_calendar_success'] =
                'Academic event deleted successfully.';

            header('Location: /AIS/academic-calendar');
            exit;
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar delete error: ' . $e->getMessage()
            );

            $_SESSION['academic_calendar_error'] =
                'Unable to delete the academic event. Please try again.';

            header('Location: /AIS/academic-calendar');
            exit;
        }
    }

    /**
     * Validate CSRF token safely.
     */
    private function validateCsrfRequest(): bool
    {
        $token = $_POST['csrf_token'] ?? null;

        if (!is_string($token)) {
            return false;
        }

        return \Csrf::validate($token);
    }

    /**
     * Safely retrieve the requested event ID.
     */
    private function getRequestedId(): int
    {
        $rawId = $_GET['id'] ?? null;

        if (!is_scalar($rawId)) {
            return 0;
        }

        $id = filter_var(
            (string) $rawId,
            FILTER_VALIDATE_INT
        );

        return ($id !== false && $id > 0) ? $id : 0;
    }

    /**
     * Retrieve form data without accepting unexpected arrays.
     */
    private function getFormData(): array
    {
        $getString = static function (string $key): string {
            $value = $_POST[$key] ?? '';

            if (!is_string($value) && !is_numeric($value)) {
                return '';
            }

            return trim((string) $value);
        };

        $rawSchoolYearId = $getString('school_year_id');

        $schoolYearId = (
            $rawSchoolYearId !== '' &&
            ctype_digit($rawSchoolYearId)
        )
            ? (int) $rawSchoolYearId
            : 0;

        return [
            'school_year_id' => $schoolYearId,
            'event_title' => $getString('event_title'),
            'description' => $getString('description'),
            'event_type' => $getString('event_type'),
            'start_date' => $getString('start_date'),
            'end_date' => $getString('end_date'),
            'status' => strtolower($getString('status')),
        ];
    }

    /**
     * Validate submitted academic event data.
     */
    private function validate(
        array $data,
        array $schoolYears
    ): array {
        $errors = [];

        $validSchoolYearIds = array_map(
            static fn($year) => (int) ($year['school_year_id'] ?? 0),
            $schoolYears
        );

        if (
            $data['school_year_id'] <= 0 ||
            !in_array(
                $data['school_year_id'],
                $validSchoolYearIds,
                true
            )
        ) {
            $errors['school_year_id'] =
                'Please select a valid existing school year.';
        }

        if ($data['event_title'] === '') {
            $errors['event_title'] = 'Event title is required.';
        } elseif (mb_strlen($data['event_title'], 'UTF-8') > 150) {
            $errors['event_title'] =
                'Event title must not exceed 150 characters.';
        }

        if ($data['event_type'] === '') {
            $errors['event_type'] = 'Event type is required.';
        } elseif (
            !in_array(
                $data['event_type'],
                self::EVENT_TYPES,
                true
            )
        ) {
            $errors['event_type'] = 'Please select a valid event type.';
        }

        if ($data['description'] !== '') {
            if (mb_strlen($data['description'], 'UTF-8') > 1000) {
                $errors['description'] =
                    'Description must not exceed 1000 characters.';
            }
        }

        if ($data['start_date'] === '') {
            $errors['start_date'] = 'Start date is required.';
        } elseif (!$this->isValidDate($data['start_date'])) {
            $errors['start_date'] =
                'Please enter a valid start date.';
        }

        if ($data['end_date'] === '') {
            $errors['end_date'] = 'End date is required.';
        } elseif (!$this->isValidDate($data['end_date'])) {
            $errors['end_date'] =
                'Please enter a valid end date.';
        }

        if (
            $this->isValidDate($data['start_date']) &&
            $this->isValidDate($data['end_date']) &&
            $data['start_date'] > $data['end_date']
        ) {
            $errors['end_date'] =
                'End date must not be earlier than start date.';
        }

        if (
            !in_array(
                $data['status'],
                self::EVENT_STATUSES,
                true
            )
        ) {
            $errors['status'] = 'Please select a valid event status.';
        }

        return $errors;
    }

    /**
     * Verify strict YYYY-MM-DD date format and actual calendar date.
     */
    private function isValidDate(string $date): bool
    {
        if (
            !preg_match(
                '/\A\d{4}-\d{2}-\d{2}\z/',
                $date
            )
        ) {
            return false;
        }

        $parsedDate = \DateTime::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (!$parsedDate) {
            return false;
        }

        $dateErrors = \DateTime::getLastErrors();

        if (
            $dateErrors !== false &&
            (
                $dateErrors['warning_count'] > 0 ||
                $dateErrors['error_count'] > 0
            )
        ) {
            return false;
        }

        return $parsedDate->format('Y-m-d') === $date;
    }

    /**
     * Safely retrieve school years for form recovery.
     */
    private function getSchoolYearsSafely(): array
    {
        try {
            return $this->calendar->getSchoolYears();
        } catch (\Throwable $e) {
            error_log(
                'Academic calendar school year retrieval error: ' .
                $e->getMessage()
            );

            return [];
        }
    }

    /**
     * Record academic calendar audit activity.
     */
    private function recordCalendarAudit(
        string $action,
        string $description
    ): void {
        try {
            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new \AuditLog();

            $logged = $auditLog->log(
                $userId,
                (string) $username,
                $action,
                'Academic Calendar',
                $description
            );

            if (!$logged) {
                error_log(
                    'Academic calendar audit log returned false: ' .
                    $action
                );
            }
        } catch (\Throwable $auditError) {
            error_log(
                'Academic calendar audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}