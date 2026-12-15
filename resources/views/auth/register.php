<?php
/**
 * @var string|null $error
 * @var array<string, mixed>|null $formData
 * @var string|null $csrfToken
 */

$formData = isset($formData) && is_array($formData) ? $formData : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

function registerEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<style>
    .ar-wrapper {
        --ar-surface: #ffffff;
        --ar-border: #e2e8f0;
        --ar-text: #0f172a;
        --ar-muted: #64748b;
        --ar-primary: #2563eb;
        --ar-primary-hover: #1d4ed8;
        min-height: calc(100vh - 80px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 28px 16px;
        color: var(--ar-text);
        font-family: inherit;
    }

    .ar-card {
        width: 100%;
        max-width: 560px;
        background: var(--ar-surface);
        border: 1px solid var(--ar-border);
        border-radius: 14px;
        padding: 28px 30px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        box-sizing: border-box;
    }

    .ar-header {
        margin-bottom: 20px;
    }

    .ar-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 5px;
    }

    .ar-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ar-text);
    }

    .ar-subtitle {
        margin: 5px 0 0;
        font-size: 13.5px;
        color: var(--ar-muted);
    }

    .ar-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        border-radius: 8px;
        padding: 11px 14px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 18px;
    }

    .ar-name-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }

    .ar-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 16px;
    }

    .ar-group {
        margin-bottom: 16px;
    }

    .ar-label {
        display: block;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
    }

    .ar-req {
        color: #dc2626;
    }

    .ar-input {
        width: 100%;
        padding: 9.5px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--ar-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ar-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ar-help {
        display: block;
        margin-top: 5px;
        font-size: 12px;
        color: var(--ar-muted);
    }

    /* Password Field with Toggle */
    .ar-password-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .ar-password-input {
        padding-right: 64px;
    }

    .ar-toggle-btn {
        position: absolute;
        right: 7px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 4px 8px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ar-toggle-btn:hover {
        background: #e2e8f0;
    }

    .ar-match-status {
        display: none;
        margin-top: 6px;
        font-size: 12px;
        font-weight: 600;
    }

    .ar-match-status.is-match {
        display: block;
        color: #15803d;
    }

    .ar-match-status.is-mismatch {
        display: block;
        color: #b91c1c;
    }

    /* Submit Button */
    .ar-submit-btn {
        width: 100%;
        padding: 11px 16px;
        margin-top: 6px;
        background: var(--ar-primary);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
        transition: background-color 0.15s ease;
    }

    .ar-submit-btn:hover {
        background: var(--ar-primary-hover);
    }

    /* Footer Links */
    .ar-footer {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
        text-align: center;
        font-size: 13px;
        color: var(--ar-muted);
    }

    .ar-footer p {
        margin: 4px 0;
    }

    .ar-footer a {
        color: var(--ar-primary);
        font-weight: 600;
        text-decoration: none;
    }

    .ar-footer a:hover {
        text-decoration: underline;
    }

    @media (max-width: 600px) {
        .ar-card {
            padding: 20px 18px;
        }
        .ar-name-grid,
        .ar-two-col {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="ar-wrapper">
    <div class="ar-card">

        <div class="ar-header">
            <div class="ar-eyebrow">Academic Information System</div>
            <h2 class="ar-title">Create Applicant Account</h2>
            <p class="ar-subtitle">Register using your personal Gmail account to start your application.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="ar-alert-error" role="alert">
                <?= registerEscape($error) ?>
            </div>
        <?php endif; ?>

        <form action="/AIS/register" method="POST" id="applicantRegisterForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= registerEscape($csrfToken) ?>"
            >

            <!-- Name Fields -->
            <div class="ar-name-grid">
                <div>
                    <label class="ar-label" for="first_name">
                        First Name <span class="ar-req">*</span>
                    </label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        class="ar-input"
                        maxlength="100"
                        autocomplete="given-name"
                        value="<?= registerEscape($formData['first_name'] ?? '') ?>"
                        placeholder="First name"
                        required
                    >
                </div>

                <div>
                    <label class="ar-label" for="middle_name">
                        Middle Name
                    </label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        class="ar-input"
                        maxlength="100"
                        autocomplete="additional-name"
                        value="<?= registerEscape($formData['middle_name'] ?? '') ?>"
                        placeholder="Optional"
                    >
                </div>

                <div>
                    <label class="ar-label" for="last_name">
                        Last Name <span class="ar-req">*</span>
                    </label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        class="ar-input"
                        maxlength="100"
                        autocomplete="family-name"
                        value="<?= registerEscape($formData['last_name'] ?? '') ?>"
                        placeholder="Last name"
                        required
                    >
                </div>
            </div>

            <!-- Personal Gmail Address -->
            <div class="ar-group">
                <label class="ar-label" for="email">
                    Personal Gmail Address <span class="ar-req">*</span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="ar-input"
                    maxlength="150"
                    autocomplete="email"
                    value="<?= registerEscape($formData['email'] ?? '') ?>"
                    placeholder="example@gmail.com"
                    required
                >
                <span class="ar-help">
                    Use an active personal Gmail account for application updates and notifications.
                </span>
            </div>

            <!-- Password & Confirm Password -->
            <div class="ar-two-col">
                <div>
                    <label class="ar-label" for="password">
                        Password <span class="ar-req">*</span>
                    </label>
                    <div class="ar-password-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="ar-input ar-password-input"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Min. 8 characters"
                            required
                        >
                        <button
                            type="button"
                            class="ar-toggle-btn"
                            data-target="password"
                            aria-label="Toggle password visibility"
                        >
                            Show
                        </button>
                    </div>
                    <span class="ar-help">At least 8 characters.</span>
                </div>

                <div>
                    <label class="ar-label" for="confirm_password">
                        Confirm Password <span class="ar-req">*</span>
                    </label>
                    <div class="ar-password-wrap">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="ar-input ar-password-input"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Re-enter password"
                            required
                        >
                        <button
                            type="button"
                            class="ar-toggle-btn"
                            data-target="confirm_password"
                            aria-label="Toggle confirm password visibility"
                        >
                            Show
                        </button>
                    </div>
                    <span id="arPasswordMatch" class="ar-match-status"></span>
                </div>
            </div>

            <button type="submit" class="ar-submit-btn">
                Create Account
            </button>

        </form>

        <div class="ar-footer">
            <p>
                Already have an account?
                <a href="/AIS/login">Login here</a>
            </p>
            <p style="font-size:12px;color:#94a3b8;">
                Academic Information System
            </p>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Show/Hide Password Toggles
    document.querySelectorAll('.ar-toggle-btn[data-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
        });
    });

    // 2. Live Password Match Indicator
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const matchStatus = document.getElementById('arPasswordMatch');

    function checkPasswordMatch() {
        if (!passwordInput || !confirmInput || !matchStatus) return;

        const passVal = passwordInput.value;
        const confirmVal = confirmInput.value;

        matchStatus.classList.remove('is-match', 'is-mismatch');

        if (confirmVal.length === 0) {
            matchStatus.textContent = '';
            return;
        }

        if (passVal === confirmVal) {
            matchStatus.textContent = 'Passwords match';
            matchStatus.classList.add('is-match');
        } else {
            matchStatus.textContent = 'Passwords do not match';
            matchStatus.classList.add('is-mismatch');
        }
    }

    if (passwordInput && confirmInput) {
        passwordInput.addEventListener('input', checkPasswordMatch);
        confirmInput.addEventListener('input', checkPasswordMatch);
    }
});
</script>