
<?php

/**
 * Default values for view variables.
 * These variables are normally supplied by AuditLogController.
 */

// Audit log records
$logs = $logs ?? [];

if (!is_array($logs)) {
    $logs = [];
}

// Filter values
$defaultFilters = [
    'user' => '',
    'action' => '',
    'module' => '',
    'date_from' => '',
    'date_to' => ''
];

$filters = $filters ?? [];

if (!is_array($filters)) {
    $filters = [];
}

$filters = array_merge($defaultFilters, $filters);

// Filter dropdown options
$defaultOptions = [
    'users' => [],
    'actions' => [],
    'modules' => []
];

$options = $options ?? [];

if (!is_array($options)) {
    $options = [];
}

$options = array_merge($defaultOptions, $options);

// Ensure dropdown options are arrays
$options['users'] = is_array($options['users'])
    ? $options['users']
    : [];

$options['actions'] = is_array($options['actions'])
    ? $options['actions']
    : [];

$options['modules'] = is_array($options['modules'])
    ? $options['modules']
    : [];

// Escape output to prevent HTML injection
$e = fn($value) => htmlspecialchars(
    (string)($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

?>

<div class="page-header">
    <h2>Audit Logs</h2>
    <p>Monitor and review important system activities.</p>
</div>

<div class="card" style="padding:20px;margin-bottom:20px;">
    <h3>Filter Audit Logs</h3>

    <form method="GET"
          action="/AIS/audit-logs"
          style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;">

        <div>
            <label>User</label><br>

            <select name="user">
                <option value="">All Users</option>

                <?php foreach ($options['users'] as $user): ?>
                    <option value="<?= $e($user) ?>"
                        <?= $filters['user'] === $user ? 'selected' : '' ?>>
                        <?= $e($user) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Action</label><br>

            <select name="action">
                <option value="">All Actions</option>

                <?php foreach ($options['actions'] as $action): ?>
                    <option value="<?= $e($action) ?>"
                        <?= $filters['action'] === $action ? 'selected' : '' ?>>
                        <?= $e($action) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Module</label><br>

            <select name="module">
                <option value="">All Modules</option>

                <?php foreach ($options['modules'] as $module): ?>
                    <option value="<?= $e($module) ?>"
                        <?= $filters['module'] === $module ? 'selected' : '' ?>>
                        <?= $e($module) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>From</label><br>

            <input
                type="date"
                name="date_from"
                value="<?= $e($filters['date_from']) ?>"
            >
        </div>

        <div>
            <label>To</label><br>

            <input
                type="date"
                name="date_to"
                value="<?= $e($filters['date_to']) ?>"
            >
        </div>

        <button type="submit">Apply Filters</button>

        <a href="/AIS/audit-logs">Clear</a>

    </form>
</div>

<div class="card" style="padding:20px;">

    <h3>Activity Records</h3>

    <p>Total records displayed: <?= count($logs) ?></p>

    <div style="overflow-x:auto;">

        <table style="width:100%;border-collapse:collapse;">

            <thead>
                <tr>
                    <th style="padding:12px;text-align:left;">ID</th>
                    <th style="padding:12px;text-align:left;">User</th>
                    <th style="padding:12px;text-align:left;">Action</th>
                    <th style="padding:12px;text-align:left;">Module</th>
                    <th style="padding:12px;text-align:left;">Description</th>
                    <th style="padding:12px;text-align:left;">IP Address</th>
                    <th style="padding:12px;text-align:left;">Date & Time</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($logs)): ?>

                    <tr>
                        <td colspan="7"
                            style="padding:20px;text-align:center;">
                            No audit records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($logs as $log): ?>

                        <tr>
                            <td style="padding:12px;">
                                <?= $e($log['audit_id'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['username'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['action'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['module'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['description'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['ip_address'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= $e($log['created_at'] ?? '') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>
