<?php

class EnrollmentAnalyticsController extends \BaseController
{
    private PDO $db;

    public function __construct()
    {
        \AuthMiddleware::handle();
        $this->db = \Database::connect();
    }

    public function index(): void
    {
        // Total Enrollment
        $totalEnrollments = (int) $this->db->query(
            "SELECT COUNT(*) FROM enrollments"
        )->fetchColumn();

        // Approved Enrollment
        $approvedEnrollments = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM enrollments
             WHERE enrollment_status = 'approved'"
        )->fetchColumn();

        // Pending Enrollment
        $pendingEnrollments = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM enrollments
             WHERE enrollment_status = 'pending'"
        )->fetchColumn();

        // Rejected Enrollment
        $rejectedEnrollments = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM enrollments
             WHERE enrollment_status = 'rejected'"
        )->fetchColumn();

        // Cancelled Enrollment
        $cancelledEnrollments = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM enrollments
             WHERE enrollment_status = 'cancelled'"
        )->fetchColumn();

        // Enrollment per Program
        $programAnalytics = $this->db->query(
            "SELECT
                programs.program_code,
                programs.program_name,
                COUNT(enrollments.enrollment_id) AS total_enrollments

             FROM programs

             LEFT JOIN sections
                ON programs.program_id = sections.program_id

             LEFT JOIN enrollments
                ON sections.section_id = enrollments.section_id

             GROUP BY
                programs.program_id,
                programs.program_code,
                programs.program_name

             ORDER BY total_enrollments DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Enrollment per Year Level
        $yearLevelAnalytics = $this->db->query(
            "SELECT
                sections.year_level,
                COUNT(enrollments.enrollment_id) AS total_enrollments

             FROM sections

             LEFT JOIN enrollments
                ON sections.section_id = enrollments.section_id

             GROUP BY sections.year_level

             ORDER BY sections.year_level ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Enrollment per School Year
        $schoolYearAnalytics = $this->db->query(
            "SELECT
                school_years.school_year,
                COUNT(enrollments.enrollment_id) AS total_enrollments

             FROM school_years

             LEFT JOIN sections
                ON school_years.school_year_id =
                   sections.school_year_id

             LEFT JOIN enrollments
                ON sections.section_id = enrollments.section_id

             GROUP BY
                school_years.school_year_id,
                school_years.school_year

             ORDER BY school_years.school_year_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Enrollment per Semester
        $semesterAnalytics = $this->db->query(
            "SELECT
                semesters.semester_name,
                school_years.school_year,
                COUNT(enrollments.enrollment_id) AS total_enrollments

             FROM semesters

             INNER JOIN school_years
                ON semesters.school_year_id =
                   school_years.school_year_id

             LEFT JOIN sections
                ON semesters.semester_id =
                   sections.semester_id

             LEFT JOIN enrollments
                ON sections.section_id =
                   enrollments.section_id

             GROUP BY
                semesters.semester_id,
                semesters.semester_name,
                school_years.school_year

             ORDER BY semesters.semester_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Load View
        $this->view('reports/analytics', [
            'title' => 'Academic / Enrollment Analytics',

            'totalEnrollments' => $totalEnrollments,
            'approvedEnrollments' => $approvedEnrollments,
            'pendingEnrollments' => $pendingEnrollments,
            'rejectedEnrollments' => $rejectedEnrollments,
            'cancelledEnrollments' => $cancelledEnrollments,

            'programAnalytics' => $programAnalytics,
            'yearLevelAnalytics' => $yearLevelAnalytics,
            'schoolYearAnalytics' => $schoolYearAnalytics,
            'semesterAnalytics' => $semesterAnalytics
        ]);
    }
}