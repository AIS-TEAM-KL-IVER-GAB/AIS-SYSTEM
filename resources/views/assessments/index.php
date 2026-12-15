<?php
/**
 * @var array<int, array<string, mixed>>|null $assessments
 */

$assessments = isset($assessments) && is_array($assessments) ? $assessments : [];
$csrfToken = \Csrf::token();

function assessmentIndexEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Compute summary totals and extract unique sections for filtering
$totalAssessments = count($assessments);
$totalAssessedAmount = 0.0;
$uniqueSections = [];

foreach ($assessments as $item) {
    $totalAssessedAmount += (float) ($item['total_amount'] ?? 0);

    $sec = trim((string) ($item['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }
}

ksort($uniqueSections);
$averageAssessedAmount = $totalAssessments > 0
    ? ($totalAssessedAmount / $totalAssessments)
    : 0.0;

?>

<style>
    .af-wrapper {
        --af-surface: #ffffff;
        --af-border: #e2e8f0;
        --af-text: #0f172a;
        --af-muted: #64748b;
        --af-primary: #2563eb;
        --af-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--af-text);
        font-family: inherit;
    }

    /* Header Card */
    .af-header-card {
        background: var(--af-surface);
        border: 1px solid var(--af-border);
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

    .af-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .af-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--af-text);
    }

    .af-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--af-muted);
    }

    /* Buttons */
    .af-btn {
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

    .af-btn-primary {
        background: var(--af-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .af-btn-primary:hover {
        background: var(--af-primary-hover);
    }

    .af-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .af-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .af-btn-sm {
        padding: 6px 10px;
        font-size: 12px;
        border-radius: 6px;
    }

    .af-btn-delete {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .af-btn-delete:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    /* Summary Strip */
    .af-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .af-stat-card {
        background: var(--af-surface);
        border: 1px solid var(--af-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .af-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--af-muted);
    }

    .af-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--af-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .af-table-card {
        background: var(--af-surface);
        border: 1px solid var(--af-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .af-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--af-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .af-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .af-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .af-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .af-input,
    .af-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--af-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .af-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .af-input:focus,
    .af-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .af-result-count {
        font-size: 12.5px;
        color: var(--af-muted);
        white-space: nowrap;
    }

    /* Table */
    .af-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .af-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 920px;
        font-size: 13.5px;
    }

    .af-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--af-border);
        white-space: nowrap;
    }

    .af-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--af-text);
    }

    .af-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .af-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .af-table tbody tr:last-child td {
        border-bottom: none;
    }

    .af-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
    }

    .af-amount {
        font-weight: 700;
        color: #0f172a;
        font-size: 14px;
    }

    /* Stacked Cell Info */
    .af-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .af-cell-secondary {
        font-size: 12px;
        color: var(--af-muted);
        display: block;
        margin-top: 2px;
    }

    .af-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
    }

    .af-enroll-pill {
        display: inline-block;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        font-variant-numeric: tabular-nums;
    }

    .af-remarks-text {
        color: #334155;
        max-width: 240px;
        display: block;
    }

    .af-remarks-empty {
        color: #94a3b8;
        font-style: italic;
        font-size: 12.5px;
    }

    /* Sticky Actions Column */
    .af-col-actions {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.03);
    }

    .af-table th.af-col-actions {
        background: #f8fafc;
        z-index: 2;
    }

    .af-table tbody tr:hover .af-col-actions {
        background: #f8fafc;
    }

    .af-row-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        align-items: center;
    }

    .af-row-actions form {
        display: inline-flex;
        margin: 0;
    }

    /* Empty State */
    .af-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--af-muted);
    }

    .af-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .af-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--af-text);
    }

    .af-empty p {
        margin: 0 0 16px;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .af-wrapper {
            padding: 12px;
        }
        .af-header-card {
            padding: 16px;
        }
    }
</style>

<div class="af-wrapper">

    <!-- Header -->
    <div class="af-header-card">
        <div>
            <div class="af-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="af-title">Assessment of Fees</h2>
            <p class="af-subtitle">Manage student fee assessments and monitor total assessed balances.</p>
        </div>

        <a href="/AIS/assessments/create" class="af-btn af-btn-primary">
            + Create New Assessment
        </a>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($assessments)): ?>
        <div class="af-stats-grid">
            <div class="af-stat-card">
                <span class="af-stat-label">Total Assessments</span>
                <span class="af-stat-value"><?= $totalAssessments ?></span>
            </div>

            <div class="af-stat-card">
                <span class="af-stat-label">Total Assessed Amount</span>
                <span class="af-stat-value" style="color:#15803d;">
                    &#8369;<?= number_format($totalAssessedAmount, 2) ?>
                </span>
            </div>

            <div class="af-stat-card">
                <span class="af-stat-label">Average Assessment</span>
                <span class="af-stat-value" style="color:#1d4ed8;">
                    &#8369;<?= number_format($averageAssessedAmount, 2) ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="af-table-card">
        <?php if (empty($assessments)): ?>

            <div class="af-empty">
                <div class="af-empty-icon">&#128179;</div>
                <h3>No Assessment Records Found</h3>
                <p>Get started by creating a fee assessment for an enrolled student.</p>
                <a href="/AIS/assessments/create" class="af-btn af-btn-primary">
                    + Create New Assessment
                </a>
            </div>

        <?php else: ?>

            <!-- Instant Search & Section Filter Toolbar -->
            <div class="af-toolbar">
                <div class="af-filter-left">
                    <div class="af-search-box">
                        <span class="af-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="afSearchInput"
                            class="af-input af-search-input"
                            placeholder="Search student, ID, section, enrollment #, or remarks..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="afSectionFilter" class="af-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= assessmentIndexEscape($sec) ?>">
                                <?= assessmentIndexEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="afResultCount" class="af-result-count">
                    Showing <?= $totalAssessments ?> record(s)
                </span>
            </div>

            <div class="af-table-wrapper">
                <table class="af-table" id="afAssessmentsTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th>Enrollment ID</th>
                            <th class="af-num">Total Amount</th>
                            <th>Assessment Date</th>
                            <th>Remarks</th>
                            <th class="af-col-actions">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($assessments as $index => $assessment): ?>
                            <?php
                            $assessmentId = (int) ($assessment['assessment_id'] ?? 0);
                            $enrollmentId = (int) ($assessment['enrollment_id'] ?? 0);
                            $studentNumber = trim((string) ($assessment['student_number'] ?? ''));
                            $studentName = trim(
                                ($assessment['first_name'] ?? '') . ' ' .
                                ($assessment['last_name'] ?? '')
                            );
                            $sectionCode = trim((string) ($assessment['section_code'] ?? ''));
                            $totalAmount = (float) ($assessment['total_amount'] ?? 0);
                            $remarks = trim((string) ($assessment['remarks'] ?? ''));

                            $rawDate = trim((string) ($assessment['assessment_date'] ?? ''));
                            $dateTs = $rawDate !== '' ? strtotime($rawDate) : false;

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $enrollmentId . ' ' .
                                $remarks
                            );
                            ?>

                            <tr
                                data-search="<?= assessmentIndexEscape($searchHaystack) ?>"
                                data-section="<?= assessmentIndexEscape($sectionCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="af-cell-primary">
                                        <?= assessmentIndexEscape($studentName) ?>
                                    </span>
                                    <span class="af-cell-secondary">
                                        <?= assessmentIndexEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="af-section-pill">
                                            <?= assessmentIndexEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="af-remarks-empty">—</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="af-enroll-pill">
                                        #<?= $enrollmentId ?>
                                    </span>
                                </td>

                                <td class="af-num af-amount">
                                    &#8369;<?= number_format($totalAmount, 2) ?>
                                </td>

                                <td>
                                    <?php if ($dateTs !== false): ?>
                                        <span class="af-cell-primary" style="font-size:13px;">
                                            <?= date('M d, Y', $dateTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="af-remarks-empty">
                                            <?= assessmentIndexEscape($rawDate !== '' ? $rawDate : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($remarks !== ''): ?>
                                        <span class="af-remarks-text">
                                            <?= assessmentIndexEscape($remarks) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="af-remarks-empty">No remarks</span>
                                    <?php endif; ?>
                                </td>

                                <td class="af-col-actions">
                                    <div class="af-row-actions">
                                        <a
                                            href="/AIS/assessments/edit?id=<?= $assessmentId ?>"
                                            class="af-btn af-btn-outline af-btn-sm"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/assessments/delete?id=<?= $assessmentId ?>"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this assessment?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= assessmentIndexEscape($csrfToken) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="af-btn af-btn-delete af-btn-sm"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="afNoMatchRow" style="display: none;">
                            <td colspan="8" class="af-empty" style="padding: 32px;">
                                <strong>No matching assessment records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the section filter.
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
    const searchInput = document.getElementById('afSearchInput');
    const sectionFilter = document.getElementById('afSectionFilter');
    const table = document.getElementById('afAssessmentsTable');
    const resultCount = document.getElementById('afResultCount');
    const noMatchRow = document.getElementById('afNoMatchRow');

    if (!searchInput || !sectionFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterAssessments() {
        const query = searchInput.value.trim().toLowerCase();
        const section = sectionFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowSection = row.getAttribute('data-section') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesSection = !section || rowSection === section;

            if (matchesSearch && matchesSection) {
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

    searchInput.addEventListener('input', filterAssessments);
    sectionFilter.addEventListener('change', filterAssessments);
});
</script>