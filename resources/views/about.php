<?php
/** @var string $title */
/** @var string $description */
?>

<style>
    .about {
        max-width: 960px;
        margin: 0 auto;
    }

    .about-hero {
        background: linear-gradient(135deg, #1f3c88, #3b62c9);
        color: #fff;
        border-radius: 12px;
        padding: 36px 32px;
        margin-bottom: 24px;
        box-shadow: 0 4px 14px rgba(31, 60, 136, 0.25);
    }

    .about-hero h1 {
        margin: 0 0 10px;
        font-size: 32px;
        color: #fff;
    }

    .about-hero p {
        margin: 0;
        font-size: 16px;
        line-height: 1.6;
        color: #e8eefb;
        max-width: 640px;
    }

    .about h2 {
        font-size: 20px;
        margin: 28px 0 14px;
        color: #1f3c88;
    }

    /* Plain list: name on the left, description on the right, thin dividers */
    .about-list {
        margin: 0;
        padding: 0;
        list-style: none;
        border-top: 2px solid #1f3c88;
        background: #fff;
    }

    .about-list li {
        display: grid;
        grid-template-columns: 180px 1fr;
        gap: 20px;
        padding: 16px 18px;
        border-bottom: 1px solid #e3e7ef;
    }

    .about-list strong {
        font-size: 15px;
        color: #222;
    }

    .about-list span {
        font-size: 14px;
        line-height: 1.6;
        color: #555;
    }

    .about-intro {
        margin: 0;
        padding: 18px 20px;
        background: #fff;
        border-top: 2px solid #1f3c88;
        font-size: 15px;
        line-height: 1.8;
        color: #444;
    }

    .about-intro + .about-intro {
        border-top: 1px solid #e3e7ef;
    }

    @media (max-width: 600px) {
        .about-hero {
            padding: 24px 20px;
        }

        .about-hero h1 {
            font-size: 26px;
        }

        .about-list li {
            grid-template-columns: 1fr;
            gap: 4px;
        }
    }
</style>

<section class="about">

    <div class="about-hero">
        <h1><?= htmlspecialchars($title ?? 'About AIS', ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($description ?? '', ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <h2>About the System</h2>
    <p class="about-intro">
        The Academic Information System (AIS) is a web-based portal that brings a
        school's academic and financial records together in one place. Instead of
        keeping student information in separate files, staff and students work from
        a single, organized system that is accessed securely through a personal login.
    </p>
    <p class="about-intro">
        AIS is meant to keep records accurate and easy to find, so enrollment, class
        schedules, grades and payments can be handled faster and with fewer errors.
    </p>

    <h2>Who Uses AIS</h2>
    <ul class="about-list">
        <li>
            <strong>Administrators</strong>
            <span>Manage user accounts, programs, departments and overall system records.</span>
        </li>
        <li>
            <strong>Registrar and Staff</strong>
            <span>Handle enrollment, curriculum, class schedules, the academic calendar and grades.</span>
        </li>
        <li>
            <strong>Cashier</strong>
            <span>Record payments and monitor student balances.</span>
        </li>
        <li>
            <strong>Students</strong>
            <span>View their own records, schedules and grades through the student portal.</span>
        </li>
    </ul>

    <h2>What AIS Manages</h2>
    <ul class="about-list">
        <li>
            <strong>Students</strong>
            <span>Create, view, edit and manage student records and enrollment status.</span>
        </li>
        <li>
            <strong>Academics</strong>
            <span>Organize programs and departments in one place.</span>
        </li>
        <li>
            <strong>Grading</strong>
            <span>Record and review student grades.</span>
        </li>
        <li>
            <strong>Finance</strong>
            <span>Keep track of student accounts and payments.</span>
        </li>
    </ul>

</section>