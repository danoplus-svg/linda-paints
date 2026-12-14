const json=(obj,status=200)=>Response.json(obj,{status,headers:{'Cache-Control':'private, no-store'}})
const fail=(error,status=400)=>json({error},status)
async function authorized(req){
 const mail=req.headers.get('oai-authenticated-user-email')?.trim().toLowerCase()
 if(!mail||!req.headers.get('oai-authenticated-user-id'))return false
 const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(mail))
 return Array.from(new Uint8Array(digest),v=>v.toString(16).padStart(2,'0')).join('')===ownerHash
}
async function readStore(bucket){
 const item=await bucket.get('gallery-v1.json')
 return item?{items:await item.json(),version:item.etag}:{items:structuredClone(seed),version:'initial'}
}
export default {async fetch(req,env){
 try{
 const {pathname:path,origin}=new URL(req.url),bucket=env.BUCKET
 if(req.method==='GET'&&['/','/studio','/studio/','/index.html'].includes(path))return new Response(page,{headers:{'Content-Type':'text/html;charset=UTF-8','Cache-Control':'no-store','X-Content-Type-Options':'nosniff'}})
 if(path.startsWith('/assets/')&&env.ASSETS)return env.ASSETS.fetch(req)
 if(req.method==='GET'&&/^\/photos\/[a-f0-9-]+\.jpg$/.test(path)){
 const file=await bucket.get(path.slice(1))
 return file?new Response(file.body,{headers:{'Content-Type':'image/jpeg','X-Content-Type-Options':'nosniff','Cache-Control':'private,max-age=86400'}}):fail('No photo',404)
 }
 if(path!=='/api/gallery')return fail('Not found',404)
 const admin=await authorized(req)
 if(req.method==='GET'){
 const {items,version}=await readStore(bucket)
 return json({admin,version,items:admin?items:items.filter(w=>!w.removed)})
 }
 if(!admin||req.method!=='POST'||req.headers.get('origin')!==origin||req.headers.get('X-Studio')!=='1')return fail('Sign in as the gallery owner to edit.',403)
 if(+req.headers.get('Content-Length')>6500000)return fail('Choose a smaller photo.',413)
 const form=await req.formData(),get=k=>form.get(k),id=get('id'),action=get('action')
 const {items,version}=await readStore(bucket)
 if(get('version')!==version)return fail('Another edit was saved. Reload the gallery and try again.',409)
 let w=items.find(item=>item.id===id)
 if(!w&&id)return fail('Painting not found.',404)
 let upload
 if(action==='save'){
 const title=String(get('title')||'').trim(),price=Number(get('price')),category=get('category')
 if(!title||title.length>100||!get('price')||!Number.isFinite(price)||price<0||price>9999999||Math.abs(price*100-Math.round(price*100))>0.00001||!['seascapes','wildlife','landscapes','florals','other'].includes(category))return fail('Check the title, price and category.')
 const photo=get('photo')
 if(!w&&!photo)return fail('Add a photo first.')
 if(!w){w={id:crypto.randomUUID(),removed:false};items.unshift(w)}
 if(photo){
 if(!photo.size||photo.size>6000000||photo.type!=='image/jpeg')return fail('Choose a JPEG photo under 6 MB.')
 const bytes=new Uint8Array(await photo.arrayBuffer())
 if(bytes[0]!==255||bytes[1]!==216||bytes[2]!==255)return fail('Invalid photo.')
 upload='photos/'+crypto.randomUUID()+'.jpg'
 await bucket.put(upload,bytes,{httpMetadata:{contentType:'image/jpeg'}})
 w.img='/'+upload
 }
 Object.assign(w,{title,price,category,framed:get('framed')==='yes'})
 }else if(w&&['remove','restore'].includes(action)){w.removed=action==='remove'}
 else return fail('Unknown action.')
 const saved=await bucket.put('gallery-v1.json',JSON.stringify(items),{onlyIf:version==='initial'?{etagDoesNotMatch:'*'}:{etagMatches:version}})
 if(!saved){if(upload)await bucket.delete(upload);return fail('Another edit was saved. Reload before trying again.',409)}
 return json({admin:true,items,version:saved.etag})
 }catch(e){console.error(e.message);return fail('The gallery could not be updated. Check your connection and retry.',503)}
}}
