
<?php

class StudentController extends \BaseController
{
    private \Student $student;
    private \Enrollment $enrollment;

    public function __construct()
    {
        $this->student = new \Student();
        $this->enrollment = new \Enrollment();
    }

    // Display all students
    public function index(): void
    {
        $students = $this->student->getAll();

        $this->view('students/index', [
            'title' => 'Student Management - AIS',
            'students' => $students
        ]);
    }

    // Display Add Student form
    public function create(): void
    {
        $programs = $this->student->getPrograms();

        $this->view('students/create', [
            'title' => 'Add Student - AIS',
            'programs' => $programs
        ]);
    }

    // Save new student
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/students');
            exit;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'student_number' => trim($_POST['student_number'] ?? ''),
            'first_name' => trim($_POST['first_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'birth_date' => $_POST['birth_date'] ?? '',
            'email' => trim($_POST['email'] ?? ''),
            'contact_number' => trim($_POST['contact_number'] ?? ''),
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'student_status' => $_POST['student_status'] ?? 'regular'
        ];

        if (
            $data['student_number'] === '' ||
            $data['first_name'] === '' ||
            $data['last_name'] === '' ||
            $data['program_id'] <= 0
        ) {
            die('Please complete all required fields.');
        }

        try {
            $this->student->create($data);

            // Record successful student creation.
            $this->recordStudentAudit(
                'CREATE',
                'Created student: ' .
                $data['student_number'] . ' - ' .
                $data['first_name'] . ' ' .
                $data['last_name']
            );

            header('Location: /AIS/students');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to save student. Please check the information and try again.');
        }
    }

    // View student details and enrollment history
    public function show(int $id): void
    {
        $student = $this->student->getStudentDetails($id);

        if (!$student) {
            http_response_code(404);
            echo "Student not found.";
            return;
        }

        // Get student's complete enrollment history
        $enrollmentHistory = $this->enrollment->getStudentHistory($id);

        $this->view('students/show', [
            'title' => 'Student Details - AIS',
            'student' => $student,
            'enrollmentHistory' => $enrollmentHistory
        ]);
    }

    // Display Edit Student form
    public function edit(int $id): void
    {
        $student = $this->student->find($id);

        if (!$student) {
            http_response_code(404);
            echo "Student not found.";
            return;
        }

        $programs = $this->student->getPrograms();

        $this->view('students/edit', [
            'title' => 'Edit Student - AIS',
            'student' => $student,
            'programs' => $programs
        ]);
    }

    // Process Student Update
    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/students');
            exit;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'student_number' => trim($_POST['student_number'] ?? ''),
            'first_name' => trim($_POST['first_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'birth_date' => $_POST['birth_date'] ?? '',
            'email' => trim($_POST['email'] ?? ''),
            'contact_number' => trim($_POST['contact_number'] ?? ''),
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'student_status' => $_POST['student_status'] ?? 'regular'
        ];

        if (
            $data['student_number'] === '' ||
            $data['first_name'] === '' ||
            $data['last_name'] === '' ||
            $data['program_id'] <= 0
        ) {
            die('Please complete all required fields.');
        }

        try {
            $this->student->update($id, $data);

            // Record successful student update.
            $this->recordStudentAudit(
                'UPDATE',
                'Updated student: ' .
                $data['student_number'] . ' - ' .
                $data['first_name'] . ' ' .
                $data['last_name']
            );

            header('Location: /AIS/students');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());

            die('Unable to update student. Please try again.');
        }
    }

    // Deactivate student without deleting historical records
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/students');
            exit;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        try {
            // Get student information before deactivation.
            $studentData = $this->student->find($id);

            if (!$studentData) {
                http_response_code(404);
                echo 'Student not found.';
                return;
            }

            // Deactivate instead of permanently deleting.
            $result = $this->student->deactivate($id);

            if (!$result) {
                throw new RuntimeException(
                    'Student deactivation failed.'
                );
            }

            // Record successful student deactivation.
            $this->recordStudentAudit(
                'DEACTIVATE',
                'Deactivated student: ' .
                $studentData['student_number'] . ' - ' .
                $studentData['first_name'] . ' ' .
                $studentData['last_name']
            );

            header('Location: /AIS/students');
            exit;

        } catch (Throwable $e) {
            error_log($e->getMessage());

            die('Unable to deactivate student. Please try again.');
        }
    }

    // Record student activities in audit_logs.
    private function recordStudentAudit(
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
                'Students',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Student audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}
