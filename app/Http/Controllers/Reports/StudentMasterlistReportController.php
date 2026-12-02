
<?php

class StudentMasterlistReportController extends \BaseController
{
    private PDO $db;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->db = \Database::connect();
    }

    public function index(): void
    {
        $programId = (int) ($_GET['program_id'] ?? 0);
        $yearLevel = trim($_GET['year_level'] ?? '');
        $status = trim($_GET['student_status'] ?? '');

        // Get active programs
        $programs = $this->db->query(
            "SELECT program_id, program_code, program_name
             FROM programs
             WHERE program_status = 'active'
             ORDER BY program_name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Validate year level
        $allowedYearLevels = ['1', '2', '3', '4', '5'];

        if (!in_array($yearLevel, $allowedYearLevels, true)) {
            $yearLevel = '';
        }

        // Validate student status
        $allowedStatuses = [
            'regular',
            'irregular',
            'graduated',
            'transferred',
            'inactive'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        // Build filters
        $conditions = [];
        $params = [];

        if ($programId > 0) {
            $conditions[] = "students.program_id = ?";
            $params[] = $programId;
        }

        if ($status !== '') {
            $conditions[] = "students.student_status = ?";
            $params[] = $status;
        }

        if ($yearLevel !== '') {
            $conditions[] = "sections.year_level = ?";
            $params[] = $yearLevel;
        }

        $where = '';

        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        // Get student masterlist
        $sql = "SELECT DISTINCT
                    students.student_id,
                    students.student_number,
                    students.first_name,
                    students.middle_name,
                    students.last_name,
                    students.email,
                    students.contact_number,
                    students.student_status,
                    programs.program_code,
                    programs.program_name,
                    sections.year_level,
                    sections.section_code

                FROM students

                INNER JOIN programs
                    ON students.program_id = programs.program_id

                LEFT JOIN enrollments
                    ON students.student_id = enrollments.student_id
                    AND enrollments.enrollment_status = 'approved'

                LEFT JOIN sections
                    ON enrollments.section_id = sections.section_id

                $where

                ORDER BY students.last_name ASC,
                         students.first_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Student totals
        $totalStudents = count($students);

        // Load view
        $this->view('reports/masterlist', [
            'title' => 'Student Masterlist Report',
            'programs' => $programs,
            'students' => $students,
            'totalStudents' => $totalStudents,
            'selectedProgram' => $programId,
            'selectedYearLevel' => $yearLevel,
            'selectedStatus' => $status
        ]);
    }
}
