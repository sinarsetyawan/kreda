<?php

namespace App\Controllers\Analis;

use App\Controllers\BaseController;
use App\Models\AnalisaKunjunganModel;
use App\Models\FasilitasKreditBerjalanModel;
use App\Models\PengajuanModel;
use App\Models\ProdukKreditModel;

class AnalisaKunjungan extends BaseController
{
    protected AnalisaKunjunganModel $model;
    protected FasilitasKreditBerjalanModel $fasilitasModel;
    protected PengajuanModel $pengajuanModel;

    public function __construct()
    {
        $this->model          = new AnalisaKunjunganModel();
        $this->fasilitasModel = new FasilitasKreditBerjalanModel();
        $this->pengajuanModel = new PengajuanModel();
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

        $rules = [
            'nama_usaha'    => 'required|max_length[200]',
            'bidang_usaha'  => 'required|max_length[200]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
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
            'nama_usaha'             => $this->request->getPost('nama_usaha'),
            'bidang_usaha'           => $this->request->getPost('bidang_usaha'),
            'lama_usaha_tahun'       => (int) $this->request->getPost('lama_usaha_tahun'),
            'lama_usaha_bulan'       => (int) $this->request->getPost('lama_usaha_bulan'),
            'status_tempat_usaha'    => $this->request->getPost('status_tempat_usaha'),
            'kondisi_usaha'          => $this->request->getPost('kondisi_usaha'),
            'siklus_usaha'           => $this->request->getPost('siklus_usaha'),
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

        return redirect()->to('/analis/antrian/view/' . hid_encode($pengajuanId))
            ->with('success', 'Lembar Analisa 2 (Kunjungan) berhasil disimpan.');
    }

    private function getPengajuanOrFail(int $id, bool $forEdit = true): ?array
    {
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) return null;

        $role = session('role');

        if ($role === 'pimpinan') {
            $viewable = ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'APPROVED', 'REJECTED'];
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
