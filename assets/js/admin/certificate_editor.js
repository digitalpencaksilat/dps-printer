/**
 * Editor Tata Letak Sertifikat (Printer)
 * Mengikuti pola ID Card editor, namun mempertahankan format posisi lama:
 *   - center: "top% auto auto left%"
 *   - right:  "top% right% 0 0"
 *   - left:   "top% 0 0 left%"
 *   - 4 desimal, unit % atau cm.
 * Save tetap via form POST ke utilities/config/set (hidden inputs).
 */
(() => {
    'use strict';
    const data = JSON.parse(document.getElementById('sce-data').textContent);
    const copy = value => JSON.parse(JSON.stringify(value));
    let draft = copy(data.config), saved = copy(draft);
    let doc, sheet, selected, drag, saving = false, submitting = false;
    let zoomMode = 'fit';
    const $ = id => document.getElementById(id);
    const frame = $('sce-preview');
    let initializedDocument, previewError = '';
    const PX_TO_CM = 37.795;
    const elements = data.elements;
    const labels = {
        font_size: 'Ukuran font',
        text_align: 'Perataan',
        display: 'Tampilkan',
        position: 'Inset (atas kanan bawah kiri)',
        font_family: 'Font family',
        font_weight: 'Ketebalan huruf',
        sertifikat_content_padding: 'Padding konten',
        sertifikat_content_text_align: 'Perataan konten'
    };
    const options = {
        text_align: ['left', 'center', 'right'],
        display: ['block', 'none'],
        font_weight: ['normal', 'bold', 'bolder', 'lighter'],
        sertifikat_content_text_align: ['left', 'center', 'right', 'justify']
    };
    const globalKeys = ['font_family', 'font_weight', 'sertifikat_content_padding', 'sertifikat_content_text_align'];
    const dirty = () => JSON.stringify(draft) !== JSON.stringify(saved);

    function status(message, error = false) {
        $('sce-status').textContent = message;
        $('sce-status').dataset.error = String(error);
    }

    function changed() {
        $('sce-save').disabled = saving || !sheet || !dirty() || !!$('sce-form').querySelector(':invalid');
        if (!sheet) {
            status(previewError || 'Memuat preview sertifikat...', !!previewError);
            return;
        }
        status(dirty() ? 'Perubahan belum disimpan.' : 'Layout tersimpan. Preview menggunakan data dummy.');
    }

    function keys(item) {
        return ['position', 'font_size', 'text_align', 'display'].map(k => item.id + '_' + k);
    }

    function valid(key, value) {
        if (key.endsWith('_position')) {
            return /^[0-9.\-\s%cmpxauto]+$/.test(value) && value.length <= 256;
        }
        if (key.endsWith('_font_size')) {
            return /^\d+(px|pt|em|rem|%)$/.test(value) && value.length <= 32;
        }
        if (key.endsWith('_text_align')) {
            return options.text_align.includes(value);
        }
        if (key.endsWith('_display')) {
            return options.display.includes(value);
        }
        if (key === 'font_family') return value.length <= 128;
        if (key === 'font_weight') return options.font_weight.includes(value);
        if (key === 'sertifikat_content_padding') return /^[0-9.\s%cmpx]+$/.test(value) && value.length <= 64;
        if (key === 'sertifikat_content_text_align') return options.sertifikat_content_text_align.includes(value);
        return true;
    }

    function renderList() {
        $('sce-elements').replaceChildren();
        elements.forEach(item => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'sce-element' + (item === selected ? ' active' : '');
            button.setAttribute('aria-pressed', String(item === selected));
            const name = document.createElement('span');
            name.textContent = item.label;
            const badge = document.createElement('small');
            badge.textContent = draft[item.id + '_display'] === 'none' ? 'Tersembunyi' : 'Aktif';
            button.append(name, badge);
            button.onclick = () => select(item);
            $('sce-elements').append(button);
        });
    }

    function renderProperties() {
        $('sce-selection').textContent = selected.label;
        $('sce-properties').replaceChildren();
        $('sce-position').replaceChildren();
        keys(selected).forEach(key => {
            const suffix = key.replace(selected.id + '_', '');
            const label = document.createElement('label');
            label.className = 'sce-field';
            label.textContent = labels[suffix] || suffix;
            let input;
            if (options[suffix]) {
                input = document.createElement('select');
                [...new Set([...options[suffix], draft[key]])].forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = suffix === 'display' ? (value === 'none' ? 'Sembunyikan' : 'Tampilkan (' + value + ')') : value;
                    input.append(option);
                });
            } else if (suffix === 'font_size') {
                input = document.createElement('input');
                input.type = 'range';
                input.min = 8;
                input.max = 250;
                input.step = 1;
                input.value = parseInt(draft[key]) || 16;
                const number = document.createElement('input');
                number.type = 'number';
                number.min = 8;
                number.max = 250;
                number.value = parseInt(draft[key]) || 16;
                number.className = 'sce-font-size-number';
                number.oninput = () => {
                    input.value = number.value;
                    const v = number.value + 'px';
                    draft[key] = v;
                    updateHidden(key, v);
                    apply(); renderList(); changed();
                };
                input.oninput = () => {
                    number.value = input.value;
                    const v = input.value + 'px';
                    draft[key] = v;
                    updateHidden(key, v);
                    apply(); renderList(); changed();
                };
                label.append(input, number);
                $('sce-properties').append(label);
                return;
            } else {
                input = document.createElement('input');
                input.type = 'text';
                input.spellcheck = false;
            }
            input.value = draft[key];
            input.dataset.key = key;
            input.oninput = () => {
                const value = input.value.trim();
                const supported = valid(key, value);
                input.setCustomValidity(supported ? '' : 'Nilai tidak valid.');
                if (!supported) { $('sce-save').disabled = true; status('Periksa nilai properti yang ditandai.', true); return; }
                draft[key] = value;
                updateHidden(key, value);
                apply(); renderList(); changed();
            };
            label.append(input);
            $(suffix === 'position' ? 'sce-position' : 'sce-properties').append(label);
        });
    }

    function renderGlobal() {
        const container = $('sce-global');
        container.replaceChildren();
        globalKeys.forEach(key => {
            const label = document.createElement('label');
            label.className = 'sce-field';
            label.textContent = labels[key] || key;
            let input;
            if (options[key]) {
                input = document.createElement('select');
                [...new Set([...options[key], draft[key]])].forEach(value => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = value;
                    input.append(option);
                });
            } else {
                input = document.createElement('input');
                input.type = 'text';
                input.spellcheck = false;
            }
            input.value = draft[key];
            input.dataset.key = key;
            input.oninput = () => {
                const value = input.value.trim();
                const supported = valid(key, value);
                input.setCustomValidity(supported ? '' : 'Nilai tidak valid.');
                if (!supported) { $('sce-save').disabled = true; status('Periksa nilai global yang ditandai.', true); return; }
                draft[key] = value;
                updateHidden(key, value);
                apply(); changed();
            };
            label.append(input);
            container.append(label);
        });
    }

    function updateHidden(key, value) {
        const input = document.querySelector('input[name="' + key + '"]');
        if (input) input.value = value;
    }

    function select(item) {
        if (saving) return;
        selected = item;
        renderList(); renderProperties(); apply();
    }

    function apply() {
        if (!sheet) return;
        elements.forEach(item => {
            const row = sheet.querySelector('.row.' + item.id);
            const node = sheet.querySelector(item.selector);
            if (!row || !node) return;
            const pos = draft[item.id + '_position'];
            const fs = draft[item.id + '_font_size'];
            const ta = draft[item.id + '_text_align'];
            const dp = draft[item.id + '_display'];
            const forceShow = dp === 'none' && item === selected;
            row.style.inset = pos;
            if (item.id === 'qrcode') {
                row.style.display = forceShow ? 'block' : dp;
                row.style.width = fs;
                row.style.textAlign = ta;
            } else {
                node.style.fontSize = fs;
                node.style.textAlign = ta;
                node.style.display = forceShow ? 'block' : dp;
            }
            row.style.opacity = dp === 'none' && item === selected ? '0.4' : '';
            const box = item.handle;
            if (!box) return;
            const visible = dp !== 'none' || item === selected;
            box.hidden = !visible;
            let rect;
            if (item.id === 'qrcode') {
                const image = [...node.querySelectorAll('img,canvas')].find(child => child.getBoundingClientRect().width > 0);
                rect = (image || node).getBoundingClientRect();
            } else {
                // Text ranges exclude the stretched legacy inset container.
                const range = doc.createRange();
                range.selectNodeContents(node);
                rect = range.getBoundingClientRect();
            }
            const parent = sheet.getBoundingClientRect();
            box.style.left = rect.left - parent.left + 'px';
            box.style.top = rect.top - parent.top + 'px';
            box.style.width = Math.max(20, rect.width) + 'px';
            box.style.height = Math.max(18, rect.height) + 'px';
            box.classList.toggle('selected', item === selected);
            box.style.zIndex = item === selected ? '102' : '101';
        });
        sheet.classList.toggle('sce-no-guides', !$('sce-guides').checked);
    }

    function parsePosition(pos, node) {
        const parts = pos.trim().split(/\s+/);
        const p = [parts[0], parts[1] || parts[0], parts[2] || parts[0], parts[3] || parts[1] || parts[0]];
        const toPx = (v, axis) => {
            if (v === 'auto') return null;
            const m = v.match(/^(-?\d+(?:\.\d+)?)(cm|%|px)?$/);
            if (!m) return 0;
            const num = parseFloat(m[1]);
            const unit = m[2] || '%';
            if (unit === 'cm') return num * PX_TO_CM;
            if (unit === 'px') return num;
            return num / 100 * axis;
        };
        const topPx = toPx(p[0], sheet.clientHeight);
        const rightPx = toPx(p[1], sheet.clientWidth);
        const bottomPx = toPx(p[2], sheet.clientHeight);
        const leftPx = toPx(p[3], sheet.clientWidth);
        return { top: topPx, right: rightPx, bottom: bottomPx, left: leftPx, p };
    }

    function serializePosition(topPx, rightPx, bottomPx, leftPx, align) {
        const top = (topPx / sheet.clientHeight * 100).toFixed(4) + '%';
        const right = rightPx !== null ? (rightPx / sheet.clientWidth * 100).toFixed(4) + '%' : 'auto';
        const bottom = bottomPx !== null ? (bottomPx / sheet.clientHeight * 100).toFixed(4) + '%' : 'auto';
        const left = leftPx !== null ? (leftPx / sheet.clientWidth * 100).toFixed(4) + '%' : 'auto';
        if (align === 'center') return top + ' auto auto ' + left;
        if (align === 'right') return top + ' ' + right + ' 0 0';
        return top + ' 0 0 ' + left;
    }

    function move(item, original, dx, dy) {
        const row = sheet.querySelector('.row.' + item.id);
        if (!row) return;
        const parsed = parsePosition(original, row);
        let topPx = parsed.top !== null ? parsed.top : row.offsetTop;
        let leftPx = parsed.left !== null ? parsed.left : row.offsetLeft;
        topPx += dy;
        leftPx += dx;
        const align = draft[item.id + '_text_align'];
        const value = serializePosition(topPx, parsed.right, parsed.bottom, leftPx, align);
        draft[item.id + '_position'] = value;
        updateHidden(item.id + '_position', value);
        apply();
        const input = $('sce-position').querySelector('input');
        if (input) input.value = value;
        changed();
    }

    function applyZoom(scale) {
        if (!sheet) return;
        frame.style.width = sheet.offsetWidth + 'px';
        frame.style.height = sheet.offsetHeight + 'px';
        frame.style.transform = 'scale(' + scale + ')';
        $('sce-frame-box').style.width = sheet.offsetWidth * scale + 'px';
        $('sce-frame-box').style.height = sheet.offsetHeight * scale + 'px';
    }

    function fitZoom() {
        if (!sheet) return;
        const canvas = document.querySelector('.sce-canvas');
        const style = getComputedStyle(canvas);
        const availWidth = canvas.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
        const availHeight = canvas.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
        const scaleW = availWidth / sheet.offsetWidth;
        const scaleH = availHeight / sheet.offsetHeight;
        const scale = Math.max(0.01, Math.min(scaleW, scaleH, 1.5));
        applyZoom(scale);
    }

    function zoom() {
        if (!sheet) return;
        const v = $('sce-zoom').value;
        if (v === 'fit') {
            zoomMode = 'fit';
            fitZoom();
        } else {
            zoomMode = 'manual';
            applyZoom(Number(v));
        }
    }

    window.addEventListener('resize', () => { if (zoomMode === 'fit') fitZoom(); });
    if (typeof window.ResizeObserver === 'function') {
        new ResizeObserver(() => { if (zoomMode === 'fit') fitZoom(); }).observe(document.querySelector('.sce-canvas'));
    }

    const previewTimeout = setTimeout(() => {
        if (!sheet) {
            previewError = 'Preview belum selesai dimuat. Periksa koneksi atau muat ulang halaman.';
            changed();
        }
    }, 20000);

    function initializePreview() {
        try {
            doc = frame.contentDocument;
            if (!doc) throw new Error('Halaman preview tidak dapat diakses. Periksa alamat situs dan sesi login.');
            // The initial blank document is not the certificate response.
            if (doc.URL === 'about:blank' || doc.readyState !== 'complete' || doc === initializedDocument) return;
            clearTimeout(previewTimeout);
            sheet = doc.querySelector('.sertifikat');
            if (!sheet) throw new Error('Sertifikat tidak ditemukan. Periksa sesi login atau respons server.');
            const style = doc.createElement('style');
            style.textContent = 'html,body{margin:0!important;padding:0!important;min-width:0!important;background:white!important}.sce-drag-box{position:absolute;padding:0;border:1px dashed #246b6870;background:transparent;cursor:move;touch-action:none;outline-offset:2px}.sce-drag-box.selected{border:2px solid #246b68;outline:1px solid white}.sce-drag-box:focus-visible{outline:3px solid #1c6fcb}.sce-drag-box span{position:absolute;top:-19px;left:-2px;background:#246b68;color:white;padding:2px 5px;font:10px sans-serif;white-space:nowrap;display:none}.sce-drag-box.selected span{display:block}.sce-no-guides .sce-drag-box:not(.selected){border-color:transparent}';
            doc.head.append(style);
            const viewportStyle = doc.createElement('style');
            viewportStyle.textContent = 'html,body{overflow:hidden!important}.sertifikat.sheet{margin:0!important;box-shadow:none!important}.sce-drag-box{box-sizing:border-box}';
            doc.head.append(viewportStyle);
            elements.forEach(item => {
                const node = sheet.querySelector(item.selector);
                if (!node) return;
                const handle = doc.createElement('button');
                handle.type = 'button';
                handle.className = 'sce-drag-box';
                handle.setAttribute('aria-label', 'Geser ' + item.label);
                const label = doc.createElement('span');
                label.textContent = item.label;
                handle.append(label);
                item.handle = handle;
                sheet.append(handle);
                handle.onpointerdown = event => {
                    if (event.button !== 0 || saving) return;
                    event.preventDefault(); select(item); handle.focus();
                    drag = { item, x: event.clientX, y: event.clientY, original: draft[item.id + '_position'] };
                    handle.setPointerCapture(event.pointerId);
                };
                handle.onpointermove = event => {
                    if (!drag || drag.item !== item) return;
                    // Events inside the iframe already use unscaled document coordinates.
                    move(item, drag.original, event.clientX - drag.x, event.clientY - drag.y);
                };
                handle.onpointerup = () => { drag = null; };
                handle.onpointercancel = () => {
                    if (drag) { draft[item.id + '_position'] = drag.original; updateHidden(item.id + '_position', drag.original); drag = null; apply(); renderProperties(); changed(); }
                };
                handle.onkeydown = event => {
                    if (saving || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
                    event.preventDefault(); select(item);
                    const step = event.shiftKey ? 10 : 1;
                    move(item, draft[item.id + '_position'], event.key === 'ArrowLeft' ? -step : event.key === 'ArrowRight' ? step : 0, event.key === 'ArrowUp' ? -step : event.key === 'ArrowDown' ? step : 0);
                };
            });
            previewError = '';
            select(elements[0]);
            zoom(); changed();
            doc.querySelectorAll('img').forEach(img => img.addEventListener('load', apply));
            if (doc.fonts) doc.fonts.ready.then(apply);
            setTimeout(apply, 100);
            initializedDocument = doc;
        } catch (error) {
            clearTimeout(previewTimeout);
            sheet = null;
            previewError = 'Preview gagal dimuat. ' + error.message;
            changed();
        }
    }
    frame.addEventListener('load', initializePreview);
    frame.addEventListener('error', () => {
        clearTimeout(previewTimeout);
        sheet = null;
        previewError = 'Preview gagal dimuat. Periksa koneksi atau muat ulang halaman.';
        changed();
    });

    $('sce-zoom').onchange = zoom;
    $('sce-guides').onchange = apply;
    $('sce-reset').onclick = () => {
        if (saving || (dirty() && !window.confirm('Batalkan semua perubahan yang belum disimpan?'))) return;
        draft = copy(saved);
        Object.keys(draft).forEach(key => updateHidden(key, draft[key]));
        renderList(); renderProperties(); renderGlobal(); apply(); changed();
    };
    $('sce-form').addEventListener('submit', event => {
        if (saving || !sheet || !$('sce-form').reportValidity()) { event.preventDefault(); return; }
        Object.keys(draft).forEach(key => updateHidden(key, draft[key]));
        submitting = true;
        saving = true;
        $('sce-save').disabled = true;
        $('sce-reset').disabled = true;
    });
    window.addEventListener('beforeunload', event => { if (dirty() && !submitting) { event.preventDefault(); event.returnValue = ''; } });

    // Init hidden inputs from draft
    Object.keys(draft).forEach(key => updateHidden(key, draft[key]));
    renderList(); renderGlobal();
    changed();
    initializePreview();
})();
