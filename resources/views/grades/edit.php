<?php
/**
 * @var array<string, mixed>|null $grade
 * @var array<int, array<string, mixed>>|null $history
 * @var int|null $roleId
 */

$grade = isset($grade) && is_array($grade) ? $grade : [];
$history = isset($history) && is_array($history) ? $history : [];
$roleId = isset($roleId) ? (int) $roleId : 0;

$csrfToken = \Csrf::token();

$gradeId = (int) ($grade['grade_id'] ?? 0);
$status = (string) ($grade['submission_status'] ?? 'Draft');

$isSubmitted = $status === 'Submitted';
$isApproved = $status === 'Approved';
$isReturned = $status === 'Returned';

function gradeEditEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$statusClass = match ($status) {
    'Draft' => 'status-draft',
    'Submitted' => 'status-submitted',
    'Approved' => 'status-approved',
    'Returned' => 'status-returned',
    default => 'status-draft',
};

$initialRemarks = trim((string) ($grade['remarks'] ?? ''));
$initialRemarkBadgeClass = match (strtoupper($initialRemarks)) {
    'PASSED' => 'ge-remark-badge ge-remark-passed',
    'FAILED' => 'ge-remark-badge ge-remark-failed',
    default => '',
};

$studentName = trim(
    ($grade['first_name'] ?? '') . ' ' .
    ($grade['last_name'] ?? '')
);
$studentNumber = trim((string) ($grade['student_number'] ?? ''));
$sectionCode = trim((string) ($grade['section_code'] ?? ''));
$subjectCode = trim((string) ($grade['subject_code'] ?? ''));
$subjectName = trim((string) ($grade['subject_name'] ?? ''));

?>

<style>
    .ge-wrapper {
        --ge-surface: #ffffff;
        --ge-border: #e2e8f0;
        --ge-text: #0f172a;
        --ge-muted: #64748b;
        --ge-primary: #2563eb;
        --ge-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--ge-text);
        font-family: inherit;
    }

    /* Header Card */
    .ge-header-card {
        background: var(--ge-surface);
        border: 1px solid var(--ge-border);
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

    .ge-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ge-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ge-text);
    }

    .ge-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ge-muted);
    }

    /* Main Card */
    .ge-card {
        background: var(--ge-surface);
        border: 1px solid var(--ge-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    /* Student & Subject Context Strip */
    .ge-context-strip {
        background: #f8fafc;
        border: 1px solid var(--ge-border);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .ge-context-student {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }

    .ge-context-sub {
        font-size: 12.5px;
        color: var(--ge-muted);
        margin-top: 2px;
    }

    .ge-section-pill {
        display: inline-block;
        background: #ffffff;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
    }

    /* Status Header Row */
    .ge-status-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 16px;
    }

    .ge-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0;
    }

    /* Status Badges */
    .ge-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 600;
    }

    .ge-badge::before {
        content: "";
        width: 7px;
        height: 7px;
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

    /* Notices */
    .ge-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.45;
    }

    .ge-notice strong {
        display: block;
        margin-bottom: 2px;
    }

    .notice-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #d97706;
        color: #92400e;
    }

    .notice-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-left: 4px solid #2563eb;
        color: #1e3a8a;
    }

    /* Reviewer Remarks */
    .ge-remarks-box {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-left: 4px solid #e11d48;
        border-radius: 8px;
        padding: 13px 15px;
        margin-bottom: 20px;
        color: #881337;
    }

    .ge-remarks-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 6px;
        display: block;
    }

    .ge-remarks-text {
        margin: 0;
        font-size: 13.5px;
        white-space: pre-wrap;
        line-height: 1.5;
    }

    /* 2-Column Grade Inputs */
    .ge-grades-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    .ge-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .ge-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--ge-muted);
    }

    .ge-input {
        width: 100%;
        padding: 11px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        color: var(--ge-text);
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ge-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ge-input:disabled {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
        border-color: #e2e8f0;
    }

    /* Live Computation Box */
    .ge-computation {
        background: #f8fafc;
        border: 1px solid var(--ge-border);
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 22px;
    }

    .ge-comp-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .ge-comp-title {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .ge-formula-pill {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #e2e8f0;
        padding: 3px 9px;
        border-radius: 999px;
    }

    .ge-metrics-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .ge-metric-box {
        background: #ffffff;
        border: 1px solid var(--ge-border);
        border-radius: 8px;
        padding: 12px 14px;
        text-align: center;
    }

    .ge-metric-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--ge-muted);
        margin-bottom: 4px;
    }

    .ge-metric-value {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }

    .ge-remark-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
    }

    .ge-remark-passed {
        background: #dcfce7;
        color: #15803d;
    }

    .ge-remark-failed {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Footer Actions */
    .ge-actions-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .ge-actions-group {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .ge-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .ge-btn-primary {
        background: var(--ge-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ge-btn-primary:hover {
        background: var(--ge-primary-hover);
    }

    .ge-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ge-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .ge-count-pill {
        background: #e2e8f0;
        color: #334155;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }

    @media (max-width: 700px) {
        .ge-grades-grid,
        .ge-metrics-grid {
            grid-template-columns: 1fr;
        }
        .ge-wrapper {
            padding: 0 12px 20px;
        }
        .ge-card {
            padding: 18px;
        }
    }
</style>

<div class="ge-wrapper">

    <!-- Header -->
    <div class="ge-header-card">
        <div>
            <div class="ge-eyebrow">Grade Records</div>
            <h2 class="ge-title">Edit Student Grade</h2>
            <p class="ge-subtitle">Review submission details, reviewer feedback, and update term ratings.</p>
        </div>

        <a href="/AIS/grades" class="ge-btn ge-btn-outline">
            &larr; Back to Grade List
        </a>
    </div>

    <!-- Main Card -->
    <div class="ge-card">

        <!-- Student & Subject Context (shown if fields exist in $grade) -->
        <?php if ($studentName !== '' || $subjectCode !== ''): ?>
            <div class="ge-context-strip">
                <div>
                    <div class="ge-context-student">
                        <?= gradeEditEscape($studentName !== '' ? $studentName : 'Student Record') ?>
                        <?php if ($studentNumber !== ''): ?>
                            <span style="font-weight:500;color:#64748b;font-size:13.5px;">
                                (<?= gradeEditEscape($studentNumber) ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($subjectCode !== '' || $subjectName !== ''): ?>
                        <div class="ge-context-sub">
                            <?= gradeEditEscape($subjectCode) ?>
                            <?= ($subjectCode !== '' && $subjectName !== '') ? ' — ' : '' ?>
                            <?= gradeEditEscape($subjectName) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($sectionCode !== ''): ?>
                    <span class="ge-section-pill">
                        Section: <?= gradeEditEscape($sectionCode) ?>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Submission Status Bar -->
        <div class="ge-status-bar">
            <h3 class="ge-section-title">Submission Information</h3>
            <span class="ge-badge <?= $statusClass ?>">
                <?= gradeEditEscape($status) ?>
            </span>
        </div>

        <!-- Contextual Status Alert -->
        <?php if ($isSubmitted): ?>
            <div class="ge-notice notice-warning">
                <span>&#128274;</span>
                <div>
                    <strong>Pending Approval</strong>
                    This grade has already been submitted and is awaiting Academic Administrator review. Editing is locked until the review is completed.
                </div>
            </div>
        <?php elseif ($isApproved): ?>
            <div class="ge-notice notice-info">
                <span>&#9432;</span>
                <div>
                    <strong>Approved Grade Notice</strong>
                    Editing this approved grade will reset its submission status to <strong>Draft</strong>. It must be submitted and approved again before becoming official.
                </div>
            </div>
        <?php elseif ($isReturned): ?>
            <div class="ge-notice notice-warning">
                <span>&#9888;</span>
                <div>
                    <strong>Returned for Correction</strong>
                    Please review the reviewer remarks below, update the grade values, save your changes, and resubmit for approval.
                </div>
            </div>
        <?php else: ?>
            <div class="ge-notice notice-info">
                <span>&#9432;</span>
                <div>
                    <strong>Draft Grade</strong>
                    This grade is currently saved as a draft and has not yet been submitted for approval.
                </div>
            </div>
        <?php endif; ?>

        <!-- Reviewer Remarks -->
        <?php if (!empty($grade['review_remarks'])): ?>
            <div class="ge-remarks-box">
                <span class="ge-remarks-label">Reviewer Remarks</span>
                <p class="ge-remarks-text"><?= gradeEditEscape($grade['review_remarks']) ?></p>
            </div>
        <?php endif; ?>

        <!-- Form / Locked View -->
        <?php if ($isSubmitted): ?>

            <div class="ge-grades-grid">
                <div>
                    <label class="ge-label">
                        <span>Midterm Grade</span>
                        <span class="ge-label-hint">Locked</span>
                    </label>
                    <input
                        type="text"
                        class="ge-input"
                        value="<?= gradeEditEscape($grade['midterm'] ?? '') ?>"
                        disabled
                    >
                </div>

                <div>
                    <label class="ge-label">
                        <span>Final Grade</span>
                        <span class="ge-label-hint">Locked</span>
                    </label>
                    <input
                        type="text"
                        class="ge-input"
                        value="<?= gradeEditEscape($grade['final'] ?? '') ?>"
                        disabled
                    >
                </div>
            </div>

            <div class="ge-computation">
                <div class="ge-comp-header">
                    <h3 class="ge-comp-title">Grade Computation</h3>
                    <span class="ge-formula-pill">Formula: (Midterm &times; 50%) + (Final &times; 50%)</span>
                </div>

                <div class="ge-metrics-grid">
                    <div class="ge-metric-box">
                        <span class="ge-metric-label">Computed Term Grade</span>
                        <span class="ge-metric-value">
                            <?= gradeEditEscape($grade['final_grade'] ?? '--') ?>
                        </span>
                    </div>

                    <div class="ge-metric-box">
                        <span class="ge-metric-label">Grade Figure</span>
                        <span class="ge-metric-value">
                            <?= gradeEditEscape($grade['grade_figure'] ?? '--') ?>
                        </span>
                    </div>

                    <div class="ge-metric-box">
                        <span class="ge-metric-label">Remarks</span>
                        <span class="ge-metric-value">
                            <?php if ($initialRemarkBadgeClass !== ''): ?>
                                <span class="<?= $initialRemarkBadgeClass ?>">
                                    <?= gradeEditEscape($initialRemarks) ?>
                                </span>
                            <?php else: ?>
                                <?= gradeEditEscape($grade['remarks'] ?? '--') ?>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="ge-actions-bar">
                <a
                    href="/AIS/grades/history?id=<?= $gradeId ?>"
                    class="ge-btn ge-btn-outline"
                >
                    View Grade History
                    <span class="ge-count-pill"><?= count($history) ?></span>
                </a>

                <a
                    href="/AIS/grades"
                    class="ge-btn ge-btn-outline"
                >
                    Back to Grade Management
                </a>
            </div>

        <?php else: ?>

            <form
                action="/AIS/grades/update?id=<?= $gradeId ?>"
                method="POST"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= gradeEditEscape($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="grade_id"
                    value="<?= $gradeId ?>"
                >

                <div class="ge-grades-grid">
                    <div>
                        <label class="ge-label" for="midterm">
                            <span>Midterm Grade <span style="color:#dc2626;">*</span></span>
                            <span class="ge-label-hint">0 – 100</span>
                        </label>
                        <input
                            type="number"
                            name="midterm"
                            id="midterm"
                            class="ge-input"
                            min="0"
                            max="100"
                            step="0.01"
                            value="<?= gradeEditEscape($grade['midterm'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div>
                        <label class="ge-label" for="final">
                            <span>Final Grade <span style="color:#dc2626;">*</span></span>
                            <span class="ge-label-hint">0 – 100</span>
                        </label>
                        <input
                            type="number"
                            name="final"
                            id="final"
                            class="ge-input"
                            min="0"
                            max="100"
                            step="0.01"
                            value="<?= gradeEditEscape($grade['final'] ?? '') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="ge-computation">
                    <div class="ge-comp-header">
                        <h3 class="ge-comp-title">Live Grade Computation</h3>
                        <span class="ge-formula-pill">Formula: (Midterm &times; 50%) + (Final &times; 50%)</span>
                    </div>

                    <div class="ge-metrics-grid">
                        <div class="ge-metric-box">
                            <span class="ge-metric-label">Computed Term Grade</span>
                            <span id="term_grade" class="ge-metric-value">
                                <?= gradeEditEscape($grade['final_grade'] ?? '--') ?>
                            </span>
                        </div>

                        <div class="ge-metric-box">
                            <span class="ge-metric-label">Grade Figure</span>
                            <span id="grade_figure" class="ge-metric-value">
                                <?= gradeEditEscape($grade['grade_figure'] ?? '--') ?>
                            </span>
                        </div>

                        <div class="ge-metric-box">
                            <span class="ge-metric-label">Remarks</span>
                            <span id="remarks" class="ge-metric-value">
                                <?php if ($initialRemarkBadgeClass !== ''): ?>
                                    <span class="<?= $initialRemarkBadgeClass ?>">
                                        <?= gradeEditEscape($initialRemarks) ?>
                                    </span>
                                <?php else: ?>
                                    <?= gradeEditEscape($grade['remarks'] ?? '--') ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="ge-actions-bar">
                    <div class="ge-actions-group">
                        <button
                            type="submit"
                            class="ge-btn ge-btn-primary"
                        >
                            Update Grade
                        </button>

                        <a
                            href="/AIS/grades"
                            class="ge-btn ge-btn-outline"
                        >
                            Cancel
                        </a>
                    </div>

                    <a
                        href="/AIS/grades/history?id=<?= $gradeId ?>"
                        class="ge-btn ge-btn-outline"
                    >
                        View Grade History
                        <span class="ge-count-pill"><?= count($history) ?></span>
                    </a>
                </div>

            </form>

        <?php endif; ?>

    </div>

</div>

<?php if (!$isSubmitted): ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const midtermInput = document.getElementById('midterm');
    const finalInput = document.getElementById('final');

    const termGradeDisplay = document.getElementById('term_grade');
    const gradeFigureDisplay = document.getElementById('grade_figure');
    const remarksDisplay = document.getElementById('remarks');

    function calculateGrade() {

        const midterm = parseFloat(midtermInput.value);
        const final = parseFloat(finalInput.value);

        if (
            midtermInput.value === '' ||
            finalInput.value === '' ||
            !Number.isFinite(midterm) ||
            !Number.isFinite(final) ||
            midterm < 0 || midterm > 100 ||
            final < 0 || final > 100
        ) {
            termGradeDisplay.textContent = '--';
            gradeFigureDisplay.textContent = '--';
            remarksDisplay.innerHTML = '--';
            return;
        }

        const termGrade = (midterm * 0.50) + (final * 0.50);
        const conversionGrade = Math.round(termGrade);

        let figure;

        if (conversionGrade >= 96) {
            figure = '1.00';
        } else if (conversionGrade >= 94) {
            figure = '1.25';
        } else if (conversionGrade >= 91) {
            figure = '1.50';
        } else if (conversionGrade >= 89) {
            figure = '1.75';
        } else if (conversionGrade >= 86) {
            figure = '2.00';
        } else if (conversionGrade >= 83) {
            figure = '2.25';
        } else if (conversionGrade >= 80) {
            figure = '2.50';
        } else if (conversionGrade >= 77) {
            figure = '2.75';
        } else if (conversionGrade >= 75) {
            figure = '3.00';
        } else {
            figure = '5.00';
        }

        termGradeDisplay.textContent = termGrade.toFixed(2);
        gradeFigureDisplay.textContent = figure;

        const isPassed = conversionGrade >= 75;
        remarksDisplay.innerHTML = isPassed
            ? '<span class="ge-remark-badge ge-remark-passed">PASSED</span>'
            : '<span class="ge-remark-badge ge-remark-failed">FAILED</span>';
    }

    midtermInput.addEventListener('input', calculateGrade);
    finalInput.addEventListener('input', calculateGrade);

});
</script>

<?php endif; ?>