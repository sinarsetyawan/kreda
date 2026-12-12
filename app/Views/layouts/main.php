<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Dashboard' ?> — <?= APP_NAME ?></title>
    <link rel="icon" type="image/webp" href="<?= base_url('assets/logo_brand.webp') ?>">

    <!-- ① Inter Font — lokal (300–700) -->
    <link rel="stylesheet" href="<?= base_url('assets/custom/fonts/inter/inter.css') ?>">

    <!-- ② Font Awesome 6.5.1 — lokal -->
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">

    <!-- ③ Admin CSS — lokal -->
    <link rel="stylesheet" href="<?= base_url('assets/admin/css/admin.css') ?>">

    <!-- ④ Tailwind CSS play-CDN — lokal -->
    <script src="<?= base_url('assets/tailwind/tailwind.min.js') ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50:  '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'] }
                }
            }
        }
    </script>

    <!-- ⑤ jQuery 3.7.1 — lokal -->
    <script src="<?= base_url('assets/jquery/jquery.min.js') ?>"></script>

    <!-- ⑥ Chart.js 4.4.0 — lokal -->
    <script src="<?= base_url('assets/chartjs/chart.umd.min.js') ?>"></script>
</head>
<body class="bg-slate-50 text-gray-800 antialiased">

<!-- Decorative dot-grid accent (top-right) — purely cosmetic, sits behind everything -->
<div class="app-bg-dots" aria-hidden="true"></div>

<!-- ══════════════════════════════════════════════════════════
     MOBILE OVERLAY
═══════════════════════════════════════════════════════════ -->
<div id="overlay"
     class="fixed inset-0 bg-black/40 backdrop-blur-[2px] z-30 hidden lg:hidden"></div>

<!-- ══════════════════════════════════════════════════════════
     SIDEBAR
═══════════════════════════════════════════════════════════ -->
<?= $this->include('layouts/sidebar/sidebar') ?>
<!-- ── / SIDEBAR ── -->


<!-- ══════════════════════════════════════════════════════════
     MAIN WRAPPER
═══════════════════════════════════════════════════════════ -->
<div id="main-wrapper" class="lg:ml-64 min-h-screen flex flex-col">

    <!-- ══════════════════════════════════════════════════
         TOP BAR
    ═══════════════════════════════════════════════════ -->
    <?= $this->include('layouts/topBar/top_bar') ?>
    <!-- ── / TOP BAR ── -->


    <!-- ══════════════════════════════════════════════════
         PAGE CONTENT
    ═══════════════════════════════════════════════════ -->
    <main class="flex-1 p-3 sm:p-4 lg:p-6">

        <!-- Page heading -->
        <?php if (isset($page_title)): ?>
        <div class="mb-5 sm:mb-6">
            <h2 class="text-lg sm:text-xl font-bold text-gray-900"><?= esc($page_title) ?></h2>
            <?php if (isset($page_subtitle)): ?>
            <p class="text-sm text-gray-500 mt-0.5"><?= esc($page_subtitle) ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Flash messages (single source of truth — jangan tambah di view masing-masing) -->
        <?php if (session()->getFlashdata('success')): ?>
        <div class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800
                    rounded-2xl px-4 py-3 mb-5 text-sm" role="alert">
            <i class="fa-solid fa-circle-check text-green-500 flex-shrink-0"></i>
            <span><?= esc(session()->getFlashdata('success')) ?></span>
        </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
        <div class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-800
                    rounded-2xl px-4 py-3 mb-5 text-sm" role="alert">
            <i class="fa-solid fa-circle-exclamation text-red-500 flex-shrink-0"></i>
            <span><?= esc(session()->getFlashdata('error')) ?></span>
        </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('warning')): ?>
        <div class="flex items-center gap-3 bg-amber-50 border border-amber-200 text-amber-800
                    rounded-2xl px-4 py-3 mb-5 text-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 flex-shrink-0"></i>
            <span><?= esc(session()->getFlashdata('warning')) ?></span>
        </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('errors')): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl px-4 py-3 mb-5 text-sm" role="alert">
            <p class="font-semibold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Periksa kembali input Anda:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <li><?= esc($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- ─ Section content ─ -->
        <?= $this->renderSection('content') ?>

    </main>
    <!-- ── / PAGE CONTENT ── -->


    <!-- ══════════════════════════════════════════════════
         FOOTER
    ═══════════════════════════════════════════════════ -->
    <footer class="bg-white border-t border-gray-200 px-4 sm:px-6 py-3.5">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-1.5">
            <p class="text-xs text-gray-400 text-center sm:text-left">
                &copy; <?= date('Y') ?> <span class="font-medium text-gray-500"><?= APP_NAME ?></span>.
                Semua hak dilindungi.
            </p>
            <div class="flex items-center gap-3 sm:gap-4 text-xs text-gray-400">
                <span>v<?= APP_VERSION ?? '1.0.0' ?></span>
                <span class="text-gray-200 hidden sm:inline">|</span>
                <a href="#" class="hover:text-primary-600 transition-colors hidden sm:inline">Kebijakan Privasi</a>
                <a href="#" class="hover:text-primary-600 transition-colors hidden sm:inline">Bantuan</a>
            </div>
        </div>
    </footer>
    <!-- ── / FOOTER ── -->

</div>
<!-- ── / MAIN WRAPPER ── -->


<!-- ══════════════════════════════════════════════════════════
     JAVASCRIPT
═══════════════════════════════════════════════════════════ -->
<script>
$(document).ready(function () {

    /* ── 1. Active link highlighting ─────────────────────────────
       Compare each link's data-href with current URL path.         */
    const currentPath = window.location.pathname;
    const currentHref = window.location.href;

    // Direct nav-link (e.g. Dashboard)
    $('.nav-link[data-href]').each(function () {
        const href = $(this).data('href') || '';
        const path = href.replace(window.location.origin, '');
        if (path && currentPath === path) {
            $(this).addClass('active');
        }
    });

    // Submenu links
    $('.submenu-link[data-href]').each(function () {
        const href = $(this).data('href') || '';
        const path = href.replace(window.location.origin, '');
        if (path && currentPath.startsWith(path)) {
            $(this).addClass('active');
            // open its parent submenu
            const $sub = $(this).closest('.submenu');
            $sub.addClass('open');
            $sub.closest('.nav-item').find('> a .submenu-arrow').addClass('rotate-90');
        }
    });

    /* ── 2. Submenu accordion ────────────────────────────────────  */
    $('.nav-item[data-submenu] > a').on('click', function (e) {
        e.preventDefault();
        if ($('#sidebar').hasClass('collapsed')) return;

        const $sub   = $('#submenu-' + $(this).closest('.nav-item').data('submenu'));
        const $arrow = $(this).find('.submenu-arrow');
        const isOpen = $sub.hasClass('open');

        // close all open submenus
        $('.submenu.open').removeClass('open');
        $('.submenu-arrow').removeClass('rotate-90');

        if (!isOpen) {
            $sub.addClass('open');
            $arrow.addClass('rotate-90');
        }
    });

    /* ── 3. Mobile sidebar toggle ───────────────────────────────  */
    $('#btn-sidebar-mobile').on('click', function () {
        $('#sidebar').toggleClass('-translate-x-full');
        $('#overlay').toggleClass('hidden');
    });

    $('#overlay').on('click', function () {
        $('#sidebar').addClass('-translate-x-full');
        $('#overlay').addClass('hidden');
    });

    // close sidebar when a link inside is clicked on mobile
    $('#sidebar a[href]:not([href="#"])').on('click', function () {
        if ($(window).width() < 1024) {
            $('#sidebar').addClass('-translate-x-full');
            $('#overlay').addClass('hidden');
        }
    });

    /* ── 4. Desktop sidebar collapse ─────────────────────────────  */
    let collapsed = false;
    $('#btn-sidebar-desktop').on('click', function () {
        collapsed = !collapsed;
        if (collapsed) {
            $('#sidebar').addClass('collapsed').css('width', '4.5rem');
            $('#main-wrapper').css('margin-left', '4.5rem');
            // close any open submenu
            $('.submenu.open').removeClass('open');
            $('.submenu-arrow').removeClass('rotate-90');
        } else {
            $('#sidebar').removeClass('collapsed').css('width', '16rem');
            $('#main-wrapper').css('margin-left', '16rem');
        }
    });

    /* ── 5. Notification dropdown ────────────────────────────────  */
    $('#btn-notif').on('click', function (e) {
        e.stopPropagation();
        $('#notif-dropdown').toggleClass('hidden');
        $('#profile-dropdown').addClass('hidden');
    });

    /* ── 6. Profile dropdown ─────────────────────────────────────  */
    $('#btn-profile').on('click', function (e) {
        e.stopPropagation();
        $('#profile-dropdown').toggleClass('hidden');
        $('#notif-dropdown').addClass('hidden');
    });

    /* ── 7. Close dropdowns on outside click ─────────────────────  */
    $(document).on('click', function () {
        $('#profile-dropdown, #notif-dropdown').addClass('hidden');
    });
    $('#profile-dropdown, #notif-dropdown').on('click', function (e) {
        e.stopPropagation();
    });

    /* ── 8. Responsive: re-apply margin on resize ────────────────  */
    $(window).on('resize', function () {
        if ($(window).width() >= 1024 && !collapsed) {
            $('#main-wrapper').css('margin-left', '16rem');
        } else if ($(window).width() < 1024) {
            $('#main-wrapper').css('margin-left', '');
            $('#sidebar').addClass('-translate-x-full');
            $('#overlay').addClass('hidden');
        }
    });

});
</script>

<script>
// ── Ribuan formatter ─────────────────────────────────────────
// Gunakan: <input data-ribuan data-target="#hidden_id" ...>
// Nilai bersih (angka) disimpan ke hidden input yg ditunjuk data-target
(function () {
    // Sync saat user mengetik: boleh kosong sementara, hidden default 0
    function ribuan_sync(input) {
        const raw = input.value.replace(/\D/g, '');
        input.value = raw === '' ? '' : raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const target = input.dataset.target;
        if (target) {
            const hidden = document.querySelector(target);
            if (hidden) {
                hidden.value = raw === '' ? '0' : raw;
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    }
    // Pastikan tampilan terisi "0" jika kosong (init & blur)
    function ribuan_default(input) {
        const raw = input.value.replace(/\D/g, '');
        input.value = raw === '' ? '0' : raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const target = input.dataset.target;
        if (target) {
            const hidden = document.querySelector(target);
            if (hidden) {
                hidden.value = raw === '' ? '0' : raw;
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-ribuan]').forEach(function (input) {
            ribuan_default(input);
            input.addEventListener('input', function () { ribuan_sync(this); });
            input.addEventListener('blur',  function () { ribuan_default(this); });
        });
    });
    window.ribuan_sync    = ribuan_sync;
    window.ribuan_default = ribuan_default;
})();
</script>

<?= $this->renderSection('scripts') ?>
</body>
</html>
