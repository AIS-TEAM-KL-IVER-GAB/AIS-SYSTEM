<?php

class EnrollmentController extends \BaseController
{
    private \Enrollment $enrollment;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->enrollment = new \Enrollment();
    }

    // ==================================================
    // PRIVATE INPUT HELPERS
    // ==================================================

    private function isPostRequest(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    private function validateCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;

        return is_string($token) && \Csrf::validate($token);
    }

    private function parsePositiveInteger($value): int
    {
        if (
            !is_int($value) &&
            !(is_string($value) && preg_match('/\A[0-9]+\z/', $value))
        ) {
            return 0;
        }

        $normalized = ltrim((string) $value, '0');

        if ($normalized === '') {
            return 0;
        }

        $validated = filter_var(
            $normalized,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $validated === false ? 0 : (int) $validated;
    }

    private function postInt(string $key): int
    {
        return $this->parsePositiveInteger(
            $_POST[$key] ?? null
        );
    }

    private function cleanSubjectIds(array $subjects): array
    {
        if (empty($subjects)) {
            return [];
        }

        $clean = [];

        foreach ($subjects as $subjectId) {
            $id = $this->parsePositiveInteger($subjectId);

            if ($id <= 0) {
                return [];
            }

            $clean[] = $id;
        }

        return array_values(array_unique($clean));
    }

    private function showValidationError(string $message): void
    {
        http_response_code(422);

        echo '<h3>Enrollment Request Not Allowed</h3>';
        echo '<p>' . htmlspecialchars(
            $message,
            ENT_QUOTES,
            'UTF-8'
        ) . '</p>';
        echo '<p><a href="/AIS/enrollments">Back to Enrollments</a></p>';
    }

    // ==================================================
    // NOTIFICATION HELPER
    // ==================================================

    /**
     * Send an enrollment notification to the student.
     *
     * Notification errors are logged but do not interrupt
     * the enrollment process.
     */
    private function notifyStudentEnrollment(
        int $studentId,
        string $status,
        int $enrollmentId = 0
    ): void {
        try {
            if ($studentId <= 0) {
                return;
            }

            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT user_id
                FROM students
                WHERE student_id = ?
                LIMIT 1
            ");

            $stmt->execute([$studentId]);

            $userId = (int) $stmt->fetchColumn();

            if ($userId <= 0) {
                error_log(
                    'Enrollment notification skipped: student account not found. Student ID: ' .
                    $studentId
                );
                return;
            }

            $title = '';
            $message = '';
            $type = '';

            switch ($status) {
                case 'submitted':
                    $title = 'Enrollment Submitted';
                    $message = 'Your enrollment request has been submitted successfully and is now pending review.';
                    $type = 'enrollment_submitted';
                    break;

                case 'approved':
                    $title = 'Enrollment Approved';
                    $message = 'Your enrollment request has been approved. You may now check your enrollment details in the Student Portal.';
                    $type = 'enrollment_approved';
                    break;

                case 'rejected':
                    $title = 'Enrollment Rejected';
                    $message = 'Your enrollment request has been rejected. Please contact the Registrar for more information.';
                    $type = 'enrollment_rejected';
                    break;

                case 'cancelled':
                    $title = 'Enrollment Cancelled';
                    $message = 'Your enrollment record has been cancelled. Please contact the Registrar if you need assistance.';
                    $type = 'enrollment_cancelled';
                    break;

                default:
                    return;
            }

            if ($enrollmentId > 0) {
                $message .= ' Enrollment Reference: #' . $enrollmentId . '.';
            }

            $notification = new \Notification();

            $created = $notification->create(
                $userId,
                $title,
                $message,
                $type
            );

            if (!$created) {
                error_log(
                    'Failed to create enrollment notification. Student ID: ' .
                    $studentId
                );
            }

        } catch (\Throwable $e) {
            error_log(
                'Enrollment notification error: ' .
                $e->getMessage()
            );
        }
    }

    // ==================================================
    // ENROLLMENT LIST
    // ==================================================

    public function index(): void
    {
        $enrollments = $this->enrollment->getAll();

        $this->view('enrollments/index', [
            'enrollments' => $enrollments
        ]);
    }

    // ==================================================
    // CREATE FORM
    // ==================================================

    public function create(): void
    {
        $students = $this->enrollment->getStudents();
        $sections = $this->enrollment->getSections();
        $semesters = $this->enrollment->getSemesters();
        $subjects = $this->enrollment->getSubjects();

        $curriculumModel = new \Curriculum();
        $curriculum = $curriculumModel->getAll();

        $this->view('enrollments/create', [
            'students' => $students,
            'sections' => $sections,
            'semesters' => $semesters,
            'subjects' => $subjects,
            'curriculum' => $curriculum
        ]);
    }

    // ==================================================
    // STORE ENROLLMENT
    // ==================================================

    public function store(): void
    {
        if (!$this->isPostRequest()) {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrf()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $studentId = $this->postInt('student_id');
        $sectionId = $this->postInt('section_id');
        $semesterId = $this->postInt('semester_id');

        $subjects = $_POST['subjects'] ?? [];

        if (
            $studentId <= 0 ||
            $sectionId <= 0 ||
            $semesterId <= 0 ||
            !is_array($subjects) ||
            empty($subjects)
        ) {
            $this->showValidationError(
                'Please complete all required enrollment fields.'
            );
            return;
        }

        $cleanSubjects = $this->cleanSubjectIds($subjects);

        if (empty($cleanSubjects)) {
            $this->showValidationError(
                'One or more selected subjects are invalid.'
            );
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
            if (!$this->enrollment->create($data)) {
                $this->showValidationError(
                    'Failed to create enrollment.'
                );
                return;
            }

            // Notify the student after successful enrollment creation.
            $this->notifyStudentEnrollment(
                $studentId,
                'submitted'
            );

            \Csrf::rotate();

            $this->recordEnrollmentAudit(
                'CREATE',
                "Created enrollment | Student ID: {$studentId} | Section ID: {$sectionId} | Semester ID: {$semesterId} | Subjects: " .
                count($cleanSubjects)
            );

            header('Location: /AIS/enrollments');
            exit;

        } catch (RuntimeException $e) {
            $this->showValidationError($e->getMessage());

        } catch (PDOException $e) {
            error_log(
                'Enrollment creation database error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'Unable to save enrollment. Please try again later.';

        } catch (Throwable $e) {
            error_log(
                'Enrollment creation error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'An unexpected error occurred while creating enrollment.';
        }
    }

    // ==================================================
    // SHOW ENROLLMENT
    // ==================================================

    public function show(): void
    {
        $id = $this->parsePositiveInteger(
            $_GET['id'] ?? null
        );

        if ($id <= 0) {
            header('Location: /AIS/enrollments');
            exit;
        }

        $enrollment = $this->enrollment->find($id);

        if (!$enrollment) {
            http_response_code(404);
            echo 'Enrollment not found.';
            return;
        }

        $subjects = $this->enrollment->getEnrollmentSubjects($id);

        $this->view('enrollments/show', [
            'enrollment' => $enrollment,
            'subjects' => $subjects
        ]);
    }

    // ==================================================
    // UPDATE ENROLLMENT STATUS
    // ==================================================

    public function updateStatus(): void
    {
        if (!$this->isPostRequest()) {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrf()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = $this->postInt('enrollment_id');
        $status = $_POST['enrollment_status'] ?? '';

        $allowedStatuses = [
            'approved',
            'rejected',
            'cancelled'
        ];

        if (
            $id <= 0 ||
            !is_string($status) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            $this->showValidationError(
                'Invalid enrollment information.'
            );
            return;
        }

        try {
            $existingEnrollment = $this->enrollment->find($id);

            if (!$existingEnrollment) {
                http_response_code(404);
                echo 'Enrollment not found.';
                return;
            }

            $oldStatus =
                $existingEnrollment['enrollment_status'] ?? 'unknown';

            $studentId = (int) ($existingEnrollment['student_id'] ?? 0);

            $updated = $this->enrollment->updateStatus(
                $id,
                $status
            );

            if (!$updated) {
                throw new RuntimeException(
                    'Unable to update enrollment status.'
                );
            }

            // Notify the student only after a successful status update.
            $this->notifyStudentEnrollment(
                $studentId,
                $status,
                $id
            );

            \Csrf::rotate();

            $this->recordEnrollmentAudit(
                'UPDATE',
                "Updated enrollment status | Enrollment ID: {$id} | From: {$oldStatus} | To: {$status}"
            );

            header(
                'Location: /AIS/enrollments/show?id=' . $id
            );
            exit;

        } catch (RuntimeException $e) {
            $this->showValidationError($e->getMessage());

        } catch (PDOException $e) {
            error_log(
                'Enrollment status database error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'A database error occurred while updating enrollment status.';

        } catch (Throwable $e) {
            error_log(
                'Enrollment status update error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'An unexpected error occurred while updating enrollment status.';
        }
    }

    // ==================================================
    // EDIT FORM
    // ==================================================

    public function edit(): void
    {
        $id = $this->parsePositiveInteger(
            $_GET['id'] ?? null
        );

        if ($id <= 0) {
            header('Location: /AIS/enrollments');
            exit;
        }

        $enrollment = $this->enrollment->find($id);

        if (
            !$enrollment ||
            $enrollment['enrollment_status'] !== 'pending'
        ) {
            http_response_code(403);
            echo 'Only pending enrollments can be edited.';
            return;
        }

        if (!empty($enrollment['source_application_id'])) {
            http_response_code(403);
            echo 'Applicant-generated enrollments cannot be edited manually.';
            return;
        }

        $students = $this->enrollment->getStudents();
        $sections = $this->enrollment->getSections();
        $semesters = $this->enrollment->getSemesters();
        $subjects = $this->enrollment->getSubjects();

        $selectedSubjects =
            $this->enrollment->getEnrollmentSubjectIds($id);

        $curriculumModel = new \Curriculum();
        $curriculum = $curriculumModel->getAll();

        $this->view('enrollments/edit', [
            'enrollment' => $enrollment,
            'students' => $students,
            'sections' => $sections,
            'semesters' => $semesters,
            'subjects' => $subjects,
            'selectedSubjects' => $selectedSubjects,
            'curriculum' => $curriculum
        ]);
    }

    // ==================================================
    // UPDATE ENROLLMENT
    // ==================================================

    public function update(): void
    {
        if (!$this->isPostRequest()) {
            http_response_code(405);
            return;
        }

        if (!$this->validateCsrf()) {
            http_response_code(403);
            echo 'Invalid CSRF token.';
            return;
        }

        $id = $this->postInt('enrollment_id');
        $studentId = $this->postInt('student_id');
        $sectionId = $this->postInt('section_id');
        $semesterId = $this->postInt('semester_id');

        $subjects = $_POST['subjects'] ?? [];

        if (
            $id <= 0 ||
            $studentId <= 0 ||
            $sectionId <= 0 ||
            $semesterId <= 0 ||
            !is_array($subjects) ||
            empty($subjects)
        ) {
            $this->showValidationError(
                'Please complete all required enrollment fields.'
            );
            return;
        }

        $cleanSubjects = $this->cleanSubjectIds($subjects);

        if (empty($cleanSubjects)) {
            $this->showValidationError(
                'One or more selected subjects are invalid.'
            );
            return;
        }

        try {
            $existingEnrollment = $this->enrollment->find($id);

            if (
                !$existingEnrollment ||
                $existingEnrollment['enrollment_status'] !== 'pending' ||
                !empty($existingEnrollment['source_application_id'])
            ) {
                http_response_code(403);
                echo 'This enrollment cannot be edited.';
                return;
            }

            $data = [
                'student_id' => $studentId,
                'section_id' => $sectionId,
                'semester_id' => $semesterId,
                'subjects' => $cleanSubjects
            ];

            if (!$this->enrollment->update($id, $data)) {
                $this->showValidationError(
                    'Unable to update enrollment.'
                );
                return;
            }

            \Csrf::rotate();

            $this->recordEnrollmentAudit(
                'UPDATE',
                "Updated enrollment #{$id} | Student ID: {$studentId} | Section ID: {$sectionId} | Semester ID: {$semesterId} | Subjects: " .
                count($cleanSubjects)
            );

            header(
                'Location: /AIS/enrollments/show?id=' . $id
            );
            exit;

        } catch (RuntimeException $e) {
            $this->showValidationError($e->getMessage());

        } catch (PDOException $e) {
            error_log(
                'Enrollment update database error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'Unable to update enrollment. Please try again later.';

        } catch (Throwable $e) {
            error_log(
                'Enrollment update error: ' .
                $e->getMessage()
            );

            http_response_code(500);
            echo 'An unexpected error occurred while updating enrollment.';
        }
    }

    // ==================================================
    // AUDIT LOGGING
    // ==================================================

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
                'Enrollment audit error: ' .
                $auditError->getMessage()
            );
        }
    }
}