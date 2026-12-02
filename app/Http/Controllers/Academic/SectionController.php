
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

    $data = [
        'program_id' => (int) $_POST['program_id'],
        'school_year_id' => (int) $_POST['school_year_id'],
        'semester_id' => (int) $_POST['semester_id'],
        'section_code' => trim($_POST['section_code']),
        'year_level' => (int) $_POST['year_level'],
        'capacity' => (int) $_POST['capacity']
    ];

    if ($this->section->create($data)) {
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

    $id = (int) ($_POST['section_id'] ?? 0);

    $data = [
        'program_id' => (int) $_POST['program_id'],
        'school_year_id' => (int) $_POST['school_year_id'],
        'semester_id' => (int) $_POST['semester_id'],
        'section_code' => trim($_POST['section_code']),
        'year_level' => (int) $_POST['year_level'],
        'capacity' => (int) $_POST['capacity']
    ];

    if ($this->section->update($id, $data)) {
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

    $id = (int) ($_POST['section_id'] ?? 0);

    if ($this->section->delete($id)) {
        header('Location: /AIS/sections');
        exit;
    }

    echo "Failed to delete section.";
}





}
