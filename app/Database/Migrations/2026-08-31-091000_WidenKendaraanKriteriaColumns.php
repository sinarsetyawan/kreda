<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * kondisi_body (30) & umur_kendaraan_kriteria (30) terlalu sempit bahkan untuk label opsi
 * bawaan (mis. "Cukup terawat, terdapat beberapa lecet/penyok ringan" = 54 karakter), sehingga
 * SIMPAN selalu gagal (Postgres "value too long") saat kriteria ini dipilih. jarak_tempuh_kriteria
 * (60) & service_kendaraan (80) juga masih lebih sempit dari validasi label baru. Disamakan ke
 * VARCHAR(150) — konsisten dgn status_bpkb & sesuai validasi label di KriteriaSkorKendaraanModel
 * (max_length[150]) sekarang ke-4 kriteria ini diparameterisasi via superadmin.
 */
class WidenKendaraanKriteriaColumns extends Migration
{
    private const COLUMNS = ['kondisi_body', 'umur_kendaraan_kriteria', 'jarak_tempuh_kriteria', 'service_kendaraan'];

    public function up()
    {
        foreach (self::COLUMNS as $column) {
            $this->db->query('ALTER TABLE detail_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(150)');
        }
    }

    public function down()
    {
        $original = ['kondisi_body' => 30, 'umur_kendaraan_kriteria' => 30, 'jarak_tempuh_kriteria' => 60, 'service_kendaraan' => 80];
        foreach ($original as $column => $length) {
            $this->db->query('ALTER TABLE detail_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(' . $length . ')');
        }
    }
}
