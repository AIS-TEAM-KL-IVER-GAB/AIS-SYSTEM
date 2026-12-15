
<?php

class EnrollmentReportController extends \BaseController
{
    private PDO $db;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->db = \Database::connect();
    }

    public function index(): void
    {
        // Get filter values
        $schoolYearId = (int) ($_GET['school_year_id'] ?? 0);
        $semesterId   = (int) ($_GET['semester_id'] ?? 0);
        $programId    = (int) ($_GET['program_id'] ?? 0);
        $status       = trim($_GET['status'] ?? '');

        // Allowed enrollment statuses
        $allowedStatuses = [
            'pending',
            'approved',
            'rejected',
            'cancelled'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        // Get school years
        $schoolYears = $this->db->query(
            "SELECT school_year_id, school_year
             FROM school_years
             ORDER BY school_year_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Get semesters
        $semesters = $this->db->query(
            "SELECT semester_id, semester_name, school_year_id
             FROM semesters
             ORDER BY semester_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Get programs
        $programs = $this->db->query(
            "SELECT program_id, program_code, program_name
             FROM programs
             WHERE program_status = 'active'
             ORDER BY program_name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Build report filters
        $conditions = [];
        $params = [];

        if ($schoolYearId > 0) {
            $conditions[] = "semesters.school_year_id = ?";
            $params[] = $schoolYearId;
        }

        if ($semesterId > 0) {
            $conditions[] = "enrollments.semester_id = ?";
            $params[] = $semesterId;
        }

        if ($programId > 0) {
            $conditions[] = "sections.program_id = ?";
            $params[] = $programId;
        }

        if ($status !== '') {
            $conditions[] = "enrollments.enrollment_status = ?";
            $params[] = $status;
        }

        $where = '';

        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        // Get enrollment report
        $sql = "SELECT
                    enrollments.enrollment_id,
                    enrollments.enrollment_date,
                    enrollments.enrollment_status,

                    students.student_number,
                    students.first_name,
                    students.middle_name,
                    students.last_name,

                    sections.section_code,
                    sections.year_level,

                    programs.program_code,
                    programs.program_name,

                    semesters.semester_name,
                    school_years.school_year

                FROM enrollments

                INNER JOIN students
                    ON enrollments.student_id = students.student_id

                INNER JOIN sections
                    ON enrollments.section_id = sections.section_id

                INNER JOIN programs
                    ON sections.program_id = programs.program_id

                INNER JOIN semesters
                    ON enrollments.semester_id = semesters.semester_id

                INNER JOIN school_years
                    ON semesters.school_year_id = school_years.school_year_id

                $where

                ORDER BY enrollments.enrollment_date DESC,
                         students.last_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate summary totals
        $totalEnrollments = count($enrollments);

        $approved = 0;
        $pending = 0;
        $rejected = 0;
        $cancelled = 0;

        foreach ($enrollments as $enrollment) {
            switch ($enrollment['enrollment_status']) {
                case 'approved':
                    $approved++;
                    break;

                case 'pending':
                    $pending++;
                    break;

                case 'rejected':
                    $rejected++;
                    break;

                case 'cancelled':
                    $cancelled++;
                    break;
            }
        }

        // Load report view
        $this->view('reports/enrollment', [
            'title' => 'Student Enrollment Report',
            'schoolYears' => $schoolYears,
            'semesters' => $semesters,
            'programs' => $programs,
            'enrollments' => $enrollments,
            'totalEnrollments' => $totalEnrollments,
            'approved' => $approved,
            'pending' => $pending,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
            'selectedSchoolYear' => $schoolYearId,
            'selectedSemester' => $semesterId,
            'selectedProgram' => $programId,
            'selectedStatus' => $status
        ]);
    }
}
