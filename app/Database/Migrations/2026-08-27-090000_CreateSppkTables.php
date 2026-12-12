<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSppkTables extends Migration
{
    public function up()
    {
        // Template default (satu baris global, dikelola superadmin).
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'jangka_waktu'           => ['type' => 'TEXT', 'null' => true],
            'tujuan_kredit'          => ['type' => 'TEXT', 'null' => true],
            'cara_penarikan'         => ['type' => 'TEXT', 'null' => true],
            'cara_pelunasan'         => ['type' => 'TEXT', 'null' => true],
            'biaya_biaya'            => ['type' => 'TEXT', 'null' => true],
            'agunan'                 => ['type' => 'TEXT', 'null' => true],
            'pengikatan'             => ['type' => 'TEXT', 'null' => true],
            'syarat_penandatanganan' => ['type' => 'TEXT', 'null' => true],
            'syarat_lainnya'         => ['type' => 'TEXT', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('sppk_template');

        $now = date('Y-m-d H:i:s');
        $this->db->table('sppk_template')->insert([
            'jangka_waktu'           => '60 bulan',
            'tujuan_kredit'          => 'Investasi untuk Renovasi tempat usaha dan tidak diperkenankan dipergunakan untuk keperluan lain.',
            'cara_penarikan'         => '',
            'cara_pelunasan'         => '',
            'biaya_biaya'            => '',
            'agunan'                 => '',
            'pengikatan'             => '',
            'syarat_penandatanganan' => '',
            'syarat_lainnya'         => '',
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        // SPPK per pengajuan (diisi role admin, item 1 & 2 tidak disimpan — selalu dihitung live).
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pengajuan_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tarif_kredit'           => ['type' => 'TEXT', 'null' => true],
            'jangka_waktu'           => ['type' => 'TEXT', 'null' => true],
            'tujuan_kredit'          => ['type' => 'TEXT', 'null' => true],
            'cara_penarikan'         => ['type' => 'TEXT', 'null' => true],
            'cara_pelunasan'         => ['type' => 'TEXT', 'null' => true],
            'biaya_biaya'            => ['type' => 'TEXT', 'null' => true],
            'agunan'                 => ['type' => 'TEXT', 'null' => true],
            'pengikatan'             => ['type' => 'TEXT', 'null' => true],
            'syarat_penandatanganan' => ['type' => 'TEXT', 'null' => true],
            'syarat_lainnya'         => ['type' => 'TEXT', 'null' => true],
            'created_by'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('pengajuan_id');
        $this->forge->createTable('sppk');
    }

    public function down()
    {
        $this->forge->dropTable('sppk');
        $this->forge->dropTable('sppk_template');
    }
}
