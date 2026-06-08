// rapor sayfasi animasyonlari: donut'u doldurma, saglik skoru barini buyutme,
// deger pinlerini oturtma ve ai metnini daktilo efektiyle yazma.
(function () {
    const CIRC = 2 * Math.PI * 50;
    const animOff = () => document.documentElement.classList.contains('no-anim');

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    function setDash(s) {
        const dash = parseFloat(s.dataset.dash || '0');
        s.setAttribute('stroke-dasharray', dash + ' ' + (CIRC - dash));
    }

    function initDonut() {
        const segments = document.querySelectorAll('.donut-segment');
        if (!segments.length) return;
        if (animOff()) { segments.forEach(setDash); return; }
        segments.forEach((s) => s.setAttribute('stroke-dasharray', '0 ' + CIRC));
        requestAnimationFrame(() => requestAnimationFrame(() => segments.forEach(setDash)));
    }

    function initScoreBar() {
        const bar = document.querySelector('.value-bar-range[data-score]');
        if (!bar) return;
        const score = Math.max(0, Math.min(100, parseFloat(bar.dataset.score || '0')));
        if (animOff()) { bar.style.width = score + '%'; return; }
        requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.width = score + '%'; }));
    }

    function initValueBars() {
        const pins = document.querySelectorAll('.value-bar-pin');
        if (!pins.length) return;
        if (animOff()) { pins.forEach((p) => p.classList.add('shown')); return; }
        if ('IntersectionObserver' in window) {
            const obs = new IntersectionObserver((entries) => {
                entries.forEach((entry, i) => {
                    if (entry.isIntersecting) {
                        setTimeout(() => entry.target.classList.add('shown'), i * 45);
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            pins.forEach((p) => obs.observe(p));
        } else {
            setTimeout(() => pins.forEach((p) => p.classList.add('shown')), 200);
        }
    }

    function typeText(el, text, speed) {
        speed = speed || 8;
        let i = 0;
        el.classList.add('typing');
        (function tick() {
            if (i >= text.length) { el.classList.remove('typing'); return; }
            const chunk = text.substr(i, 3);
            i += chunk.length;
            el.appendChild(document.createTextNode(chunk));
            setTimeout(tick, speed);
        })();
    }

    function initTyping() {
        const els = document.querySelectorAll('.type-on-load');
        if (!els.length || animOff()) return;
        els.forEach((el) => {
            const text = el.textContent;
            el.textContent = '';
            setTimeout(() => typeText(el, text, 6), 450);
        });
    }

    ready(() => {
        initDonut();
        initScoreBar();
        initValueBars();
        initTyping();
    });
})();
