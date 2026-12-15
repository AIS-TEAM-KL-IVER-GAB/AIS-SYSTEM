<?php
/**
 * @var array<int, array<string, mixed>>|null $history
 * @var array<string, mixed>|null $grade
 */

$history = isset($history) && is_array($history) ? $history : [];
$grade = isset($grade) && is_array($grade) ? $grade : [];

function gradeHistoryEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function gradeHistoryStatusClass(string $status): string
{
    return match ($status) {
        'Draft' => 'status-draft',
        'Submitted' => 'status-submitted',
        'Approved' => 'status-approved',
        'Returned' => 'status-returned',
        default => 'status-draft',
    };
}

$gradeId = (int) ($grade['grade_id'] ?? 0);
$currentStatus = trim((string) ($grade['submission_status'] ?? 'Not Available'));
$studentFullName = trim(
    ($grade['first_name'] ?? '') . ' ' .
    ($grade['middle_name'] ?? '') . ' ' .
    ($grade['last_name'] ?? '')
);
$subjectCode = trim((string) ($grade['subject_code'] ?? ''));
$subjectName = trim((string) ($grade['subject_name'] ?? ''));
$subjectDisplay = $subjectCode !== ''
    ? ($subjectName !== '' ? $subjectCode . ' — ' . $subjectName : $subjectCode)
    : 'Not Available';

?>

<style>
    .gh-wrapper {
        --gh-surface: #ffffff;
        --gh-border: #e2e8f0;
        --gh-text: #0f172a;
        --gh-muted: #64748b;
        --gh-primary: #2563eb;
        --gh-primary-hover: #1d4ed8;
        max-width: 1020px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--gh-text);
        font-family: inherit;
    }

    /* Header Card */
    .gh-header-card {
        background: var(--gh-surface);
        border: 1px solid var(--gh-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .gh-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .gh-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--gh-text);
    }

    .gh-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--gh-muted);
    }

    .gh-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Buttons */
    .gh-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .gh-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .gh-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Cards */
    .gh-card {
        background: var(--gh-surface);
        border: 1px solid var(--gh-border);
        border-radius: 12px;
        padding: 22px 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .gh-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }

    .gh-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0;
    }

    .gh-count-pill {
        background: #f1f5f9;
        color: #475569;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
    }

    /* Grade Information Grid */
    .gh-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
    }

    .gh-info-item {
        background: #f8fafc;
        border: 1px solid var(--gh-border);
        border-radius: 9px;
        padding: 12px 14px;
    }

    .gh-info-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--gh-muted);
        margin-bottom: 5px;
    }

    .gh-info-value {
        font-size: 14.5px;
        font-weight: 700;
        color: var(--gh-text);
        word-break: break-word;
    }

    /* Status Badges */
    .gh-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .gh-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-draft {
        background: #f1f5f9;
        color: #475569;
    }

    .status-submitted {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-approved {
        background: #dcfce7;
        color: #15803d;
    }

    .status-returned {
        background: #fef3c7;
        color: #b45309;
    }

    /* Table */
    .gh-table-card {
        padding: 0;
        overflow: hidden;
    }

    .gh-table-card .gh-card-header {
        padding: 18px 24px 14px;
        margin-bottom: 0;
    }

    .gh-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .gh-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 740px;
        font-size: 13.5px;
    }

    .gh-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 16px;
        text-align: left;
        border-bottom: 1px solid var(--gh-border);
        white-space: nowrap;
    }

    .gh-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        color: var(--gh-text);
    }

    .gh-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .gh-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .gh-table tbody tr:last-child td {
        border-bottom: none;
    }

    .gh-transition {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .gh-arrow {
        color: #94a3b8;
        font-weight: 700;
        font-size: 13px;
    }

    .gh-remarks-text {
        color: #334155;
        line-height: 1.45;
        max-width: 340px;
    }

    .gh-remarks-empty {
        color: #94a3b8;
        font-style: italic;
    }

    .gh-user-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        color: #1e293b;
        font-weight: 600;
        font-size: 12.5px;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }

    .gh-date-primary {
        display: block;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
    }

    .gh-date-secondary {
        display: block;
        font-size: 12px;
        color: var(--gh-muted);
        margin-top: 2px;
        white-space: nowrap;
    }

    /* Empty State */
    .gh-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--gh-muted);
    }

    .gh-empty-icon {
        font-size: 30px;
        margin-bottom: 8px;
        opacity: 0.7;
    }

    .gh-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--gh-text);
    }

    .gh-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 700px) {
        .gh-wrapper {
            padding: 0 12px 20px;
        }
        .gh-header-card,
        .gh-card {
            padding: 16px;
        }
    }
</style>

<div class="gh-wrapper">

    <!-- Header -->
    <div class="gh-header-card">
        <div>
            <div class="gh-eyebrow">Audit Trail</div>
            <h2 class="gh-title">Grade Submission History</h2>
            <p class="gh-subtitle">Complete log of status transitions, reviewer remarks, and timestamps for this record.</p>
        </div>

        <div class="gh-header-actions">
            <?php if ($gradeId > 0): ?>
                <a href="/AIS/grades/edit?id=<?= $gradeId ?>" class="gh-btn gh-btn-outline">
                    Edit Grade
                </a>
            <?php endif; ?>

            <a href="/AIS/grades" class="gh-btn gh-btn-outline">
                &larr; Back to Grade List
            </a>
        </div>
    </div>

    <!-- Grade Summary Card -->
    <div class="gh-card">
        <div class="gh-card-header">
            <h3 class="gh-section-title">Grade Information</h3>
        </div>

        <div class="gh-info-grid">
            <div class="gh-info-item">
                <span class="gh-info-label">Student</span>
                <div class="gh-info-value">
                    <?= gradeHistoryEscape($studentFullName !== '' ? $studentFullName : 'Not Available') ?>
                </div>
            </div>

            <div class="gh-info-item">
                <span class="gh-info-label">Student Number</span>
                <div class="gh-info-value">
                    <?= gradeHistoryEscape($grade['student_number'] ?? 'Not Available') ?>
                </div>
            </div>

            <div class="gh-info-item">
                <span class="gh-info-label">Subject</span>
                <div class="gh-info-value">
                    <?= gradeHistoryEscape($subjectDisplay) ?>
                </div>
            </div>

            <div class="gh-info-item">
                <span class="gh-info-label">Current Status</span>
                <div>
                    <span class="gh-badge <?= gradeHistoryStatusClass($currentStatus) ?>">
                        <?= gradeHistoryEscape($currentStatus) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Timeline Table Card -->
    <div class="gh-card gh-table-card">
        <div class="gh-card-header">
            <h3 class="gh-section-title">Activity Timeline</h3>
            <span class="gh-count-pill">
                <?= count($history) ?> event(s)
            </span>
        </div>

        <?php if (empty($history)): ?>

            <div class="gh-empty">
                <div class="gh-empty-icon">&#128337;</div>
                <h3>No History Available</h3>
                <p>No grade submission activities have been recorded for this entry yet.</p>
            </div>

        <?php else: ?>

            <div class="gh-table-wrapper">
                <table class="gh-table">
                    <thead>
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th>Status Transition</th>
                            <th>Remarks</th>
                            <th>Performed By</th>
                            <th>Date &amp; Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($history as $index => $item): ?>
                            <?php
                            $prevStatus = trim((string) ($item['previous_status'] ?? ''));
                            $newStatus = trim((string) ($item['new_status'] ?? 'Unknown'));
                            $remarks = trim((string) ($item['remarks'] ?? ''));

                            $performedBy = $item['changed_by_username']
                                ?? $item['changed_by_email']
                                ?? 'System';

                            $rawChangedAt = trim((string) ($item['changed_at'] ?? ''));
                            $timestamp = $rawChangedAt !== '' ? strtotime($rawChangedAt) : false;
                            ?>

                            <tr>
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <div class="gh-transition">
                                        <?php if ($prevStatus !== ''): ?>
                                            <span class="gh-badge <?= gradeHistoryStatusClass($prevStatus) ?>">
                                                <?= gradeHistoryEscape($prevStatus) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="gh-badge status-draft">
                                                Initial
                                            </span>
                                        <?php endif; ?>

                                        <span class="gh-arrow">&rarr;</span>

                                        <span class="gh-badge <?= gradeHistoryStatusClass($newStatus) ?>">
                                            <?= gradeHistoryEscape($newStatus) ?>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($remarks !== ''): ?>
                                        <div class="gh-remarks-text">
                                            <?= nl2br(gradeHistoryEscape($remarks)) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="gh-remarks-empty">No remarks</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="gh-user-pill">
                                        <?= gradeHistoryEscape($performedBy) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($timestamp !== false): ?>
                                        <span class="gh-date-primary">
                                            <?= date('M d, Y', $timestamp) ?>
                                        </span>
                                        <span class="gh-date-secondary">
                                            <?= date('g:i A', $timestamp) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="gh-date-primary">
                                            <?= gradeHistoryEscape($rawChangedAt !== '' ? $rawChangedAt : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>

</div>