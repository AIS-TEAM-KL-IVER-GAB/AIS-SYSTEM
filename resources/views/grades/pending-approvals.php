<?php
/**
 * @var array<int, array<string, mixed>>|null $grades
 */

$grades = isset($grades) && is_array($grades) ? $grades : [];
$csrfToken = \Csrf::token();

function approvalEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Extract unique sections and subjects for quick filter dropdowns
$uniqueSections = [];
$uniqueSubjects = [];

foreach ($grades as $g) {
    $sec = trim((string) ($g['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }

    $subCode = trim((string) ($g['subject_code'] ?? ''));
    $subName = trim((string) ($g['subject_name'] ?? ''));
    if ($subCode !== '') {
        $uniqueSubjects[$subCode] = $subName !== ''
            ? $subCode . ' - ' . $subName
            : $subCode;
    }
}

ksort($uniqueSections);
ksort($uniqueSubjects);

?>

<style>
    .ga-wrapper {
        --ga-surface: #ffffff;
        --ga-border: #e2e8f0;
        --ga-text: #0f172a;
        --ga-muted: #64748b;
        --ga-primary: #2563eb;
        padding: 24px;
        color: var(--ga-text);
        font-family: inherit;
    }

    /* Header Card */
    .ga-header-card {
        background: var(--ga-surface);
        border: 1px solid var(--ga-border);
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

    .ga-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ga-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ga-text);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ga-header-badge {
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 12.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
    }

    .ga-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ga-muted);
    }

    /* Buttons */
    .ga-btn {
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
        line-height: 1.2;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .ga-btn-sm {
        padding: 6px 11px;
        font-size: 12px;
        border-radius: 6px;
    }

    .ga-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ga-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .ga-btn-approve {
        background: #16a34a;
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(22, 163, 74, 0.2);
    }

    .ga-btn-approve:hover {
        background: #15803d;
    }

    .ga-btn-return-trigger {
        background: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }

    .ga-btn-return-trigger:hover {
        background: #fef3c7;
        border-color: #f59e0b;
    }

    .ga-btn-return-submit {
        background: #d97706;
        color: #ffffff;
    }

    .ga-btn-return-submit:hover {
        background: #b45309;
    }

    /* Main Card */
    .ga-card {
        background: var(--ga-surface);
        border: 1px solid var(--ga-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .ga-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--ga-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .ga-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .ga-search-box {
        position: relative;
        flex: 1 1 240px;
        max-width: 340px;
    }

    .ga-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ga-input,
    .ga-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--ga-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .ga-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .ga-input:focus,
    .ga-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ga-result-count {
        font-size: 12.5px;
        color: var(--ga-muted);
        white-space: nowrap;
    }

    /* Table */
    .ga-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .ga-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 980px;
        font-size: 13.5px;
    }

    .ga-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--ga-border);
        white-space: nowrap;
    }

    .ga-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--ga-text);
    }

    .ga-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .ga-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .ga-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ga-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }

    /* Cell Info */
    .ga-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .ga-cell-secondary {
        font-size: 12px;
        color: var(--ga-muted);
        display: block;
        margin-top: 2px;
    }

    .ga-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }

    .ga-term-pill {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 13px;
        font-variant-numeric: tabular-nums;
    }

    .ga-term-pass {
        background: #ecfdf5;
        color: #047857;
    }

    .ga-term-fail {
        background: #fef2f2;
        color: #b91c1c;
    }

    /* Actions & Inline Return Drawer */
    .ga-actions-stack {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .ga-actions-row {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        align-items: center;
    }

    .ga-actions-row form {
        margin: 0;
        display: inline-flex;
    }

    .ga-return-drawer {
        display: none;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 8px;
        margin-top: 2px;
    }

    .ga-return-drawer.is-open {
        display: block;
    }

    .ga-return-form {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin: 0;
    }

    .ga-remarks-input {
        width: 100%;
        min-width: 210px;
        padding: 7px 9px;
        border: 1px solid #f59e0b;
        border-radius: 6px;
        font-size: 12.5px;
        box-sizing: border-box;
        background: #ffffff;
    }

    .ga-remarks-input:focus {
        outline: none;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
    }

    .ga-return-btns {
        display: flex;
        gap: 6px;
        justify-content: flex-end;
    }

    /* Empty State */
    .ga-empty {
        text-align: center;
        padding: 52px 20px;
        color: var(--ga-muted);
    }

    .ga-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.75;
    }

    .ga-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--ga-text);
    }

    .ga-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .ga-wrapper {
            padding: 12px;
        }
        .ga-header-card {
            padding: 16px;
        }
    }
</style>

<div class="ga-wrapper">

    <!-- Header -->
    <div class="ga-header-card">
        <div>
            <div class="ga-eyebrow">Academic Review</div>
            <h2 class="ga-title">
                Pending Grade Approvals
                <span class="ga-header-badge"><?= count($grades) ?></span>
            </h2>
            <p class="ga-subtitle">Verify grades submitted by faculty members before publishing them as official records.</p>
        </div>

        <a href="/AIS/grades" class="ga-btn ga-btn-outline">
            &larr; Back to Grade List
        </a>
    </div>

    <!-- Main Table Card -->
    <div class="ga-card">
        <?php if (empty($grades)): ?>

            <div class="ga-empty">
                <div class="ga-empty-icon">&#9989;</div>
                <h3>All Caught Up!</h3>
                <p>There are currently no submitted grades awaiting your approval.</p>
            </div>

        <?php else: ?>

            <!-- Search & Filter Toolbar -->
            <div class="ga-toolbar">
                <div class="ga-filter-left">
                    <div class="ga-search-box">
                        <span class="ga-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="gaSearchInput"
                            class="ga-input ga-search-input"
                            placeholder="Search student, ID, section, or subject..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="gaSectionFilter" class="ga-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= approvalEscape($sec) ?>">
                                <?= approvalEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="gaSubjectFilter" class="ga-select" aria-label="Filter by Subject">
                        <option value="">All Subjects</option>
                        <?php foreach ($uniqueSubjects as $code => $label): ?>
                            <option value="<?= approvalEscape($code) ?>">
                                <?= approvalEscape($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="gaResultCount" class="ga-result-count">
                    Showing <?= count($grades) ?> pending record(s)
                </span>
            </div>

            <div class="ga-table-wrapper">
                <table class="ga-table" id="gaApprovalsTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th class="ga-num">Midterm</th>
                            <th class="ga-num">Final</th>
                            <th class="ga-num">Term Grade</th>
                            <th>Submitted</th>
                            <th>Review Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($grades as $index => $grade): ?>
                            <?php
                            $gradeId = (int) ($grade['grade_id'] ?? 0);
                            $studentNumber = trim((string) ($grade['student_number'] ?? ''));
                            $studentName = trim(
                                ($grade['first_name'] ?? '') . ' ' .
                                ($grade['middle_name'] ?? '') . ' ' .
                                ($grade['last_name'] ?? '')
                            );
                            $sectionCode = trim((string) ($grade['section_code'] ?? ''));
                            $subjectCode = trim((string) ($grade['subject_code'] ?? ''));
                            $subjectName = trim((string) ($grade['subject_name'] ?? ''));

                            $midterm = (float) ($grade['midterm'] ?? 0);
                            $final = (float) ($grade['final'] ?? 0);
                            $termGrade = (float) ($grade['final_grade'] ?? 0);
                            $isPassing = (int) round($termGrade) >= 75;

                            $rawSubmittedAt = trim((string) ($grade['submitted_at'] ?? ''));
                            $submittedTs = $rawSubmittedAt !== '' ? strtotime($rawSubmittedAt) : false;

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $subjectCode . ' ' .
                                $subjectName
                            );
                            ?>

                            <tr
                                data-search="<?= approvalEscape($searchHaystack) ?>"
                                data-section="<?= approvalEscape($sectionCode) ?>"
                                data-subject="<?= approvalEscape($subjectCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="ga-cell-primary">
                                        <?= approvalEscape($studentName) ?>
                                    </span>
                                    <span class="ga-cell-secondary">
                                        <?= approvalEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="ga-section-pill">
                                        <?= approvalEscape($sectionCode) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="ga-cell-primary">
                                        <?= approvalEscape($subjectCode) ?>
                                    </span>
                                    <span class="ga-cell-secondary">
                                        <?= approvalEscape($subjectName) ?>
                                    </span>
                                </td>

                                <td class="ga-num">
                                    <?= number_format($midterm, 2) ?>
                                </td>

                                <td class="ga-num">
                                    <?= number_format($final, 2) ?>
                                </td>

                                <td class="ga-num">
                                    <span class="ga-term-pill <?= $isPassing ? 'ga-term-pass' : 'ga-term-fail' ?>">
                                        <?= number_format($termGrade, 2) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($submittedTs !== false): ?>
                                        <span class="ga-cell-primary" style="font-size:12.5px;">
                                            <?= date('M d, Y', $submittedTs) ?>
                                        </span>
                                        <span class="ga-cell-secondary">
                                            <?= date('g:i A', $submittedTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="ga-cell-secondary">
                                            <?= approvalEscape($rawSubmittedAt !== '' ? $rawSubmittedAt : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="ga-actions-stack">
                                        <div class="ga-actions-row">
                                            <form
                                                method="POST"
                                                action="/AIS/grades/approve?id=<?= $gradeId ?>"
                                                onsubmit="return confirm('Approve this grade and mark it as official?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= approvalEscape($csrfToken) ?>"
                                                >
                                                <button
                                                    type="submit"
                                                    class="ga-btn ga-btn-approve ga-btn-sm"
                                                >
                                                    Approve
                                                </button>
                                            </form>

                                            <button
                                                type="button"
                                                class="ga-btn ga-btn-return-trigger ga-btn-sm js-toggle-return"
                                                data-target="return-drawer-<?= $gradeId ?>"
                                            >
                                                Return
                                            </button>

                                            <a
                                                href="/AIS/grades/history?id=<?= $gradeId ?>"
                                                class="ga-btn ga-btn-outline ga-btn-sm"
                                            >
                                                History
                                            </a>
                                        </div>

                                        <!-- Expandable Return Remarks Form -->
                                        <div id="return-drawer-<?= $gradeId ?>" class="ga-return-drawer">
                                            <form
                                                method="POST"
                                                action="/AIS/grades/return?id=<?= $gradeId ?>"
                                                class="ga-return-form"
                                                onsubmit="return confirm('Return this grade to the faculty member for correction?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= approvalEscape($csrfToken) ?>"
                                                >
                                                <input
                                                    type="text"
                                                    name="review_remarks"
                                                    class="ga-remarks-input"
                                                    maxlength="5000"
                                                    placeholder="Enter reason for return..."
                                                    required
                                                >
                                                <div class="ga-return-btns">
                                                    <button
                                                        type="button"
                                                        class="ga-btn ga-btn-outline ga-btn-sm js-cancel-return"
                                                        data-target="return-drawer-<?= $gradeId ?>"
                                                    >
                                                        Cancel
                                                    </button>
                                                    <button
                                                        type="submit"
                                                        class="ga-btn ga-btn-return-submit ga-btn-sm"
                                                    >
                                                        Confirm Return
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="gaNoMatchRow" style="display: none;">
                            <td colspan="9" class="ga-empty" style="padding: 32px;">
                                <strong>No matching pending grades found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the section/subject filter.
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Return Remarks Drawer
    document.querySelectorAll('.js-toggle-return').forEach((btn) => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const drawer = targetId ? document.getElementById(targetId) : null;
            if (!drawer) return;

            drawer.classList.toggle('is-open');
            if (drawer.classList.contains('is-open')) {
                const input = drawer.querySelector('input[name="review_remarks"]');
                if (input) input.focus();
            }
        });
    });

    document.querySelectorAll('.js-cancel-return').forEach((btn) => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const drawer = targetId ? document.getElementById(targetId) : null;
            if (drawer) drawer.classList.remove('is-open');
        });
    });

    // 2. Instant Search & Section/Subject Filtering
    const searchInput = document.getElementById('gaSearchInput');
    const sectionFilter = document.getElementById('gaSectionFilter');
    const subjectFilter = document.getElementById('gaSubjectFilter');
    const table = document.getElementById('gaApprovalsTable');
    const resultCount = document.getElementById('gaResultCount');
    const noMatchRow = document.getElementById('gaNoMatchRow');

    if (!searchInput || !sectionFilter || !subjectFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterApprovals() {
        const query = searchInput.value.trim().toLowerCase();
        const section = sectionFilter.value;
        const subject = subjectFilter.value;
        let visibleCount = 0;

        rows.forEach((row) => {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowSection = row.getAttribute('data-section') || '';
            const rowSubject = row.getAttribute('data-subject') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesSection = !section || rowSection === section;
            const matchesSubject = !subject || rowSubject === subject;

            if (matchesSearch && matchesSection && matchesSubject) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} pending record(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterApprovals);
    sectionFilter.addEventListener('change', filterApprovals);
    subjectFilter.addEventListener('change', filterApprovals);
});
</script>