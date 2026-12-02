
<?php


class AssessmentController extends \BaseController
{
    private \Assessment $assessment;

    public function __construct()
    {
        $this->assessment = new \Assessment();
    }

    // Display all assessments
    public function index(): void
    {
        \AuthMiddleware::handle();

        $assessments = $this->assessment->getAll();

        $this->view('assessments/index', [
            'title' => 'Assessment of Fees',
            'assessments' => $assessments
        ]);
    }

    // Show create assessment form
    public function create(): void
    {
        \AuthMiddleware::handle();

        $enrollments = $this->assessment->getEnrollments();

        $this->view('assessments/create', [
            'title' => 'Create Assessment',
            'enrollments' => $enrollments
        ]);
    }

    // Save assessment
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

        $this->assessment->create($data);

        header('Location: /AIS/assessments');
        exit;
    }

    // Show edit assessment form
    public function edit(): void
    {
        \AuthMiddleware::handle();

        $id = (int) ($_GET['id'] ?? 0);

        $assessment = $this->assessment->find($id);

        if (!$assessment) {
            http_response_code(404);
            echo "Assessment record not found.";
            return;
        }

        $enrollments = $this->assessment->getEnrollments();

        $this->view('assessments/edit', [
            'title' => 'Edit Assessment',
            'assessment' => $assessment,
            'enrollments' => $enrollments
        ]);
    }

    // Update assessment
    public function update(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if (!$this->assessment->find($id)) {
            http_response_code(404);
            echo "Assessment record not found.";
            return;
        }

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            echo htmlspecialchars($error);
            return;
        }

        $this->assessment->update($id, $data);

        header('Location: /AIS/assessments');
        exit;
    }

    // Delete assessment
    public function delete(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $this->assessment->delete($id);
        }

        header('Location: /AIS/assessments');
        exit;
    }

    // Get submitted form data
    private function getFormData(): array
    {
        return [
            'enrollment_id' => (int) ($_POST['enrollment_id'] ?? 0),
            'total_amount' => trim($_POST['total_amount'] ?? ''),
            'assessment_date' => trim($_POST['assessment_date'] ?? ''),
            'remarks' => trim($_POST['remarks'] ?? '')
        ];
    }

    // Validate assessment data
    private function validate(array $data): ?string
    {
        if ($data['enrollment_id'] <= 0) {
            return "Please select an enrollment.";
        }

        if (
            $data['total_amount'] === '' ||
            !is_numeric($data['total_amount']) ||
            (float) $data['total_amount'] <= 0
        ) {
            return "Assessment amount must be greater than zero.";
        }

        if ((float) $data['total_amount'] > 9999999999.99) {
            return "Assessment amount is too large.";
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $data['assessment_date']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $data['assessment_date']
        ) {
            return "Please enter a valid assessment date.";
        }

        return null;
    }
}
