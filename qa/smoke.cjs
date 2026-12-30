const { chromium }=require('playwright');
(async()=>{
const browser=await chromium.launch({headless:true});
try{
 for(const [w,h] of [[1440,900],[768,1024],[390,844]]){
  const p=await browser.newPage({viewport:{width:w,height:h},reducedMotion:'reduce',deviceScaleFactor:1});
  const errors=[];p.on('pageerror',e=>errors.push(e.message));
  await p.goto('http://127.0.0.1:8766/',{waitUntil:'domcontentloaded'});
  if(!await p.locator('#hero-title').isVisible())throw Error('Hero not visible');
  if(await p.locator('.service').count()!==6)throw Error('Service tile count');
  if(await p.locator('.workflow-steps li').count()!==4)throw Error('Workflow step count');
  if((await p.locator('.stats b').allTextContents()).join(',')!=='+15,+30,+15')throw Error('Trajectory metrics missing');
  if(await p.locator('.portfolio-list-heading').textContent()!=='Proyectos destacados')throw Error('Portfolio heading missing');
  if(await p.locator('.project').count()!==19)throw Error('19 portfolio fallback projects missing');
  for(const anchor of ['#software','#inteligencia','#erp','#aplicaciones','#experiencia','#proceso','#contacto']){
    if(await p.locator(anchor).count()!==1)throw Error('Missing commercial section '+anchor);
  }
  await p.locator('[data-demo-example]').nth(2).click();if(!(await p.locator('#demo-request').inputValue()).includes('automatizar'))throw Error('Example selection');
  await p.route('**/demo/procesar.php',route=>route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,ticket:'EJEMPLO-INC-1234',category:'Soporte técnico',priority:'Alta',team:'Soporte y desarrollo',steps:[{title:'Recepción',detail:'Validado'},{title:'Clasificación',detail:'Incidente'},{title:'Registro virtual',detail:'Ticket de ejemplo'},{title:'Aviso preparado',detail:'Sin enviar'}],stored:false,sent:false})}));await p.locator('#run-demo').click();
  await p.waitForFunction(()=>!document.querySelector('#run-demo').disabled,{timeout:8000});
  if(await p.locator('.workflow-steps li.complete').count()!==4)throw Error('Completed steps missing');if(!await p.locator('#demo-result').textContent().then(t=>t.includes('EJEMPLO-INC-1234')))throw Error('Demo result missing');
  const wa=p.locator('.visiotec-whatsapp-float');
  if(await wa.count()!==1||!await wa.isVisible()||!(await wa.getAttribute('href')).startsWith('https://wa.me/56977725352?'))throw Error('WhatsApp action');
  if(await wa.evaluate(el=>getComputedStyle(el).position)!=='fixed')throw Error('WhatsApp not floating');
  for(const [category,count] of [['own',9],['client',4],['system',4],['lab',2],['all',19]]){
    await p.locator('[data-filter="'+category+'"]').click();
    if(await p.locator('.project:visible').count()!==count)throw Error('Portfolio filter '+category);
  }
  if(w<701){await p.locator('.menu').click();if(!await p.locator('.nav-links').isVisible())throw Error('Mobile menu');await p.locator('.nav-links a').first().click();if(await p.locator('.nav-links').isVisible())throw Error('Mobile menu close');}
  await p.locator('#open-contact').click();await p.locator('#contact-dialog').waitFor();
  if(!await p.locator('#contact-dialog').isVisible())throw Error('Contact dialog');
  await p.locator('#cNombre').fill('QA');
  await p.locator('#cEmail').fill('qa@example.com');
  await p.locator('#cArea').selectOption({label:'ERP / sistema de gestión'});
  await p.locator('#cEtapa').selectOption({label:'Sistema existente'});
  await p.locator('#cMensaje').fill('Necesitamos integrar inventario y reportes.');
  let payload='';
  await p.route('**/enviar.php',route=>{payload=route.request().postData()||'';return route.fulfill({status:200,contentType:'application/json',body:'{"ok":true}'});});
  await p.locator('#submit-contact').click();
  await p.waitForFunction(()=>document.querySelector('#form-message').textContent.includes('Solicitud enviada'));
  if(!payload.includes('ERP')||!payload.includes('Sistema existente'))throw Error('Diagnostic metadata not delivered');
  await p.locator('#close-contact').click();
  if(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2))throw Error('Horizontal overflow at '+w);
  if(errors.length)throw Error('Page JS errors at '+w+': '+errors.join('; '));
  console.log(w+'x'+h+': all 10 sections, map, simulation, portfolio, WhatsApp, contact, navigation and overflow OK');
  await p.close();
 }
 const p=await browser.newPage({viewport:{width:1366,height:768},reducedMotion:'no-preference'});
 const errors=[];p.on('pageerror',e=>errors.push(e.message));
 await p.goto('http://127.0.0.1:8766/',{waitUntil:'domcontentloaded'});
 await p.locator('[data-tilt]').first().hover();await p.mouse.move(200,200);
 await p.locator('[data-demo-example]').nth(1).click();
 if(!(await p.locator('#demo-request').inputValue()).includes('CRM'))throw Error('Motion-enabled interaction');
 if(errors.length)throw Error('Animation enabled JS errors: '+errors.join('; '));
 console.log('Motion-enabled desktop controls: OK');await p.close();
}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
