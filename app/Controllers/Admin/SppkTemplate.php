<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SppkTemplateModel;

class SppkTemplate extends BaseController
{
    protected SppkTemplateModel $model;

    public function __construct()
    {
        $this->model = new SppkTemplateModel();
    }

    public function index(): string
    {
        return view('admin/sppk_template/index', [
            'page_title'    => 'Template SPPK',
            'page_subtitle' => 'Default isi Surat Pemberitahuan Persetujuan Kredit',
            'template'      => $this->model->getDefault(),
        ]);
    }

    public function save()
    {
        $template = $this->model->getDefault();
        if (empty($template)) {
            return redirect()->to('/admin/sppk-template')->with('error', 'Template belum tersedia.');
        }

        $fields = [
            'jangka_waktu', 'tujuan_kredit', 'cara_penarikan', 'cara_pelunasan',
            'biaya_biaya', 'agunan', 'pengikatan', 'syarat_penandatanganan', 'syarat_lainnya',
        ];
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = trim((string) $this->request->getPost($f));
        }

        $this->model->update($template['id'], $data);
        audit_log('sppk_template', $template['id'], 'update', $template, $data);

        return redirect()->to('/admin/sppk-template')->with('success', 'Template SPPK berhasil diperbarui.');
    }
}
