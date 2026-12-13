<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Editor Undangan — SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        :root{--si-green:#183b32;--si-ivory:#f5f0e7;--si-gold:#c5a46d;--si-ink:#252525}
        *{box-sizing:border-box}
        body{margin:0;background:var(--si-ivory);color:var(--si-ink);font-family:Inter,ui-sans-serif,system-ui,sans-serif}
        .si-panel{background:#fff;border:1px solid #e7e0d5;border-radius:18px}
        .si-field{width:100%;border:1px solid #ddd5c8;border-radius:10px;padding:10px 12px;background:#fff;font-size:13px}
        .si-field:focus{outline:2px solid #c5a46d55;border-color:var(--si-gold)}
        .si-label{display:block;margin:12px 0 5px;font-size:11px;font-weight:700;letter-spacing:.04em;color:#766d60;text-transform:uppercase}
        .si-button{border:1px solid #e7e0d5;border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;background:#fff}
        .si-button-primary{background:var(--si-green);border-color:var(--si-green);color:white}
        .si-button-gold{background:#f5ead4;border-color:#ead8b6;color:#6b4d1e}
        .si-tree-item{border:1px solid #eee8df;border-radius:12px;background:#fff;padding:10px;margin-top:8px}
        .si-tree-item.active{border-color:var(--si-gold);box-shadow:0 0 0 2px #c5a46d22}
        .si-tree-children{margin:8px 0 0 14px;padding-left:12px;border-left:1px solid #e7e0d5}
        .si-preview{background:#fff;border:1px solid #e7e0d5;border-radius:22px;min-height:70vh;overflow:hidden}
        .si-render-block{position:relative;margin:0 0 12px}
        .si-block-inner{min-width:0}
        .si-render-block img{max-width:100%;height:auto}
        .si-add-list{display:flex;flex-wrap:wrap;gap:6px;margin-top:9px}
        .si-add-list button{border:1px solid #e6ddcf;border-radius:8px;background:#fbf8f2;padding:6px 8px;font-size:10px;color:#46564d}
        .si-muted{font-size:11px;color:#918779;line-height:1.55}
        .si-toast{position:fixed;right:18px;bottom:18px;z-index:80;max-width:360px;border-radius:12px;padding:12px 16px;background:#183b32;color:#fff;box-shadow:0 12px 35px #0002;font-size:13px}
        .si-toast.error{background:#9f3030}
        .si-component-modal{position:fixed;inset:0;z-index:70;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(25,32,28,.58);backdrop-filter:blur(5px)}
        .si-component-modal.open{display:flex}
        .si-component-dialog{display:flex;flex-direction:column;width:min(900px,100%);max-height:min(90vh,900px);overflow:hidden;background:#fff;border:1px solid #e7e0d5;border-radius:22px;box-shadow:0 25px 80px #0003}
        .si-component-modal-body{overflow-y:auto;padding:24px}
        .si-component-modal .tox-tinymce{max-width:100%}
        @media(max-width:640px){.si-component-modal{padding:10px}.si-component-dialog{max-height:94vh;border-radius:16px}.si-component-modal-body{padding:16px}} 
        @media(max-width:1023px){.si-editor-grid{grid-template-columns:1fr!important}.si-side{position:static!important;max-height:none!important}.si-preview{min-height:50vh}}
    </style>
</head>
<body>
<form method="POST" action="{{ route('builder.update', $invitation) }}" id="invitation-editor">
    @csrf
    @method('PUT')
    <input type="hidden" name="blocks_json" id="blocks-json">

    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 px-4 py-3 backdrop-blur">
        <div class="mx-auto flex max-w-[1700px] flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-emerald-800">← Kembali ke undangan saya</a>
                <div class="mt-1 font-semibold tracking-wide">SATYAINVITE <span class="font-normal text-stone-400">/ Invitation Studio</span></div>
                <div class="text-xs text-stone-500">{{ data_get($invitation->template_snapshot, 'template_name', 'Template undangan') }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('builder.preview', $invitation) }}" target="_blank" class="si-button">Lihat halaman</a>
                <button type="submit" name="status" value="draft" class="si-button">Simpan Draft</button>
                <button type="submit" name="status" value="published" class="si-button si-button-primary">Publikasikan</button>
            </div>
        </div>
    </header>

    <main class="si-editor-grid mx-auto grid max-w-[1700px] items-start gap-5 p-4 xl:grid-cols-[340px_minmax(0,1fr)] xl:p-6">
        <aside class="si-side space-y-4 xl:sticky xl:top-24 xl:max-h-[calc(100vh-120px)] xl:overflow-y-auto">
            <section class="si-panel p-5">
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Informasi undangan</p>
                <h1 class="mt-2 text-xl font-semibold">Data mempelai</h1>
                <label class="si-label">Nama mempelai pria</label>
                <input class="si-field" name="groom_name" maxlength="80" required value="{{ old('groom_name', $invitation->groom_name) }}">
                <label class="si-label">Nama mempelai wanita</label>
                <input class="si-field" name="bride_name" maxlength="80" required value="{{ old('bride_name', $invitation->bride_name) }}">
                <div class="mt-4 rounded-xl bg-[#f5f0e7] p-3 text-xs leading-6">
                    <div class="font-semibold text-emerald-900">Alamat undangan</div>
                    <div class="break-all">{{ url('/i/'.$invitation->slug) }}</div>
                    <div class="mt-1 text-stone-500">Aktif sampai {{ $invitation->expires_at?->format('d M Y') ?? 'Tidak dibatasi' }}</div>
                </div>
            </section>

            <section class="si-panel p-5" id="guest-manager"
                data-list-url="{{ route('builder.recipients.index', $invitation) }}"
                data-store-url="{{ route('builder.recipients.store', $invitation) }}">
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Undangan personal</p>
                <h2 class="mt-1 text-lg font-semibold">Daftar nama tamu</h2>
                <p class="si-muted mt-2">Satu nama untuk setiap kolom. Tambahkan kolom sesuai jumlah tamu, lalu buat semua link sekaligus.</p>
                <div id="guest-name-fields" class="mt-3 space-y-2">
                    <div class="guest-name-row flex items-center gap-2">
                        <input class="si-field guest-name" type="text" maxlength="120" placeholder="Masukkan nama tamu">
                        <button type="button" class="si-button guest-remove" aria-label="Hapus kolom nama" disabled>✕</button>
                    </div>
                </div>
                <button type="button" id="guest-add-field" class="si-button mt-3 w-full">＋ Tambah Kolom Input</button>
                <button type="button" id="guest-create-links" class="si-button si-button-primary mt-2 w-full">Buat Link Undangan</button>
                <p id="guest-manager-message" class="si-muted mt-2" role="status"></p>
                <div class="mt-5 border-t border-stone-100 pt-4">
                    <h3 class="text-sm font-semibold">Link undangan tamu</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[430px] text-left text-xs">
                            <thead><tr class="border-b border-stone-200 text-stone-500"><th class="py-2 pr-2">Nama tamu</th><th class="py-2 pr-2">Link personal</th><th class="py-2 text-right">Aksi</th></tr></thead>
                            <tbody id="guest-recipient-list"><tr><td colspan="3" class="py-3 text-stone-400">Memuat daftar tamu...</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="si-panel p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Konten undangan</p>
                        <h2 class="mt-1 text-lg font-semibold">Struktur & komponen</h2>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-800">Izin Master</span>
                </div>
                <p class="si-muted mt-2">Pilih komponen untuk mengubah konten yang diizinkan Master. Struktur section, block, urutan, dan tata letak dikunci agar desain template tetap konsisten.</p>
                <div id="block-tree" class="mt-3"></div>
                <div id="no-blocks" class="mt-3 hidden rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Template ini belum memiliki komponen. Silakan hubungi Master untuk menyiapkan struktur dan izin penambahan.</div>
            </section>

            <section class="si-panel p-5">
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Pengaturan komponen</p>
                <h2 class="mt-1 text-lg font-semibold">Editor komponen</h2>
                <p class="si-muted mt-2">Pilih komponen pada panel struktur atau langsung pada pratinjau. Pengaturan akan terbuka dalam jendela popup yang lebih luas.</p>
            </section>
        </aside>

        <section class="min-w-0">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Live preview</p>
                    <h2 class="text-lg font-semibold">Pratinjau undangan</h2>
                    <p class="si-muted">Tampilan pratinjau mengikuti template Master dan diperbarui saat Anda mengubah konten.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="si-button" data-device="100%">Desktop</button>
                    <button type="button" class="si-button" data-device="768px">Tablet</button>
                    <button type="button" class="si-button" data-device="390px">Mobile</button>
                </div>
            </div>
            <div class="si-preview p-5 md:p-10" id="invitation-live-preview">
                <div class="mx-auto max-w-3xl" id="invitation-preview-content">
                    @forelse(($invitation->blocks ?? []) as $block)
                        @if($block['visible'] ?? true)
                            @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
                        @endif
                    @empty
                        <div class="py-24 text-center text-stone-400">Belum ada konten template.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
</form>

<div id="si-component-modal" class="si-component-modal" aria-hidden="true">
    <div class="si-component-dialog" role="dialog" aria-modal="true" aria-labelledby="inspector-title">
        <div class="flex items-center justify-between gap-4 border-b border-stone-200 px-6 py-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Pengaturan komponen</p>
                <h2 class="mt-1 text-xl font-semibold" id="inspector-title">Pilih komponen</h2>
            </div>
            <button type="button" class="si-button" data-close-inspector aria-label="Tutup pengaturan">✕</button>
        </div>
        <div id="block-inspector" class="si-component-modal-body">
            <p class="si-muted">Pilih salah satu komponen untuk melihat pengaturan yang tersedia.</p>
        </div>
        <div class="flex justify-end border-t border-stone-200 bg-stone-50 px-6 py-4">
            <button type="button" class="si-button si-button-primary" data-close-inspector>Selesai</button>
        </div>
    </div>
</div>
<div id="si-toast" class="si-toast hidden" role="status"></div>
<input type="file" id="si-file-picker" class="hidden">


<script>
(function () {
    const panel = document.getElementById('guest-manager');
    if (!panel) return;
    const fields = document.getElementById('guest-name-fields');
    const addButton = document.getElementById('guest-add-field');
    const createButton = document.getElementById('guest-create-links');
    const list = document.getElementById('guest-recipient-list');
    const message = document.getElementById('guest-manager-message');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

 function googleMapEmbedUrl(raw){
   try {
     const u = new URL(String(raw || '').trim());
     const host = u.hostname.toLowerCase();
     if (['maps.app.goo.gl','goo.gl'].includes(host)) return u.href;
     if (!['google.com','www.google.com','maps.google.com','google.co.id','www.google.co.id','maps.google.co.id'].includes(host) || (u.pathname !== '/' && !u.pathname.startsWith('/maps'))) return '';
     if (u.pathname.startsWith('/maps/embed')) return u.href;
     let query = '';
     const data = u.href.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/);
     const at = u.href.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/);
     if (data) query = data[1] + ',' + data[2];
     else if (at) query = at[1] + ',' + at[2];
     else query = u.searchParams.get('ll') || u.searchParams.get('q') || u.searchParams.get('query') || u.searchParams.get('destination') || '';
     if (!query) { const m = u.pathname.match(/\/maps\/(?:place|search)\/([^/]+)/); if (m) query = decodeURIComponent(m[1]).replace(/\+/g,' '); }
     return query ? 'https://www.google.com/maps?q=' + encodeURIComponent(query) + '&output=embed' : '';
   } catch (e) { return ''; }
 }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }
    function setMessage(text, error) {
        message.textContent = text || '';
        message.className = 'si-muted mt-2 ' + (error ? 'text-rose-700' : 'text-emerald-800');
    }
    function refreshRemoveButtons() {
        const rows = fields.querySelectorAll('.guest-name-row');
        rows.forEach(function (row) {
            row.querySelector('.guest-remove').disabled = rows.length === 1;
            row.querySelector('.guest-remove').classList.toggle('opacity-40', rows.length === 1);
        });
    }
    function addField(value) {
        const row = document.createElement('div');
        row.className = 'guest-name-row flex items-center gap-2';
        row.innerHTML = '<input class="si-field guest-name" type="text" maxlength="120" placeholder="Masukkan nama tamu" value="' + escapeHtml(value || '') + '">' +
            '<button type="button" class="si-button guest-remove" aria-label="Hapus kolom nama">✕</button>';
        fields.appendChild(row);
        refreshRemoveButtons();
        row.querySelector('input').focus();
    }
    function renderRecipients(recipients) {
        if (!recipients || !recipients.length) {
            list.innerHTML = '<tr><td colspan="3" class="py-3 text-stone-400">Belum ada link personal. Tambahkan nama tamu untuk memulai.</td></tr>';
            return;
        }
        list.innerHTML = recipients.map(function (recipient) {
            return '<tr class="border-b border-stone-100">' +
                '<td class="py-3 pr-2 font-semibold text-stone-700">' + escapeHtml(recipient.name) + '</td>' +
                '<td class="max-w-[150px] truncate py-3 pr-2 text-stone-500" title="' + escapeHtml(recipient.url) + '">' + escapeHtml(recipient.url) + '</td>' +
                '<td class="py-3 text-right"><div class="inline-flex gap-1"><button type="button" class="si-button guest-copy" data-url="' + escapeHtml(recipient.url) + '">Copy</button>' +
                '<button type="button" class="si-button guest-delete" data-id="' + Number(recipient.id) + '" aria-label="Hapus tamu">✕</button></div></td></tr>';
        }).join('');
    }
    async function loadRecipients() {
        try {
            const response = await fetch(panel.dataset.listUrl, {headers:{'Accept':'application/json'}});
            if (!response.ok) throw new Error('Daftar tamu tidak dapat dimuat.');
            const data = await response.json();
            renderRecipients(data.recipients || []);
        } catch (error) {
            list.innerHTML = '<tr><td colspan="3" class="py-3 text-rose-600">' + escapeHtml(error.message) + '</td></tr>';
        }
    }
    addButton.addEventListener('click', function () { addField(''); });
    fields.addEventListener('click', function (event) {
        const remove = event.target.closest('.guest-remove');
        if (!remove || remove.disabled) return;
        remove.closest('.guest-name-row').remove();
        refreshRemoveButtons();
    });
    createButton.addEventListener('click', async function () {
        const names = Array.from(fields.querySelectorAll('.guest-name')).map(input => input.value.trim()).filter(Boolean);
        if (!names.length) { setMessage('Masukkan minimal satu nama tamu.', true); return; }
        createButton.disabled = true;
        createButton.textContent = 'Membuat link...';
        try {
            const response = await fetch(panel.dataset.storeUrl, {
                method:'POST',
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({names:names})
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const validation = data.errors ? Object.values(data.errors).flat()[0] : null;
                throw new Error(validation || data.message || 'Gagal membuat link personal.');
            }
            setMessage(data.message || 'Link personal berhasil dibuat.');
            fields.innerHTML = '';
            addField('');
            await loadRecipients();
        } catch (error) {
            setMessage(error.message, true);
        } finally {
            createButton.disabled = false;
            createButton.textContent = 'Buat Link Undangan';
        }
    });
    list.addEventListener('click', async function (event) {
        const copy = event.target.closest('.guest-copy');
        if (copy) {
            const url = copy.dataset.url;
            try {
                await navigator.clipboard.writeText(url);
                copy.textContent = 'Tersalin';
                setTimeout(() => copy.textContent = 'Copy', 1600);
            } catch (error) {
                const helper = document.createElement('textarea');
                helper.value = url;
                document.body.appendChild(helper);
                helper.select();
                document.execCommand('copy');
                helper.remove();
                copy.textContent = 'Tersalin';
                setTimeout(() => copy.textContent = 'Copy', 1600);
            }
            return;
        }
        const remove = event.target.closest('.guest-delete');
        if (remove && confirm('Hapus link personal tamu ini?')) {
            try {
                const response = await fetch(panel.dataset.listUrl + '/' + remove.dataset.id, {
                    method:'DELETE',
                    headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}
                });
                if (!response.ok) throw new Error('Link tamu gagal dihapus.');
                await loadRecipients();
                setMessage('Link tamu berhasil dihapus.');
            } catch (error) { setMessage(error.message, true); }
        }
    });
    refreshRemoveButtons();
    loadRecipients();
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
    'use strict';

    const initialBlocks = @json($invitation->blocks ?? []);
    const galleryUploadSession = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : ('gallery-' + Date.now() + '-' + Math.random().toString(16).slice(2));
    const blocks = JSON.parse(JSON.stringify(Array.isArray(initialBlocks) ? initialBlocks : []));
    const form = document.getElementById('invitation-editor');
    const hidden = document.getElementById('blocks-json');
    const tree = document.getElementById('block-tree');
    const inspector = document.getElementById('block-inspector');
    const inspectorTitle = document.getElementById('inspector-title');
    const inspectorModal = document.getElementById('si-component-modal');
    const previewContent = document.getElementById('invitation-preview-content');
    const filePicker = document.getElementById('si-file-picker');
    const toast = document.getElementById('si-toast');
    const uploadUrl = @json(route('builder.media.store', $invitation));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const labels = {
        modal:'Wedding Gift / Amplop Digital', google_map:'Google Maps', wedding_event:'Wedding Event / Akad & Resepsi', heading:'Heading', paragraph:'Teks / Rich Text', image:'Gambar', gallery:'Galeri Foto',
        audio:'Musik / Audio', video:'Video', file:'File', button:'Tombol', quote:'Kutipan',
        divider:'Pemisah', spacer:'Jarak', countdown:'Countdown', html:'HTML',
        section:'Section', container:'Container', row:'Row / Grid', column:'Column', card:'Card', columns:'Columns'
    };
    const defaults = {
        heading:{text:'Judul undangan',level:'h2'},
        paragraph:{html:'<p>Tulis informasi undangan Anda di sini.</p>'},
        image:{media_id:null,alt:'Foto undangan',caption:''},
        gallery:{items:[]},
        audio:{media_id:null,loop:true},
        video:{media_id:null},
        file:{media_id:null,label:'Unduh informasi'},
        button:{text:'Lihat informasi',url:'#'},
        quote:{text:'Tuliskan kutipan Anda',author:''},
        divider:{}, spacer:{height:40},
        countdown:{label:'Countdown Times',date:'',background_image_url:'',overlay_opacity:45,button_text:'Save The Date'},
        html:{html:'<p>Konten tambahan</p>'}, google_map:{map_url:''}, wedding_event:{logo_text:'I ♥ D',couple_names:'Akad Nikah',background_color:'#183b32',background_image_media_id:null,overlay_opacity:65,event_1_title:'Akad Nikah',event_1_date:'Minggu, 12 Desember 20xx',event_1_time:'08.30 WITA s.d Selesai',event_1_venue:'Kediaman Mempelai Wanita',event_1_address:'Alamat acara pertama',event_1_map_url:'',event_2_title:'Resepsi',event_2_date:'Minggu, 12 Desember 20xx',event_2_time:'08.30 WITA s.d Selesai',event_2_venue:'Kediaman Mempelai Wanita',event_2_address:'Alamat acara kedua',event_2_map_url:''}
    };
    const mediaById = {};
    const initialMediaByBlock = {};
    const initialGalleryByBlock = {};
    const initialBackgroundByBlock = {};
    let selectedId = null;
    let pendingUpload = null;
    let activeUploadPromise = Promise.resolve();
    let submittingAfterUploads = false;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }
    function notify(message, isError) {
        toast.textContent = message;
        toast.classList.remove('hidden', 'error');
        if (isError) toast.classList.add('error');
        window.clearTimeout(notify.timer);
        notify.timer = window.setTimeout(function () { toast.classList.add('hidden'); }, 4200);
    }
    function findBlock(id, list, parent) {
        list = list || blocks;
        parent = parent || null;
        for (let i = 0; i < list.length; i++) {
            const block = list[i];
            if (String(block.id) === String(id)) return {block:block, list:list, index:i, parent:parent};
            const nested = findBlock(id, Array.isArray(block.children) ? block.children : [], block);
            if (nested) return nested;
        }
        return null;
    }
    function newId() {
        return 'user-' + (window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random().toString(16).slice(2));
    }
    function renderTree(items, depth) {
        let html = '';
        (items || []).forEach(function (block) {
            const active = String(block.id) === String(selectedId);
            const nested = Array.isArray(block.children) && block.children.length > 0;
            html += '<div class="si-tree-item ' + (active ? 'active' : '') + '" data-tree-id="' + escapeHtml(block.id) + '">';
            html += '<div class="flex items-center justify-between gap-2">';
            html += '<button type="button" data-select="' + escapeHtml(block.id) + '" class="min-w-0 flex-1 truncate text-left text-xs font-bold text-stone-700">' + escapeHtml(labels[block.type] || block.type) + '</button>';
            html += '<span class="text-[9px] text-stone-400">' + (nested ? 'Layout' : 'Konten') + '</span>';
            html += '</div>';
            if (nested) html += '<div class="si-tree-children">' + renderTree(block.children, (depth || 0) + 1) + '</div>';
            html += '</div>';
        });
        return html;
    }

    function field(label, key, value, type) {
        type = type || 'text';
        return '<label class="si-label">' + escapeHtml(label) + '</label><input class="si-field" type="' + type + '" data-field="' + escapeHtml(key) + '" value="' + escapeHtml(value == null ? '' : value) + '">';
    }
    function textarea(label, key, value) {
        return '<label class="si-label">' + escapeHtml(label) + '</label><textarea class="si-field" rows="4" data-field="' + escapeHtml(key) + '">' + escapeHtml(value || '') + '</textarea>';
    }
    function uploadControl(purpose, text, multiple) {
        return '<div class="mt-3 rounded-xl border border-dashed border-emerald-200 bg-emerald-50 p-3"><div class="text-xs font-bold text-emerald-900">' + escapeHtml(text) + '</div><p class="si-muted mt-1">File akan disimpan pada media milik undangan ini.</p><button type="button" class="si-button si-button-primary mt-2" data-upload="' + purpose + '" data-multiple="' + (multiple ? '1' : '0') + '">＋ Upload ' + escapeHtml(text) + '</button></div>';
    }
    function initRichTextEditor(block) {
        const textarea = document.getElementById('si-richtext-editor');
        if (!textarea || !window.tinymce) return;
        window.tinymce.remove('#si-richtext-editor');
        window.tinymce.init({
            selector: '#si-richtext-editor',
            license_key: 'gpl',
            height: 300,
            menubar: false,
            branding: false,
            promotion: false,
            plugins: 'lists link autolink code',
            toolbar: 'undo redo | blocks | bold italic underline | forecolor | alignleft aligncenter alignright | bullist numlist | link | removeformat',
            block_formats: 'Paragraf=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
            content_style: 'body{font-family:Inter,Arial,sans-serif;font-size:14px;line-height:1.7;color:#252525} p{margin:0 0 10px}',
            setup: function (editor) {
                editor.on('init', function () {
                    editor.setContent(block.content && block.content.html ? block.content.html : '');
                });
                editor.on('change keyup undo redo', function () {
                    block.content = block.content || {};
                    block.content.html = editor.getContent();
                    renderPreview();
                });
            }
        });
    }

    function renderInspector() {
        const found = selectedId ? findBlock(selectedId) : null;
        if (!found) {
            inspectorTitle.textContent = 'Pilih komponen';
            inspector.innerHTML = '<p class="si-muted">Pilih komponen pada struktur undangan untuk melihat pengaturan yang diizinkan Master.</p>';
            return;
        }
        const block = found.block;
        const content = block.content || {};
        const style = block.style || {};
        const permissions = block.permissions || {};
        const layoutTypes = ['section','container','row','column','card','columns','divider','spacer'];
        const mediaTypes = ['image','gallery','audio','video','file'];
        const giftMethods = Array.isArray(content.allowed_methods) ? content.allowed_methods : ['qris','bank'];
        const canText = (!layoutTypes.includes(block.type) && permissions.user_can_edit_text !== false) || (block.type === 'modal' && giftMethods.includes('bank'));
        const canMedia = (mediaTypes.includes(block.type) && permissions.user_can_replace_image !== false) || (block.type === 'modal' && giftMethods.includes('qris'));
        const canChangeEventBackground = block.type === 'wedding_event' && permissions.user_can_change_background === true;
        let html = '<div class="mb-3 rounded-xl bg-[#f5f0e7] p-3"><div class="text-xs font-bold text-emerald-900">' + escapeHtml(labels[block.type] || block.type) + '</div><div class="si-muted mt-1">Komponen ini sedang dipilih. Pengaturan yang tersedia mengikuti izin dari Master.</div></div>';

        if (canText) {
            if (block.type === 'wedding_event') {
                [1,2].forEach(function(n){html += '<div class="mt-3 rounded-xl border border-stone-200 p-3"><div class="mb-2 text-sm font-bold text-emerald-900">Agenda '+n+'</div>';[['Judul acara','title'],['Tanggal','date'],['Waktu','time'],['Nama tempat','venue'],['Alamat lengkap','address'],['Link Google Maps','map_url']].forEach(function(pair){html += field(pair[0], 'event_'+n+'_'+pair[1], content['event_'+n+'_'+pair[1]] || '');});html += '</div>';});
            } else if (block.type === 'google_map') {
                html += field('Link Google Maps', 'map_url', content.map_url || '');
                html += '<p class="si-muted mt-2">Tempel link dari menu Bagikan di Google Maps. Peta akan muncul otomatis pada undangan.</p>';
            } else if (block.type === 'modal' && giftMethods.includes('bank')) {
                const firstName = content.gift_person_1_name || 'Mempelai Wanita';
                const secondName = content.gift_person_2_name || 'Mempelai Pria';
                html += '<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3"><div class="mb-2 text-sm font-bold text-emerald-950">Rekening ' + escapeHtml(firstName) + '</div>';
                html += field('Nomor rekening', 'account_number_1', content.account_number_1 || '');
                html += field('Nama bank', 'bank_1', content.bank_1 || '') + '</div>';
                html += '<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3"><div class="mb-2 text-sm font-bold text-emerald-950">Rekening ' + escapeHtml(secondName) + '</div>';
                html += field('Nomor rekening', 'account_number_2', content.account_number_2 || '');
                html += field('Nama bank', 'bank_2', content.bank_2 || '') + '</div>';
            } else if (block.type === 'heading') {
                html += field('Teks judul', 'text', content.text);
            } else if (block.type === 'paragraph' || block.type === 'html') {
                html += '<label class="si-label">Konten rich text</label>';
                html += '<textarea id="si-richtext-editor" class="si-field" rows="12">' + escapeHtml(content.html || '') + '</textarea>';
                html += '<p class="si-muted mt-2">Gunakan toolbar untuk format teks, heading, daftar, tautan, dan perataan.</p>';
            } else if (block.type === 'image') {
                html += field('Teks alternatif', 'alt', content.alt);
                html += field('Keterangan foto', 'caption', content.caption);
            } else if (block.type === 'audio') {
                html += '<label class="mt-3 flex items-center gap-2 text-xs"><input type="checkbox" data-field="loop" ' + (content.loop ? 'checked' : '') + '> Ulangi musik (loop)</label>';
            } else if (block.type === 'file') {
                html += field('Nama tombol file', 'label', content.label);
            } else if (block.type === 'button') {
                html += field('Teks tombol', 'text', content.text);
                html += field('Alamat tautan', 'url', content.url);
            } else if (block.type === 'quote') {
                html += textarea('Kutipan', 'text', content.text);
                html += field('Penulis', 'author', content.author);
            } else if (block.type === 'countdown') {
                html += field('Judul countdown', 'label', content.label);
                html += field('Tanggal acara', 'date', content.date, 'date');
            } else if (block.type === 'gallery') {
                const maxImages = Math.max(1, Math.min(30, Number(content.max_images) || 5));
                const currentImages = Array.isArray(content.items) ? content.items.length : 0;
                html += '<div class="si-muted">'+currentImages+' dari '+maxImages+' foto telah digunakan. Batas ditentukan oleh Master.</div>';
            }
        }

        if (canMedia) {
            if (block.type === 'modal' && giftMethods.includes('qris')) {
                const firstName = content.gift_person_1_name || 'Mempelai Wanita';
                const secondName = content.gift_person_2_name || 'Mempelai Pria';
                html += '<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3"><div class="mb-2 text-sm font-bold text-emerald-950">QRIS ' + escapeHtml(firstName) + '</div>' + uploadControl('gift_qris_1', 'QRIS ' + firstName, false) + '</div>';
                html += '<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3"><div class="mb-2 text-sm font-bold text-emerald-950">QRIS ' + escapeHtml(secondName) + '</div>' + uploadControl('gift_qris_2', 'QRIS ' + secondName, false) + '</div>';
            }
            if (block.type === 'image') html += uploadControl('image', 'Gambar', false);
            if (block.type === 'gallery' && (Array.isArray(content.items) ? content.items.length : 0) < Math.max(1, Math.min(30, Number(content.max_images) || 5))) html += uploadControl('gallery', block.content.component_variant === 'gallery-loop' ? 'Foto Gallery Loop' : 'Foto galeri', true);
            if (block.type === 'audio') html += uploadControl('audio', 'Musik / Audio', false);
            if (block.type === 'video') html += uploadControl('video', 'Video', false);
            if (block.type === 'file') html += uploadControl('file', 'Dokumen', false);
            if (block.type === 'gallery' && Array.isArray(content.items) && content.items.length) {
                html += '<div class="mt-3 space-y-2"><div class="si-label">Foto di galeri</div>';
                content.items.forEach(function (item, index) {
                    html += '<div class="flex items-center justify-between rounded-lg bg-stone-50 p-2 text-xs"><span>Foto ' + (index + 1) + '</span><button type="button" data-remove-gallery="' + index + '" class="text-rose-600">Hapus</button></div>';
                });
                html += '</div>';
            }
        }

        if (block.type === 'image' && canMedia && content.media_id) {
            html += '<button type="button" data-clear-image class="mt-3 w-full rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Hapus gambar yang dipilih</button>';
        }

        const isLayoutCard = ['section','card'].includes(block.type);
        const canChangeBackground = isLayoutCard && permissions.user_can_change_background === true;
        if (canChangeEventBackground) {
            const eventBgId = content.background_image_media_id;
            const eventBgUrl = eventBgId && mediaById[eventBgId] ? mediaById[eventBgId] : initialBackgroundByBlock[block.id] || '';
            html += '<div class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50/50 p-3"><div class="text-xs font-bold text-emerald-950">Background Wedding Event</div><p class="si-muted mt-1">Pilih warna atau unggah foto sendiri untuk mengganti background acara.</p>';
            if (eventBgUrl) html += '<img src="'+escapeHtml(eventBgUrl)+'" alt="Background Wedding Event" class="mt-2 h-28 w-full rounded-lg object-cover">';
            html += '<label class="si-label">Warna background</label><input class="h-10 w-full rounded-lg border border-stone-300 p-1" type="color" data-field="background_color" value="'+escapeHtml(content.background_color || '#183b32')+'">';
            html += uploadControl('wedding_event_background', 'Foto background Wedding Event', false);
            html += '<label class="si-label">Gelap overlay ('+Math.max(0,Math.min(90,Number(content.overlay_opacity??65)))+'%)</label><input class="si-field" type="range" min="0" max="90" data-field="overlay_opacity" value="'+Math.max(0,Math.min(90,Number(content.overlay_opacity??65)))+'">';
            if (eventBgId || eventBgUrl) html += '<button type="button" data-clear-event-background class="mt-2 w-full rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-700">Hapus foto, gunakan warna</button>';
            html += '</div>';
        }
        const canChangeRadius = isLayoutCard && permissions.user_can_change_radius === true;
        const canChangeSpacing = isLayoutCard && permissions.user_can_change_spacing === true;
        if (canChangeBackground) {
            html += '<div class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50/50 p-3"><div class="text-xs font-bold text-emerald-950">Background '+escapeHtml(labels[block.type])+'</div>';
            html += '<label class="si-label">Warna background</label><input class="h-10 w-full rounded-lg border border-stone-300 p-1" type="color" data-style="backgroundColor" value="'+escapeHtml(style.backgroundColor || '#ffffff')+'">';
            html += '<label class="si-label">Ukuran gambar</label><select class="si-field" data-style="backgroundSize"><option value="cover" '+((style.backgroundSize||'cover')==='cover'?'selected':'')+'>Cover</option><option value="contain" '+(style.backgroundSize==='contain'?'selected':'')+'>Contain</option><option value="auto" '+(style.backgroundSize==='auto'?'selected':'')+'>Asli</option></select>';
            html += '<label class="si-label">Posisi gambar</label><select class="si-field" data-style="backgroundPosition">'+[['center','Tengah'],['top','Atas'],['bottom','Bawah'],['left','Kiri'],['right','Kanan'],['center top','Tengah atas'],['center bottom','Tengah bawah']].map(function(x){return '<option value="'+x[0]+'" '+((style.backgroundPosition||'center')===x[0]?'selected':'')+'>'+x[1]+'</option>';}).join('')+'</select>';
            html += '<label class="si-label">Pengulangan</label><select class="si-field" data-style="backgroundRepeat">'+[['no-repeat','Tidak diulang'],['repeat','Ulangi'],['repeat-x','Horizontal'],['repeat-y','Vertikal']].map(function(x){return '<option value="'+x[0]+'" '+((style.backgroundRepeat||'no-repeat')===x[0]?'selected':'')+'>'+x[1]+'</option>';}).join('')+'</select>';
            html += uploadControl(block.type === 'section' ? 'section_background' : 'card_background', 'Gambar background', false);
            if (style.background_image_media_id) html += '<button type="button" data-clear-background class="mt-2 w-full rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-700">Hapus gambar background</button>';
            html += '<p class="si-muted mt-2">Anda dapat mengganti warna atau mengunggah gambar background.</p></div>';
        }
        if (canChangeRadius) {
            html += '<div class="mt-3 rounded-xl border border-stone-200 p-3"><div class="text-xs font-bold text-stone-800">Bentuk sudut</div><label class="si-label">Radius sudut</label><select class="si-field" data-style="borderRadius">'+[['0px','Kotak'],['8px','Sedikit rounded'],['16px','Rounded'],['24px','Extra rounded'],['9999px','Pill / sangat bulat']].map(function(x){return '<option value="'+x[0]+'" '+((style.borderRadius||'16px')===x[0]?'selected':'')+'>'+x[1]+'</option>';}).join('')+'</select></div>';
        }
        if (canChangeSpacing) {
            html += '<div class="mt-3 rounded-xl border border-stone-200 p-3"><div class="text-xs font-bold text-stone-800">Jarak dan ruang dalam</div>';
            html += '<label class="si-label">Padding (ruang dalam)</label><select class="si-field" data-style="padding">'+[['0px','Tidak ada'],['8px','Rapat'],['16px','Normal'],['24px','Lega'],['32px','Lebar'],['40px','Sangat lebar']].map(function(x){return '<option value="'+x[0]+'" '+((style.padding||'16px')===x[0]?'selected':'')+'>'+x[1]+'</option>';}).join('')+'</select>';
            html += '<label class="si-label">Jarak antar elemen</label><select class="si-field" data-style="gap">'+[['0px','Tidak ada'],['8px','Rapat'],['12px','Sedang'],['16px','Normal'],['24px','Lega'],['32px','Lebar']].map(function(x){return '<option value="'+x[0]+'" '+((style.gap||'16px')===x[0]?'selected':'')+'>'+x[1]+'</option>';}).join('')+'</select></div>';
        }

        if (permissions.user_can_change_color === true && !layoutTypes.includes(block.type)) {
            html += '<label class="si-label">Warna teks</label><input class="h-10 w-full rounded-lg border border-stone-300 p-1" type="color" data-style="color" value="' + escapeHtml(style.color || '#444444') + '">';
        }
        if (permissions.user_can_change_alignment === true && !layoutTypes.includes(block.type)) {
            html += '<label class="si-label">Perataan</label><select class="si-field" data-style="align">' + [['left','Kiri'],['center','Tengah'],['right','Kanan'],['justify','Rata kiri-kanan']].map(function (pair) { return '<option value="' + pair[0] + '" ' + ((style.align || 'center') === pair[0] ? 'selected' : '') + '>' + pair[1] + '</option>'; }).join('') + '</select>';
        }

        if (!canText && !canMedia && !canChangeEventBackground && permissions.user_can_change_color !== true && permissions.user_can_change_alignment !== true && !canChangeBackground && !canChangeRadius && !canChangeSpacing) {
            html += '<p class="mt-3 rounded-lg bg-stone-50 p-3 text-xs text-stone-500">' +
                (layoutTypes.includes(block.type) ? 'Struktur dan tata letak bagian ini dikelola oleh Master.' : 'Master mengunci pengeditan komponen ini.') +
                '</p>';
        }

        inspectorTitle.textContent = labels[block.type] || block.type;
        inspector.innerHTML = html;
        const clearEventBackgroundButton = inspector.querySelector('[data-clear-event-background]');
        if (clearEventBackgroundButton) clearEventBackgroundButton.addEventListener('click', function () { block.content = block.content || {}; block.content.background_image_media_id = null; delete initialBackgroundByBlock[block.id]; notify('Foto background dilepas. Warna background akan digunakan setelah disimpan.'); renderInspector(); renderPreview(); });
        const clearBackgroundButton = inspector.querySelector('[data-clear-background]');
        if (clearBackgroundButton) clearBackgroundButton.addEventListener('click', function () { block.style = block.style || {}; block.style.background_image_media_id = null; delete initialBackgroundByBlock[block.id]; notify('Gambar background dilepas. Simpan perubahan untuk menerapkan.'); renderInspector(); renderPreview(); });
        const clearImageButton = inspector.querySelector('[data-clear-image]');
        if (clearImageButton) clearImageButton.addEventListener('click', function () {
            if (!window.confirm('Hapus gambar dari undangan ini?')) return;
            block.content = block.content || {};
            block.content.media_id = null;
            delete initialMediaByBlock[block.id];
            notify('Gambar berhasil dilepas. Simpan perubahan untuk menerapkan.');
            renderInspector();
            renderPreview();
        });
        inspectorModal.classList.add('open');
        inspectorModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (canText && (block.type === 'paragraph' || block.type === 'html')) {
            window.setTimeout(function () { initRichTextEditor(block); }, 80);
        }
    }

    function sanitizeHtml(value) {
        const template = document.createElement('template');
        template.innerHTML = String(value || '');
        const allowed = new Set(['P','BR','STRONG','B','EM','I','U','S','UL','OL','LI','A','BLOCKQUOTE','H2','H3','H4','SPAN']);
        template.content.querySelectorAll('*').forEach(function (node) {
            if (!allowed.has(node.tagName)) {
                node.replaceWith(document.createTextNode(node.textContent || ''));
                return;
            }
            Array.from(node.attributes).forEach(function (attribute) { node.removeAttribute(attribute.name); });
        });
        return template.innerHTML;
    }
    function styleString(style, blockId) {
        const map = {backgroundColor:'background-color',borderRadius:'border-radius',fontSize:'font-size',fontWeight:'font-weight',lineHeight:'line-height',letterSpacing:'letter-spacing',maxWidth:'max-width',minHeight:'min-height',gridTemplateColumns:'grid-template-columns',justifyContent:'justify-content',alignItems:'align-items',textTransform:'text-transform'};
        const result = [];
        const align = ['left','center','right','justify'].includes(style.align) ? style.align : 'center';
        result.push('text-align:' + align);
        if (/^#[0-9a-fA-F]{6}$/.test(style.color || '')) result.push('color:' + style.color);
        Object.keys(map).concat(['background','width','padding','margin','gap','display']).forEach(function (key) {
            const value = style[key];
            if (typeof value === 'string' && value && !/[<>;{}]/.test(value)) result.push((map[key] || key) + ':' + value);
        });
        const backgroundUrl = (style.background_image_media_id && mediaById[style.background_image_media_id]) || initialBackgroundByBlock[blockId] || '';
        if (backgroundUrl && /^https?:\/\//i.test(backgroundUrl)) result.push('background-image:url('+backgroundUrl+')');
        ['backgroundSize','backgroundPosition','backgroundRepeat'].forEach(function (key) { const value=style[key]; if (typeof value==='string' && /^(cover|contain|auto|center|top|bottom|left|right|center top|center bottom|no-repeat|repeat|repeat-x|repeat-y)$/.test(value)) result.push(key.replace(/[A-Z]/g,m=>'-'+m.toLowerCase())+':'+value); });
        return result.join(';');
    }
    function mediaUrl(block, index) {
        const id = block.content && block.content.media_id;
        return (id && mediaById[id]) || initialMediaByBlock[block.id] || '';
    }
    // Helper ini berada dalam scope editor agar dapat dipakai saat preview dirender ulang.
    function googleMapEmbedUrl(raw){
      try {
        const u = new URL(String(raw || '').trim());
        const host = u.hostname.toLowerCase();
        if (['maps.app.goo.gl','goo.gl'].includes(host)) return u.href;
        if (!['google.com','www.google.com','maps.google.com','google.co.id','www.google.co.id','maps.google.co.id'].includes(host) || (u.pathname !== '/' && !u.pathname.startsWith('/maps'))) return '';
        if (u.pathname.startsWith('/maps/embed')) return u.href;
        let query = '';
        const data = u.href.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/);
        const at = u.href.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/);
        if (data) query = data[1] + ',' + data[2];
        else if (at) query = at[1] + ',' + at[2];
        else query = u.searchParams.get('ll') || u.searchParams.get('q') || u.searchParams.get('query') || u.searchParams.get('destination') || '';
        if (!query) { const m = u.pathname.match(/\/maps\/(?:place|search)\/([^/]+)/); if (m) query = decodeURIComponent(m[1]).replace(/\+/g,' '); }
        return query ? 'https://www.google.com/maps?q=' + encodeURIComponent(query) + '&output=embed' : '';
      } catch (e) { return ''; }
    }

    function renderInlineIcon(c) { const x=c.inline_icon||{};if(x.enabled!==true)return '';const cls=/^fa-(solid|regular|brands) fa-[a-z0-9-]+$/.test(x.class||'')?x.class:'fa-solid fa-heart';const size=Math.max(10,Math.min(80,Number(x.size)||18));const color=/^#[0-9a-fA-F]{6}$/.test(x.color||'')?x.color:'currentColor';return '<i class="'+escapeHtml(cls)+'" style="font-size:'+size+'px;color:'+color+';line-height:1" aria-hidden="true"></i>'; }
    function renderInlineText(c,text) { const x=c.inline_icon||{};const html=renderInlineIcon(c);return !html?escapeHtml(text):(x.position==='right'?escapeHtml(text)+html:html+escapeHtml(text)); }
    function renderPreviewBlock(block) {
        if (block.visible === false) return '';
        const c = block.content || {};
        const style = block.style || {};
        const type = block.type;
        let body = '';
        const url = mediaUrl(block);
        if (type === 'section' || type === 'container' || type === 'column' || type === 'card' || type === 'row' || type === 'columns') {
            const grid = ['row','columns'].includes(type) ? 'display:grid;grid-template-columns:repeat(' + Math.max(1,Math.min(4,Number(c.columns) || 2)) + ',minmax(0,1fr));gap:1rem;' : '';
            body = '<div class="si-block-inner" style="' + grid + '">' + (block.children || []).map(renderPreviewBlock).join('') + '</div>';
        } else if (type === 'modal') {
            const methods=Array.isArray(c.allowed_methods)?c.allowed_methods:['qris','bank'];
            const q1=c.qris_media_id_1&&mediaById[c.qris_media_id_1]?mediaById[c.qris_media_id_1]:(c.media_id&&mediaById[c.media_id]?mediaById[c.media_id]:'');
            const q2=c.qris_media_id_2&&mediaById[c.qris_media_id_2]?mediaById[c.qris_media_id_2]:'';
            const n1=escapeHtml(c.gift_person_1_name||'Mempelai Wanita'), n2=escapeHtml(c.gift_person_2_name||'Mempelai Pria');
            const qrisCard=(src,name)=>'<div class="rounded-xl border border-amber-200 bg-white p-2 text-center shadow-sm">'+(src?'<img src="'+escapeHtml(src)+'" class="mx-auto aspect-square w-full rounded-lg object-contain" alt="QRIS '+name+'">':'<div class="flex aspect-square items-center justify-center rounded-lg bg-stone-50 text-xs text-stone-400">QRIS belum diunggah</div>')+'<div class="mt-2 text-sm font-semibold text-emerald-950">'+name+'</div></div>';
            const account=(name,number,bank)=>number?'<div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 py-2 text-sm"><span class="font-semibold text-emerald-950">'+name+'</span><span class="text-right text-stone-700">'+escapeHtml(number)+' - '+escapeHtml(bank||'Bank')+'</span></div>':'';
            body='<button type="button" class="inline-flex rounded-full bg-emerald-800 px-6 py-3 text-white">'+escapeHtml(c.trigger_text||'Kirim Hadiah')+'</button><div class="mt-3 rounded-2xl border border-amber-200 bg-gradient-to-br from-[#fffdf8] to-[#f5f0e7] p-4 shadow-sm"><strong class="font-serif text-xl text-emerald-950">'+escapeHtml(c.title||'Wedding Gift')+'</strong>'+(c.description?'<p class="mt-1 text-xs text-stone-500">'+escapeHtml(c.description)+'</p>':'')+(methods.includes('qris')?'<div class="mt-4 grid grid-cols-2 gap-3">'+qrisCard(q1,n1)+qrisCard(q2,n2)+'</div>':'')+(methods.includes('bank')?'<div class="mt-4 rounded-xl border border-amber-100 bg-white/80 px-3"><div class="py-2 text-xs font-bold uppercase tracking-widest text-stone-500">No. Rekening</div>'+account(n1,c.account_number_1,c.bank_1)+account(n2,c.account_number_2,c.bank_2)+'</div>':'')+'</div>';
        } else if (type === 'wedding_event') {
            const op=Math.max(0,Math.min(90,Number(c.overlay_opacity??65)))/100;const bg=(c.background_image_media_id&&mediaById[c.background_image_media_id])||initialBackgroundByBlock[block.id]||'';const bgColor=/^#[0-9a-fA-F]{6}$/.test(c.background_color||'')?c.background_color:'#183b32';const ev=function(n){const val=function(k,d){return escapeHtml(c['event_'+n+'_'+k]||d)};const map=String(c['event_'+n+'_map_url']||'').trim();return '<div class="py-5 text-center text-white"><div class="font-serif text-3xl italic">'+val('title','Acara')+'</div><p class="mt-3 text-sm">'+val('date','Tanggal acara')+'</p><p class="mt-2 text-sm">'+val('time','Waktu acara')+'</p><p class="mt-4 font-semibold">'+val('venue','Nama tempat')+'</p><p class="text-sm italic">'+val('address','Alamat acara')+'</p>'+(map?'<a class="mt-3 inline-flex rounded-xl border-2 border-white px-5 py-2 text-sm" href="'+escapeHtml(map)+'" target="_blank" rel="noopener">⌖ Location</a>':'')+'</div>';};body='<div class="rounded-xl bg-cover bg-center p-6" style="background-color:'+bgColor+';background-image:linear-gradient(rgba(0,0,0,'+op+'),rgba(0,0,0,'+op+'))'+(bg?',url(\''+escapeHtml(bg)+'\')':'')+';min-height:560px"><div class="mx-auto max-w-xl text-center text-white"><div class="mb-8 text-3xl font-serif">'+escapeHtml(c.logo_text||'I ♥ D')+'</div><div class="font-serif text-4xl italic">'+escapeHtml(c.couple_names||'Akad Nikah')+'</div>'+ev(1)+'<hr class="border-white/70">'+ev(2)+'</div></div>';
        } else if (type === 'google_map') {
            const mapUrl = typeof c.map_url === 'string' ? c.map_url.trim() : '';
            const mapEmbed = googleMapEmbedUrl(mapUrl);
            body = mapEmbed ? '<div class="overflow-hidden rounded-2xl border border-stone-200 bg-stone-50"><iframe src="' + escapeHtml(mapEmbed) + '" title="Preview lokasi Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:300px;border:0"></iframe><a class="block px-3 py-2 text-center text-xs font-semibold text-emerald-800" href="' + escapeHtml(mapUrl) + '" target="_blank" rel="noopener noreferrer">Buka di Google Maps ↗</a></div>' : (mapUrl ? '<div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Link pendek atau format ini belum dapat ditampilkan sebagai preview peta. Masukkan link lengkap Google Maps atau link Embed.</div>' : '<div class="rounded-xl border border-dashed border-stone-300 p-6 text-center text-sm text-stone-400">⌖ Link Google Maps belum ditambahkan</div>');
        } else if (type === 'heading') {
            const level = ['h1','h2','h3','h4'].includes(c.level) ? c.level : 'h2';
            body = '<' + level + ' class="inline-flex items-center font-serif ' + (level === 'h1' ? 'text-4xl md:text-5xl' : (level === 'h2' ? 'text-3xl md:text-4xl' : 'text-2xl')) + '" style="gap:' + Math.max(0,Math.min(40,Number((c.inline_icon||{}).gap)||8)) + 'px">' + renderInlineText(c,c.text || '') + '</' + level + '>';
        } else if (type === 'paragraph' || type === 'html') {
            body = '<div class="prose mx-auto max-w-none leading-8">' + sanitizeHtml(c.html || '') + '</div>';
        } else if (type === 'image') {
            const shape = style.imageShape || 'rounded';
            const shapeCss = shape === 'circle' ? 'width:260px;height:260px;aspect-ratio:1;border-radius:50%;' : (shape === 'square' ? 'width:100%;max-width:650px;height:auto;aspect-ratio:1;border-radius:0;' : (shape === 'extra-rounded' ? 'border-radius:24px;' : 'border-radius:12px;'));
            body = url ? '<figure><img src="' + escapeHtml(url) + '" alt="' + escapeHtml(c.alt || '') + '" class="mx-auto max-h-[650px] object-cover" style="display:block;max-width:100%;object-fit:cover;' + shapeCss + '">' + (c.caption ? '<figcaption class="mt-2 text-sm text-stone-500">' + escapeHtml(c.caption) + '</figcaption>' : '') + '</figure>' : '<div class="rounded-xl border border-dashed border-stone-300 p-8 text-center text-sm text-stone-400">Gambar belum ditambahkan</div>';
        } else if (type === 'audio') {
            body = url ? '<audio controls preload="none" class="mx-auto w-full max-w-md" ' + (c.loop ? 'loop' : '') + '><source src="' + escapeHtml(url) + '"></audio>' : '<div class="rounded-xl border border-dashed border-stone-300 p-5 text-center text-sm text-stone-400">Musik belum ditambahkan</div>';
        } else if (type === 'video') {
            body = url ? '<video controls playsinline preload="metadata" class="mx-auto max-h-[550px] w-full rounded-2xl"><source src="' + escapeHtml(url) + '"></video>' : '<div class="rounded-xl border border-dashed border-stone-300 p-8 text-center text-sm text-stone-400">Video belum ditambahkan</div>';
        } else if (type === 'file') {
            body = url ? '<a href="' + escapeHtml(url) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-full bg-emerald-800 px-6 py-3 text-white" style="gap:' + Math.max(0,Math.min(40,Number((c.inline_icon||{}).gap)||8)) + 'px">' + renderInlineText(c,c.label || 'Unduh file') + '</a>' : '<div class="text-sm text-stone-400">Dokumen belum diunggah</div>';
        } else if (type === 'gallery') {
            const maxImages = Math.max(1, Math.min(30, Number(c.max_images) || 5));
            const items = (Array.isArray(c.items) ? c.items : []).slice(0, maxImages);
            const galleryShape = (block.style || {}).imageShape || 'rounded';
            const isLoop = ['gallery-loop','masonry-gallery'].includes(c.component_variant);
            const galleryShapeCss = galleryShape === 'circle' ? 'width:100%;height:auto;aspect-ratio:1;border-radius:50%;' : (galleryShape === 'square' ? 'width:100%;height:auto;aspect-ratio:1;border-radius:0;' : (galleryShape === 'extra-rounded' ? 'height:12rem;border-radius:24px;' : 'height:12rem;border-radius:12px;'));
            const images = items.map(function (item, i) {
                const src = (item.media_id && mediaById[item.media_id]) || ((initialGalleryByBlock[block.id] || [])[i]) || '';
                return src ? '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(item.alt || '') + '" class="w-full object-cover" style="' + galleryShapeCss + (isLoop ? 'margin-bottom:12px;break-inside:avoid;' : '') + '">' : '';
            }).join('');
            body = '<div class="mx-auto max-w-2xl ' + (isLoop ? 'columns-2 gap-3' : 'grid grid-cols-2 gap-3') + '">' + images + '</div>';
        } else if (type === 'button') {
            const safeUrl = /^(https?:\/\/|\/|#)/i.test(c.url || '') ? c.url : '#';
            body = '<a href="' + escapeHtml(safeUrl) + '" class="inline-flex items-center rounded-full bg-emerald-800 px-6 py-3 text-white" style="gap:' + Math.max(0,Math.min(40,Number((c.inline_icon||{}).gap)||8)) + 'px">' + renderInlineText(c,c.text || 'Selengkapnya') + '</a>';
        } else if (type === 'quote') {
            body = '<blockquote class="mx-auto max-w-xl border-l-4 border-amber-300 pl-5 text-left text-xl italic">“' + escapeHtml(c.text || '') + '”' + (c.author ? '<footer class="mt-2 text-sm not-italic text-stone-500">' + escapeHtml(c.author) + '</footer>' : '') + '</blockquote>';
        } else if (type === 'divider') {
            body = '<hr class="mx-auto max-w-xs border-stone-200">';
        } else if (type === 'spacer') {
            body = '<div aria-hidden="true" style="height:' + Math.min(300,Math.max(0,Number(c.height) || 40)) + 'px"></div>';
        } else if (type === 'countdown') {
            const op=Math.max(0,Math.min(90,Number(c.overlay_opacity??45))/100);const units=['Hari','Jam','Menit','Detik'];
            body='<div class="relative overflow-hidden rounded-xl bg-cover bg-center px-4 py-10 text-center text-white" style="min-height:300px;background-image:linear-gradient(rgba(0,0,0,'+op+'),rgba(0,0,0,'+op+')),url(\''+escapeHtml(c.background_image_url||'')+'\')"><div class="font-serif text-3xl italic">'+renderInlineText(c,c.label||'Countdown Times')+'</div><div class="mx-auto mt-8 grid max-w-xl grid-cols-4 gap-2">'+units.map((unit,i)=>'<div><div class="text-2xl">'+['00','00','00','00'][i]+'</div><div class="text-sm">'+unit+'</div></div>').join('')+'</div><span class="mt-7 inline-flex rounded-xl border-2 border-white px-6 py-2">▣ '+escapeHtml(c.button_text||'Save The Date')+'</span></div>';
        }
        return '<section class="si-render-block si-block-' + escapeHtml(type) + '" data-block-id="' + escapeHtml(block.id) + '" data-background-image="' + escapeHtml((style.background_image_media_id && mediaById[style.background_image_media_id]) || initialBackgroundByBlock[block.id] || '') + '" style="' + styleString(style, block.id) + '">' + body + '</section>';
    }
    function captureInitialMedia() {
        document.querySelectorAll('#invitation-preview-content [data-block-id]').forEach(function (element) {
            const id = element.getAttribute('data-block-id');
            const images = Array.from(element.querySelectorAll('img')).map(function (img) { return img.src; });
            const media = element.querySelector('audio source,video source');
            const image = element.querySelector(':scope > figure img');
            const giftImage = element.querySelector('dialog img[alt="QRIS untuk hadiah"]');
            const backgroundImage = element.dataset.backgroundImage || element.querySelector('[data-background-image]')?.dataset.backgroundImage || '';
            if (backgroundImage) initialBackgroundByBlock[id] = backgroundImage;
            if (image) initialMediaByBlock[id] = image.src;
            else if (giftImage) initialMediaByBlock[id] = giftImage.src;
            else if (media) initialMediaByBlock[id] = media.src;
            if (images.length) initialGalleryByBlock[id] = images;
        });
    }
    function renderPreview() {
        previewContent.innerHTML = blocks.map(renderPreviewBlock).join('');
    }
    function draw() {
        tree.innerHTML = renderTree(blocks, 0);
        document.getElementById('no-blocks').classList.toggle('hidden', blocks.length > 0);
        renderInspector();
        renderPreview();
    }
    function uploadFiles(purpose, files, block) {
        let list = Array.from(files || []);
        if (purpose === 'gallery') {
            block.content = block.content || {};
            const maxImages = Math.max(1, Math.min(30, Number(block.content.max_images) || 5));
            const existing = Array.isArray(block.content.items) ? block.content.items.length : 0;
            const remaining = Math.max(0, maxImages - existing);
            if (list.length > remaining) {
                notify(remaining ? 'Maksimal '+maxImages+' foto. Hanya '+remaining+' foto tambahan yang dapat diunggah.' : 'Batas '+maxImages+' foto sudah tercapai.', true);
                list = list.slice(0, remaining);
            }
        }
        if (!list.length) return Promise.resolve();
        return list.reduce(function (promise, file) {
            return promise.then(function () {
                const data = new FormData();
                data.append('purpose', purpose);
                data.append('block_id', block.id);
                data.append('upload_session', galleryUploadSession);
                data.append('file', file);
                return fetch(uploadUrl, {
                    method:'POST',
                    headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                    body:data
                }).then(async function (response) {
                    const result = await response.json().catch(function () { return {}; });
                    if (!response.ok) throw new Error(result.message || (result.errors && result.errors.file ? result.errors.file[0] : 'Upload gagal.'));
                    mediaById[result.id] = result.url;
                    if (purpose === 'gallery') {
                        block.content.items = Array.isArray(block.content.items) ? block.content.items : [];
                        block.content.items.push({media_id:result.id,alt:file.name});
                    } else if (purpose === 'gift_qris_1') {
                        block.content.qris_media_id_1 = result.id;
                    } else if (purpose === 'gift_qris_2') {
                        block.content.qris_media_id_2 = result.id;
                    } else if (purpose === 'section_background' || purpose === 'card_background') {
                        block.style = block.style || {};
                        block.style.background_image_media_id = result.id;
                        initialBackgroundByBlock[block.id] = result.url;
                    } else if (purpose === 'wedding_event_background') {
                        block.content.background_image_media_id = result.id;
                        block.content.background_color = block.content.background_color || '#183b32';
                        initialBackgroundByBlock[block.id] = result.url;
                    } else {
                        block.content.media_id = result.id;
                    }
                    return result;
                });
            });
        }, Promise.resolve()).then(function () {
            notify(list.length > 1 ? list.length + ' file berhasil diunggah.' : 'File berhasil diunggah.');
            draw();
        }).catch(function (error) {
            notify(error.message || 'Upload gagal.', true);
            throw error;
        });
    }

    function startRichTextEditing(target, block) {
        if (target.dataset.tinyEditing === '1') return;
        if (!window.tinymce) {
            notify('Rich Text Editor belum berhasil dimuat. Periksa koneksi internet lalu muat ulang halaman.', true);
            return;
        }

        target.dataset.tinyEditing = '1';
        target.classList.add('rounded-md', 'outline', 'outline-2', 'outline-amber-400', 'outline-offset-4');
        window.tinymce.init({
            target: target,
            inline: true,
            menubar: false,
            statusbar: false,
            branding: false,
            promotion: false,
            plugins: 'lists link table',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist | link | removeformat',
            toolbar_mode: 'sliding',
            browser_spellcheck: true,
            contextmenu: false,
            skin: 'oxide',
            content_style: 'body { font-family: Inter, Arial, sans-serif; font-size: 15px; line-height: 1.8; }',
            setup: function (editor) {
                const syncContent = function () {
                    block.content = block.content || {};
                    block.content.html = editor.getContent({ format: 'html' });
                };
                editor.on('init', function () {
                    editor.focus();
                    notify('Rich Text aktif. Gunakan toolbar untuk memformat teks.');
                });
                editor.on('input change undo redo SetContent', syncContent);
                editor.on('blur', function () {
                    syncContent();
                    delete target.dataset.tinyEditing;
                    target.classList.remove('rounded-md', 'outline', 'outline-2', 'outline-amber-400', 'outline-offset-4');
                    editor.remove();
                    renderInspector();
                    renderPreview();
                });
            }
        }).catch(function () {
            delete target.dataset.tinyEditing;
            target.classList.remove('rounded-md', 'outline', 'outline-2', 'outline-amber-400', 'outline-offset-4');
            notify('TinyMCE gagal dimuat. Silakan muat ulang halaman.', true);
        });
    }

    // Direct editing on the invitation canvas: click text to edit in place.
    previewContent.addEventListener('click', function (event) {
        const blockElement = event.target.closest('[data-block-id]');
        if (!blockElement) return;
        const found = findBlock(blockElement.dataset.blockId);
        if (!found) return;
        selectedId = found.block.id;
        const block = found.block;
        const permissions = block.permissions || {};
        const layoutTypes = ['section','container','row','column','card','columns','divider','spacer'];
        const mediaTypes = ['image','gallery','audio','video','file'];
        const canEditText = !layoutTypes.includes(block.type) && permissions.user_can_edit_text !== false;
        const canReplaceMedia = mediaTypes.includes(block.type) && permissions.user_can_replace_image !== false;

        if (canReplaceMedia && (
            (block.type === 'image' && event.target.closest('img,figure,.si-block-image')) ||
            (block.type === 'gallery' && event.target.closest('img,.si-block-gallery')) ||
            (['audio','video','file'].includes(block.type) && event.target.closest('audio,video,a,.si-block-'+block.type))
        )) {
            event.preventDefault();
            pendingUpload = {purpose:block.type === 'gallery' ? 'gallery' : block.type, block:block};
            filePicker.accept = block.type === 'image' || block.type === 'gallery'
                ? 'image/jpeg,image/png,image/webp,image/gif'
                : (block.type === 'audio' ? 'audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac' : (block.type === 'video' ? 'video/mp4,video/webm,video/quicktime' : '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx'));
            filePicker.multiple = block.type === 'gallery';
            filePicker.click();
            return;
        }

        if (!canEditText) return;
        if (block.type === 'paragraph' || block.type === 'html') {
            event.preventDefault();
            selectedId = block.id;
            draw();
            window.setTimeout(function () {
                const editor = window.tinymce && window.tinymce.get('si-richtext-editor');
                if (editor) editor.focus();
            }, 120);
            return;
        }
        let target = null, key = 'text';
        if (block.type === 'paragraph' || block.type === 'html') {
            target = blockElement.querySelector('.prose');
            if (target) {
                event.preventDefault();
                startRichTextEditing(target, block);
            }
            return;
        }
        if (block.type === 'heading') target = blockElement.querySelector('h1,h2,h3,h4');
        else if (block.type === 'button') target = blockElement.querySelector('a');
        else if (block.type === 'quote') target = blockElement.querySelector('blockquote');
        else if (block.type === 'countdown') { target = blockElement.querySelector('p'); key = 'label'; }
        else if (block.type === 'file') { target = blockElement.querySelector('a'); key = 'label'; }
        if (!target || target.isContentEditable) return;
        event.preventDefault();
        target.contentEditable = 'true';
        target.dataset.inlineEditing = '1';
        target.classList.add('outline','outline-2','outline-amber-400','outline-offset-4');
        target.focus();
        const range = document.createRange();
        range.selectNodeContents(target);
        range.collapse(false);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    });
    previewContent.addEventListener('input', function (event) {
        const target = event.target.closest('[data-inline-editing="1"]');
        if (!target) return;
        const blockElement = target.closest('[data-block-id]');
        const found = blockElement ? findBlock(blockElement.dataset.blockId) : null;
        if (!found) return;
        const block = found.block;
        block.content = block.content || {};
        if (block.type === 'paragraph' || block.type === 'html') block.content.html = '<p>' + escapeHtml(target.innerText).replace(/\n/g, '</p><p>') + '</p>';
        else if (block.type === 'quote') block.content.text = target.innerText.split('\n')[0].replace(/^“|”$/g, '').trim();
        else if (block.type === 'file') block.content.label = target.innerText.trim();
        else if (block.type === 'countdown') block.content.label = target.innerText.trim();
        else block.content.text = target.innerText;
    });
    previewContent.addEventListener('keydown', function (event) {
        if (event.target.matches('[data-inline-editing="1"]') && event.key === 'Enter' && !['DIV'].includes(event.target.tagName)) {
            event.preventDefault();
            document.execCommand('insertLineBreak');
        }
    });
    previewContent.addEventListener('focusout', function (event) {
        const target = event.target.closest('[data-inline-editing="1"]');
        if (!target) return;
        target.contentEditable = 'false';
        delete target.dataset.inlineEditing;
        target.classList.remove('outline','outline-2','outline-amber-400','outline-offset-4');
        const blockElement = target.closest('[data-block-id]');
        const found = blockElement ? findBlock(blockElement.dataset.blockId) : null;
        if (found) {
            const block = found.block;
            if (block.type === 'paragraph' || block.type === 'html') block.content.html = '<p>' + escapeHtml(target.innerText).replace(/\n/g, '</p><p>') + '</p>';
            else if (block.type === 'quote') block.content.text = target.innerText.split('\n')[0].replace(/^“|”$/g, '').trim();
            else if (block.type === 'file') block.content.label = target.innerText.trim();
            else if (block.type === 'countdown') block.content.label = target.innerText.trim();
            else block.content.text = target.innerText;
            renderInspector();
        }
    });

    function closeInspector() {
        const editor = window.tinymce && window.tinymce.get('si-richtext-editor');
        if (editor) {
            const found = selectedId ? findBlock(selectedId) : null;
            if (found) {
                found.block.content = found.block.content || {};
                found.block.content.html = editor.getContent();
            }
            editor.remove();
        }
        inspectorModal.classList.remove('open');
        inspectorModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        renderPreview();
    }
    inspectorModal.addEventListener('click', function (event) {
        if (event.target === inspectorModal || event.target.closest('[data-close-inspector]')) closeInspector();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && inspectorModal.classList.contains('open')) closeInspector();
    });

    tree.addEventListener('click', function (event) {
        const selectButton = event.target.closest('[data-select]');
        if (!selectButton) return;
        selectedId = selectButton.dataset.select;
        draw();
        renderInspector();
    });

    inspector.addEventListener('input', function (event) {
        const found = selectedId ? findBlock(selectedId) : null;
        if (!found) return;
        const field = event.target.closest('[data-field]');
        if (field) {
            const key = field.dataset.field;
            found.block.content = found.block.content || {};
            found.block.content[key] = (field.type === 'number' || field.type === 'range') ? (field.value === '' ? null : Number(field.value)) : field.value;
            renderPreview();
        }
        const styleField = event.target.closest('[data-style]');
        if (styleField) {
            found.block.style = found.block.style || {};
            found.block.style[styleField.dataset.style] = styleField.value;
            renderPreview();
        }
    });
    inspector.addEventListener('change', function (event) {
        const found = selectedId ? findBlock(selectedId) : null;
        if (!found) return;
        const field = event.target.closest('[data-field]');
        if (field && field.type === 'checkbox') {
            found.block.content = found.block.content || {};
            found.block.content[field.dataset.field] = field.checked;
            renderPreview();
        }
    });
    inspector.addEventListener('click', function (event) {
        const uploadButton = event.target.closest('[data-upload]');
        if (uploadButton) {
            const found = selectedId ? findBlock(selectedId) : null;
            if (!found) return;
            pendingUpload = {purpose:uploadButton.dataset.upload, block:found.block};
            filePicker.accept = pendingUpload.purpose === 'image' || pendingUpload.purpose === 'gallery' || pendingUpload.purpose.endsWith('_background') || pendingUpload.purpose.startsWith('gift_qris_')
                ? 'image/jpeg,image/png,image/webp,image/gif'
                : (pendingUpload.purpose === 'audio' ? 'audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac' : (pendingUpload.purpose === 'video' ? 'video/mp4,video/webm,video/quicktime' : '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx'));
            filePicker.multiple = uploadButton.dataset.multiple === '1';
            filePicker.click();
            return;
        }
        const removeGallery = event.target.closest('[data-remove-gallery]');
        if (removeGallery) {
            const found = selectedId ? findBlock(selectedId) : null;
            if (!found) return;
            found.block.content.items.splice(Number(removeGallery.dataset.removeGallery), 1);
            draw();
            return;
        }
    });
    filePicker.addEventListener('change', function () {
        if (!pendingUpload || !filePicker.files.length) return;
        const uploadPurpose = pendingUpload.purpose;
        const uploadBlock = pendingUpload.block;
        const selectedFiles = Array.from(filePicker.files);
        activeUploadPromise = activeUploadPromise.catch(function () {
            // Allow a new upload attempt after a previous upload failed.
        }).then(function () {
            return uploadFiles(uploadPurpose, selectedFiles, uploadBlock);
        });
        filePicker.value = '';
        pendingUpload = null;
    });
    document.querySelectorAll('[data-device]').forEach(function (button) {
        button.addEventListener('click', function () {
            previewContent.style.maxWidth = button.dataset.device;
            previewContent.style.marginLeft = 'auto';
            previewContent.style.marginRight = 'auto';
        });
    });
    form.addEventListener('submit', async function (event) {
        if (submittingAfterUploads) return;
        event.preventDefault();
        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        submitButtons.forEach(function (button) { button.disabled = true; });
        try {
            await activeUploadPromise;
            hidden.value = JSON.stringify(blocks);
            submittingAfterUploads = true;
            form.submit();
        } catch (error) {
            notify(error.message || 'Upload media belum selesai. Silakan coba kembali.', true);
            submitButtons.forEach(function (button) { button.disabled = false; });
        }
    });

    captureInitialMedia();
    draw();
})();
</script>
</body>
</html>
