<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kolom kriteria di tabel pembanding (umur_kendaraan, jarak_tempuh, kondisi_body,
 * service_kendaraan) & kolom objek_* di detail_agunan_kendaraan sekarang diisi dari dropdown
 * master_kriteria_skor_kendaraan (label maks 150 karakter — lihat KriteriaSkorKendaraanModel),
 * jadi dilebarkan ke VARCHAR(150) supaya konsisten & tidak kena "value too long" seperti kolom
 * scoring yang sudah dilebarkan sebelumnya (2026-08-31-091000_WidenKendaraanKriteriaColumns).
 */
class WidenPembandingKendaraanKriteriaColumns extends Migration
{
    private const PEMBANDING_COLUMNS = ['umur_kendaraan', 'jarak_tempuh', 'kondisi_body', 'service_kendaraan'];
    private const OBJEK_COLUMNS      = ['objek_umur_kendaraan', 'objek_jarak_tempuh', 'objek_kondisi_body', 'objek_service_kendaraan'];

    public function up()
    {
        foreach (self::PEMBANDING_COLUMNS as $column) {
            $this->db->query('ALTER TABLE pembanding_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(150)');
        }
        foreach (self::OBJEK_COLUMNS as $column) {
            $this->db->query('ALTER TABLE detail_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(150)');
        }
    }

    public function down()
    {
        $pembandingOriginal = ['umur_kendaraan' => 30, 'jarak_tempuh' => 60, 'kondisi_body' => 100, 'service_kendaraan' => 100];
        foreach ($pembandingOriginal as $column => $length) {
            $this->db->query('ALTER TABLE pembanding_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(' . $length . ')');
        }

        $objekOriginal = ['objek_umur_kendaraan' => 30, 'objek_jarak_tempuh' => 60, 'objek_kondisi_body' => 100, 'objek_service_kendaraan' => 100];
        foreach ($objekOriginal as $column => $length) {
            $this->db->query('ALTER TABLE detail_agunan_kendaraan ALTER COLUMN ' . $column . ' TYPE VARCHAR(' . $length . ')');
        }
    }
}
