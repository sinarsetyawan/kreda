<?php

namespace App\Controllers\Analis;

use App\Controllers\BaseController;
use App\Models\AnalisaKeuanganModel;
use App\Models\AnalisaKeuanganUsahaModel;
use App\Models\AnalisaKunjunganModel;
use App\Models\AnalisaKunjunganUsahaModel;
use App\Models\FasilitasKreditBerjalanModel;
use App\Models\PengajuanModel;
use App\Models\ProdukKreditModel;

class AnalisaKunjungan extends BaseController
{
    protected AnalisaKunjunganModel $model;
    protected AnalisaKunjunganUsahaModel $usahaModel;
    protected AnalisaKeuanganModel $keuanganModel;
    protected AnalisaKeuanganUsahaModel $keuanganUsahaModel;
    protected FasilitasKreditBerjalanModel $fasilitasModel;
    protected PengajuanModel $pengajuanModel;

    public function __construct()
    {
        $this->model              = new AnalisaKunjunganModel();
        $this->usahaModel         = new AnalisaKunjunganUsahaModel();
        $this->keuanganModel      = new AnalisaKeuanganModel();
        $this->keuanganUsahaModel = new AnalisaKeuanganUsahaModel();
        $this->fasilitasModel     = new FasilitasKreditBerjalanModel();
        $this->pengajuanModel     = new PengajuanModel();
    }

    public function index(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->getPengajuanOrFail($pengajuanId, false);
        if (! $pengajuan) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan atau tidak bisa diakses.');
        }

        $existing  = $this->model->findByPengajuan($pengajuanId);
        $fasilitas = $existing ? $this->fasilitasModel->getByKunjungan($existing['id']) : [];

        return view('analis/analisa_kunjungan/form', [
            'page_title'    => 'Lembar Analisa 2 — Kunjungan & Profil',
            'page_subtitle' => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—') . ' | ' . ($pengajuan['debitur_nama'] ?? ''),
            'pengajuan'     => $pengajuan,
            'existing'      => $existing,
            'fasilitas'     => $fasilitas,
            'usahaProfil'   => $this->buildUsahaProfil($pengajuanId, $existing),
            'produks'       => (new ProdukKreditModel())->where('is_active', 1)->findAll(),
            'asesmen'       => (new \App\Models\AsesmenInstallmentModel())
                ->where('pengajuan_id', $pengajuanId)->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function store(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->getPengajuanOrFail($pengajuanId);
        if (! $pengajuan) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan atau tidak bisa diakses.');
        }

        $keuangan          = $this->keuanganModel->findByPengajuan($pengajuanId);
        $keuanganUsahaList = $keuangan ? $this->keuanganUsahaModel->getByKeuangan($keuangan['id']) : [];
        if (empty($keuanganUsahaList)) {
            return redirect()->back()->withInput()
                ->with('error', 'Isi Lembar Analisa 1 (Keuangan) terlebih dahulu sebelum menyimpan Data Usaha di Lembar Analisa 2.');
        }

        $plafond  = (int) $this->request->getPost('plafond_rekomendasi');
        $bunga    = (float) $this->request->getPost('bunga_tahun');
        $tenor    = (int) $this->request->getPost('tenor_rekomendasi');
        $angsuran = $this->model->hitungAngsuran($plafond, $bunga, $tenor);

        $fasilitasList         = $this->request->getPost('fasilitas') ?? [];
        $totalAngsuranBerjalan = 0;
        foreach ($fasilitasList as $f) {
            $totalAngsuranBerjalan += (int) ($f['angsuran_bulan'] ?? 0);
        }

        $data = [
            'pengajuan_id'           => $pengajuanId,
            'analis_id'              => (int) session('user_id'),
            'nama_yang_ditemui'      => $this->request->getPost('nama_yang_ditemui'),
            'hubungan_pemohon'       => $this->request->getPost('hubungan_pemohon'),
            'produk_kredit_id'       => $this->request->getPost('produk_kredit_id') ?: null,
            'plafond_rekomendasi'    => $plafond,
            'bunga_tahun'            => $bunga,
            'tenor_rekomendasi'      => $tenor,
            'angsuran_per_bulan'     => $angsuran,
            'total_angsuran_berjalan'=> $totalAngsuranBerjalan,
        ];

        $existing = $this->model->findByPengajuan($pengajuanId);
        if ($existing) {
            $this->model->update($existing['id'], $data);
            $kunjunganId = $existing['id'];
            audit_log('analisa_kunjungan', $kunjunganId, 'update', $existing, $data);
        } else {
            $this->model->insert($data);
            $kunjunganId = $this->model->getInsertID();
            audit_log('analisa_kunjungan', $kunjunganId, 'create', null, $data);
        }

        $this->fasilitasModel->where('analisa_kunjungan_id', $kunjunganId)->delete();
        foreach ($fasilitasList as $f) {
            if (empty($f['nama_bank'])) continue;
            $this->fasilitasModel->insert([
                'analisa_kunjungan_id' => $kunjunganId,
                'nama_bank'            => $f['nama_bank'],
                'plafond'              => (int) ($f['plafond'] ?? 0),
                'jangka_waktu'         => (int) ($f['jangka_waktu'] ?? 0),
                'angsuran_bulan'       => (int) ($f['angsuran_bulan'] ?? 0),
            ]);
        }

        // Data Usaha (Lembar 2) direlasikan ketat ke usaha di Lembar 1 (Keuangan):
        // 1 baris analisa_kunjungan_usaha per baris analisa_keuangan_usaha milik pengajuan ini.
        $usahaProfilInput = $this->request->getPost('usaha_profil') ?? [];
        $this->usahaModel->where('analisa_kunjungan_id', $kunjunganId)->delete();
        foreach ($keuanganUsahaList as $ku) {
            $p = $usahaProfilInput[$ku['id']] ?? [];
            $this->usahaModel->insert([
                'analisa_kunjungan_id'      => $kunjunganId,
                'analisa_keuangan_usaha_id' => $ku['id'],
                'bidang_usaha'              => $p['bidang_usaha'] ?? '',
                'lama_usaha_tahun'          => (int) ($p['lama_usaha_tahun'] ?? 0),
                'lama_usaha_bulan'          => (int) ($p['lama_usaha_bulan'] ?? 0),
                'status_tempat_usaha'       => $p['status_tempat_usaha'] ?? '',
                'kondisi_usaha'             => $p['kondisi_usaha'] ?? '',
                'siklus_usaha'              => $p['siklus_usaha'] ?? '',
            ]);
        }

        return redirect()->to('/analis/antrian/view/' . hid_encode($pengajuanId))
            ->with('success', 'Lembar Analisa 2 (Kunjungan) berhasil disimpan.');
    }

    /**
     * Gabungkan usaha dari Lembar 1 (Keuangan, sumber nama & jumlah blok) dengan detail
     * lapangan yang sudah tersimpan di Lembar 2 (analisa_kunjungan_usaha) berdasarkan
     * analisa_keuangan_usaha_id. Jumlah & urutan blok "Data Usaha" selalu ikut Lembar 1.
     */
    private function buildUsahaProfil(int $pengajuanId, ?array $existingKunjungan): array
    {
        $keuangan          = $this->keuanganModel->findByPengajuan($pengajuanId);
        $keuanganUsahaList = $keuangan ? $this->keuanganUsahaModel->getByKeuangan($keuangan['id']) : [];

        $kunjunganUsahaMap = [];
        if ($existingKunjungan) {
            foreach ($this->usahaModel->getByKunjungan($existingKunjungan['id']) as $row) {
                $kunjunganUsahaMap[$row['analisa_keuangan_usaha_id']] = $row;
            }
        }

        $usahaProfil = [];
        foreach ($keuanganUsahaList as $ku) {
            $usahaProfil[] = array_merge(
                [
                    'bidang_usaha'        => '',
                    'lama_usaha_tahun'    => 0,
                    'lama_usaha_bulan'    => 0,
                    'status_tempat_usaha' => '',
                    'kondisi_usaha'       => '',
                    'siklus_usaha'        => '',
                ],
                $kunjunganUsahaMap[$ku['id']] ?? [],
                [
                    'analisa_keuangan_usaha_id' => $ku['id'],
                    'nama_usaha'                => $ku['nama_usaha'],
                ]
            );
        }

        return $usahaProfil;
    }

    private function getPengajuanOrFail(int $id, bool $forEdit = true): ?array
    {
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) return null;

        $role = session('role');

        if ($role === 'pimpinan') {
            $viewable = array_merge(
                ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'APPROVED', 'REJECTED'],
                ho_status_list()
            );
            if (! in_array($pengajuan['status'], $viewable, true)) return null;
            if ((int) $pengajuan['cabang_id'] !== (int) session('cabang_id')) return null;
            return $pengajuan;
        }

        if ($role === 'sales') {
            $viewable = ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'APPROVED', 'REJECTED'];
            if (! in_array($pengajuan['status'], $viewable, true)) return null;
            if ((int) $pengajuan['cabang_id'] !== (int) session('cabang_id')) return null;
            return $pengajuan;
        }

        $editable = ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'];
        $allowed  = $forEdit ? $editable : array_merge($editable, ['RECOMMENDED', 'APPROVED', 'REJECTED']);
        if (! in_array($pengajuan['status'], $allowed, true)) {
            return null;
        }

        $analisId = (int) session('user_id');
        if ($role !== 'admin') {
            if ((int) $pengajuan['cabang_id'] !== (int) session('cabang_id')) return null;
            if ($forEdit && (int) ($pengajuan['assigned_analis_id'] ?? 0) !== $analisId) return null;
        }

        return $pengajuan;
    }
}
