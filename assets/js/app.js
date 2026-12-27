/* WMS — interaksi umum: sidebar akordeon, hitung angka, toast, dialog konfirmasi. */
(function () {
    'use strict';

    var root = document.documentElement;
    var store = {
        get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } },
        set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    };

    /* ---------- Sidebar: grup buka-tutup (keadaan diingat) ---------- */
    var groups = Array.prototype.slice.call(document.querySelectorAll('.nav-group'));
    var saved = {};
    try { saved = JSON.parse(store.get('wms.groups', '{}')) || {}; } catch (e) { saved = {}; }

    function setGroup(g, open) {
        g.classList.toggle('open', open);
        var head = g.querySelector('.nav-group-head');
        if (head) head.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    groups.forEach(function (g) {
        var key = g.getAttribute('data-group');
        // Grup berisi halaman aktif selalu terbuka; lainnya mengikuti pilihan terakhir (default tertutup).
        if (!g.classList.contains('has-active')) setGroup(g, saved[key] === true);
        var head = g.querySelector('.nav-group-head');
        if (head) head.addEventListener('click', function () {
            var open = !g.classList.contains('open');
            setGroup(g, open);
            saved[key] = open;
            store.set('wms.groups', JSON.stringify(saved));
        });
    });

    /* ---------- Sidebar: mode ikon (desktop) & drawer (mobile) ---------- */
    var miniBtn = document.querySelector('[data-sidebar-mini]');
    if (miniBtn) miniBtn.addEventListener('click', function () {
        var mini = root.classList.toggle('mini');
        store.set('wms.mini', mini ? '1' : '0');
    });
    var openBtn = document.querySelector('[data-sidebar-open]');
    if (openBtn) openBtn.addEventListener('click', function () { document.body.classList.add('sidebar-open'); });
    var scrim = document.querySelector('[data-sidebar-close]');
    if (scrim) scrim.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.body.classList.remove('sidebar-open');
    });

    /* ---------- Hitung angka naik ---------- */
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function countUp(el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        var fmt = function (n) { return n.toLocaleString('id-ID'); };
        if (reduce || target === 0) { el.textContent = fmt(target); return; }
        var start = null, dur = 900;
        function step(ts) {
            if (start === null) start = ts;
            var p = Math.min(1, (ts - start) / dur);
            el.textContent = fmt(Math.round(target * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }
    window.WMS = window.WMS || {};
    window.WMS.countUp = countUp;
    document.querySelectorAll('[data-count]').forEach(countUp);

    /* ---------- Toast otomatis hilang ---------- */
    document.querySelectorAll('.toast').forEach(function (t) {
        setTimeout(function () {
            t.classList.add('hide');
            setTimeout(function () { t.remove(); }, 450);
        }, 4500);
    });

    /* ---------- Dialog konfirmasi (pengganti confirm()) ---------- */
    var modal = document.getElementById('confirm-modal');
    var approved = new WeakSet();

    function ask(message) {
        return new Promise(function (resolve) {
            if (!modal) { resolve(window.confirm(message)); return; }
            var okBtn = modal.querySelector('[data-modal-ok]');
            var noBtn = modal.querySelector('[data-modal-cancel]');
            modal.querySelector('#confirm-text').textContent = message;
            modal.hidden = false;
            okBtn.focus();
            function close(result) {
                modal.hidden = true;
                okBtn.removeEventListener('click', onOk);
                noBtn.removeEventListener('click', onNo);
                modal.removeEventListener('click', onBackdrop);
                document.removeEventListener('keydown', onKey);
                resolve(result);
            }
            function onOk() { close(true); }
            function onNo() { close(false); }
            function onBackdrop(e) { if (e.target === modal) close(false); }
            function onKey(e) { if (e.key === 'Escape') close(false); }
            okBtn.addEventListener('click', onOk);
            noBtn.addEventListener('click', onNo);
            modal.addEventListener('click', onBackdrop);
            document.addEventListener('keydown', onKey);
        });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (approved.has(form)) { approved.delete(form); return; }
        var msg = form.getAttribute('data-confirm') || (e.submitter && e.submitter.getAttribute('data-confirm-submit'));
        if (!msg) return;
        e.preventDefault();
        var submitter = e.submitter;
        ask(msg).then(function (ok) {
            if (!ok) return;
            approved.add(form);
            if (form.requestSubmit) form.requestSubmit(submitter || undefined); else form.submit();
        });
    });

    /* ---------- Stock opname: selisih langsung & isi otomatis ---------- */
    var opname = document.getElementById('opname-table');
    if (opname) {
        var recalc = function (row) {
            var input = row.querySelector('input');
            var out = row.querySelector('.selisih');
            if (!input || !out) return;
            if (input.value === '') { out.textContent = '-'; out.style.color = ''; return; }
            var diff = parseInt(input.value, 10) - parseInt(row.getAttribute('data-sistem'), 10);
            out.textContent = (diff > 0 ? '+' : '') + diff;
            out.style.color = diff === 0 ? '' : (diff < 0 ? '#9A2F2F' : '#3F6B3A');
        };
        opname.addEventListener('input', function (e) { if (e.target.tagName === 'INPUT') recalc(e.target.closest('tr')); });
        var fill = document.getElementById('fill-system');
        if (fill) fill.addEventListener('click', function () {
            opname.querySelectorAll('tbody tr').forEach(function (row) {
                var input = row.querySelector('input');
                if (input) { input.value = row.getAttribute('data-sistem'); recalc(row); }
            });
        });
        opname.querySelectorAll('tbody tr').forEach(recalc);
    }
})();
