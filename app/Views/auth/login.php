<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <meta name="description" content="Halaman login sistem <?= APP_NAME ?>">
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/css/style.css') ?>">
</head>
<body class="<?= request()->getUserAgent()->isMobile() ? 'bg-mobile' : 'bg-desktop' ?>">

<!-- Main Login Card -->
<div class="login-wrapper">
    <div class="login-card">

        <!-- Header -->
        <div class="login-header">
            <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>" class="login-logo">

            <h1 class="login-title">Selamat Datang</h1>
            <p class="login-subtitle">Masuk ke Sistem <?= APP_NAME ?></p>
        </div>

        <!-- Alerts -->
        <?php if (session('error')): ?>
        <div class="alert alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <span><?= esc(session('error')) ?></span>
        </div>
        <?php endif; ?>

        <?php if (session('success')): ?>
        <div class="alert alert-success" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span><?= esc(session('success')) ?></span>
        </div>
        <?php endif; ?>

        <?php if (session('errors')): ?>
        <div class="alert alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <ul style="margin:0;padding-left:16px;">
                <?php foreach (session('errors') as $err): ?>
                    <li><?= esc($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" action="<?= base_url('login/authenticate') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <!-- Username / Email -->
            <div class="form-group">
                <label class="form-label" for="login">Username atau Email</label>
                <div class="input-wrap">
                    <input
                        id="login"
                        name="login"
                        type="text"
                        class="form-input"
                        placeholder="Masukkan username atau email"
                        value="<?= old('login') ?>"
                        autocomplete="username"
                        required
                    >
                    <span class="input-icon">
                        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                </div>
                <span class="form-error-msg" id="loginError">Username atau email wajib diisi.</span>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-wrap">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-input"
                        placeholder="Masukkan password Anda"
                        autocomplete="current-password"
                        required
                    >
                    <span class="input-icon">
                        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </span>
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Toggle password visibility">
                        <!-- Eye icon -->
                        <svg id="eyeIcon" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <!-- Eye-off icon (hidden by default) -->
                        <svg id="eyeOffIcon" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none">
                            <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>
                <span class="form-error-msg" id="passwordError">Password wajib diisi (min. 6 karakter).</span>
            </div>

            <!-- Remember Me & Forgot Password -->
            <div class="form-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    Ingat saya
                </label>
                <a href="<?= base_url('forgot-password') ?>" class="forgot-link">Lupa password?</a>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn-login" id="btnLogin">
                <div class="spinner"></div>
                <span class="btn-text">Masuk</span>
                <span class="btn-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M5 12h14m-7-7l7 7-7 7"/>
                    </svg>
                </span>
            </button>

        </form>

        <!-- Footer -->
        <div class="login-footer">
            <p>Sistem Informasi Kredit &copy; <?= date('Y') ?></p>
            <span class="badge">
                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                </svg>
                Koneksi Aman
            </span>
        </div>

    </div>
</div>

<script>
    /* =========================================
       PASSWORD TOGGLE
    ========================================= */
    const pwdInput   = document.getElementById('password');
    const toggleBtn  = document.getElementById('togglePassword');
    const eyeIcon    = document.getElementById('eyeIcon');
    const eyeOffIcon = document.getElementById('eyeOffIcon');

    toggleBtn.addEventListener('click', function () {
        const isHidden = pwdInput.type === 'password';
        pwdInput.type  = isHidden ? 'text' : 'password';
        eyeIcon.style.display    = isHidden ? 'none' : '';
        eyeOffIcon.style.display = isHidden ? '' : 'none';
    });

    /* =========================================
       RIPPLE EFFECT ON BUTTON
    ========================================= */
    document.getElementById('btnLogin').addEventListener('click', function (e) {
        const btn    = this;
        const rect   = btn.getBoundingClientRect();
        const size   = Math.max(rect.width, rect.height);
        const x      = e.clientX - rect.left - size / 2;
        const y      = e.clientY - rect.top  - size / 2;
        const ripple = document.createElement('span');
        ripple.className = 'ripple';
        ripple.style.cssText = `width:${size}px;height:${size}px;left:${x}px;top:${y}px;`;
        btn.appendChild(ripple);
        setTimeout(() => ripple.remove(), 700);
    });

    /* =========================================
       FORM VALIDATION + LOADING STATE
    ========================================= */
    const loginForm  = document.getElementById('loginForm');
    const loginInput = document.getElementById('login');
    const loginErr   = document.getElementById('loginError');
    const passwordErr = document.getElementById('passwordError');
    const btnLogin   = document.getElementById('btnLogin');

    function showError(input, errEl, message) {
        errEl.textContent = message;
        errEl.classList.add('show');
        input.style.borderColor = 'var(--danger)';
        input.classList.add('shake');
        input.addEventListener('animationend', () => input.classList.remove('shake'), { once: true });
    }

    function clearError(input, errEl) {
        errEl.classList.remove('show');
        input.style.borderColor = '';
    }

    loginInput.addEventListener('input', () => clearError(loginInput, loginErr));
    pwdInput.addEventListener('input',   () => clearError(pwdInput, passwordErr));

    loginForm.addEventListener('submit', function (e) {
        let valid = true;

        if (loginInput.value.trim().length < 3) {
            e.preventDefault();
            showError(loginInput, loginErr, 'Username atau email minimal 3 karakter.');
            valid = false;
        }

        if (pwdInput.value.length < 6) {
            e.preventDefault();
            showError(pwdInput, passwordErr, 'Password minimal 6 karakter.');
            valid = false;
        }

        if (valid) {
            btnLogin.classList.add('loading');
            btnLogin.disabled = true;
        }
    });

    /* =========================================
       AUTO DISMISS ALERTS AFTER 6s
    ========================================= */
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s, transform 0.5s';
            el.style.opacity    = '0';
            el.style.transform  = 'translateY(-8px)';
            setTimeout(() => el.remove(), 500);
        }, 6000);
    });
</script>

</body>
</html>
