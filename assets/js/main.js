// her sayfada calisan global js: loading ekranini gizleme, navbar+mobil menu,
// animasyon ac/kapat, scroll reveal, sayaclar, ripple, toast/modal,
// kopyala (data-copy), smooth scroll ve form submit loading.
(function () {
    const root = document.documentElement;
    const animOff = () => root.classList.contains('no-anim');

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    // animasyon ac/kapat
    const ANIM_KEY = 'tsa_anim';
    const prefersReduced = () =>
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function readAnimPref() {
        const saved = localStorage.getItem(ANIM_KEY);
        if (saved === '1') return true;
        if (saved === '0') return false;
        return !prefersReduced();
    }
    function updateToggleUI(on) {
        const btn = document.querySelector('.anim-toggle');
        if (!btn) return;
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        btn.title = on ? tjs('Animasyonları kapat') : tjs('Animasyonları aç');
    }
    function setAnim(on) {
        root.classList.toggle('no-anim', !on);
        localStorage.setItem(ANIM_KEY, on ? '1' : '0');
        updateToggleUI(on);
    }
    const initOn = readAnimPref();
    root.classList.toggle('no-anim', !initOn);

    function bindToggle() {
        const btn = document.querySelector('.anim-toggle');
        if (!btn) return;
        updateToggleUI(initOn);
        btn.addEventListener('click', () => setAnim(root.classList.contains('no-anim')));
    }

    // acilis loading ekrani
    function hideLoader() {
        const el = document.getElementById('loading-screen');
        if (!el) return;
        const go = () => { el.classList.add('hidden'); setTimeout(() => el.remove(), 600); };
        if (animOff()) { el.remove(); return; }
        // birazcik gorunsun sonra kaybolsun
        setTimeout(go, 350);
    }

    // navbar: scroll'da koyulasma + mobil hamburger menu
    function initNav() {
        const nav = document.getElementById('site-nav');
        if (nav) {
            const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 8);
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }
        const toggle = document.getElementById('nav-toggle');
        const links  = document.getElementById('nav-links');
        if (toggle && links) {
            toggle.addEventListener('click', () => {
                const open = links.classList.toggle('open');
                toggle.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            // linke tiklayinca menuyu kapat
            links.querySelectorAll('a').forEach((a) =>
                a.addEventListener('click', () => {
                    links.classList.remove('open');
                    toggle.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                })
            );
        }
    }

    // scroll edince elemanlari getir (.reveal -> .visible)
    function initReveal() {
        const els = document.querySelectorAll('.reveal');
        if (!els.length) return;
        if (animOff() || !('IntersectionObserver' in window)) {
            els.forEach((el) => el.classList.add('visible'));
            return;
        }
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    setTimeout(() => entry.target.classList.add('visible'), (i % 6) * 70);
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        els.forEach((el) => obs.observe(el));
    }

    // sayac animasyonu ([data-count])
    function animateCounter(el, target, duration) {
        duration = duration || 900;
        const startTime = performance.now();
        el.textContent = '0';
        (function frame(now) {
            const t = Math.min(1, (now - startTime) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = String(Math.round(target * eased));
            if (t < 1) requestAnimationFrame(frame);
        })(startTime);
    }
    function initCounters() {
        document.querySelectorAll('[data-count]').forEach((el) => {
            const target = parseInt(el.dataset.count, 10);
            if (isNaN(target)) return;
            if (animOff()) { el.textContent = String(target); return; }
            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver((entries) => {
                    entries.forEach((e) => {
                        if (e.isIntersecting) { animateCounter(el, target); obs.unobserve(el); }
                    });
                }, { threshold: 0.4 });
                obs.observe(el);
            } else { animateCounter(el, target); }
        });
    }

    // butona tiklayinca dalga efekti
    function initRipple() {
        document.addEventListener('click', (e) => {
            if (animOff()) return;
            const btn = e.target.closest('button, .btn');
            if (!btn || btn.classList.contains('anim-toggle') || btn.disabled) return;
            const rect = btn.getBoundingClientRect();
            const r = document.createElement('span');
            r.className = 'ripple';
            r.style.left = (e.clientX - rect.left) + 'px';
            r.style.top  = (e.clientY - rect.top)  + 'px';
            btn.appendChild(r);
            setTimeout(() => r.remove(), 700);
        });
    }

    // kucuk bildirim (toast)
    function toast(msg, type) {
        type = type || 'info';
        let c = document.querySelector('.toast-container');
        if (!c) { c = document.createElement('div'); c.className = 'toast-container';
            c.setAttribute('aria-live', 'polite'); document.body.appendChild(c); }
        const t = document.createElement('div');
        t.className = 'toast toast-' + type;
        t.textContent = msg;
        c.appendChild(t);
        setTimeout(() => t.classList.add('out'), 2900);
        setTimeout(() => t.remove(), 3300);
    }
    window.toast = toast;

    function urlFlagToasts() {
        const p = new URLSearchParams(location.search);
        let shown = false;
        if (p.get('saved')       === '1') { toast(tjs('Rapor başarıyla kaydedildi'), 'ok');  shown = true; }
        if (p.get('regenerated') === '1') { toast(tjs('Açıklama yeniden üretildi'), 'ok');   shown = true; }
        if (shown && history.replaceState) {
            ['saved', 'regenerated'].forEach((k) => p.delete(k));
            const qs = p.toString();
            history.replaceState({}, '', location.pathname + (qs ? '?' + qs : ''));
        }
    }

    // modal (data-modal-open="#id" / data-modal-close)
    function openModal(el) { el.classList.add('open'); document.body.style.overflow = 'hidden';
        const f = el.querySelector('input, button, [tabindex]'); if (f) setTimeout(() => f.focus(), 60); }
    function closeModal(el) { el.classList.remove('open'); document.body.style.overflow = ''; }
    window.modal = { open: (sel) => { const e = document.querySelector(sel); if (e) openModal(e); },
                     close: (sel) => { const e = document.querySelector(sel); if (e) closeModal(e); } };
    function initModals() {
        document.querySelectorAll('[data-modal-open]').forEach((trigger) =>
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                const m = document.querySelector(trigger.getAttribute('data-modal-open'));
                if (m) openModal(m);
            })
        );
        document.querySelectorAll('.modal-overlay').forEach((overlay) => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay || e.target.closest('[data-modal-close]')) closeModal(overlay);
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape')
                document.querySelectorAll('.modal-overlay.open').forEach(closeModal);
        });
    }

    // panoya kopyala (data-copy="#kaynak")
    function initCopy() {
        document.querySelectorAll('[data-copy]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const src = document.querySelector(btn.getAttribute('data-copy'));
                if (!src) return;
                const text = src.innerText || src.textContent || '';
                try {
                    if (navigator.clipboard) await navigator.clipboard.writeText(text);
                    else { const ta = document.createElement('textarea'); ta.value = text;
                        document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove(); }
                    const old = btn.textContent;
                    btn.classList.add('copied'); btn.textContent = tjs('✓ Kopyalandı');
                    toast(tjs('Panoya kopyalandı'), 'ok');
                    setTimeout(() => { btn.classList.remove('copied'); btn.textContent = old; }, 1800);
                } catch (_) { toast(tjs('Kopyalanamadı'), 'err'); }
            });
        });
    }

    // sayfa ici # linklerinde yumusak kaydirma
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach((a) => {
            a.addEventListener('click', (e) => {
                const target = document.querySelector(a.getAttribute('href'));
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({ behavior: animOff() ? 'auto' : 'smooth', block: 'start' });
            });
        });
    }

    // form gonderilince butonu loading yap
    function initFormLoading() {
        document.querySelectorAll('form[method=post]').forEach((form) => {
            form.addEventListener('submit', () => {
                const btn = form.querySelector('button[type=submit]');
                if (btn && !btn.classList.contains('loading')) {
                    btn.classList.add('loading'); btn.disabled = true;
                }
            });
        });
    }

    window.addEventListener('load', hideLoader);
    // yedek: load tetiklenmezse de gizle
    setTimeout(hideLoader, 2500);

    ready(() => {
        bindToggle();
        initNav();
        initReveal();
        initCounters();
        initRipple();
        urlFlagToasts();
        initModals();
        initCopy();
        initSmoothScroll();
        initFormLoading();
    });
})();
