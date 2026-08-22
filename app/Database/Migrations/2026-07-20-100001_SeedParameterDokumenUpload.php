<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedParameterDokumenUpload extends Migration
{
    public function up()
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [
            [
                'param_key'   => 'dokumen_max_size_kb',
                'param_value' => '2048',
                'param_type'  => 'number',
                'keterangan'  => 'Ukuran maksimum file dokumen pendukung (KB). Tidak bisa melebihi upload_max_filesize di php.ini.',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'param_key'   => 'dokumen_kompres_target_kb',
                'param_value' => '1024',
                'param_type'  => 'number',
                'keterangan'  => 'Target ukuran hasil kompresi gambar di browser sebelum diupload (KB)',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ];

        foreach ($rows as $row) {
            $exists = $this->db->table('parameter_sistem')->where('param_key', $row['param_key'])->countAllResults() > 0;
            if (! $exists) {
                $this->db->table('parameter_sistem')->insert($row);
            }
        }
    }

    public function down()
    {
        $this->db->table('parameter_sistem')
            ->whereIn('param_key', ['dokumen_max_size_kb', 'dokumen_kompres_target_kb'])
            ->delete();
    }
}
