<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- ══════════════════════════════════════════════════════════
     STATS CARDS
═══════════════════════════════════════════════════════════ -->
    


<!-- ══════════════════════════════════════════════════════════
     MONITORING PROGRES PENGAJUAN (funnel 6 tahap)
═══════════════════════════════════════════════════════════ -->
<?php
$stageMeta = [
    'prospek'      => ['label' => 'Prospek Awal',           'icon' => 'fa-lightbulb',              'color' => 'blue'],
    'analis'       => ['label' => 'Analisa',                'icon' => 'fa-magnifying-glass-chart', 'color' => 'indigo'],
    'pimpinan'     => ['label' => 'Rekomendasi Pimpinan',   'icon' => 'fa-user-tie',               'color' => 'purple'],
    'kantor_pusat' => ['label' => 'Otorisasi Kantor Pusat', 'icon' => 'fa-building-columns',       'color' => 'sky'],
    'approved'     => ['label' => 'Disetujui',              'icon' => 'fa-circle-check',           'color' => 'green'],
    'rejected'     => ['label' => 'Ditolak / Batal',        'icon' => 'fa-circle-xmark',           'color' => 'red'],
];
?>  
<div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm mb-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-base font-bold text-gray-800">Monitoring Progres Pengajuan</h3>
            <p class="text-xs text-gray-400 mt-0.5"><?= esc($monitoringScope ?? 'Semua Cabang') ?> · klik kartu untuk lihat daftar pengajuan</p>
        </div>
        <span class="text-xs font-semibold text-gray-500 bg-gray-50 px-2.5 py-1 rounded-full">
            Total: <?= number_format($stageStats['total'] ?? 0) ?>
        </span>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
        <?php foreach ($stageMeta as $key => $meta): ?>
        <div class="cursor-pointer card-lift bg-white rounded-xl p-4 border border-gray-100 hover:shadow-md transition-all"
             onclick="openMonitoringModal('<?= $key ?>', '<?= esc($meta['label'], 'js') ?>')">
            <div class="w-9 h-9 bg-<?= $meta['color'] ?>-100 rounded-lg flex items-center justify-center mb-3">
                <i class="fa-solid <?= $meta['icon'] ?> text-<?= $meta['color'] ?>-600 text-sm"></i>
            </div>
            <p class="text-xl font-bold text-gray-900"><?= number_format($stageStats['counts'][$key] ?? 0) ?></p>
            <p class="text-xs text-gray-500 mt-0.5"><?= esc($meta['label']) ?></p>
            <div class="mt-2 pt-2 border-t border-gray-100">
                <span class="text-[11px] text-gray-400"><?= $stageStats['pct'][$key] ?? 0 ?>% dari total</span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     CHART + QUICK INFO
═══════════════════════════════════════════════════════════ -->
<?php if ($isGlobalRole && !empty($cabangList)): ?>
<div class="flex items-center justify-end gap-2 mb-3">
    <label class="text-xs text-gray-500" for="filterCabang">Cabang:</label>
    <select id="filterCabang" class="text-xs border border-gray-200 rounded-lg px-2.5 py-1.5 bg-white">
        <option value="">Semua Cabang</option>
        <?php foreach ($cabangList as $c): ?>
        <option value="<?= $c['id'] ?>" <?= (string) $selectedCabangId === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['nama_cabang']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">

    <!-- Bar Chart: Realisasi Kredit -->
    <div class="xl:col-span-2 bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-base font-bold text-gray-800">Realisasi Kredit</h3>
                <p class="text-xs text-gray-400 mt-0.5">Perbandingan 6 bulan terakhir</p>
            </div>
            <div class="flex items-center gap-2">
                <button class="chart-period-btn text-xs font-medium px-3 py-1.5 rounded-lg bg-blue-600 text-white transition-all" data-period="6">6 Bln</button>
                <button class="chart-period-btn text-xs font-medium px-3 py-1.5 rounded-lg text-gray-500 hover:bg-gray-100 transition-all" data-period="12">12 Bln</button>
            </div>
        </div>
        <div class="relative h-60">
            <canvas id="chartKredit"></canvas>
        </div>
        <div class="flex items-center gap-5 mt-4 pt-4 border-t border-gray-100">
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-blue-600"></span>
                <span class="text-xs text-gray-500">Realisasi</span>
            </div>
        </div>
    </div>

    <!-- Donut Chart: Komposisi Kredit -->
    <?php $komposisiColors = ['blue-600', 'sky-400', 'indigo-400', 'green-500', 'amber-500']; ?>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
        <div class="mb-3">
            <h3 class="text-base font-bold text-gray-800">Komposisi Kredit</h3>
            <p class="text-xs text-gray-400 mt-0.5">Berdasarkan jenis produk kredit yang diajukan</p>
        </div>
        <div class="flex items-center gap-2 mb-4 text-xs">
            <input type="date" id="komposisiDari" value="<?= esc($komposisiDari) ?>" class="border border-gray-200 rounded-lg px-2 py-1 flex-1">
            <span class="text-gray-400">s.d.</span>
            <input type="date" id="komposisiSampai" value="<?= esc($komposisiSampai) ?>" class="border border-gray-200 rounded-lg px-2 py-1 flex-1">
        </div>
        <div class="relative h-44 flex items-center justify-center">
            <canvas id="chartKomposisi"></canvas>
        </div>
        <div id="komposisiLegend" class="space-y-2 mt-4 pt-4 border-t border-gray-100">
            <?php if (empty($komposisiChart['labels'])): ?>
            <p class="text-xs text-gray-400 text-center py-2">Tidak ada pengajuan pada periode ini.</p>
            <?php endif; ?>
            <?php foreach ($komposisiChart['labels'] as $i => $label): ?>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-<?= $komposisiColors[$i % count($komposisiColors)] ?>"></span>
                    <span class="text-xs text-gray-600"><?= esc($label) ?></span>
                </div>
                <span class="text-xs font-semibold text-gray-800"><?= $komposisiChart['pct'][$i] ?? 0 ?>%</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>




<!-- ══════════════════════════════════════════════════════════
     QUICK ACTIONS + JATUH TEMPO
═══════════════════════════════════════════════════════════ -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

    <!-- Quick Actions -->
    <?php
    $__role = session('role');
    $quickActions = [];
    if (in_array($__role, ['sales', 'admin'], true)) {
        $quickActions[] = ['label' => 'Nasabah Baru',  'url' => 'sales/pipeline/create', 'icon' => 'fa-user-plus',       'color' => 'blue'];
        $quickActions[] = ['label' => 'Ajukan Kredit', 'url' => 'sales/prospek',         'icon' => 'fa-file-signature', 'color' => 'sky'];
    }
    if (in_array($__role, ['analis', 'admin'], true)) {
        $quickActions[] = ['label' => 'Antrian Analisa', 'url' => 'analis/antrian', 'icon' => 'fa-magnifying-glass-chart', 'color' => 'amber'];
    }
    if (in_array($__role, ['pimpinan', 'admin'], true)) {
        $quickActions[] = ['label' => 'Antrian Approval', 'url' => 'pimpinan/antrian', 'icon' => 'fa-circle-check', 'color' => 'purple'];
    }
    $__hoMap = [
        'admin'          => ['url' => 'ho/admin',    'label' => 'Review Admin (Pusat)'],
        'reviewer'       => ['url' => 'ho/reviewer', 'label' => 'Antrian Reviewer'],
        'pejabat_risk'   => ['url' => 'ho/risk',     'label' => 'Antrian Pejabat Risk'],
        'pejabat_bisnis' => ['url' => 'ho/bisnis',   'label' => 'Antrian Pejabat Bisnis'],
    ];
    if (isset($__hoMap[$__role])) {
        $quickActions[] = ['label' => $__hoMap[$__role]['label'], 'url' => $__hoMap[$__role]['url'], 'icon' => 'fa-clipboard-check', 'color' => 'indigo'];
    }
    if ($__role === 'administrator') {
        $quickActions[] = ['label' => 'Manajemen User',   'url' => 'admin/users',         'icon' => 'fa-user-shield',    'color' => 'blue'];
        $quickActions[] = ['label' => 'Master Cabang',    'url' => 'admin/master/cabang', 'icon' => 'fa-database',       'color' => 'indigo'];
        $quickActions[] = ['label' => 'Parameter Sistem', 'url' => 'admin/parameter',     'icon' => 'fa-sliders',        'color' => 'sky'];
        $quickActions[] = ['label' => 'Audit Trail',      'url' => 'admin/audit-trail',   'icon' => 'fa-clipboard-list', 'color' => 'gray'];
    }
    ?>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
        <h3 class="text-base font-bold text-gray-800 mb-4">Aksi Cepat</h3>
        <div class="grid grid-cols-2 gap-3">
            <?php foreach ($quickActions as $qa): ?>
            <a href="<?= base_url($qa['url']) ?>"
               class="flex flex-col items-center gap-2 p-3 rounded-xl bg-<?= $qa['color'] ?>-50 hover:bg-<?= $qa['color'] ?>-100 border border-<?= $qa['color'] ?>-100 transition-all group">
                <div class="w-10 h-10 bg-<?= $qa['color'] ?>-600 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform shadow-sm">
                    <i class="fa-solid <?= $qa['icon'] ?> text-white text-sm"></i>
                </div>
                <span class="text-[11px] font-semibold text-<?= $qa['color'] ?>-700 text-center leading-tight"><?= esc($qa['label']) ?></span>
            </a>
            <?php endforeach; ?>
            <?php if (empty($quickActions)): ?>
            <p class="col-span-2 text-xs text-gray-400 text-center py-4">Tidak ada aksi cepat untuk role ini.</p>
            <?php endif; ?>
        </div>
    </div>

   

</div>

<!-- Modal: Monitoring Detail -->
<div id="modalMonitoring" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl max-h-[85vh] flex flex-col">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-800" id="modalMonitoringTitle">Detail Pengajuan</h3>
            <button onclick="closeModal('modalMonitoring')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50/60">
            <label class="text-xs text-gray-500">Tgl Submit:</label>
            <input type="date" id="monDari" class="text-xs border border-gray-200 rounded-lg px-2 py-1">
            <span class="text-gray-400 text-xs">s.d.</span>
            <input type="date" id="monSampai" class="text-xs border border-gray-200 rounded-lg px-2 py-1">
            <button onclick="loadMonitoringPage(1)" class="text-xs font-medium px-3 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-all">Terapkan</button>
            <button onclick="resetMonitoringFilter()" class="text-xs font-medium px-3 py-1.5 rounded-lg text-gray-500 hover:bg-gray-100 transition-all">Reset</button>
        </div>
        <div id="modalMonitoringBody" class="p-5 overflow-y-auto flex-1">
            <div class="text-center text-gray-400 py-10"><i class="fa-solid fa-spinner fa-spin"></i> Memuat data...</div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
function openModal(id)  { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

let currentMonitoringStage = null;

function openMonitoringModal(stageKey, stageLabel) {
    currentMonitoringStage = stageKey;
    document.getElementById('modalMonitoringTitle').textContent = 'Detail Pengajuan — ' + stageLabel;
    $('#monDari').val('');
    $('#monSampai').val('');
    openModal('modalMonitoring');
    loadMonitoringPage(1);
}

function resetMonitoringFilter() {
    $('#monDari').val('');
    $('#monSampai').val('');
    loadMonitoringPage(1);
}

function loadMonitoringPage(page) {
    if (!currentMonitoringStage || page < 1) return;
    const $body = $('#modalMonitoringBody');
    $body.html('<div class="text-center text-gray-400 py-10"><i class="fa-solid fa-spinner fa-spin"></i> Memuat data...</div>');
    $.get('<?= base_url('dashboard/monitoring') ?>/' + currentMonitoringStage, {
        dari: $('#monDari').val(),
        sampai: $('#monSampai').val(),
        page: page
    })
        .done(function (html) { $body.html(html); })
        .fail(function () { $body.html('<div class="text-center text-red-500 py-10">Gagal memuat data.</div>'); });
}

$(document).ready(function () {

    // ── Bar Chart: Realisasi Kredit ─────────────────────────────
    const ctx1 = document.getElementById('chartKredit').getContext('2d');
    const gradientBar = ctx1.createLinearGradient(0, 0, 0, 200);
    gradientBar.addColorStop(0, 'rgba(37, 99, 235, 0.9)');
    gradientBar.addColorStop(1, 'rgba(96, 165, 250, 0.45)');

    const fmtRupiah = v => 'Rp ' + Number(v).toLocaleString('id-ID');

    const chartKredit = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: <?= json_encode($realisasiChart['labels']) ?>,
            datasets: [
                {
                    label: 'Realisasi',
                    data: <?= json_encode($realisasiChart['data']) ?>,
                    backgroundColor: gradientBar,
                    borderRadius: 8,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e3a8a',
                    titleFont: { size: 12, weight: 'bold' },
                    bodyFont: { size: 11 },
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: {
                        label: ctx => ' ' + fmtRupiah(ctx.raw)
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#9ca3af' } },
                y: {
                    grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false },
                    ticks: { font: { size: 11 }, color: '#9ca3af', callback: v => fmtRupiah(v) }
                }
            }
        }
    });

    // ── Donut Chart: Komposisi Kredit ───────────────────────────
    const komposisiColors = ['#2563eb', '#38bdf8', '#818cf8', '#22c55e', '#f59e0b'];
    const ctx2 = document.getElementById('chartKomposisi').getContext('2d');
    const chartKomposisi = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($komposisiChart['labels']) ?>,
            datasets: [{
                data: <?= json_encode($komposisiChart['data']) ?>,
                backgroundColor: komposisiColors,
                borderWidth: 0,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e3a8a',
                    bodyFont: { size: 12 },
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: { label: ctx => ' ' + ctx.label + ': ' + ctx.raw }
                }
            }
        }
    });

    function renderKomposisiLegend(labels, pct) {
        const colorClasses = ['bg-blue-600', 'bg-sky-400', 'bg-indigo-400', 'bg-green-500', 'bg-amber-500'];
        let html = '';
        if (!labels.length) {
            html = '<p class="text-xs text-gray-400 text-center py-2">Tidak ada pengajuan pada periode ini.</p>';
        } else {
            labels.forEach((label, i) => {
                html += '<div class="flex items-center justify-between">'
                      + '<div class="flex items-center gap-2">'
                      + '<span class="w-2.5 h-2.5 rounded-full ' + colorClasses[i % colorClasses.length] + '"></span>'
                      + '<span class="text-xs text-gray-600">' + label + '</span></div>'
                      + '<span class="text-xs font-semibold text-gray-800">' + (pct[i] ?? 0) + '%</span></div>';
            });
        }
        $('#komposisiLegend').html(html);
    }

    // ── Filter state & reload helpers ───────────────────────────
    let currentPeriod = 6;

    function reloadRealisasiChart() {
        $.getJSON('<?= base_url('dashboard/realisasi-data') ?>', {
            months: currentPeriod,
            cabang_id: $('#filterCabang').val() || ''
        }).done(function (res) {
            chartKredit.data.labels = res.labels;
            chartKredit.data.datasets[0].data = res.data;
            chartKredit.update();
        });
    }

    function reloadKomposisiChart() {
        $.getJSON('<?= base_url('dashboard/komposisi-data') ?>', {
            dari: $('#komposisiDari').val(),
            sampai: $('#komposisiSampai').val(),
            cabang_id: $('#filterCabang').val() || ''
        }).done(function (res) {
            chartKomposisi.data.labels = res.labels;
            chartKomposisi.data.datasets[0].data = res.data;
            chartKomposisi.update();
            renderKomposisiLegend(res.labels, res.pct);
        });
    }

    // ── Period Buttons ──────────────────────────────────────────
    $('.chart-period-btn').on('click', function () {
        currentPeriod = parseInt($(this).data('period'));
        $('.chart-period-btn').removeClass('bg-blue-600 text-white').addClass('text-gray-500 hover:bg-gray-100');
        $(this).addClass('bg-blue-600 text-white').removeClass('text-gray-500 hover:bg-gray-100');
        reloadRealisasiChart();
    });

    // ── Filter Cabang (role global) ──────────────────────────────
    $('#filterCabang').on('change', function () {
        reloadRealisasiChart();
        reloadKomposisiChart();
    });

    // ── Filter tanggal Komposisi Kredit ─────────────────────────
    $('#komposisiDari, #komposisiSampai').on('change', function () {
        reloadKomposisiChart();
    });

});
</script>
<?= $this->endSection() ?>
