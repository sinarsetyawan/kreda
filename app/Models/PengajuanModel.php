<?php

namespace App\Models;

use CodeIgniter\Model;

class PengajuanModel extends Model
{
    protected $table            = 'pengajuan';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'no_aplikasi', 'debitur_id', 'cabang_id', 'produk_kredit_id', 'status',
        'duplikat_warning', 'duplikat_warning_note',
        'plafond_diajukan', 'tenor_bulan', 'tujuan_kredit', 'narasi_tujuan',
        'narasi_penggunaan_dana', 'narasi_lama_usaha', 'narasi_usaha_dibangun',
        'narasi_kondisi_prospek', 'narasi_karakter',
        'asesmen_lembaga', 'asesmen_nominal_angsuran', 'asesmen_tgl_jatuh_tempo',
        'created_by', 'assigned_analis_id', 'assigned_pimpinan_id', 'submitted_at',
    ];

    /** Status yang dihitung sebagai "prospek/pengajuan berjalan" (belum final). */
    public const STATUS_PROSPEK = [
        'DRAFT', 'PROSPEK', 'NEW_SUBMISSION', 'UNDER_REVIEW',
        'NEED_REVISION', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'RETURN_TO_ANALYST',
        'HO_ADMIN_REVIEW', 'HO_REVIEWER_REVIEW', 'HO_RISK_REVIEW', 'HO_BISNIS_REVIEW',
    ];

    /** Semua kode status pengajuan yang valid di sistem (untuk riwayat penuh / dropdown filter lengkap). */
    public const ALL_STATUSES = [
        'DRAFT', 'PROSPEK', 'NEW_SUBMISSION', 'UNDER_REVIEW',
        'NEED_REVISION', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'RETURN_TO_ANALYST',
        'HO_ADMIN_REVIEW', 'HO_REVIEWER_REVIEW', 'HO_RISK_REVIEW', 'HO_BISNIS_REVIEW',
        'APPROVED', 'REJECTED', 'CANCEL',
    ];

    /** Pengelompokan status pengajuan menjadi 6 tahap funnel approval untuk monitoring dashboard. */
    public const STAGE_GROUPS = [
        'prospek'      => ['DRAFT', 'PROSPEK'],
        'analis'       => ['NEW_SUBMISSION', 'UNDER_REVIEW', 'NEED_REVISION', 'RETURN_TO_ANALYST'],
        'pimpinan'     => ['READY_TO_RECOMMEND', 'RECOMMENDED'],
        'kantor_pusat' => ['HO_ADMIN_REVIEW', 'HO_REVIEWER_REVIEW', 'HO_RISK_REVIEW', 'HO_BISNIS_REVIEW'],
        'approved'     => ['APPROVED'],
        'rejected'     => ['REJECTED', 'CANCEL'],
    ];

    /** Status antrian analis: key tab lama => status. NEW_SUBMISSION = milik bersama se-cabang, sisanya milik analis yang ditugaskan. */
    public const ANTRIAN_ANALIS_STATUS = [
        'baru'    => 'NEW_SUBMISSION',
        'proses'  => 'UNDER_REVIEW',
        'return'  => 'RETURN_TO_ANALYST',
        'selesai' => 'READY_TO_RECOMMEND',
    ];

    /** Status antrian analis yang hanya boleh dilihat analis yang ditugaskan. */
    private const ANTRIAN_ANALIS_OWNED = ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'];

    /** Key filter dropdown antrian pimpinan (nilai status utk 'approved' dihitung dinamis lewat ho_status_list()). */
    public const ANTRIAN_PIMPINAN_KEYS = ['pending', 'approved', 'rejected', 'returned'];

    /** Key yang hanya boleh dilihat pimpinan yang ditugaskan (assigned_pimpinan_id) — dan HANYA kalau bukan admin. */
    private const ANTRIAN_PIMPINAN_OWNED = ['approved', 'rejected', 'returned'];

    private function pimpinanStatusList(string $key): array
    {
        return match ($key) {
            'pending'  => ['RECOMMENDED'],
            'approved' => array_merge(ho_status_list(), ['APPROVED']),
            'rejected' => ['REJECTED'],
            'returned' => ['RETURN_TO_ANALYST'],
            default    => [],
        };
    }

    protected $validationRules = [
        'debitur_id'       => 'required|integer',
        'cabang_id'        => 'required|integer',
        'produk_kredit_id' => 'required|integer',
        'plafond_diajukan' => 'required|integer|greater_than[0]',
        'tenor_bulan'      => 'required|integer|greater_than[0]',
        'tujuan_kredit'    => 'required|in_list[Modal Usaha,Investasi]',
    ];

    public function generateNoAplikasi(int $cabangId): string
    {
        $cabang = (new CabangModel())->find($cabangId);
        $kode   = $cabang['kode_cabang'] ?? 'XXX';
        $bulan  = date('m');
        $tahun  = date('Y');
        $prefix = sprintf('%s/%s/%s/', $kode, $bulan, $tahun);

        $last = $this->like('no_aplikasi', $prefix, 'after')
                     ->orderBy('id', 'DESC')
                     ->first();

        $seq = 1;
        if ($last !== null && ! empty($last['no_aplikasi'])) {
            $parts = explode('/', $last['no_aplikasi']);
            $seq   = (int) end($parts) + 1;
        }

        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public function findFullDetail(int $id): ?array
    {
        $row = $this->select('pengajuan.*, debitur.nik, debitur.nama_lengkap as debitur_nama, debitur.no_hp as debitur_hp, debitur.alamat as debitur_alamat, master_cabang.nama_cabang, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama, master_produk_kredit.kode as produk_kode')
                    ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                    ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                    ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                    ->where('pengajuan.id', $id)
                    ->first();

        if ($row === null) {
            return null;
        }

        $row['emergency_contact'] = (new EmergencyContactModel())->where('pengajuan_id', $id)->first();
        $row['dokumen']           = (new DokumenUploadModel())->where('pengajuan_id', $id)->findAll();
        return $row;
    }

    /**
     * Hapus permanen satu pengajuan beserta SEMUA data anaknya (agunan + sub-tabelnya,
     * mak, dokumen, review_penilaian + item, riwayat, dst). Tidak menyentuh data debitur
     * (`debitur` / `pasangan_debitur`) sama sekali — debitur adalah data milik nasabah,
     * bukan milik pengajuan, dan tetap harus ada meski pengajuannya dihapus.
     *
     * Dijalankan dalam satu transaction: kalau ada langkah yang gagal, semua di-rollback
     * supaya tidak ada data anak yang "setengah terhapus".
     */
    public function deleteWithRelations(int $pengajuanId): bool
    {
        $pengajuan = $this->find($pengajuanId);
        if ($pengajuan === null) {
            return false;
        }

        $db = $this->db;
        $db->transStart();

        $agunanModel           = new AgunanModel();
        $detailTanahModel      = new DetailAgunanTanahModel();
        $detailBangunanModel   = new DetailAgunanBangunanModel();
        $detailKendaraanModel  = new DetailAgunanKendaraanModel();
        $sertifikatModel       = new SertifikatAgunanModel();
        $pbgModel              = new PbgAgunanModel();
        $pembandingModel       = new PembandingAgunanModel();
        $batjModel             = new BeritaAcaraTaksasiModel();
        $dokumenKendaraanModel = new DokumenAgunanKendaraanModel();
        $reviewPenilaianModel  = new ReviewPenilaianModel();
        $reviewItemModel       = new ReviewPenilaianItemModel();
        $dokumenUploadModel    = new DokumenUploadModel();

        // 1) Agunan + seluruh sub-tabelnya (anak-bertingkat, harus dihapus dari yang paling dalam dulu).
        foreach ($agunanModel->findByPengajuan($pengajuanId) as $agunan) {
            $agunanId = (int) $agunan['id'];

            $detailTanah = $detailTanahModel->findByAgunan($agunanId);
            if ($detailTanah !== null) {
                $sertifikatModel->where('detail_agunan_id', $detailTanah['id'])->delete();
                $pbgModel->where('detail_agunan_id', $detailTanah['id'])->delete();
                $pembandingModel->where('detail_agunan_id', $detailTanah['id'])->delete();
                $detailTanahModel->delete($detailTanah['id']);
            }

            $detailBangunanModel->where('agunan_id', $agunanId)->delete();
            $batjModel->where('agunan_id', $agunanId)->delete();
            $detailKendaraanModel->where('agunan_id', $agunanId)->delete();

            foreach ($dokumenKendaraanModel->getByAgunan($agunanId) as $dok) {
                $fullPath = WRITEPATH . $dok['file_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                audit_log('dokumen_agunan_kendaraan', (int) $dok['id'], 'delete', $dok, null);
            }
            $dokumenKendaraanModel->where('agunan_id', $agunanId)->delete();

            $agunanModel->delete($agunanId);
            audit_log('agunan', $agunanId, 'delete', $agunan, null);
        }

        // 2) Review penilaian (HO) + item-nya.
        foreach ($reviewPenilaianModel->where('pengajuan_id', $pengajuanId)->findAll() as $penilaian) {
            $reviewItemModel->where('penilaian_id', $penilaian['id'])->delete();
            $reviewPenilaianModel->delete($penilaian['id']);
            audit_log('review_penilaian', (int) $penilaian['id'], 'delete', $penilaian, null);
        }

        // 3) Tabel anak langsung lainnya (tanpa file fisik, tanpa anak lebih lanjut).
        (new KeputusanPimpinanModel())->where('pengajuan_id', $pengajuanId)->delete();
        (new MakModel())->where('pengajuan_id', $pengajuanId)->delete();
        $keuanganModel = new AnalisaKeuanganModel();
        foreach ($keuanganModel->where('pengajuan_id', $pengajuanId)->findAll() as $keu) {
            (new AnalisaKeuanganUsahaModel())->where('analisa_keuangan_id', $keu['id'])->delete();
        }
        $keuanganModel->where('pengajuan_id', $pengajuanId)->delete();

        $kunjunganModel = new AnalisaKunjunganModel();
        foreach ($kunjunganModel->where('pengajuan_id', $pengajuanId)->findAll() as $kj) {
            (new AnalisaKunjunganUsahaModel())->where('analisa_kunjungan_id', $kj['id'])->delete();
            (new FasilitasKreditBerjalanModel())->where('analisa_kunjungan_id', $kj['id'])->delete();
        }
        $kunjunganModel->where('pengajuan_id', $pengajuanId)->delete();
        (new StatusHistoryModel())->where('pengajuan_id', $pengajuanId)->delete();
        // Hanya baris debitur_history milik pengajuan ini — JANGAN hapus riwayat debitur lainnya.
        (new DebiturHistoryModel())->where('pengajuan_id', $pengajuanId)->delete();

        // 4) Dokumen upload — punya file fisik, unlink dulu sebelum row-nya dihapus.
        foreach ($dokumenUploadModel->where('pengajuan_id', $pengajuanId)->findAll() as $dok) {
            $fullPath = WRITEPATH . $dok['file_path'];
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
            audit_log('dokumen_upload', (int) $dok['id'], 'delete', $dok, null);
        }
        $dokumenUploadModel->where('pengajuan_id', $pengajuanId)->delete();

        // 5) Sudah ada ON DELETE CASCADE di DB untuk 2 tabel ini, tapi tetap dihapus
        // explicit supaya konsisten dengan pola audit_log per-row di seluruh app.
        (new EmergencyContactModel())->where('pengajuan_id', $pengajuanId)->delete();
        (new AsesmenInstallmentModel())->where('pengajuan_id', $pengajuanId)->delete();

        // 6) Terakhir, hard-delete row pengajuan itu sendiri (purge = true, bypass soft-delete).
        $this->delete($pengajuanId, true);
        audit_log('pengajuan', $pengajuanId, 'delete', $pengajuan, null);

        $db->transComplete();

        return $db->transStatus() !== false;
    }

    private function buildWithDebiturQuery(?string $statusFilter, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai, ?int $cabangId)
    {
        $allowedFilterBy = ['no_aplikasi', 'nama', 'nik'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'no_aplikasi';
        }
        $columnMap = ['no_aplikasi' => 'pengajuan.no_aplikasi', 'nama' => 'debitur.nama_lengkap', 'nik' => 'debitur.nik'];

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, debitur.klasifikasi_debitur, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->where('pengajuan.deleted_at', null);

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        if (! empty($statusFilter)) {
            $builder->where('pengajuan.status', $statusFilter);
        }

        if (! empty($keyword)) {
            // insensitiveSearch hanya untuk kolom nama; no_aplikasi/nik dibiarkan LIKE biasa.
            $builder->like($columnMap[$filterBy], $keyword, 'both', insensitiveSearch: $filterBy === 'nama');
        }

        if (! empty($dari)) {
            $builder->where('pengajuan.created_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('pengajuan.created_at <=', $sampai . ' 23:59:59');
        }

        return $builder;
    }

    public function paginateWithDebitur(?string $statusFilter = null, ?string $keyword = null, string $filterBy = 'no_aplikasi', ?string $dari = null, ?string $sampai = null, int $perPage = 15, ?int $cabangId = null)
    {
        return $this->buildWithDebiturQuery($statusFilter, $keyword, $filterBy, $dari, $sampai, $cabangId)
                    ->orderBy('pengajuan.id', 'DESC')->paginate($perPage);
    }

    /** Sama seperti paginateWithDebitur() tapi tanpa pager — untuk export Excel (semua baris yang match filter). */
    public function allWithDebitur(?string $statusFilter, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai, ?int $cabangId): array
    {
        return $this->buildWithDebiturQuery($statusFilter, $keyword, $filterBy, $dari, $sampai, $cabangId)
                    ->orderBy('pengajuan.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Riwayat pengajuan read-only: dibatasi ke daftar status yang diizinkan
     * (mis. per role), dengan opsi filter status tunggal, keyword, dan scope cabang.
     */
    private function buildRiwayatQuery(array $allowedStatuses, ?string $statusFilter, ?string $keyword, ?int $cabangId, string $filterBy = 'no_aplikasi', ?string $dari = null, ?string $sampai = null)
    {
        $allowedFilterBy = ['no_aplikasi', 'nama', 'nik'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'no_aplikasi';
        }
        $columnMap = ['no_aplikasi' => 'pengajuan.no_aplikasi', 'nama' => 'debitur.nama_lengkap', 'nik' => 'debitur.nik'];

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->whereIn('pengajuan.status', $allowedStatuses)
                        ->where('pengajuan.deleted_at', null);

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        if (! empty($statusFilter) && in_array($statusFilter, $allowedStatuses, true)) {
            $builder->where('pengajuan.status', $statusFilter);
        }

        if (! empty($keyword)) {
            // insensitiveSearch hanya untuk kolom nama; no_aplikasi/nik dibiarkan LIKE biasa.
            $builder->like($columnMap[$filterBy], $keyword, 'both', insensitiveSearch: $filterBy === 'nama');
        }

        if (! empty($dari)) {
            $builder->where('pengajuan.submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('pengajuan.submitted_at <=', $sampai . ' 23:59:59');
        }

        return $builder;
    }

    public function paginateRiwayat(array $allowedStatuses, ?string $statusFilter = null, ?string $keyword = null, int $perPage = 15, ?int $cabangId = null, string $filterBy = 'no_aplikasi', ?string $dari = null, ?string $sampai = null)
    {
        return $this->buildRiwayatQuery($allowedStatuses, $statusFilter, $keyword, $cabangId, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'DESC')->paginate($perPage);
    }

    /** Sama seperti paginateRiwayat() tapi tanpa pager — untuk export Excel. */
    public function allRiwayat(array $allowedStatuses, ?string $statusFilter, ?string $keyword, ?int $cabangId, string $filterBy, ?string $dari, ?string $sampai): array
    {
        return $this->buildRiwayatQuery($allowedStatuses, $statusFilter, $keyword, $cabangId, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'DESC')->get()->getResultArray();
    }

    private function buildAntrianAnalisQuery(?string $statusFilter, int $analisId, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai)
    {
        $allowedFilterBy = ['no_aplikasi', 'debitur', 'sales', 'nik'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'no_aplikasi';
        }
        $columnMap = [
            'no_aplikasi' => 'pengajuan.no_aplikasi',
            'debitur'     => 'debitur.nama_lengkap',
            'sales'       => 'users.nama_lengkap',
            'nik'         => 'debitur.nik',
        ];

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, debitur.no_hp as debitur_hp, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama, users.nama_lengkap as sales_nama')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->join('users', 'users.id = pengajuan.created_by', 'left')
                        ->where('pengajuan.deleted_at', null);

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        if (! empty($statusFilter)) {
            $builder->where('pengajuan.status', $statusFilter);
            if (in_array($statusFilter, self::ANTRIAN_ANALIS_OWNED, true)) {
                $builder->where('pengajuan.assigned_analis_id', $analisId);
            }
        } else {
            // "Semua Status" = gabungan aturan tab lama
            $builder->groupStart()
                        ->where('pengajuan.status', 'NEW_SUBMISSION')
                        ->orGroupStart()
                            ->whereIn('pengajuan.status', self::ANTRIAN_ANALIS_OWNED)
                            ->where('pengajuan.assigned_analis_id', $analisId)
                        ->groupEnd()
                    ->groupEnd();
        }

        if (! empty($keyword)) {
            // insensitiveSearch untuk kolom nama (debitur/sales); no_aplikasi & nik LIKE biasa.
            $builder->like($columnMap[$filterBy], $keyword, 'both', insensitiveSearch: in_array($filterBy, ['debitur', 'sales'], true));
        }
        if (! empty($dari)) {
            $builder->where('pengajuan.submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('pengajuan.submitted_at <=', $sampai . ' 23:59:59');
        }

        return $builder;
    }

    public function paginateAntrianAnalis(?string $statusFilter, int $analisId, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai, int $perPage = 15)
    {
        return $this->buildAntrianAnalisQuery($statusFilter, $analisId, $cabangId, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'ASC')->paginate($perPage);
    }

    /** Sama seperti paginateAntrianAnalis() tapi tanpa pager — untuk export Excel. */
    public function allAntrianAnalis(?string $statusFilter, int $analisId, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai): array
    {
        return $this->buildAntrianAnalisQuery($statusFilter, $analisId, $cabangId, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'ASC')->get()->getResultArray();
    }

    /** Jumlah per status untuk label dropdown (abaikan keyword/tanggal — angka "apa yang menunggu"). */
    public function countAntrianAnalis(int $analisId, ?int $cabangId): array
    {
        $counts = [];
        foreach (self::ANTRIAN_ANALIS_STATUS as $key => $status) {
            $b = $this->where('status', $status);
            if ($cabangId !== null) {
                $b->where('cabang_id', $cabangId);
            }
            if (in_array($status, self::ANTRIAN_ANALIS_OWNED, true)) {
                $b->where('assigned_analis_id', $analisId);
            }
            $counts[$key] = $b->countAllResults();
        }

        return $counts;
    }

    private function buildAntrianPimpinanQuery(?string $statusKey, int $pimpinanId, bool $applyOwnership, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai)
    {
        $allowedFilterBy = ['no_aplikasi', 'debitur', 'analis', 'nik'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'no_aplikasi';
        }
        $columnMap = [
            'no_aplikasi' => 'pengajuan.no_aplikasi',
            'debitur'     => 'debitur.nama_lengkap',
            'analis'      => 'ua.nama_lengkap',
            'nik'         => 'debitur.nik',
        ];

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama, mak.plafond_direkomendasikan, mak.submitted_at as mak_submitted, ua.nama_lengkap as analis_nama')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->join('mak', 'mak.pengajuan_id = pengajuan.id', 'left')
                        ->join('users ua', 'ua.id = pengajuan.assigned_analis_id', 'left')
                        ->where('pengajuan.deleted_at', null);

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        if (! empty($statusKey)) {
            $builder->whereIn('pengajuan.status', $this->pimpinanStatusList($statusKey));
            if ($applyOwnership && in_array($statusKey, self::ANTRIAN_PIMPINAN_OWNED, true)) {
                $builder->where('pengajuan.assigned_pimpinan_id', $pimpinanId);
            }
        } else {
            // "Semua Status" = gabungan aturan tab lama
            $ownedStatuses = array_merge(
                $this->pimpinanStatusList('approved'),
                $this->pimpinanStatusList('rejected'),
                $this->pimpinanStatusList('returned')
            );
            $builder->groupStart()
                        ->whereIn('pengajuan.status', $this->pimpinanStatusList('pending'));
            if ($applyOwnership) {
                $builder->orGroupStart()
                            ->whereIn('pengajuan.status', $ownedStatuses)
                            ->where('pengajuan.assigned_pimpinan_id', $pimpinanId)
                        ->groupEnd();
            } else {
                $builder->orWhereIn('pengajuan.status', $ownedStatuses);
            }
            $builder->groupEnd();
        }

        if (! empty($keyword)) {
            // insensitiveSearch untuk kolom nama (debitur/analis); no_aplikasi & nik LIKE biasa.
            $builder->like($columnMap[$filterBy], $keyword, 'both', insensitiveSearch: in_array($filterBy, ['debitur', 'analis'], true));
        }
        if (! empty($dari)) {
            $builder->where('mak.submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('mak.submitted_at <=', $sampai . ' 23:59:59');
        }

        return $builder;
    }

    public function paginateAntrianPimpinan(?string $statusKey, int $pimpinanId, bool $applyOwnership, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai, int $perPage = 15)
    {
        return $this->buildAntrianPimpinanQuery($statusKey, $pimpinanId, $applyOwnership, $cabangId, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('mak.submitted_at', 'ASC')->paginate($perPage);
    }

    /** Sama seperti paginateAntrianPimpinan() tapi tanpa pager — untuk export Excel. */
    public function allAntrianPimpinan(?string $statusKey, int $pimpinanId, bool $applyOwnership, ?int $cabangId, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai): array
    {
        return $this->buildAntrianPimpinanQuery($statusKey, $pimpinanId, $applyOwnership, $cabangId, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('mak.submitted_at', 'ASC')->get()->getResultArray();
    }

    /** Jumlah per key untuk label dropdown. */
    public function countAntrianPimpinan(int $pimpinanId, bool $applyOwnership, ?int $cabangId): array
    {
        $counts = [];
        foreach (self::ANTRIAN_PIMPINAN_KEYS as $key) {
            $b = $this->whereIn('status', $this->pimpinanStatusList($key));
            if ($cabangId !== null) {
                $b->where('cabang_id', $cabangId);
            }
            if ($applyOwnership && in_array($key, self::ANTRIAN_PIMPINAN_OWNED, true)) {
                $b->where('assigned_pimpinan_id', $pimpinanId);
            }
            $counts[$key] = $b->countAllResults();
        }
        return $counts;
    }

    private function buildHoReviewQuery(string $status, ?string $keyword, string $filterBy, ?string $dari = null, ?string $sampai = null)
    {
        $allowedFilterBy = ['no_aplikasi', 'nama', 'nik'];
        if (! in_array($filterBy, $allowedFilterBy, true)) {
            $filterBy = 'no_aplikasi';
        }
        $columnMap = [
            'no_aplikasi' => 'pengajuan.no_aplikasi',
            'nama'        => 'debitur.nama_lengkap',
            'nik'         => 'debitur.nik',
        ];

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama, mak.plafond_direkomendasikan')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->join('mak', 'mak.pengajuan_id = pengajuan.id', 'left')
                        ->where('pengajuan.status', $status)
                        ->where('pengajuan.deleted_at', null);

        if (! empty($keyword)) {
            // insensitiveSearch hanya untuk kolom nama; no_aplikasi & nik LIKE biasa.
            $builder->like($columnMap[$filterBy], $keyword, 'both', insensitiveSearch: $filterBy === 'nama');
        }
        if (! empty($dari)) {
            $builder->where('pengajuan.submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('pengajuan.submitted_at <=', $sampai . ' 23:59:59');
        }

        return $builder;
    }

    public function paginateHoReview(string $status, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai, int $perPage = 15)
    {
        return $this->buildHoReviewQuery($status, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'ASC')->paginate($perPage);
    }

    /** Sama seperti paginateHoReview() tapi tanpa pager — untuk export Excel. */
    public function allHoReview(string $status, ?string $keyword, string $filterBy, ?string $dari, ?string $sampai): array
    {
        return $this->buildHoReviewQuery($status, $keyword, $filterBy, $dari, $sampai)
                    ->orderBy('pengajuan.submitted_at', 'ASC')->get()->getResultArray();
    }

    /**
     * Hitung jumlah pengajuan per tahap funnel (untuk monitoring dashboard),
     * opsional difilter per cabang. Mengembalikan jumlah + persentase per tahap + total.
     */
    public function countByStage(?int $cabangId = null): array
    {
        $counts = [];
        $total  = 0;

        foreach (self::STAGE_GROUPS as $stage => $statuses) {
            $builder = $this->whereIn('status', $statuses);
            if ($cabangId !== null) {
                $builder->where('cabang_id', $cabangId);
            }
            $counts[$stage] = $builder->countAllResults();
            $total += $counts[$stage];
        }

        $pct = [];
        foreach ($counts as $stage => $n) {
            $pct[$stage] = $total > 0 ? round($n / $total * 100, 1) : 0.0;
        }

        return ['counts' => $counts, 'pct' => $pct, 'total' => $total];
    }

    /**
     * Hitung jumlah pengajuan pada satu tahap funnel, dengan filter tanggal submit
     * (untuk info jumlah halaman paging modal monitoring dashboard).
     */
    public function countByStageFiltered(string $stage, ?int $cabangId, ?string $dari, ?string $sampai): int
    {
        $statuses = self::STAGE_GROUPS[$stage] ?? null;
        if ($statuses === null) {
            return 0;
        }

        $builder = $this->whereIn('status', $statuses);
        if ($cabangId !== null) {
            $builder->where('cabang_id', $cabangId);
        }
        if (! empty($dari)) {
            $builder->where('submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('submitted_at <=', $sampai . ' 23:59:59');
        }

        return $builder->countAllResults();
    }

    /**
     * Daftar pengajuan pada satu tahap funnel, untuk preview modal dashboard.
     * Mendukung paging ($limit/$page) dan filter rentang tanggal submit.
     */
    public function listByStage(string $stage, ?int $cabangId = null, int $limit = 10, int $page = 1, ?string $dari = null, ?string $sampai = null): array
    {
        $statuses = self::STAGE_GROUPS[$stage] ?? null;
        if ($statuses === null) {
            return [];
        }

        $builder = $this->select('pengajuan.*, debitur.nama_lengkap as debitur_nama, debitur.nik, master_cabang.nama_cabang, master_cabang.kode_cabang, master_produk_kredit.nama as produk_nama')
                        ->join('debitur', 'debitur.id = pengajuan.debitur_id', 'left')
                        ->join('master_cabang', 'master_cabang.id = pengajuan.cabang_id', 'left')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->whereIn('pengajuan.status', $statuses)
                        ->where('pengajuan.deleted_at', null);

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }
        if (! empty($dari)) {
            $builder->where('pengajuan.submitted_at >=', $dari . ' 00:00:00');
        }
        if (! empty($sampai)) {
            $builder->where('pengajuan.submitted_at <=', $sampai . ' 23:59:59');
        }

        $offset = max(0, ($page - 1) * $limit);

        return $builder->orderBy('pengajuan.submitted_at', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }

    /**
     * Total realisasi (SUM plafond_diajukan) per bulan, dari status_history
     * dengan status_to = APPROVED. N bulan terakhir termasuk bulan ini,
     * bulan tanpa realisasi diisi 0 (bukan diloncati).
     */
    public function realisasiPerBulan(?int $cabangId, int $months = 6): array
    {
        $bulanIndo = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $start = new \DateTime('first day of this month');
        $start->modify('-' . ($months - 1) . ' months');

        $builder = $this->db->table('status_history sh')
            ->select("to_char(sh.changed_at, 'YYYY-MM') as ym, SUM(p.plafond_diajukan) as total")
            ->join('pengajuan p', 'p.id = sh.pengajuan_id', 'inner')
            ->where('sh.status_to', 'APPROVED')
            ->where('p.deleted_at', null)
            ->where('sh.changed_at >=', $start->format('Y-m-01 00:00:00'))
            ->groupBy('ym');

        if ($cabangId !== null) {
            $builder->where('p.cabang_id', $cabangId);
        }

        $map = [];
        foreach ($builder->get()->getResultArray() as $r) {
            $map[$r['ym']] = (float) $r['total'];
        }

        $labels = [];
        $data   = [];
        $cursor = clone $start;
        for ($i = 0; $i < $months; $i++) {
            $labels[] = $bulanIndo[(int) $cursor->format('n') - 1];
            $data[]   = $map[$cursor->format('Y-m')] ?? 0;
            $cursor->modify('+1 month');
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Komposisi jumlah pengajuan per produk kredit, berdasarkan submitted_at
     * dalam rentang tanggal (inklusif).
     */
    public function komposisiByProduk(?int $cabangId, string $dari, string $sampai): array
    {
        $builder = $this->select('master_produk_kredit.nama as produk_nama, COUNT(pengajuan.id) as jumlah')
                        ->join('master_produk_kredit', 'master_produk_kredit.id = pengajuan.produk_kredit_id', 'left')
                        ->where('pengajuan.deleted_at', null)
                        ->where('pengajuan.submitted_at >=', $dari . ' 00:00:00')
                        ->where('pengajuan.submitted_at <=', $sampai . ' 23:59:59')
                        ->groupBy('master_produk_kredit.nama');

        if ($cabangId !== null) {
            $builder->where('pengajuan.cabang_id', $cabangId);
        }

        $rows  = $builder->get()->getResultArray();
        $total = array_sum(array_column($rows, 'jumlah'));

        $labels = [];
        $data   = [];
        $pct    = [];
        foreach ($rows as $r) {
            $labels[] = $r['produk_nama'] ?? 'Lainnya';
            $data[]   = (int) $r['jumlah'];
            $pct[]    = $total > 0 ? round($r['jumlah'] / $total * 100, 1) : 0.0;
        }

        return ['labels' => $labels, 'data' => $data, 'pct' => $pct, 'total' => $total];
    }

    /**
     * Cari pengajuan di cabang LAIN yang memakai NIK debitur atau NIK pasangan
     * yang sama (antisipasi double kredit lintas cabang).
     *
     * @param string[] $niks  Daftar NIK (debitur + pasangan), sudah difilter non-kosong.
     * @return array[]        Baris konflik: no_aplikasi, nama_cabang, kode_cabang, status.
     */
    public function findDuplicateLintasCabang(array $niks, int $cabangId, ?int $excludePengajuanId = null): array
    {
        $niks = array_values(array_unique(array_filter($niks, static fn ($n) => $n !== null && $n !== '')));
        if (empty($niks)) {
            return [];
        }

        $builder = $this->db->table('pengajuan p')
            ->select('p.no_aplikasi, p.status, c.nama_cabang, c.kode_cabang, d.nama_lengkap')
            ->join('debitur d', 'd.id = p.debitur_id', 'left')
            ->join('master_cabang c', 'c.id = p.cabang_id', 'left')
            ->join('pasangan_debitur pas', 'pas.debitur_id = d.id', 'left')
            ->where('p.deleted_at', null)
            ->where('p.cabang_id !=', $cabangId)
            ->groupStart()
                ->whereIn('d.nik', $niks)
                ->orWhereIn('pas.nik_pasangan', $niks)
            ->groupEnd();

        if ($excludePengajuanId !== null) {
            $builder->where('p.id !=', $excludePengajuanId);
        }

        return $builder->groupBy('p.no_aplikasi, p.status, c.nama_cabang, c.kode_cabang, d.nama_lengkap')
                       ->get()->getResultArray();
    }
}
