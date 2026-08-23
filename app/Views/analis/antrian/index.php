<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 space-y-4">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Antrian Analisa</h2>
                <p class="text-xs text-gray-500">Total: <?= $pager->getTotal() ?? count($rows) ?> pengajuan</p>
            </div>
            <?php
            $statusOpts = [
                'NEW_SUBMISSION'     => ['label' => 'Masuk Baru',           'count' => $counts['baru']],
                'UNDER_REVIEW'       => ['label' => 'Sedang Diproses',      'count' => $counts['proses']],
                'RETURN_TO_ANALYST'  => ['label' => 'Dikembalikan ke Saya', 'count' => $counts['return']],
                'READY_TO_RECOMMEND' => ['label' => 'Siap Rekomendasi',     'count' => $counts['selesai']],
            ];
            ?>
            <form method="get" class="flex flex-wrap items-center gap-2">
                <select name="status" class="px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                    <option value="">— Semua Status —</option>
                    <?php foreach ($statusOpts as $val => $o): ?>
                    <option value="<?= $val ?>" <?= ($statusFilter === $val) ? 'selected' : '' ?>><?= $o['label'] ?> (<?= $o['count'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <select name="filter_by" class="px-2.5 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                    <option value="no_aplikasi" <?= ($filterBy ?? 'no_aplikasi') === 'no_aplikasi' ? 'selected' : '' ?>>No. Aplikasi</option>
                    <option value="debitur" <?= ($filterBy ?? '') === 'debitur' ? 'selected' : '' ?>>Nama Debitur</option>
                    <option value="sales" <?= ($filterBy ?? '') === 'sales' ? 'selected' : '' ?>>Nama Sales</option>
                    <option value="nik" <?= ($filterBy ?? '') === 'nik' ? 'selected' : '' ?>>NIK</option>
                </select>
                <input type="text" name="q" value="<?= esc($keyword ?? '') ?>" placeholder="Kata kunci..."
                       class="px-3 py-2 text-sm border border-gray-200 rounded-lg w-48 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                <label class="text-xs text-gray-500">Submit:</label>
                <input type="date" name="dari" value="<?= esc($dari ?? '') ?>" class="px-2 py-2 text-sm border border-gray-200 rounded-lg">
                <span class="text-gray-400 text-xs">s.d.</span>
                <input type="date" name="sampai" value="<?= esc($sampai ?? '') ?>" class="px-2 py-2 text-sm border border-gray-200 rounded-lg">
                <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm">
                    <i class="fa-solid fa-filter"></i>
                </button>
                <button type="submit" formaction="<?= base_url('analis/antrian/export') ?>"
                        class="bg-green-50 hover:bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-file-excel"></i> Export Excel
                </button>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2 text-left">#</th>
                        <th class="px-3 py-2 text-left">No. Aplikasi</th>
                        <th class="px-3 py-2 text-left">Debitur</th>
                        <th class="px-3 py-2 text-left">Sales</th>
                        <th class="px-3 py-2 text-left">Produk</th>
                        <th class="px-3 py-2 text-right">Plafond</th>
                        <th class="px-3 py-2 text-left">Submit</th>
                        <th class="px-3 py-2 text-left">Status</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = ($pager->getCurrentPage() - 1) * 15 + 1; ?>
                    <?php foreach ($rows as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 text-gray-500"><?= $no++ ?></td>
                        <td class="px-3 py-2 font-mono text-xs text-gray-700"><?= esc($r['no_aplikasi'] ?? '—') ?></td>
                        <td class="px-3 py-2">
                            <div class="font-medium text-gray-800"><?= esc($r['debitur_nama']) ?></div>
                            <div class="text-xs text-gray-500 font-mono"><?= esc($r['nik']) ?></div>
                        </td>
                        <td class="px-3 py-2 text-gray-600 text-xs"><?= esc($r['sales_nama'] ?? '—') ?></td>
                        <td class="px-3 py-2 text-gray-700 text-xs"><?= esc($r['produk_nama']) ?></td>
                        <td class="px-3 py-2 text-right font-mono text-xs">Rp <?= number_format((int) $r['plafond_diajukan'], 0, ',', '.') ?></td>
                        <td class="px-3 py-2 text-gray-500 text-xs"><?= esc($r['submitted_at'] ? date('d/m/Y', strtotime($r['submitted_at'])) : '—') ?></td>
                        <td class="px-3 py-2">
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= status_badge_class($r['status']) ?>">
                                <?= esc(status_label($r['status'])) ?>
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right space-x-1">
                            <a href="<?= base_url('analis/antrian/view/' . hid_encode((int)$r['id'])) ?>"
                               class="inline-block px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200" title="Detail">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <?php if (in_array($r['status'], ['NEW_SUBMISSION', 'RETURN_TO_ANALYST'], true)): ?>
                            <form action="<?= base_url('analis/antrian/ambil/' . hid_encode((int)$r['id'])) ?>" method="post" class="inline"
                                  onsubmit="return confirm('Ambil pengajuan ini untuk dianalisa?')">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 text-xs bg-primary-600 text-white rounded hover:bg-primary-700" title="Ambil">
                                    <i class="fa-solid fa-hand-pointer"></i> Ambil
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="9" class="px-3 py-10 text-center text-gray-400 italic">
                            Tidak ada pengajuan yang cocok dengan filter.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end"><?= $pager->links() ?></div>
    </div>
</div>
<?= $this->endSection() ?>
