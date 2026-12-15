
<?php

class DepartmentController extends \BaseController
{
    private \Department $department;

    public function __construct()
    {
        $this->department = new \Department();
    }

    // Display all departments
    public function index(): void
    {
        $departments = $this->department->getAll();

        $this->view('departments/index', [
            'title' => 'Department Management - AIS',
            'departments' => $departments
        ]);
    }

    // Display Add Department form
    public function create(): void
    {
        $this->view('departments/create', [
            'title' => 'Add Department - AIS'
        ]);
    }

    // Save new department
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/departments');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'department_code' => strtoupper(trim($_POST['department_code'] ?? '')),
            'department_name' => trim($_POST['department_name'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        if (
            $data['department_code'] === '' ||
            $data['department_name'] === ''
        ) {
            die('Please complete all required fields.');
        }

        try {
            $this->department->create($data);

            $this->recordDepartmentAudit(
                'CREATE',
                'Created department: ' .
                $data['department_code'] . ' - ' .
                $data['department_name']
            );

            header('Location: /AIS/departments');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to save department. Please check the information and try again.');
        }
    }

    // Display Edit Department form
    public function edit(int $id): void
    {
        $department = $this->department->find($id);

        if (!$department) {
            http_response_code(404);
            echo "Department not found.";
            return;
        }

        $this->view('departments/edit', [
            'title' => 'Edit Department - AIS',
            'department' => $department
        ]);
    }

    // Update department
    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/departments');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'department_code' => strtoupper(trim($_POST['department_code'] ?? '')),
            'department_name' => trim($_POST['department_name'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        if (
            $data['department_code'] === '' ||
            $data['department_name'] === ''
        ) {
            die('Please complete all required fields.');
        }

        try {
            $existingDepartment = $this->department->find($id);

            if (!$existingDepartment) {
                http_response_code(404);
                echo "Department not found.";
                return;
            }

            $this->department->update($id, $data);

            $this->recordDepartmentAudit(
                'UPDATE',
                'Updated department: ' .
                $data['department_code'] . ' - ' .
                $data['department_name']
            );

            header('Location: /AIS/departments');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to update department. Please try again.');
        }
    }

    // Delete department
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/departments');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        try {
            $departmentData = $this->department->find($id);

            $this->department->delete($id);

            if ($departmentData) {
                $departmentCode = $departmentData['department_code'] ?? 'Unknown';
                $departmentName = $departmentData['department_name'] ?? 'Unknown';

                $this->recordDepartmentAudit(
                    'DELETE',
                    'Deleted department: ' .
                    $departmentCode . ' - ' .
                    $departmentName
                );
            }

            header('Location: /AIS/departments');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to delete department. It may have associated programs.');
        }
    }

    // Record department activities in audit logs
    private function recordDepartmentAudit(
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
                'Departments',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Department audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}
