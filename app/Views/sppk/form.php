<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$plafon = (int) ($keputusan['nominal_disetujui'] ?? 0);

$produkKode = $pengajuan['produk_kode'] ?? null;
$produkNama = $pengajuan['produk_nama'] ?? null;
$jenisKredit = match (true) {
    $produkKode && $produkNama => $produkKode . ' — ' . $produkNama,
    (bool) $produkKode         => $produkKode,
    (bool) $produkNama         => $produkNama,
    default                    => '—',
};

$fields = [
    'tarif_kredit'           => ['label' => '4. Tarif Kredit',                'rows' => 5],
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
<div class="p-4 sm:p-6 max-w-4xl mx-auto space-y-5">

    <div class="flex items-center justify-between gap-3">
        <a href="<?= base_url('ho/admin/view/' . hid_encode((int) $pengajuan['id'])) ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Detail Pengajuan
        </a>
    </div>

    <form action="<?= base_url('sppk/store/' . hid_encode((int) $pengajuan['id'])) ?>" method="post" class="space-y-5">
        <?= csrf_field() ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h2 class="text-base font-semibold text-gray-800 mb-1">Isi SPPK — <?= esc($pengajuan['no_aplikasi'] ?? '') ?></h2>
            <p class="text-xs text-gray-500 mb-4">Nomor &amp; tanggal SPPK mengikuti no. aplikasi dan tanggal saat dicetak. Item 1 &amp; 2 otomatis, tidak bisa diubah.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="border border-gray-100 bg-gray-50 rounded-lg p-3">
                    <p class="text-xs font-semibold text-gray-600 mb-1">1. Plafon Kredit</p>
                    <p class="text-sm font-mono font-bold text-gray-800">Rp <?= number_format($plafon, 0, ',', '.') ?></p>
                    <p class="text-xs text-gray-500 italic"><?= esc(terbilang_rupiah($plafon)) ?></p>
                </div>
                <div class="border border-gray-100 bg-gray-50 rounded-lg p-3">
                    <p class="text-xs font-semibold text-gray-600 mb-1">2. Jenis Kredit</p>
                    <p class="text-sm font-bold text-gray-800"><?= esc($jenisKredit) ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">3. Jangka Waktu</label>
                <textarea name="jangka_waktu" rows="2"
                          class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"><?= esc($sppk['jangka_waktu'] ?? '') ?></textarea>
            </div>
            <?php foreach ($fields as $key => $f): ?>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1"><?= esc($f['label']) ?></label>
                <textarea name="<?= esc($key) ?>" rows="<?= (int) $f['rows'] ?>"
                          class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"><?= esc($sppk[$key] ?? '') ?></textarea>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flex justify-end gap-2">
            <a href="<?= base_url('ho/admin/view/' . hid_encode((int) $pengajuan['id'])) ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan &amp; Cetak
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
