const active=document.querySelector('aside .on');
if(active)active.scrollIntoView({block:'nearest'});
function initPayment(){
const pay=document.querySelector('#pay');
if(pay){
 const format=n=>'Rp '+n.toLocaleString('id-ID');
 function calculate(){
  let total=0;
  pay.querySelectorAll('.bill input').forEach(i=>total+=Number(i.value));
  document.querySelector('#sum').textContent='Total '+format(total)+(pay.diterima&&!pay.diterima.disabled?' · Kembalian '+format(Math.max(0,pay.diterima.value-total)):'');
 }
 pay.addEventListener('input',calculate);
 calculate();
 pay.querySelectorAll('.all').forEach(b=>b.onclick=()=>{let i=b.previousElementSibling;i.value=i.max;calculate()});
 pay.addEventListener('submit',event=>{if(!confirm('Periksa kembali pembayaran. Lanjutkan?'))event.preventDefault()});
}

}
initPayment();
const addDay = document.getElementById('addDay');
if(addDay) addDay.onclick=()=>{
 const count=document.getElementById('distance');
 if(!count.value||!count.reportValidity()){count.focus();return}
 const day=Number(count.value)*Number(document.getElementById('direction').value);
 const days=document.getElementById('offsets');
 let input=days.querySelector('input[value="'+day+'"]');
 if(!input){
  const label=document.createElement('label'),span=document.createElement('span');
  input=document.createElement('input');
  input.type='checkbox';input.name='hari[]';input.value=day;
  span.textContent='H'+(day>0?'+':'')+day;
  label.append(input,span);
  const next=[...days.querySelectorAll('input')].find(i=>Number(i.value)>day);
  days.insertBefore(label,next?.parentElement||null);
 }
 input.checked=true;count.value='';
};
