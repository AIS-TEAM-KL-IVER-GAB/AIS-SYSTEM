
<?php
/** @var string $title */
/** @var string|null $error */
?>

<section class="login-container">

    <div class="login-box">

        <h2>Welcome Back!</h2>
        <p>Please log in to your AIS account.</p>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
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
    Academic Information System
</p>

    </div>

</section>
