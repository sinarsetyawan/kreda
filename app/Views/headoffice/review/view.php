<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$keuangan  = $summary['keuangan']  ?? null;
$kunjungan = $summary['kunjungan'] ?? null;
$agunanList= $summary['agunan']    ?? [];
$mak       = $summary['mak']       ?? null;
$plafondRek = (int) ($mak['plafond_direkomendasikan'] ?? 0);
$tenorRek   = (int) ($mak['tenor_rekomendasi'] ?? 0);
$pakaiPT    = ! empty($cfg['pakai_plafond_tenor']);
$pid        = (int) $pengajuan['id'];

if (! function_exists('rpv')) { function rpv(int $v): string { return 'Rp ' . number_format($v, 0, ',', '.'); } }

// Prefill plafond/tenor dari penilaian jenjang sebelumnya (jika ada), fallback ke MAK
$prefillPlafond = $plafondRek;
$prefillTenor   = $tenorRek;
foreach (array_reverse($penilaian_history) as $ph) {
    if (! empty($ph['plafond'])) { $prefillPlafond = (int) $ph['plafond']; break; }
}
foreach (array_reverse($penilaian_history) as $ph) {
    if (! empty($ph['tenor'])) { $prefillTenor = (int) $ph['tenor']; break; }
}
?>
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="<?= base_url($route_base) ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Antrian
        </a>
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold px-3 py-1.5 rounded-full <?= status_badge_class($pengajuan['status']) ?>">
                <?= esc(status_label($pengajuan['status'])) ?>
            </span>
            <span class="text-[11px] font-bold px-3 py-1.5 rounded-full bg-gray-100 text-gray-600">
                Jenjang: <?= esc($cfg['label']) ?>
            </span>
        </div>
    </div>

    <!-- Shortcut Kelengkapan Analisa (read-only) -->
    <?php $l1ok = $keuangan !== null; $l2ok = $kunjungan !== null; $agOk = ! empty($agunanList); $makOk = ! empty($mak['rekomendasi_analis']); ?>
    <div class="bg-gradient-to-r from-primary-50 to-blue-50 border border-primary-100 rounded-xl p-4">
        <p class="text-xs font-bold text-primary-700 uppercase tracking-wider mb-3">Lembar Analisa (read-only)</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <a href="<?= base_url('analis/keuangan/' . hid_encode($pid)) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition <?= $l1ok ? 'bg-green-50 border-green-300' : 'bg-white border-gray-200' ?>">
                <i class="fa-solid fa-calculator <?= $l1ok ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <span class="text-xs font-semibold text-gray-700">Lembar 1 — Keuangan</span>
            </a>
            <a href="<?= base_url('analis/kunjungan/' . hid_encode($pid)) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition <?= $l2ok ? 'bg-green-50 border-green-300' : 'bg-white border-gray-200' ?>">
                <i class="fa-solid fa-map-location-dot <?= $l2ok ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <span class="text-xs font-semibold text-gray-700">Lembar 2 — Kunjungan</span>
            </a>
            <a href="<?= base_url('analis/agunan/' . hid_encode($pid)) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition <?= $agOk ? 'bg-green-50 border-green-300' : 'bg-white border-gray-200' ?>">
                <i class="fa-solid fa-building <?= $agOk ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <span class="text-xs font-semibold text-gray-700">Agunan</span>
            </a>
            <a href="<?= base_url('analis/mak/' . hid_encode($pid)) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition <?= $makOk ? 'bg-emerald-50 border-emerald-300' : 'bg-white border-gray-200' ?>">
                <i class="fa-solid fa-file-contract <?= $makOk ? 'text-emerald-500' : 'text-gray-400' ?>"></i>
                <span class="text-xs font-semibold text-gray-700">MAK</span>
            </a>
        </div>
    </div>

    <!-- Data Pengajuan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Data Pengajuan</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">No. Aplikasi</span><b class="font-mono"><?= esc($pengajuan['no_aplikasi'] ?? '—') ?></b></div>
            <div><span class="text-xs text-gray-500 block">Debitur</span><?= esc($pengajuan['debitur_nama'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Cabang</span><?= esc($pengajuan['kode_cabang'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Produk</span><?= esc($pengajuan['produk_kode'] ?? $pengajuan['produk_nama'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Plafond Diajukan</span><b class="font-mono"><?= rpv((int) ($pengajuan['plafond_diajukan'] ?? 0)) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Plafond Rek. Analis</span><b class="font-mono"><?= rpv($plafondRek) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Tenor Rek.</span><?= $tenorRek ?> bulan</div>
            <div><span class="text-xs text-gray-500 block">Tujuan</span><?= esc($pengajuan['tujuan_kredit'] ?? '—') ?></div>
        </div>
        <?php if (! empty($mak['rekomendasi_analis'])): ?>
        <div class="mt-4 pt-3 border-t border-gray-100 text-sm">
            <span class="text-xs text-gray-500 block mb-1">Rekomendasi Analis</span>
            <p class="text-gray-700 whitespace-pre-line"><?= esc($mak['rekomendasi_analis']) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Penilaian Jenjang Sebelumnya -->
    <?php if (! empty($penilaian_history)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Riwayat Penilaian Berjenjang</h3>
        <div class="space-y-2">
            <?php foreach ($penilaian_history as $ph): $jcfg = ho_jenjang_config()[$ph['jenjang']] ?? null; ?>
            <div class="border border-gray-100 rounded-lg p-3 text-sm">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"><?= esc($jcfg['label'] ?? $ph['jenjang']) ?></span>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full
                            <?= match($ph['keputusan']) { 'LANJUT' => 'bg-green-100 text-green-700', 'REJECT' => 'bg-red-100 text-red-700', default => 'bg-amber-100 text-amber-700' } ?>"><?= esc($ph['keputusan']) ?></span>
                        <span class="text-xs text-gray-500"><?= esc($ph['penilai_nama'] ?? '—') ?></span>
                    </div>
                    <div class="text-xs text-gray-500">
                        Skor: <b><?= (int) $ph['total_skor'] ?></b> — <?= esc($ph['kategori'] ?? '') ?>
                        <span class="text-gray-300 mx-1">|</span><?= esc($ph['created_at']) ?>
                    </div>
                </div>
                <?php if (! empty($ph['plafond']) || ! empty($ph['tenor'])): ?>
                <p class="text-xs mt-1">Plafond: <b class="font-mono"><?= rpv((int) $ph['plafond']) ?></b> · Tenor: <b><?= (int) $ph['tenor'] ?> bln</b></p>
                <?php endif; ?>
                <?php if (! empty($ph['catatan_syarat'])): ?>
                <p class="text-xs text-gray-600 italic mt-1">Syarat: <?= esc($ph['catatan_syarat']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (! $can_decide): ?>
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-sm text-gray-500">
        Pengajuan ini tidak lagi berada pada jenjang Anda — penilaian bersifat read-only.
    </div>
    <?php elseif (! $pin_exists): ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-700">
        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Anda harus mengatur PIN tanda tangan di <a href="<?= base_url('profil') ?>" class="underline font-semibold">Profil</a> sebelum dapat memberikan keputusan.
    </div>
    <?php else: ?>

    <!-- ════ FORM PENILAIAN ════ -->
    <form id="formPenilaian" action="<?= base_url($route_base . '/proses/' . hid_encode($pid)) ?>" method="post" class="space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="keputusan" id="keputusanField" value="">

        <!-- Banner Skor (hanya bila jenjang ini punya modul pakai skor) -->
        <?php $hasSkorModul = ! empty(array_filter($modul, fn ($m) => (int) ($m['pakai_skor'] ?? 1) === 1)); ?>
        <?php if ($hasSkorModul): ?>
        <div id="skorBanner" class="sticky top-2 z-10 bg-white rounded-xl shadow-md border border-gray-200 p-4 flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Total Skor Kelayakan</p>
                <p class="text-[11px] text-gray-400">Bobot ternormalisasi (0–100), dibulatkan.</p>
            </div>
            <div class="text-right">
                <span id="totalSkor" class="text-3xl font-bold text-gray-800">0</span>
                <span class="text-sm text-gray-400">/100</span>
                <p id="kategoriSkor" class="text-xs font-semibold mt-0.5">—</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Modul Penilaian -->
        <?php if (empty($modul)): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-700">
            Jenjang ini belum memiliki modul review yang dikonfigurasi — keputusan tetap dapat diberikan tanpa skor (N/A). Admin dapat mengatur modul jenjang ini di menu Konfigurasi Modul Review.
        </div>
        <?php else: ?>
        <?php foreach ($modul as $m): ?>
        <?php $pakaiSkorModul = (int) ($m['pakai_skor'] ?? 1) === 1; ?>
        <div class="modul-block bg-white rounded-xl shadow-sm border border-gray-100 p-5" data-bobot="<?= (float) $m['bobot'] ?>" data-modul="<?= (int) $m['id'] ?>" data-pakai-skor="<?= $pakaiSkorModul ? 1 : 0 ?>">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-gray-800">
                    <?php if (! empty($m['kode'])): ?><span class="text-primary-600"><?= esc($m['kode']) ?>.</span> <?php endif; ?>
                    <?= esc($m['nama']) ?>
                </h3>
                <?php if ($pakaiSkorModul): ?>
                <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-2.5 py-1 rounded-lg">Bobot <?= (float) $m['bobot'] ?>%</span>
                <?php else: ?>
                <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-2.5 py-1 rounded-lg">Checklist</span>
                <?php endif; ?>
            </div>
            <div class="space-y-2">
                <?php foreach ($m['items'] as $it): ?>
                <?php $oldSkor = (string) old('skor.' . (int) $it['id'], '0'); ?>
                <div class="grid grid-cols-12 gap-2 items-center">
                    <div class="col-span-6 text-sm text-gray-700"><?= esc($it['teks']) ?></div>
                    <div class="col-span-2">
                        <?php if ($pakaiSkorModul): ?>
                        <select name="skor[<?= (int) $it['id'] ?>]" data-modul="<?= (int) $m['id'] ?>"
                                class="skor-select w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm text-center focus:border-primary-500">
                            <option value="0" <?= $oldSkor === '0' ? 'selected' : '' ?>>–</option>
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                            <option value="<?= $s ?>" <?= $oldSkor === (string) $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                        <?php else: ?>
                        <div class="flex items-center gap-3" data-modul="<?= (int) $m['id'] ?>">
                            <label class="inline-flex items-center gap-1 text-xs text-gray-700 cursor-pointer">
                                <input type="radio" name="skor[<?= (int) $it['id'] ?>]" value="1" class="skor-select" <?= $oldSkor === '1' ? 'checked' : '' ?>>
                                Ya
                            </label>
                            <label class="inline-flex items-center gap-1 text-xs text-gray-700 cursor-pointer">
                                <input type="radio" name="skor[<?= (int) $it['id'] ?>]" value="2" class="skor-select" <?= $oldSkor === '2' ? 'checked' : '' ?>>
                                Tidak
                            </label>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-span-4">
                        <input type="text" name="keterangan[<?= (int) $it['id'] ?>]" value="<?= esc(old('keterangan.' . (int) $it['id'])) ?>" placeholder="Keterangan (opsional)"
                               class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-xs focus:border-primary-500">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-2 pt-2 border-t border-gray-100 text-right text-xs text-gray-500">
                <?php if ($pakaiSkorModul): ?>
                Nilai modul: <b class="modul-nilai">0</b> / <?= (float) $m['bobot'] ?>
                <?php else: ?>
                <b class="modul-nilai">0</b> / <?= count($m['items']) ?> item terjawab "Ya"
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Plafond & Tenor (kecuali Admin) -->
        <?php if ($pakaiPT): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Rekomendasi Plafond & Tenor</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Plafond (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">Rp</span>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#plafond_hidden" value="<?= esc(old('plafond', $prefillPlafond)) ?>"
                               class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm font-mono focus:border-primary-500">
                        <input type="hidden" name="plafond" id="plafond_hidden" value="<?= esc(old('plafond', $prefillPlafond)) ?>">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tenor (bulan)</label>
                    <input type="number" name="tenor" value="<?= esc(old('tenor', $prefillTenor)) ?>" min="1"
                           class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rekomendasi & Catatan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Rekomendasi Analisa</label>
                <textarea name="rekomendasi_analisa" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500" placeholder="Rekomendasi hasil review jenjang ini..."><?= esc(old('rekomendasi_analisa')) ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Catatan / Asumsi & Syarat</label>
                <textarea name="catatan_syarat" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500" placeholder="Catatan, asumsi, atau syarat yang harus dipenuhi..."><?= esc(old('catatan_syarat')) ?></textarea>
            </div>
        </div>

        <!-- Keputusan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Keputusan</h3>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Alasan / Catatan <span class="text-gray-400 font-normal">(wajib untuk Tolak / Kembalikan)</span></label>
                <textarea name="alasan" id="alasanField" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500" placeholder="Alasan penolakan atau catatan pengembalian..."><?= esc(old('alasan')) ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">PIN Tanda Tangan (6 digit) <span class="text-gray-400 font-normal">(wajib untuk Setujui / Tolak)</span></label>
                <input type="password" name="pin" id="pinField" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off"
                       class="w-full md:w-64 px-3 py-2 border border-gray-200 rounded-lg text-sm tracking-widest font-mono focus:border-primary-500">
            </div>
            <div class="flex flex-wrap gap-2 pt-1">
                <button type="button" data-keputusan="LANJUT" class="btn-keputusan bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
                    <i class="fa-solid fa-circle-check mr-1"></i> Setujui & Teruskan
                </button>
                <button type="button" data-keputusan="RETURN" class="btn-keputusan bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Kembalikan
                </button>
                <button type="button" data-keputusan="REJECT" class="btn-keputusan bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
                    <i class="fa-solid fa-circle-xmark mr-1"></i> Tolak
                </button>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const form = document.getElementById('formPenilaian');
    if (! form) return;

    function recalc() {
        let total = 0;
        document.querySelectorAll('.modul-block').forEach(block => {
            const el = block.querySelector('.modul-nilai');
            if (block.dataset.pakaiSkor === '0') {
                // Modul checklist-only: hitung jumlah "Ya" secara lokal, tidak masuk Total Skor Kelayakan
                let ya = 0;
                block.querySelectorAll('.skor-select:checked').forEach(sel => {
                    if (parseInt(sel.value, 10) === 1) ya++;
                });
                if (el) el.textContent = ya;
                return;
            }
            const bobot = parseFloat(block.dataset.bobot) || 0;
            let sum = 0, filled = 0;
            block.querySelectorAll('.skor-select').forEach(sel => {
                const v = parseInt(sel.value, 10) || 0;
                if (v >= 1 && v <= 5) { sum += v; filled++; }
            });
            const nilai = filled > 0 ? (sum / (filled * 5)) * bobot : 0;
            if (el) el.textContent = (Math.round(nilai * 100) / 100);
            total += nilai;
        });
        const totalEl = document.getElementById('totalSkor');
        if (! totalEl) return; // tidak ada modul pakai skor pada jenjang ini
        const rounded = Math.round(total); // 74.5 -> 75 ; 84.3 -> 84
        totalEl.textContent = rounded;
        const kat = document.getElementById('kategoriSkor');
        let label, cls;
        if (rounded >= 75)      { label = 'Layak Dilanjutkan';      cls = 'text-green-600'; }
        else if (rounded >= 60) { label = 'Perlu Perbaikan Minor';  cls = 'text-amber-600'; }
        else                    { label = 'Perlu Perbaikan Mayor';  cls = 'text-red-600'; }
        kat.textContent = label;
        kat.className = 'text-xs font-semibold mt-0.5 ' + cls;
    }

    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('skor-select')) recalc();
    });

    document.querySelectorAll('.btn-keputusan').forEach(btn => {
        btn.addEventListener('click', function () {
            const k = this.dataset.keputusan;
            const pin = document.getElementById('pinField').value.trim();
            const alasan = document.getElementById('alasanField').value.trim();

            if ((k === 'LANJUT' || k === 'REJECT') && ! /^[0-9]{6}$/.test(pin)) {
                alert('PIN 6 digit wajib diisi untuk keputusan ini.');
                document.getElementById('pinField').focus();
                return;
            }
            if ((k === 'REJECT' || k === 'RETURN') && alasan.length < 10) {
                alert('Alasan/catatan minimal 10 karakter wajib diisi untuk keputusan ini.');
                document.getElementById('alasanField').focus();
                return;
            }
            let confirmMsg = k === 'LANJUT' ? 'Setujui & teruskan pengajuan ini ke jenjang berikutnya?'
                          : (k === 'REJECT' ? 'Tolak pengajuan ini? Tindakan bersifat final.'
                          : 'Kembalikan pengajuan ke jenjang sebelumnya?');
            if (! confirm(confirmMsg)) return;

            document.getElementById('keputusanField').value = k;
            form.submit();
        });
    });

    recalc();
})();
</script>
<?= $this->endSection() ?>
