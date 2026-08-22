<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">

    <div>
        <h2 class="text-base font-semibold text-gray-800">Konfigurasi Modul Review</h2>
        <p class="text-xs text-gray-500">Tiap jenjang punya set modul & checklist sendiri. Total bobot modul aktif harus 100% per jenjang.</p>
    </div>

    <!-- Tab Jenjang -->
    <div class="flex flex-wrap gap-2 border-b border-gray-200">
        <?php $first = true; foreach ($jenjang_cfg as $jKey => $jc): ?>
        <button type="button" data-tab="<?= $jKey ?>"
                class="tab-btn px-4 py-2 text-sm font-medium rounded-t-lg border-b-2 <?= $first ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
            <?= esc($jc['label']) ?>
            <span class="ml-1 text-[11px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 bobot-badge" data-jenjang="<?= $jKey ?>">0%</span>
        </button>
        <?php $first = false; endforeach; ?>
    </div>

    <form id="formReview" action="<?= base_url('admin/review-modul/save') ?>" method="post" class="space-y-4">
        <?= csrf_field() ?>

        <?php $mIdx = 0; $first = true; foreach ($jenjang_cfg as $jKey => $jc): ?>
        <div class="tab-panel <?= $first ? '' : 'hidden' ?>" data-panel="<?= $jKey ?>">

            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-700"><?= esc($jc['label']) ?>
                    <?php if (! $jc['pakai_plafond_tenor']): ?><span class="text-[11px] font-normal text-gray-400">(checklist saja, tanpa plafond/tenor)</span><?php endif; ?>
                </p>
                <div class="bobot-indicator text-sm font-semibold px-3 py-1.5 rounded-lg bg-gray-100 text-gray-600" data-jenjang="<?= $jKey ?>">
                    Total bobot: <span class="bobot-total">0</span>%
                </div>
            </div>

            <div class="modul-list space-y-4" data-jenjang="<?= $jKey ?>">
                <?php foreach ($grouped[$jKey] as $m): ?>
                <div class="modul-card bg-white rounded-xl shadow-sm border border-gray-100 p-5" data-mindex="<?= $mIdx ?>" data-jenjang="<?= $jKey ?>">
                    <input type="hidden" name="modul[<?= $mIdx ?>][id]" value="<?= (int) $m['id'] ?>">
                    <input type="hidden" name="modul[<?= $mIdx ?>][jenjang]" value="<?= $jKey ?>">
                    <div class="flex items-start gap-3 mb-3">
                        <div class="w-16">
                            <label class="block text-[10px] font-semibold text-gray-500 mb-1">Kode</label>
                            <input type="text" name="modul[<?= $mIdx ?>][kode]" value="<?= esc($m['kode']) ?>" maxlength="10"
                                   class="w-full px-2 py-2 border border-gray-200 rounded-lg text-sm text-center font-bold focus:border-primary-500">
                        </div>
                        <div class="flex-1">
                            <label class="block text-[10px] font-semibold text-gray-500 mb-1">Nama Modul</label>
                            <input type="text" name="modul[<?= $mIdx ?>][nama]" value="<?= esc($m['nama']) ?>" required
                                   class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                        </div>
                        <div class="w-24">
                            <label class="block text-[10px] font-semibold text-gray-500 mb-1">Bobot (%)</label>
                            <input type="number" name="modul[<?= $mIdx ?>][bobot]" value="<?= (float) $m['bobot'] ?>" min="0" max="100" step="0.01"
                                   <?= (int) ($m['pakai_skor'] ?? 1) === 1 ? '' : 'disabled' ?>
                                   class="bobot-input w-full px-2 py-2 border border-gray-200 rounded-lg text-sm text-center font-semibold focus:border-primary-500 disabled:bg-gray-50 disabled:text-gray-400">
                        </div>
                        <div class="pt-5 flex flex-col gap-1">
                            <label class="flex items-center gap-1.5 text-xs text-gray-600 whitespace-nowrap">
                                <input type="hidden" name="modul[<?= $mIdx ?>][is_active]" value="0">
                                <input type="checkbox" name="modul[<?= $mIdx ?>][is_active]" value="1" class="active-toggle rounded" <?= (int) $m['is_active'] === 1 ? 'checked' : '' ?>>
                                Aktif
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-gray-600 whitespace-nowrap">
                                <input type="hidden" name="modul[<?= $mIdx ?>][pakai_skor]" value="0">
                                <input type="checkbox" name="modul[<?= $mIdx ?>][pakai_skor]" value="1" class="pakai-skor-toggle rounded" <?= (int) ($m['pakai_skor'] ?? 1) === 1 ? 'checked' : '' ?>>
                                Pakai Skor
                            </label>
                        </div>
                        <button type="button" class="remove-modul pt-5 text-gray-300 hover:text-red-500" title="Hapus modul">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>

                    <div class="pl-2 border-l-2 border-gray-100 ml-1">
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-2 item-checklist-label"><?= (int) ($m['pakai_skor'] ?? 1) === 1 ? 'Item Checklist (skor 1–5)' : 'Item Checklist (centang saja)' ?></p>
                        <div class="item-list space-y-2">
                            <?php $iIdx = 0; foreach ($m['items'] as $it): if ((int) $it['is_active'] !== 1) continue; ?>
                            <div class="item-row flex items-center gap-2">
                                <input type="hidden" name="modul[<?= $mIdx ?>][item][<?= $iIdx ?>][id]" value="<?= (int) $it['id'] ?>">
                                <i class="fa-solid fa-grip-vertical text-gray-300 text-xs"></i>
                                <input type="text" name="modul[<?= $mIdx ?>][item][<?= $iIdx ?>][teks]" value="<?= esc($it['teks']) ?>"
                                       class="flex-1 px-3 py-1.5 border border-gray-200 rounded-lg text-sm focus:border-primary-500">
                                <button type="button" class="remove-item text-gray-300 hover:text-red-500" title="Hapus item">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                </button>
                            </div>
                            <?php $iIdx++; endforeach; ?>
                        </div>
                        <button type="button" class="add-item mt-2 text-xs text-primary-600 hover:text-primary-700 font-medium">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Item
                        </button>
                    </div>
                </div>
                <?php $mIdx++; endforeach; ?>
            </div>

            <button type="button" class="add-modul mt-3 text-sm text-primary-600 hover:text-primary-700 font-medium border border-dashed border-primary-300 rounded-lg px-4 py-2" data-jenjang="<?= $jKey ?>">
                <i class="fa-solid fa-plus mr-1"></i> Tambah Modul (<?= esc($jc['label']) ?>)
            </button>
        </div>
        <?php $first = false; endforeach; ?>

        <div class="flex justify-end pt-1 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium px-6 py-2.5 rounded-lg mt-4">
                <i class="fa-solid fa-save mr-1"></i> Simpan Konfigurasi
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    let modulCounter = <?= $mIdx ?>;

    // ── Tab switching ──
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const tab = this.dataset.tab;
            document.querySelectorAll('.tab-btn').forEach(b => {
                const on = b.dataset.tab === tab;
                b.classList.toggle('border-primary-600', on);
                b.classList.toggle('text-primary-700', on);
                b.classList.toggle('border-transparent', !on);
                b.classList.toggle('text-gray-500', !on);
            });
            document.querySelectorAll('.tab-panel').forEach(p => {
                p.classList.toggle('hidden', p.dataset.panel !== tab);
            });
        });
    });

    function itemRowHTML(mIdx, iIdx) {
        return `
        <div class="item-row flex items-center gap-2">
            <input type="hidden" name="modul[${mIdx}][item][${iIdx}][id]" value="">
            <i class="fa-solid fa-grip-vertical text-gray-300 text-xs"></i>
            <input type="text" name="modul[${mIdx}][item][${iIdx}][teks]" value=""
                   class="flex-1 px-3 py-1.5 border border-gray-200 rounded-lg text-sm focus:border-primary-500" placeholder="Teks item penilaian...">
            <button type="button" class="remove-item text-gray-300 hover:text-red-500" title="Hapus item">
                <i class="fa-solid fa-circle-xmark"></i>
            </button>
        </div>`;
    }

    function modulCardHTML(mIdx, jenjang) {
        return `
        <div class="modul-card bg-white rounded-xl shadow-sm border border-gray-100 p-5" data-mindex="${mIdx}" data-jenjang="${jenjang}">
            <input type="hidden" name="modul[${mIdx}][id]" value="">
            <input type="hidden" name="modul[${mIdx}][jenjang]" value="${jenjang}">
            <div class="flex items-start gap-3 mb-3">
                <div class="w-16">
                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Kode</label>
                    <input type="text" name="modul[${mIdx}][kode]" maxlength="10"
                           class="w-full px-2 py-2 border border-gray-200 rounded-lg text-sm text-center font-bold focus:border-primary-500">
                </div>
                <div class="flex-1">
                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Nama Modul</label>
                    <input type="text" name="modul[${mIdx}][nama]" required
                           class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:border-primary-500" placeholder="Nama modul review...">
                </div>
                <div class="w-24">
                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Bobot (%)</label>
                    <input type="number" name="modul[${mIdx}][bobot]" value="0" min="0" max="100" step="0.01"
                           class="bobot-input w-full px-2 py-2 border border-gray-200 rounded-lg text-sm text-center font-semibold focus:border-primary-500 disabled:bg-gray-50 disabled:text-gray-400">
                </div>
                <div class="pt-5 flex flex-col gap-1">
                    <label class="flex items-center gap-1.5 text-xs text-gray-600 whitespace-nowrap">
                        <input type="hidden" name="modul[${mIdx}][is_active]" value="0">
                        <input type="checkbox" name="modul[${mIdx}][is_active]" value="1" class="active-toggle rounded" checked>
                        Aktif
                    </label>
                    <label class="flex items-center gap-1.5 text-xs text-gray-600 whitespace-nowrap">
                        <input type="hidden" name="modul[${mIdx}][pakai_skor]" value="0">
                        <input type="checkbox" name="modul[${mIdx}][pakai_skor]" value="1" class="pakai-skor-toggle rounded" checked>
                        Pakai Skor
                    </label>
                </div>
                <button type="button" class="remove-modul pt-5 text-gray-300 hover:text-red-500" title="Hapus modul">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
            <div class="pl-2 border-l-2 border-gray-100 ml-1">
                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-2 item-checklist-label">Item Checklist (skor 1–5)</p>
                <div class="item-list space-y-2">${itemRowHTML(mIdx, 0)}</div>
                <button type="button" class="add-item mt-2 text-xs text-primary-600 hover:text-primary-700 font-medium">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah Item
                </button>
            </div>
        </div>`;
    }

    function applyPakaiSkorState(card) {
        const pakaiSkor = card.querySelector('.pakai-skor-toggle').checked;
        card.querySelector('.bobot-input').disabled = ! pakaiSkor;
        const label = card.querySelector('.item-checklist-label');
        if (label) label.textContent = pakaiSkor ? 'Item Checklist (skor 1–5)' : 'Item Checklist (centang saja)';
    }

    function recalcBobot(jenjang) {
        let total = 0;
        document.querySelectorAll('.modul-card[data-jenjang="' + jenjang + '"]').forEach(card => {
            const active     = card.querySelector('.active-toggle').checked;
            const pakaiSkor  = card.querySelector('.pakai-skor-toggle').checked;
            const bobot      = parseFloat(card.querySelector('.bobot-input').value) || 0;
            if (active && pakaiSkor) total += bobot;
        });
        const rounded = Math.round(total * 100) / 100;
        const ok = Math.abs(rounded - 100) < 0.001;

        document.querySelectorAll('.bobot-indicator[data-jenjang="' + jenjang + '"]').forEach(ind => {
            ind.querySelector('.bobot-total').textContent = rounded;
            ind.classList.remove('bg-gray-100','text-gray-600','bg-green-100','text-green-700','bg-red-100','text-red-700');
            ind.classList.add(ok ? 'bg-green-100' : 'bg-red-100', ok ? 'text-green-700' : 'text-red-700');
        });
        document.querySelectorAll('.bobot-badge[data-jenjang="' + jenjang + '"]').forEach(b => {
            b.textContent = rounded + '%';
            b.classList.remove('bg-gray-100','text-gray-600','bg-green-100','text-green-700','bg-red-100','text-red-700');
            b.classList.add(ok ? 'bg-green-100' : 'bg-red-100', ok ? 'text-green-700' : 'text-red-700');
        });
    }

    function recalcAll() {
        <?php foreach (array_keys($jenjang_cfg) as $jKey): ?>recalcBobot('<?= $jKey ?>');
        <?php endforeach; ?>
    }

    document.querySelectorAll('.add-modul').forEach(btn => {
        btn.addEventListener('click', function () {
            const jenjang = this.dataset.jenjang;
            const list = document.querySelector('.modul-list[data-jenjang="' + jenjang + '"]');
            const wrap = document.createElement('div');
            wrap.innerHTML = modulCardHTML(modulCounter++, jenjang);
            const card = wrap.firstElementChild;
            list.appendChild(card);
            applyPakaiSkorState(card);
            recalcBobot(jenjang);
        });
    });

    document.getElementById('formReview').addEventListener('click', function (e) {
        const addItemBtn = e.target.closest('.add-item');
        if (addItemBtn) {
            const card = addItemBtn.closest('.modul-card');
            const mIdx = card.dataset.mindex;
            const list = card.querySelector('.item-list');
            const iIdx = list.querySelectorAll('.item-row').length;
            const wrap = document.createElement('div');
            wrap.innerHTML = itemRowHTML(mIdx, iIdx);
            list.appendChild(wrap.firstElementChild);
            return;
        }
        const removeItemBtn = e.target.closest('.remove-item');
        if (removeItemBtn) { removeItemBtn.closest('.item-row').remove(); return; }
        const removeModulBtn = e.target.closest('.remove-modul');
        if (removeModulBtn) {
            const card = removeModulBtn.closest('.modul-card');
            if (confirm('Hapus modul ini? Modul akan dinonaktifkan & tidak muncul pada penilaian baru.')) {
                const jenjang = card.dataset.jenjang;
                card.remove();
                recalcBobot(jenjang);
            }
        }
    });

    document.getElementById('formReview').addEventListener('input', function (e) {
        if (e.target.classList.contains('bobot-input')) {
            recalcBobot(e.target.closest('.modul-card').dataset.jenjang);
        }
    });
    document.getElementById('formReview').addEventListener('change', function (e) {
        if (e.target.classList.contains('active-toggle')) {
            recalcBobot(e.target.closest('.modul-card').dataset.jenjang);
        }
        if (e.target.classList.contains('pakai-skor-toggle')) {
            const card = e.target.closest('.modul-card');
            applyPakaiSkorState(card);
            recalcBobot(card.dataset.jenjang);
        }
    });

    document.getElementById('formReview').addEventListener('submit', function (e) {
        let bad = [];
        document.querySelectorAll('.bobot-indicator').forEach(ind => {
            const total = parseFloat(ind.querySelector('.bobot-total').textContent) || 0;
            const count = document.querySelectorAll('.modul-card[data-jenjang="' + ind.dataset.jenjang + '"] .active-toggle:checked').length;
            if (count > 0 && Math.abs(total - 100) > 0.001) bad.push(ind.dataset.jenjang);
        });
        if (bad.length && ! confirm('Ada jenjang dengan total bobot ≠ 100%. Tetap simpan?')) {
            e.preventDefault();
        }
    });

    recalcAll();
})();
</script>
<?= $this->endSection() ?>
