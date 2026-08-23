<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\DebiturHistoryModel;
use App\Models\PengajuanModel;
use App\Models\DebiturModel;
use App\Models\ProdukKreditModel;
use App\Models\CabangModel;
use App\Models\EmergencyContactModel;
use App\Models\DokumenUploadModel;
use App\Models\StatusHistoryModel;
use App\Models\MakModel;
use App\Models\AsesmenInstallmentModel;
use App\Models\ParameterSistemModel;
use App\Models\WilayahModel;

class Prospek extends BaseController
{
    protected PengajuanModel $pengajuanModel;
    protected EmergencyContactModel $ecModel;
    protected DokumenUploadModel $dokumenModel;
    protected AsesmenInstallmentModel $asesmenModel;
    protected ParameterSistemModel $parameterModel;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->ecModel        = new EmergencyContactModel();
        $this->dokumenModel   = new DokumenUploadModel();
        $this->asesmenModel   = new AsesmenInstallmentModel();
        $this->parameterModel = new ParameterSistemModel();
    }

    /** Mime yang boleh dipreview inline di browser. */
    private const PREVIEW_MIME = ['image/jpeg', 'image/png', 'application/pdf'];

    private function dokumenMaxKb(): int
    {
        return (int) $this->parameterModel->getValue('dokumen_max_size_kb', '2048');
    }

    private function dokumenTargetKb(): int
    {
        return (int) $this->parameterModel->getValue('dokumen_kompres_target_kb', '1024');
    }

    public function index(): string
    {
        $keyword  = $this->request->getGet('q');
        $status   = $this->request->getGet('status');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;
        // Prospek hanya menampilkan status PROSPEK ke atas; DRAFT ada di Sales Pipeline.
        $allowed  = array_values(array_diff(PengajuanModel::STATUS_PROSPEK, ['DRAFT']));
        $rows     = $this->pengajuanModel->paginateRiwayat($allowed, $status, $keyword, 15, $cabangId, $filterBy, $dari, $sampai);

        return view('sales/prospek/index', [
            'page_title'    => 'Prospek Pengajuan',
            'page_subtitle' => 'Pengajuan kredit yang sedang diproses',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'keyword'       => $keyword,
            'statusFilter'  => $status,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
        ]);
    }

    public function exportIndex()
    {
        $keyword  = $this->request->getGet('q');
        $status   = $this->request->getGet('status');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;
        $allowed  = array_values(array_diff(PengajuanModel::STATUS_PROSPEK, ['DRAFT']));

        $rows = $this->pengajuanModel->allRiwayat($allowed, $status, $keyword, $cabangId, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Prospek Pengajuan');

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
            ->setHeader('Content-Disposition', 'attachment; filename="prospek-pengajuan-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }

    /** Sales Pipeline: pengajuan draft (pra-prospek). */
    public function pipeline(): string
    {
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        $rows = $this->pengajuanModel->paginateWithDebitur('DRAFT', $keyword, $filterBy, $dari, $sampai, 15, $cabangId);

        return view('sales/prospek/pipeline', [
            'page_title'    => 'Sales Pipeline',
            'page_subtitle' => 'Pengajuan draft (pra-prospek)',
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'keyword'       => $keyword,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
        ]);
    }

    public function exportPipeline()
    {
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');
        $cabangId = session('role') !== 'admin' ? (int) session('cabang_id') : null;

        $rows = $this->pengajuanModel->allWithDebitur('DRAFT', $keyword, $filterBy, $dari, $sampai, $cabangId);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sales Pipeline');

        $headers = ['No. Aplikasi', 'Nama Debitur', 'NIK', 'Klasifikasi', 'Produk', 'Plafond', 'Tenor (bln)', 'Status', 'Tanggal Dibuat'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['no_aplikasi'] ?? '-',
                $r['debitur_nama'] ?? '-',
                $r['nik'] ?? '-',
                $r['klasifikasi_debitur'] ?? '-',
                $r['produk_nama'] ?? '-',
                (int) $r['plafond_diajukan'],
                (int) $r['tenor_bulan'],
                status_label($r['status']),
                $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '-',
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
            ->setHeader('Content-Disposition', 'attachment; filename="sales-pipeline-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }

    /** Setujui draft agar masuk ke tahap Prospek (DRAFT → PROSPEK). */
    public function promote(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->pengajuanModel->find($id);
        if ($current === null) {
            return redirect()->to('/sales/pipeline-kredit')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if ($current['status'] !== 'DRAFT') {
            return redirect()->to('/sales/pipeline-kredit')->with('error', 'Hanya pengajuan DRAFT yang bisa dimasukkan ke Prospek.');
        }

        if (! transition_status($id, 'PROSPEK', 'Sales menyetujui — masuk Prospek.')) {
            return redirect()->to('/sales/pipeline-kredit')->with('error', 'Transisi status gagal.');
        }

        audit_log('pengajuan', $id, 'status', $current, ['status' => 'PROSPEK']);

        return redirect()->to('/sales/prospek')->with('success', 'Pengajuan masuk ke tahap Prospek.');
    }

    public function create(string $hash)
    {
        $debiturId = hid_decode($hash);
        $debitur   = (new DebiturModel())->findWithPasangan($debiturId);
        if ($debitur === null) {
            return redirect()->to('/sales/pipeline')->with('error', 'Debitur tidak ditemukan.');
        }

        return view('sales/prospek/form', [
            'page_title'  => 'Buat Pengajuan Kredit',
            'pengajuan'   => null,
            'debitur'     => $debitur,
            'emergency'   => null,
            'produks'     => (new ProdukKreditModel())->where('is_active', 1)->findAll(),
            'cabangs'     => (new CabangModel())->where('is_active', 1)->findAll(),
            'asesmen'     => [],
            'provinsi'    => (new WilayahModel())->provinsi(),
            'wilayahNama' => $this->wilayahNamaMap($debitur),
        ]);
    }

    public function store()
    {
        $rules = [
            'debitur_id'       => 'required|integer',
            'cabang_id'        => 'required|integer',
            'produk_kredit_id' => 'required|integer',
            'plafond_diajukan' => 'required|integer|greater_than[0]',
            'tenor_bulan'      => 'required|integer|greater_than[0]',
            'tujuan_kredit'    => 'required|in_list[Modal Usaha,Investasi]',
            'ec_nama'          => 'required|max_length[200]',
            'ec_no_hp'         => 'required|max_length[25]',
            'ec_hubungan'      => 'required|in_list[Orang Tua,Suami/Istri,Saudara Kandung,Rekan,Lainnya]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($pesan = $this->validatePasanganWajib()) {
            return redirect()->back()->withInput()->with('error', $pesan);
        }

        $debiturId = (int) $this->request->getPost('debitur_id');
        $cabangId  = (int) $this->request->getPost('cabang_id');
        $warning   = $this->buildDuplikatWarning($debiturId, $cabangId);

        $data = array_merge([
            'debitur_id'       => $debiturId,
            'cabang_id'        => $cabangId,
            'produk_kredit_id' => (int) $this->request->getPost('produk_kredit_id'),
            'plafond_diajukan' => (int) $this->request->getPost('plafond_diajukan'),
            'tenor_bulan'      => (int) $this->request->getPost('tenor_bulan'),
            'tujuan_kredit'    => $this->request->getPost('tujuan_kredit'),
            'narasi_tujuan'    => $this->request->getPost('narasi_tujuan'),
            'status'           => 'DRAFT',
            'created_by'       => session('user_id'),
        ], $this->extractPengajuanExtra(), $warning);

        $this->pengajuanModel->insert($data);
        $pengajuanId = $this->pengajuanModel->getInsertID();

        $this->ecModel->insert([
            'pengajuan_id'    => $pengajuanId,
            'nama'            => $this->request->getPost('ec_nama'),
            'alamat'          => $this->request->getPost('ec_alamat'),
            'no_hp'           => $this->request->getPost('ec_no_hp'),
            'hubungan'        => $this->request->getPost('ec_hubungan'),
            'hubungan_detail' => $this->request->getPost('ec_hubungan') === 'Lainnya'
                ? $this->request->getPost('ec_hubungan_detail') : null,
        ]);

        $this->saveAsesmen($pengajuanId);

        // Snapshot debitur dari form (versi lokal per pengajuan)
        $debiturMaster = (new DebiturModel())->find($data['debitur_id']);
        $debiturSnap   = array_merge(
            ['nik' => $debiturMaster['nik'] ?? null],
            $this->extractDebiturSnapshot()
        );
        (new DebiturHistoryModel())->saveSnapshot(
            $data['debitur_id'], $debiturSnap, 'pengajuan_snapshot',
            (int) session('user_id'), $pengajuanId
        );

        audit_log('pengajuan', $pengajuanId, 'create', null, $data);

        $redirect = redirect()->to('/sales/pipeline-kredit')
            ->with('success', 'Pengajuan dibuat (status DRAFT). Lanjutkan ke Prospek dari daftar pipeline.');
        if (! empty($warning['duplikat_warning'])) {
            $redirect->with('warning', $warning['duplikat_warning_note']);
        }

        return $redirect;
    }

    public function edit(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if (! in_array($pengajuan['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)) {
            return redirect()->to('/sales/prospek/view/' . hid_encode($id))->with('error', 'Pengajuan tidak bisa diedit di status saat ini.');
        }

        $debitur = (new DebiturModel())->find($pengajuan['debitur_id']);
        if ($debitur === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Data debitur untuk pengajuan ini tidak ditemukan.');
        }

        $histModel = new DebiturHistoryModel();
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? $debitur;

        return view('sales/prospek/form', [
            'page_title'       => 'Edit Pengajuan',
            'pengajuan'        => $pengajuan,
            'debitur'          => $debitur,
            'debitur_snapshot' => $debiturSnapshot,
            'emergency'        => $this->ecModel->where('pengajuan_id', $id)->first(),
            'produks'          => (new ProdukKreditModel())->where('is_active', 1)->findAll(),
            'cabangs'          => (new CabangModel())->where('is_active', 1)->findAll(),
            'asesmen'          => $this->asesmenModel->where('pengajuan_id', $id)->findAll(),
            'provinsi'         => (new WilayahModel())->provinsi(),
            'wilayahNama'      => $this->wilayahNamaMap($debiturSnapshot),
        ]);
    }

    public function update(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->pengajuanModel->find($id);
        if ($current === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        }
        if (! in_array($current['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)) {
            return redirect()->to('/sales/prospek/view/' . hid_encode($id))->with('error', 'Pengajuan tidak bisa diedit di status saat ini.');
        }

        $rules = [
            'cabang_id'        => 'required|integer',
            'produk_kredit_id' => 'required|integer',
            'plafond_diajukan' => 'required|integer|greater_than[0]',
            'tenor_bulan'      => 'required|integer|greater_than[0]',
            'tujuan_kredit'    => 'required|in_list[Modal Usaha,Investasi]',
            'ec_nama'          => 'required|max_length[200]',
            'ec_no_hp'         => 'required|max_length[25]',
            'ec_hubungan'      => 'required|in_list[Orang Tua,Suami/Istri,Saudara Kandung,Rekan,Lainnya]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($pesan = $this->validatePasanganWajib()) {
            return redirect()->back()->withInput()->with('error', $pesan);
        }

        $cabangId = (int) $this->request->getPost('cabang_id');
        $warning  = $this->buildDuplikatWarning((int) $current['debitur_id'], $cabangId, $id);

        $data = array_merge([
            'cabang_id'        => $cabangId,
            'produk_kredit_id' => (int) $this->request->getPost('produk_kredit_id'),
            'plafond_diajukan' => (int) $this->request->getPost('plafond_diajukan'),
            'tenor_bulan'      => (int) $this->request->getPost('tenor_bulan'),
            'tujuan_kredit'    => $this->request->getPost('tujuan_kredit'),
            'narasi_tujuan'    => $this->request->getPost('narasi_tujuan'),
        ], $this->extractPengajuanExtra(), $warning);

        $this->pengajuanModel->update($id, $data);

        $this->asesmenModel->where('pengajuan_id', $id)->delete();
        $this->saveAsesmen($id);

        // Snapshot debitur baru untuk pengajuan ini
        $debiturMaster = (new DebiturModel())->find($current['debitur_id']);
        $debiturSnap   = array_merge(
            ['nik' => $debiturMaster['nik'] ?? null],
            $this->extractDebiturSnapshot()
        );
        (new DebiturHistoryModel())->saveSnapshot(
            (int) $current['debitur_id'], $debiturSnap, 'pengajuan_updated',
            (int) session('user_id'), $id
        );

        $ec = $this->ecModel->where('pengajuan_id', $id)->first();
        $ecData = [
            'nama'            => $this->request->getPost('ec_nama'),
            'alamat'          => $this->request->getPost('ec_alamat'),
            'no_hp'           => $this->request->getPost('ec_no_hp'),
            'hubungan'        => $this->request->getPost('ec_hubungan'),
            'hubungan_detail' => $this->request->getPost('ec_hubungan') === 'Lainnya'
                ? $this->request->getPost('ec_hubungan_detail') : null,
        ];
        if ($ec) {
            $this->ecModel->update($ec['id'], $ecData);
        } else {
            $this->ecModel->insert(array_merge(['pengajuan_id' => $id], $ecData));
        }

        audit_log('pengajuan', $id, 'update', $current, $data);

        $redirect = redirect()->to('/sales/prospek/view/' . hid_encode($id))->with('success', 'Pengajuan diperbarui.');
        if (! empty($warning['duplikat_warning'])) {
            $redirect->with('warning', $warning['duplikat_warning_note']);
        }

        return $redirect;
    }

    public function view(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        }

        $history   = (new StatusHistoryModel())->getHistory($id);
        $histModel = new DebiturHistoryModel();
        $debiturSnapshot = $histModel->getLatestForPengajuan($id)
            ?? $histModel->getSnapshotAt((int) $pengajuan['debitur_id'], $pengajuan['created_at'])
            ?? ['nama_lengkap' => $pengajuan['debitur_nama'], 'nik' => $pengajuan['nik'], 'no_hp' => $pengajuan['debitur_hp']];
    
        $summary = (new MakModel())->buildSummary($id);

        return view('sales/prospek/view', [
            'page_title'       => 'Detail Pengajuan',
            'pengajuan'        => $pengajuan,
            'history'          => $history,
            'debitur_snapshot' => $debiturSnapshot,
            'wilayahNama'      => $this->wilayahNamaMap($debiturSnapshot),
            'summary'          => $summary,
            'asesmen'          => $this->asesmenModel->where('pengajuan_id', $id)->orderBy('id', 'ASC')->findAll(),
            'dokumenMaxKb'     => $this->dokumenMaxKb(),
            'dokumenTargetKb'  => $this->dokumenTargetKb(),
        ]);
    }

    public function delete(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->pengajuanModel->find($id);
        if ($current === null) return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        if (! in_array($current['status'], ['DRAFT', 'PROSPEK'], true)) {
            return redirect()->to('/sales/prospek')->with('error', 'Hanya pengajuan DRAFT/PROSPEK yang bisa dihapus.');
        }
        $this->pengajuanModel->delete($id);
        audit_log('pengajuan', $id, 'delete', $current, null);
        return redirect()->to('/sales/prospek')->with('success', 'Pengajuan dihapus.');
    }

    public function uploadDokumen(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        }

        // POST kosong padahal browser mengirim body = file melebihi post_max_size PHP,
        // PHP membuang $_POST/$_FILES sebelum sampai ke validasi.
        if ($this->request->getPost() === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return redirect()->back()->with('error',
                'Ukuran file melebihi batas server (post_max_size = ' . ini_get('post_max_size') . '). Kompres file terlebih dahulu.');
        }

        $maxKb = $this->dokumenMaxKb();
        $rules = [
            'jenis_dokumen' => 'required|in_list[ktp,kk,dokumen_usaha,dokumen_agunan,lainnya]',
            'file'          => "uploaded[file]|max_size[file,{$maxKb}]|ext_in[file,jpg,jpeg,png,pdf]|mime_in[file,image/jpeg,image/png,application/pdf]",
        ];
        $messages = [
            'file' => [
                'max_size' => 'Ukuran file melebihi batas maksimum ' . $maxKb . ' KB.',
                'ext_in'   => 'Format file harus JPG, JPEG, PNG, atau PDF.',
                'mime_in'  => 'Isi file tidak sesuai formatnya. Hanya JPG, PNG, atau PDF yang diterima.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('file');
        if (! $file->isValid()) {
            return redirect()->back()->with('error', 'File tidak valid.');
        }

        $targetDir = WRITEPATH . 'uploads/dokumen/' . $id;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        // Deteksi mime di sisi server (bukan getClientMimeType yang bisa dipalsukan),
        // harus dibaca sebelum file dipindahkan.
        $mimeType = $file->getMimeType();
        $file->move($targetDir, $newName);

        $this->dokumenModel->insert([
            'pengajuan_id'  => $id,
            'jenis_dokumen' => $this->request->getPost('jenis_dokumen'),
            'file_name'     => $file->getClientName(),
            'file_path'     => 'uploads/dokumen/' . $id . '/' . $newName,
            'mime_type'     => $mimeType,
            'file_size'     => $file->getSize(),
            'uploaded_by'   => session('user_id'),
        ]);

        audit_log('dokumen_upload', $this->dokumenModel->getInsertID(), 'create', null, ['pengajuan_id' => $id, 'file_name' => $file->getClientName()]);

        return redirect()->to('/sales/prospek/view/' . hid_encode($id))->with('success', 'Dokumen berhasil diupload.');
    }

    public function dokumen(string $hash)
    {
        $id  = hid_decode($hash);
        $dok = $this->dokumenModel->find($id);
        if ($dok === null) {
            return redirect()->back()->with('error', 'Dokumen tidak ditemukan.');
        }
        $filePath = WRITEPATH . $dok['file_path'];
        if (! is_file($filePath)) {
            return redirect()->back()->with('error', 'File tidak ada di server.');
        }
        return $this->response->download($filePath, null)->setFileName($dok['file_name']);
    }

    /** Serve dokumen inline (untuk preview di modal), bukan sebagai attachment. */
    public function dokumenPreview(string $hash)
    {
        $id  = hid_decode($hash);
        $dok = $this->dokumenModel->find($id);
        if ($dok === null) {
            return $this->response->setStatusCode(404)->setBody('Dokumen tidak ditemukan.');
        }

        $filePath = WRITEPATH . $dok['file_path'];
        if (! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File tidak ada di server.');
        }

        $mime = $dok['mime_type'] ?: mime_content_type($filePath);
        if (! in_array($mime, self::PREVIEW_MIME, true)) {
            // Format lain tidak aman/tidak bisa ditampilkan inline, arahkan ke download.
            return redirect()->to('/dokumen/view/' . $hash);
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($dok['file_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($filePath));
    }

    public function dokumenDelete(string $hash)
    {
        $id  = hid_decode($hash);
        $dok = $this->dokumenModel->find($id);
        if ($dok === null) {
            return redirect()->back()->with('error', 'Dokumen tidak ditemukan.');
        }
        $pengajuanId = (int) $dok['pengajuan_id'];

        $filePath = WRITEPATH . $dok['file_path'];
        if (is_file($filePath)) {
            @unlink($filePath);
        }

        $this->dokumenModel->delete($id);
        audit_log('dokumen_upload', $id, 'delete', $dok, null);

        return redirect()->to('/sales/prospek/view/' . hid_encode($pengajuanId))->with('success', 'Dokumen dihapus.');
    }

    private function extractDebiturSnapshot(): array
    {
        $pasangan = [];
        foreach ($this->request->getPost('pasangan') ?? [] as $p) {
            if (empty($p['nama'])) continue;
            $pasangan[] = [
                'nama'          => $p['nama'],
                'nik_pasangan'  => $p['nik_pasangan'] ?? null,
                'no_hp'         => $p['no_hp'] ?? null,
                'tempat_lahir'  => $p['tempat_lahir'] ?? null,
                'tanggal_lahir' => ! empty($p['tanggal_lahir']) ? $p['tanggal_lahir'] : null,
                'alamat'        => $p['alamat'] ?? null,
            ];
        }

        return [
            'nama_lengkap'          => $this->request->getPost('nama_lengkap'),
            'klasifikasi_debitur'   => $this->request->getPost('klasifikasi_debitur'),
            'alamat'                => $this->request->getPost('alamat'),
            'no_telp'               => $this->request->getPost('no_telp'),
            'no_hp'                 => $this->request->getPost('no_hp'),
            'jenis_kelamin'         => $this->request->getPost('jenis_kelamin'),
            'tempat_lahir'          => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'         => $this->request->getPost('tanggal_lahir'),
            'status_perkawinan'     => $this->request->getPost('status_perkawinan'),
            'pendidikan'            => $this->request->getPost('pendidikan'),
            'nama_ibu'              => $this->request->getPost('nama_ibu'),
            'status_tempat_tinggal' => $this->request->getPost('status_tempat_tinggal'),
            // Alamat KTP
            'ktp_jalan'             => $this->request->getPost('ktp_jalan'),
            'ktp_provinsi'          => $this->request->getPost('ktp_provinsi') ?: null,
            'ktp_kota'              => $this->request->getPost('ktp_kota') ?: null,
            'ktp_kecamatan'         => $this->request->getPost('ktp_kecamatan') ?: null,
            'ktp_kelurahan'         => $this->request->getPost('ktp_kelurahan') ?: null,
            'ktp_kodepos'           => $this->request->getPost('ktp_kodepos'),
            // Alamat domisili
            'dom_jalan'             => $this->request->getPost('dom_jalan'),
            'dom_provinsi'          => $this->request->getPost('dom_provinsi') ?: null,
            'dom_kota'              => $this->request->getPost('dom_kota') ?: null,
            'dom_kecamatan'         => $this->request->getPost('dom_kecamatan') ?: null,
            'dom_kelurahan'         => $this->request->getPost('dom_kelurahan') ?: null,
            'dom_kodepos'           => $this->request->getPost('dom_kodepos'),
            'pasangan'              => $pasangan,
        ];
    }

    /** Ambil nama wilayah tersimpan agar opsi child (kota/kec/kel) bisa dirender ulang saat edit. */
    private function wilayahNamaMap(?array $snap): array
    {
        if ($snap === null) {
            return [];
        }
        $w     = new WilayahModel();
        $codes = array_filter([
            $snap['ktp_provinsi'] ?? null, $snap['ktp_kota'] ?? null, $snap['ktp_kecamatan'] ?? null, $snap['ktp_kelurahan'] ?? null,
            $snap['dom_provinsi'] ?? null, $snap['dom_kota'] ?? null, $snap['dom_kecamatan'] ?? null, $snap['dom_kelurahan'] ?? null,
        ]);
        $map = [];
        foreach ($codes as $c) {
            $map[$c] = $w->namaOf($c);
        }
        return $map;
    }

    /** Simpan daftar asesmen installment (1-to-many) untuk satu pengajuan. */
    private function saveAsesmen(int $pengajuanId): void
    {
        foreach ($this->request->getPost('asesmen') ?? [] as $a) {
            $lembaga = trim((string) ($a['lembaga'] ?? ''));
            $nominal = $a['nominal_angsuran'] ?? '';
            if ($lembaga === '' && ($nominal === '' || $nominal === null || (int) $nominal === 0)) {
                continue;
            }
            $this->asesmenModel->insert([
                'pengajuan_id'     => $pengajuanId,
                'lembaga'          => $lembaga !== '' ? $lembaga : null,
                'nominal_angsuran' => ($nominal !== '' && $nominal !== null) ? (int) $nominal : null,
                'tgl_jatuh_tempo'  => ! empty($a['tgl_jatuh_tempo']) ? $a['tgl_jatuh_tempo'] : null,
            ]);
        }
    }

    /** Field pengajuan tambahan (narasi usaha a–e) dari form. Asesmen installment kini disimpan terpisah (lihat saveAsesmen). */
    private function extractPengajuanExtra(): array
    {
        return [
            'narasi_penggunaan_dana'   => $this->request->getPost('narasi_penggunaan_dana'),
            'narasi_lama_usaha'        => $this->request->getPost('narasi_lama_usaha'),
            'narasi_usaha_dibangun'    => $this->request->getPost('narasi_usaha_dibangun'),
            'narasi_kondisi_prospek'   => $this->request->getPost('narasi_kondisi_prospek'),
            'narasi_karakter'          => $this->request->getPost('narasi_karakter'),
        ];
    }

    /**
     * Cek duplikat KTP (debitur + pasangan) lintas cabang. Mengembalikan
     * ['duplikat_warning' => 0|1, 'duplikat_warning_note' => string|null].
     */
    private function buildDuplikatWarning(int $debiturId, int $cabangId, ?int $excludePengajuanId = null): array
    {
        $debitur = (new DebiturModel())->find($debiturId);
        $niks    = [$debitur['nik'] ?? null];
        foreach ($this->request->getPost('pasangan') ?? [] as $p) {
            if (! empty($p['nik_pasangan'])) {
                $niks[] = $p['nik_pasangan'];
            }
        }

        $konflik = $this->pengajuanModel->findDuplicateLintasCabang($niks, $cabangId, $excludePengajuanId);
        if (empty($konflik)) {
            return ['duplikat_warning' => 0, 'duplikat_warning_note' => null];
        }

        $detail = array_map(static function ($k) {
            return trim(($k['kode_cabang'] ?? '-') . ' ' . ($k['nama_cabang'] ?? ''))
                 . ' (' . ($k['no_aplikasi'] ?: 'tanpa no. aplikasi') . ', status ' . $k['status'] . ')';
        }, $konflik);

        return [
            'duplikat_warning'      => 1,
            'duplikat_warning_note' => 'Terindikasi pengajuan dengan KTP yang sama di cabang lain: ' . implode('; ', $detail),
        ];
    }

    /** Validasi pasangan wajib saat status Kawin. */
    private function validatePasanganWajib(): ?string
    {
        if ($this->request->getPost('status_perkawinan') !== 'Kawin') {
            return null;
        }
        foreach ($this->request->getPost('pasangan') ?? [] as $p) {
            if (! empty($p['nama'])) {
                return null;
            }
        }
        return 'Status perkawinan "Kawin" — data pasangan (minimal Nama Pasangan) wajib diisi.';
    }

    public function submitToAnalis(string $hash)
    {
        $id        = hid_decode($hash);
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/sales/prospek')->with('error', 'Pengajuan tidak ditemukan.');
        }

        $wajib  = ['ktp', 'kk'];
        $upload = $this->dokumenModel->where('pengajuan_id', $id)->findAll();
        $jenis  = array_column($upload, 'jenis_dokumen');
        $missing = array_diff($wajib, $jenis);

        if (! empty($missing)) {
            return redirect()->to('/sales/prospek/view/' . hid_encode($id))
                ->with('error', 'Dokumen belum lengkap: ' . implode(', ', $missing));
        }

        if (empty($pengajuan['no_aplikasi'])) {
            $noAplikasi = $this->pengajuanModel->generateNoAplikasi((int) $pengajuan['cabang_id']);
            $this->pengajuanModel->update($id, [
                'no_aplikasi'  => $noAplikasi,
                'submitted_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $currentStatus = $pengajuan['status'];

        if ($currentStatus === 'NEED_REVISION') {
            $ok     = transition_status($id, 'UNDER_REVIEW', 'Revisi Sales selesai, dikirim ulang ke Analis.');
            $target = 'UNDER_REVIEW';
        } else {
            if ($currentStatus === 'DRAFT') {
                transition_status($id, 'PROSPEK', 'Sales menyiapkan pengajuan.');
            }
            $ok     = transition_status($id, 'NEW_SUBMISSION', 'Disubmit Sales ke Analis.');
            $target = 'NEW_SUBMISSION';
        }

        if (! $ok) {
            return redirect()->to('/sales/prospek/view/' . hid_encode($id))
                ->with('error', 'Transisi status gagal. Status saat ini: ' . $currentStatus);
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => $target]);

        return redirect()->to('/sales/prospek/view/' . hid_encode($id))
            ->with('success', 'Pengajuan berhasil dikirim ke Analis Kredit.');
    }
}
