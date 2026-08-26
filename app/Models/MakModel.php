<?php

namespace App\Models;

use CodeIgniter\Model;

class MakModel extends Model
{
    protected $table         = 'mak';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pengajuan_id', 'analis_id',
        'rekomendasi_analis', 'catatan_syarat',
        'plafond_direkomendasikan', 'tenor_rekomendasi', 'status', 'submitted_at',
    ];

    public function findByPengajuan(int $pengajuanId): ?array
    {
        return $this->where('pengajuan_id', $pengajuanId)->first();
    }

    public function buildSummary(int $pengajuanId): array
    {
        $pengajuan      = (new PengajuanModel())->findFullDetail($pengajuanId);
        $keuangan       = (new AnalisaKeuanganModel())->findByPengajuan($pengajuanId);
        $keuanganUsaha  = $keuangan ? (new AnalisaKeuanganUsahaModel())->getByKeuangan($keuangan['id']) : [];
        $kunjungan      = (new AnalisaKunjunganModel())->findByPengajuan($pengajuanId);
        $kunjunganUsaha = $kunjungan ? (new AnalisaKunjunganUsahaModel())->getByKunjungan($kunjungan['id']) : [];
        $fasilitas      = $kunjungan ? (new FasilitasKreditBerjalanModel())->getByKunjungan($kunjungan['id']) : [];
        $agunanList     = (new AgunanModel())->findByPengajuan($pengajuanId);
        $mak            = $this->findByPengajuan($pengajuanId);

        return [
            'pengajuan'       => $pengajuan,
            'keuangan'        => $keuangan,
            'keuangan_usaha'  => $keuanganUsaha,
            'kunjungan'       => $kunjungan,
            'kunjungan_usaha' => $kunjunganUsaha,
            'fasilitas'       => $fasilitas,
            'agunan'          => $agunanList,
            'mak'             => $mak,
            // checklist kelengkapan
            'lembar1_ok' => $keuangan !== null,
            'lembar2_ok' => $kunjungan !== null && count($kunjunganUsaha) > 0,
            'agunan_ok'  => count($agunanList) > 0,
        ];
    }
}
