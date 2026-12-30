(() => {
    const form = document.getElementById('sptjm-profile-form');
    const frame = document.getElementById('sptjm-preview');
    if (!form || !frame) return;

    const scroll = document.getElementById('sptjm-preview-scroll');
    const size = document.getElementById('sptjm-preview-size');
    const fields = Array.from(form.querySelectorAll('[data-layout-field]'), (group) => ({
        range: group.querySelector('input[type="range"]'),
        number: group.querySelector('input[type="number"]'),
        defaultValue: group.dataset.default,
    }));
    const uploads = new Map();
    const originalImages = new WeakMap();

    const pointList = document.getElementById('sptjm-point-list');
    const pointAdd = document.getElementById('sptjm-point-add');
    const textFields = Array.from(form.querySelectorAll('[data-text-field]'));
    const eventName = frame.dataset.eventName || '';

    const fill = (text) => text.trim()
        .split('{nama_kejuaraan}').join(eventName)
        .split('{NAMA_KEJUARAAN}').join(eventName.toUpperCase());

    function setText(element, text) {
        element.textContent = '';
        text.split('\n').forEach((line, index) => {
            if (index) element.appendChild(element.ownerDocument.createElement('br'));
            element.appendChild(element.ownerDocument.createTextNode(line));
        });
    }

    function updateText(doc) {
        for (const field of textFields) {
            const target = doc.querySelector(`[data-sptjm-text="${field.name}"]`);
            if (!target) continue;
            setText(target, fill(field.value));
            target.hidden = field.value.trim() === '';
        }
        const list = doc.getElementById('sptjm-points');
        if (!list || !pointList) return;
        list.textContent = '';
        for (const input of pointList.querySelectorAll('textarea')) {
            if (input.value.trim() === '') continue;
            const item = doc.createElement('li');
            setText(item, fill(input.value));
            list.appendChild(item);
        }
        list.hidden = !list.children.length;
    }

    function updateProfile(doc) {
        const value = (name) => {
            const field = form.elements.namedItem(name);
            return field.value.trim() || field.placeholder;
        };
        const values = {
            nama: value('nama'), jabatan: value('jabatan'), instansi: value('instansi'), alamat: value('alamat'),
            tempat_tanggal: `${value('kota')}, ${value('tanggal')}`,
            nomor: `0001/${value('suffix').replace(/^[\/\s]+/, '') || 'CONTOH'}`,
        };
        for (const target of doc.querySelectorAll('[data-sptjm-profile]')) {
            setText(target, values[target.dataset.sptjmProfile]);
        }
    }

    function updatePreview() {
        const doc = frame.contentDocument;
        if (!doc || !doc.querySelector('.sheet')) return;
        updateProfile(doc);
        updateText(doc);

        for (const { range, number } of fields) {
            const unit = number.name === 'cap_opacity' ? '' : 'mm';
            doc.documentElement.style.setProperty(`--${number.name}`, range.value + unit);
        }

        for (const [key, url] of uploads) {
            const image = doc.getElementById(`sptjm-image-${key}`);
            if (!image) continue;
            if (!originalImages.has(image)) {
                originalImages.set(image, { src: image.getAttribute('src'), hidden: image.hidden });
            }
            const original = originalImages.get(image);
            const src = url || original.src;
            if (src === null) image.removeAttribute('src');
            else if (image.getAttribute('src') !== src) image.setAttribute('src', src);
            image.hidden = url ? false : original.hidden;
        }
        fitPreview();
    }

    for (const { range, number } of fields) {
        range.value = number.value;
        number.value = range.value;
        range.addEventListener('input', () => {
            number.value = range.value;
            updatePreview();
        });
        number.addEventListener('input', () => {
            if (!number.validity.valid) return;
            range.value = number.value;
            updatePreview();
        });
    }

    const defaults = document.getElementById('sptjm-layout-defaults');
    if (defaults) {
        defaults.hidden = false;
        defaults.addEventListener('click', () => {
            for (const { range, number, defaultValue } of fields) {
                range.value = defaultValue;
                number.value = range.value;
            }
            updatePreview();
        });
    }

    function createPoint(value) {
        const item = document.createElement('div');
        item.className = 'border rounded p-2 mb-2';
        item.dataset.point = '';
        item.innerHTML = '<textarea class="form-control form-control-sm mb-2" name="poin[]" rows="3" maxlength="1000" aria-label="Isi poin"></textarea>'
            + '<div class="d-flex gap-1 justify-content-end">'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-point-up aria-label="Naikkan poin"><i class="fas fa-arrow-up"></i></button>'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-point-down aria-label="Turunkan poin"><i class="fas fa-arrow-down"></i></button>'
            + '<button type="button" class="btn btn-sm btn-outline-danger" data-point-remove aria-label="Hapus poin"><i class="fas fa-trash"></i></button>'
            + '</div>';
        item.querySelector('textarea').value = value;
        return item;
    }

    function pointsChanged() {
        pointAdd.disabled = pointList.children.length >= Number(pointList.dataset.max);
        updatePreview();
    }

    for (const field of form.querySelectorAll('[data-text-field], [data-profile-field]')) {
        field.addEventListener('input', updatePreview);
    }
    pointList.addEventListener('input', updatePreview);
    pointList.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        const item = button.closest('[data-point]');
        if (button.hasAttribute('data-point-remove')) item.remove();
        else if (button.hasAttribute('data-point-up') && item.previousElementSibling) item.previousElementSibling.before(item);
        else if (button.hasAttribute('data-point-down') && item.nextElementSibling) item.nextElementSibling.after(item);
        pointsChanged();
    });
    pointAdd.addEventListener('click', () => {
        const item = createPoint('');
        pointList.appendChild(item);
        item.querySelector('textarea').focus();
        pointsChanged();
    });
    document.getElementById('sptjm-text-defaults').addEventListener('click', () => {
        if (!window.confirm('Kembalikan semua kata-kata dan poin ke bawaan? Belum tersimpan sebelum Anda klik Simpan.')) return;
        for (const field of textFields) field.value = field.dataset.default;
        pointList.replaceChildren(...JSON.parse(pointList.dataset.defaults).map(createPoint));
        pointsChanged();
    });
    pointAdd.disabled = pointList.children.length >= Number(pointList.dataset.max);

    for (const key of ['background', 'ttd', 'cap']) {
        const input = form.elements.namedItem(key);
        input.addEventListener('change', () => {
            const previous = uploads.get(key);
            const file = input.files[0];
            const png = file && (file.type === 'image/png' || (!file.type && /\.png$/i.test(file.name)));
            uploads.set(key, png ? URL.createObjectURL(file) : null);
            updatePreview();
            if (previous) URL.revokeObjectURL(previous);
        });
    }
    window.addEventListener('pagehide', (event) => {
        if (event.persisted) return;
        for (const url of uploads.values()) {
            if (url) URL.revokeObjectURL(url);
        }
    });

    function fitPreview() {
        // Tinggi bingkai mengikuti isi surat agar poin tambahan tidak terpotong.
        const sheet = frame.contentDocument && frame.contentDocument.querySelector('.sheet');
        if (sheet) frame.style.height = `${Math.max(sheet.scrollHeight, sheet.offsetWidth * 297 / 210)}px`;
        const width = frame.offsetWidth;
        const scale = Math.min(1, scroll.clientWidth / width);
        if (!(scale > 0)) return;

        // A transformed iframe still takes up its original layout space.
        size.style.position = 'relative';
        size.style.width = `${width * scale}px`;
        size.style.height = `${frame.offsetHeight * scale}px`;
        size.style.overflow = 'hidden';
        frame.style.position = 'absolute';
        frame.style.transform = `scale(${scale})`;
    }

    frame.addEventListener('load', updatePreview);
    if (typeof ResizeObserver === 'function') new ResizeObserver(fitPreview).observe(scroll);
    else window.addEventListener('resize', fitPreview);
    fitPreview();
    updatePreview();
})();
