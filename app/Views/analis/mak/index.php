<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$keuangan       = $summary['keuangan']        ?? null;
$keuanganUsaha  = $summary['keuangan_usaha']  ?? [];
$kunjungan      = $summary['kunjungan']       ?? null;
$kunjunganUsahaByKeuanganId = [];
foreach (($summary['kunjungan_usaha'] ?? []) as $row) {
    $kunjunganUsahaByKeuanganId[$row['analisa_keuangan_usaha_id']] = $row;
}
$fasilitas = $summary['fasilitas'] ?? [];
$agunanList= $summary['agunan']    ?? [];
$mak       = $summary['mak']       ?? null;
$l1ok      = $summary['lembar1_ok'];
$l2ok      = $summary['lembar2_ok'];
$agunanOk  = $summary['agunan_ok'];
$allOk     = $l1ok && $l2ok && $agunanOk;
$role      = session('role');
$readonly  = in_array($role, ['sales', 'pimpinan'], true)
    || ! in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'], true); // hanya lihat: sales/pimpinan, atau analis pada pengajuan yang sudah selesai
$isSales   = $role === 'sales';
$backUrl   = match ($role) {
    'sales'    => base_url('sales/prospek/view/' . hid_encode((int)$pengajuan['id'])),
    'pimpinan' => base_url('pimpinan/antrian/view/' . hid_encode((int)$pengajuan['id'])),
    default    => base_url('analis/antrian/view/' . hid_encode((int)$pengajuan['id'])),
};

function rp(int $v): string { return 'Rp ' . number_format($v, 0, ',', '.'); }
?>
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">

    <?php if (! empty($pengajuan['duplikat_warning'])): ?>
    <div class="flex items-start gap-3 bg-amber-50 border border-amber-300 text-amber-800 rounded-2xl px-4 py-3 text-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation text-amber-500 mt-0.5 flex-shrink-0"></i>
        <div>
            <p class="font-semibold">Peringatan Duplikat Lintas Cabang</p>
            <p class="text-xs mt-0.5"><?= esc($pengajuan['duplikat_warning_note'] ?? 'Terindikasi pengajuan dengan KTP yang sama di cabang lain.') ?></p>
        </div>
    </div>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="<?= $backUrl ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>
        <div class="flex items-center gap-2">
            <a href="<?= base_url('analis/mak/cetak/' . hid_encode((int)$pengajuan['id'])) ?>" target="_blank"
               class="bg-white border border-primary-200 text-primary-700 hover:bg-primary-50 text-sm font-medium px-4 py-2 rounded-lg">
                <i class="fa-solid fa-print mr-1"></i> Cetak Preview
            </a>
            <?php if (! $readonly && $pengajuan['status'] === 'READY_TO_RECOMMEND'): ?>
            <form action="<?= base_url('analis/mak/kirim/' . hid_encode((int)$pengajuan['id'])) ?>" method="post"
                  onsubmit="return confirm('Kirim MAK ini ke Pimpinan? Pengajuan akan berstatus RECOMMENDED.')">
                <?= csrf_field() ?>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    <i class="fa-solid fa-paper-plane mr-1"></i> Kirim ke Pimpinan
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Checklist Kelengkapan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">Status Kelengkapan Analisa</h3>
        <div class="grid grid-cols-3 gap-3">
            <?php
            $checks = [
                ['label' => 'Lembar Analisa 1', 'ok' => $l1ok,    'url' => base_url('analis/keuangan/' . hid_encode((int)$pengajuan['id']))],
                ['label' => 'Lembar Analisa 2', 'ok' => $l2ok,    'url' => base_url('analis/kunjungan/' . hid_encode((int)$pengajuan['id']))],
                ['label' => 'Agunan',           'ok' => $agunanOk, 'url' => base_url('analis/agunan/' . hid_encode((int)$pengajuan['id']))],
            ];
            foreach ($checks as $c): ?>
            <a href="<?= $c['url'] ?>" class="flex items-center gap-2 p-3 rounded-lg border <?= $c['ok'] ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50' ?> hover:opacity-80 transition">
                <i class="fa-solid <?= $c['ok'] ? 'fa-circle-check text-green-500' : 'fa-circle-exclamation text-amber-500' ?>"></i>
                <span class="text-sm font-medium <?= $c['ok'] ? 'text-green-700' : 'text-amber-700' ?>"><?= $c['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php if (! $allOk): ?>
        <p class="text-xs text-amber-700 mt-2 italic"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Lengkapi semua lembar analisa sebelum dapat mengirim ke Pimpinan.</p>
        <?php endif; ?>
    </div>

    <!-- Summary Pengajuan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Data Pengajuan</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">No. Aplikasi</span><b class="font-mono"><?= esc($pengajuan['no_aplikasi'] ?? '—') ?></b></div>
            <div><span class="text-xs text-gray-500 block">Debitur</span><?= esc($pengajuan['debitur_nama'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Cabang</span><?= esc($pengajuan['kode_cabang'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Produk</span><?= esc($pengajuan['produk_kode'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Plafond Diajukan</span><b class="font-mono"><?= rp((int) ($pengajuan['plafond_diajukan'] ?? 0)) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Tenor</span><?= (int) ($pengajuan['tenor_bulan'] ?? 0) ?> bulan</div>
            <div><span class="text-xs text-gray-500 block">Tujuan</span><?= esc($pengajuan['tujuan_kredit'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Status</span><span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= status_badge_class($pengajuan['status']) ?>"><?= esc($pengajuan['status']) ?></span></div>
        </div>
    </div>

    <!-- Ringkasan Keuangan -->
    <?php if ($keuangan): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Analisa Keuangan</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">Total Pendapatan</span><?= rp((int) $keuangan['total_pendapatan']) ?></div>
            <div><span class="text-xs text-gray-500 block">HPP</span><?= rp((int) $keuangan['hpp']) ?></div>
            <div><span class="text-xs text-gray-500 block">Laba Kotor</span><?= rp((int) $keuangan['laba_kotor']) ?></div>
            <div><span class="text-xs text-gray-500 block">Total Biaya Ops</span><?= rp((int) $keuangan['total_biaya_ops']) ?></div>
            <div><span class="text-xs text-gray-500 block">Total Beban Pemasaran</span><?= rp((int) $keuangan['total_beban_pemasaran']) ?></div>
            <div><span class="text-xs text-gray-500 block font-semibold">Laba Bersih</span><b><?= rp((int) $keuangan['laba_bersih']) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Disposable Income</span><?= rp((int) $keuangan['disposable_income']) ?></div>
            <div><span class="text-xs text-gray-500 block">RPC</span><?= rp((int) $keuangan['rpc']) ?></div>
        </div>
        <div class="mt-3 flex gap-4">
            <?php $idir = (float) $keuangan['idir']; ?>
            <div class="px-3 py-2 rounded-lg <?= $idir > 60 ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' ?> text-sm">
                <span class="text-xs block font-semibold">IDIR</span>
                <b class="text-base"><?= number_format($idir, 2, ',', '.') ?>%</b>
                <span class="text-xs ml-1"><?= $idir > 60 ? '⚠️ Melebihi 60%' : '✅ OK' ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Ringkasan Kunjungan -->
    <?php if ($kunjungan): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Analisa Kunjungan</h3>
        <?php if (! empty($keuanganUsaha)): ?>
        <div class="mb-3">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama Usaha</th>
                        <th class="px-3 py-2 text-left">Bidang</th>
                        <th class="px-3 py-2 text-left">Lama Usaha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($keuanganUsaha as $ku): ?>
                    <?php $up = $kunjunganUsahaByKeuanganId[$ku['id']] ?? []; ?>
                    <tr>
                        <td class="px-3 py-2 text-gray-700"><?= esc($ku['nama_usaha'] ?: '—') ?></td>
                        <td class="px-3 py-2 text-gray-700"><?= esc($up['bidang_usaha'] ?? '—') ?></td>
                        <td class="px-3 py-2 text-gray-500 text-xs"><?= (int) ($up['lama_usaha_tahun'] ?? 0) ?> thn <?= (int) ($up['lama_usaha_bulan'] ?? 0) ?> bln</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm mb-3">
            <div><span class="text-xs text-gray-500 block">Total Angsuran Berjalan</span><b class="font-mono"><?= rp((int) ($kunjungan['total_angsuran_berjalan'] ?? 0)) ?></b></div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm bg-primary-50 rounded-lg p-3">
            <div><span class="text-xs text-gray-500 block">Plafond Rekomendasi</span><b class="font-mono"><?= rp((int) ($kunjungan['plafond_rekomendasi'] ?? 0)) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Bunga/Tahun</span><?= number_format((float) ($kunjungan['bunga_tahun'] ?? 0), 2, ',', '.') ?>%</div>
            <div><span class="text-xs text-gray-500 block">Tenor</span><?= (int) ($kunjungan['tenor_rekomendasi'] ?? 0) ?> bulan</div>
            <div><span class="text-xs text-gray-500 block">Angsuran/bulan</span><b class="font-mono"><?= rp((int) ($kunjungan['angsuran_per_bulan'] ?? 0)) ?></b></div>
        </div>
        <?php if (! empty($fasilitas)): ?>
        <p class="text-xs font-semibold text-gray-600 mt-3 mb-1">Fasilitas Kredit Berjalan:</p>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-gray-50"><tr>
                    <th class="px-2 py-1 text-left text-gray-500 border-b">Bank</th>
                    <th class="px-2 py-1 text-right text-gray-500 border-b">Plafond</th>
                    <th class="px-2 py-1 text-right text-gray-500 border-b">Jangka</th>
                    <th class="px-2 py-1 text-right text-gray-500 border-b">Angsuran/bln</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($fasilitas as $f): ?>
                    <tr class="border-b border-gray-100">
                        <td class="px-2 py-1"><?= esc($f['nama_bank']) ?></td>
                        <td class="px-2 py-1 text-right font-mono"><?= rp((int) $f['plafond']) ?></td>
                        <td class="px-2 py-1 text-right"><?= (int) $f['jangka_waktu'] ?> bln</td>
                        <td class="px-2 py-1 text-right font-mono"><?= rp((int) $f['angsuran_bulan']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Ringkasan Agunan -->
    <?php if (! empty($agunanList)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Agunan</h3>
        <div class="space-y-2">
            <?php foreach ($agunanList as $a): ?>
            <div class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0 text-sm">
                <span><?= esc($a['jenis_agunan']) ?></span>
                <span class="font-mono text-gray-800"><?= rp((int) $a['nilai_taksasi']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Form Rekomendasi MAK -->
    <form action="<?= base_url('analis/mak/store/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <?= csrf_field() ?>
        <h3 class="text-base font-semibold text-gray-800">Rekomendasi Analis<?= $readonly ? ' <span class="text-xs font-normal text-gray-400">(hanya lihat)</span>' : '' ?></h3>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Plafond Direkomendasikan (Rp)</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">Rp</span>
                <input type="text" inputmode="numeric" data-ribuan data-target="#plafond_direkomendasikan"
                       value="<?= esc($mak['plafond_direkomendasikan'] ?? $kunjungan['plafond_rekomendasi'] ?? '') ?>"
                       <?= $readonly ? 'readonly' : '' ?>
                       placeholder="0" class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm font-mono focus:border-primary-500 <?= $isSales ? 'bg-gray-50' : '' ?>">
                <input type="hidden" name="plafond_direkomendasikan" id="plafond_direkomendasikan"
                       value="<?= esc($mak['plafond_direkomendasikan'] ?? $kunjungan['plafond_rekomendasi'] ?? '') ?>">
            </div>
            <p class="text-xs text-gray-400 mt-1">Maksimal Plafond yang diambil Rp. 516.000.000 &. Ratio LTV 77,14%</p>
            <!-- <p class="text-xs text-gray-400 mt-1">Default dari plafond rekomendasi Lembar 2. Bisa disesuaikan.</p> -->
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Tenor Direkomendasikan (bulan)</label>
            <div class="relative">
                <input type="number" name="tenor_rekomendasi" min="0" step="1"
                       value="<?= esc($mak['tenor_rekomendasi'] ?? $kunjungan['tenor_rekomendasi'] ?? '') ?>"
                       <?= $readonly ? 'readonly' : '' ?>
                       placeholder="0" class="w-full pl-3 pr-12 py-2 border border-gray-200 rounded-lg text-sm font-mono focus:border-primary-500 <?= $isSales ? 'bg-gray-50' : '' ?>">
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">bulan</span>
            </div>
            <p class="text-xs text-gray-400 mt-1">Default dari tenor rekomendasi Lembar 2. Bisa disesuaikan.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Rekomendasi Analis <span class="text-red-500">*</span></label>
            <textarea name="rekomendasi_analis" rows="5" required placeholder="Tuliskan rekomendasi dan pertimbangan Anda secara lengkap..."
                      <?= $isSales ? 'readonly' : '' ?>
                      class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 <?= $isSales ? 'bg-gray-50' : '' ?>"><?= esc($mak['rekomendasi_analis'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Catatan / Asumsi & Syarat</label>
            <textarea name="catatan_syarat" rows="3" placeholder="Syarat-syarat tambahan yang perlu dipenuhi..."
                      <?= $isSales ? 'readonly' : '' ?>
                      class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 <?= $isSales ? 'bg-gray-50' : '' ?>"><?= esc($mak['catatan_syarat'] ?? '') ?></textarea>
        </div>

        <?php if (! $isSales): ?>
        <div class="flex justify-end gap-2">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Rekomendasi
                <?= $allOk ? '+ Set READY TO RECOMMEND' : '' ?>
            </button>
        </div>
        <?php endif; ?>
    </form>

</div>
<?= $this->endSection() ?>
