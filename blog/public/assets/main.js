'use strict';
const data=document.body.dataset;
const send=(url,values)=>fetch(url,{method:'POST',body:new URLSearchParams({csrf:data.csrf,...values}),keepalive:true});
const counter=Number(data.counter);
if(counter && self===top){
 window.ym=function(){(window.ym.a=window.ym.a||[]).push(arguments)};
 window.ym.l=Date.now();
 const tag=document.createElement('script');
 tag.async=true;
 tag.src='https://mc.yandex.ru/metrika/tag.js?id='+counter;
 document.head.append(tag);
 ym(counter,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true});
 if(data.goal==='1')ym(counter,'reachGoal','comment_submit');
 document.addEventListener('click',e=>{
  if(e.target.closest('a'))ym(counter,'reachGoal','link_click');
 });
}
document.querySelector('.sort select')?.addEventListener('change',e=>e.target.form.submit());
document.querySelectorAll('form[data-confirm]').forEach(form=>form.onsubmit=()=>confirm('Подтвердить действие?'));
document.querySelectorAll('[data-save]').forEach(btn=>btn.onclick=async()=>{
 if(!Number(data.user)){location.href='/login?next='+encodeURIComponent(location.pathname);return}
 btn.disabled=true;
 try{
  const result=await (await send('/api/bookmark',{action:'bookmark',id:btn.dataset.save})).text();
  if(!['0','1'].includes(result)){location.reload();return}
  btn.setAttribute('aria-pressed',String(result==='1'));
  if(location.pathname==='/saved'&&result==='0')location.reload();
 }finally{btn.disabled=false}
});
if(self===top){
 const track=(el,click)=>send('/api/impression',{token:el.dataset.token,click});
 const observer=new IntersectionObserver(entries=>{
  for(const entry of entries)if(entry.isIntersecting&&entry.intersectionRatio>=0.25){
   track(entry.target,0);observer.unobserve(entry.target);
  }
 },{threshold:0.25});
 document.querySelectorAll('[data-token]').forEach(el=>{
  observer.observe(el);
  el.addEventListener('click',()=>track(el,1));
 });
}
const audit=document.querySelector('#audit');
if(audit)audit.onsubmit=async e=>{
 e.preventDefault();
 const result=document.querySelector('#result'),button=audit.querySelector('button');
 const id=audit.elements.namedItem('id').value;
 const path=id==='0'?'/':'/post/'+id;
 result.textContent='Идёт проверка…';button.disabled=true;
 const frame=document.createElement('iframe');
 frame.hidden=true;
 try{
  const loaded=new Promise((resolve,reject)=>{
   frame.onload=resolve;
   setTimeout(()=>reject(Error('timeout')),15000);
  });
  const start=performance.now();
  frame.src=path;document.body.append(frame);await loaded;
  const ms=Math.round(performance.now()-start);
  const doc=frame.contentDocument;
  const meta=name=>doc.querySelector('meta[name="'+name+'"]')?.content.trim()||'';
  const checks=[
   ['Наличие title',doc.title.trim(),'Добавьте заголовок вкладки'],
   ['Длина title',doc.title.length>=25&&doc.title.length<=70,'Выберите заголовок длиной 25–70 символов'],
   ['Описание',meta('description').length>=80&&meta('description').length<=160,'Заполните описание на 80–160 символов'],
   ['Ключевые слова',meta('keywords'),'Укажите тему в keywords'],
   ['Заголовок H1',doc.querySelectorAll('h1').length===1,'Оставьте один H1'],
   ['Описания изображений',[...doc.images].every(img=>img.alt.trim()),'Добавьте alt к иллюстрациям'],
   ['Канонический адрес',doc.querySelector('link[rel=canonical]')?.href===location.origin+path,'Сверьте APP_URL с адресом сайта'],
   ['Микроразметка',doc.querySelector('script[type="application/ld+json"]'),'Добавьте JSON-LD'],
   ['Мобильная вёрстка',meta('viewport').includes('device-width'),'Укажите ширину устройства в viewport'],
   ['Язык страницы',doc.documentElement.lang==='ru','Задайте lang="ru"'],
   ['Значок сайта',doc.querySelector('link[rel=icon]'),'Подключите favicon'],
   ['robots.txt',(await fetch('/robots.txt')).ok,'Проверьте доступность robots.txt']
  ];
  const score=Math.round(100*checks.filter(c=>c[1]).length/checks.length);
  result.innerHTML='<h2>'+score+'/100 · '+ms+' мс</h2><p>Загрузка в этом браузере с текущим кешем. '+(ms>2500?'Проверьте вес изображений и время ответа сервера.':'')+'</p>'+
    checks.map(([label,ok,hint])=>'<p class="'+(ok?'good':'bad')+'">'+label+' · '+(ok?'Пройдено':hint)+'</p>').join('');
  const response=await send('/api/audit',{action:'audit',id,score,ms});
  if(!response.ok||await response.text()!=='ok')throw Error('save');
  const item=document.createElement('div');item.className='item';
  item.textContent='Сейчас · '+path+' · '+score+'/100 · '+ms+' мс';
  document.querySelector('#history').prepend(item);
 }catch{result.textContent='Не удалось завершить проверку. Обновите страницу и повторите попытку.'}
 finally{frame.remove();button.disabled=false}
};
