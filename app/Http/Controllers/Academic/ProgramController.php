
<?php

class ProgramController extends \BaseController
{
    private \Program $program;

    public function __construct()
    {
        $this->program = new \Program();
    }

    // Display all programs
    public function index(): void
    {
        $programs = $this->program->getAll();

        $this->view('programs/index', [
            'title' => 'Program Management - AIS',
            'programs' => $programs
        ]);
    }

    // Display Add Program Page
    public function create(): void
    {
        $departments = $this->program->getDepartments();

        $this->view('programs/create', [
            'title' => 'Add New Program - AIS',
            'departments' => $departments
        ]);
    }

    // Store New Program
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/programs');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'department_id' => (int) ($_POST['department_id'] ?? 0),
            'program_code' => strtoupper(trim($_POST['program_code'] ?? '')),
            'program_name' => trim($_POST['program_name'] ?? ''),
            'degree_type' => trim($_POST['degree_type'] ?? ''),
            'program_status' => $_POST['program_status'] ?? 'active'
        ];

        if (
            $data['department_id'] <= 0 ||
            $data['program_code'] === '' ||
            $data['program_name'] === ''
        ) {
            die('Please complete all required fields.');
        }

        if (!in_array($data['program_status'], ['active', 'inactive'], true)) {
            die('Invalid program status.');
        }

        try {
            $this->program->create($data);

            $this->recordProgramAudit(
                'CREATE',
                $this->buildProgramDescription(
                    'Created program',
                    $data
                )
            );

            header('Location: /AIS/programs');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Unable to save program. Please check the information.');
        }
    }

    // Display Edit Program Page
    public function edit(int $id): void
    {
        $program = $this->program->find($id);

        if (!$program) {
            http_response_code(404);
            die('Program not found.');
        }

        $departments = $this->program->getDepartments();

        $this->view('programs/edit', [
            'title' => 'Edit Program - AIS',
            'program' => $program,
            'departments' => $departments
        ]);
    }

    // Update Existing Program
    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/programs');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'department_id' => (int) ($_POST['department_id'] ?? 0),
            'program_code' => strtoupper(trim($_POST['program_code'] ?? '')),
            'program_name' => trim($_POST['program_name'] ?? ''),
            'degree_type' => trim($_POST['degree_type'] ?? ''),
            'program_status' => $_POST['program_status'] ?? 'active'
        ];

        if (
            $data['department_id'] <= 0 ||
            $data['program_code'] === '' ||
            $data['program_name'] === ''
        ) {
            die('Please complete all required fields.');
        }

        if (!in_array($data['program_status'], ['active', 'inactive'], true)) {
            die('Invalid program status.');
        }

        try {
            $this->program->update($id, $data);

            $this->recordProgramAudit(
                'UPDATE',
                $this->buildProgramDescription(
                    'Updated program #' . $id,
                    $data
                )
            );

            header('Location: /AIS/programs');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Unable to update program.');
        }
    }

    // Delete Existing Program
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/programs');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        try {
            $program = $this->program->find($id);

            $this->program->delete($id);

            if ($program) {
                $this->recordProgramAudit(
                    'DELETE',
                    $this->buildProgramDescription(
                        'Deleted program #' . $id,
                        $program
                    )
                );
            }

            header('Location: /AIS/programs');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to delete program. It may have associated student records.');
        }
    }

    // Build program audit description
    private function buildProgramDescription(
        string $action,
        array $data
    ): string {
        return $action .
            ' | Program Code: ' . ($data['program_code'] ?? 'Unknown') .
            ' | Program Name: ' . ($data['program_name'] ?? 'Unknown') .
            ' | Department ID: ' . ($data['department_id'] ?? 'Unknown') .
            ' | Degree Type: ' . ($data['degree_type'] ?? 'Unknown') .
            ' | Status: ' . ($data['program_status'] ?? 'Unknown');
    }

    // Record program activity in audit logs
    private function recordProgramAudit(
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
                'Programs',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Program audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}
