<?php
/**
 * @var array<int, array<string, mixed>>|null $payments
 */

$payments = isset($payments) && is_array($payments) ? $payments : [];

function paymentHistoryEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Compute summary totals and extract unique filter values
$totalRecords = count($payments);
$totalAmountPaid = 0.0;
$uniqueSections = [];
$uniqueMethods = [];

foreach ($payments as $p) {
    $totalAmountPaid += (float) ($p['amount_paid'] ?? 0);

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

$averagePayment = $totalRecords > 0
    ? ($totalAmountPaid / $totalRecords)
    : 0.0;

?>

<style>
    .ph-wrapper {
        --ph-surface: #ffffff;
        --ph-border: #e2e8f0;
        --ph-text: #0f172a;
        --ph-muted: #64748b;
        --ph-primary: #2563eb;
        --ph-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--ph-text);
        font-family: inherit;
    }

    /* Header Card */
    .ph-header-card {
        background: var(--ph-surface);
        border: 1px solid var(--ph-border);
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

    .ph-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ph-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ph-text);
    }

    .ph-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ph-muted);
    }

    /* Buttons */
    .ph-btn {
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

    .ph-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ph-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .ph-btn-receipt {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .ph-btn-receipt:hover {
        background: #dbeafe;
        border-color: #93c5fd;
    }

    .ph-btn-sm {
        padding: 6px 11px;
        font-size: 12px;
        border-radius: 6px;
    }

    /* Summary Strip */
    .ph-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .ph-stat-card {
        background: var(--ph-surface);
        border: 1px solid var(--ph-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .ph-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--ph-muted);
    }

    .ph-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--ph-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .ph-table-card {
        background: var(--ph-surface);
        border: 1px solid var(--ph-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .ph-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--ph-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .ph-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .ph-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .ph-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ph-input,
    .ph-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--ph-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .ph-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .ph-input:focus,
    .ph-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ph-result-count {
        font-size: 12.5px;
        color: var(--ph-muted);
        white-space: nowrap;
    }

    /* Table */
    .ph-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .ph-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 820px;
        font-size: 13.5px;
    }

    .ph-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--ph-border);
        white-space: nowrap;
    }

    .ph-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--ph-text);
    }

    .ph-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .ph-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .ph-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ph-num {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .ph-amount {
        font-weight: 700;
        color: #15803d;
        font-size: 14px;
    }

    /* Stacked Cell Info */
    .ph-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .ph-cell-secondary {
        font-size: 12px;
        color: var(--ph-muted);
        display: block;
        margin-top: 2px;
    }

    .ph-receipt-code {
        font-weight: 700;
        color: #1e3a8a;
        white-space: nowrap;
    }

    .ph-section-pill {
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

    .ph-method-pill {
        display: inline-block;
        background: #f8fafc;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        white-space: nowrap;
    }

    /* Empty State */
    .ph-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--ph-muted);
    }

    .ph-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .ph-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--ph-text);
    }

    .ph-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .ph-wrapper {
            padding: 12px;
        }
        .ph-header-card {
            padding: 16px;
        }
    }
</style>

<div class="ph-wrapper">

    <!-- Header -->
    <div class="ph-header-card">
        <div>
            <div class="ph-eyebrow">Billing &amp; Cashiering</div>
            <h2 class="ph-title">Payment History</h2>
            <p class="ph-subtitle">Complete log of all recorded student payments and official receipts.</p>
        </div>

        <a href="/AIS/payments" class="ph-btn ph-btn-outline">
            &larr; Back to Payment Management
        </a>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($payments)): ?>
        <div class="ph-stats-grid">
            <div class="ph-stat-card">
                <span class="ph-stat-label">Total Recorded Payments</span>
                <span class="ph-stat-value"><?= $totalRecords ?></span>
            </div>

            <div class="ph-stat-card">
                <span class="ph-stat-label">Total Amount Paid</span>
                <span class="ph-stat-value" style="color:#15803d;">
                    &#8369;<?= number_format($totalAmountPaid, 2) ?>
                </span>
            </div>

            <div class="ph-stat-card">
                <span class="ph-stat-label">Average Payment</span>
                <span class="ph-stat-value" style="color:#1d4ed8;">
                    &#8369;<?= number_format($averagePayment, 2) ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="ph-table-card">
        <?php if (empty($payments)): ?>

            <div class="ph-empty">
                <div class="ph-empty-icon">&#129534;</div>
                <h3>No Payment History Found</h3>
                <p>No student payment transactions have been recorded yet.</p>
            </div>

        <?php else: ?>

            <!-- Search & Filter Toolbar -->
            <div class="ph-toolbar">
                <div class="ph-filter-left">
                    <div class="ph-search-box">
                        <span class="ph-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="phSearchInput"
                            class="ph-input ph-search-input"
                            placeholder="Search receipt #, student name, ID, or section..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="phMethodFilter" class="ph-select" aria-label="Filter by Payment Method">
                        <option value="">All Payment Methods</option>
                        <?php foreach ($uniqueMethods as $method): ?>
                            <option value="<?= paymentHistoryEscape($method) ?>">
                                <?= paymentHistoryEscape($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="phSectionFilter" class="ph-select" aria-label="Filter by Section">
                        <option value="">All Sections</option>
                        <?php foreach ($uniqueSections as $sec): ?>
                            <option value="<?= paymentHistoryEscape($sec) ?>">
                                <?= paymentHistoryEscape($sec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span id="phResultCount" class="ph-result-count">
                    Showing <?= $totalRecords ?> record(s)
                </span>
            </div>

            <div class="ph-table-wrapper">
                <table class="ph-table" id="phHistoryTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;">#</th>
                            <th>Receipt Number</th>
                            <th>Student</th>
                            <th>Section</th>
                            <th class="ph-num">Amount Paid</th>
                            <th>Payment Method</th>
                            <th>Payment Date</th>
                            <th style="width: 130px;">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($payments as $index => $payment): ?>
                            <?php
                            $paymentId = (int) ($payment['payment_id'] ?? 0);
                            $receiptNumber = trim((string) ($payment['receipt_number'] ?? ''));
                            $studentNumber = trim((string) ($payment['student_number'] ?? ''));
                            $studentName = trim((string) ($payment['student_name'] ?? ''));
                            $sectionCode = trim((string) ($payment['section_code'] ?? ''));
                            $amountPaid = (float) ($payment['amount_paid'] ?? 0);
                            $paymentMethod = trim((string) ($payment['payment_method'] ?? ''));

                            $rawDate = trim((string) ($payment['payment_date'] ?? ''));
                            $dateTs = $rawDate !== '' ? strtotime($rawDate) : false;

                            $searchHaystack = strtolower(
                                $receiptNumber . ' ' .
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $paymentMethod
                            );
                            ?>

                            <tr
                                data-search="<?= paymentHistoryEscape($searchHaystack) ?>"
                                data-method="<?= paymentHistoryEscape($paymentMethod) ?>"
                                data-section="<?= paymentHistoryEscape($sectionCode) ?>"
                            >
                                <td style="color:#64748b;font-weight:600;">
                                    <?= (int) $index + 1 ?>
                                </td>

                                <td>
                                    <span class="ph-receipt-code">
                                        <?= paymentHistoryEscape($receiptNumber !== '' ? $receiptNumber : 'Not Available') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="ph-cell-primary">
                                        <?= paymentHistoryEscape($studentName) ?>
                                    </span>
                                    <span class="ph-cell-secondary">
                                        <?= paymentHistoryEscape($studentNumber) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($sectionCode !== ''): ?>
                                        <span class="ph-section-pill">
                                            <?= paymentHistoryEscape($sectionCode) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="ph-num ph-amount">
                                    &#8369;<?= number_format($amountPaid, 2) ?>
                                </td>

                                <td>
                                    <?php if ($paymentMethod !== ''): ?>
                                        <span class="ph-method-pill">
                                            <?= paymentHistoryEscape($paymentMethod) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($dateTs !== false): ?>
                                        <span class="ph-cell-primary" style="font-size:13px;">
                                            <?= date('M d, Y', $dateTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">
                                            <?= paymentHistoryEscape($rawDate !== '' ? $rawDate : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a
                                        href="/AIS/payments/receipt?id=<?= $paymentId ?>"
                                        target="_blank"
                                        class="ph-btn ph-btn-receipt ph-btn-sm"
                                    >
                                        &#128424; Print Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="phNoMatchRow" style="display: none;">
                            <td colspan="8" class="ph-empty" style="padding: 32px;">
                                <strong>No matching payment history found.</strong>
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
    const searchInput = document.getElementById('phSearchInput');
    const methodFilter = document.getElementById('phMethodFilter');
    const sectionFilter = document.getElementById('phSectionFilter');
    const table = document.getElementById('phHistoryTable');
    const resultCount = document.getElementById('phResultCount');
    const noMatchRow = document.getElementById('phNoMatchRow');

    if (!searchInput || !methodFilter || !sectionFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterHistory() {
        const query = searchInput.value.trim().toLowerCase();
        const method = methodFilter.value;
        const section = sectionFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowMethod = row.getAttribute('data-method') || '';
            const rowSection = row.getAttribute('data-section') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesMethod = !method || rowMethod === method;
            const matchesSection = !section || rowSection === section;

            if (matchesSearch && matchesMethod && matchesSection) {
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

    searchInput.addEventListener('input', filterHistory);
    methodFilter.addEventListener('change', filterHistory);
    sectionFilter.addEventListener('change', filterHistory);
});
</script>