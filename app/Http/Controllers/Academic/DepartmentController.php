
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
        $this->department->update($id, $data);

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

    try {
        $this->department->delete($id);

        header('Location: /AIS/departments');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());

        die('Unable to delete department. It may have associated programs.');
    }
}

}
