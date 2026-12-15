
<?php

class CurriculumController extends \BaseController
{
    private \Curriculum $curriculum;

    public function __construct()
    {
        $this->curriculum = new \Curriculum();
    }

    // Display all curriculum records
    public function index(): void
    {
        $curriculums = $this->curriculum->getAll();

        $this->view('curriculum/index', [
            'title' => 'Curriculum Management - AIS',
            'curriculums' => $curriculums
        ]);
    }

    // Display create form
    public function create(): void
    {
        $programs = $this->curriculum->getPrograms();
        $subjects = $this->curriculum->getSubjects();

        $this->view('curriculum/create', [
            'title' => 'Add Curriculum - AIS',
            'programs' => $programs,
            'subjects' => $subjects
        ]);
    }

    // Save new curriculum record
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/curriculum');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = $this->getFormData();

        if (!$this->validate($data)) {
            die('Please complete all required fields with valid information.');
        }

        if (
            $this->curriculum->exists(
                $data['program_id'],
                $data['subject_id'],
                $data['year_level'],
                $data['semester_name']
            )
        ) {
            die('This subject is already assigned to the selected program, year level, and semester.');
        }

        try {
            $this->curriculum->create($data);

            $this->recordCurriculumAudit(
                'CREATE',
                $this->buildCurriculumDescription(
                    'Created curriculum record',
                    $data
                )
            );

            header('Location: /AIS/curriculum');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Unable to save curriculum record. Please check the information.');
        }
    }

    // Display edit form
    public function edit(int $id): void
    {
        $curriculum = $this->curriculum->find($id);

        if (!$curriculum) {
            http_response_code(404);
            echo 'Curriculum record not found.';
            return;
        }

        $programs = $this->curriculum->getPrograms();
        $subjects = $this->curriculum->getSubjects();

        $this->view('curriculum/edit', [
            'title' => 'Edit Curriculum - AIS',
            'curriculum' => $curriculum,
            'programs' => $programs,
            'subjects' => $subjects
        ]);
    }

    // Update curriculum record
    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/curriculum');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $curriculum = $this->curriculum->find($id);

        if (!$curriculum) {
            http_response_code(404);
            echo 'Curriculum record not found.';
            return;
        }

        $data = $this->getFormData();

        if (!$this->validate($data)) {
            die('Please complete all required fields with valid information.');
        }

        if (
            $this->curriculum->exists(
                $data['program_id'],
                $data['subject_id'],
                $data['year_level'],
                $data['semester_name'],
                $id
            )
        ) {
            die('This subject is already assigned to the selected program, year level, and semester.');
        }

        try {
            $this->curriculum->update($id, $data);

            $this->recordCurriculumAudit(
                'UPDATE',
                $this->buildCurriculumDescription(
                    'Updated curriculum record #' . $id,
                    $data
                )
            );

            header('Location: /AIS/curriculum');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Unable to update curriculum record. Please try again.');
        }
    }

    // Delete curriculum record
    public function delete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/curriculum');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        try {
            $curriculum = $this->curriculum->find($id);

            $this->curriculum->delete($id);

            if ($curriculum) {
                $this->recordCurriculumAudit(
                    'DELETE',
                    $this->buildCurriculumDescription(
                        'Deleted curriculum record #' . $id,
                        $curriculum
                    )
                );
            }

            header('Location: /AIS/curriculum');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Unable to delete curriculum record. It may be in use.');
        }
    }

    // Build curriculum audit description
    private function buildCurriculumDescription(
        string $action,
        array $data
    ): string {
        return $action .
            ' | Program ID: ' . ($data['program_id'] ?? 'Unknown') .
            ' | Subject ID: ' . ($data['subject_id'] ?? 'Unknown') .
            ' | Year Level: ' . ($data['year_level'] ?? 'Unknown') .
            ' | Semester: ' . ($data['semester_name'] ?? 'Unknown');
    }

    // Record curriculum activity in audit logs
    private function recordCurriculumAudit(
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
                'Curriculum',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Curriculum audit error: ' .
                $auditError->getMessage()
            );
        }
    }

    // Read submitted form data
    private function getFormData(): array
    {
        return [
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'subject_id' => (int) ($_POST['subject_id'] ?? 0),
            'year_level' => (int) ($_POST['year_level'] ?? 0),
            'semester_name' => trim($_POST['semester_name'] ?? '')
        ];
    }

    // Validate submitted form data
    private function validate(array $data): bool
    {
        $validSemesters = [
            '1st Semester',
            '2nd Semester',
            'Summer'
        ];

        return
            $data['program_id'] > 0 &&
            $data['subject_id'] > 0 &&
            $data['year_level'] >= 1 &&
            $data['year_level'] <= 5 &&
            in_array($data['semester_name'], $validSemesters, true);
    }
}
