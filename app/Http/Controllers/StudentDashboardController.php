<?php

class StudentPortalController extends \BaseController
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function dashboard(): void
    {
        \AuthMiddleware::handle();

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        // Role 5 = Student
        if ($roleId !== 5 || $userId <= 0) {
            http_response_code(403);
            echo 'Access denied. Student account required.';
            return;
        }

        $profileStmt = $this->db->prepare("
            SELECT
                s.student_id,
                s.user_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.year_level,
                s.phone_number,
                s.photo_url,
                u.email,
                p.program_code,
                p.program_name,
                d.department_code,
                d.department_name
            FROM students s
            INNER JOIN users u
                ON u.user_id = s.user_id
            LEFT JOIN programs p
                ON p.program_id = s.program_id
            LEFT JOIN departments d
                ON d.department_id = p.department_id
            WHERE s.user_id = :user_id
            LIMIT 1
        ");
        $profileStmt->execute([':user_id' => $userId]);
        $student = $profileStmt->fetch(\PDO::FETCH_ASSOC);

        if (!$student) {
            http_response_code(404);
            echo 'Student profile not found.';
            return;
        }

        $lastName = trim((string) ($student['last_name'] ?? ''));
        $firstName = trim((string) ($student['first_name'] ?? ''));
        $middleName = trim((string) ($student['middle_name'] ?? ''));
        $nameParts = [];
        if ($lastName !== '' && $firstName !== '') {
            $nameParts[] = "{$lastName}, {$firstName}";
        } elseif ($lastName !== '') {
            $nameParts[] = $lastName;
        } elseif ($firstName !== '') {
            $nameParts[] = $firstName;
        }
        if ($middleName !== '') {
            $nameParts[] = $middleName;
        }
        $student['full_name'] = implode(' ', $nameParts);

        $yearLevel = (int) ($student['year_level'] ?? 0);
        $deptProgYr = array_filter([
            trim((string) ($student['department_code'] ?? '')),
            trim((string) ($student['program_code'] ?? '')),
            $yearLevel > 0 ? "YEAR {$yearLevel}" : '',
        ], static fn(string $v): bool => $v !== '');
        $student['dept_program_year'] = implode(' / ', $deptProgYr);

        $studentId = (int) $student['student_id'];

        $historyStmt = $this->db->prepare("
            SELECT
                e.enrollment_id,
                e.school_year_id,
                e.semester_id,
                e.enrollment_status,
                e.date_enlisted,
                e.date_enrolled,
                sy.school_year,
                sem.semester_name
            FROM enrollments e
            INNER JOIN school_years sy
                ON sy.school_year_id = e.school_year_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            WHERE e.student_id = :student_id
            ORDER BY sy.school_year DESC, sem.semester_id DESC, e.enrollment_id DESC
        ");
        $historyStmt->execute([':student_id' => $studentId]);
        $enrollmentHistory = $historyStmt->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($enrollmentHistory as &$row) {
            $sy = trim((string) ($row['school_year'] ?? ''));
            $sem = trim((string) ($row['semester_name'] ?? ''));
            $row['term_label'] = trim("{$sy}, {$sem}", ', ');
            $row['enrollment_status'] = $this->formatEnrollmentStatus(
                (string) ($row['enrollment_status'] ?? '')
            );
        }
        unset($row);

        $activeTerm = $this->db->query("
            SELECT
                sem.semester_id,
                sem.semester_name,
                sy.school_year_id,
                sy.school_year
            FROM semesters sem
            INNER JOIN school_years sy
                ON sy.school_year_id = sem.school_year_id
            ORDER BY
                CASE
                    WHEN LOWER(COALESCE(sem.status, '')) IN ('active', 'current', 'open') THEN 0
                    WHEN LOWER(COALESCE(sy.status, '')) IN ('active', 'current', 'open') THEN 1
                    ELSE 2
                END,
                sy.school_year DESC,
                sem.semester_id DESC
            LIMIT 1
        ")->fetch(\PDO::FETCH_ASSOC);

        $schoolYearId = isset($activeTerm['school_year_id']) ? (int) $activeTerm['school_year_id'] : 0;
        $semesterId = isset($activeTerm['semester_id']) ? (int) $activeTerm['semester_id'] : 0;
        $activeTermLabel = trim(
            trim((string) ($activeTerm['school_year'] ?? '')) . ', ' .
            trim((string) ($activeTerm['semester_name'] ?? '')),
            ', '
        );
        if ($activeTermLabel === '') {
            $activeTermLabel = 'Current Term';
        }

        $clearanceItems = [];
        if ($schoolYearId > 0 && $semesterId > 0) {
            $clearanceStmt = $this->db->prepare("
                SELECT
                    co.clearance_office_id,
                    co.office_name,
                    co.room_location,
                    COALESCE(sc.status, 'not_yet_cleared') AS status,
                    sc.remarks,
                    sc.cleared_at
                FROM clearance_offices co
                LEFT JOIN student_clearances sc
                    ON sc.clearance_office_id = co.clearance_office_id
                    AND sc.student_id = :student_id
                    AND sc.school_year_id = :school_year_id
                    AND sc.semester_id = :semester_id
                WHERE co.is_active = 1
                ORDER BY co.sort_order ASC, co.clearance_office_id ASC
            ");
            $clearanceStmt->execute([
                ':student_id'     => $studentId,
                ':school_year_id' => $schoolYearId,
                ':semester_id'    => $semesterId,
            ]);
            $clearanceItems = $clearanceStmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($clearanceItems as &$item) {
                $item['location'] = trim((string) ($item['room_location'] ?? ''));
                $item['status'] = $this->formatClearanceStatus(
                    (string) ($item['status'] ?? 'not_yet_cleared')
                );
            }
            unset($item);
        }

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->view('student/dashboard', [
            'title'             => 'Dashboard',
            'student'           => $student,
            'enrollmentHistory' => $enrollmentHistory,
            'clearanceItems'    => $clearanceItems,
            'activeTermLabel'   => $activeTermLabel,
            'flashSuccess'      => $flashSuccess,
            'flashError'        => $flashError,
        ]);
    }

    public function profile(): void
    {
        \AuthMiddleware::handle();
        $this->dashboard();
    }

    public function updateProfile(): void
    {
        \AuthMiddleware::handle();
        $_SESSION['flash_error'] = 'Profile update action is not yet implemented.';
        header('Location: /student-portal/profile');
        exit;
    }

    public function enrollments(): void
    {
        \AuthMiddleware::handle();
        $this->dashboard();
    }

    public function applyForEnrollment(): void
    {
        \AuthMiddleware::handle();
        $_SESSION['flash_error'] = 'Enrollment application action is not yet implemented.';
        header('Location: /student-portal/enrollments');
        exit;
    }

    public function reuploadDocument(): void
    {
        \AuthMiddleware::handle();
        $_SESSION['flash_error'] = 'Document reupload action is not yet implemented.';
        header('Location: /student-portal/profile');
        exit;
    }

    public function grades(): void
    {
        \AuthMiddleware::handle();
        $this->view('student/grades', ['title' => 'My Grades']);
    }

    public function viewApplicantDocument(): void
    {
        \AuthMiddleware::handle();
        http_response_code(404);
        echo 'Document preview not available.';
    }

    public function downloadApplicantDocument(): void
    {
        \AuthMiddleware::handle();
        http_response_code(404);
        echo 'Document download not available.';
    }

    public function assessments(): void
    {
        \AuthMiddleware::handle();
        $this->view('student/assessment', ['title' => 'My Assessment']);
    }

    public function payments(): void
    {
        \AuthMiddleware::handle();
        $this->view('student/payments', ['title' => 'My Payments']);
    }

    public function classSchedule(): void
    {
        \AuthMiddleware::handle();
        $this->view('student/class-schedule', ['title' => 'My Class Schedule']);
    }

    private function formatEnrollmentStatus(string $raw): string
    {
        $normalized = strtolower(trim($raw));
        if ($normalized === '') {
            return 'Not Enlisted';
        }

        return match ($normalized) {
            'for_enlistment', 'for enlistment'                        => 'For Enlistment',
            'enlisted_for_scheduling', 'enlisted, for scheduling'    => 'Enlisted, For Scheduling',
            'scheduled'                                               => 'Scheduled',
            'officially_enrolled', 'officially enrolled', 'approved' => 'Officially Enrolled',
            'will_not_enroll', 'will not enroll'                      => 'Will Not Enroll',
            'not_enlisted', 'not enlisted'                            => 'Not Enlisted',
            default                                                   => ucwords(str_replace('_', ' ', $normalized)),
        };
    }

    private function formatClearanceStatus(string $raw): string
    {
        $normalized = strtolower(trim($raw));

        return match ($normalized) {
            'cleared'                                       => 'Cleared',
            'not_yet_cleared', 'not yet cleared', 'pending' => 'Not Yet Cleared',
            default                                         => ucwords(str_replace('_', ' ', $normalized)),
        };
    }
}