<?php
/**
 * @var array<int, array<string, mixed>>|null $roles
 * @var array<int, array<string, mixed>>|null $availableFaculty
 * @var string|null $csrfToken
 */

$roles = isset($roles) && is_array($roles) ? $roles : [];
$availableFaculty = isset($availableFaculty) && is_array($availableFaculty) ? $availableFaculty : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

function userCreateEscape($value): string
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
    .uc-wrapper {
        --uc-surface: #ffffff;
        --uc-border: #e2e8f0;
        --uc-text: #0f172a;
        --uc-muted: #64748b;
        --uc-primary: #2563eb;
        --uc-primary-hover: #1d4ed8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--uc-text);
        font-family: inherit;
    }

    /* Header Card */
    .uc-header-card {
        background: var(--uc-surface);
        border: 1px solid var(--uc-border);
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

    .uc-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .uc-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--uc-text);
    }

    .uc-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--uc-muted);
    }

    /* Main Form Card */
    .uc-card {
        background: var(--uc-surface);
        border: 1px solid var(--uc-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .uc-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 14px;
    }

    .uc-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 18px;
    }

    .uc-group {
        margin-bottom: 18px;
    }

    .uc-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .uc-label-hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--uc-muted);
    }

    .uc-input,
    .uc-select {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--uc-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .uc-input:focus,
    .uc-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .uc-help-text {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: var(--uc-muted);
    }

    .uc-error-text {
        display: block;
        margin-top: 7px;
        font-size: 12.5px;
        font-weight: 600;
        color: #dc2626;
    }

    /* Password Input Wrapper */
    .uc-password-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .uc-password-input {
        padding-right: 68px;
    }

    .uc-toggle-btn {
        position: absolute;
        right: 8px;
        z-index: 2;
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

    .uc-toggle-btn:hover {
        background: #e2e8f0;
    }

    /* Status Preview Indicator */
    .uc-status-preview {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 7px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    .uc-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #16a34a;
    }

    /* Conditional Faculty Linking Box */
    .uc-faculty-panel {
        background: #f8fafc;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 18px;
    }

    .uc-faculty-search-box {
        position: relative;
        margin-bottom: 10px;
    }

    .uc-faculty-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .uc-faculty-search-input {
        padding-left: 33px;
    }

    .uc-faculty-preview {
        display: none;
        margin-top: 10px;
        padding: 9px 12px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        font-size: 12.5px;
        color: #166534;
        font-weight: 600;
    }

    .uc-faculty-preview.is-visible {
        display: block;
    }

    /* Buttons */
    .uc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .uc-btn {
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

    .uc-btn-primary {
        background: var(--uc-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .uc-btn-primary:hover {
        background: var(--uc-primary-hover);
    }

    .uc-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .uc-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .uc-two-col {
            grid-template-columns: 1fr;
        }
        .uc-wrapper {
            padding: 0 12px 20px;
        }
        .uc-card {
            padding: 18px;
        }
    }
</style>

<div class="uc-wrapper">

    <!-- Header -->
    <div class="uc-header-card">
        <div>
            <div class="uc-eyebrow">System Administration</div>
            <h2 class="uc-title">Add New User</h2>
            <p class="uc-subtitle">Create a new AIS system account and assign an access role.</p>
        </div>

        <a href="/AIS/users" class="uc-btn uc-btn-outline">
            &larr; Back to Users
        </a>
    </div>

    <!-- Main Form Card -->
    <div class="uc-card">
        <form action="/AIS/users/store" method="POST" id="createUserForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= userCreateEscape($csrfToken) ?>"
            >

            <!-- Section 1: Account Credentials -->
            <div class="uc-section-title">1. Account Credentials</div>

            <div class="uc-two-col">
                <div>
                    <label class="uc-label" for="username">
                        <span>Username <span style="color:#dc2626;">*</span></span>
                        <span class="uc-label-hint">Max 100 chars</span>
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="uc-input"
                        maxlength="100"
                        autocomplete="username"
                        placeholder="Enter username"
                        required
                    >
                </div>

                <div>
                    <label class="uc-label" for="email">
                        <span>Email Address</span>
                        <span class="uc-label-hint">Optional &bull; Max 150 chars</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="uc-input"
                        maxlength="150"
                        autocomplete="email"
                        placeholder="user@example.com"
                    >
                </div>
            </div>

            <div class="uc-two-col">
                <div>
                    <label class="uc-label" for="password">
                        <span>Password <span style="color:#dc2626;">*</span></span>
                        <span class="uc-label-hint">Min. 8 characters</span>
                    </label>

                    <div class="uc-password-wrap">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="uc-input uc-password-input"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Create a strong password"
                            required
                        >
                        <button
                            type="button"
                            id="ucTogglePassword"
                            class="uc-toggle-btn"
                            aria-label="Toggle password visibility"
                            aria-pressed="false"
                        >
                            Show
                        </button>
                    </div>

                    <span class="uc-help-text">
                        Password must contain at least 8 characters.
                    </span>
                </div>

                <div>
                    <label class="uc-label" for="account_status">
                        <span>Account Status <span style="color:#dc2626;">*</span></span>
                        <span class="uc-label-hint">Required</span>
                    </label>

                    <select
                        name="account_status"
                        id="account_status"
                        class="uc-select"
                        required
                    >
                        <?php foreach ($statusOptions as $val => $label): ?>
                            <option value="<?= userCreateEscape($val) ?>">
                                <?= userCreateEscape($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="uc-status-preview" id="ucStatusPreview">
                        <span class="uc-status-dot" id="ucStatusDot"></span>
                        <span id="ucStatusText">Active</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Role & Faculty Linkage -->
            <div class="uc-section-title" style="margin-top: 22px;">2. Role &amp; Profile Linkage</div>

            <div class="uc-group">
                <label class="uc-label" for="role_id">
                    <span>User Role <span style="color:#dc2626;">*</span></span>
                    <span class="uc-label-hint">Required</span>
                </label>

                <select
                    name="role_id"
                    id="role_id"
                    class="uc-select"
                    required
                >
                    <option value="">-- Select Role --</option>

                    <?php foreach ($roles as $role): ?>
                        <?php
                        $roleId = (int) ($role['role_id'] ?? 0);
                        $roleName = trim((string) ($role['role_name'] ?? ''));
                        ?>
                        <option
                            value="<?= $roleId ?>"
                            data-role-name="<?= userCreateEscape(strtolower($roleName)) ?>"
                        >
                            <?= userCreateEscape($roleName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Faculty Selection: Only for Faculty Role -->
            <div
                class="uc-faculty-panel"
                id="facultyField"
                style="display: none;"
            >
                <div class="uc-section-title" style="margin-bottom: 10px; color: #1d4ed8;">
                    Faculty Record Assignment
                </div>

                <?php if (!empty($availableFaculty)): ?>
                    <div class="uc-faculty-search-box">
                        <span class="uc-faculty-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="ucFacultySearch"
                            class="uc-input uc-faculty-search-input"
                            placeholder="Search faculty by employee number or name..."
                            autocomplete="off"
                        >
                    </div>
                <?php endif; ?>

                <label class="uc-label" for="faculty_id">
                    <span>Select Faculty Record <span style="color:#dc2626;">*</span></span>
                    <span class="uc-label-hint">Required for Faculty role</span>
                </label>

                <select
                    name="faculty_id"
                    id="faculty_id"
                    class="uc-select"
                    disabled
                >
                    <option value="">-- Select Faculty --</option>

                    <?php foreach ($availableFaculty as $faculty): ?>
                        <?php
                        $facultyId = (int) ($faculty['faculty_id'] ?? 0);
                        $empNo = trim((string) ($faculty['employee_number'] ?? ''));
                        $facName = trim(
                            ($faculty['first_name'] ?? '') . ' ' .
                            ($faculty['last_name'] ?? '')
                        );
                        $labelText = $empNo . ' - ' . $facName;
                        $searchBlob = strtolower($empNo . ' ' . $facName);
                        ?>
                        <option
                            value="<?= $facultyId ?>"
                            data-search="<?= userCreateEscape($searchBlob) ?>"
                            data-label="<?= userCreateEscape($labelText) ?>"
                        >
                            <?= userCreateEscape($labelText) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div id="ucFacultyPreview" class="uc-faculty-preview">
                    Linked Faculty: <span id="ucFacultyPreviewText"></span>
                </div>

                <?php if (empty($availableFaculty)): ?>
                    <span class="uc-error-text">
                        No available Faculty records found. Please add a Faculty record first.
                    </span>
                <?php else: ?>
                    <span class="uc-help-text">
                        Select the existing Faculty record to link to this account.
                    </span>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div class="uc-actions">
                <button type="submit" class="uc-btn uc-btn-primary">
                    Create User
                </button>

                <a href="/AIS/users" class="uc-btn uc-btn-outline">
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

<script>
// 1. Password Show/Hide Toggle (delegated & scoped to wrapper)
document.addEventListener('click', function (event) {
    const toggleBtn = event.target.closest('#ucTogglePassword');
    if (!toggleBtn) return;

    event.preventDefault();

    const wrap = toggleBtn.closest('.uc-password-wrap');
    const passwordInput = wrap
        ? wrap.querySelector('input[name="password"]')
        : document.getElementById('password');

    if (!passwordInput) return;

    const isHidden = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
    toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
});

function initUserCreateForm() {
    // 2. Live Account Status Indicator
    const statusSelect = document.getElementById('account_status');
    const statusDot = document.getElementById('ucStatusDot');
    const statusText = document.getElementById('ucStatusText');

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

    // 3. Conditional Faculty Field + Live Faculty Search
    const roleSelect = document.getElementById('role_id');
    const facultyField = document.getElementById('facultyField');
    const facultySelect = document.getElementById('faculty_id');
    const facultySearch = document.getElementById('ucFacultySearch');
    const facultyPreview = document.getElementById('ucFacultyPreview');
    const facultyPreviewText = document.getElementById('ucFacultyPreviewText');

    const allFacultyOptions = facultySelect
        ? Array.from(facultySelect.options).slice(1)
        : [];

    function updateFacultyPreview() {
        if (!facultySelect || !facultyPreview || !facultyPreviewText) return;
        const selected = facultySelect.options[facultySelect.selectedIndex];
        if (!selected || !selected.value) {
            facultyPreview.classList.remove('is-visible');
            facultyPreviewText.textContent = '';
            return;
        }
        facultyPreviewText.textContent = selected.dataset.label || selected.textContent;
        facultyPreview.classList.add('is-visible');
    }

    function filterFacultyOptions() {
        if (!facultySelect) return;
        const query = facultySearch ? facultySearch.value.trim().toLowerCase() : '';
        const currentVal = facultySelect.value;

        const placeholder = facultySelect.options[0];
        facultySelect.innerHTML = '';
        facultySelect.appendChild(placeholder);

        let keptCurrent = false;
        allFacultyOptions.forEach(function (opt) {
            const blob = opt.dataset.search || '';
            if (!query || blob.includes(query)) {
                facultySelect.appendChild(opt);
                if (opt.value === currentVal) {
                    keptCurrent = true;
                }
            }
        });

        facultySelect.value = keptCurrent ? currentVal : '';
        updateFacultyPreview();
    }

    function toggleFacultyField() {
        if (!roleSelect || !facultyField || !facultySelect) return;

        const selectedOption = roleSelect.options[roleSelect.selectedIndex];
        const roleName = selectedOption ? (selectedOption.dataset.roleName || '') : '';
        const isFaculty = roleSelect.value === '4' || roleName === 'faculty';

        facultyField.style.display = isFaculty ? 'block' : 'none';

        facultySelect.disabled = !isFaculty;
        facultySelect.required = isFaculty;

        if (!isFaculty) {
            facultySelect.value = '';
            if (facultySearch) facultySearch.value = '';
            filterFacultyOptions();
        }
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', toggleFacultyField);
    }

    if (facultySearch) {
        facultySearch.addEventListener('input', filterFacultyOptions);
    }

    if (facultySelect) {
        facultySelect.addEventListener('change', updateFacultyPreview);
    }

    toggleFacultyField();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUserCreateForm);
} else {
    initUserCreateForm();
}
</script>