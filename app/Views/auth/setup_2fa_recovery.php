<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recovery Codes — <?= APP_NAME ?></title>
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/custom/css/style.css') ?>">
</head>
<body class="<?= request()->getUserAgent()->isMobile() ? 'bg-mobile' : 'bg-desktop' ?>">

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-header">
            <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>" class="login-logo">
            <h1 class="login-title">Simpan Recovery Code Anda</h1>
            <p class="login-subtitle">2FA berhasil diaktifkan</p>
        </div>

        <div class="alert alert-error" role="alert" style="align-items:flex-start;">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:2px;">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>Kode di bawah ini <strong>hanya ditampilkan satu kali</strong>. Simpan di tempat aman (mis. password manager) — gunakan sebagai pengganti kode Authenticator jika HP Anda hilang atau rusak. Setiap kode hanya bisa dipakai sekali.</span>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:16px 0 20px;">
            <?php foreach ($codes as $code): ?>
                <code style="display:block;text-align:center;letter-spacing:1px;font-size:13px;background:#f5f5f5;padding:8px 6px;border-radius:6px;"><?= esc($code) ?></code>
            <?php endforeach; ?>
        </div>

        <a href="<?= base_url('dashboard') ?>" class="btn-login" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
            <span class="btn-text">Saya Sudah Menyimpan Kode Ini, Lanjutkan</span>
        </a>

        <div class="login-footer">
            <p>Sistem Informasi Kredit &copy; <?= date('Y') ?></p>
        </div>

    </div>
</div>

</body>
</html>
