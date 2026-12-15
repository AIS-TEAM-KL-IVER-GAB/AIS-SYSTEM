<?php

class DashboardController extends \BaseController
{
    public function index(): void
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $viewData = [
            'title' => 'Admin Dashboard - AIS',
            'username' => $_SESSION['username'] ?? 'User',
            'role_id' => $roleId,
            'superAdminStats' => null,
            'registrarStats' => null,
            'academicAdminStats' => null,
            'facultyStats' => null,
            'cashierStats' => null
        ];

        // ==========================================
        // SUPER ADMINISTRATOR DASHBOARD
        // ==========================================

        if ($roleId === 1) {
            $stats = [
                'total_users' => 0,
                'active_users' => 0,
                'inactive_users' => 0,
                'locked_users' => 0,
                'users_by_role' => [],
                'total_students' => 0,
                'student_status_counts' => [],
                'students_by_program' => [],
                'students_by_department' => [],
                'total_enrollments' => 0,
                'pending_enrollments' => 0,
                'approved_enrollments' => 0,
                'rejected_enrollments' => 0,
                'cancelled_enrollments' => 0,
                'enrollment_trends' => [],
                'upcoming_events' => []
            ];

            try {
                $users = (new \User())->getAll();
                $students = (new \Student())->getAll();
                $enrollments = (new \Enrollment())->getAll();
                $calendarEvents = (new \AcademicCalendar())->getAll();

                $stats['total_users'] = count($users);
                $roleCounts = [];

                foreach ($users as $user) {
                    $status = strtolower(
                        trim((string) ($user['account_status'] ?? ''))
                    );

                    if ($status === 'active') {
                        $stats['active_users']++;
                    } elseif ($status === 'inactive') {
                        $stats['inactive_users']++;
                    } elseif ($status === 'locked') {
                        $stats['locked_users']++;
                    }

                    $roleName = trim(
                        (string) ($user['role_name'] ?? '')
                    );

                    if ($roleName === '') {
                        $roleName = 'Unassigned';
                    }

                    $roleCounts[$roleName] =
                        ($roleCounts[$roleName] ?? 0) + 1;
                }

                arsort($roleCounts);

                foreach ($roleCounts as $roleName => $total) {
                    $stats['users_by_role'][] = [
                        'role_name' => $roleName,
                        'total' => (int) $total
                    ];
                }

                $stats['total_students'] = count($students);

                $statusCounts = [];
                $programCounts = [];
                $departmentCounts = [];

                foreach ($students as $student) {
                    $studentStatus = strtolower(trim(
                        (string) ($student['student_status'] ?? '')
                    ));

                    if ($studentStatus === '') {
                        $studentStatus = 'unspecified';
                    }

                    $statusCounts[$studentStatus] =
                        ($statusCounts[$studentStatus] ?? 0) + 1;

                    $programCode = trim(
                        (string) ($student['program_code'] ?? '')
                    );

                    $programName = trim(
                        (string) ($student['program_name'] ?? '')
                    );

                    $programKey = $programCode !== ''
                        ? $programCode
                        : ($programName !== '' ? $programName : 'Unassigned');

                    if (!isset($programCounts[$programKey])) {
                        $programCounts[$programKey] = [
                            'program_code' => $programCode,
                            'program_name' => $programName !== ''
                                ? $programName
                                : 'Unassigned Program',
                            'total' => 0
                        ];
                    }

                    $programCounts[$programKey]['total']++;

                    $departmentName = trim(
                        (string) ($student['department_name'] ?? '')
                    );

                    if ($departmentName === '') {
                        $departmentName = 'Unassigned Department';
                    }

                    $departmentCounts[$departmentName] =
                        ($departmentCounts[$departmentName] ?? 0) + 1;
                }

                arsort($statusCounts);
                arsort($departmentCounts);

                foreach ($statusCounts as $status => $total) {
                    $stats['student_status_counts'][] = [
                        'status' => $status,
                        'total' => (int) $total
                    ];
                }

                foreach ($programCounts as $program) {
                    $stats['students_by_program'][] = $program;
                }

                foreach ($departmentCounts as $department => $total) {
                    $stats['students_by_department'][] = [
                        'department_name' => $department,
                        'total' => (int) $total
                    ];
                }

                usort(
                    $stats['students_by_program'],
                    static fn(array $a, array $b): int =>
                        $b['total'] <=> $a['total']
                );

                $stats['total_enrollments'] = count($enrollments);

                foreach ($enrollments as $enrollment) {
                    $status = strtolower(trim(
                        (string) ($enrollment['enrollment_status'] ?? '')
                    ));

                    if (in_array($status, [
                        'pending',
                        'approved',
                        'rejected',
                        'cancelled'
                    ], true)) {
                        $stats[$status . '_enrollments']++;
                    }
                }

                $trendStatuses = [
                    'approved',
                    'pending',
                    'rejected',
                    'cancelled'
                ];

                $currentMonth = new \DateTimeImmutable(
                    'first day of this month'
                );

                $trendMonths = [];

                for ($i = 5; $i >= 0; $i--) {
                    $month = $currentMonth->modify("-{$i} months");
                    $monthKey = $month->format('Y-m');

                    $trendMonths[$monthKey] = [
                        'month' => $month->format('M Y'),
                        'total' => 0,
                        'approved' => 0,
                        'pending' => 0,
                        'rejected' => 0,
                        'cancelled' => 0
                    ];
                }

                foreach ($enrollments as $enrollment) {
                    $enrollmentDate = trim(
                        (string) ($enrollment['enrollment_date'] ?? '')
                    );

                    if ($enrollmentDate === '') {
                        continue;
                    }

                    try {
                        $date = new \DateTimeImmutable($enrollmentDate);
                    } catch (\Throwable $dateError) {
                        continue;
                    }

                    $monthKey = $date->format('Y-m');

                    if (!isset($trendMonths[$monthKey])) {
                        continue;
                    }

                    $status = strtolower(trim(
                        (string) ($enrollment['enrollment_status'] ?? '')
                    ));

                    if (!in_array($status, $trendStatuses, true)) {
                        continue;
                    }

                    $trendMonths[$monthKey][$status]++;
                    $trendMonths[$monthKey]['total']++;
                }

                $stats['enrollment_trends'] = array_values(
                    $trendMonths
                );

                $today = new \DateTimeImmutable('today');

                foreach ($calendarEvents as $event) {
                    $startDate = trim(
                        (string) ($event['start_date'] ?? '')
                    );

                    if ($startDate === '') {
                        continue;
                    }

                    try {
                        $eventDate = new \DateTimeImmutable($startDate);
                    } catch (\Throwable $dateError) {
                        continue;
                    }

                    if ($eventDate >= $today) {
                        $stats['upcoming_events'][] = $event;
                    }
                }

                $stats['upcoming_events'] = array_slice(
                    $stats['upcoming_events'],
                    0,
                    5
                );

            } catch (\Throwable $e) {
                error_log(
                    'Super Administrator Dashboard Error: ' .
                    $e->getMessage()
                );
            }

            $viewData['superAdminStats'] = $stats;
        }

        // ==========================================
        // REGISTRAR DASHBOARD
        // ==========================================

        if ($roleId === 2) {
            $stats = [
                'total_students' => 0,
                'total_enrollments' => 0,
                'pending_enrollments' => 0,
                'pending_applicant_applications' => 0,
                'pending_total' => 0,
                'pending_document_reviews' => 0,
                'approved_enrollments' => 0,
                'rejected_enrollments' => 0,
                'cancelled_enrollments' => 0,
                'recent_students' => [],
                'enrollments_by_program' => [],
                'pending_applications' => []
            ];

            try {
                $students = (new \Student())->getAll();
                $enrollments = (new \Enrollment())->getAll();

                // Count applications waiting for document review
                try {
                    $db = \Database::connect();
                    $stats['pending_document_reviews'] = (int) $db
                        ->query("SELECT COUNT(*) FROM applicant_applications WHERE LOWER(TRIM(application_status)) IN ('submitted', 'under_review')")
                        ->fetchColumn();
                } catch (\Throwable $docError) {
                    error_log(
                        'Registrar Document Review Count Error: ' .
                        $docError->getMessage()
                    );
                }

                $stats['total_students'] = count($students);
                $studentProgramMap = [];

                foreach ($students as $student) {
                    $studentId = (int) ($student['student_id'] ?? 0);

                    if ($studentId <= 0) {
                        continue;
                    }

                    $studentProgramMap[$studentId] = [
                        'program_id' => (int) ($student['program_id'] ?? 0),
                        'program_code' => trim(
                            (string) ($student['program_code'] ?? '')
                        ),
                        'program_name' => trim(
                            (string) ($student['program_name'] ?? '')
                        )
                    ];
                }

                $recentStudents = $students;

                usort(
                    $recentStudents,
                    static function (array $a, array $b): int {
                        return strcmp(
                            (string) ($b['created_at'] ?? ''),
                            (string) ($a['created_at'] ?? '')
                        );
                    }
                );

                $stats['recent_students'] = array_slice(
                    $recentStudents,
                    0,
                    5
                );

                $stats['total_enrollments'] = count($enrollments);
                $programEnrollmentCounts = [];

                foreach ($enrollments as $enrollment) {
                    $status = strtolower(trim(
                        (string) ($enrollment['enrollment_status'] ?? '')
                    ));

                    if (in_array($status, [
                        'pending',
                        'approved',
                        'rejected',
                        'cancelled'
                    ], true)) {
                        $stats[$status . '_enrollments']++;
                    }

                    $studentId = (int) ($enrollment['student_id'] ?? 0);

                    if (
                        $status !== 'approved' ||
                        !isset($studentProgramMap[$studentId])
                    ) {
                        continue;
                    }

                    $studentProgram = $studentProgramMap[$studentId];

                    $programCode = $studentProgram['program_code'];
                    $programName = $studentProgram['program_name'];

                    $programKey = $studentProgram['program_id'] > 0
                        ? (string) $studentProgram['program_id']
                        : ($programCode !== ''
                            ? $programCode
                            : ($programName !== ''
                                ? $programName
                                : 'unassigned'));

                    if (!isset($programEnrollmentCounts[$programKey])) {
                        $programEnrollmentCounts[$programKey] = [
                            'program_code' => $programCode,
                            'program_name' => $programName !== ''
                                ? $programName
                                : 'Unassigned Program',
                            'total' => 0
                        ];
                    }

                    $programEnrollmentCounts[$programKey]['total']++;
                }

                $stats['enrollments_by_program'] = array_values(
                    $programEnrollmentCounts
                );

                usort(
                    $stats['enrollments_by_program'],
                    static fn(array $a, array $b): int =>
                        $b['total'] <=> $a['total']
                );

                $pendingApplications = array_filter(
                    $enrollments,
                    static fn(array $enrollment): bool =>
                        strtolower(trim(
                            (string) ($enrollment['enrollment_status'] ?? '')
                        )) === 'pending'
                );

                usort(
                    $pendingApplications,
                    static function (array $a, array $b): int {
                        $dateComparison = strcmp(
                            (string) ($b['enrollment_date'] ?? ''),
                            (string) ($a['enrollment_date'] ?? '')
                        );

                        if ($dateComparison !== 0) {
                            return $dateComparison;
                        }

                        return (int) ($b['enrollment_id'] ?? 0)
                            <=> (int) ($a['enrollment_id'] ?? 0);
                    }
                );

                // Combine pending enrollments with applicant applications
                // that still need the Registrar (document review / approval).
                $pendingItems = [];

                foreach ($pendingApplications as $pendingEnrollment) {
                    $pendingEnrollment['item_type'] = 'enrollment';
                    $pendingItems[] = $pendingEnrollment;
                }

                $pendingApplicantCount = 0;

                try {
                    $applicationRows = \Database::connect()->query("
                        SELECT
                            aa.application_id,
                            aa.application_number,
                            aa.application_status,
                            aa.submitted_at,
                            ap.first_name,
                            ap.last_name,
                            p.program_code
                        FROM applicant_applications aa
                        INNER JOIN applicant_profiles ap
                            ON ap.applicant_id = aa.applicant_id
                        INNER JOIN programs p
                            ON p.program_id = aa.program_id
                        WHERE LOWER(TRIM(aa.application_status))
                            IN ('submitted', 'under_review')
                        ORDER BY aa.submitted_at DESC, aa.application_id DESC
                    ")->fetchAll(\PDO::FETCH_ASSOC);

                    foreach ($applicationRows as $applicationRow) {
                        $pendingApplicantCount++;

                        $pendingItems[] = [
                            'item_type' => 'application',
                            'application_id' => (int) $applicationRow['application_id'],
                            'application_number' => $applicationRow['application_number'],
                            'application_status' => strtolower(trim(
                                (string) $applicationRow['application_status']
                            )),
                            'first_name' => $applicationRow['first_name'],
                            'last_name' => $applicationRow['last_name'],
                            'student_number' => null,
                            'section_code' => $applicationRow['program_code'],
                            'semester_name' => null,
                            'enrollment_date' => $applicationRow['submitted_at']
                        ];
                    }
                } catch (\Throwable $applicationError) {
                    error_log(
                        'Registrar Pending Applications Error: ' .
                        $applicationError->getMessage()
                    );
                }

                usort(
                    $pendingItems,
                    static fn(array $a, array $b): int =>
                        strcmp(
                            (string) ($b['enrollment_date'] ?? ''),
                            (string) ($a['enrollment_date'] ?? '')
                        )
                );

                $stats['pending_applicant_applications'] = $pendingApplicantCount;
                $stats['pending_total'] =
                    $stats['pending_enrollments'] + $pendingApplicantCount;

                $stats['pending_applications'] = array_slice(
                    $pendingItems,
                    0,
                    10
                );

            } catch (\Throwable $e) {
                error_log(
                    'Registrar Dashboard Error: ' .
                    $e->getMessage()
                );
            }

            $viewData['registrarStats'] = $stats;
        }

        // ==========================================
        // ACADEMIC ADMINISTRATOR DASHBOARD
        // ==========================================

        if ($roleId === 3) {
            $stats = [
                'total_programs' => 0,
                'total_subjects' => 0,
                'total_sections' => 0,
                'total_curriculum_records' => 0,
                'programs_with_curriculum' => 0,
                'programs_without_curriculum' => 0,
                'grade_status_counts' => [
                    'Draft' => 0,
                    'Submitted' => 0,
                    'Returned' => 0,
                    'Approved' => 0
                ],
                'total_grades' => 0,
                'pending_grade_approvals' => [],
                'pending_grade_approval_count' => 0,
                'total_faculty' => 0,
                'total_class_schedules' => 0,
                'class_schedules' => []
            ];

            try {
                // ACADEMIC SUMMARY
                $programs = (new \Program())->getAll();
                $subjects = (new \Subject())->getAll();
                $sections = (new \Section())->getAll();

                $stats['total_programs'] = count($programs);
                $stats['total_subjects'] = count($subjects);
                $stats['total_sections'] = count($sections);

                // CURRICULUM OVERVIEW
                $curriculumRecords = (new \Curriculum())->getAll();

                $stats['total_curriculum_records'] =
                    count($curriculumRecords);

                $programsWithCurriculum = [];

                foreach ($curriculumRecords as $record) {
                    $programId = (int) ($record['program_id'] ?? 0);

                    if ($programId > 0) {
                        $programsWithCurriculum[$programId] = true;
                    }
                }

                $stats['programs_with_curriculum'] =
                    count($programsWithCurriculum);

                $stats['programs_without_curriculum'] = max(
                    0,
                    $stats['total_programs'] -
                    $stats['programs_with_curriculum']
                );

                // GRADE SUBMISSION MONITORING
                $grades = (new \Grade())->getAll();

                foreach ($grades as $grade) {
                    $submissionStatus = trim(
                        (string) ($grade['submission_status'] ?? '')
                    );

                    if (!array_key_exists(
                        $submissionStatus,
                        $stats['grade_status_counts']
                    )) {
                        continue;
                    }

                    $stats['grade_status_counts'][$submissionStatus]++;
                    $stats['total_grades']++;
                }

                // PENDING GRADE APPROVALS
                $pendingApprovals = (new \Grade())->getPendingApprovals();

                $stats['pending_grade_approval_count'] =
                    count($pendingApprovals);

                $stats['pending_grade_approvals'] = array_slice(
                    $pendingApprovals,
                    0,
                    5
                );

                // FACULTY AND CLASS SCHEDULE OVERVIEW
                $classSchedules = (new \ClassSchedule())->getAll();

                $stats['total_class_schedules'] =
                    count($classSchedules);

                // Count all faculty members, including those without schedules.
                $db = \Database::connect();
                $stats['total_faculty'] = (int) $db
                    ->query("SELECT COUNT(*) FROM faculty")
                    ->fetchColumn();

                $stats['class_schedules'] = array_slice(
                    $classSchedules,
                    0,
                    5
                );

            } catch (\Throwable $e) {
                error_log(
                    'Academic Administrator Dashboard Error: ' .
                    $e->getMessage()
                );
            }

            $viewData['academicAdminStats'] = $stats;
        }


        // ==========================================
        // FACULTY DASHBOARD
        // ==========================================

        if ($roleId === 4) {
            $userId = (int) ($_SESSION['user_id'] ?? 0);

            $stats = [
                'total_assigned_classes' => 0,
                'total_students' => 0,
                'total_subjects' => 0,
                'today_schedule' => [],
                'class_schedules' => [],
                'attendance_counts' => [
                    'present' => 0,
                    'absent' => 0,
                    'late' => 0,
                    'excused' => 0
                ],
                'grade_status_counts' => [
                    'Draft' => 0,
                    'Submitted' => 0,
                    'Returned' => 0,
                    'Approved' => 0
                ],
                'total_grades' => 0,
                'students_without_grades' => 0
            ];

            try {
                if ($userId <= 0) {
                    throw new \RuntimeException(
                        'Invalid faculty session user ID.'
                    );
                }

                $attendanceModel = new \Attendance();
                $gradeModel = new \Grade();

                // FACULTY-OWNED CLASS SCHEDULES ONLY
                $schedules = (new \ClassSchedule())
                    ->getByFacultyUserId($userId);

                $stats['total_assigned_classes'] = count($schedules);
                $stats['class_schedules'] = $schedules;

                $today = date('l');
                $todayDate = date('Y-m-d');

                $subjectIds = [];
                $studentIds = [];

                foreach ($schedules as $schedule) {
                    $subjectId = (int) ($schedule['subject_id'] ?? 0);

                    if ($subjectId > 0) {
                        $subjectIds[$subjectId] = true;
                    }

                    $scheduleDays = trim(
                        (string) ($schedule['days'] ?? '')
                    );

                    if ($scheduleDays === '') {
                        $scheduleDays = trim(
                            (string) ($schedule['day_of_week'] ?? '')
                        );
                    }

                    $days = array_filter(
                        array_map('trim', explode(',', $scheduleDays))
                    );

                    if (in_array($today, $days, true)) {
                        $stats['today_schedule'][] = $schedule;
                    }

                    // Only schedules returned by the faculty-owned query
                    // are used for attendance and student summaries.
                    $students = $attendanceModel
                        ->getStudentsByScheduleAndDate(
                            (int) $schedule['schedule_id'],
                            $todayDate
                        );

                    foreach ($students as $student) {
                        $studentId = (int) ($student['student_id'] ?? 0);

                        if ($studentId > 0) {
                            $studentIds[$studentId] = true;
                        }

                        $attendanceStatus = strtolower(trim(
                            (string) ($student['attendance_status'] ?? '')
                        ));

                        if (array_key_exists(
                            $attendanceStatus,
                            $stats['attendance_counts']
                        )) {
                            $stats['attendance_counts'][$attendanceStatus]++;
                        }
                    }
                }

                $stats['total_subjects'] = count($subjectIds);
                $stats['total_students'] = count($studentIds);

                // FACULTY-SCOPED GRADE MONITORING
                $grades = $gradeModel->getAll($userId);

                foreach ($grades as $grade) {
                    $status = trim(
                        (string) ($grade['submission_status'] ?? '')
                    );

                    if (array_key_exists(
                        $status,
                        $stats['grade_status_counts']
                    )) {
                        $stats['grade_status_counts'][$status]++;
                        $stats['total_grades']++;
                    }
                }

                // Approved enrollment subjects without grade records.
                $ungradedSubjects = $gradeModel->getEnrolledSubjects($userId);

                $stats['students_without_grades'] = count($ungradedSubjects);

            } catch (\Throwable $e) {
                error_log(
                    'Faculty Dashboard Error: ' .
                    $e->getMessage()
                );
            }

            $viewData['facultyStats'] = $stats;
        }


        // ==========================================
        // CASHIER DASHBOARD
        // ==========================================

        if ($roleId === 6) {
            $stats = [
                'total_collection' => 0.0,
                'total_outstanding' => 0.0,
                'total_transactions' => 0,
                'assessment_status_counts' => [
                    'PAID' => 0,
                    'PARTIAL' => 0,
                    'UNPAID' => 0
                ],
                'today_collection' => 0.0,
                'month_collection' => 0.0,
                'recent_payments' => [],
                'outstanding_assessments' => []
            ];

            try {
                $paymentModel = new \Payment();

                // Each payment row represents one transaction.
                $payments = $paymentModel->getAll();

                // Each assessment appears once, preventing duplicate
                // outstanding balances for assessments with partial payments.
                $assessments = $paymentModel->getAssessments();

                $today = date('Y-m-d');
                $currentMonth = date('Y-m');

                foreach ($payments as $payment) {
                    $amountPaid = (float) ($payment['amount_paid'] ?? 0);
                    $stats['total_collection'] += $amountPaid;
                    $stats['total_transactions']++;

                    $paymentTimestamp = strtotime(
                        (string) ($payment['payment_date'] ?? '')
                    );

                    if ($paymentTimestamp !== false) {
                        $paymentDate = date('Y-m-d', $paymentTimestamp);
                        $paymentMonth = date('Y-m', $paymentTimestamp);

                        if ($paymentDate === $today) {
                            $stats['today_collection'] += $amountPaid;
                        }

                        if ($paymentMonth === $currentMonth) {
                            $stats['month_collection'] += $amountPaid;
                        }
                    }
                }

                foreach ($assessments as $assessment) {
                    $totalAmount = (float) ($assessment['total_amount'] ?? 0);
                    $totalPaid = (float) ($assessment['total_paid'] ?? 0);
                    $remainingBalance = max(
                        0,
                        (float) ($assessment['remaining_balance'] ?? 0)
                    );

                    if ($totalAmount > 0 && $totalPaid >= $totalAmount) {
                        $status = 'PAID';
                    } elseif ($totalPaid <= 0) {
                        $status = 'UNPAID';
                    } else {
                        $status = 'PARTIAL';
                    }

                    $stats['assessment_status_counts'][$status]++;
                    $stats['total_outstanding'] += $remainingBalance;

                    if ($remainingBalance > 0) {
                        $assessment['remaining_balance'] = $remainingBalance;
                        $stats['outstanding_assessments'][] = $assessment;
                    }
                }

                usort(
                    $stats['outstanding_assessments'],
                    static function (array $a, array $b): int {
                        return (float) ($b['remaining_balance'] ?? 0)
                            <=> (float) ($a['remaining_balance'] ?? 0);
                    }
                );

                $stats['recent_payments'] = array_slice($payments, 0, 5);
                $stats['outstanding_assessments'] = array_slice(
                    $stats['outstanding_assessments'],
                    0,
                    5
                );

                $stats['total_collection'] = round(
                    $stats['total_collection'],
                    2
                );
                $stats['total_outstanding'] = round(
                    $stats['total_outstanding'],
                    2
                );
                $stats['today_collection'] = round(
                    $stats['today_collection'],
                    2
                );
                $stats['month_collection'] = round(
                    $stats['month_collection'],
                    2
                );

            } catch (\Throwable $e) {
                error_log(
                    'Cashier Dashboard Error: ' .
                    $e->getMessage()
                );
            }

            $viewData['cashierStats'] = $stats;
        }

        $this->view('dashboard', $viewData);
    }
}