<?php

namespace App\Controllers\Analis;

use App\Controllers\BaseController;
use App\Models\MakModel;
use App\Models\PengajuanModel;
use App\Models\AnalisaKunjunganModel;
use App\Models\KeputusanPimpinanModel;
use App\Models\UserModel;

class Mak extends BaseController
{
    protected MakModel $makModel;
    protected PengajuanModel $pengajuanModel;

    public function __construct()
    {
        $this->makModel       = new MakModel();
        $this->pengajuanModel = new PengajuanModel();
    }

    public function index(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->getPengajuanOrFail($pengajuanId, false);
        if (! $pengajuan) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan atau tidak bisa diakses.');
        }

        $summary = $this->makModel->buildSummary($pengajuanId);

        return view('analis/mak/index', [
            'page_title'    => 'Memorandum Analisa Kredit (MAK)',
            'page_subtitle' => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—') . ' | ' . ($pengajuan['debitur_nama'] ?? ''),
            'pengajuan'     => $pengajuan,
            'summary'       => $summary,
        ]);
    }

    public function cetak(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->getPengajuanOrFail($pengajuanId, false);
        if (! $pengajuan) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan atau tidak bisa diakses.');
        }

        $summary   = $this->makModel->buildSummary($pengajuanId);
        $userModel = new UserModel();

        $analisNama = null;
        if (! empty($summary['mak']['analis_id'])) {
            $analis     = $userModel->find((int) $summary['mak']['analis_id']);
            $analisNama = $analis['nama_lengkap'] ?? null;
        }

        $keputusan    = (new KeputusanPimpinanModel())->latestByPengajuan($pengajuanId);
        $pimpinanNama = null;
        if ($keputusan && ! empty($keputusan['pimpinan_id'])) {
            $pimpinan     = $userModel->find((int) $keputusan['pimpinan_id']);
            $pimpinanNama = $pimpinan['nama_lengkap'] ?? null;
        }

        return view('analis/mak/print', [
            'pengajuan'    => $pengajuan,
            'summary'      => $summary,
            'analisNama'   => $analisNama,
            'keputusan'    => $keputusan,
            'pimpinanNama' => $pimpinanNama,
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
            'rekomendasi_analis' => 'required|min_length[10]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $kunjungan  = (new AnalisaKunjunganModel())->findByPengajuan($pengajuanId);
        $plafondRek = $kunjungan ? (int) $kunjungan['plafond_rekomendasi'] : 0;
        $tenorRek   = $kunjungan ? (int) $kunjungan['tenor_rekomendasi'] : 0;

        $data = [
            'pengajuan_id'             => $pengajuanId,
            'analis_id'                => (int) session('user_id'),
            'rekomendasi_analis'       => $this->request->getPost('rekomendasi_analis'),
            'catatan_syarat'           => $this->request->getPost('catatan_syarat'),
            'plafond_direkomendasikan' => (int) $this->request->getPost('plafond_direkomendasikan') ?: $plafondRek,
            'tenor_rekomendasi'        => (int) $this->request->getPost('tenor_rekomendasi') ?: $tenorRek,
            'status'                   => 'draft',
        ];

        $existing = $this->makModel->findByPengajuan($pengajuanId);
        if ($existing) {
            $this->makModel->update($existing['id'], $data);
            audit_log('mak', $existing['id'], 'update', $existing, $data);
        } else {
            $this->makModel->insert($data);
            audit_log('mak', $this->makModel->getInsertID(), 'create', null, $data);
        }

        $summary    = $this->makModel->buildSummary($pengajuanId);
        $allLengkap = $summary['lembar1_ok'] && $summary['lembar2_ok'] && $summary['agunan_ok'];

        if ($allLengkap && $pengajuan['status'] === 'UNDER_REVIEW') {
            transition_status($pengajuanId, 'READY_TO_RECOMMEND', 'Semua lembar analisa lengkap, MAK siap.');
        }

        return redirect()->to('/analis/mak/' . hid_encode($pengajuanId))
            ->with('success', 'Rekomendasi MAK berhasil disimpan.' . ($allLengkap ? ' Status: READY TO RECOMMEND.' : ' Lengkapi lembar analisa yang masih kurang.'));
    }

    public function kirim(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->pengajuanModel->find($pengajuanId);
        if ($pengajuan === null) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }

        if ($pengajuan['status'] !== 'READY_TO_RECOMMEND') {
            return redirect()->to('/analis/mak/' . hid_encode($pengajuanId))
                ->with('error', 'Pengajuan belum siap dikirim. Status saat ini: ' . $pengajuan['status']);
        }

        $mak = $this->makModel->findByPengajuan($pengajuanId);
        if ($mak === null || empty($mak['rekomendasi_analis'])) {
            return redirect()->to('/analis/mak/' . hid_encode($pengajuanId))
                ->with('error', 'Rekomendasi Analis wajib diisi sebelum mengirim ke Pimpinan.');
        }

        $this->makModel->update($mak['id'], [
            'status'       => 'submitted',
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);

        $ok = transition_status($pengajuanId, 'RECOMMENDED', 'MAK dikirim ke Pimpinan oleh: ' . session('nama_lengkap'));

        if (! $ok) {
            return redirect()->to('/analis/mak/' . hid_encode($pengajuanId))
                ->with('error', 'Gagal mengirim MAK ke Pimpinan.');
        }

        audit_log('mak', $mak['id'], 'status', $mak, ['status' => 'submitted']);

        return redirect()->to('/analis/antrian')
            ->with('success', 'MAK berhasil dikirim ke Pimpinan. Pengajuan kini berstatus RECOMMENDED.');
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
