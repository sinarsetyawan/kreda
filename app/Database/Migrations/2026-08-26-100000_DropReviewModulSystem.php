<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DropReviewModulSystem extends Migration
{
    public function up()
    {
        $this->forge->dropTable('review_penilaian_item', true);
        $this->forge->dropTable('review_penilaian', true);
        $this->forge->dropTable('review_checklist_item', true);
        $this->forge->dropTable('review_modul', true);
    }

    public function down()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode'       => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'jenjang'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'admin'],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'bobot'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'pakai_skor' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'urutan'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('review_modul');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'modul_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'teks'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'urutan'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('modul_id');
        $this->forge->createTable('review_checklist_item');

        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pengajuan_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenjang'             => ['type' => 'VARCHAR', 'constraint' => 30],
            'penilai_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'plafond'             => ['type' => 'BIGINT', 'constraint' => 20, 'null' => true],
            'tenor'               => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'rekomendasi_analisa' => ['type' => 'TEXT', 'null' => true],
            'catatan_syarat'      => ['type' => 'TEXT', 'null' => true],
            'total_skor'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'kategori'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'keputusan'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('pengajuan_id');
        $this->forge->createTable('review_penilaian');

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'penilaian_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'modul_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'checklist_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'skor'              => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 0],
            'keterangan'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('penilaian_id');
        $this->forge->createTable('review_penilaian_item');
    }
}
