// test trend grafigi (saf svg, kutuphane yok).
// window.__TRENDS__ -> { kod: { name, unit, points:[{v,status,low,high,date}] } }
// secilen testi zaman icinde ciziyor: yesil normal-aralik bandi + cizgi + durum renkli noktalar.
(function () {
    var DATA = window.__TRENDS__ || {};
    var T = window.tjs || function (s) { return s; };

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    var NS = 'http://www.w3.org/2000/svg';
    function el(name, attrs) {
        var n = document.createElementNS(NS, name);
        if (attrs) for (var k in attrs) n.setAttribute(k, attrs[k]);
        return n;
    }

    // 2026-06-08 12:30:00 -> 08.06.26
    function shortDate(s) {
        var d = new Date((s || '').replace(' ', 'T'));
        if (isNaN(d)) return s;
        var p = function (x) { return (x < 10 ? '0' : '') + x; };
        return p(d.getDate()) + '.' + p(d.getMonth() + 1) + '.' + String(d.getFullYear()).slice(2);
    }
    function fmt(v) {
        return (Math.round(v * 100) / 100).toString();
    }
    function statusLabel(st) {
        if (st === 'LOW')    return T('Düşük');
        if (st === 'HIGH')   return T('Yüksek');
        if (st === 'NORMAL') return T('Normal');
        return T('Bilinmiyor');
    }

    function render(host, tip, series) {
        var old = host.querySelector('svg');
        if (old) old.remove();
        tip.classList.remove('shown');
        var pts = series.points || [];
        if (pts.length < 2) return;

        var W = 640, H = 280;
        var mL = 46, mR = 16, mT = 16, mB = 36;
        var x0 = mL, x1 = W - mR, y0 = mT, y1 = H - mB;

        // Bant için en güncel referansı kullan (varsa).
        var last = pts[pts.length - 1];
        var bandLow = last.low, bandHigh = last.high;

        var vals = pts.map(function (p) { return p.v; });
        var lo = Math.min.apply(null, vals), hi = Math.max.apply(null, vals);
        if (bandLow  != null) { lo = Math.min(lo, bandLow);  hi = Math.max(hi, bandLow); }
        if (bandHigh != null) { lo = Math.min(lo, bandHigh); hi = Math.max(hi, bandHigh); }
        if (hi <= lo) hi = lo + 1;
        var span = hi - lo;
        lo -= span * 0.1; hi += span * 0.1; span = hi - lo;

        var fx = function (i) { return x0 + (pts.length === 1 ? 0.5 : i / (pts.length - 1)) * (x1 - x0); };
        var fy = function (v) { return y0 + (1 - (v - lo) / span) * (y1 - y0); };

        var svg = el('svg', {
            viewBox: '0 0 ' + W + ' ' + H, width: '100%', height: 'auto',
            'class': 'trend-svg', role: 'img'
        });

        // Yatay ızgara + Y etiketleri (alt / orta / üst).
        [lo, (lo + hi) / 2, hi].forEach(function (v) {
            var y = fy(v);
            svg.appendChild(el('line', {
                x1: x0, y1: y, x2: x1, y2: y, 'class': 'trend-grid'
            }));
            var tx = el('text', { x: x0 - 8, y: y + 3, 'class': 'trend-axis-label', 'text-anchor': 'end' });
            tx.textContent = fmt(v);
            svg.appendChild(tx);
        });

        // Normal aralık bandı.
        if (bandLow != null && bandHigh != null && bandHigh > bandLow) {
            var yb = fy(bandHigh);
            svg.appendChild(el('rect', {
                x: x0, y: yb, width: x1 - x0, height: fy(bandLow) - yb, 'class': 'trend-band'
            }));
        }

        // Çizgi.
        var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + fx(i) + ' ' + fy(p.v); }).join(' ');
        svg.appendChild(el('path', { d: d, 'class': 'trend-line', fill: 'none' }));

        // X ekseni etiketleri (ilk / orta / son) ve noktalar.
        var showIdx = pts.length <= 6
            ? pts.map(function (_, i) { return i; })
            : [0, Math.floor((pts.length - 1) / 2), pts.length - 1];

        pts.forEach(function (p, i) {
            if (showIdx.indexOf(i) !== -1) {
                var xt = el('text', {
                    x: fx(i), y: y1 + 20, 'class': 'trend-axis-label', 'text-anchor': 'middle'
                });
                xt.textContent = shortDate(p.date);
                svg.appendChild(xt);
            }

            var dot = el('circle', {
                cx: fx(i), cy: fy(p.v), r: 4.5,
                'class': 'trend-dot pin-' + (p.status || '').toLowerCase(),
                tabindex: '0'
            });
            var title = fmt(p.v) + (series.unit ? ' ' + series.unit : '')
                + ' · ' + statusLabel(p.status) + ' · ' + shortDate(p.date);
            dot.appendChild(el('title', {})).textContent = title;

            // HTML tooltip (daha okunaklı).
            function show() {
                tip.innerHTML = '<strong>' + fmt(p.v) + (series.unit ? ' ' + escapeHtml(series.unit) : '')
                    + '</strong><span class="tt-' + (p.status || '').toLowerCase() + '"> · '
                    + escapeHtml(statusLabel(p.status)) + '</span><br><span class="muted">'
                    + escapeHtml(shortDate(p.date)) + '</span>';
                tip.style.left = (fx(i) / W * 100) + '%';
                tip.style.top = (fy(p.v) / H * 100) + '%';
                tip.classList.add('shown');
            }
            function hide() { tip.classList.remove('shown'); }
            dot.addEventListener('mouseenter', show);
            dot.addEventListener('mouseleave', hide);
            dot.addEventListener('focus', show);
            dot.addEventListener('blur', hide);

            svg.appendChild(dot);
        });

        host.appendChild(svg);
    }

    function escapeHtml(s) {
        return (s == null ? '' : String(s)).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    ready(function () {
        var sel  = document.getElementById('trend-select');
        var host = document.getElementById('trend-chart');
        if (!sel || !host) return;

        var tip = document.createElement('div');
        tip.className = 'trend-tooltip';
        host.appendChild(tip);

        function draw() {
            var s = DATA[sel.value];
            if (s) render(host, tip, s);
        }
        sel.addEventListener('change', draw);
        draw();
    });
})();
