<?php
/** @var string|null $title */
/** @var array $assessments */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$money = fn($n) => number_format((float) $n, 2, '.', ',');

$assessments = is_array($assessments ?? null) ? $assessments : [];
$flashSuccess = $flashSuccess ?? ($_SESSION['flash_success'] ?? null);
$flashError = $flashError ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$totalAssessed = 0.0;
$totalPaid = 0.0;
$totalBalance = 0.0;

foreach ($assessments as $row) {
    $assessedRaw = $row['total_assessment']
        ?? $row['total_amount']
        ?? $row['assessed_amount']
        ?? $row['amount']
        ?? 0;
    $paidRaw = $row['total_paid']
        ?? $row['amount_paid']
        ?? $row['paid_amount']
        ?? 0;
    $balanceRaw = $row['balance']
        ?? $row['remaining_balance']
        ?? $row['balance_due']
        ?? null;

    $assessedVal = is_numeric($assessedRaw) ? (float) $assessedRaw : 0.0;
    $paidVal = is_numeric($paidRaw) ? (float) $paidRaw : 0.0;
    $balVal = ($balanceRaw !== null && is_numeric($balanceRaw))
        ? (float) $balanceRaw
        : max(0.0, $assessedVal - $paidVal);

    $totalAssessed += $assessedVal;
    $totalPaid += $paidVal;
    $totalBalance += $balVal;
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

<section class="ais-page" aria-labelledby="student-assessment-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-assessment-heading"><?= $e($title ?? 'My Assessment') ?></h1>
            <p>View your tuition assessment breakdown, payments credited, and remaining balance</p>
        </div>
        <div class="ais-ccs-banner-actions">
            <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
            <a href="/student-portal/payments" class="ais-ccs-btn-ghost">My Payments</a>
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
            <div class="ais-ccs-stat-label">Total Assessed</div>
            <div class="ais-ccs-stat-value">&#8369;<?= $e($money($totalAssessed)) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Total Paid</div>
            <div class="ais-ccs-stat-value">&#8369;<?= $e($money($totalPaid)) ?></div>
        </div>
        <div class="ais-ccs-stat-card">
            <div class="ais-ccs-stat-label">Remaining Balance</div>
            <div class="ais-ccs-stat-value">&#8369;<?= $e($money($totalBalance)) ?></div>
        </div>
    </div>

    <div class="ais-ccs-card">
        <h2 class="ais-ccs-card-title">Tuition &amp; Fee Assessments</h2>

        <div class="ais-table-wrap">
            <table class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Academic Term</th>
                        <th scope="col">Assessment / Fee Details</th>
                        <th scope="col" class="ais-num-right">Assessed Amount</th>
                        <th scope="col" class="ais-num-right">Paid Amount</th>
                        <th scope="col" class="ais-num-right">Balance</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($assessments)): ?>
                        <?php foreach ($assessments as $row): ?>
                            <?php
                            $termLabel = trim((string) ($row['term_label'] ?? ''));
                            if ($termLabel === '') {
                                $sy = trim((string) ($row['school_year'] ?? ''));
                                $sem = trim((string) ($row['semester_name'] ?? ''));
                                $termLabel = trim("{$sy}, {$sem}", ', ');
                            }

                            $feeTitle = trim((string) (
                                $row['assessment_name']
                                ?? $row['description']
                                ?? $row['fee_type']
                                ?? $row['reference_no']
                                ?? 'Term Assessment'
                            ));

                            $assessedRaw = $row['total_assessment']
                                ?? $row['total_amount']
                                ?? $row['assessed_amount']
                                ?? $row['amount']
                                ?? 0;
                            $paidRaw = $row['total_paid']
                                ?? $row['amount_paid']
                                ?? $row['paid_amount']
                                ?? 0;
                            $balanceRaw = $row['balance']
                                ?? $row['remaining_balance']
                                ?? $row['balance_due']
                                ?? null;

                            $assessedVal = is_numeric($assessedRaw) ? (float) $assessedRaw : 0.0;
                            $paidVal = is_numeric($paidRaw) ? (float) $paidRaw : 0.0;
                            $balVal = ($balanceRaw !== null && is_numeric($balanceRaw))
                                ? (float) $balanceRaw
                                : max(0.0, $assessedVal - $paidVal);

                            $statusRaw = trim((string) ($row['status'] ?? $row['payment_status'] ?? ''));
                            if ($statusRaw === '') {
                                if ($balVal <= 0.009 && $assessedVal > 0) {
                                    $statusRaw = 'Paid';
                                } elseif ($paidVal > 0) {
                                    $statusRaw = 'Partial';
                                } else {
                                    $statusRaw = 'Unpaid';
                                }
                            } else {
                                $statusRaw = ucwords(str_replace('_', ' ', strtolower($statusRaw)));
                            }

                            $stLower = strtolower($statusRaw);
                            $badgeClass = match (true) {
                                str_contains($stLower, 'paid') && !str_contains($stLower, 'unpaid') && !str_contains($stLower, 'partial') => 'status-active',
                                str_contains($stLower, 'partial'),
                                str_contains($stLower, 'pending') => 'status-pending',
                                default => 'status-inactive',
                            };
                            ?>
                            <tr>
                                <td><strong><?= $e($termLabel !== '' ? $termLabel : '—') ?></strong></td>
                                <td><?= $e($feeTitle) ?></td>
                                <td class="ais-num-right">&#8369;<?= $e($money($assessedVal)) ?></td>
                                <td class="ais-num-right">&#8369;<?= $e($money($paidVal)) ?></td>
                                <td class="ais-num-right"><strong>&#8369;<?= $e($money($balVal)) ?></strong></td>
                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($statusRaw) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-cell">No assessment records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>