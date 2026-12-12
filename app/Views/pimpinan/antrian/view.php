<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$keuangan  = $summary['keuangan']  ?? null;
$kunjungan = $summary['kunjungan'] ?? null;
$fasilitas = $summary['fasilitas'] ?? [];
$agunanList= $summary['agunan']    ?? [];
$mak       = $summary['mak']       ?? null;
$plafondRek = (int) ($mak['plafond_direkomendasikan'] ?? 0);
$canDecide = ($canDecide ?? true) && $pengajuan['status'] === 'RECOMMENDED';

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

    <!-- Header + Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="<?= $backUrl ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> <?= esc($backLabel) ?>
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold px-3 py-1.5 rounded-full <?= status_badge_class($pengajuan['status']) ?>">
                <?= esc($pengajuan['status']) ?>
            </span>
            <a href="<?= base_url('analis/mak/cetak/' . hid_encode((int) $pengajuan['id'])) ?>" target="_blank"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-1.5 rounded-lg">
                <i class="fa-solid fa-print mr-1"></i> Cetak MAK
            </a>
            <?php if ($pengajuan['status'] === 'APPROVED'): ?>
                <?php if (session('role') === 'admin'): ?>
                <a href="<?= base_url('sppk/form/' . hid_encode((int) $pengajuan['id'])) ?>"
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-1.5 rounded-lg">
                    <i class="fa-solid fa-file-signature mr-1"></i> Cetak SPPK
                </a>
                <?php elseif (in_array(session('role'), ['pimpinan', 'pejabat'], true)): ?>
                    <?php if (! empty($sppk)): ?>
                    <a href="<?= base_url('sppk/cetak/' . hid_encode((int) $pengajuan['id'])) ?>" target="_blank"
                       class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-1.5 rounded-lg">
                        <i class="fa-solid fa-file-signature mr-1"></i> Lihat SPPK
                    </a>
                    <?php else: ?>
                    <span class="text-xs text-gray-400 italic px-1">SPPK belum dibuat admin</span>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($canDecide): ?>
                <?php if (! $pin_exists): ?>
                <span class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i> Set PIN dulu di <a href="<?= base_url('profil') ?>" class="underline">Profil</a>
                </span>
                <?php else: ?>
                <button onclick="openModal('modalApprove')" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-1.5 rounded-lg">
                    <i class="fa-solid fa-circle-check mr-1"></i> Approve
                </button>
                <button onclick="openModal('modalReject')" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-1.5 rounded-lg">
                    <i class="fa-solid fa-circle-xmark mr-1"></i> Reject
                </button>
                <button onclick="openModal('modalReturn')" class="bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Return
                </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Shortcut Kelengkapan Analisa -->
    <?php
        $l1ok  = $keuangan  !== null;
        $l2ok  = $kunjungan !== null;
        $agOk  = ! empty($agunanList);
        $makOk = ! empty($mak['rekomendasi_analis']);
    ?>
    <div class="bg-gradient-to-r from-primary-50 to-blue-50 border border-primary-100 rounded-xl p-4">
        <p class="text-xs font-bold text-primary-700 uppercase tracking-wider mb-3">Kelengkapan Analisa</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <a href="<?= base_url('analis/keuangan/' . hid_encode((int)$pengajuan['id'])) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition
                  <?= $l1ok ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-calculator <?= $l1ok ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Lembar 1</p>
                    <p class="text-[10px] <?= $l1ok ? 'text-green-600 font-semibold' : 'text-gray-400' ?>"><?= $l1ok ? '✓ Sudah diisi' : 'Belum diisi' ?></p>
                </div>
                <?php if ($l1ok): ?><i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i><?php endif; ?>
            </a>
            <a href="<?= base_url('analis/kunjungan/' . hid_encode((int)$pengajuan['id'])) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition
                  <?= $l2ok ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-map-location-dot <?= $l2ok ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Lembar 2</p>
                    <p class="text-[10px] <?= $l2ok ? 'text-green-600 font-semibold' : 'text-gray-400' ?>"><?= $l2ok ? '✓ Sudah diisi' : 'Belum diisi' ?></p>
                </div>
                <?php if ($l2ok): ?><i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i><?php endif; ?>
            </a>
            <a href="<?= base_url('analis/agunan/' . hid_encode((int)$pengajuan['id'])) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition
                  <?= $agOk ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-building <?= $agOk ? 'text-green-500' : 'text-gray-400' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Agunan</p>
                    <p class="text-[10px] <?= $agOk ? 'text-green-600 font-semibold' : 'text-gray-400' ?>"><?= $agOk ? '✓ Sudah diisi' : 'Belum diisi' ?></p>
                </div>
                <?php if ($agOk): ?><i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i><?php endif; ?>
            </a>
            <a href="<?= base_url('analis/mak/' . hid_encode((int)$pengajuan['id'])) ?>" class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition
                  <?= $makOk ? 'bg-emerald-50 border-emerald-300 hover:bg-emerald-100' : 'bg-white border-gray-200 hover:bg-gray-50' ?>">
                <i class="fa-solid fa-file-contract <?= $makOk ? 'text-emerald-500' : 'text-gray-400' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">MAK</p>
                    <p class="text-[10px] <?= $makOk ? 'text-emerald-600 font-semibold' : 'text-gray-400' ?>"><?= $makOk ? '✓ Sudah diisi' : 'Belum diisi' ?></p>
                </div>
                <?php if ($makOk): ?><i class="fa-solid fa-circle-check text-emerald-500 text-sm flex-shrink-0"></i><?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Data Debitur (sesuai pengajuan) -->
    <?php $snap = $debitur_snapshot ?? null; ?>
    <?php if ($snap): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-start justify-between mb-3 gap-3">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Data Debitur</h3>
            <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-1 rounded-lg flex-shrink-0">
                <i class="fa-solid fa-clock-rotate-left mr-1"></i>Snapshot saat pengajuan dibuat/edit
            </span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">Nama Lengkap</span><span class="font-medium"><?= esc($snap['nama_lengkap'] ?? '—') ?></span></div>
            <div><span class="text-xs text-gray-500 block">NIK</span><span class="font-mono"><?= esc($snap['nik'] ?? $pengajuan['nik'] ?? '—') ?></span></div>
            <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($snap['no_hp'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">No. Telepon</span><?= esc($snap['no_telp'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Jenis Kelamin</span><?= ($snap['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($snap['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Tempat / Tgl Lahir</span><?= esc(($snap['tempat_lahir'] ?? '—') . ', ' . ($snap['tanggal_lahir'] ?? '')) ?></div>
            <div><span class="text-xs text-gray-500 block">Status Perkawinan</span><?= esc($snap['status_perkawinan'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Pendidikan</span><?= esc($snap['pendidikan'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Nama Ibu Kandung</span><?= esc($snap['nama_ibu'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Status Tempat Tinggal</span><?= esc($snap['status_tempat_tinggal'] ?? '—') ?></div>
            <div class="md:col-span-3"><span class="text-xs text-gray-500 block">Alamat</span><?= esc($snap['alamat'] ?? '—') ?></div>
        </div>

        <?php if (! empty($snap['pasangan'])): ?>
        <div class="mt-5 pt-4 border-t border-gray-100">
            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wider mb-3">Data Pasangan</p>
            <div class="space-y-3">
                <?php foreach ($snap['pasangan'] as $p): ?>
                <div class="border border-gray-100 rounded-lg p-3 grid grid-cols-2 md:grid-cols-3 gap-2 text-sm">
                    <div><span class="text-xs text-gray-500 block">Nama</span><?= esc($p['nama'] ?? '—') ?></div>
                    <div><span class="text-xs text-gray-500 block">NIK</span><span class="font-mono"><?= esc($p['nik_pasangan'] ?? '—') ?></span></div>
                    <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($p['no_hp'] ?? '—') ?></div>
                    <div><span class="text-xs text-gray-500 block">Tempat/Tgl Lahir</span><?= esc(($p['tempat_lahir'] ?? '—') . ', ' . ($p['tanggal_lahir'] ?? '')) ?></div>
                    <div class="md:col-span-2"><span class="text-xs text-gray-500 block">Alamat</span><?= esc($p['alamat'] ?? '—') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Data Pengajuan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Data Pengajuan</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">No. Aplikasi</span><b class="font-mono"><?= esc($pengajuan['no_aplikasi'] ?? '—') ?></b></div>
            <?php if (! $snap): ?>
            <div><span class="text-xs text-gray-500 block">Debitur</span><?= esc($pengajuan['debitur_nama'] ?? '—') ?></div>
            <?php endif; ?>
            <div><span class="text-xs text-gray-500 block">Cabang</span><?= esc($pengajuan['kode_cabang'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Produk</span><?= esc($pengajuan['produk_kode'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Plafond Diajukan</span><b class="font-mono"><?= rp((int) ($pengajuan['plafond_diajukan'] ?? 0)) ?></b></div>
            <div><span class="text-xs text-gray-500 block">Tenor</span><?= (int) ($pengajuan['tenor_bulan'] ?? 0) ?> bulan</div>
            <div><span class="text-xs text-gray-500 block">Tujuan</span><?= esc($pengajuan['tujuan_kredit'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Submitted ke Pimpinan</span><?= esc($mak['submitted_at'] ?? '—') ?></div>
        </div>
    </div>

    <!-- Asesmen Installment Angsuran -->
    <?php $asesmen = $asesmen ?? []; ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Asesmen Installment Angsuran</h3>
            <span class="text-xs text-gray-500">Angsuran berjalan di lembaga lain</span>
        </div>
        <?php if (empty($asesmen)): ?>
        <p class="text-sm text-gray-400 italic">Belum ada data asesmen installment.</p>
        <?php else: ?>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">Lembaga</th>
                    <th class="px-3 py-2 text-right">Nominal Angsuran</th>
                    <th class="px-3 py-2 text-left">Tanggal Angsuran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($asesmen as $a): ?>
                <tr>
                    <td class="px-3 py-2 text-gray-700"><?= esc($a['lembaga'] ?: '—') ?></td>
                    <td class="px-3 py-2 text-right font-mono">Rp <?= number_format((int) $a['nominal_angsuran'], 0, ',', '.') ?></td>
                    <td class="px-3 py-2 text-gray-500 text-xs"><?= esc($a['tgl_jatuh_tempo'] ?: '—') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="border-t border-gray-200">
                <tr>
                    <td class="px-3 py-2 text-xs font-semibold text-gray-600 uppercase tracking-wider">Total Angsuran Berjalan</td>
                    <td class="px-3 py-2 text-right font-mono font-bold text-primary-700">Rp <?= number_format(array_sum(array_column($asesmen, 'nominal_angsuran')), 0, ',', '.') ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
    </div>

    <!-- Kontak Darurat -->
    <?php $ec = $pengajuan['emergency_contact'] ?? null; ?>
    <?php if ($ec): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Kontak Darurat</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">Nama</span><?= esc($ec['nama']) ?></div>
            <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($ec['no_hp']) ?></div>
            <div><span class="text-xs text-gray-500 block">Hubungan</span><?= esc($ec['hubungan']) ?></div>
            <div><span class="text-xs text-gray-500 block">Alamat</span><?= esc($ec['alamat'] ?? '—') ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Dokumen Pendukung -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Dokumen Pendukung</h3>
        <?php $dokumen = $pengajuan['dokumen'] ?? []; ?>
        <?php if (empty($dokumen)): ?>
            <p class="text-sm text-gray-400 italic">Tidak ada dokumen.</p>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            <?php foreach ($dokumen as $d): ?>
            <?php
                $mime       = $d['mime_type'] ?? '';
                $isGambar   = str_starts_with($mime, 'image/');
                $isPdf      = $mime === 'application/pdf';
                $previewUrl = base_url('dokumen/preview/' . hid_encode((int)$d['id']));
                $previewAttr = 'data-preview-url="' . $previewUrl . '" data-preview-type="' . ($isPdf ? 'pdf' : 'image') . '" data-preview-name="' . esc($d['file_name'], 'attr') . '"';
            ?>
            <div class="flex items-center gap-2 p-3 border border-gray-200 rounded-lg bg-gray-50 text-sm">
                <?php if ($isGambar): ?>
                <img src="<?= $previewUrl ?>" alt="<?= esc($d['file_name']) ?>" loading="lazy" <?= $previewAttr ?>
                     class="w-10 h-10 object-cover rounded border border-gray-200 flex-shrink-0 cursor-pointer hover:opacity-80">
                <?php elseif ($isPdf): ?>
                <button type="button" <?= $previewAttr ?> title="Preview"
                        class="w-10 h-10 rounded border border-gray-200 bg-red-50 text-red-500 hover:bg-red-100 flex-shrink-0">
                    <i class="fa-solid fa-file-pdf"></i>
                </button>
                <?php else: ?>
                <span class="inline-flex items-center justify-center w-10 h-10 rounded border border-gray-200 bg-white text-gray-400 flex-shrink-0"><i class="fa-solid fa-file-lines"></i></span>
                <?php endif; ?>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-700 text-xs uppercase"><?= esc(str_replace('_', ' ', $d['jenis_dokumen'])) ?></p>
                    <p class="text-gray-500 truncate text-xs"><?= esc($d['file_name']) ?></p>
                </div>
                <?php if ($isGambar || $isPdf): ?>
                <button type="button" <?= $previewAttr ?> class="text-gray-400 hover:text-primary-600 flex-shrink-0" title="Preview">
                    <i class="fa-solid fa-eye text-xs"></i>
                </button>
                <?php endif; ?>
                <a href="<?= base_url('dokumen/view/' . hid_encode((int)$d['id'])) ?>" class="text-primary-500 hover:text-primary-700 flex-shrink-0" title="Download">
                    <i class="fa-solid fa-download text-xs"></i>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Status -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Riwayat Status</h3>
        <?php if (empty($history)): ?>
            <p class="text-sm text-gray-400 italic">Belum ada riwayat.</p>
        <?php else: ?>
        <ol class="relative border-l border-gray-200 ml-3 space-y-4">
            <?php foreach ($history as $h): ?>
            <li class="ml-4">
                <span class="absolute -left-1.5 w-3 h-3 bg-primary-500 rounded-full mt-1.5"></span>
                <p class="text-xs text-gray-500"><?= esc($h['changed_at']) ?> · <?= esc($h['changed_by_name'] ?? 'sistem') ?></p>
                <p class="text-sm mt-0.5">
                    <?php if ($h['status_from']): ?>
                    <span class="font-mono text-xs px-1.5 py-0.5 rounded bg-gray-100"><?= esc($h['status_from']) ?></span>
                    <i class="fa-solid fa-arrow-right text-gray-400 mx-1 text-xs"></i>
                    <?php endif; ?>
                    <span class="font-mono text-xs px-1.5 py-0.5 rounded <?= status_badge_class($h['status_to']) ?>"><?= esc($h['status_to']) ?></span>
                </p>
                <?php if (! empty($h['catatan'])): ?>
                <p class="text-xs text-gray-600 italic mt-0.5"><?= esc($h['catatan']) ?></p>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </div>

    <!-- Riwayat Keputusan Pimpinan -->
    <?php if (! empty($keputusan_history)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Riwayat Keputusan</h3>
        <div class="space-y-2">
            <?php foreach ($keputusan_history as $kp): ?>
            <div class="border border-gray-100 rounded-lg p-3 text-sm">
                <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full
                            <?= match($kp['keputusan']) {
                                'APPROVED' => 'bg-green-100 text-green-700',
                                'REJECTED' => 'bg-red-100 text-red-700',
                                'RETURN'   => 'bg-amber-100 text-amber-700',
                                default    => 'bg-gray-100 text-gray-600',
                            } ?>"><?= esc($kp['keputusan']) ?></span>
                        <span class="text-xs text-gray-500"><?= esc($kp['pimpinan_nama'] ?? '—') ?></span>
                    </div>
                    <span class="text-xs text-gray-400"><?= esc($kp['tgl_keputusan']) ?></span>
                </div>
                <?php if ((int) $kp['nominal_disetujui'] > 0): ?>
                <p class="text-xs">Nominal Disetujui: <b class="font-mono"><?= rp((int) $kp['nominal_disetujui']) ?></b></p>
                <?php endif; ?>
                <?php if (! empty($kp['alasan'])): ?>
                <p class="text-xs text-gray-600 italic mt-1">"<?= esc($kp['alasan']) ?>"</p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ════ MODAL APPROVE ════ -->
<?php if ($canDecide && $pin_exists): ?>
<div id="modalApprove" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-1">Setujui Pengajuan</h3>
        <p class="text-xs text-gray-500 mb-4">Tanda tangan digital dengan PIN Anda. Plafond rekomendasi Analis: <b class="font-mono"><?= rp($plafondRek) ?></b></p>
        <form action="<?= base_url('pimpinan/antrian/approve/' . hid_encode((int)$pengajuan['id'])) ?>" method="post">
            <?= csrf_field() ?>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nominal Disetujui (Rp) <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">Rp</span>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#nominal_disetujui"
                               value="<?= $plafondRek ?>" placeholder="0"
                               class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm font-mono focus:border-primary-500">
                        <input type="hidden" name="nominal_disetujui" id="nominal_disetujui" value="<?= $plafondRek ?>">
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Maksimal: <?= rp($plafondRek) ?> (sesuai rekomendasi Analis)</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Catatan Tambahan</label>
                    <textarea name="catatan_tambahan" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">PIN Tanda Tangan (6 digit) <span class="text-red-500">*</span></label>
                    <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autocomplete="off"
                           class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm tracking-widest font-mono focus:border-primary-500">
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-5">
                <button type="button" onclick="closeModal('modalApprove')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    <i class="fa-solid fa-circle-check mr-1"></i> Setujui
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ════ MODAL REJECT ════ -->
<div id="modalReject" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-1">Tolak Pengajuan</h3>
        <p class="text-xs text-gray-500 mb-4">Penolakan bersifat final. Wajib cantumkan alasan.</p>
        <form action="<?= base_url('pimpinan/antrian/reject/' . hid_encode((int)$pengajuan['id'])) ?>" method="post">
            <?= csrf_field() ?>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                    <textarea name="alasan" rows="4" required minlength="10" placeholder="Tuliskan alasan penolakan secara jelas..."
                              class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-red-500"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">PIN Tanda Tangan (6 digit) <span class="text-red-500">*</span></label>
                    <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autocomplete="off"
                           class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm tracking-widest font-mono focus:border-red-500">
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-5">
                <button type="button" onclick="closeModal('modalReject')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    <i class="fa-solid fa-circle-xmark mr-1"></i> Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ════ MODAL RETURN ════ -->
<div id="modalReturn" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-1">Kembalikan ke Analis</h3>
        <p class="text-xs text-gray-500 mb-4">Pengajuan akan kembali ke Analis untuk direvisi. Tidak perlu PIN.</p>
        <form action="<?= base_url('pimpinan/antrian/return/' . hid_encode((int)$pengajuan['id'])) ?>" method="post">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Catatan untuk Analis <span class="text-red-500">*</span></label>
                <textarea name="catatan" rows="4" required minlength="10" placeholder="Apa yang perlu diperbaiki/dilengkapi oleh Analis..."
                          class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-amber-500"></textarea>
            </div>
            <div class="flex justify-end gap-2 mt-5">
                <button type="button" onclick="closeModal('modalReturn')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Kembalikan
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal preview dokumen -->
<div id="dokPreviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-gray-100">
            <p id="dokPreviewTitle" class="text-sm font-semibold text-gray-800 truncate">Preview Dokumen</p>
            <button type="button" id="dokPreviewClose" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-lg hover:bg-gray-100"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-4 bg-gray-50">
            <img id="dokPreviewImg" src="" alt="" class="hidden max-h-[75vh] w-auto mx-auto rounded">
            <iframe id="dokPreviewFrame" src="" title="Preview PDF" class="hidden w-full h-[75vh] rounded bg-white"></iframe>
        </div>
        <div class="flex justify-end gap-2 px-5 py-3 border-t border-gray-100">
            <a id="dokPreviewDownload" href="#" class="px-4 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200"><i class="fa-solid fa-download mr-1"></i> Unduh</a>
            <button type="button" class="px-4 py-2 text-sm bg-primary-600 hover:bg-primary-700 text-white rounded-lg" id="dokPreviewCloseBtn">Tutup</button>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

// ── Modal preview dokumen (gambar & PDF) ────────────────────────
(function () {
    const modal = document.getElementById('dokPreviewModal');
    if (!modal) return;
    const title = document.getElementById('dokPreviewTitle');
    const img   = document.getElementById('dokPreviewImg');
    const frame = document.getElementById('dokPreviewFrame');
    const dl    = document.getElementById('dokPreviewDownload');

    function open(url, type, name) {
        title.textContent = name || 'Preview Dokumen';
        dl.href = url;
        const gambar = type === 'image';
        img.src   = gambar ? url : '';
        frame.src = gambar ? '' : url;
        img.classList.toggle('hidden', !gambar);
        frame.classList.toggle('hidden', gambar);
        modal.classList.remove('hidden');
    }
    function close() {
        modal.classList.add('hidden');
        // Kosongkan src agar PDF/gambar berhenti dimuat di background.
        img.src = ''; frame.src = '';
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-preview-url]');
        if (trigger) {
            open(trigger.dataset.previewUrl, trigger.dataset.previewType, trigger.dataset.previewName);
            return;
        }
        if (e.target === modal || e.target.closest('#dokPreviewClose, #dokPreviewCloseBtn')) close();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
})();
</script>
<?= $this->endSection() ?>
