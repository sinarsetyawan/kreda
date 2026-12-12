<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$fields = [
    'jangka_waktu'           => ['label' => '3. Jangka Waktu',                'rows' => 2],
    'tujuan_kredit'          => ['label' => '5. Tujuan Kredit',                'rows' => 3],
    'cara_penarikan'         => ['label' => '6. Cara Penarikan',               'rows' => 3],
    'cara_pelunasan'         => ['label' => '7. Cara Pelunasan',               'rows' => 3],
    'biaya_biaya'            => ['label' => '8. Biaya-biaya yang harus dibayar', 'rows' => 4],
    'agunan'                 => ['label' => '9. Agunan Yaitu',                 'rows' => 4],
    'pengikatan'             => ['label' => '10. Pengikatan Agunan dan Asuransi', 'rows' => 3],
    'syarat_penandatanganan' => ['label' => '11. Syarat-syarat Penandatanganan', 'rows' => 5],
    'syarat_lainnya'         => ['label' => '12. Syarat-syarat Lainnya',       'rows' => 8],
];
?>
<div class="p-4 sm:p-6 max-w-4xl mx-auto space-y-4">

    <form action="<?= base_url('admin/sppk-template/save') ?>" method="post" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <?= csrf_field() ?>
        <h2 class="text-base font-semibold text-gray-800">Template SPPK</h2>
        <p class="text-xs text-gray-500">
            Teks default untuk Surat Pemberitahuan Persetujuan Kredit. Item 1 (Plafon Kredit) &amp; 2 (Jenis Kredit) otomatis dari data
            pengajuan — tidak ada di sini. Item 4 (Tarif Kredit) default-nya diambil dari Catatan/Asumsi &amp; Syarat pada MAK masing-masing
            pengajuan. Perubahan di sini hanya berlaku sebagai nilai awal untuk SPPK yang <em>belum</em> pernah dibuat Admin.
        </p>

        <div class="space-y-4">
            <?php foreach ($fields as $key => $f): ?>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1"><?= esc($f['label']) ?></label>
                <textarea name="<?= esc($key) ?>" rows="<?= (int) $f['rows'] ?>"
                          class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                          placeholder="Kosongkan jika ingin diisi manual per pengajuan..."><?= esc($template[$key] ?? '') ?></textarea>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Template
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
