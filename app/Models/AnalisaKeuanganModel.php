<?php

namespace App\Models;

use CodeIgniter\Model;

class AnalisaKeuanganModel extends Model
{
    protected $table         = 'analisa_keuangan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pengajuan_id', 'analis_id',
        'biaya_rumah_tangga', 'angsuran_berjalan', 'angsuran_baru',
        'total_pendapatan', 'hpp', 'laba_kotor',
        'total_biaya_ops', 'total_beban_pemasaran', 'laba_bersih',
        'disposable_income', 'rpc', 'ratio_rpc', 'idir',
    ];

    private const SUBTOTAL_FIELDS = [
        'total_pendapatan', 'hpp', 'laba_kotor',
        'total_biaya_ops', 'total_beban_pemasaran', 'laba_bersih',
    ];

    public function findByPengajuan(int $pengajuanId): ?array
    {
        return $this->where('pengajuan_id', $pengajuanId)->first();
    }

    /**
     * Kalkulasi 1 blok usaha (Laporan Laba Rugi + Biaya Operasional & Pemasaran).
     * Dipanggil sekali per blok usaha yang diinput di form (bisa lebih dari 1 blok).
     */
    public function kalkulasiUsaha(array $item): array
    {
        $d = function (string $key) use ($item): int {
            return (int) ($item[$key] ?? 0);
        };

        $total_pendapatan      = $d('pendapatan_usaha') + $d('pendapatan_lainnya');
        $hpp                   = $d('hpp_pembelian') + $d('biaya_ops_produk');
        $laba_kotor            = $total_pendapatan - $hpp;
        $total_biaya_ops       = $d('sewa_kontrak') + $d('gaji_pegawai') + $d('telepon_listrik') + $d('transportasi') + $d('pengeluaran_lainnya');
        $total_beban_pemasaran = $d('biaya_promosi') + $d('komisi_penjualan');
        $laba_bersih           = $laba_kotor - $total_biaya_ops - $total_beban_pemasaran;

        return array_merge($item, [
            'total_pendapatan'      => $total_pendapatan,
            'hpp'                   => $hpp,
            'laba_kotor'            => $laba_kotor,
            'total_biaya_ops'       => $total_biaya_ops,
            'total_beban_pemasaran' => $total_beban_pemasaran,
            'laba_bersih'           => $laba_bersih,
        ]);
    }

    /**
     * Kalkulasi ringkasan/rasio final (1x per pengajuan), memakai SUM laba_bersih
     * dari seluruh blok usaha ($usahaCalcList, hasil kalkulasiUsaha()) digabung
     * dengan input rasio (biaya_rumah_tangga, angsuran_berjalan, angsuran_baru).
     */
    public function kalkulasiRingkasan(array $usahaCalcList, array $rasioInput): array
    {
        $agregat = array_fill_keys(self::SUBTOTAL_FIELDS, 0);
        foreach ($usahaCalcList as $item) {
            foreach (self::SUBTOTAL_FIELDS as $field) {
                $agregat[$field] += (int) ($item[$field] ?? 0);
            }
        }

        $d = function (string $key) use ($rasioInput): int {
            return (int) ($rasioInput[$key] ?? 0);
        };

        $laba_bersih        = $agregat['laba_bersih'];
        $biaya_rumah_tangga = $d('biaya_rumah_tangga');
        $angsuran_berjalan  = $d('angsuran_berjalan');
        $angsuran_baru      = $d('angsuran_baru');

        $disposable_income = $laba_bersih - $biaya_rumah_tangga;
        $rpc               = (int) round($laba_bersih * 0.75);

        $total_angsuran = $angsuran_berjalan + $angsuran_baru;
        $idir = $disposable_income > 0
            ? round(($total_angsuran / $disposable_income) * 100, 2)
            : 0;
        $ratio_rpc = $total_angsuran > 0
            ? round($rpc / $total_angsuran, 2)
            : 0;

        return array_merge($agregat, [
            'biaya_rumah_tangga' => $biaya_rumah_tangga,
            'angsuran_berjalan'  => $angsuran_berjalan,
            'angsuran_baru'      => $angsuran_baru,
            'disposable_income'  => $disposable_income,
            'rpc'                => $rpc,
            'ratio_rpc'          => $ratio_rpc,
            'idir'               => $idir,
        ]);
    }
}
