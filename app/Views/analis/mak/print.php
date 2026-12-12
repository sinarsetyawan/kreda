<?php
$keuangan  = $summary['keuangan']  ?? null;
$kunjungan = $summary['kunjungan'] ?? null;
$mak       = $summary['mak']       ?? null;
$keputusan = $keputusan ?? null;

$rp = static fn (int $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tglIndo   = static function (?string $v) use ($bulanIndo): string {
    if (empty($v)) return '—';
    $t = strtotime($v);
    if (! $t) return esc($v);
    return (int) date('j', $t) . ' ' . $bulanIndo[(int) date('n', $t)] . ' ' . date('Y', $t);
};

$noMak      = $pengajuan['no_aplikasi'] ?? '—';
$tglMak     = $mak['submitted_at'] ?? $mak['created_at'] ?? $pengajuan['created_at'] ?? date('Y-m-d H:i:s');

$idir       = $keuangan ? (float) $keuangan['idir'] : null;

$analisTgl  = $mak['submitted_at'] ?? $mak['created_at'] ?? null;

$keputusanVal   = $keputusan['keputusan'] ?? null;
$catatanTambahan = $keputusan['catatan_tambahan'] ?? '';
$isDisetujui        = $keputusanVal === 'APPROVED' && trim((string) $catatanTambahan) === '';
$isDisetujuiCatatan  = $keputusanVal === 'APPROVED' && trim((string) $catatanTambahan) !== '';
$isDitolak           = $keputusanVal === 'REJECTED';
$catatanPimpinanText = $catatanTambahan ?: ($keputusan['alasan'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Memorandum Analisa Kredit — <?= esc($pengajuan['no_aplikasi'] ?? '') ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #1f2937; margin: 0; padding: 24px 32px; background: #f3f4f6; }
    .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 24px; }
    table { width: 100%; border-collapse: collapse; }
    .header-table td { vertical-align: middle; }
    .brand { display: flex; align-items: center; gap: 10px; }
    .brand img { height: 40px; }
    .brand-text b { display: block; font-size: 15px; color: #1e3a5f; letter-spacing: 0.5px; }
    .brand-text span { display: block; font-size: 8px; color: #6b7280; letter-spacing: 1px; }
    .doc-title { text-align: center; font-size: 18px; font-weight: bold; color: #111827; text-transform: uppercase; }
    .info-box { border: 1px solid #d1d5db; border-radius: 6px; }
    .info-box td { padding: 4px 10px; font-size: 11px; }
    .info-box td.k { color: #6b7280; white-space: nowrap; }
    .info-box td.s { width: 8px; }

    .section { margin-top: 14px; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
    .section-head { background: #1e3a5f; color: #fff; font-size: 12px; font-weight: bold; padding: 7px 12px; text-transform: uppercase; }
    .section-body { padding: 14px; }
    .kv td { padding: 4px 4px; vertical-align: top; font-size: 12px; }
    .kv td.k { width: 150px; color: #4b5563; }
    .kv td.s { width: 10px; color: #4b5563; }
    .kv td.v { font-weight: 600; color: #111827; }
    .badge { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; }
    .badge-ok { background: #dcfce7; color: #15803d; }
    .badge-warn { background: #fee2e2; color: #b91c1c; }
    .status-pill { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; }

    .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 10px; min-height: 18px; font-family: inherit; font-size: 12px; white-space: pre-line; }
    .box-textarea { min-height: 60px; }
    .field-label { font-size: 11px; font-weight: bold; color: #374151; margin: 10px 0 4px; }
    .field-label:first-child { margin-top: 0; }

    .check-row { display: flex; gap: 24px; margin-bottom: 10px; flex-wrap: wrap; }
    .check-item { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; }
    .check-box { display: inline-block; width: 14px; height: 14px; border: 1px solid #4b5563; border-radius: 2px; text-align: center; line-height: 13px; font-size: 10px; }
    .check-box.checked { background: #1e3a5f; color: #fff; }

    .ttd-table { margin-top: 20px; }
    .ttd-table td.ttd-col { width: 50%; padding: 0 24px; text-align: center; vertical-align: top; }
    .ttd-title { font-size: 12px; font-weight: bold; color: #1e3a5f; text-transform: uppercase; margin-bottom: 8px; }
    .ttd-date { font-size: 11px; color: #374151; text-align: center; margin-bottom: 6px; }
    .ttd-space { height: 70px; }
    .ttd-line { border-top: 1px solid #1f2937; }
    .ttd-name { font-size: 11px; font-weight: 600; padding-top: 4px; }

    .footer { text-align: center; margin-top: 24px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 10px; color: #9ca3af; }

    .toolbar { text-align: center; margin-bottom: 16px; }
    .btn { font-family: Arial, sans-serif; font-size: 13px; padding: 8px 18px; background: #ea580c; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
    @media print {
        .toolbar { display: none; }
        body { background: #fff; padding: 0; }
        .sheet { max-width: none; padding: 0; }
        .section-head { break-after: avoid; }
        .kv tr, .ttd-table, .check-row { break-inside: avoid; }
        .box { break-inside: avoid; }
        .box-textarea { break-inside: auto; }
        .field-label { break-after: avoid; }
    }
</style>
</head>
<body>
    <div class="toolbar">
        <button class="btn" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <table class="header-table">
            <tr>
                <td style="width: 33%;">
                    <div class="brand">
                        <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= esc(APP_NAME) ?>">
                        <div class="brand-text">
                            <b>ADIFA</b>
                            <span>Aplikasi Digital<br>Financing Analysis</span>
                        </div>
                    </div>
                </td>
                <td style="width: 34%;">
                    <div class="doc-title">Memorandum Analisa<br>Kredit (MAK)</div>
                </td>
                <td style="width: 33%;">
                    <table class="info-box">
                        <tr><td class="k">No. MAK</td><td class="s">:</td><td><?= esc($noMak) ?></td></tr>
                        <tr><td class="k">Tanggal</td><td class="s">:</td><td><?= $tglIndo($tglMak) ?></td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="section">
            <div class="section-head">1. Data Pengajuan</div>
            <div class="section-body">
                <table>
                    <tr>
                        <td style="width: 50%;">
                            <table class="kv">
                                <tr><td class="k">No. Aplikasi</td><td class="s">:</td><td class="v"><?= esc($pengajuan['no_aplikasi'] ?? '—') ?></td></tr>
                                <tr><td class="k">Cabang</td><td class="s">:</td><td><?= esc($pengajuan['kode_cabang'] ?? '—') ?></td></tr>
                                <tr><td class="k">Plafond Diajukan</td><td class="s">:</td><td class="v"><?= $rp((int) ($pengajuan['plafond_diajukan'] ?? 0)) ?></td></tr>
                                <tr><td class="k">Tujuan</td><td class="s">:</td><td><?= esc($pengajuan['tujuan_kredit'] ?? '—') ?></td></tr>
                            </table>
                        </td>
                        <td style="width: 50%;">
                            <table class="kv">
                                <tr><td class="k">Debitur</td><td class="s">:</td><td class="v"><?= esc($pengajuan['debitur_nama'] ?? '—') ?></td></tr>
                                <tr><td class="k">Produk</td><td class="s">:</td><td><?= esc($pengajuan['produk_kode'] ?? '—') ?></td></tr>
                                <tr><td class="k">Tenor</td><td class="s">:</td><td><?= (int) ($pengajuan['tenor_bulan'] ?? 0) ?> bulan</td></tr>
                                <tr><td class="k">Status</td><td class="s">:</td><td><span class="status-pill <?= status_badge_class($pengajuan['status']) ?>"><?= esc($pengajuan['status']) ?></span></td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="section">
            <div class="section-head">2. Analisa Keuangan</div>
            <div class="section-body">
                <?php if ($keuangan): ?>
                <table>
                    <tr>
                        <td style="width: 50%;">
                            <table class="kv">
                                <tr><td class="k">Total Pendapatan</td><td class="s">:</td><td><?= $rp((int) $keuangan['total_pendapatan']) ?></td></tr>
                                <tr><td class="k">Laba Kotor</td><td class="s">:</td><td><?= $rp((int) $keuangan['laba_kotor']) ?></td></tr>
                                <tr><td class="k">Total Beban Pemasaran</td><td class="s">:</td><td><?= $rp((int) $keuangan['total_beban_pemasaran']) ?></td></tr>
                                <tr><td class="k">Disposable Income</td><td class="s">:</td><td><?= $rp((int) $keuangan['disposable_income']) ?></td></tr>
                                <tr>
                                    <td class="k">IDIR</td><td class="s">:</td>
                                    <td>
                                        <?= number_format($idir, 2, ',', '.') ?>%
                                        <span class="badge <?= $idir > 60 ? 'badge-warn' : 'badge-ok' ?>"><?= $idir > 60 ? '⚠ Melebihi 60%' : '✓ OK' ?></span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%;">
                            <table class="kv">
                                <tr><td class="k">HPP</td><td class="s">:</td><td><?= $rp((int) $keuangan['hpp']) ?></td></tr>
                                <tr><td class="k">Total Biaya Ops</td><td class="s">:</td><td><?= $rp((int) $keuangan['total_biaya_ops']) ?></td></tr>
                                <tr><td class="k">Laba Bersih</td><td class="s">:</td><td class="v"><?= $rp((int) $keuangan['laba_bersih']) ?></td></tr>
                                <tr><td class="k">RPC</td><td class="s">:</td><td><?= $rp((int) ($keuangan['rpc'] ?? 0)) ?></td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
                <?php else: ?>
                <p style="color:#9ca3af;">Lembar Analisa 1 (Keuangan) belum diisi.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section">
            <div class="section-head">3. Rekomendasi Analis</div>
            <div class="section-body">
                <table>
                    <tr>
                        <td style="width: 50%; padding-right: 10px;">
                            <div class="field-label">Plafond Direkomendasikan (Rp)</div>
                            <div class="box"><?= $rp((int) ($mak['plafond_direkomendasikan'] ?? 0)) ?></div>
                        </td>
                        <td style="width: 50%;">
                            <div class="field-label">Tenor Direkomendasikan (bulan)</div>
                            <div class="box"><?= (int) ($mak['tenor_rekomendasi'] ?? 0) ?> bulan</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 50%; padding-right: 10px;">
                            <div class="field-label">Bunga/Tahun</div>
                            <div class="box"><?= number_format((float) ($kunjungan['bunga_tahun'] ?? 0), 2, ',', '.') ?>%</div>
                        </td>
                        <td style="width: 50%;">
                            <div class="field-label">Angsuran/bulan</div>
                            <div class="box"><?= $rp((int) ($kunjungan['angsuran_per_bulan'] ?? 0)) ?></div>
                        </td>
                    </tr>
                </table>

                <div class="field-label">Rekomendasi Analis</div>
                <div class="box box-textarea"><?= esc($mak['rekomendasi_analis'] ?? '—') ?></div>

                <div class="field-label">Catatan / Asumsi &amp; Syarat</div>
                <div class="box box-textarea"><?= esc($mak['catatan_syarat'] ?? '—') ?></div>
            </div>
        </div>

        <div class="section">
            <div class="section-head">4. Persetujuan Pimpinan</div>
            <div class="section-body">
                <div class="check-row">
                    <span class="check-item"><span class="check-box <?= $isDisetujui ? 'checked' : '' ?>"><?= $isDisetujui ? '✓' : '' ?></span> Disetujui</span>
                    <span class="check-item"><span class="check-box <?= $isDisetujuiCatatan ? 'checked' : '' ?>"><?= $isDisetujuiCatatan ? '✓' : '' ?></span> Disetujui dengan Catatan</span>
                    <span class="check-item"><span class="check-box <?= $isDitolak ? 'checked' : '' ?>"><?= $isDitolak ? '✓' : '' ?></span> Ditolak</span>
                </div>

                <div class="field-label">Catatan Pimpinan</div>
                <div class="box box-textarea"><?= esc($catatanPimpinanText ?: '—') ?></div>
            </div>
        </div>

        <table class="ttd-table">
            <tr>
                <td class="ttd-col">
                    <div class="ttd-title">Analis</div>
                    <div class="ttd-date">Tanggal : <?= $analisTgl ? $tglIndo($analisTgl) : '.....................' ?></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($analisNama ?: '(.....................)') ?></div>
                </td>
                <td class="ttd-col">
                    <div class="ttd-title">Pimpinan</div>
                    <div class="ttd-date">Tanggal : <?= ! empty($keputusan['tgl_keputusan']) ? $tglIndo($keputusan['tgl_keputusan']) : '.....................' ?></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($pimpinanNama ?: '(.....................)') ?></div>
                </td>
            </tr>
        </table>

        <div class="footer">
            &copy; <?= date('Y') ?> <?= esc(APP_NAME) ?>. Semua hak dilindungi.<br>
            v<?= esc(APP_VERSION ?? '1.0.0') ?>
        </div>
    </div>
</body>
</html>
