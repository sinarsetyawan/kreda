<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if (! function_exists('rp_ho')) { function rp_ho(int $v): string { return 'Rp ' . number_format($v, 0, ',', '.'); } } ?>
<div class="p-4 sm:p-6 max-w-6xl mx-auto space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Antrian Review — <?= esc($cfg['label']) ?></h2>
            <p class="text-xs text-gray-500">Pengajuan menunggu penilaian jenjang Anda.</p>
        </div>
        <form method="get" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" name="q" value="<?= esc($keyword ?? '') ?>" placeholder="Cari no. aplikasi / nama / NIK"
                   class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-full sm:w-64 focus:border-primary-500">
            <button class="px-3 py-2 bg-primary-600 text-white rounded-lg text-sm shrink-0"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm whitespace-nowrap">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3">No. Aplikasi</th>
                    <th class="text-left px-4 py-3">Debitur</th>
                    <th class="text-left px-4 py-3">Cabang</th>
                    <th class="text-left px-4 py-3">Produk</th>
                    <th class="text-right px-4 py-3">Plafond Rek.</th>
                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Tidak ada pengajuan pada antrian ini.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-xs"><?= esc($r['no_aplikasi']) ?></td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= esc($r['debitur_nama'] ?? '—') ?></div>
                        <div class="text-xs text-gray-400 font-mono"><?= esc($r['nik'] ?? '') ?></div>
                    </td>
                    <td class="px-4 py-3"><?= esc($r['kode_cabang'] ?? '—') ?></td>
                    <td class="px-4 py-3"><?= esc($r['produk_nama'] ?? '—') ?></td>
                    <td class="px-4 py-3 text-right font-mono"><?= rp_ho((int) ($r['plafond_direkomendasikan'] ?? 0)) ?></td>
                    <td class="px-4 py-3 text-center">
                        <a href="<?= base_url($route_base . '/view/' . hid_encode((int) $r['id'])) ?>"
                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-xs font-medium">
                            <i class="fa-solid fa-clipboard-check"></i> Review
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (isset($pager)): ?>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 px-1 text-sm">
        <div class="text-xs text-gray-500 font-medium text-center sm:text-left order-2 sm:order-1">
            Menampilkan halaman <span class="font-semibold text-gray-700"><?= $pager->getCurrentPage() ?></span> dari <span class="font-semibold text-gray-700"><?= $pager->getPageCount() ?></span>
            <?php if (method_exists($pager, 'getTotal') && $pager->getTotal()): ?>
                <span class="hidden sm:inline">&middot;</span> Total <span class="font-semibold text-gray-700"><?= $pager->getTotal() ?></span> pengajuan
            <?php endif; ?>
        </div>
        <div class="flex justify-center sm:justify-end overflow-x-auto max-w-full order-1 sm:order-2">
            <?= $pager->links() ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
