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
    $usahaList = ! empty($usahaList) ? $usahaList : [[]];
?>
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="<?= $backUrl ?>" class="text-sm text-gray-500 hover:text-primary-600">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Detail Pengajuan
        </a>
    </div>

    <?php if ($readonly): ?>
    <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-lg">
        <i class="fa-solid fa-lock mr-1"></i> Mode lihat saja — data analisa tidak dapat diubah.
    </div>
    <?php endif; ?>

    <form action="<?= base_url('analis/keuangan/store/' . hid_encode((int)$pengajuan['id'])) ?>" method="post" id="formKeuangan">
        <?= csrf_field() ?>
        <fieldset style="display:contents"<?= $readonly ? ' disabled' : '' ?>>

        <!-- ── Usaha (Laporan Laba Rugi + Biaya Operasional & Pemasaran) — dinamis, bisa lebih dari 1 ── -->
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Sumber Pendapatan / Usaha</h2>
            <button type="button" id="addUsaha" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg">
                <i class="fa-solid fa-plus mr-1"></i> Tambah Usaha
            </button>
        </div>

        <div id="usahaList" class="space-y-4">
            <?php foreach ($usahaList as $i => $item): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4 usaha-block" data-idx="<?= $i ?>">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base font-semibold text-gray-800">Usaha #<span class="usaha-number"><?= $i + 1 ?></span></h3>
                    <button type="button" class="remove-usaha text-xs bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1.5 rounded-lg flex-shrink-0">
                        <i class="fa-solid fa-trash mr-1"></i> Hapus
                    </button>
                </div>

                <input type="hidden" name="usaha[<?= $i ?>][id]" value="<?= esc($item['id'] ?? '') ?>">
                <div>
                    <label class="lbl">Nama Usaha / Sumber Pendapatan</label>
                    <input type="text" name="usaha[<?= $i ?>][nama_usaha]" value="<?= esc($item['nama_usaha'] ?? '') ?>" placeholder="cth. Toko Sembako, Usaha Suami, dll" class="ipt">
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Laporan Laba Rugi Usaha <span class="font-normal">(per bulan)</span></h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="lbl">Pendapatan Usaha (Rp) <span class="req">*</span></label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_pendapatan_usaha_<?= $i ?>" value="<?= esc($item['pendapatan_usaha'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][pendapatan_usaha]" id="_pendapatan_usaha_<?= $i ?>" value="<?= esc($item['pendapatan_usaha'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Pendapatan Lainnya (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_pendapatan_lainnya_<?= $i ?>" value="<?= esc($item['pendapatan_lainnya'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][pendapatan_lainnya]" id="_pendapatan_lainnya_<?= $i ?>" value="<?= esc($item['pendapatan_lainnya'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div class="md:col-span-2">
                            <label class="lbl font-semibold text-blue-700">Total Pendapatan (Rp)</label>
                            <input type="text" id="total_pendapatan_<?= $i ?>" readonly value="<?= number_format((int)($item['total_pendapatan'] ?? 0), 0, ',', '.') ?>" class="ipt bg-blue-50 font-mono text-blue-800 font-semibold">
                        </div>

                        <div>
                            <label class="lbl">Harga Pokok Pembelian (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_hpp_pembelian_<?= $i ?>" value="<?= esc($item['hpp_pembelian'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][hpp_pembelian]" id="_hpp_pembelian_<?= $i ?>" value="<?= esc($item['hpp_pembelian'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Biaya Operasional Produk (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_biaya_ops_produk_<?= $i ?>" value="<?= esc($item['biaya_ops_produk'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][biaya_ops_produk]" id="_biaya_ops_produk_<?= $i ?>" value="<?= esc($item['biaya_ops_produk'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl font-semibold text-gray-700">Harga Pokok Penjualan (Rp)</label>
                            <input type="text" id="hpp_<?= $i ?>" readonly value="<?= number_format((int)($item['hpp'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono">
                        </div>
                        <div>
                            <label class="lbl font-semibold text-emerald-700">Laba Kotor (Rp)</label>
                            <input type="text" id="laba_kotor_<?= $i ?>" readonly value="<?= number_format((int)($item['laba_kotor'] ?? 0), 0, ',', '.') ?>" class="ipt bg-emerald-50 font-mono text-emerald-800 font-semibold">
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Biaya Operasional & Pemasaran</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="lbl">Sewa / Kontrak (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_sewa_kontrak_<?= $i ?>" value="<?= esc($item['sewa_kontrak'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][sewa_kontrak]" id="_sewa_kontrak_<?= $i ?>" value="<?= esc($item['sewa_kontrak'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Gaji Pegawai (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_gaji_pegawai_<?= $i ?>" value="<?= esc($item['gaji_pegawai'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][gaji_pegawai]" id="_gaji_pegawai_<?= $i ?>" value="<?= esc($item['gaji_pegawai'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Telepon, Listrik, Air (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_telepon_listrik_<?= $i ?>" value="<?= esc($item['telepon_listrik'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][telepon_listrik]" id="_telepon_listrik_<?= $i ?>" value="<?= esc($item['telepon_listrik'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Transportasi (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_transportasi_<?= $i ?>" value="<?= esc($item['transportasi'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][transportasi]" id="_transportasi_<?= $i ?>" value="<?= esc($item['transportasi'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Pengeluaran Lainnya (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_pengeluaran_lainnya_<?= $i ?>" value="<?= esc($item['pengeluaran_lainnya'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][pengeluaran_lainnya]" id="_pengeluaran_lainnya_<?= $i ?>" value="<?= esc($item['pengeluaran_lainnya'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl font-semibold text-gray-700">Total Biaya Ops (Rp)</label>
                            <input type="text" id="total_biaya_ops_<?= $i ?>" readonly value="<?= number_format((int)($item['total_biaya_ops'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono">
                        </div>
                        <div>
                            <label class="lbl">Biaya Promosi & Iklan (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_biaya_promosi_<?= $i ?>" value="<?= esc($item['biaya_promosi'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][biaya_promosi]" id="_biaya_promosi_<?= $i ?>" value="<?= esc($item['biaya_promosi'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl">Souvenir / Komisi (Rp)</label>
                            <input type="text" inputmode="numeric" data-ribuan data-target="#_komisi_penjualan_<?= $i ?>" value="<?= esc($item['komisi_penjualan'] ?? '') ?>" placeholder="0" class="ipt">
                            <input type="hidden" name="usaha[<?= $i ?>][komisi_penjualan]" id="_komisi_penjualan_<?= $i ?>" value="<?= esc($item['komisi_penjualan'] ?? 0) ?>" class="calc-field">
                        </div>
                        <div>
                            <label class="lbl font-semibold text-gray-700">Total Beban Pemasaran (Rp)</label>
                            <input type="text" id="total_beban_pemasaran_<?= $i ?>" readonly value="<?= number_format((int)($item['total_beban_pemasaran'] ?? 0), 0, ',', '.') ?>" class="ipt bg-gray-50 font-mono">
                        </div>
                        <div class="md:col-span-3">
                            <label class="lbl font-bold text-emerald-700">Laba Bersih (Rp)</label>
                            <input type="text" id="laba_bersih_<?= $i ?>" readonly value="<?= number_format((int)($item['laba_bersih'] ?? 0), 0, ',', '.') ?>" class="ipt bg-emerald-50 font-mono text-emerald-800 text-base font-bold">
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ── Analisa Rasio Keuangan — final, 1x per pengajuan (gabungan semua usaha) ── -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4" id="rasioKeuangan">
            <h3 class="text-base font-semibold text-gray-800">Analisa Rasio Keuangan</h3>

            <div>
                <label class="lbl font-bold text-emerald-700">Total Laba Bersih Gabungan (Rp) <span class="text-xs text-gray-500 font-normal">(seluruh usaha di atas)</span></label>
                <input type="text" id="total_laba_bersih_gabungan" readonly value="<?= number_format((int)($existing['laba_bersih'] ?? 0), 0, ',', '.') ?>" class="ipt bg-emerald-50 font-mono text-emerald-800 text-base font-bold">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="lbl">Biaya Rumah Tangga / Prive (Rp) <span class="req">*</span></label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#_biaya_rumah_tangga" value="<?= esc(old('biaya_rumah_tangga', $existing['biaya_rumah_tangga'] ?? '')) ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="biaya_rumah_tangga" id="_biaya_rumah_tangga" value="<?= esc(old('biaya_rumah_tangga', $existing['biaya_rumah_tangga'] ?? 0)) ?>" class="calc-field">
                </div>
                <div>
                    <label class="lbl">Angsuran Kredit Berjalan (Rp)</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#_angsuran_berjalan" value="<?= esc(old('angsuran_berjalan', $existing['angsuran_berjalan'] ?? '')) ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="angsuran_berjalan" id="_angsuran_berjalan" value="<?= esc(old('angsuran_berjalan', $existing['angsuran_berjalan'] ?? 0)) ?>" class="calc-field">
                </div>
                <div>
                    <label class="lbl">Rekomendasi Angsuran Baru (Rp)</label>
                    <input type="text" inputmode="numeric" data-ribuan data-target="#_angsuran_baru" value="<?= esc(old('angsuran_baru', $existing['angsuran_baru'] ?? '')) ?>" placeholder="0" class="ipt">
                    <input type="hidden" name="angsuran_baru" id="_angsuran_baru" value="<?= esc(old('angsuran_baru', $existing['angsuran_baru'] ?? 0)) ?>" class="calc-field">
                </div>

                <div>
                    <label class="lbl font-semibold text-blue-700">Disposable Income (Rp)</label>
                    <input type="text" id="disposable_income" readonly value="<?= number_format((int)($existing['disposable_income'] ?? 0), 0, ',', '.') ?>" class="ipt bg-blue-50 font-mono text-blue-800 font-semibold">
                    <p class="text-xs text-gray-500 mt-1">= Total Laba Bersih Gabungan − Biaya Rumah Tangga</p>
                </div>
                <div>
                    <label class="lbl font-semibold text-indigo-700">RPC — Repayment Capacity (Rp)</label>
                    <input type="text" id="rpc" readonly value="<?= number_format((int)($existing['rpc'] ?? 0), 0, ',', '.') ?>" class="ipt bg-indigo-50 font-mono text-indigo-800 font-semibold">
                    <p class="text-xs text-gray-500 mt-1">= 75% × Total Laba Bersih Gabungan</p>
                </div>
                <div>
                    <label class="lbl font-bold" id="ratio_rpc_label">Rasio RPC / Total Angsuran (kali)</label>
                    <input type="text" id="ratio_rpc" readonly
                           value="<?= esc(number_format((float)($existing['ratio_rpc'] ?? 0), 2, '.', '')) ?>"
                           class="ipt font-mono text-base font-bold">
                    <p class="text-xs text-gray-500 mt-1">= RPC ÷ (Angsuran Berjalan + Angsuran Baru) · min 1,5×</p>
                </div>
                <div>
                    <label class="lbl font-bold" id="idir_label">IDIR (%)</label>
                    <input type="number" id="idir" readonly value="<?= esc($existing['idir'] ?? 0) ?>" class="ipt font-mono text-base font-bold">
                    <p class="text-xs text-gray-500 mt-1">= (Angsuran Berjalan + Baru) ÷ Disposable Income × 100% (maks 60%)</p>
                </div>
            </div>

            <!-- Warning Box -->
            <div id="warning_box" class="hidden p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700 space-y-1">
            </div>
        </div>

        </fieldset>
        <?php if (! $readonly): ?>
        <div class="flex justify-end gap-2">
            <a href="<?= $backUrl ?>" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</a>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-5 py-2 rounded-lg">
                <i class="fa-solid fa-save mr-1"></i> Simpan Lembar Analisa 1
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
.lbl { display: block; font-size: 0.7rem; font-weight: 600; color: #4b5563; margin-bottom: 0.2rem; text-transform: uppercase; letter-spacing: .04em; }
.req { color: #ef4444; }
.ipt { width: 100%; padding: 0.45rem 0.6rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; font-size: 0.85rem; }
.ipt:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,.15); }
</style>
<script>
(function () {
    var usahaList = document.getElementById('usahaList');
    var counter   = <?= count($usahaList) ?>;

    function val(id) {
        var el = document.getElementById(id);
        return el ? (parseFloat(el.value) || 0) : 0;
    }
    function setField(id, v) {
        var el = document.getElementById(id);
        if (el) {
            var rounded = Math.round(v);
            el.value = rounded.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    }

    function usahaBlockHTML(idx) {
        return `<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4 usaha-block" data-idx="${idx}">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-gray-800">Usaha #<span class="usaha-number">${idx + 1}</span></h3>
                <button type="button" class="remove-usaha text-xs bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1.5 rounded-lg flex-shrink-0">
                    <i class="fa-solid fa-trash mr-1"></i> Hapus
                </button>
            </div>

            <div>
                <label class="lbl">Nama Usaha / Sumber Pendapatan</label>
                <input type="text" name="usaha[${idx}][nama_usaha]" placeholder="cth. Toko Sembako, Usaha Suami, dll" class="ipt">
            </div>

            <div>
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Laporan Laba Rugi Usaha <span class="font-normal">(per bulan)</span></h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="lbl">Pendapatan Usaha (Rp) <span class="req">*</span></label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_pendapatan_usaha_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][pendapatan_usaha]" id="_pendapatan_usaha_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Pendapatan Lainnya (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_pendapatan_lainnya_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][pendapatan_lainnya]" id="_pendapatan_lainnya_${idx}" class="calc-field">
                    </div>
                    <div class="md:col-span-2">
                        <label class="lbl font-semibold text-blue-700">Total Pendapatan (Rp)</label>
                        <input type="text" id="total_pendapatan_${idx}" readonly value="0" class="ipt bg-blue-50 font-mono text-blue-800 font-semibold">
                    </div>

                    <div>
                        <label class="lbl">Harga Pokok Pembelian (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_hpp_pembelian_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][hpp_pembelian]" id="_hpp_pembelian_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Biaya Operasional Produk (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_biaya_ops_produk_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][biaya_ops_produk]" id="_biaya_ops_produk_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl font-semibold text-gray-700">Harga Pokok Penjualan (Rp)</label>
                        <input type="text" id="hpp_${idx}" readonly value="0" class="ipt bg-gray-50 font-mono">
                    </div>
                    <div>
                        <label class="lbl font-semibold text-emerald-700">Laba Kotor (Rp)</label>
                        <input type="text" id="laba_kotor_${idx}" readonly value="0" class="ipt bg-emerald-50 font-mono text-emerald-800 font-semibold">
                    </div>
                </div>
            </div>

            <div>
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Biaya Operasional &amp; Pemasaran</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="lbl">Sewa / Kontrak (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_sewa_kontrak_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][sewa_kontrak]" id="_sewa_kontrak_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Gaji Pegawai (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_gaji_pegawai_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][gaji_pegawai]" id="_gaji_pegawai_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Telepon, Listrik, Air (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_telepon_listrik_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][telepon_listrik]" id="_telepon_listrik_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Transportasi (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_transportasi_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][transportasi]" id="_transportasi_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Pengeluaran Lainnya (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_pengeluaran_lainnya_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][pengeluaran_lainnya]" id="_pengeluaran_lainnya_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl font-semibold text-gray-700">Total Biaya Ops (Rp)</label>
                        <input type="text" id="total_biaya_ops_${idx}" readonly value="0" class="ipt bg-gray-50 font-mono">
                    </div>
                    <div>
                        <label class="lbl">Biaya Promosi & Iklan (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_biaya_promosi_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][biaya_promosi]" id="_biaya_promosi_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl">Souvenir / Komisi (Rp)</label>
                        <input type="text" inputmode="numeric" data-ribuan data-target="#_komisi_penjualan_${idx}" placeholder="0" class="ipt">
                        <input type="hidden" name="usaha[${idx}][komisi_penjualan]" id="_komisi_penjualan_${idx}" class="calc-field">
                    </div>
                    <div>
                        <label class="lbl font-semibold text-gray-700">Total Beban Pemasaran (Rp)</label>
                        <input type="text" id="total_beban_pemasaran_${idx}" readonly value="0" class="ipt bg-gray-50 font-mono">
                    </div>
                    <div class="md:col-span-3">
                        <label class="lbl font-bold text-emerald-700">Laba Bersih (Rp)</label>
                        <input type="text" id="laba_bersih_${idx}" readonly value="0" class="ipt bg-emerald-50 font-mono text-emerald-800 text-base font-bold">
                    </div>
                </div>
            </div>
        </div>`;
    }

    function bindNewBlock(block) {
        block.querySelectorAll('[data-ribuan]').forEach(function (inp) {
            ribuan_default(inp);
            inp.addEventListener('input', function () { ribuan_sync(this); });
            inp.addEventListener('blur',  function () { ribuan_default(this); });
        });
    }

    function updateRemoveButtons() {
        var blocks  = usahaList.querySelectorAll('.usaha-block');
        var disable = blocks.length <= 1;
        blocks.forEach(function (block) {
            var btn = block.querySelector('.remove-usaha');
            if (!btn) return;
            btn.disabled = disable;
            btn.classList.toggle('opacity-40', disable);
            btn.classList.toggle('cursor-not-allowed', disable);
        });
    }

    function renumber() {
        usahaList.querySelectorAll('.usaha-block').forEach(function (block, i) {
            var numEl = block.querySelector('.usaha-number');
            if (numEl) numEl.textContent = (i + 1);
        });
        updateRemoveButtons();
    }

    function recalcUsahaBlock(block) {
        var idx = block.dataset.idx;
        function v(key) { return val('_' + key + '_' + idx); }

        var totalPendapatan     = v('pendapatan_usaha') + v('pendapatan_lainnya');
        var hpp                 = v('hpp_pembelian') + v('biaya_ops_produk');
        var labaKotor           = totalPendapatan - hpp;
        var totalBiayaOps       = v('sewa_kontrak') + v('gaji_pegawai') + v('telepon_listrik') + v('transportasi') + v('pengeluaran_lainnya');
        var totalBebanPemasaran = v('biaya_promosi') + v('komisi_penjualan');
        var labaBersih          = labaKotor - totalBiayaOps - totalBebanPemasaran;

        setField('total_pendapatan_' + idx,      totalPendapatan);
        setField('hpp_' + idx,                   hpp);
        setField('laba_kotor_' + idx,             labaKotor);
        setField('total_biaya_ops_' + idx,       totalBiayaOps);
        setField('total_beban_pemasaran_' + idx, totalBebanPemasaran);
        setField('laba_bersih_' + idx,           labaBersih);

        return labaBersih;
    }

    function recalcAll() {
        var totalLabaBersih = 0;
        usahaList.querySelectorAll('.usaha-block').forEach(function (block) {
            totalLabaBersih += recalcUsahaBlock(block);
        });
        setField('total_laba_bersih_gabungan', totalLabaBersih);

        var disposable    = totalLabaBersih - val('_biaya_rumah_tangga');
        var rpc            = Math.round(totalLabaBersih * 0.75);
        var totalAngsuran = val('_angsuran_berjalan') + val('_angsuran_baru');
        var idir           = disposable > 0 ? ((totalAngsuran / disposable) * 100) : 0;

        setField('disposable_income', disposable);
        setField('rpc',               rpc);

        var ratioRpc = totalAngsuran > 0 ? (rpc / totalAngsuran) : 0;

        var idirEl   = document.getElementById('idir');
        var ratioEl  = document.getElementById('ratio_rpc');
        var ratioLbl = document.getElementById('ratio_rpc_label');

        if (idirEl) idirEl.value = idir.toFixed(2);
        if (ratioEl) {
            ratioEl.value = ratioRpc.toFixed(2);
            var ok = ratioRpc === 0 || ratioRpc >= 1.5;
            ratioEl.style.background = ok ? '#f0fdf4' : '#fef2f2';
            ratioEl.style.color      = ok ? '#15803d' : '#dc2626';
        }
        if (ratioLbl) ratioLbl.style.color = (ratioRpc > 0 && ratioRpc < 1.5) ? '#dc2626' : '#374151';

        var warnings = [];
        if (idir > 60) warnings.push('⚠️ IDIR ' + idir.toFixed(2) + '% melebihi batas 60%.');
        if (ratioRpc > 0 && ratioRpc < 1.5) warnings.push('⚠️ Rasio RPC/Total Angsuran = ' + ratioRpc.toFixed(2) + '× (minimum 1,5×).');

        var box = document.getElementById('warning_box');
        if (box) {
            if (warnings.length > 0) {
                box.innerHTML = warnings.map(function(w){ return '<p>' + w + '</p>'; }).join('');
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }

        var idirLbl = document.getElementById('idir_label');
        if (idirLbl) idirLbl.style.color = idir > 60 ? '#dc2626' : '#374151';
        if (idirEl) {
            idirEl.style.background = idir > 60 ? '#fef2f2' : '#f0fdf4';
            idirEl.style.color      = idir > 60 ? '#dc2626' : '#15803d';
        }
    }

    document.getElementById('addUsaha').addEventListener('click', function () {
        var wrap = document.createElement('div');
        wrap.innerHTML = usahaBlockHTML(counter++);
        var block = wrap.firstElementChild;
        usahaList.appendChild(block);
        bindNewBlock(block);
        renumber();
        recalcAll();
    });

    usahaList.addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-usaha');
        if (!btn || btn.disabled) return;
        if (usahaList.querySelectorAll('.usaha-block').length <= 1) return;
        btn.closest('.usaha-block').remove();
        renumber();
        recalcAll();
    });

    // Delegated di document supaya blok usaha baru (ditambah via JS) otomatis ikut terhitung.
    document.addEventListener('input', function (e) {
        if (e.target.classList && e.target.classList.contains('calc-field')) recalcAll();
    });

    renumber();
    recalcAll();
})();
</script>
<?= $this->endSection() ?>
