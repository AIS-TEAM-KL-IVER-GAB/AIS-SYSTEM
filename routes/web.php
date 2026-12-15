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
$classroomController = new \ClassroomController();
$classroomAttachmentController = new \ClassroomAttachmentController();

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


// ==========================================
// APPLICANT PORTAL
// ==========================================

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

$registerGet('/dashboard', [1, 2, 3, 4, 5, 6, 7], function () use ($dashboardController, $studentPortalController, $applicantPortalController) {
    $roleId = (int) ($_SESSION['role_id'] ?? 0);

    if ($roleId === 5) {
        $studentPortalController->dashboard();
        return;
    }

    if ($roleId === 7) {
        $applicantPortalController->index();
        return;
    }

    $dashboardController->index();
});

$registerGet('/welcome', [1, 2, 3, 4, 5, 6, 7], function () use ($homeController) {
    $homeController->welcome();
});


// ==========================================
// NOTIFICATION CENTER
// ALL AUTHENTICATED ROLES
// ROLE IDs: 1, 2, 3, 4, 5, 6, 7
// ==========================================

$registerGet('/notifications', [1, 2, 3, 4, 5, 6, 7], function () {
    (new \NotificationController())->index();
});

$registerPost('/notifications/read', [1, 2, 3, 4, 5, 6, 7], function () {
    (new \NotificationController())->markAsRead();
});

$registerPost('/notifications/read-all', [1, 2, 3, 4, 5, 6, 7], function () {
    (new \NotificationController())->markAllAsRead();
});

$registerPost('/notifications/delete', [1, 2, 3, 4, 5, 6, 7], function () {
    (new \NotificationController())->delete();
});


// ==========================================
// LOGOUT
// ==========================================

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
// AUDIT LOG MANAGEMENT
// SUPER ADMINISTRATOR ONLY
// ROLE ID: 1
// ==========================================

$registerGet('/audit-logs', [1], function () {
    (new \AuditLogController())->index();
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
        header('Location: /students');
        exit;
    }

    $studentController->show($id);
});

$registerGet('/students/edit', [1, 2], function () use ($studentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /students');
        exit;
    }

    $studentController->edit($id);
});

$registerPost('/students/update', [1, 2], function () use ($studentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /students');
        exit;
    }

    $studentController->update($id);
});

$registerPost('/students/delete', [1, 2], function () use ($studentController) {
    $id = (int) ($_POST['student_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /students');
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
        header('Location: /departments');
        exit;
    }

    $departmentController->edit($id);
});

$registerPost('/departments/update', [1, 3], function () use ($departmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /departments');
        exit;
    }

    $departmentController->update($id);
});

$registerPost('/departments/delete', [1, 3], function () use ($departmentController) {
    $id = (int) ($_POST['department_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /departments');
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
        header('Location: /programs');
        exit;
    }

    $programController->edit($id);
});

$registerPost('/programs/update', [1, 3], function () use ($programController) {
    $id = (int) ($_POST['program_id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /programs');
        exit;
    }

    $programController->update($id);
});

$registerPost('/programs/delete', [1, 3], function () use ($programController) {
    $id = (int) ($_POST['program_id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /programs');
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
// APPROVED APPLICANT SECTION ASSIGNMENT
// ROLE IDs: 1, 3
// ==========================================

$registerGet('/section-assignments', [1, 3], function () {
    (new \SectionAssignmentController())->index();
});

$registerPost('/section-assignments/store', [1, 3], function () {
    (new \SectionAssignmentController())->store();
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
        header('Location: /curriculum');
        exit;
    }

    $curriculumController->edit($id);
});

$registerPost('/curriculum/update', [1, 3], function () use ($curriculumController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /curriculum');
        exit;
    }

    $curriculumController->update($id);
});

$registerPost('/curriculum/delete', [1, 3], function () {
    $id = (int) ($_POST['curriculum_id'] ?? 0);

    if ($id <= 0) {
        header('Location: /curriculum');
        exit;
    }

    (new \CurriculumController())->delete($id);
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
// ATTENDANCE MANAGEMENT
// ROLE IDs: 1, 3, 4
// ==========================================

$registerGet('/attendance', [1, 3, 4], function () {
    (new \AttendanceController())->index();
});

$registerGet('/attendance/take', [1, 3, 4], function () {
    (new \AttendanceController())->take();
});

$registerPost('/attendance/store', [1, 3, 4], function () {
    (new \AttendanceController())->store();
});

$registerGet('/attendance/history', [1, 3, 4], function () {
    (new \AttendanceController())->history();
});

// ==========================================
// ANNOUNCEMENT CENTER
// VIEW: ALL AUTHENTICATED ROLES
// MANAGE: SUPER ADMINISTRATOR, ACADEMIC ADMINISTRATOR
// ==========================================

$registerGet('/announcements', [1, 2, 3, 4, 5, 6], function () {
    header('Location: /welcome');
    exit;
});

$registerGet('/announcements/manage', [1, 3], function () {
    (new \AnnouncementController())->manage();
});

$registerGet('/announcements/create', [1, 3], function () {
    (new \AnnouncementController())->create();
});

$registerPost('/announcements/store', [1, 3], function () {
    (new \AnnouncementController())->store();
});

$registerGet('/announcements/edit', [1, 3], function () {
    (new \AnnouncementController())->edit();
});

$registerPost('/announcements/update', [1, 3], function () {
    (new \AnnouncementController())->update();
});

$registerPost('/announcements/publish', [1, 3], function () {
    (new \AnnouncementController())->publish();
});

$registerPost('/announcements/archive', [1, 3], function () {
    (new \AnnouncementController())->archive();
});

$registerPost('/announcements/unpublish', [1, 3], function () {
    (new \AnnouncementController())->unpublish();
});

$registerPost('/announcements/delete', [1, 3], function () {
    (new \AnnouncementController())->delete();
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
// GRADE SUBMISSION AND APPROVAL
// ==========================================

$registerPost('/grades/submit', [4], function () use ($gradeController) {
    $gradeController->submitForApproval();
});

$registerGet('/grades/pending-approvals', [1, 3], function () use ($gradeController) {
    $gradeController->pendingApprovals();
});

$registerPost('/grades/approve', [1, 3], function () use ($gradeController) {
    $gradeController->approve();
});

$registerPost('/grades/return', [1, 3], function () use ($gradeController) {
    $gradeController->returnForCorrection();
});

$registerGet('/grades/history', [1, 3, 4], function () use ($gradeController) {
    $gradeController->history();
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
        header('Location: /assessments');
        exit;
    }

    $assessmentController->edit();
});

$registerPost('/assessments/update', [1, 6], function () use ($assessmentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /assessments');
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
        header('Location: /payments');
        exit;
    }

    $paymentController->edit();
});

$registerPost('/payments/update', [1, 6], function () use ($paymentController) {
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        header('Location: /payments');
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
// DATABASE BACKUP MANAGEMENT
// SUPER ADMINISTRATOR ONLY - ROLE ID: 1
// ==========================================

$registerGet('/database-backup', [1], function () {
    (new \DatabaseBackupController())->index();
});

$registerPost('/database-backup/create', [1], function () {
    (new \DatabaseBackupController())->create();
});

$registerGet('/database-backup/download', [1], function () {
    (new \DatabaseBackupController())->download();
});

$registerPost('/database-backup/restore', [1], function () {
    (new \DatabaseBackupController())->restore();
});


// ==========================================
// STUDENT PORTAL
// STUDENT ROLE ONLY
// ROLE ID: 5
// ==========================================

$registerGet('/student-portal/dashboard', [5], function () use ($studentPortalController) {
    $studentPortalController->dashboard();
});

$registerGet('/student-portal/profile', [5], function () use ($studentPortalController) {
    $studentPortalController->profile();
});

$registerGet('/student-portal/profile/address-options', [5], function () use ($studentPortalController) {
    $studentPortalController->profileAddressOptions();
});

$registerGet('/student-portal/enrollments', [5], function () use ($studentPortalController) {
    $studentPortalController->enrollments();
});

$registerPost('/student-portal/enrollments/apply', [5], function () use ($studentPortalController) {
    $studentPortalController->applyForEnrollment();
});

$registerPost('/student-portal/documents/reupload', [5], function () use ($studentPortalController) {
    $studentPortalController->reuploadDocument();
});

$registerGet('/student-portal/grades', [5], function () use ($studentPortalController) {
    $studentPortalController->grades();
});

$registerGet('/student-portal/documents/view', [5], function () use ($studentPortalController) {
    $studentPortalController->viewApplicantDocument();
});

$registerGet('/student-portal/documents/download', [5], function () use ($studentPortalController) {
    $studentPortalController->downloadApplicantDocument();
});

$registerGet('/student-portal/assessment', [5], function () use ($studentPortalController) {
    $studentPortalController->assessments();
});

$registerGet('/student-portal/payments', [5], function () use ($studentPortalController) {
    $studentPortalController->payments();
});

$registerGet('/student-portal/class-schedule', [5], function () use ($studentPortalController) {
    $studentPortalController->classSchedule();
});

$registerPost('/student-portal/profile/update', [5], function () use ($studentPortalController) {
    $studentPortalController->updateProfile();
});


// ==========================================
// VIRTUAL CLASSROOM
// FACULTY AND STUDENT
// ROLE IDs: 4, 5
// ==========================================

$registerGet('/classroom', [4, 5], function () use ($classroomController) {
    $classroomController->index();
});

$registerGet('/classroom/show', [4, 5], function () use ($classroomController) {
    $classroomController->show();
});

$registerPost('/classroom/posts/create', [4], function () use ($classroomController) {
    $classroomController->createPost();
});

$registerPost('/classroom/resources/upload', [4], function () use ($classroomController) {
    $classroomController->uploadResource();
});

$registerGet('/classroom/resources/download', [4, 5], function () use ($classroomController) {
    $classroomController->downloadResource();
});

$registerPost('/classroom/messages/send', [4, 5], function () use ($classroomController) {
    $classroomController->sendMessage();
});


// CLASSROOM ACTIVITIES MANAGEMENT

$registerPost('/classroom/activities/create', [4], function () use ($classroomController) {
    $classroomController->createActivity();
});

$registerPost('/classroom/activities/update', [4], function () use ($classroomController) {
    $classroomController->updateActivity();
});

$registerPost('/classroom/activities/status', [4], function () use ($classroomController) {
    $classroomController->toggleActivityStatus();
});

$registerGet('/classroom/activities/submissions', [4], function () use ($classroomController) {
    $classroomController->viewSubmissions();
});

$registerPost('/classroom/submissions/review', [4], function () use ($classroomController) {
    $classroomController->reviewSubmission();
});

$registerPost('/classroom/submissions/submit', [5], function () use ($classroomController) {
    $classroomController->submitActivity();
});

$registerPost('/classroom/activities/attachment/upload', [4], function () use ($classroomAttachmentController) {
    $classroomAttachmentController->uploadActivityPdf();
});

$registerGet('/classroom/activities/attachment', [4, 5], function () use ($classroomAttachmentController) {
    $classroomAttachmentController->downloadActivityPdf();
});

$registerGet('/classroom/submissions/file', [4], function () use ($classroomAttachmentController) {
    $classroomAttachmentController->downloadSubmissionFile();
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
// CLEARANCE MANAGEMENT
// REGISTRAR ONLY
// ROLE ID: 2
// ==========================================

$registerGet('/clearance', [2], function () {
    (new \ClearanceController())->index();
});

$registerPost('/clearance/update', [2], function () {
    (new \ClearanceController())->update();
});

// ==========================================
// RETURN ROUTER
// ==========================================

return $router;