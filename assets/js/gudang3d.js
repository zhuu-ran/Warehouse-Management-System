/* Gudang 3D: model rak (tiang, papan sekat, box per posisi) memakai CSS 3D tanpa library. */
(function () {
    'use strict';
    var dataEl = document.getElementById('rak-data');
    var stage = document.getElementById('stage');
    var world = document.getElementById('world');
    var info = document.getElementById('stage-info');
    if (!dataEl || !stage || !world) return;

    var raks = JSON.parse(dataEl.textContent);

    // ukuran model (px)
    var BOX = 26, GAP = 4;          // box dan jarak antar box
    var D = 58, BOXD = 42;          // kedalaman rak dan box
    var SH = 40, BOARD = 4;         // tinggi per sekat dan tebal papan
    var POST = 5;                   // tiang
    var SX = 220, SY = 160;         // jarak antar rak

    var maxSlots = 0;
    raks.forEach(function (r) { r.sl.forEach(function (s) { if (s.length > maxSlots) maxSlots = s.length; }); });
    var RW = maxSlots * BOX + (maxSlots + 1) * GAP;       // lebar rak

    var cols = Math.min(4, raks.length);
    var rows = Math.ceil(raks.length / cols);

    var state = { rz: -30, rx: 58, scale: 1 };
    state.scale = Math.max(0.5, Math.min(1, (stage.clientWidth * 0.86) / (cols * SX)));
    var initial = { rz: state.rz, rx: state.rx, scale: state.scale };

    function apply() {
        world.style.setProperty('--rz', state.rz + 'deg');
        world.style.setProperty('--rx', state.rx + 'deg');
        world.style.transform = 'rotateX(' + state.rx + 'deg) rotateZ(' + state.rz + 'deg) scale(' + state.scale + ')';
    }

    function face(cls, w, h, tf) {
        var d = document.createElement('div');
        d.className = 'face ' + cls;
        d.style.width = w + 'px';
        d.style.height = h + 'px';
        d.style.transform = tf;
        return d;
    }

    /** Balok w (x) x d (y) x h (tinggi), diletakkan di (x, y, z). */
    function box(cls, w, d, h, x, y, z) {
        var c = document.createElement('div');
        c.className = 'cube ' + cls;
        c.style.transform = 'translate3d(' + x + 'px,' + y + 'px,' + z + 'px)';
        c.appendChild(face('top', w, d, 'translateZ(' + h + 'px)'));
        c.appendChild(face('front', w, h, 'translateY(' + d + 'px) rotateX(90deg)'));
        c.appendChild(face('back', w, h, 'rotateX(90deg)'));
        c.appendChild(face('right', h, d, 'translateX(' + w + 'px) rotateY(-90deg)'));
        c.appendChild(face('left', h, d, 'rotateY(-90deg)'));
        return c;
    }

    var nodes = [];
    raks.forEach(function (r, i) {
        var col = i % cols, row = Math.floor(i / cols);
        var x0 = (col - (cols - 1) / 2) * SX - RW / 2;
        var y0 = (row - (rows - 1) / 2) * SY - D / 2;

        var floor = document.createElement('div');
        floor.className = 'floor';
        floor.style.cssText = 'width:' + (RW + 24) + 'px;height:' + (D + 24) + 'px;transform:translate3d(' + (x0 - 12) + 'px,' + (y0 - 12) + 'px,0)';
        world.appendChild(floor);

        var g = document.createElement('div');
        g.className = 'rak3d';
        g.dataset.index = i;
        g.style.transform = 'translate3d(' + x0 + 'px,' + y0 + 'px,0)';

        var n = r.sl.length;                                  // jumlah sekat
        var H = n * SH + BOARD + 6;                           // tinggi total rangka

        // 4 tiang
        [[0, 0], [RW - POST, 0], [0, D - POST], [RW - POST, D - POST]].forEach(function (p) {
            g.appendChild(box('post', POST, POST, H, p[0], p[1], 0));
        });

        r.sl.forEach(function (slots, s) {
            var zBoard = s * SH + 6;
            g.appendChild(box('board', RW, D, BOARD, 0, 0, zBoard));
            var rowW = slots.length * BOX + (slots.length + 1) * GAP;
            var off = (RW - rowW) / 2;
            slots.forEach(function (filled, j) {
                if (!filled) return;
                var bx = off + GAP + j * (BOX + GAP);
                g.appendChild(box('item', BOX, BOXD, BOX, bx, (D - BOXD) / 2, zBoard + BOARD));
            });
        });

        var label = document.createElement('div');
        label.className = 'label';
        label.textContent = r.nama;
        label.style.transform = 'translate3d(' + (RW / 2) + 'px,' + (D / 2) + 'px,' + (H + 8) + 'px) rotateZ(calc(var(--rz) * -1)) rotateX(calc(var(--rx) * -1)) translate(-50%, -100%)';
        g.appendChild(label);

        world.appendChild(g);
        nodes.push(g);
    });
    apply();

    /* ---------- Putar dengan seret ---------- */
    var drag = null, moved = false;
    stage.addEventListener('pointerdown', function (e) {
        drag = { x: e.clientX, y: e.clientY, rz: state.rz, rx: state.rx };
        moved = false;
        stage.classList.add('drag');
    });
    window.addEventListener('pointermove', function (e) {
        if (!drag) return;
        var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
        if (Math.abs(dx) + Math.abs(dy) > 5) moved = true;
        state.rz = drag.rz + dx * 0.4;
        state.rx = Math.max(30, Math.min(80, drag.rx - dy * 0.3));
        apply();
    });
    window.addEventListener('pointerup', function () { drag = null; stage.classList.remove('drag'); });

    stage.addEventListener('wheel', function (e) {
        e.preventDefault();
        zoom(e.deltaY < 0 ? 1 : -1);
    }, { passive: false });

    function zoom(dir) {
        state.scale = Math.max(0.4, Math.min(2, state.scale + dir * 0.12));
        apply();
    }
    document.querySelectorAll('[data-zoom]').forEach(function (b) {
        b.addEventListener('click', function () { zoom(parseInt(b.getAttribute('data-zoom'), 10)); });
    });
    var reset = document.querySelector('[data-reset]');
    if (reset) reset.addEventListener('click', function () {
        state.rz = initial.rz; state.rx = initial.rx; state.scale = initial.scale; apply();
    });

    /* ---------- Pilih rak ---------- */
    function line(parent, k, v) {
        var d = document.createElement('div');
        d.className = 'feed-row';
        var a = document.createElement('span'); a.className = 'muted'; a.textContent = k;
        var b = document.createElement('strong'); b.textContent = v;
        d.appendChild(a); d.appendChild(b); parent.appendChild(d);
    }
    stage.addEventListener('click', function (e) {
        if (moved) return;
        var g = e.target.closest('.rak3d');
        nodes.forEach(function (n) { n.classList.remove('sel'); });
        if (!g) return;
        g.classList.add('sel');
        var r = raks[parseInt(g.dataset.index, 10)];
        info.textContent = '';
        var h = document.createElement('h3'); h.textContent = r.nama; info.appendChild(h);
        line(info, 'Klasifikasi', r.klasifikasi || '-');
        line(info, 'Isi rak', r.barang || 'Kosong');
        line(info, 'Terisi', r.terisi + ' / ' + r.total + ' box');
        line(info, 'Posisi kosong', r.kosong || (r.total ? 'Rak penuh' : '-'));
        var a = document.createElement('a');
        a.className = 'btn btn-sm btn-soft'; a.style.marginTop = '10px';
        a.href = stage.getAttribute('data-peta-url');
        a.textContent = 'Buka peta rak';
        info.appendChild(a);
    });
})();
