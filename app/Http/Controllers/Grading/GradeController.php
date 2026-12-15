
<?php

class GradeController extends \BaseController
{
    private \Grade $grade;

    public function __construct()
    {
        $this->grade = new \Grade();
    }

    private function requireRoles(array $roles): int
    {
        \AuthMiddleware::handle();

        $roleId = filter_var(
            $_SESSION['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $roleId === false ||
            !in_array($roleId, $roles, true)
        ) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $roleId;
    }

    private function currentUserId(): int
    {
        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($userId === false || $userId <= 0) {
            http_response_code(403);
            exit('Invalid user session.');
        }

        return $userId;
    }

    private function facultyFilter(int $roleId): ?int
    {
        return $roleId === 4
            ? $this->currentUserId()
            : null;
    }

    private function validatePostRequest(): void
    {
        if (
            strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        ) {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed.');
        }

        $token = $_POST['csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !\Csrf::validate($token)
        ) {
            http_response_code(419);
            exit('Invalid or expired security token. Please reload the page.');
        }
    }

    private function getGradeIdFromRequest(): int
    {
        $id = filter_var(
            $_GET['id'] ?? $_POST['grade_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            http_response_code(400);
            exit('Invalid grade ID.');
        }

        return (int) $id;
    }

    /**
     * Grade Management
     */
    public function index(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $grades = $this->grade->getAll(
            $this->facultyFilter($roleId)
        );

        $this->view('grades/index', [
            'title' => 'Grade Management',
            'grades' => $grades,
            'canDelete' => in_array($roleId, [1, 3], true),
            'roleId' => $roleId
        ]);
    }

    /**
     * Academic Standing
     */
    public function academicStanding(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $students = $this->grade->getAcademicStanding(
            $this->facultyFilter($roleId)
        );

        $this->view('grades/academic-standing', [
            'title' => 'Academic Standing',
            'students' => $students
        ]);
    }

    /**
     * Show grade encoding form.
     */
    public function create(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $enrolledSubjects = $this->grade->getEnrolledSubjects(
            $this->facultyFilter($roleId)
        );

        $this->view('grades/create', [
            'title' => 'Encode Grade',
            'enrolledSubjects' => $enrolledSubjects
        ]);
    }

    /**
     * Save new grade as Draft.
     */
    public function store(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $this->validatePostRequest();

        $userId = $this->currentUserId();
        $facultyUserId = $this->facultyFilter($roleId);

        $data = $this->getFormData();

        $error = $this->validate($data);

        if ($error !== null) {
            http_response_code(422);
            exit(htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));
        }

        $existingGrade = $this->grade->findByEnrollmentDetail(
            $data['enrollment_detail_id'],
            $facultyUserId
        );

        if ($existingGrade !== null) {
            http_response_code(409);
            exit('Grades for this enrolled subject already exist.');
        }

        try {
            $created = $this->grade->create(
                $data,
                $facultyUserId,
                $userId
            );

            if (!$created) {
                http_response_code(409);
                exit(
                    'Unable to save grade. The enrollment may not be approved, ' .
                    'may not belong to your assigned subject, or may already have a grade.'
                );
            }

            $computed = $this->calculateFinalGrade($data);

            $this->recordGradeAudit(
                'CREATE',
                'Created Draft grade for Enrollment Detail ID: ' .
                $data['enrollment_detail_id'] .
                ', Midterm: ' . $computed['midterm'] .
                ', Final: ' . $computed['final'] .
                ', Term Grade: ' . $computed['final_grade'] .
                ', Grade Figure: ' . $computed['grade_figure'] .
                ', Remarks: ' . $computed['remarks']
            );

        } catch (\InvalidArgumentException $error) {
            http_response_code(422);
            exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));

        } catch (\PDOException $error) {
            error_log('Grade create database error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to save grade due to a database error.');

        } catch (\Throwable $error) {
            error_log('Grade create error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to save grade.');
        }

        header('Location: /AIS/grades?status=draft_created');
        exit;
    }

    /**
     * Show grade edit form and history.
     */
    public function edit(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $facultyUserId = $this->facultyFilter($roleId);

        $id = $this->getGradeIdFromRequest();

        $grade = $this->grade->find($id, $facultyUserId);

        if ($grade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        $history = $this->grade->getHistory($id);

        $this->view('grades/edit', [
            'title' => 'Edit Grade',
            'grade' => $grade,
            'history' => $history,
            'roleId' => $roleId
        ]);
    }

    /**
     * Update an existing Draft or Returned grade.
     */
    public function update(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $this->validatePostRequest();

        $userId = $this->currentUserId();
        $facultyUserId = $this->facultyFilter($roleId);

        $id = $this->getGradeIdFromRequest();

        $existingGrade = $this->grade->find(
            $id,
            $facultyUserId
        );

        if ($existingGrade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        if (($existingGrade['submission_status'] ?? '') === 'Submitted') {
            http_response_code(409);
            exit('This grade is awaiting approval and cannot be edited.');
        }

        $data = $this->getFormData(false);

        $error = $this->validate($data, false);

        if ($error !== null) {
            http_response_code(422);
            exit(htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));
        }

        try {
            $updated = $this->grade->update(
                $id,
                $data,
                $facultyUserId,
                $userId
            );

            if (!$updated) {
                http_response_code(409);
                exit('Unable to update grade. Please reload and try again.');
            }

            $computed = $this->calculateFinalGrade($data);

            $this->recordGradeAudit(
                'UPDATE',
                'Updated Grade ID: ' . $id .
                ', Previous Status: ' .
                ($existingGrade['submission_status'] ?? 'N/A') .
                ', Previous Midterm: ' .
                ($existingGrade['midterm'] ?? 'N/A') .
                ', New Midterm: ' . $computed['midterm'] .
                ', Previous Final: ' .
                ($existingGrade['final'] ?? 'N/A') .
                ', New Final: ' . $computed['final'] .
                ', New Term Grade: ' . $computed['final_grade'] .
                ', New Grade Figure: ' . $computed['grade_figure'] .
                ', Remarks: ' . $computed['remarks']
            );

        } catch (\InvalidArgumentException $error) {
            http_response_code(422);
            exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));

        } catch (\PDOException $error) {
            error_log('Grade update database error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to update grade due to a database error.');

        } catch (\Throwable $error) {
            error_log('Grade update error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to update grade.');
        }

        header('Location: /AIS/grades?status=updated');
        exit;
    }

    /**
     * Submit a Draft or Returned grade for approval.
     */
    
public function submitForApproval(): void
{
    // Only Faculty (Role ID 4) can submit grades.
    $roleId = $this->requireRoles([4]);

    $this->validatePostRequest();

    $userId = $this->currentUserId();

    $id = $this->getGradeIdFromRequest();

    // Verify faculty ownership before allowing submission.
    $existingGrade = $this->grade->find(
        $id,
        $this->facultyFilter($roleId)
    );

    if ($existingGrade === null) {
        http_response_code(404);
        exit('Grade record not found or access denied.');
    }

    try {
        $submitted = $this->grade->submitForApproval(
            $id,
            $userId
        );

        if (!$submitted) {
            http_response_code(409);
            exit('Unable to submit grade. It may already be submitted or approved.');
        }

        $this->recordGradeAudit(
            'SUBMIT',
            'Submitted Grade ID: ' . $id .
            ' for Academic Administrator approval.'
        );

    } catch (\Throwable $error) {
        error_log('Grade submission error: ' . $error->getMessage());

        http_response_code(500);
        exit('Unable to submit grade for approval.');
    }

    header('Location: /AIS/grades?status=submitted');
    exit;
}


    /**
     * Display grades waiting for approval.
     * Super Administrator and Academic Coordinator only.
     */
    public function pendingApprovals(): void
    {
        $this->requireRoles([1, 3]);

        $grades = $this->grade->getPendingApprovals();

        $this->view('grades/pending-approvals', [
            'title' => 'Pending Grade Approvals',
            'grades' => $grades
        ]);
    }

    /**
     * Approve a submitted grade.
     */
    public function approve(): void
    {
        $this->requireRoles([1, 3]);

        $this->validatePostRequest();

        $reviewerId = $this->currentUserId();

        $id = $this->getGradeIdFromRequest();

        $existingGrade = $this->grade->find($id);

        if ($existingGrade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        try {
            $approved = $this->grade->approve(
                $id,
                $reviewerId,
                'Grade approved by Academic Administrator.'
            );

            if (!$approved) {
                http_response_code(409);
                exit('Unable to approve grade. It may no longer be pending.');
            }

            $this->recordGradeAudit(
                'APPROVE',
                'Approved Grade ID: ' . $id .
                ', Enrollment Detail ID: ' .
                $existingGrade['enrollment_detail_id']
            );

            // Notify the student only after successful approval.
            $this->notifyStudentGrade(
                (int) $existingGrade['enrollment_detail_id'],
                'Grade Approved',
                'Your grade has been approved by the Academic Administrator. You can now view it in your Student Portal.'
            );

        } catch (\Throwable $error) {
            error_log('Grade approval error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to approve grade.');
        }

        header('Location: /AIS/grades/pending-approvals?status=approved');
        exit;
    }

    /**
     * Return a submitted grade for correction.
     */
    public function returnForCorrection(): void
    {
        $this->requireRoles([1, 3]);

        $this->validatePostRequest();

        $reviewerId = $this->currentUserId();

        $id = $this->getGradeIdFromRequest();

        $remarks = trim(
            is_string($_POST['review_remarks'] ?? null)
                ? $_POST['review_remarks']
                : ''
        );

        if ($remarks === '') {
            http_response_code(422);
            exit('Please provide remarks explaining why the grade is being returned.');
        }

        if (mb_strlen($remarks) > 5000) {
            http_response_code(422);
            exit('Review remarks must not exceed 5,000 characters.');
        }

        $existingGrade = $this->grade->find($id);

        if ($existingGrade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        try {
            $returned = $this->grade->returnForCorrection(
                $id,
                $reviewerId,
                $remarks
            );

            if (!$returned) {
                http_response_code(409);
                exit('Unable to return grade. It may no longer be pending.');
            }

            $this->recordGradeAudit(
                'RETURN',
                'Returned Grade ID: ' . $id .
                ' for correction. Remarks: ' . $remarks
            );

        } catch (\Throwable $error) {
            error_log('Grade return error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to return grade for correction.');
        }

        header('Location: /AIS/grades/pending-approvals?status=returned');
        exit;
    }

    /**
     * Display grade submission history.
     */
    public function history(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $id = $this->getGradeIdFromRequest();

        $grade = $this->grade->find(
            $id,
            $this->facultyFilter($roleId)
        );

        if ($grade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        $history = $this->grade->getHistory($id);

        $this->view('grades/history', [
            'title' => 'Grade Submission History',
            'grade' => $grade,
            'history' => $history
        ]);
    }

    /**
     * Delete grade.
     * Super Administrator and Academic Coordinator only.
     */
    public function delete(): void
    {
        $this->requireRoles([1, 3]);

        $this->validatePostRequest();

        $id = $this->getGradeIdFromRequest();

        $existingGrade = $this->grade->find($id);

        if ($existingGrade === null) {
            http_response_code(404);
            exit('Grade record not found.');
        }

        try {
            $deleted = $this->grade->delete($id);

            if (!$deleted) {
                http_response_code(409);
                exit('Unable to delete grade. Please reload and try again.');
            }

            $this->recordGradeAudit(
                'DELETE',
                'Deleted Grade ID: ' . $id .
                ', Enrollment Detail ID: ' .
                ($existingGrade['enrollment_detail_id'] ?? 'N/A') .
                ', Previous Status: ' .
                ($existingGrade['submission_status'] ?? 'N/A')
            );

        } catch (\Throwable $error) {
            error_log('Grade delete error: ' . $error->getMessage());

            http_response_code(500);
            exit('Unable to delete grade.');
        }

        header('Location: /AIS/grades?status=deleted');
        exit;
    }

    /**
     * Notify the student associated with an enrollment detail.
     */
    private function notifyStudentGrade(
        int $enrollmentDetailId,
        string $title,
        string $message
    ): void {
        try {
            if ($enrollmentDetailId <= 0) {
                return;
            }

            $db = \Database::connect();

            $stmt = $db->prepare("
                SELECT
                    s.user_id,
                    sub.subject_code,
                    sub.subject_name

                FROM enrollment_details ed

                INNER JOIN enrollments e
                    ON ed.enrollment_id = e.enrollment_id

                INNER JOIN students s
                    ON e.student_id = s.student_id

                INNER JOIN subjects sub
                    ON ed.subject_id = sub.subject_id

                WHERE ed.enrollment_detail_id = ?
                  AND e.enrollment_status = 'approved'

                LIMIT 1
            ");

            $stmt->execute([$enrollmentDetailId]);

            $student = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (
                !$student ||
                !isset($student['user_id']) ||
                (int) $student['user_id'] <= 0
            ) {
                error_log(
                    'Grade notification skipped: student account not found. ' .
                    'Enrollment Detail ID: ' . $enrollmentDetailId
                );

                return;
            }

            $subjectDescription = trim(
                (string) ($student['subject_code'] ?? '') .
                ' - ' .
                (string) ($student['subject_name'] ?? ''),
                ' -'
            );

            if ($subjectDescription !== '') {
                $message .= ' Subject: ' . $subjectDescription . '.';
            }

            $notification = new \Notification();

            $created = $notification->create(
                (int) $student['user_id'],
                $title,
                $message,
                'grade'
            );

            if (!$created) {
                error_log(
                    'Grade notification could not be created. ' .
                    'Enrollment Detail ID: ' . $enrollmentDetailId
                );
            }

        } catch (\Throwable $error) {
            error_log(
                'Grade notification error: ' . $error->getMessage()
            );
        }
    }

    /**
     * Record grade activity in audit logs.
     */
    private function recordGradeAudit(
        string $action,
        string $description
    ): void {
        try {
            $userId = $this->currentUserId();

            $username = $_SESSION['username'] ?? 'System';

            if (!is_string($username)) {
                $username = 'System';
            }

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
                'Grade audit error: ' . $auditError->getMessage()
            );
        }
    }

    /**
     * Read grade form data.
     */
    private function getFormData(
        bool $includeEnrollment = true
    ): array {
        $data = [
            'midterm' => $this->getNumericGrade('midterm'),
            'final' => $this->getNumericGrade('final')
        ];

        if ($includeEnrollment) {
            $enrollmentDetailId = filter_var(
                $_POST['enrollment_detail_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $data['enrollment_detail_id'] =
                $enrollmentDetailId === false
                    ? 0
                    : (int) $enrollmentDetailId;
        }

        return $data;
    }

    private function getNumericGrade(string $field): ?float
    {
        $value = $_POST[$field] ?? null;

        if (!is_string($value) && !is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        if (!is_finite($number)) {
            return null;
        }

        return $number;
    }

    /**
     * Validate grade inputs.
     */
    private function validate(
        array $data,
        bool $includeEnrollment = true
    ): ?string {
        if (
            $includeEnrollment &&
            (
                !isset($data['enrollment_detail_id']) ||
                $data['enrollment_detail_id'] <= 0
            )
        ) {
            return 'Please select an enrolled subject.';
        }

        foreach (['midterm', 'final'] as $field) {
            if (
                !isset($data[$field]) ||
                !is_numeric($data[$field]) ||
                !is_finite((float) $data[$field])
            ) {
                return 'Please enter both Midterm and Final grades.';
            }

            if ($data[$field] < 0 || $data[$field] > 100) {
                return ucfirst($field) .
                    ' grade must be between 0 and 100.';
            }
        }

        return null;
    }

    /**
     * Calculate grade values for audit logging.
     */
    private function calculateFinalGrade(array $data): array
    {
        $finalGrade = round(
            ($data['midterm'] * 0.50) +
            ($data['final'] * 0.50),
            2
        );

        $conversionGrade = (int) round($finalGrade);

        if ($conversionGrade >= 96) {
            $gradeFigure = 1.00;
        } elseif ($conversionGrade >= 94) {
            $gradeFigure = 1.25;
        } elseif ($conversionGrade >= 91) {
            $gradeFigure = 1.50;
        } elseif ($conversionGrade >= 89) {
            $gradeFigure = 1.75;
        } elseif ($conversionGrade >= 86) {
            $gradeFigure = 2.00;
        } elseif ($conversionGrade >= 83) {
            $gradeFigure = 2.25;
        } elseif ($conversionGrade >= 80) {
            $gradeFigure = 2.50;
        } elseif ($conversionGrade >= 77) {
            $gradeFigure = 2.75;
        } elseif ($conversionGrade >= 75) {
            $gradeFigure = 3.00;
        } else {
            $gradeFigure = 5.00;
        }

        return [
            'midterm' => $data['midterm'],
            'final' => $data['final'],
            'final_grade' => $finalGrade,
            'grade_figure' => $gradeFigure,
            'remarks' => $conversionGrade >= 75
                ? 'PASSED'
                : 'FAILED'
        ];
    }

    /**
     * Report of Grades.
     */
    public function reportOfGrades(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $grades = $this->grade->getAll(
            $this->facultyFilter($roleId)
        );

        $this->view('grades/report-of-grades', [
            'title' => 'Report of Grades',
            'grades' => $grades
        ]);
    }
}
