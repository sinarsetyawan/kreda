<?php

namespace App\Models;

use CodeIgniter\Model;

class PembandingKendaraanModel extends Model
{
    protected $table         = 'pembanding_agunan_kendaraan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'detail_agunan_kendaraan_id', 'urutan',
        'merk', 'model', 'tahun', 'umur_kendaraan', 'jarak_tempuh', 'kondisi_body',
        'service_kendaraan', 'sumber_informasi',
        'harga_penawaran', 'diskon_persen', 'harga_taksasi', 'foto_path',
    ];

    public function getByDetail(int $detailId): array
    {
        return $this->where('detail_agunan_kendaraan_id', $detailId)->orderBy('urutan', 'ASC')->findAll();
    }

    public function findByDetailAndUrutan(int $detailId, int $urutan): ?array
    {
        return $this->where('detail_agunan_kendaraan_id', $detailId)->where('urutan', $urutan)->first();
    }

    /** Harga Taksasi (Excel: harga_penawaran × (100% − diskon%)). */
    public function hitungTaksasi(int $hargaPenawaran, float $diskonPersen): int
    {
        return (int) round($hargaPenawaran * (1 - $diskonPersen / 100));
    }

    /** Rata-rata Penawaran & Taksasi dari seluruh baris pembanding (Excel I53/I54). */
    public function hitungRataRata(array $rows): array
    {
        $n = count($rows);
        if ($n === 0) {
            return ['rata_penawaran' => 0, 'rata_taksasi' => 0];
        }

        $sumPenawaran = array_sum(array_column($rows, 'harga_penawaran'));
        $sumTaksasi   = array_sum(array_column($rows, 'harga_taksasi'));

        return [
            'rata_penawaran' => (int) round($sumPenawaran / $n),
            'rata_taksasi'   => (int) round($sumTaksasi / $n),
        ];
    }
}
