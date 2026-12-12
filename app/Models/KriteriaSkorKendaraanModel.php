<?php

namespace App\Models;

use CodeIgniter\Model;

class KriteriaSkorKendaraanModel extends Model
{
    protected $table         = 'master_kriteria_skor_kendaraan';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['kelompok', 'label', 'skor', 'urutan', 'is_active'];

    protected $validationRules = [
        'kelompok' => 'required|in_list[umur_kendaraan_kriteria,jarak_tempuh_kriteria,kondisi_body,service_kendaraan]',
        'label'    => 'required|max_length[150]',
        'skor'     => 'required|integer',
    ];

    /** Kelompok kriteria yang dapat diparameterisasi di superadmin, beserta label tampilan. */
    public const KELOMPOK = [
        'umur_kendaraan_kriteria' => 'Umur Kendaraan',
        'jarak_tempuh_kriteria'   => 'Jarak Tempuh',
        'kondisi_body'            => 'Kondisi Body',
        'service_kendaraan'       => 'Service Kendaraan',
    ];

    public function getAktifByKelompok(string $kelompok): array
    {
        return $this->where('kelompok', $kelompok)
            ->where('is_active', 1)
            ->orderBy('urutan', 'ASC')
            ->findAll();
    }

    public function getSkor(string $kelompok, string $label): int
    {
        $row = $this->where('kelompok', $kelompok)
            ->where('label', $label)
            ->where('is_active', 1)
            ->first();

        return (int) ($row['skor'] ?? 0);
    }

    public function getMaxSkor(string $kelompok): int
    {
        $row = $this->selectMax('skor')
            ->where('kelompok', $kelompok)
            ->where('is_active', 1)
            ->first();

        return (int) ($row['skor'] ?? 0);
    }
}
