(() => {
 const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
 const canvas=$('#block-canvas'), empty=$('#empty-canvas'), inspector=$('#block-settings'), form=$('#cms-form'), hidden=$('#schema-json');
 let schema=JSON.parse(JSON.stringify(window.CMS_INITIAL_SCHEMA||{version:3,settings:{},blocks:[]}));
 if(!schema.settings||typeof schema.settings!=='object'||Array.isArray(schema.settings))schema.settings={}; schema.blocks=Array.isArray(schema.blocks)?schema.blocks:[];
 let selected=null,history=[],future=[],sortables=[],dragState=null;
 const mediaTypes=['image','gallery','audio','video','file'];
 const permissionMigration=Number(schema.settings.user_permissions_version||0)<1;
 function applyDefaultPermissions(list){
   (list||[]).forEach(block=>{
     block.permissions=block.permissions||{};
     if(permissionMigration){
       if(!['section','container','row','column','card','columns','divider','spacer'].includes(block.type)) block.permissions.user_can_edit_text=true;
       if(mediaTypes.includes(block.type)) block.permissions.user_can_replace_image=true;
     }
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_edit_text')) block.permissions.user_can_edit_text=!['section','container','row','column','card','columns','divider','spacer'].includes(block.type);
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_replace_image')) block.permissions.user_can_replace_image=mediaTypes.includes(block.type)||block.type==='modal';
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_change_color')) block.permissions.user_can_change_color=false;
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_change_alignment')) block.permissions.user_can_change_alignment=false;
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_add_section')) block.permissions.user_can_add_section=false;
     if(!Object.prototype.hasOwnProperty.call(block.permissions,'user_can_delete_section')) block.permissions.user_can_delete_section=false;
     if(!Array.isArray(block.permissions.user_allowed_blocks)) block.permissions.user_allowed_blocks=[];
     if(Array.isArray(block.children)) applyDefaultPermissions(block.children);
   });
 }
 applyDefaultPermissions(schema.blocks);
 schema.settings.user_permissions_version=1;
 const containers=['section','container','row','column','card','columns'];
 const labels={section:'Section',container:'Container',row:'Row / Grid',column:'Column',card:'Card',columns:'Columns',modal:'Wedding Gift / Amplop Digital',icon:'Icon',heading:'Heading',paragraph:'Rich Text',image:'Image',gallery:'Gallery',audio:'Audio',video:'Video',file:'File',button:'Button',quote:'Quote',divider:'Divider',spacer:'Spacer',countdown:'Countdown',html:'Custom HTML',google_map:'Google Maps',wedding_event:'Wedding Event / Akad & Resepsi'};
 const iconOptions=[['fa-solid fa-heart','Heart'],['fa-solid fa-calendar-days','Calendar'],['fa-solid fa-location-dot','Location'],['fa-solid fa-clock','Clock'],['fa-solid fa-ring','Ring'],['fa-solid fa-champagne-glasses','Celebration'],['fa-solid fa-envelope','Envelope'],['fa-solid fa-camera','Camera'],['fa-solid fa-images','Gallery'],['fa-solid fa-music','Music'],['fa-solid fa-play','Play'],['fa-solid fa-phone','Phone'],['fa-solid fa-envelope-open','Open envelope'],['fa-solid fa-gift','Gift'],['fa-solid fa-star','Star'],['fa-solid fa-heart-circle-check','Favorite'],['fa-solid fa-user','User'],['fa-solid fa-users','Guests'],['fa-solid fa-house','Home'],['fa-solid fa-map','Map'],['fa-solid fa-map-pin','Map pin'],['fa-solid fa-car','Car'],['fa-solid fa-plane','Plane'],['fa-solid fa-church','Church'],['fa-solid fa-mug-hot','Coffee'],['fa-solid fa-utensils','Dining'],['fa-solid fa-cake-candles','Cake'],['fa-solid fa-bell','Bell'],['fa-solid fa-check','Check'],['fa-solid fa-arrow-right','Arrow'],['fa-solid fa-chevron-down','Chevron'],['fa-brands fa-instagram','Instagram'],['fa-brands fa-whatsapp','WhatsApp'],['fa-brands fa-facebook','Facebook'],['fa-brands fa-tiktok','TikTok']];
 const defaults={section:{label:'New Section'},container:{label:'Container'},row:{columns:2},column:{label:'Column'},card:{label:'Card'},columns:{columns:2},icon:{icon_library:'fontawesome',icon_class:'fa-solid fa-heart',aria_label:'Heart',size:48},modal:{trigger_text:'Kirim Hadiah',title:'Wedding Gift',description:'Doa restu Anda adalah hadiah terindah bagi kami.',bank_name:'',account_holder:'',gift_person_1_name:'Mempelai Wanita',gift_person_2_name:'Mempelai Pria',allowed_methods:['qris','bank'],media_id:null},heading:{text:'The Wedding Of',level:'h2'},paragraph:{html:'<p>Tulis deskripsi undangan di sini.</p>'},image:{media_id:null,alt:'Foto pasangan'},gallery:{items:[],max_images:5},audio:{media_id:null},video:{media_id:null},file:{media_id:null,label:'Unduh file'},button:{text:'Buka undangan',url:'#'},quote:{text:'Kalimat kutipan',author:''},divider:{},spacer:{height:40},countdown:{label:'Countdown Times',date:'',background_image_url:'',overlay_opacity:45,button_text:'Save The Date'},html:{html:'<p>Konten HTML</p>'},google_map:{map_url:''},wedding_event:{logo_text:'I ♥ D',couple_names:'Akad Nikah',background_color:'#183b32',background_image_media_id:null,overlay_opacity:65,event_1_title:'Akad Nikah',event_1_date:'Minggu, 12 Desember 20xx',event_1_time:'08.30 WITA s.d Selesai',event_1_venue:'Kediaman Mempelai Wanita',event_1_address:'Alamat acara pertama',event_1_map_url:'',event_2_title:'Resepsi',event_2_date:'Minggu, 12 Desember 20xx',event_2_time:'08.30 WITA s.d Selesai',event_2_venue:'Kediaman Mempelai Wanita',event_2_address:'Alamat acara kedua',event_2_map_url:''}};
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
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const uid=()=>crypto.randomUUID?crypto.randomUUID():'b-'+Date.now()+'-'+Math.random().toString(16).slice(2);
 const snapshot=()=>{history.push(JSON.stringify(schema));if(history.length>50)history.shift();future=[];};
 const make=(type,variant=null)=>{const block={id:uid(),type,content:{...(defaults[type]||{})},style:{align:'center'},permissions:{user_can_edit_text:!['section','container','row','column','card','columns','divider','spacer'].includes(type),user_can_replace_image:mediaTypes.includes(type)||type==='modal',user_can_change_color:true,user_can_change_alignment:true,user_can_add_section:false,user_can_delete_section:false,user_allowed_blocks:[]},visible:true,children:[]};if(variant){block.content.component_variant=variant;const presets={'subheading':{level:'h3'},'eyebrow':{level:'h4'},'lead-text':{},'text-list':{html:'<ul><li>Item pertama</li><li>Item kedua</li><li>Item ketiga</li></ul>'},'description':{html:'<p>Tulis deskripsi singkat di sini.</p>'},'signature':{html:'<p>Dengan penuh cinta,<br>Nama Mempelai</p>'},'link-button':{text:'Lihat Selengkapnya',url:'#'},'heart-button':{text:'Dengan Cinta ♥',url:'#'},'dotted-divider':{},'large-spacer':{height:80},'content-wrapper':{label:'Content Wrapper'},'content-card':{label:'Content Card'},'vertical-stack':{label:'Vertical Stack'},'horizontal-stack':{columns:2},'gallery-loop':{items:[]},'masonry-gallery':{items:[]},'grid-loop':{columns:3},'content-loop':{html:'<p>Item konten pertama</p><p>Item konten kedua</p>'},'card-loop':{label:'Card Loop'},'wedding-gift':{allowed_methods:['qris','bank']}};Object.assign(block.content,presets[variant]||{});if(variant==='eyebrow')block.style.fontSize='12px';if(variant==='lead-text')block.style.fontSize='18px';if(variant==='dotted-divider')block.style.border='1px dashed #c5a46d';if(variant==='large-spacer')block.content.height=80;if(variant==='masonry-gallery')block.style.gap='16px';if(variant==='grid-loop')block.content.columns=3;}return block;};
 const makeFromPalette=button=>make(button.dataset.type,button.dataset.variant||null);
 function find(id,list=schema.blocks,parent=null){for(const b of list){if(b.id===id)return {block:b,list,parent};const f=find(id,b.children||[],b);if(f)return f;}return null;}
 function inlineIconMarkup(c){const x=c.inline_icon||{};const enabled=x.enabled===true;const cls=/^fa-(solid|regular|brands) fa-[a-z0-9-]+$/.test(x.class||'')?x.class:'fa-solid fa-heart';const size=Math.max(10,Math.min(80,Number(x.size)||18));const gap=Math.max(0,Math.min(40,Number(x.gap)||8));const color=/^#[0-9a-fA-F]{6}$/.test(x.color||'')?x.color:'currentColor';return {enabled,position:x.position==='right'?'right':'left',gap,html:'<i class="'+esc(cls)+'" style="font-size:'+size+'px;color:'+esc(color)+';line-height:1" aria-hidden="true"></i>'};}
 function preview(b){const c=b.content||{},s=b.style||{};const responsiveWidth=s.widthDesktop||'100%';const widthAlign=s.widthAlign||'center';const css=['text-align:'+esc(s.align||'center'),'color:'+esc(s.color||'#374151')];
 if(['section','card'].includes(b.type)){css.push('width:'+esc(responsiveWidth));css.push('max-width:'+esc(s.maxWidth&&s.maxWidth!=='none'?s.maxWidth:'100%'));css.push('margin-left:'+(widthAlign==='right'?'auto':widthAlign==='center'?'auto':'0'));css.push('margin-right:'+(widthAlign==='left'?'auto':widthAlign==='center'?'auto':'0'));}['background','backgroundColor','padding','margin','gap','borderRadius','fontSize','fontWeight','lineHeight','letterSpacing','width','maxWidth','minHeight'].forEach(k=>{if(s[k])css.push(({backgroundColor:'background-color',borderRadius:'border-radius',fontSize:'font-size',fontWeight:'font-weight',lineHeight:'line-height',letterSpacing:'letter-spacing',maxWidth:'max-width',minHeight:'min-height'}[k]||k.replace(/[A-Z]/g,m=>'-'+m.toLowerCase()))+':'+esc(s[k]));});
 let body='';
 if(b.type==='modal'){const methods=Array.isArray(c.allowed_methods)?c.allowed_methods:['qris','bank'];body='<button class="inline-block rounded-full bg-emerald-800 px-5 py-2 text-white">'+esc(c.trigger_text||'Kirim Hadiah')+'</button><div class="mt-2 rounded-lg border border-dashed p-3 text-xs"><b>'+esc(c.title||'Wedding Gift')+'</b><div class="mt-1">Metode: '+methods.map(x=>x==='qris'?'QRIS':'Nomor rekening').join(' + ')+'</div></div>'; }
 if(b.type==='icon'){const cls=esc(c.icon_class||'fa-solid fa-heart');body='<i class="'+cls+'" style="font-size:'+Math.max(12,Math.min(240,Number(c.size)||48))+'px;line-height:1" aria-hidden="true"></i>';}
 else if(b.type==='wedding_event'){const op=Math.max(0,Math.min(90,Number(c.overlay_opacity??65)))/100;const bg=(c.background_image_media_id&&mediaUrls[c.background_image_media_id])||'';const bgColor=/^#[0-9a-fA-F]{6}$/.test(c.background_color||'')?c.background_color:'#183b32';const ev=n=>'<div class="py-5 text-center text-white"><div class="font-serif text-3xl italic">'+esc(c['event_'+n+'_title']||'Acara')+'</div><p class="mt-3 text-sm">'+esc(c['event_'+n+'_date']||'Tanggal acara')+'</p><p class="mt-2 text-sm">'+esc(c['event_'+n+'_time']||'Waktu acara')+'</p><p class="mt-4 font-semibold">'+esc(c['event_'+n+'_venue']||'Nama tempat')+'</p><p class="text-sm italic">'+esc(c['event_'+n+'_address']||'Alamat acara')+'</p><a class="mt-3 inline-flex rounded-xl border-2 border-white px-5 py-2 text-sm">⌖ Location</a></div>';body='<div class="rounded-xl bg-cover bg-center p-6 text-white" style="background-color:'+bgColor+';background-image:linear-gradient(rgba(0,0,0,'+op+'),rgba(0,0,0,'+op+'))'+(bg?',url(\''+esc(bg)+'\')':'')+';min-height:560px"><div class="mx-auto max-w-xl text-center"><div class="mb-8 text-3xl font-serif">'+esc(c.logo_text||'I ♥ D')+'</div><div class="font-serif text-4xl italic">'+esc(c.couple_names||'Akad Nikah')+'</div>'+ev(1)+'<hr class="border-white/70">'+ev(2)+'</div></div>';}
 else if(b.type==='heading')body='<div class="font-serif text-3xl">'+esc(c.text)+'</div>';
 else if(b.type==='paragraph'||b.type==='html')body='<div>'+esc((c.html||'').replace(/<[^>]*>/g,' '))+'</div>';
 else if(b.type==='image'){const shape=s.imageShape||'rounded';const shapeCss=shape==='circle'?'width:220px;height:220px;aspect-ratio:1;border-radius:50%;':shape==='square'?'width:100%;max-width:260px;height:auto;aspect-ratio:1;border-radius:0;':shape==='extra-rounded'?'border-radius:24px;':'border-radius:12px;';body=c.media_id&&mediaUrls[c.media_id]?'<img src="'+esc(mediaUrls[c.media_id])+'" alt="'+esc(c.alt||'')+'" style="display:block;max-width:100%;max-height:260px;object-fit:cover;'+shapeCss+'">':'<div class="rounded-lg bg-stone-100 p-8 text-stone-400">▧ '+esc(c.alt||'Image')+'</div>';}
 else if(b.type==='gallery'){const shape=s.imageShape||'rounded';const shapeCss=shape==='circle'?'border-radius:50%;aspect-ratio:1;':shape==='square'?'border-radius:0;aspect-ratio:1;':shape==='extra-rounded'?'border-radius:24px;':'border-radius:12px;';const items=(c.items||[]).slice(0,Math.max(1,Math.min(30,Number(c.max_images)||5)));const masonry=['gallery-loop','masonry-gallery'].includes(c.component_variant);body=items.length?'<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">'+items.map(item=>mediaUrls[item.media_id]?'<img src="'+esc(mediaUrls[item.media_id])+'" style="width:100%;height:'+(masonry?'auto':'90px')+';min-height:'+(masonry?'70px':'90px')+';object-fit:cover;'+shapeCss+'">':'').join('')+'</div>':'<div class="rounded-lg bg-stone-100 p-6 text-stone-400">'+(masonry?'▦ Gallery Loop':'▦ Gallery')+' · Maks. '+Math.max(1,Math.min(30,Number(c.max_images)||5))+' foto</div>';}
 else if(b.type==='audio')body=c.media_id&&mediaUrls[c.media_id]?'<audio controls src="'+esc(mediaUrls[c.media_id])+'"></audio>':'<div class="text-xs text-slate-400">♫ Audio / Music</div>';
 else if(b.type==='video')body=c.media_id&&mediaUrls[c.media_id]?'<video controls src="'+esc(mediaUrls[c.media_id])+'" style="max-width:100%;max-height:180px"></video>':'<div class="text-xs text-slate-400">▷ Video</div>';
 else if(b.type==='file')body='<div class="text-xs text-slate-500">↧ '+esc(c.label||'File')+'</div>';
 else if(b.type==='google_map'){const mapEmbed=googleMapEmbedUrl(c.map_url);body=mapEmbed?'<div class="overflow-hidden rounded-xl border border-stone-200 bg-stone-50"><iframe src="'+esc(mapEmbed)+'" title="Preview Google Maps" loading="lazy" style="width:100%;height:190px;border:0"></iframe><div class="p-2 text-center text-xs text-emerald-900">⌖ Preview lokasi Google Maps</div></div>':(c.map_url?'<div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">Link belum dapat dibuat menjadi preview peta. Gunakan link Google Maps lengkap atau link Embed dari Google Maps.</div>':'<div class="rounded-lg border border-dashed p-6 text-center text-sm text-stone-400">⌖ Tempel link Google Maps</div>');}
 else if(b.type==='button'){const x=inlineIconMarkup(c);body='<span class="inline-flex items-center rounded-full bg-emerald-800 px-5 py-2 text-white" style="gap:'+x.gap+'px">'+(x.enabled&&x.position==='left'?x.html:'')+esc(c.text||'Button')+(x.enabled&&x.position==='right'?x.html:'')+'</span>';}
 else if(b.type==='divider')body='<hr>';
 else if(b.type==='spacer')body='<div style="height:'+Math.min(200,Number(c.height)||40)+'px"></div>';
 else if(b.type==='quote')body='<blockquote class="italic">“'+esc(c.text)+'”</blockquote>';
 else if(b.type==='countdown'){const op=Math.max(0,Math.min(90,Number(c.overlay_opacity??45)))/100;body='<div class="relative overflow-hidden rounded-xl bg-cover bg-center px-5 py-12 text-center text-white" style="min-height:320px;background-image:linear-gradient(rgba(0,0,0,'+op+'),rgba(0,0,0,'+op+')),url(\''+esc(c.background_image_url||'')+'\')"><div class="font-serif text-3xl italic">'+esc(c.label||'Countdown Times')+'</div><div class="mx-auto mt-8 grid max-w-2xl grid-cols-4 gap-3">'+['Hari','Jam','Menit','Detik'].map((x,i)=>'<div><div class="text-2xl">'+['17','00','09','31'][i]+'</div><div class="text-sm">'+x+'</div></div>').join('')+'</div><span class="mt-7 inline-flex rounded-xl border-2 border-white px-6 py-2">▣ '+esc(c.button_text||'Save The Date')+'</span></div>';}
 else body='<div class="text-sm text-slate-500">'+esc(labels[b.type]||b.type)+(c.label?' · '+esc(c.label):'')+'</div>';
 const child=(b.children||[]).map(x=>renderBlock(x)).join('');
 const layout=['row','columns'].includes(b.type)?'display:grid;grid-template-columns:repeat('+Math.max(1,Math.min(4,Number(c.columns)||2))+',minmax(0,1fr));gap:12px;':'';
 const bg=(s.background_image_media_id&&mediaUrls[s.background_image_media_id])?'background-image:url('+esc(mediaUrls[s.background_image_media_id])+');':'';
 const responsiveId='cms-width-'+String(b.id||'').replace(/[^a-zA-Z0-9_-]/g,'');
 const responsiveCss=['section','card'].includes(b.type)?'<style>@media(max-width:1023px){#'+responsiveId+'{width:'+esc(s.widthTablet||'100%')+'!important}}@media(max-width:639px){#'+responsiveId+'{width:'+esc(s.widthMobile||'100%')+'!important}}</style>':'';
 return responsiveCss+'<div id="'+responsiveId+'" class="cms-preview-surface" style="'+css.join(';')+';'+bg+'background-size:'+esc(s.backgroundSize||'cover')+';background-position:'+esc(s.backgroundPosition||'center')+';background-repeat:'+esc(s.backgroundRepeat||'no-repeat')+';">'+body+((containers.includes(b.type))?'<div class="cms-nested" style="'+layout+'">'+(child||'<span class="text-xs text-slate-400">Container kosong — tambahkan blok di dalamnya</span>')+'</div>':'')+'</div>';
 }
 function renderBlock(b){const active=b.id===selected;return '<article class="cms-block '+(active?'is-selected':'')+'" data-id="'+esc(b.id)+'"><div class="cms-block-head"><span><b>'+esc(labels[b.type]||b.type)+'</b><small> '+(b.visible?'Visible':'Hidden')+'</small></span><span class="cms-actions"><button type="button" data-action="up" title="Move up">↑</button><button type="button" data-action="down" title="Move down">↓</button><button type="button" data-action="select" title="Pengaturan">⚙</button><button type="button" data-action="delete" title="Hapus blok">✕</button></span></div><div class="cms-block-preview" style="'+(b.visible?'':'opacity:.35;')+'">'+preview(b)+'</div>'+(containers.includes(b.type)?'<div class="cms-child-tools"><button type="button" data-action="add-child">＋ Add inside</button><span>'+((b.children||[]).length)+' child blocks</span></div>':'')+'</article>';}
 function destroySortables(){sortables.forEach(x=>x.destroy());sortables=[];}
 function listForNode(node){
   if(node===canvas)return schema.blocks;
   const owner=node.closest('.cms-block');
   const parent=owner?find(owner.dataset.id)?.block:null;
   return parent?(parent.children=Array.isArray(parent.children)?parent.children:[]):schema.blocks;
 }
 function draw(){
   destroySortables();
   canvas.innerHTML=schema.blocks.map(renderBlock).join('');
   empty.classList.toggle('hidden',schema.blocks.length>0);
   drawOutline();
   $('.cms-block',canvas)&&$$('.cms-block',canvas).forEach(el=>{
     el.addEventListener('click',e=>{
       if(e.target.closest('.cms-block')!==el)return;
       const action=e.target.closest('[data-action]')?.dataset.action;
       if(action==='add-child'){
         e.stopPropagation();const f=find(el.dataset.id);if(!f||!containers.includes(f.block.type))return;
         snapshot();const child=make('heading');f.block.children=f.block.children||[];f.block.children.push(child);selected=child.id;draw();drawInspector();return;
       }
       if(action==='up'||action==='down'){e.stopPropagation();move(el.dataset.id,action==='up'?-1:1);return;}
       if(action==='delete'){
         e.stopPropagation();const f=find(el.dataset.id);if(!f||!confirm('Hapus blok '+(labels[f.block.type]||f.block.type)+' beserta seluruh isi di dalamnya?'))return;
         snapshot();f.list.splice(f.list.indexOf(f.block),1);selected=null;draw();drawInspector();return;
       }
       if(action==='select')e.stopPropagation();
       selected=el.dataset.id;draw();drawInspector();
     });
   });
   if(window.Sortable){
     $$('.cms-block-grid').forEach(palette=>sortables.push(new Sortable(palette,{
       group:{name:'cms-blocks',pull:'clone',put:false},sort:false,animation:150,
       draggable:'.block-add',onEnd:e=>{
         if(!e.to||e.to===palette)return;
         const type=e.item.dataset.type;
         if(!type||!containers.concat(Object.keys(defaults)).includes(type)){draw();return;}
         const target=listForNode(e.to),index=Math.max(0,e.newIndex);
         snapshot();const block=make(type,e.item.dataset.variant||null);target.splice(Math.min(index,target.length),0,block);selected=block.id;draw();drawInspector();
       }
     })));
     const attach=node=>sortables.push(new Sortable(node,{
       group:{name:'cms-blocks',pull:true,put:true},animation:150,handle:'.cms-block-head',draggable:'.cms-block',
       onStart:e=>{const found=find(e.item.dataset.id);dragState=found?{block:found.block,source:found.list}:null;},
       onEnd:e=>{
         if(!e.to)return;
         const target=listForNode(e.to);
         if(dragState&&dragState.block){
           snapshot();
           if(dragState.source!==target){
             const oldIndex=dragState.source.indexOf(dragState.block);
             if(oldIndex>=0)dragState.source.splice(oldIndex,1);
             target.splice(Math.max(0,Math.min(e.newIndex,target.length)),0,dragState.block);
           }else{
             const oldIndex=target.indexOf(dragState.block);
             if(oldIndex>=0){target.splice(oldIndex,1);target.splice(Math.max(0,Math.min(e.newIndex,target.length)),0,dragState.block);}
           }
           dragState=null;draw();
         }
       }
     }));
     attach(canvas);
     $$('.cms-nested',canvas).forEach(attach);
   }
 }
 function drawOutline(){
   const host=$('#structure-tree'); if(!host)return;
   const icons={icon:'✦',section:'▤',container:'▣',row:'▥',column:'▯',card:'▢',columns:'▦',heading:'T',paragraph:'¶',image:'▧',gallery:'▦',audio:'♫',video:'▷',button:'▰',quote:'❞',divider:'―',spacer:'↕',countdown:'◷',file:'↧',html:'⌘'};
   const render=(items,depth=0)=>items.map(block=>{
     const active=block.id===selected;
     const children=Array.isArray(block.children)&&block.children.length?'<div class="cms-outline-children">'+render(block.children,depth+1)+'</div>':'';
     return '<div><button type="button" class="cms-outline-item '+(active?'active':'')+'" data-outline-select="'+esc(block.id)+'" style="margin-left:'+(depth?0:0)+'px"><span class="cms-outline-icon">'+(icons[block.type]||'•')+'</span><span>'+esc(labels[block.type]||block.type)+'</span></button>'+children+'</div>';
   }).join('');
   host.innerHTML=render(schema.blocks)||'<p class="text-xs text-slate-400">Belum ada elemen.</p>';
 }
 $('#structure-tree')?.addEventListener('click',e=>{
   const button=e.target.closest('[data-outline-select]');if(!button)return;
   selected=button.dataset.outlineSelect;draw();drawInspector();
 });
 $$('[data-cms-tab]').forEach(button=>button.addEventListener('click',()=>{
   $$('[data-cms-tab]').forEach(x=>x.classList.toggle('active',x===button));
   $$('[data-cms-panel]').forEach(panel=>panel.classList.toggle('hidden',panel.dataset.cmsPanel!==button.dataset.cmsTab));
 }));
 function move(id,delta){const f=find(id);if(!f)return;const i=f.list.indexOf(f.block),j=i+delta;if(j<0||j>=f.list.length)return;snapshot();f.list.splice(i,1);f.list.splice(j,0,f.block);draw();}
 function input(label,key,value,type='text',scope='content'){return '<label class="cms-label">'+label+'<input class="cms-input" data-'+scope+'="'+key+'" type="'+type+'" value="'+esc(value??'')+'"></label>';}
 function select(label,key,value,opts,scope='content'){return '<label class="cms-label">'+label+'<select class="cms-input" data-'+scope+'="'+key+'">'+opts.map(([v,l])=>'<option value="'+v+'" '+(value===v?'selected':'')+'>'+l+'</option>').join('')+'</select></label>';}
 function drawInspector(){const f=selected?find(selected):null;$('#settings-empty').classList.toggle('hidden',!!f);inspector.classList.toggle('hidden',!f);inspector.innerHTML='';if(!f)return;const b=f.block,c=b.content||{},s=b.style||{},p=b.permissions||{};let h='<div class="cms-inspector-title">'+esc(labels[b.type]||b.type)+'</div>';if(b.type==='modal'){const methods=Array.isArray(c.allowed_methods)?c.allowed_methods:['qris','bank'];h+='<div class="cms-inspector-title">Metode hadiah yang tersedia untuk User</div><label class="cms-check"><input type="checkbox" data-gift-method="qris" '+(methods.includes('qris')?'checked':'')+'> QRIS (User mengunggah gambar QRIS)</label><label class="cms-check"><input type="checkbox" data-gift-method="bank" '+(methods.includes('bank')?'checked':'')+'> Nomor rekening (User mengisi data rekening)</label><p class="text-xs text-slate-500 mt-2">Aktifkan satu atau kedua metode. User hanya dapat mengisi metode yang diaktifkan.</p>'; }
 const keys={icon:['aria_label','size'],modal:['trigger_text','title','description','gift_person_1_name','gift_person_2_name'],heading:['text','level'],paragraph:['html'],section:['label'],container:['label'],row:['columns'],column:['label'],card:['label'],columns:['columns'],image:['alt','caption','media_id'],gallery:['max_images'],audio:['media_id'],video:['media_id'],file:['label','media_id'],button:['text','url'],quote:['text','author'],countdown:['label','date'],google_map:['map_url'],wedding_event:['logo_text','couple_names','background_color','overlay_opacity','event_1_title','event_1_date','event_1_time','event_1_venue','event_1_address','event_1_map_url','event_2_title','event_2_date','event_2_time','event_2_venue','event_2_address','event_2_map_url'],spacer:['height'],html:['html']};
 if(['section','card'].includes(b.type)){const widthOptions=[['auto','Otomatis'],['100%','100% - Full'],['95%','95%'],['90%','90%'],['85%','85%'],['80%','80%'],['75%','75%'],['66.6667%','66.67%'],['50%','50%'],['1200px','1200 px'],['1100px','1100 px'],['960px','960 px'],['800px','800 px'],['720px','720 px'],['640px','640 px'],['540px','540 px'],['480px','480 px']];h+='<div class="cms-inspector-title">Lebar & Responsive</div><p class="text-xs text-slate-500 mb-2">Atur lebar komponen secara terpisah untuk setiap ukuran layar. Pengaturan ini hanya dikendalikan Master.</p>'+select('Lebar Desktop','widthDesktop',s.widthDesktop||'100%',widthOptions,'style')+select('Lebar Tablet','widthTablet',s.widthTablet||'100%',widthOptions,'style')+select('Lebar Mobile / HP','widthMobile',s.widthMobile||'100%',widthOptions,'style')+select('Batas lebar maksimum','maxWidth',s.maxWidth||'1200px',[['none','Tanpa batas'],['1200px','1200 px'],['1100px','1100 px'],['960px','960 px'],['800px','800 px'],['720px','720 px'],['640px','640 px'],['540px','540 px'],['480px','480 px']],'style')+select('Posisi horizontal','widthAlign',s.widthAlign||'center',[['left','Kiri'],['center','Tengah'],['right','Kanan']],'style')+'<div class="cms-inspector-title mt-4">Background default</div>'+input('Warna background','backgroundColor',s.backgroundColor||'#ffffff','color','style')+select('Ukuran gambar','backgroundSize',s.backgroundSize||'cover',[['cover','Cover'],['contain','Contain'],['auto','Asli']],'style')+select('Posisi gambar','backgroundPosition',s.backgroundPosition||'center',[['center','Tengah'],['top','Atas'],['bottom','Bawah'],['left','Kiri'],['right','Kanan'],['center top','Tengah atas'],['center bottom','Tengah bawah']],'style')+select('Pengulangan gambar','backgroundRepeat',s.backgroundRepeat||'no-repeat',[['no-repeat','Tidak diulang'],['repeat','Ulangi'],['repeat-x','Ulangi horizontal'],['repeat-y','Ulangi vertikal']],'style')+'<p class="text-xs text-slate-500 mt-2">Pengaturan ini menjadi tampilan awal. User hanya dapat mengubahnya jika izin background diaktifkan.</p>';}
 if(b.type==='icon'){const current=c.icon_class||'fa-solid fa-heart';h+='<div class="cms-label">Pilih ikon</div><input type="search" class="cms-input mb-3" data-icon-search placeholder="Cari ikon: calendar, heart, location..." value=""><div class="cms-icon-picker" style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px">'+iconOptions.map(([icon,name])=>'<button type="button" data-icon-choice="'+esc(icon)+'" title="'+esc(name)+'" aria-label="'+esc(name)+'" class="rounded-xl border p-3 text-center hover:border-emerald-700 '+(current===icon?'border-emerald-700 bg-emerald-50':'border-stone-200')+'"><i class="'+esc(icon)+'" style="font-size:22px"></i><span style="display:block;font-size:10px;margin-top:5px">'+esc(name)+'</span></button>').join('')+'</div><p class="text-xs text-slate-500 mt-2" data-icon-selected>Ikon terpilih: '+esc(iconOptions.find(x=>x[0]===current)?.[1]||'Custom icon')+'</p>';}
  if(['button','heading','file','countdown','modal'].includes(b.type)){const x=c.inline_icon||{};const current=x.class||'fa-solid fa-heart';h+='<div class="cms-inspector-title">Ikon di dalam '+esc(labels[b.type])+'</div><label class="cms-check"><input type="checkbox" data-inline-enabled '+(x.enabled?'checked':'')+'> Gunakan ikon</label><input type="search" class="cms-input mb-2" data-inline-search placeholder="Cari ikon..."><div class="cms-icon-picker" style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px">'+iconOptions.map(([ic,name])=>'<button type="button" data-inline-choice="'+esc(ic)+'" title="'+esc(name)+'" class="rounded-xl border p-2 text-center '+(current===ic?'border-emerald-700 bg-emerald-50':'border-stone-200')+'"><i class="'+esc(ic)+'" style="font-size:20px"></i><span style="display:block;font-size:9px;margin-top:4px">'+esc(name)+'</span></button>').join('')+'</div><label class="cms-label">Posisi ikon<select class="cms-input" data-inline-field="position"><option value="left" '+((x.position||'left')==='left'?'selected':'')+'>Kiri</option><option value="right" '+(x.position==='right'?'selected':'')+'>Kanan</option></select></label>'+input('Ukuran ikon (px)','size',x.size||18,'number','inline')+input('Jarak ikon (px)','gap',x.gap??8,'number','inline')+input('Warna ikon','color',x.color||'#ffffff','color','inline')+'<p class="text-xs text-slate-500 mt-2">Pilih ikon langsung dari katalog di atas.</p>';}
 (keys[b.type]||[]).forEach(k=>{if(k==='level'){h+=select('Heading level',k,c[k]||'h2',[['h1','H1'],['h2','H2'],['h3','H3'],['h4','H4']]);return;}if(['map_url','event_1_map_url','event_2_map_url'].includes(k)){h+='<label class="cms-label">Link Google Maps<input class="cms-input" data-content="'+k+'" type="url" placeholder="https://maps.app.goo.gl/..." value="'+esc(c[k]||'')+'"></label>';return;}if(k==='background_color'){h+='<label class="cms-label">Warna background<input class="cms-input" data-content="'+k+'" type="color" value="'+esc(c[k]||'#183b32')+'"></label>';return;}if(k==='overlay_opacity'){h+='<label class="cms-label">Gelap overlay <span data-overlay-value>'+Math.max(0,Math.min(90,Number(c[k]??65)))+'%</span><input class="cms-input" data-content="'+k+'" type="range" min="0" max="90" value="'+Math.max(0,Math.min(90,Number(c[k]??65)))+'"></label>';return;}if(k==='html'){h+='<label class="cms-label">HTML / Rich text<textarea class="cms-input" rows="5" data-content="'+k+'">'+esc(c[k]||'')+'</textarea></label>';return;}if(k==='media_id'){const purpose=b.type==='gallery'?'gallery':b.type==='file'?'file':(b.type==='modal'?'image':b.type);h+='<div class="cms-label">Media '+(c[k]?'(ID #'+esc(c[k])+')':'')+'<button type="button" class="cms-media-pick" data-media-upload="'+purpose+'">＋ Upload / ganti media</button></div>';return;}h+=input(k.replace(/_/g,' '),k,c[k],k==='columns'||k==='height'||k==='size'?'number':'text');});
 if(b.type==='wedding_event'){const bgId=c.background_image_media_id;h+='<div class="cms-inspector-title">Background Wedding Event</div><p class="text-xs text-slate-500 mb-2">Gunakan warna saja atau unggah foto sebagai background. Foto akan ditampilkan dengan overlay agar teks tetap terbaca.</p><div class="rounded-xl border border-stone-200 bg-stone-50 p-3 text-xs text-stone-600 mb-2">'+(bgId&&mediaUrls[bgId]?'<img src="'+esc(mediaUrls[bgId])+'" alt="Background Wedding Event" class="mb-2 h-28 w-full rounded-lg object-cover"><span>Foto background sudah dipilih.</span>':'<span>Belum ada foto background. Warna background akan digunakan.</span>')+'</div><button type="button" class="cms-media-pick" data-media-upload="wedding_event_background">＋ Upload / ganti foto background</button>'+(bgId?'<button type="button" class="cms-media-pick mt-2" data-wedding-event-background-clear>Hapus foto, gunakan warna</button>':'')+'<p class="text-xs text-slate-500 mt-2">Format JPG, PNG, WebP atau GIF.</p>';}
 if(b.type==='gallery')h+='<div class="cms-inspector-title">Pengaturan Galeri</div>'+input('Maksimal foto (1–30)','max_images',Math.max(1,Math.min(30,Number(c.max_images)||5)),'number')+'<p class="text-xs text-slate-500">User hanya dapat mengunggah sampai batas foto yang Anda tentukan.</p><div class="cms-label">Foto galeri<button type="button" class="cms-media-pick" data-media-upload="gallery">＋ Upload foto ke galeri</button></div>';
 h+='<div class="cms-inspector-title">Style & Layout</div>';
 h+=input('Text color','color',s.color||'#374151','color','style')+input('Background color','backgroundColor',s.backgroundColor||'#ffffff','color','style');
 h+=select('Text alignment','align',s.align||'center',[['left','Left'],['center','Center'],['right','Right'],['justify','Justify']],'style');
 ['padding','margin','gap','width','maxWidth','minHeight',...(b.type==='card'?['borderRadius']:[]),'fontSize','fontWeight','lineHeight','letterSpacing'].forEach(k=>h+=input(k,k,s[k]||'','text','style'));
 if(['image','gallery'].includes(b.type)){const shape=s.imageShape||'rounded';h+='<label class="cms-label">Bentuk '+(b.type==='image'?'gambar':'gambar galeri')+'<select class="cms-input" data-image-shape><option value="square" '+(shape==='square'?'selected':'')+'>Kotak / Square</option><option value="rounded" '+(shape==='rounded'?'selected':'')+'>Rounded</option><option value="extra-rounded" '+(shape==='extra-rounded'?'selected':'')+'>Extra rounded</option><option value="circle" '+(shape==='circle'?'selected':'')+'>Lingkaran</option></select></label><p class="text-xs text-slate-500 mt-1">Bentuk ini diterapkan pada preview dan halaman undangan.</p>';}
 if(b.type==='card')h+=input('Radius card','borderRadius',s.borderRadius||'16px','text','style');
 h+='<label class="cms-check"><input type="checkbox" data-visible '+(b.visible?'checked':'')+'> Visible on invitation</label>';
 h+='<div class="cms-inspector-title">User permissions</div>';
 [['user_can_edit_text','User dapat mengubah teks / konten'],['user_can_replace_image','User dapat mengganti media'],['user_can_change_color','User dapat mengubah warna'],['user_can_change_alignment','User dapat mengubah perataan'],...(['section','card'].includes(b.type)?[['user_can_change_background','User dapat mengubah background (warna / gambar)'],['user_can_change_radius','User dapat mengubah radius sudut'],['user_can_change_spacing','User dapat mengubah padding dan jarak']]:(b.type==='wedding_event'?[['user_can_change_background','User dapat mengganti background (warna / foto)']]:[]))].forEach(([k,l])=>h+='<label class="cms-check"><input type="checkbox" data-permission="'+k+'" '+(p[k]?'checked':'')+'> '+l+'</label>');
 h+='<div class="grid grid-cols-2 gap-2 pt-3"><button type="button" id="duplicate-block" class="toolbar-button text-slate-800">Duplicate</button><button type="button" id="delete-block" class="rounded-lg bg-rose-600 p-2 text-xs text-white">Delete</button></div>';inspector.innerHTML=h;
 inspector.querySelectorAll('[data-gift-method]').forEach(el=>el.addEventListener('change',()=>{const selected=[...inspector.querySelectorAll('[data-gift-method]:checked')].map(x=>x.dataset.giftMethod);if(!selected.length){el.checked=true;return;}snapshot();b.content=b.content||{};b.content.allowed_methods=selected;draw();drawInspector();}));
 const iconSearch=inspector.querySelector('[data-icon-search]');if(iconSearch)iconSearch.addEventListener('input',()=>{const q=iconSearch.value.toLowerCase().trim();inspector.querySelectorAll('[data-icon-choice]').forEach(button=>{button.hidden=!button.title.toLowerCase().includes(q)&&!button.dataset.iconChoice.toLowerCase().includes(q);});});
  const inlineSearch=inspector.querySelector('[data-inline-search]');if(inlineSearch)inlineSearch.addEventListener('input',()=>{const q=inlineSearch.value.toLowerCase().trim();inspector.querySelectorAll('[data-inline-choice]').forEach(button=>{button.hidden=!button.title.toLowerCase().includes(q)&&!button.dataset.inlineChoice.toLowerCase().includes(q);});});
  inspector.querySelector('[data-inline-enabled]')?.addEventListener('change',e=>{snapshot();b.content=b.content||{};b.content.inline_icon=b.content.inline_icon||{};b.content.inline_icon.enabled=e.target.checked;draw();drawInspector();});
  inspector.querySelectorAll('[data-inline-choice]').forEach(choice=>choice.addEventListener('click',()=>{snapshot();b.content=b.content||{};b.content.inline_icon=b.content.inline_icon||{};b.content.inline_icon.class=choice.dataset.inlineChoice;b.content.inline_icon.enabled=true;draw();drawInspector();}));
  inspector.querySelectorAll('[data-inline-field],[data-inline="size"],[data-inline="gap"],[data-inline="color"]').forEach(el=>el.addEventListener('input',()=>{snapshot();b.content=b.content||{};b.content.inline_icon=b.content.inline_icon||{};const key=el.dataset.inlineField||el.dataset.inline;b.content.inline_icon[key]=(el.type==='number'||el.type==='range')?(el.value===''?null:Number(el.value)):el.value;draw();}));
 $$('[data-icon-choice]',inspector).forEach(choice=>choice.addEventListener('click',()=>{snapshot();b.content=b.content||{};b.content.icon_library='fontawesome';b.content.icon_class=choice.dataset.iconChoice;b.content.aria_label=choice.title;inspector.querySelectorAll('[data-icon-choice]').forEach(button=>button.classList.toggle('border-emerald-700',button===choice));const selectedLabel=inspector.querySelector('[data-icon-selected]');if(selectedLabel)selectedLabel.textContent='Ikon terpilih: '+choice.title;draw();}));
 $$('[data-content]',inspector).forEach(el=>el.addEventListener('input',()=>{snapshot();b.content=b.content||{};b.content[el.dataset.content]=el.type==='number'?(el.value===''?null:Number(el.value)):el.value;draw();}));
 $$('[data-style]',inspector).forEach(el=>el.addEventListener('input',()=>{snapshot();b.style=b.style||{};b.style[el.dataset.style]=el.value;draw();}));
 inspector.querySelector('[data-image-shape]')?.addEventListener('change',e=>{snapshot();b.style=b.style||{};b.style.imageShape=e.target.value;draw();drawInspector();});
 $$('[data-permission]',inspector).forEach(el=>el.addEventListener('change',()=>{snapshot();b.permissions=b.permissions||{};b.permissions[el.dataset.permission]=el.checked;}));
 $$('[data-allowed-block]',inspector).forEach(el=>el.addEventListener('change',()=>{snapshot();b.permissions=b.permissions||{};const list=Array.isArray(b.permissions.user_allowed_blocks)?b.permissions.user_allowed_blocks:[];b.permissions.user_allowed_blocks=el.checked?[...new Set([...list,el.dataset.allowedBlock])]:list.filter(x=>x!==el.dataset.allowedBlock); }));
 $('[data-visible]',inspector).addEventListener('change',e=>{snapshot();b.visible=e.target.checked;draw();drawInspector();});
 $('#duplicate-block').onclick=()=>{snapshot();const copy=JSON.parse(JSON.stringify(b));copy.id=uid();f.list.splice(f.list.indexOf(b)+1,0,copy);selected=copy.id;draw();drawInspector();};
 $('#delete-block').onclick=()=>{if(!confirm('Hapus blok ini?'))return;snapshot();f.list.splice(f.list.indexOf(b),1);selected=null;draw();drawInspector();};
 }
 $$('.block-add').forEach(btn=>btn.addEventListener('click',()=>{snapshot();const b=makeFromPalette(btn);schema.blocks.push(b);selected=b.id;draw();drawInspector();}));
 const libraryHost=$('.cms-left-panel');
 const toggleLibraryCategory=heading=>{
   const group=heading?.closest('[data-library-category]');
   const grid=group?.querySelector('.cms-block-grid');
   if(!group||!grid)return;
   const collapsed=grid.classList.toggle('cms-category-collapsed');
   group.classList.toggle('is-collapsed',collapsed);
   heading.setAttribute('aria-expanded',collapsed?'false':'true');
 };
 libraryHost?.addEventListener('click',event=>{
   const tab=event.target.closest('[data-library-tab]');
   if(tab){
     $$('.cms-library-tab').forEach(item=>{const active=item===tab;item.classList.toggle('active',active);item.setAttribute('aria-selected',active?'true':'false');});
     $$('[data-library-panel]').forEach(panel=>panel.classList.toggle('hidden',panel.dataset.libraryPanel!==tab.dataset.libraryTab));
     const search=$('#block-search');if(search)search.value='';
     $$('.block-add,.cms-preset-card').forEach(item=>item.hidden=false);
     $$('[data-library-category]').forEach(group=>group.hidden=false);
     return;
   }
   const heading=event.target.closest('.cms-group-title');
   if(heading)toggleLibraryCategory(heading);
 });
 libraryHost?.addEventListener('keydown',event=>{
   const heading=event.target.closest('.cms-group-title[role="button"]');
   if(!heading||!['Enter',' '].includes(event.key))return;
   event.preventDefault();toggleLibraryCategory(heading);
 });
 $$('.cms-group-title').forEach(heading=>{heading.setAttribute('role','button');heading.setAttribute('tabindex','0');heading.setAttribute('aria-expanded','true');heading.setAttribute('title','Klik untuk buka/tutup kategori');});
 $$('.cms-preset-card').forEach(button=>button.addEventListener('click',()=>{
   const type=button.dataset.preset;
   const presets={
     hero:[['heading',{text:'The Wedding Of',level:'h1'}],['paragraph',{html:'<p>Dengan penuh sukacita, kami mengundang Anda.</p>'}],['button',{text:'Lihat Detail Acara',url:'#acara'}]],
     story:[['heading',{text:'Our Love Story',level:'h2'}],['paragraph',{html:'<p>Ceritakan perjalanan kisah cinta kedua mempelai di sini.</p>'}]],
     event:[['heading',{text:'Save The Date',level:'h2'}],['countdown',{label:'Menuju hari bahagia',date:''}],['paragraph',{html:'<p>Tanggal, waktu, dan lokasi acara.</p>'}]],
     gallery:[['heading',{text:'Our Moments',level:'h2'}],['gallery',{items:[]}]],
     gift:[['heading',{text:'Wedding Gift',level:'h2'}],['modal',{trigger_text:'Kirim Hadiah',title:'Wedding Gift',description:'Doa restu Anda adalah hadiah terindah bagi kami.',allowed_methods:['qris','bank'],gift_person_1_name:'Mempelai Wanita',gift_person_2_name:'Mempelai Pria'}]],
     closing:[['heading',{text:'Terima Kasih',level:'h2'}],['paragraph',{html:'<p>Merupakan kebahagiaan bagi kami apabila Anda berkenan hadir dan memberikan doa restu.</p>'}]]
   };
   if(!presets[type])return;
   snapshot();const section=make('section');section.content.label=button.querySelector('b')?.textContent||'Section';
   section.children=presets[type].map(([blockType,content])=>{const child=make(blockType);child.content={...child.content,...content};return child;});
   schema.blocks.push(section);selected=section.id;draw();drawInspector();
 }));
 $('#block-search').addEventListener('input',e=>{
   const query=e.target.value.toLowerCase().trim();
   $$('.block-add').forEach(b=>b.hidden=!b.textContent.toLowerCase().includes(query));
   $$('.cms-preset-card').forEach(b=>b.hidden=!b.textContent.toLowerCase().includes(query));
   $$$('[data-library-category]').forEach(group=>group.hidden=!group.querySelector('.block-add:not([hidden])'));
 });
 $('#undo').onclick=()=>{if(!history.length)return;future.push(JSON.stringify(schema));schema=JSON.parse(history.pop());selected=null;draw();drawInspector();};
 $('#redo').onclick=()=>{if(!future.length)return;history.push(JSON.stringify(schema));schema=JSON.parse(future.pop());selected=null;draw();drawInspector();};
 $$('.device').forEach(btn=>btn.addEventListener('click',()=>{$$('.device').forEach(x=>x.classList.remove('active'));btn.classList.add('active');$('#canvas-wrap').style.maxWidth=btn.dataset.width;}));
 $('#preview').onclick=async()=>{
   const w=window.open('','_blank');
   if(!w){alert('Izinkan pop-up browser untuk membuka preview.');return;}
   w.document.write('<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Memuat Preview SATYAINVITE...</title></head><body style="font:16px system-ui;padding:40px;text-align:center;color:#183b32">Menyiapkan preview halaman undangan...</body></html>');
   const payload=new FormData();
   payload.append('_token',document.querySelector('meta[name="csrf-token"]')?.content||'');
   payload.append('name',$('input[name="name"]')?.value||'Preview Template');
   payload.append('category',$('select[name="category"]')?.value||'classic');
   payload.append('schema_json',JSON.stringify(schema));
   try{
     const response=await fetch(window.CMS_PREVIEW_URL,{method:'POST',body:payload,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}});
     if(!response.ok)throw new Error((await response.text()).slice(0,500)||'Preview gagal dibuat.');
     const html=await response.text();
     w.document.open();w.document.write(html);w.document.close();
   }catch(error){
     w.document.body.innerHTML='';
     const message=w.document.createElement('p');
     message.style.cssText='font:16px system-ui;padding:32px;color:#991b1b';
     message.textContent='Preview gagal dimuat: '+error.message;
     w.document.body.appendChild(message);
   }
 };


 const mediaUrls=window.CMS_MEDIA_URLS||{};
 const uploadModal=$('#upload-modal'), mediaFile=$('#media-file'), uploadButton=$('#upload-button'), uploadResult=$('#upload-result');
 let pendingMediaPurpose=null,pendingMasterTarget=null;
 function openMediaUpload(purpose,target=null){
   pendingMediaPurpose=purpose;pendingMasterTarget=target;mediaFile.value='';
   if(['image','gallery','cover_image','page_background_image','wedding_event_background'].includes(purpose))mediaFile.accept='image/jpeg,image/png,image/webp,image/gif';
   else if(['video','cover_video','page_background_video'].includes(purpose))mediaFile.accept='video/mp4,video/webm,video/quicktime';
   else if(['audio','cover_music'].includes(purpose))mediaFile.accept='audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac,audio/x-m4a,.mp3,.wav,.ogg,.m4a,.aac,.mp4';
   else mediaFile.accept='.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx';
   uploadResult.textContent='Pilih file yang sesuai. Maksimal ukuran mengikuti konfigurasi server.';
   uploadModal.classList.remove('hidden');
 }
 inspector.addEventListener('click',e=>{
   const clearBackground=e.target.closest('[data-wedding-event-background-clear]');if(clearBackground){const target=selected?find(selected):null;if(target){snapshot();target.block.content.background_image_media_id=null;draw();drawInspector();}return;}
    const button=e.target.closest('[data-media-upload]');if(!button)return;
   openMediaUpload(button.dataset.mediaUpload);
 });
 document.addEventListener('click',e=>{
   const button=e.target.closest('[data-master-upload]');if(!button)return;
   const target=button.dataset.masterUpload;
   const selectedType=target==='cover-background'?$('#cover-background-type').value:$('#page-background-type').value;
   const purpose=target==='cover-music'?'cover_music':target==='cover-background'?(selectedType==='video'?'cover_video':'cover_image'):(selectedType==='video'?'page_background_video':'page_background_image');
   openMediaUpload(purpose,target);
 });
 $('#close-upload').addEventListener('click',()=>uploadModal.classList.add('hidden'));
 uploadButton.addEventListener('click',async()=>{
   const file=mediaFile.files&&mediaFile.files[0];if(!file){uploadResult.textContent='Pilih file terlebih dahulu.';return;}
   const purposeMap={cover_image:'image',page_background_image:'image',cover_video:'video',page_background_video:'video',cover_music:'audio',wedding_event_background:'image'};
   const purpose=purposeMap[pendingMediaPurpose]||pendingMediaPurpose||'image';
   const data=new FormData();data.append('file',file);data.append('purpose',purpose);
   uploadButton.disabled=true;uploadResult.textContent='Mengunggah media...';
   try{
     const response=await fetch(window.CMS_UPLOAD_URL,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});
     const result=await response.json().catch(()=>({}));
     if(!response.ok){
       const validationMessages=result.errors?Object.values(result.errors).flat().filter(Boolean):[];
       const validationMessage=validationMessages.join(' ');
       throw new Error(validationMessage||result.message||'Upload gagal (HTTP '+response.status+').');
     }
     snapshot();
     if(pendingMasterTarget){
       schema.settings=schema.settings||{};
       if(pendingMasterTarget==='cover-music'){
         schema.settings.cover=schema.settings.cover||{};
         Object.assign(schema.settings.cover,{music_url:result.url,music_media_id:result.id,music_name:result.name});
         $('#cover-music-url').value=result.url;$('#cover-music-selected').textContent='Musik: '+result.name;
       }else{
         const key=pendingMasterTarget==='cover-background'?'cover':'page_background';
         schema.settings[key]=schema.settings[key]||{};
         const isVideo=result.type==='video';
         if(key==='cover'){
           Object.assign(schema.settings.cover,{background_image_url:result.url,background_media_id:result.id,background_image_name:result.name,background_type:isVideo?'video':'image'});
           $('#cover-background-image').value=result.url;$('#cover-background-type').value=isVideo?'video':'image';$('#cover-background-selected').textContent='Background: '+result.name;
         }else{
           Object.assign(schema.settings.page_background,{url:result.url,media_id:result.id,name:result.name,type:isVideo?'video':'image'});
           $('#page-background-url').value=result.url;$('#page-background-type').value=isVideo?'video':'image';$('#page-background-selected').textContent='Background: '+result.name;
         }
       }
     }else{
       const found=selected?find(selected):null;if(!found)throw new Error('Pilih blok terlebih dahulu.');
       found.block.content=found.block.content||{};
       if(pendingMediaPurpose==='gallery'){
         found.block.content.items=Array.isArray(found.block.content.items)?found.block.content.items:[];
         found.block.content.items.push({media_id:result.id,alt:file.name});
       }else if(pendingMediaPurpose==='wedding_event_background'){found.block.content.background_image_media_id=result.id;found.block.content.background_image_url='';}
       else found.block.content.media_id=result.id;
     }
     mediaUrls[result.id]=result.url;
     uploadResult.textContent='Upload berhasil: '+result.name;
     uploadModal.classList.add('hidden');draw();drawInspector();
   }catch(error){uploadResult.textContent=error.message||'Upload gagal.';}
   finally{uploadButton.disabled=false;}
 });
 form.addEventListener('submit',()=>{
   schema.version=3;
   schema.settings.user_permissions_version=1;
   schema.settings.cover={
     ...(schema.settings.cover||{}),
     background_color:$('#cover-background-color')?.value||'#183b32',
     text_color:$('#cover-text-color')?.value||'#f5f0e7',
     title:$('#cover-title')?.value||'The Wedding Of',
     subtitle:$('#cover-subtitle')?.value||'',
     button_text:$('#cover-button-text')?.value||'Buka Undangan',
     background_type:$('#cover-background-type')?.value||'color',
     background_image_url:$('#cover-background-image')?.value.trim()||'',
     custom_css:$('#cover-custom-css')?.value||'',
     music_url:$('#cover-music-url')?.value.trim()||''
   };
   schema.settings.page_background={
     ...(schema.settings.page_background||{}),
     type:$('#page-background-type')?.value||'color',
     color:$('#page-background-color')?.value||'#f5f0e7',
     url:$('#page-background-url')?.value.trim()||'',
     custom_css:$('#page-background-css')?.value||''
   };
   hidden.value=JSON.stringify(schema);
 });
 draw();drawInspector();
})();