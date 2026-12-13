(() => {
const {axis,trend,breakdown,money}=JSON.parse(document.getElementById('series').textContent);
const teal='#00897b', palette=[teal,'#699cf4','#ffb45b','#ae94ef'];
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
const currency=n=>(money?'Rp ':'')+Number(n).toLocaleString('id-ID');
const short=n=>n>=1e9?n/1e9+' M':n>=1e6?n/1e6+' jt':n>=1e3?n/1e3+' rb':n;
const period=document.querySelector('#period'), flow=document.querySelector('#flow');
const anim=reduced?false:{duration:880,easing:'easeOutQuart'};
const tooltip={backgroundColor:'#122e35',padding:12,cornerRadius:9,displayColors:false,callbacks:{label:ctx=>currency(ctx.raw)}};
Chart.defaults.font.family='Jakarta, sans-serif';
Chart.defaults.color='#63758b';
let chart,type=money?'line':'bar';
function render(){
 const count=period?+period.value:axis.length;
 const data=trend.slice(-count),labels=axis.slice(-count);
 document.querySelector('#periodTotal').textContent='Total '+currency(data.reduce((a,b)=>a+b,0));
 const opts={responsive:true,maintainAspectRatio:false,animation:anim,interaction:{mode:'index',intersect:false},plugins:{legend:{display:false},tooltip},layout:{padding:{top:10,right:9}},
 scales:{x:{border:{display:false},grid:{display:false},ticks:{font:{size:11},maxRotation:0,autoSkip:true,callback(_,i){return money?labels[i].split(' ')[0]:labels[i]}}},
 y:{beginAtZero:true,border:{display:false,dash:[4,5]},grid:{color:'#e8eef1',drawTicks:false},ticks:{padding:10,maxTicksLimit:6,callback:short,precision:0,font:{size:11}}}}};
 if(chart)chart.destroy();
 chart=new Chart(flow,{type,data:{labels,datasets:[{data,borderColor:teal,borderWidth:type==='line'?3:0,borderRadius:7,backgroundColor(ctx){
 if(type==='bar')return teal;
 const g=ctx.chart.ctx.createLinearGradient(0,0,0,ctx.chart.height);g.addColorStop(0,'#1ab49a50');g.addColorStop(1,'#1ab49a01');return g},
 maxBarThickness:40,pointBackgroundColor:'#fff',pointBorderWidth:2.5,pointRadius:4,pointHoverRadius:6,fill:true,cubicInterpolationMode:'monotone'}]},options:opts});
 flow.setAttribute('aria-label',labels.map((l,i)=>l+' '+currency(data[i])).join(', '));
}
document.querySelectorAll('[data-chart]').forEach(btn=>btn.onclick=()=>{
 type=btn.dataset.chart;document.querySelectorAll('[data-chart]').forEach(b=>b.setAttribute('aria-pressed',b===btn));render();
});
period?.addEventListener('change',render);
render();
const values=Object.values(breakdown),empty=!values.some(Boolean);
new Chart(document.querySelector('#share'),{type:'doughnut',data:{labels:Object.keys(breakdown),datasets:[{data:empty?[1]:values,backgroundColor:empty?['#e8edf3']:palette,borderWidth:0,spacing:empty?0:3,borderRadius:5,hoverOffset:3}]},options:{cutout:'78%',layout:{padding:4},animation:anim,plugins:{legend:{display:false},tooltip:{...tooltip,enabled:!empty,callbacks:{label:ctx=>ctx.label+' · '+currency(ctx.raw)}}}}});
})();
