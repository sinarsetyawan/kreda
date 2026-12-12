<?php

namespace App\Controllers;

use App\Models\DebiturHistoryModel;
use App\Models\KeputusanPimpinanModel;
use App\Models\MakModel;
use App\Models\PengajuanModel;
use App\Models\SppkModel;
use App\Models\SppkTemplateModel;
use App\Models\UserModel;

class Sppk extends BaseController
{
    protected PengajuanModel $pengajuanModel;
    protected SppkModel $sppkModel;
    protected SppkTemplateModel $templateModel;
    protected KeputusanPimpinanModel $keputusanModel;
    protected MakModel $makModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->sppkModel      = new SppkModel();
        $this->templateModel  = new SppkTemplateModel();
        $this->keputusanModel = new KeputusanPimpinanModel();
        $this->makModel       = new MakModel();
    }

    public function form(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/ho/admin')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if ($pengajuan['status'] !== 'APPROVED') {
            return redirect()->back()->with('error', 'SPPK hanya bisa dibuat untuk pengajuan yang sudah APPROVED.');
        }

        $sppk = $this->sppkModel->findByPengajuan($id);

        if ($sppk === null) {
            $template = $this->templateModel->getDefault();
            $mak      = $this->makModel->findByPengajuan($id);
            $sppk     = [
                'tarif_kredit'           => $mak['catatan_syarat'] ?? '',
                'jangka_waktu'           => $template['jangka_waktu'] ?? '',
                'tujuan_kredit'          => $template['tujuan_kredit'] ?? '',
                'cara_penarikan'         => $template['cara_penarikan'] ?? '',
                'cara_pelunasan'         => $template['cara_pelunasan'] ?? '',
                'biaya_biaya'            => $template['biaya_biaya'] ?? '',
                'agunan'                 => $template['agunan'] ?? '',
                'pengikatan'             => $template['pengikatan'] ?? '',
                'syarat_penandatanganan' => $template['syarat_penandatanganan'] ?? '',
                'syarat_lainnya'         => $template['syarat_lainnya'] ?? '',
            ];
        }

        $keputusan = $this->keputusanModel->latestByPengajuan($id);

        return view('sppk/form', [
            'page_title' => 'Isi SPPK — ' . ($pengajuan['no_aplikasi'] ?? ''),
            'pengajuan'  => $pengajuan,
            'keputusan'  => $keputusan,
            'sppk'       => $sppk,
        ]);
    }

    public function store(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/ho/admin')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if ($pengajuan['status'] !== 'APPROVED') {
            return redirect()->to('/ho/admin')->with('error', 'SPPK hanya bisa dibuat untuk pengajuan yang sudah APPROVED.');
        }

        $fields = [
            'tarif_kredit', 'jangka_waktu', 'tujuan_kredit', 'cara_penarikan', 'cara_pelunasan',
            'biaya_biaya', 'agunan', 'pengikatan', 'syarat_penandatanganan', 'syarat_lainnya',
        ];
        $data = ['created_by' => (int) session('user_id')];
        foreach ($fields as $f) {
            $data[$f] = trim((string) $this->request->getPost($f));
        }

        $sppkId = $this->sppkModel->upsertForPengajuan($id, $data);
        audit_log('sppk', $sppkId, 'save', null, $data);

        return redirect()->to('/sppk/cetak/' . hid_encode($id))->with('success', 'SPPK berhasil disimpan.');
    }

    public function cetak(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/dashboard')->with('error', 'Pengajuan tidak ditemukan.');
        }

        $role = session('role');
        if ($role === 'pimpinan' && (int) $pengajuan['cabang_id'] !== (int) session('cabang_id')) {
            return redirect()->to('/dashboard')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }

        $sppk = $this->sppkModel->findByPengajuan($id);
        if ($sppk === null) {
            if ($role === 'admin') {
                return redirect()->to('/sppk/form/' . hid_encode($id));
            }
            return redirect()->back()->with('error', 'SPPK untuk pengajuan ini belum dibuat oleh Admin.');
        }

        $keputusan  = $this->keputusanModel->latestByPengajuan($id);
        $userModel  = new UserModel();

        $analisNama = null;
        if (! empty($pengajuan['assigned_analis_id'])) {
            $analis     = $userModel->find((int) $pengajuan['assigned_analis_id']);
            $analisNama = $analis['nama_lengkap'] ?? null;
        }

        $pimpinanNama = null;
        if (! empty($keputusan['pimpinan_id'])) {
            $pimpinan     = $userModel->find((int) $keputusan['pimpinan_id']);
            $pimpinanNama = $pimpinan['nama_lengkap'] ?? null;
        }

        $histModel       = new DebiturHistoryModel();
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? null;
        $pasanganNama = $debiturSnapshot['pasangan'][0]['nama'] ?? null;

        return view('sppk/print', [
            'pengajuan'     => $pengajuan,
            'sppk'          => $sppk,
            'keputusan'     => $keputusan,
            'analisNama'    => $analisNama,
            'pimpinanNama'  => $pimpinanNama,
            'pasanganNama'  => $pasanganNama,
        ]);
    }
}
