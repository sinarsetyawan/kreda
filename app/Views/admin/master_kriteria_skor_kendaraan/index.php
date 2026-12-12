<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 space-y-4">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Daftar Kriteria Skor Kendaraan</h2>
                <p class="text-xs text-gray-500">Total: <?= count($rows) ?></p>
            </div>
            <a href="<?= base_url('admin/master/kriteria-skor-kendaraan/create?kelompok=' . $kelompok) ?>" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-1">
                <i class="fa-solid fa-plus"></i> Tambah
            </a>
        </div>

        <div class="flex flex-wrap gap-1 border-b border-gray-200 mb-4">
            <?php foreach ($kelompokList as $key => $label): ?>
            <a href="<?= base_url('admin/master/kriteria-skor-kendaraan?kelompok=' . $key) ?>"
               class="px-3 py-2 text-sm font-medium border-b-2 -mb-px <?= $key === $kelompok ? 'text-primary-600 border-primary-600' : 'text-gray-500 border-transparent hover:text-gray-700' ?>">
                <?= esc($label) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2 text-left">Urutan</th>
                        <th class="px-3 py-2 text-left">Label Pilihan</th>
                        <th class="px-3 py-2 text-center">Skor</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($rows as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 text-gray-500"><?= (int) $r['urutan'] ?></td>
                        <td class="px-3 py-2 font-medium text-gray-800"><?= esc($r['label']) ?></td>
                        <td class="px-3 py-2 text-center font-mono"><?= (int) $r['skor'] ?></td>
                        <td class="px-3 py-2 text-center">
                            <?php if ((int) $r['is_active'] === 1): ?>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Aktif</span>
                            <?php else: ?>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-2 text-right space-x-1">
                            <a href="<?= base_url('admin/master/kriteria-skor-kendaraan/edit/' . hid_encode((int)$r['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-blue-50 text-blue-600 rounded hover:bg-blue-100"><i class="fa-solid fa-pen"></i></a>
                            <a href="<?= base_url('admin/master/kriteria-skor-kendaraan/delete/' . hid_encode((int)$r['id'])) ?>" onclick="return confirm('Hapus kriteria skor ini?')" class="inline-block px-2 py-1 text-xs bg-red-50 text-red-600 rounded hover:bg-red-100"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="px-3 py-8 text-center text-gray-400 italic">Belum ada data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
