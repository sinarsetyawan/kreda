<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi 2FA — <?= APP_NAME ?></title>
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/css/style.css') ?>">
</head>
<body class="<?= request()->getUserAgent()->isMobile() ? 'bg-mobile' : 'bg-desktop' ?>">

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-header">
            <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>" class="login-logo">
            <h1 class="login-title">Aktivasi Verifikasi 2 Langkah</h1>
            <p class="login-subtitle">Amankan akun Anda dengan Google Authenticator</p>
        </div>

        <?php if (session('error')): ?>
        <div class="alert alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <span><?= esc(session('error')) ?></span>
        </div>
        <?php endif; ?>

        <div style="text-align:center; margin-bottom:16px;">
            <img src="<?= $qrCodeDataUri ?>" alt="QR Code 2FA" style="width:200px;height:200px;border:1px solid #eee;border-radius:8px;padding:8px;background:#fff;">
        </div>

        <ol style="font-size:13px;color:#555;line-height:1.6;margin:0 0 16px;padding-left:20px;">
            <li>Install aplikasi <strong>Google Authenticator</strong> (atau Authy) di HP Anda.</li>
            <li>Scan QR code di atas dari aplikasi tersebut.</li>
            <li>Tidak bisa scan? Masukkan kode ini secara manual:</li>
        </ol>

        <div style="text-align:center;margin-bottom:20px;">
            <code style="display:inline-block;letter-spacing:2px;font-size:14px;background:#f5f5f5;padding:8px 14px;border-radius:6px;word-break:break-all;">
                <?= esc(chunk_split($manualKey, 4, ' ')) ?>
            </code>
        </div>

        <form id="setup2faForm" action="<?= base_url('login/setup-2fa') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="code">Masukkan kode 6 digit dari aplikasi Authenticator</label>
                <div class="input-wrap">
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        class="form-input"
                        placeholder="123456"
                        required
                        autofocus
                    >
                </div>
            </div>

            <button type="submit" class="btn-login" id="btnSetup">
                <div class="spinner"></div>
                <span class="btn-text">Aktifkan &amp; Lanjutkan</span>
            </button>
        </form>

        <div class="login-footer">
            <p>Sistem Informasi Kredit &copy; <?= date('Y') ?></p>
        </div>

    </div>
</div>

<script>
    document.getElementById('setup2faForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnSetup');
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
