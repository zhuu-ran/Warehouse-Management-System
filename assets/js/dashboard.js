/* Dashboard admin: log scan diperbarui otomatis tiap 5 detik. */
(function () {
    'use strict';
    var feed = document.getElementById('scan-feed');
    var today = document.getElementById('scan-today');
    if (!feed) return;

    var lastId = null;
    var ready = false;
    var base = (window.WMS && window.WMS.base) || '';

    function row(r, fresh) {
        var wrap = document.createElement('div');
        wrap.className = 'feed-row' + (fresh ? ' fresh' : '');
        var left = document.createElement('div');
        var strong = document.createElement('strong');
        strong.textContent = r.tag;
        var small = document.createElement('small');
        small.textContent = r.scanner + (r.arah ? ' · ' + r.arah : '');
        left.appendChild(strong);
        left.appendChild(small);
        var time = document.createElement('span');
        time.textContent = r.waktu.slice(0, 5);
        wrap.appendChild(left);
        wrap.appendChild(time);
        return wrap;
    }

    function poll() {
        if (document.hidden) return;
        fetch(base + '/api/latest_scans.php', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) return;
                var newest = data.rows.length ? data.rows[0].id : null;
                if (!ready) { ready = true; lastId = newest; return; }   // data awal sudah dirender server
                if (newest === lastId) return;
                var prev = lastId || 0;
                lastId = newest;
                feed.textContent = '';
                data.rows.forEach(function (r) { feed.appendChild(row(r, r.id > prev)); });
                if (today) { today.setAttribute('data-count', data.today); today.textContent = data.today.toLocaleString('id-ID'); }
            })
            .catch(function () {});
    }

    poll();
    setInterval(poll, 5000);
})();
