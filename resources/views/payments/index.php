<?php
/**
 * @var array<int, array<string, mixed>>|null $payments
 */

$payments = isset($payments) && is_array($payments) ? $payments : [];
$csrfToken = \Csrf::token();

function paymentIndexEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function paymentStatusBadgeClass(string $status): string
{
    return match (strtoupper(trim($status))) {
        'PAID' => 'pm-status-paid',
        'PARTIAL' => 'pm-status-partial',
        default => 'pm-status-unpaid',
    };
}

// Compute summary totals and extract unique filter values
$totalTransactions = count($payments);
$totalCollected = 0.0;
$paidCount = 0;
$partialCount = 0;
$unpaidCount = 0;

$uniqueSections = [];
$uniqueMethods = [];

foreach ($payments as $p) {
    $totalCollected += (float) ($p['amount_paid'] ?? 0);

    $st = strtoupper(trim((string) ($p['payment_status'] ?? 'UNPAID')));
    if ($st === 'PAID') {
        $paidCount++;
    } elseif ($st === 'PARTIAL') {
        $partialCount++;
    } else {
        $unpaidCount++;
    }

    $sec = trim((string) ($p['section_code'] ?? ''));
    if ($sec !== '') {
        $uniqueSections[$sec] = $sec;
    }

    $method = trim((string) ($p['payment_method'] ?? ''));
    if ($method !== '') {
        $uniqueMethods[$method] = $method;
    }
}

ksort($uniqueSections);
ksort($uniqueMethods);

?>

<style>
    .pm-wrapper {
        --pm-surface: #ffffff;
        --pm-border: #e2e8f0;
        --pm-text: #0f172a;
        --pm-muted: #64748b;
        --pm-primary: #2563eb;
        --pm-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--pm-text);
        font-family: inherit;
    }

    /* Header Card */
    .pm-header-card {
        background: var(--pm-surface);
        border: 1px solid var(--pm-border);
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

    .pm-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .pm-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--pm-text);
    }

    .pm-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--pm-muted);
    }

    /* Buttons */
    .pm-btn {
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

    .pm-btn-primary {
        background: var(--pm-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .pm-btn-primary:hover {
        background: var(--pm-primary-hover);
    }

    .pm-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .pm-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .pm-btn-receipt {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .pm-btn-receipt:hover {
        background: #dbeafe;
        border-color: #93c5fd;
    }

    .pm-btn-sm {
        padding: 5px 9px;
        font-size: 11.5px;
        border-radius: 6px;
    }

    .pm-btn-delete {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .pm-btn-delete:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    /* Summary Strip */
    .pm-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .pm-stat-card {
        background: var(--pm-surface);
        border: 1px solid var(--pm-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .pm-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--pm-muted);
    }

    .pm-stat-value {
        font-size: 21px;
        font-weight: 700;
        color: var(--pm-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .pm-table-card {
        background: var(--pm-surface);
        border: 1px solid var(--pm-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .pm-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--pm-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .pm-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .pm-search-box {
        position: relative;
        flex: 1 1 240px;
        max-width: 340px;
    }

    .pm-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .pm-input,
    .pm-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--pm-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .pm-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .pm-input:focus,
    .pm-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .pm-result-count {
        font-size: 12.5px;
        color: var(--pm-muted);
        white-space: nowrap;
    }

    /* Table */
    .pm-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .pm-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1260px;
        font-size: 13px;
    }

    .pm-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 11px 12px;
        text-align: left;
        border-bottom: 1px solid var(--pm-border);
        white-space: nowrap;
    }

    .pm-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--pm-text);
    }

    .pm-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .pm-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .pm-table tbody tr:last-child td {
        border-bottom: none;
    }

    .pm-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
        white-space: nowrap;
    }

    .pm-num-strong {
        font-weight: 700;
        color: #0f172a;
    }

    .pm-num-applied {
        font-weight: 700;
        color: #15803d;
    }

    .pm-num-balance {
        font-weight: 700;
        color: #b91c1c;
    }

    .pm-num-zero {
        color: #94a3b8;
    }

    /* Stacked Cell Info */
    .pm-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .pm-cell-secondary {
        font-size: 11.5px;
        color: var(--pm-muted);
        display: block;
        margin-top: 2px;
    }

    .pm-receipt-code {
        font-weight: 700;
        color: #1e3a8a;
        display: block;
        white-space: nowrap;
    }

    .pm-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 11.5px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    /* Payment Status Badges */
    .pm-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .pm-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .pm-status-paid {
        background: #dcfce7;
        color: #15803d;
    }

    .pm-status-partial {
        background: #fef3c7;
        color: #b45309;
    }

    .pm-status-unpaid {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Sticky Actions Column */
    .pm-col-actions {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.03);
    }

    .pm-table th.pm-col-actions {
        background: #f8fafc;
        z-index: 2;
    }

    .pm-table tbody tr:hover .pm-col-actions {
        background: #f8fafc;
    }

    .pm-row-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 5px;
        align-items: center;
    }

    .pm-row-actions form {
        display: inline-flex;
        margin: 0;
    }

    /* Empty State */
    .pm-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--pm-muted);
    }

    .pm-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .pm-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--pm-text);
    }

    .pm-empty p {
        margin: 0 0 16px;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .pm-wrapper {
            padding: 12px;
        }
        .pm-header-card {
            padding: 16px;
        }
    }
</style>

<div class="pm-wrapper">

    <!-- Header -->
    <div class="pm-header-card">
        <div>
            <div class="pm-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="pm-title">Payment Management</h2>
            <p class="pm-subtitle">Record student payments, generate official receipts, and track remaining balances.</p>
        </div>

        <a href="/AIS/payments/create" class="pm-btn pm-btn-primary">
            + Create New Payment
        </a>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($payments)): ?>
        <div class="pm-stats-grid">
            <div class="pm-stat-card">
                <span class="pm-stat-label">Total Transactions</span>
                <span class="pm-stat-value"><?= $totalTransactions ?></span>
            </div>

            <div class="pm-stat-card">
                <span class="pm-stat-label">Total Amount Collected</span>
                <span class="pm-stat-value" style="color:#15803d;">
                    &#8369;<?= number_format($totalCollected, 2) ?>
                </span>
            </div>

            <div class="pm-stat-card">
                <span class="pm-stat-label">Fully Paid</span>
                <span class="pm-stat-value" style="color:#15803d;">
                    <?= $paidCount ?>
                </span>
            </div>

            <div class="pm-stat-card">
                <span class="pm-stat-label">Partial / Unpaid</span>
                <span class="pm-stat-value" style="color:#b45309;">
                    <?= $partialCount + $unpaidCount ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="pm-table-card">
        <?php if (empty($payments)): ?>

            <div class="pm-empty">
                <div class="pm-empty-icon">&#129534;</div>
                <h3>No Payment Records Found</h3>
                <p>Record a new student payment transaction to generate an official receipt.</p>
                <a href="/AIS/payments/create" class="pm-btn pm-btn-primary">
                    + Create New Payment
                </a>
            </div>

        <?php else: ?>

            <!-- Search & Filter Toolbar -->
            <div class="pm-toolbar">
                <div class="pm-filter-left">
                    <div class="pm-search-box">
                        <span class="pm-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="pmSearchInput"
                            class="pm-input pm-search-input"
                            placeholder="Search receipt #, student, ID, section, or ref..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="pmStatusFilter" class="pm-select" aria-label="Filter by Payment Status">
                        <option value="">All Statuses</option>
                        <option value="PAID">Paid</option>
                        <option value="PARTIAL">Partial</option>
                        <option value="UNPAID">Unpaid</option>
                    </select>

                    <select id="pmMethodFilter" class="pm-select" aria-label="Filter by Payment Method">
                        <option value="">All Methods</option>
                        <?php foreach ($uniqueMethods as $method): ?>
                            <option value="<?= paymentIndexEscape($method) ?>">
                                <?= paymentIndexEscape($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="pmSectionFilter" class="pm-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= paymentIndexEscape($sec) ?>">
                                <?= paymentIndexEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="pmResultCount" class="pm-result-count">
                    Showing <?= $totalTransactions ?> record(s)
                </span>
            </div>

            <div class="pm-table-wrapper">
                <table class="pm-table" id="pmPaymentsTable">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Receipt / Assessment</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th class="pm-num">Total Assessment</th>
                            <th class="pm-num">Amount Applied</th>
                            <th class="pm-num">Cash Received</th>
                            <th class="pm-num">Change</th>
                            <th class="pm-num">Total Paid</th>
                            <th class="pm-num">Balance</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Method / Ref</th>
                            <th class="pm-col-actions">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($payments as $index => $payment): ?>
                            <?php
                            $paymentId = (int) ($payment['payment_id'] ?? 0);
                            $assessmentId = (int) ($payment['assessment_id'] ?? 0);

                            $studentNumber = trim((string) ($payment['student_number'] ?? ''));
                            $studentName = trim(
                                ($payment['first_name'] ?? '') . ' ' .
                                ($payment['last_name'] ?? '')
                            );
                            $sectionCode = trim((string) ($payment['section_code'] ?? ''));
                            $receiptNumber = trim((string) ($payment['receipt_number'] ?? ''));

                            $totalAmount = (float) ($payment['total_amount'] ?? 0);
                            $amountPaid = (float) ($payment['amount_paid'] ?? 0);
                            $cashReceived = (float) ($payment['cash_received'] ?? 0);
                            $changeAmount = (float) ($payment['change_amount'] ?? 0);
                            $totalPaid = (float) ($payment['total_paid'] ?? 0);
                            $remainingBalance = (float) ($payment['remaining_balance'] ?? 0);

                            $rawStatus = strtoupper(trim((string) ($payment['payment_status'] ?? 'UNPAID')));
                            $statusDisplay = in_array($rawStatus, ['PAID', 'PARTIAL', 'UNPAID'], true)
                                ? $rawStatus
                                : 'UNPAID';

                            $paymentMethod = trim((string) ($payment['payment_method'] ?? ''));
                            $paymentRef = trim((string) ($payment['payment_reference'] ?? ''));

                            $rawDate = trim((string) ($payment['payment_date'] ?? ''));
                            $dateTs = $rawDate !== '' ? strtotime($rawDate) : false;

                            $searchHaystack = strtolower(
                                $receiptNumber . ' ' .
                                $assessmentId . ' ' .
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $paymentMethod . ' ' .
                                $paymentRef
                            );
                            ?>

                            <tr
                                data-search="<?= paymentIndexEscape($searchHaystack) ?>"
                                data-status="<?= paymentIndexEscape($statusDisplay) ?>"
                                data-method="<?= paymentIndexEscape($paymentMethod) ?>"
                                data-section="<?= paymentIndexEscape($sectionCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="pm-receipt-code">
                                        <?= paymentIndexEscape($receiptNumber !== '' ? $receiptNumber : 'Not Available') ?>
                                    </span>
                                    <span class="pm-cell-secondary">
                                        Assessment #<?= $assessmentId ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="pm-cell-primary">
                                        <?= paymentIndexEscape($studentName) ?>
                                    </span>
                                    <span class="pm-cell-secondary">
                                        <?= paymentIndexEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="pm-section-pill">
                                            <?= paymentIndexEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="pm-num-zero">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="pm-num">
                                    &#8369;<?= number_format($totalAmount, 2) ?>
                                </td>

                                <td class="pm-num pm-num-applied">
                                    &#8369;<?= number_format($amountPaid, 2) ?>
                                </td>

                                <td class="pm-num">
                                    &#8369;<?= number_format($cashReceived, 2) ?>
                                </td>

                                <td class="pm-num <?= $changeAmount <= 0 ? 'pm-num-zero' : '' ?>">
                                    &#8369;<?= number_format($changeAmount, 2) ?>
                                </td>

                                <td class="pm-num pm-num-strong">
                                    &#8369;<?= number_format($totalPaid, 2) ?>
                                </td>

                                <td class="pm-num <?= $remainingBalance > 0 ? 'pm-num-balance' : 'pm-num-zero' ?>">
                                    &#8369;<?= number_format($remainingBalance, 2) ?>
                                </td>

                                <td>
                                    <span class="pm-badge <?= paymentStatusBadgeClass($statusDisplay) ?>">
                                        <?= paymentIndexEscape($statusDisplay) ?>
                                    </span>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($dateTs !== false): ?>
                                        <span class="pm-cell-primary" style="font-size:12.5px;">
                                            <?= date('M d, Y', $dateTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="pm-num-zero">
                                            <?= paymentIndexEscape($rawDate !== '' ? $rawDate : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="pm-cell-primary" style="font-size:12.5px;">
                                        <?= paymentIndexEscape($paymentMethod !== '' ? $paymentMethod : '—') ?>
                                    </span>
                                    <?php if ($paymentRef !== ''): ?>
                                        <span class="pm-cell-secondary">
                                            Ref: <?= paymentIndexEscape($paymentRef) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="pm-col-actions">
                                    <div class="pm-row-actions">
                                        <a
                                            href="/AIS/payments/receipt?id=<?= $paymentId ?>"
                                            target="_blank"
                                            class="pm-btn pm-btn-receipt pm-btn-sm"
                                            title="Print Official Receipt"
                                        >
                                            Receipt
                                        </a>

                                        <a
                                            href="/AIS/payments/edit?id=<?= $paymentId ?>"
                                            class="pm-btn pm-btn-outline pm-btn-sm"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/payments/delete"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this payment?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= paymentIndexEscape($csrfToken) ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="payment_id"
                                                value="<?= $paymentId ?>"
                                            >
                                            <button
                                                type="submit"
                                                class="pm-btn pm-btn-delete pm-btn-sm"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="pmNoMatchRow" style="display: none;">
                            <td colspan="14" class="pm-empty" style="padding: 32px;">
                                <strong>No matching payment records found.</strong>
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
    const searchInput = document.getElementById('pmSearchInput');
    const statusFilter = document.getElementById('pmStatusFilter');
    const methodFilter = document.getElementById('pmMethodFilter');
    const sectionFilter = document.getElementById('pmSectionFilter');
    const table = document.getElementById('pmPaymentsTable');
    const resultCount = document.getElementById('pmResultCount');
    const noMatchRow = document.getElementById('pmNoMatchRow');

    if (!searchInput || !statusFilter || !methodFilter || !sectionFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterPayments() {
        const query = searchInput.value.trim().toLowerCase();
        const status = statusFilter.value;
        const method = methodFilter.value;
        const section = sectionFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowStatus = row.getAttribute('data-status') || '';
            const rowMethod = row.getAttribute('data-method') || '';
            const rowSection = row.getAttribute('data-section') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesStatus = !status || rowStatus === status;
            const matchesMethod = !method || rowMethod === method;
            const matchesSection = !section || rowSection === section;

            if (matchesSearch && matchesStatus && matchesMethod && matchesSection) {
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

    searchInput.addEventListener('input', filterPayments);
    statusFilter.addEventListener('change', filterPayments);
    methodFilter.addEventListener('change', filterPayments);
    sectionFilter.addEventListener('change', filterPayments);
});
</script>