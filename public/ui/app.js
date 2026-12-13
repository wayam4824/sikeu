(() => {
 const $=s=>document.querySelector(s), menu=matchMedia('(max-width:1000px)');
 const sidebar=$('aside'),main=$('main');
 function toggle(){
  if(!menu.matches){
   document.body.classList.toggle('collapsed');return;
  }
  const visible=document.body.classList.toggle('show');
  main.inert=visible;
  (visible?sidebar:main).querySelector('[data-menu]').focus();
 }
 function closeMenu(){
  if(document.body.classList.contains('show')){
   document.body.classList.remove('show');
   main.inert=false;
  }
 }
 menu.addEventListener('change',closeMenu);
 document.querySelectorAll('[data-menu]').forEach(b=>b.onclick=toggle);
 function show(id){
  const modal=document.getElementById(id);
  if(!modal||modal.open)return;
  modal.showModal();
  modal.scrollTop=0;
  if(id==='editor')modal.querySelector('input:not([type=hidden]),select')?.focus({preventScroll:true});
 }
 document.addEventListener('click',e=>{
  const opener=e.target.closest('[data-open]');
  if(opener)show(opener.dataset.open);
  if(e.target.closest('[data-close]'))e.target.closest('dialog').close();
 });
 const links=[...document.querySelectorAll('aside nav a')];
 function search(){
  const results=$('#results'),query=$('#query').value.trim().toLowerCase();
  results.replaceChildren();
  for(const link of links){
   const name=link.textContent.trim();
   if(name.toLowerCase().includes(query)){
    const item=document.createElement('a');item.href=link.href;item.textContent=name;
    results.append(item);
   }
  }
  if(!results.children.length)results.textContent='Menu tidak ditemukan.';
 }
 search();
 $('#query').oninput=search;
 $('#query').onkeydown=e=>{if(e.key==='Enter')$('#results a')?.click()};
 document.addEventListener('keydown',e=>{
  if(e.key==='Escape'&&document.body.classList.contains('show'))toggle();
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'&&!$('dialog[open]')){
   e.preventDefault();closeMenu();show('finder');
  }
 });
 const cleanUrl=new URL(location.href);cleanUrl.searchParams.delete('edit');
 const editor=$('#editor');
 const replaceOnClose=editor?.querySelector('[name=id]')?.value;
 if(replaceOnClose)editor.addEventListener('close',()=>location.replace(cleanUrl));
 let loading=false;
 document.querySelectorAll('a.edit').forEach(link=>link.onclick=async event=>{
  if(event.metaKey||event.ctrlKey||event.shiftKey)return;
  event.preventDefault();if(loading)return;
  loading=true;link.setAttribute('aria-busy','true');
  try{
   const res=await fetch(link.href,{cache:'no-store'});
   const html=new DOMParser().parseFromString(await res.text(),'text/html');
   const modal=html.getElementById('editor');
   if(!res.ok||!modal)throw Error();
   editor?.remove();
   document.body.append(modal);
   history.replaceState({},'',link.href);
   modal.addEventListener('close',()=>{
    modal.remove();if(editor)document.body.append(editor);
    history.replaceState({},'',cleanUrl);link.focus({preventScroll:true});
   },{once:true});
   show('editor');
  }catch{location.assign(link.href)}
  finally{loading=false;link.removeAttribute('aria-busy')}
 });
 const auto=$('dialog[data-show]');if(auto)show(auto.id);
})();
document.querySelectorAll('.metric strong').forEach(el=>{
 if(el.textContent.length>14)el.classList.add('long');
});
