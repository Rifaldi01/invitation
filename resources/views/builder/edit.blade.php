<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Editor Undangan — SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                <a href="{{ url('/i/'.$invitation->slug) }}" target="_blank" class="si-button">Lihat halaman</a>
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

            <section class="si-panel p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Konten undangan</p>
                        <h2 class="mt-1 text-lg font-semibold">Struktur & komponen</h2>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-800">Izin Master</span>
                </div>
                <p class="si-muted mt-2">Pilih komponen untuk mengubah isinya. Untuk menambahkan gambar, musik, video, galeri, atau elemen lain, gunakan tombol tambah pada bagian yang diizinkan Master.</p>
                <div id="block-tree" class="mt-3"></div>
                <div id="no-blocks" class="mt-3 hidden rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Template ini belum memiliki komponen. Silakan hubungi Master untuk menyiapkan struktur dan izin penambahan.</div>
            </section>

            <section class="si-panel p-5">
                <p class="text-[10px] font-bold uppercase tracking-[.2em] text-amber-700">Pengaturan komponen</p>
                <h2 class="mt-1 text-lg font-semibold" id="inspector-title">Pilih komponen</h2>
                <div id="block-inspector" class="mt-3">
                    <p class="si-muted">Pilih salah satu komponen di panel struktur untuk melihat pengaturan yang tersedia.</p>
                </div>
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

<div id="si-toast" class="si-toast hidden" role="status"></div>
<input type="file" id="si-file-picker" class="hidden">

@php
    $rootPermissions = data_get(
        $invitation->template_snapshot,
        'schema.settings.user_permissions',
        [
            'user_can_add_section' => false,
            'user_can_delete_section' => false,
            'user_allowed_blocks' => [],
        ]
    );
@endphp

<script>
(function () {
    'use strict';

    const initialBlocks = @json($invitation->blocks ?? []);
    const blocks = JSON.parse(JSON.stringify(Array.isArray(initialBlocks) ? initialBlocks : []));
    const rootPermissions = @json($rootPermissions);
    const form = document.getElementById('invitation-editor');
    const hidden = document.getElementById('blocks-json');
    const tree = document.getElementById('block-tree');
    const inspector = document.getElementById('block-inspector');
    const inspectorTitle = document.getElementById('inspector-title');
    const previewContent = document.getElementById('invitation-preview-content');
    const filePicker = document.getElementById('si-file-picker');
    const toast = document.getElementById('si-toast');
    const uploadUrl = @json(route('builder.media.store', $invitation));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const labels = {
        heading:'Heading', paragraph:'Teks / Rich Text', image:'Gambar', gallery:'Galeri Foto',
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
        countdown:{label:'Menuju hari bahagia',date:''},
        html:{html:'<p>Konten tambahan</p>'}
    };
    const mediaById = {};
    const initialMediaByBlock = {};
    const initialGalleryByBlock = {};
    let selectedId = null;
    let pendingUpload = null;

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
    function allowedFor(parent) {
        const permissions = parent && parent.permissions ? parent.permissions : rootPermissions;
        return permissions && permissions.user_can_add_section === true && Array.isArray(permissions.user_allowed_blocks)
            ? permissions.user_allowed_blocks.filter(function (type) { return Object.prototype.hasOwnProperty.call(labels, type) && !['section','container','row','column','card','columns'].includes(type); })
            : [];
    }
    function createBlock(type) {
        const mediaTypes = ['image','gallery','audio','video','file'];
        return {
            id:newId(),
            type:type,
            content:JSON.parse(JSON.stringify(defaults[type] || {})),
            style:{align:'center'},
            permissions:{
                user_can_edit_text:true,
                user_can_replace_image:mediaTypes.includes(type),
                user_can_change_color:false,
                user_can_change_alignment:false,
                user_can_add_section:false,
                user_can_delete_section:false,
                user_allowed_blocks:[]
            },
            visible:true,
            children:[]
        };
    }

    function renderTree(items, parent, depth) {
        let html = '';
        if (!parent) {
            const rootAllowed = allowedFor(null);
            if (rootAllowed.length) {
                html += '<div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-emerald-900">Tambah komponen ke halaman</div><div class="si-add-list">';
                rootAllowed.forEach(function (type) { html += '<button type="button" data-add-root="1" data-add-type="' + escapeHtml(type) + '">＋ ' + escapeHtml(labels[type]) + '</button>'; });
                html += '</div></div>';
            }
        }
        (items || []).forEach(function (block) {
            const active = String(block.id) === String(selectedId);
            const parentCanDelete = parent ? !!(parent.permissions && parent.permissions.user_can_delete_section === true) : rootPermissions.user_can_delete_section === true;
            html += '<div class="si-tree-item ' + (active ? 'active' : '') + '" data-tree-id="' + escapeHtml(block.id) + '">';
            html += '<div class="flex items-center justify-between gap-2">';
            html += '<button type="button" data-select="' + escapeHtml(block.id) + '" class="min-w-0 flex-1 truncate text-left text-xs font-bold text-stone-700">' + escapeHtml(labels[block.type] || block.type) + '</button>';
            html += '<span class="text-[9px] text-stone-400">' + (block.visible === false ? 'Tersembunyi' : 'Aktif') + '</span>';
            if (parentCanDelete) html += '<button type="button" data-remove="' + escapeHtml(block.id) + '" class="rounded-md px-2 py-1 text-[10px] text-rose-600" title="Hapus komponen">Hapus</button>';
            html += '</div>';
            if (Array.isArray(block.children) && block.children.length) {
                html += '<div class="si-tree-children">' + renderTree(block.children, block, depth + 1) + '</div>';
            }
            const allowed = allowedFor(block);
            if (allowed.length) {
                html += '<div class="mt-2 border-t border-dashed border-stone-200 pt-2">';
                html += '<div class="text-[9px] font-bold uppercase tracking-wider text-emerald-800">Tambah ke ' + escapeHtml(labels[block.type] || block.type) + '</div>';
                html += '<div class="si-add-list">';
                allowed.forEach(function (type) {
                    html += '<button type="button" data-add-parent="' + escapeHtml(block.id) + '" data-add-type="' + escapeHtml(type) + '">＋ ' + escapeHtml(labels[type]) + '</button>';
                });
                html += '</div></div>';
            }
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
        const canText = permissions.user_can_edit_text === true;
        const canMedia = permissions.user_can_replace_image === true;
        let html = '<div class="mb-3 rounded-xl bg-[#f5f0e7] p-3"><div class="text-xs font-bold text-emerald-900">' + escapeHtml(labels[block.type] || block.type) + '</div><div class="si-muted mt-1">Pengaturan mengikuti izin yang diberikan Master.</div></div>';

        if (canText) {
            if (block.type === 'heading') {
                html += field('Teks judul', 'text', content.text);
                html += '<label class="si-label">Ukuran heading</label><select class="si-field" data-field="level">' + ['h1','h2','h3','h4'].map(function (v) { return '<option value="' + v + '" ' + ((content.level || 'h2') === v ? 'selected' : '') + '>' + v.toUpperCase() + '</option>'; }).join('') + '</select>';
            } else if (block.type === 'paragraph' || block.type === 'html') {
                html += textarea('Isi teks / HTML', 'html', content.html);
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
            } else if (block.type === 'spacer') {
                html += field('Tinggi (px)', 'height', content.height || 40, 'number');
            } else if (['section','container','row','column','card','columns'].includes(block.type)) {
                html += field('Label', 'label', content.label);
                if (['row','columns'].includes(block.type)) html += field('Jumlah kolom', 'columns', content.columns || 2, 'number');
            } else if (block.type === 'gallery') {
                html += '<div class="si-muted">Tambahkan beberapa foto ke galeri. Foto yang diunggah akan menjadi bagian dari undangan Anda.</div>';
            }
        }

        if (canMedia) {
            if (block.type === 'image') html += uploadControl('image', 'Gambar', false);
            if (block.type === 'gallery') html += uploadControl('gallery', 'Foto galeri', true);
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

        if (permissions.user_can_change_color === true) {
            html += '<label class="si-label">Warna teks</label><input class="h-10 w-full rounded-lg border border-stone-300 p-1" type="color" data-style="color" value="' + escapeHtml(style.color || '#444444') + '">';
        }
        if (permissions.user_can_change_alignment === true) {
            html += '<label class="si-label">Perataan</label><select class="si-field" data-style="align">' + [['left','Kiri'],['center','Tengah'],['right','Kanan'],['justify','Rata kiri-kanan']].map(function (pair) { return '<option value="' + pair[0] + '" ' + ((style.align || 'center') === pair[0] ? 'selected' : '') + '>' + pair[1] + '</option>'; }).join('') + '</select>';
        }

        if (permissions.user_can_edit_text !== true && !canMedia && permissions.user_can_change_color !== true && permissions.user_can_change_alignment !== true) {
            html += '<p class="mt-3 rounded-lg bg-stone-50 p-3 text-xs text-stone-500">Master mengunci pengaturan komponen ini.</p>';
        }
        if (found.parent && found.parent.permissions && found.parent.permissions.user_can_delete_section === true) {
            html += '<button type="button" data-delete-selected class="mt-4 w-full rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700">Hapus komponen ini</button>';
        }

        inspectorTitle.textContent = labels[block.type] || block.type;
        inspector.innerHTML = html;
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
    function styleString(style) {
        const map = {backgroundColor:'background-color',borderRadius:'border-radius',fontSize:'font-size',fontWeight:'font-weight',lineHeight:'line-height',letterSpacing:'letter-spacing',maxWidth:'max-width',minHeight:'min-height',gridTemplateColumns:'grid-template-columns',justifyContent:'justify-content',alignItems:'align-items',textTransform:'text-transform'};
        const result = [];
        const align = ['left','center','right','justify'].includes(style.align) ? style.align : 'center';
        result.push('text-align:' + align);
        if (/^#[0-9a-fA-F]{6}$/.test(style.color || '')) result.push('color:' + style.color);
        Object.keys(map).concat(['background','width','padding','margin','gap','display']).forEach(function (key) {
            const value = style[key];
            if (typeof value === 'string' && value && !/[<>;{}]/.test(value)) result.push((map[key] || key) + ':' + value);
        });
        return result.join(';');
    }
    function mediaUrl(block, index) {
        const id = block.content && block.content.media_id;
        return (id && mediaById[id]) || initialMediaByBlock[block.id] || '';
    }
    function renderPreviewBlock(block) {
        if (block.visible === false) return '';
        const c = block.content || {};
        const type = block.type;
        let body = '';
        const url = mediaUrl(block);
        if (type === 'section' || type === 'container' || type === 'column' || type === 'card' || type === 'row' || type === 'columns') {
            const grid = ['row','columns'].includes(type) ? 'display:grid;grid-template-columns:repeat(' + Math.max(1,Math.min(4,Number(c.columns) || 2)) + ',minmax(0,1fr));gap:1rem;' : '';
            body = '<div class="si-block-inner" style="' + grid + '">' + (block.children || []).map(renderPreviewBlock).join('') + '</div>';
        } else if (type === 'heading') {
            const level = ['h1','h2','h3','h4'].includes(c.level) ? c.level : 'h2';
            body = '<' + level + ' class="font-serif ' + (level === 'h1' ? 'text-4xl md:text-5xl' : (level === 'h2' ? 'text-3xl md:text-4xl' : 'text-2xl')) + '">' + escapeHtml(c.text || '') + '</' + level + '>';
        } else if (type === 'paragraph' || type === 'html') {
            body = '<div class="prose mx-auto max-w-none leading-8">' + sanitizeHtml(c.html || '') + '</div>';
        } else if (type === 'image') {
            body = url ? '<figure><img src="' + escapeHtml(url) + '" alt="' + escapeHtml(c.alt || '') + '" class="mx-auto max-h-[650px] rounded-2xl object-cover">' + (c.caption ? '<figcaption class="mt-2 text-sm text-stone-500">' + escapeHtml(c.caption) + '</figcaption>' : '') + '</figure>' : '<div class="rounded-xl border border-dashed border-stone-300 p-8 text-center text-sm text-stone-400">Gambar belum ditambahkan</div>';
        } else if (type === 'audio') {
            body = url ? '<audio controls preload="none" class="mx-auto w-full max-w-md" ' + (c.loop ? 'loop' : '') + '><source src="' + escapeHtml(url) + '"></audio>' : '<div class="rounded-xl border border-dashed border-stone-300 p-5 text-center text-sm text-stone-400">Musik belum ditambahkan</div>';
        } else if (type === 'video') {
            body = url ? '<video controls playsinline preload="metadata" class="mx-auto max-h-[550px] w-full rounded-2xl"><source src="' + escapeHtml(url) + '"></video>' : '<div class="rounded-xl border border-dashed border-stone-300 p-8 text-center text-sm text-stone-400">Video belum ditambahkan</div>';
        } else if (type === 'file') {
            body = url ? '<a href="' + escapeHtml(url) + '" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-full bg-emerald-800 px-6 py-3 text-white">' + escapeHtml(c.label || 'Unduh file') + '</a>' : '<div class="text-sm text-stone-400">Dokumen belum diunggah</div>';
        } else if (type === 'gallery') {
            const items = Array.isArray(c.items) ? c.items : [];
            const images = items.map(function (item, i) {
                const src = (item.media_id && mediaById[item.media_id]) || ((initialGalleryByBlock[block.id] || [])[i]) || '';
                return src ? '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(item.alt || '') + '" class="h-48 w-full rounded-xl object-cover">' : '';
            }).join('');
            body = '<div class="mx-auto grid max-w-2xl grid-cols-2 gap-3">' + images + '</div>';
        } else if (type === 'button') {
            const safeUrl = /^(https?:\/\/|\/|#)/i.test(c.url || '') ? c.url : '#';
            body = '<a href="' + escapeHtml(safeUrl) + '" class="inline-flex rounded-full bg-emerald-800 px-6 py-3 text-white">' + escapeHtml(c.text || 'Selengkapnya') + '</a>';
        } else if (type === 'quote') {
            body = '<blockquote class="mx-auto max-w-xl border-l-4 border-amber-300 pl-5 text-left text-xl italic">“' + escapeHtml(c.text || '') + '”' + (c.author ? '<footer class="mt-2 text-sm not-italic text-stone-500">' + escapeHtml(c.author) + '</footer>' : '') + '</blockquote>';
        } else if (type === 'divider') {
            body = '<hr class="mx-auto max-w-xs border-stone-200">';
        } else if (type === 'spacer') {
            body = '<div aria-hidden="true" style="height:' + Math.min(300,Math.max(0,Number(c.height) || 40)) + 'px"></div>';
        } else if (type === 'countdown') {
            body = '<div><p class="font-serif text-2xl">' + escapeHtml(c.label || 'Menuju hari bahagia') + '</p>' + (c.date ? '<time>' + escapeHtml(c.date) + '</time>' : '') + '</div>';
        }
        return '<section class="si-render-block si-block-' + escapeHtml(type) + '" data-block-id="' + escapeHtml(block.id) + '" style="' + styleString(block.style || {}) + '">' + body + '</section>';
    }
    function captureInitialMedia() {
        document.querySelectorAll('#invitation-preview-content [data-block-id]').forEach(function (element) {
            const id = element.getAttribute('data-block-id');
            const images = Array.from(element.querySelectorAll('img')).map(function (img) { return img.src; });
            const media = element.querySelector('audio source,video source');
            const image = element.querySelector(':scope > figure img');
            if (image) initialMediaByBlock[id] = image.src;
            else if (media) initialMediaByBlock[id] = media.src;
            if (images.length) initialGalleryByBlock[id] = images;
        });
    }
    function renderPreview() {
        previewContent.innerHTML = blocks.map(renderPreviewBlock).join('');
    }
    function draw() {
        tree.innerHTML = renderTree(blocks, null, 0);
        document.getElementById('no-blocks').classList.toggle('hidden', blocks.length > 0);
        renderInspector();
        renderPreview();
    }
    function uploadFiles(purpose, files, block) {
        const list = Array.from(files || []);
        if (!list.length) return Promise.resolve();
        return list.reduce(function (promise, file) {
            return promise.then(function () {
                const data = new FormData();
                data.append('purpose', purpose);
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
        });
    }

    tree.addEventListener('click', function (event) {
        const rootAddButton = event.target.closest('[data-add-root]');
        if (rootAddButton) {
            const type = rootAddButton.dataset.addType;
            if (!allowedFor(null).includes(type)) { notify('Komponen utama ini tidak diizinkan Master.', true); return; }
            const created = createBlock(type);
            blocks.push(created);
            selectedId = created.id;
            draw();
            notify((labels[type] || type) + ' berhasil ditambahkan ke halaman.');
            return;
        }
        const addButton = event.target.closest('[data-add-parent]');
        if (addButton) {
            const parent = findBlock(addButton.dataset.addParent);
            if (!parent) return;
            const type = addButton.dataset.addType;
            if (!allowedFor(parent.block).includes(type)) {
                notify('Komponen ini tidak diizinkan Master.', true);
                return;
            }
            parent.block.children = Array.isArray(parent.block.children) ? parent.block.children : [];
            const created = createBlock(type);
            parent.block.children.push(created);
            selectedId = created.id;
            draw();
            notify((labels[type] || type) + ' berhasil ditambahkan.');
            return;
        }
        const removeButton = event.target.closest('[data-remove]');
        if (removeButton) {
            const found = findBlock(removeButton.dataset.remove);
            if (!found) return;
            const canDelete = found.parent ? !!(found.parent.permissions && found.parent.permissions.user_can_delete_section === true) : rootPermissions.user_can_delete_section === true;
            if (!canDelete) return;
            found.list.splice(found.index, 1);
            if (selectedId === removeButton.dataset.remove) selectedId = null;
            draw();
            return;
        }
        const selectButton = event.target.closest('[data-select]');
        if (selectButton) {
            selectedId = selectButton.dataset.select;
            draw();
        }
    });

    inspector.addEventListener('input', function (event) {
        const found = selectedId ? findBlock(selectedId) : null;
        if (!found) return;
        const field = event.target.closest('[data-field]');
        if (field) {
            const key = field.dataset.field;
            found.block.content = found.block.content || {};
            found.block.content[key] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value;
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
            filePicker.accept = pendingUpload.purpose === 'image' || pendingUpload.purpose === 'gallery'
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
        if (event.target.closest('[data-delete-selected]')) {
            const found = selectedId ? findBlock(selectedId) : null;
            if (!found || !found.parent || !found.parent.permissions || found.parent.permissions.user_can_delete_section !== true) return;
            found.list.splice(found.index, 1);
            selectedId = null;
            draw();
        }
    });
    filePicker.addEventListener('change', function () {
        if (!pendingUpload || !filePicker.files.length) return;
        uploadFiles(pendingUpload.purpose, filePicker.files, pendingUpload.block);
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
    form.addEventListener('submit', function () {
        hidden.value = JSON.stringify(blocks);
    });

    captureInitialMedia();
    draw();
})();
</script>
</body>
</html>
