document.querySelectorAll('input[type=password]').forEach((input,i)=>{
 const wrap=document.createElement('span'), btn=document.createElement('button');
 wrap.className='password-box';input.before(wrap);wrap.append(input,btn);
 btn.type='button';btn.className='reveal';input.id ||= 'secret-'+i;
 btn.setAttribute('aria-controls',input.id);
 const set=show=>{
 input.type=show?'text':'password';
 btn.title=(show?'Sembunyikan':'Tampilkan')+' kata sandi';
 btn.setAttribute('aria-label',btn.title);
 btn.innerHTML='<svg class="ico" aria-hidden="true"><use href="/ui/icons.svg#'+(show?'eye-off':'eye')+'"/></svg>';
 };
 set(false);btn.onclick=()=>set(input.type==='password');
 input.closest('dialog')?.addEventListener('close',()=>set(false));
 input.form?.addEventListener('submit',()=>set(false));
 document.addEventListener('visibilitychange',()=>{if(document.hidden)set(false)});
});
