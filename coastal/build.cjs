// Run from coastal/ using Node.js 22 or newer.
const fs = require('node:fs')
const {createHash} = require('node:crypto')
const read = file => fs.readFileSync(file, 'utf8')
const gallery = read('src/gallery.html').replace('<!--LOGO-->', () => read('logo.svg').trim())
const script = read('src/app.js')
const seed = JSON.parse(read('src/catalog.js').slice('const works='.length)).map((w,i) => {
  if (!fs.existsSync(w.img)) throw new Error('Missing ' + w.img)
  return {...w, id:'original-'+i, framed:true, removed:false, img:'/'+w.img}
})
const page = js => gallery + read('src/studio.html') + '<script>' + js + '</script></body></html>'
const preview = seed.map(w => ({...w, img:w.img.slice(1)}))
const offline = script.split('async function start(){')[0] +
  '\nstate={admin:false,items:'+ JSON.stringify(preview).replaceAll('<','\\u003c') +'};\n' +
  "document.body.classList.remove('studio');$('#loading').hidden=true;render()"
new Function(offline)
fs.writeFileSync('index.html', page(offline))

if (process.argv.includes('--sites')) {
  const email = process.env.GALLERY_OWNER_EMAIL?.trim().toLowerCase()
  const project_id = process.env.SITES_PROJECT_ID
  if (!email || !project_id) throw new Error('Set GALLERY_OWNER_EMAIL and SITES_PROJECT_ID before building for Sites.')
  const ownerHash = createHash('sha256').update(email).digest('hex')
  const manifest = JSON.stringify({project_id, r2:'BUCKET'}, null, 2)
  for (const dir of ['.openai','dist/.openai','dist/server','dist/client']) fs.mkdirSync(dir,{recursive:true})
  for (const dir of ['.openai','dist/.openai']) fs.writeFileSync(dir+'/hosting.json',manifest)
  fs.cpSync('assets','dist/client/assets',{recursive:true})
  fs.writeFileSync('dist/server/index.js','const seed='+JSON.stringify(seed)+',page='+JSON.stringify(page(script))+
    ',ownerHash='+JSON.stringify(ownerHash)+';\n'+read('src/worker.js'))
}
