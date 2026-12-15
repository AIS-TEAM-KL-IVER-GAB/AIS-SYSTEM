<?php
/**
 * @var array<int, array<string, mixed>>|null $assessments
 */

$assessments = isset($assessments) && is_array($assessments) ? $assessments : [];

function balanceMonitorEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function balanceStatusBadgeClass(string $status): string
{
    return match (strtoupper(trim($status))) {
        'PAID' => 'bm-status-paid',
        'PARTIAL' => 'bm-status-partial',
        default => 'bm-status-unpaid',
    };
}

$totalAssessment = 0.0;
$totalPaid = 0.0;
$totalBalance = 0.0;

$paidCount = 0;
$partialCount = 0;
$unpaidCount = 0;
$uniqueSections = [];

foreach ($assessments as $assessment) {
    $amt = (float) ($assessment['total_amount'] ?? 0);
    $paid = (float) ($assessment['total_paid'] ?? 0);
    $bal = (float) ($assessment['remaining_balance'] ?? 0);

    $totalAssessment += $amt;
    $totalPaid += $paid;
    $totalBalance += $bal;

    if ($bal <= 0) {
        $paidCount++;
    } elseif ($paid > 0) {
        $partialCount++;
    } else {
        $unpaidCount++;
    }

    $sec = trim((string) ($assessment['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }
}

ksort($uniqueSections);

$collectionRate = $totalAssessment > 0
    ? round(($totalPaid / $totalAssessment) * 100, 1)
    : null;

?>

<style>
    .bm-wrapper {
        --bm-surface: #ffffff;
        --bm-border: #e2e8f0;
        --bm-text: #0f172a;
        --bm-muted: #64748b;
        --bm-primary: #2563eb;
        --bm-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--bm-text);
        font-family: inherit;
    }

    /* Header Card */
    .bm-header-card {
        background: var(--bm-surface);
        border: 1px solid var(--bm-border);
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

    .bm-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .bm-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--bm-text);
    }

    .bm-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--bm-muted);
    }

    /* Buttons */
    .bm-btn {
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

    .bm-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .bm-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Summary Strip */
    .bm-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .bm-stat-card {
        background: var(--bm-surface);
        border: 1px solid var(--bm-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .bm-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--bm-muted);
    }

    .bm-stat-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        flex-wrap: wrap;
    }

    .bm-stat-value {
        font-size: 21px;
        font-weight: 700;
        color: var(--bm-text);
        font-variant-numeric: tabular-nums;
    }

    .bm-stat-pill {
        font-size: 11.5px;
        font-weight: 700;
        color: #15803d;
        background: #dcfce7;
        padding: 2px 7px;
        border-radius: 999px;
    }

    .bm-stat-subtext {
        font-size: 12px;
        color: var(--bm-muted);
    }

    /* Main Table Card */
    .bm-table-card {
        background: var(--bm-surface);
        border: 1px solid var(--bm-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .bm-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--bm-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .bm-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .bm-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 350px;
    }

    .bm-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .bm-input,
    .bm-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--bm-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .bm-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .bm-input:focus,
    .bm-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .bm-result-count {
        font-size: 12.5px;
        color: var(--bm-muted);
        white-space: nowrap;
    }

    /* Table */
    .bm-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .bm-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 880px;
        font-size: 13.5px;
    }

    .bm-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--bm-border);
        white-space: nowrap;
    }

    .bm-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--bm-text);
    }

    .bm-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .bm-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .bm-table tbody tr:last-child td {
        border-bottom: none;
    }

    .bm-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
        white-space: nowrap;
    }

    .bm-num-paid {
        font-weight: 700;
        color: #15803d;
    }

    .bm-num-balance {
        font-weight: 700;
        color: #b91c1c;
    }

    .bm-num-zero {
        color: #94a3b8;
    }

    /* Stacked Cell Info */
    .bm-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .bm-cell-secondary {
        font-size: 12px;
        color: var(--bm-muted);
        display: block;
        margin-top: 2px;
    }

    .bm-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    /* Status Badges & Progress Bar */
    .bm-status-cell {
        min-width: 125px;
    }

    .bm-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .bm-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .bm-status-paid {
        background: #dcfce7;
        color: #15803d;
    }

    .bm-status-partial {
        background: #fef3c7;
        color: #b45309;
    }

    .bm-status-unpaid {
        background: #fee2e2;
        color: #b91c1c;
    }

    .bm-progress-track {
        width: 100%;
        max-width: 120px;
        height: 5px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 6px;
    }

    .bm-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.2s ease;
    }

    .bm-progress-paid {
        background: #16a34a;
    }

    .bm-progress-partial {
        background: #d97706;
    }

    .bm-progress-unpaid {
        background: #dc2626;
    }

    /* Empty State */
    .bm-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--bm-muted);
    }

    .bm-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .bm-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--bm-text);
    }

    .bm-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .bm-wrapper {
            padding: 12px;
        }
        .bm-header-card {
            padding: 16px;
        }
    }
</style>

<div class="bm-wrapper">

    <!-- Header -->
    <div class="bm-header-card">
        <div>
            <div class="bm-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="bm-title">Balance Monitoring</h2>
            <p class="bm-subtitle">Track assessed fees, cumulative payments, and remaining balances across student accounts.</p>
        </div>

        <a href="/AIS/payments" class="bm-btn bm-btn-outline">
            &larr; Back to Payment Management
        </a>
    </div>

    <!-- Summary Strip -->
    <div class="bm-stats-grid">
        <div class="bm-stat-card">
            <span class="bm-stat-label">Total Assessment</span>
            <div class="bm-stat-row">
                <span class="bm-stat-value">
                    &#8369;<?= number_format($totalAssessment, 2) ?>
                </span>
            </div>
        </div>

        <div class="bm-stat-card">
            <span class="bm-stat-label">Total Paid</span>
            <div class="bm-stat-row">
                <span class="bm-stat-value" style="color:#15803d;">
                    &#8369;<?= number_format($totalPaid, 2) ?>
                </span>
                <?php if ($collectionRate !== null): ?>
                    <span class="bm-stat-pill"><?= $collectionRate ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="bm-stat-card">
            <span class="bm-stat-label">Total Outstanding Balance</span>
            <div class="bm-stat-row">
                <span class="bm-stat-value" style="color:#b91c1c;">
                    &#8369;<?= number_format($totalBalance, 2) ?>
                </span>
            </div>
        </div>

        <div class="bm-stat-card">
            <span class="bm-stat-label">Account Status Breakdown</span>
            <div class="bm-stat-row">
                <span class="bm-stat-value"><?= count($assessments) ?></span>
                <span class="bm-stat-subtext">
                    (<?= $paidCount ?> Paid &bull; <?= $partialCount + $unpaidCount ?> With Balance)
                </span>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bm-table-card">
        <?php if (empty($assessments)): ?>

            <div class="bm-empty">
                <div class="bm-empty-icon">&#128176;</div>
                <h3>No Balance Records Found</h3>
                <p>There are currently no student assessment balances to display.</p>
            </div>

        <?php else: ?>

            <!-- Instant Search & Filter Toolbar -->
            <div class="bm-toolbar">
                <div class="bm-filter-left">
                    <div class="bm-search-box">
                        <span class="bm-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="bmSearchInput"
                            class="bm-input bm-search-input"
                            placeholder="Search student name, ID, or section..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="bmStatusFilter" class="bm-select" aria-label="Filter by Payment Status">
                        <option value="">All Statuses</option>
                        <option value="PAID">Paid</option>
                        <option value="PARTIAL">Partial</option>
                        <option value="UNPAID">Unpaid</option>
                    </select>

                    <select id="bmSectionFilter" class="bm-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= balanceMonitorEscape($sec) ?>">
                                <?= balanceMonitorEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="bmResultCount" class="bm-result-count">
                    Showing <?= count($assessments) ?> record(s)
                </span>
            </div>

            <div class="bm-table-wrapper">
                <table class="bm-table" id="bmBalanceTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th class="bm-num">Total Assessment</th>
                            <th class="bm-num">Total Paid</th>
                            <th class="bm-num">Remaining Balance</th>
                            <th>Status &amp; Progress</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($assessments as $index => $assessment): ?>
                            <?php
                            $totalAmount = (float) ($assessment['total_amount'] ?? 0);
                            $paid = (float) ($assessment['total_paid'] ?? 0);
                            $balance = (float) ($assessment['remaining_balance'] ?? 0);

                            if ($balance <= 0) {
                                $status = 'PAID';
                            } elseif ($paid > 0) {
                                $status = 'PARTIAL';
                            } else {
                                $status = 'UNPAID';
                            }

                            $studentNumber = trim((string) ($assessment['student_number'] ?? ''));
                            $studentName = trim(
                                ($assessment['first_name'] ?? '') . ' ' .
                                ($assessment['last_name'] ?? '')
                            );
                            $sectionCode = trim((string) ($assessment['section_code'] ?? ''));

                            $pctPaid = $totalAmount > 0
                                ? min(100, max(0, round(($paid / $totalAmount) * 100)))
                                : ($balance <= 0 ? 100 : 0);

                            $progressClass = match ($status) {
                                'PAID' => 'bm-progress-paid',
                                'PARTIAL' => 'bm-progress-partial',
                                default => 'bm-progress-unpaid',
                            };

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $status
                            );
                            ?>

                            <tr
                                data-search="<?= balanceMonitorEscape($searchHaystack) ?>"
                                data-status="<?= balanceMonitorEscape($status) ?>"
                                data-section="<?= balanceMonitorEscape($sectionCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="bm-cell-primary">
                                        <?= balanceMonitorEscape($studentName) ?>
                                    </span>
                                    <span class="bm-cell-secondary">
                                        <?= balanceMonitorEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="bm-section-pill">
                                            <?= balanceMonitorEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="bm-num-zero">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="bm-num">
                                    &#8369;<?= number_format($totalAmount, 2) ?>
                                </td>

                                <td class="bm-num <?= $paid > 0 ? 'bm-num-paid' : 'bm-num-zero' ?>">
                                    &#8369;<?= number_format($paid, 2) ?>
                                </td>

                                <td class="bm-num <?= $balance > 0 ? 'bm-num-balance' : 'bm-num-zero' ?>">
                                    &#8369;<?= number_format($balance, 2) ?>
                                </td>

                                <td class="bm-status-cell">
                                    <span class="bm-badge <?= balanceStatusBadgeClass($status) ?>">
                                        <?= balanceMonitorEscape($status) ?>
                                    </span>

                                    <div
                                        class="bm-progress-track"
                                        title="<?= $pctPaid ?>% paid"
                                    >
                                        <div
                                            class="bm-progress-fill <?= $progressClass ?>"
                                            style="width: <?= $pctPaid ?>%;"
                                        ></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="bmNoMatchRow" style="display: none;">
                            <td colspan="7" class="bm-empty" style="padding: 32px;">
                                <strong>No matching student balance records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the active filters.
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
    const searchInput = document.getElementById('bmSearchInput');
    const statusFilter = document.getElementById('bmStatusFilter');
    const sectionFilter = document.getElementById('bmSectionFilter');
    const table = document.getElementById('bmBalanceTable');
    const resultCount = document.getElementById('bmResultCount');
    const noMatchRow = document.getElementById('bmNoMatchRow');

    if (!searchInput || !statusFilter || !sectionFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterBalances() {
        const query = searchInput.value.trim().toLowerCase();
        const status = statusFilter.value;
        const section = sectionFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowStatus = row.getAttribute('data-status') || '';
            const rowSection = row.getAttribute('data-section') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesStatus = !status || rowStatus === status;
            const matchesSection = !section || rowSection === section;

            if (matchesSearch && matchesStatus && matchesSection) {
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

    searchInput.addEventListener('input', filterBalances);
    statusFilter.addEventListener('change', filterBalances);
    sectionFilter.addEventListener('change', filterBalances);
});
</script>