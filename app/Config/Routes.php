<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ── Public Routes ────────────────────────────────────────────────────────────
$routes->get('/',                   'Login::index');
$routes->get('login',               'Login::index');
$routes->post('login/authenticate', 'Login::authenticate');
$routes->get('logout',              'Login::logout');

// Lupa / Reset Password
$routes->get('forgot-password',           'Login::forgotPassword');
$routes->post('forgot-password',          'Login::sendResetLink');
$routes->get('reset-password/(:segment)', 'Login::resetPassword/$1');
$routes->post('reset-password',           'Login::updatePassword');

// ── Protected Routes (require auth) ─────────────────────────────────────────
$routes->group('', ['filter' => 'auth'], function (RouteCollection $routes) {

    // Dashboard — semua role
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('dashboard/monitoring/(:segment)', 'Dashboard::monitoring/$1');
    $routes->get('dashboard/realisasi-data', 'Dashboard::realisasiData');
    $routes->get('dashboard/komposisi-data', 'Dashboard::komposisiData');

    // Wilayah — dropdown alamat berjenjang (semua role login)
    $routes->get('wilayah/kota/(:segment)',      'Wilayah::kota/$1');
    $routes->get('wilayah/kecamatan/(:segment)', 'Wilayah::kecamatan/$1');
    $routes->get('wilayah/kelurahan/(:segment)', 'Wilayah::kelurahan/$1');

    // Profil — semua role
    $routes->get('profil',           'Profil::index');
    $routes->post('profil/update',   'Profil::update');
    $routes->post('profil/password', 'Profil::password');
    $routes->post('profil/pin',      'Profil::pin');

    // ══════════════════════════════════════════════════════════
    // MODUL ADMIN (konfigurasi sistem) — role:administrator
    // ══════════════════════════════════════════════════════════
    $routes->group('admin', ['filter' => 'role:administrator', 'namespace' => 'App\Controllers\Admin'], function (RouteCollection $routes) {

        // Manajemen User
        $routes->get('users',                'Users::index');
        $routes->get('users/create',         'Users::create');
        $routes->post('users/store',         'Users::store');
        $routes->get('users/edit/(:segment)',    'Users::edit/$1');
        $routes->post('users/update/(:segment)', 'Users::update/$1');
        $routes->get('users/delete/(:segment)',  'Users::delete/$1');

        // Master Cabang
        $routes->get('master/cabang',                'MasterCabang::index');
        $routes->get('master/cabang/create',         'MasterCabang::create');
        $routes->post('master/cabang/store',         'MasterCabang::store');
        $routes->get('master/cabang/edit/(:segment)',    'MasterCabang::edit/$1');
        $routes->post('master/cabang/update/(:segment)', 'MasterCabang::update/$1');
        $routes->get('master/cabang/delete/(:segment)',  'MasterCabang::delete/$1');

        // Master Jenis Usaha
        $routes->get('master/jenis-usaha',                'MasterJenisUsaha::index');
        $routes->get('master/jenis-usaha/create',         'MasterJenisUsaha::create');
        $routes->post('master/jenis-usaha/store',         'MasterJenisUsaha::store');
        $routes->get('master/jenis-usaha/edit/(:segment)',    'MasterJenisUsaha::edit/$1');
        $routes->post('master/jenis-usaha/update/(:segment)', 'MasterJenisUsaha::update/$1');
        $routes->get('master/jenis-usaha/delete/(:segment)',  'MasterJenisUsaha::delete/$1');

        // Master Jenis Agunan
        $routes->get('master/jenis-agunan',                'MasterJenisAgunan::index');
        $routes->get('master/jenis-agunan/create',         'MasterJenisAgunan::create');
        $routes->post('master/jenis-agunan/store',         'MasterJenisAgunan::store');
        $routes->get('master/jenis-agunan/edit/(:segment)',    'MasterJenisAgunan::edit/$1');
        $routes->post('master/jenis-agunan/update/(:segment)', 'MasterJenisAgunan::update/$1');
        $routes->get('master/jenis-agunan/delete/(:segment)',  'MasterJenisAgunan::delete/$1');

        // Master Produk Kredit
        $routes->get('master/produk-kredit',                'MasterProdukKredit::index');
        $routes->get('master/produk-kredit/create',         'MasterProdukKredit::create');
        $routes->post('master/produk-kredit/store',         'MasterProdukKredit::store');
        $routes->get('master/produk-kredit/edit/(:segment)',    'MasterProdukKredit::edit/$1');
        $routes->post('master/produk-kredit/update/(:segment)', 'MasterProdukKredit::update/$1');
        $routes->get('master/produk-kredit/delete/(:segment)',  'MasterProdukKredit::delete/$1');

        // Parameter Sistem
        $routes->get('parameter',         'Parameter::index');
        $routes->post('parameter/update', 'Parameter::update');

        // Konfigurasi Modul Review (Kualitas Analisa)
        $routes->get('review-modul',       'ReviewModul::index');
        $routes->post('review-modul/save', 'ReviewModul::save');

        // Audit Trail
        $routes->get('audit-trail', 'AuditTrail::index');
    });

    // ══════════════════════════════════════════════════════════
    // DOKUMEN PENGAJUAN — dibaca lintas role (baca saja)
    // Didefinisikan SEBELUM grup sales agar first-match menang
    // ══════════════════════════════════════════════════════════
    $routes->group('dokumen', ['filter' => 'role:sales,analis,admin,pimpinan,reviewer,pejabat_risk,pejabat_bisnis', 'namespace' => 'App\Controllers\Sales'], function (RouteCollection $routes) {
        $routes->get('view/(:segment)',    'Prospek::dokumen/$1');
        $routes->get('preview/(:segment)', 'Prospek::dokumenPreview/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL SALES — role:sales,admin
    // ══════════════════════════════════════════════════════════
    $routes->group('sales', ['filter' => 'role:sales,admin', 'namespace' => 'App\Controllers\Sales'], function (RouteCollection $routes) {

        // Pipeline (Debitur)
        $routes->get('pipeline',                'Pipeline::index');
        $routes->get('pipeline/create',         'Pipeline::create');
        $routes->post('pipeline/store',         'Pipeline::store');
        $routes->get('pipeline/edit/(:segment)',    'Pipeline::edit/$1');
        $routes->post('pipeline/update/(:segment)', 'Pipeline::update/$1');
        $routes->get('pipeline/delete/(:segment)',  'Pipeline::delete/$1');
        $routes->get('pipeline/view/(:segment)',    'Pipeline::view/$1');

        // Sales Pipeline (pengajuan draft, pra-prospek)
        $routes->get('pipeline-kredit',            'Prospek::pipeline');
        $routes->get('pipeline-kredit/export',     'Prospek::exportPipeline');

        // Prospek (Pengajuan Kredit)
        $routes->get('prospek',                       'Prospek::index');
        $routes->get('prospek/export',                'Prospek::exportIndex');
        $routes->get('prospek/promote/(:segment)',        'Prospek::promote/$1');
        $routes->get('prospek/create/(:segment)',         'Prospek::create/$1'); // debitur_id
        $routes->post('prospek/store',                'Prospek::store');
        $routes->get('prospek/edit/(:segment)',           'Prospek::edit/$1');
        $routes->post('prospek/update/(:segment)',        'Prospek::update/$1');
        $routes->get('prospek/view/(:segment)',           'Prospek::view/$1');
        $routes->get('prospek/delete/(:segment)',         'Prospek::delete/$1');
        $routes->post('prospek/upload/(:segment)',        'Prospek::uploadDokumen/$1');
        $routes->get('prospek/dokumen/(:segment)',        'Prospek::dokumen/$1');
        $routes->get('prospek/dokumen-preview/(:segment)', 'Prospek::dokumenPreview/$1');
        $routes->get('prospek/dokumen-delete/(:segment)', 'Prospek::dokumenDelete/$1');
        $routes->post('prospek/submit/(:segment)',        'Prospek::submitToAnalis/$1');
    });

    // ══════════════════════════════════════════════════════════
    // LEMBAR ANALISA — view only (analis, admin, pimpinan, sales)
    // Didefinisikan SEBELUM grup analis agar first-match menang
    // ══════════════════════════════════════════════════════════
    $routes->group('analis', ['filter' => 'role:analis,admin,pimpinan,sales,reviewer,pejabat_risk,pejabat_bisnis', 'namespace' => 'App\Controllers\Analis'], function (RouteCollection $routes) {
        $routes->get('keuangan/(:segment)',         'AnalisaKeuangan::index/$1');
        $routes->get('kunjungan/(:segment)',        'AnalisaKunjungan::index/$1');
        $routes->get('agunan/(:segment)',           'Agunan::index/$1');
        $routes->get('agunan/detail/(:segment)',    'Agunan::detail/$1');
        $routes->get('agunan/kendaraan/dokumen/(:segment)', 'Agunan::kendaraanDokumen/$1');
        $routes->get('agunan/pembanding/foto/(:segment)', 'Agunan::pembandingFoto/$1');
        $routes->get('agunan/kendaraan/(:segment)', 'Agunan::kendaraan/$1');
        $routes->get('agunan/batj/(:segment)',      'Agunan::batj/$1');
        $routes->get('mak/(:segment)',              'Mak::index/$1');
        $routes->get('mak/cetak/(:segment)',        'Mak::cetak/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL ANALIS — role:analis,admin
    // ══════════════════════════════════════════════════════════
    $routes->group('analis', ['filter' => 'role:analis,admin', 'namespace' => 'App\Controllers\Analis'], function (RouteCollection $routes) {

        // Antrian pengajuan
        $routes->get('antrian',                            'Antrian::index');
        $routes->get('antrian/export',                     'Antrian::exportAntrian');
        $routes->post('antrian/ambil/(:segment)',          'Antrian::ambil/$1');
        $routes->post('antrian/return-sales/(:segment)',   'Antrian::returnToSales/$1');
        $routes->get('antrian/view/(:segment)',            'Antrian::view/$1');

        // Riwayat pengajuan (read-only)
        $routes->get('riwayat',                            'Riwayat::index');
        $routes->get('riwayat/export',                     'Riwayat::exportRiwayat');

        // Lembar Analisa 1 — Keuangan
        $routes->post('keuangan/store/(:segment)', 'AnalisaKeuangan::store/$1');

        // Lembar Analisa 2 — Kunjungan
        $routes->post('kunjungan/store/(:segment)', 'AnalisaKunjungan::store/$1');

        // Agunan
        $routes->get('agunan/create/(:segment)',         'Agunan::create/$1');
        $routes->post('agunan/store/(:segment)',         'Agunan::store/$1');
        $routes->post('agunan/detail/store/(:segment)',  'Agunan::detailStore/$1');
        $routes->post('agunan/kendaraan/store/(:segment)',         'Agunan::kendaraanStore/$1');
        $routes->post('agunan/kendaraan/upload/(:segment)',        'Agunan::kendaraanUpload/$1');
        $routes->get('agunan/kendaraan/dokumen-delete/(:segment)', 'Agunan::kendaraanDokumenDelete/$1');
        $routes->get('agunan/delete/(:segment)',         'Agunan::delete/$1');

        // MAK
        $routes->post('mak/store/(:segment)',       'Mak::store/$1');
        $routes->post('mak/kirim/(:segment)',       'Mak::kirim/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL PIMPINAN — role:pimpinan,admin
    // ══════════════════════════════════════════════════════════
    $routes->group('pimpinan', ['filter' => 'role:pimpinan,admin', 'namespace' => 'App\Controllers\Pimpinan'], function (RouteCollection $routes) {
        $routes->get('antrian',                       'Antrian::index');
        $routes->get('antrian/export',                'Antrian::exportAntrian');
        $routes->get('antrian/view/(:segment)',           'Antrian::view/$1');
        $routes->post('antrian/approve/(:segment)',       'Antrian::approve/$1');
        $routes->post('antrian/reject/(:segment)',        'Antrian::reject/$1');
        $routes->post('antrian/return/(:segment)',        'Antrian::returnToAnalis/$1');

        // Riwayat pengajuan (read-only)
        $routes->get('riwayat',                           'Riwayat::index');
        $routes->get('riwayat/export',                    'Riwayat::exportRiwayat');
    });

    // ══════════════════════════════════════════════════════════
    // OTORISASI BERJENJANG KANTOR PUSAT — Admin → Reviewer → Risk → Bisnis
    // ══════════════════════════════════════════════════════════
    $routes->group('', ['namespace' => 'App\Controllers\HeadOffice'], function (RouteCollection $routes) {

        // Jenjang 1: Admin (Kantor Pusat)
        $routes->get('ho/admin',                   'AdminReview::index',    ['filter' => 'role:admin']);
        $routes->get('ho/admin/export',             'AdminReview::exportReview', ['filter' => 'role:admin']);
        $routes->get('ho/admin/view/(:segment)',   'AdminReview::view/$1',  ['filter' => 'role:admin']);
        $routes->post('ho/admin/proses/(:segment)','AdminReview::proses/$1',['filter' => 'role:admin']);

        // Jenjang 2: Reviewer
        $routes->get('ho/reviewer',                   'ReviewerReview::index',    ['filter' => 'role:reviewer,admin']);
        $routes->get('ho/reviewer/export',            'ReviewerReview::exportReview', ['filter' => 'role:reviewer,admin']);
        $routes->get('ho/reviewer/view/(:segment)',   'ReviewerReview::view/$1',  ['filter' => 'role:reviewer,admin']);
        $routes->post('ho/reviewer/proses/(:segment)','ReviewerReview::proses/$1',['filter' => 'role:reviewer,admin']);

        // Jenjang 3: Pejabat Risk
        $routes->get('ho/risk',                   'RiskReview::index',    ['filter' => 'role:pejabat_risk,admin']);
        $routes->get('ho/risk/export',             'RiskReview::exportReview', ['filter' => 'role:pejabat_risk,admin']);
        $routes->get('ho/risk/view/(:segment)',   'RiskReview::view/$1',  ['filter' => 'role:pejabat_risk,admin']);
        $routes->post('ho/risk/proses/(:segment)','RiskReview::proses/$1',['filter' => 'role:pejabat_risk,admin']);

        // Jenjang 4: Pejabat Bisnis
        $routes->get('ho/bisnis',                   'BisnisReview::index',    ['filter' => 'role:pejabat_bisnis,admin']);
        $routes->get('ho/bisnis/export',             'BisnisReview::exportReview', ['filter' => 'role:pejabat_bisnis,admin']);
        $routes->get('ho/bisnis/view/(:segment)',   'BisnisReview::view/$1',  ['filter' => 'role:pejabat_bisnis,admin']);
        $routes->post('ho/bisnis/proses/(:segment)','BisnisReview::proses/$1',['filter' => 'role:pejabat_bisnis,admin']);
    });
});
