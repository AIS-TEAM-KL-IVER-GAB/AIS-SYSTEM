
<?php

class SubjectController extends \BaseController
{
    private \Subject $subject;

    public function __construct()
    {
        $this->subject = new \Subject();
    }

    // Display all subjects
    public function index(): void
    {
        $subjects = $this->subject->getAll();

        $this->view('subjects/index', [
            'title' => 'Subject Management - AIS',
            'subjects' => $subjects
        ]);
    }

    // Show create form
    public function create(): void
    {
        $this->view('subjects/create', [
            'title' => 'Add New Subject - AIS'
        ]);
    }

    // Store new subject
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Method Not Allowed.';
            return;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $data = [
            'subject_code' => trim($_POST['subject_code'] ?? ''),
            'subject_name' => trim($_POST['subject_name'] ?? ''),
            'units' => $_POST['units'] ?? 0,
            'description' => trim($_POST['description'] ?? ''),
            'status' => $_POST['status'] ?? 'active'
        ];

        // Validate subject information
        if (
            empty($data['subject_code']) ||
            empty($data['subject_name']) ||
            !is_numeric($data['units']) ||
            $data['units'] < 1 ||
            $data['units'] > 21 ||
            !in_array($data['status'], ['active', 'inactive'], true)
        ) {
            http_response_code(400);
            echo "Invalid subject information. Units must be between 1 and 21.";
            return;
        }

        // Save subject
        $this->subject->create($data);

        $this->recordSubjectAudit(
            'CREATE',
            $this->buildSubjectDescription('Created subject', $data)
        );

        header('Location: /AIS/subjects');
        exit;
    }

    // Show edit form
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        $subject = $this->subject->find($id);

        if (!$subject) {
            http_response_code(404);
            echo "Subject not found.";
            return;
        }

        $this->view('subjects/edit', [
            'title' => 'Edit Subject - AIS',
            'subject' => $subject
        ]);
    }

    // Update subject
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Method Not Allowed.';
            return;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = (int) ($_POST['subject_id'] ?? 0);

        $data = [
            'subject_code' => trim($_POST['subject_code'] ?? ''),
            'subject_name' => trim($_POST['subject_name'] ?? ''),
            'units' => $_POST['units'] ?? 0,
            'description' => trim($_POST['description'] ?? ''),
            'status' => $_POST['status'] ?? 'active'
        ];

        if (
            $id <= 0 ||
            empty($data['subject_code']) ||
            empty($data['subject_name']) ||
            !is_numeric($data['units']) ||
            $data['units'] < 1 ||
            $data['units'] > 21 ||
            !in_array($data['status'], ['active', 'inactive'], true)
        ) {
            http_response_code(400);
            echo "Invalid subject information. Units must be between 1 and 21.";
            return;
        }

        $subject = $this->subject->find($id);

        if (!$subject) {
            http_response_code(404);
            echo "Subject not found.";
            return;
        }

        $this->subject->update($id, $data);

        $this->recordSubjectAudit(
            'UPDATE',
            $this->buildSubjectDescription(
                "Updated subject #{$id}",
                $data
            )
        );

        header('Location: /AIS/subjects');
        exit;
    }

    // Delete subject
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Method Not Allowed.';
            return;
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = (int) ($_POST['subject_id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo "Invalid subject ID.";
            return;
        }

        $subject = $this->subject->find($id);

        if (!$subject) {
            http_response_code(404);
            echo "Subject not found.";
            return;
        }

        $this->subject->delete($id);

        $this->recordSubjectAudit(
            'DELETE',
            $this->buildSubjectDescription(
                "Deleted subject #{$id}",
                $subject
            )
        );

        header('Location: /AIS/subjects');
        exit;
    }

    private function buildSubjectDescription(
        string $message,
        array $data
    ): string {
        return $message
            . ' | Subject Code: ' . ($data['subject_code'] ?? 'N/A')
            . ' | Subject Name: ' . ($data['subject_name'] ?? 'N/A')
            . ' | Units: ' . ($data['units'] ?? 'N/A')
            . ' | Status: ' . ($data['status'] ?? 'N/A');
    }

    private function recordSubjectAudit(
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
                'Subjects',
                $description
            );
        } catch (\Throwable $auditError) {
            error_log(
                'Subject audit error: ' . $auditError->getMessage()
            );
        }
    }
}
