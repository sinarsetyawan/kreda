<?php
/** @var CodeIgniter\Pager\PagerRenderer $pager */
$pager->setSurroundCount(2);
$lastPage = $pager->getPageCount(); // total halaman (bukan getLastPageNumber() — itu cuma halaman terakhir di window yg tampil)

if ($lastPage <= 1) {
    return; // cuma 1 halaman, tidak perlu tampilkan navigasi apa pun
}

$links        = $pager->links();
$firstVisible = $links[0]['title'] ?? 1;
$lastVisible  = $links[count($links) - 1]['title'] ?? $lastPage;
?>
<nav class="flex items-center justify-end gap-1 flex-wrap" aria-label="Navigasi halaman">
    <?php if ($pager->hasPrevious()): ?>
    <a href="<?= $pager->getPrevious() ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">‹ Sebelumnya</a>
    <?php else: ?>
    <span class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-100 text-gray-300 cursor-not-allowed">‹ Sebelumnya</span>
    <?php endif; ?>

    <?php if ($firstVisible > 1): ?>
        <a href="<?= $pager->getFirst() ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">1</a>
        <?php if ($firstVisible > 2): ?>
        <span class="px-1 text-xs text-gray-400">…</span>
        <?php endif; ?>
    <?php endif; ?>

    <?php foreach ($links as $link): ?>
        <?php if ($link['active']): ?>
        <span class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-primary-600 text-white"><?= $link['title'] ?></span>
        <?php else: ?>
        <a href="<?= $link['uri'] ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors"><?= $link['title'] ?></a>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($lastVisible < $lastPage): ?>
        <?php if ($lastVisible < $lastPage - 1): ?>
        <span class="px-1 text-xs text-gray-400">…</span>
        <?php endif; ?>
        <a href="<?= $pager->getLast() ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors"><?= $lastPage ?></a>
    <?php endif; ?>

    <?php if ($pager->hasNext()): ?>
    <a href="<?= $pager->getNext() ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">Lanjut ›</a>
    <?php else: ?>
    <span class="px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-100 text-gray-300 cursor-not-allowed">Lanjut ›</span>
    <?php endif; ?>
</nav>
