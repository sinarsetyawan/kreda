<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $role     = session('role');
    $readonly = in_array($role, ['sales', 'pimpinan'], true)
        || ! in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'], true); // hanya lihat: sales/pimpinan, atau analis pada pengajuan yang sudah selesai
    $backUrl  = match ($role) {
        'sales'    => base_url('sales/prospek/view/' . hid_encode((int)$pengajuan['id'])),
        'pimpinan' => base_url('pimpinan/antrian/view/' . hid_encode((int)$pengajuan['id'])),
        default    => base_url('analis/antrian/view/' . hid_encode((int)$pengajuan['id'])),
    };
?>
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-4">

    <div class="flex items-center justify-between">
        <a href="<?= $backUrl ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Detail Pengajuan
        </a>
        <?php if (! $readonly): ?>
        <a href="<?= base_url('analis/agunan/create/' . hid_encode((int)$pengajuan['id'])) ?>" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus mr-1"></i> Tambah Agunan
        </a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h2 class="text-base font-semibold text-gray-800 mb-4">Daftar Agunan</h2>

        <?php if (empty($agunan)): ?>
        <p class="text-sm text-gray-400 italic py-6 text-center">Belum ada agunan ditambahkan.</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($agunan as $a): ?>
            <div class="flex items-center gap-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50">
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-building text-amber-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-800"><?= esc($a['jenis_agunan']) ?></p>
                    <p class="text-xs text-gray-500">
                        Nilai Taksasi:
                        <span class="font-mono font-semibold text-gray-700">
                            Rp <?= number_format((int) $a['nilai_taksasi'], 0, ',', '.') ?>
                        </span>
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <?php if (in_array($a['jenis_agunan'], ['Tanah Kosong', 'Tanah & Bangunan'], true)): ?>
                    <a href="<?= base_url('analis/agunan/detail/' . hid_encode((int)$a['id'])) ?>" class="px-3 py-1.5 text-xs bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100">
                        <i class="fa-solid <?= $readonly ? 'fa-eye' : 'fa-pen' ?> mr-1"></i> Detail
                    </a>
                    <?php elseif ($a['jenis_agunan'] === 'Kendaraan Bekas'): ?>
                    <a href="<?= base_url('analis/agunan/kendaraan/' . hid_encode((int)$a['id'])) ?>" class="px-3 py-1.5 text-xs bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100">
                        <i class="fa-solid <?= $readonly ? 'fa-eye' : 'fa-pen' ?> mr-1"></i> Detail
                    </a>
                    <?php else: ?>
                    <span class="px-3 py-1.5 text-xs bg-gray-100 text-gray-500 rounded-lg">Detail (soon)</span>
                    <?php endif; ?>
                    <?php if (! $readonly): ?>
                    <a href="<?= base_url('analis/agunan/delete/' . hid_encode((int)$a['id'])) ?>"
                       onclick="return confirm('Hapus agunan ini beserta semua datanya?')"
                       class="px-3 py-1.5 text-xs bg-red-50 text-red-600 rounded-lg hover:bg-red-100">
                        <i class="fa-solid fa-trash"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
