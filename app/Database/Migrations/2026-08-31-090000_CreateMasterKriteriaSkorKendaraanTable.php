<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMasterKriteriaSkorKendaraanTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kelompok'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'label'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'skor'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'urutan'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kelompok', 'is_active']);
        $this->forge->createTable('master_kriteria_skor_kendaraan');
    }

    public function down()
    {
        $this->forge->dropTable('master_kriteria_skor_kendaraan');
    }
}
