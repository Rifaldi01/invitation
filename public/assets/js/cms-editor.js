(() => {
    const $ = (s, root = document) => root.querySelector(s);
    const canvas = $('#block-canvas'), empty = $('#empty-canvas'), inspector = $('#block-settings');
    const form = $('#cms-form'), schemaInput = $('#schema-json');
    let schema = JSON.parse(JSON.stringify(window.CMS_INITIAL_SCHEMA || {version: 2, settings: {}, blocks: []}));
    schema.settings = schema.settings && typeof schema.settings === 'object' ? schema.settings : {};
    schema.blocks = Array.isArray(schema.blocks) ? schema.blocks : [];
    let selected = null, history = [], future = [], sortable = null;
    const defaults = {
        heading: {text: 'Judul undangan', level: 'h2'},
        paragraph: {html: '<p>Tulis deskripsi undangan di sini.</p>'},
        image: {media_id: null, alt: 'Foto'},
        gallery: {items: []},
        audio: {media_id: null},
        video: {media_id: null},
        file: {media_id: null, label: 'Unduh file'},
        button: {text: 'Buka detail', url: '#'},
        quote: {text: 'Kalimat kutipan', author: ''},
        divider: {},
        spacer: {height: 40},
        columns: {left: 'Kolom kiri', right: 'Kolom kanan'},
        countdown: {label: 'Menuju hari bahagia', date: ''},
        html: {html: '<p>Konten HTML</p>'}
    };
    const labels = {
        heading: 'Heading',
        paragraph: 'Text',
        image: 'Image',
        gallery: 'Gallery',
        audio: 'Music',
        video: 'Video',
        file: 'File',
        button: 'Button',
        quote: 'Quote',
        divider: 'Divider',
        spacer: 'Spacer',
        columns: 'Columns',
        countdown: 'Countdown',
        html: 'HTML'
    };
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));
    const snapshot = () => {
        history.push(JSON.stringify(schema));
        if (history.length > 40) history.shift();
        future = [];
    };
    const block = () => schema.blocks.find(x => x.id === selected);
    const make = type => ({
        id: crypto.randomUUID(),
        type,
        content: {...(defaults[type] || {})},
        style: {align: 'center', color: '#444444'},
        permissions: {
            user_can_edit_text: true,
            user_can_replace_image: true,
            user_can_change_color: true,
            user_can_change_alignment: true
        },
        visible: true
    });

    function draw() {
        if (sortable) {
            sortable.destroy();
            sortable = null;
        }
        canvas.innerHTML = '';
        empty.classList.toggle('hidden', schema.blocks.length > 0);
        schema.blocks.forEach(b => {
            const el = document.createElement('article');
            el.className = 'cms-block rounded-xl border p-4 cursor-pointer transition ' + (b.id === selected ? 'border-rose-500 ring-2 ring-rose-100' : 'border-slate-200 hover:border-rose-300');
            el.dataset.id = b.id;
            const title = labels[b.type] || b.type;
            const text = b.content?.text || b.content?.label || b.content?.caption || b.content?.html?.replace(/<[^>]*>/g, '') || (b.type === 'image' ? 'Gambar / media' : 'Blok ' + title);
            el.innerHTML = `<div class="flex items-center justify-between gap-3"><div class="min-w-0"><div class="text-[10px] uppercase tracking-wider text-slate-400">${esc(title)} · ${b.visible ? 'Tampil' : 'Disembunyikan'}</div><div class="mt-1 truncate font-medium">${esc(text).slice(0, 140)}</div></div><span class="text-slate-400">⠿</span></div>`;
            el.addEventListener('click', () => {
                selected = b.id;
                draw();
                drawInspector();
            });
            canvas.appendChild(el);
        });
        if (window.Sortable) sortable = new Sortable(canvas, {
            animation: 150, handle: '.cms-block', onEnd: evt => {
                snapshot();
                const moved = schema.blocks.splice(evt.oldIndex, 1)[0];
                schema.blocks.splice(evt.newIndex, 0, moved);
                draw();
            }
        });
    }

    function field(label, key, value, type = 'text') {
        return `<label class="block text-xs font-medium text-slate-600">${label}<${type === 'textarea' ? 'textarea' : 'input'} data-content="${key}" ${type === 'textarea' ? 'rows="4"' : ''} class="mt-1 w-full rounded-lg border p-2 text-sm">${type === 'textarea' ? esc(value) : ''}</${type === 'textarea' ? 'textarea' : 'label'}>${type === 'textarea' ? '' : `<input data-content="${key}" type="${type}" value="${esc(value)}" class="mt-1 w-full rounded-lg border p-2 text-sm">`}</label>`;
    }

    function drawInspector() {
        const b = block();
        $('#settings-empty').classList.toggle('hidden', !!b);
        inspector.classList.toggle('hidden', !b);
        inspector.innerHTML = '';
        if (!b) return;
        const fields = {
            heading: ['text'],
            paragraph: ['html'],
            image: ['alt', 'caption'],
            gallery: [],
            audio: [],
            video: [],
            file: ['label'],
            button: ['text', 'url'],
            quote: ['text', 'author'],
            columns: ['left', 'right'],
            countdown: ['label', 'date'],
            html: ['html']
        };
        let html = `<div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Konten · ${esc(labels[b.type] || b.type)}</div>`;
        (fields[b.type] || []).forEach(k => {
            const isArea = ['html', 'left', 'right'].includes(k);
            html += `<label class="mb-3 block text-xs font-medium text-slate-600">${esc(k)}${isArea ? `<textarea data-content="${k}" rows="4" class="mt-1 w-full rounded-lg border p-2 text-sm">${esc(b.content?.[k] || '')}</textarea>` : `<input data-content="${k}" value="${esc(b.content?.[k] || '')}" class="mt-1 w-full rounded-lg border p-2 text-sm">`}</label>`;
        });
        if (['image', 'audio', 'video', 'file'].includes(b.type)) html += `<label class="mb-3 block text-xs">Media ID<input data-content="media_id" type="number" min="1" value="${esc(b.content?.media_id || '')}" class="mt-1 w-full rounded-lg border p-2"></label>`;
        html += `<hr class="my-4"><div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Tampilan</div><label class="mb-3 block text-xs">Warna<input data-style="color" type="color" value="${/^#[0-9a-f]{6}$/i.test(b.style?.color || '') ? b.style.color : '#444444'}" class="mt-1 h-10 w-full rounded border p-1"></label><label class="mb-3 block text-xs">Perataan<select data-style="align" class="mt-1 w-full rounded-lg border p-2"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label><label class="mb-3 block text-xs"><input data-visible type="checkbox" ${b.visible ? 'checked' : ''}> Tampilkan blok</label><hr class="my-4"><div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">Hak akses user</div>`;
        const perms = [['user_can_edit_text', 'Boleh mengedit teks/konten'], ['user_can_replace_image', 'Boleh mengganti media'], ['user_can_change_color', 'Boleh mengubah warna'], ['user_can_change_alignment', 'Boleh mengubah perataan']];
        perms.forEach(([k, l]) => html += `<label class="mb-2 flex items-center gap-2 text-xs"><input data-permission="${k}" type="checkbox" ${b.permissions?.[k] ? 'checked' : ''}>${l}</label>`);
        html += `<div class="mt-5 grid grid-cols-2 gap-2"><button type="button" id="duplicate-block" class="rounded-lg border p-2 text-xs">Duplikasi</button><button type="button" id="delete-block" class="rounded-lg bg-rose-600 p-2 text-xs text-white">Hapus blok</button></div>`;
        inspector.innerHTML = html;
        const align = $('[data-style="align"]', inspector);
        align.value = b.style?.align || 'center';
        inspector.querySelectorAll('[data-content]').forEach(el => el.addEventListener('input', () => {
            snapshot();
            b.content = b.content || {};
            b.content[el.dataset.content] = el.type === 'number' ? (el.value ? Number(el.value) : null) : el.value;
            draw();
        }));
        inspector.querySelectorAll('[data-style]').forEach(el => el.addEventListener('change', () => {
            snapshot();
            b.style = b.style || {};
            b.style[el.dataset.style] = el.value;
        }));
        $('[data-visible]', inspector).addEventListener('change', e => {
            snapshot();
            b.visible = e.target.checked;
            draw();
            drawInspector();
        });
        inspector.querySelectorAll('[data-permission]').forEach(el => el.addEventListener('change', () => {
            snapshot();
            b.permissions = b.permissions || {};
            b.permissions[el.dataset.permission] = el.checked;
        }));
        $('#duplicate-block').onclick = () => {
            snapshot();
            const copy = JSON.parse(JSON.stringify(b));
            copy.id = crypto.randomUUID();
            schema.blocks.splice(schema.blocks.indexOf(b) + 1, 0, copy);
            selected = copy.id;
            draw();
            drawInspector();
        };
        $('#delete-block').onclick = () => {
            if (!confirm('Hapus blok ini?')) return;
            snapshot();
            schema.blocks = schema.blocks.filter(x => x.id !== b.id);
            selected = null;
            draw();
            drawInspector();
        };
    }

    document.querySelectorAll('.block-add').forEach(btn => btn.addEventListener('click', () => {
        snapshot();
        const b = make(btn.dataset.type);
        schema.blocks.push(b);
        selected = b.id;
        draw();
        drawInspector();
    }));
    $('#undo').onclick = () => {
        if (!history.length) return;
        future.push(JSON.stringify(schema));
        schema = JSON.parse(history.pop());
        selected = null;
        draw();
        drawInspector();
    };
    $('#redo').onclick = () => {
        if (!future.length) return;
        history.push(JSON.stringify(schema));
        schema = JSON.parse(future.pop());
        selected = null;
        draw();
        drawInspector();
    };
    $('#preview').onclick = () => {
        const w = window.open('', '_blank');
        if (!w) return;
        w.document.write('<!doctype html><html><head><title>Preview template</title><script src="https://cdn.tailwindcss.com"><\/script></head><body class="bg-stone-50"><main class="mx-auto max-w-3xl space-y-8 p-8">' + schema.blocks.filter(b => b.visible).map(b => `<section style="text-align:${esc(b.style?.align || 'center')};color:${esc(b.style?.color || '#444444')}" class="rounded-xl bg-white p-6">${b.type === 'heading' ? `<h2 class="font-serif text-4xl">${esc(b.content?.text)}</h2>` : b.type === 'paragraph' || b.type === 'html' ? `<div>${esc((b.content?.html || '').replace(/<[^>]*>/g, ''))}</div>` : b.type === 'quote' ? `<blockquote>${esc(b.content?.text)}</blockquote>` : b.type === 'divider' ? '<hr>' : `<div>${esc(b.content?.text || b.content?.label || labels[b.type])}</div>`}</section>`).join('') + '</main></body></html>');
        w.document.close();
    };
    form.addEventListener('submit', () => {
        schema.version = 2;
        schemaInput.value = JSON.stringify(schema);
    });
    draw();
})();
