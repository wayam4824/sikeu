if(document.querySelector("#tren")){
const series = JSON.parse(document.getElementById('data').textContent);
new Chart(document.querySelector('#tren'), {
 type:'bar',
 data:{labels:series.axis,datasets:[
 {label:'Penerimaan',data:series.in,backgroundColor:'#008d83',maxBarThickness:32,borderRadius:5},
 {label:'Gaji bersih',data:series.out,backgroundColor:'#8297ea',maxBarThickness:32,borderRadius:5}]},
 options:{responsive:true,maintainAspectRatio:false,animation:matchMedia('(prefers-reduced-motion: reduce)').matches?false:{duration:720},plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxHeight:8}},tooltip:{callbacks:{label:c=>c.dataset.label+' Rp '+c.raw.toLocaleString('id-ID')}}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{callback:v=>Intl.NumberFormat('id-ID',{notation:'compact'}).format(v)}}}}
});
}
const current=document.querySelector('[aria-current=page]');
if(current)current.parentElement.scrollLeft=current.offsetLeft-22;
