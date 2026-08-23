<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 space-y-4">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Daftar Debitur </h2>
                <p class="text-xs text-gray-500">Total: <?= $pager->getTotal() ?? count($rows) ?> debitur</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="get" class="flex flex-wrap items-center gap-2">
                    <select name="filter_by" class="px-2.5 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                        <option value="nama_lengkap" <?= ($filterBy ?? 'nama_lengkap') === 'nama_lengkap' ? 'selected' : '' ?>>Nama</option>
                        <option value="nik" <?= ($filterBy ?? '') === 'nik' ? 'selected' : '' ?>>NIK</option>
                        <option value="no_hp" <?= ($filterBy ?? '') === 'no_hp' ? 'selected' : '' ?>>No. HP</option>
                    </select>
                    <input type="text" name="q" value="<?= esc($keyword ?? '') ?>" placeholder="Kata kunci..." class="px-3 py-2 text-sm border border-gray-200 rounded-lg w-48 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    <label class="text-xs text-gray-500">Dibuat:</label>
                    <input type="date" name="dari" value="<?= esc($dari ?? '') ?>" class="px-2 py-2 text-sm border border-gray-200 rounded-lg">
                    <span class="text-gray-400 text-xs">s.d.</span>
                    <input type="date" name="sampai" value="<?= esc($sampai ?? '') ?>" class="px-2 py-2 text-sm border border-gray-200 rounded-lg">
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                <a href="<?= base_url('sales/pipeline/create') ?>" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-1">
                    <i class="fa-solid fa-plus"></i> Debitur Baru
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2 text-left">#</th>
                        <th class="px-3 py-2 text-left">NIK</th>
                        <th class="px-3 py-2 text-left">Nama</th>
                        <th class="px-3 py-2 text-left">No. HP</th>
                        <th class="px-3 py-2 text-left">Jenis Usaha</th>
                        <th class="px-3 py-2 text-center">Kelamin</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = ($pager->getCurrentPage() - 1) * 15 + 1; ?>
                    <?php foreach ($rows as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 text-gray-500"><?= $no++ ?></td>
                        <td class="px-3 py-2 font-mono text-xs text-gray-700"><?= esc($r['nik']) ?></td>
                        <td class="px-3 py-2 font-medium text-gray-800"><?= esc($r['nama_lengkap']) ?></td>
                        <td class="px-3 py-2 text-gray-600"><?= esc($r['no_hp']) ?></td>
                        <td class="px-3 py-2 text-gray-600"><?= esc($r['jenis_usaha_nama'] ?? $r['jenis_usaha_text'] ?? '—') ?></td>
                        <td class="px-3 py-2 text-center text-gray-600"><?= esc($r['jenis_kelamin']) ?></td>
                        <td class="px-3 py-2 text-right space-x-1">
                            <a href="<?= base_url('sales/pipeline/view/' . hid_encode((int)$r['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200" title="Detail"><i class="fa-solid fa-eye"></i></a>
                            <a href="<?= base_url('sales/prospek/create/' . hid_encode((int)$r['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-emerald-50 text-emerald-700 rounded hover:bg-emerald-100" title="Buat Pengajuan"><i class="fa-solid fa-file-circle-plus"></i></a>
                            <a href="<?= base_url('sales/pipeline/edit/' . hid_encode((int)$r['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-blue-50 text-blue-600 rounded hover:bg-blue-100" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="<?= base_url('sales/pipeline/delete/' . hid_encode((int)$r['id'])) ?>" onclick="return confirm('Hapus debitur ini?')" class="inline-block px-2 py-1 text-xs bg-red-50 text-red-600 rounded hover:bg-red-100" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="px-3 py-8 text-center text-gray-400 italic">Belum ada data debitur.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end"><?= $pager->links() ?></div>
    </div>
</div>
<?= $this->endSection() ?>
