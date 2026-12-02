
<?php

class FacultyStudentsController extends \BaseController
{
    private \Enrollment $enrollmentModel;

    public function __construct()
    {
        $this->enrollmentModel = new \Enrollment();
    }

    /*
    |--------------------------------------------------------------------------
    | FACULTY ACCESS
    |--------------------------------------------------------------------------
    */

    private function checkFacultyAccess(): int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (
            !isset($_SESSION['user_id']) ||
            !isset($_SESSION['role_id']) ||
            (int) $_SESSION['role_id'] !== 4
        ) {
            http_response_code(403);
            exit('Access denied. Faculty account required.');
        }

        return (int) $_SESSION['user_id'];
    }

    /*
    |--------------------------------------------------------------------------
    | MY STUDENTS
    |--------------------------------------------------------------------------
    */

    public function index(): void
    {
        $userId = $this->checkFacultyAccess();

        $students = $this->enrollmentModel
            ->getStudentsByFacultyUserId($userId);

        $this->view('faculty/my_students', [
            'students' => $students
        ]);
    }
}
