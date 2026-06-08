// yeni tahlil girisi: dinamik satir ekle/sil, test secilince birim+referans gelsin,
// deger girilince canli durum isareti, satirlari surukleyip sirala.
// php tarafi: rows[<idx>][test_code|value|unit]
(function () {
    const refs   = Array.isArray(window.__REFERENCES__) ? window.__REFERENCES__ : [];
    const tbody  = document.querySelector('#test-rows tbody');
    const addBtn = document.querySelector('#add-row');
    if (!tbody || !addBtn) return;

    const refByCode = {};
    const byCategory = {};
    refs.forEach((r) => {
        refByCode[r.code] = r;
        const cat = r.category || tjs('Diğer');
        (byCategory[cat] = byCategory[cat] || []).push(r);
    });

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmt(n) { return (Math.round(n * 1000) / 1000).toString(); }

    function buildOptionsHtml() {
        let html = '<option value="">' + escapeHtml(tjs('— Test seçin —')) + '</option>';
        Object.keys(byCategory).forEach((cat) => {
            html += '<optgroup label="' + escapeHtml(cat) + '">';
            byCategory[cat].forEach((r) => {
                html += '<option value="' + escapeHtml(r.code) +
                        '" data-unit="' + escapeHtml(r.unit) + '">' +
                        escapeHtml(r.name || r.name_tr) + '</option>';
            });
            html += '</optgroup>';
        });
        return html;
    }

    const optionsHtml = buildOptionsHtml();
    let rowIndex = 0;
    let draggedRow = null;

    function classify(value, low, high) {
        if (low != null && value < low)  return 'low';
        if (high != null && value > high) return 'high';
        return 'normal';
    }
    const STATUS_LABEL = { low: tjs('Düşük'), normal: tjs('Normal'), high: tjs('Yüksek') };

    function addRow(focus, data) {
        const idx = rowIndex++;
        const tr  = document.createElement('tr');
        tr.innerHTML =
            '<td class="drag-cell"><span class="drag-handle" title="' + escapeHtml(tjs('Sürükleyin')) + '">⋮⋮</span></td>' +
            '<td><select name="rows[' + idx + '][test_code]" class="test-select" required>' + optionsHtml + '</select></td>' +
            '<td>' +
                '<input type="number" name="rows[' + idx + '][value]" step="any" placeholder="' + escapeHtml(tjs('örn. 13.5')) + '" required>' +
                '<div class="value-hint muted" style="font-size:0.74rem; margin-top:6px; min-height:16px;"></div>' +
            '</td>' +
            '<td class="unit-cell"><span class="unit-display muted">—</span>' +
                '<input type="hidden" name="rows[' + idx + '][unit]" value=""></td>' +
            '<td><button type="button" class="remove-row" title="' + escapeHtml(tjs('Satırı kaldır')) + '" aria-label="' + escapeHtml(tjs('Satırı kaldır')) + '">×</button></td>';

        tbody.appendChild(tr);

        const select     = tr.querySelector('.test-select');
        const valueInput = tr.querySelector('input[type=number]');
        const unitSpan   = tr.querySelector('.unit-display');
        const unitHidden = tr.querySelector('input[type=hidden]');
        const removeBtn  = tr.querySelector('.remove-row');
        const hint       = tr.querySelector('.value-hint');

        function refRangeText(ref) {
            if (!ref) return '';
            const lo = ref.ref_low, hi = ref.ref_high;
            if (lo == null && hi == null) return '';
            const loS = lo != null ? fmt(lo) : '−∞';
            const hiS = hi != null ? fmt(hi) : '+∞';
            return tjs('Referans:') + ' ' + loS + ' – ' + hiS + ' ' + (ref.unit || '');
        }

        function updateHint() {
            const ref = refByCode[select.value];
            tr.className = tr.className.replace(/\brow-(low|normal|high)\b/g, '').trim();
            if (!ref) { hint.textContent = ''; hint.className = 'value-hint muted'; return; }
            const range = refRangeText(ref);
            const v = valueInput.value.trim();
            if (v === '' || isNaN(parseFloat(v))) {
                hint.textContent = range;
                hint.className = 'value-hint muted';
                return;
            }
            const status = classify(parseFloat(v), ref.ref_low, ref.ref_high);
            tr.classList.add('row-' + status);
            hint.innerHTML = (range ? escapeHtml(range) + ' · ' : '') +
                '<span class="badge badge-' + status + '">' + STATUS_LABEL[status] + '</span>';
            hint.className = 'value-hint';
        }

        select.addEventListener('change', () => {
            const opt  = select.options[select.selectedIndex];
            const unit = opt ? (opt.dataset.unit || '') : '';
            unitSpan.textContent = unit || '—';
            unitHidden.value     = unit;
            unitSpan.classList.toggle('muted', !unit);
            updateHint();
            valueInput.focus();
        });
        valueInput.addEventListener('input', updateHint);

        removeBtn.addEventListener('click', () => {
            if (tbody.children.length > 1) {
                tr.remove();
            } else {
                select.selectedIndex = 0;
                valueInput.value = '';
                unitSpan.textContent = '—'; unitSpan.classList.add('muted');
                unitHidden.value = '';
                updateHint();
            }
        });

        attachDrag(tr);

        // PDF'ten gelen veri varsa testi seç ve değeri doldur.
        if (data && data.code) {
            select.value = data.code;
            select.dispatchEvent(new Event('change'));
            if (data.value !== undefined && data.value !== null && data.value !== '') {
                valueInput.value = data.value;
                valueInput.dispatchEvent(new Event('input'));
            }
        }
        if (focus) select.focus();
    }

    // satirlari surukleyip sirala
    function attachDrag(tr) {
        const handle = tr.querySelector('.drag-handle');
        if (!handle) return;
        handle.addEventListener('mousedown', () => { tr.draggable = true; });
        ['mouseup', 'mouseleave'].forEach((ev) =>
            handle.addEventListener(ev, () => { if (!tr.classList.contains('dragging')) tr.draggable = false; })
        );
        tr.addEventListener('dragstart', (e) => {
            draggedRow = tr; tr.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', ''); } catch (_) {}
        });
        tr.addEventListener('dragend', () => {
            tr.classList.remove('dragging'); tr.draggable = false; draggedRow = null;
            tbody.querySelectorAll('tr.drop-over').forEach((t) => t.classList.remove('drop-over'));
        });
        tr.addEventListener('dragover', (e) => {
            if (!draggedRow || draggedRow === tr) return;
            e.preventDefault(); e.dataTransfer.dropEffect = 'move'; tr.classList.add('drop-over');
        });
        tr.addEventListener('dragleave', () => tr.classList.remove('drop-over'));
        tr.addEventListener('drop', (e) => {
            e.preventDefault(); tr.classList.remove('drop-over');
            if (!draggedRow || draggedRow === tr) return;
            const rect = tr.getBoundingClientRect();
            const before = e.clientY < rect.top + rect.height / 2;
            if (before) tbody.insertBefore(draggedRow, tr);
            else        tbody.insertBefore(draggedRow, tr.nextSibling);
        });
    }

    const prefill = Array.isArray(window.__PREFILL__) ? window.__PREFILL__ : [];
    if (prefill.length) {
        prefill.forEach((p) => addRow(false, p));
    } else {
        addRow(false);
    }
    addBtn.addEventListener('click', () => addRow(true));
})();
