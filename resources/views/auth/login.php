
<?php
/** @var string $title */
/** @var string|null $error */
?>

<section class="login-container">

    <div class="login-box">

        <h2>Welcome Back!</h2>
        <p>Please log in to your AIS account.</p>

        <?php if (!empty($error)): ?>
            <div
                class="error-message"
                role="alert"
                aria-live="assertive"
            >
                <span class="error-icon">&#9888;</span>
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <form action="/AIS/login" method="POST">

            <div class="form-group">
                <label for="email">Username or Email Address</label>

                <input
                    type="text"
                    id="email"
                    name="email"
                    placeholder="Enter your username or email"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="form-options">
                <label>
                    <input type="checkbox" name="remember">
                    Remember me
                </label>
            </div>

            <button type="submit" class="login-button">
                Login
            </button>

        </form>

<p class="login-footer">
    New applicant?
    <a href="/AIS/register">Create an account</a>
</p>

<p class="login-footer">
    KIG Technologies | Academic Information System
</p>
    </div>

</section>
