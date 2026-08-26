<?php

namespace App\Models;

use CodeIgniter\Model;

class AnalisaKunjunganModel extends Model
{
    protected $table         = 'analisa_kunjungan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pengajuan_id', 'analis_id',
        'nama_yang_ditemui', 'hubungan_pemohon',
        'produk_kredit_id', 'plafond_rekomendasi',
        'bunga_tahun', 'tenor_rekomendasi', 'angsuran_per_bulan',
        'total_angsuran_berjalan',
    ];

    public function findByPengajuan(int $pengajuanId): ?array
    {
        return $this->where('pengajuan_id', $pengajuanId)->first();
    }

    public function hitungAngsuran(int $plafond, float $bungaTahun, int $tenorBulan): int
    {
        if ($plafond <= 0 || $bungaTahun <= 0 || $tenorBulan <= 0) {
            return 0;
        }
        $i = ($bungaTahun / 100) / 12;
        $angsuran = $plafond * ($i * pow(1 + $i, $tenorBulan)) / (pow(1 + $i, $tenorBulan) - 1);
        return (int) round($angsuran);
    }
}
