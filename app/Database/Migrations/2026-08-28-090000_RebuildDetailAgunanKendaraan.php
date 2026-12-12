<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RebuildDetailAgunanKendaraan extends Migration
{
    public function up()
    {
        // ── Hapus kolom metodologi lama (eligibility usia, knockout legal, adjustment %, haircut/LTV) ──
        $this->forge->dropColumn('detail_agunan_kendaraan', [
            'eligible', 'tahun_jatuh_tempo', 'usia_jatuh_tempo',
            'kondisi_mesin', 'kondisi_ban', 'kondisi_interior', 'kondisi_dokumen',
            'status_leasing', 'status_blokir', 'cek_fisik_rangka', 'cek_fisik_mesin',
            'keaslian_bpkb', 'nama_sesuai_debitur', 'status_legal',
            'sumber_harga', 'harga_referensi',
            'adj_body', 'adj_mesin', 'adj_ban', 'adj_dokumen', 'total_penyesuaian',
            'haircut', 'persen_likuidasi', 'nilai_likuidasi', 'nilai_pasar',
            'maks_plafond', 'rasio_ltv', 'status_agunan',
        ]);

        // ── Tambah kolom metodologi baru (sesuai Kertas Kerja Penilaian Agunan Kendaraan Bekas.xlsx) ──
        $this->forge->addColumn('detail_agunan_kendaraan', [
            // Header
            'nama_penilai_2'             => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'after' => 'nama_penilai'],
            'tujuan_penilaian'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'nama_penilai_2'],
            'jenis_penggunaan_kendaraan' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'tujuan_penilaian'],

            // Verifikasi Dokumen Agunan
            'nama_pemilik_saat_ini'   => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'after' => 'nama_pemilik_bpkb'],
            'no_faktur'               => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'jenis_penggunaan_kendaraan'],
            'no_bpkb'                 => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'no_faktur'],
            'no_stnk'                 => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'no_bpkb'],
            'bukti_gesek_mesin'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'no_mesin'],
            'bukti_gesek_rangka'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'no_rangka'],
            'check_samsat'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'no_stnk'],
            'hasil_pengecekan_samsat' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'check_samsat'],
            'petugas_samsat'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'hasil_pengecekan_samsat'],
            'no_telp_petugas_samsat'  => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true, 'after' => 'petugas_samsat'],

            // Scoring 7 kriteria (§III) — pilihan teks + skor hasil hitung server
            'status_bpkb'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'no_telp_petugas_samsat'],
            'skor_status_bpkb'     => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'jarak_tempuh_kriteria'=> ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'skor_jarak_tempuh'    => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'skor_kondisi_body'    => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'service_kendaraan'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'skor_service_kendaraan' => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'umur_kendaraan_kriteria'=> ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'skor_umur_kendaraan'  => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'asal_merek'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'skor_asal_merek'      => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'marketability_kriteria'=> ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'skor_marketability'   => ['type' => 'INT', 'constraint' => 2, 'default' => 0],
            'total_skor'           => ['type' => 'INT', 'constraint' => 3, 'default' => 0],
            'persentase_skor'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'kategori_skor'        => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],

            // Harga & Valuasi
            'harga_kendaraan_objek'          => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'total_nilai_indikasi_pasar_awal'=> ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'nilai_indikasi_pasar_kendaraan' => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'cash_equivalent_factor'         => ['type' => 'DECIMAL', 'constraint' => '4,2', 'default' => 0.5],
            'nilai_cev'                      => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],

            // Kesimpulan
            'kesimpulan_marketability' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status_penguasaan'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'pengikatan'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'permasalahan'             => ['type' => 'TEXT', 'null' => true],
            'lain_lain'                => ['type' => 'TEXT', 'null' => true],

            // Rekomendasi
            'rekomendasi'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'catatan_rekomendasi' => ['type' => 'TEXT', 'null' => true],
        ]);

        // ── Tabel baru: 2 kendaraan pembanding per detail ──
        $this->forge->addField([
            'id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'detail_agunan_kendaraan_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'urutan'                   => ['type' => 'INT', 'constraint' => 2, 'default' => 1], // 1 | 2
            'merk'                     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'model'                    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tahun'                    => ['type' => 'INT', 'constraint' => 4, 'null' => true],
            'umur_kendaraan'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jarak_tempuh'             => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'kondisi_body'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'service_kendaraan'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'sumber_informasi'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'harga_penawaran'          => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'diskon_persen'            => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 15],
            'harga_taksasi'            => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'foto_path'                => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('detail_agunan_kendaraan_id');
        $this->forge->createTable('pembanding_agunan_kendaraan');
    }

    public function down()
    {
        $this->forge->dropTable('pembanding_agunan_kendaraan');

        $this->forge->dropColumn('detail_agunan_kendaraan', [
            'nama_penilai_2', 'tujuan_penilaian', 'jenis_penggunaan_kendaraan',
            'nama_pemilik_saat_ini', 'no_faktur', 'no_bpkb', 'no_stnk',
            'bukti_gesek_mesin', 'bukti_gesek_rangka', 'check_samsat', 'hasil_pengecekan_samsat',
            'petugas_samsat', 'no_telp_petugas_samsat',
            'status_bpkb', 'skor_status_bpkb', 'jarak_tempuh_kriteria', 'skor_jarak_tempuh',
            'skor_kondisi_body', 'service_kendaraan', 'skor_service_kendaraan',
            'umur_kendaraan_kriteria', 'skor_umur_kendaraan', 'asal_merek', 'skor_asal_merek',
            'marketability_kriteria', 'skor_marketability', 'total_skor', 'persentase_skor', 'kategori_skor',
            'harga_kendaraan_objek', 'total_nilai_indikasi_pasar_awal', 'nilai_indikasi_pasar_kendaraan',
            'cash_equivalent_factor', 'nilai_cev',
            'kesimpulan_marketability', 'status_penguasaan', 'pengikatan', 'permasalahan', 'lain_lain',
            'rekomendasi', 'catatan_rekomendasi',
        ]);

        $this->forge->addColumn('detail_agunan_kendaraan', [
            'tahun_jatuh_tempo'   => ['type' => 'INT', 'constraint' => 4, 'null' => true],
            'usia_jatuh_tempo'    => ['type' => 'INT', 'constraint' => 4, 'default' => 0],
            'eligible'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'kondisi_mesin'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'kondisi_ban'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'kondisi_interior'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'kondisi_dokumen'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status_leasing'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status_blokir'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'cek_fisik_rangka'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'cek_fisik_mesin'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'keaslian_bpkb'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'nama_sesuai_debitur' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'status_legal'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'sumber_harga'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'harga_referensi'     => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'adj_body'            => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'adj_mesin'           => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'adj_ban'             => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'adj_dokumen'         => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'total_penyesuaian'   => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'nilai_pasar'         => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'haircut'             => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'persen_likuidasi'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'nilai_likuidasi'     => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'maks_plafond'        => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'rasio_ltv'           => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'status_agunan'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
    }
}
