<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModulModel extends Model
{
    protected $table         = 'review_modul';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['kode', 'jenjang', 'nama', 'bobot', 'pakai_skor', 'urutan', 'is_active'];

    /** Modul aktif (+ item aktif) milik satu jenjang, terurut. */
    public function getActiveWithItems(string $jenjang): array
    {
        $modul = $this->where('jenjang', $jenjang)
                      ->where('is_active', 1)
                      ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
                      ->findAll();
        if (empty($modul)) {
            return [];
        }

        $itemModel = new ReviewChecklistItemModel();
        foreach ($modul as &$m) {
            $m['items'] = $itemModel->where('modul_id', $m['id'])
                                    ->where('is_active', 1)
                                    ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
                                    ->findAll();
        }
        return $modul;
    }

    /** Semua modul (semua jenjang) dikelompokkan per jenjang, untuk konfigurasi admin. */
    public function getAllGroupedByJenjang(): array
    {
        $modul     = $this->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $itemModel = new ReviewChecklistItemModel();

        $grouped = [];
        foreach (array_keys(ho_jenjang_config()) as $j) {
            $grouped[$j] = []; // pastikan semua jenjang punya key (meski kosong)
        }
        foreach ($modul as $m) {
            $m['items'] = $itemModel->where('modul_id', $m['id'])
                                    ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
                                    ->findAll();
            $j = $m['jenjang'] ?? 'admin';
            $grouped[$j][] = $m;
        }
        return $grouped;
    }

    /** Total bobot modul aktif satu jenjang (untuk validasi = 100). */
    public function totalBobotAktif(string $jenjang, ?int $excludeId = null): float
    {
        $b = $this->selectSum('bobot')->where('jenjang', $jenjang)->where('is_active', 1);
        if ($excludeId !== null) {
            $b->where('id !=', $excludeId);
        }
        return (float) ($b->first()['bobot'] ?? 0);
    }
}
