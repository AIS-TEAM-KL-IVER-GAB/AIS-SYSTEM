<?php
/** @var string $title */
/** @var string|null $error */
/** @var string|null $csrfToken */

$logoUrl = '/assets/images/logo.jpg';
$logoFallbackUrl = '/AIS/assets/images/logo.jpg';
?>

<style>
    /* Hide the shared layout's top-right Login button on the login screen */
    body > header,
    body > nav,
    .navbar,
    .topbar,
    .header-actions {
        display: none !important;
    }

    html,
    body {
        width: 100%;
        min-height: 100%;
        margin: 0;
        padding: 0;
        background-color: #f6f8fc;
    }

    body.guest-view,
    body {
        height: auto !important;
        min-height: 100vh;
        min-height: 100dvh;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        background-color: #f6f8fc;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 900' preserveAspectRatio='none'%3E%3Cpath fill='%23dce5f8' d='M1130 0h310v900H620c12-190-55-315-80-455-35-195 155-330 355-360 110-16 190-35 235-85z'/%3E%3Cpath fill='%23b9ccf2' d='M1440 95v805H825c-18-135 58-225 130-310 120-140 285-230 375-395 32-58 68-90 110-100z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-size: 100% 100%;
        background-position: center center;
        background-attachment: fixed;
    }

    /* Remove the 20px outer gutter added by the shared layout */
    body.guest-view main {
        width: 100%;
        min-height: 100vh;
        min-height: 100dvh;
        padding: 0 !important;
        margin: 0 !important;
    }

    .auth {
        position: relative;
        min-height: 100vh;
        min-height: 100dvh;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
        box-sizing: border-box;
        background: transparent;
    }

    .auth-card {
        position: relative;
        z-index: 1;
        display: grid;
        grid-template-columns: 1fr 1fr;
        width: 100%;
        max-width: 860px;
        min-height: 460px;
        background: #fff;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 16px 40px rgba(31, 60, 136, 0.16);
    }

    .auth-info {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 36px 32px 26px;
        color: #fff;
        background-color: #1f3c88;
        background-image:
            url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 500 130' preserveAspectRatio='none'%3E%3Cpath fill='rgba(255,255,255,0.12)' d='M0 24c135 66 290 88 500 32v74H0z'/%3E%3Cpath fill='rgba(255,255,255,0.18)' d='M0 74c155-36 320-18 500 28v28H0z'/%3E%3C/svg%3E"),
            linear-gradient(160deg, #1f3c88 0%, #2a4fb0 100%);
        background-repeat: no-repeat, no-repeat;
        background-position: bottom center, center;
        background-size: 100% 112px, cover;
        overflow: hidden;
    }

    .auth-brand {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: 11px;
        align-self: flex-start;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #c9d6f5;
    }

    .auth-logo-badge {
        width: 40px;
        height: 40px;
        border-radius: 9px;
        background: #fff;
        padding: 3px;
        box-sizing: border-box;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.18);
        flex-shrink: 0;
        overflow: hidden;
    }

    .auth-logo {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
        transform: scale(1.22);
    }

    .auth-slides {
        position: relative;
        z-index: 1;
        flex: 1;
        display: flex;
        align-items: center;
        padding-bottom: 18px;
    }

    .auth-slide { display: none; width: 100%; }

    .auth-slide.active {
        display: block;
        animation: authFade .5s ease;
    }

    @keyframes authFade {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: none; }
    }

    .auth-slide h3 { margin: 0 0 12px; font-size: 22px; }

    .auth-slide p {
        margin: 0;
        font-size: 14px;
        line-height: 1.7;
        color: #dfe7fb;
    }

    .auth-slide ul { margin: 0; padding: 0; list-style: none; }

    .auth-slide li {
        padding: 6px 0 6px 26px;
        position: relative;
        font-size: 14px;
        color: #eef2fd;
    }

    .auth-slide li::before {
        content: "\2713";
        position: absolute;
        left: 0;
        top: 6px;
        font-weight: 700;
        color: #9fdcb8;
    }

    .auth-dots {
        position: relative;
        z-index: 1;
        display: flex;
        gap: 8px;
    }

    .auth-dots button {
        width: 9px;
        height: 9px;
        padding: 0;
        border: none;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.45);
        cursor: pointer;
        transition: background .2s ease, transform .2s ease;
    }

    .auth-dots button.active {
        background: #fff;
        transform: scale(1.25);
    }

    .auth-form {
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 36px 34px;
    }

    .auth-form h2 {
        margin: 0 0 4px;
        font-size: 26px;
        color: #1f3c88;
    }

    .auth-form > p {
        margin: 0 0 22px;
        font-size: 14px;
        color: #666;
    }

    .error-message,
    .success-message {
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 14px;
        margin-bottom: 16px;
    }

    .error-message {
        background: #fde8e8;
        color: #b42318;
        border: 1px solid #f5c2c0;
    }

    .success-message {
        background: #e8f7ee;
        color: #176b3a;
        border: 1px solid #b7e4c7;
    }

    .form-group { margin-bottom: 16px; }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #333;
    }

    .input-wrap { position: relative; }

    .form-group input[type="text"],
    .form-group input[type="password"] {
        width: 100%;
        box-sizing: border-box;
        padding: 12px 14px;
        font-size: 15px;
        font-family: inherit;
        border: 1px solid #ccd3e0;
        border-radius: 8px;
        background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .form-group input:focus {
        outline: none;
        border-color: #1f3c88;
        box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.15);
    }

    .toggle-password {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        padding: 6px 10px;
        font-size: 12px;
        font-weight: 600;
        font-family: inherit;
        color: #1f3c88;
        background: transparent;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }

    .toggle-password:hover { background: #e8eefb; }

    .form-options { margin-bottom: 20px; }

    .form-options label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: #555;
        cursor: pointer;
    }

    .form-options input {
        width: 16px;
        height: 16px;
        accent-color: #1f3c88;
    }

    .login-button {
        width: 100%;
        padding: 12px;
        font-size: 16px;
        font-weight: 600;
        font-family: inherit;
        color: #fff;
        background: #1f3c88;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background .2s ease;
    }

    .login-button:hover { background: #2a4fb0; }

    .register-prompt {
        margin: 20px 0 0;
        padding: 16px 12px;
        text-align: center;
        background: #f3f6fc;
        border: 1px solid #e0e7f4;
        border-radius: 10px;
        font-size: 13px;
        color: #555;
        line-height: 1.7;
    }

    .register-prompt strong {
        display: block;
        color: #263b68;
        font-size: 14px;
    }

    .register-link {
        display: inline-block;
        margin-top: 4px;
        color: #1f3c88;
        font-weight: 700;
        text-decoration: none;
    }

    .register-link:hover {
        color: #2a4fb0;
        text-decoration: underline;
    }

    .login-note {
        margin: 18px 0 0;
        font-size: 12px;
        line-height: 1.6;
        color: #8a93a6;
    }

    @media (max-width: 720px) {
        .auth-card { grid-template-columns: 1fr; }
        .auth-info { min-height: 230px; padding: 26px 22px 20px; }
        .auth-form { padding: 28px 22px; }
    }
</style>

<section class="auth">
    <div class="auth-card">

        <div class="auth-info">
            <div class="auth-brand">
                <span class="auth-logo-badge">
                    <img
                        src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"
                        data-fallback="<?= htmlspecialchars($logoFallbackUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="AIS Portal Logo"
                        class="auth-logo"
                        onerror="if (!this.dataset.tried) { this.dataset.tried = '1'; this.src = this.dataset.fallback; } else { this.parentElement.style.display = 'none'; }"
                    >
                </span>
                <span>AIS Portal</span>
            </div>

            <div class="auth-slides">
                <div class="auth-slide active">
                    <h3>Welcome to AIS</h3>
                    <ul>
                        <li>View your academic records</li>
                        <li>Check class schedules</li>
                        <li>See grades and standing</li>
                        <li>Track balances and payments</li>
                    </ul>
                </div>

                <div class="auth-slide">
                    <h3>For Students</h3>
                    <p>Sign in to see your profile, class schedule, grades and payments in one place.</p>
                </div>

                <div class="auth-slide">
                    <h3>For Staff</h3>
                    <p>Registrar, cashier and administrators manage enrollment, grading and payments from their own dashboard.</p>
                </div>

                <div class="auth-slide">
                    <h3>Need Help?</h3>
                    <p>Forgot your password or can’t sign in? Please contact your system administrator.</p>
                </div>
            </div>

            <div class="auth-dots" id="authDots"></div>
        </div>

        <div class="auth-form">
            <h2>Welcome Back!</h2>
            <p>Please log in to your AIS account.</p>

            <?php if (!empty($error)): ?>
                <div class="error-message" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (($_GET['registered'] ?? '') === '1'): ?>
                <div class="success-message" role="status">
                    Your Applicant account has been created successfully.
                    You may now log in using your registered email and password.
                </div>
            <?php endif; ?>

            <form action="/login" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >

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
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                        >Show</button>
                    </div>
                </div>

                <div class="form-options">
                    <label>
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="login-button">Login</button>

            </form>

            <div class="register-prompt">
                <strong>New Applicant?</strong>
                Don't have an AIS account yet?
                <a href="/register" class="register-link">
                    Create an Account
                </a>
            </div>

            <p class="login-note">
                Your account details are used only to sign you in to the Academic Information System.
            </p>
        </div>

    </div>
</section>

<script>
(function () {
    var logoImg = document.querySelector('.auth-logo');
    if (logoImg) {
        var stripBlackBg = function () {
            if (!logoImg.naturalWidth || logoImg.dataset.cleaned) return;
            try {
                var canvas = document.createElement('canvas');
                canvas.width = logoImg.naturalWidth;
                canvas.height = logoImg.naturalHeight;
                var ctx = canvas.getContext('2d');
                ctx.drawImage(logoImg, 0, 0);
                var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                var d = imgData.data;
                for (var i = 0; i < d.length; i += 4) {
                    if (d[i] < 18 && d[i + 1] < 18 && d[i + 2] < 24) {
                        d[i + 3] = 0;
                    }
                }
                ctx.putImageData(imgData, 0, 0);
                logoImg.dataset.cleaned = '1';
                logoImg.src = canvas.toDataURL('image/png');
            } catch (e) {}
        };

        if (logoImg.complete) {
            stripBlackBg();
        } else {
            logoImg.addEventListener('load', stripBlackBg);
        }
    }

    var slides = document.querySelectorAll('.auth-slide');
    var dotsBox = document.getElementById('authDots');

    if (slides.length && dotsBox && !dotsBox.dataset.initialized) {
        dotsBox.dataset.initialized = '1';

        var current = 0;
        var timer = null;

        slides.forEach(function (_, i) {
            var dot = document.createElement('button');

            dot.type = 'button';
            dot.setAttribute('aria-label', 'Slide ' + (i + 1));

            dot.addEventListener('click', function () {
                show(i);
                restart();
            });

            dotsBox.appendChild(dot);
        });

        var dots = dotsBox.querySelectorAll('button');

        function show(i) {
            slides[current].classList.remove('active');
            dots[current].classList.remove('active');

            current = i;

            slides[current].classList.add('active');
            dots[current].classList.add('active');
        }

        function restart() {
            clearInterval(timer);

            timer = setInterval(function () {
                show((current + 1) % slides.length);
            }, 5000);
        }

        dots[0].classList.add('active');
        restart();
    }

    var pw = document.getElementById('password');
    var toggle = document.getElementById('togglePassword');

    if (pw && toggle && !toggle.dataset.initialized) {
        toggle.dataset.initialized = '1';

        toggle.addEventListener('click', function () {
            var hidden = pw.type === 'password';

            pw.type = hidden ? 'text' : 'password';
            toggle.textContent = hidden ? 'Hide' : 'Show';
        });
    }
})();
</script>