<?php

namespace App\Models;

use CodeIgniter\Model;

class AnalisaKeuanganUsahaModel extends Model
{
    protected $table         = 'analisa_keuangan_usaha';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id', 'analisa_keuangan_id', 'nama_usaha',
        'pendapatan_usaha', 'pendapatan_lainnya',
        'hpp_pembelian', 'biaya_ops_produk',
        'sewa_kontrak', 'gaji_pegawai', 'telepon_listrik', 'transportasi', 'pengeluaran_lainnya',
        'biaya_promosi', 'komisi_penjualan',
        'total_pendapatan', 'hpp', 'laba_kotor',
        'total_biaya_ops', 'total_beban_pemasaran', 'laba_bersih',
    ];

    public function getByKeuangan(int $analisaKeuanganId): array
    {
        return $this->where('analisa_keuangan_id', $analisaKeuanganId)->orderBy('id', 'ASC')->findAll();
    }
}
