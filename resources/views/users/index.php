<?php
/**
 * @var array<int, array<string, mixed>>|null $users
 * @var string|null $csrfToken
 */

$users = isset($users) && is_array($users) ? $users : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$currentSessionUserId = (int) ($_SESSION['user_id'] ?? 0);

function userIndexEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function userStatusBadgeClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'active' => 'um-status-active',
        'inactive' => 'um-status-inactive',
        'locked' => 'um-status-locked',
        default => 'um-status-warning',
    };
}

function userInitials(string $username): string
{
    $clean = trim($username);
    if ($clean === '') {
        return 'U';
    }

    $parts = preg_split('/[\s._-]+/', $clean);
    if (is_array($parts) && count($parts) >= 2) {
        return strtoupper(
            substr((string) $parts[0], 0, 1) .
            substr((string) $parts[1], 0, 1)
        );
    }

    return strtoupper(substr($clean, 0, 2));
}

// Compute summary counts and extract unique roles for filtering
$totalUsers = count($users);
$activeCount = 0;
$inactiveCount = 0;
$lockedCount = 0;
$uniqueRoles = [];

foreach ($users as $u) {
    $st = strtolower(trim((string) ($u['account_status'] ?? '')));
    if ($st === 'active') {
        $activeCount++;
    } elseif ($st === 'inactive') {
        $inactiveCount++;
    } elseif ($st === 'locked') {
        $lockedCount++;
    }

    $role = trim((string) ($u['role_name'] ?? ''));
    if ($role !== '') {
        $uniqueRoles[$role] = $role;
    }
}

ksort($uniqueRoles);

?>

<style>
    .um-wrapper {
        --um-surface: #ffffff;
        --um-border: #e2e8f0;
        --um-text: #0f172a;
        --um-muted: #64748b;
        --um-primary: #2563eb;
        --um-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--um-text);
        font-family: inherit;
    }

    /* Header Card */
    .um-header-card {
        background: var(--um-surface);
        border: 1px solid var(--um-border);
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

    .um-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .um-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--um-text);
    }

    .um-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--um-muted);
    }

    /* Buttons */
    .um-btn {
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

    .um-btn-primary {
        background: var(--um-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .um-btn-primary:hover {
        background: var(--um-primary-hover);
    }

    .um-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .um-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .um-btn-sm {
        padding: 6px 10px;
        font-size: 12px;
        border-radius: 6px;
    }

    .um-btn-danger {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .um-btn-danger:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    /* Summary Strip */
    .um-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .um-stat-card {
        background: var(--um-surface);
        border: 1px solid var(--um-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .um-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--um-muted);
    }

    .um-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--um-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .um-table-card {
        background: var(--um-surface);
        border: 1px solid var(--um-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .um-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--um-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .um-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .um-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .um-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .um-input,
    .um-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--um-text);
        background: #ffffff;
        box-sizing: border-box;
    }

    .um-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .um-input:focus,
    .um-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .um-result-count {
        font-size: 12.5px;
        color: var(--um-muted);
        white-space: nowrap;
    }

    /* Table */
    .um-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .um-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 860px;
        font-size: 13.5px;
    }

    .um-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--um-border);
        white-space: nowrap;
    }

    .um-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: var(--um-text);
    }

    .um-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .um-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .um-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* User Identity Cell */
    .um-user-cell {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .um-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .um-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .um-cell-secondary {
        font-size: 12px;
        color: var(--um-muted);
        display: block;
        margin-top: 2px;
    }

    .um-you-tag {
        font-size: 10.5px;
        font-weight: 700;
        background: #dbeafe;
        color: #1d4ed8;
        padding: 1.5px 6px;
        border-radius: 999px;
    }

    .um-id-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 12px;
        padding: 2.5px 7.5px;
        border-radius: 6px;
        font-variant-numeric: tabular-nums;
    }

    .um-role-pill {
        display: inline-block;
        background: #eef2ff;
        color: #3730a3;
        font-weight: 600;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid #c7d2fe;
        white-space: nowrap;
    }

    /* Status Badges */
    .um-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .um-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .um-status-active {
        background: #dcfce7;
        color: #15803d;
    }

    .um-status-inactive {
        background: #f1f5f9;
        color: #475569;
    }

    .um-status-locked {
        background: #fee2e2;
        color: #b91c1c;
    }

    .um-status-warning {
        background: #fef3c7;
        color: #b45309;
    }

    /* Sticky Actions Column */
    .um-col-actions {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.03);
    }

    .um-table th.um-col-actions {
        background: #f8fafc;
        z-index: 2;
    }

    .um-table tbody tr:hover .um-col-actions {
        background: #f8fafc;
    }

    .um-row-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        align-items: center;
    }

    .um-row-actions form {
        display: inline-flex;
        margin: 0;
    }

    /* Empty State */
    .um-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--um-muted);
    }

    .um-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .um-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--um-text);
    }

    .um-empty p {
        margin: 0 0 16px;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .um-wrapper {
            padding: 12px;
        }
        .um-header-card {
            padding: 16px;
        }
    }
</style>

<div class="um-wrapper">

    <!-- Header -->
    <div class="um-header-card">
        <div>
            <div class="um-eyebrow">System Administration</div>
            <h2 class="um-title">User Management</h2>
            <p class="um-subtitle">Manage system user accounts, role assignments, and account access status.</p>
        </div>

        <a href="/AIS/users/create" class="um-btn um-btn-primary">
            + Add New User
        </a>
    </div>

    <!-- Summary Strip -->
    <?php if (!empty($users)): ?>
        <div class="um-stats-grid">
            <div class="um-stat-card">
                <span class="um-stat-label">Total Users</span>
                <span class="um-stat-value"><?= $totalUsers ?></span>
            </div>

            <div class="um-stat-card">
                <span class="um-stat-label">Active Accounts</span>
                <span class="um-stat-value" style="color:#15803d;"><?= $activeCount ?></span>
            </div>

            <div class="um-stat-card">
                <span class="um-stat-label">Inactive Accounts</span>
                <span class="um-stat-value" style="color:#475569;"><?= $inactiveCount ?></span>
            </div>

            <div class="um-stat-card">
                <span class="um-stat-label">Locked Accounts</span>
                <span class="um-stat-value" style="color:#b91c1c;"><?= $lockedCount ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="um-table-card">
        <?php if (empty($users)): ?>

            <div class="um-empty">
                <div class="um-empty-icon">&#128100;</div>
                <h3>No Users Found</h3>
                <p>Create a new system account to grant access to faculty, staff, or administrators.</p>
                <a href="/AIS/users/create" class="um-btn um-btn-primary">
                    + Add New User
                </a>
            </div>

        <?php else: ?>

            <!-- Instant Search & Filter Toolbar -->
            <div class="um-toolbar">
                <div class="um-filter-left">
                    <div class="um-search-box">
                        <span class="um-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="umSearchInput"
                            class="um-input um-search-input"
                            placeholder="Search username, email, role, or user ID..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="umRoleFilter" class="um-select" aria-label="Filter by Role">
                        <option value="">All Roles</option>
                        <?php foreach ($uniqueRoles as $role): ?>
                            <option value="<?= userIndexEscape($role) ?>">
                                <?= userIndexEscape($role) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="umStatusFilter" class="um-select" aria-label="Filter by Status">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="locked">Locked</option>
                    </select>
                </div>

                <span id="umResultCount" class="um-result-count">
                    Showing <?= $totalUsers ?> user(s)
                </span>
            </div>

            <div class="um-table-wrapper">
                <table class="um-table" id="umUsersTable">
                    <thead>
                        <tr>
                            <th style="width: 85px;">User ID</th>
                            <th>Account</th>
                            <th>Role</th>
                            <th>Account Status</th>
                            <th>Date Created</th>
                            <th class="um-col-actions">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php
                            $userId = (int) ($user['user_id'] ?? 0);
                            $username = trim((string) ($user['username'] ?? ''));
                            $email = trim((string) ($user['email'] ?? ''));
                            $roleName = trim((string) ($user['role_name'] ?? ''));
                            $rawStatus = trim((string) ($user['account_status'] ?? ''));
                            $statusKey = strtolower($rawStatus);

                            $statusLabel = match ($statusKey) {
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'locked' => 'Locked',
                                default => $rawStatus !== '' ? ucfirst($rawStatus) : 'Unknown',
                            };

                            $rawCreated = trim((string) ($user['created_at'] ?? ''));
                            $createdTs = $rawCreated !== '' ? strtotime($rawCreated) : false;

                            $isCurrentUser = $userId > 0 && $userId === $currentSessionUserId;

                            $searchHaystack = strtolower(
                                $userId . ' ' .
                                $username . ' ' .
                                $email . ' ' .
                                $roleName . ' ' .
                                $statusLabel
                            );
                            ?>

                            <tr
                                data-search="<?= userIndexEscape($searchHaystack) ?>"
                                data-role="<?= userIndexEscape($roleName) ?>"
                                data-status="<?= userIndexEscape($statusKey) ?>"
                            >
                                <td>
                                    <span class="um-id-pill">#<?= $userId ?></span>
                                </td>

                                <td>
                                    <div class="um-user-cell">
                                        <span class="um-avatar" aria-hidden="true">
                                            <?= userIndexEscape(userInitials($username)) ?>
                                        </span>

                                        <div>
                                            <span class="um-cell-primary">
                                                <?= userIndexEscape($username) ?>
                                                <?php if ($isCurrentUser): ?>
                                                    <span class="um-you-tag">You</span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="um-cell-secondary">
                                                <?= userIndexEscape($email) ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($roleName !== ''): ?>
                                        <span class="um-role-pill">
                                            <?= userIndexEscape($roleName) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">Unassigned</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="um-badge <?= userStatusBadgeClass($statusKey) ?>">
                                        <?= userIndexEscape($statusLabel) ?>
                                    </span>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($createdTs !== false): ?>
                                        <span class="um-cell-primary" style="font-size:13px;font-weight:500;">
                                            <?= date('M d, Y', $createdTs) ?>
                                        </span>
                                        <span class="um-cell-secondary">
                                            <?= date('g:i A', $createdTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">
                                            <?= userIndexEscape($rawCreated !== '' ? $rawCreated : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="um-col-actions">
                                    <div class="um-row-actions">
                                        <a
                                            href="/AIS/users/edit?id=<?= $userId ?>"
                                            class="um-btn um-btn-outline um-btn-sm"
                                        >
                                            Edit
                                        </a>

                                        <?php if ($statusKey === 'active' && !$isCurrentUser): ?>
                                            <form
                                                action="/AIS/users/deactivate"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to deactivate this user account?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= userIndexEscape($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $userId ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="um-btn um-btn-danger um-btn-sm"
                                                >
                                                    Deactivate
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="umNoMatchRow" style="display: none;">
                            <td colspan="6" class="um-empty" style="padding: 32px;">
                                <strong>No matching user accounts found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the role/status filter.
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
    const searchInput = document.getElementById('umSearchInput');
    const roleFilter = document.getElementById('umRoleFilter');
    const statusFilter = document.getElementById('umStatusFilter');
    const table = document.getElementById('umUsersTable');
    const resultCount = document.getElementById('umResultCount');
    const noMatchRow = document.getElementById('umNoMatchRow');

    if (!searchInput || !roleFilter || !statusFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterUsers() {
        const query = searchInput.value.trim().toLowerCase();
        const role = roleFilter.value;
        const status = statusFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowRole = row.getAttribute('data-role') || '';
            const rowStatus = row.getAttribute('data-status') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesRole = !role || rowRole === role;
            const matchesStatus = !status || rowStatus === status;

            if (matchesSearch && matchesRole && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} user(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterUsers);
    roleFilter.addEventListener('change', filterUsers);
    statusFilter.addEventListener('change', filterUsers);
});
</script>