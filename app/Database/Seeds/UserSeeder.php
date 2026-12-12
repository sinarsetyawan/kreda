<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $data = [
            [
                'username'     => 'admin',
                'email'        => 'admin@bpr.kreditur.id',
                'password'     => password_hash('admin123', PASSWORD_BCRYPT),
                'pin'          => password_hash('654321', PASSWORD_BCRYPT),
                'nama_lengkap' => 'Admin Kantor Pusat',
                'role'         => 'admin',
                'cabang_id'    => 1,
                'is_active'    => 1,
            ],
            [
                'username'     => 'superadmin',
                'email'        => 'superadmin@bpr.kreditur.id',
                'password'     => password_hash('superadmin123', PASSWORD_BCRYPT),
                'pin'          => password_hash('654321', PASSWORD_BCRYPT),
                'nama_lengkap' => 'Administrator Sistem',
                'role'         => 'superadmin',
                'cabang_id'    => 1,
                'is_active'    => 1,
            ],
            [
                'username'     => 'sales1',
                'email'        => 'sales1@bpr.kreditur.id',
                'password'     => password_hash('sales123', PASSWORD_BCRYPT),
                'pin'          => null,
                'nama_lengkap' => 'Sales Officer 1',
                'role'         => 'sales',
                'cabang_id'    => 1,
                'is_active'    => 1,
            ],
            [
                'username'     => 'analis1',
                'email'        => 'analis1@bpr.kreditur.id',
                'password'     => password_hash('analis123', PASSWORD_BCRYPT),
                'pin'          => null,
                'nama_lengkap' => 'Analis Kredit 1',
                'role'         => 'analis',
                'cabang_id'    => 1,
                'is_active'    => 1,
            ],
            [
                'username'     => 'pimpinan1',
                'email'        => 'pimpinan1@bpr.kreditur.id',
                'password'     => password_hash('pimpinan123', PASSWORD_BCRYPT),
                'pin'          => password_hash('654321', PASSWORD_BCRYPT),
                'nama_lengkap' => 'Pimpinan Cabang 1',
                'role'         => 'pimpinan',
                'cabang_id'    => 1,
                'is_active'    => 1,
            ],
            [
                'username'     => 'pejabat1',
                'email'        => 'pejabat1@bpr.kreditur.id',
                'password'     => password_hash('pejabat123', PASSWORD_BCRYPT),
                'pin'          => null,
                'nama_lengkap' => 'Pejabat Kantor Pusat 1',
                'role'         => 'pejabat',
                'cabang_id'    => null,
                'is_active'    => 1,
            ],
        ];

        $table = $this->db->table('users');

        foreach ($data as $row) {
            $exists = $this->db->table('users')
                ->where('username', $row['username'])
                ->orWhere('email', $row['email'])
                ->countAllResults() > 0;

            if ($exists) {
                // Update existing user dengan data baru (kecuali tidak overwrite password kalau sudah ada)
                $update = $row;
                unset($update['username']); // jangan ubah username
                $update['updated_at'] = $now;
                $this->db->table('users')
                    ->where('username', $row['username'])
                    ->orWhere('email', $row['email'])
                    ->update($update);
            } else {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $table->insert($row);
            }
        }
    }
}
