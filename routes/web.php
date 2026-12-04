
<?php

$router = new \Router();

// ==========================================
// CONTROLLER INSTANCES
// ==========================================

$homeController = new \HomeController();
$authController = new \AuthController();
$applicantRegistrationController = new \ApplicantRegistrationController();
$dashboardController = new \DashboardController();

$studentController = new \StudentController();
$studentPortalController = new \StudentPortalController();
$departmentController = new \DepartmentController();
$programController = new \ProgramController();
$subjectController = new \SubjectController();
$curriculumController = new \CurriculumController();


$applicantPortalController = new \ApplicantPortalController();
$applicantProfileController = new \ApplicantProfileController();
$applicantApplicationController = new \ApplicantApplicationController();
$applicantDocumentController = new \ApplicantDocumentController();

$classScheduleController = new \ClassScheduleController();
$academicCalendarController = new \AcademicCalendarController();
$gradeController = new \GradeController();
$facultyStudentsController = new \FacultyStudentsController();

$assessmentController = new \AssessmentController();
$paymentController = new \PaymentController();
$receiptController = new \ReceiptController();
$balanceMonitoringController = new \BalanceMonitoringController();
$paymentHistoryController = new \PaymentHistoryController();


// ==========================================
// CENTRALIZED ROLE PROTECTION
// ==========================================

$registerGet = function (
    string $path,
    array $allowedRoles,
    callable $action
) use ($router): void {

    $router->get($path, function () use ($allowedRoles, $action) {
        \RoleMiddleware::handle($allowedRoles);
        $action();
    });
};

$registerPost = function (
    string $path,
    array $allowedRoles,
    callable $action
) use ($router): void {

    $router->post($path, function () use ($allowedRoles, $action) {
        \RoleMiddleware::handle($allowedRoles);
        $action();
    });
};

$registerGet('/applicant-portal', [7], function () use ($applicantPortalController) {
    $applicantPortalController->index();
});

// APPLICANT PERSONAL INFORMATION

$registerGet('/applicant-portal/profile', [7], function () use ($applicantProfileController) {
    $applicantProfileController->edit();
});

$registerPost('/applicant-portal/profile/update', [7], function () use ($applicantProfileController) {
    $applicantProfileController->update();
});

// ==========================================
// PUBLIC ROUTES
// ==========================================

$router->get('/', function () use ($homeController) {
    $homeController->index();
});

$router->get('/about', function () use ($homeController) {
    $homeController->about();
});

$router->get('/login', function () use ($authController) {
    $authController->login();
});

$router->post('/login', function () use ($authController) {
    $authController->login();
});

// Applicant Registration
$router->get('/register', function () use ($applicantRegistrationController) {
    $applicantRegistrationController->register();
});

$router->post('/register', function () use ($applicantRegistrationController) {
    $applicantRegistrationController->register();
});

// ==========================================
// DASHBOARD
// ALL AUTHENTICATED ROLES
// ==========================================

$registerGet('/dashboard', [1, 2, 3, 4, 5, 6], function () use ($dashboardController) {
    $dashboardController->index();
});

$router->post('/logout', function () use ($authController) {
    \AuthMiddleware::handle();
    $authController->logout();
});

// ==========================================
// USER MANAGEMENT
// SUPER ADMINISTRATOR ONLY
// ROLE ID: 1
// ==========================================

$registerGet('/users', [1], function () {
    (new \UserController())->index();
});

$registerGet('/users/create', [1], function () {
    (new \UserController())->create();
});

$registerPost('/users/store', [1], function () {
    (new \UserController())->store();
});

$registerGet('/users/edit', [1], function () {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        exit('Invalid user ID.');
    }

    (new \UserController())->edit($id);
});

$registerPost('/users/update', [1], function () {
    (new \UserController())->update();
});

$registerPost('/users/deactivate', [1], function () {
    (new \UserController())->deactivate();
});

// ==========================================
// STUDENT MANAGEMENT
// ROLE IDs: 1, 2
// ==========================================

$registerGet('/students', [1, 2], function () use ($studentController) {
    $studentController->index();
});

$registerGet('/students/create', [1, 2], function () use ($studentController) {
    $studentController->create();
});

$registerPost('/students/store', [1, 2], function () use ($studentController) {
    $studentController->store();
});

$registerGet('/students/show', [1, 2], function () use ($studentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/students');
        exit;
    }

    $studentController->show($id);
});

$registerGet('/students/edit', [1, 2], function () use ($studentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/students');
        exit;
    }

    $studentController->edit($id);
});

$registerPost('/students/update', [1, 2], function () use ($studentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/students');
        exit;
    }

    $studentController->update($id);
});

$registerPost('/students/delete', [1, 2], function () use ($studentController) {
    $id = (int) ($_POST['student_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/students');
        exit;
    }

    $studentController->delete($id);
});

// ==========================================
// DEPARTMENT MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/departments', [1, 3], function () use ($departmentController) {
    $departmentController->index();
});

$registerGet('/departments/create', [1, 3], function () use ($departmentController) {
    $departmentController->create();
});

$registerPost('/departments/store', [1, 3], function () use ($departmentController) {
    $departmentController->store();
});

$registerGet('/departments/edit', [1, 3], function () use ($departmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/departments');
        exit;
    }

    $departmentController->edit($id);
});

$registerPost('/departments/update', [1, 3], function () use ($departmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/departments');
        exit;
    }

    $departmentController->update($id);
});

$registerPost('/departments/delete', [1, 3], function () use ($departmentController) {
    $id = (int) ($_POST['department_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/departments');
        exit;
    }

    $departmentController->delete($id);
});

// ==========================================
// PROGRAM MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/programs', [1, 3], function () use ($programController) {
    $programController->index();
});

$registerGet('/programs/create', [1, 3], function () use ($programController) {
    $programController->create();
});

$registerPost('/programs/store', [1, 3], function () use ($programController) {
    $programController->store();
});

$registerGet('/programs/edit', [1, 3], function () use ($programController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/programs');
        exit;
    }

    $programController->edit($id);
});

$registerPost('/programs/update', [1, 3], function () use ($programController) {
    $id = (int) ($_POST['program_id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/programs');
        exit;
    }

    $programController->update($id);
});

$registerPost('/programs/delete', [1, 3], function () use ($programController) {
    $id = (int) ($_POST['program_id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/programs');
        exit;
    }

    $programController->delete($id);
});

// ==========================================
// SUBJECT MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/subjects', [1, 3], function () use ($subjectController) {
    $subjectController->index();
});

$registerGet('/subjects/create', [1, 3], function () use ($subjectController) {
    $subjectController->create();
});

$registerPost('/subjects/store', [1, 3], function () use ($subjectController) {
    $subjectController->store();
});

$registerGet('/subjects/edit', [1, 3], function () use ($subjectController) {
    $subjectController->edit();
});

$registerPost('/subjects/update', [1, 3], function () use ($subjectController) {
    $subjectController->update();
});

$registerPost('/subjects/delete', [1, 3], function () use ($subjectController) {
    $subjectController->delete();
});

// ==========================================
// ENROLLMENT MANAGEMENT
// ROLE IDs: 1, 2
// ==========================================

$registerGet('/enrollments', [1, 2], function () {
    (new \EnrollmentController())->index();
});

$registerGet('/enrollments/create', [1, 2], function () {
    (new \EnrollmentController())->create();
});

$registerPost('/enrollments/store', [1, 2], function () {
    (new \EnrollmentController())->store();
});

$registerGet('/enrollments/show', [1, 2], function () {
    (new \EnrollmentController())->show();
});

$registerPost('/enrollments/update-status', [1, 2], function () {
    (new \EnrollmentController())->updateStatus();
});

$registerGet('/enrollments/edit', [1, 2], function () {
    (new \EnrollmentController())->edit();
});

$registerPost('/enrollments/update', [1, 2], function () {
    (new \EnrollmentController())->update();
});

// ==========================================
// SECTION MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/sections', [1, 3], function () {
    (new \SectionController())->index();
});

$registerGet('/sections/create', [1, 3], function () {
    (new \SectionController())->create();
});

$registerPost('/sections/store', [1, 3], function () {
    (new \SectionController())->store();
});

$registerGet('/sections/edit', [1, 3], function () {
    (new \SectionController())->edit();
});

$registerPost('/sections/update', [1, 3], function () {
    (new \SectionController())->update();
});

$registerPost('/sections/delete', [1, 3], function () {
    (new \SectionController())->delete();
});

// ==========================================
// CURRICULUM MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/curriculum', [1, 3], function () use ($curriculumController) {
    $curriculumController->index();
});

$registerGet('/curriculum/create', [1, 3], function () use ($curriculumController) {
    $curriculumController->create();
});

$registerPost('/curriculum/store', [1, 3], function () use ($curriculumController) {
    $curriculumController->store();
});

$registerGet('/curriculum/edit', [1, 3], function () use ($curriculumController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/curriculum');
        exit;
    }

    $curriculumController->edit($id);
});

$registerPost('/curriculum/update', [1, 3], function () use ($curriculumController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/curriculum');
        exit;
    }

    $curriculumController->update($id);
});

$registerPost('/curriculum/delete', [1, 3], function () use ($curriculumController) {
    $id = (int) ($_POST['curriculum_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/curriculum');
        exit;
    }

    $curriculumController->delete($id);
});

// ==========================================
// CLASS SCHEDULING MANAGEMENT
// ROLE IDs: 1, 3, 4
// ==========================================

$registerGet('/class-schedules', [1, 3, 4], function () use ($classScheduleController) {
    $classScheduleController->index();
});

$registerGet('/class-schedules/create', [1, 3], function () use ($classScheduleController) {
    $classScheduleController->create();
});

$registerPost('/class-schedules/store', [1, 3], function () use ($classScheduleController) {
    $classScheduleController->store();
});

$registerGet('/class-schedules/edit', [1, 3], function () use ($classScheduleController) {
    $classScheduleController->edit();
});

$registerPost('/class-schedules/update', [1, 3], function () use ($classScheduleController) {
    $classScheduleController->update();
});

$registerPost('/class-schedules/delete', [1, 3], function () use ($classScheduleController) {
    $classScheduleController->delete();
});

// ==========================================
// ACADEMIC CALENDAR MANAGEMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/academic-calendar', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->index();
});

$registerGet('/academic-calendar/create', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->create();
});

$registerPost('/academic-calendar/store', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->store();
});

$registerGet('/academic-calendar/edit', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->edit();
});

$registerPost('/academic-calendar/update', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->update();
});

$registerPost('/academic-calendar/delete', [1, 3], function () use ($academicCalendarController) {
    $academicCalendarController->delete();
});

// ==========================================
// GRADE MANAGEMENT
// ROLE IDs: 1, 3, 4
// ==========================================

$registerGet('/grades', [1, 3, 4], function () use ($gradeController) {
    $gradeController->index();
});

$registerGet('/grades/create', [1, 3, 4], function () use ($gradeController) {
    $gradeController->create();
});

$registerPost('/grades/store', [1, 3, 4], function () use ($gradeController) {
    $gradeController->store();
});

$registerGet('/grades/edit', [1, 3, 4], function () use ($gradeController) {
    $gradeController->edit();
});

$registerPost('/grades/update', [1, 3, 4], function () use ($gradeController) {
    $gradeController->update();
});

$registerPost('/grades/delete', [1, 3], function () use ($gradeController) {
    $gradeController->delete();
});

$registerGet('/grades/academic-standing', [1, 3, 4], function () use ($gradeController) {
    $gradeController->academicStanding();
});

$registerGet('/grades/report-of-grades', [1, 3, 4], function () use ($gradeController) {
    $gradeController->reportOfGrades();
});

// ==========================================
// ASSESSMENT OF FEES
// ROLE IDs: 1, 6
// ==========================================

$registerGet('/assessments', [1, 6], function () use ($assessmentController) {
    $assessmentController->index();
});

$registerGet('/assessments/create', [1, 6], function () use ($assessmentController) {
    $assessmentController->create();
});

$registerPost('/assessments/store', [1, 6], function () use ($assessmentController) {
    $assessmentController->store();
});

$registerGet('/assessments/edit', [1, 6], function () use ($assessmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/assessments');
        exit;
    }

    $assessmentController->edit();
});

$registerPost('/assessments/update', [1, 6], function () use ($assessmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/assessments');
        exit;
    }

    $assessmentController->update();
});

$registerPost('/assessments/delete', [1, 6], function () use ($assessmentController) {
    $assessmentController->delete();
});

// ==========================================
// PAYMENT MANAGEMENT
// ROLE IDs: 1, 6
// ==========================================

$registerGet('/payments', [1, 6], function () use ($paymentController) {
    $paymentController->index();
});

$registerGet('/payments/create', [1, 6], function () use ($paymentController) {
    $paymentController->create();
});

$registerPost('/payments/store', [1, 6], function () use ($paymentController) {
    $paymentController->store();
});

$registerGet('/payments/edit', [1, 6], function () use ($paymentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/payments');
        exit;
    }

    $paymentController->edit();
});

$registerPost('/payments/update', [1, 6], function () use ($paymentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /AIS/payments');
        exit;
    }

    $paymentController->update();
});

$registerPost('/payments/delete', [1, 6], function () use ($paymentController) {
    $paymentController->delete();
});

$registerGet('/payments/receipt', [1, 6], function () use ($receiptController) {
    $receiptController->generate();
});

$registerGet('/payments/balance-monitoring', [1, 6], function () use ($balanceMonitoringController) {
    $balanceMonitoringController->index();
});

$registerGet('/payments/history', [1, 6], function () use ($paymentHistoryController) {
    $paymentHistoryController->index();
});

// ==========================================
// REPORTS & ANALYTICS
// ==========================================

$registerGet('/reports/enrollment', [1, 2, 3], function () {
    (new \EnrollmentReportController())->index();
});

$registerGet('/reports/masterlist', [1, 2, 3], function () {
    (new \StudentMasterlistReportController())->index();
});

$registerGet('/reports/grades', [1, 3, 4], function () {
    (new \GradeReportController())->index();
});

$registerGet('/reports/financial', [1, 6], function () {
    (new \FinancialReportController())->index();
});

$registerGet('/reports/analytics', [1, 2, 3, 6], function () {
    (new \EnrollmentAnalyticsController())->index();
});

// ==========================================
// STUDENT PORTAL
// STUDENT ROLE ONLY
// ROLE ID: 5
// ==========================================

// My Profile
$registerGet('/student-portal/profile', [5], function () use ($studentPortalController) {
    $studentPortalController->profile();
});

// My Enrollment
$registerGet('/student-portal/enrollments', [5], function () use ($studentPortalController) {
    $studentPortalController->enrollments();
});

// Submit Student Enrollment Application
$registerPost('/student-portal/enrollments/apply', [5], function () use ($studentPortalController) {
    $studentPortalController->applyForEnrollment();
});

$registerPost('/student-portal/documents/reupload', [5], function () use ($studentPortalController) {
    $studentPortalController->reuploadDocument();
});

// My Grades
$registerGet('/student-portal/grades', [5], function () use ($studentPortalController) {
    $studentPortalController->grades();
});


// View Applicant Document
$registerGet('/student-portal/documents/view', [5], function () use ($studentPortalController) {
    $studentPortalController->viewApplicantDocument();
});

// Download Applicant Document
$registerGet('/student-portal/documents/download', [5], function () use ($studentPortalController) {
    $studentPortalController->downloadApplicantDocument();
});


 // My Assessment
$registerGet('/student-portal/assessment', [5], function () use ($studentPortalController) {
    $studentPortalController->assessments();
});


 // My Payments
$registerGet('/student-portal/payments', [5], function () use ($studentPortalController) {
    $studentPortalController->payments();
});

// Class Schedule
$registerGet('/student-portal/class-schedule', [5], function () use ($studentPortalController) {
    $studentPortalController->classSchedule();
});

// My Profile
$registerGet('/student-portal/profile', [5], function () use ($studentPortalController) {
    $studentPortalController->profile();
});

// Update/Edit Profile
$registerPost('/student-portal/profile/update', [5], function () use ($studentPortalController) {
    $studentPortalController->updateProfile();
});


// ==========================================
// FACULTY - MY STUDENTS
// ROLE ID: 4
// ==========================================

$registerGet('/faculty/my-students', [4], function () use ($facultyStudentsController) {
    $facultyStudentsController->index();
});


// ==========================================
// DOCUMENT REVIEW MANAGEMENT
// ROLE IDs: 1, 2
// ==========================================

$registerGet('/document-reviews', [1, 2], function () {
    (new \DocumentReviewController())->index();
});

$registerGet('/document-reviews/preview', [1, 2], function () {
    (new \DocumentReviewController())->preview();
});

$registerPost('/document-reviews/review', [1, 2], function () {
    (new \DocumentReviewController())->review();
});


// ==========================================
// APPLICANT DOCUMENT REVIEW MANAGEMENT
// ROLE IDs: 1, 2
// ==========================================

$registerGet('/applicant-document-reviews', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->index();
});

$registerGet('/applicant-document-reviews/show', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->show();
});

$registerGet('/applicant-document-reviews/preview', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->preview();
});

$registerPost('/applicant-document-reviews/review', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->review();
});

$registerPost('/applicant-document-reviews/return', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->returnForCorrection();
});

$registerPost('/applicant-document-reviews/approve-application', [1, 2], function () {
    (new \ApplicantDocumentReviewController())->approveApplication();
});

// ==========================================
// APPLICANT APPLICATION
// ==========================================

$registerGet('/applicant-portal/application/create', [7], function () use ($applicantApplicationController) {
    $applicantApplicationController->create();
});

$registerPost('/applicant-portal/application/store', [7], function () use ($applicantApplicationController) {
    $applicantApplicationController->store();
});

$registerGet('/applicant-portal/application/show', [7], function () use ($applicantApplicationController) {
    $applicantApplicationController->show();
});

$registerPost('/applicant-portal/application/submit', [7], function () use ($applicantApplicationController) {
    $applicantApplicationController->submit();
});

$registerGet('/applicant-portal/application/programs', [7], function () use ($applicantApplicationController) {
    $applicantApplicationController->programs();
});

// ==========================================
// APPLICANT DOCUMENT UPLOAD
// ==========================================

$registerGet('/applicant-portal/application/documents', [7], function () use ($applicantDocumentController) {
    $applicantDocumentController->index();
});

$registerPost('/applicant-portal/application/documents/upload', [7], function () use ($applicantDocumentController) {
    $applicantDocumentController->upload();
});


// ==========================================
// RETURN ROUTER
// ==========================================

return $router;
