
<?php

class GradeReportController extends \BaseController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Validate the logged-in user's role.
     */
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

    /**
     * Safely read an integer GET filter.
     */
    private function getFilter(string $field): int
    {
        $value = $_GET[$field] ?? '0';

        if (!is_string($value) && !is_int($value)) {
            http_response_code(400);
            exit('Invalid report filter.');
        }

        $value = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($value === false || $value < 0) {
            http_response_code(400);
            exit('Invalid report filter.');
        }

        return $value;
    }

    /**
     * Display grade report.
     */
    public function index(): void
    {
        $roleId = $this->requireRoles([1, 3, 4]);

        $userId = null;

        if ($roleId === 4) {
            $userId = filter_var(
                $_SESSION['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($userId === false || $userId <= 0) {
                http_response_code(403);
                exit('Invalid user session.');
            }
        }

        $schoolYearId = $this->getFilter('school_year_id');
        $semesterId = $this->getFilter('semester_id');
        $programId = $this->getFilter('program_id');

        /*
         * Load school years.
         */
        $schoolYears = $this->db->query(
            "SELECT
                school_year_id,
                school_year
             FROM school_years
             ORDER BY school_year_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Load semesters.
         */
        $semesters = $this->db->query(
            "SELECT
                semester_id,
                semester_name,
                school_year_id
             FROM semesters
             ORDER BY semester_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Load active programs.
         *
         * Faculty only receives program options connected
         * to their assigned class schedules.
         */
        $programSql = "
            SELECT DISTINCT
                p.program_id,
                p.program_code,
                p.program_name

            FROM programs p
        ";

        $programParams = [];

        if ($roleId === 4) {
            $programSql .= "
                INNER JOIN sections sec
                    ON sec.program_id = p.program_id

                INNER JOIN class_schedules cs
                    ON cs.section_id = sec.section_id

                INNER JOIN faculty f
                    ON f.faculty_id = cs.faculty_id

                WHERE p.program_status = 'active'
                  AND f.user_id = ?
            ";

            $programParams[] = $userId;
        } else {
            $programSql .= "
                WHERE p.program_status = 'active'
            ";
        }

        $programSql .= "
            ORDER BY p.program_name ASC
        ";

        $programStmt = $this->db->prepare($programSql);
        $programStmt->execute($programParams);

        $programs = $programStmt->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Build report filters.
         */
        $conditions = [
            "enrollments.enrollment_status = 'Approved'",
            "grades.submission_status = 'Approved'"
        ];

        $params = [];

        if ($schoolYearId > 0) {
            $conditions[] = "
                semesters.school_year_id = ?
            ";

            $params[] = $schoolYearId;
        }

        if ($semesterId > 0) {
            $conditions[] = "
                enrollments.semester_id = ?
            ";

            $params[] = $semesterId;
        }

        if ($programId > 0) {
            $conditions[] = "
                sections.program_id = ?
            ";

            $params[] = $programId;
        }

        /*
         * Faculty ownership restriction.
         *
         * The faculty member can only view grades for
         * subjects assigned through class_schedules.
         */
        if ($roleId === 4) {
            $conditions[] = "
                EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = enrollments.section_id
                      AND cs.subject_id =
                          enrollment_details.subject_id
                )
            ";

            $params[] = $userId;
        }

        $where = 'WHERE ' . implode(' AND ', $conditions);

        /*
         * Grade report query.
         */
        $sql = "
            SELECT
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

            ORDER BY
                students.last_name ASC,
                students.first_name ASC,
                subjects.subject_code ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Calculate report summary.
         */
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

        /*
         * Load report view.
         */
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
