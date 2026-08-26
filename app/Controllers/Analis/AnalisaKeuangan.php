<?php

namespace App\Controllers\Analis;

use App\Controllers\BaseController;
use App\Models\AnalisaKeuanganModel;
use App\Models\AnalisaKeuanganUsahaModel;
use App\Models\AnalisaKunjunganUsahaModel;
use App\Models\PengajuanModel;

class AnalisaKeuangan extends BaseController
{
    protected AnalisaKeuanganModel $model;
    protected AnalisaKeuanganUsahaModel $usahaModel;
    protected PengajuanModel $pengajuanModel;

    public function __construct()
    {
        $this->model          = new AnalisaKeuanganModel();
        $this->usahaModel     = new AnalisaKeuanganUsahaModel();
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
        $usahaList = $existing ? $this->usahaModel->getByKeuangan($existing['id']) : [];

        return view('analis/analisa_keuangan/form', [
            'page_title'    => 'Lembar Analisa 1 — Keuangan',
            'page_subtitle' => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—') . ' | ' . ($pengajuan['debitur_nama'] ?? ''),
            'pengajuan'     => $pengajuan,
            'existing'      => $existing,
            'usahaList'     => $usahaList,
        ]);
    }

    public function store(string $hash)
    {
        $pengajuanId = hid_decode($hash);
        $pengajuan   = $this->getPengajuanOrFail($pengajuanId);
        if (! $pengajuan) {
            return redirect()->to('/analis/antrian')->with('error', 'Pengajuan tidak ditemukan atau tidak bisa diakses.');
        }

        $usahaInput    = $this->request->getPost('usaha') ?? [];
        $usahaCalcList = array_map(fn (array $item) => $this->model->kalkulasiUsaha($item), $usahaInput);
        $ringkasan     = $this->model->kalkulasiRingkasan($usahaCalcList, $this->request->getPost());

        $data = array_merge($ringkasan, [
            'pengajuan_id' => $pengajuanId,
            'analis_id'    => (int) session('user_id'),
        ]);

        $existing = $this->model->findByPengajuan($pengajuanId);
        if ($existing) {
            $this->model->update($existing['id'], $data);
            $keuanganId = $existing['id'];
            audit_log('analisa_keuangan', $keuanganId, 'update', $existing, $data);
        } else {
            $this->model->insert($data);
            $keuanganId = $this->model->getInsertID();
            audit_log('analisa_keuangan', $keuanganId, 'create', null, $data);
        }

        // Upsert-by-id: pertahankan id baris usaha yang sudah ada (bukan delete-all-reinsert),
        // supaya relasi hard-FK dari Lembar Analisa 2 (analisa_kunjungan_usaha) tidak orphan
        // setiap kali Lembar 1 disimpan ulang.
        $existingIds = array_column($this->usahaModel->getByKeuangan($keuanganId), 'id');
        $keptIds     = [];
        foreach ($usahaCalcList as $item) {
            if (empty($item['pendapatan_usaha']) && empty($item['nama_usaha']) && empty($item['pendapatan_lainnya'])
                && empty($item['hpp_pembelian']) && empty($item['biaya_ops_produk'])) {
                continue;
            }

            $rowId = (int) ($item['id'] ?? 0);
            unset($item['id']);
            $rowData = array_merge($item, ['analisa_keuangan_id' => $keuanganId]);

            if ($rowId && in_array($rowId, $existingIds, true)) {
                $this->usahaModel->update($rowId, $rowData);
                $keptIds[] = $rowId;
            } else {
                $this->usahaModel->insert($rowData);
                $keptIds[] = $this->usahaModel->getInsertID();
            }
        }

        $removedIds = array_diff($existingIds, $keptIds);
        if ($removedIds) {
            $this->usahaModel->whereIn('id', $removedIds)->delete();
            // Usaha dihapus di Lembar 1 -> detail lapangan terkait di Lembar 2 juga harus
            // dihapus supaya tidak ada FK yang menggantung.
            (new AnalisaKunjunganUsahaModel())->whereIn('analisa_keuangan_usaha_id', $removedIds)->delete();
        }

        return redirect()->to('/analis/antrian/view/' . hid_encode($pengajuanId))
            ->with('success', 'Lembar Analisa 1 (Keuangan) berhasil disimpan.');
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
