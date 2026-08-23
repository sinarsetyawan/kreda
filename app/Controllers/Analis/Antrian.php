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
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $analisId = (int) session('user_id');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        // hanya terima status yang dikenal; selain itu dianggap "Semua Status"
        if (! in_array($status, array_values(PengajuanModel::ANTRIAN_ANALIS_STATUS), true)) {
            $status = null;
        }

        $rows = $this->pengajuanModel->paginateAntrianAnalis($status, $analisId, $cabangId, $keyword, $filterBy, $dari, $sampai, 15);

        return view('analis/antrian/index', [
            'page_title'    => 'Antrian Analisa',
            'page_subtitle' => 'Daftar pengajuan masuk untuk dianalisa',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'counts'        => $this->pengajuanModel->countAntrianAnalis($analisId, $cabangId),
            'statusFilter'  => $status,
            'keyword'       => $keyword,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
        ]);
    }

    public function exportAntrian()
    {
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $analisId = (int) session('user_id');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        if (! in_array($status, array_values(PengajuanModel::ANTRIAN_ANALIS_STATUS), true)) {
            $status = null;
        }

        $rows = $this->pengajuanModel->allAntrianAnalis($status, $analisId, $cabangId, $keyword, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Antrian Analisa');

        $headers = ['No. Aplikasi', 'Nama Debitur', 'NIK', 'Sales', 'Produk', 'Plafond', 'Tenor (bln)', 'Status', 'Tanggal Submit'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['no_aplikasi'] ?? '-',
                $r['debitur_nama'] ?? '-',
                $r['nik'] ?? '-',
                $r['sales_nama'] ?? '-',
                $r['produk_nama'] ?? '-',
                (int) $r['plafond_diajukan'],
                (int) $r['tenor_bulan'],
                status_label($r['status']),
                $r['submitted_at'] ? date('d/m/Y H:i', strtotime($r['submitted_at'])) : '-',
            ], null, 'A' . $row);
            $row++;
        }
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="antrian-analisa-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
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
