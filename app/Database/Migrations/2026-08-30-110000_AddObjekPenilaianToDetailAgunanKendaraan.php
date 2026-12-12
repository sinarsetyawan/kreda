<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddObjekPenilaianToDetailAgunanKendaraan extends Migration
{
    public function up()
    {
        $this->forge->addColumn('detail_agunan_kendaraan', [
            'objek_umur_kendaraan'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'harga_kendaraan_objek'],
            'objek_jarak_tempuh'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'objek_umur_kendaraan'],
            'objek_kondisi_body'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'objek_jarak_tempuh'],
            'objek_service_kendaraan' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'objek_kondisi_body'],
            'objek_sumber_informasi'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'objek_service_kendaraan'],
            'foto_objek_path'         => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true, 'after' => 'objek_sumber_informasi'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('detail_agunan_kendaraan', [
            'objek_umur_kendaraan',
            'objek_jarak_tempuh',
            'objek_kondisi_body',
            'objek_service_kendaraan',
            'objek_sumber_informasi',
            'foto_objek_path',
        ]);
    }
}
