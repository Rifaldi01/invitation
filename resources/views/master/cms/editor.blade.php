<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Visual Builder — {{ $template->name ?: 'Template Baru' }}</title><script src="https://cdn.tailwindcss.com"></script><script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script><link rel="stylesheet" href="{{ asset('assets/css/cms-editor.css') }}"></head>
<body class="bg-slate-100 text-slate-800">
<form id="cms-form" method="POST" action="{{ $template->exists ? route('master.templates.update',$template) : route('master.templates.store') }}">
@csrf @if($template->exists) @method('PUT') @endif
<input type="hidden" name="schema_json" id="schema-json">
<header class="cms-toolbar sticky top-0 z-40 flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-white">
 <div class="flex items-center gap-3"><a href="{{ route('master.dashboard') }}" class="rounded-lg bg-white/10 px-3 py-2">←</a><div><div class="text-xs tracking-widest text-amber-200">SATYAINVITE / MASTER CMS</div><div class="font-semibold">{{ $template->exists ? 'Visual Template Builder' : 'Create New Template' }}</div></div></div>
 <div class="flex flex-wrap gap-2"><button type="button" id="undo" class="toolbar-button">Undo</button><button type="button" id="redo" class="toolbar-button">Redo</button><button type="button" id="preview" class="toolbar-button">Preview</button><button type="button" class="toolbar-button device active" data-width="100%">Desktop</button><button type="button" class="toolbar-button device" data-width="768px">Tablet</button><button type="button" class="toolbar-button device" data-width="390px">Mobile</button><button class="rounded-lg bg-amber-500 px-5 py-2 text-sm font-bold text-slate-950">Save Template</button></div>
</header>
<div class="cms-layout">
 <aside class="cms-sidebar">
  <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Block Inserter</h2><span class="text-xs text-slate-400">+</span></div>
  <input id="block-search" class="cms-input mb-3" placeholder="Cari komponen...">
  <div class="cms-library-group"><div class="cms-group-title">LAYOUT</div><div class="cms-block-grid" id="block-library">
   @foreach([['section','Section'],['container','Container'],['row','Row / Grid'],['column','Column'],['card','Card'],['columns','Columns']] as $b)<button type="button" data-type="{{ $b[0] }}" class="block-add">{{ $b[1] }}</button>@endforeach
  </div></div>
  <div class="cms-library-group"><div class="cms-group-title">CONTENT</div><div class="cms-block-grid">
   @foreach([['heading','Heading'],['paragraph','Rich Text'],['image','Image'],['gallery','Gallery'],['audio','Audio / Music'],['video','Video'],['button','Button'],['quote','Quote'],['divider','Divider'],['spacer','Spacer'],['countdown','Countdown'],['file','File'],['html','Custom HTML']] as $b)<button type="button" data-type="{{ $b[0] }}" class="block-add">{{ $b[1] }}</button>@endforeach
  </div></div>
  <a href="{{ route('master.media.index') }}" class="mt-5 block rounded-lg bg-slate-900 p-3 text-center text-sm text-white">Media Library</a>
  <div class="mt-5 rounded-lg bg-amber-50 p-3 text-xs leading-5 text-amber-900">Pilih sebuah container/section pada canvas, lalu gunakan tombol “Add inside” untuk membuat struktur bertingkat. Drag blok untuk mengubah urutan.</div>
 </aside>
 <main class="cms-workspace">
  <div class="mx-auto mb-4 flex max-w-5xl items-center justify-between"><div><div class="text-xs font-bold uppercase tracking-widest text-slate-400">Visual canvas</div><div class="text-sm text-slate-500">Klik untuk memilih · Drag untuk mengurutkan · Nested layout</div></div><span class="rounded-full bg-emerald-100 px-3 py-1 text-xs text-emerald-800">Live editing</span></div>
  <div id="canvas-wrap" class="cms-canvas-shell"><div id="block-canvas" class="cms-canvas"></div><div id="empty-canvas" class="rounded-xl border-2 border-dashed border-slate-300 p-16 text-center text-slate-400">Mulai membangun template dengan menambahkan Section atau komponen.</div></div>
 </main>
 <aside class="cms-inspector">
  <h2 class="mb-4 font-bold">Block Inspector</h2><div id="settings-empty" class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Pilih elemen pada canvas untuk mengatur konten, style, layout, dan izin User.</div><div id="block-settings" class="hidden space-y-4"></div>
  <section class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
   <h3 class="font-bold text-emerald-950">Hak Akses User — Template</h3>
   <p class="mt-1 text-xs leading-5 text-emerald-800">Atur izin untuk menambahkan komponen pada level utama undangan. Izin tiap Section/Container diatur saat blok dipilih di canvas.</p>
   <label class="cms-check"><input type="checkbox" data-root-permission="user_can_add_section"> User boleh menambahkan komponen utama</label>
   <label class="cms-check"><input type="checkbox" data-root-permission="user_can_delete_section"> User boleh menghapus komponen utama</label>
   <div class="mt-3 text-[11px] font-bold text-emerald-900">Komponen yang boleh ditambahkan</div>
   <div class="mt-2 grid grid-cols-2 gap-1">
    @foreach([['heading','Heading'],['paragraph','Rich text'],['image','Image'],['gallery','Gallery'],['audio','Music / Audio'],['video','Video'],['file','File'],['button','Button'],['quote','Quote'],['divider','Divider'],['spacer','Spacer'],['countdown','Countdown'],['html','Custom HTML']] as $type)
      <label class="cms-check"><input type="checkbox" data-root-allowed="{{ $type[0] }}"> {{ $type[1] }}</label>
    @endforeach
   </div>
  </section>
  <hr class="my-5"><h3 class="mb-3 font-bold">Template Settings</h3>
  <label class="cms-label">Nama template<input name="name" required maxlength="100" value="{{ old('name',$template->name) }}" class="cms-input"></label>
  <label class="cms-label">Kategori<select name="category" class="cms-input">@foreach(['classic','modern','floral','minimalist','luxury'] as $cat)<option value="{{ $cat }}" @selected(old('category',$template->category)===$cat)>{{ ucfirst($cat) }}</option>@endforeach</select></label>
  <label class="cms-check"><input type="checkbox" name="is_premium" value="1" @checked(old('is_premium',$template->is_premium))> Premium template</label>
  <label class="cms-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$template->is_published))> Publish template</label>
 </aside>
</div></form>
<div id="upload-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-5"><div class="mb-3 flex justify-between"><h3 class="font-bold">Pilih media</h3><button type="button" id="close-upload">✕</button></div><input type="file" id="media-file" class="w-full rounded-lg border p-3"><div id="upload-result" class="mt-3 text-sm"></div><button type="button" id="upload-button" class="mt-4 w-full rounded-lg bg-emerald-800 p-3 font-semibold text-white">Upload dan gunakan</button></div></div>
<script>window.CMS_INITIAL_SCHEMA=@js($template->schema ?? ['version'=>3,'settings'=>[],'blocks'=>[]]);window.CMS_UPLOAD_URL=@js(route('master.media.store'));</script><script src="{{ asset('assets/js/cms-editor.js') }}"></script>
</body></html>
