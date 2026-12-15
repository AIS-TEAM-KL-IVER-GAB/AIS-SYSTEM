<?php
/** @var string|null $title */
/** @var array $payments */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$money = fn($n) => number_format((float) $n, 2, '.', ',');

$payments = is_array($payments ?? null) ? $payments : [];
$flashSuccess = $flashSuccess ?? ($_SESSION['flash_success'] ?? null);
$flashError = $flashError ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$totalTransactions = count($payments);
$totalAmountPaid = 0.0;
$verifiedCount = 0;

foreach ($payments as $row) {
    $amtRaw = $row['amount_paid']
        ?? $row['payment_amount']
        ?? $row['amount']
        ?? 0;
    if (is_numeric($amtRaw)) {
        $totalAmountPaid += (float) $amtRaw;
    }

    $st = strtolower(trim((string) ($row['status'] ?? $row['payment_status'] ?? '')));
    if (
        str_contains($st, 'paid') ||
        str_contains($st, 'posted') ||
        str_contains($st, 'verified') ||
        str_contains($st, 'confirmed') ||
        str_contains($st, 'completed') ||
        $st === ''
    ) {
        $verifiedCount++;
    }
}
?>

<style>
.ais-ccs-banner {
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

.ais-ccs-banner-eyebrow {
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

.ais-ccs-banner h1 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-ccs-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
}

.ais-ccs-banner-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.ais-ccs-btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.35);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease;
}

.ais-ccs-btn-ghost:hover {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

.ais-ccs-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}

.ais-ccs-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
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
}

.ais-ccs-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 22px;
}

.ais-ccs-card-title {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}

.ais-num-right {
    text-align: right;
    white-space: nowrap;
}
</style>

<section class="ais-page" aria-labelledby="student-payments-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-payments-heading"><?= $e($title ?? 'My Payments') ?></h1>
            <p>View your payment transactions, official receipts, payment methods, and status</p>
        </div>
        <div class="ais-ccs-banner-actions">
            <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
            <a href="/student-portal/assessment" class="ais-ccs-btn-ghost">My Assessment</a>
        </div>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= $e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="ais-ccs-stats-grid">
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Payment Transactions</div>
            <div class="ais-ccs-stat-value"><?= $e($totalTransactions) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Total Amount Paid</div>
            <div class="ais-ccs-stat-value">&#8369;<?= $e($money($totalAmountPaid)) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Posted / Recorded</div>
            <div class="ais-ccs-stat-value"><?= $e($verifiedCount) ?></div>
        </div>
    </div>

    <div class="ais-ccs-card">
        <h2 class="ais-ccs-card-title">Payment History</h2>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">OR / Reference No.</th>
                        <th scope="col">Academic Term</th>
                        <th scope="col">Payment Method</th>
                        <th scope="col" class="ais-num-right">Amount</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($payments)): ?>
                        <?php foreach ($payments as $row): ?>
                            <?php
                            $payDate = trim((string) (
                                $row['payment_date']
                                ?? $row['date_paid']
                                ?? $row['created_at']
                                ?? ''
                            ));
                            $refNo = trim((string) (
                                $row['or_number']
                                ?? $row['receipt_number']
                                ?? $row['reference_no']
                                ?? $row['payment_reference']
                                ?? ''
                            ));

                            $termLabel = trim((string) ($row['term_label'] ?? ''));
                            if ($termLabel === '') {
                                $sy = trim((string) ($row['school_year'] ?? ''));
                                $sem = trim((string) ($row['semester_name'] ?? ''));
                                $termLabel = trim("{$sy}, {$sem}", ', ');
                            }

                            $methodRaw = trim((string) (
                                $row['payment_method']
                                ?? $row['method']
                                ?? $row['channel']
                                ?? 'Cashier / Over-the-Counter'
                            ));
                            $methodLabel = ucwords(str_replace(['_', '-'], ' ', strtolower($methodRaw)));

                            $amtRaw = $row['amount_paid']
                                ?? $row['payment_amount']
                                ?? $row['amount']
                                ?? 0;
                            $amtVal = is_numeric($amtRaw) ? (float) $amtRaw : 0.0;

                            $statusRaw = trim((string) ($row['status'] ?? $row['payment_status'] ?? 'Posted'));
                            $statusLabel = $statusRaw !== ''
                                ? ucwords(str_replace(['_', '-'], ' ', strtolower($statusRaw)))
                                : 'Posted';

                            $stLower = strtolower($statusLabel);
                            $badgeClass = match (true) {
                                str_contains($stLower, 'paid'),
                                str_contains($stLower, 'posted'),
                                str_contains($stLower, 'verif'),
                                str_contains($stLower, 'confirm'),
                                str_contains($stLower, 'complet') => 'status-active',
                                str_contains($stLower, 'pend'),
                                str_contains($stLower, 'process') => 'status-pending',
                                default => 'status-inactive',
                            };
                            ?>
                            <tr>
                                <td><?= $e($payDate !== '' ? $payDate : '—') ?></td>
                                <td><span class="code-badge"><?= $e($refNo !== '' ? $refNo : 'N/A') ?></span></td>
                                <td><?= $e($termLabel !== '' ? $termLabel : '—') ?></td>
                                <td><?= $e($methodLabel) ?></td>
                                <td class="ais-num-right"><strong>&#8369;<?= $e($money($amtVal)) ?></strong></td>
                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-cell">No payment records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>