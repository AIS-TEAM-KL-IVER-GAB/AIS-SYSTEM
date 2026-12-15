
<?php

class AttendanceController extends \BaseController
{
    private \Attendance $attendanceModel;

    public function __construct()
    {
        $this->attendanceModel = new \Attendance();
    }

    /**
     * Check whether the current user may manage attendance.
     */
    private function checkAccess(): array
    {
        \AuthMiddleware::handle();

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (!in_array($roleId, [1, 3, 4], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        if ($userId <= 0) {
            http_response_code(403);
            exit('Invalid user account.');
        }

        return [
            'role_id' => $roleId,
            'user_id' => $userId
        ];
    }

    /**
     * Ensure faculty members can only access their own schedules.
     */
    private function checkScheduleAccess(
        int $scheduleId,
        array $user
    ): bool {
        if ($scheduleId <= 0) {
            return false;
        }

        if (in_array($user['role_id'], [1, 3], true)) {
            return $this->attendanceModel
                ->findClassSchedule($scheduleId) !== null;
        }

        return $this->attendanceModel->facultyOwnsSchedule(
            $scheduleId,
            $user['user_id']
        );
    }

    /**
     * Attendance schedule list.
     */
    public function index(): void
    {
        $user = $this->checkAccess();

        $facultyUserId = $user['role_id'] === 4
            ? $user['user_id']
            : null;

        $schedules = $this->attendanceModel
            ->getClassSchedules($facultyUserId);

        $this->view('attendance/index', [
            'schedules' => $schedules
        ]);
    }

    /**
     * Display students for attendance recording.
     */
    public function take(): void
    {
        $user = $this->checkAccess();

        $scheduleId = (int) ($_GET['schedule_id'] ?? 0);

        if (!$this->checkScheduleAccess($scheduleId, $user)) {
            http_response_code(403);
            exit('Access denied or class schedule not found.');
        }

        $attendanceDate = trim(
            $_GET['date'] ?? date('Y-m-d')
        );

        if (!$this->isValidDate($attendanceDate)) {
            http_response_code(400);
            exit('Invalid attendance date.');
        }

        $schedule = $this->attendanceModel
            ->findClassSchedule($scheduleId);

        $students = $this->attendanceModel
            ->getStudentsByScheduleAndDate(
                $scheduleId,
                $attendanceDate
            );

        $this->view('attendance/take', [
            'schedule' => $schedule,
            'students' => $students,
            'attendanceDate' => $attendanceDate
        ]);
    }

    /**
     * Save attendance records.
     */
    public function store(): void
    {
        $user = $this->checkAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!\Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }

        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);

        if (!$this->checkScheduleAccess($scheduleId, $user)) {
            http_response_code(403);
            exit('Access denied or class schedule not found.');
        }

        $attendanceDate = trim(
            $_POST['attendance_date'] ?? ''
        );

        if (!$this->isValidDate($attendanceDate)) {
            http_response_code(400);
            exit('Invalid attendance date.');
        }

        $submittedAttendance = $_POST['attendance'] ?? [];

        if (!is_array($submittedAttendance) || empty($submittedAttendance)) {
            http_response_code(400);
            exit('No attendance records were submitted.');
        }

        // Only accept enrollment details belonging to this class schedule.
        $students = $this->attendanceModel
            ->getStudentsByScheduleAndDate(
                $scheduleId,
                $attendanceDate
            );

        $allowedEnrollmentDetails = [];

        foreach ($students as $student) {
            $detailId = (int) $student['enrollment_detail_id'];
            $allowedEnrollmentDetails[$detailId] = true;
        }

        $allowedStatuses = [
            'present',
            'absent',
            'late',
            'excused'
        ];

        foreach ($submittedAttendance as $detailId => $record) {
            $detailId = (int) $detailId;

            if (
                $detailId <= 0 ||
                !isset($allowedEnrollmentDetails[$detailId]) ||
                !is_array($record)
            ) {
                http_response_code(400);
                exit('Invalid student attendance information.');
            }

            $status = $record['status'] ?? '';

            if (!in_array($status, $allowedStatuses, true)) {
                http_response_code(400);
                exit('Invalid attendance status.');
            }

            $remarks = trim($record['remarks'] ?? '');

            if (strlen($remarks) > 255) {
                http_response_code(400);
                exit('Remarks must not exceed 255 characters.');
            }

            $saved = $this->attendanceModel->saveAttendance(
                $detailId,
                $attendanceDate,
                $status,
                $remarks !== '' ? $remarks : null
            );

            if (!$saved) {
                http_response_code(500);
                exit('Unable to save attendance. Please try again.');
            }
        }

        header(
            'Location: /AIS/attendance/take?schedule_id=' .
            $scheduleId .
            '&date=' .
            urlencode($attendanceDate)
        );
        exit;
    }

    /**
     * Display attendance history for a schedule.
     */
    public function history(): void
    {
        $user = $this->checkAccess();

        $scheduleId = (int) ($_GET['schedule_id'] ?? 0);

        if (!$this->checkScheduleAccess($scheduleId, $user)) {
            http_response_code(403);
            exit('Access denied or class schedule not found.');
        }

        $schedule = $this->attendanceModel
            ->findClassSchedule($scheduleId);

        $history = $this->attendanceModel
            ->getAttendanceHistory($scheduleId);

        $summary = $this->attendanceModel
            ->getAttendanceSummary($scheduleId);

        $this->view('attendance/history', [
            'schedule' => $schedule,
            'history' => $history,
            'summary' => $summary
        ]);
    }

    /**
     * Validate YYYY-MM-DD dates.
     */
    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }
}
