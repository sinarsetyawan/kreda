<?php
$rp = static fn (int $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tglIndo   = static function (?string $v) use ($bulanIndo): string {
    if (empty($v)) return '—';
    $t = strtotime($v);
    if (! $t) return esc($v);
    return (int) date('j', $t) . ' ' . $bulanIndo[(int) date('n', $t)] . ' ' . date('Y', $t);
};

$plafon = (int) ($keputusan['nominal_disetujui'] ?? 0);

$produkKode = $pengajuan['produk_kode'] ?? null;
$produkNama = $pengajuan['produk_nama'] ?? null;
$jenisKredit = match (true) {
    $produkKode && $produkNama => $produkKode . ' — ' . $produkNama,
    (bool) $produkKode         => $produkKode,
    (bool) $produkNama         => $produkNama,
    default                    => '—',
};
$nomorSppk   = $pengajuan['no_aplikasi'] ?? '—';
$tglSppk     = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>SPPK — <?= esc($pengajuan['no_aplikasi'] ?? '') ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #1f2937; margin: 0; padding: 24px 32px; background: #f3f4f6; }
    .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 24px; }
    table { width: 100%; border-collapse: collapse; }
    .brand { display: flex; align-items: center; gap: 10px; }
    .brand img { height: 40px; }
    .brand-text b { display: block; font-size: 15px; color: #1e3a5f; letter-spacing: 0.5px; }
    .brand-text span { display: block; font-size: 8px; color: #6b7280; letter-spacing: 1px; }
    .doc-title { text-align: center; font-size: 16px; font-weight: bold; color: #111827; text-transform: uppercase; }
    .info-box { border: 1px solid #d1d5db; border-radius: 6px; }
    .info-box td { padding: 4px 10px; font-size: 11px; }
    .info-box td.k { color: #6b7280; white-space: nowrap; }
    .info-box td.s { width: 8px; }

    .item { margin-top: 12px; }
    .item-num { display: inline-block; width: 20px; height: 20px; line-height: 20px; text-align: center;
                background: #1e3a5f; color: #fff; border-radius: 4px; font-size: 11px; font-weight: bold; margin-right: 6px; }
    .item-title { font-weight: bold; font-size: 12px; color: #111827; }
    .item-body { margin-top: 4px; padding-left: 26px; font-size: 12px; white-space: pre-line; }
    .kv td { padding: 2px 4px; vertical-align: top; font-size: 12px; }
    .kv td.k { width: 160px; color: #4b5563; }
    .kv td.s { width: 10px; color: #4b5563; }
    .kv td.v { font-weight: 600; color: #111827; }

    .ttd-table { margin-top: 24px; }
    .ttd-table td.ttd-col { width: 25%; padding: 0 10px; text-align: center; vertical-align: top; }
    .ttd-title { font-size: 11px; font-weight: bold; color: #1e3a5f; text-transform: uppercase; margin-bottom: 6px; }
    .ttd-space { height: 60px; }
    .ttd-line { border-top: 1px solid #1f2937; }
    .ttd-name { font-size: 10px; font-weight: 600; padding-top: 4px; }

    .closing { margin-top: 16px; font-size: 11px; color: #374151; }
    .footer { text-align: center; margin-top: 24px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 10px; color: #9ca3af; }

    .toolbar { text-align: center; margin-bottom: 16px; }
    .btn { font-family: Arial, sans-serif; font-size: 13px; padding: 8px 18px; background: #ea580c; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
    @media print {
        .toolbar { display: none; }
        body { background: #fff; padding: 0; }
        .sheet { max-width: none; padding: 0; }
        .item { break-inside: avoid; }
        .ttd-table { break-inside: avoid; }
    }
</style>
</head>
<body>
    <div class="toolbar">
        <button class="btn" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <table>
            <tr>
                <td style="width: 34%;">
                    <div class="brand">
                        <img src="<?= base_url('assets/logo_brand.webp') ?>" alt="<?= esc(APP_NAME) ?>">
                        <div class="brand-text">
                            <b>ADIFA</b>
                            <span>Aplikasi Digital<br>Financing Analysis</span>
                        </div>
                    </div>
                </td>
                <td style="width: 33%;">
                    <div class="doc-title">Surat Pemberitahuan<br>Persetujuan Kredit<br>(SPPK)</div>
                </td>
                <td style="width: 33%;">
                    <table class="info-box">
                        <tr><td class="k">Nomor</td><td class="s">:</td><td><?= esc($nomorSppk) ?></td></tr>
                        <tr><td class="k">Tanggal</td><td class="s">:</td><td><?= $tglIndo($tglSppk) ?></td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div style="margin-top: 18px; font-size: 12px;">
            <p>Kepada Yth.<br>
            <b>Bapak/Ibu <?= esc($pengajuan['debitur_nama'] ?? '—') ?></b><br>
            <?= esc($pengajuan['debitur_alamat'] ?? '—') ?></p>

            <p>Dengan hormat,<br>
            Berdasarkan dengan Surat Permohonan Fasilitas Kredit form Aplikasi debitur, dengan ini kami beritahukan bahwa
            permohonan tersebut dapat kami setujui dengan syarat dan ketentuan sebagai berikut:</p>
        </div>

        <div class="item">
            <span class="item-num">1</span><span class="item-title">Plafon Kredit</span>
            <div class="item-body"><?= $rp($plafon) ?><br><?= esc(terbilang_rupiah($plafon)) ?></div>
        </div>

        <div class="item">
            <span class="item-num">2</span><span class="item-title">Jenis Kredit</span>
            <div class="item-body"><?= esc($jenisKredit) ?></div>
        </div>

        <div class="item">
            <span class="item-num">3</span><span class="item-title">Jangka Waktu</span>
            <div class="item-body"><?= esc($sppk['jangka_waktu'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">4</span><span class="item-title">Tarif Kredit</span>
            <div class="item-body"><?= esc($sppk['tarif_kredit'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">5</span><span class="item-title">Tujuan Kredit</span>
            <div class="item-body"><?= esc($sppk['tujuan_kredit'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">6</span><span class="item-title">Cara Penarikan</span>
            <div class="item-body"><?= esc($sppk['cara_penarikan'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">7</span><span class="item-title">Cara Pelunasan</span>
            <div class="item-body"><?= esc($sppk['cara_pelunasan'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">8</span><span class="item-title">Biaya-biaya yang harus dibayar</span>
            <div class="item-body"><?= esc($sppk['biaya_biaya'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">9</span><span class="item-title">Agunan Yaitu</span>
            <div class="item-body"><?= esc($sppk['agunan'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">10</span><span class="item-title">Pengikatan Agunan dan Asuransi</span>
            <div class="item-body"><?= esc($sppk['pengikatan'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">11</span><span class="item-title">Syarat-syarat Penandatanganan</span>
            <div class="item-body"><?= esc($sppk['syarat_penandatanganan'] ?? '—') ?></div>
        </div>

        <div class="item">
            <span class="item-num">12</span><span class="item-title">Syarat-syarat Lainnya</span>
            <div class="item-body"><?= esc($sppk['syarat_lainnya'] ?? '—') ?></div>
        </div>

        <p class="closing">
            Demikian agar Saudara maklum dan menjadi perhatian. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
        </p>

        <table class="ttd-table">
            <tr>
                <td class="ttd-col">
                    <div class="ttd-title">Analis</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($analisNama ?: '(.....................)') ?></div>
                </td>
                <td class="ttd-col">
                    <div class="ttd-title">Pimpinan</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($pimpinanNama ?: '(.....................)') ?></div>
                </td>
                <td class="ttd-col">
                    <div class="ttd-title">Debitur 1</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($pengajuan['debitur_nama'] ?: '(.....................)') ?></div>
                </td>
                <td class="ttd-col">
                    <div class="ttd-title">Debitur 2</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-name"><?= esc($pasanganNama ?: '(.....................)') ?></div>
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
