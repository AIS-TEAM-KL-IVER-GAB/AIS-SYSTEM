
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
        \AuthMiddleware::handle(4);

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
