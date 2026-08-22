<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ReviewModulModel;
use App\Models\ReviewChecklistItemModel;

class ReviewModul extends BaseController
{
    protected ReviewModulModel $modulModel;
    protected ReviewChecklistItemModel $itemModel;

    public function __construct()
    {
        $this->modulModel = new ReviewModulModel();
        $this->itemModel  = new ReviewChecklistItemModel();
    }

    public function index(): string
    {
        return view('admin/review_modul/index', [
            'page_title'    => 'Konfigurasi Modul Review',
            'page_subtitle' => 'Atur modul, bobot, dan checklist penilaian "Kualitas Analisa" per jenjang',
            'grouped'       => $this->modulModel->getAllGroupedByJenjang(),
            'jenjang_cfg'   => ho_jenjang_config(),
        ]);
    }

    /**
     * Simpan seluruh konfigurasi sekaligus (rekonsiliasi full):
     * upsert modul & item yang dikirim, soft-delete (is_active=0) yang dihapus.
     * Validasi total bobot modul aktif harus = 100.
     */
    public function save()
    {
        $modulInput = $this->request->getPost('modul') ?? [];
        $validJenjang = array_keys(ho_jenjang_config());

        // ── Validasi dasar + total bobot = 100 PER JENJANG ──
        $bobotPerJenjang = [];
        $aktifPerJenjang = [];
        foreach ($modulInput as $m) {
            if (trim((string) ($m['nama'] ?? '')) === '') {
                return redirect()->back()->with('error', 'Nama modul tidak boleh kosong.');
            }
            $jenjang = in_array($m['jenjang'] ?? '', $validJenjang, true) ? $m['jenjang'] : 'admin';
            if ((int) ($m['is_active'] ?? 0) === 1 && (int) ($m['pakai_skor'] ?? 1) === 1) {
                $bobotPerJenjang[$jenjang] = ($bobotPerJenjang[$jenjang] ?? 0) + (float) ($m['bobot'] ?? 0);
                $aktifPerJenjang[$jenjang] = ($aktifPerJenjang[$jenjang] ?? 0) + 1;
            }
        }

        foreach ($bobotPerJenjang as $jenjang => $totalBobot) {
            if (($aktifPerJenjang[$jenjang] ?? 0) > 0 && abs($totalBobot - 100) > 0.001) {
                $label = ho_jenjang_config()[$jenjang]['label'] ?? $jenjang;
                return redirect()->back()->with('error', 'Total bobot modul aktif jenjang "' . $label . '" harus tepat 100%. Saat ini: ' . rtrim(rtrim(number_format($totalBobot, 2), '0'), '.') . '%.');
            }
        }

        $before = array_merge(...array_values($this->modulModel->getAllGroupedByJenjang())) ?: [];

        $seenModul = [];
        $seenItem  = [];
        $urutPerJenjang = [];

        foreach ($modulInput as $m) {
            $jenjang = in_array($m['jenjang'] ?? '', $validJenjang, true) ? $m['jenjang'] : 'admin';
            $urutPerJenjang[$jenjang] = ($urutPerJenjang[$jenjang] ?? 0) + 1;
            $pakaiSkor = (int) ($m['pakai_skor'] ?? 1) === 1 ? 1 : 0;
            $modulData = [
                'kode'       => trim((string) ($m['kode'] ?? '')) ?: null,
                'jenjang'    => $jenjang,
                'nama'       => trim((string) $m['nama']),
                'bobot'      => $pakaiSkor === 1 ? (float) ($m['bobot'] ?? 0) : 0,
                'pakai_skor' => $pakaiSkor,
                'urutan'     => $urutPerJenjang[$jenjang],
                'is_active'  => (int) ($m['is_active'] ?? 0) === 1 ? 1 : 0,
            ];

            $modulId = (int) ($m['id'] ?? 0);
            if ($modulId > 0) {
                $this->modulModel->update($modulId, $modulData);
            } else {
                $this->modulModel->insert($modulData);
                $modulId = $this->modulModel->getInsertID();
            }
            $seenModul[] = $modulId;

            // ── Item checklist modul ini ──
            $items = $m['item'] ?? [];
            $ui    = 1;
            foreach ($items as $it) {
                $teks = trim((string) ($it['teks'] ?? ''));
                if ($teks === '') {
                    continue; // baris kosong diabaikan
                }
                $itemData = [
                    'modul_id'  => $modulId,
                    'teks'      => $teks,
                    'urutan'    => $ui++,
                    'is_active' => 1,
                ];
                $itemId = (int) ($it['id'] ?? 0);
                if ($itemId > 0) {
                    $this->itemModel->update($itemId, $itemData);
                } else {
                    $this->itemModel->insert($itemData);
                    $itemId = $this->itemModel->getInsertID();
                }
                $seenItem[] = $itemId;
            }
        }

        // ── Soft-delete modul & item yang tidak lagi dikirim (jaga histori penilaian) ──
        foreach ($before as $bm) {
            if (! in_array((int) $bm['id'], $seenModul, true)) {
                $this->modulModel->update($bm['id'], ['is_active' => 0]);
            }
            foreach ($bm['items'] as $bi) {
                if (! in_array((int) $bi['id'], $seenItem, true)) {
                    $this->itemModel->update($bi['id'], ['is_active' => 0]);
                }
            }
        }

        audit_log('review_modul', 0, 'update', null, ['bobot_per_jenjang' => $bobotPerJenjang, 'aktif_per_jenjang' => $aktifPerJenjang]);

        return redirect()->to('/admin/review-modul')->with('success', 'Konfigurasi modul review berhasil disimpan.');
    }
}
