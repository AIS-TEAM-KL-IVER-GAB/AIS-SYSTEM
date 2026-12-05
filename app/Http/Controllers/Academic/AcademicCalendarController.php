
<?php

class AcademicCalendarController extends \BaseController
{
    private \AcademicCalendar $calendar;

    public function __construct()
    {
        $this->calendar = new \AcademicCalendar();
    }

    // Display all academic events
    public function index(): void
    {
        \AuthMiddleware::handle();

        $events = $this->calendar->getAll();

        $this->view('academic_calendar/index', [
            'title' => 'Academic Calendar',
            'events' => $events
        ]);
    }

    // Show create form
    public function create(): void
    {
        \AuthMiddleware::handle();

        $schoolYears = $this->calendar->getSchoolYears();

        $this->view('academic_calendar/create', [
            'title' => 'Add Academic Event',
            'schoolYears' => $schoolYears
        ]);
    }

    // Save new event
    public function store(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            echo htmlspecialchars($error);
            return;
        }

        $this->calendar->create($data);

        $this->recordCalendarAudit(
            'CREATE',
            'Created academic event: ' . $data['event_title']
        );

        header('Location: /AIS/academic-calendar');
        exit;
    }

    // Show edit form
    public function edit(): void
    {
        \AuthMiddleware::handle();

        $id = (int) ($_GET['id'] ?? 0);

        $event = $this->calendar->find($id);

        if (!$event) {
            http_response_code(404);
            echo "Academic event not found.";
            return;
        }

        $schoolYears = $this->calendar->getSchoolYears();

        $this->view('academic_calendar/edit', [
            'title' => 'Edit Academic Event',
            'event' => $event,
            'schoolYears' => $schoolYears
        ]);
    }

    // Update event
    public function update(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        $existingEvent = $this->calendar->find($id);

        if (!$existingEvent) {
            http_response_code(404);
            echo "Academic event not found.";
            return;
        }

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            echo htmlspecialchars($error);
            return;
        }

        $this->calendar->update($id, $data);

        $this->recordCalendarAudit(
            'UPDATE',
            'Updated academic event: ' . $data['event_title']
        );

        header('Location: /AIS/academic-calendar');
        exit;
    }

    // Delete event
    public function delete(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $event = $this->calendar->find($id);

            $this->calendar->delete($id);

            if ($event) {
                $eventTitle = $event['event_title'] ?? 'Unknown event';

                $this->recordCalendarAudit(
                    'DELETE',
                    'Deleted academic event: ' . $eventTitle
                );
            }
        }

        header('Location: /AIS/academic-calendar');
        exit;
    }

    // Record academic calendar audit activity
    private function recordCalendarAudit(
        string $action,
        string $description
    ): void {
        try {
            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'Academic Calendar',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Academic calendar audit error: ' .
                $auditError->getMessage()
            );
        }
    }

    // Get submitted form data
    private function getFormData(): array
    {
        return [
            'school_year_id' => (int) ($_POST['school_year_id'] ?? 0),
            'event_title' => trim($_POST['event_title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'event_type' => trim($_POST['event_type'] ?? ''),
            'start_date' => $_POST['start_date'] ?? '',
            'end_date' => $_POST['end_date'] ?? '',
            'status' => $_POST['status'] ?? 'active'
        ];
    }

    // Validate submitted data
    private function validate(array $data): ?string
    {
        if ($data['school_year_id'] <= 0) {
            return "Please select a school year.";
        }

        if ($data['event_title'] === '') {
            return "Event title is required.";
        }

        if ($data['event_type'] === '') {
            return "Event type is required.";
        }

        if (
            $data['start_date'] === '' ||
            $data['end_date'] === ''
        ) {
            return "Start date and end date are required.";
        }

        if ($data['start_date'] > $data['end_date']) {
            return "End date must not be earlier than start date.";
        }

        if (!in_array($data['status'], ['active', 'inactive'], true)) {
            return "Invalid event status.";
        }

        return null;
    }
}
