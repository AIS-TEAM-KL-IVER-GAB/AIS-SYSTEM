<?php
$hour = (int) date('G');
$greeting = $hour < 12
    ? 'Good morning'
    : ($hour < 18 ? 'Good afternoon' : 'Good evening');

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

/*
|--------------------------------------------------------------------------
| Welcome Page Announcements
|--------------------------------------------------------------------------
| The HomeController passes announcements to this view.
| The isset() check safely handles cases where no data was passed.
*/
$welcomeAnnouncements = isset($announcements) && is_array($announcements)
    ? $announcements
    : [];

/*
|--------------------------------------------------------------------------
| Welcome Page Academic Events
|--------------------------------------------------------------------------
*/
$welcomeAcademicEvents = isset($academicEvents) && is_array($academicEvents)
    ? $academicEvents
    : [];

$features = [
    [
        'label' => 'View and update your profile',
        'color' => '#2563eb',
        'bg'    => '#eff6ff',
        'icon'  => '<rect x="3" y="4" width="18" height="16" rx="3" fill="currentColor" fill-opacity="0.14"/>'
                 . '<rect x="3" y="4" width="18" height="16" rx="3"/>'
                 . '<circle cx="9.5" cy="10" r="2.2" fill="currentColor" fill-opacity="0.25"/>'
                 . '<circle cx="9.5" cy="10" r="2.2"/>'
                 . '<path d="M6.2 16c.6-1.8 1.9-2.7 3.3-2.7s2.7.9 3.3 2.7"/>'
                 . '<path d="M15 9.5h3.5M15 13h2.5"/>',
    ],
    [
        'label' => 'Manage enrollments',
        'color' => '#0d9488',
        'bg'    => '#f0fdfa',
        'icon'  => '<path d="M6 3h9l4 4v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" fill="currentColor" fill-opacity="0.14"/>'
                 . '<path d="M6 3h9l4 4v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/>'
                 . '<path d="M15 3v4h4M8.5 11h7"/>'
                 . '<path d="M8.5 15.5l2 2 4.5-4.5"/>',
    ],
    [
        'label' => 'Browse subjects and curriculum',
        'color' => '#4f46e5',
        'bg'    => '#eef2ff',
        'icon'  => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v16H5.5A2.5 2.5 0 0 0 3 21V5.5z" fill="currentColor" fill-opacity="0.16"/>'
                 . '<path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v16h6.5A2.5 2.5 0 0 1 21 21V5.5z" fill="currentColor" fill-opacity="0.08"/>'
                 . '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v16H5.5A2.5 2.5 0 0 0 3 21V5.5z"/>'
                 . '<path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v16h6.5A2.5 2.5 0 0 1 21 21V5.5z"/>'
                 . '<path d="M6 7.5h3M6 11h3M15 7.5h3M15 11h3"/>',
    ],
    [
        'label' => 'Check class schedules',
        'color' => '#d97706',
        'bg'    => '#fffbeb',
        'icon'  => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/>'
                 . '<circle cx="12" cy="12" r="9"/>'
                 . '<circle cx="12" cy="12" r="1.2" fill="currentColor"/>'
                 . '<path d="M12 6.8V12l3.6 2.2"/>'
                 . '<path d="M12 3v1.2M12 19.8V21M3 12h1.2M19.8 12H21"/>',
    ],
    [
        'label' => 'Follow the academic calendar',
        'color' => '#e11d48',
        'bg'    => '#fff1f2',
        'icon'  => '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5" fill="currentColor" fill-opacity="0.12"/>'
                 . '<path d="M3 9.5h18V7a2.5 2.5 0 0 0-2.5-2.5h-13A2.5 2.5 0 0 0 3 7v2.5z" fill="currentColor" fill-opacity="0.24"/>'
                 . '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/>'
                 . '<path d="M3 9.5h18M8 2.8v3.4M16 2.8v3.4"/>'
                 . '<circle cx="8" cy="13.5" r="1" fill="currentColor"/><circle cx="12" cy="13.5" r="1" fill="currentColor"/><circle cx="16" cy="13.5" r="1" fill="currentColor"/>'
                 . '<circle cx="8" cy="17" r="1" fill="currentColor"/><circle cx="12" cy="17" r="1" fill="currentColor"/>',
    ],
    [
        'label' => 'Track grades and academic standing',
        'color' => '#7c3aed',
        'bg'    => '#f5f3ff',
        'icon'  => '<path d="M2 9.5L12 4.5l10 5-10 5-10-5z" fill="currentColor" fill-opacity="0.22"/>'
                 . '<path d="M6 11.8v4.7c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-4.7" fill="currentColor" fill-opacity="0.1"/>'
                 . '<path d="M2 9.5L12 4.5l10 5-10 5-10-5z"/>'
                 . '<path d="M6 11.8v4.7c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-4.7"/>'
                 . '<path d="M21 10v5.5"/><circle cx="21" cy="16.5" r="1" fill="currentColor"/>',
    ],
    [
        'label' => 'Monitor balances and payments',
        'color' => '#059669',
        'bg'    => '#ecfdf5',
        'icon'  => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5" fill="currentColor" fill-opacity="0.14"/>'
                 . '<path d="M2.5 9.5h19v2.5h-19z" fill="currentColor" fill-opacity="0.22"/>'
                 . '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/>'
                 . '<path d="M2.5 9.8h19M6.5 14.8h4.5"/>'
                 . '<circle cx="17" cy="14.8" r="1.2" fill="currentColor"/>',
    ],
    [
        'label' => 'Generate reports',
        'color' => '#1e3a8a',
        'bg'    => '#eff6ff',
        'icon'  => '<rect x="4" y="13" width="3.5" height="7" rx="1" fill="currentColor" fill-opacity="0.22"/>'
                 . '<rect x="10.25" y="9.5" width="3.5" height="10.5" rx="1" fill="currentColor" fill-opacity="0.22"/>'
                 . '<rect x="16.5" y="6" width="3.5" height="14" rx="1" fill="currentColor" fill-opacity="0.22"/>'
                 . '<rect x="4" y="13" width="3.5" height="7" rx="1"/>'
                 . '<rect x="10.25" y="9.5" width="3.5" height="10.5" rx="1"/>'
                 . '<rect x="16.5" y="6" width="3.5" height="14" rx="1"/>'
                 . '<path d="M4.5 9.5L10.5 6l4 1.5L19.5 3.5"/>'
                 . '<path d="M16.5 3.5h3v3"/>',
    ],
];

$policies = [
    'acceptable-use' => [
        'title'   => 'Acceptable Use Policy',
        'summary' => 'Learn how to use AIS responsibly and keep your account secure.',
        'button'  => 'Read Policy',
        'updated' => 'Academic Year 2026–2027',
        'sections' => [
            [
                'heading' => '1. Account Security & Credentials',
                'body'    => 'Your AIS credentials are strictly personal. Do not share your password with classmates, colleagues, or third parties, and always log out when using shared campus computers.',
            ],
            [
                'heading' => '2. Authorized System Access',
                'body'    => 'Users may only access records, classes, financial statements, and administrative tools assigned to their role. Attempting to bypass role restrictions or inspect unauthorized records is prohibited.',
            ],
            [
                'heading' => '3. Data Accuracy & Responsible Conduct',
                'body'    => 'All submitted enrollment forms, grades, payment entries, and profile updates must be accurate and truthful. Automated scraping, bulk exporting without authorization, or disrupting portal availability is strictly disallowed.',
            ],
        ],
    ],
    'data-privacy' => [
        'title'   => 'Data Privacy Notice',
        'summary' => 'See how your personal information is collected, used, and protected.',
        'button'  => 'Read Notice',
        'updated' => 'Effective December 2026',
        'sections' => [
            [
                'heading' => '1. Information We Collect',
                'body'    => 'AIS collects essential academic and administrative data, including student identification details, enrollment history, class schedules, grades, attendance logs, and tuition assessment/payment records.',
            ],
            [
                'heading' => '2. How Your Data Is Used',
                'body'    => 'Your information is processed exclusively for academic administration, class scheduling, grade evaluation, billing and financial clearance, and official institutional reporting.',
            ],
            [
                'heading' => '3. Security & User Rights',
                'body'    => 'Access to personal records is restricted by role-based permissions and encrypted session controls. You may request corrections to inaccurate profile or academic records through the Registrar’s Office.',
            ],
        ],
    ],
    'academic-integrity' => [
        'title'   => 'Academic Integrity Guidelines',
        'summary' => 'Understand the standards for honest and fair academic work.',
        'button'  => 'Read Guidelines',
        'updated' => 'Institutional Standards',
        'sections' => [
            [
                'heading' => '1. Original Work & Proper Attribution',
                'body'    => 'All coursework, research papers, coding assignments, and assessments submitted through the Virtual Classroom must represent your own effort, with external sources properly cited.',
            ],
            [
                'heading' => '2. Fair Assessment Conduct',
                'body'    => 'Unauthorized collaboration, sharing exam answers, impersonation, or falsifying attendance and submission timestamps undermines academic fairness and is subject to disciplinary review.',
            ],
            [
                'heading' => '3. Official Records & Grade Integrity',
                'body'    => 'Faculty and administrators are entrusted with maintaining accurate, tamper-free grade and attendance records in accordance with institutional evaluation policies.',
            ],
        ],
    ],
];
?>

<style>
  .welcome-page {
    padding: 8px 0 32px;
  }

  .welcome-page .hero {
    background: linear-gradient(120deg, #1e3a8a, #3b63c9);
    color: #fff;
    border-radius: 18px;
    padding: 36px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    box-shadow: 0 10px 26px rgba(30, 58, 138, 0.16);
  }

  .welcome-page .hero-eyebrow {
    display: block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #bfdbfe;
    margin-bottom: 8px;
  }

  .welcome-page .hero h1 {
    font-size: 30px;
    margin: 0 0 6px;
    color: #fff;
    letter-spacing: -0.4px;
  }

  .welcome-page .hero p {
    opacity: 0.9;
    margin: 0;
    color: #e0e7ff;
    font-size: 15px;
  }

  .welcome-page .btn {
    background: #fff;
    color: #1e3a8a;
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .welcome-page .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
  }

  .welcome-page .grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 22px;
  }

  .welcome-page .card {
    background: #fff;
    border: 1px solid #e6eaf0;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(30, 58, 138, 0.05);
  }

  .welcome-page .card h2 {
    font-size: 19px;
    color: #1e3a8a;
    padding-bottom: 12px;
    margin: 0 0 16px;
    border-bottom: 1px solid #e3e8f4;
  }

  .welcome-page .card p {
    line-height: 1.65;
    margin: 0;
    color: #475569;
    font-size: 14px;
  }

  .welcome-page .date {
    font-size: 13px;
    font-weight: 600;
    color: #7a86a3;
    margin-bottom: 8px;
  }

  .welcome-page .mv {
    border-top: 4px solid #3b63c9;
  }

  .welcome-page .todo {
    list-style: none;
    padding: 0;
    margin: 0;
  }

  .welcome-page .todo li {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 9px 6px;
    border-bottom: 1px dashed #e3e8f4;
    color: #334155;
    font-size: 14px;
    font-weight: 500;
    border-radius: 8px;
    transition: background 0.15s ease, transform 0.15s ease;
  }

  .welcome-page .todo li:hover {
    background: #f8fafc;
    transform: translateX(3px);
  }

  .welcome-page .todo li:last-child {
    border-bottom: 0;
  }

  .welcome-page .todo-icon {
    flex: 0 0 34px;
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    border: 1px solid rgba(0, 0, 0, 0.04);
    box-shadow: 0 2px 5px rgba(15, 23, 42, 0.05);
  }

  .welcome-page .tagline {
    margin-top: 14px !important;
    font-style: italic;
    font-weight: 600;
    color: #1e3a8a !important;
  }

  .welcome-page .policy {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
  }

  .welcome-page .policy:last-child {
    border-bottom: 0;
    padding-bottom: 0;
  }

  .welcome-page .policy strong {
    display: block;
    color: #1f2a44;
    font-size: 15px;
    margin-bottom: 2px;
  }

  .welcome-page .policy span {
    color: #5b6784;
    font-size: 14px;
  }

  .welcome-page .read {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border: 1px solid #3b63c9;
    border-radius: 99px;
    background: #fff;
    color: #1e3a8a;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
  }

  .welcome-page .read:hover {
    background: #1e3a8a;
    color: #fff;
  }

  .welcome-page .updates {
    padding-left: 18px;
    margin: 0;
    color: #475569;
    font-size: 14px;
  }

  .welcome-page .updates li {
    margin: 0 0 14px;
    line-height: 1.55;
  }

  .welcome-page .updates strong {
    color: #1f2a44;
  }

  .welcome-page .tag {
    font-size: 11px;
    font-weight: 700;
    background: #dfe7fa;
    color: #1e3a8a;
    padding: 2px 8px;
    border-radius: 99px;
    margin-left: 6px;
  }

  /* ---------- Announcements ---------- */
  .welcome-page .announcement-item {
    padding: 12px 0;
    border-bottom: 1px solid #e3e8f4;
  }

  .welcome-page .announcement-item:first-child {
    padding-top: 0;
  }

  .welcome-page .announcement-item:last-child {
    border-bottom: 0;
    padding-bottom: 0;
  }

  .welcome-page .announcement-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
  }

  .welcome-page .announcement-meta .tag {
    margin-left: 0;
  }

  .welcome-page .announcement-meta .date {
    margin-bottom: 0;
  }

  .welcome-page .announcement-title {
    font-size: 16px;
    color: #1e3a8a;
    margin: 0 0 8px;
  }

  .welcome-page .announcement-message {
    white-space: pre-line;
    overflow-wrap: anywhere;
  }

  .welcome-page .announcement-author {
    font-size: 12px;
    color: #7a86a3;
    margin-top: 8px;
  }

  /* ---------- Academic Events ---------- */
  .welcome-page .academic-event-item {
    padding: 12px 0;
    border-bottom: 1px solid #e3e8f4;
  }

  .welcome-page .academic-event-item:first-child {
    padding-top: 0;
  }

  .welcome-page .academic-event-item:last-child {
    border-bottom: 0;
    padding-bottom: 0;
  }

  .welcome-page .academic-event-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
  }

  .welcome-page .academic-event-meta .tag {
    margin-left: 0;
  }

  .welcome-page .academic-event-title {
    font-size: 16px;
    color: #1e3a8a;
    margin: 0 0 6px;
  }

  .welcome-page .academic-event-dates,
  .welcome-page .academic-event-school-year {
    font-size: 12px;
    color: #64748b;
    margin: 4px 0;
  }

  .welcome-page .academic-event-description {
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin-top: 8px;
  }

  /* ---------- Policy Modal ---------- */
  .policy-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 300;
  }

  .policy-modal-backdrop.open {
    display: flex;
  }

  .policy-modal {
    width: 100%;
    max-width: 600px;
    max-height: 85vh;
    display: flex;
    flex-direction: column;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 24px 48px rgba(15, 23, 42, 0.25);
    overflow: hidden;
    animation: modalPop 0.18s ease-out;
  }

  @keyframes modalPop {
    from { opacity: 0; transform: translateY(8px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }

  .policy-modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 22px 24px;
    background: linear-gradient(120deg, #1e3a8a, #2b50b8);
    color: #fff;
  }

  .policy-modal-header h3 {
    margin: 0 0 4px;
    font-size: 20px;
  }

  .policy-modal-header span {
    font-size: 12px;
    color: #cbd5e1;
  }

  .policy-modal-close {
    background: rgba(255, 255, 255, 0.15);
    border: none;
    color: #fff;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    flex-shrink: 0;
  }

  .policy-modal-close:hover {
    background: rgba(255, 255, 255, 0.28);
  }

  .policy-modal-body {
    padding: 22px 24px;
    overflow-y: auto;
  }

  .policy-section {
    margin-bottom: 18px;
  }

  .policy-section:last-child {
    margin-bottom: 0;
  }

  .policy-section h4 {
    margin: 0 0 6px;
    font-size: 15px;
    color: #1e3a8a;
  }

  .policy-section p {
    margin: 0;
    font-size: 14px;
    line-height: 1.65;
    color: #475569;
  }

  .policy-modal-footer {
    padding: 14px 24px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
  }

  .policy-modal-ack {
    padding: 9px 20px;
    background: #1e3a8a;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
  }

  .policy-modal-ack:hover {
    background: #172e6e;
  }
</style>

<div class="welcome-page">
  <div class="hero">
    <div>
      <span class="hero-eyebrow">Academic Information System</span>
      <h1><?= $e($greeting) ?>, <?= $e($username ?? 'User') ?>!</h1>
      <p>Your Academic Information System, all in one place.</p>
    </div>
    <a class="btn" href="/dashboard">Go to Dashboard &rarr;</a>
  </div>

  <div class="grid">
    <div class="card">
      <h2>What can you do here?</h2>

      <ul class="todo">
        <?php foreach ($features as $feat): ?>
          <li>
            <span class="todo-icon" style="color:<?= $e($feat['color']) ?>;background:<?= $e($feat['bg']) ?>;">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <?= $feat['icon'] ?>
              </svg>
            </span>
            <span><?= $e($feat['label']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>

      <p class="tagline">Everything organized, accessible, and in one place.</p>
    </div>

    <!-- Announcements displayed directly on the Welcome Page -->
    <div class="card">
      <h2>Announcements</h2>

      <?php if (!empty($welcomeAnnouncements)): ?>

        <?php foreach ($welcomeAnnouncements as $announcement): ?>
          <div class="announcement-item">

            <div class="announcement-meta">
              <span class="tag">
                <?= $e($announcement['category'] ?? 'General') ?>
              </span>

              <?php
              $publishedAt = $announcement['published_at']
                  ?? $announcement['created_at']
                  ?? null;
              ?>

              <?php if (!empty($publishedAt)): ?>
                <span class="date">
                  <?= $e(date('F j, Y g:i A', strtotime($publishedAt))) ?>
                </span>
              <?php endif; ?>
            </div>

            <h3 class="announcement-title">
              <?= $e($announcement['title'] ?? 'Announcement') ?>
            </h3>

            <p class="announcement-message"><?= $e($announcement['message'] ?? '') ?></p>

            <?php if (!empty($announcement['creator_username'])): ?>
              <div class="announcement-author">
                Posted by <?= $e($announcement['creator_username']) ?>
              </div>
            <?php endif; ?>

          </div>
        <?php endforeach; ?>

      <?php else: ?>

        <div class="date"><?= $e(date('F j, Y')) ?></div>

        <p>No new announcements right now. Important notices from your school will appear here.</p>

      <?php endif; ?>
    </div>

    <!-- Upcoming Academic Events displayed directly on the Welcome Page -->
    <div class="card">
      <h2>Upcoming Academic Events</h2>

      <?php if (!empty($welcomeAcademicEvents)): ?>

        <?php foreach ($welcomeAcademicEvents as $event): ?>
          <div class="academic-event-item">
            <div class="academic-event-meta">
              <span class="tag">
                <?= $e($event['event_type'] ?? 'Academic Event') ?>
              </span>
            </div>

            <h3 class="academic-event-title">
              <?= $e($event['event_title'] ?? 'Academic Event') ?>
            </h3>

            <?php if (!empty($event['school_year'])): ?>
              <p class="academic-event-school-year">
                School Year: <?= $e($event['school_year']) ?>
              </p>
            <?php endif; ?>

            <?php
            $eventStart = trim((string) ($event['start_date'] ?? ''));
            $eventEnd = trim((string) ($event['end_date'] ?? ''));
            $formattedStart = $eventStart !== '' ? strtotime($eventStart) : false;
            $formattedEnd = $eventEnd !== '' ? strtotime($eventEnd) : false;
            ?>

            <?php if ($formattedStart && $formattedEnd): ?>
              <p class="academic-event-dates">
                <?= $e(date('M j, Y', $formattedStart)) ?>
                <?php if ($eventStart !== $eventEnd): ?>
                  – <?= $e(date('M j, Y', $formattedEnd)) ?>
                <?php endif; ?>
              </p>
            <?php endif; ?>

            <?php if (!empty($event['description'])): ?>
              <p class="academic-event-description">
                <?= $e($event['description']) ?>
              </p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

      <?php else: ?>

        <p>No upcoming academic events right now. Active school events will appear here.</p>

      <?php endif; ?>
    </div>

    <div class="card">
      <h2>System Updates</h2>
      <ul class="updates">
        <li><strong>New welcome page</strong><span class="tag">New</span><br>A quick overview right after you log in.</li>
        <li><strong>Refreshed theme</strong><br>Cleaner cards and navigation across sections.</li>
      </ul>
    </div>
  </div>

  <!-- Our Mission & Our Vision (above Policies and Guidelines) -->
  <div class="grid">
    <div class="card mv">
      <h2>Our Mission</h2>
      <p>To provide a reliable, secure, and easy-to-use system that helps students, faculty, and staff manage academic records, schedules, grades, and payments with accuracy and transparency.</p>
    </div>

    <div class="card mv">
      <h2>Our Vision</h2>
      <p>To be a trusted digital hub where every member of the school community can access the information they need, anytime and anywhere, to support learning and academic success.</p>
    </div>
  </div>

  <div class="card" style="margin-top:22px;">
    <h2>Policies and Guidelines</h2>

    <?php foreach ($policies as $key => $policy): ?>
      <div class="policy">
        <div>
          <strong><?= $e($policy['title']) ?></strong>
          <span><?= $e($policy['summary']) ?></span>
        </div>

        <button type="button" class="read" data-policy="<?= $e($key) ?>">
          <?= $e($policy['button']) ?>
        </button>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Policy Reader Modal -->
<div class="policy-modal-backdrop" id="policyModalBackdrop" role="dialog" aria-modal="true" aria-labelledby="policyModalTitle">
  <div class="policy-modal">
    <div class="policy-modal-header">
      <div>
        <h3 id="policyModalTitle">Policy Title</h3>
        <span id="policyModalMeta">Institutional Policy</span>
      </div>

      <button type="button" class="policy-modal-close" id="policyModalClose" aria-label="Close">&times;</button>
    </div>

    <div class="policy-modal-body" id="policyModalBody"></div>

    <div class="policy-modal-footer">
      <button type="button" class="policy-modal-ack" id="policyModalAck">I Understand</button>
    </div>
  </div>
</div>

<script>
  (function () {
    var policiesData = <?= json_encode($policies, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    var backdrop = document.getElementById('policyModalBackdrop');
    var titleEl  = document.getElementById('policyModalTitle');
    var metaEl   = document.getElementById('policyModalMeta');
    var bodyEl   = document.getElementById('policyModalBody');
    var closeBtn = document.getElementById('policyModalClose');
    var ackBtn   = document.getElementById('policyModalAck');

    if (!backdrop) return;

    function openPolicy(key) {
      var data = policiesData[key];

      if (!data) return;

      titleEl.textContent = data.title;
      metaEl.textContent  = data.updated;

      bodyEl.innerHTML = '';

      data.sections.forEach(function (sec) {
        var wrap = document.createElement('div');
        wrap.className = 'policy-section';

        var h4 = document.createElement('h4');
        h4.textContent = sec.heading;

        var p = document.createElement('p');
        p.textContent = sec.body;

        wrap.appendChild(h4);
        wrap.appendChild(p);
        bodyEl.appendChild(wrap);
      });

      backdrop.classList.add('open');
      closeBtn.focus();
    }

    function closePolicy() {
      backdrop.classList.remove('open');
    }

    document.querySelectorAll('.welcome-page .read[data-policy]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openPolicy(btn.getAttribute('data-policy'));
      });
    });

    closeBtn.addEventListener('click', closePolicy);
    ackBtn.addEventListener('click', closePolicy);

    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) {
        closePolicy();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && backdrop.classList.contains('open')) {
        closePolicy();
      }
    });
  })();
</script>