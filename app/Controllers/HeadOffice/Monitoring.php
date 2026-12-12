<?php

namespace App\Controllers\HeadOffice;

use App\Controllers\BaseController;
use App\Models\AsesmenInstallmentModel;
use App\Models\DebiturHistoryModel;
use App\Models\KeputusanPimpinanModel;
use App\Models\MakModel;
use App\Models\PengajuanModel;
use App\Models\StatusHistoryModel;

/**
 * Monitoring Kantor Pusat untuk role Admin & Pejabat — viewer + cetak saja.
 * Lintas cabang, lintas status. Tidak ada keputusan di sini; level pencairan
 * kredit cukup sampai keputusan Pimpinan (lihat Pimpinan\Antrian::approve()).
 */
class Monitoring extends BaseController
{
    protected PengajuanModel $pengajuanModel;
    protected MakModel $makModel;
    protected KeputusanPimpinanModel $keputusanModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->makModel       = new MakModel();
        $this->keputusanModel = new KeputusanPimpinanModel();
    }

    private function routeBase(): string
    {
        return session('role') === 'pejabat' ? 'ho/pejabat' : 'ho/admin';
    }

    public function index(): string
    {
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');

        $rows = $this->pengajuanModel->paginateRiwayat(PengajuanModel::ALL_STATUSES, $status, $keyword, 15, null, $filterBy, $dari, $sampai);

        return view('riwayat/index', [
            'page_title'    => 'Monitoring Kantor Pusat',
            'page_subtitle' => 'Seluruh pengajuan lintas cabang',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'keyword'       => $keyword,
            'statusFilter'  => $status,
            'allowed'       => PengajuanModel::ALL_STATUSES,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
            'detail_base'   => $this->routeBase() . '/view/',
            'export_url'    => $this->routeBase() . '/export',
        ]);
    }

    public function exportRiwayat()
    {
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');

        $rows = $this->pengajuanModel->allRiwayat(PengajuanModel::ALL_STATUSES, $status, $keyword, null, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monitoring Kantor Pusat');

        $headers = ['No. Aplikasi', 'Nama Debitur', 'NIK', 'Produk', 'Plafond', 'Tenor (bln)', 'Status', 'Tanggal Submit'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['no_aplikasi'] ?? '-',
                $r['debitur_nama'] ?? '-',
                $r['nik'] ?? '-',
                $r['produk_nama'] ?? '-',
                (int) $r['plafond_diajukan'],
                (int) $r['tenor_bulan'],
                status_label($r['status']),
                $r['submitted_at'] ? date('d/m/Y H:i', strtotime($r['submitted_at'])) : '-',
            ], null, 'A' . $row);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="monitoring-kantor-pusat-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }

    public function view(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/' . $this->routeBase())->with('error', 'Pengajuan tidak ditemukan.');
        }

        $summary          = $this->makModel->buildSummary($id);
        $history          = (new StatusHistoryModel())->getHistory($id);
        $keputusanHistory = $this->keputusanModel->historyByPengajuan($id);

        $histModel = new DebiturHistoryModel();
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? null;

        return view('pimpinan/antrian/view', [
            'page_title'        => 'Detail Pengajuan — Monitoring',
            'page_subtitle'     => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—'),
            'pengajuan'         => $pengajuan,
            'summary'           => $summary,
            'history'           => $history,
            'keputusan_history' => $keputusanHistory,
            'pin_exists'        => false,
            'canDecide'         => false,
            'debitur_snapshot'  => $debiturSnapshot,
            'asesmen'           => (new AsesmenInstallmentModel())
                ->where('pengajuan_id', $id)->orderBy('id', 'ASC')->findAll(),
            'sppk'              => (new \App\Models\SppkModel())->findByPengajuan($id),
            'backUrl'           => base_url($this->routeBase()),
            'backLabel'         => 'Kembali ke Monitoring',
        ]);
    }
}
