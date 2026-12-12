<?php

if (! function_exists('terbilang')) {
    /** Ubah angka non-negatif menjadi kata bilangan Bahasa Indonesia (mis. 300000000 -> "tiga ratus juta"). */
    function terbilang(int $angka): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh',
            'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas', 'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'];

        if ($angka < 0) {
            return 'minus ' . terbilang(-$angka);
        }
        if ($angka < 20) {
            return trim($satuan[$angka]);
        }
        if ($angka < 100) {
            $sisa = $angka % 10;
            return trim(terbilang((int) ($angka / 10)) . ' puluh' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        if ($angka < 200) {
            return trim('seratus' . ($angka - 100 > 0 ? ' ' . terbilang($angka - 100) : ''));
        }
        if ($angka < 1000) {
            $sisa = $angka % 100;
            return trim(terbilang((int) ($angka / 100)) . ' ratus' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        if ($angka < 2000) {
            $sisa = $angka - 1000;
            return trim('seribu' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        if ($angka < 1000000) {
            $sisa = $angka % 1000;
            return trim(terbilang((int) ($angka / 1000)) . ' ribu' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        if ($angka < 1000000000) {
            $sisa = $angka % 1000000;
            return trim(terbilang((int) ($angka / 1000000)) . ' juta' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        if ($angka < 1000000000000) {
            $sisa = $angka % 1000000000;
            return trim(terbilang((int) ($angka / 1000000000)) . ' miliar' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
        }
        $sisa = $angka % 1000000000000;
        return trim(terbilang((int) ($angka / 1000000000000)) . ' triliun' . ($sisa > 0 ? ' ' . terbilang($sisa) : ''));
    }
}

if (! function_exists('terbilang_rupiah')) {
    /** "Tiga ratus juta rupiah" dengan huruf awal kapital. */
    function terbilang_rupiah(int $angka): string
    {
        $kata = terbilang($angka) . ' rupiah';
        return ucfirst($kata);
    }
}
