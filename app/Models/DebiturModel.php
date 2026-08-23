<?php

namespace App\Models;

use CodeIgniter\Model;

class DebiturModel extends Model
{
    protected $table            = 'debitur';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'nik', 'no_kk', 'nama_lengkap', 'klasifikasi_debitur', 'alamat', 'no_telp', 'no_hp',
        'jenis_kelamin', 'status_perkawinan', 'tempat_lahir', 'tanggal_lahir',
        'pendidikan', 'nama_ibu', 'status_tempat_tinggal',
        'jenis_usaha_id', 'jenis_usaha_text', 'alamat_usaha', 'created_by',
        // Alamat KTP
        'ktp_jalan', 'ktp_provinsi', 'ktp_kota', 'ktp_kecamatan', 'ktp_kelurahan', 'ktp_kodepos',
        // Alamat domisili
        'dom_jalan', 'dom_provinsi', 'dom_kota', 'dom_kecamatan', 'dom_kelurahan', 'dom_kodepos',
    ];

    protected $validationRules = [
        'nik'           => 'required|exact_length[16]|is_unique[debitur.nik,id,{id}]',
        'nama_lengkap'  => 'required|max_length[200]',
        'no_hp'         => 'required|max_length[25]',
        'jenis_kelamin' => 'required|in_list[L,P]',
        'tempat_lahir'  => 'required|max_length[100]',
        'tanggal_lahir' => 'required|valid_date',
    ];

    protected $validationMessages = [
        'nik' => [
            'required'     => 'NIK wajib diisi.',
            'exact_length' => 'NIK harus 16 digit.',
            'is_unique'    => 'NIK sudah terdaftar di sistem.',
        ],
    ];

    public function findWithPasangan(int $id): ?array
    {
        $debitur = $this->find($id);
        if ($debitur === null) {
            return null;
        }

        $pasangan = (new PasanganDebiturModel())->where('debitur_id', $id)->findAll();
        $debitur['pasangan'] = $pasangan;
        return $debitur;
    }

    public function searchPaginate(?string $keyword = null, string $filterBy = 'nama_lengkap', ?string $dari = null, ?string $sampai = null, int $perPage = 15)
    {
        $allowedFilterBy = ['nama_lengkap', 'nik', 'no_hp'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'nama_lengkap';
        }

        // Plafond pengajuan terakhir per debitur (pengajuan dengan id terbesar, abaikan soft-deleted)
        $plafondSub = '(SELECT p.plafond_diajukan FROM pengajuan p '
                    . 'WHERE p.debitur_id = debitur.id AND p.deleted_at IS NULL '
                    . 'ORDER BY p.id DESC LIMIT 1) AS plafond_terakhir';

        $builder = $this->select('debitur.*, master_jenis_usaha.nama as jenis_usaha_nama, ' . $plafondSub)
                        ->join('master_jenis_usaha', 'master_jenis_usaha.id = debitur.jenis_usaha_id', 'left');

        if (! empty($keyword)) {
            // insensitiveSearch=true khusus nama_lengkap -> CI4 bungkus LOWER() di kedua sisi otomatis.
            // Pakai named argument supaya tidak salah urut dengan $escape (parameter ke-4 like()).
            $insensitive = $filterBy === 'nama_lengkap';
            $builder->like('debitur.' . $filterBy, $keyword, 'both', insensitiveSearch: $insensitive);
        }
        if (! empty($dari)) {
            $builder->where('debitur.created_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('debitur.created_at <=', $sampai . ' 23:59:59');
        }

        return $builder->orderBy('debitur.id', 'DESC')->paginate($perPage);
    }
}
