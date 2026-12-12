<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        // Summary stats — replace dengan Model asli saat sudah tersedia.
        // 'kredit_aktif'/'kredit_pending' sudah dihapus dari sini karena duplikat
        // dengan kartu funnel "Monitoring Progres Pengajuan" (stage approved & non-final).
        $stats = [
            'total_nasabah'            => 0,
            'total_pinjaman_formatted' => '0',
            'pinjaman_bulan_ini'       => '0',
            'total_tunggakan'          => 0,
            'nilai_tunggakan'          => '0',
        ];

        // Role branch-level (sales/analis/pimpinan) selalu terikat 1 cabang; role lain
        // (admin, superadmin, pejabat) melihat lintas cabang — cabang_id-nya NULL di DB.
        $isGlobalRole = ! in_array(session('role'), ['sales', 'analis', 'pimpinan'], true);
        $cabangId     = $isGlobalRole
            ? ($this->request->getGet('cabang_id') !== null && $this->request->getGet('cabang_id') !== ''
                ? (int) $this->request->getGet('cabang_id')
                : null)
            : (int) session('cabang_id');

        $pengajuanModel = new \App\Models\PengajuanModel();

        // Monitoring progres pengajuan (funnel 6 tahap)
        $stageStats = $pengajuanModel->countByStage($cabangId);

        // Realisasi Kredit per bulan (6 bulan terakhir) & Komposisi Kredit bulan berjalan
        $realisasiChart = $pengajuanModel->realisasiPerBulan($cabangId, 6);
        $komposisiDari  = date('Y-m-01');
        $komposisiSampai = date('Y-m-t');
        $komposisiChart = $pengajuanModel->komposisiByProduk($cabangId, $komposisiDari, $komposisiSampai);

        $cabangList = $isGlobalRole
            ? (new \App\Models\CabangModel())->where('is_active', 1)->orderBy('nama_cabang')->findAll()
            : [];

        $data = [
            'page_title'        => 'Dashboard',
            'page_subtitle'     => 'Selamat datang kembali, ' . esc(session('nama_lengkap') ?? 'Admin'),
            'stats'             => $stats,
            'stageStats'        => $stageStats,
            'monitoringScope'   => $cabangId === null ? 'Semua Cabang' : 'Cabang Anda',
            'isGlobalRole'      => $isGlobalRole,
            'selectedCabangId'  => $cabangId,
            'cabangList'        => $cabangList,
            'realisasiChart'    => $realisasiChart,
            'komposisiChart'    => $komposisiChart,
            'komposisiDari'     => $komposisiDari,
            'komposisiSampai'   => $komposisiSampai,
            'jatuh_tempo_count' => 5,    // ganti dengan hitungan nyata
        ];

        return view('dashboard/dashboard', $data);
    }

    public function monitoring(string $stage)
    {
        if (! array_key_exists($stage, \App\Models\PengajuanModel::STAGE_GROUPS)) {
            return $this->response->setStatusCode(404)->setBody('Tahap monitoring tidak dikenali.');
        }

        $model        = new \App\Models\PengajuanModel();
        $isGlobalRole = ! in_array(session('role'), ['sales', 'analis', 'pimpinan'], true);
        $cabangId     = $isGlobalRole ? null : (int) session('cabang_id');
        $perPage      = 10;

        $dari   = $this->request->getGet('dari') ?: null;
        $sampai = $this->request->getGet('sampai') ?: null;
        $page   = max(1, (int) ($this->request->getGet('page') ?: 1));

        $total = $model->countByStageFiltered($stage, $cabangId, $dari, $sampai);
        $rows  = $model->listByStage($stage, $cabangId, $perPage, $page, $dari, $sampai);

        $detailBase = match (session('role')) {
            'sales'               => 'sales/prospek/view/',
            'analis'              => 'analis/antrian/view/',
            'pimpinan'            => 'pimpinan/antrian/view/',
            'pejabat'             => 'ho/pejabat/view/',
            'admin', 'superadmin' => 'ho/admin/view/',
            default               => null,
        };

        return view('dashboard/_monitoring_table', [
            'rows'          => $rows,
            'total'         => $total,
            'page'          => $page,
            'perPage'       => $perPage,
            'totalPages'    => (int) max(1, ceil($total / $perPage)),
            'showCabangCol' => $cabangId === null,
            'detailBase'    => $detailBase,
        ]);
    }

    public function realisasiData()
    {
        $isGlobal = ! in_array(session('role'), ['sales', 'analis', 'pimpinan'], true);
        $cabangId = $isGlobal
            ? ($this->request->getGet('cabang_id') !== null && $this->request->getGet('cabang_id') !== ''
                ? (int) $this->request->getGet('cabang_id')
                : null)
            : (int) session('cabang_id');
        $months = (int) $this->request->getGet('months') ?: 6;

        return $this->response->setJSON(
            (new \App\Models\PengajuanModel())->realisasiPerBulan($cabangId, $months)
        );
    }

    public function komposisiData()
    {
        $isGlobal = ! in_array(session('role'), ['sales', 'analis', 'pimpinan'], true);
        $cabangId = $isGlobal
            ? ($this->request->getGet('cabang_id') !== null && $this->request->getGet('cabang_id') !== ''
                ? (int) $this->request->getGet('cabang_id')
                : null)
            : (int) session('cabang_id');
        $dari   = $this->request->getGet('dari') ?: date('Y-m-01');
        $sampai = $this->request->getGet('sampai') ?: date('Y-m-t');

        return $this->response->setJSON(
            (new \App\Models\PengajuanModel())->komposisiByProduk($cabangId, $dari, $sampai)
        );
    }
}
