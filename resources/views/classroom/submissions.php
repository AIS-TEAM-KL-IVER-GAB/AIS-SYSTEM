<?php
/**
 * @var array<string, mixed>|null $activity
 * @var array<int, array<string, mixed>>|null $submissions
 * @var string|null $csrfToken
 */

$activity = isset($activity) && is_array($activity) ? $activity : [];
$submissions = isset($submissions) && is_array($submissions) ? $submissions : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$studentName = static function (array $submission) use ($escape): string {
    $parts = array_filter([
        trim((string) ($submission['first_name'] ?? '')),
        trim((string) ($submission['middle_name'] ?? '')),
        trim((string) ($submission['last_name'] ?? '')),
    ]);

    return $escape(implode(' ', $parts) ?: 'Unknown Student');
};

$formatDate = static function ($date): string {
    if (empty($date)) {
        return 'Not available';
    }

    try {
        return (new \DateTime((string) $date))->format('M d, Y h:i A');
    } catch (\Throwable $e) {
        return 'Not available';
    }
};

$activityTitle = (string) ($activity['title'] ?? 'Activity');
$totalPoints = (float) ($activity['total_points'] ?? 0);
$scheduleId = (int) ($activity['schedule_id'] ?? 0);

$totalSubmissions = count($submissions);
$gradedCount = 0;
$pendingReviewCount = 0;
$returnedCount = 0;
$scoreSum = 0.0;

foreach ($submissions as $subRow) {
    $st = strtolower(trim((string) ($subRow['submission_status'] ?? 'submitted')));
    if ($st === 'graded') {
        $gradedCount++;
        if (isset($subRow['score']) && $subRow['score'] !== null) {
            $scoreSum += (float) $subRow['score'];
        }
    } elseif (in_array($st, ['submitted', 'late'], true)) {
        $pendingReviewCount++;
    } elseif ($st === 'returned') {
        $returnedCount++;
    }
}

$averageScore = $gradedCount > 0
    ? round($scoreSum / $gradedCount, 2)
    : null;
?>

<style>
.ais-ccs-sub-wrap {
    padding: 16px 8px;
    color: #0f172a;
    font-family: inherit;
}

.ais-ccs-sub-banner {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 55%, #3c6fe0 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 6px 18px rgba(31, 60, 136, 0.16);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.ais-ccs-sub-eyebrow {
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

.ais-ccs-sub-banner h2 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-ccs-sub-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
}

.ais-ccs-btn-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.35);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease;
}

.ais-ccs-btn-back:hover {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

.ais-ccs-info-strip {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid var(--ais-primary, #1f3c88);
    border-radius: 12px;
    padding: 18px 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}

.ais-ccs-info-title {
    margin: 0 0 8px;
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
}

.ais-ccs-info-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    font-size: 13px;
    color: #64748b;
}

.ais-ccs-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: 16px;
    margin-bottom: 20px;
}

.ais-ccs-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}

.ais-ccs-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 6px;
}

.ais-ccs-stat-value {
    font-size: 22px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.ais-ccs-alert {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 18px;
    font-size: 13.5px;
    font-weight: 600;
}

.ais-ccs-alert-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-left: 4px solid #16a34a;
    color: #166534;
}

.ais-ccs-alert-danger {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-left: 4px solid #dc2626;
    color: #991b1b;
}

.ais-ccs-sub-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid var(--ais-primary, #1f3c88);
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

.ais-ccs-sub-card-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.ais-ccs-sub-card-header h5 {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
}

.ais-ccs-count-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}

/* Filter Toolbar */
.ais-ccs-sub-toolbar {
    padding: 12px 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #fcfcfd;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.ais-ccs-sub-tabs {
    display: inline-flex;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 8px;
    gap: 2px;
    flex-wrap: wrap;
}

.ais-ccs-sub-tab {
    border: none;
    background: transparent;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
    font-family: inherit;
}

.ais-ccs-sub-tab.is-active {
    background: #ffffff;
    color: var(--ais-primary, #1f3c88);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
}

.ais-ccs-sub-search-wrap {
    position: relative;
    min-width: 240px;
    flex: 0 1 320px;
}

.ais-ccs-sub-search-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 12.5px;
    pointer-events: none;
}

.ais-ccs-sub-search-input {
    width: 100%;
    padding: 7.5px 11px 7.5px 31px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    font-family: inherit;
}

.ais-ccs-sub-search-input:focus {
    outline: none;
    border-color: var(--ais-primary, #1f3c88);
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.ais-ccs-sub-body-pad {
    padding: 20px;
}

/* Submission Block List */
.ais-ccs-sub-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.ais-ccs-sub-entry {
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ais-ccs-sub-entry:hover {
    border-color: #94a3b8;
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
}

.ais-ccs-sub-entry-head {
    padding: 14px 18px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    display: grid;
    grid-template-columns: minmax(190px, 1.4fr) minmax(125px, 0.9fr) minmax(155px, 1fr) auto auto auto;
    align-items: center;
    gap: 14px;
}

@media (max-width: 992px) {
    .ais-ccs-sub-entry-head {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 576px) {
    .ais-ccs-sub-entry-head {
        grid-template-columns: 1fr;
    }
}

.ais-ccs-sub-meta-label {
    display: block;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 2px;
}

.ais-ccs-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3.5px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.ais-ccs-status-submitted {
    background: #dbeafe;
    color: #1d4ed8;
}

.ais-ccs-status-late {
    background: #fef3c7;
    color: #b45309;
}

.ais-ccs-status-graded {
    background: #dcfce7;
    color: #15803d;
}

.ais-ccs-status-returned {
    background: #f1f5f9;
    color: #475569;
}

.ais-ccs-file-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: flex-end;
}

.ais-ccs-btn-file {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 11px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    transition: all 0.15s ease;
}

.ais-ccs-btn-file:hover {
    background: #f1f5f9;
    color: #0f172a;
}

.ais-ccs-btn-file-primary {
    border-color: #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
}

.ais-ccs-btn-file-primary:hover {
    background: #dbeafe;
    color: #1e40af;
}

.ais-ccs-sub-entry-body {
    padding: 18px 20px;
    background: #f8fafc;
}

.ais-ccs-section-heading {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #475569;
    margin-bottom: 8px;
}

.ais-ccs-answer-box {
    padding: 14px 16px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    white-space: pre-wrap;
    font-size: 14px;
    line-height: 1.6;
    color: #0f172a;
    margin-bottom: 18px;
}

.ais-ccs-answer-empty {
    padding: 12px 16px;
    background: #ffffff;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
    font-size: 13px;
    color: #64748b;
    font-style: italic;
    margin-bottom: 18px;
}

/* Self-Contained Grading Panel (No Bootstrap dependency) */
.ais-ccs-grading-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px;
}

.ais-ccs-grading-grid {
    display: grid;
    grid-template-columns: 205px 165px minmax(220px, 1fr) 145px;
    gap: 14px;
    align-items: start;
}

@media (max-width: 1024px) {
    .ais-ccs-grading-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .ais-ccs-grading-grid {
        grid-template-columns: 1fr;
    }
}

.ais-ccs-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.ais-ccs-field-label {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
}

.ais-ccs-control {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13.5px;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    font-family: inherit;
    line-height: 1.4;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ais-ccs-control:focus {
    outline: none;
    border-color: var(--ais-primary, #1f3c88);
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.ais-ccs-control:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
}

.ais-ccs-textarea {
    min-height: 40px;
    resize: vertical;
}

.ais-ccs-quick-scores {
    display: flex;
    gap: 5px;
    margin-top: 2px;
}

.ais-ccs-quick-btn {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 5px;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.12s ease;
}

.ais-ccs-quick-btn:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #1d4ed8;
}

.ais-ccs-submit-col {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding-top: 22px;
}

@media (max-width: 1024px) {
    .ais-ccs-submit-col {
        padding-top: 0;
    }
}

.ais-ccs-btn-save {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    height: 40px;
    padding: 0 16px;
    border-radius: 8px;
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 100%);
    border: 0;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    box-shadow: 0 2px 6px rgba(31, 60, 136, 0.22);
    transition: opacity 0.15s ease, transform 0.1s ease;
}

.ais-ccs-btn-save:hover {
    opacity: 0.94;
}

.ais-ccs-btn-save:active {
    transform: translateY(1px);
}

.ais-ccs-feedback-readonly {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
}

.ais-ccs-empty-box {
    text-align: center;
    padding: 48px 20px;
    color: #64748b;
}
</style>

<div class="ais-ccs-sub-wrap">

    <header class="ais-ccs-sub-banner">
        <div>
            <span class="ais-ccs-sub-eyebrow">AIS-THEME CCS &bull; Classroom</span>
            <h2>Activity Submissions</h2>
            <p>Review and grade student submissions.</p>
        </div>

        <a
            href="/AIS/classroom/show?id=<?= $scheduleId ?>"
            class="ais-ccs-btn-back"
        >
            <i class="fas fa-arrow-left"></i>
            Back to Classroom
        </a>
    </header>

    <div class="ais-ccs-info-strip">
        <h4 class="ais-ccs-info-title"><?= $escape($activityTitle) ?></h4>

        <div class="ais-ccs-info-meta">
            <div>
                <i class="fas fa-star" style="color:var(--ais-primary,#1f3c88);margin-right:4px;"></i>
                Total Points:
                <strong style="color:#0f172a;"><?= number_format($totalPoints, 2) ?></strong>
            </div>

            <?php if (!empty($activity['due_at'])): ?>
                <div>
                    <i class="fas fa-calendar-alt" style="color:var(--ais-primary,#1f3c88);margin-right:4px;"></i>
                    Due Date:
                    <strong style="color:#0f172a;"><?= $escape($formatDate($activity['due_at'])) ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($averageScore !== null): ?>
                <div>
                    <i class="fas fa-chart-line" style="color:#16a34a;margin-right:4px;"></i>
                    Average Graded Score:
                    <strong style="color:#0f172a;">
                        <?= number_format($averageScore, 2) ?> / <?= number_format($totalPoints, 2) ?>
                    </strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="ais-ccs-stats-grid">
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Total Submissions</div>
            <div class="ais-ccs-stat-value"><?= $totalSubmissions ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">For Review</div>
            <div class="ais-ccs-stat-value" style="color:#d97706;"><?= $pendingReviewCount ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Graded</div>
            <div class="ais-ccs-stat-value" style="color:#16a34a;"><?= $gradedCount ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Returned</div>
            <div class="ais-ccs-stat-value" style="color:#475569;"><?= $returnedCount ?></div>
        </div>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'submission_reviewed'): ?>
        <div class="ais-ccs-alert ais-ccs-alert-success">
            Submission review saved successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="ais-ccs-alert ais-ccs-alert-danger">
            Unable to complete the requested action. Please review the submission and try again.
        </div>
    <?php endif; ?>

    <section class="ais-ccs-sub-card">
        <div class="ais-ccs-sub-card-header">
            <h5>
                <i class="fas fa-clipboard-check" style="color:var(--ais-primary,#1f3c88);margin-right:6px;"></i>
                Student Submissions
            </h5>
            <span class="ais-ccs-count-badge" id="aisSubCountBadge">
                <?= $totalSubmissions ?>
            </span>
        </div>

        <?php if (!empty($submissions)): ?>
            <div class="ais-ccs-sub-toolbar">
                <div class="ais-ccs-sub-tabs" role="tablist" aria-label="Filter submissions by status">
                    <button type="button" class="ais-ccs-sub-tab is-active" data-filter="all">
                        All (<?= $totalSubmissions ?>)
                    </button>
                    <button type="button" class="ais-ccs-sub-tab" data-filter="review">
                        For Review (<?= $pendingReviewCount ?>)
                    </button>
                    <button type="button" class="ais-ccs-sub-tab" data-filter="graded">
                        Graded (<?= $gradedCount ?>)
                    </button>
                    <button type="button" class="ais-ccs-sub-tab" data-filter="returned">
                        Returned (<?= $returnedCount ?>)
                    </button>
                </div>

                <div class="ais-ccs-sub-search-wrap">
                    <i class="fas fa-search ais-ccs-sub-search-icon"></i>
                    <input
                        type="text"
                        id="aisSubSearchInput"
                        class="ais-ccs-sub-search-input"
                        placeholder="Search student name, number, or email..."
                        autocomplete="off"
                    >
                </div>
            </div>
        <?php endif; ?>

        <div class="ais-ccs-sub-body-pad">

            <?php if (empty($submissions)): ?>

                <div class="ais-ccs-empty-box">
                    <i class="fas fa-inbox" style="font-size:28px;margin-bottom:8px;display:block;"></i>
                    <strong style="display:block;font-size:16px;color:#0f172a;margin-bottom:4px;">No submissions yet</strong>
                    <span>Student submissions will appear here.</span>
                </div>

            <?php else: ?>

                <div class="ais-ccs-sub-list" id="aisSubList">
                    <?php foreach ($submissions as $submission): ?>
                        <?php
                        $status = strtolower(
                            trim((string) ($submission['submission_status'] ?? 'submitted'))
                        );

                        $filterGroup = match ($status) {
                            'graded' => 'graded',
                            'returned' => 'returned',
                            default => 'review',
                        };

                        $statusClasses = [
                            'submitted' => 'ais-ccs-status-submitted',
                            'late' => 'ais-ccs-status-late',
                            'graded' => 'ais-ccs-status-graded',
                            'returned' => 'ais-ccs-status-returned',
                        ];

                        $statusClass = $statusClasses[$status] ?? 'ais-ccs-status-returned';

                        $submissionId = (int) ($submission['submission_id'] ?? 0);
                        $submissionMime = trim((string) ($submission['mime_type'] ?? ''));
                        $hasSubmissionFile = !empty($submission['stored_filename'])
                            && $submissionId > 0;
                        $isPdf = $submissionMime === 'application/pdf';
                        $submissionText = trim((string) ($submission['submission_text'] ?? ''));

                        $rawNameParts = array_filter([
                            trim((string) ($submission['first_name'] ?? '')),
                            trim((string) ($submission['middle_name'] ?? '')),
                            trim((string) ($submission['last_name'] ?? '')),
                        ]);
                        $searchBlob = strtolower(
                            implode(' ', $rawNameParts) . ' ' .
                            (string) ($submission['student_number'] ?? '') . ' ' .
                            (string) ($submission['student_email'] ?? '')
                        );
                        ?>

                        <article
                            class="ais-ccs-sub-entry"
                            data-group="<?= $escape($filterGroup) ?>"
                            data-search="<?= $escape($searchBlob) ?>"
                        >
                            <div class="ais-ccs-sub-entry-head">
                                <div>
                                    <strong style="display:block;font-size:14.5px;color:#0f172a;">
                                        <?= $studentName($submission) ?>
                                    </strong>
                                    <?php if (!empty($submission['student_email'])): ?>
                                        <span style="font-size:12px;color:#64748b;">
                                            <?= $escape($submission['student_email']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <span class="ais-ccs-sub-meta-label">Student Number</span>
                                    <span style="font-weight:600;font-size:13px;color:#0f172a;">
                                        <?= $escape($submission['student_number'] ?? '—') ?>
                                    </span>
                                </div>

                                <div>
                                    <span class="ais-ccs-sub-meta-label">Submitted At</span>
                                    <span style="font-size:13px;color:#0f172a;">
                                        <?= $escape($formatDate($submission['submitted_at'] ?? null)) ?>
                                    </span>
                                </div>

                                <div>
                                    <span class="ais-ccs-sub-meta-label">Status</span>
                                    <span class="ais-ccs-status-pill <?= $escape($statusClass) ?>">
                                        <?= $escape(ucfirst($status)) ?>
                                    </span>
                                </div>

                                <div>
                                    <span class="ais-ccs-sub-meta-label">Score</span>
                                    <?php if ($submission['score'] !== null): ?>
                                        <span style="font-size:13px;">
                                            <strong style="color:#0f172a;"><?= number_format((float) $submission['score'], 2) ?></strong>
                                            / <?= number_format($totalPoints, 2) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:12.5px;color:#64748b;">Not graded</span>
                                    <?php endif; ?>
                                </div>

                                <div class="ais-ccs-file-actions">
                                    <?php if ($hasSubmissionFile): ?>
                                        <?php if ($isPdf): ?>
                                            <a
                                                href="/AIS/classroom/submissions/file?id=<?= $submissionId ?>&view=1"
                                                target="_blank"
                                                rel="noopener"
                                                class="ais-ccs-btn-file ais-ccs-btn-file-primary"
                                                title="<?= $escape($submission['original_filename'] ?? 'Preview PDF') ?>"
                                            >
                                                <i class="fas fa-eye"></i>
                                                Preview PDF
                                            </a>
                                        <?php endif; ?>

                                        <a
                                            href="/AIS/classroom/submissions/file?id=<?= $submissionId ?>&view=0"
                                            class="ais-ccs-btn-file"
                                            title="<?= $escape($submission['original_filename'] ?? 'Download File') ?>"
                                        >
                                            <i class="fas fa-download"></i>
                                            Download
                                        </a>
                                    <?php else: ?>
                                        <span style="font-size:11.5px;font-weight:600;color:#64748b;background:#f1f5f9;padding:4px 9px;border-radius:6px;">
                                            Text Only
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="ais-ccs-sub-entry-body">
                                <?php if ($hasSubmissionFile): ?>
                                    <div style="font-size:12.5px;color:#64748b;margin-bottom:10px;">
                                        <i class="fas fa-paperclip" style="color:var(--ais-primary,#1f3c88);margin-right:4px;"></i>
                                        Attachment:
                                        <strong style="color:#0f172a;">
                                            <?= $escape($submission['original_filename'] ?? 'Submission file') ?>
                                        </strong>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <span class="ais-ccs-section-heading">Student's Answer</span>

                                    <?php if ($submissionText !== ''): ?>
                                        <div class="ais-ccs-answer-box"><?= $escape($submission['submission_text']) ?></div>
                                    <?php else: ?>
                                        <div class="ais-ccs-answer-empty">
                                            No written text provided (file attachment only).
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if (in_array($status, ['submitted', 'late'], true)): ?>

                                    <div class="ais-ccs-grading-panel">
                                        <form
                                            method="POST"
                                            action="/AIS/classroom/submissions/review"
                                            class="ais-ccs-grading-grid ais-ccs-review-form"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape($csrfToken) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="submission_id"
                                                value="<?= $submissionId ?>"
                                            >

                                            <div class="ais-ccs-field">
                                                <label
                                                    class="ais-ccs-field-label"
                                                    for="review_action_<?= $submissionId ?>"
                                                >
                                                    Review Action
                                                </label>

                                                <select
                                                    name="submission_status"
                                                    id="review_action_<?= $submissionId ?>"
                                                    class="ais-ccs-control ais-ccs-action-select"
                                                    required
                                                >
                                                    <option value="graded">
                                                        Grade Submission
                                                    </option>

                                                    <option value="returned">
                                                        Return for Revision
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="ais-ccs-field">
                                                <label
                                                    class="ais-ccs-field-label"
                                                    for="review_score_<?= $submissionId ?>"
                                                >
                                                    <span>Score (Max <?= number_format($totalPoints, 0) ?>)</span>
                                                </label>

                                                <input
                                                    type="number"
                                                    name="score"
                                                    id="review_score_<?= $submissionId ?>"
                                                    class="ais-ccs-control ais-ccs-score-input"
                                                    min="0"
                                                    max="<?= $escape($totalPoints) ?>"
                                                    step="0.01"
                                                    placeholder="0.00"
                                                    required
                                                >

                                                <?php if ($totalPoints > 0): ?>
                                                    <div class="ais-ccs-quick-scores">
                                                        <button
                                                            type="button"
                                                            class="ais-ccs-quick-btn"
                                                            data-score-val="<?= $escape(number_format($totalPoints, 2, '.', '')) ?>"
                                                        >
                                                            Full (<?= number_format($totalPoints, 0) ?>)
                                                        </button>
                                                        <button
                                                            type="button"
                                                            class="ais-ccs-quick-btn"
                                                            data-score-val="<?= $escape(number_format($totalPoints / 2, 2, '.', '')) ?>"
                                                        >
                                                            50%
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="ais-ccs-field">
                                                <label
                                                    class="ais-ccs-field-label"
                                                    for="review_feedback_<?= $submissionId ?>"
                                                >
                                                    Feedback
                                                </label>

                                                <textarea
                                                    name="feedback"
                                                    id="review_feedback_<?= $submissionId ?>"
                                                    class="ais-ccs-control ais-ccs-textarea"
                                                    rows="2"
                                                    placeholder="Enter constructive feedback for the student..."
                                                ></textarea>
                                            </div>

                                            <div class="ais-ccs-submit-col">
                                                <button
                                                    type="submit"
                                                    class="ais-ccs-btn-save"
                                                >
                                                    <i class="fas fa-check"></i>
                                                    Save Review
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                <?php else: ?>

                                    <div class="ais-ccs-feedback-readonly">
                                        <span class="ais-ccs-section-heading" style="margin-bottom:4px;">
                                            Review Feedback
                                        </span>

                                        <p style="margin:0;font-size:13.5px;color:#334155;">
                                            <?= $escape(
                                                trim((string) ($submission['feedback'] ?? '')) !== ''
                                                    ? $submission['feedback']
                                                    : 'No feedback provided.'
                                            ) ?>
                                        </p>
                                    </div>

                                <?php endif; ?>
                            </div>
                        </article>

                    <?php endforeach; ?>

                    <div id="aisSubNoMatch" class="ais-ccs-empty-box" style="display: none;">
                        <strong style="display:block;color:#0f172a;margin-bottom:4px;">
                            No matching student submissions found.
                        </strong>
                        <span style="font-size:13px;">Try switching status tabs or clearing your search text.</span>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Grading form controls: toggle score requirement & quick-score presets
    document.querySelectorAll('.ais-ccs-review-form').forEach(function (form) {
        const actionSelect = form.querySelector('.ais-ccs-action-select');
        const scoreInput = form.querySelector('.ais-ccs-score-input');
        const quickWrap = form.querySelector('.ais-ccs-quick-scores');
        if (!actionSelect || !scoreInput) return;

        function syncScoreRequirement() {
            const isReturning = actionSelect.value === 'returned';
            scoreInput.required = !isReturning;
            scoreInput.disabled = isReturning;
            if (quickWrap) {
                quickWrap.style.visibility = isReturning ? 'hidden' : 'visible';
            }
            if (isReturning) {
                scoreInput.value = '';
                scoreInput.placeholder = 'N/A';
            } else {
                scoreInput.placeholder = '0.00';
            }
        }

        form.querySelectorAll('.ais-ccs-quick-btn[data-score-val]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (scoreInput.disabled) return;
                scoreInput.value = btn.getAttribute('data-score-val') || '';
                scoreInput.focus();
            });
        });

        actionSelect.addEventListener('change', syncScoreRequirement);
        syncScoreRequirement();
    });

    // 2. Client-side status tab & search filter
    const tabs = Array.from(document.querySelectorAll('.ais-ccs-sub-tab[data-filter]'));
    const searchInput = document.getElementById('aisSubSearchInput');
    const entries = Array.from(document.querySelectorAll('.ais-ccs-sub-entry[data-group]'));
    const countBadge = document.getElementById('aisSubCountBadge');
    const noMatchBox = document.getElementById('aisSubNoMatch');

    if (entries.length === 0) return;

    let activeFilter = 'all';

    function filterSubmissions() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        entries.forEach(function (entry) {
            const group = entry.getAttribute('data-group') || '';
            const blob = entry.getAttribute('data-search') || '';

            const matchesGroup = activeFilter === 'all' || group === activeFilter;
            const matchesQuery = !query || blob.includes(query);

            if (matchesGroup && matchesQuery) {
                entry.style.display = '';
                visibleCount++;
            } else {
                entry.style.display = 'none';
            }
        });

        if (countBadge) {
            countBadge.textContent = visibleCount;
        }

        if (noMatchBox) {
            noMatchBox.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activeFilter = tab.getAttribute('data-filter') || 'all';
            tabs.forEach(function (t) {
                t.classList.toggle('is-active', t === tab);
            });
            filterSubmissions();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterSubmissions);
    }
});
</script>