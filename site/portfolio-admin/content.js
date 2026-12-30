'use strict';
(()=>{
 const scope=document.querySelector('#scope-select'),target=document.querySelector('#target-select'),role=document.querySelector('#role-select'),slot=document.querySelector('#slot-select');
 if(!scope||!target||!role||!slot)return;
 function update(){
   const kind=scope.value;
   const options=[...target.querySelectorAll('option')];
   for(const opt of options)opt.disabled=opt.dataset.scope!==kind;
   if(!options.some(opt=>!opt.disabled&&opt.value===target.value))target.value=options.find(opt=>!opt.disabled)?.value||'0';
   const allowed=kind==='site'?['banner']:kind==='service'?['cover','gallery']:['cover','gallery','logo'];
   for(const opt of role.options)opt.disabled=!allowed.includes(opt.value);
   if(!allowed.includes(role.value))role.value=allowed[0];
   slot.disabled=kind!=='site';
   if(kind==='site'&&!slot.value)slot.value='hero';
   if(kind!=='site')slot.value='';
 }
 scope.addEventListener('change',update);update();
})();
