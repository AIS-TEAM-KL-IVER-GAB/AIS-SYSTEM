
<?php
/** @var string $title */
/** @var string $username */
/** @var int $role_id */

$currentRoleId = (int) ($role_id ?? 0);
$username = $username ?? 'User';

$roleNames = [
    1 => 'Super Administrator',
    2 => 'Registrar',
    3 => 'Academic Administrator',
    4 => 'Faculty',
    5 => 'Student',
    6 => 'Cashier'
];

$roleName = $roleNames[$currentRoleId] ?? 'User';
$dashboardCards = [];

switch ($currentRoleId) {

    // SUPER ADMINISTRATOR
    case 1:
        $dashboardCards = [
            ['title' => 'Students', 'description' => 'Manage student records', 'url' => '/AIS/students'],
            ['title' => 'Departments', 'description' => 'Manage academic departments', 'url' => '/AIS/departments'],
            ['title' => 'Programs', 'description' => 'Manage academic programs', 'url' => '/AIS/programs'],
            ['title' => 'Subjects', 'description' => 'Manage subjects', 'url' => '/AIS/subjects'],
            ['title' => 'Curriculum', 'description' => 'Manage curriculum', 'url' => '/AIS/curriculum'],
            ['title' => 'Sections', 'description' => 'Manage class sections', 'url' => '/AIS/sections'],
            ['title' => 'Enrollments', 'description' => 'Manage student enrollments', 'url' => '/AIS/enrollments'],
            ['title' => 'Class Schedules', 'description' => 'Manage class schedules', 'url' => '/AIS/class-schedules'],
            ['title' => 'Academic Calendar', 'description' => 'Manage academic calendar', 'url' => '/AIS/academic-calendar'],
            ['title' => 'Grades', 'description' => 'Manage student grades', 'url' => '/AIS/grades'],
            ['title' => 'Assessment of Fees', 'description' => 'Manage student assessments', 'url' => '/AIS/assessments'],
            ['title' => 'Payment Management', 'description' => 'Manage student payments', 'url' => '/AIS/payments'],
            ['title' => 'Balance Monitoring', 'description' => 'Monitor outstanding balances', 'url' => '/AIS/payments/balance-monitoring'],
            ['title' => 'User Management', 'description' => 'Manage system accounts', 'url' => '/AIS/users'],
            ['title' => 'Reports & Analytics', 'description' => 'View system reports and analytics', 'url' => '/AIS/reports/analytics']
        ];
        break;

    // REGISTRAR
    case 2:
        $dashboardCards = [
            ['title' => 'Students', 'description' => 'View and manage student records', 'url' => '/AIS/students'],
            ['title' => 'Enrollments', 'description' => 'Manage student enrollment', 'url' => '/AIS/enrollments'],
            ['title' => 'Enrollment Report', 'description' => 'View enrollment reports', 'url' => '/AIS/reports/enrollment'],
            ['title' => 'Student Masterlist', 'description' => 'View student masterlist', 'url' => '/AIS/reports/masterlist'],
            ['title' => 'Analytics', 'description' => 'View enrollment analytics', 'url' => '/AIS/reports/analytics']
        ];
        break;

    // ACADEMIC ADMINISTRATOR
    case 3:
        $dashboardCards = [
            ['title' => 'Departments', 'description' => 'Manage academic departments', 'url' => '/AIS/departments'],
            ['title' => 'Programs', 'description' => 'Manage academic programs', 'url' => '/AIS/programs'],
            ['title' => 'Subjects', 'description' => 'Manage academic subjects', 'url' => '/AIS/subjects'],
            ['title' => 'Curriculum', 'description' => 'Manage curriculum', 'url' => '/AIS/curriculum'],
            ['title' => 'Sections', 'description' => 'Manage class sections', 'url' => '/AIS/sections'],
            ['title' => 'Class Schedules', 'description' => 'Manage class schedules', 'url' => '/AIS/class-schedules'],
            ['title' => 'Academic Calendar', 'description' => 'Manage academic calendar', 'url' => '/AIS/academic-calendar'],
            ['title' => 'Grades', 'description' => 'View and manage grades', 'url' => '/AIS/grades'],
            ['title' => 'Enrollment Report', 'description' => 'View enrollment reports', 'url' => '/AIS/reports/enrollment'],
            ['title' => 'Student Masterlist', 'description' => 'View student masterlist', 'url' => '/AIS/reports/masterlist'],
            ['title' => 'Grade Report', 'description' => 'View grade reports', 'url' => '/AIS/reports/grades'],
            ['title' => 'Analytics', 'description' => 'View academic analytics', 'url' => '/AIS/reports/analytics']
        ];
        break;


    // FACULTY
    case 4:
    $dashboardCards = [
        ['title' => 'Class Schedules', 'description' => 'View your assigned class schedules', 'url' => '/AIS/class-schedules'],
        ['title' => 'My Students', 'description' => 'View students enrolled in your assigned classes', 'url' => '/AIS/faculty/my-students'],
        ['title' => 'Grades', 'description' => 'Manage student grades', 'url' => '/AIS/grades'],
        ['title' => 'Academic Standing', 'description' => 'View academic standing', 'url' => '/AIS/grades/academic-standing'],
        ['title' => 'Report of Grades', 'description' => 'View report of grades', 'url' => '/AIS/grades/report-of-grades'],
        ['title' => 'Grade Report', 'description' => 'View grade reports', 'url' => '/AIS/reports/grades']
    ];
    break;


    // STUDENT
    case 5:
        $dashboardCards = [
            ['title' => 'My Profile', 'description' => 'View your personal and student information', 'url' => '/AIS/student-portal/profile'],
            ['title' => 'My Enrollment', 'description' => 'View your enrollment records', 'url' => '/AIS/student-portal/enrollments'],
            ['title' => 'My Grades', 'description' => 'View your academic grades', 'url' => '/AIS/student-portal/grades'],
            ['title' => 'My Assessment', 'description' => 'View your tuition and assessment details', 'url' => '/AIS/student-portal/assessment'],
            ['title' => 'My Payments', 'description' => 'View your payment history and records', 'url' => '/AIS/student-portal/payments'],
            ['title' => 'My Class Schedule', 'description' => 'View your subjects, instructors, days and times', 'url' => '/AIS/student-portal/class-schedule']
        ];
        break;

    // CASHIER
    case 6:
        $dashboardCards = [
            ['title' => 'Assessment of Fees', 'description' => 'View and manage student assessments', 'url' => '/AIS/assessments'],
            ['title' => 'Payment Management', 'description' => 'Record and manage student payments', 'url' => '/AIS/payments'],
            ['title' => 'Balance Monitoring', 'description' => 'Monitor unpaid student balances', 'url' => '/AIS/payments/balance-monitoring'],
            ['title' => 'Payment History', 'description' => 'View payment records', 'url' => '/AIS/payments/history'],
            ['title' => 'Financial Report', 'description' => 'View financial reports', 'url' => '/AIS/reports/financial'],
            ['title' => 'Analytics', 'description' => 'View financial analytics', 'url' => '/AIS/reports/analytics']
        ];
        break;
}
?>

<section class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>
                Welcome, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>!
            </h1>

            <p>
                <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?> Dashboard
            </p>
        </div>
    </div>

    <?php if (!empty($dashboardCards)): ?>

        <div class="dashboard-cards">

            <?php foreach ($dashboardCards as $index => $card): ?>

                <a
                    href="<?= htmlspecialchars($card['url'], ENT_QUOTES, 'UTF-8') ?>"
                    class="dashboard-card"
                    aria-label="<?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?>"
                >
                    <div class="card-number">
                        <?= sprintf('%02d', $index + 1) ?>
                    </div>

                    <div class="card-content">
                        <h3>
                            <?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <div class="card-footer">
                        <span>Open Module</span>
                        <span class="card-arrow">&rarr;</span>
                    </div>
                </a>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="dashboard-empty">
            <h3>No Dashboard Modules Available</h3>
            <p>Your account does not currently have dashboard modules assigned.</p>
        </div>

    <?php endif; ?>

</section>

<style>
.dashboard-container {
    padding: 15px 0;
}

.dashboard-header {
    margin-bottom: 28px;
}

.dashboard-header h1 {
    margin: 0 0 8px;
    color: #1f3c88;
    font-size: 28px;
}

.dashboard-header p {
    margin: 0;
    color: #666;
    font-size: 16px;
}

.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 20px;
}

.dashboard-card {
    display: flex;
    flex-direction: column;
    min-height: 180px;
    padding: 22px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    text-decoration: none;
    color: #333;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.05);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    border-color: #1f3c88;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.dashboard-card:focus-visible {
    outline: 3px solid #2563eb;
    outline-offset: 4px;
}

.card-number {
    margin-bottom: 15px;
    color: #8b9ac4;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1px;
}

.card-content {
    flex: 1;
}

.dashboard-card h3 {
    margin: 0 0 10px;
    color: #1f3c88;
    font-size: 18px;
}

.dashboard-card p {
    margin: 0;
    color: #666;
    font-size: 14px;
    line-height: 1.6;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 12px;
    border-top: 1px solid #eee;
    color: #1f3c88;
    font-size: 13px;
    font-weight: 600;
}

.card-arrow {
    font-size: 20px;
    transition: transform .2s ease;
}

.dashboard-card:hover .card-arrow {
    transform: translateX(5px);
}

.dashboard-empty {
    padding: 35px;
    text-align: center;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
}

@media (max-width: 600px) {
    .dashboard-container {
        padding: 10px;
    }

    .dashboard-header h1 {
        font-size: 23px;
    }

    .dashboard-cards {
        grid-template-columns: 1fr;
        gap: 14px;
    }
}
</style>
