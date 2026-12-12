<?php
    $rp   = static fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
    $d    = $detail ?? [];
    $ba   = $batj ?? [];
    $pem  = [];
    foreach (($pembandings ?? []) as $p) { $pem[(int) ($p['urutan'] ?? 0)] = $p; }
    $tgl = static function (?string $v): string {
        if (empty($v)) return '—';
        $t = strtotime($v);
        return $t ? date('d-m-Y', $t) : esc($v);
    };
    $pct = static fn ($v) => number_format((float) $v, 2, ',', '.') . '%';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Berita Acara Taksasi Jaminan (Kendaraan) — <?= esc($pengajuan['no_aplikasi'] ?? '') ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: 'Times New Roman', serif; font-size: 12px; color: #111; margin: 0; padding: 24px 32px; }
    h1 { font-size: 16px; text-align: center; margin: 0 0 2px; text-transform: uppercase; }
    h2 { font-size: 12px; text-align: center; margin: 0 0 18px; font-weight: normal; }
    h3 { font-size: 12px; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 2px; text-transform: uppercase; }
    table { width: 100%; border-collapse: collapse; }
    .kv td { padding: 2px 4px; vertical-align: top; }
    .kv td.k { width: 220px; color: #333; }
    .kv td.s { width: 12px; }
    .num { border: 1px solid #444; }
    .num td, .num th { border: 1px solid #444; padding: 4px 6px; }
    .num th { background: #f0f0f0; text-align: left; }
    .right { text-align: right; font-family: 'Courier New', monospace; }
    .total td { font-weight: bold; background: #fafafa; }
    .ttd { margin-top: 40px; width: 100%; }
    .ttd td { text-align: center; vertical-align: top; padding-top: 4px; }
    .ttd .sp { height: 60px; }
    .toolbar { text-align: center; margin-bottom: 16px; }
    .btn { font-family: sans-serif; font-size: 13px; padding: 8px 18px; background: #ea580c; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
    @media print { .toolbar { display: none; } body { padding: 0; } }
</style>
</head>
<body>
    <div class="toolbar">
        <button class="btn" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
    </div>

    <h1>Berita Acara Taksasi Jaminan</h1>
    <h2>
        <?= esc($pengajuan['nama_cabang'] ?? 'BPR') ?> &middot;
        No. Aplikasi: <?= esc($pengajuan['no_aplikasi'] ?? '—') ?>
    </h2>

    <p>
        Pada hari ini, <?= $tgl($ba['tanggal_ba'] ?? null) ?>, telah dilaksanakan penilaian (taksasi) atas
        agunan berupa <strong>Kendaraan</strong> sehubungan dengan permohonan fasilitas kredit oleh
        <strong><?= esc($pengajuan['debitur_nama'] ?? '—') ?></strong>.
    </p>

    <h3>1. Pelaksana &amp; Pemohon</h3>
    <table class="kv">
        <tr><td class="k">Pelaksana / Analis</td><td class="s">:</td><td><?= esc($ba['pelaksana_analis'] ?? '—') ?></td></tr>
        <tr><td class="k">Kepala Unit</td><td class="s">:</td><td><?= esc($ba['kepala_unit'] ?? '—') ?></td></tr>
        <tr><td class="k">Nama Pemohon</td><td class="s">:</td><td><?= esc($pengajuan['debitur_nama'] ?? '—') ?></td></tr>
        <tr><td class="k">Pendamping</td><td class="s">:</td><td><?= esc($ba['pendamping'] ?? '—') ?></td></tr>
        <tr><td class="k">Hubungan Pemilik Agunan</td><td class="s">:</td><td><?= esc($ba['hubungan_pemilik'] ?? '—') ?></td></tr>
        <tr><td class="k">Tujuan Fasilitas</td><td class="s">:</td><td><?= esc($ba['tujuan_fasilitas'] ?? '—') ?></td></tr>
        <tr><td class="k">No. / Tgl Surat Permohonan</td><td class="s">:</td><td><?= esc($ba['no_surat_permohonan'] ?? '—') ?> / <?= $tgl($ba['tgl_surat'] ?? null) ?></td></tr>
    </table>

    <h3>2. Identitas Kendaraan</h3>
    <table class="kv">
        <tr><td class="k">Jenis / Merk / Tipe</td><td class="s">:</td><td><?= esc(trim(($d['jenis'] ?? '') . ' ' . ($d['merk'] ?? '') . ' ' . ($d['tipe'] ?? '') . ' ' . ($d['varian'] ?? ''))) ?: '—' ?></td></tr>
        <tr><td class="k">Tahun / Warna</td><td class="s">:</td><td><?= esc($d['tahun_pembuatan'] ?? '—') ?> / <?= esc($d['warna'] ?? '—') ?></td></tr>
        <tr><td class="k">No. Polisi</td><td class="s">:</td><td><?= esc($d['no_polisi'] ?? '—') ?></td></tr>
        <tr><td class="k">No. Rangka / No. Mesin</td><td class="s">:</td><td><?= esc($d['no_rangka'] ?? '—') ?> / <?= esc($d['no_mesin'] ?? '—') ?></td></tr>
        <tr><td class="k">Transmisi / Bahan Bakar</td><td class="s">:</td><td><?= esc($d['transmisi'] ?? '—') ?> / <?= esc($d['bahan_bakar'] ?? '—') ?></td></tr>
        <tr><td class="k">Kilometer</td><td class="s">:</td><td><?= number_format((int) ($d['kilometer'] ?? 0), 0, ',', '.') ?> km</td></tr>
        <tr><td class="k">Pemilik BPKB (Hub.)</td><td class="s">:</td><td><?= esc($d['nama_pemilik_bpkb'] ?? '—') ?> (<?= esc($d['hubungan_debitur'] ?? '—') ?>)</td></tr>
    </table>

    <h3>3. Verifikasi Dokumen</h3>
    <table class="kv">
        <tr><td class="k">No. BPKB / STNK / Faktur</td><td class="s">:</td><td><?= esc($d['no_bpkb'] ?? '—') ?> / <?= esc($d['no_stnk'] ?? '—') ?> / <?= esc($d['no_faktur'] ?? '—') ?></td></tr>
        <tr><td class="k">Bukti Gesek Mesin / Rangka</td><td class="s">:</td><td><?= esc($d['bukti_gesek_mesin'] ?? '—') ?> / <?= esc($d['bukti_gesek_rangka'] ?? '—') ?></td></tr>
        <tr><td class="k">Check Samsat</td><td class="s">:</td><td><?= esc($d['check_samsat'] ?? '—') ?> — <?= esc($d['hasil_pengecekan_samsat'] ?? '—') ?> (Petugas: <?= esc($d['petugas_samsat'] ?? '—') ?>)</td></tr>
    </table>

    <h3>4. Data Pembanding</h3>
    <table class="num">
        <tr><th>Faktor</th><th>Pembanding 1</th><th>Pembanding 2</th></tr>
        <tr><td>Merk / Model / Tahun</td>
            <td class="right"><?= esc(trim(($pem[1]['merk'] ?? '') . ' ' . ($pem[1]['model'] ?? '') . ' ' . ($pem[1]['tahun'] ?? ''))) ?: '—' ?></td>
            <td class="right"><?= esc(trim(($pem[2]['merk'] ?? '') . ' ' . ($pem[2]['model'] ?? '') . ' ' . ($pem[2]['tahun'] ?? ''))) ?: '—' ?></td></tr>
        <tr><td>Harga Penawaran</td><td class="right"><?= $rp($pem[1]['harga_penawaran'] ?? 0) ?></td><td class="right"><?= $rp($pem[2]['harga_penawaran'] ?? 0) ?></td></tr>
        <tr class="total"><td>Harga Taksasi</td><td class="right"><?= $rp($pem[1]['harga_taksasi'] ?? 0) ?></td><td class="right"><?= $rp($pem[2]['harga_taksasi'] ?? 0) ?></td></tr>
    </table>

    <h3>5. Scoring &amp; Taksasi</h3>
    <table class="num">
        <tr><td>Status BPKB</td><td class="right"><?= esc($d['status_bpkb'] ?? '—') ?> (skor <?= (int) ($d['skor_status_bpkb'] ?? 0) ?>)</td></tr>
        <tr><td>Jarak Tempuh</td><td class="right"><?= esc($d['jarak_tempuh_kriteria'] ?? '—') ?> (skor <?= (int) ($d['skor_jarak_tempuh'] ?? 0) ?>)</td></tr>
        <tr><td>Kondisi Body</td><td class="right"><?= esc($d['kondisi_body'] ?? '—') ?> (skor <?= (int) ($d['skor_kondisi_body'] ?? 0) ?>)</td></tr>
        <tr><td>Service Kendaraan</td><td class="right"><?= esc($d['service_kendaraan'] ?? '—') ?> (skor <?= (int) ($d['skor_service_kendaraan'] ?? 0) ?>)</td></tr>
        <tr><td>Umur Kendaraan</td><td class="right"><?= esc($d['umur_kendaraan_kriteria'] ?? '—') ?> (skor <?= (int) ($d['skor_umur_kendaraan'] ?? 0) ?>)</td></tr>
        <tr><td>Asal / Merek Kendaraan</td><td class="right"><?= esc($d['asal_merek'] ?? '—') ?> (skor <?= (int) ($d['skor_asal_merek'] ?? 0) ?>)</td></tr>
        <tr><td>Marketability</td><td class="right"><?= esc($d['marketability_kriteria'] ?? '—') ?> (skor <?= (int) ($d['skor_marketability'] ?? 0) ?>)</td></tr>
        <tr class="total"><td>Total Skor</td><td class="right"><?= (int) ($d['total_skor'] ?? 0) ?> / <?= (int) ($maxTotalSkor ?? 16) ?> — <?= esc($d['kategori_skor'] ?? '—') ?> (<?= $pct($d['persentase_skor'] ?? 0) ?>)</td></tr>
        <tr><td>Total Nilai Indikasi Pasar Awal</td><td class="right"><?= $rp($d['total_nilai_indikasi_pasar_awal'] ?? 0) ?></td></tr>
        <tr class="total"><td>Nilai Indikasi Pasar Kendaraan</td><td class="right"><?= $rp($d['nilai_indikasi_pasar_kendaraan'] ?? 0) ?></td></tr>
        <tr><td>Cash Equivalent Factor</td><td class="right"><?= number_format((float) ($d['cash_equivalent_factor'] ?? 0) * 100, 0, ',', '.') ?>%</td></tr>
        <tr class="total"><td>Nilai CEV</td><td class="right"><?= $rp($d['nilai_cev'] ?? 0) ?></td></tr>
    </table>

    <h3>6. Kesimpulan &amp; Rekomendasi</h3>
    <table class="kv">
        <tr><td class="k">Marketability</td><td class="s">:</td><td><?= esc($d['kesimpulan_marketability'] ?? '—') ?></td></tr>
        <tr><td class="k">Status Penguasaan</td><td class="s">:</td><td><?= esc($d['status_penguasaan'] ?? '—') ?></td></tr>
        <tr><td class="k">Pengikatan</td><td class="s">:</td><td><?= esc($d['pengikatan'] ?? '—') ?></td></tr>
        <tr><td class="k">Permasalahan</td><td class="s">:</td><td><?= esc($d['permasalahan'] ?? '—') ?></td></tr>
        <tr><td class="k">Lain-lain</td><td class="s">:</td><td><?= esc($d['lain_lain'] ?? '—') ?></td></tr>
        <tr><td class="k">Rekomendasi</td><td class="s">:</td><td><strong><?= esc($d['rekomendasi'] ?? '—') ?></strong> — <?= esc($d['catatan_rekomendasi'] ?? '—') ?></td></tr>
    </table>

    <h3>7. Pengikatan &amp; Asuransi</h3>
    <table class="kv">
        <tr><td class="k">No. Sertifikat Fidusia</td><td class="s">:</td><td><?= esc($d['no_sertifikat_fidusia'] ?? '—') ?> (<?= $tgl($d['tgl_fidusia'] ?? null) ?>)</td></tr>
        <tr><td class="k">Polis Asuransi</td><td class="s">:</td><td><?= esc($d['polis_asuransi'] ?? '—') ?> — <?= esc($d['jenis_asuransi'] ?? '—') ?> (s/d <?= $tgl($d['tgl_akhir_polis'] ?? null) ?>)</td></tr>
    </table>

    <h3>8. Asumsi &amp; Syarat Pembatasan</h3>
    <p style="white-space: pre-line;"><?= esc($ba['asumsi_syarat'] ?? '—') ?></p>

    <h3>9. Kesimpulan &amp; Rekomendasi (Berita Acara)</h3>
    <p style="white-space: pre-line;"><?= esc($ba['kesimpulan_rekomendasi'] ?? '—') ?></p>

    <table class="ttd">
        <tr>
            <td>Pelaksana / Analis<div class="sp"></div><strong><?= esc($ba['pelaksana_analis'] ?? '(....................)') ?></strong></td>
            <td>Mengetahui, Kepala Unit<div class="sp"></div><strong><?= esc($ba['kepala_unit'] ?? '(....................)') ?></strong></td>
        </tr>
    </table>
</body>
</html>
