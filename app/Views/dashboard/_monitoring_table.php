<?php if (empty($rows)): ?>
<div class="text-center text-gray-400 italic py-10">Tidak ada pengajuan pada tahap ini.</div>
<?php else: ?>
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider">
            <tr>
                <th class="px-3 py-2 text-left">No. Aplikasi</th>
                <th class="px-3 py-2 text-left">Debitur</th>
                <?php if ($showCabangCol): ?><th class="px-3 py-2 text-left">Cabang</th><?php endif; ?>
                <th class="px-3 py-2 text-left">Produk</th>
                <th class="px-3 py-2 text-right">Plafond</th>
                <th class="px-3 py-2 text-left">Status</th>
                <th class="px-3 py-2 text-left">Tgl Submit</th>
                <th class="px-3 py-2 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php foreach ($rows as $r): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 font-mono text-xs text-gray-700"><?= esc($r['no_aplikasi'] ?? '—') ?></td>
                <td class="px-3 py-2">
                    <div class="font-medium text-gray-800"><?= esc($r['debitur_nama'] ?? '—') ?></div>
                    <div class="text-xs text-gray-500 font-mono"><?= esc($r['nik'] ?? '') ?></div>
                </td>
                <?php if ($showCabangCol): ?>
                <td class="px-3 py-2 text-gray-600 text-xs"><?= esc($r['nama_cabang'] ?? '—') ?></td>
                <?php endif; ?>
                <td class="px-3 py-2 text-gray-700"><?= esc($r['produk_nama'] ?? '—') ?></td>
                <td class="px-3 py-2 text-right font-mono">Rp <?= number_format((int) ($r['plafond_diajukan'] ?? 0), 0, ',', '.') ?></td>
                <td class="px-3 py-2">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= status_badge_class($r['status']) ?>">
                        <?= esc(status_label($r['status'])) ?>
                    </span>
                </td>
                <td class="px-3 py-2 text-gray-500 text-xs"><?= esc($r['submitted_at'] ? date('d/m/Y', strtotime($r['submitted_at'])) : '—') ?></td>
                <td class="px-3 py-2 text-right">
                    <?php if ($detailBase): ?>
                    <a href="<?= base_url($detailBase . hid_encode((int) $r['id'])) ?>"
                       class="inline-flex items-center gap-1 text-primary-600 hover:text-primary-800 text-xs font-medium">
                        <i class="fa-solid fa-eye"></i> Detail
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="flex items-center justify-between mt-3">
    <p class="text-xs text-gray-400">Menampilkan <?= count($rows) ?> dari <?= $total ?> pengajuan · Halaman <?= $page ?> dari <?= $totalPages ?></p>
    <?php if ($totalPages > 1): ?>
    <div class="flex items-center gap-1">
        <button onclick="loadMonitoringPage(<?= $page - 1 ?>)" <?= $page <= 1 ? 'disabled' : '' ?>
                class="px-2.5 py-1 text-xs rounded-lg border border-gray-200 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50">‹ Prev</button>
        <button onclick="loadMonitoringPage(<?= $page + 1 ?>)" <?= $page >= $totalPages ? 'disabled' : '' ?>
                class="px-2.5 py-1 text-xs rounded-lg border border-gray-200 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50">Next ›</button>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
