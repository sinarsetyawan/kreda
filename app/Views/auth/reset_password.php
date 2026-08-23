<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password — <?= APP_NAME ?></title>
    <meta name="description" content="Ubah password sistem <?= APP_NAME ?>">
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/css/style.css') ?>">
</head>
<body class="<?= request()->getUserAgent()->isMobile() ? 'bg-mobile' : 'bg-desktop' ?>">

<!-- Background layers -->
<div class="bg-canvas">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>
<div class="bg-grid"></div>
<div class="particles" id="particles"></div>

<!-- Main Card -->
<div class="login-wrapper">
    <div class="login-card">

        <!-- Header -->
        <div class="login-header">
            <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>" class="login-logo">
            <h1 class="login-title">Ubah Password</h1>
            <p class="login-subtitle">Buat password baru untuk akun Anda</p>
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

        <!-- Reset Password Form -->
        <form id="resetForm" action="<?= base_url('reset-password') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">

            <!-- Password Baru -->
            <div class="form-group">
                <label class="form-label" for="password">Password Baru</label>
                <div class="input-wrap">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-input"
                        placeholder="Minimal 6 karakter"
                        autocomplete="new-password"
                        required
                    >
                    <span class="input-icon">
                        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </span>
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Toggle password visibility">
                        <svg id="eyeIcon" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="eyeOffIcon" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none">
                            <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>
                <span class="form-error-msg" id="passwordError">Password minimal 6 karakter.</span>
            </div>

            <!-- Konfirmasi Password -->
            <div class="form-group">
                <label class="form-label" for="password_confirm">Konfirmasi Password</label>
                <div class="input-wrap">
                    <input
                        id="password_confirm"
                        name="password_confirm"
                        type="password"
                        class="form-input"
                        placeholder="Ulangi password baru"
                        autocomplete="new-password"
                        required
                    >
                    <span class="input-icon">
                        <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </span>
                </div>
                <span class="form-error-msg" id="confirmError">Konfirmasi password tidak cocok.</span>
            </div>

            <button type="submit" class="btn-login" id="btnSubmit">
                <div class="spinner"></div>
                <span class="btn-text">Ubah Password</span>
                <span class="btn-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M5 12h14m-7-7l7 7-7 7"/>
                    </svg>
                </span>
            </button>
        </form>

        <!-- Footer -->
        <div class="login-footer">
            <p><a href="<?= base_url('login') ?>" class="forgot-link">&larr; Kembali ke Login</a></p>
        </div>

    </div>
</div>

<script>
    /* FLOATING PARTICLES */
    (function () {
        const container = document.getElementById('particles');
        for (let i = 0; i < 20; i++) {
            const p = document.createElement('div');
            p.className = 'particle';
            p.style.cssText = `
                left:${Math.random() * 100}%;
                width:${2 + Math.random() * 4}px;
                height:${2 + Math.random() * 4}px;
                animation-duration:${8 + Math.random() * 14}s;
                animation-delay:${-Math.random() * 20}s;
                opacity:${0.2 + Math.random() * 0.4};
            `;
            container.appendChild(p);
        }
    })();

    /* PASSWORD TOGGLE */
    const pwdInput   = document.getElementById('password');
    const toggleBtn  = document.getElementById('togglePassword');
    const eyeIcon    = document.getElementById('eyeIcon');
    const eyeOffIcon = document.getElementById('eyeOffIcon');
    toggleBtn.addEventListener('click', function () {
        const isHidden = pwdInput.type === 'password';
        pwdInput.type = isHidden ? 'text' : 'password';
        eyeIcon.style.display    = isHidden ? 'none' : '';
        eyeOffIcon.style.display = isHidden ? '' : 'none';
    });

    /* RIPPLE EFFECT */
    document.getElementById('btnSubmit').addEventListener('click', function (e) {
        const b = this, rect = b.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const ripple = document.createElement('span');
        ripple.className = 'ripple';
        ripple.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - rect.left - size / 2}px;top:${e.clientY - rect.top - size / 2}px;`;
        b.appendChild(ripple);
        setTimeout(() => ripple.remove(), 700);
    });

    /* VALIDATION + LOADING */
    const form    = document.getElementById('resetForm');
    const confirm = document.getElementById('password_confirm');
    const pwdErr  = document.getElementById('passwordError');
    const confErr = document.getElementById('confirmError');
    const btn     = document.getElementById('btnSubmit');

    function showError(input, errEl, message) {
        errEl.textContent = message;
        errEl.classList.add('show');
        input.style.borderColor = 'var(--danger)';
        input.classList.add('shake');
        input.addEventListener('animationend', () => input.classList.remove('shake'), { once: true });
    }
    pwdInput.addEventListener('input', () => { pwdErr.classList.remove('show'); pwdInput.style.borderColor = ''; });
    confirm.addEventListener('input',  () => { confErr.classList.remove('show'); confirm.style.borderColor = ''; });

    form.addEventListener('submit', function (e) {
        let valid = true;
        if (pwdInput.value.length < 6) {
            e.preventDefault();
            showError(pwdInput, pwdErr, 'Password minimal 6 karakter.');
            valid = false;
        }
        if (confirm.value !== pwdInput.value) {
            e.preventDefault();
            showError(confirm, confErr, 'Konfirmasi password tidak cocok.');
            valid = false;
        }
        if (valid) {
            btn.classList.add('loading');
            btn.disabled = true;
        }
    });

    /* AUTO DISMISS ALERTS */
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s, transform 0.5s';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-8px)';
            setTimeout(() => el.remove(), 500);
        }, 8000);
    });
</script>

</body>
</html>
