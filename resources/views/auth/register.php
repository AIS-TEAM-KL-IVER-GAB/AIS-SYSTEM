
<?php
/** @var string|null $error */
/** @var array $formData */
/** @var string $csrfToken */

$formData = $formData ?? [];
$csrfToken = $csrfToken ?? '';
?>

<section class="login-container">
    <div class="login-box">

        <h2>Create Applicant Account</h2>
        <p>Register using your personal Gmail account.</p>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="/AIS/register" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label for="first_name">First Name *</label>
                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($formData['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your first name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="middle_name">Middle Name</label>
                <input
                    type="text"
                    id="middle_name"
                    name="middle_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($formData['middle_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your middle name"
                >
            </div>

            <div class="form-group">
                <label for="last_name">Last Name *</label>
                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($formData['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter your last name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Personal Gmail Address *</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    value="<?= htmlspecialchars($formData['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="example@gmail.com"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password *</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    placeholder="At least 8 characters"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    placeholder="Re-enter your password"
                    required
                >
            </div>

            <button type="submit" class="login-button">
                Create Account
            </button>

        </form>

        <p class="login-footer">
            Already have an account?
            <a href="/AIS/login">Login here</a>
        </p>

        <p class="login-footer">
            Academic Information System
        </p>

    </div>
</section>
