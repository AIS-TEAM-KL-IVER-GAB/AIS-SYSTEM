
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRoleId = (int) ($_SESSION['role_id'] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars(
            $title ?? 'AIS - Academic Information System',
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        header {
            background: #1f3c88;
            color: white;
            padding: 20px;
        }

        header h1 {
            margin: 0;
            font-size: 24px;
        }

        header p {
            margin: 6px 0 0;
            font-size: 14px;
        }

        nav {
            background: #ffffff;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08);
        }

        nav a {
            display: inline-block;
            padding: 10px 18px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
            border-radius: 6px;
            transition: .2s ease;
        }

        nav a:hover {
            background: #e8eefb;
            color: #1f3c88;
        }

        .logout-form {
            display: inline;
            margin: 0;
        }

        .logout-button {
            padding: 10px 18px;
            color: #b42318;
            font-size: 14px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-family: inherit;
            border-radius: 6px;
        }

        .logout-button:hover {
            background: #fde8e8;
        }

        main {
            padding: 20px;
            min-height: 400px;
        }

        footer {
            text-align: center;
            padding: 20px;
            background: #1f3c88;
            color: white;
            margin-top: 20px;
        }

        @media (max-width: 600px) {
            nav {
                display: flex;
                gap: 5px;
                padding: 10px;
            }

            nav a,
            .logout-form,
            .logout-button {
                text-align: center;
            }

            main {
                padding: 12px;
            }
        }

        @media print {
            nav,
            footer,
            header {
                display: none !important;
            }

            main {
                padding: 0;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Academic Information System</h1>
    <p>AIS Management Portal</p>
</header>

<nav>

    <?php if ($isLoggedIn): ?>

        <?php if ($userRoleId === 7): ?>

            <!-- APPLICANT NAVIGATION -->
            <a href="/AIS/applicant-portal">
                Applicant Portal
            </a>

        <?php else: ?>

            <!-- ADMINISTRATIVE AND OTHER USER NAVIGATION -->
            <a href="/AIS/dashboard">
                Dashboard
            </a>

        <?php endif; ?>

        <a href="/AIS/about">
            About
        </a>
        <?php if ($userRoleId === 1): ?>
            <a href="/AIS/audit-logs">
                Audit Logs
            </a>
        <?php endif; ?>

        <?php if (in_array($userRoleId, [1, 2], true)): ?>

            <!-- STUDENT DOCUMENT REVIEW -->
            <a href="/AIS/document-reviews">
                Student Document Review
            </a>

            <!-- APPLICANT DOCUMENT REVIEW -->
            <a href="/AIS/applicant-document-reviews">
                Applicant Document Review
            </a>

        <?php endif; ?>

        <!-- LOGOUT -->
        <form
            action="/AIS/logout"
            method="POST"
            class="logout-form"
        >
            <button type="submit" class="logout-button">
                Logout
            </button>
        </form>

    <?php else: ?>

        <!-- GUEST NAVIGATION -->
        <a href="/AIS/login">
            Login
        </a>

        <a href="/AIS/about">
            About
        </a>
        <?php if ($userRoleId === 1): ?>
            <a href="/AIS/audit-logs">
                Audit Logs
            </a>
        <?php endif; ?>

    <?php endif; ?>

</nav>

<main>
    <?= $content ?? '' ?>
</main>

<footer>
    &copy; <?= date('Y') ?> Academic Information System
</footer>

</body>
</html>

