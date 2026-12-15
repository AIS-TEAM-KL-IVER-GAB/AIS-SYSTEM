<?php

$grades = isset($grades) && is_array($grades) ? $grades : [];
$canDelete = isset($canDelete) ? (bool) $canDelete : false;
$roleId = isset($roleId) ? (int) $roleId : 0;

$grades = is_array($grades ?? null) ? $grades : [];
$canDelete = $canDelete ?? false;
$roleId = (int) ($roleId ?? 0);

$csrfToken = \Csrf::token();

function gradeIndexEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function gradeIndexStatusClass(string $status): string
{
    return match ($status) {
        'Draft' => 'status-draft',
        'Submitted' => 'status-submitted',
        'Approved' => 'status-approved',
        'Returned' => 'status-returned',
        default => 'status-draft',
    };
}

function gradeIndexRemarkClass(string $remarks): string
{
    $normalized = strtolower(trim($remarks));
    if ($normalized === '' || $normalized === '-') {
        return 'remark-neutral';
    }
    if (str_contains($normalized, 'pass')) {
        return 'remark-passed';
    }
    if (str_contains($normalized, 'fail') || str_contains($normalized, 'drop')) {
        return 'remark-failed';
    }
    return 'remark-warning';
}

// Compute quick summary counts from existing $grades array
$statusSummary = [
    'total' => count($grades),
    'Draft' => 0,
    'Submitted' => 0,
    'Approved' => 0,
    'Returned' => 0,
];

foreach ($grades as $g) {
    $st = (string) ($g['submission_status'] ?? 'Draft');
    if (isset($statusSummary[$st])) {
        $statusSummary[$st]++;
    }
}

?>

<style>
    .gm-wrapper {
        --gm-bg: #f8fafc;
        --gm-surface: #ffffff;
        --gm-border: #e2e8f0;
        --gm-text: #0f172a;
        --gm-muted: #64748b;
        --gm-primary: #1e3a8a;
        --gm-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--gm-text);
        font-family: inherit;
    }

    /* Header Card */
    .gm-header-card {
        background: var(--gm-surface);
        border: 1px solid var(--gm-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .gm-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .gm-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--gm-text);
    }

    .gm-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--gm-muted);
    }

    .gm-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Buttons */
    .gm-btn {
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

    .gm-btn-primary {
        background: #2563eb;
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .gm-btn-primary:hover {
        background: #1d4ed8;
    }

    .gm-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .gm-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .gm-btn-sm {
        padding: 6px 10px;
        font-size: 12px;
        border-radius: 6px;
    }

    .gm-btn-submit {
        background: #16a34a;
        color: #ffffff;
    }

    .gm-btn-submit:hover {
        background: #15803d;
    }

    .gm-btn-delete {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .gm-btn-delete:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    /* Summary Strip */
    .gm-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .gm-stat-card {
        background: var(--gm-surface);
        border: 1px solid var(--gm-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .gm-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--gm-muted);
    }

    .gm-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--gm-text);
        font-variant-numeric: tabular-nums;
    }

    /* Workflow Banner */
    .gm-banner {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-left: 4px solid #2563eb;
        border-radius: 8px;
        padding: 11px 14px;
        margin-bottom: 18px;
        font-size: 13px;
        color: #1e3a8a;
    }

    /* Main Table Card */
    .gm-table-card {
        background: var(--gm-surface);
        border: 1px solid var(--gm-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar (Search & Filter) */
    .gm-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--gm-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .gm-search-box {
        position: relative;
        flex: 1 1 260px;
        max-width: 380px;
    }

    .gm-search-input {
        width: 100%;
        padding: 8px 12px 8px 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--gm-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .gm-search-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .gm-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .gm-filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .gm-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--gm-text);
        background: #ffffff;
        cursor: pointer;
    }

    .gm-result-count {
        font-size: 12.5px;
        color: var(--gm-muted);
    }

    /* Table */
    .gm-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .gm-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1020px;
        font-size: 13.5px;
    }

    .gm-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--gm-border);
        white-space: nowrap;
    }

    .gm-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--gm-text);
    }

    .gm-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .gm-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .gm-table tbody tr:last-child td {
        border-bottom: none;
    }

    .gm-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }

    .gm-num-strong {
        font-weight: 700;
        color: #0f172a;
    }

    /* Stacked Cell Info */
    .gm-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .gm-cell-secondary {
        font-size: 12px;
        color: var(--gm-muted);
        display: block;
        margin-top: 2px;
    }

    .gm-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }

    /* Status & Remark Badges */
    .gm-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .gm-badge::before {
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

    .gm-remark {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
    }

    .remark-passed {
        background: #ecfdf5;
        color: #047857;
    }

    .remark-failed {
        background: #fef2f2;
        color: #b91c1c;
    }

    .remark-warning {
        background: #fffbeb;
        color: #b45309;
    }

    .remark-neutral {
        color: #94a3b8;
    }

    /* Sticky Actions Column */
    .gm-col-actions {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.03);
    }

    .gm-table th.gm-col-actions {
        background: #f8fafc;
        z-index: 2;
    }

    .gm-table tbody tr:hover .gm-col-actions {
        background: #f8fafc;
    }

    .gm-row-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        align-items: center;
    }

    .gm-row-actions form {
        display: inline-flex;
        margin: 0;
    }

    /* Empty State */
    .gm-empty {
        padding: 48px 20px;
        text-align: center;
        color: var(--gm-muted);
    }

    .gm-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .gm-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--gm-text);
    }

    .gm-empty p {
        margin: 0 0 16px;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .gm-wrapper {
            padding: 12px;
        }
        .gm-header-card {
            padding: 16px;
        }
    }
</style>

<div class="gm-wrapper">

    <!-- Header -->
    <div class="gm-header-card">
        <div>
            <div class="gm-eyebrow">Academic Records</div>
            <h2 class="gm-title">Grade Management</h2>
            <p class="gm-subtitle">Encode, review, and track student grade submissions across sections.</p>
        </div>

        <div class="gm-header-actions">
            <?php if (in_array($roleId, [1, 3], true)): ?>
                <a
                    href="/AIS/grades/pending-approvals"
                    class="gm-btn gm-btn-outline"
                >
                    Pending Approvals
                    <?php if ($statusSummary['Submitted'] > 0): ?>
                        <span style="background:#dbeafe;color:#1d4ed8;padding:2px 7px;border-radius:999px;font-size:11px;">
                            <?= (int) $statusSummary['Submitted'] ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <a
                href="/AIS/grades/create"
                class="gm-btn gm-btn-primary"
            >
                + Encode New Grade
            </a>
        </div>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($grades)): ?>
        <div class="gm-stats-grid">
            <div class="gm-stat-card">
                <span class="gm-stat-label">Total Grade Records</span>
                <span class="gm-stat-value"><?= (int) $statusSummary['total'] ?></span>
            </div>
            <div class="gm-stat-card">
                <span class="gm-stat-label">Drafts</span>
                <span class="gm-stat-value" style="color:#475569;"><?= (int) $statusSummary['Draft'] ?></span>
            </div>
            <div class="gm-stat-card">
                <span class="gm-stat-label">Submitted for Review</span>
                <span class="gm-stat-value" style="color:#1d4ed8;"><?= (int) $statusSummary['Submitted'] ?></span>
            </div>
            <div class="gm-stat-card">
                <span class="gm-stat-label">Approved</span>
                <span class="gm-stat-value" style="color:#15803d;"><?= (int) $statusSummary['Approved'] ?></span>
            </div>
            <div class="gm-stat-card">
                <span class="gm-stat-label">Returned</span>
                <span class="gm-stat-value" style="color:#b45309;"><?= (int) $statusSummary['Returned'] ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Workflow Info -->
    <div class="gm-banner">
        <span>&#9432;</span>
        <div>
            <strong>Submission Workflow:</strong> Save encoded grades as <strong>Draft</strong>, click <strong>Submit</strong> when finalized, and await <strong>Academic Administrator</strong> approval before grades become official.
        </div>
    </div>

    <!-- Table Card -->
    <div class="gm-table-card">
        <?php if (empty($grades)): ?>

            <div class="gm-empty">
                <div class="gm-empty-icon">&#128203;</div>
                <h3>No Grade Records Found</h3>
                <p>Start by encoding student grades for your assigned subjects.</p>
                <a href="/AIS/grades/create" class="gm-btn gm-btn-primary">
                    + Encode New Grade
                </a>
            </div>

        <?php else: ?>

            <!-- Instant Filter Toolbar -->
            <div class="gm-toolbar">
                <div class="gm-search-box">
                    <span class="gm-search-icon">&#128269;</span>
                    <input
                        type="text"
                        id="gmSearchInput"
                        class="gm-search-input"
                        placeholder="Search student, ID, section, or subject..."
                        autocomplete="off"
                    >
                </div>

                <div class="gm-filter-group">
                    <select id="gmStatusFilter" class="gm-select" aria-label="Filter by submission status">
                        <option value="">All Statuses</option>
                        <option value="Draft">Draft</option>
                        <option value="Submitted">Submitted</option>
                        <option value="Approved">Approved</option>
                        <option value="Returned">Returned</option>
                    </select>

                    <span id="gmResultCount" class="gm-result-count">
                        Showing <?= count($grades) ?> record(s)
                    </span>
                </div>
            </div>

            <div class="gm-table-wrapper">
                <table class="gm-table" id="gmGradesTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th>Subject</th>
                            <th class="gm-num">Midterm</th>
                            <th class="gm-num">Final</th>
                            <th class="gm-num">Term Grade</th>
                            <th class="gm-num">Equivalent</th>
                            <th>Remarks</th>
                            <th>Status</th>
                            <th class="gm-col-actions">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($grades as $index => $grade): ?>
                            <?php
                            $gradeId = (int) ($grade['grade_id'] ?? 0);
                            $status = (string) ($grade['submission_status'] ?? 'Draft');
                            $remarks = (string) ($grade['remarks'] ?? '-');
                            $studentNumber = (string) ($grade['student_number'] ?? '');
                            $studentName = trim(
                                ($grade['first_name'] ?? '') . ' ' .
                                ($grade['last_name'] ?? '')
                            );
                            $sectionCode = (string) ($grade['section_code'] ?? '');
                            $subjectCode = (string) ($grade['subject_code'] ?? '');
                            $subjectName = (string) ($grade['subject_name'] ?? '');

                            $canSubmit = in_array(
                                $status,
                                ['Draft', 'Returned'],
                                true
                            );

                            $canEdit = $status !== 'Submitted';

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $subjectCode . ' ' .
                                $subjectName
                            );
                            ?>

                            <tr
                                data-status="<?= gradeIndexEscape($status) ?>"
                                data-search="<?= gradeIndexEscape($searchHaystack) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="gm-cell-primary">
                                        <?= gradeIndexEscape($studentName) ?>
                                    </span>
                                    <span class="gm-cell-secondary">
                                        <?= gradeIndexEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="gm-section-pill">
                                        <?= gradeIndexEscape($sectionCode) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="gm-cell-primary">
                                        <?= gradeIndexEscape($subjectCode) ?>
                                    </span>
                                    <span class="gm-cell-secondary">
                                        <?= gradeIndexEscape($subjectName) ?>
                                    </span>
                                </td>

                                <td class="gm-num">
                                    <?= gradeIndexEscape($grade['midterm'] ?? '-') ?>
                                </td>

                                <td class="gm-num">
                                    <?= gradeIndexEscape($grade['final'] ?? '-') ?>
                                </td>

                                <td class="gm-num gm-num-strong">
                                    <?= gradeIndexEscape($grade['final_grade'] ?? '-') ?>
                                </td>

                                <td class="gm-num gm-num-strong">
                                    <?= gradeIndexEscape($grade['grade_figure'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="gm-remark <?= gradeIndexRemarkClass($remarks) ?>">
                                        <?= gradeIndexEscape($remarks) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="gm-badge <?= gradeIndexStatusClass($status) ?>">
                                        <?= gradeIndexEscape($status) ?>
                                    </span>
                                </td>

                                <td class="gm-col-actions">
                                    <div class="gm-row-actions">
                                        <?php if ($canEdit): ?>
                                            <a
                                                href="/AIS/grades/edit?id=<?= $gradeId ?>"
                                                class="gm-btn gm-btn-outline gm-btn-sm"
                                            >
                                                Edit
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($canSubmit): ?>
                                            <form
                                                action="/AIS/grades/submit?id=<?= $gradeId ?>"
                                                method="POST"
                                                onsubmit="return confirm('Submit this grade for approval? You will not be able to edit it while it is awaiting review.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= gradeIndexEscape($csrfToken) ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="grade_id"
                                                    value="<?= $gradeId ?>"
                                                >
                                                <button
                                                    type="submit"
                                                    class="gm-btn gm-btn-submit gm-btn-sm"
                                                >
                                                    Submit
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <a
                                            href="/AIS/grades/history?id=<?= $gradeId ?>"
                                            class="gm-btn gm-btn-outline gm-btn-sm"
                                        >
                                            History
                                        </a>

                                        <?php if ($canDelete): ?>
                                            <form
                                                action="/AIS/grades/delete?id=<?= $gradeId ?>"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this grade?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= gradeIndexEscape($csrfToken) ?>"
                                                >
                                                <button
                                                    type="submit"
                                                    class="gm-btn gm-btn-delete gm-btn-sm"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="gmNoMatchRow" style="display: none;">
                            <td colspan="11" class="gm-empty" style="padding: 32px;">
                                <strong>No matching grades found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search term or changing the status filter.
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
(function () {
    const searchInput = document.getElementById('gmSearchInput');
    const statusFilter = document.getElementById('gmStatusFilter');
    const table = document.getElementById('gmGradesTable');
    const resultCount = document.getElementById('gmResultCount');
    const noMatchRow = document.getElementById('gmNoMatchRow');

    if (!searchInput || !statusFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-status]'));

    function filterRows() {
        const query = searchInput.value.trim().toLowerCase();
        const status = statusFilter.value;
        let visibleCount = 0;

        rows.forEach((row) => {
            const rowStatus = row.getAttribute('data-status') || '';
            const rowSearch = row.getAttribute('data-search') || '';

            const matchesStatus = !status || rowStatus === status;
            const matchesSearch = !query || rowSearch.includes(query);

            if (matchesStatus && matchesSearch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} record(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterRows);
    statusFilter.addEventListener('change', filterRows);
})();
</script>