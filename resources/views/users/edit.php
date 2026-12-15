<?php
/**
 * @var array<string, mixed>|null $user
 * @var array<int, array<string, mixed>>|null $roles
 * @var string|null $csrfToken
 */

$user = isset($user) && is_array($user) ? $user : [];
$roles = isset($roles) && is_array($roles) ? $roles : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$userId = (int) ($user['user_id'] ?? 0);
$selectedRoleId = (int) ($user['role_id'] ?? 0);
$currentStatus = strtolower(trim((string) ($user['account_status'] ?? 'active')));

function userEditEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$statusOptions = [
    'active' => 'Active',
    'inactive' => 'Inactive',
    'locked' => 'Locked',
];

?>

<style>
    .ue-wrapper {
        --ue-surface: #ffffff;
        --ue-border: #e2e8f0;
        --ue-text: #0f172a;
        --ue-muted: #64748b;
        --ue-primary: #2563eb;
        --ue-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--ue-text);
        font-family: inherit;
    }

    /* Header Card */
    .ue-header-card {
        background: var(--ue-surface);
        border: 1px solid var(--ue-border);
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

    .ue-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ue-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ue-text);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ue-id-badge {
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid #bfdbfe;
        font-variant-numeric: tabular-nums;
    }

    .ue-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ue-muted);
    }

    /* Main Form Card */
    .ue-card {
        background: var(--ue-surface);
        border: 1px solid var(--ue-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .ue-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 14px;
    }

    .ue-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 18px;
    }

    .ue-group {
        margin-bottom: 18px;
    }

    .ue-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .ue-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--ue-muted);
    }

    .ue-input,
    .ue-select {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--ue-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ue-input:focus,
    .ue-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ue-help-text {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: var(--ue-muted);
    }

    /* Password Input Wrapper */
    .ue-password-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .ue-password-input {
        padding-right: 68px;
    }

    .ue-toggle-btn {
        position: absolute;
        right: 8px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 4px 9px;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ue-toggle-btn:hover {
        background: #e2e8f0;
    }

    /* Status Preview Indicator */
    .ue-status-preview {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 7px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .ue-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #16a34a;
    }

    /* Buttons */
    .ue-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .ue-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 600;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .ue-btn-primary {
        background: var(--ue-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ue-btn-primary:hover {
        background: var(--ue-primary-hover);
    }

    .ue-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ue-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .ue-two-col {
            grid-template-columns: 1fr;
        }
        .ue-wrapper {
            padding: 0 12px 20px;
        }
        .ue-card {
            padding: 18px;
        }
    }
</style>

<div class="ue-wrapper">

    <!-- Header -->
    <div class="ue-header-card">
        <div>
            <div class="ue-eyebrow">System Administration</div>
            <h2 class="ue-title">
                Edit User
                <?php if ($userId > 0): ?>
                    <span class="ue-id-badge">#<?= $userId ?></span>
                <?php endif; ?>
            </h2>
            <p class="ue-subtitle">Update user account credentials, role assignment, or access status.</p>
        </div>

        <a href="/AIS/users" class="ue-btn ue-btn-outline">
            &larr; Back to Users
        </a>
    </div>

    <!-- Main Form Card -->
    <div class="ue-card">
        <form action="/AIS/users/update" method="POST" id="editUserForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= userEditEscape($csrfToken) ?>"
            >

            <input
                type="hidden"
                name="user_id"
                value="<?= $userId ?>"
            >

            <!-- Section 1: Account Identity -->
            <div class="ue-section-title">1. Account Information</div>

            <div class="ue-two-col">
                <div>
                    <label class="ue-label" for="username">
                        <span>Username <span style="color:#dc2626;">*</span></span>
                        <span class="ue-label-hint">Max 100 chars</span>
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="ue-input"
                        maxlength="100"
                        value="<?= userEditEscape($user['username'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label class="ue-label" for="email">
                        <span>Email Address</span>
                        <span class="ue-label-hint">Max 150 chars</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="ue-input"
                        maxlength="150"
                        value="<?= userEditEscape($user['email'] ?? '') ?>"
                        placeholder="user@example.com"
                    >
                </div>
            </div>

            <!-- Section 2: Role & Access Control -->
            <div class="ue-section-title" style="margin-top: 22px;">2. Role &amp; Access Status</div>

            <div class="ue-two-col">
                <div>
                    <label class="ue-label" for="role_id">
                        <span>User Role <span style="color:#dc2626;">*</span></span>
                        <span class="ue-label-hint">Required</span>
                    </label>

                    <select
                        name="role_id"
                        id="role_id"
                        class="ue-select"
                        required
                    >
                        <?php foreach ($roles as $role): ?>
                            <?php $rId = (int) ($role['role_id'] ?? 0); ?>
                            <option
                                value="<?= $rId ?>"
                                <?= $rId === $selectedRoleId ? 'selected' : '' ?>
                            >
                                <?= userEditEscape($role['role_name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="ue-label" for="account_status">
                        <span>Account Status <span style="color:#dc2626;">*</span></span>
                        <span class="ue-label-hint">Required</span>
                    </label>

                    <select
                        name="account_status"
                        id="account_status"
                        class="ue-select"
                        required
                    >
                        <?php foreach ($statusOptions as $val => $label): ?>
                            <option
                                value="<?= userEditEscape($val) ?>"
                                <?= $currentStatus === $val ? 'selected' : '' ?>
                            >
                                <?= userEditEscape($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="ue-status-preview" id="ueStatusPreview">
                        <span class="ue-status-dot" id="ueStatusDot"></span>
                        <span id="ueStatusText">
                            <?= userEditEscape($statusOptions[$currentStatus] ?? ucfirst($currentStatus)) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Section 3: Security -->
            <div class="ue-section-title" style="margin-top: 22px;">3. Security &amp; Password</div>

            <div class="ue-group">
                <label class="ue-label" for="password">
                    <span>New Password</span>
                    <span class="ue-label-hint">Optional &bull; Min. 8 characters</span>
                </label>

                <div class="ue-password-wrap">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="ue-input ue-password-input"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Leave blank to keep current password"
                    >
                    <button
                        type="button"
                        id="ueTogglePassword"
                        class="ue-toggle-btn"
                        aria-label="Toggle password visibility"
                    >
                        Show
                    </button>
                </div>

                <span class="ue-help-text">
                    Leave blank if you do not want to change the user's current password.
                </span>
            </div>

            <!-- Actions -->
            <div class="ue-actions">
                <button type="submit" class="ue-btn ue-btn-primary">
                    Update User
                </button>

                <a href="/AIS/users" class="ue-btn ue-btn-outline">
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Password Show/Hide Toggle
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.getElementById('ueTogglePassword');

    if (passwordInput && toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
        });
    }

    // 2. Live Account Status Indicator
    const statusSelect = document.getElementById('account_status');
    const statusDot = document.getElementById('ueStatusDot');
    const statusText = document.getElementById('ueStatusText');

    const statusMap = {
        active: { label: 'Active', color: '#16a34a' },
        inactive: { label: 'Inactive', color: '#64748b' },
        locked: { label: 'Locked', color: '#dc2626' }
    };

    function syncStatusIndicator() {
        if (!statusSelect || !statusDot || !statusText) return;
        const val = statusSelect.value;
        const cfg = statusMap[val] || { label: val, color: '#d97706' };
        statusDot.style.background = cfg.color;
        statusText.textContent = cfg.label;
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', syncStatusIndicator);
        syncStatusIndicator();
    }
});
</script>