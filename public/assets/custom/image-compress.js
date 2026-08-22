/**
 * Kompresi gambar di sisi klien sebelum upload.
 *
 * Pakai: <input type="file" data-compress data-max-kb="2048" data-target-kb="1024" data-max-dimension="1600">
 * Status hasil kompresi ditulis ke elemen [data-compress-status] terdekat dalam form yang sama.
 *
 * PDF dilewati (tidak bisa dikompres di browser) dan hanya divalidasi ukurannya.
 * Bila canvas.toBlob / DataTransfer tidak tersedia, file asli dibiarkan apa adanya —
 * server tetap memvalidasi ukuran lewat rule max_size.
 */
(function () {
    'use strict';

    var didukung = typeof HTMLCanvasElement !== 'undefined'
        && typeof HTMLCanvasElement.prototype.toBlob === 'function'
        && typeof DataTransfer === 'function';

    function fmtSize(bytes) {
        return bytes >= 1048576
            ? (bytes / 1048576).toFixed(1) + ' MB'
            : (bytes / 1024).toFixed(0) + ' KB';
    }

    function statusEl(input) {
        var form = input.closest('form');
        return form ? form.querySelector('[data-compress-status]') : null;
    }

    function setStatus(input, text, isError) {
        var el = statusEl(input);
        if (!el) return;
        el.textContent = text;
        el.classList.toggle('text-red-600', !!isError);
        el.classList.toggle('text-primary-600', !isError);
    }

    function setSubmitDisabled(input, disabled) {
        var form = input.closest('form');
        if (!form) return;
        form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = disabled; });
    }

    // Gambar ulang ke canvas dengan sisi terpanjang dibatasi maxDim.
    function gambarKeCanvas(bitmapAtauImg, maxDim) {
        var w = bitmapAtauImg.width;
        var h = bitmapAtauImg.height;
        var skala = Math.min(1, maxDim / Math.max(w, h));
        var canvas = document.createElement('canvas');
        canvas.width  = Math.round(w * skala);
        canvas.height = Math.round(h * skala);
        canvas.getContext('2d').drawImage(bitmapAtauImg, 0, 0, canvas.width, canvas.height);
        return canvas;
    }

    function muatGambar(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload  = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Gambar tidak bisa dibaca.')); };
            img.src = url;
        });
    }

    function toBlob(canvas, quality) {
        return new Promise(function (resolve) {
            canvas.toBlob(function (blob) { resolve(blob); }, 'image/jpeg', quality);
        });
    }

    // Turunkan quality bertahap sampai hasil <= targetBytes (atau quality minimum tercapai).
    async function kompres(canvas, targetBytes) {
        var hasil = null;
        for (var q = 0.85; q >= 0.5; q -= 0.1) {
            hasil = await toBlob(canvas, q);
            if (!hasil) return null;
            if (hasil.size <= targetBytes) break;
        }
        return hasil;
    }

    function gantiFile(input, blob, namaAsli) {
        var nama = namaAsli.replace(/\.[^.]+$/, '') + '.jpg';
        var dt   = new DataTransfer();
        dt.items.add(new File([blob], nama, { type: 'image/jpeg', lastModified: Date.now() }));
        input.files = dt.files;
    }

    async function tangani(input) {
        var file = input.files && input.files[0];
        if (!file) { setStatus(input, ''); return; }

        var maxBytes    = (parseInt(input.dataset.maxKb, 10) || 2048) * 1024;
        var targetBytes = (parseInt(input.dataset.targetKb, 10) || 1024) * 1024;
        var maxDim      = parseInt(input.dataset.maxDimension, 10) || 1600;

        // Non-gambar (PDF): tidak bisa dikompres, cukup validasi ukuran.
        if (!/^image\//.test(file.type)) {
            if (file.size > maxBytes) {
                setStatus(input, 'File ' + fmtSize(file.size) + ' melebihi batas ' + fmtSize(maxBytes) + '. PDF tidak bisa dikompres otomatis.', true);
                input.value = '';
            } else {
                setStatus(input, fmtSize(file.size));
            }
            return;
        }

        if (!didukung) { setStatus(input, fmtSize(file.size)); return; }

        setSubmitDisabled(input, true);
        setStatus(input, 'Mengompres…');
        try {
            var img    = await muatGambar(file);
            var canvas = gambarKeCanvas(img, maxDim);
            var blob   = await kompres(canvas, targetBytes);

            if (blob && blob.size < file.size) {
                gantiFile(input, blob, file.name);
                setStatus(input, fmtSize(file.size) + ' → ' + fmtSize(blob.size));
            } else {
                setStatus(input, fmtSize(file.size));
            }
        } catch (err) {
            // Gagal kompres bukan alasan menggagalkan upload — biarkan file asli.
            setStatus(input, fmtSize(file.size));
        } finally {
            setSubmitDisabled(input, false);
        }

        var akhir = input.files[0];
        if (akhir && akhir.size > maxBytes) {
            setStatus(input, 'Ukuran ' + fmtSize(akhir.size) + ' masih melebihi batas ' + fmtSize(maxBytes) + '. Pilih file lain.', true);
            input.value = '';
        }
    }

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (input.matches && input.matches('input[type="file"][data-compress]')) tangani(input);
    });

    // Jaring pengaman: cegah submit bila file masih melebihi batas.
    document.addEventListener('submit', function (e) {
        var input = e.target.querySelector('input[type="file"][data-compress]');
        if (!input || !input.files || !input.files[0]) return;
        var maxBytes = (parseInt(input.dataset.maxKb, 10) || 2048) * 1024;
        if (input.files[0].size > maxBytes) {
            e.preventDefault();
            setStatus(input, 'Ukuran file melebihi batas ' + fmtSize(maxBytes) + '.', true);
        }
    });
})();
