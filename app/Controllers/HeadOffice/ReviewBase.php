<?php

namespace App\Controllers\HeadOffice;

use App\Controllers\BaseController;
use App\Models\PengajuanModel;
use App\Models\MakModel;
use App\Models\UserModel;
use App\Models\ReviewModulModel;
use App\Models\ReviewPenilaianModel;
use App\Models\ReviewPenilaianItemModel;

/**
 * Controller dasar rantai otorisasi berjenjang Kantor Pusat.
 * Subclass cukup menetapkan $jenjang ('admin'|'reviewer'|'pejabat_risk'|'pejabat_bisnis').
 * Semua jenjang beroperasi lintas cabang (kantor pusat).
 */
abstract class ReviewBase extends BaseController
{
    protected string $jenjang = '';
    protected string $routeBase = ''; // mis. 'ho/reviewer'

    protected PengajuanModel $pengajuanModel;
    protected MakModel $makModel;
    protected ReviewModulModel $modulModel;
    protected ReviewPenilaianModel $penilaianModel;
    protected ReviewPenilaianItemModel $penilaianItemModel;

    public function __construct()
    {
        $this->pengajuanModel     = new PengajuanModel();
        $this->makModel           = new MakModel();
        $this->modulModel         = new ReviewModulModel();
        $this->penilaianModel     = new ReviewPenilaianModel();
        $this->penilaianItemModel = new ReviewPenilaianItemModel();
    }

    protected function cfg(): array
    {
        return ho_jenjang_config()[$this->jenjang];
    }

    public function index(): string
    {
        $cfg      = $this->cfg();
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');

        $rows = $this->pengajuanModel->paginateHoReview($cfg['status_in'], $keyword, $filterBy, $dari, $sampai, 15);

        return view('headoffice/review/index', [
            'page_title'    => 'Antrian Review — ' . $cfg['label'],
            'page_subtitle' => 'Pengajuan menunggu review jenjang ' . $cfg['label'],
            'rows'          => $rows,
            'pager'         => $this->pengajuanModel->pager,
            'keyword'       => $keyword,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
            'cfg'           => $cfg,
            'route_base'    => $this->routeBase,
        ]);
    }

    public function exportReview()
    {
        $cfg      = $this->cfg();
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'no_aplikasi';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');

        $rows = $this->pengajuanModel->allHoReview($cfg['status_in'], $keyword, $filterBy, $dari, $sampai);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Antrian Review');

        $headers = ['No. Aplikasi', 'Nama Debitur', 'NIK', 'Cabang', 'Produk', 'Plafond Rekom.'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['no_aplikasi'] ?? '-',
                $r['debitur_nama'] ?? '-',
                $r['nik'] ?? '-',
                $r['kode_cabang'] ?? '-',
                $r['produk_nama'] ?? '-',
                (int) ($r['plafond_direkomendasikan'] ?? 0),
            ], null, 'A' . $row);
            $row++;
        }
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="antrian-review-' . $this->jenjang . '-' . date('Ymd-His') . '.xlsx"')
            ->setBody($content);
    }

    public function view(string $hash)
    {
        $cfg = $this->cfg();
        $id  = hid_decode($hash);

        $pengajuan = $this->pengajuanModel->findFullDetail($id);
        if ($pengajuan === null) {
            return redirect()->to('/' . $this->routeBase)->with('error', 'Pengajuan tidak ditemukan.');
        }

        $canDecide = $pengajuan['status'] === $cfg['status_in'];

        $summary = $this->makModel->buildSummary($id);
        $user    = (new UserModel())->find(session('user_id'));

        return view('headoffice/review/view', [
            'page_title'        => 'Review ' . $cfg['label'] . ' — ' . ($pengajuan['no_aplikasi'] ?? ''),
            'page_subtitle'     => 'No. Aplikasi: ' . ($pengajuan['no_aplikasi'] ?? '—'),
            'pengajuan'         => $pengajuan,
            'summary'           => $summary,
            'modul'             => $this->modulModel->getActiveWithItems($this->jenjang),
            'penilaian_history' => $this->penilaianModel->historyByPengajuan($id),
            'cfg'               => $cfg,
            'route_base'        => $this->routeBase,
            'can_decide'        => $canDecide,
            'pin_exists'        => ! empty($user['pin']),
        ]);
    }

    public function proses(string $hash)
    {
        $cfg = $this->cfg();
        $id  = hid_decode($hash);

        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            return redirect()->to('/' . $this->routeBase)->with('error', 'Pengajuan tidak ditemukan.');
        }
        if ($pengajuan['status'] !== $cfg['status_in']) {
            return redirect()->to('/' . $this->routeBase)->with('error', 'Pengajuan tidak berada pada jenjang Anda.');
        }

        $keputusan = (string) $this->request->getPost('keputusan'); // LANJUT|REJECT|RETURN
        if (! in_array($keputusan, ['LANJUT', 'REJECT', 'RETURN'], true)) {
            return redirect()->back()->withInput()->with('error', 'Keputusan tidak valid.');
        }

        $viewUrl = '/' . $this->routeBase . '/view/' . hid_encode($id);

        // ── Validasi sesuai keputusan ──
        if (in_array($keputusan, ['LANJUT', 'REJECT'], true)) {
            $pin = (string) $this->request->getPost('pin');
            if (strlen($pin) !== 6 || ! ctype_digit($pin)) {
                return redirect()->to($viewUrl)->withInput()->with('error', 'PIN harus 6 digit angka.');
            }
            if (! $this->verifyPin($pin)) {
                return redirect()->to($viewUrl)->withInput()->with('error', 'PIN salah. Keputusan dibatalkan.');
            }
        }

        $alasan = trim((string) $this->request->getPost('alasan'));
        if (in_array($keputusan, ['REJECT', 'RETURN'], true) && strlen($alasan) < 10) {
            return redirect()->to($viewUrl)->withInput()->with('error', 'Alasan/catatan wajib diisi minimal 10 karakter.');
        }

        // ── Hitung skor di server (jangan percaya nilai dari klien) ──
        $modul   = $this->modulModel->getActiveWithItems($this->jenjang);
        $skorIn  = $this->request->getPost('skor') ?? [];       // [item_id => skor]
        $ketIn   = $this->request->getPost('keterangan') ?? []; // [item_id => teks]
        $skorMap = array_map('intval', $skorIn);
        $hasil   = hitung_skor_review($modul, $skorMap);

        $pakaiPT = $cfg['pakai_plafond_tenor'];

        // ── Simpan penilaian ──
        $this->penilaianModel->insert([
            'pengajuan_id'        => $id,
            'jenjang'             => $this->jenjang,
            'penilai_id'          => (int) session('user_id'),
            'plafond'             => $pakaiPT ? ((int) $this->request->getPost('plafond') ?: null) : null,
            'tenor'               => $pakaiPT ? ((int) $this->request->getPost('tenor') ?: null) : null,
            'rekomendasi_analisa' => trim((string) $this->request->getPost('rekomendasi_analisa')) ?: null,
            'catatan_syarat'      => trim((string) $this->request->getPost('catatan_syarat')) ?: null,
            'total_skor'          => $hasil['total'],
            'kategori'            => $hasil['kategori'],
            'keputusan'           => $keputusan,
        ]);
        $penilaianId = $this->penilaianModel->getInsertID();

        foreach ($modul as $m) {
            foreach ($m['items'] as $it) {
                $skor = (int) ($skorMap[$it['id']] ?? 0);
                if ($skor < 1) {
                    continue;
                }
                $this->penilaianItemModel->insert([
                    'penilaian_id'      => $penilaianId,
                    'modul_id'          => $m['id'],
                    'checklist_item_id' => $it['id'],
                    'skor'              => $skor,
                    'keterangan'        => trim((string) ($ketIn[$it['id']] ?? '')) ?: null,
                ]);
            }
        }

        // ── Transisi status sesuai keputusan ──
        $to = match ($keputusan) {
            'LANJUT' => $cfg['status_next'],
            'REJECT' => 'REJECTED',
            'RETURN' => $cfg['status_back'],
        };

        $catatan = match ($keputusan) {
            'LANJUT' => $cfg['label'] . ' menyetujui (skor ' . $hasil['total'] . ' — ' . $hasil['kategori'] . '): ' . session('nama_lengkap'),
            'REJECT' => 'Ditolak oleh ' . $cfg['label'] . ': ' . $alasan,
            'RETURN' => 'Dikembalikan oleh ' . $cfg['label'] . ': ' . $alasan,
        };

        if (! transition_status($id, $to, $catatan)) {
            return redirect()->to($viewUrl)->withInput()->with('error', 'Gagal mengubah status pengajuan.');
        }

        audit_log('pengajuan', $id, 'status', $pengajuan, ['status' => $to, 'jenjang' => $this->jenjang, 'skor' => $hasil['total'], 'keputusan' => $keputusan]);

        $msg = match ($keputusan) {
            'LANJUT' => $to === 'APPROVED'
                ? 'Pengajuan disetujui final (APPROVED).'
                : 'Penilaian tersimpan & diteruskan ke jenjang berikutnya.',
            'REJECT' => 'Pengajuan ditolak.',
            'RETURN' => 'Pengajuan dikembalikan ke jenjang sebelumnya.',
        };

        return redirect()->to('/' . $this->routeBase)->with('success', $msg);
    }

    protected function verifyPin(string $inputPin): bool
    {
        $user = (new UserModel())->find(session('user_id'));
        if (empty($user['pin'])) {
            return false;
        }
        return password_verify($inputPin, $user['pin']);
    }
}
