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

// 2FA (Google Authenticator) — bagian dari alur login, belum "logged in" penuh
$routes->get('login/setup-2fa',                 'TwoFactor::setup');
$routes->post('login/setup-2fa',                'TwoFactor::confirmSetup');
$routes->get('login/setup-2fa/recovery-codes',  'TwoFactor::recoveryCodes');
$routes->get('login/verify-2fa',                'TwoFactor::verify');
$routes->post('login/verify-2fa',               'TwoFactor::verifyCode');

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
    // MODUL ADMIN (konfigurasi sistem) — role:superadmin
    // ══════════════════════════════════════════════════════════
    $routes->group('admin', ['filter' => 'role:superadmin', 'namespace' => 'App\Controllers\Admin'], function (RouteCollection $routes) {

        // Manajemen User
        $routes->get('users',                'Users::index');
        $routes->get('users/create',         'Users::create');
        $routes->post('users/store',         'Users::store');
        $routes->get('users/edit/(:segment)',    'Users::edit/$1');
        $routes->post('users/update/(:segment)', 'Users::update/$1');
        $routes->get('users/delete/(:segment)',  'Users::delete/$1');
        $routes->post('users/reset-2fa/(:segment)', 'Users::resetTwoFactor/$1');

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

        $routes->get('master/kriteria-skor-kendaraan',                'MasterKriteriaSkorKendaraan::index');
        $routes->get('master/kriteria-skor-kendaraan/create',         'MasterKriteriaSkorKendaraan::create');
        $routes->post('master/kriteria-skor-kendaraan/store',         'MasterKriteriaSkorKendaraan::store');
        $routes->get('master/kriteria-skor-kendaraan/edit/(:segment)',    'MasterKriteriaSkorKendaraan::edit/$1');
        $routes->post('master/kriteria-skor-kendaraan/update/(:segment)', 'MasterKriteriaSkorKendaraan::update/$1');
        $routes->get('master/kriteria-skor-kendaraan/delete/(:segment)',  'MasterKriteriaSkorKendaraan::delete/$1');

        // Parameter Sistem
        $routes->get('parameter',         'Parameter::index');
        $routes->post('parameter/update', 'Parameter::update');

        // Template SPPK
        $routes->get('sppk-template',       'SppkTemplate::index');
        $routes->post('sppk-template/save', 'SppkTemplate::save');

        // Audit Trail
        $routes->get('audit-trail', 'AuditTrail::index');
    });

    // ══════════════════════════════════════════════════════════
    // DOKUMEN PENGAJUAN — dibaca lintas role (baca saja)
    // Didefinisikan SEBELUM grup sales agar first-match menang
    // ══════════════════════════════════════════════════════════
    $routes->group('dokumen', ['filter' => 'role:sales,analis,admin,pimpinan,pejabat', 'namespace' => 'App\Controllers\Sales'], function (RouteCollection $routes) {
        $routes->get('view/(:segment)',    'Prospek::dokumen/$1');
        $routes->get('preview/(:segment)', 'Prospek::dokumenPreview/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL SALES — role:sales
    // ══════════════════════════════════════════════════════════
    $routes->group('sales', ['filter' => 'role:sales', 'namespace' => 'App\Controllers\Sales'], function (RouteCollection $routes) {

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
    // LEMBAR ANALISA — view only (analis, admin, pimpinan, sales, pejabat)
    // Didefinisikan SEBELUM grup analis agar first-match menang
    // ══════════════════════════════════════════════════════════
    $routes->group('analis', ['filter' => 'role:analis,admin,pimpinan,sales,pejabat', 'namespace' => 'App\Controllers\Analis'], function (RouteCollection $routes) {
        $routes->get('keuangan/(:segment)',         'AnalisaKeuangan::index/$1');
        $routes->get('kunjungan/(:segment)',        'AnalisaKunjungan::index/$1');
        $routes->get('agunan/(:segment)',           'Agunan::index/$1');
        $routes->get('agunan/detail/(:segment)',    'Agunan::detail/$1');
        $routes->get('agunan/pembanding/foto/(:segment)', 'Agunan::pembandingFoto/$1');
        $routes->get('agunan/pembanding-kendaraan/foto/(:segment)', 'Agunan::pembandingKendaraanFoto/$1');
        $routes->get('agunan/objek-kendaraan/foto/(:segment)', 'Agunan::objekFoto/$1');
        $routes->get('agunan/kendaraan/(:segment)', 'Agunan::kendaraan/$1');
        $routes->get('agunan/batj/(:segment)',      'Agunan::batj/$1');
        $routes->get('mak/(:segment)',              'Mak::index/$1');
        $routes->get('mak/cetak/(:segment)',        'Mak::cetak/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL ANALIS — role:analis
    // ══════════════════════════════════════════════════════════
    $routes->group('analis', ['filter' => 'role:analis', 'namespace' => 'App\Controllers\Analis'], function (RouteCollection $routes) {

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
        $routes->get('agunan/delete/(:segment)',         'Agunan::delete/$1');

        // MAK
        $routes->post('mak/store/(:segment)',       'Mak::store/$1');
        $routes->post('mak/kirim/(:segment)',       'Mak::kirim/$1');
    });

    // ══════════════════════════════════════════════════════════
    // MODUL PIMPINAN — role:pimpinan
    // ══════════════════════════════════════════════════════════
    $routes->group('pimpinan', ['filter' => 'role:pimpinan', 'namespace' => 'App\Controllers\Pimpinan'], function (RouteCollection $routes) {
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
    // MONITORING KANTOR PUSAT — Admin & Pejabat (viewer + cetak saja,
    // tidak ada keputusan; level pencairan cukup sampai Pimpinan)
    // ══════════════════════════════════════════════════════════
    $routes->group('', ['namespace' => 'App\Controllers\HeadOffice'], function (RouteCollection $routes) {
        $routes->get('ho/admin',                   'Monitoring::index',       ['filter' => 'role:admin,superadmin']);
        $routes->get('ho/admin/export',            'Monitoring::exportRiwayat', ['filter' => 'role:admin,superadmin']);
        $routes->get('ho/admin/view/(:segment)',   'Monitoring::view/$1',     ['filter' => 'role:admin,superadmin']);

        $routes->get('ho/pejabat',                 'Monitoring::index',       ['filter' => 'role:pejabat']);
        $routes->get('ho/pejabat/export',          'Monitoring::exportRiwayat', ['filter' => 'role:pejabat']);
        $routes->get('ho/pejabat/view/(:segment)', 'Monitoring::view/$1',     ['filter' => 'role:pejabat']);
    });

    // ══════════════════════════════════════════════════════════
    // SPPK — Surat Pemberitahuan Persetujuan Kredit
    // ══════════════════════════════════════════════════════════
    $routes->group('sppk', ['namespace' => 'App\Controllers'], function (RouteCollection $routes) {
        $routes->get('form/(:segment)',   'Sppk::form/$1',  ['filter' => 'role:admin']);
        $routes->post('store/(:segment)', 'Sppk::store/$1', ['filter' => 'role:admin']);
        $routes->get('cetak/(:segment)',  'Sppk::cetak/$1', ['filter' => 'role:admin,pimpinan,pejabat']);
    });
});
