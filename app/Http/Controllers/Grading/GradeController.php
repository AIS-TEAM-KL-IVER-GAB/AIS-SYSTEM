<?php

class GradeController extends \BaseController
{
    private \Grade $grade;

    public function __construct()
    {
        $this->grade = new \Grade();
    }

    // Display all grades
    public function index(): void
    {
        \AuthMiddleware::handle();

        $grades = $this->grade->getAll();

        $this->view('grades/index', [
            'title' => 'Grade Management',
            'grades' => $grades
        ]);
    }

    // Display academic standing
    public function academicStanding(): void
    {
        \AuthMiddleware::handle();

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (!in_array($roleId, [1, 3, 4], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        if ($roleId === 4) {
            $students = $this->grade->getAcademicStanding($userId);
        } else {
            $students = $this->grade->getAcademicStanding($userId);
        }

        $this->view('grades/academic-standing', [
            'title' => 'Academic Standing',
            'students' => $students
        ]);
    }

    // Show grade encoding form
    public function create(): void
    {
        \AuthMiddleware::handle();

        $enrolledSubjects = $this->grade->getEnrolledSubjects();

        $this->view('grades/create', [
            'title' => 'Encode Grade',
            'enrolledSubjects' => $enrolledSubjects
        ]);
    }

    // Save new grade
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

        if ($this->grade->findByEnrollmentDetail(
            $data['enrollment_detail_id']
        )) {
            echo "Grades for this enrolled subject already exist.";
            return;
        }

        $this->calculateFinalGrade($data);

        $created = $this->grade->create($data);

        if ($created) {
            $this->recordGradeAudit(
                'CREATE',
                'Created grade for Enrollment Detail ID: ' .
                $data['enrollment_detail_id'] .
                ', Midterm: ' . $data['midterm'] .
                ', Final: ' . $data['final'] .
                ', Computed Final Grade: ' . $data['final_grade'] .
                ', Remarks: ' . $data['remarks']
            );
        }

        header('Location: /AIS/grades');
        exit;
    }

    // Show edit grade form
    public function edit(): void
    {
        \AuthMiddleware::handle();

        $id = (int) ($_GET['id'] ?? 0);

        $grade = $this->grade->find($id);

        if (!$grade) {
            http_response_code(404);
            echo "Grade record not found.";
            return;
        }

        $this->view('grades/edit', [
            'title' => 'Edit Grade',
            'grade' => $grade
        ]);
    }

    // Update grade
    public function update(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        $existingGrade = $this->grade->find($id);

        if (!$existingGrade) {
            http_response_code(404);
            echo "Grade record not found.";
            return;
        }

        $data = $this->getFormData(false);

        $error = $this->validate($data, false);

        if ($error !== null) {
            echo htmlspecialchars($error);
            return;
        }

        $this->calculateFinalGrade($data);

        $updated = $this->grade->update($id, $data);

        if ($updated) {
            $this->recordGradeAudit(
                'UPDATE',
                'Updated Grade ID: ' . $id .
                ', Previous Midterm: ' .
                ($existingGrade['midterm'] ?? 'N/A') .
                ', New Midterm: ' . $data['midterm'] .
                ', Previous Final: ' .
                ($existingGrade['final'] ?? 'N/A') .
                ', New Final: ' . $data['final']
            );
        }

        header('Location: /AIS/grades');
        exit;
    }

    // Delete grade
    public function delete(): void
    {
        \AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);

        if ($id > 0) {
            $existingGrade = $this->grade->find($id);

            if ($existingGrade) {
                $deleted = $this->grade->delete($id);

                if ($deleted) {
                    $this->recordGradeAudit(
                        'DELETE',
                        'Deleted Grade ID: ' . $id .
                        ', Enrollment Detail ID: ' .
                        ($existingGrade['enrollment_detail_id'] ?? 'N/A') .
                        ', Midterm: ' .
                        ($existingGrade['midterm'] ?? 'N/A') .
                        ', Final: ' .
                        ($existingGrade['final'] ?? 'N/A')
                    );
                }
            }
        }

        header('Location: /AIS/grades');
        exit;
    }

    // Record grade activity
    private function recordGradeAudit(
        string $action,
        string $description
    ): void {
        try {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            $userId = isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

            $username = $_SESSION['username'] ?? 'System';

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'Grades',
                $description
            );
        } catch (\Throwable $auditError) {
            error_log(
                'Grade audit error: ' .
                $auditError->getMessage()
            );
        }
    }

    // Get form data
    private function getFormData(bool $includeEnrollment = true): array
    {
        $data = [
            'midterm' => $this->getNumericGrade('midterm'),
            'final' => $this->getNumericGrade('final'),
            'final_grade' => null,
            'grade_figure' => null,
            'remarks' => null
        ];

        if ($includeEnrollment) {
            $data['enrollment_detail_id'] =
                (int) ($_POST['enrollment_detail_id'] ?? 0);
        }

        return $data;
    }

    // Convert input to numeric grade
    private function getNumericGrade(string $field): ?float
    {
        $value = trim($_POST[$field] ?? '');

        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    // Validate grade inputs
    private function validate(
        array $data,
        bool $includeEnrollment = true
    ): ?string {
        if (
            $includeEnrollment &&
            $data['enrollment_detail_id'] <= 0
        ) {
            return "Please select an enrolled subject.";
        }

        foreach (['midterm', 'final'] as $field) {
            if ($data[$field] === null) {
                return "Please enter both Midterm and Final grades.";
            }

            if ($data[$field] < 0 || $data[$field] > 100) {
                return ucfirst($field) .
                    " grade must be between 0 and 100.";
            }
        }

        return null;
    }

    // Compute Term Grade, Grade Figure and Remarks
    private function calculateFinalGrade(array &$data): void
    {
        $termGrade = (
            $data['midterm'] * 0.50
        ) + (
            $data['final'] * 0.50
        );

        $data['final_grade'] = round($termGrade, 2);

        $conversionGrade = (int) round($termGrade);

        if ($conversionGrade >= 96) {
            $data['grade_figure'] = 1.00;
        } elseif ($conversionGrade >= 94) {
            $data['grade_figure'] = 1.25;
        } elseif ($conversionGrade >= 91) {
            $data['grade_figure'] = 1.50;
        } elseif ($conversionGrade >= 89) {
            $data['grade_figure'] = 1.75;
        } elseif ($conversionGrade >= 86) {
            $data['grade_figure'] = 2.00;
        } elseif ($conversionGrade >= 83) {
            $data['grade_figure'] = 2.25;
        } elseif ($conversionGrade >= 80) {
            $data['grade_figure'] = 2.50;
        } elseif ($conversionGrade >= 77) {
            $data['grade_figure'] = 2.75;
        } elseif ($conversionGrade >= 75) {
            $data['grade_figure'] = 3.00;
        } else {
            $data['grade_figure'] = 5.00;
        }

        $data['remarks'] = $conversionGrade >= 75
            ? 'PASSED'
            : 'FAILED';
    }

    // Display Report of Grades
    public function reportOfGrades(): void
    {
        \AuthMiddleware::handle();

        $grades = $this->grade->getAll();

        $this->view('grades/report-of-grades', [
            'title' => 'Report of Grades',
            'grades' => $grades
        ]);
    }
}
