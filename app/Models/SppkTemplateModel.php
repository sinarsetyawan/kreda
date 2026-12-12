<?php

namespace App\Models;

use CodeIgniter\Model;

class SppkTemplateModel extends Model
{
    protected $table         = 'sppk_template';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'jangka_waktu', 'tujuan_kredit', 'cara_penarikan', 'cara_pelunasan',
        'biaya_biaya', 'agunan', 'pengikatan', 'syarat_penandatanganan', 'syarat_lainnya',
    ];

    /** Template global bersifat satu baris — ambil baris pertama (dibuat via migration). */
    public function getDefault(): array
    {
        return $this->orderBy('id', 'ASC')->first() ?? [];
    }
}
