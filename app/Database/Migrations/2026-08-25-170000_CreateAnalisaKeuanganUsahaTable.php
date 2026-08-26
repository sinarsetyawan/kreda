<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAnalisaKeuanganUsahaTable extends Migration
{
    private const OLD_RAW_COLUMNS = [
        'pendapatan_usaha', 'pendapatan_lainnya',
        'hpp_pembelian', 'biaya_ops_produk',
        'sewa_kontrak', 'gaji_pegawai', 'telepon_listrik', 'transportasi', 'pengeluaran_lainnya',
        'biaya_promosi', 'komisi_penjualan',
    ];

    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'analisa_keuangan_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_usaha'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            // Input Laba Rugi (per usaha)
            'pendapatan_usaha'      => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'pendapatan_lainnya'    => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'hpp_pembelian'         => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'biaya_ops_produk'      => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'sewa_kontrak'          => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'gaji_pegawai'          => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'telepon_listrik'       => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'transportasi'          => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'pengeluaran_lainnya'   => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'biaya_promosi'         => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'komisi_penjualan'      => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            // Subtotal kalkulasi per usaha (di-SUM ke header analisa_keuangan)
            'total_pendapatan'      => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'hpp'                   => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'laba_kotor'            => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'total_biaya_ops'       => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'total_beban_pemasaran' => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'laba_bersih'           => ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('analisa_keuangan_id');
        $this->forge->createTable('analisa_keuangan_usaha');

        // Migrasi data lama: 1 baris analisa_keuangan (format lama, 1 usaha per pengajuan)
        // -> 1 baris analisa_keuangan_usaha (label "Usaha #1" belum diisi / NULL).
        $this->db->query('
            INSERT INTO analisa_keuangan_usaha (
                analisa_keuangan_id,
                pendapatan_usaha, pendapatan_lainnya, hpp_pembelian, biaya_ops_produk,
                sewa_kontrak, gaji_pegawai, telepon_listrik, transportasi, pengeluaran_lainnya,
                biaya_promosi, komisi_penjualan,
                total_pendapatan, hpp, laba_kotor, total_biaya_ops, total_beban_pemasaran, laba_bersih,
                created_at, updated_at
            )
            SELECT
                id,
                pendapatan_usaha, pendapatan_lainnya, hpp_pembelian, biaya_ops_produk,
                sewa_kontrak, gaji_pegawai, telepon_listrik, transportasi, pengeluaran_lainnya,
                biaya_promosi, komisi_penjualan,
                total_pendapatan, hpp, laba_kotor, total_biaya_ops, total_beban_pemasaran, laba_bersih,
                NOW(), NOW()
            FROM analisa_keuangan
        ');

        // Field mentah per-usaha sudah pindah ke analisa_keuangan_usaha; header hanya
        // menyisakan field agregat (SUM semua usaha) + input & hasil rasio keuangan.
        foreach (self::OLD_RAW_COLUMNS as $col) {
            $this->forge->dropColumn('analisa_keuangan', $col);
        }
    }

    public function down()
    {
        $fields = [];
        foreach (self::OLD_RAW_COLUMNS as $col) {
            $fields[$col] = ['type' => 'BIGINT', 'constraint' => 20, 'default' => 0];
        }
        $this->forge->addColumn('analisa_keuangan', $fields);

        // Best-effort: kembalikan nilai dari baris usaha pertama tiap header
        // (data sudah tergabung jika sempat ada >1 usaha, tidak bisa dipecah lagi).
        $this->db->query('
            UPDATE analisa_keuangan ak
            INNER JOIN (
                SELECT u.*
                FROM analisa_keuangan_usaha u
                INNER JOIN (
                    SELECT analisa_keuangan_id, MIN(id) AS min_id
                    FROM analisa_keuangan_usaha
                    GROUP BY analisa_keuangan_id
                ) first_row ON first_row.min_id = u.id
            ) u ON u.analisa_keuangan_id = ak.id
            SET
                ak.pendapatan_usaha    = u.pendapatan_usaha,
                ak.pendapatan_lainnya  = u.pendapatan_lainnya,
                ak.hpp_pembelian       = u.hpp_pembelian,
                ak.biaya_ops_produk    = u.biaya_ops_produk,
                ak.sewa_kontrak        = u.sewa_kontrak,
                ak.gaji_pegawai        = u.gaji_pegawai,
                ak.telepon_listrik     = u.telepon_listrik,
                ak.transportasi        = u.transportasi,
                ak.pengeluaran_lainnya = u.pengeluaran_lainnya,
                ak.biaya_promosi       = u.biaya_promosi,
                ak.komisi_penjualan    = u.komisi_penjualan
        ');

        $this->forge->dropTable('analisa_keuangan_usaha');
    }
}
