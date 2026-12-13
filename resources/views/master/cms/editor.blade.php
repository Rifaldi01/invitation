<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Template Studio — {{ $template->name ?: 'Template Baru' }} | SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <link rel="stylesheet" href="https://cdn.lineicons.com/4.0/lineicons.css">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/cms-editor.css') }}">
</head>
<body class="cms-body">
<form id="cms-form" method="POST" action="{{ $template->exists ? route('master.templates.update',$template) : route('master.templates.store') }}">
    @csrf
    @if($template->exists) @method('PUT') @endif
    <input type="hidden" name="schema_json" id="schema-json">

    <header class="cms-topbar">
        <div class="cms-brand">
            <a href="{{ route('master.dashboard') }}" class="cms-back" aria-label="Kembali">←</a>
            <div class="cms-brand-mark">SI</div>
            <div><strong>SATYAINVITE</strong><small>MASTER TEMPLATE STUDIO</small></div>
        </div>
        <div class="cms-document-name">
            <span>{{ $template->exists ? 'Mengedit template' : 'Template baru' }}</span>
            <strong>{{ $template->name ?: 'Untitled invitation' }}</strong>
        </div>
        <div class="cms-top-actions">
            <button type="button" id="undo" class="cms-top-button" title="Undo">↶</button>
            <button type="button" id="redo" class="cms-top-button" title="Redo">↷</button>
            <button type="button" id="preview" class="cms-top-button" title="Lihat hasil halaman undangan secara utuh">Preview Undangan</button>
            <div class="cms-device-switch">
                <button type="button" class="device active" data-width="100%">Desktop</button>
                <button type="button" class="device" data-width="768px">Tablet</button>
                <button type="button" class="device" data-width="390px">Mobile</button>
            </div>
            <button type="submit" class="cms-save-button">Simpan Template</button>
        </div>
    </header>

    <div class="cms-editor-shell">
        <aside class="cms-left-panel">
            <div class="cms-panel-tabs">
                <button type="button" class="cms-panel-tab active" data-cms-tab="blocks">＋ Blok</button>
                <button type="button" class="cms-panel-tab" data-cms-tab="outline">☷ Navigator</button>
            </div>
            <section class="cms-tab-panel" data-cms-panel="blocks">
                <div class="cms-panel-heading"><div><span>COMPONENT LIBRARY</span><h2>Elemen & Blocks</h2></div><span class="cms-panel-count">20+</span></div>
                <div class="cms-library-tabs" role="tablist" aria-label="Library">
                    <button type="button" class="cms-library-tab active" data-library-tab="elements">Elements</button>
                    <button type="button" class="cms-library-tab" data-library-tab="blocks">Blocks</button>
                </div>
                <input id="block-search" class="cms-search" placeholder="Cari elemen atau block...">
                <div data-library-panel="elements">
                    <div class="cms-library-group" data-library-category="layout">
                        <div class="cms-group-title">LAYOUT</div>
                        <div class="cms-block-grid">
                            @foreach([['row','▥','Flex Container'],['columns','▦','Grid Container']] as $b)
                                <button type="button" data-type="{{ $b[0] }}" class="block-add"><span>{{ $b[1] }}</span>{{ $b[2] }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="cms-library-group" data-library-category="basic">
                        <div class="cms-group-title">BASIC ELEMENTS</div>
                        <div class="cms-block-grid">
                            @foreach([
                                ['heading','T','Heading','heading'],
                                ['heading','H','Sub Heading','subheading'],
                                ['heading','Aa','Eyebrow Text','eyebrow'],
                                ['paragraph','¶','Rich Text','rich-text'],
                                ['paragraph','≡','Lead Paragraph','lead-text'],
                                ['paragraph','☷','Text List','text-list'],
                                ['paragraph','❝','Description','description'],
                                ['paragraph','✍','Signature Text','signature'],
                                ['button','▰','Button','button'],
                                ['button','↗','Link Button','link-button'],
                                ['button','♡','Heart Button','heart-button'],
                                ['heading','✦','Label / Eyebrow','label'],
                                ['divider','―','Divider','divider'],
                                ['divider','┄','Dotted Divider','dotted-divider'],
                                ['spacer','↕','Spacer','spacer'],
                                ['spacer','↕','Large Spacer','large-spacer'],
                                ['quote','❞','Quote','quote'],
                                ['countdown','◷','Countdown','countdown'],
                                ['file','↧','File Download','file'],
                                ['image','▧','Image','image'],
                                ['gallery','▦','Gallery','gallery'],
                                ['video','▷','Video','video'],
                                ['audio','♫','Audio Player','audio'],
                                ['html','⌘','Custom HTML','html']
                            ] as $b)
                                <button type="button" data-type="{{ $b[0] }}" data-variant="{{ $b[3] }}" class="block-add"><span>{{ $b[1] }}</span>{{ $b[2] }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="cms-library-group" data-library-category="location">
                        <div class="cms-group-title">LOCATION</div>
                        <div class="cms-block-grid">
                            <button type="button" data-type="google_map" class="block-add"><span>⌖</span>Google Maps</button>
                            <button type="button" data-type="wedding_event" class="block-add"><span>♡</span>Wedding Event / Akad & Resepsi</button>
                        </div>
                    </div>
                    <div class="cms-library-group" data-library-category="wrapper">
                        <div class="cms-group-title">WRAPPER</div>
                        <div class="cms-block-grid">
                            @foreach([
                                ['container','▣','Container','container'],
                                ['container','▤','Content Wrapper','content-wrapper'],
                                ['card','▢','Card','card'],
                                ['card','▧','Image / Content Card','content-card'],
                                ['column','▯','Vertical Stack','vertical-stack'],
                                ['columns','▦','Horizontal Stack','horizontal-stack']
                            ] as $b)
                                <button type="button" data-type="{{ $b[0] }}" data-variant="{{ $b[3] }}" class="block-add"><span>{{ $b[1] }}</span>{{ $b[2] }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="cms-library-group" data-library-category="loop">
                        <div class="cms-group-title">LOOP</div>
                        <div class="cms-block-grid">
                            @foreach([
                                ['gallery','▦','Gallery Loop','gallery-loop'],
                                ['gallery','▧','Masonry Gallery','masonry-gallery'],
                                ['columns','▥','Grid Loop','grid-loop'],
                                ['paragraph','☷','Text / Content Loop','content-loop'],
                                ['card','▢','Card Loop','card-loop']
                            ] as $b)
                                <button type="button" data-type="{{ $b[0] }}" data-variant="{{ $b[3] }}" class="block-add"><span>{{ $b[1] }}</span>{{ $b[2] }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="cms-library-group" data-library-category="banking">
                        <div class="cms-group-title">BANKING</div>
                        <div class="cms-block-grid">
                            <button type="button" data-type="modal" data-variant="wedding-gift" class="block-add"><span>♧</span>Wedding Gift / QRIS & Rekening</button>
                        </div>
                    </div>
                </div>
                <div data-library-panel="blocks" class="hidden">
                    <div class="cms-group-title">READY-TO-USE SECTIONS</div>
                    <p class="cms-panel-help">Tambahkan susunan elemen siap pakai, lalu ubah seluruh kontennya melalui Inspector. Struktur tetap dapat Anda sesuaikan.</p>
                    <div class="cms-preset-grid">
                        <button type="button" class="cms-preset-card" data-preset="hero"><span>✦</span><b>Hero / Sampul Isi</b><small>Heading, deskripsi, dan tombol</small></button>
                        <button type="button" class="cms-preset-card" data-preset="story"><span>♡</span><b>Love Story</b><small>Judul dan cerita pasangan</small></button>
                        <button type="button" class="cms-preset-card" data-preset="event"><span>◷</span><b>Detail Acara</b><small>Waktu, lokasi, dan countdown</small></button>
                        <button type="button" class="cms-preset-card" data-preset="gallery"><span>▧</span><b>Photo Gallery</b><small>Galeri foto berulang</small></button>
                        <button type="button" class="cms-preset-card" data-preset="gift"><span>♧</span><b>Wedding Gift</b><small>QRIS dan rekening bank</small></button>
                        <button type="button" class="cms-preset-card" data-preset="closing"><span>✧</span><b>Closing</b><small>Ucapan terima kasih</small></button>
                    </div>
                </div>
                <a href="{{ route('master.media.index') }}" class="cms-media-link">▧ <span><strong>Media Library</strong><small>Kelola foto, musik, video dan file</small></span> ↗</a>
            </section>
            <section class="cms-tab-panel hidden" data-cms-panel="outline">
                <div class="cms-panel-heading"><div><span>DOCUMENT</span><h2>Struktur halaman</h2></div></div>
                <p class="cms-panel-help">Pilih elemen untuk mengatur properti. Tarik elemen di kanvas untuk mengubah urutan.</p>
                <div id="structure-tree" class="cms-structure-tree"></div>
            </section>
            <div class="cms-left-foot"><span class="cms-status-dot"></span> Semua perubahan tersimpan saat Anda menekan Simpan</div>
        </aside>

        <main class="cms-center-panel">
            <div class="cms-canvas-heading">
                <div><span>CANVAS / LIVE DESIGN</span><h1>Bangun tampilan undangan</h1><p>Tambahkan blok, pilih elemen, lalu atur desain melalui inspector.</p></div>
                <div class="cms-canvas-hint">Klik elemen untuk memilih <b>·</b> Drag untuk mengurutkan</div>
            </div>
            <div class="cms-canvas-stage">
                <div id="canvas-wrap" class="cms-canvas-shell">
                    <div class="cms-page-ruler"><span>INVITATION PAGE</span><span>LIVE CANVAS</span></div>
                    <div id="block-canvas" class="cms-canvas"></div>
                    <div id="empty-canvas" class="cms-empty-state">
                        <div class="cms-empty-icon">＋</div>
                        <h2>Mulai desain template Anda</h2>
                        <p>Pilih blok dari panel kiri. Susun layout dan konten sesuai konsep undangan.</p>
                        <span>Rekomendasi: tambahkan Section → Container → Heading / Image / Rich Text</span>
                    </div>
                </div>
            </div>
        </main>

        <aside class="cms-right-panel">
            <div class="cms-inspector-header"><span>DESIGN CONTROLS</span><h2>Inspector</h2><p>Pengaturan elemen dan template</p></div>
            <div class="cms-inspector-content">
                <div id="settings-empty" class="cms-inspector-empty"><div>⚙</div><strong>Belum ada elemen dipilih</strong><p>Pilih blok pada kanvas atau Navigator untuk mengatur konten, style, layout, dan hak akses User.</p></div>
                <div id="block-settings" class="hidden space-y-4"></div>
                <section class="cms-template-settings">
                    <div class="cms-settings-intro">
                        <span class="cms-settings-kicker">PENGATURAN TEMPLATE</span>
                        <strong>Atur identitas dan tampilan undangan</strong>
                        <small>Pilih kategori di bawah untuk membuka pengaturannya.</small>
                    </div>
                    <details class="cms-setting-group" open>
                        <summary><span class="cms-setting-icon"><i class="fa-solid fa-sliders"></i></span><span><b>Informasi Template</b><small>Nama, kategori, dan publikasi</small></span><i class="fa-solid fa-chevron-down cms-setting-chevron"></i></summary>
                        <div class="cms-setting-body"><label class="cms-label">Nama template<input name="name" required maxlength="100" value="{{ old('name',$template->name) }}" class="cms-input" placeholder="Contoh: Emerald Garden"></label>
                    <label class="cms-label">Kategori
                        <select name="category" class="cms-input">
                            @foreach(['classic','modern','floral','minimalist','luxury'] as $cat)
                                <option value="{{ $cat }}" @selected(old('category',$template->category)===$cat)>{{ ucfirst($cat) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="cms-check"><input type="checkbox" name="is_premium" value="1" @checked(old('is_premium',$template->is_premium))> Premium template</label>
                    <label class="cms-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$template->is_published))> Publikasikan ke katalog User</label>
                        </div>
                    </details>
                    <details class="cms-setting-group">
                        <summary><span class="cms-setting-icon"><i class="fa-solid fa-envelope-open-text"></i></span><span><b>Sampul Personal</b><small>Judul, salam, dan tombol pembuka</small></span><i class="fa-solid fa-chevron-down cms-setting-chevron"></i></summary>
                        <div class="cms-setting-body"><p class="cms-panel-help">Pengaturan ini dikunci untuk User dan digunakan pada sampul setiap link undangan personal.</p>
                    <label class="cms-label">Warna latar sampul<input id="cover-background-color" type="color" class="cms-input" value="{{ data_get($template->schema, 'settings.cover.background_color', '#183b32') }}"></label>
                    <label class="cms-label">Warna teks sampul<input id="cover-text-color" type="color" class="cms-input" value="{{ data_get($template->schema, 'settings.cover.text_color', '#f5f0e7') }}"></label>
                    <label class="cms-label">Judul sampul<input id="cover-title" class="cms-input" maxlength="100" value="{{ data_get($template->schema, 'settings.cover.title', 'The Wedding Of') }}" placeholder="The Wedding Of"></label>
                    <label class="cms-label">Subjudul sampul<input id="cover-subtitle" class="cms-input" maxlength="160" value="{{ data_get($template->schema, 'settings.cover.subtitle', '') }}" placeholder="Nama acara / salam pembuka"></label>
                    <label class="cms-label">Teks tombol buka<input id="cover-button-text" class="cms-input" maxlength="40" value="{{ data_get($template->schema, 'settings.cover.button_text', 'Buka Undangan') }}"></label></div>
                    </details>
                    <details class="cms-setting-group">
                        <summary><span class="cms-setting-icon"><i class="fa-regular fa-image"></i></span><span><b>Background Sampul</b><small>Warna, gambar, GIF, video, atau CSS</small></span><i class="fa-solid fa-chevron-down cms-setting-chevron"></i></summary>
                        <div class="cms-setting-body"><label class="cms-label">Jenis background sampul
                        <select id="cover-background-type" class="cms-input">
                            @foreach(['color'=>'Warna','image'=>'Image / GIF','video'=>'Video','code'=>'Custom CSS'] as $value=>$label)
                                <option value="{{ $value }}" @selected(data_get($template->schema,'settings.cover.background_type','color')===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="cms-label">URL background sampul<input id="cover-background-image" class="cms-input" maxlength="1000" value="{{ data_get($template->schema, 'settings.cover.background_image_url', '') }}" placeholder="Opsional: URL image/GIF/video"></label>
                    <button type="button" class="cms-media-pick w-full" data-master-upload="cover-background">＋ Upload image / GIF / video sampul</button>
                    <p id="cover-background-selected" class="cms-panel-help">{{ data_get($template->schema,'settings.cover.background_image_name','Belum ada file background sampul dipilih') }}</p>
                    <label class="cms-label">Custom CSS sampul<textarea id="cover-custom-css" class="cms-input" rows="5" placeholder="background: linear-gradient(...);">{{ data_get($template->schema, 'settings.cover.custom_css', '') }}</textarea></label></div>
                    </details>
                    <details class="cms-setting-group">
                        <summary><span class="cms-setting-icon"><i class="fa-solid fa-layer-group"></i></span><span><b>Background Undangan</b><small>Latar belakang halaman utama</small></span><i class="fa-solid fa-chevron-down cms-setting-chevron"></i></summary>
                        <div class="cms-setting-body"><label class="cms-label">Jenis background halaman
                        <select id="page-background-type" class="cms-input">
                            @foreach(['color'=>'Warna','image'=>'Image / GIF','video'=>'Video','code'=>'Custom CSS'] as $value=>$label)
                                <option value="{{ $value }}" @selected(data_get($template->schema,'settings.page_background.type','color')===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="cms-label">Warna background halaman<input id="page-background-color" type="color" class="cms-input" value="{{ data_get($template->schema, 'settings.page_background.color', '#f5f0e7') }}"></label>
                    <label class="cms-label">URL background halaman<input id="page-background-url" class="cms-input" maxlength="1000" value="{{ data_get($template->schema, 'settings.page_background.url', '') }}" placeholder="Opsional: URL image/GIF/video"></label>
                    <button type="button" class="cms-media-pick w-full" data-master-upload="page-background">＋ Upload image / GIF / video halaman</button>
                    <p id="page-background-selected" class="cms-panel-help">{{ data_get($template->schema,'settings.page_background.name','Belum ada file background halaman dipilih') }}</p>
                    <label class="cms-label">Custom CSS background halaman<textarea id="page-background-css" class="cms-input" rows="5" placeholder="background: radial-gradient(...);">{{ data_get($template->schema, 'settings.page_background.custom_css', '') }}</textarea></label></div>
                    </details>
                    <details class="cms-setting-group">
                        <summary><span class="cms-setting-icon"><i class="fa-solid fa-music"></i></span><span><b>Musik Latar</b><small>Audio atau tautan YouTube</small></span><i class="fa-solid fa-chevron-down cms-setting-chevron"></i></summary>
                        <div class="cms-setting-body"><label class="cms-label">URL musik<input id="cover-music-url" class="cms-input" maxlength="1000" value="{{ data_get($template->schema, 'settings.cover.music_url', '') }}" placeholder="URL MP3 / audio atau YouTube (youtube.com/watch?v=... / youtu.be/...)"></label>
                    <button type="button" class="cms-media-pick w-full" data-master-upload="cover-music">＋ Upload musik sampul</button>
                    <p id="cover-music-selected" class="cms-panel-help">{{ data_get($template->schema,'settings.cover.music_name','Belum ada musik dipilih') }}</p>
                    <p class="cms-panel-help">Musik akan mulai diputar setelah pengunjung menekan tombol Buka Undangan.</p></div>
                    </details>
                </section>      </section>
            </div>
        </aside>
    </div>
</form>

<div id="upload-modal" class="cms-modal hidden">
    <div class="cms-modal-card">
        <div class="cms-modal-head"><div><span>MEDIA MANAGER</span><h3>Upload media</h3></div><button type="button" id="close-upload">✕</button></div>
        <input type="file" id="media-file" class="cms-input">
        <div id="upload-result" class="mt-3 text-sm"></div>
        <button type="button" id="upload-button" class="cms-save-button mt-4 w-full">Upload dan gunakan</button>
    </div>
</div>
<script>
    window.CMS_INITIAL_SCHEMA = @js($template->schema ?? ['version'=>3,'settings'=>[],'blocks'=>[]]);
    window.CMS_UPLOAD_URL = @js(route('master.media.store'));
    window.CMS_PREVIEW_URL = @js(route('master.templates.preview'));
    window.CMS_MEDIA_URLS = @js($mediaUrls ?? []);
</script>
<script src="{{ asset('assets/js/cms-editor.js') }}"></script>
</body>
</html>