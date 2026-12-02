<?php

class FinancialReportController extends \BaseController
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

        // School Years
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

        // Filters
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

        // Financial Report Query
        $sql = "SELECT
                    assessments.assessment_id,
                    assessments.total_amount,
                    assessments.assessment_date,
                    assessments.remarks,

                    students.student_number,
                    students.first_name,
                    students.middle_name,
                    students.last_name,

                    programs.program_code,
                    programs.program_name,

                    sections.section_code,
                    sections.year_level,

                    semesters.semester_name,
                    school_years.school_year,

                    COALESCE(payment_summary.total_paid, 0) AS total_paid,

                    (
                        assessments.total_amount -
                        COALESCE(payment_summary.total_paid, 0)
                    ) AS remaining_balance

                FROM assessments

                INNER JOIN enrollments
                    ON assessments.enrollment_id =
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

                INNER JOIN semesters
                    ON enrollments.semester_id =
                       semesters.semester_id

                INNER JOIN school_years
                    ON semesters.school_year_id =
                       school_years.school_year_id

                LEFT JOIN (
                    SELECT
                        assessment_id,
                        SUM(amount_paid) AS total_paid
                    FROM payments
                    GROUP BY assessment_id
                ) AS payment_summary
                    ON assessments.assessment_id =
                       payment_summary.assessment_id

                $where

                ORDER BY students.last_name ASC,
                         students.first_name ASC,
                         assessments.assessment_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $financialRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Financial Summary
        $totalAssessments = count($financialRecords);
        $totalAssessed = 0;
        $totalCollected = 0;
        $totalBalance = 0;

        $paidCount = 0;
        $partialCount = 0;
        $unpaidCount = 0;

        foreach ($financialRecords as $record) {

            $assessed = (float) $record['total_amount'];
            $paid = (float) $record['total_paid'];
            $balance = (float) $record['remaining_balance'];

            $totalAssessed += $assessed;
            $totalCollected += $paid;
            $totalBalance += max(0, $balance);

            if ($balance <= 0) {
                $paidCount++;
            } elseif ($paid > 0) {
                $partialCount++;
            } else {
                $unpaidCount++;
            }
        }

        // Load View
        $this->view('reports/financial', [
            'title' => 'Financial Report',

            'schoolYears' => $schoolYears,
            'semesters' => $semesters,
            'programs' => $programs,

            'financialRecords' => $financialRecords,

            'totalAssessments' => $totalAssessments,
            'totalAssessed' => $totalAssessed,
            'totalCollected' => $totalCollected,
            'totalBalance' => $totalBalance,

            'paidCount' => $paidCount,
            'partialCount' => $partialCount,
            'unpaidCount' => $unpaidCount,

            'selectedSchoolYear' => $schoolYearId,
            'selectedSemester' => $semesterId,
            'selectedProgram' => $programId
        ]);
    }
}