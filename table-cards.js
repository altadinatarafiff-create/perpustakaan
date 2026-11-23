/* Salin judul kolom ke setiap sel supaya tabel bisa tampil sebagai
   kartu di layar ponsel. Tabel yang sudah punya data-label dilewati. */
(function () {
    function beriLabelTabel() {
        var semuaTabel = document.querySelectorAll('table');
        for (var t = 0; t < semuaTabel.length; t++) {
            var tabel = semuaTabel[t];
            var kepala = tabel.querySelectorAll('thead th');
            if (!kepala.length) continue;

            var judul = [];
            for (var h = 0; h < kepala.length; h++) {
                judul.push((kepala[h].textContent || '').trim());
            }

            var baris = tabel.querySelectorAll('tbody tr');
            for (var b = 0; b < baris.length; b++) {
                var sel = baris[b].children;
                for (var s = 0; s < sel.length; s++) {
                    var td = sel[s];
                    if (td.tagName !== 'TD') continue;
                    if (td.hasAttribute('data-label')) continue;
                    if (td.hasAttribute('colspan')) continue;
                    if (!judul[s]) continue;
                    td.setAttribute('data-label', judul[s]);
                }
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', beriLabelTabel, { once: true });
    } else {
        beriLabelTabel();
    }
})();
