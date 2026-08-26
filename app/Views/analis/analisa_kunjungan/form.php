<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $role     = session('role');
    $readonly = in_array($role, ['sales', 'pimpinan'], true)
        || ! in_array($pengajuan['status'], ['UNDER_REVIEW', 'RETURN_TO_ANALYST', 'READY_TO_RECOMMEND'], true); // hanya lihat: sales/pimpinan, atau analis pada pengajuan yang sudah selesai
    $backUrl  = match ($role) {
        'sales'    => base_url('sales/prospek/view/' . hid_encode((int)$pengajuan['id'])),
        'pimpinan' => base_url('pimpinan/antrian/view/' . hid_encode((int)$pengajuan['id'])),
        default    => base_url('analis/antrian/view/' . hid_encode((int)$pengajuan['id'])),
    };
?>
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5">

    <a href="<?= $backUrl ?>" class="text-sm text-gray-500 hover:text-primary-600">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Detail Pengajuan
    </a>

    <?php if ($readonly): ?>
    <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg">
        <i class="fa-solid fa-lock mr-1"></i> Mode lihat saja — data analisa tidak dapat diubah.
    </div>
    <?php endif; ?>

    <form action="<?= base_url('analis/kunjungan/store/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" id="formKunjungan">
        <?= csrf_field() ?>
        <fieldset style="display:contents"<?= $readonly ? ' disabled' : '' ?>>

        <!-- OTS -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Data Lapangan (OTS)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 md:col-span-2 grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                    <div><span class="text-gray-500 block">No. Aplikasi</span><b><?= esc($pengajuan['no_aplikasi'] ?? '—') ?></b></div>
                    <div><span class="text-gray-500 block">Debitur</span><b><?= esc($pengajuan['debitur_nama'] ?? '—') ?></b></div>
                    <div><span class="text-gray-500 block">No. HP</span><?= esc($pengajuan['debitur_hp'] ?? '—') ?></div>
                    <div><span class="text-gray-500 block">Tujuan</span><?= esc($pengajuan['tujuan_kredit'] ?? '—') ?></div>
                </div>
                <div>
                    <label class="lbl">Nama Orang yang Ditemui</label>
                    <input type="text" name="nama_yang_ditemui" value="<?= esc(old('nama_yang_ditemui', $existing['nama_yang_ditemui'] ?? '')) ?>" class="ipt">
                </div>
                <div>
                    <label class="lbl">Hubungan dengan Pemohon</label>
                    <select name="hubungan_pemohon" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Pemohon Sendiri','Orang Tua','Anak','Tetangga','Lainnya'] as $h): ?>
                        <option value="<?= $h ?>" <?= (old('hubungan_pemohon', $existing['hubungan_pemohon'] ?? '') === $h) ? 'selected' : '' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Data Usaha — direlasikan ketat ke usaha Lembar Analisa 1 (Keuangan) -->
        <?php $usahaProfil = $usahaProfil ?? []; ?>
        <?php if (empty($usahaProfil)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-3">
            <h3 class="text-base font-semibold text-gray-800">Data Usaha</h3>
            <div class="text-sm text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2.5 rounded-lg">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Belum ada data usaha. Isi <a href="<?= base_url('analis/keuangan/' . hid_encode((int)$pengajuan['id'])) ?>" class="font-semibold underline">Lembar Analisa 1 — Keuangan</a> dahulu (bagian Sumber Pendapatan / Usaha) untuk menambahkan Data Usaha di sini.
            </div>
        </div>
        <?php else: ?>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Data Usaha</h2>
            <span class="text-xs text-gray-400">Jumlah & nama usaha ikut Lembar Analisa 1 — Keuangan</span>
        </div>
        <?php foreach ($usahaProfil as $i => $up): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">
                Usaha #<?= $i + 1 ?> — <?= esc($up['nama_usaha'] ?: '(belum diberi nama)') ?>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Bidang Usaha</label>
                    <input type="text" name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][bidang_usaha]" value="<?= esc(old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.bidang_usaha', $up['bidang_usaha'] ?? '')) ?>" class="ipt">
                </div>
                <div class="flex gap-2">
                    <div class="flex-1">
                        <label class="lbl">Lama Usaha (tahun)</label>
                        <input type="number" name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][lama_usaha_tahun]" value="<?= esc(old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.lama_usaha_tahun', $up['lama_usaha_tahun'] ?? 0)) ?>" min="0" class="ipt">
                    </div>
                    <div class="flex-1">
                        <label class="lbl">Bulan</label>
                        <input type="number" name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][lama_usaha_bulan]" value="<?= esc(old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.lama_usaha_bulan', $up['lama_usaha_bulan'] ?? 0)) ?>" min="0" max="11" class="ipt">
                    </div>
                </div>
                <div>
                    <label class="lbl">Status Tempat Usaha</label>
                    <select name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][status_tempat_usaha]" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach (['Milik Sendiri','Sewa','Kontrak'] as $s): ?>
                        <option value="<?= $s ?>" <?= (old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.status_tempat_usaha', $up['status_tempat_usaha'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Kondisi Usaha (narasi)</label>
                    <textarea name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][kondisi_usaha]" rows="3" class="ipt"><?= esc(old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.kondisi_usaha', $up['kondisi_usaha'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="lbl">Siklus Usaha (narasi)</label>
                    <textarea name="usaha_profil[<?= $up['analisa_keuangan_usaha_id'] ?>][siklus_usaha]" rows="3" class="ipt"><?= esc(old('usaha_profil.' . $up['analisa_keuangan_usaha_id'] . '.siklus_usaha', $up['siklus_usaha'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Asesmen Installment Angsuran (rujukan dari Sales) -->
        <?php $asesmen = $asesmen ?? []; ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">Asesmen Installment Angsuran</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Diinput oleh Sales — sebagai rujukan.</p>
                </div>
                <?php if (! $readonly && ! empty($asesmen)): ?>
                <button type="button" id="salinAsesmen" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg flex-shrink-0">
                    <i class="fa-solid fa-copy mr-1"></i> Salin ke Fasilitas
                </button>
                <?php endif; ?>
            </div>
            <?php if (empty($asesmen)): ?>
            <p class="text-sm text-gray-400 italic">Belum ada data asesmen installment dari Sales.</p>
            <?php else: ?>
            <table class="w-full text-sm" id="asesmenRujukan">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="px-3 py-2 text-left">Lembaga</th>
                        <th class="px-3 py-2 text-right">Nominal Angsuran</th>
                        <th class="px-3 py-2 text-left">Tanggal Angsuran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($asesmen as $a): ?>
                    <tr data-lembaga="<?= esc($a['lembaga'] ?? '', 'attr') ?>" data-nominal="<?= (int) $a['nominal_angsuran'] ?>">
                        <td class="px-3 py-2 text-gray-700"><?= esc($a['lembaga'] ?: '—') ?></td>
                        <td class="px-3 py-2 text-right font-mono">Rp <?= number_format((int) $a['nominal_angsuran'], 0, ',', '.') ?></td>
                        <td class="px-3 py-2 text-gray-500 text-xs"><?= esc($a['tgl_jatuh_tempo'] ?: '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t border-gray-200">
                    <tr>
                        <td class="px-3 py-2 text-xs font-semibold text-gray-600 uppercase tracking-wider">Total</td>
                        <td class="px-3 py-2 text-right font-mono font-bold text-primary-700">Rp <?= number_format(array_sum(array_column($asesmen, 'nominal_angsuran')), 0, ',', '.') ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            <?php endif; ?>
        </div>

        <!-- Fasilitas Kredit Berjalan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800">Fasilitas Kredit Berjalan</h3>
                <button type="button" id="addFasilitas" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah
                </button>
            </div>

            <div id="fasilitasList" class="space-y-2">
                <?php foreach ($fasilitas as $i => $f): ?>
                <div class="fasilitas-row grid grid-cols-2 md:grid-cols-4 gap-2 p-2 border border-gray-200 rounded-lg relative">
                    <button type="button" class="remove-row absolute top-1 right-1 text-red-400 hover:bg-red-50 w-5 h-5 rounded text-xs flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
                    <div><label class="lbl">Nama Bank</label><input type="text" name="fasilitas[<?= $i ?>][nama_bank]" value="<?= esc($f['nama_bank']) ?>" class="ipt text-xs"></div>
                    <div><label class="lbl">Plafond (Rp)</label><input type="text" inputmode="numeric" data-ribuan data-target="#_fas_plafond_<?= $i ?>" value="<?= esc($f['plafond']) ?>" placeholder="0" class="ipt text-xs"><input type="hidden" name="fasilitas[<?= $i ?>][plafond]" id="_fas_plafond_<?= $i ?>" value="<?= esc($f['plafond']) ?>"></div>
                    <div><label class="lbl">Jangka (bln)</label><input type="number" name="fasilitas[<?= $i ?>][jangka_waktu]" value="<?= esc($f['jangka_waktu']) ?>" class="ipt text-xs"></div>
                    <div><label class="lbl">Angsuran/bln (Rp)</label><input type="text" inputmode="numeric" data-ribuan data-target="#_fas_angsuran_<?= $i ?>" value="<?= esc($f['angsuran_bulan']) ?>" placeholder="0" class="ipt text-xs"><input type="hidden" name="fasilitas[<?= $i ?>][angsuran_bulan]" id="_fas_angsuran_<?= $i ?>" value="<?= esc($f['angsuran_bulan']) ?>" class="angsuran-input"></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <span class="text-xs text-gray-600 font-medium">Total Angsuran Berjalan:</span>
                <span id="totalAngsuranBerjalan" class="text-sm font-bold text-primary-700 font-mono">Rp 0</span>
            </div>
        </div>

        <!-- Rekomendasi Fasilitas -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Rekomendasi Fasilitas Kredit</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="lbl">Jenis Produk</label>
                    <select name="produk_kredit_id" id="produkSelect" class="ipt bg-white">
                        <option value="">— Pilih —</option>
                        <?php foreach ($produks as $p): ?>
                        <option value="<?= $p['id'] ?>" data-bunga="<?= $p['bunga_default_tahun'] ?>" data-plafond="<?= $p['plafond_max'] ?>" data-tenor="<?= $p['tenor_max_bulan'] ?>"
                            <?= ((int) old('produk_kredit_id', $existing['produk_kredit_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= esc($p['kode']) ?> — <?= esc($p['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="lbl">Plafond Rekomendasi (Rp)</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#plafondRek"
                           value="<?= esc(old('plafond_rekomendasi', $existing['plafond_rekomendasi'] ?? '')) ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="plafond_rekomendasi" id="plafondRek"
                           value="<?= esc(old('plafond_rekomendasi', $existing['plafond_rekomendasi'] ?? 0)) ?>" class="angsuran-calc">
                </div>
                <div>
                    <label class="lbl">Bunga per Tahun (%)</label>
                    <input type="number" step="0.01" name="bunga_tahun" id="bungaRek" value="<?= esc(old('bunga_tahun', $existing['bunga_tahun'] ?? 0)) ?>" min="0" class="ipt angsuran-calc">
                </div>
                <div>
                    <label class="lbl">Tenor (bulan)</label>
                    <input type="number" name="tenor_rekomendasi" id="tenorRek" value="<?= esc(old('tenor_rekomendasi', $existing['tenor_rekomendasi'] ?? 0)) ?>" min="0" class="ipt angsuran-calc">
                </div>
                <div class="md:col-span-2">
                    <label class="lbl font-bold text-primary-700">Estimasi Angsuran per Bulan (Rp)</label>
                    <input type="text" id="angsuranRek" readonly value="<?= number_format((int)($existing['angsuran_per_bulan'] ?? 0), 0, ',', '.') ?>"  class="ipt bg-primary-50 text-primary-800 font-mono font-bold">
                </div>
            </div>
        </div>

        </fieldset>
        <?php if (! $readonly): ?>
        <div class="flex justify-end gap-2">
            <a href="<?= $backUrl ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Lembar Analisa 2
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
.lbl { display: block; font-size: .7rem; font-weight: 600; color: #4b5563; margin-bottom: .2rem; text-transform: uppercase; letter-spacing: .04em; }
.req { color: #ef4444; }
.ipt { width: 100%; padding: .45rem .6rem; border: 1px solid #e5e7eb; border-radius: .5rem; font-size: .85rem; }
</style>
<script>
(function() {
    var fasilitasList = document.getElementById('fasilitasList');
    var counter = <?= count($fasilitas) ?>;

    function rowHTML(idx) {
        return `<div class="fasilitas-row grid grid-cols-2 md:grid-cols-4 gap-2 p-2 border border-gray-200 rounded-lg relative">
            <button type="button" class="remove-row absolute top-1 right-1 text-red-400 hover:bg-red-50 w-5 h-5 rounded text-xs flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
            <div><label class="lbl">Nama Bank</label><input type="text" name="fasilitas[${idx}][nama_bank]" class="ipt text-xs"></div>
            <div><label class="lbl">Plafond (Rp)</label><input type="text" inputmode="numeric" data-ribuan data-target="#_fas_plafond_${idx}" placeholder="0" class="ipt text-xs"><input type="hidden" name="fasilitas[${idx}][plafond]" id="_fas_plafond_${idx}"></div>
            <div><label class="lbl">Jangka (bln)</label><input type="number" name="fasilitas[${idx}][jangka_waktu]" class="ipt text-xs"></div>
            <div><label class="lbl">Angsuran/bln (Rp)</label><input type="text" inputmode="numeric" data-ribuan data-target="#_fas_angsuran_${idx}" placeholder="0" class="ipt text-xs"><input type="hidden" name="fasilitas[${idx}][angsuran_bulan]" id="_fas_angsuran_${idx}" class="angsuran-input"></div>
        </div>`;
    }

    function tambahBaris() {
        var wrap = document.createElement('div');
        wrap.innerHTML = rowHTML(counter++);
        var row = wrap.firstElementChild;
        fasilitasList.appendChild(row);
        // Init ribuan formatter on new display inputs (default 0)
        row.querySelectorAll('[data-ribuan]').forEach(function(inp) {
            ribuan_default(inp);
            inp.addEventListener('input', function() { ribuan_sync(this); });
            inp.addEventListener('blur',  function() { ribuan_default(this); });
        });
        bindAngsuranInput();
        calcTotalAngsuran();
        return row;
    }

    document.getElementById('addFasilitas').addEventListener('click', tambahBaris);

    // Salin data asesmen (input Sales) menjadi baris Fasilitas Kredit Berjalan.
    var btnSalin = document.getElementById('salinAsesmen');
    if (btnSalin) {
        btnSalin.addEventListener('click', function() {
            var sumber = document.querySelectorAll('#asesmenRujukan tbody tr');
            if (!sumber.length) return;
            if (fasilitasList.querySelector('.fasilitas-row')
                && !confirm('Fasilitas Kredit Berjalan sudah terisi. Tambahkan baris dari data asesmen?')) return;

            sumber.forEach(function(tr) {
                var row     = tambahBaris();
                var namaEl  = row.querySelector('input[name$="[nama_bank]"]');
                var hidden  = row.querySelector('.angsuran-input');
                var display = hidden ? row.querySelector('[data-ribuan][data-target="#' + hidden.id + '"]') : null;

                if (namaEl) namaEl.value = tr.dataset.lembaga || '';
                if (display) {
                    // ribuan_default memformat tampilan sekaligus mengisi hidden via data-target.
                    display.value = tr.dataset.nominal || '0';
                    ribuan_default(display);
                }
            });
            calcTotalAngsuran();
        });
    }

    fasilitasList.addEventListener('click', function(e) {
        if (e.target.closest('.remove-row')) {
            e.target.closest('.fasilitas-row').remove();
            calcTotalAngsuran();
        }
    });

    function calcTotalAngsuran() {
        var total = 0;
        document.querySelectorAll('.angsuran-input').forEach(function(el) { total += (parseFloat(el.value) || 0); });
        var fmt = new Intl.NumberFormat('id-ID').format(total);
        document.getElementById('totalAngsuranBerjalan').textContent = 'Rp ' + fmt;
    }

    function bindAngsuranInput() {
        document.querySelectorAll('.angsuran-input').forEach(function(el) {
            el.removeEventListener('input', calcTotalAngsuran);
            el.addEventListener('input', calcTotalAngsuran);
        });
    }
    bindAngsuranInput();
    calcTotalAngsuran();

    // Auto-fill bunga dari produk
    document.getElementById('produkSelect').addEventListener('change', function() {
        var opt = this.options[this.selectedIndex];
        var bunga = opt.dataset.bunga;
        var tenor = opt.dataset.tenor;
        if (bunga) document.getElementById('bungaRek').value = bunga;
        if (tenor) document.getElementById('tenorRek').value = tenor;
        calcAngsuran();
    });

    function setField(id, v) {
        var el = document.getElementById(id);
        if (el) {
            var rounded = Math.round(v);
            el.value = rounded.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    }

    function calcAngsuran() {
        var P = parseFloat(document.getElementById('plafondRek').value) || 0;
        var bungaTahun = parseFloat(document.getElementById('bungaRek').value) || 0;
        var n = parseInt(document.getElementById('tenorRek').value) || 0;
        if (P <= 0 || bungaTahun <= 0 || n <= 0) { setField('angsuranRek', 0); return; }
        var i = (bungaTahun / 100) / 12;
        var angsuran = P * (i * Math.pow(1+i,n)) / (Math.pow(1+i,n) - 1);
        setField('angsuranRek', angsuran);
    }

    ['plafondRek','bungaRek','tenorRek'].forEach(function(id) {
        document.getElementById(id).addEventListener('input', calcAngsuran);
    });
    calcAngsuran();
})();
</script>
<?= $this->endSection() ?>
