<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-4">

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
        <div>
            <a href="<?= base_url('sales/prospek') ?>" class="text-sm text-gray-500 hover:text-primary-600"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali</a>
            <h2 class="text-lg font-bold text-gray-800 mt-1"><?= esc($pengajuan['no_aplikasi'] ?? '— belum dikirim —') ?></h2>
            <p class="text-xs text-gray-500">Dibuat <?= esc($pengajuan['created_at']) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold px-3 py-1 rounded-full <?= status_badge_class($pengajuan['status']) ?>"><?= esc($pengajuan['status']) ?></span>
            <?php if (in_array($pengajuan['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)): ?>
                <a href="<?= base_url('sales/prospek/edit/' . hid_encode((int)$pengajuan['id'])) ?>" class="bg-blue-100 hover:bg-blue-200 text-blue-700 text-sm font-medium px-3 py-1.5 rounded-lg"><i class="fa-solid fa-pen mr-1"></i> Edit</a>
            <?php endif; ?>
            <?php if (in_array($pengajuan['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)): ?>
                <form action="<?= base_url('sales/prospek/submit/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" onsubmit="return confirm('Kirim pengajuan ke Analis Kredit? Pastikan semua dokumen wajib sudah diupload.')">
                    <?= csrf_field() ?>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-3 py-1.5 rounded-lg"><i class="fa-solid fa-paper-plane mr-1"></i> Kirim ke Analis</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND', 'RECOMMENDED', 'APPROVED', 'REJECTED'], true)): ?>
    <?php
        $l1ok     = $summary['lembar1_ok'] ?? false;
        $l2ok     = $summary['lembar2_ok'] ?? false;
        $agunanOk = $summary['agunan_ok']  ?? false;
        $makOk    = ! empty($summary['mak']['rekomendasi_analis']);
    ?>
    <!-- Hasil Analisa (read-only untuk Sales) -->
    <div class="bg-gradient-to-r from-primary-50 to-blue-50 border border-primary-100 rounded-xl p-4">
        <p class="text-xs font-bold text-primary-700 uppercase tracking-wider mb-3">Hasil Analisa</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
            <a href="<?= base_url('analis/keuangan/' . hid_encode((int)$pengajuan['id'])) ?>"
               class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition group relative
                      <?= $l1ok ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-primary-200 hover:bg-primary-50 hover:border-primary-400' ?>">
                <i class="fa-solid fa-calculator <?= $l1ok ? 'text-green-500' : 'text-primary-500 group-hover:text-primary-700' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Lembar 1</p>
                    <p class="text-[10px] <?= $l1ok ? 'text-green-600 font-semibold' : 'text-gray-500' ?>"><?= $l1ok ? '✓ Sudah diisi' : 'Analisa Keuangan' ?></p>
                </div>
                <?php if ($l1ok): ?>
                <i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i>
                <?php endif; ?>
            </a>
            <a href="<?= base_url('analis/kunjungan/' . hid_encode((int)$pengajuan['id'])) ?>"
               class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition group relative
                      <?= $l2ok ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-primary-200 hover:bg-primary-50 hover:border-primary-400' ?>">
                <i class="fa-solid fa-map-location-dot <?= $l2ok ? 'text-green-500' : 'text-primary-500 group-hover:text-primary-700' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Lembar 2</p>
                    <p class="text-[10px] <?= $l2ok ? 'text-green-600 font-semibold' : 'text-gray-500' ?>"><?= $l2ok ? '✓ Sudah diisi' : 'Kunjungan & Profil' ?></p>
                </div>
                <?php if ($l2ok): ?>
                <i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i>
                <?php endif; ?>
            </a>
            <a href="<?= base_url('analis/agunan/' . hid_encode((int)$pengajuan['id'])) ?>"
               class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition group relative
                      <?= $agunanOk ? 'bg-green-50 border-green-300 hover:bg-green-100' : 'bg-white border-primary-200 hover:bg-primary-50 hover:border-primary-400' ?>">
                <i class="fa-solid fa-building <?= $agunanOk ? 'text-green-500' : 'text-primary-500 group-hover:text-primary-700' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">Agunan</p>
                    <p class="text-[10px] <?= $agunanOk ? 'text-green-600 font-semibold' : 'text-gray-500' ?>"><?= $agunanOk ? '✓ Sudah diisi' : 'Taksasi & LTV' ?></p>
                </div>
                <?php if ($agunanOk): ?>
                <i class="fa-solid fa-circle-check text-green-500 text-sm flex-shrink-0"></i>
                <?php endif; ?>
            </a>
            <a href="<?= base_url('analis/mak/' . hid_encode((int)$pengajuan['id'])) ?>"
               class="flex items-center gap-2 px-3 py-2.5 border rounded-lg transition group relative
                      <?= $makOk ? 'bg-emerald-50 border-emerald-300 hover:bg-emerald-100' : 'bg-white border-primary-200 hover:bg-primary-50 hover:border-primary-400' ?>">
                <i class="fa-solid fa-file-contract <?= $makOk ? 'text-emerald-500' : 'text-primary-500 group-hover:text-primary-700' ?>"></i>
                <div class="flex-1">
                    <p class="text-xs font-semibold text-gray-700">MAK</p>
                    <p class="text-[10px] <?= $makOk ? 'text-emerald-600 font-semibold' : 'text-gray-500' ?>"><?= $makOk ? '✓ Sudah diisi' : 'Rekomendasi' ?></p>
                </div>
                <?php if ($makOk): ?>
                <i class="fa-solid fa-circle-check text-emerald-500 text-sm flex-shrink-0"></i>
                <?php endif; ?>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Data Debitur (snapshot) -->
    <?php $snap = $debitur_snapshot ?? null; ?>
    <?php
        $wilayahNama = $wilayahNama ?? [];
        // Hitung usia dari tanggal lahir snapshot.
        $usiaText = '—';
        if ($snap && ! empty($snap['tanggal_lahir'])) {
            try {
                $lahir = new DateTime($snap['tanggal_lahir']);
                $today = new DateTime('today');
                // Tanggal lahir di masa depan = data salah, jangan tampilkan "0 tahun".
                $usiaText = $lahir <= $today ? $lahir->diff($today)->y . ' tahun' : '—';
            } catch (Exception $e) {
                $usiaText = '—';
            }
        }
        // Render satu blok alamat (KTP / domisili) sebagai grid read-only.
        $renderAlamatView = function (string $prefix, string $judul) use ($snap, $wilayahNama) {
            $nama = function (string $f) use ($snap, $wilayahNama, $prefix) {
                $code = $snap[$prefix . '_' . $f] ?? '';
                return $code === '' ? '—' : esc($wilayahNama[$code] ?? $code);
            };
            $teks = fn (string $f) => ($snap[$prefix . '_' . $f] ?? '') === '' ? '—' : esc($snap[$prefix . '_' . $f]);
    ?>
        <div>
            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wider mb-3"><?= esc($judul) ?></p>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
                <div><span class="text-xs text-gray-500 block">Provinsi</span><?= $nama('provinsi') ?></div>
                <div><span class="text-xs text-gray-500 block">Kota / Kabupaten</span><?= $nama('kota') ?></div>
                <div><span class="text-xs text-gray-500 block">Kecamatan</span><?= $nama('kecamatan') ?></div>
                <div><span class="text-xs text-gray-500 block">Kelurahan / Desa</span><?= $nama('kelurahan') ?></div>
                <div><span class="text-xs text-gray-500 block">Kode Pos</span><?= $teks('kodepos') ?></div>
                <div class="md:col-span-3"><span class="text-xs text-gray-500 block">Jalan / Perumahan / RT-RW</span><?= $teks('jalan') ?></div>
            </div>
        </div>
    <?php }; ?>
    <?php if ($snap): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-start justify-between mb-4 gap-3">
            <h3 class="text-base font-semibold text-gray-800">Data Debitur</h3>
            <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-1 rounded-lg flex-shrink-0">
                <i class="fa-solid fa-clock-rotate-left mr-1"></i>Snapshot saat pengajuan dibuat/edit
            </span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">Nama Lengkap</span><a href="<?= base_url('sales/pipeline/view/' . hid_encode((int)$pengajuan['debitur_id'])) ?>" class="font-medium text-primary-600 hover:underline"><?= esc($snap['nama_lengkap'] ?? '—') ?></a></div>
            <div><span class="text-xs text-gray-500 block">NIK</span><span class="font-mono"><?= esc($snap['nik'] ?? $pengajuan['nik']) ?></span></div>
            <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($snap['no_hp'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">No. Telepon</span><?= esc($snap['no_telp'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Jenis Kelamin</span><?= ($snap['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($snap['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Tempat / Tgl Lahir</span><?= esc(($snap['tempat_lahir'] ?? '—') . ', ' . ($snap['tanggal_lahir'] ?? '')) ?></div>
            <div><span class="text-xs text-gray-500 block">Usia</span><?= esc($usiaText) ?></div>
            <div><span class="text-xs text-gray-500 block">Status Perkawinan</span><?= esc($snap['status_perkawinan'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Pendidikan</span><?= esc($snap['pendidikan'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Nama Ibu Kandung</span><?= esc($snap['nama_ibu'] ?? '—') ?></div>
            <div><span class="text-xs text-gray-500 block">Status Tempat Tinggal</span><?= esc($snap['status_tempat_tinggal'] ?? '—') ?></div>
            <div class="md:col-span-3"><span class="text-xs text-gray-500 block">Alamat</span><?= esc($snap['alamat'] ?? '—') ?></div>
        </div>

        <div class="mt-5 pt-4 border-t border-gray-100 space-y-5">
            <?php $renderAlamatView('ktp', 'Alamat Sesuai KTP'); ?>
            <?php $renderAlamatView('dom', 'Alamat Tinggal / Domisili'); ?>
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

    <!-- Detail Pengajuan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Detail Pengajuan</h3>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
            <?php if (! $snap): ?>
            <div><span class="text-xs text-gray-500 block">Debitur</span><a href="<?= base_url('sales/pipeline/view/' . hid_encode((int)$pengajuan['debitur_id'])) ?>" class="font-medium text-primary-600 hover:underline"><?= esc($pengajuan['debitur_nama']) ?></a></div>
            <div><span class="text-xs text-gray-500 block">NIK</span><span class="font-mono"><?= esc($pengajuan['nik']) ?></span></div>
            <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($pengajuan['debitur_hp']) ?></div>
            <?php endif; ?>
            <div><span class="text-xs text-gray-500 block">Cabang</span><?= esc($pengajuan['kode_cabang']) ?> — <?= esc($pengajuan['nama_cabang']) ?></div>
            <div><span class="text-xs text-gray-500 block">Produk</span><?= esc($pengajuan['produk_kode']) ?> — <?= esc($pengajuan['produk_nama']) ?></div>
            <div><span class="text-xs text-gray-500 block">Tujuan</span><?= esc($pengajuan['tujuan_kredit']) ?></div>
            <div><span class="text-xs text-gray-500 block">Plafond Diajukan</span><span class="font-mono font-semibold">Rp <?= number_format((int) $pengajuan['plafond_diajukan'], 0, ',', '.') ?></span></div>
            <div><span class="text-xs text-gray-500 block">Tenor</span><?= (int) $pengajuan['tenor_bulan'] ?> bulan</div>
            <div><span class="text-xs text-gray-500 block">Submitted</span><?= esc($pengajuan['submitted_at'] ?? '—') ?></div>
            <div class="md:col-span-3"><span class="text-xs text-gray-500 block">Narasi Tujuan</span><?= esc($pengajuan['narasi_tujuan'] ?? '—') ?></div>
        </div>
    </div>

    <!-- Asesmen Installment Angsuran -->
    <?php $asesmen = $asesmen ?? []; ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-gray-800">Asesmen Installment Angsuran</h3>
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

    <!-- Emergency Contact -->
    <?php $ec = $pengajuan['emergency_contact'] ?? null; ?>
    <?php if ($ec): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Kontak Darurat</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><span class="text-xs text-gray-500 block">Nama</span><?= esc($ec['nama']) ?></div>
            <div><span class="text-xs text-gray-500 block">No. HP</span><?= esc($ec['no_hp']) ?></div>
            <div><span class="text-xs text-gray-500 block">Hubungan</span><?= esc($ec['hubungan']) ?><?= ($ec['hubungan'] === 'Lainnya' && ! empty($ec['hubungan_detail'])) ? ' — ' . esc($ec['hubungan_detail']) : '' ?></div>
            <div><span class="text-xs text-gray-500 block">Alamat</span><?= esc($ec['alamat'] ?? '—') ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Dokumen Upload -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-gray-800">Dokumen Pendukung</h3>
            <?php
                $jenis = array_column($pengajuan['dokumen'] ?? [], 'jenis_dokumen');
                $wajib = ['ktp' => 'KTP', 'kk' => 'KK', 'dokumen_usaha' => 'Dokumen Usaha', 'dokumen_agunan' => 'Dokumen Agunan'];
            ?>
            <span class="text-xs text-gray-500"><?= count(array_intersect(array_keys($wajib), $jenis)) ?>/4 dokumen wajib</span>
        </div>

        <!-- Status checklist -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4">
            <?php foreach ($wajib as $kode => $label): ?>
                <?php $ada = in_array($kode, $jenis, true); ?>
                <div class="px-3 py-2 rounded-lg border <?= $ada ? 'border-green-200 bg-green-50 text-green-700' : 'border-gray-200 bg-gray-50 text-gray-500' ?> text-xs flex items-center gap-2">
                    <i class="fa-solid <?= $ada ? 'fa-circle-check' : 'fa-circle' ?>"></i>
                    <?= $label ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
            $maxKb    = (int) ($dokumenMaxKb ?? 2048);
            $targetKb = (int) ($dokumenTargetKb ?? 1024);
            // Ukuran file: KB di bawah 1 MB, MB di atasnya.
            $fmtSize  = fn (int $bytes) => $bytes >= 1048576
                ? number_format($bytes / 1048576, 1) . ' MB'
                : number_format($bytes / 1024, 1) . ' KB';
        ?>
        <?php if (in_array($pengajuan['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)): ?>
        <form action="<?= base_url('sales/prospek/upload/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" enctype="multipart/form-data" class="mb-4 p-3 bg-gray-50 rounded-lg space-y-2">
            <?= csrf_field() ?>
            <div class="flex flex-col sm:flex-row gap-2">
                <select name="jenis_dokumen" required class="px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                    <option value="ktp">KTP</option>
                    <option value="kk">KK</option>
                    <option value="dokumen_usaha">Dokumen Usaha</option>
                    <option value="dokumen_agunan">Dokumen Agunan</option>
                    <option value="lainnya">Lainnya</option>
                </select>
                <input type="file" name="file" required accept=".jpg,.jpeg,.png,.pdf"
                       data-compress data-max-kb="<?= $maxKb ?>" data-target-kb="<?= $targetKb ?>" data-max-dimension="1600"
                       class="flex-1 px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-4 py-2 rounded-lg"><i class="fa-solid fa-upload mr-1"></i> Upload</button>
            </div>
            <p class="text-xs text-gray-500">
                Maks <?= number_format($maxKb / 1024, 1) ?> MB · JPG/PNG/PDF · gambar dikompres otomatis di browser.
                <span data-compress-status class="ml-1 font-medium text-primary-600"></span>
            </p>
        </form>
        <?php endif; ?>

        <?php if (! empty($pengajuan['dokumen'])): ?>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="px-3 py-2 text-left w-14">Preview</th>
                    <th class="px-3 py-2 text-left">Jenis</th>
                    <th class="px-3 py-2 text-left">File</th>
                    <th class="px-3 py-2 text-right">Ukuran</th>
                    <th class="px-3 py-2 text-left">Tgl</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($pengajuan['dokumen'] as $d): ?>
                <?php
                    $mime       = $d['mime_type'] ?? '';
                    $isGambar   = str_starts_with($mime, 'image/');
                    $isPdf      = $mime === 'application/pdf';
                    $bisaLihat  = $isGambar || $isPdf;
                    $previewUrl = base_url('dokumen/preview/' . hid_encode((int)$d['id']));
                ?>
                <tr>
                    <td class="px-3 py-2">
                        <?php if ($isGambar): ?>
                        <img src="<?= $previewUrl ?>" alt="<?= esc($d['file_name']) ?>" loading="lazy"
                             class="w-10 h-10 object-cover rounded border border-gray-200 cursor-pointer hover:opacity-80"
                             data-preview-url="<?= $previewUrl ?>" data-preview-type="image" data-preview-name="<?= esc($d['file_name']) ?>">
                        <?php elseif ($isPdf): ?>
                        <button type="button" class="w-10 h-10 rounded border border-gray-200 bg-red-50 text-red-500 hover:bg-red-100"
                                data-preview-url="<?= $previewUrl ?>" data-preview-type="pdf" data-preview-name="<?= esc($d['file_name']) ?>">
                            <i class="fa-solid fa-file-pdf"></i>
                        </button>
                        <?php else: ?>
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded border border-gray-200 bg-gray-50 text-gray-400"><i class="fa-solid fa-file"></i></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 uppercase text-xs font-semibold text-gray-700"><?= esc(str_replace('_', ' ', $d['jenis_dokumen'])) ?></td>
                    <td class="px-3 py-2 text-gray-700"><?= esc($d['file_name']) ?></td>
                    <td class="px-3 py-2 text-right text-gray-500 text-xs"><?= $fmtSize((int) $d['file_size']) ?></td>
                    <td class="px-3 py-2 text-gray-500 text-xs"><?= esc($d['created_at']) ?></td>
                    <td class="px-3 py-2 text-right space-x-1">
                        <?php if ($bisaLihat): ?>
                        <button type="button" class="inline-block px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200"
                                data-preview-url="<?= $previewUrl ?>" data-preview-type="<?= $isPdf ? 'pdf' : 'image' ?>" data-preview-name="<?= esc($d['file_name']) ?>"><i class="fa-solid fa-eye"></i></button>
                        <?php endif; ?>
                        <a href="<?= base_url('dokumen/view/' . hid_encode((int)$d['id'])) ?>" class="inline-block px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200"><i class="fa-solid fa-download"></i></a>
                        <?php if (in_array($pengajuan['status'], ['DRAFT', 'PROSPEK', 'NEED_REVISION'], true)): ?>
                        <a href="<?= base_url('sales/prospek/dokumen-delete/' . hid_encode((int)$d['id'])) ?>" onclick="return confirm('Hapus dokumen ini?')" class="inline-block px-2 py-1 text-xs bg-red-50 text-red-600 rounded hover:bg-red-100"><i class="fa-solid fa-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-sm text-gray-400 italic">Belum ada dokumen diupload.</p>
        <?php endif; ?>
    </div>

    <!-- Status History -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Riwayat Status</h3>
        <?php if (empty($history)): ?>
            <p class="text-sm text-gray-400 italic">Belum ada perubahan status.</p>
        <?php else: ?>
        <ol class="relative border-l border-gray-200 ml-3 space-y-4">
            <?php foreach ($history as $h): ?>
            <li class="ml-4">
                <span class="absolute -left-1.5 w-3 h-3 bg-primary-500 rounded-full mt-1.5"></span>
                <p class="text-xs text-gray-500"><?= esc($h['changed_at']) ?> · oleh <?= esc($h['changed_by_name'] ?? 'sistem') ?></p>
                <p class="text-sm">
                    <span class="font-mono text-xs px-1.5 py-0.5 rounded bg-gray-100 <?= $h['status_from'] ? '' : 'hidden' ?>"><?= esc($h['status_from'] ?? '') ?></span>
                    <i class="fa-solid fa-arrow-right text-gray-400 mx-1 text-xs"></i>
                    <span class="font-mono text-xs px-1.5 py-0.5 rounded <?= status_badge_class($h['status_to']) ?>"><?= esc($h['status_to']) ?></span>
                </p>
                <?php if (! empty($h['catatan'])): ?>
                <p class="text-xs text-gray-600 italic mt-1"><?= esc($h['catatan']) ?></p>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </div>
</div>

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
<script src="<?= base_url('assets/custom/image-compress.js') ?>"></script>
<script>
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
