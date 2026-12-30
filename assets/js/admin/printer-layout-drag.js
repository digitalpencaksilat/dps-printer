(() => {
    const form = document.getElementById('formLayout');
    const frame = document.getElementById('previewFrame');
    const workspace = document.getElementById('layoutWorkspace');
    const box = document.getElementById('layoutFrameBox');
    const zoom = document.getElementById('layoutZoom');
    const status = document.getElementById('layoutStatus');
    const save = document.getElementById('layoutSave');
    const field = name => form.elements.namedItem(name);
    const initial = new URLSearchParams(new FormData(form)).toString();
    const dirty = () => new URLSearchParams(new FormData(form)).toString() !== initial;
    let sheet, items = [], selected, drag, submitting = false;

    function fit() {
        const w = frame.offsetWidth, h = frame.offsetHeight;
        const scale = zoom.value === 'fit'
            ? Math.min((workspace.clientWidth - 32) / w, (workspace.clientHeight - 32) / h, 1.5)
            : Number(zoom.value) / 100;
        if (!(scale > 0)) return;
        frame.style.transform = `scale(${scale})`;
        box.style.width = `${w * scale}px`;
        box.style.height = `${h * scale}px`;
    }

    function sync() {
        if (!sheet) return;
        const origin = sheet.getBoundingClientRect();
        for (const item of items) {
            const { id, row, content, handle } = item;
            const value = key => field(`${id}_${key}`).value;
            const active = item === selected;
            const hidden = value('display') === 'none';
            const align = value('text_align');
            row.style.inset = '';
            row.style.inset = value('position');
            const centered = align === 'center' && /\bauto\b/.test(value('position'));
            row.style.transform = centered ? 'translateX(-50%)' : 'none';
            row.style.whiteSpace = centered ? 'nowrap' : '';
            row.style.opacity = hidden ? '.4' : '';
            if (id === 'qrcode') row.style.display = hidden ? (active ? 'flex' : 'none') : value('display');
            content.style.display = hidden ? (active ? 'block' : 'none') : value('display');
            content.style.textAlign = align;
            if (id === 'qrcode') {
                row.style.width = '';
                row.style.width = value('font_size');
            } else {
                content.style.fontSize = '';
                content.style.fontSize = value('font_size');
                content.style.fontFamily = field('font_family').value;
                content.style.fontWeight = field('font_weight').value;
            }
            const range = sheet.ownerDocument.createRange();
            range.selectNodeContents(content);
            const rect = id === 'qrcode' ? content.getBoundingClientRect() : range.getBoundingClientRect();
            handle.hidden = !rect.width || !rect.height;
            handle.style.left = `${rect.left - origin.left}px`;
            handle.style.top = `${rect.top - origin.top}px`;
            handle.style.width = `${rect.width}px`;
            handle.style.height = `${rect.height}px`;
            handle.setAttribute('aria-pressed', String(active));
            handle.toggleAttribute('data-locked', !movable(item));
        }
        status.textContent = selected && !movable(selected)
            ? 'Posisi ini hanya dapat diubah lewat input inset.' + (dirty() ? ' Ada perubahan belum disimpan.' : '')
            : dirty() ? 'Perubahan belum disimpan.' : 'Geser elemen atau gunakan tombol panah (Shift: 10 px).';
    }

    function movable(item) {
        const position = field(`${item.id}_position`).value.trim();
        return /^(?:auto|0|-?(?:\d+\.?\d*|\.\d+)(?:%|px|cm|mm))(?:\s+(?:auto|0|-?(?:\d+\.?\d*|\.\d+)(?:%|px|cm|mm))){0,3}$/.test(position);
    }

    function start(item) {
        // Measure visible content so legacy insets and alignment keep their visual anchor.
        const rect = item.handle.getBoundingClientRect();
        const row = item.row.getBoundingClientRect();
        const origin = sheet.getBoundingClientRect();
        const rendered = item.id === 'qrcode' ? row : rect;
        const margin = parseFloat(frame.contentWindow.getComputedStyle(item.row).marginLeft) || 0;
        const original = field(`${item.id}_position`).value;
        const computed = frame.contentWindow.getComputedStyle(item.row);
        const align = field(`${item.id}_text_align`).value;
        const left = align === 'left' && computed.left.endsWith('px') ? parseFloat(computed.left) : null;
        const right = align === 'right' && computed.right.endsWith('px') ? parseFloat(computed.right) : null;
        return { top: row.top - origin.top, left: left ?? (rendered.left - origin.left - (item.id === 'qrcode' ? margin : 0)),
            right, width: rendered.width, original };
    }

    function move(item, anchor, dx, dy) {
        const align = field(`${item.id}_text_align`).value;
        const x = anchor.left + dx;
        const w = sheet.clientWidth;
        const percent = (value, size) => `${(100 * value / size).toFixed(4)}%`;
        const top = percent(anchor.top + dy, sheet.clientHeight);
        const position = align === 'center'
            ? `${top} auto auto ${percent(x + anchor.width / 2, w)}`
            : align === 'right'
                ? `${top} ${percent((anchor.right ?? (w - anchor.left - anchor.width)) - dx, w)} ${item.id === 'qrcode' ? 'auto auto' : '0 0'}`
                : `${top} 0 0 ${percent(x, w)}`;
        field(`${item.id}_position`).value = position;
        sync();
    }

    function connect() {
        sheet = frame.contentDocument?.getElementById('sertifikat-canvas');
        save.disabled = !sheet;
        if (!sheet) {
            status.textContent = 'Pratinjau tidak tersedia. Muat ulang halaman atau masuk kembali.';
            return;
        }
        if (items.length && items[0].row.ownerDocument === sheet.ownerDocument) return;
        drag = null;
        items = [...sheet.querySelectorAll('[data-element]')].map(row => {
            const id = row.dataset.element;
            const content = row.querySelector('h1,h2,h3,#qrcode-container');
            const handle = sheet.ownerDocument.createElement('button');
            const panel = document.getElementById(`collapse${id[0].toUpperCase()}${id.slice(1)}`);
            handle.type = 'button';
            handle.className = 'layout-handle';
            handle.setAttribute('aria-label', `Geser ${id}`);
            handle.title = id;
            sheet.append(handle);
            const item = { id, row, content, handle, panel };
            function select() {
                selected = item;
                if (panel && window.bootstrap) bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).show();
                sync();
            }
            handle.addEventListener('focus', select);
            handle.addEventListener('pointerdown', event => {
                if (!event.isPrimary || event.button !== 0 || drag) return;
                event.preventDefault();
                handle.focus();
                if (!movable(item)) return;
                drag = { item, id: event.pointerId, x: event.clientX, y: event.clientY, anchor: start(item) };
                handle.setPointerCapture(event.pointerId);
            });
            handle.addEventListener('pointermove', event => {
                if (drag?.id !== event.pointerId || drag.item !== item) return;
                const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
                if (dx || dy || field(`${id}_position`).value !== drag.anchor.original) {
                    if (!dx && !dy) { field(`${id}_position`).value = drag.anchor.original; sync(); }
                    else move(item, drag.anchor, dx, dy);
                }
            });
            for (const type of ['pointerup', 'pointercancel', 'lostpointercapture']) {
                handle.addEventListener(type, event => {
                    if (drag?.id !== event.pointerId || drag.item !== item) return;
                    if (type !== 'pointerup') field(`${id}_position`).value = drag.anchor.original;
                    drag = null;
                    sync();
                });
            }
            handle.addEventListener('keydown', event => {
                const direction = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
                if (!direction || !movable(item)) return;
                event.preventDefault();
                const step = event.shiftKey ? 10 : 1;
                move(item, start(item), direction[0] * step, direction[1] * step);
            });
            return item;
        });
        selected = items.find(item => item.panel?.classList.contains('show')) || items[0];
        fit();
        sync();
        sheet.querySelectorAll('img').forEach(image => {
            if (!image.complete) image.addEventListener('load', sync, { once: true });
        });
        sheet.ownerDocument.fonts?.ready.then(sync);
    }

    form.addEventListener('input', sync);
    form.addEventListener('show.bs.collapse', event => {
        selected = items.find(item => item.panel === event.target) || selected;
        sync();
    });
    form.addEventListener('submit', event => {
        if (!sheet) event.preventDefault();
        else submitting = true;
    });
    window.addEventListener('beforeunload', event => {
        if (!submitting && dirty()) { event.preventDefault(); event.returnValue = ''; }
    });
    zoom.addEventListener('change', fit);
    window.addEventListener('resize', fit);
    if (window.ResizeObserver) new ResizeObserver(fit).observe(workspace);
    frame.addEventListener('load', connect);
    fit();
    if (frame.contentDocument?.readyState === 'complete') connect();
})();
