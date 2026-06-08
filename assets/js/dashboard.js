// raporlarim sayfasindaki arama. yazdikca eslesmeyen rapor kartlarini gizliyor.
(function () {
    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    // turkce karakterleri sadelestiren normalize
    function normalize(s) {
        return (s || '').toString().toLowerCase()
            .replace(/ı/g, 'i').replace(/ş/g, 's').replace(/ç/g, 'c')
            .replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ö/g, 'o');
    }

    ready(() => {
        const input = document.getElementById('dashboard-search');
        const clear = document.querySelector('.search-clear');
        const grid  = document.getElementById('report-grid');
        const empty = document.getElementById('empty-search');
        if (!input || !grid) return;

        const cards = Array.from(grid.querySelectorAll('.report-card'));

        function apply() {
            const q = normalize(input.value.trim());
            let shown = 0;
            cards.forEach((card) => {
                const match = !q || normalize(card.textContent).indexOf(q) !== -1;
                card.style.display = match ? '' : 'none';
                if (match) shown++;
            });
            if (empty) empty.style.display = (shown === 0 && q) ? '' : 'none';
            grid.style.display = (shown === 0 && q) ? 'none' : '';
            if (clear) clear.classList.toggle('shown', input.value.length > 0);
        }

        input.addEventListener('input', apply);
        if (clear) clear.addEventListener('click', () => { input.value = ''; apply(); input.focus(); });
        input.addEventListener('keydown', (e) => { if (e.key === 'Escape') { input.value = ''; apply(); } });
    });
})();
