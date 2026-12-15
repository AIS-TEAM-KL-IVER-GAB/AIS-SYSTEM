
<?php

class SectionController extends \BaseController
{
    private \Section $section;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->section = new \Section();
    }

    public function index(): void
    {
        $sections = $this->section->getAll();

        $this->view('sections/index', [
            'sections' => $sections
        ]);
    }

    public function create(): void
    {
        $programModel = new \Program();
        $schoolYearModel = new \SchoolYear();
        $semesterModel = new \Semester();

        $programs = $programModel->getAll();
        $schoolYears = $schoolYearModel->getAll();
        $semesters = $semesterModel->getAll();

        $this->view('sections/create', [
            'programs' => $programs,
            'schoolYears' => $schoolYears,
            'semesters' => $semesters
        ]);
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/sections');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'school_year_id' => (int) ($_POST['school_year_id'] ?? 0),
            'semester_id' => (int) ($_POST['semester_id'] ?? 0),
            'section_code' => trim($_POST['section_code'] ?? ''),
            'year_level' => (int) ($_POST['year_level'] ?? 0),
            'capacity' => (int) ($_POST['capacity'] ?? 0)
        ];

        if ($this->section->create($data)) {
            $this->recordSectionAudit(
                'CREATE',
                $this->buildSectionDescription('Created section', $data)
            );

            header('Location: /AIS/sections');
            exit;
        }

        echo "Failed to create section.";
    }

    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        $section = $this->section->find($id);

        if (!$section) {
            http_response_code(404);
            echo "Section not found.";
            return;
        }

        $programModel = new \Program();
        $schoolYearModel = new \SchoolYear();
        $semesterModel = new \Semester();

        $programs = $programModel->getAll();
        $schoolYears = $schoolYearModel->getAll();
        $semesters = $semesterModel->getAll();

        $this->view('sections/edit', [
            'section' => $section,
            'programs' => $programs,
            'schoolYears' => $schoolYears,
            'semesters' => $semesters
        ]);
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/sections');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = (int) ($_POST['section_id'] ?? 0);

        $data = [
            'program_id' => (int) ($_POST['program_id'] ?? 0),
            'school_year_id' => (int) ($_POST['school_year_id'] ?? 0),
            'semester_id' => (int) ($_POST['semester_id'] ?? 0),
            'section_code' => trim($_POST['section_code'] ?? ''),
            'year_level' => (int) ($_POST['year_level'] ?? 0),
            'capacity' => (int) ($_POST['capacity'] ?? 0)
        ];

        if ($this->section->update($id, $data)) {
            $this->recordSectionAudit(
                'UPDATE',
                $this->buildSectionDescription(
                    "Updated section #{$id}",
                    $data
                )
            );

            header('Location: /AIS/sections');
            exit;
        }

        echo "Failed to update section.";
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/sections');
            exit;
        }

        // CSRF Protection
        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = (int) ($_POST['section_id'] ?? 0);
        $section = $this->section->find($id);

        if ($this->section->delete($id)) {
            if ($section) {
                $this->recordSectionAudit(
                    'DELETE',
                    $this->buildSectionDescription(
                        "Deleted section #{$id}",
                        $section
                    )
                );
            }

            header('Location: /AIS/sections');
            exit;
        }

        echo "Failed to delete section.";
    }

    private function buildSectionDescription(
        string $message,
        array $data
    ): string {
        return $message
            . ' | Section Code: ' . ($data['section_code'] ?? 'N/A')
            . ' | Program ID: ' . ($data['program_id'] ?? 'N/A')
            . ' | School Year ID: ' . ($data['school_year_id'] ?? 'N/A')
            . ' | Semester ID: ' . ($data['semester_id'] ?? 'N/A')
            . ' | Year Level: ' . ($data['year_level'] ?? 'N/A')
            . ' | Capacity: ' . ($data['capacity'] ?? 'N/A');
    }

    private function recordSectionAudit(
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
                'Sections',
                $description
            );
        } catch (\Throwable $auditError) {
            error_log(
                'Section audit error: ' . $auditError->getMessage()
            );
        }
    }
}
