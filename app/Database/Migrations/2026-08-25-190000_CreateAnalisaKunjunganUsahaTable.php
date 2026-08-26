<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAnalisaKunjunganUsahaTable extends Migration
{
    private const OLD_PROFIL_COLUMNS = [
        'nama_usaha', 'bidang_usaha',
        'lama_usaha_tahun', 'lama_usaha_bulan',
        'status_tempat_usaha', 'kondisi_usaha', 'siklus_usaha',
    ];

    public function up()
    {
        $this->forge->addField([
            'id'                        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'analisa_kunjungan_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'analisa_keuangan_usaha_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bidang_usaha'              => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'lama_usaha_tahun'          => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'lama_usaha_bulan'          => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'status_tempat_usaha'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'kondisi_usaha'             => ['type' => 'TEXT', 'null' => true],
            'siklus_usaha'              => ['type' => 'TEXT', 'null' => true],
            'created_at'                => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('analisa_kunjungan_id');
        $this->forge->addKey('analisa_keuangan_usaha_id');
        $this->forge->createTable('analisa_kunjungan_usaha');

        $this->migrateOldData();

        // Profil usaha (nama, bidang, lama usaha, dst) sudah pindah ke analisa_kunjungan_usaha
        // (nama_usaha sendiri tidak disimpan di child table, sumbernya selalu dari
        // analisa_keuangan_usaha.nama_usaha lewat relasi analisa_keuangan_usaha_id).
        foreach (self::OLD_PROFIL_COLUMNS as $col) {
            $this->forge->dropColumn('analisa_kunjungan', $col);
        }
    }

    private function migrateOldData(): void
    {
        $kunjunganRows = $this->db->table('analisa_kunjungan')->get()->getResultArray();

        foreach ($kunjunganRows as $kj) {
            $keuangan = $this->db->table('analisa_keuangan')
                ->where('pengajuan_id', $kj['pengajuan_id'])
                ->get()
                ->getRowArray();

            if ($keuangan === null) {
                // Pengajuan ini punya data Kunjungan tapi belum pernah isi Keuangan sama sekali
                // -> buat header + 1 baris usaha kosong supaya relasi tetap valid & data tidak hilang.
                $this->db->table('analisa_keuangan')->insert([
                    'pengajuan_id' => $kj['pengajuan_id'],
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
                $keuanganId = $this->db->insertID();

                $this->db->table('analisa_keuangan_usaha')->insert([
                    'analisa_keuangan_id' => $keuanganId,
                    'nama_usaha'          => $kj['nama_usaha'] ?? null,
                    'created_at'          => date('Y-m-d H:i:s'),
                    'updated_at'          => date('Y-m-d H:i:s'),
                ]);
                $keuanganUsahaId = $this->db->insertID();
            } else {
                $keuanganUsaha = $this->db->table('analisa_keuangan_usaha')
                    ->where('analisa_keuangan_id', $keuangan['id'])
                    ->orderBy('id', 'ASC')
                    ->get(1)
                    ->getRowArray();

                if ($keuanganUsaha === null) {
                    $this->db->table('analisa_keuangan_usaha')->insert([
                        'analisa_keuangan_id' => $keuangan['id'],
                        'nama_usaha'          => $kj['nama_usaha'] ?? null,
                        'created_at'          => date('Y-m-d H:i:s'),
                        'updated_at'          => date('Y-m-d H:i:s'),
                    ]);
                    $keuanganUsahaId = $this->db->insertID();
                } else {
                    $keuanganUsahaId = $keuanganUsaha['id'];
                    if (empty($keuanganUsaha['nama_usaha']) && ! empty($kj['nama_usaha'])) {
                        $this->db->table('analisa_keuangan_usaha')
                            ->where('id', $keuanganUsahaId)
                            ->update(['nama_usaha' => $kj['nama_usaha']]);
                    }
                }
            }

            $this->db->table('analisa_kunjungan_usaha')->insert([
                'analisa_kunjungan_id'      => $kj['id'],
                'analisa_keuangan_usaha_id' => $keuanganUsahaId,
                'bidang_usaha'              => $kj['bidang_usaha'] ?? null,
                'lama_usaha_tahun'          => $kj['lama_usaha_tahun'] ?? 0,
                'lama_usaha_bulan'          => $kj['lama_usaha_bulan'] ?? 0,
                'status_tempat_usaha'       => $kj['status_tempat_usaha'] ?? null,
                'kondisi_usaha'             => $kj['kondisi_usaha'] ?? null,
                'siklus_usaha'              => $kj['siklus_usaha'] ?? null,
                'created_at'                => date('Y-m-d H:i:s'),
                'updated_at'                => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        $this->forge->addColumn('analisa_kunjungan', [
            'nama_usaha'          => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'bidang_usaha'        => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'lama_usaha_tahun'    => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'lama_usaha_bulan'    => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'status_tempat_usaha' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'kondisi_usaha'       => ['type' => 'TEXT', 'null' => true],
            'siklus_usaha'        => ['type' => 'TEXT', 'null' => true],
        ]);

        // Best-effort: kembalikan nilai dari baris usaha pertama tiap kunjungan
        // (kalau sempat ada >1 usaha, data lain tidak bisa dipulihkan ke kolom tunggal ini).
        $this->db->query('
            UPDATE analisa_kunjungan ak
            INNER JOIN (
                SELECT u.*
                FROM analisa_kunjungan_usaha u
                INNER JOIN (
                    SELECT analisa_kunjungan_id, MIN(id) AS min_id
                    FROM analisa_kunjungan_usaha
                    GROUP BY analisa_kunjungan_id
                ) first_row ON first_row.min_id = u.id
            ) u ON u.analisa_kunjungan_id = ak.id
            LEFT JOIN analisa_keuangan_usaha ku ON ku.id = u.analisa_keuangan_usaha_id
            SET
                ak.nama_usaha          = ku.nama_usaha,
                ak.bidang_usaha        = u.bidang_usaha,
                ak.lama_usaha_tahun    = u.lama_usaha_tahun,
                ak.lama_usaha_bulan    = u.lama_usaha_bulan,
                ak.status_tempat_usaha = u.status_tempat_usaha,
                ak.kondisi_usaha       = u.kondisi_usaha,
                ak.siklus_usaha        = u.siklus_usaha
        ');

        $this->forge->dropTable('analisa_kunjungan_usaha');
    }
}
