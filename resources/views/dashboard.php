<?php

/** @var string $title */
/** @var string $username */
/** @var int $role_id */
/** @var array|null $superAdminStats */
/** @var array|null $registrarStats */
/** @var array|null $academicAdminStats */
/** @var array|null $facultyStats */
/** @var array|null $cashierStats */

// ==========================================
// USER ROLE CONFIGURATION
// ==========================================

$currentRoleId = (int) ($role_id ?? $_SESSION['role_id'] ?? 0);
$username      = $username ?? $_SESSION['username'] ?? 'User';

$roleNames = [
    1 => 'Super Administrator',
    2 => 'Registrar',
    3 => 'Academic Administrator',
    4 => 'Faculty',
    5 => 'Student',
    6 => 'Cashier',
];

$roleName = $roleNames[$currentRoleId] ?? 'User';

$isStudent   = ($currentRoleId === 5);
$itemNoun    = $isStudent ? 'Pages' : 'Sections';
$actionLabel = $isStudent ? 'View' : 'Manage';

$dashboardCards = [];

// ==========================================
// ROLE-BASED DASHBOARD ITEMS (WITH GROUPS)
// ==========================================

switch ($currentRoleId) {

    // SUPER ADMINISTRATOR
    case 1:
        $dashboardCards = [
            ['title' => 'Students', 'description' => 'Manage student records', 'url' => '/students', 'group' => 'Records'],
            ['title' => 'Enrollments', 'description' => 'Manage student enrollments', 'url' => '/enrollments', 'group' => 'Records'],
            ['title' => 'Departments', 'description' => 'Manage academic departments', 'url' => '/departments', 'group' => 'Academics'],
            ['title' => 'Programs', 'description' => 'Manage academic programs', 'url' => '/programs', 'group' => 'Academics'],
            ['title' => 'Subjects', 'description' => 'Manage subjects', 'url' => '/subjects', 'group' => 'Academics'],
            ['title' => 'Curriculum', 'description' => 'Manage curriculum', 'url' => '/curriculum', 'group' => 'Academics'],
            ['title' => 'Sections', 'description' => 'Manage class sections', 'url' => '/sections', 'group' => 'Academics'],
            ['title' => 'Class Schedules', 'description' => 'Manage class schedules', 'url' => '/class-schedules', 'group' => 'Academics'],
            ['title' => 'Academic Calendar', 'description' => 'Manage academic calendar', 'url' => '/academic-calendar', 'group' => 'Academics'],
            ['title' => 'Grades', 'description' => 'Manage student grades', 'url' => '/grades', 'group' => 'Academics'],
            ['title' => 'Assessment of Fees', 'description' => 'Manage student assessments', 'url' => '/assessments', 'group' => 'Finance'],
            ['title' => 'Payment Management', 'description' => 'Manage student payments', 'url' => '/payments', 'group' => 'Finance'],
            ['title' => 'Balance Monitoring', 'description' => 'Monitor outstanding balances', 'url' => '/payments/balance-monitoring', 'group' => 'Finance'],
            ['title' => 'User Management', 'description' => 'Manage system accounts', 'url' => '/users', 'group' => 'System'],
            ['title' => 'Reports & Analytics', 'description' => 'View system reports and analytics', 'url' => '/reports/analytics', 'group' => 'System', 'action' => 'View'],
        ];
        break;

    // REGISTRAR
    case 2:
        $dashboardCards = [
            ['title' => 'Students', 'description' => 'View and manage student records', 'url' => '/students', 'group' => 'Records'],
            ['title' => 'Enrollments', 'description' => 'Manage student enrollment', 'url' => '/enrollments', 'group' => 'Records'],
            ['title' => 'Applicant Document Review', 'description' => 'Review applicant applications and submitted requirements', 'url' => '/applicant-document-reviews', 'group' => 'Records'],
            ['title' => 'Enrollment Report', 'description' => 'View enrollment reports', 'url' => '/reports/enrollment', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Student Masterlist', 'description' => 'View student masterlist', 'url' => '/reports/masterlist', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Analytics', 'description' => 'View enrollment analytics', 'url' => '/reports/analytics', 'group' => 'Reports', 'action' => 'View'],
        ];
        break;

    // ACADEMIC ADMINISTRATOR
    case 3:
        $dashboardCards = [
            ['title' => 'Departments', 'description' => 'Manage academic departments', 'url' => '/departments', 'group' => 'Academics'],
            ['title' => 'Programs', 'description' => 'Manage academic programs', 'url' => '/programs', 'group' => 'Academics'],
            ['title' => 'Subjects', 'description' => 'Manage academic subjects', 'url' => '/subjects', 'group' => 'Academics'],
            ['title' => 'Curriculum', 'description' => 'Manage curriculum', 'url' => '/curriculum', 'group' => 'Academics'],
            ['title' => 'Sections', 'description' => 'Manage class sections', 'url' => '/sections', 'group' => 'Academics'],
            ['title' => 'Class Schedules', 'description' => 'Manage class schedules', 'url' => '/class-schedules', 'group' => 'Academics'],
            ['title' => 'Academic Calendar', 'description' => 'Manage academic calendar', 'url' => '/academic-calendar', 'group' => 'Academics'],
            ['title' => 'Grades', 'description' => 'View and manage grades', 'url' => '/grades', 'group' => 'Academics'],
            ['title' => 'Enrollment Report', 'description' => 'View enrollment reports', 'url' => '/reports/enrollment', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Student Masterlist', 'description' => 'View student masterlist', 'url' => '/reports/masterlist', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Grade Report', 'description' => 'View grade reports', 'url' => '/reports/grades', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Analytics', 'description' => 'View academic analytics', 'url' => '/reports/analytics', 'group' => 'Reports', 'action' => 'View'],
        ];
        break;

    // FACULTY
    case 4:
        $dashboardCards = [
            ['title' => 'My Students', 'description' => 'View and manage students assigned to your classes', 'url' => '/faculty/my-students', 'group' => 'Teaching'],
            ['title' => 'Class Schedules', 'description' => 'View class schedules', 'url' => '/class-schedules', 'group' => 'Teaching', 'action' => 'View'],
            ['title' => 'Virtual Classroom', 'description' => 'Manage online classrooms, announcements, resources and activities', 'url' => '/classroom', 'group' => 'Teaching'],
            ['title' => 'Grades', 'description' => 'Manage student grades', 'url' => '/grades', 'group' => 'Teaching'],
            ['title' => 'Academic Standing', 'description' => 'View academic standing', 'url' => '/grades/academic-standing', 'group' => 'Teaching', 'action' => 'View'],
            ['title' => 'Report of Grades', 'description' => 'View report of grades', 'url' => '/grades/report-of-grades', 'group' => 'Teaching', 'action' => 'View'],
            ['title' => 'Grade Report', 'description' => 'View grade reports', 'url' => '/reports/grades', 'group' => 'Reports', 'action' => 'View'],
        ];
        break;

    // STUDENT
    case 5:
        $dashboardCards = [
            ['title' => 'My Profile', 'description' => 'View your personal and student information', 'url' => '/student-portal/profile', 'group' => 'My Portal'],
            ['title' => 'My Enrollment', 'description' => 'View your enrollment records', 'url' => '/student-portal/enrollments', 'group' => 'My Portal'],
            ['title' => 'My Grades', 'description' => 'View your academic grades', 'url' => '/student-portal/grades', 'group' => 'My Portal'],
            ['title' => 'My Assessment', 'description' => 'View your tuition and assessment details', 'url' => '/student-portal/assessment', 'group' => 'My Portal'],
            ['title' => 'My Payments', 'description' => 'View your payment history and records', 'url' => '/student-portal/payments', 'group' => 'My Portal'],
            ['title' => 'My Class Schedule', 'description' => 'View your subjects, instructors, days and times', 'url' => '/student-portal/class-schedule', 'group' => 'My Portal'],
            ['title' => 'Virtual Classroom', 'description' => 'Access online classes, announcements, resources and activities', 'url' => '/classroom', 'group' => 'My Portal', 'action' => 'Open'],
        ];
        break;

    // CASHIER
    case 6:
        $dashboardCards = [
            ['title' => 'Assessment of Fees', 'description' => 'View and manage student assessments', 'url' => '/assessments', 'group' => 'Finance'],
            ['title' => 'Payment Management', 'description' => 'Record and manage student payments', 'url' => '/payments', 'group' => 'Finance'],
            ['title' => 'Balance Monitoring', 'description' => 'Monitor unpaid student balances', 'url' => '/payments/balance-monitoring', 'group' => 'Finance'],
            ['title' => 'Payment History', 'description' => 'View payment records', 'url' => '/payments/history', 'group' => 'Finance', 'action' => 'View'],
            ['title' => 'Financial Report', 'description' => 'View financial reports', 'url' => '/reports/financial', 'group' => 'Reports', 'action' => 'View'],
            ['title' => 'Analytics', 'description' => 'View financial analytics', 'url' => '/reports/analytics', 'group' => 'Reports', 'action' => 'View'],
        ];
        break;
}

// ==========================================
// LAYERED DUOTONE SVG ICONS (INSTANT LOAD)
// ==========================================

$svgLibrary = [
    'users' => '<circle cx="9" cy="8" r="3.5" fill="currentColor" fill-opacity="0.2"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5" fill="currentColor" fill-opacity="0.14"/>'
             . '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/>'
             . '<circle cx="17.5" cy="9" r="2.5"/><path d="M17.5 14.5c2.8 0 4.5 1.4 4.5 4.2"/>',
    'user'  => '<rect x="3" y="4" width="18" height="16" rx="3" fill="currentColor" fill-opacity="0.14"/>'
             . '<rect x="3" y="4" width="18" height="16" rx="3"/>'
             . '<circle cx="9.5" cy="10" r="2.2" fill="currentColor" fill-opacity="0.25"/><circle cx="9.5" cy="10" r="2.2"/>'
             . '<path d="M6.2 16c.6-1.8 1.9-2.7 3.3-2.7s2.7.9 3.3 2.7M15 9.5h3.5M15 13h2.5"/>',
    'building' => '<rect x="4" y="3" width="16" height="18" rx="2" fill="currentColor" fill-opacity="0.14"/>'
                . '<rect x="10" y="16" width="4" height="5" fill="currentColor" fill-opacity="0.25"/>'
                . '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7.5h2M13 7.5h2M9 11.5h2M13 11.5h2M10 21v-5h4v5"/>',
    'cap'   => '<path d="M2 9.5L12 4.5l10 5-10 5-10-5z" fill="currentColor" fill-opacity="0.24"/>'
             . '<path d="M6 11.8v4.7c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-4.7" fill="currentColor" fill-opacity="0.1"/>'
             . '<path d="M2 9.5L12 4.5l10 5-10 5-10-5z"/><path d="M6 11.8v4.7c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-4.7"/>'
             . '<path d="M21 10v5.5"/><circle cx="21" cy="16.5" r="1" fill="currentColor"/>',
    'book'  => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v16H5.5A2.5 2.5 0 0 0 3 21V5.5z" fill="currentColor" fill-opacity="0.18"/>'
             . '<path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v16h6.5A2.5 2.5 0 0 1 21 21V5.5z" fill="currentColor" fill-opacity="0.08"/>'
             . '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v16H5.5A2.5 2.5 0 0 0 3 21V5.5z"/>'
             . '<path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v16h6.5A2.5 2.5 0 0 1 21 21V5.5z"/>'
             . '<path d="M6 7.5h3M6 11h3M15 7.5h3M15 11h3"/>',
    'layers' => '<polygon points="12 2.5 2.5 7.5 12 12.5 21.5 7.5 12 2.5" fill="currentColor" fill-opacity="0.22"/>'
              . '<polygon points="12 2.5 2.5 7.5 12 12.5 21.5 7.5 12 2.5"/>'
              . '<polyline points="2.5 12 12 17 21.5 12"/><polyline points="2.5 16.5 12 21.5 21.5 16.5"/>',
    'list'  => '<rect x="3.5" y="3.5" width="17" height="17" rx="2.5" fill="currentColor" fill-opacity="0.12"/>'
             . '<rect x="3.5" y="3.5" width="17" height="17" rx="2.5"/>'
             . '<path d="M9.5 8.5h7M9.5 12h7M9.5 15.5h5"/>'
             . '<circle cx="6.8" cy="8.5" r="1" fill="currentColor"/><circle cx="6.8" cy="12" r="1" fill="currentColor"/><circle cx="6.8" cy="15.5" r="1" fill="currentColor"/>',
    'file'  => '<path d="M6 3h9l4 4v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" fill="currentColor" fill-opacity="0.14"/>'
             . '<path d="M6 3h9l4 4v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/>'
             . '<path d="M15 3v4h4M8.5 11.5h7M8.5 15.5h5"/>',
    'calendar' => '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5" fill="currentColor" fill-opacity="0.12"/>'
                . '<path d="M3 9.5h18V7a2.5 2.5 0 0 0-2.5-2.5h-13A2.5 2.5 0 0 0 3 7v2.5z" fill="currentColor" fill-opacity="0.24"/>'
                . '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M3 9.5h18M8 2.8v3.4M16 2.8v3.4"/>'
                . '<circle cx="8" cy="13.5" r="1" fill="currentColor"/><circle cx="12" cy="13.5" r="1" fill="currentColor"/><circle cx="16" cy="13.5" r="1" fill="currentColor"/>',
    'clock' => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><circle cx="12" cy="12" r="9"/>'
             . '<circle cx="12" cy="12" r="1.2" fill="currentColor"/><path d="M12 6.8V12l3.6 2.2"/>',
    'card'  => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5" fill="currentColor" fill-opacity="0.14"/>'
             . '<path d="M2.5 9.5h19v2.5h-19z" fill="currentColor" fill-opacity="0.22"/>'
             . '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path d="M2.5 9.8h19M6.5 14.8h4.5"/>'
             . '<circle cx="17" cy="14.8" r="1.2" fill="currentColor"/>',
    'chart' => '<rect x="4" y="13" width="3.5" height="7" rx="1" fill="currentColor" fill-opacity="0.22"/>'
             . '<rect x="10.25" y="9.5" width="3.5" height="10.5" rx="1" fill="currentColor" fill-opacity="0.22"/>'
             . '<rect x="16.5" y="6" width="3.5" height="14" rx="1" fill="currentColor" fill-opacity="0.22"/>'
             . '<rect x="4" y="13" width="3.5" height="7" rx="1"/><rect x="10.25" y="9.5" width="3.5" height="10.5" rx="1"/><rect x="16.5" y="6" width="3.5" height="14" rx="1"/>'
             . '<path d="M4.5 9.5L10.5 6l4 1.5L19.5 3.5M16.5 3.5h3v3"/>',
    'gear'  => '<circle cx="12" cy="12" r="7.5" fill="currentColor" fill-opacity="0.12"/>'
             . '<circle cx="12" cy="12" r="3" fill="currentColor" fill-opacity="0.24"/><circle cx="12" cy="12" r="3"/>'
             . '<path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/>',
    'award' => '<circle cx="12" cy="8.5" r="5.5" fill="currentColor" fill-opacity="0.2"/><circle cx="12" cy="8.5" r="5.5"/>'
             . '<path d="M8.5 13.5L7 21.5l5-2.8 5 2.8-1.5-8"/>',
    'shield' => '<path d="M12 3l7 3v5c0 4.8-3 8.8-7 10-4-1.2-7-5.2-7-10V6l7-3z" fill="currentColor" fill-opacity="0.15"/>'
              . '<path d="M12 3l7 3v5c0 4.8-3 8.8-7 10-4-1.2-7-5.2-7-10V6l7-3z"/>'
              . '<path d="M9.2 12l1.8 1.8 3.8-3.8"/>',
];

$moduleIcons = [
    'Students' => 'users',
    'Departments' => 'building',
    'Programs' => 'cap',
    'Subjects' => 'book',
    'Curriculum' => 'list',
    'Sections' => 'layers',
    'Enrollments' => 'file',
    'Document Review' => 'shield',
    'Applicant Document Review' => 'shield',
    'Class Schedules' => 'clock',
    'Academic Calendar' => 'calendar',
    'Grades' => 'cap',
    'Assessment of Fees' => 'file',
    'Payment Management' => 'card',
    'Balance Monitoring' => 'chart',
    'User Management' => 'gear',
    'Reports & Analytics' => 'chart',
    'Enrollment Report' => 'file',
    'Student Masterlist' => 'users',
    'Analytics' => 'chart',
    'Academic Standing' => 'award',
    'Report of Grades' => 'file',
    'Grade Report' => 'file',
    'My Profile' => 'user',
    'My Enrollment' => 'file',
    'My Grades' => 'cap',
    'My Assessment' => 'file',
    'My Payments' => 'card',
    'My Class Schedule' => 'clock',
    'Virtual Classroom' => 'book',
    'Payment History' => 'clock',
    'Financial Report' => 'card',
];

$renderSvg = function (string $key) use ($svgLibrary): string {
    $paths = $svgLibrary[$key] ?? $svgLibrary['list'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
};

$groups = array_values(array_unique(array_column($dashboardCards, 'group')));
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>

<section class="dashboard-container">

    <!-- Dashboard Heading + Search / Date Pill -->
    <div class="dashboard-header">
        <div>
            <span class="dashboard-eyebrow">ACADEMIC INFORMATION SYSTEM</span>
            <h1>Welcome, <?= $e($username) ?>!</h1>
            <p>
                <?= $e($roleName) ?> Dashboard
                <?php if ($currentRoleId !== 1 && $currentRoleId !== 2 && $currentRoleId !== 3 && $currentRoleId !== 4 && $currentRoleId !== 6): ?>
                    &bull; <span id="dashboardVisibleCount"><?= count($dashboardCards) ?></span> Available <?= $e($itemNoun) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="dashboard-controls">
            <?php if ($currentRoleId === 1 || $currentRoleId === 2 || $currentRoleId === 3 || $currentRoleId === 4 || $currentRoleId === 6): ?>
                <div class="dashboard-date-badge" aria-label="Current date">
                    <span class="date-dot" aria-hidden="true"></span>
                    <span><?= $e(date('l, M j, Y')) ?></span>
                </div>
            <?php elseif (!empty($dashboardCards)): ?>
                <div class="dashboard-search">
                    <svg class="search-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <input type="search" id="dashboardSearch" placeholder="Search <?= strtolower($e($itemNoun)) ?>..." autocomplete="off">
                    <button type="button" class="search-clear" id="dashboardSearchClear" aria-label="Clear search" hidden>&times;</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (
        $currentRoleId === 1 &&
        is_array($superAdminStats ?? null)
    ): ?>
        <!-- SUPER ADMINISTRATOR SUMMARY -->
        <section class="admin-summary" aria-label="Administrative overview">
            <div class="admin-summary-heading">
                <div>
                    <span class="admin-summary-eyebrow">SYSTEM OVERVIEW</span>
                    <h2>Administrative Summary</h2>
                    <p>Quick overview of users, students, enrollments, and academic activities.</p>
                </div>
            </div>

            <!-- TOP ROW: EQUAL-HEIGHT KPI CARDS -->
            <div class="admin-summary-grid">
                <article class="admin-summary-card kpi-users">
                    <div class="admin-kpi-top">
                        <div class="admin-summary-icon users-icon" aria-hidden="true">
                            <?= $renderSvg('users') ?>
                        </div>
                        <span class="admin-kpi-badge">Accounts</span>
                    </div>

                    <div class="admin-kpi-body">
                        <div class="admin-summary-label">Total User Accounts</div>
                        <div class="admin-summary-value">
                            <?= number_format((int) ($superAdminStats['total_users'] ?? 0)) ?>
                        </div>
                    </div>

                    <div class="admin-kpi-footer">
                        <div class="admin-summary-meta">
                            <span class="status-pill status-active">
                                <?= number_format((int) ($superAdminStats['active_users'] ?? 0)) ?> Active
                            </span>
                            <span class="status-pill status-neutral">
                                <?= number_format((int) ($superAdminStats['inactive_users'] ?? 0)) ?> Inactive
                            </span>
                            <span class="status-pill status-locked">
                                <?= number_format((int) ($superAdminStats['locked_users'] ?? 0)) ?> Locked
                            </span>
                        </div>
                    </div>
                </article>

                <article class="admin-summary-card kpi-students">
                    <div class="admin-kpi-top">
                        <div class="admin-summary-icon students-icon" aria-hidden="true">
                            <?= $renderSvg('cap') ?>
                        </div>
                        <span class="admin-kpi-badge">Directory</span>
                    </div>

                    <div class="admin-kpi-body">
                        <div class="admin-summary-label">Total Students</div>
                        <div class="admin-summary-value">
                            <?= number_format((int) ($superAdminStats['total_students'] ?? 0)) ?>
                        </div>
                    </div>

                    <div class="admin-kpi-footer">
                        <div class="admin-summary-meta">
                            <a href="/students" class="admin-kpi-link">View student records &rarr;</a>
                        </div>
                    </div>
                </article>

                <article class="admin-summary-card kpi-enrollments">
                    <div class="admin-kpi-top">
                        <div class="admin-summary-icon enrollment-icon" aria-hidden="true">
                            <?= $renderSvg('file') ?>
                        </div>
                        <span class="admin-kpi-badge">Registrations</span>
                    </div>

                    <div class="admin-kpi-body">
                        <div class="admin-summary-label">Total Enrollments</div>
                        <div class="admin-summary-value">
                            <?= number_format((int) ($superAdminStats['total_enrollments'] ?? 0)) ?>
                        </div>
                    </div>

                    <div class="admin-kpi-footer">
                        <div class="admin-summary-meta">
                            <span class="status-pill status-pending">
                                <?= number_format((int) ($superAdminStats['pending_enrollments'] ?? 0)) ?> Pending
                            </span>
                            <span class="status-pill status-active">
                                <?= number_format((int) ($superAdminStats['approved_enrollments'] ?? 0)) ?> Approved
                            </span>
                        </div>
                        <div class="admin-summary-meta admin-summary-secondary">
                            <?= number_format((int) ($superAdminStats['rejected_enrollments'] ?? 0)) ?> Rejected
                            &bull;
                            <?= number_format((int) ($superAdminStats['cancelled_enrollments'] ?? 0)) ?> Cancelled
                        </div>
                    </div>
                </article>
            </div>

            <!-- MIDDLE ROW: BALANCED 2-COLUMN SPLIT (EVENTS + USER ROLES) -->
            <div class="admin-middle-grid">

                <!-- UPCOMING ACADEMIC EVENTS -->
                <div class="admin-events-card">
                    <div class="admin-widget-heading">
                        <div class="admin-widget-title-wrap">
                            <div class="admin-widget-icon events-icon" aria-hidden="true">
                                <?= $renderSvg('calendar') ?>
                            </div>
                            <div>
                                <span class="admin-widget-eyebrow">ACADEMIC CALENDAR</span>
                                <h3>Upcoming Academic Events</h3>
                                <p>Scheduled activities and milestones</p>
                            </div>
                        </div>
                        <a href="/academic-calendar" class="admin-events-cta">View Calendar &rarr;</a>
                    </div>

                    <?php
                        $upcomingEvents = $superAdminStats['upcoming_events'] ?? [];
                    ?>

                    <?php if (!empty($upcomingEvents) && is_array($upcomingEvents)): ?>
                        <div class="admin-events-list">
                            <?php foreach ($upcomingEvents as $event): ?>
                                <?php
                                    $eventTitle = (string) ($event['event_title'] ?? 'Academic Event');
                                    $eventType = (string) ($event['event_type'] ?? 'Event');
                                    $eventDate = (string) ($event['start_date'] ?? '');
                                    $eventMonth = '';
                                    $eventDay = '';
                                    $formattedEventDate = $eventDate;

                                    try {
                                        if ($eventDate !== '') {
                                            $dt = new DateTimeImmutable($eventDate);
                                            $eventMonth = strtoupper($dt->format('M'));
                                            $eventDay = $dt->format('d');
                                            $formattedEventDate = $dt->format('M d, Y');
                                        }
                                    } catch (Throwable $dateError) {
                                        $formattedEventDate = $eventDate;
                                    }
                                ?>
                                <div class="admin-event-item">
                                    <div class="admin-event-cal-badge" aria-hidden="true">
                                        <?php if ($eventMonth !== '' && $eventDay !== ''): ?>
                                            <span class="cal-month"><?= $e($eventMonth) ?></span>
                                            <span class="cal-day"><?= $e($eventDay) ?></span>
                                        <?php else: ?>
                                            <span class="cal-fallback"><?= $e($formattedEventDate ?: 'TBA') ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="admin-event-details">
                                        <strong><?= $e($eventTitle) ?></strong>
                                        <div class="admin-event-sub">
                                            <span class="event-type-pill"><?= $e($eventType) ?></span>
                                            <span class="event-full-date"><?= $e($formattedEventDate) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="admin-events-empty">
                            No upcoming academic events scheduled.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- USER ACCOUNTS BY ROLE WIDGET -->
                <div class="admin-role-card">
                    <div class="admin-widget-heading">
                        <div class="admin-widget-title-wrap">
                            <div class="admin-widget-icon roles-icon" aria-hidden="true">
                                <?= $renderSvg('shield') ?>
                            </div>
                            <div>
                                <span class="admin-widget-eyebrow">ACCESS CONTROL</span>
                                <h3>User Accounts by Role</h3>
                                <p>Distribution of registered accounts</p>
                            </div>
                        </div>
                        <span class="admin-role-total">
                            <?= number_format((int) ($superAdminStats['total_users'] ?? 0)) ?> Accounts
                        </span>
                    </div>

                    <?php
                        $usersByRole = $superAdminStats['users_by_role'] ?? [];
                        $maxRoleUsers = 1;

                        if (is_array($usersByRole) && !empty($usersByRole)) {
                            $maxRoleUsers = max(
                                1,
                                max(array_map(
                                    static fn($item): int => (int) ($item['total'] ?? 0),
                                    $usersByRole
                                ))
                            );
                        }
                    ?>

                    <?php if (!empty($usersByRole) && is_array($usersByRole)): ?>
                        <div class="admin-role-list">
                            <?php foreach ($usersByRole as $role): ?>
                                <?php
                                    $roleLabel = (string) ($role['role_name'] ?? 'Unassigned');
                                    $roleTotal = max(0, (int) ($role['total'] ?? 0));

                                    $rolePercentage = (int) round(
                                        ($roleTotal / $maxRoleUsers) * 100
                                    );

                                    $rolePercentage = max(
                                        0,
                                        min(100, $rolePercentage)
                                    );

                                    $sharePercentage = (int) round(
                                        (
                                            $roleTotal /
                                            max(1, (int) ($superAdminStats['total_users'] ?? 0))
                                        ) * 100
                                    );
                                ?>

                                <div class="admin-role-item">
                                    <div class="admin-role-label">
                                        <strong><?= $e($roleLabel) ?></strong>
                                        <span>
                                            <?= number_format($roleTotal) ?>
                                            <small>(<?= $sharePercentage ?>%)</small>
                                        </span>
                                    </div>

                                    <div
                                        class="admin-role-track"
                                        role="progressbar"
                                        aria-label="<?= $e($roleLabel) ?> accounts"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-valuenow="<?= $rolePercentage ?>"
                                    >
                                        <div
                                            class="admin-role-fill"
                                            style="width: <?= $rolePercentage ?>%;"
                                        ></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="admin-role-empty">
                            No user account records available.
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- STUDENT POPULATION STATISTICS WIDGET -->
            <?php
                $studentTotal = max(
                    0,
                    (int) ($superAdminStats['total_students'] ?? 0)
                );

                $studentStatuses = $superAdminStats['student_status_counts'] ?? [];
                $studentsByProgram = $superAdminStats['students_by_program'] ?? [];
                $studentsByDepartment = $superAdminStats['students_by_department'] ?? [];

                $maxStudentStatus = 1;
                $maxProgramStudents = 1;
                $maxDepartmentStudents = 1;

                if (is_array($studentStatuses) && !empty($studentStatuses)) {
                    $maxStudentStatus = max(1, max(array_map(
                        static fn($item): int => (int) ($item['total'] ?? 0),
                        $studentStatuses
                    )));
                }

                if (is_array($studentsByProgram) && !empty($studentsByProgram)) {
                    $maxProgramStudents = max(1, max(array_map(
                        static fn($item): int => (int) ($item['total'] ?? 0),
                        $studentsByProgram
                    )));
                }

                if (is_array($studentsByDepartment) && !empty($studentsByDepartment)) {
                    $maxDepartmentStudents = max(1, max(array_map(
                        static fn($item): int => (int) ($item['total'] ?? 0),
                        $studentsByDepartment
                    )));
                }
            ?>

            <div class="admin-population-card">
                <div class="admin-population-heading">
                    <div class="admin-widget-title-wrap">
                        <div class="admin-widget-icon population-icon" aria-hidden="true">
                            <?= $renderSvg('cap') ?>
                        </div>
                        <div>
                            <span class="admin-widget-eyebrow eyebrow-teal">STUDENT DIRECTORY</span>
                            <h3>Student Population Statistics</h3>
                            <p>Distribution of students by status, academic program, and department</p>
                        </div>
                    </div>

                    <div class="admin-population-total">
                        <span>Total Students</span>
                        <strong><?= number_format($studentTotal) ?></strong>
                    </div>
                </div>

                <div class="admin-population-grid">

                    <!-- STUDENT STATUS -->
                    <section class="admin-population-section">
                        <div class="admin-pop-sec-head">
                            <h4>Student Status</h4>
                            <p class="admin-population-description">Current student record status</p>
                        </div>

                        <?php if (is_array($studentStatuses) && !empty($studentStatuses)): ?>
                            <div class="admin-population-list">
                                <?php foreach ($studentStatuses as $item): ?>
                                    <?php
                                        $statusName = (string) ($item['status'] ?? 'unspecified');
                                        $statusTotal = max(0, (int) ($item['total'] ?? 0));
                                        $statusWidth = (int) round(
                                            ($statusTotal / $maxStudentStatus) * 100
                                        );
                                        $statusShare = (int) round(
                                            ($statusTotal / max(1, $studentTotal)) * 100
                                        );
                                        $statusLabel = ucwords(str_replace(
                                            ['_', '-'],
                                            ' ',
                                            $statusName
                                        ));
                                    ?>

                                    <div class="admin-population-item">
                                        <div class="admin-population-label">
                                            <strong><?= $e($statusLabel) ?></strong>
                                            <span>
                                                <?= number_format($statusTotal) ?>
                                                <small>(<?= $statusShare ?>%)</small>
                                            </span>
                                        </div>
                                        <div class="admin-population-track"
                                             role="progressbar"
                                             aria-label="<?= $e($statusLabel) ?> students"
                                             aria-valuemin="0"
                                             aria-valuemax="100"
                                             aria-valuenow="<?= $statusShare ?>">
                                            <div class="admin-population-fill status-fill"
                                                 style="width: <?= $statusWidth ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="admin-population-empty">No student status records available.</div>
                        <?php endif; ?>
                    </section>

                    <!-- STUDENTS BY PROGRAM -->
                    <section class="admin-population-section">
                        <div class="admin-pop-sec-head">
                            <h4>Students by Program</h4>
                            <p class="admin-population-description">Student population per academic program</p>
                        </div>

                        <?php if (is_array($studentsByProgram) && !empty($studentsByProgram)): ?>
                            <div class="admin-population-list">
                                <?php foreach ($studentsByProgram as $item): ?>
                                    <?php
                                        $programCode = trim((string) ($item['program_code'] ?? ''));
                                        $programName = trim((string) ($item['program_name'] ?? 'Unassigned Program'));
                                        $programTotal = max(0, (int) ($item['total'] ?? 0));
                                        $programWidth = (int) round(
                                            ($programTotal / $maxProgramStudents) * 100
                                        );
                                        $programShare = (int) round(
                                            ($programTotal / max(1, $studentTotal)) * 100
                                        );
                                    ?>

                                    <div class="admin-population-item">
                                        <div class="admin-population-label">
                                            <div class="admin-population-name">
                                                <strong><?= $e($programCode !== '' ? $programCode : $programName) ?></strong>
                                                <small><?= $e($programName) ?></small>
                                            </div>
                                            <span>
                                                <?= number_format($programTotal) ?>
                                                <small>(<?= $programShare ?>%)</small>
                                            </span>
                                        </div>
                                        <div class="admin-population-track"
                                             role="progressbar"
                                             aria-label="<?= $e($programName) ?> students"
                                             aria-valuemin="0"
                                             aria-valuemax="100"
                                             aria-valuenow="<?= $programShare ?>">
                                            <div class="admin-population-fill program-fill"
                                                 style="width: <?= $programWidth ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="admin-population-empty">No program distribution available.</div>
                        <?php endif; ?>
                    </section>

                    <!-- STUDENTS BY DEPARTMENT -->
                    <section class="admin-population-section">
                        <div class="admin-pop-sec-head">
                            <h4>Students by Department</h4>
                            <p class="admin-population-description">Student population per department</p>
                        </div>

                        <?php if (is_array($studentsByDepartment) && !empty($studentsByDepartment)): ?>
                            <div class="admin-population-list">
                                <?php foreach ($studentsByDepartment as $item): ?>
                                    <?php
                                        $departmentName = (string) (
                                            $item['department_name'] ?? 'Unassigned Department'
                                        );
                                        $departmentTotal = max(0, (int) ($item['total'] ?? 0));
                                        $departmentWidth = (int) round(
                                            ($departmentTotal / $maxDepartmentStudents) * 100
                                        );
                                        $departmentShare = (int) round(
                                            ($departmentTotal / max(1, $studentTotal)) * 100
                                        );
                                    ?>

                                    <div class="admin-population-item">
                                        <div class="admin-population-label">
                                            <strong><?= $e($departmentName) ?></strong>
                                            <span>
                                                <?= number_format($departmentTotal) ?>
                                                <small>(<?= $departmentShare ?>%)</small>
                                            </span>
                                        </div>
                                        <div class="admin-population-track"
                                             role="progressbar"
                                             aria-label="<?= $e($departmentName) ?> students"
                                             aria-valuemin="0"
                                             aria-valuemax="100"
                                             aria-valuenow="<?= $departmentShare ?>">
                                            <div class="admin-population-fill department-fill"
                                                 style="width: <?= $departmentWidth ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="admin-population-empty">No department distribution available.</div>
                        <?php endif; ?>
                    </section>

                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (
        $currentRoleId === 2 &&
        is_array($registrarStats ?? null)
    ): ?>
        <?php
            $registrarTotalStudents = (int) ($registrarStats['total_students'] ?? 0);
            $registrarTotalEnrollments = (int) ($registrarStats['total_enrollments'] ?? 0);
            $registrarPendingEnrollments = (int) ($registrarStats['pending_enrollments'] ?? 0);
            $registrarPendingDocuments = (int) (
                $registrarStats['pending_document_reviews']
                ?? $registrarStats['pending_documents']
                ?? 0
            );

            $registrarPendingApplicantApps = (int) ($registrarStats['pending_applicant_applications'] ?? 0);
            $registrarPendingTotal = (int) (
                $registrarStats['pending_total']
                ?? ($registrarPendingEnrollments + $registrarPendingApplicantApps)
            );

            $registrarApproved = (int) ($registrarStats['approved_enrollments'] ?? 0);
            $registrarRejected = (int) ($registrarStats['rejected_enrollments'] ?? 0);
            $registrarCancelled = (int) ($registrarStats['cancelled_enrollments'] ?? 0);

            $registrarRecentStudents = is_array($registrarStats['recent_students'] ?? null)
                ? $registrarStats['recent_students']
                : [];

            $registrarPrograms = is_array($registrarStats['enrollments_by_program'] ?? null)
                ? $registrarStats['enrollments_by_program']
                : [];

            $registrarPendingApplications = is_array($registrarStats['pending_applications'] ?? null)
                ? $registrarStats['pending_applications']
                : [];

            $registrarMaxProgramTotal = 1;
            foreach ($registrarPrograms as $registrarProgram) {
                $registrarMaxProgramTotal = max(
                    $registrarMaxProgramTotal,
                    (int) ($registrarProgram['total'] ?? 0)
                );
            }
        ?>

        <section class="registrar-dashboard" aria-label="Registrar dashboard overview">

            <!-- REGISTRAR SUMMARY -->
            <div class="registrar-section-heading">
                <div>
                    <span class="registrar-eyebrow">REGISTRAR OVERVIEW</span>
                    <h2>Registrar Summary</h2>
                    <p>Overview of student records, enrollment processing, and applicant document reviews.</p>
                </div>
                <a href="/applicant-document-reviews" class="registrar-widget-link">Open Document Review &rarr;</a>
            </div>

            <div class="registrar-kpi-grid">
                <article class="registrar-kpi-card registrar-kpi-students">
                    <div class="registrar-kpi-icon" aria-hidden="true">
                        <?= $renderSvg('users') ?>
                    </div>
                    <div class="registrar-kpi-label">Total Students</div>
                    <div class="registrar-kpi-value"><?= number_format($registrarTotalStudents) ?></div>
                    <a href="/students" class="registrar-kpi-link">View student records <span aria-hidden="true">&rarr;</span></a>
                </article>

                <article class="registrar-kpi-card registrar-kpi-enrollments">
                    <div class="registrar-kpi-icon" aria-hidden="true">
                        <?= $renderSvg('file') ?>
                    </div>
                    <div class="registrar-kpi-label">Total Enrollments</div>
                    <div class="registrar-kpi-value"><?= number_format($registrarTotalEnrollments) ?></div>
                    <a href="/enrollments" class="registrar-kpi-link">View enrollments <span aria-hidden="true">&rarr;</span></a>
                </article>

                <article class="registrar-kpi-card registrar-kpi-pending">
                    <div class="registrar-kpi-icon" aria-hidden="true">
                        <?= $renderSvg('clock') ?>
                    </div>
                    <div class="registrar-kpi-label">Pending Enrollments</div>
                    <div class="registrar-kpi-value"><?= number_format($registrarPendingTotal) ?></div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        <?= number_format($registrarPendingEnrollments) ?> enrollment(s) &middot;
                        <?= number_format($registrarPendingApplicantApps) ?> application(s)
                    </div>
                    <a href="/enrollments" class="registrar-kpi-link">Review applications <span aria-hidden="true">&rarr;</span></a>
                </article>

                <article class="registrar-kpi-card registrar-kpi-documents">
                    <div class="registrar-kpi-icon" aria-hidden="true">
                        <?= $renderSvg('shield') ?>
                    </div>
                    <div class="registrar-kpi-label">Document Reviews</div>
                    <div class="registrar-kpi-value"><?= number_format($registrarPendingDocuments) ?></div>
                    <a href="/applicant-document-reviews" class="registrar-kpi-link">Review documents <span aria-hidden="true">&rarr;</span></a>
                </article>
            </div>

            <!-- ENROLLMENT STATUS OVERVIEW -->
            <section class="registrar-widget">
                <div class="registrar-widget-heading">
                    <div>
                        <h3>Enrollment Status Overview</h3>
                        <p>Current distribution of enrollment records by status.</p>
                    </div>
                    <a href="/enrollments" class="registrar-widget-link">View all &rarr;</a>
                </div>

                <div class="registrar-status-grid">
                    <div class="registrar-status-item">
                        <span class="registrar-status-dot status-dot-approved"></span>
                        <span class="registrar-status-name">Approved</span>
                        <strong><?= number_format($registrarApproved) ?></strong>
                    </div>
                    <div class="registrar-status-item">
                        <span class="registrar-status-dot status-dot-pending"></span>
                        <span class="registrar-status-name">Pending</span>
                        <strong><?= number_format($registrarPendingEnrollments) ?></strong>
                    </div>
                    <div class="registrar-status-item">
                        <span class="registrar-status-dot status-dot-rejected"></span>
                        <span class="registrar-status-name">Rejected</span>
                        <strong><?= number_format($registrarRejected) ?></strong>
                    </div>
                    <div class="registrar-status-item">
                        <span class="registrar-status-dot status-dot-cancelled"></span>
                        <span class="registrar-status-name">Cancelled</span>
                        <strong><?= number_format($registrarCancelled) ?></strong>
                    </div>
                </div>
            </section>

            <div class="registrar-two-column">

                <!-- RECENT STUDENT REGISTRATIONS -->
                <section class="registrar-widget">
                    <div class="registrar-widget-heading">
                        <div>
                            <h3>Recent Student Registrations</h3>
                            <p>Latest student records added to the system.</p>
                        </div>
                        <a href="/students" class="registrar-widget-link">View all &rarr;</a>
                    </div>

                    <?php if (!empty($registrarRecentStudents)): ?>
                        <div class="registrar-record-list">
                            <?php foreach ($registrarRecentStudents as $registrarStudent): ?>
                                <?php
                                    $registrarStudentName = trim(
                                        (string) ($registrarStudent['first_name'] ?? '') . ' ' .
                                        (string) ($registrarStudent['last_name'] ?? '')
                                    );

                                    $registrarCreatedAt = trim((string) ($registrarStudent['created_at'] ?? ''));
                                    $registrarCreatedTimestamp = $registrarCreatedAt !== ''
                                        ? strtotime($registrarCreatedAt)
                                        : false;
                                ?>
                                <div class="registrar-record-item">
                                    <div class="registrar-record-avatar" aria-hidden="true">
                                        <?= $e(strtoupper(substr($registrarStudentName !== '' ? $registrarStudentName : 'S', 0, 1))) ?>
                                    </div>
                                    <div class="registrar-record-info">
                                        <strong><?= $e($registrarStudentName !== '' ? $registrarStudentName : 'Unnamed Student') ?></strong>
                                        <span><?= $e($registrarStudent['student_number'] ?? 'No student number') ?></span>
                                    </div>
                                    <div class="registrar-record-date">
                                        <?= $registrarCreatedTimestamp !== false
                                            ? $e(date('M j, Y', $registrarCreatedTimestamp))
                                            : 'Date unavailable' ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="registrar-empty-state">No student registrations available yet.</div>
                    <?php endif; ?>
                </section>

                <!-- APPROVED ENROLLMENTS BY PROGRAM -->
                <section class="registrar-widget">
                    <div class="registrar-widget-heading">
                        <div>
                            <h3>Enrollment by Program</h3>
                            <p>Approved enrollment records grouped by program.</p>
                        </div>
                    </div>

                    <?php if (!empty($registrarPrograms)): ?>
                        <div class="registrar-program-list">
                            <?php foreach ($registrarPrograms as $registrarProgram): ?>
                                <?php
                                    $registrarProgramName = trim(
                                        (string) ($registrarProgram['program_code'] ?? '') . ' — ' .
                                        (string) ($registrarProgram['program_name'] ?? '')
                                    );
                                    $registrarProgramTotal = max(0, (int) ($registrarProgram['total'] ?? 0));
                                    $registrarProgramWidth = (int) round(
                                        ($registrarProgramTotal / $registrarMaxProgramTotal) * 100
                                    );
                                ?>
                                <div class="registrar-program-item">
                                    <div class="registrar-program-label">
                                        <span><?= $e($registrarProgramName !== ' — ' ? $registrarProgramName : 'Unassigned Program') ?></span>
                                        <strong><?= number_format($registrarProgramTotal) ?></strong>
                                    </div>
                                    <div class="registrar-program-track"
                                         role="progressbar"
                                         aria-label="<?= $e($registrarProgramName) ?> approved enrollment records"
                                         aria-valuemin="0"
                                         aria-valuemax="100"
                                         aria-valuenow="<?= $registrarProgramWidth ?>">
                                        <div class="registrar-program-fill" style="width: <?= $registrarProgramWidth ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="registrar-empty-state">No approved enrollment records by program yet.</div>
                    <?php endif; ?>
                </section>

            </div>

            <!-- PENDING ENROLLMENT APPLICATIONS -->
            <section class="registrar-widget registrar-pending-widget">
                <div class="registrar-widget-heading">
                    <div>
                        <h3>Pending Enrollment Applications</h3>
                        <p>Pending enrollments and applicant applications that need your review.</p>
                    </div>
                    <a href="/enrollments" class="registrar-widget-link">Manage enrollments &rarr;</a>
                </div>

                <?php if (!empty($registrarPendingApplications)): ?>
                    <div class="registrar-table-wrap">
                        <table class="registrar-table">
                            <colgroup>
                                <col class="col-student">
                                <col class="col-student-no">
                                <col class="col-section">
                                <col class="col-semester">
                                <col class="col-date">
                                <col class="col-status">
                                <col class="col-action">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="text-left">Student</th>
                                    <th class="text-left">Student No.</th>
                                    <th class="text-left">Section</th>
                                    <th class="text-left">Semester</th>
                                    <th class="text-left">Application Date</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($registrarPendingApplications as $registrarApplication): ?>
                                    <?php
                                        $registrarApplicantName = trim(
                                            (string) ($registrarApplication['first_name'] ?? '') . ' ' .
                                            (string) ($registrarApplication['last_name'] ?? '')
                                        );

                                        $registrarInitial = strtoupper(substr(
                                            $registrarApplicantName !== '' ? $registrarApplicantName : 'S',
                                            0,
                                            1
                                        ));

                                        $registrarApplicationDate = trim(
                                            (string) ($registrarApplication['enrollment_date'] ?? '')
                                        );
                                        $registrarApplicationTimestamp = $registrarApplicationDate !== ''
                                            ? strtotime($registrarApplicationDate)
                                            : false;

                                        $isApplicantApplication =
                                            ($registrarApplication['item_type'] ?? 'enrollment') === 'application';

                                        $enrollmentId = (int) ($registrarApplication['enrollment_id'] ?? $registrarApplication['id'] ?? 0);

                                        if ($isApplicantApplication) {
                                            $reviewUrl = '/applicant-document-reviews/show?id='
                                                . (int) ($registrarApplication['application_id'] ?? 0);

                                            $registrarStatusLabel = (
                                                ($registrarApplication['application_status'] ?? '') === 'under_review'
                                            ) ? 'Under Review' : 'For Review';
                                        } else {
                                            $reviewUrl = $enrollmentId > 0
                                                ? '/enrollments?id=' . $enrollmentId
                                                : '/enrollments';

                                            $registrarStatusLabel = 'Pending';
                                        }
                                    ?>
                                    <tr>
                                        <td class="text-left">
                                            <div class="table-student-cell">
                                                <span class="table-student-avatar" aria-hidden="true"><?= $e($registrarInitial) ?></span>
                                                <strong class="table-student-name">
                                                    <?= $e($registrarApplicantName !== '' ? $registrarApplicantName : 'Unknown Student') ?>
                                                </strong>
                                            </div>
                                        </td>
                                        <td class="text-left table-mono">
                                            <?= $isApplicantApplication
                                                ? 'Applicant'
                                                : $e($registrarApplication['student_number'] ?? '—') ?>
                                        </td>
                                        <td class="text-left">
                                            <span class="table-section-pill">
                                                <?= $e($registrarApplication['section_code'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td class="text-left">
                                            <?= $e($registrarApplication['semester_name'] ?? '—') ?>
                                        </td>
                                        <td class="text-left table-date">
                                            <?= $registrarApplicationTimestamp !== false
                                                ? $e(date('M j, Y', $registrarApplicationTimestamp))
                                                : '—' ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="registrar-pending-badge">
                                                <span class="badge-dot" aria-hidden="true"></span>
                                                <?= $e($registrarStatusLabel) ?>
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <a href="<?= $e($reviewUrl) ?>" class="table-review-link">Review &rarr;</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="registrar-empty-state">There are no pending enrollments or applications.</div>
                <?php endif; ?>
            </section>

        </section>
    <?php endif; ?>

    <?php if (
        $currentRoleId === 3 &&
        is_array($academicAdminStats ?? null)
    ): ?>
        <?php
            $academicPrograms = (int) ($academicAdminStats['total_programs'] ?? 0);
            $academicSubjects = (int) ($academicAdminStats['total_subjects'] ?? 0);
            $academicSections = (int) ($academicAdminStats['total_sections'] ?? 0);
            $academicCurriculumTotal = (int) ($academicAdminStats['total_curriculum_records'] ?? 0);
            $academicProgramsWithCurriculum = (int) ($academicAdminStats['programs_with_curriculum'] ?? 0);
            $academicProgramsWithoutCurriculum = (int) ($academicAdminStats['programs_without_curriculum'] ?? 0);
            $academicCurriculumPercent = $academicPrograms > 0
                ? min(100, (int) round(($academicProgramsWithCurriculum / $academicPrograms) * 100))
                : 0;

            $academicGradeCounts = is_array($academicAdminStats['grade_status_counts'] ?? null)
                ? $academicAdminStats['grade_status_counts'] : [];
            $academicPendingGrades = is_array($academicAdminStats['pending_grade_approvals'] ?? null)
                ? $academicAdminStats['pending_grade_approvals'] : [];
            $academicPendingCount = (int) ($academicAdminStats['pending_grade_approval_count'] ?? 0);
            $academicFacultyTotal = (int) ($academicAdminStats['total_faculty'] ?? 0);
            $academicScheduleTotal = (int) ($academicAdminStats['total_class_schedules'] ?? 0);
            $academicSchedules = is_array($academicAdminStats['class_schedules'] ?? null)
                ? $academicAdminStats['class_schedules'] : [];
        ?>

        <section class="academic-admin-dashboard" aria-label="Academic Administrator dashboard">

            <!-- ACADEMIC SUMMARY -->
            <div class="academic-admin-heading">
                <div>
                    <span class="academic-admin-eyebrow">ACADEMIC OVERVIEW</span>
                    <h2>Academic Summary</h2>
                    <p>Overview of academic programs, subjects, and class sections.</p>
                </div>
            </div>

            <div class="academic-admin-kpi-grid">
                <article class="academic-admin-kpi academic-kpi-programs">
                    <div class="academic-admin-kpi-icon" aria-hidden="true"><?= $renderSvg('cap') ?></div>
                    <div class="academic-admin-kpi-label">Total Programs</div>
                    <div class="academic-admin-kpi-value"><?= number_format($academicPrograms) ?></div>
                    <span class="academic-admin-kpi-note">Academic programs</span>
                </article>
                <article class="academic-admin-kpi academic-kpi-subjects">
                    <div class="academic-admin-kpi-icon" aria-hidden="true"><?= $renderSvg('book') ?></div>
                    <div class="academic-admin-kpi-label">Total Subjects</div>
                    <div class="academic-admin-kpi-value"><?= number_format($academicSubjects) ?></div>
                    <span class="academic-admin-kpi-note">Available subjects</span>
                </article>
                <article class="academic-admin-kpi academic-kpi-sections">
                    <div class="academic-admin-kpi-icon" aria-hidden="true"><?= $renderSvg('layers') ?></div>
                    <div class="academic-admin-kpi-label">Total Sections</div>
                    <div class="academic-admin-kpi-value"><?= number_format($academicSections) ?></div>
                    <span class="academic-admin-kpi-note">Configured class sections</span>
                </article>
            </div>

            <!-- FACULTY AND CLASS SCHEDULE OVERVIEW (DIREKTANG SA ILALIM NG ACADEMIC SUMMARY) -->
            <section class="academic-admin-widget academic-widget-schedule">
                <div class="academic-admin-widget-heading">
                    <div>
                        <h3>Faculty and Class Schedule Overview</h3>
                        <p>Faculty headcount and configured class schedules.</p>
                    </div>
                    <a href="/class-schedules" class="academic-admin-link-pill">View schedules &rarr;</a>
                </div>

                <div class="academic-faculty-summary">
                    <div class="academic-stat-box">
                        <span>Total Faculty</span>
                        <strong><?= number_format($academicFacultyTotal) ?></strong>
                    </div>
                    <div class="academic-stat-box">
                        <span>Total Class Schedules</span>
                        <strong><?= number_format($academicScheduleTotal) ?></strong>
                    </div>
                </div>

                <div class="academic-schedule-heading">Recent Class Schedules</div>
                <?php if (!empty($academicSchedules)): ?>
                    <div class="academic-schedule-list">
                        <?php foreach ($academicSchedules as $academicSchedule): ?>
                            <?php
                                $academicDays = trim((string) (
                                    $academicSchedule['days'] ??
                                    $academicSchedule['day_of_week'] ??
                                    'Day unavailable'
                                ));
                                $academicTimeStart = trim((string) ($academicSchedule['start_time'] ?? ''));
                                $academicTimeEnd = trim((string) ($academicSchedule['end_time'] ?? ''));
                                $academicTimeLabel = 'Time unavailable';

                                if ($academicTimeStart !== '' && $academicTimeEnd !== '') {
                                    $academicStartTimestamp = strtotime($academicTimeStart);
                                    $academicEndTimestamp = strtotime($academicTimeEnd);
                                    if ($academicStartTimestamp !== false && $academicEndTimestamp !== false) {
                                        $academicTimeLabel = date('g:i A', $academicStartTimestamp)
                                            . ' – ' . date('g:i A', $academicEndTimestamp);
                                    }
                                }

                                $academicFacultyName = trim(
                                    (string) ($academicSchedule['first_name'] ?? '') . ' ' .
                                    (string) ($academicSchedule['last_name'] ?? '')
                                );
                                $academicScheduleSubject = trim(
                                    (string) ($academicSchedule['subject_code'] ?? '') . ' — ' .
                                    (string) ($academicSchedule['subject_name'] ?? '')
                                );
                            ?>
                            <div class="academic-schedule-item">
                                <span class="academic-schedule-day"><?= $e($academicDays) ?></span>
                                <div class="academic-schedule-info">
                                    <strong><?= $e($academicScheduleSubject !== ' — ' ? $academicScheduleSubject : 'Subject unavailable') ?></strong>
                                    <span>
                                        <?= $e($academicSchedule['section_code'] ?? 'No section') ?>
                                        &middot; <?= $e($academicSchedule['room'] ?? 'Room TBA') ?>
                                    </span>
                                    <small><?= $e($academicFacultyName !== '' ? $academicFacultyName : 'Faculty unavailable') ?></small>
                                </div>
                                <span class="academic-schedule-time"><?= $e($academicTimeLabel) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="academic-admin-empty">No class schedules are available yet.</div>
                <?php endif; ?>
            </section>

            <!-- CURRICULUM OVERVIEW -->
            <section class="academic-admin-widget">
                <div class="academic-admin-widget-heading">
                    <div>
                        <h3>Curriculum Overview</h3>
                        <p>Curriculum records and program coverage.</p>
                    </div>
                    <a href="/curriculum" class="academic-admin-link-pill">View curriculum &rarr;</a>
                </div>
                <div class="academic-curriculum-summary">
                    <div class="academic-curriculum-main">
                        <strong><?= number_format($academicCurriculumTotal) ?></strong>
                        <span>Total Curriculum Records</span>
                    </div>
                    <div class="academic-curriculum-main academic-curriculum-muted">
                        <strong><?= number_format($academicProgramsWithCurriculum) ?></strong>
                        <span>Programs with Curriculum</span>
                    </div>
                </div>
                <div class="academic-curriculum-track" role="progressbar"
                     aria-label="Programs with curriculum" aria-valuemin="0"
                     aria-valuemax="100" aria-valuenow="<?= $academicCurriculumPercent ?>">
                    <div class="academic-curriculum-fill" style="width: <?= $academicCurriculumPercent ?>%;"></div>
                </div>
                <div class="academic-curriculum-foot">
                    <span><?= $academicCurriculumPercent ?>% program coverage</span>
                    <strong><?= number_format($academicProgramsWithoutCurriculum) ?> without curriculum</strong>
                </div>
            </section>

            <!-- GRADE SUBMISSION MONITORING -->
            <section class="academic-admin-widget">
                <div class="academic-admin-widget-heading">
                    <div>
                        <h3>Grade Submission Monitoring</h3>
                        <p>Current grade records grouped by submission status.</p>
                    </div>
                    <a href="/grades" class="academic-admin-link-pill">View grades &rarr;</a>
                </div>
                <div class="academic-grade-status-grid">
                    <div class="academic-grade-status-item academic-grade-draft">
                        <span>Draft</span>
                        <strong><?= number_format((int) ($academicGradeCounts['Draft'] ?? 0)) ?></strong>
                    </div>
                    <div class="academic-grade-status-item academic-grade-submitted">
                        <span>Submitted</span>
                        <strong><?= number_format((int) ($academicGradeCounts['Submitted'] ?? 0)) ?></strong>
                    </div>
                    <div class="academic-grade-status-item academic-grade-returned">
                        <span>Returned</span>
                        <strong><?= number_format((int) ($academicGradeCounts['Returned'] ?? 0)) ?></strong>
                    </div>
                    <div class="academic-grade-status-item academic-grade-approved">
                        <span>Approved</span>
                        <strong><?= number_format((int) ($academicGradeCounts['Approved'] ?? 0)) ?></strong>
                    </div>
                </div>
            </section>

            <!-- PENDING GRADE APPROVALS -->
            <section class="academic-admin-widget">
                <div class="academic-admin-widget-heading">
                    <div>
                        <h3>Pending Grade Approvals</h3>
                        <p>Submitted grades waiting for academic review.</p>
                    </div>
                    <span class="academic-admin-pending-count"><?= number_format($academicPendingCount) ?> Pending</span>
                </div>
                <?php if (!empty($academicPendingGrades)): ?>
                    <div class="academic-admin-record-list">
                        <?php foreach ($academicPendingGrades as $academicGrade): ?>
                            <?php
                                $academicStudentName = trim(
                                    (string) ($academicGrade['first_name'] ?? '') . ' ' .
                                    (string) ($academicGrade['last_name'] ?? '')
                                );
                                $academicSubjectName = trim(
                                    (string) ($academicGrade['subject_code'] ?? '') . ' — ' .
                                    (string) ($academicGrade['subject_name'] ?? '')
                                );
                                $academicSemester = trim(
                                    (string) ($academicGrade['semester_name'] ?? '') . ' ' .
                                    (string) ($academicGrade['school_year'] ?? '')
                                );
                            ?>
                            <div class="academic-admin-record">
                                <div class="academic-admin-record-main">
                                    <strong><?= $e($academicStudentName !== '' ? $academicStudentName : 'Unknown Student') ?></strong>
                                    <span><?= $e($academicGrade['student_number'] ?? 'No student number') ?></span>
                                    <span><?= $e($academicSubjectName !== ' — ' ? $academicSubjectName : 'Subject unavailable') ?></span>
                                </div>
                                <div class="academic-admin-record-meta">
                                    <span><?= $e($academicGrade['section_code'] ?? 'No section') ?></span>
                                    <small><?= $e($academicSemester !== '' ? $academicSemester : 'Semester unavailable') ?></small>
                                    <span class="academic-admin-submitted-badge">Submitted</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="academic-admin-empty">There are no pending grade approvals.</div>
                <?php endif; ?>
            </section>

        </section>
    <?php endif; ?>

    <?php if (
        $currentRoleId === 4 &&
        is_array($facultyStats ?? null)
    ): ?>
        <?php
            $facultyTotalClasses = (int) ($facultyStats['total_assigned_classes'] ?? 0);
            $facultyTotalStudents = (int) ($facultyStats['total_students'] ?? 0);
            $facultyTotalSubjects = (int) ($facultyStats['total_subjects'] ?? 0);

            $facultyTodaySchedule = is_array($facultyStats['today_schedule'] ?? null)
                ? $facultyStats['today_schedule']
                : [];

            $facultySchedules = is_array($facultyStats['class_schedules'] ?? null)
                ? $facultyStats['class_schedules']
                : [];

            $facultyAttendanceCounts = is_array($facultyStats['attendance_counts'] ?? null)
                ? $facultyStats['attendance_counts']
                : [];

            $facultyGradeCounts = is_array($facultyStats['grade_status_counts'] ?? null)
                ? $facultyStats['grade_status_counts']
                : [];

            $facultyTotalGrades = (int) ($facultyStats['total_grades'] ?? 0);
            $facultyUngradedSubjects = (int) ($facultyStats['students_without_grades'] ?? 0);

            $facultyFormatTime = static function ($value): string {
                $timestamp = strtotime((string) $value);
                return $timestamp !== false ? date('g:i A', $timestamp) : '—';
            };
        ?>

        <section class="faculty-dashboard" aria-label="Faculty dashboard overview">

            <!-- TEACHING OVERVIEW HEADING -->
            <div class="faculty-dashboard-heading">
                <div>
                    <span class="faculty-dashboard-eyebrow">TEACHING OVERVIEW</span>
                    <h2>Faculty Dashboard</h2>
                    <p>Your assigned classes, teaching load, attendance, and grade submission progress.</p>
                </div>
            </div>

            <!-- KPI SUMMARY CARDS -->
            <div class="faculty-summary-grid">

                <article class="faculty-summary-card kpi-classes">
                    <div class="faculty-summary-icon" aria-hidden="true">
                        <?= $renderSvg('calendar') ?>
                    </div>
                    <div class="faculty-summary-body">
                        <span>Assigned Classes</span>
                        <strong><?= number_format($facultyTotalClasses) ?></strong>
                        <small>Your assigned class schedules</small>
                    </div>
                </article>

                <article class="faculty-summary-card kpi-students">
                    <div class="faculty-summary-icon" aria-hidden="true">
                        <?= $renderSvg('users') ?>
                    </div>
                    <div class="faculty-summary-body">
                        <span>Total Students</span>
                        <strong><?= number_format($facultyTotalStudents) ?></strong>
                        <small>Unique students in your assigned classes</small>
                    </div>
                </article>

                <article class="faculty-summary-card kpi-subjects">
                    <div class="faculty-summary-icon" aria-hidden="true">
                        <?= $renderSvg('book') ?>
                    </div>
                    <div class="faculty-summary-body">
                        <span>Subjects Handled</span>
                        <strong><?= number_format($facultyTotalSubjects) ?></strong>
                        <small>Unique assigned subjects</small>
                    </div>
                </article>

            </div>

            <!-- MY TEACHING LOAD: MY CLASS SCHEDULES (DIRECTLY AFTER TEACHING OVERVIEW KPIs) -->
            <section class="faculty-widget faculty-widget-all-schedules">
                <div class="faculty-widget-heading">
                    <div>
                        <span class="faculty-widget-kicker">MY TEACHING LOAD</span>
                        <h3>My Class Schedules</h3>
                    </div>
                    <div class="faculty-widget-actions">
                        <span class="faculty-widget-count">
                            <?= number_format($facultyTotalClasses) ?> <?= $facultyTotalClasses === 1 ? 'Class' : 'Classes' ?>
                        </span>
                        <a href="/class-schedules" class="faculty-link-pill">Manage schedules &rarr;</a>
                    </div>
                </div>

                <?php if (!empty($facultySchedules)): ?>
                    <div class="faculty-table-wrap">
                        <table class="faculty-schedule-table">
                            <colgroup>
                                <col class="col-fac-subject">
                                <col class="col-fac-section">
                                <col class="col-fac-day">
                                <col class="col-fac-time">
                                <col class="col-fac-room">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="text-left">Subject</th>
                                    <th class="text-left">Section</th>
                                    <th class="text-left">Day</th>
                                    <th class="text-left">Time</th>
                                    <th class="text-right">Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($facultySchedules as $schedule): ?>
                                    <tr>
                                        <td class="text-left">
                                            <strong><?= $e($schedule['subject_code'] ?? '—') ?></strong>
                                            <small><?= $e($schedule['subject_name'] ?? '') ?></small>
                                        </td>
                                        <td class="text-left">
                                            <span class="faculty-section-pill"><?= $e($schedule['section_code'] ?? '—') ?></span>
                                        </td>
                                        <td class="text-left">
                                            <span class="faculty-day-pill"><?= $e($schedule['days'] ?? $schedule['day_of_week'] ?? '—') ?></span>
                                        </td>
                                        <td class="text-left faculty-time-cell">
                                            <?= $e($facultyFormatTime($schedule['start_time'] ?? '')) ?>
                                            &ndash;
                                            <?= $e($facultyFormatTime($schedule['end_time'] ?? '')) ?>
                                        </td>
                                        <td class="text-right faculty-room-cell">
                                            <?= $e($schedule['room'] ?? 'TBA') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="faculty-empty-state">
                        <strong>No assigned class schedules</strong>
                        <p>Your teaching schedules will appear here once assigned.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- BALANCED 2-COLUMN ROW: TODAY'S SCHEDULE + ATTENDANCE SUMMARY -->
            <div class="faculty-widget-grid">

                <!-- TODAY'S CLASS SCHEDULE -->
                <section class="faculty-widget faculty-widget-today">
                    <div class="faculty-widget-heading">
                        <div>
                            <span class="faculty-widget-kicker">DAILY TIMETABLE</span>
                            <h3>Today's Class Schedule</h3>
                        </div>
                        <a href="/class-schedules" class="faculty-link-pill">View all &rarr;</a>
                    </div>

                    <?php if (!empty($facultyTodaySchedule)): ?>
                        <div class="faculty-schedule-list">
                            <?php foreach ($facultyTodaySchedule as $schedule): ?>
                                <article class="faculty-schedule-item">
                                    <div class="faculty-schedule-time">
                                        <strong><?= $e($facultyFormatTime($schedule['start_time'] ?? '')) ?></strong>
                                        <span><?= $e($facultyFormatTime($schedule['end_time'] ?? '')) ?></span>
                                    </div>
                                    <div class="faculty-schedule-details">
                                        <strong>
                                            <?= $e($schedule['subject_code'] ?? 'Subject unavailable') ?>
                                            &mdash; <?= $e($schedule['subject_name'] ?? '') ?>
                                        </strong>
                                        <span>
                                            <?= $e($schedule['section_code'] ?? 'No section') ?>
                                            <span aria-hidden="true">&middot;</span>
                                            <?= $e($schedule['room'] ?? 'Room not assigned') ?>
                                        </span>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="faculty-empty-state">
                            <strong>No classes scheduled today</strong>
                            <p>You have no assigned class schedule for <?= $e(date('l')) ?>.</p>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- ATTENDANCE SUMMARY -->
                <section class="faculty-widget faculty-widget-attendance">
                    <div class="faculty-widget-heading">
                        <div>
                            <span class="faculty-widget-kicker">DAILY MONITORING</span>
                            <h3>Today's Attendance Summary</h3>
                        </div>
                        <a href="/attendance" class="faculty-link-pill">Open attendance &rarr;</a>
                    </div>

                    <p class="faculty-widget-description">
                        Recorded attendance across your assigned classes for today.
                    </p>

                    <div class="faculty-attendance-grid">
                        <?php foreach ([
                            'present' => 'Present',
                            'absent' => 'Absent',
                            'late' => 'Late',
                            'excused' => 'Excused'
                        ] as $statusKey => $statusLabel): ?>
                            <div class="faculty-attendance-stat stat-<?= $e($statusKey) ?>">
                                <strong>
                                    <?= number_format((int) ($facultyAttendanceCounts[$statusKey] ?? 0)) ?>
                                </strong>
                                <span><?= $e($statusLabel) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

            </div>

            <!-- GRADE SUBMISSION MONITORING (FULL WIDTH SO NO AWKWARD EMPTY SPACE) -->
            <section class="faculty-widget faculty-widget-grades">
                <div class="faculty-widget-heading">
                    <div>
                        <span class="faculty-widget-kicker">ACADEMIC RECORDS</span>
                        <h3>Grade Submission Monitoring</h3>
                    </div>
                    <a href="/grades" class="faculty-link-pill">Manage grades &rarr;</a>
                </div>

                <div class="faculty-grades-overview">
                    <div class="faculty-grade-total-box">
                        <strong><?= number_format($facultyTotalGrades) ?></strong>
                        <span>Existing grade records</span>
                    </div>

                    <div class="faculty-grade-status-grid">
                        <?php foreach ([
                            'Draft' => ['label' => 'Draft', 'class' => 'grade-draft'],
                            'Submitted' => ['label' => 'Submitted', 'class' => 'grade-submitted'],
                            'Returned' => ['label' => 'Returned', 'class' => 'grade-returned'],
                            'Approved' => ['label' => 'Approved', 'class' => 'grade-approved'],
                        ] as $statusKey => $meta): ?>
                            <div class="faculty-grade-status-card <?= $e($meta['class']) ?>">
                                <span><?= $e($meta['label']) ?></span>
                                <strong>
                                    <?= number_format((int) ($facultyGradeCounts[$statusKey] ?? 0)) ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="faculty-ungraded-notice">
                    <span>Approved enrollment subject records without grades</span>
                    <strong><?= number_format($facultyUngradedSubjects) ?></strong>
                </div>
            </section>

        </section>
    <?php endif; ?>


    <?php if ($currentRoleId === 6 && is_array($cashierStats ?? null)): ?>
        <?php
            $cashierMoney = static fn($value): string =>
                '₱' . number_format((float) $value, 2);

            $cashierDate = static function ($value): string {
                $timestamp = strtotime((string) $value);
                return $timestamp ? date('M d, Y h:i A', $timestamp) : '—';
            };

            $cashierRecent = is_array($cashierStats['recent_payments'] ?? null)
                ? $cashierStats['recent_payments'] : [];

            $cashierOutstanding = is_array($cashierStats['outstanding_assessments'] ?? null)
                ? $cashierStats['outstanding_assessments'] : [];

            $cashierStatuses = is_array($cashierStats['assessment_status_counts'] ?? null)
                ? $cashierStats['assessment_status_counts'] : [];

            $cashierPaid = (int) ($cashierStatuses['PAID'] ?? 0);
            $cashierPartial = (int) ($cashierStatuses['PARTIAL'] ?? 0);
            $cashierUnpaid = (int) ($cashierStatuses['UNPAID'] ?? 0);
        ?>

        <section class="cashier-dashboard" aria-label="Cashier Dashboard">
            <div class="cashier-dashboard-heading">
                <div>
                    <span class="cashier-eyebrow">FINANCE MANAGEMENT</span>
                    <h2>Cashier Overview</h2>
                    <p>Collection monitoring, payment status, and outstanding student balances.</p>
                </div>
                <a href="/payments" class="cashier-primary-link">Payment Management</a>
            </div>

            <div class="cashier-summary-grid">
                <article class="cashier-widget cashier-summary-card">
                    <span class="cashier-widget-label">Total Collections</span>
                    <strong><?= $e($cashierMoney($cashierStats['total_collection'] ?? 0)) ?></strong>
                    <small>All recorded payments</small>
                </article>
                <article class="cashier-widget cashier-summary-card">
                    <span class="cashier-widget-label">Outstanding Balances</span>
                    <strong><?= $e($cashierMoney($cashierStats['total_outstanding'] ?? 0)) ?></strong>
                    <small>Remaining assessment balances</small>
                </article>
                <article class="cashier-widget cashier-summary-card">
                    <span class="cashier-widget-label">Total Transactions</span>
                    <strong><?= number_format((int) ($cashierStats['total_transactions'] ?? 0)) ?></strong>
                    <small>Recorded payment transactions</small>
                </article>
            </div>

            <div class="cashier-widget-grid">
                <article class="cashier-widget">
                    <h3>Collection Summary</h3>
                    <div class="cashier-metric-row">
                        <span>Today's Collection</span>
                        <strong><?= $e($cashierMoney($cashierStats['today_collection'] ?? 0)) ?></strong>
                    </div>
                    <div class="cashier-metric-row">
                        <span>This Month</span>
                        <strong><?= $e($cashierMoney($cashierStats['month_collection'] ?? 0)) ?></strong>
                    </div>
                </article>

                <article class="cashier-widget">
                    <h3>Payment Status Overview</h3>
                    <div class="cashier-status-list">
                        <div><span class="cashier-status-dot paid"></span><span>Paid</span><strong><?= number_format($cashierPaid) ?></strong></div>
                        <div><span class="cashier-status-dot partial"></span><span>Partial</span><strong><?= number_format($cashierPartial) ?></strong></div>
                        <div><span class="cashier-status-dot unpaid"></span><span>Unpaid</span><strong><?= number_format($cashierUnpaid) ?></strong></div>
                    </div>
                </article>
            </div>

            <article class="cashier-widget">
                <div class="cashier-widget-heading">
                    <h3>Recent Payment Transactions</h3>
                    <a href="/payments/history">View Payment History</a>
                </div>
                <?php if (empty($cashierRecent)): ?>
                    <p class="cashier-empty">No payment transactions recorded yet.</p>
                <?php else: ?>
                    <div class="cashier-table-wrap">
                        <table class="cashier-table">
                            <thead>
                                <tr>
                                    <th>Receipt No.</th><th>Student</th><th>Payment Date</th>
                                    <th>Method</th><th>Amount Paid</th><th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cashierRecent as $payment): ?>
                                    <tr>
                                        <td><?= $e($payment['receipt_number'] ?? '—') ?></td>
                                        <td><?= $e($payment['student_name'] ?? trim(
                                            ($payment['first_name'] ?? '') . ' ' . ($payment['last_name'] ?? '')
                                        )) ?></td>
                                        <td><?= $e($cashierDate($payment['payment_date'] ?? '')) ?></td>
                                        <td><?= $e($payment['payment_method'] ?? '—') ?></td>
                                        <td><?= $e($cashierMoney($payment['amount_paid'] ?? 0)) ?></td>
                                        <td><span class="cashier-status-badge"><?= $e($payment['payment_status'] ?? '—') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>

            <article class="cashier-widget">
                <div class="cashier-widget-heading">
                    <h3>Outstanding Student Balances</h3>
                    <a href="/payments/balance-monitoring">View All Balances</a>
                </div>
                <?php if (empty($cashierOutstanding)): ?>
                    <p class="cashier-empty">No outstanding balances found.</p>
                <?php else: ?>
                    <div class="cashier-table-wrap">
                        <table class="cashier-table">
                            <thead>
                                <tr>
                                    <th>Student</th><th>Student Number</th><th>Section</th>
                                    <th>Total Assessment</th><th>Remaining Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cashierOutstanding as $assessment): ?>
                                    <tr>
                                        <td><?= $e($assessment['student_name'] ?? trim(
                                            ($assessment['first_name'] ?? '') . ' ' . ($assessment['last_name'] ?? '')
                                        )) ?></td>
                                        <td><?= $e($assessment['student_number'] ?? '—') ?></td>
                                        <td><?= $e($assessment['section_code'] ?? '—') ?></td>
                                        <td><?= $e($cashierMoney($assessment['total_amount'] ?? 0)) ?></td>
                                        <td class="cashier-balance-value"><?= $e($cashierMoney($assessment['remaining_balance'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>
        </section>
    <?php endif; ?>

    <?php if ($currentRoleId !== 1 && $currentRoleId !== 2 && $currentRoleId !== 3 && $currentRoleId !== 4 && $currentRoleId !== 6 && count($groups) > 1): ?>
        <div class="dashboard-filters" id="dashboardFilters" role="tablist">
            <button type="button" class="filter-pill active" role="tab" aria-selected="true" data-group="all">
                All (<?= count($dashboardCards) ?>)
            </button>
            <?php foreach ($groups as $grp): ?>
                <button type="button" class="filter-pill" role="tab" aria-selected="false" data-group="<?= $e($grp) ?>">
                    <?= $e($grp) ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($currentRoleId !== 1 && $currentRoleId !== 2 && $currentRoleId !== 3 && $currentRoleId !== 4 && $currentRoleId !== 6 && !empty($dashboardCards)): ?>

        <div class="dashboard-cards" id="dashboardCards">

            <?php foreach ($dashboardCards as $index => $card): ?>
                <?php
                    $iconKey    = $moduleIcons[$card['title']] ?? 'list';
                    $cardAction = $card['action'] ?? $actionLabel;
                    $staggerMs  = min($index * 30, 360);
                ?>

                <a
                    href="<?= $e($card['url']) ?>"
                    class="dashboard-card"
                    style="--stagger: <?= $staggerMs ?>ms;"
                    data-group="<?= $e($card['group']) ?>"
                    data-search="<?= $e(strtolower($card['title'] . ' ' . $card['description'] . ' ' . $card['group'])) ?>"
                    aria-label="<?= $e($card['title']) ?>"
                >

                    <!-- Card Header -->
                    <div class="card-top">
                        <div class="card-icon">
                            <?= $renderSvg($iconKey) ?>
                        </div>

                        <div class="card-meta">
                            <span class="card-tag"><?= $e($card['group']) ?></span>
                            <span class="card-number"><?= sprintf('%02d', $index + 1) ?></span>
                        </div>
                    </div>

                    <!-- Card Information -->
                    <div class="card-content">
                        <h3><?= $e($card['title']) ?></h3>
                        <p><?= $e($card['description']) ?></p>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer">
                        <span><?= $e($cardAction) ?></span>
                        <svg viewBox="0 0 24 24" class="card-arrow" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </div>

                </a>

            <?php endforeach; ?>

        </div>

        <div class="dashboard-empty" id="dashboardNoResults" style="display:none;">
            <h3>No matching <?= strtolower($e($itemNoun)) ?> found</h3>
            <p>Try clearing your search or switching back to "All".</p>
        </div>

    <?php elseif ($currentRoleId !== 1 && $currentRoleId !== 2 && $currentRoleId !== 3 && $currentRoleId !== 4 && $currentRoleId !== 6): ?>

        <div class="dashboard-empty">
            <h3>No Dashboard <?= $e($itemNoun) ?> Available</h3>
            <p>Your account does not currently have any items assigned.</p>
        </div>

    <?php endif; ?>

</section>

<script>
    (function () {
        var searchInput  = document.getElementById('dashboardSearch');
        var clearBtn     = document.getElementById('dashboardSearchClear');
        var filterBar    = document.getElementById('dashboardFilters');
        var cardsWrap    = document.getElementById('dashboardCards');
        var noResults    = document.getElementById('dashboardNoResults');
        var visibleLabel = document.getElementById('dashboardVisibleCount');

        if (!cardsWrap) return;

        var activeGroup = 'all';

        function applyFilters() {
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var visibleCount = 0;

            if (clearBtn) {
                clearBtn.hidden = query.length === 0;
            }

            cardsWrap.querySelectorAll('.dashboard-card').forEach(function (card) {
                var matchesGroup = (activeGroup === 'all' || card.dataset.group === activeGroup);
                var matchesQuery = (!query || card.dataset.search.indexOf(query) !== -1);
                var show = matchesGroup && matchesQuery;

                card.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            if (visibleLabel) {
                visibleLabel.textContent = visibleCount;
            }

            if (noResults) {
                noResults.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                applyFilters();
                searchInput.focus();
            });
        }

        if (filterBar) {
            filterBar.addEventListener('click', function (e) {
                var btn = e.target.closest('.filter-pill');
                if (!btn) return;

                activeGroup = btn.dataset.group;
                filterBar.querySelectorAll('.filter-pill').forEach(function (pill) {
                    var isCurrent = (pill === btn);
                    pill.classList.toggle('active', isCurrent);
                    pill.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
                });
                applyFilters();
            });
        }
    })();
</script>

<style>
/* ==========================================
   AIS MODERN DASHBOARD (POLISHED & BALANCED)
========================================== */

.dashboard-container,
.dashboard-container * {
    box-sizing: border-box;
}

.dashboard-container {
    --ease-fluid: cubic-bezier(0.22, 1, 0.36, 1);
    --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
    --section-gap: 18px;
    width: 100%;
    padding: 16px 0 36px;
}

/* HEADER */
.dashboard-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
    padding: 20px 24px;
    background: linear-gradient(120deg, #ffffff 0%, #f5f8ff 100%);
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1f3c88;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(31, 60, 136, 0.035);
}

.dashboard-eyebrow {
    display: block;
    color: #3b63c9;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 1.5px;
    margin-bottom: 5px;
}

.dashboard-header h1 {
    margin: 0 0 4px;
    color: #1f3c88;
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.dashboard-header p {
    margin: 0;
    color: #64748b;
    font-size: 13.5px;
    font-weight: 500;
}

.dashboard-date-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: #ffffff;
    border: 1px solid #dce5f5;
    border-radius: 999px;
    color: #203d70;
    font-size: 12.5px;
    font-weight: 700;
    box-shadow: 0 2px 6px rgba(31, 60, 136, 0.04);
}

.dashboard-date-badge .date-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
}

/* SUPER ADMINISTRATOR SUMMARY CONTAINER */
.admin-summary {
    display: flex;
    flex-direction: column;
    gap: var(--section-gap);
    width: 100%;
    margin: 0 0 28px;
}

.admin-summary-heading {
    margin: 0;
}

.admin-summary-eyebrow {
    display: block;
    margin-bottom: 4px;
    color: #8296b8;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.3px;
}

.admin-summary-heading h2 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 18.5px;
    font-weight: 750;
}

.admin-summary-heading p {
    margin: 0;
    color: #788397;
    font-size: 12.5px;
}

/* TOP KPI CARDS: STRICT EQUAL HEIGHT & ALIGNED BASELINES */
.admin-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
    width: 100%;
}

@media (max-width: 960px) {
    .admin-summary-grid {
        grid-template-columns: 1fr;
    }
}

.admin-summary-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    min-width: 0;
    padding: 20px 22px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #1f3c88;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
    transition: transform 0.25s var(--ease-fluid), box-shadow 0.25s var(--ease-fluid);
}

.admin-summary-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(31, 60, 136, 0.08);
}

.admin-summary-card.kpi-students {
    border-top-color: #0d9488;
}

.admin-summary-card.kpi-enrollments {
    border-top-color: #d97706;
}

.admin-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
}

.admin-kpi-badge {
    padding: 3px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.admin-summary-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    flex-shrink: 0;
}

.admin-summary-icon svg {
    width: 20px;
    height: 20px;
}

.admin-summary-icon.users-icon {
    color: #1f3c88;
    background: #eaf0ff;
}

.admin-summary-icon.students-icon {
    color: #087f75;
    background: #e6f7f3;
}

.admin-summary-icon.enrollment-icon {
    color: #b45309;
    background: #fef3c7;
}

.admin-kpi-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.admin-summary-label {
    color: #64748b;
    font-size: 12.5px;
    font-weight: 600;
}

.admin-summary-value {
    margin: 4px 0 14px;
    color: #0f172a;
    font-size: 31px;
    font-weight: 800;
    letter-spacing: -0.7px;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.admin-kpi-footer {
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
}

.admin-summary-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px 8px;
    color: #64748b;
    font-size: 11.5px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.status-pill.status-active {
    background: #ecfdf5;
    color: #15803d;
}

.status-pill.status-neutral {
    background: #f1f5f9;
    color: #475569;
}

.status-pill.status-locked {
    background: #fef2f2;
    color: #b91c1c;
}

.status-pill.status-pending {
    background: #fffbeb;
    color: #b45309;
}

.admin-kpi-link {
    display: inline-flex;
    align-items: center;
    color: #1f3c88;
    font-weight: 700;
    text-decoration: none;
    line-height: 1.5;
}

.admin-kpi-link:hover {
    text-decoration: underline;
}

.admin-summary-secondary {
    margin-top: 7px;
    font-size: 11px;
    color: #788397;
}

/* ==========================================
   SHARED WIDGET HEADER ARCHITECTURE
========================================== */
.admin-widget-heading,
.admin-population-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e8eef7;
}

.admin-widget-title-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.admin-widget-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    flex-shrink: 0;
}

.admin-widget-icon svg {
    width: 22px;
    height: 22px;
}

.admin-widget-icon.events-icon {
    background: #eaf0ff;
    color: #1f3c88;
}

.admin-widget-icon.roles-icon {
    background: #eef2ff;
    color: #4338ca;
}

.admin-widget-icon.population-icon {
    background: #e6f7f3;
    color: #087f75;
}

.admin-widget-eyebrow {
    display: block;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 0.08em;
    color: #3b63c9;
    margin-bottom: 2px;
}

.admin-widget-eyebrow.eyebrow-teal {
    color: #0d9488;
}

.admin-widget-heading h3,
.admin-population-heading h3 {
    margin: 0 0 2px;
    color: #203d70;
    font-size: 16.5px;
    font-weight: 750;
}

.admin-widget-heading p,
.admin-population-heading p {
    margin: 0;
    color: #788397;
    font-size: 12px;
}

/* ==========================================
   MIDDLE ROW: EVENTS + USER ACCOUNTS BY ROLE
========================================== */
.admin-middle-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
    width: 100%;
}

@media (max-width: 1024px) {
    .admin-middle-grid {
        grid-template-columns: 1fr;
    }
}

.admin-events-card,
.admin-role-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    width: 100%;
    min-width: 0;
    padding: 22px 24px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #1f3c88;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
}

.admin-events-card {
    background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
    border-color: #d8e3f8;
}

.admin-role-card {
    border-top-color: #4338ca;
}

.admin-events-cta {
    display: inline-flex;
    align-items: center;
    padding: 7px 14px;
    border-radius: 999px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.admin-events-cta:hover {
    background: #1f3c88;
    color: #ffffff;
}

.admin-events-list {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}

.admin-event-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 15px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.admin-event-item:hover {
    transform: translateY(-2px);
    border-color: #bfd2f7;
    box-shadow: 0 6px 14px rgba(31, 60, 136, 0.07);
}

.admin-event-cal-badge {
    flex: 0 0 54px;
    height: 54px;
    border-radius: 11px;
    background: linear-gradient(135deg, #1f3c88 0%, #3b63c9 100%);
    color: #ffffff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    line-height: 1.1;
    box-shadow: 0 4px 10px rgba(31, 60, 136, 0.18);
}

.admin-event-cal-badge .cal-month {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.08em;
    opacity: 0.9;
}

.admin-event-cal-badge .cal-day {
    font-size: 19px;
    font-weight: 800;
    margin-top: 2px;
}

.admin-event-cal-badge .cal-fallback {
    font-size: 10px;
    font-weight: 700;
    text-align: center;
    padding: 0 4px;
}

.admin-event-details {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    min-width: 0;
}

.admin-event-details strong {
    overflow-wrap: anywhere;
    color: #0f172a;
    font-size: 13.5px;
    font-weight: 700;
}

.admin-event-sub {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px 8px;
}

.event-type-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 10.5px;
    font-weight: 700;
}

.event-full-date {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 500;
}

.admin-events-empty {
    margin: auto 0;
    padding: 24px 0;
    text-align: center;
    color: #8290a5;
    font-size: 13px;
}

/* USER ACCOUNTS BY ROLE LIST */
.admin-role-total {
    padding: 6px 12px;
    color: #4338ca;
    background: #eef2ff;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 750;
}

.admin-role-list {
    display: grid;
    gap: 15px;
}

.admin-role-item {
    min-width: 0;
}

.admin-role-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 6px;
}

.admin-role-label strong {
    color: #33445f;
    font-size: 12.5px;
    font-weight: 650;
}

.admin-role-label > span {
    color: #203d70;
    font-size: 12.5px;
    font-weight: 750;
    font-variant-numeric: tabular-nums;
}

.admin-role-label small {
    color: #8290a5;
    font-size: 11px;
    font-weight: 500;
}

.admin-role-track {
    width: 100%;
    height: 9px;
    overflow: hidden;
    background: #edf1f7;
    border-radius: 20px;
}

.admin-role-fill {
    height: 100%;
    background: linear-gradient(90deg, #3730a3 0%, #6366f1 100%);
    border-radius: inherit;
    transition: width 0.5s ease;
}

.admin-role-empty {
    margin: auto 0;
    padding: 24px 0;
    text-align: center;
    color: #8290a5;
    font-size: 13px;
}

/* ==========================================
   STUDENT POPULATION STATISTICS WIDGET
========================================== */
.admin-population-card {
    width: 100%;
    padding: 22px 24px;
    background: #ffffff;
    border: 1px solid #dce6f3;
    border-top: 4px solid #0d9488;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
}

.admin-population-total {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 2px;
    padding: 7px 14px;
    background: #effaf8;
    border: 1px solid #d2f0e9;
    border-radius: 10px;
}

.admin-population-total span {
    color: #52766f;
    font-size: 10.5px;
    font-weight: 650;
}

.admin-population-total strong {
    color: #087f75;
    font-size: 22px;
    font-weight: 800;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}

.admin-population-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: 18px;
}

.admin-population-section {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-width: 0;
    padding: 18px;
    background: #fbfcfe;
    border: 1px solid #e8edf4;
    border-radius: 12px;
}

.admin-pop-sec-head {
    padding-bottom: 12px;
    margin-bottom: 14px;
    border-bottom: 1px dashed #e2e8f0;
}

.admin-population-section h4 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 13.5px;
    font-weight: 750;
}

.admin-population-description {
    margin: 0;
    color: #8290a5;
    font-size: 11.5px;
}

.admin-population-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
    max-height: 290px;
    overflow-y: auto;
    padding-right: 4px;
}

.admin-population-item {
    min-width: 0;
}

.admin-population-label {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 7px;
}

.admin-population-label > strong,
.admin-population-name > strong {
    color: #33445f;
    font-size: 12px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.admin-population-label > span {
    flex-shrink: 0;
    color: #203d70;
    font-size: 12px;
    font-weight: 750;
    font-variant-numeric: tabular-nums;
}

.admin-population-label small {
    color: #8290a5;
    font-size: 10.5px;
    font-weight: 500;
}

.admin-population-name {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 2px;
}

.admin-population-name small {
    color: #8290a5;
    font-size: 10.5px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.admin-population-track {
    width: 100%;
    height: 8px;
    overflow: hidden;
    background: #e9eef4;
    border-radius: 20px;
}

.admin-population-fill {
    height: 100%;
    border-radius: inherit;
    transition: width 0.45s ease;
}

.admin-population-fill.status-fill {
    background: linear-gradient(90deg, #0d9488, #2dd4bf);
}

.admin-population-fill.program-fill {
    background: linear-gradient(90deg, #1f3c88, #5b83df);
}

.admin-population-fill.department-fill {
    background: linear-gradient(90deg, #d97706, #fbbf24);
}

.admin-population-empty {
    margin: auto 0;
    padding: 18px 0;
    text-align: center;
    color: #8290a5;
    font-size: 12px;
}

@media (max-width: 960px) {
    .admin-population-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .dashboard-header,
    .admin-summary-card,
    .admin-role-card,
    .admin-events-card,
    .admin-population-card {
        padding: 16px;
    }

    .admin-population-section {
        padding: 14px;
    }

    .admin-population-total {
        align-items: flex-start;
    }
}

/* SEARCH BOX */
.dashboard-search {
    position: relative;
    display: flex;
    align-items: center;
    width: 270px;
}

.dashboard-search .search-icon {
    position: absolute;
    left: 12px;
    color: #8296b8;
    pointer-events: none;
    transition: color 0.25s var(--ease-fluid), transform 0.25s var(--ease-fluid);
}

.dashboard-search:focus-within .search-icon {
    color: #1f3c88;
    transform: scale(1.08);
}

.dashboard-search input {
    width: 100%;
    padding: 10px 32px 10px 36px;
    font-size: 13px;
    font-family: inherit;
    color: #1e293b;
    background: #ffffff;
    border: 1px solid #dce3ee;
    border-radius: 10px;
    outline: none;
    transition:
        border-color 0.25s var(--ease-fluid),
        box-shadow 0.25s var(--ease-fluid),
        background-color 0.25s var(--ease-fluid);
}

.dashboard-search input:hover {
    border-color: #b8c7e0;
}

.dashboard-search input:focus {
    border-color: #1f3c88;
    box-shadow: 0 0 0 3.5px rgba(31, 60, 136, 0.12);
}

.search-clear {
    position: absolute;
    right: 8px;
    width: 20px;
    height: 20px;
    border: 0;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.search-clear[hidden] {
    display: none;
}

.search-clear:hover {
    background: #cbd5e1;
    color: #0f172a;
}

/* FILTER PILLS */
.dashboard-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
}

.filter-pill {
    padding: 7px 15px;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    color: #4b5c78;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    cursor: pointer;
    will-change: transform;
    transition:
        transform 0.25s var(--ease-fluid),
        background-color 0.25s var(--ease-fluid),
        color 0.25s var(--ease-fluid),
        border-color 0.25s var(--ease-fluid),
        box-shadow 0.25s var(--ease-fluid);
}

.filter-pill:hover {
    transform: translateY(-2px);
    background: #edf3ff;
    color: #1f3c88;
    border-color: #cbd9f0;
    box-shadow: 0 4px 12px rgba(31, 60, 136, 0.08);
}

.filter-pill:active {
    transform: translateY(0) scale(0.97);
}

.filter-pill.active {
    background: #1f3c88;
    color: #ffffff;
    border-color: #1f3c88;
    box-shadow: 0 4px 12px rgba(31, 60, 136, 0.22);
}

.filter-pill.active:hover {
    background: #18306e;
    color: #ffffff;
    border-color: #18306e;
}

/* ROLE MODULE CARD GRID (UNIFORM HEIGHTS & ALIGNMENT) */
.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    grid-auto-rows: 1fr;
    gap: var(--section-gap);
    align-items: stretch;
    width: 100%;
}

@keyframes cardFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    min-height: 220px;
    padding: 22px;
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 14px;
    text-decoration: none !important;
    color: inherit !important;
    box-shadow: 0 3px 10px rgba(31, 60, 136, 0.04);
    overflow: hidden;
    will-change: transform, box-shadow;
    animation: cardFadeUp 0.35s var(--ease-fluid) var(--stagger, 0ms) backwards;
    transition:
        transform 0.32s var(--ease-fluid),
        box-shadow 0.32s var(--ease-fluid),
        border-color 0.32s var(--ease-fluid),
        background-color 0.32s var(--ease-fluid);
}

.dashboard-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #1f3c88, #3b63c9);
    transform: scaleX(0);
    transform-origin: left center;
    transition: transform 0.35s var(--ease-fluid);
}

.dashboard-card:hover {
    transform: translateY(-5px);
    border-color: #c2d4f2;
    box-shadow: 0 14px 28px rgba(31, 60, 136, 0.12), 0 4px 10px rgba(31, 60, 136, 0.05);
}

.dashboard-card:hover::before {
    transform: scaleX(1);
}

.dashboard-card:active {
    transform: translateY(-2px) scale(0.99);
    transition-duration: 0.12s;
}

.dashboard-card:focus-visible {
    outline: 3px solid #3b82f6;
    outline-offset: 4px;
}

/* CARD TOP */
.card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.card-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    color: #1f3c88;
    background: #edf3ff;
    border-radius: 12px;
    will-change: transform;
    transition:
        background-color 0.3s var(--ease-fluid),
        color 0.3s var(--ease-fluid),
        transform 0.35s var(--ease-spring),
        box-shadow 0.3s var(--ease-fluid);
}

.card-icon svg {
    width: 23px;
    height: 23px;
}

.dashboard-card:hover .card-icon {
    color: #ffffff;
    background: #1f3c88;
    transform: scale(1.08) rotate(-2deg);
    box-shadow: 0 6px 14px rgba(31, 60, 136, 0.22);
}

.card-meta {
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-tag {
    padding: 3px 8px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #5b6e8c;
    background: #f1f5f9;
    border-radius: 6px;
    transition: background-color 0.28s var(--ease-fluid), color 0.28s var(--ease-fluid);
}

.dashboard-card:hover .card-tag {
    background: #e6eefc;
    color: #1f3c88;
}

.card-number {
    color: #a0aec3;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    transition: color 0.28s var(--ease-fluid);
}

.dashboard-card:hover .card-number {
    color: #647aa3;
}

/* CARD CONTENT */
.card-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.card-content h3 {
    margin: 0 0 6px;
    color: #203d70;
    font-size: 17px;
    font-weight: 700;
    line-height: 1.35;
    transition: color 0.25s var(--ease-fluid);
}

.dashboard-card:hover .card-content h3 {
    color: #1f3c88;
}

.card-content p {
    margin: 0;
    color: #788397;
    font-size: 13px;
    line-height: 1.55;
    transition: color 0.25s var(--ease-fluid);
}

.dashboard-card:hover .card-content p {
    color: #556278;
}

/* CARD FOOTER */
.card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 18px;
    padding-top: 13px;
    border-top: 1px solid #edf0f4;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 650;
    transition: border-color 0.28s var(--ease-fluid);
}

.dashboard-card:hover .card-footer {
    border-top-color: #dce6f7;
}

.card-arrow {
    width: 16px;
    height: 16px;
    will-change: transform;
    transition: transform 0.32s var(--ease-spring);
}

.dashboard-card:hover .card-arrow {
    transform: translate(3px, -3px);
}

/* EMPTY DASHBOARD */
.dashboard-empty {
    padding: 40px;
    text-align: center;
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 14px;
    color: #788397;
}

.dashboard-empty h3 {
    margin: 0 0 6px;
    color: #203d70;
}

/* RESPONSIVE */
@media (max-width: 600px) {
    .dashboard-header h1 {
        font-size: 22px;
    }

    .dashboard-controls,
    .dashboard-search {
        width: 100%;
    }

    .dashboard-cards {
        grid-template-columns: 1fr;
    }
}

@media (prefers-reduced-motion: reduce) {
    .dashboard-card,
    .dashboard-card::before,
    .card-icon,
    .card-arrow,
    .filter-pill,
    .dashboard-search input {
        animation: none !important;
        transition: none !important;
    }
}

/* =========================================================
   REGISTRAR DASHBOARD
========================================================= */
.registrar-dashboard {
    display: flex;
    flex-direction: column;
    gap: var(--section-gap);
    width: 100%;
}

.registrar-section-heading,
.registrar-widget-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.registrar-eyebrow {
    display: block;
    margin-bottom: 4px;
    color: #8296b8;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.3px;
}

.registrar-section-heading h2 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 18.5px;
    font-weight: 750;
}

.registrar-section-heading p,
.registrar-widget-heading p {
    margin: 0;
    color: #788397;
    font-size: 12.5px;
}

.registrar-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
}

.registrar-kpi-card,
.registrar-widget {
    min-width: 0;
    padding: 22px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
}

.registrar-kpi-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    border-top: 4px solid #1f3c88;
}

.registrar-kpi-card::after {
    position: absolute;
    right: -22px;
    bottom: -35px;
    width: 105px;
    height: 105px;
    border-radius: 50%;
    background: currentColor;
    content: "";
    opacity: .045;
    pointer-events: none;
}

.registrar-kpi-students    { color: #1f3c88; border-top-color: #1f3c88; }
.registrar-kpi-enrollments { color: #0d9488; border-top-color: #0d9488; }
.registrar-kpi-pending     { color: #d97706; border-top-color: #d97706; }
.registrar-kpi-documents   { color: #6d28d9; border-top-color: #6d28d9; }

.registrar-kpi-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    margin-bottom: 14px;
    border-radius: 10px;
    background: #eaf0ff;
    color: #1f3c88;
}

.registrar-kpi-icon svg {
    width: 20px;
    height: 20px;
}

.registrar-kpi-enrollments .registrar-kpi-icon {
    background: #e6f7f3;
    color: #087f75;
}

.registrar-kpi-pending .registrar-kpi-icon {
    background: #fef3c7;
    color: #b45309;
}

.registrar-kpi-documents .registrar-kpi-icon {
    background: #f3e8ff;
    color: #6d28d9;
}

.registrar-kpi-label {
    color: #64748b;
    font-size: 12.5px;
    font-weight: 600;
}

.registrar-kpi-value {
    margin-top: 4px;
    color: #0f172a;
    font-size: 31px;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.registrar-kpi-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.registrar-kpi-link:hover {
    text-decoration: underline;
}

.registrar-widget-heading {
    margin-bottom: 16px;
    padding-bottom: 14px;
    border-bottom: 1px solid #eef2f8;
}

.registrar-widget-heading h3 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 16px;
    font-weight: 750;
}

.registrar-widget-link {
    display: inline-flex;
    align-items: center;
    padding: 6px 13px;
    border-radius: 999px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    flex-shrink: 0;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.registrar-widget-link:hover {
    background: #1f3c88;
    color: #ffffff;
}

.registrar-status-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.registrar-status-item {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    padding: 14px 16px;
    border: 1px solid #e8eef6;
    border-radius: 12px;
    background: #f8fafc;
}

.registrar-status-dot {
    flex: 0 0 9px;
    width: 9px;
    height: 9px;
    border-radius: 50%;
}

.status-dot-approved { background: #16a34a; }
.status-dot-pending { background: #f59e0b; }
.status-dot-rejected { background: #dc2626; }
.status-dot-cancelled { background: #64748b; }

.registrar-status-name {
    overflow: hidden;
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.registrar-status-item strong {
    margin-left: auto;
    color: #0f172a;
    font-size: 18px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}

.registrar-two-column {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
}

.registrar-two-column > .registrar-widget {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.registrar-record-list,
.registrar-program-list {
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.registrar-record-item {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf0f5;
}

.registrar-record-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.registrar-record-avatar {
    display: flex;
    flex: 0 0 38px;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #eaf0ff;
    color: #1f3c88;
    font-size: 14px;
    font-weight: 800;
}

.registrar-record-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    gap: 2px;
}

.registrar-record-info strong {
    overflow: hidden;
    color: #0f172a;
    font-size: 13.5px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.registrar-record-info span,
.registrar-record-date {
    color: #64748b;
    font-size: 11.5px;
    font-variant-numeric: tabular-nums;
}

.registrar-record-date {
    flex-shrink: 0;
}

.registrar-program-item {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.registrar-program-label {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: #334155;
    font-size: 12.5px;
    font-weight: 600;
}

.registrar-program-label span {
    overflow: hidden;
    text-overflow: ellipsis;
}

.registrar-program-label strong {
    flex-shrink: 0;
    color: #1f3c88;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}

.registrar-program-track {
    overflow: hidden;
    height: 9px;
    border-radius: 20px;
    background: #edf2f7;
}

.registrar-program-fill {
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #1f3c88, #3b63c9);
}

/* =========================================================
   PENDING ENROLLMENT APPLICATIONS TABLE (PROPER ALIGNMENT)
========================================================= */
.registrar-pending-widget {
    border-top: 4px solid #d97706;
}

.registrar-table-wrap {
    overflow-x: auto;
    width: 100%;
    border: 1px solid #e6ecf5;
    border-radius: 12px;
}

.registrar-table {
    width: 100%;
    min-width: 780px;
    table-layout: fixed;
    border-collapse: collapse;
    white-space: nowrap;
}

.registrar-table .col-student    { width: 24%; }
.registrar-table .col-student-no { width: 15%; }
.registrar-table .col-section    { width: 13%; }
.registrar-table .col-semester   { width: 15%; }
.registrar-table .col-date       { width: 14%; }
.registrar-table .col-status     { width: 10%; }
.registrar-table .col-action     { width: 9%; }

.registrar-table .text-left   { text-align: left; }
.registrar-table .text-center { text-align: center; }
.registrar-table .text-right  { text-align: right; }

.registrar-table th {
    padding: 12px 16px;
    background: #f8fafd;
    border-bottom: 1px solid #e6ecf5;
    color: #64748b;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.registrar-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #eef2f7;
    color: #334155;
    font-size: 13px;
    vertical-align: middle;
}

.registrar-table tbody tr {
    transition: background-color 0.18s ease;
}

.registrar-table tbody tr:hover {
    background: #f9fbff;
}

.registrar-table tbody tr:last-child td {
    border-bottom: 0;
}

.table-student-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.table-student-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 32px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #eaf0ff;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 800;
}

.table-student-name {
    overflow: hidden;
    text-overflow: ellipsis;
    color: #0f172a;
    font-size: 13px;
    font-weight: 700;
}

.table-mono,
.table-date {
    color: #475569;
    font-variant-numeric: tabular-nums;
}

.table-section-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #1e293b;
    font-size: 12px;
    font-weight: 700;
}

.registrar-pending-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #b45309;
    font-size: 11px;
    font-weight: 800;
}

.registrar-pending-badge .badge-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #f59e0b;
}

.table-review-link {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    color: #1f3c88;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
}

.table-review-link:hover {
    text-decoration: underline;
}

.registrar-empty-state {
    margin: auto 0;
    padding: 24px 14px;
    border: 1px dashed #dbe3ed;
    border-radius: 12px;
    color: #64748b;
    font-size: 13px;
    text-align: center;
}

@media (max-width: 1024px) {
    .registrar-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {
    .registrar-two-column {
        grid-template-columns: 1fr;
    }

    .registrar-status-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .registrar-kpi-grid {
        grid-template-columns: 1fr;
    }

    .registrar-kpi-card {
        padding: 17px;
    }

    .registrar-status-grid {
        grid-template-columns: 1fr;
    }

    .registrar-section-heading h2 {
        font-size: 18px;
    }

    .registrar-widget {
        padding: 16px;
    }

    .registrar-record-date {
        font-size: 10.5px;
    }
}

/* ==========================================
   ACADEMIC ADMINISTRATOR DASHBOARD
========================================== */

.academic-admin-dashboard {
    display: flex;
    flex-direction: column;
    gap: var(--section-gap);
    width: 100%;
    margin: 0 0 28px;
}

.academic-admin-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.academic-admin-eyebrow {
    display: block;
    margin-bottom: 4px;
    color: #8296b8;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.3px;
}

.academic-admin-heading h2 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 18.5px;
    font-weight: 750;
}

.academic-admin-heading p,
.academic-admin-widget-heading p {
    margin: 0;
    color: #788397;
    font-size: 12.5px;
}

.academic-admin-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
}

.academic-admin-kpi,
.academic-admin-widget {
    min-width: 0;
    padding: 22px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
}

.academic-admin-kpi {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    border-top: 4px solid #1f3c88;
}

.academic-kpi-programs { border-top-color: #1f3c88; }
.academic-kpi-subjects { border-top-color: #0d9488; }
.academic-kpi-sections { border-top-color: #6d28d9; }

.academic-admin-kpi-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    margin-bottom: 14px;
    border-radius: 10px;
    background: #eaf0ff;
    color: #1f3c88;
}

.academic-admin-kpi-icon svg {
    width: 20px;
    height: 20px;
}

.academic-kpi-subjects .academic-admin-kpi-icon {
    background: #e6f7f3;
    color: #087f75;
}

.academic-kpi-sections .academic-admin-kpi-icon {
    background: #f3e8ff;
    color: #6d28d9;
}

.academic-admin-kpi-label {
    color: #64748b;
    font-size: 12.5px;
    font-weight: 600;
}

.academic-admin-kpi-value {
    margin-top: 4px;
    color: #0f172a;
    font-size: 31px;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.academic-admin-kpi-note {
    display: block;
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #f1f5f9;
    color: #788397;
    font-size: 11.5px;
}

.academic-admin-widget {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.academic-widget-schedule {
    border-top: 4px solid #1f3c88;
}

.academic-admin-widget-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid #eef2f8;
}

.academic-admin-widget-heading h3 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 16px;
    font-weight: 750;
}

.academic-admin-pending-count {
    flex: 0 0 auto;
    padding: 6px 12px;
    border-radius: 999px;
    background: #fff7ed;
    color: #c2410c;
    font-size: 11.5px;
    font-weight: 800;
}

.academic-admin-link-pill {
    display: inline-flex;
    align-items: center;
    flex: 0 0 auto;
    padding: 6px 13px;
    border-radius: 999px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.academic-admin-link-pill:hover {
    background: #1f3c88;
    color: #ffffff;
}

.academic-curriculum-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.academic-curriculum-main {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 15px 18px;
    border: 1px solid #dbeafe;
    border-radius: 12px;
    background: #eff6ff;
}

.academic-curriculum-main strong {
    color: #1d4ed8;
    font-size: 24px;
    font-weight: 850;
    font-variant-numeric: tabular-nums;
}

.academic-curriculum-main span {
    color: #475569;
    font-size: 12px;
    font-weight: 650;
}

.academic-curriculum-muted {
    border-color: #e2e8f0;
    background: #f8fafc;
}

.academic-curriculum-muted strong {
    color: #475569;
}

.academic-curriculum-track {
    height: 10px;
    overflow: hidden;
    border-radius: 99px;
    background: #e2e8f0;
}

.academic-curriculum-fill {
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #1f3c88, #3b63c9);
    transition: width .3s ease;
}

.academic-curriculum-foot {
    display: flex;
    justify-content: space-between;
    margin-top: -6px;
    color: #64748b;
    font-size: 11.5px;
}

.academic-curriculum-foot strong {
    color: #1e293b;
}

.academic-grade-status-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.academic-grade-status-item {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 15px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}

.academic-grade-status-item span {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 700;
}

.academic-grade-status-item strong {
    color: #0f172a;
    font-size: 24px;
    font-weight: 850;
    font-variant-numeric: tabular-nums;
}

.academic-grade-draft {
    background: #f8fafc;
}

.academic-grade-submitted {
    border-color: #bfdbfe;
    background: #eff6ff;
}

.academic-grade-submitted strong {
    color: #1d4ed8;
}

.academic-grade-returned {
    border-color: #fed7aa;
    background: #fff7ed;
}

.academic-grade-returned strong {
    color: #c2410c;
}

.academic-grade-approved {
    border-color: #bbf7d0;
    background: #f0fdf4;
}

.academic-grade-approved strong {
    color: #15803d;
}

.academic-admin-record-list,
.academic-schedule-list {
    display: flex;
    flex-direction: column;
}

.academic-admin-record,
.academic-schedule-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 13px 0;
    border-bottom: 1px solid #edf2f7;
}

.academic-admin-record:first-child,
.academic-schedule-item:first-child {
    padding-top: 0;
}

.academic-admin-record:last-child,
.academic-schedule-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.academic-admin-record-main,
.academic-admin-record-meta,
.academic-admin-record-main span {
    display: flex;
    flex-direction: column;
}

.academic-admin-record-main {
    min-width: 0;
    gap: 4px;
}

.academic-admin-record-main strong {
    overflow: hidden;
    color: #0f172a;
    font-size: 13.5px;
    text-overflow: ellipsis;
}

.academic-admin-record-main span,
.academic-admin-record-meta span {
    color: #64748b;
    font-size: 11.5px;
}

.academic-admin-record-meta {
    flex: 0 0 auto;
    gap: 5px;
    text-align: right;
}

.academic-admin-record-meta small {
    color: #94a3b8;
    font-size: 10.5px;
}

.academic-admin-submitted-badge {
    flex: 0 0 auto;
    padding: 4px 10px;
    border-radius: 99px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 10.5px;
    font-weight: 800;
}

.academic-admin-empty {
    padding: 24px 14px;
    border: 1px dashed #dbe3ed;
    border-radius: 12px;
    color: #64748b;
    font-size: 13px;
    text-align: center;
}

.academic-faculty-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.academic-stat-box {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 15px 18px;
    border: 1px solid #e8eef6;
    border-radius: 12px;
    background: #f8fafc;
}

.academic-stat-box span {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 700;
}

.academic-stat-box strong {
    color: #0f172a;
    font-size: 25px;
    font-weight: 850;
    font-variant-numeric: tabular-nums;
}

.academic-schedule-heading {
    margin-bottom: -4px;
    color: #334155;
    font-size: 12.5px;
    font-weight: 800;
}

.academic-schedule-day {
    flex: 0 0 82px;
    padding: 7px 8px;
    border-radius: 8px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 11px;
    font-weight: 800;
    text-align: center;
}

.academic-schedule-info {
    display: flex;
    flex: 1 1 auto;
    min-width: 0;
    flex-direction: column;
    gap: 3px;
}

.academic-schedule-info strong {
    overflow: hidden;
    color: #0f172a;
    font-size: 13px;
    font-weight: 750;
    text-overflow: ellipsis;
}

.academic-schedule-info > span,
.academic-schedule-info small {
    overflow: hidden;
    color: #64748b;
    font-size: 11.5px;
    text-overflow: ellipsis;
}

.academic-schedule-time {
    flex: 0 0 auto;
    color: #334155;
    font-size: 12px;
    font-weight: 750;
    text-align: right;
    font-variant-numeric: tabular-nums;
}

@media (max-width: 900px) {
    .academic-admin-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .academic-grade-status-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .academic-admin-kpi-grid,
    .academic-curriculum-summary,
    .academic-faculty-summary {
        grid-template-columns: 1fr;
    }

    .academic-admin-kpi {
        padding: 17px;
    }

    .academic-admin-widget {
        padding: 16px;
    }

    .academic-admin-heading h2 {
        font-size: 18px;
    }

    .academic-admin-record,
    .academic-schedule-item {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .academic-admin-record-meta {
        text-align: left;
    }

    .academic-schedule-time {
        width: 100%;
        padding-left: 98px;
        text-align: left;
    }
}

/* ==========================================
   FACULTY DASHBOARD (POLISHED & BALANCED)
========================================== */

.faculty-dashboard {
    display: flex;
    flex-direction: column;
    gap: var(--section-gap);
    width: 100%;
    margin: 0 0 28px;
}

.faculty-dashboard-heading,
.faculty-widget-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.faculty-dashboard-eyebrow,
.faculty-widget-kicker {
    display: block;
    margin-bottom: 4px;
    color: #3b63c9;
    font-size: 10.5px;
    font-weight: 750;
    letter-spacing: 1.3px;
}

.faculty-dashboard-heading h2 {
    margin: 0 0 3px;
    color: #203d70;
    font-size: 18.5px;
    font-weight: 750;
}

.faculty-dashboard-heading p,
.faculty-widget-description {
    margin: 0;
    color: #788397;
    font-size: 12.5px;
}

/* KPI SUMMARY GRID */
.faculty-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
    width: 100%;
}

.faculty-summary-card {
    display: flex;
    align-items: center;
    gap: 16px;
    height: 100%;
    min-width: 0;
    padding: 20px 22px;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #1f3c88;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
    transition: transform 0.25s var(--ease-fluid), box-shadow 0.25s var(--ease-fluid);
}

.faculty-summary-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(31, 60, 136, 0.08);
}

.faculty-summary-card.kpi-classes  { border-top-color: #1f3c88; }
.faculty-summary-card.kpi-students { border-top-color: #0d9488; }
.faculty-summary-card.kpi-subjects { border-top-color: #6d28d9; }

.faculty-summary-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #eaf0ff;
    color: #1f3c88;
}

.faculty-summary-icon svg {
    width: 22px;
    height: 22px;
}

.kpi-students .faculty-summary-icon {
    background: #e6f7f3;
    color: #087f75;
}

.kpi-subjects .faculty-summary-icon {
    background: #f3e8ff;
    color: #6d28d9;
}

.faculty-summary-body {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 3px;
}

.faculty-summary-body span {
    color: #64748b;
    font-size: 12.5px;
    font-weight: 650;
}

.faculty-summary-body strong {
    color: #0f172a;
    font-size: 29px;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.faculty-summary-body small {
    color: #788397;
    font-size: 11.5px;
}

/* WIDGET CONTAINERS */
.faculty-widget-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: var(--section-gap);
}

.faculty-widget {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-width: 0;
    padding: 22px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.04);
}

.faculty-widget-all-schedules {
    border-top: 4px solid #1f3c88;
}

.faculty-widget-heading {
    margin-bottom: 16px;
    padding-bottom: 14px;
    border-bottom: 1px solid #eef2f8;
}

.faculty-widget-heading h3 {
    margin: 0;
    color: #203d70;
    font-size: 16px;
    font-weight: 750;
}

.faculty-widget-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.faculty-widget-count {
    padding: 5px 11px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #475569;
    font-size: 11.5px;
    font-weight: 750;
}

.faculty-link-pill {
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    padding: 6px 13px;
    border-radius: 999px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.faculty-link-pill:hover {
    background: #1f3c88;
    color: #ffffff;
}

/* MY CLASS SCHEDULES TABLE (ALIGNED COLUMNS) */
.faculty-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e6ecf5;
    border-radius: 12px;
}

.faculty-schedule-table {
    width: 100%;
    min-width: 660px;
    table-layout: fixed;
    border-collapse: collapse;
    white-space: nowrap;
}

.faculty-schedule-table .col-fac-subject { width: 34%; }
.faculty-schedule-table .col-fac-section { width: 15%; }
.faculty-schedule-table .col-fac-day     { width: 15%; }
.faculty-schedule-table .col-fac-time    { width: 22%; }
.faculty-schedule-table .col-fac-room    { width: 14%; }

.faculty-schedule-table .text-left  { text-align: left; }
.faculty-schedule-table .text-right { text-align: right; }

.faculty-schedule-table th {
    padding: 12px 16px;
    background: #f8fafd;
    border-bottom: 1px solid #e6ecf5;
    color: #64748b;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.faculty-schedule-table td {
    padding: 13px 16px;
    border-bottom: 1px solid #eef2f7;
    color: #334155;
    font-size: 13px;
    vertical-align: middle;
}

.faculty-schedule-table tbody tr {
    transition: background-color 0.18s ease;
}

.faculty-schedule-table tbody tr:hover {
    background: #f9fbff;
}

.faculty-schedule-table tbody tr:last-child td {
    border-bottom: 0;
}

.faculty-schedule-table td:first-child {
    white-space: normal;
}

.faculty-schedule-table td strong {
    display: block;
    color: #0f172a;
    font-size: 13px;
    font-weight: 750;
}

.faculty-schedule-table td small {
    display: block;
    margin-top: 2px;
    color: #64748b;
    font-size: 11.5px;
}

.faculty-section-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #1e293b;
    font-size: 12px;
    font-weight: 700;
}

.faculty-day-pill {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 8px;
    background: #edf2ff;
    color: #1f3c88;
    font-size: 11.5px;
    font-weight: 750;
}

.faculty-time-cell {
    color: #334155;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
}

.faculty-room-cell {
    color: #475569;
    font-weight: 700;
}

/* TODAY'S CLASS SCHEDULE LIST */
.faculty-schedule-list {
    display: flex;
    flex-direction: column;
}

.faculty-schedule-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0f4;
}

.faculty-schedule-item:first-child {
    padding-top: 0;
}

.faculty-schedule-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.faculty-schedule-time {
    display: flex;
    flex: 0 0 88px;
    flex-direction: column;
    gap: 2px;
    padding: 7px 9px;
    border-radius: 9px;
    background: #f5f8ff;
    border: 1px solid #e1e9fb;
}

.faculty-schedule-time strong {
    color: #1f3c88;
    font-size: 12px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}

.faculty-schedule-time span {
    color: #64748b;
    font-size: 11px;
    font-variant-numeric: tabular-nums;
}

.faculty-schedule-details {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 4px;
}

.faculty-schedule-details strong {
    color: #0f172a;
    font-size: 13.5px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.faculty-schedule-details > span {
    color: #64748b;
    font-size: 12px;
}

/* TODAY'S ATTENDANCE SUMMARY */
.faculty-attendance-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-top: 16px;
}

.faculty-attendance-stat {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 16px 10px;
    border: 1px solid #e8eef6;
    border-radius: 12px;
    background: #f8fafc;
    text-align: center;
}

.faculty-attendance-stat strong {
    color: #0f172a;
    font-size: 23px;
    font-weight: 850;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.faculty-attendance-stat span {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 700;
}

.faculty-attendance-stat.stat-present {
    border-color: #bbf7d0;
    background: #f0fdf4;
}
.faculty-attendance-stat.stat-present strong { color: #15803d; }

.faculty-attendance-stat.stat-absent {
    border-color: #fecaca;
    background: #fef2f2;
}
.faculty-attendance-stat.stat-absent strong { color: #b91c1c; }

.faculty-attendance-stat.stat-late {
    border-color: #fde68a;
    background: #fffbeb;
}
.faculty-attendance-stat.stat-late strong { color: #b45309; }

.faculty-attendance-stat.stat-excused {
    border-color: #bfdbfe;
    background: #eff6ff;
}
.faculty-attendance-stat.stat-excused strong { color: #1d4ed8; }

/* GRADE SUBMISSION MONITORING (FULL WIDTH BALANCED) */
.faculty-grades-overview {
    display: grid;
    grid-template-columns: 220px minmax(0, 1fr);
    align-items: stretch;
    gap: 16px;
}

.faculty-grade-total-box {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    padding: 16px 20px;
    border: 1px solid #dbeafe;
    border-radius: 12px;
    background: #f5f8ff;
}

.faculty-grade-total-box strong {
    color: #1f3c88;
    font-size: 30px;
    font-weight: 850;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.faculty-grade-total-box span {
    color: #475569;
    font-size: 12px;
    font-weight: 650;
}

.faculty-grade-status-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.faculty-grade-status-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 8px;
    padding: 15px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}

.faculty-grade-status-card span {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 700;
}

.faculty-grade-status-card strong {
    color: #0f172a;
    font-size: 24px;
    font-weight: 850;
    font-variant-numeric: tabular-nums;
}

.faculty-grade-status-card.grade-submitted {
    border-color: #bfdbfe;
    background: #eff6ff;
}
.faculty-grade-status-card.grade-submitted strong { color: #1d4ed8; }

.faculty-grade-status-card.grade-returned {
    border-color: #fed7aa;
    background: #fff7ed;
}
.faculty-grade-status-card.grade-returned strong { color: #c2410c; }

.faculty-grade-status-card.grade-approved {
    border-color: #bbf7d0;
    background: #f0fdf4;
}
.faculty-grade-status-card.grade-approved strong { color: #15803d; }

.faculty-ungraded-notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 14px;
    padding: 12px 16px;
    border: 1px solid #dbe6fb;
    border-radius: 10px;
    background: #f4f7ff;
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
}

.faculty-ungraded-notice strong {
    color: #1f3c88;
    font-size: 16px;
    font-weight: 850;
    font-variant-numeric: tabular-nums;
}

.faculty-empty-state {
    margin: auto 0;
    padding: 26px 14px;
    border: 1px dashed #dbe3ed;
    border-radius: 12px;
    text-align: center;
}

.faculty-empty-state strong {
    color: #344054;
    font-size: 13.5px;
}

.faculty-empty-state p {
    margin: 5px 0 0;
    color: #7c8798;
    font-size: 12px;
}

@media (max-width: 900px) {
    .faculty-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .faculty-widget-grid {
        grid-template-columns: 1fr;
    }

    .faculty-grades-overview {
        grid-template-columns: 1fr;
    }

    .faculty-grade-status-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .faculty-summary-grid {
        grid-template-columns: 1fr;
    }

    .faculty-summary-card,
    .faculty-widget {
        padding: 16px;
    }

    .faculty-attendance-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .faculty-grade-status-grid {
        grid-template-columns: 1fr;
    }
}

/* Cashier Dashboard */
.cashier-dashboard {
    display: flex;
    flex-direction: column;
    gap: 22px;
    margin: 24px 0;
}
.cashier-dashboard-heading,
.cashier-widget-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.cashier-dashboard-heading h2 {
    margin: 5px 0;
    color: var(--text-primary, #172033);
    font-size: 25px;
}
.cashier-dashboard-heading p,
.cashier-empty {
    color: var(--text-secondary, #64748b);
    margin: 5px 0 0;
}
.cashier-eyebrow {
    color: #3156a3;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.2px;
}
.cashier-primary-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 11px 16px;
    border-radius: 9px;
    background: #1f3c88;
    color: #fff;
    text-decoration: none;
    font-weight: 700;
}
.cashier-summary-grid,
.cashier-widget-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.cashier-widget-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.cashier-widget {
    min-width: 0;
    padding: 20px;
    border: 1px solid var(--border-color, #e5eaf1);
    border-radius: 14px;
    background: var(--card-bg, #fff);
    box-shadow: 0 3px 12px rgba(15, 23, 42, .04);
}
.cashier-widget h3 {
    margin: 0 0 16px;
    color: var(--text-primary, #172033);
    font-size: 16px;
}
.cashier-summary-card {
    display: flex;
    flex-direction: column;
    gap: 9px;
}
.cashier-widget-label,
.cashier-summary-card small {
    color: var(--text-secondary, #64748b);
}
.cashier-summary-card strong {
    color: var(--text-primary, #172033);
    font-size: 25px;
    overflow-wrap: anywhere;
}
.cashier-metric-row,
.cashier-status-list > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 11px 0;
    border-bottom: 1px solid var(--border-color, #edf0f5);
}
.cashier-metric-row:last-child,
.cashier-status-list > div:last-child {
    border-bottom: 0;
}
.cashier-metric-row span,
.cashier-status-list span {
    color: var(--text-secondary, #64748b);
}
.cashier-metric-row strong,
.cashier-status-list strong {
    color: var(--text-primary, #172033);
}
.cashier-status-list > div {
    justify-content: flex-start;
}
.cashier-status-list strong {
    margin-left: auto;
}
.cashier-status-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    flex: 0 0 9px;
}
.cashier-status-dot.paid { background: #16a34a; }
.cashier-status-dot.partial { background: #d97706; }
.cashier-status-dot.unpaid { background: #dc2626; }
.cashier-widget-heading a {
    color: #3156a3;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}
.cashier-table-wrap {
    width: 100%;
    overflow-x: auto;
}
.cashier-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}
.cashier-table th,
.cashier-table td {
    padding: 12px 10px;
    border-bottom: 1px solid var(--border-color, #edf0f5);
    text-align: left;
    font-size: 13px;
    white-space: nowrap;
}
.cashier-table th {
    color: var(--text-secondary, #64748b);
    font-weight: 700;
    background: var(--table-header-bg, #f8fafc);
}
.cashier-table td {
    color: var(--text-primary, #334155);
}
.cashier-status-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 20px;
    background: #eef2ff;
    color: #3156a3;
    font-size: 11px;
    font-weight: 700;
}
.cashier-balance-value {
    font-weight: 800;
    color: #b45309 !important;
}
@media (max-width: 900px) {
    .cashier-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 650px) {
    .cashier-summary-grid,
    .cashier-widget-grid { grid-template-columns: 1fr; }
    .cashier-dashboard-heading,
    .cashier-widget-heading { align-items: flex-start; flex-direction: column; }
}

</style>