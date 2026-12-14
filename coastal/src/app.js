const $=s=>document.querySelector(s),modal=$('dialog'),editor=$('#editor'),studio=/^\/studio\/?$/.test(location.pathname)
let state,works=[],current=0,editing='',photo=null,removed=false,processing=false,sequence=0
const money=w=>w.price.toLocaleString('en-US',{style:'currency',currency:'USD',minimumFractionDigits:Number.isInteger(w.price)?0:2})
const frame=w=>w.framed?'Framed original':'Unframed original'
const esc=s=>s.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;')
function slide(n){
 if(!works.length)return
 current=(current+n+works.length)%works.length
 const w=works[current]
 $('#feature').innerHTML='<img src="'+w.img+'" alt="'+esc(w.title)+'">'
 $('#caption').textContent=w.title
 $('#caption').onclick=$('#feature').onclick=()=>show(w)
}
function filter(category){
 document.querySelectorAll('.filters button').forEach(b=>b.setAttribute('aria-pressed',b.textContent===category))
 $('.grid').innerHTML=''
 for(const w of works){
 if(category!=='All'&&w.category!==category.toLowerCase())continue
 const b=document.createElement('button');b.className='card'
 b.innerHTML='<span class="mat"><img loading="lazy" alt="" src="'+w.img+'"></span><span class="info">'+esc(w.title)+'</span><small>'+frame(w)+'</small>'
 b.onclick=()=>show(w);$('.grid').append(b)
 }
 if(!works.length)$('.grid').textContent='New paintings will appear here.'
}
function show(w){
 const msg=encodeURIComponent('Hello, I’m interested in '+w.title+' ('+money(w)+'). Is it still available?')
 $('.detail').innerHTML='<button aria-label="Toggle larger image" onclick="this.classList.toggle(\'zoom\')"><img src="'+w.img+'" alt="'+esc(w.title)+'"></button><div><div class="label">'+frame(w)+'</div><h2 id="title">'+esc(w.title)+'</h2><h3>'+money(w)+'</h3><p>Original painting by Linda DeMerchant</p><p>Free Meriden pickup or insured U.S. shipping by quote.</p><a class="cta" href="sms:+12035142013'+(/iPhone|iPad|iPod/.test(navigator.userAgent)?'&':'?')+'body='+msg+'">Text about this painting</a><small>Or call <a class="under" href="tel:+12035142013">(203) 514-2013</a></small></div>'
 modal.showModal();modal.scrollTop=0
}
modal.onclick=e=>{if(e.target===modal)modal.close()}
function render(){
 works=state.items.filter(w=>!w.removed)
 $('#manage').hidden=!state.admin
 $('#manage').onclick=()=>location.assign('/studio')
 $('figure').hidden=!works.length
 $('.tools').hidden=works.length<2
 current=0;slide(0)
 $('.filters').replaceChildren()
 for(const c of ['All','Seascapes','Wildlife','Landscapes','Florals','Other']){
 if(c!=='All'&&!works.some(w=>w.category===c.toLowerCase()))continue
 const b=document.createElement('button');b.textContent=c;b.onclick=()=>filter(c);$('.filters').append(b)
 }
 filter('All')
}
function notice(msg,error=false){$('#notice').textContent=msg;$('#notice').className=error?'error':''}
function list(archive=false){
 removed=archive;editor.hidden=true;$('#listing').hidden=false;sequence++;processing=false
 $('#activeTab').setAttribute('aria-pressed',!archive);$('#removedTab').setAttribute('aria-pressed',archive)
 const dest=$('#entries');dest.replaceChildren()
 for(const w of state.items.filter(w=>w.removed===archive)){
 const b=document.createElement('button');b.className='entry'
 b.innerHTML='<img alt="" loading="lazy" src="'+w.img+'"><span><strong>'+esc(w.title)+'</strong><small>'+money(w)+' · '+frame(w)+'</small></span>'+(archive?'Restore':'Edit')
 b.onclick=()=>{if(archive){if(confirm('Restore “'+w.title+'” to the gallery?'))save('restore',w.id)}else edit(w)}
 dest.append(b)
 }
 if(!dest.children.length)dest.innerHTML='<p>'+(archive?'No removed paintings.':'Add your first painting above.')+'</p>'
}
function edit(w){
 notice('');editor.reset();photo=null;editing=w?.id||''
 $('#listing').hidden=true;editor.hidden=false
 $('#editTitle').textContent=w?'Edit painting':'Add a painting'
 $('#remove').hidden=!w;$('#save').textContent=w?'Save changes':'Publish painting'
 $('#preview').hidden=!w;$('#preview').removeAttribute('src')
 $('#photoState').textContent=w?'Choose a new photo only if you want to replace this one.':'Include the entire painting and its frame, if any.'
 if(w){
 $('#preview').src=w.img;$('#paintingTitle').value=w.title;$('#price').value=w.price
 $('#category').value=w.category;editor.elements.frame.value=w.framed?'yes':'no'
 }
 window.scrollTo(0,0)
}
async function prepare(input){
 const file=input.files[0];if(!file)return
 const token=++sequence,url=URL.createObjectURL(file)
 processing=true;$('#save').disabled=true;$('#photoState').textContent='Preparing photo…'
 try{
 const img=new Image();img.src=url;await img.decode()
 const scale=Math.min(1,2000/Math.max(img.naturalWidth,img.naturalHeight))
 const canvas=document.createElement('canvas')
 canvas.width=Math.max(1,Math.round(img.naturalWidth*scale));canvas.height=Math.max(1,Math.round(img.naturalHeight*scale))
 const ctx=canvas.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(img,0,0,canvas.width,canvas.height)
 const blob=await new Promise(r=>canvas.toBlob(r,'image/jpeg',.91))
 if(!blob||blob.size>6000000)throw Error()
 if(sequence!==token)return
 photo=blob;$('#preview').src=URL.createObjectURL(blob);$('#preview').hidden=false;$('#photoState').textContent='Photo ready to save.';notice('')
 }catch{if(sequence===token)$('#photoState').textContent='Photo could not be read. Try a JPEG or take a new photo.'}
 finally{URL.revokeObjectURL(url);input.value='';if(sequence===token){processing=false;$('#save').disabled=false}}
}
let saving=false
async function save(action,id){
 if(saving||processing)return
 const form=new FormData()
 form.set('action',action);form.set('id',id);form.set('version',state.version)
 if(action==='save'){
 if(!photo&&!id){notice('Choose or take a photo first.',true);window.scrollTo(0,0);return}
 form.set('title',$('#paintingTitle').value.trim());form.set('price',$('#price').value)
 form.set('category',$('#category').value);form.set('framed',editor.elements.frame.value)
 if(photo)form.set('photo',photo,'painting.jpg')
 }
 saving=true;editor.classList.add('busy');$('#studio').querySelectorAll('button').forEach(b=>b.disabled=true);notice('Saving…')
 try{
 const r=await fetch('/api/gallery',{method:'POST',headers:{'X-Studio':'1'},body:form})
 const data=await r.json()
 if(!r.ok)throw Error(data.error)
 state=data;list(false);notice(action==='remove'?'Painting removed. Find it under Removed to restore it.':action==='restore'?'Painting restored.':'Painting saved to the gallery.')
 }catch(e){notice(e.message||'Unable to save. Please retry.',true)}
 finally{saving=false;editor.classList.remove('busy');$('#studio').querySelectorAll('button').forEach(b=>b.disabled=false);window.scrollTo(0,0)}
}
$('#activeTab').onclick=()=>{notice('');list(false)}
$('#removedTab').onclick=()=>{notice('');list(true)}
$('#add').onclick=()=>edit()
$('#cancel').onclick=()=>{notice('');list();$('#save').disabled=false}
$('#remove').onclick=()=>{if(confirm('Remove this painting from the gallery? You can restore it later.'))save('remove',editing)}
editor.onsubmit=e=>{e.preventDefault();save('save',editing)}
for(const input of document.querySelectorAll('input[type=file]'))input.onchange=()=>prepare(input)
if(studio){document.body.classList.add('studio');document.title='Manage paintings · Linda Paints'}
async function start(){
 try{
 const res=await fetch('/api/gallery',{cache:'no-store'})
 if(!res.ok)throw Error()
 state=await res.json()
 if(studio&&!state.admin){$('#loading').innerHTML='Sign in as the gallery owner to manage paintings. <a class="under" target="_top" href="/signin-with-chatgpt?return_to=/studio">Sign in</a>';return}
 $('#loading').hidden=true
 if(studio){$('#studio').hidden=false;list()}else render()
 }catch{$('#loading').hidden=false;$('#loading').innerHTML='Could not load paintings. <button class="under" onclick="location.reload()">Retry</button>'}
}
window.addEventListener('pageshow',e=>{if(e.persisted&&!studio)start()})
start()
