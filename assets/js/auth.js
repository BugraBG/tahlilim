// giris/kayit sayfasi: parola goster-gizle, parola gucu cubugu,
// parola tekrar eslesme kontrolu ve login'deki hizli demo butonu.
(function () {
    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    function wrapOf(input) {
        let wrap = input.closest('.input-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.className = 'input-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
        }
        return wrap;
    }
    function fieldOf(input) { return input.closest('.field') || input.parentNode; }

    // parolayi goster/gizle dugmesi
    function addPasswordToggle(input) {
        const wrap = wrapOf(input);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'password-toggle';
        btn.setAttribute('aria-label', tjs('Parolayı göster'));
        btn.innerHTML = '<span class="show-icon">👁</span>' +
                        '<span class="hide-icon" style="display:none">🙈</span>';
        wrap.appendChild(btn);
        btn.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.querySelector('.show-icon').style.display = showing ? '' : 'none';
            btn.querySelector('.hide-icon').style.display = showing ? 'none' : '';
            btn.setAttribute('aria-label', showing ? tjs('Parolayı göster') : tjs('Parolayı gizle'));
        });
    }

    // parola gucu hesabi
    function passwordStrength(pw) {
        if (!pw) return { lvl: 0, msg: '' };
        let score = 0;
        if (pw.length >= 8)  score++;
        if (pw.length >= 12) score++;
        if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score++;
        if (/\d/.test(pw))   score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        if (pw.length < 6) score = Math.min(score, 1);
        const lvl = Math.max(1, Math.min(4, score));
        const labels = ['', 'Çok zayıf', 'Zayıf', 'Orta', 'Güçlü', 'Çok güçlü'];
        return { lvl: lvl, msg: tjs(labels[score] || labels[lvl]) };
    }

    function initStrength(input) {
        const field = fieldOf(input);
        const meter = document.createElement('div');
        meter.className = 'pw-strength';
        meter.innerHTML = '<div class="pw-strength-bar"></div>';
        const label = document.createElement('div');
        label.className = 'pw-strength-label';
        field.appendChild(meter);
        field.appendChild(label);
        const bar = meter.querySelector('.pw-strength-bar');
        input.addEventListener('input', () => {
            const s = passwordStrength(input.value);
            bar.className = 'pw-strength-bar' + (s.lvl ? (' lvl-' + s.lvl) : '');
            label.textContent = s.msg;
        });
    }

    function initMatch(a, b) {
        const out = document.createElement('div');
        out.className = 'pw-match';
        fieldOf(b).appendChild(out);
        function check() {
            if (!b.value) { out.className = 'pw-match'; out.textContent = ''; return; }
            if (a.value === b.value) { out.className = 'pw-match ok';  out.textContent = tjs('✓ Parolalar eşleşiyor'); }
            else                     { out.className = 'pw-match err'; out.textContent = tjs('✗ Parolalar eşleşmiyor'); }
        }
        a.addEventListener('input', check);
        b.addEventListener('input', check);
    }

    // login'deki hizli demo butonu
    function initDemoLogin() {
        const form = document.querySelector('form[method=post]');
        if (!form) return;
        const email    = form.querySelector('input[name="email"]');
        const password = form.querySelector('input[name="password"]');
        if (!email || !password) return;
        if (form.querySelector('input[name="password_confirm"]')) return; // kayıt formu değil

        const submit = form.querySelector('button[type=submit]');
        const quick = document.createElement('div');
        quick.className = 'quick-row';
        quick.innerHTML = '<span>' + tjs('ya da') + '</span>';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-secondary btn-block';
        btn.textContent = tjs('Demo hesabıyla dene');
        btn.addEventListener('click', () => {
            email.value = 'demo@test.com';
            password.value = 'demo1234';
            password.dispatchEvent(new Event('input'));
            if (submit) submit.click();
        });
        form.insertBefore(quick, submit);
        form.insertBefore(btn, submit);
    }

    ready(() => {
        document.querySelectorAll('input[type=password]').forEach(addPasswordToggle);
        const main    = document.getElementById('password');
        const confirm = document.getElementById('password_confirm');
        if (main && document.body.dataset.page === 'register') {
            initStrength(main);
            if (confirm) initMatch(main, confirm);
        }
        if (document.body.dataset.page === 'login') initDemoLogin();
    });
})();
