<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2FA — <?= APP_NAME ?></title>
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/css/style.css') ?>">
</head>
<body class="<?= request()->getUserAgent()->isMobile() ? 'bg-mobile' : 'bg-desktop' ?>">

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-header">
            <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>" class="login-logo">
            <h1 class="login-title">Verifikasi 2 Langkah</h1>
            <p class="login-subtitle">Masukkan kode dari aplikasi Google Authenticator Anda</p>
        </div>

        <?php if (session('error')): ?>
        <div class="alert alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <span><?= esc(session('error')) ?></span>
        </div>
        <?php endif; ?>

        <form id="verify2faForm" action="<?= base_url('login/verify-2fa') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="code">Kode Verifikasi</label>
                <div class="input-wrap">
                    <input
                        id="code"
                        name="code"
                        type="text"
                        autocomplete="one-time-code"
                        maxlength="20"
                        class="form-input"
                        placeholder="123456 atau recovery code"
                        autocapitalize="characters"
                        required
                        autofocus
                    >
                </div>
                <span class="form-error-msg" style="display:block;color:#888;font-size:12px;margin-top:6px;">
                    Kehilangan akses ke HP Anda? Masukkan salah satu recovery code Anda sebagai gantinya.
                </span>
            </div>

            <button type="submit" class="btn-login" id="btnVerify">
                <div class="spinner"></div>
                <span class="btn-text">Verifikasi</span>
            </button>
        </form>

        <div class="login-footer">
            <p>Sistem Informasi Kredit &copy; <?= date('Y') ?></p>
        </div>

    </div>
</div>

<script>
    document.getElementById('verify2faForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnVerify');
        btn.classList.add('loading');
        btn.disabled = true;
    });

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
