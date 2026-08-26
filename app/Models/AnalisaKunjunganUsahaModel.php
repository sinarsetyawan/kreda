<?php

namespace App\Models;

use CodeIgniter\Model;

class AnalisaKunjunganUsahaModel extends Model
{
    protected $table         = 'analisa_kunjungan_usaha';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'analisa_kunjungan_id', 'analisa_keuangan_usaha_id',
        'bidang_usaha', 'lama_usaha_tahun', 'lama_usaha_bulan',
        'status_tempat_usaha', 'kondisi_usaha', 'siklus_usaha',
    ];

    public function getByKunjungan(int $analisaKunjunganId): array
    {
        return $this->where('analisa_kunjungan_id', $analisaKunjunganId)->findAll();
    }
}
