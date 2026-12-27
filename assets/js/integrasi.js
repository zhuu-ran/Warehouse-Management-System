/* Halaman integrasi RFID: uji kirim scan ke api/scan.php. */
(function () {
    'use strict';
    var form = document.getElementById('api-test');
    if (!form) return;
    var out = document.getElementById('api-result');
    var base = (window.WMS && window.WMS.base) || '';

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var body = new URLSearchParams();
        body.set('kode_tag', document.getElementById('t-tag').value.trim());
        body.set('id_scanner', document.getElementById('t-scanner').value);
        body.set('arah', 'masuk');
        out.hidden = false;
        out.textContent = 'Mengirim…';
        fetch(base + '/api/scan.php', {
            method: 'POST',
            headers: { 'X-API-Key': document.getElementById('api-key').value, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
            .then(function (res) { return res.text().then(function (t) { return 'HTTP ' + res.status + '\n' + t; }); })
            .then(function (t) { out.textContent = t; })
            .catch(function (err) { out.textContent = 'Gagal: ' + err.message; });
    });
})();
