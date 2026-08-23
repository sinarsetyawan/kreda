<?php

namespace App\Controllers\Pimpinan;

use App\Controllers\BaseController;
use App\Models\PengajuanModel;

class Riwayat extends BaseController
{
    protected PengajuanModel $pengajuanModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
    }

    public function index(): string
    {
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        $rows = $this->pengajuanModel->paginateRiwayat(PengajuanModel::ALL_STATUSES, $status, $keyword, 15, $cabangId, $filterBy, $dari, $sampai);

        return view('riwayat/index', [
            'page_title'    => 'Riwayat Pengajuan',
            'page_subtitle' => 'Seluruh riwayat pengajuan di cabang Anda',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'keyword'       => $keyword,
            'statusFilter'  => $status,
            'allowed'       => PengajuanModel::ALL_STATUSES,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
            'detail_base'   => 'pimpinan/antrian/view/',
            'export_url'    => 'pimpinan/riwayat/export',
        ]);
    }

    public function exportRiwayat()
    {
        $status   = $this->request->getGet('status');
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        $rows = $this->pengajuanModel->allRiwayat(PengajuanModel::ALL_STATUSES, $status, $keyword, $cabangId, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Pengajuan');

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
            ->setHeader('Content-Disposition', 'attachment; filename="riwayat-pimpinan-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }
}
