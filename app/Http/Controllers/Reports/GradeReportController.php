
<?php

class GradeReportController extends \BaseController
{
    private PDO $db;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->db = \Database::connect();
    }

    public function index(): void
    {
        $schoolYearId = (int) ($_GET['school_year_id'] ?? 0);
        $semesterId = (int) ($_GET['semester_id'] ?? 0);
        $programId = (int) ($_GET['program_id'] ?? 0);

        // School years
        $schoolYears = $this->db->query(
            "SELECT school_year_id, school_year
             FROM school_years
             ORDER BY school_year_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Semesters
        $semesters = $this->db->query(
            "SELECT semester_id, semester_name, school_year_id
             FROM semesters
             ORDER BY semester_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Programs
        $programs = $this->db->query(
            "SELECT program_id, program_code, program_name
             FROM programs
             WHERE program_status = 'active'
             ORDER BY program_name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Build filters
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

        $where = '';

        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        // Grade report query
        $sql = "SELECT
                    students.student_number,
                    students.first_name,
                    students.middle_name,
                    students.last_name,

                    programs.program_code,
                    programs.program_name,

                    sections.section_code,
                    sections.year_level,

                    subjects.subject_code,
                    subjects.subject_name,
                    subjects.units,

                    semesters.semester_name,
                    school_years.school_year,

                    grades.prelim,
                    grades.midterm,
                    grades.final,
                    grades.final_grade,
                    grades.grade_figure,
                    grades.remarks,
                    grades.encoded_at

                FROM grades

                INNER JOIN enrollment_details
                    ON grades.enrollment_detail_id =
                       enrollment_details.enrollment_detail_id

                INNER JOIN enrollments
                    ON enrollment_details.enrollment_id =
                       enrollments.enrollment_id

                INNER JOIN students
                    ON enrollments.student_id =
                       students.student_id

                INNER JOIN sections
                    ON enrollments.section_id =
                       sections.section_id

                INNER JOIN programs
                    ON sections.program_id =
                       programs.program_id

                INNER JOIN subjects
                    ON enrollment_details.subject_id =
                       subjects.subject_id

                INNER JOIN semesters
                    ON enrollments.semester_id =
                       semesters.semester_id

                INNER JOIN school_years
                    ON semesters.school_year_id =
                       school_years.school_year_id

                $where

                ORDER BY students.last_name ASC,
                         students.first_name ASC,
                         subjects.subject_code ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Summary
        $totalRecords = count($grades);

        $gradedRecords = 0;
        $passedRecords = 0;
        $failedRecords = 0;

        foreach ($grades as $grade) {
            if ($grade['final_grade'] !== null) {
                $gradedRecords++;

                if (
                    $grade['remarks'] !== null &&
                    stripos($grade['remarks'], 'fail') !== false
                ) {
                    $failedRecords++;
                } else {
                    $passedRecords++;
                }
            }
        }

        // Load view
        $this->view('reports/grades', [
            'title' => 'Grade Report',
            'schoolYears' => $schoolYears,
            'semesters' => $semesters,
            'programs' => $programs,
            'grades' => $grades,
            'totalRecords' => $totalRecords,
            'gradedRecords' => $gradedRecords,
            'passedRecords' => $passedRecords,
            'failedRecords' => $failedRecords,
            'selectedSchoolYear' => $schoolYearId,
            'selectedSemester' => $semesterId,
            'selectedProgram' => $programId
        ]);
    }
}
