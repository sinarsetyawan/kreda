<?php

namespace App\Controllers\Analis;

use App\Controllers\BaseController;
use App\Models\MakModel;
use App\Models\PengajuanModel;

class Antrian extends BaseController
{
    protected PengajuanModel $pengajuanModel;
    protected MakModel $makModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->makModel       = new MakModel();
    }

    public function index(): string
    {
        $tab     = $this->request->getGet('tab') ?? 'baru';
        $keyword = $this->request->getGet('q');
        $analisId = (int) session('user_id');
        $role     = session('role');
        $cabangId = (int) session('cabang_id');

        $statusMap = [
            'baru'    => 'NEW_SUBMISSION',
            'proses'  => 'UNDER_REVIEW',
            'return'  => 'RETURN_TO_ANALYST',
            'selesai' => 'READY_TO_RECOMMEND',
        ];

        $status = $statusMap[$tab] ?? 'NEW_SUBMISSION';

        $builder = $this->pengajuanModel
            ->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, debitur.no_hp as debitur_hp, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama, users.nama_lengkap as sales_nama')
            ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
            ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
            ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
            ->join('users', 'users.id = pengajuan.created_by', 'left')
            ->where('pengajuan.status', $status);

        if ($role !== 'admin') {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        if (in_array($tab, ['proses', 'return', 'selesai'], true)) {
            $builder->where('pengajuan.assigned_analis_id', $analisId);
        }

        if (! empty($keyword)) {
            $builder->groupStart()
                    ->like('pengajuan.no_aplikasi', $keyword)
                    ->orLike('debitur.nama_lengkap', $keyword)
                    ->orLike('debitur.nik', $keyword)
                    ->groupEnd();
        }

        $rows = $builder->orderBy('pengajuan.submitted_at', 'ASC')->paginate(15);

        $counts = [];
        foreach ($statusMap as $key => $st) {
            $q = $this->pengajuanModel->where('status', $st);
            if ($role !== 'admin') {
                $q->where('cabang_id', $cabangId);
            }
            if (in_array($key, ['proses', 'return', 'selesai'], true)) {
                $q->where('assigned_analis_id', $analisId);
            }
            $counts[$key] = $q->countAllResults();
        }

        return view('analis/antrian/index', [
            'page_title'    => 'Antrian Analisa',
            'page_subtitle' => 'Daftar pengajuan masuk untuk dianalisa',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'tab'           => $tab,
            'keyword'       => $keyword,
            'counts'        => $counts,
        ]);
    }

    public function ambil(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }

        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }

        if (! in_array($pengajuan['status'], ['NEW_SUBMISSION', 'RETURN_TO_ANALYST'], true)) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak bisa diambil di status saat ini.');
        }

        $analisId = (int) session('user_id');

        $this->pengajuanModel->update($id, ['assigned_analis_id' => $analisId]);
        $ok = transition_status($id, 'UNDER_REVIEW', 'Diambil oleh Analis: ' . session('nama_lengkap'));

        if (! $ok) {
            return redirect()->to('/analis/antrian')->with('error', 'Gagal mengubah status pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => 'UNDER_REVIEW', 'assigned_analis_id' => $analisId]);

        return redirect()->to('/analis/antrian/view/' . hid_encode($id))->with('success', 'Pengajuan berhasil diambil. Silakan lanjutkan analisa.');
    }

    public function returnToSales(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }

        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }

        $catatan = trim((string) $this->request->getPost('catatan'));
        if (empty($catatan)) {
            return redirect()->to('/analis/antrian/view/' . hid_encode($id))->with('error', 'Catatan wajib diisi saat return ke Sales.');
        }

        $ok = transition_status($id, 'NEED_REVISION', 'Return ke Sales — ' . $catatan);

        if (! $ok) {
            return redirect()->to('/analis/antrian/view/' . hid_encode($id))->with('error', 'Gagal return pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => 'NEED_REVISION', 'catatan' => $catatan]);

        return redirect()->to('/analis/antrian')->with('success', 'Pengajuan dikembalikan ke Sales untuk revisi.');
    }

    public function view(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }

        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }

        $history   = (new \App\Models\StatusHistoryModel())->getHistory($id);
        $summary   = $this->makModel->buildSummary($id);
        $histModel = new \App\Models\DebiturHistoryModel();
  
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? null;

        return view('analis/antrian/view', [
            'page_title'       => 'Detail Pengajuan — Analis',
            'pengajuan'        => $pengajuan,
            'history'          => $history,
            'summary'          => $summary,
            'debitur_snapshot' => $debiturSnapshot,
            'asesmen'          => (new \App\Models\AsesmenInstallmentModel())
                ->where('pengajuan_id', $id)->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    private function dalamCabang(array $pengajuan): bool
    {
        if (session('role') === 'admin') {
            return true;
        }
        return (int) $pengajuan['cabang_id'] === (int) session('cabang_id');
    }
}
