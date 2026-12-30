/* VisioTec Interactive Experience v3 — vanilla JS core, GSAP progressive enhancement */
(()=>{'use strict';
const $=(s,scope=document)=>scope.querySelector(s),$$=(s,scope=document)=>Array.from(scope.querySelectorAll(s));
const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const fine=window.matchMedia('(hover: hover) and (pointer: fine)').matches;
let animationsPaused=false;
const motionToggle=document.getElementById('motion-toggle');
motionToggle?.addEventListener('click',()=>{animationsPaused=!animationsPaused;document.documentElement.classList.toggle('motion-paused',animationsPaused);motionToggle.setAttribute('aria-pressed',String(animationsPaused));motionToggle.setAttribute('aria-label',animationsPaused?'Reanudar animaciones decorativas':'Pausar animaciones decorativas');motionToggle.textContent=animationsPaused?'REANUDAR MOVIMIENTO ▶':'PAUSAR MOVIMIENTO Ⅱ';if(window.gsap)window.gsap.globalTimeline.paused(animationsPaused);if(!animationsPaused)document.dispatchEvent(new Event('vt-motion-resumed'));});
const clamp=(n,min,max)=>Math.max(min,Math.min(max,n));
const nav=$('.nav-links'),menu=$('.menu');
function closeMenu(){nav?.classList.remove('open');menu?.setAttribute('aria-expanded','false');menu?.setAttribute('aria-label','Abrir menú');}
menu?.addEventListener('click',()=>{const open=!nav?.classList.contains('open');nav?.classList.toggle('open',open);menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Cerrar menú':'Abrir menú');});
$$('.nav-links a').forEach(link=>link.addEventListener('click',closeMenu));
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeMenu();});
document.addEventListener('click',e=>{if(nav?.classList.contains('open')&&!e.target.closest('.nav'))closeMenu();});
let frame=0;
const progress=$('#scroll-progress'),header=$('#site-header');
function updateScroll(){frame=0;const denominator=document.documentElement.scrollHeight-innerHeight;const amount=denominator>0?scrollY/denominator:0;if(progress)progress.style.transform='scaleX('+clamp(amount,0,1)+')';header?.classList.toggle('scrolled',scrollY>20);}
addEventListener('scroll',()=>{if(!frame)frame=requestAnimationFrame(updateScroll);},{passive:true});updateScroll();
if('IntersectionObserver'in window){
  if(!reduced)document.documentElement.classList.add('v3-motion');
  const observer=new IntersectionObserver(entries=>{entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('visible');observer.unobserve(entry.target);}});},{threshold:.06,rootMargin:'0px 0px -20px 0px'});
  $$('.reveal').forEach(el=>observer.observe(el));
  const current=new IntersectionObserver(entries=>{entries.forEach(entry=>{if(entry.isIntersecting){$$('.nav-links a[href^="#"]').forEach(a=>a.classList.toggle('current',a.getAttribute('href')==='#'+entry.target.id));}});},{rootMargin:'-35% 0px -55% 0px'});
  $$('main section[id]').forEach(el=>current.observe(el));
}else{$$('.reveal').forEach(el=>el.classList.add('visible'));}
/* Live SQL-backed cards are rendered by PHP before script evaluation. */
$$('.filters button').forEach(button=>button.addEventListener('click',()=>{
  const selected=button.dataset.filter;
  $$('.filters button').forEach(b=>{const active=b===button;b.classList.toggle('active',active);b.setAttribute('aria-pressed',String(active));});
  $$('.project').forEach(card=>{card.hidden=selected!=='all'&&card.dataset.category!==selected;if(!card.hidden)card.classList.add('visible');});
}));
/* Accessible tech layers */
const layers={
  software:{num:'01 / 04',title:'Recepción de solicitudes',description:'El sistema recibe el mensaje y verifica que tenga el contenido necesario para procesarlo.',tags:['ENTRADA','VALIDACIÓN'],log:'Solicitud recibida',out:'LISTO PARA PROBAR'},
  ai:{num:'02 / 04',title:'Clasificación automática',description:'Un conjunto de reglas determina si se trata de soporte, integración, ERP, IA o automatización, y asigna una prioridad.',tags:['REGLAS EN PHP','PRIORIDAD'],log:'Clasificación por reglas de negocio',out:'ÁREA IDENTIFICADA'},
  data:{num:'03 / 04',title:'Registro virtual del caso',description:'Se prepara un código de referencia y una ficha de atención como vista previa. No se guarda en la base de datos.',tags:['TICKET DE EJEMPLO','SIN GUARDAR'],log:'Crear referencia temporal',out:'VISTA PREVIA'},
  automation:{num:'04 / 04',title:'Notificación preparada',description:'Se muestra a qué equipo se derivaría el caso y el texto del aviso. No se envía ningún mensaje.',tags:['ENRUTAMIENTO','SIN ENVIAR'],log:'Preparar aviso virtual',out:'AVISO GENERADO'}
};
const systemTitle=$('#system-title'),systemDesc=$('#system-description'),systemNum=$('#system-number'),systemTags=$('#system-tags'),systemLog=$('#system-log'),systemOut=$('#system-out');
let selectedSystem='software',demoBusy=false;
function renderLayer(id){
 const item=layers[id];if(!item||!systemTitle)return;
 selectedSystem=id;systemNum.textContent=item.num;systemTitle.textContent=item.title;systemDesc.textContent=item.description;systemLog.textContent=item.log;systemOut.textContent=item.out;
 systemTags.replaceChildren(...item.tags.map(t=>{const span=document.createElement('span');span.textContent=t;return span;}));
 $$('.cap-node').forEach(node=>{const active=node.dataset.system===id;node.classList.toggle('active',active);node.setAttribute('aria-pressed',String(active));});
}
$$('.cap-node').forEach(node=>node.addEventListener('click',()=>{if(!demoBusy)renderLayer(node.dataset.system);}));
const demoField=$('#demo-request'),demoResult=$('#demo-result'),demoButton=$('#run-demo');
$$('[data-demo-example]').forEach(button=>button.addEventListener('click',()=>{
 if(demoBusy||!demoField)return;
 demoField.value=button.dataset.demoExample;
 demoResult.hidden=true;demoResult.replaceChildren();
 demoField.focus();
}));
function demoText(tag,cls,value){const node=document.createElement(tag);if(cls)node.className=cls;node.textContent=value;return node;}
function showDemoResult(data){
 demoResult.hidden=false;demoResult.replaceChildren();
 const title=demoText('h4','demo-result-title','Solicitud procesada: '+data.ticket);
 const detail=demoText('p','demo-result-summary',data.category+' · Prioridad '+data.priority+' · Equipo: '+data.team);
 const list=document.createElement('ol');list.className='demo-steps';
 for(const step of data.steps){const li=document.createElement('li');li.append(demoText('b','',step.title),demoText('span','',step.detail));list.append(li);}
 const footer=demoText('p','demo-result-disclaimer','✓ Validación y clasificación ejecutadas en PHP. ✕ Nada fue guardado o enviado.');
 demoResult.append(title,detail,list,footer);
}
demoButton?.addEventListener('click',async()=>{
 if(demoBusy||!demoField)return;
 const text=demoField.value.trim();
 if(text.length<12||text.length>500){
   demoResult.hidden=false;demoResult.replaceChildren(demoText('p','demo-result-error','Escribe entre 12 y 500 caracteres para probar.'));
   demoField.focus();return;
 }
 demoBusy=true;demoButton.disabled=true;demoButton.textContent='Procesando solicitud…';
 demoResult.hidden=false;demoResult.replaceChildren(demoText('p','demo-result-progress','Validando solicitud y aplicando reglas en el servidor…'));
 const previous=selectedSystem;
 const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),12000);
 try{
   const response=await fetch('/demo/procesar.php',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({solicitud:text}),signal:controller.signal});
   const data=await response.json();
   if(!response.ok||!data.ok||!Array.isArray(data.steps)||data.steps.length!==4||data.stored!==false||data.sent!==false)throw new Error(data.error||'Respuesta de la demostración inválida');
   const keys=['software','ai','data','automation'];
   for(let i=0;i<keys.length;i++){
     renderLayer(keys[i]);
     systemLog.textContent=data.steps[i].title;
     systemOut.textContent=data.steps[i].detail;
     if(!reduced)await new Promise(resolve=>setTimeout(resolve,380));
   }
   showDemoResult(data);
 }catch(error){
   demoResult.hidden=false;demoResult.replaceChildren(demoText('p','demo-result-error','No se pudo ejecutar el ejemplo. Intenta nuevamente. No se guardaron datos.'));
 }finally{
   clearTimeout(timeout);renderLayer(previous);
   demoBusy=false;demoButton.disabled=false;demoButton.textContent='Procesar solicitud de ejemplo ↗';
 }
});
/* Magnetic controls, 3D spotlight cards, mouse-reactive topology. All effects are optional. */
if(fine&&!reduced){
  $$('[data-tilt]').forEach(card=>{
    let raf=0;
    card.addEventListener('pointermove',e=>{
      if(raf)return;
      const rect=card.getBoundingClientRect(),x=clamp((e.clientX-rect.left)/rect.width,0,1),y=clamp((e.clientY-rect.top)/rect.height,0,1);
      raf=requestAnimationFrame(()=>{raf=0;card.style.transform='perspective(900px) rotateX('+((.5-y)*7)+'deg) rotateY('+((x-.5)*7)+'deg) translateY(-4px)';card.style.setProperty('--glare-x',x*100+'%');card.style.setProperty('--glare-y',y*100+'%');});
    });
    card.addEventListener('pointerleave',()=>{cancelAnimationFrame(raf);raf=0;card.style.transform='';});
  });
  $$('[data-magnetic]').forEach(el=>{
    let raf=0;
    el.addEventListener('pointermove',e=>{
      if(raf)return;const r=el.getBoundingClientRect(),x=(e.clientX-r.left-r.width/2)*.13,y=(e.clientY-r.top-r.height/2)*.13;
      raf=requestAnimationFrame(()=>{raf=0;el.style.transform='translate3d('+x+'px,'+y+'px,0)';});
    });
    el.addEventListener('pointerleave',()=>{cancelAnimationFrame(raf);el.style.transform='';});
    el.addEventListener('blur',()=>{el.style.transform='';});
  });
  const stage=$('#hero-stage');
  stage?.addEventListener('pointermove',e=>{
    const r=stage.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
    $$('[data-parallax]',stage).forEach(el=>{
      const factor=Number(el.dataset.parallax)||0;
      el.style.translate=(x*factor)+'px '+(y*factor)+'px';
    });
  },{passive:true});
  stage?.addEventListener('pointerleave',()=>{$$('[data-parallax]',stage).forEach(el=>el.style.translate='0 0');});
}
/* Small low-cost particle background, pauses when out of view, on reduced motion and in hidden tabs. */
const canvas=$('#network');
if(canvas&&!reduced){
  const ctx=canvas.getContext('2d',{alpha:true});
  if(ctx){
    let width=0,height=0,nodes=[],running=false,visible=true,last=0;
    const pointer={x:-1000,y:-1000};
    function resize(){
      const rect=canvas.getBoundingClientRect();width=rect.width;height=rect.height;
      const dpr=Math.min(devicePixelRatio||1,1.7);canvas.width=Math.max(1,Math.round(width*dpr));canvas.height=Math.max(1,Math.round(height*dpr));ctx.setTransform(dpr,0,0,dpr,0,0);
      const count=Math.min(48,Math.max(18,Math.floor(width/29)));
      nodes=Array.from({length:count},()=>({x:Math.random()*width,y:Math.random()*height,vx:(Math.random()-.5)*.24,vy:(Math.random()-.5)*.24}));
    }
    function draw(time){
      if(!running)return;
      if(!visible||document.hidden||animationsPaused){running=false;return;}
      requestAnimationFrame(draw);
      if(time-last<33)return;last=time;ctx.clearRect(0,0,width,height);
      nodes.forEach(n=>{
        n.x=(n.x+n.vx+width)%width;n.y=(n.y+n.vy+height)%height;
        const distance=Math.hypot(n.x-pointer.x,n.y-pointer.y);
        if(distance<130){const dx=n.x-pointer.x,dy=n.y-pointer.y,scale=(130-distance)/130*.55;n.x+=dx/Math.max(distance,1)*scale;n.y+=dy/Math.max(distance,1)*scale;}
        ctx.fillStyle='rgba(61,231,175,.48)';ctx.beginPath();ctx.arc(n.x,n.y,1.35,0,Math.PI*2);ctx.fill();
      });
      for(let i=0;i<nodes.length;i++)for(let j=i+1;j<nodes.length;j++){
        const a=nodes[i],b=nodes[j],distance=Math.hypot(a.x-b.x,a.y-b.y);
        if(distance<125){ctx.strokeStyle='rgba(71,178,186,'+(.16*(1-distance/125))+')';ctx.beginPath();ctx.moveTo(a.x,a.y);ctx.lineTo(b.x,b.y);ctx.stroke();}
      }
    }
    function start(){if(!running&&visible&&!document.hidden&&!animationsPaused){running=true;requestAnimationFrame(draw);}}
    resize();addEventListener('resize',()=>{resize();start();},{passive:true});
    const hero=$('.hero');hero?.addEventListener('pointermove',e=>{const rect=hero.getBoundingClientRect();pointer.x=e.clientX-rect.left;pointer.y=e.clientY-rect.top;},{passive:true});
    hero?.addEventListener('pointerleave',()=>{pointer.x=-1000;pointer.y=-1000;});
    if('IntersectionObserver'in window){new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;if(visible)start();},{threshold:0}).observe(canvas);}
    document.addEventListener('visibilitychange',start);document.addEventListener('vt-motion-resumed',start);start();
  }
}
/* GSAP / ScrollTrigger are optional to preserve the page if the CDN is unavailable */
if(!reduced&&typeof window.gsap!=='undefined'){
  const gsap=window.gsap;
  gsap.from('.hero-copy > *',{opacity:0,y:22,stagger:.11,duration:.7,ease:'power2.out',clearProps:'opacity,transform'});
  gsap.from('.stage-node',{opacity:0,scale:.9,stagger:.13,duration:.65,delay:.3,ease:'power2.out',clearProps:'opacity,transform'});
  if(window.ScrollTrigger){
    gsap.registerPlugin(window.ScrollTrigger);
    gsap.utils.toArray('.focus-art,.ai-art,.erp-art').forEach(el=>{
      gsap.fromTo(el,{y:18},{y:-18,ease:'none',scrollTrigger:{trigger:el,start:'top bottom',end:'bottom top',scrub:true}});
    });
  }
}
/* Existing contact endpoint /enviar.php is preserved, including its original field names. */
const dialog=$('#contact-dialog'),form=$('#contact-form'),submit=$('#submit-contact'),message=$('#form-message');
function openContact(){if(!dialog)return;message.textContent='';if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','');$('#cNombre')?.focus();}
$('#open-contact')?.addEventListener('click',openContact);
$('#close-contact')?.addEventListener('click',()=>dialog?.close());
dialog?.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
form?.addEventListener('submit',async e=>{
  e.preventDefault();if(!form.reportValidity()||submit.disabled)return;
  submit.disabled=true;submit.textContent='Enviando…';message.textContent='';message.style.color='';
  const payload=new FormData(form);
  const original=String(payload.get('mensaje')||'').trim();
  const area=String(payload.get('area')||'No especificada'),etapa=String(payload.get('etapa')||'No especificada');
  payload.set('mensaje','Tipo de solución: '+area+'\nEtapa: '+etapa+'\n\n'+original);
  const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
  try{
    const resp=await fetch('/enviar.php',{method:'POST',body:payload,headers:{Accept:'application/json'},signal:controller.signal});
    const data=await resp.json();if(!resp.ok||!data.ok)throw Error('server rejected');
    message.textContent='¡Solicitud enviada! Te contactaremos pronto.';message.style.color='#90ffc3';form.reset();
  }catch(error){
    message.textContent='No fue posible enviar la solicitud. Escríbenos a contacto@visiotec.cl o por WhatsApp.';message.style.color='#ffb9b9';
  }finally{clearTimeout(timeout);submit.disabled=false;submit.textContent='Enviar diagnóstico ↗';}
});
})();