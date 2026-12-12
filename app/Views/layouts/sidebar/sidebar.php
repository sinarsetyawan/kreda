<aside id="sidebar"
       class="fixed top-0 left-0 h-full w-64 z-40 flex flex-col overflow-y-auto
              bg-white/90 backdrop-blur-sm border-r border-gray-200 shadow-sm
              -translate-x-full lg:translate-x-0">

    <!-- ── Brand ── -->
    <div class="brand-wrap flex items-center justify-center gap-3 px-5 py-[18px] border-b border-gray-100 flex-shrink-0">
        <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= APP_NAME ?>"
             class="brand-logo h-16 w-auto object-contain flex-shrink-0">
    </div>

    <!-- ── Navigation (role-based) ── -->
    <?php $__role = session('role'); ?>
    <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">

        <!-- ─ Menu Utama (semua role) ─ -->
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-1 pb-2">
            Menu Utama
        </p>

        <a href="<?= base_url('dashboard') ?>"
           data-href="<?= base_url('dashboard') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-gauge-high text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Dashboard</span>
        </a>

        <?php /* ════════════════ MODUL SALES ════════════════ */ ?>
        <?php if (in_array($__role, ['sales'], true)): ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Sales
        </p>


        <a href="<?= base_url('sales/pipeline') ?>"
           data-href="<?= base_url('sales/pipeline') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-users text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Data Debitur</span>
        </a>

        <a href="<?= base_url('sales/pipeline-kredit') ?>"
           data-href="<?= base_url('sales/pipeline-kredit') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-diagram-project text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Sales Pipeline</span>
        </a>

        <a href="<?= base_url('sales/prospek') ?>"
           data-href="<?= base_url('sales/prospek') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Prospek Pengajuan</span>
        </a>
        <?php endif; ?>

        <?php /* ════════════════ MODUL ANALIS (placeholder) ════════════════ */ ?>
        <?php if (in_array($__role, ['analis'], true)): ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Analis Kredit
        </p>
        <a href="<?= base_url('analis/antrian') ?>"
           data-href="<?= base_url('analis/antrian') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 transition-colors flex-shrink-0">
                <i class="fa-solid fa-magnifying-glass-chart text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Antrian Analisa</span>
        </a>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Riwayat 
        </p>
        <a href="<?= base_url('analis/riwayat') ?>"
           data-href="<?= base_url('analis/riwayat') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 transition-colors flex-shrink-0">
                <i class="fa-solid fa-clock-rotate-left text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Riwayat Pengajuan</span>
        </a>
        
        <?php endif; ?>

        <?php /* ════════════════ MODUL PIMPINAN ════════════════ */ ?>
        <?php if (in_array($__role, ['pimpinan'], true)): ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Pimpinan
        </p>
        <a href="<?= base_url('pimpinan/antrian') ?>"
           data-href="<?= base_url('pimpinan/antrian') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-circle-check text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Antrian Approval</span>
        </a>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Riwayat
        </p>
        <a href="<?= base_url('pimpinan/riwayat') ?>"
           data-href="<?= base_url('pimpinan/riwayat') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 transition-colors flex-shrink-0">
                <i class="fa-solid fa-clock-rotate-left text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Riwayat Pengajuan</span>
        </a>
        <?php endif; ?>

        <?php /* ════════════════ MONITORING KANTOR PUSAT (Admin & Pejabat) ════════════════ */ ?>
        <?php
            $__hoMenus = [
                'admin'   => ['url' => 'ho/admin',   'label' => 'Monitoring Kantor Pusat'],
                'pejabat' => ['url' => 'ho/pejabat', 'label' => 'Monitoring Kantor Pusat'],
            ];
        ?>
        <?php if (isset($__hoMenus[$__role])): ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Kantor Pusat
        </p>
        <a href="<?= base_url($__hoMenus[$__role]['url']) ?>"
           data-href="<?= base_url($__hoMenus[$__role]['url']) ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-clipboard-check text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium"><?= esc($__hoMenus[$__role]['label']) ?></span>
        </a>
        <?php endif; ?>

        <?php /* ════════════════ MODUL ADMINISTRATOR (konfigurasi sistem) ════════════════ */ ?>
        <?php if ($__role === 'superadmin'): ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Administrasi
        </p>

        <a href="<?= base_url('admin/users') ?>"
           data-href="<?= base_url('admin/users') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-user-shield text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Manajemen User</span>
        </a>

        <div class="nav-item" data-submenu="master">
            <a href="#" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                               hover:bg-blue-50 hover:text-blue-600 transition-all group cursor-pointer">
                <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                             bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                    <i class="fa-solid fa-database text-sm"></i>
                </span>
                <span class="sidebar-text text-sm font-medium flex-1">Master Data</span>
                <i class="fa-solid fa-chevron-right submenu-arrow text-[10px] text-gray-400 transition-transform duration-200"></i>
            </a>
            <div class="submenu" id="submenu-master">
                <div class="pl-11 pb-1 pt-0.5 space-y-0.5">
                    <a href="<?= base_url('admin/master/cabang') ?>"
                       data-href="<?= base_url('admin/master/cabang') ?>"
                       class="submenu-link flex items-center gap-2 px-3 py-2 text-[13px] text-gray-500
                              hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all">
                        <i class="sub-dot fa-solid fa-circle text-[5px] text-gray-300"></i> Cabang
                    </a>
                    <a href="<?= base_url('admin/master/jenis-usaha') ?>"
                       data-href="<?= base_url('admin/master/jenis-usaha') ?>"
                       class="submenu-link flex items-center gap-2 px-3 py-2 text-[13px] text-gray-500
                              hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all">
                        <i class="sub-dot fa-solid fa-circle text-[5px] text-gray-300"></i> Jenis Usaha
                    </a>
                    <a href="<?= base_url('admin/master/jenis-agunan') ?>"
                       data-href="<?= base_url('admin/master/jenis-agunan') ?>"
                       class="submenu-link flex items-center gap-2 px-3 py-2 text-[13px] text-gray-500
                              hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all">
                        <i class="sub-dot fa-solid fa-circle text-[5px] text-gray-300"></i> Jenis Agunan
                    </a>
                    <a href="<?= base_url('admin/master/produk-kredit') ?>"
                       data-href="<?= base_url('admin/master/produk-kredit') ?>"
                       class="submenu-link flex items-center gap-2 px-3 py-2 text-[13px] text-gray-500
                              hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all">
                        <i class="sub-dot fa-solid fa-circle text-[5px] text-gray-300"></i> Produk Kredit
                    </a>
                    <a href="<?= base_url('admin/master/kriteria-skor-kendaraan') ?>"
                       data-href="<?= base_url('admin/master/kriteria-skor-kendaraan') ?>"
                       class="submenu-link flex items-center gap-2 px-3 py-2 text-[13px] text-gray-500
                              hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all">
                        <i class="sub-dot fa-solid fa-circle text-[5px] text-gray-300"></i> Kriteria Skor Kendaraan
                    </a>
                </div>
            </div>
        </div>

        <a href="<?= base_url('admin/parameter') ?>"
           data-href="<?= base_url('admin/parameter') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-sliders text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Parameter Sistem</span>
        </a>

        <a href="<?= base_url('admin/sppk-template') ?>"
           data-href="<?= base_url('admin/sppk-template') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-file-signature text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Template SPPK</span>
        </a>

        <a href="<?= base_url('admin/audit-trail') ?>"
           data-href="<?= base_url('admin/audit-trail') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-clipboard-list text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Audit Trail</span>
        </a>
        <?php endif; ?>

        <?php /* ════════════════ Profil (semua role) ════════════════ */ ?>
        <p class="sidebar-label text-gray-400 text-[10px] font-bold uppercase tracking-widest px-3 pt-4 pb-2">
            Akun
        </p>
        <a href="<?= base_url('profil') ?>"
           data-href="<?= base_url('profil') ?>"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500
                  hover:bg-blue-50 hover:text-blue-600 transition-all group">
            <span class="nav-icon w-8 h-8 flex items-center justify-center rounded-lg
                         bg-gray-100 group-hover:bg-blue-100 flex-shrink-0 transition-all">
                <i class="fa-solid fa-user-gear text-sm"></i>
            </span>
            <span class="sidebar-text text-sm font-medium">Profil Saya</span>
        </a>

    </nav>

    <!-- ── User Profile at bottom ── -->
    <div class="sidebar-footer-accent flex-shrink-0 border-t border-gray-100 px-4 py-3.5 relative overflow-hidden">
        <div class="user-wrap flex items-center gap-3">
            <div class="w-9 h-9 bg-gradient-to-br from-blue-500 to-blue-700 rounded-xl
                        flex items-center justify-center flex-shrink-0 shadow shadow-blue-300/40">
                <i class="fa-solid fa-user text-white text-sm"></i>
            </div>
            <div class="user-info flex-1 min-w-0">
                <p class="text-gray-800 text-[13px] font-semibold truncate">
                    <?= esc(session('nama_lengkap') ?? session('username') ?? 'Admin') ?>
                </p>
                <p class="text-gray-400 text-[11px] truncate capitalize">
                    <?= esc(session('role') ?? 'Administrator') ?>
                </p>
            </div>
            <a href="<?= base_url('logout') ?>"
               class="user-logout w-8 h-8 flex items-center justify-center rounded-lg
                      hover:bg-red-50 transition-all group flex-shrink-0" title="Logout">
                <i class="fa-solid fa-arrow-right-from-bracket text-gray-400 group-hover:text-red-500 text-sm transition-colors"></i>
            </a>
        </div>
    </div>

</aside>
