<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $readonly = in_array(session('role'), ['sales', 'pimpinan'], true)
        || ! in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'], true);
    $det = $detail ?? [];
    $ba  = $batj  ?? [];
    $pem = [];
    foreach (($pembandings ?? []) as $p) { $pem[(int) ($p['urutan'] ?? 0)] = $p; }

    $sel = function ($cur, $val) { return ((string) $cur === (string) $val) ? 'selected' : ''; };

    // DB driver mengembalikan kolom numerik sbg string — cast eksplisit supaya json_encode
    // menghasilkan number (bukan string) di JS, jika tidak total skor jadi concat string.
    $skorMap = function (array $rows) {
        $out = [];
        foreach ($rows as $r) $out[$r['label']] = (int) $r['skor'];
        return $out;
    };

    // Opsi 7 kriteria scoring — persis DetailAgunanKendaraanModel::SCORE_MAP.
    $optStatusBpkb = [
        'Asli dan sesuai dengan kendaraan/debitur',
        'Asli tetapi terdapat catatan/perbedaan administratif yang masih dapat diterima',
        'Tidak asli / tidak sesuai / bermasalah',
    ];
    // Umur Kendaraan, Jarak Tempuh, Kondisi Body, Service Kendaraan diparameterisasi via
    // superadmin (Master > Kriteria Skor Kendaraan) — label & skor diambil dari $kriteriaOptions.
    $optJarakTempuh   = array_column($kriteriaOptions['jarak_tempuh_kriteria'] ?? [], 'label');
    $optKondisiBody   = array_column($kriteriaOptions['kondisi_body'] ?? [], 'label');
    $optService       = array_column($kriteriaOptions['service_kendaraan'] ?? [], 'label');
    $optUmurKendaraan = array_column($kriteriaOptions['umur_kendaraan_kriteria'] ?? [], 'label');
    $optAsalMerek = [
        'Merek Jepang dengan jaringan purna jual luas',
        'Merek non-Jepang dengan jaringan purna jual cukup luas',
        'Merek dengan jaringan purna jual terbatas',
    ];
    $optMarketability = [
        'Sangat diminati pasar, mudah dijual kembali',
        'Cukup diminati dan relatif mudah dijual kembali',
        'Permintaan pasar terbatas',
        'Sulit dijual kembali / pasar sangat terbatas',
    ];
    $optKategoriKesimpulan = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];
    $optPengikatan = ['Fidusia', 'Lainnya'];
    $optRekomendasi = ['Lanjut Proses', 'Perlu Kajian Ulang', 'Tidak Direkomendasikan'];

    // Field pembanding -> daftar opsi kriteria yang sesuai (namanya tidak selalu 1:1 dgn kelompok).
    $optByField = [
        'umur_kendaraan'    => $optUmurKendaraan,
        'jarak_tempuh'      => $optJarakTempuh,
        'kondisi_body'      => $optKondisiBody,
        'service_kendaraan' => $optService,
    ];

    // Kolom ke-3 "Objek Penilaian" di tabel Data Pembanding (sheet "Inputan").
    // Merk/Model/Tahun read-only dari tab Identitas. Umur/Jarak/Kondisi/Service read-only
    // juga — nilainya relate langsung ke pilihan di section Scoring di bawah (kriteria yang
    // sama, jadi tidak perlu diinput dua kali), disinkron live via JS saat dropdown scoring
    // berubah. Sumber Informasi tetap input teks bebas.
    $objekMap = [
        'merk'              => ['type' => 'readonly', 'value' => $det['merk'] ?? ''],
        'model'             => ['type' => 'readonly', 'value' => $det['tipe'] ?? ''],
        'tahun'             => ['type' => 'readonly', 'value' => $det['tahun_pembuatan'] ?? ''],
        'umur_kendaraan'    => ['type' => 'related', 'span_id' => 'objekUmurKendaraan', 'value' => $det['umur_kendaraan_kriteria'] ?? ''],
        'jarak_tempuh'      => ['type' => 'related', 'span_id' => 'objekJarakTempuh', 'value' => $det['jarak_tempuh_kriteria'] ?? ''],
        'kondisi_body'      => ['type' => 'related', 'span_id' => 'objekKondisiBody', 'value' => $det['kondisi_body'] ?? ''],
        'service_kendaraan' => ['type' => 'related', 'span_id' => 'objekServiceKendaraan', 'value' => $det['service_kendaraan'] ?? ''],
        'sumber_informasi'  => ['type' => 'input', 'name' => 'objek_sumber_informasi', 'value' => $det['objek_sumber_informasi'] ?? 'Debitur'],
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

    <!-- Tab nav (di luar form agar bisa mengontrol panel Dokumen yang punya form sendiri) -->
    <div class="flex flex-wrap gap-1 border-b border-gray-200">
        <button type="button" class="tab-btn tab-active" data-tab="identitas">Identitas</button>
        <button type="button" class="tab-btn" data-tab="verifikasi">Verifikasi Dokumen</button>
        <button type="button" class="tab-btn" data-tab="pembanding">Data Pembanding &amp; Scoring</button>
        <button type="button" class="tab-btn" data-tab="kesimpulan">Kesimpulan &amp; Rekomendasi</button>
        <button type="button" class="tab-btn" data-tab="batj">Berita Acara</button>
    </div>

    <form action="<?= base_url('analis/agunan/kendaraan/store/' . hid_encode((int)$agunan['id'])) ?>" method="post" enctype="multipart/form-data" id="formKendaraan">
        <?= csrf_field() ?>
        <fieldset style="display:contents"<?= $readonly ? ' disabled' : '' ?>>

        <!-- ════════════ PANEL IDENTITAS ════════════ -->
        <div class="tab-panel space-y-5" data-panel="identitas">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Header Penilaian</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="lbl">Tanggal Pemeriksaan</label><input type="date" name="tanggal_survey" value="<?= esc($det['tanggal_survey'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Penilai 1</label><input type="text" name="nama_penilai" value="<?= esc($det['nama_penilai'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Penilai 2</label><input type="text" name="nama_penilai_2" value="<?= esc($det['nama_penilai_2'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tujuan Penilaian</label><input type="text" name="tujuan_penilaian" value="<?= esc($det['tujuan_penilaian'] ?? 'Penilaian Baru') ?>" class="ipt"></div>
                <div class="md:col-span-2"><label class="lbl">Jenis Penggunaan Kendaraan</label><input type="text" name="jenis_penggunaan_kendaraan" value="<?= esc($det['jenis_penggunaan_kendaraan'] ?? '') ?>" placeholder="cth. kendaraan konsumtif > 3 tahun roda 2 atau 4" class="ipt"></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Identitas Kendaraan</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="lbl">Jenis Kendaraan</label>
                    <select name="jenis" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <option value="Mobil" <?= $sel($det['jenis'] ?? '', 'Mobil') ?>>Mobil</option>
                        <option value="Motor" <?= $sel($det['jenis'] ?? '', 'Motor') ?>>Motor</option>
                    </select>
                </div>
                <div><label class="lbl">Merk</label><input type="text" name="merk" value="<?= esc($det['merk'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tipe / Model</label><input type="text" name="tipe" value="<?= esc($det['tipe'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Varian</label><input type="text" name="varian" value="<?= esc($det['varian'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tahun Pembuatan</label><input type="number" name="tahun_pembuatan" value="<?= esc($det['tahun_pembuatan'] ?? '') ?>" placeholder="cth 2018" class="ipt"></div>
                <div><label class="lbl">Warna</label><input type="text" name="warna" value="<?= esc($det['warna'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nomor Polisi</label><input type="text" name="no_polisi" value="<?= esc($det['no_polisi'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Transmisi</label>
                    <select name="transmisi" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Manual', 'Automatic'] as $t): ?>
                        <option value="<?= $t ?>" <?= $sel($det['transmisi'] ?? '', $t) ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Bahan Bakar</label>
                    <select name="bahan_bakar" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Bensin', 'Solar', 'Listrik'] as $bb): ?>
                        <option value="<?= $bb ?>" <?= $sel($det['bahan_bakar'] ?? '', $bb) ?>><?= $bb ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label class="lbl">Kilometer (Odometer)</label><input type="number" name="kilometer" value="<?= esc($det['kilometer'] ?? 0) ?>" min="0" class="ipt"></div>
            </div>
        </div>
        </div><!-- /panel identitas -->

        <!-- ════════════ PANEL VERIFIKASI DOKUMEN ════════════ -->
        <div class="tab-panel space-y-5 hidden" data-panel="verifikasi">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Kepemilikan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="lbl">Nama Pemilik di BPKB</label><input type="text" name="nama_pemilik_bpkb" value="<?= esc($det['nama_pemilik_bpkb'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nama Pemilik Saat Ini (Kwitansi Terakhir)</label><input type="text" name="nama_pemilik_saat_ini" value="<?= esc($det['nama_pemilik_saat_ini'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">NIK Pemilik</label><input type="text" name="nik_pemilik" value="<?= esc($det['nik_pemilik'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Hubungan dengan Debitur</label>
                    <select name="hubungan_debitur" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Diri Sendiri', 'Suami/Istri', 'Orang Tua', 'Saudara', 'Lainnya'] as $h): ?>
                        <option value="<?= $h ?>" <?= $sel($det['hubungan_debitur'] ?? '', $h) ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2"><label class="lbl">Alamat Pemilik</label><textarea name="alamat_pemilik" rows="2" class="ipt"><?= esc($det['alamat_pemilik'] ?? '') ?></textarea></div>
            </div>
            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg">
                <i class="fa-solid fa-circle-info mr-1"></i> Jika Nama Pemilik BPKB ≠ Debitur, wajib melampirkan dokumen pengalihan (kwitansi/BBN blanko bermaterai &amp; surat kuasa) agar pengikatan fidusia sah.
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Dokumen Kendaraan</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="lbl">Nomor Faktur</label><input type="text" name="no_faktur" value="<?= esc($det['no_faktur'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nomor BPKB</label><input type="text" name="no_bpkb" value="<?= esc($det['no_bpkb'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nomor STNK</label><input type="text" name="no_stnk" value="<?= esc($det['no_stnk'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Nomor Mesin</label><input type="text" name="no_mesin" value="<?= esc($det['no_mesin'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Bukti Gesek Mesin</label>
                    <select name="bukti_gesek_mesin" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <option value="Ya" <?= $sel($det['bukti_gesek_mesin'] ?? '', 'Ya') ?>>Ya</option>
                        <option value="Tidak" <?= $sel($det['bukti_gesek_mesin'] ?? '', 'Tidak') ?>>Tidak</option>
                    </select>
                </div>
                <div></div>
                <div><label class="lbl">Nomor Rangka</label><input type="text" name="no_rangka" value="<?= esc($det['no_rangka'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Bukti Gesek Rangka</label>
                    <select name="bukti_gesek_rangka" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <option value="Ada" <?= $sel($det['bukti_gesek_rangka'] ?? '', 'Ada') ?>>Ada</option>
                        <option value="Tidak Ada" <?= $sel($det['bukti_gesek_rangka'] ?? '', 'Tidak Ada') ?>>Tidak Ada</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Check Samsat</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="lbl">Check Samsat</label>
                    <select name="check_samsat" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <option value="Ya" <?= $sel($det['check_samsat'] ?? '', 'Ya') ?>>Ya</option>
                        <option value="Tidak" <?= $sel($det['check_samsat'] ?? '', 'Tidak') ?>>Tidak</option>
                    </select>
                </div>
                <div>
                    <label class="lbl">Hasil Pengecekan</label>
                    <select name="hasil_pengecekan_samsat" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <option value="Sesuai" <?= $sel($det['hasil_pengecekan_samsat'] ?? '', 'Sesuai') ?>>Sesuai</option>
                        <option value="Tidak Sesuai" <?= $sel($det['hasil_pengecekan_samsat'] ?? '', 'Tidak Sesuai') ?>>Tidak Sesuai</option>
                    </select>
                </div>
                <div><label class="lbl">Petugas Samsat</label><input type="text" name="petugas_samsat" value="<?= esc($det['petugas_samsat'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">No. Telepon Petugas</label><input type="text" name="no_telp_petugas_samsat" value="<?= esc($det['no_telp_petugas_samsat'] ?? '') ?>" class="ipt"></div>
            </div>
        </div>
        </div><!-- /panel verifikasi -->

        <!-- ════════════ PANEL DATA PEMBANDING ════════════ -->
        <div class="tab-panel space-y-5 hidden" data-panel="pembanding">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Data Pembanding (2 kendaraan sejenis)</h3>
            <p class="text-xs text-gray-500">Harga Taksasi = Harga Penawaran × (100% − Diskon%). Total Nilai Indikasi (Pasar) Awal = rata-rata Harga Taksasi kedua pembanding.</p>
            <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200">
                <thead><tr class="bg-gray-100 text-gray-700 text-xs">
                    <th class="cmp-h text-left w-48">Data Pembanding</th>
                    <th class="cmp-h">Pembanding 1</th>
                    <th class="cmp-h">Pembanding 2</th>
                    <th class="cmp-h">Objek Penilaian</th>
                </tr></thead>
                <tbody>
                    <tr><td class="cmp-h">Foto</td>
                        <?php for ($i = 1; $i <= 2; $i++): $p = $pem[$i] ?? []; $hasFoto = ! empty($p['foto_path']); ?>
                        <td class="cmp-c">
                            <img id="fotoPreview<?= $i ?>" class="w-20 h-20 object-cover rounded border border-gray-200 mb-1 <?= $hasFoto ? '' : 'hidden' ?>"
                                 src="<?= $hasFoto ? base_url('analis/agunan/pembanding-kendaraan/foto/' . hid_encode((int)$p['id'])) : '' ?>" alt="Foto">
                            <input type="file" name="pembanding[<?= $i ?>][foto]" accept=".jpg,.jpeg,.png" class="ipt text-xs"
                                   onchange="prevFoto(this,<?= $i ?>)">
                        </td>
                        <?php endfor; ?>
                        <?php $hasFotoObjek = ! empty($det['foto_objek_path']); ?>
                        <td class="cmp-c">
                            <img id="fotoPreviewObjek" class="w-20 h-20 object-cover rounded border border-gray-200 mb-1 <?= $hasFotoObjek ? '' : 'hidden' ?>"
                                 src="<?= $hasFotoObjek ? base_url('analis/agunan/objek-kendaraan/foto/' . hid_encode((int)$det['id'])) : '' ?>" alt="Foto Objek Penilaian">
                            <input type="file" name="foto_objek" accept=".jpg,.jpeg,.png" class="ipt text-xs"
                                   onchange="prevFotoObjek(this)">
                        </td>
                    </tr>
                    <?php
                    $rows = [
                        'merk' => 'Merk', 'model' => 'Model', 'tahun' => 'Tahun',
                        'umur_kendaraan' => 'Umur Kendaraan', 'jarak_tempuh' => 'Jarak Tempuh',
                        'kondisi_body' => 'Kondisi Body', 'service_kendaraan' => 'Service Kendaraan',
                        'sumber_informasi' => 'Sumber Informasi',
                    ];
                    foreach ($rows as $field => $label): ?>
                    <tr><td class="cmp-h"><?= esc($label) ?></td>
                        <?php for ($i = 1; $i <= 2; $i++): $p = $pem[$i] ?? []; ?>
                        <td class="cmp-c">
                        <?php if (isset($optByField[$field])): ?>
                            <select name="pembanding[<?= $i ?>][<?= $field ?>]" class="ipt text-xs bg-white">
                                <option value="">— Pilih —</option>
                                <?php foreach ($optByField[$field] as $o): ?><option value="<?= esc($o) ?>" <?= $sel($p[$field] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="<?= $field === 'tahun' ? 'number' : 'text' ?>" name="pembanding[<?= $i ?>][<?= $field ?>]" value="<?= esc($p[$field] ?? '') ?>" class="ipt text-xs">
                        <?php endif; ?>
                        </td>
                        <?php endfor; ?>
                        <?php $om = $objekMap[$field]; ?>
                        <?php if ($om['type'] === 'readonly'): ?>
                        <td class="cmp-c bg-gray-50 text-gray-600"><?= esc($om['value']) ?: '—' ?></td>
                        <?php elseif ($om['type'] === 'related'): ?>
                        <td class="cmp-c bg-gray-50 text-gray-600"><span id="<?= esc($om['span_id']) ?>"><?= esc($om['value']) ?: '—' ?></span></td>
                        <?php else: ?>
                        <td class="cmp-c"><input type="text" name="<?= $om['name'] ?>" value="<?= esc($om['value']) ?>" class="ipt text-xs"></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td class="cmp-h">Harga Penawaran (Rp)</td>
                        <?php for ($i = 1; $i <= 2; $i++): $p = $pem[$i] ?? []; ?>
                        <td class="cmp-c"><input type="number" name="pembanding[<?= $i ?>][harga_penawaran]" id="hargaPenawaran<?= $i ?>" value="<?= esc($p['harga_penawaran'] ?? 0) ?>" min="0" class="ipt text-xs calc-pembanding"></td>
                        <?php endfor; ?>
                        <td class="cmp-c text-gray-400 text-center">—</td>
                    </tr>
                    <tr><td class="cmp-h">Diskon (%)</td>
                        <?php for ($i = 1; $i <= 2; $i++): $p = $pem[$i] ?? []; ?>
                        <td class="cmp-c"><input type="number" step="0.01" name="pembanding[<?= $i ?>][diskon_persen]" id="diskon<?= $i ?>" value="<?= esc($p['diskon_persen'] ?? 15) ?>" min="0" max="100" class="ipt text-xs calc-pembanding"></td>
                        <?php endfor; ?>
                        <td class="cmp-c text-gray-400 text-center">—</td>
                    </tr>
                    <tr class="bg-amber-50 font-semibold"><td class="cmp-h">Harga Taksasi (Rp)</td>
                        <?php for ($i = 1; $i <= 2; $i++): $p = $pem[$i] ?? []; ?>
                        <td class="cmp-c"><input type="text" id="hargaTaksasi<?= $i ?>" readonly value="<?= number_format((int)($p['harga_taksasi'] ?? 0), 0, ',', '.') ?>" class="ipt text-xs bg-amber-50 font-mono"></td>
                        <?php endfor; ?>
                        <td class="cmp-c">
                            <input type="text" inputmode="numeric" data-ribuan data-target="#hargaObjekHidden"
                                   value="<?= esc($det['harga_kendaraan_objek'] ?? '') ?>" placeholder="0"
                                   class="ipt text-xs bg-amber-50 font-mono">
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Harga Kendaraan Objek Agunan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Harga Kendaraan Bermotor (referensi)</label>
                    <input type="text" id="hargaObjekDisplay" readonly
                           value="<?= number_format((int)($det['harga_kendaraan_objek'] ?? 0), 0, ',', '.') ?>"
                           class="ipt bg-gray-50 font-mono text-gray-600">
                    <input type="hidden" name="harga_kendaraan_objek" id="hargaObjekHidden" value="<?= esc($det['harga_kendaraan_objek'] ?? 0) ?>">
                    <p class="frm">Diisi lewat kolom "Objek Penilaian" pada tabel Data Pembanding (baris Harga Taksasi) — bersifat referensi, tidak ikut dihitung ke Total Nilai Indikasi Pasar Awal.</p>
                </div>
                <div>
                    <label class="lbl font-semibold text-amber-700">Total Nilai Indikasi (Pasar) Awal Kendaraan Bermotor</label>
                    <input type="text" id="totalIndikasiAwal" readonly value="<?= number_format((int)($det['total_nilai_indikasi_pasar_awal'] ?? 0), 0, ',', '.') ?>" class="ipt bg-amber-50 font-mono text-amber-800 font-semibold">
                    <p class="frm">= Rata-rata Harga Taksasi Pembanding 1 &amp; 2. Maksimal taksasi tidak boleh melebihi harga rata-rata pembanding atau harga faktur/invoice pembelian.</p>
                </div>
            </div>
        </div>

        <!-- ════════════ SCORING (bagian dari tab Data Pembanding & Scoring) ════════════ -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Scoring Kendaraan Bermotor</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Status BPKB</label>
                    <select name="status_bpkb" class="ipt bg-white calc-skor" data-map="status_bpkb">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optStatusBpkb as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['status_bpkb'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Jarak Tempuh</label>
                    <select name="jarak_tempuh_kriteria" class="ipt bg-white calc-skor" data-map="jarak_tempuh_kriteria">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optJarakTempuh as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['jarak_tempuh_kriteria'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Kondisi Body</label>
                    <select name="kondisi_body" class="ipt bg-white calc-skor" data-map="kondisi_body">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optKondisiBody as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['kondisi_body'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Service Kendaraan</label>
                    <select name="service_kendaraan" class="ipt bg-white calc-skor" data-map="service_kendaraan">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optService as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['service_kendaraan'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Umur Kendaraan</label>
                    <select name="umur_kendaraan_kriteria" class="ipt bg-white calc-skor" data-map="umur_kendaraan_kriteria">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optUmurKendaraan as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['umur_kendaraan_kriteria'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Asal / Merek Kendaraan</label>
                    <select name="asal_merek" class="ipt bg-white calc-skor" data-map="asal_merek">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optAsalMerek as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['asal_merek'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Marketability</label>
                    <select name="marketability_kriteria" class="ipt bg-white calc-skor" data-map="marketability_kriteria">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optMarketability as $o): ?><option value="<?= esc($o) ?>" <?= $sel($det['marketability_kriteria'] ?? '', $o) ?>><?= esc($o) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2"><label class="lbl">Catatan Survey</label><textarea name="catatan_survey" rows="2" class="ipt"><?= esc($det['catatan_survey'] ?? '') ?></textarea></div>
                <div class="md:col-span-2 text-xs text-gray-500">
                    Total Skor: <span id="totalSkor" class="font-semibold text-gray-700">0</span><span class="text-gray-400">/<span id="maxSkor"><?= (int) $maxTotalSkor ?></span></span>
                    — <span id="kategoriSkor" class="font-semibold">—</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-orange-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Taksasi &amp; Cash Equivalent Value (CEV)</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="lbl font-semibold text-amber-700">Nilai Indikasi (Pasar) Kendaraan Bermotor</label>
                    <input type="text" id="nilaiIndikasiPasar" readonly value="<?= number_format((int)($det['nilai_indikasi_pasar_kendaraan'] ?? 0), 0, ',', '.') ?>" class="ipt bg-amber-50 font-mono text-amber-800 font-semibold">
                    <p class="frm">= Total Nilai Indikasi Pasar Awal × Persentase Skor</p>
                </div>
                <div>
                    <label class="lbl">Cash Equivalent Factor (CEF) (%)</label>
                    <input type="number" step="1" min="0" max="100" id="cefPercent" value="<?= (float) ($det['cash_equivalent_factor'] ?? 0.5) * 100 ?>" class="ipt">
                    <input type="hidden" name="cash_equivalent_factor" id="cef" value="<?= esc($det['cash_equivalent_factor'] ?? '0.5') ?>">
                </div>
                <div class="md:col-span-3">
                    <label class="lbl font-bold text-orange-700">Nilai CEV (Cash Equivalent Value)</label>
                    <input type="text" id="nilaiCev" readonly value="<?= number_format((int)($det['nilai_cev'] ?? 0), 0, ',', '.') ?>" class="ipt bg-orange-50 font-mono text-orange-800 font-bold text-base">
                    <p class="frm">= Nilai Indikasi Pasar Kendaraan × Cash Equivalent Factor — nilai ini yang tersimpan sebagai Nilai Taksasi Agunan.</p>
                </div>
            </div>
        </div>
        </div><!-- /panel pembanding -->

        <!-- ════════════ PANEL KESIMPULAN & REKOMENDASI ════════════ -->
        <div class="tab-panel space-y-5 hidden" data-panel="kesimpulan">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Kesimpulan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Marketability</label>
                    <select name="kesimpulan_marketability" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optKategoriKesimpulan as $o): ?><option value="<?= $o ?>" <?= $sel($det['kesimpulan_marketability'] ?? '', $o) ?>><?= $o ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="lbl">Status Penguasaan</label><input type="text" name="status_penguasaan" value="<?= esc($det['status_penguasaan'] ?? '') ?>" placeholder="cth. Digunakan Sendiri" class="ipt"></div>
                <div>
                    <label class="lbl">Pengikatan</label>
                    <select name="pengikatan" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optPengikatan as $o): ?><option value="<?= $o ?>" <?= $sel($det['pengikatan'] ?? '', $o) ?>><?= $o ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div></div>
                <div class="md:col-span-2"><label class="lbl">Permasalahan</label><textarea name="permasalahan" rows="2" class="ipt"><?= esc($det['permasalahan'] ?? '') ?></textarea></div>
                <div class="md:col-span-2"><label class="lbl">Lain-lain</label><textarea name="lain_lain" rows="2" class="ipt"><?= esc($det['lain_lain'] ?? '') ?></textarea></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Rekomendasi</h3>
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="lbl">Rekomendasi</label>
                    <select name="rekomendasi" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach ($optRekomendasi as $o): ?><option value="<?= $o ?>" <?= $sel($det['rekomendasi'] ?? '', $o) ?>><?= $o ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="lbl">Catatan Rekomendasi</label><textarea name="catatan_rekomendasi" rows="3" class="ipt"><?= esc($det['catatan_rekomendasi'] ?? '') ?></textarea></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Pengikatan Fidusia &amp; Asuransi</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="lbl">No. Sertifikat Fidusia</label><input type="text" name="no_sertifikat_fidusia" value="<?= esc($det['no_sertifikat_fidusia'] ?? '') ?>" class="ipt"></div>
                <div><label class="lbl">Tgl Fidusia</label><input type="date" name="tgl_fidusia" value="<?= esc($det['tgl_fidusia'] ?? '') ?>" class="ipt"></div>
                <div></div>
                <div><label class="lbl">Polis Asuransi</label><input type="text" name="polis_asuransi" value="<?= esc($det['polis_asuransi'] ?? '') ?>" class="ipt"></div>
                <div>
                    <label class="lbl">Jenis Asuransi</label>
                    <select name="jenis_asuransi" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['All Risk', 'TLO'] as $ja): ?>
                        <option value="<?= $ja ?>" <?= $sel($det['jenis_asuransi'] ?? '', $ja) ?>><?= $ja ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label class="lbl">Tgl Akhir Polis</label><input type="date" name="tgl_akhir_polis" value="<?= esc($det['tgl_akhir_polis'] ?? '') ?>" class="ipt"></div>
            </div>
        </div>
        </div><!-- /panel kesimpulan -->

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

    <!-- ════════════ PANEL BERITA ACARA ════════════ -->
    <div class="tab-panel space-y-5 hidden" data-panel="batj">
        <form action="<?= base_url('analis/agunan/kendaraan/store/' . hid_encode((int)$agunan['id'])) ?>" method="post">
            <?= csrf_field() ?>
            <fieldset style="display:contents"<?= $readonly ? ' disabled' : '' ?>>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800">Berita Acara Taksasi Jaminan (BATJ)</h3>
                    <a href="<?= base_url('analis/agunan/batj/' . hid_encode((int)$agunan['id'])) ?>" target="_blank"
                       class="px-3 py-1.5 text-xs bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100">
                        <i class="fa-solid fa-print mr-1"></i> Cetak BATJ
                    </a>
                </div>
                <p class="text-xs text-gray-500">Cetak memakai data tersimpan terakhir — simpan dulu sebelum mencetak.</p>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div><label class="lbl">Tanggal Berita Acara</label><input type="date" name="batj[tanggal_ba]" value="<?= esc($ba['tanggal_ba'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Pelaksana / Analis</label><input type="text" name="batj[pelaksana_analis]" value="<?= esc($ba['pelaksana_analis'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Kepala Unit</label><input type="text" name="batj[kepala_unit]" value="<?= esc($ba['kepala_unit'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Pendamping</label><input type="text" name="batj[pendamping]" value="<?= esc($ba['pendamping'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Hubungan Pemilik</label><input type="text" name="batj[hubungan_pemilik]" value="<?= esc($ba['hubungan_pemilik'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Tujuan Fasilitas</label><input type="text" name="batj[tujuan_fasilitas]" value="<?= esc($ba['tujuan_fasilitas'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">No. Surat Permohonan</label><input type="text" name="batj[no_surat_permohonan]" value="<?= esc($ba['no_surat_permohonan'] ?? '') ?>" class="ipt"></div>
                    <div><label class="lbl">Tanggal Surat</label><input type="date" name="batj[tgl_surat]" value="<?= esc($ba['tgl_surat'] ?? '') ?>" class="ipt"></div>
                    <div></div>
                    <div class="md:col-span-3"><label class="lbl">Asumsi &amp; Syarat Pembatasan</label><textarea name="batj[asumsi_syarat]" rows="3" class="ipt"><?= esc($ba['asumsi_syarat'] ?? '') ?></textarea></div>
                    <div class="md:col-span-3"><label class="lbl font-semibold text-gray-700">Kesimpulan &amp; Rekomendasi</label><textarea name="batj[kesimpulan_rekomendasi]" rows="3" class="ipt"><?= esc($ba['kesimpulan_rekomendasi'] ?? '') ?></textarea></div>
                </div>
            </div>
            <?php if (! $readonly): ?>
            <div class="flex justify-end gap-2 mt-5">
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    <i class="fa-solid fa-save mr-1"></i> Simpan Berita Acara
                </button>
            </div>
            <?php endif; ?>
            </fieldset>
        </form>
    </div><!-- /panel batj -->

</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
.lbl { display: block; font-size: .7rem; font-weight: 600; color: #4b5563; margin-bottom: .2rem; text-transform: uppercase; letter-spacing: .04em; }
.ipt { width: 100%; padding: .45rem .6rem; border: 1px solid #e5e7eb; border-radius: .5rem; font-size: .85rem; }
.tab-btn { padding: .55rem 1rem; font-size: .85rem; font-weight: 600; color: #6b7280; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.tab-active { color: #ea580c; border-bottom-color: #ea580c; }
.frm { display: block; font-size: 10px; font-weight: 400; color: #9ca3af; text-transform: none; letter-spacing: normal; margin-top: 2px; line-height: 1.3; }
.cmp-h { padding: 6px 10px; border: 1px solid #e5e7eb; background: #f9fafb; font-size: 11px; font-weight: 600; color: #374151; text-align: left; white-space: nowrap; }
.cmp-c { padding: 6px 10px; border: 1px solid #e5e7eb; }
</style>
<script>
(function () {
    // Peta skor 7 kriteria — mirror DetailAgunanKendaraanModel::SCORE_MAP (jangan percaya nilai dari klien; server hitung ulang).
    var SCORE_MAP = {
        status_bpkb: {
            'Asli dan sesuai dengan kendaraan/debitur': 2,
            'Asli tetapi terdapat catatan/perbedaan administratif yang masih dapat diterima': 1,
            'Tidak asli / tidak sesuai / bermasalah': 0
        },
        // 4 kriteria di bawah ini diparameterisasi via superadmin (Master > Kriteria Skor Kendaraan) —
        // dibangun dari $kriteriaOptions (server) supaya live-preview match hitungan server.
        jarak_tempuh_kriteria: <?= json_encode($skorMap($kriteriaOptions['jarak_tempuh_kriteria'] ?? []), JSON_UNESCAPED_UNICODE) ?>,
        kondisi_body: <?= json_encode($skorMap($kriteriaOptions['kondisi_body'] ?? []), JSON_UNESCAPED_UNICODE) ?>,
        service_kendaraan: <?= json_encode($skorMap($kriteriaOptions['service_kendaraan'] ?? []), JSON_UNESCAPED_UNICODE) ?>,
        umur_kendaraan_kriteria: <?= json_encode($skorMap($kriteriaOptions['umur_kendaraan_kriteria'] ?? []), JSON_UNESCAPED_UNICODE) ?>,
        asal_merek: {
            'Merek Jepang dengan jaringan purna jual luas': 2,
            'Merek non-Jepang dengan jaringan purna jual cukup luas': 1,
            'Merek dengan jaringan purna jual terbatas': 0
        },
        marketability_kriteria: {
            'Sangat diminati pasar, mudah dijual kembali': 3,
            'Cukup diminati dan relatif mudah dijual kembali': 2,
            'Permintaan pasar terbatas': 1,
            'Sulit dijual kembali / pasar sangat terbatas': 0
        }
    };
    // Band sbg pecahan dari total skor maksimum — mirror DetailAgunanKendaraanModel::KATEGORI_BAND.
    var BAND = [
        { minFraction: 15 / 16, persen: 100, label: 'Sangat Baik' },
        { minFraction: 12 / 16, persen: 90, label: 'Baik' },
        { minFraction: 8 / 16, persen: 80, label: 'Cukup' },
        { minFraction: 0, persen: 60, label: 'Kurang' }
    ];
    var MAX_TOTAL = <?= (int) $maxTotalSkor ?>;

    function el(id) { return document.getElementById(id); }
    function fmt(n) { return Math.round(n).toLocaleString('id-ID'); }
    function nv(name) { var e = document.querySelector('[name="' + name + '"]'); return e ? (parseFloat(e.value) || 0) : 0; }

    // ── Tab switcher ──
    document.querySelectorAll('.tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.toggle('tab-active', b === btn); });
            document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.toggle('hidden', p.dataset.panel !== btn.dataset.tab); });
        });
    });

    // ── Foto preview per pembanding ──
    window.prevFoto = function (input, i) {
        var img = el('fotoPreview' + i);
        if (! img || ! input.files || ! input.files[0]) return;
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('hidden');
    };

    // ── Foto preview objek penilaian ──
    window.prevFotoObjek = function (input) {
        var img = el('fotoPreviewObjek');
        if (! img || ! input.files || ! input.files[0]) return;
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('hidden');
    };

    // ── Sinkronkan tampilan read-only "Harga Kendaraan Bermotor (referensi)"
    //    dengan input Harga Taksasi kolom Objek Penilaian (satu sumber: harga_kendaraan_objek) ──
    var hargaObjekHidden  = el('hargaObjekHidden');
    var hargaObjekDisplay = el('hargaObjekDisplay');
    if (hargaObjekHidden && hargaObjekDisplay) {
        hargaObjekHidden.addEventListener('input', function () {
            hargaObjekDisplay.value = fmt(parseFloat(this.value) || 0);
        });
    }

    // ── CEF ditampilkan sebagai persentase (mis. 50), disimpan sebagai desimal 0–1 di field hidden ──
    var cefPercent = el('cefPercent');
    var cef        = el('cef');
    if (cefPercent && cef) {
        cefPercent.addEventListener('input', function () {
            cef.value = (parseFloat(this.value) || 0) / 100;
            recalcValuasi();
        });
    }

    // ── Harga Taksasi per pembanding + Total Nilai Indikasi Awal ──
    function recalcPembanding() {
        var taksasi = [];
        for (var i = 1; i <= 2; i++) {
            var penawaran = nv('pembanding[' + i + '][harga_penawaran]');
            var diskon    = nv('pembanding[' + i + '][diskon_persen]');
            var t = Math.round(penawaran * (1 - diskon / 100));
            taksasi.push(t);
            if (el('hargaTaksasi' + i)) el('hargaTaksasi' + i).value = fmt(t);
        }
        var rata = Math.round((taksasi[0] + taksasi[1]) / 2);
        if (el('totalIndikasiAwal')) el('totalIndikasiAwal').value = fmt(rata);
        return rata;
    }

    // ── Skor 7 kriteria ──
    // Kriteria dinamis yang nilainya juga ditampilkan (readonly) di kolom Objek Penilaian.
    var OBJEK_SPAN_ID = {
        umur_kendaraan_kriteria: 'objekUmurKendaraan',
        jarak_tempuh_kriteria: 'objekJarakTempuh',
        kondisi_body: 'objekKondisiBody',
        service_kendaraan: 'objekServiceKendaraan'
    };

    function recalcSkor() {
        var total = 0;
        Object.keys(SCORE_MAP).forEach(function (field) {
            var sel = document.querySelector('[name="' + field + '"]');
            var val = sel ? sel.value : '';
            total += (SCORE_MAP[field][val] !== undefined) ? SCORE_MAP[field][val] : 0;

            var objekSpanId = OBJEK_SPAN_ID[field];
            if (objekSpanId && el(objekSpanId)) el(objekSpanId).textContent = val || '—';
        });
        var fraction = MAX_TOTAL > 0 ? total / MAX_TOTAL : 0;
        var band = BAND[BAND.length - 1];
        for (var i = 0; i < BAND.length; i++) { if (fraction >= BAND[i].minFraction) { band = BAND[i]; break; } }
        if (el('totalSkor')) el('totalSkor').textContent = total;
        if (el('kategoriSkor')) el('kategoriSkor').textContent = band.label + ' (' + band.persen + '%)';
        return band.persen;
    }

    // ── Nilai Indikasi Pasar & Nilai CEV ──
    function recalcValuasi() {
        var totalIndikasiAwal = recalcPembanding();
        var persentaseSkor    = recalcSkor();
        var nilaiIndikasiPasar = Math.round(totalIndikasiAwal * persentaseSkor / 100);
        var cef = nv('cash_equivalent_factor');
        var nilaiCev = Math.round(nilaiIndikasiPasar * cef);
        if (el('nilaiIndikasiPasar')) el('nilaiIndikasiPasar').value = fmt(nilaiIndikasiPasar);
        if (el('nilaiCev')) el('nilaiCev').value = fmt(nilaiCev);
    }

    document.querySelectorAll('.calc-pembanding, .calc-skor').forEach(function (e) {
        e.addEventListener('input', recalcValuasi);
        e.addEventListener('change', recalcValuasi);
    });

    recalcValuasi();
})();
</script>
<?= $this->endSection() ?>
