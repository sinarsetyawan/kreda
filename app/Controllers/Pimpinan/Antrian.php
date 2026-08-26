<?php

namespace App\Controllers\Pimpinan;

use App\Controllers\BaseController;
use App\Models\PengajuanModel;
use App\Models\UserModel;
use App\Models\MakModel;
use App\Models\KeputusanPimpinanModel;

class Antrian extends BaseController
{
    protected PengajuanModel $pengajuanModel;
    protected KeputusanPimpinanModel $keputusanModel;
    protected MakModel $makModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->keputusanModel = new KeputusanPimpinanModel();
        $this->makModel       = new MakModel();
    }

    public function index(): string
    {
        $status     = $this->request->getGet('status');
        $keyword    = $this->request->getGet('q');
        $filterBy   = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari       = $this->request->getGet('dari');
        $sampai     = $this->request->getGet('sampai');
        $pimpinanId = (int) session('user_id');
        $isAdmin    = session('role') === 'admin';
        $cabangId   = $isAdmin ? null : (int) session('cabang_id');

        if (! in_array($status, PengajuanModel::ANTRIAN_PIMPINAN_KEYS, true)) {
            $status = null;
        }

        $rows = $this->pengajuanModel->paginateAntrianPimpinan($status, $pimpinanId, ! $isAdmin, $cabangId, $keyword, $filterBy, $dari, $sampai, 15);

        return view('pimpinan/antrian/index', [
            'page_title'    => 'Antrian Approval',
            'page_subtitle' => 'Pengajuan yang menunggu keputusan Pimpinan',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'counts'        => $this->pengajuanModel->countAntrianPimpinan($pimpinanId, ! $isAdmin, $cabangId),
            'statusFilter'  => $status,
            'keyword'       => $keyword,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
        ]);
    }

    public function exportAntrian()
    {
        $status     = $this->request->getGet('status');
        $keyword    = $this->request->getGet('q');
        $filterBy   = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari       = $this->request->getGet('dari');
        $sampai     = $this->request->getGet('sampai');
        $pimpinanId = (int) session('user_id');
        $isAdmin    = session('role') === 'admin';
        $cabangId   = $isAdmin ? null : (int) session('cabang_id');

        if (! in_array($status, PengajuanModel::ANTRIAN_PIMPINAN_KEYS, true)) {
            $status = null;
        }

        $rows = $this->pengajuanModel->allAntrianPimpinan($status, $pimpinanId, ! $isAdmin, $cabangId, $keyword, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Antrian Approval');

        $headers = ['No. Aplikasi', 'Nama Debitur', 'NIK', 'Analis', 'Produk', 'Plafond Rekom.', 'Status', 'Tanggal Submit MAK'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['no_aplikasi'] ?? '-',
                $r['debitur_nama'] ?? '-',
                $r['nik'] ?? '-',
                $r['analis_nama'] ?? '-',
                $r['produk_nama'] ?? '-',
                (int) ($r['plafond_direkomendasikan'] ?? 0),
                status_label($r['status']),
                $r['mak_submitted'] ? date('d/m/Y H:i', strtotime($r['mak_submitted'])) : '-',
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
            ->setHeader('Content-Disposition', 'attachment; filename="antrian-approval-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }

    public function view(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }

        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }

        $allowedStatus = array_merge(
            ['RECOMMENDED', 'APPROVED', 'REJECTED', 'RETURN_TO_ANALYST'],
            ho_status_list()
        );
        if (! in_array($pengajuan['status'], $allowedStatus, true)) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan belum sampai tahap Pimpinan.');
        }

        $summary          = $this->makModel->buildSummary($id);
        $history          = (new \App\Models\StatusHistoryModel())->getHistory($id);
        $keputusanHistory = $this->keputusanModel->historyByPengajuan($id);

        $user      = (new UserModel())->find(session('user_id'));
        $pinExists = ! empty($user['pin']);

        $histModel = new \App\Models\DebiturHistoryModel();
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? null;

        $from      = $this->request->getGet('from');
        $backUrl   = $from === 'riwayat' ? base_url('pimpinan/riwayat') : base_url('pimpinan/antrian');
        $backLabel = $from === 'riwayat' ? 'Kembali ke Riwayat' : 'Kembali ke Antrian';

        return view('pimpinan/antrian/view', [
            'page_title'        => 'Detail Pengajuan — Approval',
            'page_subtitle'     => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—'),
            'pengajuan'         => $pengajuan,
            'summary'           => $summary,
            'history'           => $history,
            'keputusan_history' => $keputusanHistory,
            'pin_exists'        => $pinExists,
            'debitur_snapshot'  => $debiturSnapshot,
            'asesmen'           => (new \App\Models\AsesmenInstallmentModel())
                ->where('pengajuan_id', $id)->orderBy('id', 'ASC')->findAll(),
            'backUrl'           => $backUrl,
            'backLabel'         => $backLabel,
        ]);
    }

    public function approve(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }
        if ($pengajuan['status'] !== 'RECOMMENDED') {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'Pengajuan tidak dalam status RECOMMENDED.');
        }

        $rules = [
            'pin'               => 'required|exact_length[6]|numeric',
            'nominal_disetujui' => 'required|integer|greater_than[0]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('errors', $this->validator->getErrors());
        }

        $pin = (string) $this->request->getPost('pin');
        if (! $this->verifyPin($pin)) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'PIN salah. Keputusan dibatalkan.');
        }

        $nominalDisetujui = (int) $this->request->getPost('nominal_disetujui');

        $mak        = $this->makModel->findByPengajuan($id);
        $plafondRek = $mak ? (int) $mak['plafond_direkomendasikan'] : 0;
        if ($plafondRek > 0 && $nominalDisetujui > $plafondRek) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'Nominal disetujui (Rp ' . number_format($nominalDisetujui, 0, ',', '.') . ') melebihi plafond rekomendasi Analis (Rp ' . number_format($plafondRek, 0, ',', '.') . ').');
        }

        $this->pengajuanModel->update($id, ['assigned_pimpinan_id' => (int) session('user_id')]);

        $this->keputusanModel->insert([
            'mak_id'            => $mak['id'] ?? null,
            'pengajuan_id'      => $id,
            'pimpinan_id'       => (int) session('user_id'),
            'keputusan'         => 'APPROVED',
            'nominal_disetujui' => $nominalDisetujui,
            'catatan_tambahan'  => $this->request->getPost('catatan_tambahan'),
            'pin_verified'      => 1,
            'ip_address'        => $this->request->getIPAddress(),
            'user_agent'        => substr((string) $this->request->getUserAgent(), 0, 255),
            'tgl_keputusan'     => date('Y-m-d H:i:s'),
        ]);

        $ok = transition_status($id, 'HO_ADMIN_REVIEW', 'Disetujui oleh Pimpinan: ' . session('nama_lengkap') . ' — Nominal: Rp ' . number_format($nominalDisetujui, 0, ',', '.') . '. Diteruskan ke review Kantor Pusat.');

        if (! $ok) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('error', 'Gagal mengubah status pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => 'HO_ADMIN_REVIEW', 'nominal_disetujui' => $nominalDisetujui]);

        return redirect()->to('/pimpinan/antrian')->with('success', 'Pengajuan ' . ($pengajuan['no_aplikasi'] ?? '') . ' disetujui & diteruskan ke review Kantor Pusat.');
    }

    public function reject(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }
        if ($pengajuan['status'] !== 'RECOMMENDED') {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'Pengajuan tidak dalam status RECOMMENDED.');
        }

        $rules = [
            'pin'    => 'required|exact_length[6]|numeric',
            'alasan' => 'required|min_length[10]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('errors', $this->validator->getErrors());
        }

        $pin = (string) $this->request->getPost('pin');
        if (! $this->verifyPin($pin)) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'PIN salah. Keputusan dibatalkan.');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));
        $this->pengajuanModel->update($id, ['assigned_pimpinan_id' => (int) session('user_id')]);

        $mak = $this->makModel->findByPengajuan($id);
        $this->keputusanModel->insert([
            'mak_id'        => $mak['id'] ?? null,
            'pengajuan_id'  => $id,
            'pimpinan_id'   => (int) session('user_id'),
            'keputusan'     => 'REJECTED',
            'alasan'        => $alasan,
            'pin_verified'  => 1,
            'ip_address'    => $this->request->getIPAddress(),
            'user_agent'    => substr((string) $this->request->getUserAgent(), 0, 255),
            'tgl_keputusan' => date('Y-m-d H:i:s'),
        ]);

        $ok = transition_status($id, 'REJECTED', 'Ditolak oleh Pimpinan: ' . session('nama_lengkap') . ' — Alasan: ' . $alasan);

        if (! $ok) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('error', 'Gagal mengubah status pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => 'REJECTED', 'alasan' => $alasan]);

        return redirect()->to('/pimpinan/antrian')->with('success', 'Pengajuan ' . ($pengajuan['no_aplikasi'] ?? '') . ' ditolak.');
    }

    public function returnToAnalis(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if (! $this->dalamCabang($pengajuan)) {
            return redirect()->to('/pimpinan/antrian')->with('error', 'Pengajuan berada di luar cabang Anda.');
        }
        if ($pengajuan['status'] !== 'RECOMMENDED') {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))
                ->with('error', 'Pengajuan tidak dalam status RECOMMENDED.');
        }

        $rules = ['catatan' => 'required|min_length[10]'];
        if (! $this->validate($rules)) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('errors', $this->validator->getErrors());
        }

        $catatan = trim((string) $this->request->getPost('catatan'));
        $this->pengajuanModel->update($id, ['assigned_pimpinan_id' => (int) session('user_id')]);

        $mak = $this->makModel->findByPengajuan($id);
        $this->keputusanModel->insert([
            'mak_id'        => $mak['id'] ?? null,
            'pengajuan_id'  => $id,
            'pimpinan_id'   => (int) session('user_id'),
            'keputusan'     => 'RETURN',
            'alasan'        => $catatan,
            'pin_verified'  => 0,
            'ip_address'    => $this->request->getIPAddress(),
            'user_agent'    => substr((string) $this->request->getUserAgent(), 0, 255),
            'tgl_keputusan' => date('Y-m-d H:i:s'),
        ]);

        $ok = transition_status($id, 'RETURN_TO_ANALYST', 'Return ke Analis dari Pimpinan: ' . $catatan);

        if (! $ok) {
            return redirect()->to('/pimpinan/antrian/view/' . hid_encode($id))->with('error', 'Gagal mengubah status pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => 'RETURN_TO_ANALYST', 'catatan' => $catatan]);

        return redirect()->to('/pimpinan/antrian')->with('success', 'Pengajuan dikembalikan ke Analis untuk revisi.');
    }

    private function dalamCabang(array $pengajuan): bool
    {
        if (session('role') === 'admin') {
            return true;
        }
        return (int) $pengajuan['cabang_id'] === (int) session('cabang_id');
    }

    private function verifyPin(string $inputPin): bool
    {
        $user = (new UserModel())->find(session('user_id'));
        if (empty($user['pin'])) return false;
        return password_verify($inputPin, $user['pin']);
    }
}
