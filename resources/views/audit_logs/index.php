<?php
/**
 * @var array<int, array<string, mixed>>|null $logs
 * @var array{
 *     user?: string,
 *     action?: string,
 *     module?: string,
 *     date_from?: string,
 *     date_to?: string
 * }|null $filters
 * @var array{
 *     users?: array<int, string>,
 *     actions?: array<int, string>,
 *     modules?: array<int, string>
 * }|null $options
 */

// Audit log records
$logs = isset($logs) && is_array($logs) ? $logs : [];

// Filter values
$defaultFilters = [
    'user' => '',
    'action' => '',
    'module' => '',
    'date_from' => '',
    'date_to' => '',
];

$filters = isset($filters) && is_array($filters)
    ? array_merge($defaultFilters, $filters)
    : $defaultFilters;

// Filter dropdown options
$defaultOptions = [
    'users' => [],
    'actions' => [],
    'modules' => [],
];

$options = isset($options) && is_array($options)
    ? array_merge($defaultOptions, $options)
    : $defaultOptions;

$options['users'] = is_array($options['users']) ? $options['users'] : [];
$options['actions'] = is_array($options['actions']) ? $options['actions'] : [];
$options['modules'] = is_array($options['modules']) ? $options['modules'] : [];

// Escape output to prevent HTML injection
$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

function auditActionBadgeClass(string $action): string
{
    $normalized = strtolower(trim($action));

    if (
        str_contains($normalized, 'create') ||
        str_contains($normalized, 'add') ||
        str_contains($normalized, 'store') ||
        str_contains($normalized, 'approve')
    ) {
        return 'al-action-create';
    }

    if (
        str_contains($normalized, 'update') ||
        str_contains($normalized, 'edit') ||
        str_contains($normalized, 'change')
    ) {
        return 'al-action-update';
    }

    if (
        str_contains($normalized, 'delete') ||
        str_contains($normalized, 'remove') ||
        str_contains($normalized, 'deactivate') ||
        str_contains($normalized, 'reject') ||
        str_contains($normalized, 'lock') ||
        str_contains($normalized, 'fail')
    ) {
        return 'al-action-danger';
    }

    if (
        str_contains($normalized, 'login') ||
        str_contains($normalized, 'logout') ||
        str_contains($normalized, 'auth')
    ) {
        return 'al-action-auth';
    }

    return 'al-action-neutral';
}

// Compute quick stats from displayed logs
$totalDisplayed = count($logs);
$uniqueUsers = [];
$uniqueModules = [];
$securityEvents = 0;

foreach ($logs as $row) {
    $uname = trim((string) ($row['username'] ?? ''));
    if ($uname !== '') {
        $uniqueUsers[$uname] = true;
    }

    $mod = trim((string) ($row['module'] ?? ''));
    if ($mod !== '') {
        $uniqueModules[$mod] = true;
    }

    $act = strtolower(trim((string) ($row['action'] ?? '')));
    if (
        str_contains($act, 'login') ||
        str_contains($act, 'logout') ||
        str_contains($act, 'lock') ||
        str_contains($act, 'deactivate') ||
        str_contains($act, 'delete')
    ) {
        $securityEvents++;
    }
}

$hasActiveFilters = trim((string) $filters['user']) !== ''
    || trim((string) $filters['action']) !== ''
    || trim((string) $filters['module']) !== ''
    || trim((string) $filters['date_from']) !== ''
    || trim((string) $filters['date_to']) !== '';

?>

<style>
    .al-wrapper {
        --al-surface: #ffffff;
        --al-border: #e2e8f0;
        --al-text: #0f172a;
        --al-muted: #64748b;
        --al-primary: #2563eb;
        --al-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--al-text);
        font-family: inherit;
    }

    /* Header Card */
    .al-header-card {
        background: var(--al-surface);
        border: 1px solid var(--al-border);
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

    .al-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .al-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .al-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--al-text);
    }

    .al-count-pill {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-size: 12px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }

    .al-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--al-muted);
    }

    /* Buttons */
    .al-btn {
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

    .al-btn-primary {
        background: var(--al-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .al-btn-primary:hover {
        background: var(--al-primary-hover);
    }

    .al-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .al-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Filter Card */
    .al-filter-card {
        background: var(--al-surface);
        border: 1px solid var(--al-border);
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .al-filter-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .al-filter-title {
        margin: 0;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
    }

    .al-filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 12px;
        align-items: end;
        margin: 0;
    }

    .al-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .al-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .al-select,
    .al-input {
        width: 100%;
        padding: 8.5px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--al-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
    }

    .al-select:focus,
    .al-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .al-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Summary Strip */
    .al-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .al-stat-card {
        background: var(--al-surface);
        border: 1px solid var(--al-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .al-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--al-muted);
    }

    .al-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--al-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .al-table-card {
        background: var(--al-surface);
        border: 1px solid var(--al-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .al-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--al-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .al-search-box {
        position: relative;
        flex: 1 1 260px;
        max-width: 380px;
    }

    .al-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .al-search-input {
        padding-left: 33px;
    }

    .al-result-count {
        font-size: 12.5px;
        color: var(--al-muted);
        white-space: nowrap;
    }

    /* Table */
    .al-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .al-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 960px;
        font-size: 13.5px;
    }

    .al-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--al-border);
        white-space: nowrap;
    }

    .al-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--al-text);
    }

    .al-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .al-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .al-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Cells & Pills */
    .al-id-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 12px;
        padding: 2.5px 7.5px;
        border-radius: 6px;
        font-variant-numeric: tabular-nums;
    }

    .al-user-name {
        font-weight: 600;
        color: #0f172a;
    }

    .al-module-pill {
        display: inline-block;
        background: #f8fafc;
        color: #334155;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .al-desc-cell {
        max-width: 340px;
        line-height: 1.45;
        color: #1e293b;
    }

    .al-ip-pill {
        display: inline-block;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        color: #475569;
        background: #f1f5f9;
        padding: 2.5px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }

    .al-date-primary {
        font-weight: 500;
        font-size: 13px;
        color: #0f172a;
        display: block;
    }

    .al-date-secondary {
        font-size: 11.5px;
        color: var(--al-muted);
        display: block;
        margin-top: 2px;
    }

    /* Semantic Action Badges */
    .al-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .al-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .al-action-create {
        background: #dcfce7;
        color: #15803d;
    }

    .al-action-update {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .al-action-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .al-action-auth {
        background: #eef2ff;
        color: #3730a3;
    }

    .al-action-neutral {
        background: #f1f5f9;
        color: #475569;
    }

    /* Empty State */
    .al-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--al-muted);
    }

    .al-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .al-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--al-text);
    }

    .al-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    /* Print Header */
    .al-print-header {
        display: none;
    }

    @media (max-width: 768px) {
        .al-wrapper {
            padding: 12px;
        }
        .al-header-card {
            padding: 16px;
        }
    }

    @media print {
        nav,
        header,
        footer,
        .al-header-card,
        .al-filter-card,
        .al-toolbar,
        button,
        a {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }

        .al-wrapper {
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .al-print-header {
            display: block !important;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #0f172a;
        }

        .al-print-header h1 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .al-print-meta {
            font-size: 10px;
            color: #334155;
        }

        .al-stats-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 8px !important;
            margin-bottom: 10px !important;
        }

        .al-stat-card {
            padding: 6px 10px !important;
            box-shadow: none !important;
        }

        .al-stat-value {
            font-size: 14px !important;
        }

        .al-table-card {
            border: none !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .al-table-wrapper {
            overflow: visible !important;
        }

        .al-table {
            min-width: 0 !important;
            width: 100% !important;
            border: 1px solid #cbd5e1;
        }

        .al-table th,
        .al-table td {
            font-size: 8.5px !important;
            padding: 4px 6px !important;
            border: 1px solid #cbd5e1 !important;
        }

        .al-id-pill,
        .al-module-pill,
        .al-ip-pill,
        .al-badge {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            font-size: 8.5px !important;
            color: #000000 !important;
        }

        .al-badge::before {
            display: none !important;
        }
    }
</style>

<div class="al-wrapper">

    <!-- Print-Only Header -->
    <div class="al-print-header">
        <h1>Academic Information System — System Audit Logs</h1>
        <div class="al-print-meta">
            <strong>Displayed Records:</strong> <?= $totalDisplayed ?> &bull;
            <strong>Printed:</strong> <?= date('M d, Y g:i A') ?>
        </div>
    </div>

    <!-- Header Card -->
    <div class="al-header-card">
        <div>
            <div class="al-eyebrow">System Security &amp; Monitoring</div>
            <div class="al-title-row">
                <h2 class="al-title">Audit Logs</h2>
                <span class="al-count-pill">
                    <?= $totalDisplayed ?> record(s)
                </span>
            </div>
            <p class="al-subtitle">Monitor and review user activity trails, system changes, and security events.</p>
        </div>

        <?php if (!empty($logs)): ?>
            <button
                type="button"
                onclick="window.print()"
                class="al-btn al-btn-outline"
            >
                &#128424; Print Logs
            </button>
        <?php endif; ?>
    </div>

    <!-- Server-Side Filter Card -->
    <div class="al-filter-card">
        <div class="al-filter-header">
            <h3 class="al-filter-title">Filter Audit Logs</h3>
        </div>

        <form method="GET" action="/AIS/audit-logs" class="al-filter-form">

            <div class="al-field">
                <label class="al-label" for="filter_user">User</label>
                <select name="user" id="filter_user" class="al-select">
                    <option value="">All Users</option>
                    <?php foreach ($options['users'] as $user): ?>
                        <option
                            value="<?= $e($user) ?>"
                            <?= $filters['user'] === $user ? 'selected' : '' ?>
                        >
                            <?= $e($user) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="al-field">
                <label class="al-label" for="filter_action">Action</label>
                <select name="action" id="filter_action" class="al-select">
                    <option value="">All Actions</option>
                    <?php foreach ($options['actions'] as $action): ?>
                        <option
                            value="<?= $e($action) ?>"
                            <?= $filters['action'] === $action ? 'selected' : '' ?>
                        >
                            <?= $e($action) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="al-field">
                <label class="al-label" for="filter_module">Module</label>
                <select name="module" id="filter_module" class="al-select">
                    <option value="">All Modules</option>
                    <?php foreach ($options['modules'] as $module): ?>
                        <option
                            value="<?= $e($module) ?>"
                            <?= $filters['module'] === $module ? 'selected' : '' ?>
                        >
                            <?= $e($module) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="al-field">
                <label class="al-label" for="filter_date_from">From Date</label>
                <input
                    type="date"
                    name="date_from"
                    id="filter_date_from"
                    class="al-input"
                    value="<?= $e($filters['date_from']) ?>"
                >
            </div>

            <div class="al-field">
                <label class="al-label" for="filter_date_to">To Date</label>
                <input
                    type="date"
                    name="date_to"
                    id="filter_date_to"
                    class="al-input"
                    value="<?= $e($filters['date_to']) ?>"
                >
            </div>

            <div class="al-filter-actions">
                <button type="submit" class="al-btn al-btn-primary">
                    Apply Filters
                </button>

                <?php if ($hasActiveFilters): ?>
                    <a href="/AIS/audit-logs" class="al-btn al-btn-outline">
                        Clear
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($logs)): ?>
        <div class="al-stats-grid">
            <div class="al-stat-card">
                <span class="al-stat-label">Displayed Records</span>
                <span class="al-stat-value"><?= $totalDisplayed ?></span>
            </div>

            <div class="al-stat-card">
                <span class="al-stat-label">Active Users in Log</span>
                <span class="al-stat-value" style="color:#2563eb;"><?= count($uniqueUsers) ?></span>
            </div>

            <div class="al-stat-card">
                <span class="al-stat-label">Modules Logged</span>
                <span class="al-stat-value" style="color:#4f46e5;"><?= count($uniqueModules) ?></span>
            </div>

            <div class="al-stat-card">
                <span class="al-stat-label">Security / Auth Events</span>
                <span class="al-stat-value" style="color:#b45309;"><?= $securityEvents ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Activity Records Table Card -->
    <div class="al-table-card">
        <?php if (empty($logs)): ?>

            <div class="al-empty">
                <div class="al-empty-icon">&#128220;</div>
                <h3>No Audit Records Found</h3>
                <p>No system activity logs matched your current filter criteria.</p>
            </div>

        <?php else: ?>

            <!-- Instant Client-Side Search Toolbar -->
            <div class="al-toolbar">
                <div class="al-search-box">
                    <span class="al-search-icon">&#128269;</span>
                    <input
                        type="text"
                        id="alSearchInput"
                        class="al-input al-search-input"
                        placeholder="Quick search description, user, module, or IP..."
                        autocomplete="off"
                    >
                </div>

                <span id="alResultCount" class="al-result-count">
                    Total records displayed: <?= $totalDisplayed ?>
                </span>
            </div>

            <div class="al-table-wrapper">
                <table class="al-table" id="alLogsTable">
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Date &amp; Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $auditId = (string) ($log['audit_id'] ?? '');
                            $username = trim((string) ($log['username'] ?? ''));
                            $action = trim((string) ($log['action'] ?? ''));
                            $module = trim((string) ($log['module'] ?? ''));
                            $description = trim((string) ($log['description'] ?? ''));
                            $ipAddress = trim((string) ($log['ip_address'] ?? ''));
                            $rawCreatedAt = trim((string) ($log['created_at'] ?? ''));
                            $createdTs = $rawCreatedAt !== '' ? strtotime($rawCreatedAt) : false;

                            $searchHaystack = strtolower(
                                $auditId . ' ' .
                                $username . ' ' .
                                $action . ' ' .
                                $module . ' ' .
                                $description . ' ' .
                                $ipAddress
                            );
                            ?>

                            <tr data-search="<?= $e($searchHaystack) ?>">
                                <td>
                                    <span class="al-id-pill">#<?= $e($auditId) ?></span>
                                </td>

                                <td>
                                    <span class="al-user-name">
                                        <?= $e($username !== '' ? $username : 'System') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="al-badge <?= auditActionBadgeClass($action) ?>">
                                        <?= $e($action) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($module !== ''): ?>
                                        <span class="al-module-pill">
                                            <?= $e($module) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">&mdash;</span>
                                    <?php endif; ?>
                                </td>

                                <td class="al-desc-cell">
                                    <?= $e($description) ?>
                                </td>

                                <td>
                                    <?php if ($ipAddress !== ''): ?>
                                        <span class="al-ip-pill">
                                            <?= $e($ipAddress) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">&mdash;</span>
                                    <?php endif; ?>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($createdTs !== false): ?>
                                        <span class="al-date-primary">
                                            <?= date('M d, Y', $createdTs) ?>
                                        </span>
                                        <span class="al-date-secondary">
                                            <?= date('g:i:s A', $createdTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">
                                            <?= $e($rawCreatedAt !== '' ? $rawCreatedAt : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="alNoMatchRow" style="display: none;">
                            <td colspan="7" class="al-empty" style="padding: 32px;">
                                <strong>No matching audit records found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your quick search input.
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
    const searchInput = document.getElementById('alSearchInput');
    const table = document.getElementById('alLogsTable');
    const resultCount = document.getElementById('alResultCount');
    const noMatchRow = document.getElementById('alNoMatchRow');

    if (!searchInput || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    searchInput.addEventListener('input', function () {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            const haystack = row.getAttribute('data-search') || '';
            if (!query || haystack.includes(query)) {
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
    });
});
</script>