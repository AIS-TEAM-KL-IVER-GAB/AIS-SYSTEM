
<?php

class EnrollmentController extends \BaseController
{
    private \Enrollment $enrollment;

    private const CSRF_SESSION_KEY = 'enrollment_csrf_token';

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->enrollment = new \Enrollment();
    }

    private function getCsrfToken(): string
    {
        return \Csrf::token(self::CSRF_SESSION_KEY);
    }

    private function validateCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;

        return is_string($token)
            && \Csrf::validate($token, self::CSRF_SESSION_KEY);
    }

    private function rejectInvalidCsrf(): void
    {
        http_response_code(403);
        echo 'Invalid or expired security token. Please go back and try again.';
        exit;
    }

    public function index(): void
    {
        $enrollments = $this->enrollment->getAll();

        $this->view('enrollments/index', [
            'enrollments' => $enrollments
        ]);
    }

    public function create(): void
    {
        $students = $this->enrollment->getStudents();
        $sections = $this->enrollment->getSections();
        $semesters = $this->enrollment->getSemesters();
        $subjects = $this->enrollment->getSubjects();

        $this->view('enrollments/create', [
            'students' => $students,
            'sections' => $sections,
            'semesters' => $semesters,
            'subjects' => $subjects,
            'csrfToken' => $this->getCsrfToken()
        ]);
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/enrollments');
            exit;
        }

        if (!$this->validateCsrf()) {
            $this->rejectInvalidCsrf();
        }

        $studentId = (int) ($_POST['student_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $semesterId = (int) ($_POST['semester_id'] ?? 0);
        $subjects = $_POST['subjects'] ?? [];

        if (
            $studentId <= 0 ||
            $sectionId <= 0 ||
            $semesterId <= 0 ||
            !is_array($subjects) ||
            empty($subjects)
        ) {
            echo "Please complete all required enrollment fields.";
            return;
        }

        if (!$this->enrollment->sectionMatchesSemester($sectionId, $semesterId)) {
            echo "
                <h3>Invalid Section and Semester</h3>
                <p>
                    The selected section does not belong to the selected semester.
                    Please select the correct section and semester.
                </p>
                <a href='/AIS/enrollments/create'>Go Back</a>
            ";
            return;
        }

        if (!$this->enrollment->studentProgramMatchesSection($studentId, $sectionId)) {
            echo "
                <h3>Program Mismatch</h3>
                <p>
                    The selected section does not belong to the student's program.
                    Please select a section under the correct program.
                </p>
                <a href='/AIS/enrollments/create'>Go Back</a>
            ";
            return;
        }

        if ($this->enrollment->hasExistingEnrollment($studentId, $semesterId)) {
            echo "
                <h3>Duplicate Enrollment</h3>
                <p>
                    This student already has a pending or approved
                    enrollment for this semester.
                </p>
                <a href='/AIS/enrollments/create'>Go Back</a>
            ";
            return;
        }

        if ($this->enrollment->isSectionFull($sectionId)) {
            echo "
                <h3>Section Full</h3>
                <p>
                    The selected section has reached its maximum capacity.
                    Please select another section.
                </p>
                <a href='/AIS/enrollments/create'>Go Back</a>
            ";
            return;
        }

        $cleanSubjects = array_values(array_unique(array_filter(
            array_map('intval', $subjects),
            fn($subjectId) => $subjectId > 0
        )));

        if (empty($cleanSubjects)) {
            echo "Please select at least one valid subject.";
            return;
        }

        $data = [
            'student_id' => $studentId,
            'section_id' => $sectionId,
            'semester_id' => $semesterId,
            'enrollment_status' => 'pending',
            'subjects' => $cleanSubjects
        ];

        try {
            if ($this->enrollment->create($data)) {
                $this->recordEnrollmentAudit(
                    'CREATE',
                    "Created enrollment | Student ID: {$studentId} | Section ID: {$sectionId} | Semester ID: {$semesterId} | Subjects: " . count($cleanSubjects)
                );

                header('Location: /AIS/enrollments');
                exit;
            }

            echo "Failed to create enrollment.";

        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo "Unable to save enrollment. Please check the selected records.";
        }
    }

    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            header('Location: /AIS/enrollments');
            exit;
        }

        $enrollment = $this->enrollment->find($id);

        if (!$enrollment) {
            http_response_code(404);
            echo "Enrollment not found.";
            return;
        }

        $subjects = $this->enrollment->getEnrollmentSubjects($id);

        $this->view('enrollments/show', [
            'enrollment' => $enrollment,
            'subjects' => $subjects,
            'csrfToken' => $this->getCsrfToken()
        ]);
    }

    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/enrollments');
            exit;
        }

        if (!$this->validateCsrf()) {
            $this->rejectInvalidCsrf();
        }

        $id = (int) ($_POST['enrollment_id'] ?? 0);
        $status = $_POST['enrollment_status'] ?? '';

        $allowedStatuses = [
            'approved',
            'rejected',
            'cancelled'
        ];

        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            header('Location: /AIS/enrollments');
            exit;
        }

        try {
            $existingEnrollment = $this->enrollment->find($id);

            $updated = $this->enrollment->updateStatus($id, $status);

            if (!$updated) {
                throw new RuntimeException(
                    'Unable to update enrollment status.'
                );
            }

            $oldStatus = $existingEnrollment['enrollment_status'] ?? 'unknown';

            $this->recordEnrollmentAudit(
                'UPDATE',
                "Updated enrollment status | Enrollment ID: {$id} | From: {$oldStatus} | To: {$status}"
            );

            header('Location: /AIS/enrollments/show?id=' . $id);
            exit;

        } catch (RuntimeException $e) {
            http_response_code(422);

            echo '<h3>Enrollment Approval Not Allowed</h3>';
            echo '<p>' . htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            ) . '</p>';
            echo '<p><a href="/AIS/enrollments/show?id=' .
                $id .
                '">Back to Enrollment</a></p>';

        } catch (PDOException $e) {
            error_log($e->getMessage());

            http_response_code(500);
            echo 'A database error occurred while updating enrollment status.';
        }
    }

    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            header('Location: /AIS/enrollments');
            exit;
        }

        $enrollment = $this->enrollment->find($id);

        if (!$enrollment || $enrollment['enrollment_status'] !== 'pending') {
            http_response_code(403);
            echo "Only pending enrollments can be edited.";
            return;
        }

        $students = $this->enrollment->getStudents();
        $sections = $this->enrollment->getSections();
        $semesters = $this->enrollment->getSemesters();
        $subjects = $this->enrollment->getSubjects();

        $selectedSubjects = $this->enrollment->getEnrollmentSubjectIds($id);

        $this->view('enrollments/edit', [
            'enrollment' => $enrollment,
            'students' => $students,
            'sections' => $sections,
            'semesters' => $semesters,
            'subjects' => $subjects,
            'selectedSubjects' => $selectedSubjects,
            'csrfToken' => $this->getCsrfToken()
        ]);
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /AIS/enrollments');
            exit;
        }

        if (!$this->validateCsrf()) {
            $this->rejectInvalidCsrf();
        }

        $id = (int) ($_POST['enrollment_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $semesterId = (int) ($_POST['semester_id'] ?? 0);
        $subjects = $_POST['subjects'] ?? [];

        if (
            $id <= 0 ||
            $studentId <= 0 ||
            $sectionId <= 0 ||
            $semesterId <= 0 ||
            !is_array($subjects) ||
            empty($subjects)
        ) {
            echo "Please complete all required enrollment fields.";
            return;
        }

        $enrollment = $this->enrollment->find($id);

        if (!$enrollment || $enrollment['enrollment_status'] !== 'pending') {
            http_response_code(403);
            echo "Only pending enrollments can be edited.";
            return;
        }

        if (!$this->enrollment->sectionMatchesSemester($sectionId, $semesterId)) {
            echo "The selected section does not belong to the selected semester.";
            return;
        }

        if (!$this->enrollment->studentProgramMatchesSection($studentId, $sectionId)) {
            echo "The selected section does not belong to the student's program.";
            return;
        }

        if ($this->enrollment->hasOtherEnrollment($id, $studentId, $semesterId)) {
            echo "This student already has a pending or approved enrollment for this semester.";
            return;
        }

        if ($this->enrollment->isSectionFull($sectionId, $id)) {
            echo "
                <h3>Section Full</h3>
                <p>
                    The selected section has reached its maximum capacity.
                    Please select another section.
                </p>
                <a href='/AIS/enrollments/edit?id={$id}'>Go Back</a>
            ";
            return;
        }

        $cleanSubjects = array_values(array_unique(array_filter(
            array_map('intval', $subjects),
            fn($subjectId) => $subjectId > 0
        )));

        if (empty($cleanSubjects)) {
            echo "Please select at least one valid subject.";
            return;
        }

        $data = [
            'student_id' => $studentId,
            'section_id' => $sectionId,
            'semester_id' => $semesterId,
            'subjects' => $cleanSubjects
        ];

        try {
            if ($this->enrollment->update($id, $data)) {
                $this->recordEnrollmentAudit(
                    'UPDATE',
                    "Updated enrollment #{$id} | Student ID: {$studentId} | Section ID: {$sectionId} | Semester ID: {$semesterId} | Subjects: " . count($cleanSubjects)
                );

                header('Location: /AIS/enrollments/show?id=' . $id);
                exit;
            }

            echo "Unable to update enrollment.";

        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo "Unable to update enrollment.";
        }
    }

    private function recordEnrollmentAudit(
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
                'Enrollments',
                $description
            );

        } catch (Throwable $auditError) {
            error_log(
                'Enrollment audit error: ' . $auditError->getMessage()
            );
        }
    }
}
