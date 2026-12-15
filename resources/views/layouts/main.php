<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$roleId     = (int) ($_SESSION['role_id'] ?? 0);
$username   = $_SESSION['username'] ?? 'User';

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$currentPath = rtrim($currentPath, '/') ?: '/';

// Automatically redirect root "/" to "/login" when logged out
if (!$isLoggedIn && $currentPath === '/') {
    header('Location: /login');
    exit;
}

$roleNames = [
    1 => 'Super Administrator',
    2 => 'Registrar',
    3 => 'Academic Administrator',
    4 => 'Faculty',
    5 => 'Student',
    6 => 'Cashier',
];

$menus = [
    1 => [
        'Records' => [
            ['Students', '/students'],
            ['Enrollments', '/enrollments']
        ],
        'Academics' => [
            ['Departments', '/departments'],
            ['Programs', '/programs'],
            ['Subjects', '/subjects'],
            ['Curriculum', '/curriculum'],
            ['Sections', '/sections'],
            ['Section Assignment', '/section-assignments'],
            ['Class Schedules', '/class-schedules'],
            ['Attendance Management', '/attendance'],
            ['Academic Calendar', '/academic-calendar'],
            ['Grades', '/grades'],
        ],
        'Finance' => [
            ['Assessment of Fees', '/assessments'],
            ['Payment Management', '/payments'],
            ['Balance Monitoring', '/payments/balance-monitoring'],
        ],
        'System' => [
            ['User Management', '/users'],
            ['Reports & Analytics', '/reports/analytics'],
            ['Audit Logs', '/audit-logs']
        ],
        'Communication' => [
            ['Announcement Management', '/announcements/manage'],
            ['Notifications', '/notifications'],
        ],
    ],
    2 => [
        'Records' => [
            ['Students', '/students'],
            ['Enrollments', '/enrollments'],
            ['Document Review', '/applicant-document-reviews'],
            ['Clearance Management', '/clearance']
        ],
        'Reports' => [
            ['Enrollment Report', '/reports/enrollment'],
            ['Student Masterlist', '/reports/masterlist'],
            ['Analytics', '/reports/analytics'],
        ],
        'Communication' => [
            ['Notifications', '/notifications'],
        ],
    ],
    3 => [
        'Academics' => [
            ['Departments', '/departments'],
            ['Programs', '/programs'],
            ['Subjects', '/subjects'],
            ['Curriculum', '/curriculum'],
            ['Sections', '/sections'],
            ['Section Assignment', '/section-assignments'],
            ['Class Schedules', '/class-schedules'],
            ['Attendance Management', '/attendance'],
            ['Academic Calendar', '/academic-calendar'],
            ['Grades', '/grades'],
        ],
        'Reports' => [
            ['Enrollment Report', '/reports/enrollment'],
            ['Student Masterlist', '/reports/masterlist'],
            ['Grade Report', '/reports/grades'],
            ['Analytics', '/reports/analytics'],
        ],
        'Communication' => [
            ['Announcement Management', '/announcements/manage'],
            ['Notifications', '/notifications'],
        ],
    ],
    4 => [
        'Teaching' => [
            ['My Students', '/faculty/my-students'],
            ['Class Schedules', '/class-schedules'],
            ['Attendance Management', '/attendance'],
            ['Virtual Classroom', '/classroom'],
            ['Grades', '/grades'],
            ['Academic Standing', '/grades/academic-standing'],
        ],
        'Reports' => [
            ['Grade Report', '/reports/grades']
        ],
        'Communication' => [
            ['Notifications', '/notifications'],
        ],
    ],
    5 => [
        'My Portal' => [
            ['My Profile', '/student-portal/profile'],
            ['My Enrollment', '/student-portal/enrollments'],
            ['My Grades', '/student-portal/grades'],
            ['My Assessment', '/student-portal/assessment'],
            ['My Payments', '/student-portal/payments'],
            ['My Class Schedule', '/student-portal/class-schedule'],
            ['Virtual Classroom', '/classroom'],
        ],
    ],
    6 => [
        'Finance' => [
            ['Assessment of Fees', '/assessments'],
            ['Payment Management', '/payments'],
            ['Balance Monitoring', '/payments/balance-monitoring'],
            ['Payment History', '/payments/history'],
        ],
        'Reports' => [
            ['Financial Report', '/reports/financial'],
            ['Analytics', '/reports/analytics']
        ],
        'Communication' => [
            ['Notifications', '/notifications'],
        ],
    ],
];

$menu = $menus[$roleId] ?? [];

$iconPaths = [
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.5c3 0 5 1.5 5 4.5"/>',
    'book' => '<path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4z"/><path d="M20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',
    'building' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'file' => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    'chart' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-8"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
    'cap' => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/>',
    'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
    'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
    'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
    'logout' => '<path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4"/><path d="M16 8l4 4-4 4M20 12H9"/>',
];

$iconFor = [
    '/welcome' => 'home',
    '/dashboard' => 'dashboard',
    '/about' => 'info',
    '/students' => 'users',
    '/enrollments' => 'file',
    '/departments' => 'building',
    '/programs' => 'cap',
    '/subjects' => 'book',
    '/curriculum' => 'list',
    '/sections' => 'list',
    '/section-assignments' => 'list',
    '/class-schedules' => 'clock',
    '/attendance' => 'calendar',
    '/classroom' => 'book',
    '/academic-calendar' => 'calendar',
    '/announcements' => 'file',
    '/announcements/manage' => 'file',
    '/notifications' => 'bell',
    '/audit-logs' => 'shield',
    '/grades' => 'cap',
    '/grades/academic-standing' => 'chart',
    '/grades/report-of-grades' => 'file',
    '/assessments' => 'file',
    '/payments' => 'card',
    '/payments/balance-monitoring' => 'chart',
    '/payments/history' => 'clock',
    '/users' => 'gear',
    '/reports/analytics' => 'chart',
    '/reports/enrollment' => 'file',
    '/reports/masterlist' => 'list',
    '/reports/grades' => 'file',
    '/reports/financial' => 'card',
    '/student-portal/profile' => 'user',
    '/student-portal/enrollments' => 'file',
    '/student-portal/grades' => 'cap',
    '/student-portal/assessment' => 'file',
    '/student-portal/payments' => 'card',
    '/student-portal/class-schedule' => 'clock',
];

$icon = function (string $name) use ($iconPaths): string {
    $paths = $iconPaths[$name] ?? $iconPaths['list'];

    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" '
        . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $paths . '</svg>';
};

$publicDir = dirname(__DIR__, 3) . '/public';
$logoCandidates = [
    '/assets/images/logo.jpg',
    '/assets/images/logo.png',
    '/assets/logo.png',
];
$logoSrc = '/assets/images/logo.jpg';
foreach ($logoCandidates as $candidate) {
    if (is_file($publicDir . $candidate)) {
        $logoSrc = $candidate;
        break;
    }
}
$cssVer = is_file($publicDir . '/assets/css/ais-theme.css') ? filemtime($publicDir . '/assets/css/ais-theme.css') : time();
$jsVer  = is_file($publicDir . '/assets/js/ais-theme.js') ? filemtime($publicDir . '/assets/js/ais-theme.js') : time();

$allLinks = ['/welcome', '/dashboard', '/about'];
foreach ($menu as $items) {
    foreach ($items as $item) {
        $allLinks[] = $item[1];
    }
}

$activeUrl = '';
foreach ($allLinks as $url) {
    if ($currentPath === $url || strpos($currentPath, $url . '/') === 0) {
        if (strlen($url) > strlen($activeUrl)) {
            $activeUrl = $url;
        }
    }
}

$isActive = fn(string $url): string => $url === $activeUrl ? ' active' : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'AIS - Academic Information System') ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6f9;
            color: #333;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
        }

        /* Top Turbo Progress Bar */
        #ais-turbo-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(90deg, #1f3c88, #3b82f6, #60a5fa);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.55);
            z-index: 99999;
            pointer-events: none;
            opacity: 0;
        }

        main {
            padding: 20px;
            min-height: 400px;
            transition: opacity 0.14s ease;
        }

        main.is-loading {
            opacity: 0.65;
            pointer-events: none;
        }

        /* ---------- Logged-out full-screen centered view ---------- */
        body.guest-view {
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        body.guest-view main {
            flex: 1;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* ---------- Sidebar: smooth hover-to-expand rail ---------- */
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            width: 72px;
            display: flex;
            flex-direction: column;
            background: linear-gradient(180deg, #1f3c88 0%, #2a52a8 100%);
            color: #fff;
            z-index: 100;
            overflow: hidden;
            will-change: width;
            transition: width 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
        }

        @media (min-width: 901px) {
            .sidebar:hover {
                width: 260px;
                box-shadow: 6px 0 24px rgba(0, 0, 0, 0.22);
            }

            .sidebar:hover .side-text {
                max-width: 190px;
                opacity: 1;
                transform: translateX(0);
            }
        }

        .side-text {
            white-space: nowrap;
            overflow: hidden;
            max-width: 0;
            opacity: 0;
            transform: translateX(-4px);
            transition: max-width 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                        opacity 0.2s ease,
                        transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .sidebar.open .side-text {
            max-width: 190px;
            opacity: 1;
            transform: translateX(0);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 0;
            padding: 18px 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            flex-shrink: 0;
            transition: gap 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .sidebar:hover .sidebar-brand,
        .sidebar.open .sidebar-brand {
            gap: 14px;
        }

        .brand-logo {
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fff;
            color: #1f3c88;
            font-weight: 800;
            font-size: 13px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            text-decoration: none;
        }

        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            transform: scale(1.22);
        }

        .brand-logo-fallback {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.04em;
            color: #1f3c88;
        }

        .brand-name strong {
            display: block;
            font-size: 16px;
        }

        .brand-name span {
            font-size: 11px;
            color: #c9d6f5;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 10px 12px;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .sidebar-nav::-webkit-scrollbar {
            display: none;
        }

        .side-group {
            margin: 0;
            padding: 0 12px;
            height: 0;
            overflow: hidden;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9fb3e8;
            opacity: 0;
            transition: height 0.2s ease, margin 0.2s ease, opacity 0.2s ease;
        }

        .sidebar:hover .side-group,
        .sidebar.open .side-group {
            height: 18px;
            margin: 14px 0 4px;
            opacity: 1;
        }

        .side-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            width: 44px;
            height: 44px;
            margin: 0 auto 4px;
            padding: 0;
            font-size: 14px;
            color: #e8eefb;
            text-decoration: none;
            border-radius: 12px;
            transition: width 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                        padding 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                        gap 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                        background 0.15s ease,
                        color 0.15s ease;
        }

        .sidebar:hover .side-link,
        .sidebar.open .side-link {
            width: 100%;
            justify-content: flex-start;
            gap: 14px;
            padding: 0 12px;
        }

        .side-link svg {
            flex: 0 0 22px;
        }

        .side-link:hover {
            background: rgba(255, 255, 255, 0.12);
            text-decoration: none;
        }

        .side-link.active {
            background: #fff;
            color: #1f3c88;
            font-weight: 700;
        }

        .sidebar-footer {
            padding: 10px 12px 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            flex-shrink: 0;
        }

        .user-box {
            padding: 0 12px;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: max-height 0.22s ease, padding 0.22s ease, opacity 0.2s ease;
        }

        .sidebar:hover .user-box,
        .sidebar.open .user-box {
            max-height: 60px;
            padding: 6px 12px 10px;
            opacity: 1;
        }

        .user-box strong {
            display: block;
            font-size: 14px;
        }

        .user-box span {
            font-size: 12px;
            color: #c9d6f5;
        }

        .logout-form {
            margin: 0;
            padding: 0;
            background: transparent;
            border: 0;
            max-width: none;
        }

        .logout-button {
            margin-top: 0;
            font-family: inherit;
            background: transparent;
            border: none;
            color: #e8eefb;
            cursor: pointer;
            text-align: left;
        }

        .logout-button:hover {
            background: #b42318;
            color: #fff;
        }

        .has-sidebar .content-wrap {
            margin-left: 72px;
            min-width: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .has-sidebar .content-wrap main {
            flex: 1;
        }

        .menu-toggle,
        .sidebar-backdrop {
            display: none;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 260px;
                transform: translateX(-100%);
                transition: transform 0.25s ease;
            }

            .sidebar:hover {
                width: 260px;
                box-shadow: none;
            }

            .sidebar.open {
                transform: none;
                box-shadow: 6px 0 24px rgba(0, 0, 0, 0.25);
            }

            .has-sidebar .content-wrap {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
                position: sticky;
                top: 0;
                z-index: 90;
                width: 100%;
                padding: 12px 16px;
                text-align: left;
                font-size: 15px;
                font-weight: 600;
                font-family: inherit;
                color: #fff;
                background: #1f3c88;
                border: none;
                border-radius: 0;
                cursor: pointer;
            }

            .sidebar-backdrop.show {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.4);
                z-index: 95;
            }

            main {
                padding: 12px;
            }
        }

        @media print {
            .sidebar,
            .menu-toggle,
            .sidebar-backdrop,
            #ais-turbo-bar {
                display: none !important;
            }

            .has-sidebar .content-wrap {
                margin-left: 0;
            }

            main {
                padding: 0;
            }

            body {
                background: white;
            }
        }
    </style>

    <link rel="stylesheet" href="/assets/css/ais-theme.css?v=<?= $cssVer ?>">
</head>

<body class="<?= $isLoggedIn ? 'has-sidebar' : 'guest-view' ?>">

<?php if ($isLoggedIn): ?>

    <div id="ais-turbo-bar" aria-hidden="true"></div>

    <button type="button" class="menu-toggle" id="menuToggle">&#9776; Menu</button>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <a href="/dashboard" class="brand-logo" title="AIS Portal" aria-label="AIS Portal Dashboard">
                <img
                    src="<?= $e($logoSrc) ?>"
                    data-fallback="/AIS/assets/images/logo.jpg"
                    alt="AIS Logo"
                    class="sidebar-logo-img"
                    onerror="if (!this.dataset.tried) { this.dataset.tried = '1'; this.src = this.dataset.fallback; } else { this.style.display = 'none'; this.nextElementSibling.style.display = 'inline'; }"
                >
                <span class="brand-logo-fallback" style="display: none;">AIS</span>
            </a>

            <div class="brand-name side-text">
                <strong>AIS</strong>
                <span>Academic Information System</span>
            </div>
        </div>

        <nav class="sidebar-nav" id="sidebarNav">

            <a href="/welcome"
               title="Welcome"
               class="side-link<?= $isActive('/welcome') ?>">
                <?= $icon('home') ?>
                <span class="side-text">Welcome</span>
            </a>

            <a href="/dashboard"
               title="Dashboard"
               class="side-link<?= $isActive('/dashboard') ?>">
                <?= $icon('dashboard') ?>
                <span class="side-text">Dashboard</span>
            </a>

            <?php foreach ($menu as $group => $items): ?>

                <div class="side-group side-text">
                    <?= $e($group) ?>
                </div>

                <?php foreach ($items as $item): ?>

                    <a href="<?= $e($item[1]) ?>"
                       title="<?= $e($item[0]) ?>"
                       class="side-link<?= $isActive($item[1]) ?>">

                        <?= $icon($iconFor[$item[1]] ?? 'list') ?>

                        <span class="side-text">
                            <?= $e($item[0]) ?>
                        </span>

                    </a>

                <?php endforeach; ?>

            <?php endforeach; ?>

            <div class="side-group side-text">General</div>

            <a href="/about"
               title="About"
               class="side-link<?= $isActive('/about') ?>">
                <?= $icon('info') ?>
                <span class="side-text">About</span>
            </a>

        </nav>

        <div class="sidebar-footer">

            <div class="user-box side-text">
                <strong><?= $e($username) ?></strong>
                <span><?= $e($roleNames[$roleId] ?? 'User') ?></span>
            </div>

            <form action="/logout" method="POST" class="logout-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $e(\Csrf::token('auth_csrf_token')) ?>"
                >

                <button type="submit"
                        class="side-link logout-button"
                        title="Logout">

                    <?= $icon('logout') ?>
                    <span class="side-text">Logout</span>

                </button>

            </form>

        </div>

    </aside>

    <div class="content-wrap">

        <main id="appMain">
            <?= $content ?? '' ?>
        </main>

    </div>

    <script>
        (function () {
            document.querySelectorAll('.sidebar-logo-img').forEach(function (logoImg) {
                var stripBlackBg = function () {
                    if (!logoImg.naturalWidth || logoImg.dataset.cleaned) return;
                    try {
                        var canvas = document.createElement('canvas');
                        canvas.width = logoImg.naturalWidth;
                        canvas.height = logoImg.naturalHeight;
                        var ctx = canvas.getContext('2d');
                        ctx.drawImage(logoImg, 0, 0);
                        var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                        var d = imgData.data;
                        for (var i = 0; i < d.length; i += 4) {
                            if (d[i] < 18 && d[i + 1] < 18 && d[i + 2] < 24) {
                                d[i + 3] = 0;
                            }
                        }
                        ctx.putImageData(imgData, 0, 0);
                        logoImg.dataset.cleaned = '1';
                        logoImg.src = canvas.toDataURL('image/png');
                    } catch (e) {}
                };

                if (logoImg.complete) {
                    stripBlackBg();
                } else {
                    logoImg.addEventListener('load', stripBlackBg);
                }
            });

            var sidebar   = document.getElementById('sidebar');
            var backdrop  = document.getElementById('sidebarBackdrop');
            var toggle    = document.getElementById('menuToggle');
            var mainEl    = document.getElementById('appMain');
            var turboBar  = document.getElementById('ais-turbo-bar');
            var pageCache = {};

            function startProgress() {
                if (!turboBar) return;
                turboBar.style.transition = 'none';
                turboBar.style.width = '0%';
                turboBar.style.opacity = '1';
                void turboBar.offsetWidth;
                turboBar.style.transition = 'width 0.35s cubic-bezier(0.22, 1, 0.36, 1)';
                turboBar.style.width = '78%';
            }

            function endProgress() {
                if (!turboBar) return;
                turboBar.style.transition = 'width 0.18s ease, opacity 0.25s ease 0.12s';
                turboBar.style.width = '100%';
                turboBar.style.opacity = '0';
            }

            function parsePath(url) {
                var a = document.createElement('a');
                a.href = url;
                return a.pathname;
            }

            function isTurboLink(link) {
                if (!link || !link.href) return false;
                if (link.target === '_blank' || link.hasAttribute('download') || link.dataset.turbo === 'false') return false;
                if (link.origin !== window.location.origin) return false;
                var rawHref = link.getAttribute('href') || '';
                if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return false;
                if (link.pathname.indexOf('/logout') !== -1) return false;
                return true;
            }

            function updateActiveLink(pathname) {
                var cleanPath = pathname.replace(/\/$/, '') || '/';
                var bestMatch = '';

                sidebar.querySelectorAll('a.side-link').forEach(function (link) {
                    var href = (link.getAttribute('href') || '').replace(/\/$/, '') || '/';
                    if (cleanPath === href || cleanPath.indexOf(href + '/') === 0) {
                        if (href.length > bestMatch.length) {
                            bestMatch = href;
                        }
                    }
                });

                sidebar.querySelectorAll('a.side-link').forEach(function (link) {
                    var href = (link.getAttribute('href') || '').replace(/\/$/, '') || '/';
                    link.classList.toggle('active', href === bestMatch);
                });
            }

            async function navigateWithoutReload(url, pushState) {
                if (!mainEl) {
                    window.location.href = url;
                    return;
                }

                startProgress();
                mainEl.classList.add('is-loading');

                try {
                    var html = pageCache[url];

                    if (!html) {
                        var response = await fetch(url, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });

                        if (!response.ok || response.redirected) {
                            window.location.href = response.url || url;
                            return;
                        }

                        html = await response.text();
                    }

                    delete pageCache[url];

                    var doc = document.implementation.createHTMLDocument('');
                    doc.documentElement.innerHTML = html;
                    var nextMain = doc.querySelector('main');

                    if (!nextMain) {
                        window.location.href = url;
                        return;
                    }

                    mainEl.innerHTML = nextMain.innerHTML;
                    document.title = doc.title || document.title;

                    mainEl.querySelectorAll('script').forEach(function (oldScript) {
                        var newScript = document.createElement('script');
                        Array.from(oldScript.attributes).forEach(function (attr) {
                            newScript.setAttribute(attr.name, attr.value);
                        });
                        newScript.textContent = oldScript.textContent;
                        oldScript.parentNode.replaceChild(newScript, oldScript);
                    });

                    if (pushState) {
                        window.history.pushState({ url: url }, '', url);
                    }

                    updateActiveLink(parsePath(url));
                    window.scrollTo({ top: 0, behavior: 'instant' });
                } catch (err) {
                    window.location.href = url;
                } finally {
                    mainEl.classList.remove('is-loading');
                    endProgress();
                    setMobileOpen(false);
                }
            }

            document.addEventListener('mouseover', function (e) {
                var link = e.target.closest('a');
                if (!isTurboLink(link) || pageCache[link.href]) return;

                fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return (r.ok && !r.redirected) ? r.text() : null; })
                    .then(function (html) {
                        if (html) {
                            pageCache[link.href] = html;
                            setTimeout(function () { delete pageCache[link.href]; }, 15000);
                        }
                    })
                    .catch(function () {});
            });

            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                var link = e.target.closest('a');
                if (!isTurboLink(link)) return;
                if (link.href === window.location.href) return;

                e.preventDefault();
                navigateWithoutReload(link.href, true);
            });

            window.addEventListener('popstate', function () {
                navigateWithoutReload(window.location.href, false);
            });

            function setMobileOpen(open) {
                sidebar.classList.toggle('open', open);
                backdrop.classList.toggle('show', open);
            }

            toggle.addEventListener('click', function () {
                setMobileOpen(!sidebar.classList.contains('open'));
            });

            backdrop.addEventListener('click', function () {
                setMobileOpen(false);
            });
        })();
    </script>

<?php else: ?>

    <main>
        <?= $content ?? '' ?>
    </main>

<?php endif; ?>

<script src="/assets/js/ais-theme.js?v=<?= $jsVer ?>" defer></script>

</body>
</html>