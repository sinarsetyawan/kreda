<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\DebiturModel;
use App\Models\DebiturHistoryModel;
use App\Models\PasanganDebiturModel;
use App\Models\JenisUsahaModel;

class Pipeline extends BaseController
{
    protected DebiturModel $debiturModel;
    protected PasanganDebiturModel $pasanganModel;

    public function __construct()
    {
        $this->debiturModel  = new DebiturModel();
        $this->pasanganModel = new PasanganDebiturModel();
    }

    public function index(): string
    {
        $keyword  = $this->request->getGet('q');
        $filterBy = $this->request->getGet('filter_by') ?: 'nama_lengkap';
        $dari     = $this->request->getGet('dari');
        $sampai   = $this->request->getGet('sampai');

        $rows = $this->debiturModel->searchPaginate($keyword, $filterBy, $dari, $sampai, 15);

        return view('sales/pipeline/index', [
            'page_title'    => 'Data Debitur',
            'page_subtitle' => 'Data master calon debitur',
            'rows'          => $rows,
            'pager'         => $this->debiturModel->pager,
            'keyword'       => $keyword,
            'filterBy'      => $filterBy,
            'dari'          => $dari,
            'sampai'        => $sampai,
        ]);
    }

    public function create(): string
    {
        return view('sales/pipeline/form', [
            'page_title'  => 'Tambah Debitur',
            'debitur'     => null,
            'pasangan'    => [],
            'jenisUsaha'  => (new JenisUsahaModel())->where('is_active', 1)->orderBy('nama', 'ASC')->findAll(),
            'provinsi'    => (new \App\Models\WilayahModel())->provinsi(),
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->debiturModel->getValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($pesan = $this->validatePasanganWajib()) {
            return redirect()->back()->withInput()->with('error', $pesan);
        }

        $data = $this->extractDebiturFromRequest();
        $data['created_by'] = session('user_id');

        $this->debiturModel->insert($data);
        $debiturId = $this->debiturModel->getInsertID();

        $this->savePasangan($debiturId);

        (new DebiturHistoryModel())->saveSnapshot($debiturId, $data, 'created', (int) session('user_id'));
        audit_log('debitur', $debiturId, 'create', null, $data);

        return redirect()->to('/sales/pipeline')->with('success', 'Debitur berhasil ditambahkan.');
    }

    public function edit(string $hash)
    {
        $id      = hid_decode($hash);
        $debitur = $this->debiturModel->find($id);
        if ($debitur === null) {
            return redirect()->to('/sales/pipeline')->with('error', 'Debitur tidak ditemukan.');
        }

        return view('sales/pipeline/form', [
            'page_title' => 'Edit Debitur',
            'debitur'    => $debitur,
            'pasangan'   => $this->pasanganModel->where('debitur_id', $id)->findAll(),
            'jenisUsaha' => (new JenisUsahaModel())->where('is_active', 1)->orderBy('nama', 'ASC')->findAll(),
            'provinsi'   => (new \App\Models\WilayahModel())->provinsi(),
            'wilayahNama' => $this->wilayahNamaMap($debitur),
        ]);
    }

    /** Ambil nama wilayah tersimpan agar opsi child (kota/kec/kel) bisa dirender ulang saat edit. */
    private function wilayahNamaMap(?array $debitur): array
    {
        if ($debitur === null) {
            return [];
        }
        $w     = new \App\Models\WilayahModel();
        $codes = array_filter([
            $debitur['ktp_kota'] ?? null, $debitur['ktp_kecamatan'] ?? null, $debitur['ktp_kelurahan'] ?? null,
            $debitur['dom_kota'] ?? null, $debitur['dom_kecamatan'] ?? null, $debitur['dom_kelurahan'] ?? null,
        ]);
        $map = [];
        foreach ($codes as $c) {
            $map[$c] = $w->namaOf($c);
        }
        return $map;
    }

    public function update(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->debiturModel->find($id);
        if ($current === null) {
            return redirect()->to('/sales/pipeline')->with('error', 'Debitur tidak ditemukan.');
        }

        $rules = $this->debiturModel->getValidationRules();
        $rules['nik'] = "required|exact_length[16]|is_unique[debitur.nik,id,{$id}]";

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($pesan = $this->validatePasanganWajib()) {
            return redirect()->back()->withInput()->with('error', $pesan);
        }

        $data = $this->extractDebiturFromRequest();
        $this->debiturModel->skipValidation(true)->update($id, $data);

        $this->pasanganModel->where('debitur_id', $id)->delete();
        $this->savePasangan($id);

        (new DebiturHistoryModel())->saveSnapshot($id, $data, 'updated', (int) session('user_id'));
        audit_log('debitur', $id, 'update', $current, $data);

        return redirect()->to('/sales/pipeline')->with('success', 'Debitur berhasil diperbarui.');
    }

    public function view(string $hash)
    {
        $id      = hid_decode($hash);
        $debitur = $this->debiturModel->findWithPasangan($id);
        if ($debitur === null) {
            return redirect()->to('/sales/pipeline')->with('error', 'Debitur tidak ditemukan.');
        }

        $jenisUsaha = null;
        if (! empty($debitur['jenis_usaha_id'])) {
            $jenisUsaha = (new JenisUsahaModel())->find($debitur['jenis_usaha_id']);
        }

        $pengajuan = (new \App\Models\PengajuanModel())
            ->where('debitur_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('sales/pipeline/view', [
            'page_title' => 'Detail Debitur',
            'debitur'    => $debitur,
            'jenisUsaha' => $jenisUsaha,
            'pengajuan'  => $pengajuan,
        ]);
    }

    public function delete(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->debiturModel->find($id);
        if ($current === null) {
            return redirect()->to('/sales/pipeline')->with('error', 'Debitur tidak ditemukan.');
        }
        $this->debiturModel->delete($id);
        audit_log('debitur', $id, 'delete', $current, null);
        return redirect()->to('/sales/pipeline')->with('success', 'Debitur dihapus.');
    }

    private function extractDebiturFromRequest(): array
    {
        return [
            'nik'                   => $this->request->getPost('nik'),
            'no_kk'                 => $this->request->getPost('no_kk'),
            'nama_lengkap'          => $this->request->getPost('nama_lengkap'),
            'klasifikasi_debitur'   => $this->request->getPost('klasifikasi_debitur') ?: null,
            'alamat'                => $this->composeAlamatKtp(),
            'no_telp'               => $this->request->getPost('no_telp'),
            'no_hp'                 => $this->request->getPost('no_hp'),
            'jenis_kelamin'         => $this->request->getPost('jenis_kelamin'),
            'status_perkawinan'     => $this->request->getPost('status_perkawinan'),
            'tempat_lahir'          => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'         => $this->request->getPost('tanggal_lahir'),
            'pendidikan'            => $this->request->getPost('pendidikan'),
            'nama_ibu'              => $this->request->getPost('nama_ibu'),
            'status_tempat_tinggal' => $this->request->getPost('status_tempat_tinggal'),
            'jenis_usaha_id'        => $this->request->getPost('jenis_usaha_id') ?: null,
            'jenis_usaha_text'      => $this->request->getPost('jenis_usaha_text'),
            'alamat_usaha'          => $this->request->getPost('alamat_usaha'),
            // Alamat KTP
            'ktp_jalan'             => $this->request->getPost('ktp_jalan'),
            'ktp_provinsi'          => $this->request->getPost('ktp_provinsi') ?: null,
            'ktp_kota'              => $this->request->getPost('ktp_kota') ?: null,
            'ktp_kecamatan'         => $this->request->getPost('ktp_kecamatan') ?: null,
            'ktp_kelurahan'         => $this->request->getPost('ktp_kelurahan') ?: null,
            'ktp_kodepos'           => $this->request->getPost('ktp_kodepos'),
            // Alamat domisili
            'dom_jalan'             => $this->request->getPost('dom_jalan'),
            'dom_provinsi'          => $this->request->getPost('dom_provinsi') ?: null,
            'dom_kota'              => $this->request->getPost('dom_kota') ?: null,
            'dom_kecamatan'         => $this->request->getPost('dom_kecamatan') ?: null,
            'dom_kelurahan'         => $this->request->getPost('dom_kelurahan') ?: null,
            'dom_kodepos'           => $this->request->getPost('dom_kodepos'),
        ];
    }

    /**
     * Susun alamat lengkap KTP dari komponen wilayah (jalan + kelurahan/kecamatan/kota/provinsi + kode pos).
     * Dipakai menggantikan input textarea alamat yang sudah dihapus dari form.
     */
    private function composeAlamatKtp(): string
    {
        $w = new \App\Models\WilayahModel();

        $parts = array_filter([
            trim((string) $this->request->getPost('ktp_jalan')),
            ($kel = $w->namaOf($this->request->getPost('ktp_kelurahan') ?: null)) ? 'Kel. ' . $kel : '',
            ($kec = $w->namaOf($this->request->getPost('ktp_kecamatan') ?: null)) ? 'Kec. ' . $kec : '',
            $w->namaOf($this->request->getPost('ktp_kota') ?: null) ?: '',
            $w->namaOf($this->request->getPost('ktp_provinsi') ?: null) ?: '',
        ]);

        $alamat  = implode(', ', $parts);
        $kodepos = trim((string) $this->request->getPost('ktp_kodepos'));
        if ($kodepos !== '') {
            $alamat = $alamat === '' ? $kodepos : $alamat . ' ' . $kodepos;
        }

        return $alamat;
    }

    /**
     * Validasi: jika status Kawin maka minimal 1 pasangan (nama) wajib diisi.
     * Mengembalikan pesan error atau null bila lolos.
     */
    private function validatePasanganWajib(): ?string
    {
        if ($this->request->getPost('status_perkawinan') !== 'Kawin') {
            return null;
        }
        foreach ($this->request->getPost('pasangan') ?? [] as $p) {
            if (! empty($p['nama'])) {
                return null;
            }
        }
        return 'Status perkawinan "Kawin" — data pasangan (minimal Nama Pasangan) wajib diisi.';
    }

    private function savePasangan(int $debiturId): void
    {
        $pasanganList = $this->request->getPost('pasangan') ?? [];
        $count        = 0;
        foreach ($pasanganList as $p) {
            if ($count >= 2) break;
            if (empty($p['nama'])) continue;
            $this->pasanganModel->insert([
                'debitur_id'    => $debiturId,
                'nama'          => $p['nama'],
                'nik_pasangan'  => $p['nik_pasangan'] ?? null,
                'tempat_lahir'  => $p['tempat_lahir'] ?? null,
                'tanggal_lahir' => ! empty($p['tanggal_lahir']) ? $p['tanggal_lahir'] : null,
                'alamat'        => $p['alamat'] ?? null,
                'no_hp'         => $p['no_hp'] ?? null,
            ]);
            $count++;
        }
    }
}
