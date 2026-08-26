<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $readonly = in_array(session('role'), ['sales', 'pimpinan'], true)
        || ! in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'], true); // hanya lihat: sales/pimpinan, atau analis pada pengajuan yang sudah selesai
    $isBangunan = $agunan['jenis_agunan'] === 'Tanah & Bangunan';
    $b          = $detailBangunan ?? [];
    $ba         = $batj ?? [];
    // 10 faktor penyesuaian (label tampil ↔ kolom adj_*)
    $adjFaktor = [
        'adj_lokasi' => 'Lokasi', 'adj_dokumen' => 'Dokumen Tanah', 'adj_luas_tanah' => 'Luas Tanah',
        'adj_bentuk' => 'Bentuk', 'adj_frontage' => 'Frontage', 'adj_jalan' => 'Lebar & Kondisi Jalan',
        'adj_posisi' => 'Posisi Aktiva', 'adj_fasilitas' => 'Fasilitas', 'adj_lingkungan' => 'Perkembangan Lingkungan',
        'adj_kontur' => 'Kontur',
    ];
?>
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5">

    <a href="<?= base_url('analis/agunan/' . hid_encode((int)$agunan['pengajuan_id'])) ?>" class="text-sm text-gray-500 hover:text-primary-600">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar Agunan
    </a>

    <?php if ($readonly): ?>
    <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg">
        <i class="fa-solid fa-lock mr-1"></i> Mode lihat saja — data agunan tidak dapat diubah.
    </div>
    <?php endif; ?>

    <form action="<?= base_url('analis/agunan/detail/store/' . hid_encode((int)$agunan['id'])) ?>" method="post" id="formAgunan" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <fieldset style="display:contents"<?= $readonly ? ' disabled' : '' ?>>

        <!-- Tab nav -->
        <div class="flex flex-wrap gap-1 border-b border-gray-200">
            <button type="button" class="tab-btn tab-active" data-tab="tanah">Analisa Tanah</button>
            <?php if ($isBangunan): ?>
            <button type="button" class="tab-btn" data-tab="bangunan">Analisa Bangunan</button>
            <?php endif; ?>
            <button type="button" class="tab-btn" data-tab="batj">Berita Acara</button>
        </div>

        <!-- ════════════════ PANEL TANAH ════════════════ -->
        <div class="tab-panel space-y-5" data-panel="tanah">

        <!-- Identitas Jaminan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Identitas Jaminan — <?= esc($agunan['jenis_agunan']) ?></h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="lbl">Nama Penilai</label>
                    <input type="text" name="nama_penilai" value="<?= esc($detail['nama_penilai'] ?? '') ?>" class="ipt">
                </div>
                <div>
                    <label class="lbl">Tanggal Survey</label>
                    <input type="date" name="tanggal_survey" id="tanggalSurvey" value="<?= esc($detail['tanggal_survey'] ?? '') ?>" class="ipt calc-pembanding calc-bangunan">
                </div>
                <div>
                    <label class="lbl">Tanggal Taksasi</label>
                    <input type="date" name="tanggal_pemeriksaan" value="<?= esc($detail['tanggal_pemeriksaan'] ?? '') ?>" class="ipt">
                </div>
                <div class="md:col-span-2">
                    <label class="lbl">Nama Jalan / Perumahan</label>
                    <input type="text" name="nama_jalan" value="<?= esc($detail['nama_jalan'] ?? '') ?>" class="ipt">
                </div>
                <?php
                    $wilayahNama  = $wilayahNama ?? [];
                    $provCode = $detail['provinsi'] ?? '';
                    $kabCode  = $detail['kabupaten'] ?? '';
                    $kecCode  = $detail['kecamatan'] ?? '';
                    $kelCode  = $detail['kelurahan'] ?? '';
                ?>
                <div>
                    <label class="lbl">Provinsi</label>
                    <select name="provinsi" id="provinsi" data-role="provinsi" data-searchable class="ipt bg-white">
                        <option value="">— Pilih Provinsi —</option>
                        <?php foreach (($provinsi ?? []) as $p): ?>
                        <option value="<?= esc($p['code']) ?>" <?= ($provCode === $p['code']) ? 'selected' : '' ?>><?= esc($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Kabupaten / Kota</label>
                    <select name="kabupaten" id="kabupaten" data-role="kota" data-searchable data-selected="<?= esc($kabCode) ?>" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php if ($kabCode !== ''): ?><option value="<?= esc($kabCode) ?>" selected><?= esc($wilayahNama[$kabCode] ?? $kabCode) ?></option><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Kecamatan</label>
                    <select name="kecamatan" id="kecamatan" data-role="kecamatan" data-searchable data-selected="<?= esc($kecCode) ?>" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php if ($kecCode !== ''): ?><option value="<?= esc($kecCode) ?>" selected><?= esc($wilayahNama[$kecCode] ?? $kecCode) ?></option><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Kelurahan</label>
                    <select name="kelurahan" id="kelurahan" data-role="kelurahan" data-searchable data-selected="<?= esc($kelCode) ?>" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php if ($kelCode !== ''): ?><option value="<?= esc($kelCode) ?>" selected><?= esc($wilayahNama[$kelCode] ?? $kelCode) ?></option><?php endif; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Objek Jaminan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Objek Jaminan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="lbl">Batas Utara</label><input type="text" name="batas_utara" value="<?= esc($detail['batas_utara'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Batas Timur</label><input type="text" name="batas_timur" value="<?= esc($detail['batas_timur'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Batas Selatan</label><input type="text" name="batas_selatan" value="<?= esc($detail['batas_selatan'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Batas Barat</label><input type="text" name="batas_barat" value="<?= esc($detail['batas_barat'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Lebar Akses Jalan Masuk (Jalan Menuju Objek Jaminan)</label>
                    <input type="number" step="0.01" name="lebar_jalan_masuk" value="<?= esc($detail['lebar_jalan_masuk'] ?? 0) ?>" min="0" class="ipt">
                </div>
                <div>
                    <label class="lbl">Lebar Akses Jalan Lingkungan (Jalan depan objek jaminan)</label>
                    <input type="number" step="0.01" name="lebar_jalan_lingkungan" value="<?= esc($detail['lebar_jalan_lingkungan'] ?? 0) ?>" min="0" class="ipt">
                </div>
            </div>
        </div>

        <!-- Sertifikat (max 2) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Data Sertifikat Objek Jaminan</h3>
            <?php for ($i = 0; $i < 2; $i++):
                $s = $sertifikats[$i] ?? []; ?>
            <div class="border border-gray-200 rounded-lg p-4">
                <p class="text-xs font-bold text-gray-600 mb-3 uppercase">Sertifikat <?= $i + 1 ?></p>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <div>
                        <label class="lbl">Jenis Sertifikat</label>
                        <select name="sertifikat[<?= $i ?>][jenis_sertifikat]" class="ipt bg-white text-xs">
                            <option value="">—</option>
                            <option value="SHM" <?= (($s['jenis_sertifikat'] ?? '') === 'SHM') ? 'selected' : '' ?>>SHM</option>
                            <option value="SHGB" <?= (($s['jenis_sertifikat'] ?? '') === 'SHGB') ? 'selected' : '' ?>>SHGB</option>
                        </select>
                    </div>
                    <div>
                        <label class="lbl">No. Sertifikat</label>
                        <input type="text" name="sertifikat[<?= $i ?>][no_sertifikat]" value="<?= esc($s['no_sertifikat'] ?? '') ?>" class="ipt text-xs">
                    </div>
                    <div>
                        <label class="lbl">Nama Pemegang Hak</label>
                        <input type="text" name="sertifikat[<?= $i ?>][nama_pemegang_hak]" value="<?= esc($s['nama_pemegang_hak'] ?? '') ?>" class="ipt text-xs">
                    </div>
                    <div>
                        <label class="lbl">Tgl Sertifikat</label>
                        <input type="date" name="sertifikat[<?= $i ?>][tanggal_sertifikat]" value="<?= esc($s['tanggal_sertifikat'] ?? '') ?>" class="ipt text-xs">
                    </div>
                    <div>
                        <label class="lbl">Tgl Berakhir</label>
                        <input type="date" name="sertifikat[<?= $i ?>][tgl_berakhir]" value="<?= esc($s['tgl_berakhir'] ?? '') ?>" class="ipt text-xs">
                    </div>
                    <div>
                        <label class="lbl">Luas Tanah (m²)</label>
                        <input type="number" step="0.01" name="sertifikat[<?= $i ?>][luas_tanah]" value="<?= esc($s['luas_tanah'] ?? 0) ?>" class="ipt text-xs calc-obyek">
                    </div>
                    <div>
                        <label class="lbl">No. Telepon Pemegang Hak</label>
                        <input type="text" name="sertifikat[<?= $i ?>][no_telp_pemegang_hak]" value="<?= esc($s['no_telp_pemegang_hak'] ?? '') ?>" class="ipt text-xs">
                    </div>
                    <div>
                        <label class="lbl">Hubungan Pemegang Hak</label>
                        <select name="sertifikat[<?= $i ?>][hubungan_pemegang_hak]" class="ipt bg-white text-xs">
                            <option value="">—</option>
                            <?php foreach (['Sendiri','Keluarga','Pihak Ketiga'] as $h): ?>
                            <option value="<?= $h ?>" <?= (($s['hubungan_pemegang_hak'] ?? '') === $h) ? 'selected' : '' ?>><?= $h ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- PBG -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">PBG (Persetujuan Bangunan Gedung)</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div><label class="lbl">No. PBG</label><input type="text" name="pbg[no_pbg]" value="<?= esc($pbg['no_pbg'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nama di PBG</label><input type="text" name="pbg[nama_di_pbg]" value="<?= esc($pbg['nama_di_pbg'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tanggal PBG</label><input type="date" name="pbg[tanggal_pbg]" value="<?= esc($pbg['tanggal_pbg'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Luas Bangunan PBG/PBB (m²)</label><input type="number" step="0.01" name="pbg[luas_bangunan_pbg]" value="<?= esc($pbg['luas_bangunan_pbg'] ?? 0) ?>" class="ipt calc-obyek"></div>
                <div><label class="lbl">Luas Bangunan Aktual OTS (m²)</label><input type="number" step="0.01" name="pbg[luas_bangunan_aktual]" value="<?= esc($pbg['luas_bangunan_aktual'] ?? 0) ?>" class="ipt calc-obyek"></div>
                <div><label class="lbl">Luas Tanah PBG/PBB (m²)</label><input type="number" step="0.01" name="pbg[luas_tanah_pbg]" value="<?= esc($pbg['luas_tanah_pbg'] ?? 0) ?>" class="ipt"></div>
                <div><label class="lbl">Luas Tanah Sertifikat (m²)</label><input type="number" step="0.01" name="pbg[luas_tanah_sertifikat]" value="<?= esc($pbg['luas_tanah_sertifikat'] ?? 0) ?>" class="ipt"></div>
            </div>
        </div>

        <!-- Data Pembanding (max 2) + Penyesuaian + Pembobotan — tabel perbandingan vertical -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Data Pembanding & Penyesuaian (maks 2)</h3>
            <p class="text-xs text-gray-500">Pendekatan Perbandingan Data Pasar — kolom Obyek Penilaian terisi otomatis dari data tersimpan; isi spesifikasi, 10 faktor penyesuaian (%, mis. -5,33) &amp; bobot tiap pembanding.</p>

            <?php
                // 0 = obyek penilaian, 1 = pembanding 1, 2 = pembanding 2 (mapping by urutan)
                $pemByUrutan = [];
                foreach ($pembandings as $pp) { $pemByUrutan[(int) ($pp['urutan'] ?? 0)] = $pp; }
                $pem = [$pemByUrutan[0] ?? [], $pemByUrutan[1] ?? [], $pemByUrutan[2] ?? []];
                // pecahan tersimpan (mis. -0.0533) → tampil persen rapi (mis. -5.33, "5" bukan "5.00")
                $pct = function ($v) {
                    $s = rtrim(rtrim(number_format((float) $v * 100, 2, '.', ''), '0'), '.');
                    return ($s === '' || $s === '-0') ? '0' : $s;
                };
                // pecahan 0–1 (mis. 0.4000) → tampil rapi tanpa trailing zero (0,4 / 1)
                $dec = function ($v) {
                    $s = rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
                    return ($s === '' || $s === '-0') ? '0' : $s;
                };
            ?>

            <div class="overflow-x-auto -mx-2 sm:mx-0">
            <table class="min-w-full text-xs border border-gray-200 cmp-table">
                <thead>
                    <tr class="bg-gray-100 text-gray-700">
                        <th class="cmp-h text-left w-48">Uraian</th>
                        <th class="cmp-h">Obyek Penilaian</th>
                        <th class="cmp-h">Pembanding 1</th>
                        <th class="cmp-h">Pembanding 2</th>
                    </tr>
                </thead>
                <tbody class="align-top">
                    <!-- ── Identitas penawaran ── -->
                     
                    <tr>
                        <td class="cmp-l">Foto</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i];
                            $hasFoto = ! empty($p['foto_path']) && ! empty($p['id']); ?>
                        <td class="cmp-c">
                            <img id="fotoPrev_<?= $i ?>" class="w-full max-h-32 object-contain rounded border border-gray-200 mb-1 <?= $hasFoto ? '' : 'hidden' ?>"
                                 src="<?= $hasFoto ? base_url('analis/agunan/pembanding/foto/' . hid_encode((int)$p['id'])) : '' ?>" alt="Foto">
                            <?php if (! $readonly): ?>
                            <input type="file" name="pembanding[<?= $i ?>][foto]" accept=".jpg,.jpeg,.png"
                                   class="ipt text-xs foto-input" data-preview="#fotoPrev_<?= $i ?>">
                            <?php endif; ?>
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Alamat</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][alamat]" value="<?= esc($p['alamat'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Jarak dengan Objek (m)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][jarak]" value="<?= esc($p['jarak'] ?? 0) ?>" class="ipt text-xs" <?= $i === 0 ? 'disabled' : '' ?>></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Nama yang Dihubungi</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][nama_yang_dihubungi]" value="<?= esc($p['nama_yang_dihubungi'] ?? '') ?>" class="ipt text-xs" <?= $i === 0 ? 'disabled' : '' ?>></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">No. Telepon</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][no_telepon]" value="<?= esc($p['no_telepon'] ?? '') ?>" class="ipt text-xs" <?= $i === 0 ? 'disabled' : '' ?>></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Harga Penawaran (Rp)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c">
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_harga_penawaran_<?= $i ?>"
                                   value="<?= esc($p['harga_penawaran'] ?? '') ?>" placeholder="0" class="ipt text-xs" <?= $i === 0 ? 'disabled' : '' ?>>
                            <input type="hidden" name="pembanding[<?= $i ?>][harga_penawaran]" id="_harga_penawaran_<?= $i ?>"
                                   value="<?= esc($p['harga_penawaran'] ?? 0) ?>" class="calc-pembanding">
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Discount (%)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c">
                            <div class="relative">
                                <input type="number" step="0.01" inputmode="decimal"
                                       value="<?= $pct($p['discount'] ?? 0) ?>"
                                       data-adj-target="#_disc_<?= $i ?>"
                                       class="ipt text-xs pr-6 adj-pct" <?= $i === 0 ? 'disabled' : '' ?>>
                                <span class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">%</span>
                                <input type="hidden" name="pembanding[<?= $i ?>][discount]"
                                       id="_disc_<?= $i ?>" value="<?= esc($p['discount'] ?? 0) ?>">
                            </div>
                        </td>
                        <?php endfor; ?>
                    </tr>

                    <!-- ── Spesifikasi ── -->
                    <tr><td colspan="4" class="cmp-sec">Spesifikasi Data</td></tr>
                    <tr>
                        <td class="cmp-l">Dokumen / Sertifikat</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c">
                            <select name="pembanding[<?= $i ?>][jenis_sertifikat]" class="ipt bg-white text-xs">
                                <option value="">—</option>
                                <option value="SHM" <?= (($p['jenis_sertifikat'] ?? '') === 'SHM') ? 'selected' : '' ?>>SHM</option>
                                <option value="SHGB" <?= (($p['jenis_sertifikat'] ?? '') === 'SHGB') ? 'selected' : '' ?>>SHGB</option>
                            </select>
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Luas Tanah (m²)</td>
                        <td class="cmp-c"><input type="number" step="0.01" id="obyekLuasTanah" name="pembanding[0][luas_tanah]" value="<?= esc($pem[0]['luas_tanah'] ?? 0) ?>" readonly class="ipt text-xs bg-gray-50 font-mono calc-pembanding"></td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][luas_tanah]" value="<?= esc($p['luas_tanah'] ?? 0) ?>" class="ipt text-xs calc-pembanding"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Luas Bangunan (m²)</td>
                        <td class="cmp-c"><input type="number" step="0.01" id="obyekLuasBangunan" name="pembanding[0][luas_bangunan]" value="<?= esc($pem[0]['luas_bangunan'] ?? 0) ?>" readonly class="ipt text-xs bg-gray-50 font-mono calc-pembanding"></td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][luas_bangunan]" value="<?= esc($p['luas_bangunan'] ?? 0) ?>" class="ipt text-xs calc-pembanding"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Bentuk Tanah</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][bentuk_tanah]" value="<?= esc($p['bentuk_tanah'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Lebar Depan / Frontage (m)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][lebar_depan]" value="<?= esc($p['lebar_depan'] ?? 0) ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Lebar Jalan (m)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][lebar_jalan]" value="<?= esc($p['lebar_jalan'] ?? 0) ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Letak Tanah</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][letak_tanah]" value="<?= esc($p['letak_tanah'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Kondisi Tanah</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][kondisi_tanah]" value="<?= esc($p['kondisi_tanah'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Peruntukan</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][peruntukan]" value="<?= esc($p['peruntukan'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Kontur Tanah</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" name="pembanding[<?= $i ?>][kontur_tanah]" value="<?= esc($p['kontur_tanah'] ?? '') ?>" class="ipt text-xs"></td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Harga Bangunan Baru/m² (Rp)</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c">
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_harga_bgn_<?= $i ?>"
                                   value="<?= esc($p['harga_bangunan_baru_m2'] ?? '') ?>" placeholder="0" class="ipt text-xs">
                            <input type="hidden" name="pembanding[<?= $i ?>][harga_bangunan_baru_m2]" id="_harga_bgn_<?= $i ?>"
                                   value="<?= esc($p['harga_bangunan_baru_m2'] ?? 0) ?>" class="calc-pembanding">
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <td class="cmp-l">Tahun Renovasi</td>
                        <?php for ($i = 0; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="number" name="pembanding[<?= $i ?>][tahun_renovasi]" value="<?= esc($p['tahun_renovasi'] ?? '') ?>" placeholder="cth 2025" class="ipt text-xs calc-pembanding"></td>
                        <?php endfor; ?>
                    </tr>

                    <!-- ── Indikasi (Tahap A: F42, F45, F46, F47, F48) — readonly, dihitung otomatis ── -->
                    <?php
                        $indikasiRows = [
                            'f42' => ['Indikasi Nilai Properti (F42)',      'indikasi_nilai_properti',    '= Harga Penawaran × (1 − Discount)'],
                            'f45' => ['Indikasi Nilai Pasar Bang/m² (F45)', 'indikasi_pasar_bangunan_m2', '= (1 − (Thn Survey − Thn Renovasi) ÷ 40) × Harga Bangunan Baru/m²'],
                            'f46' => ['Indikasi Nilai Pasar Bangunan (F46)','indikasi_pasar_bangunan',    '= Luas Bangunan × Nilai Pasar Bang/m²'],
                            'f47' => ['Indikasi Nilai Tanah (F47)',         'indikasi_nilai_tanah',       '= Nilai Properti − Nilai Pasar Bangunan'],
                            'f48' => ['Indikasi Nilai Tanah/m² (F48)',      'indikasi_nilai_tanah_m2',    '= Nilai Tanah ÷ Luas Tanah'],
                        ];
                        foreach ($indikasiRows as $rid => $r): [$lbl, $col, $frm] = $r; ?>
                    <tr>
                        <td class="cmp-l"><?= $lbl ?><span class="frm"><?= $frm ?></span></td>
                        <td class="cmp-c text-gray-400">—</td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" id="<?= $rid ?>_<?= $i ?>" readonly value="<?= number_format((int)($p[$col] ?? 0), 0, ',', '.') ?>" class="ipt text-xs bg-gray-50 font-mono"></td>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>

                    <!-- ── Penyesuaian (10 faktor) ── -->
                    <tr><td colspan="4" class="cmp-sec">Penyesuaian (%, mis. -5,33)</td></tr>
                    <?php foreach ($adjFaktor as $col => $lbl): ?>
                    <tr>
                        <td class="cmp-l"><?= $lbl ?></td>
                        <td class="cmp-c text-gray-400">—</td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c">
                            <div class="relative">
                                <input type="number" step="0.01" inputmode="decimal"
                                       value="<?= $pct($p[$col] ?? 0) ?>"
                                       data-adj-target="#_adj_<?= $col ?>_<?= $i ?>"
                                       class="ipt text-xs pr-6 adj-pct">
                                <span class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">%</span>
                                <input type="hidden" name="pembanding[<?= $i ?>][<?= $col ?>]"
                                       id="_adj_<?= $col ?>_<?= $i ?>" value="<?= esc($p[$col] ?? 0) ?>">
                            </div>
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>

                    <!-- ── Bobot & hasil ── -->
                    <tr><td colspan="4" class="cmp-sec">Pembobotan</td></tr>
                    <tr>
                        <td class="cmp-l">Total Adjustment (F65)<span class="frm">= Σ Penyesuaian (10 faktor)</span></td>
                        <td class="cmp-c text-gray-400">—</td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i];
                            $ta = 0.0; foreach (array_keys($adjFaktor) as $ac) { $ta += (float) ($p[$ac] ?? 0); } ?>
                        <td class="cmp-c">
                            <div class="relative">
                                <input type="text" id="totalAdj_<?= $i ?>" value="<?= $pct($ta) ?>" readonly class="ipt text-xs pr-6 bg-gray-50 font-mono">
                                <span class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">%</span>
                            </div>
                        </td>
                        <?php endfor; ?>
                    </tr>
                    <tr class="bg-amber-50">
                        <td class="cmp-l text-amber-700 font-semibold">Nilai Indikasi Tanah/m² (F66)<span class="frm">= Nilai Tanah/m² × (1 + Total Adjustment)</span></td>
                        <td class="cmp-c text-gray-400">—</td>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <td class="cmp-c"><input type="text" id="f66_<?= $i ?>" readonly value="<?= number_format((int)($p['nilai_indikasi_tanah_m2'] ?? 0), 0, ',', '.') ?>" class="ipt text-xs bg-amber-50 font-mono text-amber-800"></td>
                        <?php endfor; ?>
                    </tr>
                </tbody>
            </table>
            </div>

            <!-- ── Pembebanan (Excel sheet Tanah baris 68–74) ── -->
            <div class="border-t border-gray-100 pt-4 space-y-3">
                <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Pembebanan</h4>
                <p class="text-xs text-gray-500">Bobot tiap pembanding (%, mis. 40 &amp; 60) — total harus 100%. Market Value = Bobot × Nilai Indikasi (F66).</p>
                <div class="overflow-x-auto -mx-2 sm:mx-0">
                <table class="min-w-full text-xs border border-gray-200 cmp-table">
                    <thead>
                        <tr class="bg-gray-100 text-gray-700">
                            <th class="cmp-h text-left w-48">Data Pembanding</th>
                            <th class="cmp-h">Bobot (%)</th>
                            <th class="cmp-h">Market Value (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 1; $i < 3; $i++): $p = $pem[$i]; ?>
                        <tr>
                            <td class="cmp-l">Data #<?= $i ?></td>
                            <td class="cmp-c">
                                <div class="relative">
                                    <input type="number" step="0.01" inputmode="decimal"
                                           value="<?= $pct($p['bobot'] ?? 0) ?>"
                                           data-bobot-target="#_bobot_<?= $i ?>"
                                           class="ipt text-xs pr-6 bobot-pct">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">%</span>
                                    <input type="hidden" name="pembanding[<?= $i ?>][bobot]"
                                           id="_bobot_<?= $i ?>" value="<?= esc($p['bobot'] ?? 0) ?>">
                                </div>
                            </td>
                            <td class="cmp-c"><input type="text" id="mv_<?= $i ?>" readonly value="0" class="ipt text-xs bg-gray-50 font-mono"></td>
                        </tr>
                        <?php endfor; ?>
                        <tr>
                            <td class="cmp-l font-semibold">Σ Bobot &amp; Nilai Indikasi (F73)<span class="frm">Σ Bobot harus = 100%</span></td>
                            <td class="cmp-c"><input type="text" id="sumBobot" readonly value="0" class="ipt text-xs font-mono"></td>
                            <td class="cmp-c"><input type="text" id="f73" readonly value="0" class="ipt text-xs bg-gray-50 font-mono"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
                <div>
                    <label class="lbl font-semibold text-green-700">Nilai Indikasi Tanah/m² — dibulatkan (F74)</label>
                    <input type="text" id="f74" readonly value="<?= number_format((int)($detail['nilai_indikasi_tanah'] ?? 0), 0, ',', '.') ?>" class="ipt bg-green-50 font-mono text-green-800 font-semibold max-w-xs">
                    <p class="frm">= ROUNDDOWN(Σ Market Value ; -5) — dibulatkan ke bawah kelipatan 100.000</p>
                </div>
            </div>
        </div>

        </div><!-- /panel tanah -->

        <?php if ($isBangunan): ?>
        <!-- ════════════════ PANEL BANGUNAN ════════════════ -->
        <div class="tab-panel space-y-5 hidden" data-panel="bangunan">

        <!-- Cost Approach -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Cost Approach (Biaya Pengganti − Penyusutan)</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div><label class="lbl">Luas Lantai 1 (m²)</label><input type="number" step="0.01" name="bangunan[luas_lt1]" value="<?= esc($b['luas_lt1'] ?? 0) ?>" class="ipt calc-bangunan"></div>
                <div><label class="lbl">Luas Lantai 2 (m²)</label><input type="number" step="0.01" name="bangunan[luas_lt2]" value="<?= esc($b['luas_lt2'] ?? 0) ?>" class="ipt calc-bangunan"></div>
                <div><label class="lbl">Luas Lantai 3 (m²)</label><input type="number" step="0.01" name="bangunan[luas_lt3]" value="<?= esc($b['luas_lt3'] ?? 0) ?>" class="ipt calc-bangunan"></div>
                <div><label class="lbl">Luas Total (m²)</label><input type="number" id="bgnLuasTotal" readonly value="<?= esc($b['luas_total'] ?? 0) ?>" class="ipt bg-gray-50 font-mono"><p class="frm">= Luas Lt1 + Lt2 + Lt3</p></div>

                <div class="md:col-span-2">
                    <label class="lbl">Biaya Rumah Standar/m² (Rp) — referensi</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#bgnBiayaStandar"
                           value="<?= esc($b['biaya_standar_m2'] ?? '') ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="bangunan[biaya_standar_m2]" id="bgnBiayaStandar" value="<?= esc($b['biaya_standar_m2'] ?? 0) ?>">
                    <p class="frm">Hanya standarisasi — tidak dipakai perhitungan.</p>
                </div>
            </div>

            <!-- Biaya Rumah Penyesuaian — Harga Satuan × Volume per lantai (sheet Bangunan) -->
            <div class="space-y-2">
                <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Biaya Rumah Penyesuaian</h4>
                <p class="text-xs text-gray-500">Isi Harga Satuan tiap lantai. Volume = luas lantai (hanya bila Harga Satuan diisi). Jumlah Harga = Harga Satuan × Volume.</p>
                <div class="overflow-x-auto -mx-2 sm:mx-0">
                <table class="min-w-full text-xs border border-gray-200 cmp-table">
                    <thead>
                        <tr class="bg-gray-100 text-gray-700">
                            <th class="cmp-h text-left w-28">Uraian</th>
                            <th class="cmp-h">Harga Satuan (Rp)</th>
                            <th class="cmp-h">Volume (m²)</th>
                            <th class="cmp-h">Jumlah Harga (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 1; $i <= 3; $i++): ?>
                        <tr>
                            <td class="cmp-l">Lantai <?= $i ?></td>
                            <td class="cmp-c">
                                <input type="text" inputmode="numeric" data-ribuan data-target="#bgnHargaSatuan<?= $i ?>"
                                       value="<?= esc($b['harga_satuan_lt' . $i] ?? '') ?>" placeholder="0" class="ipt text-xs">
                                <input type="hidden" name="bangunan[harga_satuan_lt<?= $i ?>]" id="bgnHargaSatuan<?= $i ?>"
                                       value="<?= esc($b['harga_satuan_lt' . $i] ?? 0) ?>" class="calc-bangunan">
                            </td>
                            <td class="cmp-c"><input type="text" id="bgnVolume<?= $i ?>" readonly value="0" class="ipt text-xs bg-gray-50 font-mono"></td>
                            <td class="cmp-c"><input type="text" id="bgnJumlah<?= $i ?>" readonly value="0" class="ipt text-xs bg-gray-50 font-mono"></td>
                        </tr>
                        <?php endfor; ?>
                        <tr>
                            <td class="cmp-l font-semibold">Jumlah</td>
                            <td class="cmp-c text-center text-gray-400">—</td>
                            <td class="cmp-c"><input type="text" id="bgnVolumeTotal" readonly value="0" class="ipt text-xs font-mono"></td>
                            <td class="cmp-c"><input type="text" id="bgnGrandTotal" readonly value="0" class="ipt text-xs bg-gray-50 font-mono"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div><label class="lbl">Harga / m² (Rp)</label><input type="text" id="bgnHargaM2" readonly value="0" class="ipt bg-gray-50 font-mono"><p class="frm">= Jumlah ÷ Volume Total</p></div>
                    <div>
                        <label class="lbl">Dibulatkan / m² (Rp)</label>
                        <input type="text" id="bgnHargaM2Bulat" readonly value="<?= number_format((int)($b['biaya_baru_m2'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono">
                        <p class="frm">= ROUND(Harga/m²)</p>
                        <input type="hidden" name="bangunan[biaya_baru_m2]" id="bgnBiayaM2" value="<?= esc($b['biaya_baru_m2'] ?? 0) ?>">
                    </div>
                    <div><label class="lbl">Biaya Pengganti Baru — RCN (Rp)</label><input type="text" id="bgnRcn" readonly value="<?= number_format((int)($b['rcn'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono"><p class="frm">= Dibulatkan/m² × Volume Total</p></div>
                </div>
            </div>

            <!-- Penyusutan & hasil -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div><label class="lbl">Umur Ekonomis (th)</label><input type="number" name="bangunan[umur_ekonomis]" value="<?= esc($b['umur_ekonomis'] ?? 0) ?>" class="ipt calc-bangunan"></div>
                <div><label class="lbl">Tahun Dibangun</label><input type="number" name="bangunan[tahun_dibangun]" value="<?= esc($b['tahun_dibangun'] ?? '') ?>" placeholder="cth 2010" class="ipt calc-bangunan"></div>
                <div><label class="lbl">% Pemeliharaan (0–1)</label><input type="number" step="0.0001" name="bangunan[persen_pemeliharaan]" value="<?= esc($b['persen_pemeliharaan'] ?? 0) ?>" class="ipt calc-bangunan"></div>
                <div><label class="lbl">% Lain-Lain (0–1)</label><input type="number" step="0.0001" name="bangunan[persen_lain]" value="<?= esc($b['persen_lain'] ?? 0) ?>" class="ipt calc-bangunan"></div>

                <div><label class="lbl">Umur (%)</label><input type="text" id="bgnUmurPersen" readonly value="<?= $pct($b['umur_persen'] ?? 0) ?>%" class="ipt bg-gray-50 font-mono"><p class="frm">= (Thn Survey − Thn Dibangun) ÷ Umur</p></div>
                <div><label class="lbl">% Penyusutan</label><input type="text" id="bgnPenyusutan" readonly value="<?= $pct($b['persen_penyusutan'] ?? 0) ?>%" class="ipt bg-gray-50 font-mono"><p class="frm">= Umur (%) − % Pemeliharaan</p></div>
                <div class="md:col-span-2"><label class="lbl font-semibold text-amber-700">Nilai Pasar Bangunan (J42)</label><input type="text" id="bgnNilaiPasar" readonly value="<?= number_format((int)($b['nilai_pasar_bangunan'] ?? 0), 0, ',', '.') ?>" class="ipt bg-amber-50 font-mono text-amber-800 font-semibold"><p class="frm">= RCN × (1 − % Penyusutan) × (1 − % Lain-Lain)</p></div>

                <div class="md:col-span-2"><label class="lbl">Nilai Bangunan/m² (J43)</label><input type="text" id="bgnNilaiPasarM2" readonly value="<?= number_format((int)($b['nilai_pasar_bangunan_m2'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono"><p class="frm">= Nilai Pasar Bangunan ÷ Volume Total</p></div>
                <div class="md:col-span-2"><label class="lbl font-semibold text-green-700">Nilai Bangunan/m² — dibulatkan (J44)</label><input type="text" id="bgnNilaiPasarM2Bulat" readonly value="<?= number_format((int)($b['nilai_pasar_bangunan_m2_bulat'] ?? 0), 0, ',', '.') ?>" class="ipt bg-green-50 font-mono text-green-800 font-semibold"><p class="frm">= ROUNDDOWN(Nilai Bangunan/m² ; −5) — kelipatan 100.000</p></div>
            </div>
        </div>

        </div><!-- /panel bangunan -->
        <?php endif; ?>

        <!-- ════════════════ PANEL BERITA ACARA ════════════════ -->
        <div class="tab-panel space-y-5 hidden" data-panel="batj">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800">Berita Acara Taksasi Jaminan (BATJ)</h3>
                <a href="<?= base_url('analis/agunan/batj/' . hid_encode((int)$agunan['id'])) ?>" target="_blank"
                   class="px-3 py-1.5 text-xs bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100">
                    <i class="fa-solid fa-print mr-1"></i> Cetak BATJ
                </a>
            </div>
            <p class="text-xs text-gray-500">Cetak akan memakai data tersimpan terakhir — simpan dulu sebelum mencetak.</p>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div><label class="lbl">Tanggal Berita Acara</label><input type="date" name="batj[tanggal_ba]" value="<?= esc($ba['tanggal_ba'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Pelaksana / Analis</label><input type="text" name="batj[pelaksana_analis]" value="<?= esc($ba['pelaksana_analis'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Kepala Unit</label><input type="text" name="batj[kepala_unit]" value="<?= esc($ba['kepala_unit'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Pendamping Saat Taksasi</label><input type="text" name="batj[pendamping]" value="<?= esc($ba['pendamping'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Hubungan Pemilik Hak</label><input type="text" name="batj[hubungan_pemilik]" value="<?= esc($ba['hubungan_pemilik'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tujuan Fasilitas</label><input type="text" name="batj[tujuan_fasilitas]" value="<?= esc($ba['tujuan_fasilitas'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">No. Surat Permohonan</label><input type="text" name="batj[no_surat_permohonan]" value="<?= esc($ba['no_surat_permohonan'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tanggal Surat</label><input type="date" name="batj[tgl_surat]" value="<?= esc($ba['tgl_surat'] ?? '') ?>" class="ipt"></div>
                <div></div>
                <div class="md:col-span-3"><label class="lbl">Asumsi &amp; Syarat Pembatasan</label><textarea name="batj[asumsi_syarat]" rows="3" class="ipt"><?= esc($ba['asumsi_syarat'] ?? '') ?></textarea></div>
                <div class="md:col-span-3"><label class="lbl font-semibold text-gray-700">Kesimpulan &amp; Rekomendasi</label><textarea name="batj[kesimpulan_rekomendasi]" rows="3" class="ipt"><?= esc($ba['kesimpulan_rekomendasi'] ?? '') ?></textarea></div>
            </div>
        </div>
        </div><!-- /panel batj -->

        <!-- ════════════════ KESIMPULAN TAKSASI & LTV (bersama) ════════════════ -->
        <div class="bg-white rounded-xl shadow-sm border border-orange-100 p-6 space-y-4 mt-5">
            <h3 class="text-base font-semibold text-gray-800">Kesimpulan — Perhitungan Taksasi &amp; LTV</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Luas Tanah (m²) — auto dari Σ sertifikat</label>
                    <input type="number" step="0.01" name="luas_tanah" id="luasTanah" value="<?= esc($detail['luas_tanah'] ?? 0) ?>" min="0" readonly class="ipt bg-gray-50 font-mono calc-taksasi">
                </div>
                <div>
                    <label class="lbl">Nilai Indikasi Tanah per m² (Rp) — auto dari pembobotan</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#nilaiTanah" id="nilaiTanahDisplay" readonly
                           value="<?= esc($detail['nilai_indikasi_tanah'] ?? '') ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="nilai_indikasi_tanah" id="nilaiTanah"
                           value="<?= esc($detail['nilai_indikasi_tanah'] ?? 0) ?>" class="calc-taksasi">
                </div>
                <div class="md:col-span-2">
                    <label class="lbl font-semibold text-amber-700">Taksasi Tanah (Rp)</label>
                    <input type="text" id="taksasiTanah" readonly value="<?= number_format((int)($detail['taksasi_tanah'] ?? 0), 0, ',', '.') ?>" class="ipt bg-amber-50 font-mono text-amber-800 font-semibold">
                    <p class="frm">= Luas Tanah × Nilai Indikasi Tanah/m²</p>
                </div>

                <?php if ($isBangunan): ?>
                <div>
                    <label class="lbl">Luas Bangunan (m²) — auto dari Luas Bangunan Aktual OTS</label>
                    <input type="number" step="0.01" name="luas_bangunan" id="luasBangunan" value="<?= esc($detail['luas_bangunan'] ?? 0) ?>" min="0" readonly class="ipt bg-gray-50 font-mono calc-taksasi">
                </div>
                <div>
                    <label class="lbl">Nilai Indikasi Bangunan per m² (Rp) — auto dari cost approach</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#nilaiBangunan" id="nilaiBangunanDisplay"
                           value="<?= esc($detail['nilai_indikasi_bangunan'] ?? '') ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="nilai_indikasi_bangunan" id="nilaiBangunan"
                           value="<?= esc($detail['nilai_indikasi_bangunan'] ?? 0) ?>" class="calc-taksasi">
                </div>
                <div class="md:col-span-2">
                    <label class="lbl font-semibold text-amber-700">Taksasi Bangunan (Rp)</label>
                    <input type="text" id="taksasiBangunan" readonly value="<?= number_format((int)($detail['taksasi_bangunan'] ?? 0), 0, ',', '.') ?>" class="ipt bg-amber-50 font-mono text-amber-800 font-semibold">
                    <p class="frm">= Luas Bangunan × Nilai Indikasi Bangunan/m²</p>
                </div>
                <?php else: ?>
                <input type="hidden" name="luas_bangunan" value="0">
                <input type="hidden" name="nilai_indikasi_bangunan" value="0">
                <?php endif; ?>

                <div class="md:col-span-2">
                    <label class="lbl font-bold text-orange-700">Total Nilai Taksasi (Rp)</label>
                    <input type="text" id="totalTaksasi" readonly value="<?= number_format((int)($detail['total_nilai_taksasi'] ?? 0), 0, ',', '.') ?>" class="ipt bg-orange-50 font-mono text-orange-800 text-base font-bold">
                    <p class="frm">= Taksasi Tanah + Taksasi Bangunan</p>
                </div>
                <div>
                    <label class="lbl">% Nilai Likuidasi</label>
                    <input type="number" step="0.01" name="persen_likuidasi" id="persenLikuidasi" value="<?= esc($detail['persen_likuidasi'] ?? 0) ?>" min="0" max="100" class="ipt calc-taksasi">
                </div>
                <div>
                    <label class="lbl font-semibold text-green-700">Maksimal Plafond dari Agunan (Rp)</label>
                    <input type="text" id="maksPlafond" readonly value="<?= number_format((int)($detail['maks_plafond'] ?? 0), 0, ',', '.') ?>" class="ipt bg-green-50 font-mono text-green-800 font-semibold">
                    <p class="frm">= Total Taksasi × % Nilai Likuidasi</p>
                </div>
                <div class="md:col-span-2">
                    <label class="lbl font-bold" id="ltvLabel">Rasio LTV (%)</label>
                    <p class="text-xs text-gray-500 mb-1">= Plafond Diajukan (Rp <?= number_format((int) ($pengajuan['plafond_diajukan'] ?? 0), 0, ',', '.') ?>) ÷ Total Taksasi × 100%</p>
                    <input type="number" step="0.01" id="rasioLtv" readonly value="<?= esc($detail['rasio_ltv'] ?? 0) ?>" class="ipt font-mono font-bold text-base w-40">
                </div>
            </div>
        </div>

        </fieldset>
        <?php if (! $readonly): ?>
        <div class="flex justify-end gap-2 mt-5">
            <a href="<?= base_url('analis/agunan/' . hid_encode((int)$agunan['pengajuan_id'])) ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Detail Agunan
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/custom/searchable-select.js') ?>"></script>
<style>
.lbl { display: block; font-size: .7rem; font-weight: 600; color: #4b5563; margin-bottom: .2rem; text-transform: uppercase; letter-spacing: .04em; }
.req { color: #ef4444; }
.ipt { width: 100%; padding: .45rem .6rem; border: 1px solid #e5e7eb; border-radius: .5rem; font-size: .85rem; }
.tab-btn { padding: .55rem 1rem; font-size: .85rem; font-weight: 600; color: #6b7280; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.tab-active { color: #ea580c; border-bottom-color: #ea580c; }
.cmp-table { border-collapse: collapse; }
.cmp-h { padding: .5rem .6rem; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: 1px solid #e5e7eb; text-align: center; }
.cmp-l { padding: .4rem .6rem; font-weight: 600; color: #374151; border: 1px solid #e5e7eb; background: #f9fafb; min-width: 11rem; }
.cmp-c { padding: .3rem .4rem; border: 1px solid #e5e7eb; min-width: 9rem; }
.cmp-c .ipt { padding: .35rem .5rem; }
.cmp-sec { padding: .35rem .6rem; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #4b5563; background: #eef2f7; border: 1px solid #e5e7eb; }
.frm { display: block; font-size: 10px; font-weight: 400; color: #9ca3af; text-transform: none; letter-spacing: normal; margin-top: 2px; line-height: 1.3; }
</style>
<script>
(function() {
    var plafondDiajukan = <?= (int) ($pengajuan['plafond_diajukan'] ?? 0) ?>;
    var currentYear     = <?= (int) date('Y') ?>;

    function v(id) { var el = document.getElementById(id); return el ? (parseFloat(el.value) || 0) : 0; }
    function vn(name) { var el = document.querySelector('[name="' + name + '"]'); return el ? (parseFloat(el.value) || 0) : 0; }
    function vp(i, field) { var el = document.querySelector('[name="pembanding[' + i + '][' + field + ']"]'); return el ? (parseFloat(el.value) || 0) : 0; }
    function fmt(n) { return Math.round(n).toLocaleString('id-ID'); }
    // pecahan 0–1 (mis. 0.5) → tampil persen rapi (mis. "50%")
    function pctFmt(frac) {
        var s = ((parseFloat(frac) || 0) * 100).toFixed(2).replace(/\.?0+$/, '');
        return (s === '' || s === '-0' ? '0' : s) + '%';
    }

    function tahunPenilaian() {
        var t = document.getElementById('tanggalSurvey');
        if (t && t.value) { var y = parseInt(t.value.substring(0, 4), 10); if (y) return y; }
        return currentYear;
    }

    var ADJ = ['adj_lokasi','adj_dokumen','adj_luas_tanah','adj_bentuk','adj_frontage','adj_jalan',
               'adj_posisi','adj_fasilitas','adj_lingkungan','adj_kontur'];

    // ── Tab switcher ───────────────────────────────────────────
    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var name = this.dataset.tab;
            document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.toggle('tab-active', b === btn); });
            document.querySelectorAll('.tab-panel').forEach(function(p) { p.classList.toggle('hidden', p.dataset.panel !== name); });
        });
    });

    // ── Pembanding → indikasi (F66 per pembanding) & pembebanan (F73/F74 tertimbang) ──
    function recalcPembobotan() {
        var thn = tahunPenilaian();
        var sumBobot = 0, tertimbang = 0; // tertimbang = Σ Market Value (F73)
        for (var i = 1; i < 3; i++) { // hanya pembanding (urutan 1 & 2); obyek (0) tidak dibobot
            var harga    = vp(i, 'harga_penawaran');
            var disc     = vp(i, 'discount');
            var hargaBgn = vp(i, 'harga_bangunan_baru_m2');
            var renov    = vp(i, 'tahun_renovasi');
            var luasBgn  = vp(i, 'luas_bangunan');
            var luasTnh  = vp(i, 'luas_tanah');

            var indikasiProperti = harga * (1 - disc);
            var nilaiBgnM2 = renov > 0 ? (1 - (thn - renov) / 40) * hargaBgn : 0;
            var nilaiBgn   = luasBgn * nilaiBgnM2;
            var nilaiTnh   = indikasiProperti - nilaiBgn;
            var nilaiTnhM2 = luasTnh > 0 ? nilaiTnh / luasTnh : 0;

            var totalAdj = 0;
            ADJ.forEach(function(a) { totalAdj += vp(i, a); });
            var f66 = Math.round(nilaiTnhM2 * (1 + totalAdj)); // Nilai Indikasi pembanding

            var setRO = function(id, val) { var el = document.getElementById(id); if (el) el.value = fmt(val); };
            setRO('f42_' + i, indikasiProperti);
            setRO('f45_' + i, nilaiBgnM2);
            setRO('f46_' + i, nilaiBgn);
            setRO('f47_' + i, nilaiTnh);
            setRO('f48_' + i, nilaiTnhM2);

            var f66El = document.getElementById('f66_' + i);
            if (f66El) f66El.value = fmt(f66);

            // F65 Total Adjustment — informatif (readonly).
            var taEl = document.getElementById('totalAdj_' + i);
            if (taEl) taEl.value = (totalAdj * 100).toFixed(2).replace(/\.?0+$/, '') || '0';

            // Pembebanan: Bobot manual (pecahan 0–1) → Market Value = Bobot × F66.
            var bobot = vp(i, 'bobot');
            var mv    = Math.round(bobot * f66);
            var mvEl  = document.getElementById('mv_' + i);
            if (mvEl) mvEl.value = fmt(mv);

            sumBobot   += bobot;
            tertimbang += mv;
        }

        // Σ Bobot ditampilkan sebagai persen; tandai merah bila ≠ 100%.
        var sb = document.getElementById('sumBobot');
        if (sb) {
            sb.value = (sumBobot * 100).toFixed(2).replace(/\.?0+$/, '') + '%';
            var ok = Math.abs(sumBobot - 1) < 0.0001;
            sb.style.color = ok ? '#15803d' : '#dc2626';
        }

        var f73El = document.getElementById('f73');
        if (f73El) f73El.value = fmt(tertimbang);

        var f74 = tertimbang > 0 ? Math.floor(tertimbang / 100000) * 100000 : 0;
        var f74El = document.getElementById('f74');
        if (f74El) f74El.value = fmt(f74);

        // Push ke nilai indikasi tanah (kesimpulan) bila menghasilkan nilai.
        if (f74 > 0) {
            var disp = document.getElementById('nilaiTanahDisplay');
            if (disp) { disp.value = String(f74); window.ribuan_default(disp); } // sync hidden + trigger recalcTaksasi
        }
    }

    // ── Obyek: Luas Tanah = Σ sertifikat, Luas Bangunan = OTS aktual → sinkron ke Kesimpulan ──
    function recalcObyekLuas() {
        var sumLT = 0;
        document.querySelectorAll('input[name^="sertifikat["][name$="[luas_tanah]"]')
            .forEach(function(el) { sumLT += parseFloat(el.value) || 0; });
        var luasBgnPbg = vn('pbg[luas_bangunan_pbg]');
        var ots = vn('pbg[luas_bangunan_aktual]');
        var set = function(id, val) { var el = document.getElementById(id); if (el) el.value = val; };
        if (sumLT > 0) { set('obyekLuasTanah', sumLT); set('luasTanah', sumLT); }
        if (luasBgnPbg > 0) { set('obyekLuasBangunan', luasBgnPbg); } // Luas Bangunan obyek = Luas Bangunan PBG/PBB
        if (ots > 0) { set('luasBangunan', ots); }                    // Kesimpulan tetap dari OTS aktual
        recalcTaksasi();
    }

    // ── Bangunan → cost approach (sheet Bangunan) ──────────────
    function recalcCostApproach() {
        var thn = tahunPenilaian();
        var set = function(id, val) { var el = document.getElementById(id); if (el) el.value = val; };

        // Per lantai: Volume = luas lantai bila Harga Satuan > 0, else 0; Jumlah = Harga × Volume.
        var luasTotal = 0, volumeTotal = 0, grandTotal = 0;
        for (var i = 1; i <= 3; i++) {
            var luas   = vn('bangunan[luas_lt' + i + ']');
            var harga  = v('bgnHargaSatuan' + i);
            var volume = harga > 0 ? luas : 0;
            var jumlah = harga * volume;
            luasTotal   += luas;
            volumeTotal += volume;
            grandTotal  += jumlah;
            set('bgnVolume' + i, volume ? volume.toLocaleString('id-ID') : '0');
            set('bgnJumlah' + i, fmt(jumlah));
        }
        set('bgnLuasTotal', luasTotal);
        set('bgnVolumeTotal', volumeTotal ? volumeTotal.toLocaleString('id-ID') : '0');
        set('bgnGrandTotal', fmt(grandTotal));

        var hargaM2 = volumeTotal > 0 ? grandTotal / volumeTotal : 0;   // J29
        var biaya   = Math.round(hargaM2);                              // J30 → biaya_baru_m2
        set('bgnHargaM2', fmt(hargaM2));
        set('bgnHargaM2Bulat', fmt(biaya));
        var biayaHidden = document.getElementById('bgnBiayaM2'); if (biayaHidden) biayaHidden.value = biaya;

        var rcn = Math.round(biaya * volumeTotal);                      // J31

        var umur  = vn('bangunan[umur_ekonomis]');
        var pemel = vn('bangunan[persen_pemeliharaan]');
        var lain  = vn('bangunan[persen_lain]');
        var dibangun = vn('bangunan[tahun_dibangun]');

        var umurPersen = (umur > 0 && dibangun > 0) ? (thn - dibangun) / umur : 0;
        var penyusutan = umurPersen - pemel;
        var nilaiPasar = Math.round(rcn * (1 - penyusutan) * (1 - lain));
        var nilaiPasarM2 = volumeTotal > 0 ? Math.round(nilaiPasar / volumeTotal) : 0;
        var nilaiPasarM2Bulat = nilaiPasarM2 > 0 ? Math.floor(nilaiPasarM2 / 100000) * 100000 : 0;

        set('bgnRcn', fmt(rcn));
        set('bgnUmurPersen', pctFmt(umurPersen));
        set('bgnPenyusutan', pctFmt(penyusutan));
        set('bgnNilaiPasar', fmt(nilaiPasar));
        set('bgnNilaiPasarM2', fmt(nilaiPasarM2));
        set('bgnNilaiPasarM2Bulat', fmt(nilaiPasarM2Bulat));

        if (nilaiPasarM2Bulat > 0) {
            var disp = document.getElementById('nilaiBangunanDisplay');
            if (disp) { disp.value = String(nilaiPasarM2Bulat); window.ribuan_default(disp); }
        }
    }

    // ── Kesimpulan Taksasi & LTV ───────────────────────────────
    function recalcTaksasi() {
        var taksasiTanah = Math.round(vn('luas_tanah') * vn('nilai_indikasi_tanah'));
        var taksasiBangunan = Math.round(vn('luas_bangunan') * vn('nilai_indikasi_bangunan'));
        var totalTaksasi = taksasiTanah + taksasiBangunan;
        var maksPlafond = Math.round(totalTaksasi * v('persenLikuidasi') / 100);
        var ltv = totalTaksasi > 0 ? ((plafondDiajukan / totalTaksasi) * 100) : 0;

        var set = function(id, val) { var el = document.getElementById(id); if (el) el.value = fmt(val); };
        set('taksasiTanah', taksasiTanah);
        set('taksasiBangunan', taksasiBangunan);
        set('totalTaksasi', totalTaksasi);
        set('maksPlafond', maksPlafond);

        var ltvEl = document.getElementById('rasioLtv');
        if (ltvEl) ltvEl.value = ltv.toFixed(2);
        var ltvLbl = document.getElementById('ltvLabel');
        if (ltvLbl) ltvLbl.style.color = ltv > 80 ? '#dc2626' : '#374151';
        if (ltvEl) {
            ltvEl.style.background = ltv > 80 ? '#fef2f2' : '#f0fdf4';
            ltvEl.style.color      = ltv > 80 ? '#dc2626' : '#15803d';
        }
    }

    document.querySelectorAll('.calc-taksasi').forEach(function(el) { el.addEventListener('input', recalcTaksasi); });
    document.querySelectorAll('.calc-pembanding').forEach(function(el) { el.addEventListener('input', recalcPembobotan); });

    // Penyesuaian: input persen (mis. 5.33) → sinkron ke hidden pecahan (0.0533) lalu recalc.
    document.querySelectorAll('.adj-pct').forEach(function(el) {
        el.addEventListener('input', function() {
            var hid = document.querySelector(this.dataset.adjTarget);
            if (hid) hid.value = (parseFloat(this.value) || 0) / 100;
            recalcPembobotan();
        });
    });
    // Pembebanan: input bobot persen (mis. 40) → sinkron ke hidden pecahan (0.4) lalu recalc.
    document.querySelectorAll('.bobot-pct').forEach(function(el) {
        el.addEventListener('input', function() {
            var hid = document.querySelector(this.dataset.bobotTarget);
            if (hid) hid.value = (parseFloat(this.value) || 0) / 100;
            recalcPembobotan();
        });
    });
    // Foto pembanding: preview langsung saat file dipilih.
    document.querySelectorAll('.foto-input').forEach(function(el) {
        el.addEventListener('change', function() {
            var img = document.querySelector(this.dataset.preview);
            if (!img) return;
            var file = this.files && this.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function(e) { img.src = e.target.result; img.classList.remove('hidden'); };
            reader.readAsDataURL(file);
        });
    });

    document.querySelectorAll('.calc-bangunan').forEach(function(el) { el.addEventListener('input', recalcCostApproach); });
    document.querySelectorAll('.calc-obyek').forEach(function(el) { el.addEventListener('input', recalcObyekLuas); });

    // Init (urutan: pembanding & bangunan dulu agar nilai indikasi terisi, lalu taksasi)
    recalcObyekLuas();
    recalcPembobotan();
    recalcCostApproach();
    recalcTaksasi();
})();
</script>
<script>
// ── Cascading wilayah (searchable): Provinsi → Kabupaten/Kota → Kecamatan → Kelurahan ──
(function () {
    var KOTA = '<?= base_url('wilayah/kota') ?>';
    var KEC  = '<?= base_url('wilayah/kecamatan') ?>';
    var KEL  = '<?= base_url('wilayah/kelurahan') ?>';

    var prov = document.getElementById('provinsi');
    var kab  = document.getElementById('kabupaten');
    var kec  = document.getElementById('kecamatan');
    var kel  = document.getElementById('kelurahan');
    if (!prov || !kab || !kec || !kel) return;

    function fill(select, items, selectedCode) {
        select.innerHTML = '<option value="">— Pilih —</option>';
        items.forEach(function (it) {
            var opt = document.createElement('option');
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
        var res = await fetch(url);
        fill(target, await res.json(), target.dataset.selected || '');
    }

    prov.addEventListener('change', function () {
        reset(kec); reset(kel);
        if (prov.value) load(KOTA + '/' + prov.value, kab);
        else reset(kab);
    });
    kab.addEventListener('change', function () {
        reset(kel);
        if (kab.value) load(KEC + '/' + kab.value, kec);
        else reset(kec);
    });
    kec.addEventListener('change', function () {
        if (kec.value) load(KEL + '/' + kec.value, kel);
        else reset(kel);
    });

    (async function init() {
        if (!prov.value) return;
        await load(KOTA + '/' + prov.value, kab);
        if (!kab.value) return;
        await load(KEC + '/' + kab.value, kec);
        if (!kec.value) return;
        await load(KEL + '/' + kec.value, kel);
    })();
})();
</script>
<?= $this->endSection() ?>
