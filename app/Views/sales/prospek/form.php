<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 max-w-5xl mx-auto">

    <form action="<?= $pengajuan ? base_url('sales/prospek/update/' . hid_encode((int)$pengajuan['id'])) : base_url('sales/prospek/store') ?>" method="post" class="space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="debitur_id" value="<?= esc($debitur['id']) ?>">

        <!-- Data Debitur (lokal per pengajuan) -->
        <?php $snap = $debitur_snapshot ?? $debitur; ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Data Debitur</h2>
                    <p class="text-xs text-gray-500 mt-0.5">NIK: <span class="font-mono"><?= esc($debitur['nik']) ?></span></p>
                </div>
                <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-1 rounded-lg">
                    <i class="fa-solid fa-circle-info mr-1"></i>Perubahan di sini hanya berlaku untuk pengajuan ini, data master debitur tidak berubah.
                </span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_lengkap" value="<?= esc(old('nama_lengkap', $snap['nama_lengkap'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">No. HP <span class="text-red-500">*</span></label>
                    <input type="text" name="no_hp" value="<?= esc(old('no_hp', $snap['no_hp'] ?? '')) ?>" pattern="[0-9]{8,14}" minlength="8" maxlength="14" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">No. Telepon</label>
                    <input type="text" name="no_telp" value="<?= esc(old('no_telp', $snap['no_telp'] ?? '')) ?>" pattern="[0-9]{8,14}" minlength="8" maxlength="14" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Klasifikasi Debitur</label>
                    <select name="klasifikasi_debitur" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php foreach (['New Debitur', 'Eksisting Debitur', 'Repeat Debitur'] as $kd): ?>
                        <option value="<?= $kd ?>" <?= (old('klasifikasi_debitur', $snap['klasifikasi_debitur'] ?? '') === $kd) ? 'selected' : '' ?>><?= $kd ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Alamat <span class="text-red-500">*</span></label>
                    <textarea name="alamat" rows="2" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"><?= esc(old('alamat', $snap['alamat'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                    <select name="jenis_kelamin" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="L" <?= (old('jenis_kelamin', $snap['jenis_kelamin'] ?? '') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= (old('jenis_kelamin', $snap['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tempat Lahir <span class="text-red-500">*</span></label>
                    <input type="text" name="tempat_lahir" value="<?= esc(old('tempat_lahir', $snap['tempat_lahir'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Lahir <span class="text-red-500">*</span></label>
                    <input type="date" id="tanggalLahir" name="tanggal_lahir" value="<?= esc(old('tanggal_lahir', $snap['tanggal_lahir'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Usia</label>
                    <input type="text" id="usiaDisplay" readonly placeholder="—" class="w-full px-3 py-2 border border-gray-100 rounded-lg text-sm bg-gray-50 text-gray-700">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status Perkawinan</label>
                    <select name="status_perkawinan" id="statusPerkawinan" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <?php foreach (['Belum Kawin', 'Kawin', 'Cerai'] as $s): ?>
                        <option value="<?= $s ?>" <?= (old('status_perkawinan', $snap['status_perkawinan'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pendidikan</label>
                    <select name="pendidikan" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php foreach (['SD', 'SMP', 'SMA', 'D3', 'S1', 'S2', 'S3'] as $p): ?>
                        <option value="<?= $p ?>" <?= (old('pendidikan', $snap['pendidikan'] ?? '') === $p) ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Ibu Kandung</label>
                    <input type="text" name="nama_ibu" value="<?= esc(old('nama_ibu', $snap['nama_ibu'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status Tempat Tinggal</label>
                    <select name="status_tempat_tinggal" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Milik Sendiri', 'Sewa', 'Kontrak', 'Lainnya'] as $s): ?>
                        <option value="<?= $s ?>" <?= (old('status_tempat_tinggal', $snap['status_tempat_tinggal'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- ── Alamat (Wilayah) ── -->
        <?php
            $wilayahNama = $wilayahNama ?? [];
            // Render satu blok alamat (KTP / domisili) dengan dropdown berjenjang searchable.
            $renderAlamatBlok = function (string $prefix, string $judul) use ($snap, $provinsi, $wilayahNama) {
                $val = fn ($f) => esc(old($prefix . '_' . $f, $snap[$prefix . '_' . $f] ?? ''));
                $kotaCode = old($prefix . '_kota', $snap[$prefix . '_kota'] ?? '');
                $kecCode  = old($prefix . '_kecamatan', $snap[$prefix . '_kecamatan'] ?? '');
                $kelCode  = old($prefix . '_kelurahan', $snap[$prefix . '_kelurahan'] ?? '');
                $provCode = old($prefix . '_provinsi', $snap[$prefix . '_provinsi'] ?? '');
        ?>
        <div class="space-y-3 alamat-blok" data-prefix="<?= $prefix ?>">
            <h3 class="text-sm font-semibold text-gray-700"><?= esc($judul) ?></h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jalan / Perumahan / RT-RW</label>
                    <textarea name="<?= $prefix ?>_jalan" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"><?= $val('jalan') ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Provinsi</label>
                    <select name="<?= $prefix ?>_provinsi" id="<?= $prefix ?>_provinsi" data-role="provinsi" data-searchable class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih Provinsi —</option>
                        <?php foreach ($provinsi as $p): ?>
                        <option value="<?= esc($p['code']) ?>" <?= ($provCode === $p['code']) ? 'selected' : '' ?>><?= esc($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kota / Kabupaten</label>
                    <select name="<?= $prefix ?>_kota" id="<?= $prefix ?>_kota" data-role="kota" data-searchable data-selected="<?= esc($kotaCode) ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php if ($kotaCode !== ''): ?><option value="<?= esc($kotaCode) ?>" selected><?= esc($wilayahNama[$kotaCode] ?? $kotaCode) ?></option><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kecamatan</label>
                    <select name="<?= $prefix ?>_kecamatan" id="<?= $prefix ?>_kecamatan" data-role="kecamatan" data-searchable data-selected="<?= esc($kecCode) ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php if ($kecCode !== ''): ?><option value="<?= esc($kecCode) ?>" selected><?= esc($wilayahNama[$kecCode] ?? $kecCode) ?></option><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kelurahan / Desa</label>
                    <select name="<?= $prefix ?>_kelurahan" id="<?= $prefix ?>_kelurahan" data-role="kelurahan" data-searchable data-selected="<?= esc($kelCode) ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500">
                        <option value="">— Pilih —</option>
                        <?php if ($kelCode !== ''): ?><option value="<?= esc($kelCode) ?>" selected><?= esc($wilayahNama[$kelCode] ?? $kelCode) ?></option><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kode Pos</label>
                    <input type="text" name="<?= $prefix ?>_kodepos" value="<?= $val('kodepos') ?>" maxlength="5" pattern="[0-9]{5}" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                </div>
            </div>
        </div>
        <?php }; ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-5">
            <h2 class="text-base font-semibold text-gray-800">Alamat</h2>
            <?php $renderAlamatBlok('ktp', 'Alamat Sesuai KTP'); ?>
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                <input type="checkbox" id="samaDenganKtp" class="rounded border-gray-300">
                <label for="samaDenganKtp" class="text-xs text-gray-600">Alamat domisili sama dengan KTP</label>
            </div>
            <div id="domPreview" class="hidden rounded-lg border border-dashed border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                <span class="block text-xs font-semibold text-gray-500 mb-0.5">Alamat Tinggal / Domisili (mengikuti KTP)</span>
                <span class="dom-preview-text">—</span>
            </div>
            <?php $renderAlamatBlok('dom', 'Alamat Tinggal / Domisili'); ?>
        </div>

        <!-- Data Pasangan (muncul saat Kawin) -->
        <?php $snapPasangan = $snap['pasangan'] ?? []; ?>
        <div id="pasanganBox" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4 <?= (old('status_perkawinan', $snap['status_perkawinan'] ?? '') === 'Kawin') ? '' : 'hidden' ?>">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Data Pasangan</h2>
                    <p class="text-xs text-gray-500">Maks 2 pasangan. Hanya tampil saat status "Kawin".</p>
                </div>
                <button type="button" id="addPasanganBtn" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah
                </button>
            </div>
            <div id="pasanganList" class="space-y-3">
                <?php foreach ($snapPasangan as $i => $p): ?>
                <div class="pasangan-row border border-gray-200 rounded-lg p-3 grid grid-cols-1 md:grid-cols-3 gap-3 relative">
                    <button type="button" class="absolute top-2 right-2 text-red-500 hover:bg-red-50 w-6 h-6 rounded text-xs remove-pasangan"><i class="fa-solid fa-xmark"></i></button>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Pasangan</label>
                        <input type="text" name="pasangan[<?= $i ?>][nama]" value="<?= esc($p['nama'] ?? '') ?>" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">NIK Pasangan</label>
                        <input type="text" name="pasangan[<?= $i ?>][nik_pasangan]" value="<?= esc($p['nik_pasangan'] ?? '') ?>" maxlength="16" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">No. HP</label>
                        <input type="text" name="pasangan[<?= $i ?>][no_hp]" value="<?= esc($p['no_hp'] ?? '') ?>" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tempat Lahir</label>
                        <input type="text" name="pasangan[<?= $i ?>][tempat_lahir]" value="<?= esc($p['tempat_lahir'] ?? '') ?>" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tgl Lahir</label>
                        <input type="date" name="pasangan[<?= $i ?>][tanggal_lahir]" value="<?= esc($p['tanggal_lahir'] ?? '') ?>" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Alamat</label>
                        <input type="text" name="pasangan[<?= $i ?>][alamat]" value="<?= esc($p['alamat'] ?? '') ?>" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Data Pengajuan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h2 class="text-base font-semibold text-gray-800">Data Pengajuan Kredit</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cabang</label>
                    <?php
                        $sessionCabangId = (int) session('cabang_id');
                        $cabangLabel = '—';
                        foreach ($cabangs as $c) {
                            if ((int) $c['id'] === $sessionCabangId) {
                                $cabangLabel = esc($c['kode_cabang']) . ' — ' . esc($c['nama_cabang']);
                                break;
                            }
                        }
                    ?>
                    <input type="hidden" name="cabang_id" value="<?= $sessionCabangId ?>">
                    <div class="w-full px-3 py-2 border border-gray-100 rounded-lg text-sm bg-gray-50 text-gray-700"><?= $cabangLabel ?></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Produk Kredit <span class="text-red-500">*</span></label>
                    <select name="produk_kredit_id" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        <option value="">— Pilih —</option>
                        <?php foreach ($produks as $p): ?>
                        <option value="<?= $p['id'] ?>" data-plafond="<?= $p['plafond_max'] ?>" data-tenor="<?= $p['tenor_max_bulan'] ?>" <?= ((int) old('produk_kredit_id', $pengajuan['produk_kredit_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= esc($p['kode']) ?> — <?= esc($p['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Plafond Diajukan (Rp) <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">Rp</span>
                        <input type="text" id="plafond_display" inputmode="numeric"
                               data-ribuan data-target="#plafond_diajukan"
                               value="<?= esc(old('plafond_diajukan', $pengajuan['plafond_diajukan'] ?? '')) ?>"
                               placeholder="0"
                               class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        <input type="hidden" name="plafond_diajukan" id="plafond_diajukan"
                               value="<?= esc(old('plafond_diajukan', $pengajuan['plafond_diajukan'] ?? '')) ?>">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tenor (bulan) <span class="text-red-500">*</span></label>
                    <input type="number" name="tenor_bulan" value="<?= esc(old('tenor_bulan', $pengajuan['tenor_bulan'] ?? '12')) ?>" min="1" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tujuan Kredit <span class="text-red-500">*</span></label>
                    <select name="tujuan_kredit" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        <option value="Modal Usaha" <?= (old('tujuan_kredit', $pengajuan['tujuan_kredit'] ?? 'Modal Usaha') === 'Modal Usaha') ? 'selected' : '' ?>>Modal Usaha</option>
                        <option value="Investasi" <?= (old('tujuan_kredit', $pengajuan['tujuan_kredit'] ?? '') === 'Investasi') ? 'selected' : '' ?>>Investasi</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Narasi Tentang Usaha (sub-field a–e) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Narasi Tentang Usaha</h2>
                <p class="text-xs text-gray-500 mt-0.5">Isi tiap aspek di bawah ini. Keterangan dapat di-copy-paste.</p>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <?php
                $narasiFields = [
                    'narasi_penggunaan_dana' => 'a. Penggunaan Dana',
                    'narasi_lama_usaha'      => 'b. Lama Usaha',
                    'narasi_usaha_dibangun'  => 'c. Bagaimana Usaha Dibangun',
                    'narasi_kondisi_prospek' => 'd. Kondisi dan Prospek Usaha',
                    'narasi_karakter'        => 'e. Karakter dan Pengalaman Calon Debitur',
                ];
                foreach ($narasiFields as $field => $labelText): ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1"><?= $labelText ?></label>
                    <textarea name="<?= $field ?>" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500"><?= esc(old($field, $pengajuan[$field] ?? '')) ?></textarea>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Asesmen Installment Angsuran (repeatable) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Asesmen Installment Angsuran</h2>
                    <p class="text-xs text-gray-500">Isi sesuai kondisi pinjaman yang dimiliki debitur. Bisa lebih dari satu.</p>
                </div>
                <button type="button" id="addAsesmenBtn" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah
                </button>
            </div>
            <div id="asesmenList" class="space-y-3">
                <?php
                $asesmenRows = old('asesmen', $asesmen ?? []);
                if (empty($asesmenRows)) {
                    $asesmenRows = [['lembaga' => '', 'nominal_angsuran' => '', 'tgl_jatuh_tempo' => '']];
                }
                foreach ($asesmenRows as $i => $a): ?>
                <div class="asesmen-row border border-gray-200 rounded-lg p-3 grid grid-cols-1 md:grid-cols-3 gap-3 relative">
                    <button type="button" class="absolute top-2 right-2 text-red-500 hover:bg-red-50 w-6 h-6 rounded text-xs remove-asesmen"><i class="fa-solid fa-xmark"></i></button>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Lembaga</label>
                        <input type="text" name="asesmen[<?= $i ?>][lembaga]" value="<?= esc($a['lembaga'] ?? '') ?>" placeholder="Nama lembaga/bank lain" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Nominal Angsuran (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">Rp</span>
                            <input type="text" inputmode="numeric" data-asesmen-ribuan value="<?= esc($a['nominal_angsuran'] ?? '') ?>" placeholder="0" class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                            <input type="hidden" name="asesmen[<?= $i ?>][nominal_angsuran]" value="<?= esc($a['nominal_angsuran'] ?? '') ?>">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal angsuran </label>
                        <input type="date" name="asesmen[<?= $i ?>][tgl_jatuh_tempo]" value="<?= esc($a['tgl_jatuh_tempo'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1 border-t border-gray-100">
                <span class="text-xs text-gray-600 font-medium">Total Angsuran Berjalan:</span>
                <span id="totalAsesmenAngsuran" class="text-sm font-bold text-primary-700 font-mono">Rp 0</span>
            </div>
        </div>

        <!-- Emergency Contact -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h2 class="text-base font-semibold text-gray-800">Kontak Darurat</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Kontak <span class="text-red-500">*</span></label>
                    <input type="text" name="ec_nama" value="<?= esc(old('ec_nama', $emergency['nama'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">No. HP Kontak <span class="text-red-500">*</span></label>
                    <input type="text" name="ec_no_hp" value="<?= esc(old('ec_no_hp', $emergency['no_hp'] ?? '')) ?>" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Alamat Kontak</label>
                    <input type="text" name="ec_alamat" value="<?= esc(old('ec_alamat', $emergency['alamat'] ?? '')) ?>" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Hubungan <span class="text-red-500">*</span></label>
                    <select name="ec_hubungan" id="ecHubungan" required class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        <?php foreach (['Orang Tua', 'Suami/Istri', 'Saudara Kandung', 'Rekan', 'Lainnya'] as $h): ?>
                        <option value="<?= $h ?>" <?= (old('ec_hubungan', $emergency['hubungan'] ?? 'Orang Tua') === $h) ? 'selected' : '' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="ecHubunganLainnyaWrap" class="hidden">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Keterangan Lainnya <span class="text-red-500">*</span></label>
                    <input type="text" name="ec_hubungan_detail" id="ecHubunganDetail" maxlength="40" value="<?= esc(old('ec_hubungan_detail', $emergency['hubungan_detail'] ?? '')) ?>" placeholder="Sebutkan hubungan" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="<?= base_url('sales/prospek') ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Pengajuan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const statusSel  = document.getElementById('statusPerkawinan');
    const pasanganBx = document.getElementById('pasanganBox');
    const list       = document.getElementById('pasanganList');
    const addBtn     = document.getElementById('addPasanganBtn');

    if (!statusSel) return;

    function applyRequired() {
        const kawin = statusSel.value === 'Kawin';
        const firstNama = list.querySelector('.pasangan-row input[name$="[nama]"]');
        if (firstNama) firstNama.required = kawin;
    }
    function toggleBox() {
        const kawin = statusSel.value === 'Kawin';
        pasanganBx.classList.toggle('hidden', !kawin);
        if (kawin && !list.querySelector('.pasangan-row')) {
            const wrap = document.createElement('div');
            wrap.innerHTML = rowHTML(0);
            list.appendChild(wrap.firstElementChild);
        }
        applyRequired();
    }
    statusSel.addEventListener('change', toggleBox);

    function rowHTML(idx) {
        return `<div class="pasangan-row border border-gray-200 rounded-lg p-3 grid grid-cols-1 md:grid-cols-3 gap-3 relative">
            <button type="button" class="absolute top-2 right-2 text-red-500 hover:bg-red-50 w-6 h-6 rounded text-xs remove-pasangan"><i class="fa-solid fa-xmark"></i></button>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Nama Pasangan</label><input type="text" name="pasangan[${idx}][nama]" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">NIK Pasangan</label><input type="text" name="pasangan[${idx}][nik_pasangan]" maxlength="16" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm font-mono"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">No. HP</label><input type="text" name="pasangan[${idx}][no_hp]" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tempat Lahir</label><input type="text" name="pasangan[${idx}][tempat_lahir]" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tgl Lahir</label><input type="date" name="pasangan[${idx}][tanggal_lahir]" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Alamat</label><input type="text" name="pasangan[${idx}][alamat]" class="w-full px-2 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
        </div>`;
    }

    addBtn.addEventListener('click', function () {
        const rows = list.querySelectorAll('.pasangan-row').length;
        if (rows >= 2) { alert('Maksimum 2 pasangan.'); return; }
        const wrap = document.createElement('div');
        wrap.innerHTML = rowHTML(rows);
        list.appendChild(wrap.firstElementChild);
    });

    list.addEventListener('click', function (e) {
        if (e.target.closest('.remove-pasangan')) {
            e.target.closest('.pasangan-row').remove();
        }
    });

    applyRequired();
})();

// ── Hitung usia otomatis dari tanggal lahir ─────────────────────
(function () {
    const tgl = document.getElementById('tanggalLahir');
    const out = document.getElementById('usiaDisplay');
    if (!tgl || !out) return;

    function hitung() {
        if (!tgl.value) { out.value = ''; return; }
        const lahir = new Date(tgl.value);
        if (isNaN(lahir)) { out.value = ''; return; }
        const now = new Date();
        let usia = now.getFullYear() - lahir.getFullYear();
        const m = now.getMonth() - lahir.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < lahir.getDate())) usia--;
        out.value = usia >= 0 ? usia + ' tahun' : '';
    }
    tgl.addEventListener('change', hitung);
    hitung();
})();

// ── Kontak Darurat: tampilkan "Keterangan Lainnya" saat hubungan = Lainnya ──
(function () {
    const sel  = document.getElementById('ecHubungan');
    const wrap = document.getElementById('ecHubunganLainnyaWrap');
    const inp  = document.getElementById('ecHubunganDetail');
    if (!sel || !wrap || !inp) return;

    function toggle() {
        const lainnya = sel.value === 'Lainnya';
        wrap.classList.toggle('hidden', !lainnya);
        inp.required = lainnya;
        if (!lainnya) inp.value = '';
    }
    sel.addEventListener('change', toggle);
    toggle();
})();

// ── Asesmen Installment (repeatable) ────────────────────────────
(function () {
    const list    = document.getElementById('asesmenList');
    const addBtn  = document.getElementById('addAsesmenBtn');
    const totalEl = document.getElementById('totalAsesmenAngsuran');
    if (!list || !addBtn) return;

    function fmt(raw) {
        raw = String(raw).replace(/\D/g, '');
        return raw === '' ? '' : raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function hitungTotal() {
        if (!totalEl) return;
        let total = 0;
        list.querySelectorAll('input[type="hidden"][name$="[nominal_angsuran]"]')
            .forEach(el => total += (parseFloat(el.value) || 0));
        totalEl.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
    }
    function bindRibuan(input) {
        if (!input) return;
        const hidden = input.parentNode.querySelector('input[type="hidden"]');
        function sync() {
            const raw = input.value.replace(/\D/g, '');
            input.value = fmt(raw);
            if (hidden) hidden.value = raw;
            hitungTotal();
        }
        input.value = fmt(input.value);
        input.addEventListener('input', sync);
        input.addEventListener('blur', sync);
    }
    list.querySelectorAll('[data-asesmen-ribuan]').forEach(bindRibuan);
    hitungTotal();

    let counter = list.querySelectorAll('.asesmen-row').length;

    function rowHTML(idx) {
        return `<div class="asesmen-row border border-gray-200 rounded-lg p-3 grid grid-cols-1 md:grid-cols-3 gap-3 relative">
            <button type="button" class="absolute top-2 right-2 text-red-500 hover:bg-red-50 w-6 h-6 rounded text-xs remove-asesmen"><i class="fa-solid fa-xmark"></i></button>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Lembaga</label><input type="text" name="asesmen[${idx}][lembaga]" placeholder="Nama lembaga/bank lain" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Nominal Angsuran (Rp)</label><div class="relative"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none">Rp</span><input type="text" inputmode="numeric" data-asesmen-ribuan placeholder="0" class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"><input type="hidden" name="asesmen[${idx}][nominal_angsuran]"></div></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Angsuran</label><input type="date" name="asesmen[${idx}][tgl_jatuh_tempo]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500"></div>
        </div>`;
    }

    addBtn.addEventListener('click', function () {
        const wrap = document.createElement('div');
        wrap.innerHTML = rowHTML(counter++);
        const row = wrap.firstElementChild;
        list.appendChild(row);
        bindRibuan(row.querySelector('[data-asesmen-ribuan]'));
        hitungTotal();
    });

    list.addEventListener('click', function (e) {
        if (!e.target.closest('.remove-asesmen')) return;
        const rows = list.querySelectorAll('.asesmen-row');
        if (rows.length <= 1) {
            // sisakan satu baris kosong, jangan hapus baris terakhir
            e.target.closest('.asesmen-row').querySelectorAll('input').forEach(i => i.value = '');
            hitungTotal();
            return;
        }
        e.target.closest('.asesmen-row').remove();
        hitungTotal();
    });
})();
</script>
<script src="<?= base_url('assets/custom/searchable-select.js') ?>"></script>
<script>
// ── Cascading wilayah (searchable) + domisili = KTP preview ──────
(function () {
    const KOTA = '<?= base_url('wilayah/kota') ?>';
    const KEC  = '<?= base_url('wilayah/kecamatan') ?>';
    const KEL  = '<?= base_url('wilayah/kelurahan') ?>';

    function fill(select, items, selectedCode) {
        select.innerHTML = '<option value="">— Pilih —</option>';
        items.forEach(function (it) {
            const opt = document.createElement('option');
            opt.value = it.code;
            opt.textContent = it.nama;
            if (it.code === selectedCode) opt.selected = true;
            select.appendChild(opt);
        });
        if (window.SearchableSelect) SearchableSelect.refresh(select);
    }
    function reset(select) {
        if (!select) return;
        select.innerHTML = '<option value="">— Pilih —</option>';
        select.dataset.selected = '';
        if (window.SearchableSelect) SearchableSelect.refresh(select);
    }
    async function load(url, target) {
        const res = await fetch(url);
        fill(target, await res.json(), target.dataset.selected || '');
    }

    document.querySelectorAll('.alamat-blok').forEach(function (blok) {
        const p    = blok.dataset.prefix;
        const prov = document.getElementById(p + '_provinsi');
        const kota = document.getElementById(p + '_kota');
        const kec  = document.getElementById(p + '_kecamatan');
        const kel  = document.getElementById(p + '_kelurahan');

        prov.addEventListener('change', function () {
            reset(kec); reset(kel);
            if (prov.value) load(KOTA + '/' + prov.value, kota);
            else reset(kota);
        });
        kota.addEventListener('change', function () {
            reset(kel);
            if (kota.value) load(KEC + '/' + kota.value, kec);
            else reset(kec);
        });
        kec.addEventListener('change', function () {
            if (kec.value) load(KEL + '/' + kec.value, kel);
            else reset(kel);
        });
    });

    async function chainInit(p) {
        const prov = document.getElementById(p + '_provinsi');
        const kota = document.getElementById(p + '_kota');
        const kec  = document.getElementById(p + '_kecamatan');
        const kel  = document.getElementById(p + '_kelurahan');
        if (!prov || !prov.value) return;
        await load(KOTA + '/' + prov.value, kota);
        if (!kota.value) return;
        await load(KEC + '/' + kota.value, kec);
        if (!kec.value) return;
        await load(KEL + '/' + kec.value, kel);
    }

    // ── Domisili = KTP (preview tanpa query ulang) ──
    const cb      = document.getElementById('samaDenganKtp');
    const domBlok = document.querySelector('.alamat-blok[data-prefix="dom"]');
    const preview = document.getElementById('domPreview');
    const ROLES   = ['provinsi', 'kota', 'kecamatan', 'kelurahan'];
    const TEXTS   = ['kodepos', 'jalan'];
    let hiddenInputs = [];

    function ktpVal(name) { const el = document.querySelector('[name="ktp_' + name + '"]'); return el ? el.value : ''; }
    function domEl(name)  { return document.querySelector('[name="dom_' + name + '"]'); }
    function ktpLabel(role) {
        const sel = document.getElementById('ktp_' + role);
        if (!sel) return '';
        const o = sel.options[sel.selectedIndex];
        return (o && o.value) ? o.textContent : '';
    }
    function clearHidden() { hiddenInputs.forEach(i => i.remove()); hiddenInputs = []; }
    function applyPreview(form) {
        clearHidden();
        ROLES.concat(TEXTS).forEach(function (f) {
            const el = domEl(f);
            if (el) el.disabled = true;            // field domisili tidak ikut submit
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'dom_' + f; h.value = ktpVal(f);
            hiddenInputs.push(h); form.appendChild(h);  // kirim nilai KTP sebagai domisili
        });
        const line  = ROLES.map(ktpLabel).filter(Boolean).join(' — ');
        const extra = [ktpVal('kodepos'), ktpVal('jalan')].filter(Boolean).join(' · ');
        preview.querySelector('.dom-preview-text').textContent = (line || '—') + (extra ? ('  ·  ' + extra) : '');
    }
    function showPreview() {
        if (domBlok) domBlok.classList.add('hidden');
        if (preview) preview.classList.remove('hidden');
        applyPreview(cb.closest('form'));
    }
    function showEditable() {
        clearHidden();
        ROLES.concat(TEXTS).forEach(function (f) { const el = domEl(f); if (el) el.disabled = false; });
        if (domBlok) domBlok.classList.remove('hidden');
        if (preview) preview.classList.add('hidden');
    }

    if (cb) {
        cb.addEventListener('change', function () { cb.checked ? showPreview() : showEditable(); });
        document.querySelectorAll('.alamat-blok[data-prefix="ktp"] select, [name="ktp_jalan"], [name="ktp_kodepos"]')
            .forEach(el => el.addEventListener('change', function () { if (cb.checked) applyPreview(cb.closest('form')); }));
    }

    (async function init() {
        await chainInit('ktp');
        const sama = cb && ktpVal('provinsi') !== '' &&
            ROLES.every(r => ktpVal(r) === ((domEl(r) || {}).value || '')) &&
            TEXTS.every(t => ktpVal(t) === ((domEl(t) || {}).value || ''));
        if (sama) { cb.checked = true; showPreview(); }
        else { await chainInit('dom'); }
    })();
})();
</script>
<?= $this->endSection() ?>
