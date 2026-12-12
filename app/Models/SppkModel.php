<?php

namespace App\Models;

use CodeIgniter\Model;

class SppkModel extends Model
{
    protected $table         = 'sppk';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pengajuan_id', 'tarif_kredit', 'jangka_waktu', 'tujuan_kredit',
        'cara_penarikan', 'cara_pelunasan', 'biaya_biaya', 'agunan', 'pengikatan',
        'syarat_penandatanganan', 'syarat_lainnya', 'created_by',
    ];

    public function findByPengajuan(int $pengajuanId): ?array
    {
        return $this->where('pengajuan_id', $pengajuanId)->first();
    }

    /** Simpan (insert kalau belum ada, update kalau sudah ada) satu baris SPPK milik satu pengajuan. */
    public function upsertForPengajuan(int $pengajuanId, array $data): int
    {
        $existing = $this->findByPengajuan($pengajuanId);
        if ($existing === null) {
            $this->insert(array_merge($data, ['pengajuan_id' => $pengajuanId]));
            return (int) $this->getInsertID();
        }
        $this->update($existing['id'], $data);
        return (int) $existing['id'];
    }
}
