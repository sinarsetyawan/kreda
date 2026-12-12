<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KriteriaSkorKendaraanModel;

class MasterKriteriaSkorKendaraan extends BaseController
{
    protected KriteriaSkorKendaraanModel $model;

    public function __construct()
    {
        $this->model = new KriteriaSkorKendaraanModel();
    }

    public function index(): string
    {
        $kelompok = $this->request->getGet('kelompok') ?: array_key_first(KriteriaSkorKendaraanModel::KELOMPOK);

        $rows = $this->model->where('kelompok', $kelompok)->orderBy('urutan', 'ASC')->findAll();

        return view('admin/master_kriteria_skor_kendaraan/index', [
            'page_title'    => 'Kriteria Skor Kendaraan',
            'page_subtitle' => 'Kelola pilihan & bobot skor kriteria penilaian kendaraan bekas',
            'rows'          => $rows,
            'kelompokList'  => KriteriaSkorKendaraanModel::KELOMPOK,
            'kelompok'      => $kelompok,
        ]);
    }

    public function create(): string
    {
        $kelompok = $this->request->getGet('kelompok') ?: array_key_first(KriteriaSkorKendaraanModel::KELOMPOK);

        return view('admin/master_kriteria_skor_kendaraan/form', [
            'page_title'   => 'Tambah Kriteria Skor',
            'row'          => null,
            'kelompokList' => KriteriaSkorKendaraanModel::KELOMPOK,
            'kelompok'     => $kelompok,
        ]);
    }

    private function rules(): array
    {
        return [
            'kelompok' => 'required|in_list[' . implode(',', array_keys(KriteriaSkorKendaraanModel::KELOMPOK)) . ']',
            'label'    => 'required|max_length[150]',
            'skor'     => 'required|integer',
        ];
    }

    public function store()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = [
            'kelompok'  => $this->request->getPost('kelompok'),
            'label'     => $this->request->getPost('label'),
            'skor'      => (int) $this->request->getPost('skor'),
            'urutan'    => (int) $this->request->getPost('urutan'),
            'is_active' => (int) $this->request->getPost('is_active'),
        ];
        $this->model->insert($data);
        audit_log('master_kriteria_skor_kendaraan', $this->model->getInsertID(), 'create', null, $data);
        return redirect()->to('/admin/master/kriteria-skor-kendaraan?kelompok=' . $data['kelompok'])
            ->with('success', 'Kriteria skor berhasil dibuat.');
    }

    public function edit(string $hash)
    {
        $id  = hid_decode($hash);
        $row = $this->model->find($id);
        if ($row === null) return redirect()->to('/admin/master/kriteria-skor-kendaraan')->with('error', 'Data tidak ditemukan.');
        return view('admin/master_kriteria_skor_kendaraan/form', [
            'page_title'   => 'Edit Kriteria Skor',
            'row'          => $row,
            'kelompokList' => KriteriaSkorKendaraanModel::KELOMPOK,
            'kelompok'     => $row['kelompok'],
        ]);
    }

    public function update(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->model->find($id);
        if ($current === null) return redirect()->to('/admin/master/kriteria-skor-kendaraan')->with('error', 'Data tidak ditemukan.');
        if (! $this->validate($this->model->validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = [
            'kelompok'  => $this->request->getPost('kelompok'),
            'label'     => $this->request->getPost('label'),
            'skor'      => (int) $this->request->getPost('skor'),
            'urutan'    => (int) $this->request->getPost('urutan'),
            'is_active' => (int) $this->request->getPost('is_active'),
        ];
        $this->model->update($id, $data);
        audit_log('master_kriteria_skor_kendaraan', $id, 'update', $current, $data);
        return redirect()->to('/admin/master/kriteria-skor-kendaraan?kelompok=' . $data['kelompok'])
            ->with('success', 'Kriteria skor diperbarui.');
    }

    public function delete(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->model->find($id);
        if ($current === null) return redirect()->to('/admin/master/kriteria-skor-kendaraan')->with('error', 'Data tidak ditemukan.');
        $this->model->delete($id);
        audit_log('master_kriteria_skor_kendaraan', $id, 'delete', $current, null);
        return redirect()->to('/admin/master/kriteria-skor-kendaraan?kelompok=' . $current['kelompok'])
            ->with('success', 'Kriteria skor dihapus.');
    }
}
