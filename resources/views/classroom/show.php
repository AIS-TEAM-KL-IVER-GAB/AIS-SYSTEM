<?php
/**
 * @var array<string, mixed>|null $classroom
 * @var array<int, array<string, mixed>>|null $posts
 * @var array<int, array<string, mixed>>|null $activities
 * @var array<int, array<string, mixed>>|null $resources
 * @var array<int, array<string, mixed>>|null $messages
 * @var string|null $csrfToken
 */

$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

$classroom = isset($classroom) && is_array($classroom) ? $classroom : [];
$posts = isset($posts) && is_array($posts) ? $posts : [];
$activities = isset($activities) && is_array($activities) ? $activities : [];
$resources = isset($resources) && is_array($resources) ? $resources : [];
$messages = isset($messages) && is_array($messages) ? $messages : [];
$csrfToken = isset($csrfToken) ? (string) $csrfToken : '';

$scheduleId = (int) ($classroom['schedule_id'] ?? 0);
$userRole = (int) ($_SESSION['role_id'] ?? 0);

$isFaculty = $userRole === 4;
$isStudent = $userRole === 5;

$facultyName = trim(
    ($classroom['faculty_first_name'] ?? '') . ' ' .
    ($classroom['faculty_last_name'] ?? '')
);

$days = (string) ($classroom['days'] ?? '');

$formatTime = static function ($time): string {
    if (empty($time)) {
        return 'Not specified';
    }

    $timestamp = strtotime((string) $time);

    return $timestamp !== false
        ? date('h:i A', $timestamp)
        : (string) $time;
};

$formatDate = static function ($date): string {
    if (empty($date)) {
        return 'Not specified';
    }

    $timestamp = strtotime((string) $date);

    return $timestamp !== false
        ? date('M d, Y h:i A', $timestamp)
        : (string) $date;
};

$formatFileSize = static function ($bytes): string {
    $bytes = (int) $bytes;

    if ($bytes <= 0) {
        return 'Unknown size';
    }

    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' bytes';
};

$pageTitle = (string) ($classroom['subject_code'] ?? 'Virtual Classroom');
?>

<style>
.ais-vc-wrap {
    padding: 18px 20px 32px;
    color: #0f172a;
}

.ais-vc-banner {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 55%, #3c6fe0 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 6px 18px rgba(31, 60, 136, 0.16);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
}

.ais-vc-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    margin-bottom: 10px;
}

.ais-vc-back:hover {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

.ais-vc-eyebrow {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    margin-bottom: 6px;
}

.ais-vc-title {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-vc-sub {
    margin: 0 0 12px;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.92);
    font-weight: 600;
}

.ais-vc-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 8px 16px;
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.2);
    font-size: 13px;
    color: rgba(255, 255, 255, 0.95);
}

.ais-vc-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.ais-vc-layout {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(290px, 1fr);
    gap: 20px;
    align-items: start;
}

@media (max-width: 991.98px) {
    .ais-vc-layout {
        grid-template-columns: 1fr;
    }
}

.ais-vc-main,
.ais-vc-side {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
}

.ais-vc-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid var(--ais-primary, #1f3c88);
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

.ais-vc-card-head {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.ais-vc-card-head h5 {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
}

.ais-vc-count {
    font-size: 12px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
    background: rgba(31, 60, 136, 0.09);
    padding: 2px 9px;
    border-radius: 999px;
}

.ais-vc-card-body {
    padding: 18px;
}

.ais-vc-entry {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 3px solid var(--ais-primary, #1f3c88);
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 14px;
}

.ais-vc-entry:last-child {
    margin-bottom: 0;
}

.ais-vc-entry-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 10px;
}

.ais-vc-entry-title {
    margin: 0 0 3px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}

.ais-vc-muted {
    color: #64748b;
    font-size: 12.5px;
}

.ais-vc-divider {
    border: 0;
    border-top: 1px solid #e2e8f0;
    margin: 10px 0 12px;
}

.ais-vc-pdf-box {
    background: #f0f6ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    padding: 12px 14px;
    margin: 12px 0;
}

.ais-vc-pdf-name {
    font-size: 13px;
    font-weight: 700;
    color: #1e3a8a;
    margin-bottom: 8px;
    word-break: break-word;
}

.ais-vc-btn-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.ais-vc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 13px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid transparent;
    transition: opacity 0.15s ease, background 0.15s ease;
}

.ais-vc-btn:hover {
    opacity: 0.94;
}

.ais-vc-btn-primary {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 100%);
    color: #ffffff;
}

.ais-vc-btn-primary:hover {
    color: #ffffff;
}

.ais-vc-btn-outline {
    background: #ffffff;
    color: var(--ais-primary, #1f3c88);
    border-color: #cbd5e1;
}

.ais-vc-btn-outline:hover {
    background: #f8fafc;
    color: var(--ais-primary, #1f3c88);
}

.ais-vc-btn-success {
    background: #15803d;
    color: #ffffff;
}

.ais-vc-btn-success:hover {
    color: #ffffff;
}

.ais-vc-meta-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    font-size: 12.5px;
    color: #475569;
    margin: 10px 0 12px;
}

.ais-vc-sub-panel {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    margin-top: 12px;
}

.ais-vc-field {
    margin-bottom: 12px;
}

.ais-vc-field:last-child {
    margin-bottom: 0;
}

.ais-vc-label {
    display: block;
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 5px;
}

.ais-vc-control,
.ais-vc-textarea,
.ais-vc-select,
.ais-vc-file {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 13px;
    color: #0f172a;
    background: #ffffff;
}

.ais-vc-textarea {
    min-height: 84px;
    resize: vertical;
}

.ais-vc-file {
    padding: 7px 10px;
    background: #f8fafc;
}

.ais-vc-resource-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 10px;
}

.ais-vc-resource-row:last-child {
    margin-bottom: 0;
}

.ais-vc-info-row {
    padding-bottom: 9px;
    margin-bottom: 9px;
    border-bottom: 1px dashed #e2e8f0;
}

.ais-vc-info-row:last-child {
    padding-bottom: 0;
    margin-bottom: 0;
    border-bottom: 0;
}

.ais-vc-info-key {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}

.ais-vc-info-val {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
}

.ais-vc-empty {
    text-align: center;
    color: #64748b;
    padding: 24px 12px;
}

.ais-vc-empty p {
    margin: 6px 0 0;
    font-size: 13px;
}
</style>

<div class="ais-vc-wrap">

    <!-- CLASSROOM HEADER -->
    <header class="ais-vc-banner">
        <div style="flex: 1 1 540px; min-width: 0;">
            <a href="/AIS/classroom" class="ais-vc-back">
                <i class="fas fa-arrow-left"></i>
                Back to My Classes
            </a>

            <div>
                <span class="ais-vc-eyebrow">AIS-THEME CCS &bull; Classroom</span>
            </div>

            <h2 class="ais-vc-title">
                <?= $escape($classroom['subject_code'] ?? '') ?>
                <?= (!empty($classroom['subject_code']) && !empty($classroom['subject_name'])) ? ' - ' : '' ?>
                <?= $escape($classroom['subject_name'] ?? '') ?>
            </h2>

            <p class="ais-vc-sub">
                <?= $escape($classroom['section_code'] ?? '') ?>
                <?php if (!empty($classroom['year_level'])): ?>
                    | Year <?= $escape($classroom['year_level']) ?>
                <?php endif; ?>
            </p>

            <div class="ais-vc-meta-grid">
                <div>
                    <i class="fas fa-chalkboard-teacher me-1"></i>
                    <strong>Faculty:</strong> <?= $escape($facultyName ?: 'Not assigned') ?>
                </div>
                <div>
                    <i class="fas fa-calendar me-1"></i>
                    <strong>Schedule:</strong> <?= $escape($days ?: 'Not specified') ?>
                </div>
                <div>
                    <i class="fas fa-clock me-1"></i>
                    <?= $escape($formatTime($classroom['start_time'] ?? null)) ?>
                    -
                    <?= $escape($formatTime($classroom['end_time'] ?? null)) ?>
                </div>
                <div>
                    <i class="fas fa-door-open me-1"></i>
                    <strong>Room:</strong> <?= $escape($classroom['room'] ?? 'Not assigned') ?>
                </div>
            </div>
        </div>

        <div>
            <span class="ais-vc-pill">
                <i class="fas fa-laptop-code"></i>
                Virtual Classroom
            </span>
        </div>
    </header>

    <div class="ais-vc-layout">

        <!-- MAIN COLUMN -->
        <div class="ais-vc-main">

            <!-- CLASS POSTS -->
            <section class="ais-vc-card">
                <div class="ais-vc-card-head">
                    <h5><i class="fas fa-bullhorn me-2 text-primary"></i>Class Feed</h5>
                    <span class="ais-vc-count"><?= count($posts) ?></span>
                </div>

                <div class="ais-vc-card-body">
                    <?php if ($isFaculty): ?>
                        <form method="POST" action="/AIS/classroom/posts/create">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="schedule_id" value="<?= $scheduleId ?>">

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Post Title</label>
                                <input type="text" name="title" class="ais-vc-control" maxlength="255" required placeholder="Enter post title">
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Post Type</label>
                                <select name="post_type" class="ais-vc-select" required>
                                    <option value="announcement">Announcement</option>
                                    <option value="discussion">Discussion</option>
                                </select>
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Content</label>
                                <textarea name="content" class="ais-vc-textarea" required placeholder="Write your announcement or discussion..."></textarea>
                            </div>

                            <button type="submit" class="ais-vc-btn ais-vc-btn-primary">
                                <i class="fas fa-paper-plane"></i>
                                Publish Post
                            </button>
                        </form>
                        <hr class="ais-vc-divider">
                    <?php endif; ?>

                    <?php if (empty($posts)): ?>
                        <div class="ais-vc-empty">
                            <i class="fas fa-comments fa-2x"></i>
                            <p>No class posts yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <article class="ais-vc-entry">
                                <div class="ais-vc-entry-top">
                                    <div>
                                        <h6 class="ais-vc-entry-title"><?= $escape($post['title'] ?? 'Untitled Post') ?></h6>
                                        <div class="ais-vc-muted">
                                            <?= $escape($post['username'] ?? 'User') ?>
                                            &bull;
                                            <?= $escape($formatDate($post['created_at'] ?? null)) ?>
                                        </div>
                                    </div>
                                    <div>
                                        <?php if (($post['post_type'] ?? '') === 'announcement'): ?>
                                            <span class="badge bg-primary">Announcement</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Discussion</span>
                                        <?php endif; ?>
                                        <?php if (!empty($post['is_pinned'])): ?>
                                            <span class="badge bg-warning text-dark">Pinned</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <hr class="ais-vc-divider">

                                <div style="white-space: pre-wrap; font-size: 13.5px;"><?= $escape($post['content'] ?? '') ?></div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ACTIVITIES -->
            <section class="ais-vc-card">
                <div class="ais-vc-card-head">
                    <h5><i class="fas fa-tasks me-2 text-primary"></i>Activities and Assignments</h5>
                    <span class="ais-vc-count"><?= count($activities) ?></span>
                </div>

                <div class="ais-vc-card-body">
                    <?php if ($isFaculty): ?>
                        <form method="POST" action="/AIS/classroom/activities/create">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="schedule_id" value="<?= $scheduleId ?>">

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Activity Title</label>
                                <input type="text" name="title" class="ais-vc-control" maxlength="255" required placeholder="Enter activity title">
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Description</label>
                                <textarea name="description" class="ais-vc-textarea" required placeholder="Enter activity instructions"></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="ais-vc-label">Activity Type</label>
                                    <select name="activity_type" class="ais-vc-select" required>
                                        <option value="assignment">Assignment</option>
                                        <option value="quiz">Quiz</option>
                                        <option value="project">Project</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="ais-vc-label">Total Points</label>
                                    <input type="number" name="total_points" class="ais-vc-control" min="0" step="0.01" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="ais-vc-label">Due Date</label>
                                    <input type="datetime-local" name="due_at" class="ais-vc-control">
                                </div>
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Available From</label>
                                <input type="datetime-local" name="available_from" class="ais-vc-control">
                            </div>

                            <div class="ais-vc-field">
                                <label for="activityStatus" class="ais-vc-label">Activity Status</label>
                                <select name="activity_status" id="activityStatus" class="ais-vc-select" required>
                                    <option value="draft" selected>Draft - Faculty only</option>
                                    <option value="published">Published - Visible to Students</option>
                                </select>
                                <div class="ais-vc-muted mt-1">
                                    Choose Published when the activity is ready for enrolled students to view and submit.
                                </div>
                            </div>

                            <div class="ais-vc-field">
                                <label class="d-inline-flex align-items-center gap-2" style="font-size: 13px; cursor: pointer;">
                                    <input type="checkbox" name="allow_late_submission" value="1">
                                    <span>Allow late submissions</span>
                                </label>
                            </div>

                            <button type="submit" class="ais-vc-btn ais-vc-btn-primary">
                                <i class="fas fa-plus"></i>
                                Create Activity
                            </button>
                        </form>
                        <hr class="ais-vc-divider">
                    <?php endif; ?>

                    <?php if (empty($activities)): ?>
                        <div class="ais-vc-empty">
                            <i class="fas fa-clipboard-list fa-2x"></i>
                            <p>No activities available.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activities as $activity): ?>
                            <?php
                            $activityStatus = strtolower((string) ($activity['activity_status'] ?? 'published'));
                            $activityId = (int) ($activity['activity_id'] ?? 0);
                            ?>
                            <article class="ais-vc-entry">
                                <div class="ais-vc-entry-top">
                                    <div>
                                        <h6 class="ais-vc-entry-title"><?= $escape($activity['title'] ?? 'Untitled Activity') ?></h6>
                                        <div class="ais-vc-muted">
                                            <?= $escape(ucfirst((string) ($activity['activity_type'] ?? 'Activity'))) ?>
                                        </div>
                                    </div>

                                    <span class="badge <?= $activityStatus === 'published' ? 'bg-success' : ($activityStatus === 'closed' ? 'bg-danger' : 'bg-secondary') ?>">
                                        <?= $escape(ucfirst($activityStatus)) ?>
                                    </span>
                                </div>

                                <hr class="ais-vc-divider">

                                <p style="white-space: pre-wrap; font-size: 13.5px; margin-bottom: 10px;">
                                    <?= $escape($activity['description'] ?? '') ?>
                                </p>

                                <?php if ($isStudent && !empty($activity['attachment_stored_name'])): ?>
                                    <div class="ais-vc-pdf-box">
                                        <div class="ais-vc-pdf-name">
                                            <i class="fas fa-file-pdf text-danger me-1"></i>
                                            Activity PDF: <?= $escape($activity['attachment_original_name'] ?? 'Activity instructions.pdf') ?>
                                        </div>

                                        <div class="ais-vc-btn-group">
                                            <a href="/AIS/classroom/activities/attachment?id=<?= $activityId ?>&view=1"
                                               target="_blank"
                                               rel="noopener"
                                               class="ais-vc-btn ais-vc-btn-outline">
                                                <i class="fas fa-eye"></i>
                                                View PDF
                                            </a>

                                            <a href="/AIS/classroom/activities/attachment?id=<?= $activityId ?>&view=0"
                                               class="ais-vc-btn ais-vc-btn-outline">
                                                <i class="fas fa-download"></i>
                                                Download PDF
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="ais-vc-meta-chips">
                                    <span>
                                        <i class="fas fa-star text-primary me-1"></i>
                                        <strong>Total Points:</strong> <?= $escape($activity['total_points'] ?? '0') ?>
                                    </span>
                                    <span>
                                        <i class="fas fa-calendar-alt text-primary me-1"></i>
                                        <strong>Due:</strong> <?= $escape($formatDate($activity['due_at'] ?? null)) ?>
                                    </span>
                                </div>

                                <?php if ($isStudent): ?>
                                    <?php
                                    $submissionStatus = strtolower((string) ($activity['submission_status'] ?? 'not submitted'));
                                    $subBadgeClass = match ($submissionStatus) {
                                        'graded' => 'bg-success',
                                        'submitted' => 'bg-primary',
                                        'late' => 'bg-warning text-dark',
                                        'returned' => 'bg-info text-dark',
                                        default => 'bg-secondary',
                                    };
                                    ?>
                                    <div class="ais-vc-sub-panel">
                                        <div class="mb-2" style="font-size: 13px;">
                                            <strong>Submission Status:</strong>
                                            <span class="badge <?= $escape($subBadgeClass) ?> ms-1">
                                                <?= $escape(ucwords(str_replace('_', ' ', $submissionStatus))) ?>
                                            </span>
                                        </div>

                                        <?php if (!empty($activity['score']) || (isset($activity['score']) && $activity['score'] === '0.00')): ?>
                                            <div class="mb-2" style="font-size: 13px;">
                                                <strong>Score:</strong>
                                                <?= $escape($activity['score']) ?> / <?= $escape($activity['total_points'] ?? '') ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($activity['feedback'])): ?>
                                            <div class="mb-2" style="font-size: 13px;">
                                                <strong>Faculty Feedback:</strong>
                                                <p class="mb-0 mt-1"><?= $escape($activity['feedback']) ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($activityStatus === 'published' && $submissionStatus !== 'graded'): ?>
                                            <form method="POST"
                                                  action="/AIS/classroom/submissions/submit"
                                                  enctype="multipart/form-data"
                                                  class="mt-3">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                <input type="hidden" name="activity_id" value="<?= $activityId ?>">

                                                <div class="ais-vc-field">
                                                    <label class="ais-vc-label">Your Answer</label>
                                                    <textarea name="submission_text" class="ais-vc-textarea" placeholder="Write your answer here..."></textarea>
                                                </div>

                                                <div class="ais-vc-field">
                                                    <label class="ais-vc-label">Attach File</label>
                                                    <input type="file" name="submission_file" class="ais-vc-file">
                                                </div>

                                                <button type="submit" class="ais-vc-btn ais-vc-btn-success">
                                                    <i class="fas fa-upload"></i>
                                                    Submit Activity
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>

                                <?php elseif ($isFaculty): ?>
                                    <div class="ais-vc-sub-panel">
                                        <form method="POST"
                                              action="/AIS/classroom/activities/attachment/upload"
                                              enctype="multipart/form-data">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="activity_id" value="<?= $activityId ?>">

                                            <label class="ais-vc-label">
                                                <i class="fas fa-file-pdf text-danger me-1"></i>
                                                Activity Instructions (PDF)
                                            </label>

                                            <?php if (!empty($activity['attachment_stored_name'])): ?>
                                                <div class="small text-success fw-semibold mb-2">
                                                    Current PDF: <?= $escape($activity['attachment_original_name'] ?? 'Attached PDF') ?>
                                                </div>
                                                <div class="ais-vc-btn-group mb-2">
                                                    <a href="/AIS/classroom/activities/attachment?id=<?= $activityId ?>&view=1"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="ais-vc-btn ais-vc-btn-outline">
                                                        <i class="fas fa-eye"></i>
                                                        View PDF
                                                    </a>
                                                    <a href="/AIS/classroom/activities/attachment?id=<?= $activityId ?>&view=0"
                                                       class="ais-vc-btn ais-vc-btn-outline">
                                                        <i class="fas fa-download"></i>
                                                        Download PDF
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <input type="file"
                                                   name="activity_pdf"
                                                   class="ais-vc-file mb-2"
                                                   accept=".pdf,application/pdf"
                                                   <?= empty($activity['attachment_stored_name']) ? 'required' : '' ?>>

                                            <div class="ais-vc-muted mb-2">
                                                PDF files only. Maximum file size: 5 MB. Uploading a new file replaces the current PDF.
                                            </div>

                                            <button type="submit" class="ais-vc-btn ais-vc-btn-primary">
                                                <i class="fas fa-upload"></i>
                                                <?= !empty($activity['attachment_stored_name']) ? 'Replace Activity PDF' : 'Upload Activity PDF' ?>
                                            </button>
                                        </form>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                        <span class="ais-vc-muted">
                                            Submissions: <strong><?= (int) ($activity['submission_count'] ?? 0) ?></strong>
                                        </span>
                                        <a href="/AIS/classroom/activities/submissions?id=<?= $activityId ?>"
                                           class="ais-vc-btn ais-vc-btn-outline">
                                            <i class="fas fa-eye"></i>
                                            View Submissions
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- RESOURCES -->
            <section class="ais-vc-card">
                <div class="ais-vc-card-head">
                    <h5><i class="fas fa-folder-open me-2 text-primary"></i>Learning Resources</h5>
                    <span class="ais-vc-count"><?= count($resources) ?></span>
                </div>

                <div class="ais-vc-card-body">
                    <?php if ($isFaculty): ?>
                        <form method="POST"
                              action="/AIS/classroom/resources/upload"
                              enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="schedule_id" value="<?= $scheduleId ?>">

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Resource Title</label>
                                <input type="text" name="title" class="ais-vc-control" maxlength="255" required>
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Description</label>
                                <textarea name="description" class="ais-vc-textarea" rows="2"></textarea>
                            </div>

                            <div class="ais-vc-field">
                                <label class="ais-vc-label">Select File</label>
                                <input type="file" name="resource_file" class="ais-vc-file" required>
                            </div>

                            <button type="submit" class="ais-vc-btn ais-vc-btn-primary">
                                <i class="fas fa-upload"></i>
                                Upload Resource
                            </button>
                        </form>
                        <hr class="ais-vc-divider">
                    <?php endif; ?>

                    <?php if (empty($resources)): ?>
                        <div class="ais-vc-empty">
                            <i class="fas fa-folder-open fa-2x"></i>
                            <p>No learning resources uploaded yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($resources as $resource): ?>
                            <div class="ais-vc-resource-row">
                                <div style="min-width: 0; flex: 1 1 260px;">
                                    <div class="fw-bold" style="font-size: 14px;">
                                        <i class="fas fa-file text-primary me-1"></i>
                                        <?= $escape($resource['title'] ?? 'Untitled Resource') ?>
                                    </div>
                                    <div class="ais-vc-muted mt-1">
                                        <?= $escape($resource['original_filename'] ?? '') ?>
                                        &bull;
                                        <?= $escape($formatFileSize($resource['file_size'] ?? 0)) ?>
                                    </div>
                                    <?php if (!empty($resource['description'])): ?>
                                        <p class="mb-0 mt-1" style="font-size: 13px; color: #334155;">
                                            <?= $escape($resource['description']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="ais-vc-muted mt-1">
                                        Uploaded by: <?= $escape($resource['uploader_username'] ?? 'User') ?>
                                    </div>
                                </div>

                                <div>
                                    <a href="/AIS/classroom/resources/download?id=<?= (int) ($resource['resource_id'] ?? 0) ?>"
                                       class="ais-vc-btn ais-vc-btn-outline">
                                        <i class="fas fa-download"></i>
                                        Download
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

        </div>

        <!-- SIDEBAR -->
        <aside class="ais-vc-side">

            <!-- CLASS INFORMATION -->
            <section class="ais-vc-card">
                <div class="ais-vc-card-head">
                    <h5><i class="fas fa-info-circle me-2 text-primary"></i>Class Information</h5>
                </div>

                <div class="ais-vc-card-body">
                    <div class="ais-vc-info-row">
                        <span class="ais-vc-info-key">Subject</span>
                        <span class="ais-vc-info-val"><?= $escape($classroom['subject_name'] ?? '') ?></span>
                    </div>
                    <div class="ais-vc-info-row">
                        <span class="ais-vc-info-key">Subject Code</span>
                        <span class="ais-vc-info-val"><?= $escape($classroom['subject_code'] ?? '') ?></span>
                    </div>
                    <div class="ais-vc-info-row">
                        <span class="ais-vc-info-key">Section</span>
                        <span class="ais-vc-info-val"><?= $escape($classroom['section_code'] ?? '') ?></span>
                    </div>
                    <div class="ais-vc-info-row">
                        <span class="ais-vc-info-key">Faculty</span>
                        <span class="ais-vc-info-val"><?= $escape($facultyName ?: 'Not assigned') ?></span>
                    </div>
                    <div class="ais-vc-info-row">
                        <span class="ais-vc-info-key">Room</span>
                        <span class="ais-vc-info-val"><?= $escape($classroom['room'] ?? 'Not assigned') ?></span>
                    </div>
                </div>
            </section>

            <!-- CLASS MESSAGES -->
            <section class="ais-vc-card">
                <div class="ais-vc-card-head">
                    <h5><i class="fas fa-envelope me-2 text-primary"></i>Class Messages</h5>
                    <span class="ais-vc-count"><?= count($messages) ?></span>
                </div>

                <div class="ais-vc-card-body">
                    <?php if (empty($messages)): ?>
                        <div class="ais-vc-empty">
                            <i class="fas fa-comments fa-2x"></i>
                            <p>No messages yet.</p>
                        </div>
                    <?php else: ?>
                        <div style="max-height: 340px; overflow-y: auto; margin-bottom: 14px;">
                            <?php foreach ($messages as $message): ?>
                                <div class="border rounded p-2 mb-2" style="background: #f8fafc;">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong style="font-size: 12.5px;"><?= $escape($message['sender_username'] ?? 'User') ?></strong>
                                        <span class="ais-vc-muted"><?= $escape($formatDate($message['sent_at'] ?? null)) ?></span>
                                    </div>
                                    <div class="ais-vc-muted">
                                        <?= !empty($message['recipient_username'])
                                            ? 'To: ' . $escape($message['recipient_username'])
                                            : 'Class message' ?>
                                    </div>
                                    <p class="mb-0 mt-1" style="white-space: pre-wrap; font-size: 13px;"><?= $escape($message['message_content'] ?? '') ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/AIS/classroom/messages/send">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="schedule_id" value="<?= $scheduleId ?>">

                        <div class="ais-vc-field">
                            <label class="ais-vc-label">Send Message</label>
                            <textarea name="message_content" class="ais-vc-textarea" required maxlength="5000" placeholder="Write a message..."></textarea>
                        </div>

                        <button type="submit" class="ais-vc-btn ais-vc-btn-primary w-100 justify-content-center">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </section>

        </aside>
    </div>
</div>