<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailAgunanKendaraanModel extends Model
{
    protected $table         = 'detail_agunan_kendaraan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'agunan_id',
        // Identitas & header
        'jenis', 'merk', 'tipe', 'varian', 'tahun_pembuatan', 'warna',
        'no_polisi', 'no_rangka', 'no_mesin', 'transmisi', 'bahan_bakar', 'kilometer',
        'nama_penilai', 'nama_penilai_2', 'tanggal_survey', 'tujuan_penilaian', 'jenis_penggunaan_kendaraan',
        // Verifikasi Dokumen Agunan
        'nama_pemilik_bpkb', 'nama_pemilik_saat_ini', 'nik_pemilik', 'hubungan_debitur', 'alamat_pemilik',
        'no_faktur', 'no_bpkb', 'no_stnk',
        'bukti_gesek_mesin', 'bukti_gesek_rangka', 'check_samsat', 'hasil_pengecekan_samsat',
        'petugas_samsat', 'no_telp_petugas_samsat',
        // Scoring 7 kriteria
        'status_bpkb', 'skor_status_bpkb',
        'jarak_tempuh_kriteria', 'skor_jarak_tempuh',
        'kondisi_body', 'skor_kondisi_body',
        'service_kendaraan', 'skor_service_kendaraan',
        'umur_kendaraan_kriteria', 'skor_umur_kendaraan',
        'asal_merek', 'skor_asal_merek',
        'marketability_kriteria', 'skor_marketability',
        'total_skor', 'persentase_skor', 'kategori_skor',
        'catatan_survey',
        // Harga & Valuasi
        'harga_kendaraan_objek', 'total_nilai_indikasi_pasar_awal', 'nilai_indikasi_pasar_kendaraan',
        'cash_equivalent_factor', 'nilai_cev',
        // Objek Penilaian (kolom ke-3 di tabel Data Pembanding, sheet "Inputan")
        'objek_umur_kendaraan', 'objek_jarak_tempuh', 'objek_kondisi_body',
        'objek_service_kendaraan', 'objek_sumber_informasi', 'foto_objek_path',
        // Kesimpulan & Rekomendasi
        'kesimpulan_marketability', 'status_penguasaan', 'pengikatan', 'permasalahan', 'lain_lain',
        'rekomendasi', 'catatan_rekomendasi',
        // Fidusia & asuransi
        'no_sertifikat_fidusia', 'tgl_fidusia', 'polis_asuransi', 'jenis_asuransi', 'tgl_akhir_polis',
    ];

    /**
     * Peta skor 7 kriteria (Kertas Kerja Penilaian Agunan Kendaraan Bekas.xlsx, sheet "Parameter").
     * Dipakai server-side agar skor tidak bisa dimanipulasi dari form.
     */
    public const SCORE_MAP = [
        'status_bpkb' => [
            'Asli dan sesuai dengan kendaraan/debitur' => ['skor' => 2, 'kategori' => 'Baik'],
            'Asli tetapi terdapat catatan/perbedaan administratif yang masih dapat diterima' => ['skor' => 1, 'kategori' => 'Cukup'],
            'Tidak asli / tidak sesuai / bermasalah' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'jarak_tempuh_kriteria' => [
            '≤ 50.000 km' => ['skor' => 2, 'kategori' => 'Baik'],
            '> 50.000 – 100.000 km' => ['skor' => 1, 'kategori' => 'Cukup'],
            '> 100.000 km' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'kondisi_body' => [
            'Mulus, terawat, tidak ada kerusakan berarti' => ['skor' => 2, 'kategori' => 'Baik'],
            'Cukup terawat, terdapat beberapa lecet/penyok ringan' => ['skor' => 1, 'kategori' => 'Cukup'],
            'Banyak kerusakan / kondisi kurang terawat' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'service_kendaraan' => [
            'Teratur sesuai standar dan terdokumentasi' => ['skor' => 2, 'kategori' => 'Baik'],
            'Pernah melakukan service tetapi tidak teratur' => ['skor' => 1, 'kategori' => 'Cukup'],
            'Tidak pernah/tidak diketahui riwayat service' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'umur_kendaraan_kriteria' => [
            '≤ 2 tahun' => ['skor' => 3, 'kategori' => 'Sangat Baik'],
            '> 2 – 5 tahun' => ['skor' => 2, 'kategori' => 'Baik'],
            '> 5 – 8 tahun' => ['skor' => 1, 'kategori' => 'Cukup'],
            '> 8 tahun' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'asal_merek' => [
            'Merek Jepang dengan jaringan purna jual luas' => ['skor' => 2, 'kategori' => 'Baik'],
            'Merek non-Jepang dengan jaringan purna jual cukup luas' => ['skor' => 1, 'kategori' => 'Cukup'],
            'Merek dengan jaringan purna jual terbatas' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
        'marketability_kriteria' => [
            'Sangat diminati pasar, mudah dijual kembali' => ['skor' => 3, 'kategori' => 'Sangat Baik'],
            'Cukup diminati dan relatif mudah dijual kembali' => ['skor' => 2, 'kategori' => 'Baik'],
            'Permintaan pasar terbatas' => ['skor' => 1, 'kategori' => 'Cukup'],
            'Sulit dijual kembali / pasar sangat terbatas' => ['skor' => 0, 'kategori' => 'Kurang'],
        ],
    ];

    /**
     * 4 dari 7 kriteria (lihat KriteriaSkorKendaraanModel::KELOMPOK) diparameterisasi via
     * superadmin — skornya diambil dari tabel master, bukan dari SCORE_MAP di atas.
     */
    private const KELOMPOK_DINAMIS = ['umur_kendaraan_kriteria', 'jarak_tempuh_kriteria', 'kondisi_body', 'service_kendaraan'];

    /**
     * Nama field SCORE_MAP tidak selalu sama dgn nama kolom skor_* di DB (mis. field
     * "jarak_tempuh_kriteria" -> kolom "skor_jarak_tempuh", bukan "skor_jarak_tempuh_kriteria").
     */
    private const SKOR_COLUMN = [
        'status_bpkb'             => 'skor_status_bpkb',
        'jarak_tempuh_kriteria'   => 'skor_jarak_tempuh',
        'kondisi_body'            => 'skor_kondisi_body',
        'service_kendaraan'       => 'skor_service_kendaraan',
        'umur_kendaraan_kriteria' => 'skor_umur_kendaraan',
        'asal_merek'              => 'skor_asal_merek',
        'marketability_kriteria'  => 'skor_marketability',
    ];

    /**
     * Band kategori sbg pecahan dari total skor maksimum (bukan angka mutlak lagi), supaya
     * otomatis menyesuaikan saat bobot skor kriteria dinamis diubah di superadmin.
     * Pecahan asli: 15/16, 12/16, 8/16, 0 (saat total maksimum masih 16 seperti sebelumnya).
     */
    public const KATEGORI_BAND = [
        ['min_fraction' => 15 / 16, 'persen' => 100.0, 'label' => 'Sangat Baik'],
        ['min_fraction' => 12 / 16, 'persen' => 90.0, 'label' => 'Baik'],
        ['min_fraction' => 8 / 16, 'persen' => 80.0, 'label' => 'Cukup'],
        ['min_fraction' => 0, 'persen' => 60.0, 'label' => 'Kurang'],
    ];

    protected KriteriaSkorKendaraanModel $kriteriaSkorModel;

    public function __construct()
    {
        parent::__construct();
        $this->kriteriaSkorModel = new KriteriaSkorKendaraanModel();
    }

    public function findByAgunan(int $agunanId): ?array
    {
        return $this->where('agunan_id', $agunanId)->first();
    }

    /** Total skor maksimum saat ini: 3 kriteria tetap (SCORE_MAP) + 4 kriteria dinamis (master). */
    public function maxTotalSkor(): int
    {
        $tetap = 0;
        foreach (self::SCORE_MAP as $field => $opsi) {
            if (in_array($field, self::KELOMPOK_DINAMIS, true)) continue;
            $maxOpsi = 0;
            foreach ($opsi as $o) $maxOpsi = max($maxOpsi, $o['skor']);
            $tetap += $maxOpsi;
        }

        $dinamis = 0;
        foreach (self::KELOMPOK_DINAMIS as $kelompok) {
            $dinamis += $this->kriteriaSkorModel->getMaxSkor($kelompok);
        }

        return $tetap + $dinamis;
    }

    /**
     * Hitung skor 7 kriteria dari pilihan yang diposting form (§III).
     * Mengembalikan skor per kriteria + total_skor + persentase_skor + kategori_skor.
     */
    public function hitungSkor(array $input): array
    {
        $hasil = [];
        $total = 0;

        foreach (self::SCORE_MAP as $field => $opsi) {
            $pilihan = (string) ($input[$field] ?? '');

            if (in_array($field, self::KELOMPOK_DINAMIS, true)) {
                $skor = $this->kriteriaSkorModel->getSkor($field, $pilihan);
            } else {
                $skor = $opsi[$pilihan]['skor'] ?? 0;
            }

            $hasil[self::SKOR_COLUMN[$field]] = $skor;
            $total += $skor;
        }

        $maxTotal = $this->maxTotalSkor();
        $fraction = $maxTotal > 0 ? $total / $maxTotal : 0;

        $band = self::KATEGORI_BAND[count(self::KATEGORI_BAND) - 1];
        foreach (self::KATEGORI_BAND as $b) {
            if ($fraction >= $b['min_fraction']) {
                $band = $b;
                break;
            }
        }

        $hasil['total_skor']      = $total;
        $hasil['persentase_skor'] = $band['persen'];
        $hasil['kategori_skor']   = $band['label'];

        return $hasil;
    }

    /**
     * Valuasi akhir (§III–IV). Catatan: harga_kendaraan_objek TIDAK ikut dihitung ke
     * total_nilai_indikasi_pasar_awal — di Excel aslinya (sel I58) nilai itu murni
     * = rata-rata Harga Taksasi 2 pembanding (I54), harga objek (Y50) cuma referensi/tampilan.
     *
     * nilai_indikasi_pasar_kendaraan = total_nilai_indikasi_pasar_awal × persentase_skor
     * nilai_cev                      = nilai_indikasi_pasar_kendaraan × cash_equivalent_factor
     */
    public function hitungValuasi(int $totalIndikasiPasarAwal, float $persentaseSkor, float $cef): array
    {
        $nilaiIndikasiPasar = (int) round($totalIndikasiPasarAwal * $persentaseSkor / 100);
        $nilaiCev           = (int) round($nilaiIndikasiPasar * $cef);

        return [
            'nilai_indikasi_pasar_kendaraan' => $nilaiIndikasiPasar,
            'nilai_cev'                      => $nilaiCev,
        ];
    }
}
