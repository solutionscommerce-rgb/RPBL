(function(){
 'use strict';
 async function request(type,payload){
   if(!('serviceWorker' in navigator))throw new Error('Offline saving needs a supported browser and HTTPS.');
   var registration=await Promise.race([navigator.serviceWorker.ready,new Promise(function(_,reject){setTimeout(function(){reject(new Error('Offline saving is not ready. Reconnect and reload this page.'));},10000);})]);
   var worker=navigator.serviceWorker.controller||registration.active;if(!worker)throw new Error('Reload once before saving offline.');
   return new Promise(function(resolve,reject){var channel=new MessageChannel(),timer=setTimeout(function(){reject(new Error('Saving took too long. Please try again.'));},30000);channel.port1.onmessage=function(e){clearTimeout(timer);channel.port1.close();if(e.data.error)reject(new Error(e.data.error));else resolve(e.data);};worker.postMessage(Object.assign({type:type},payload),[channel.port2]);});
 }
 function init(){
   var main=document.querySelector('main');if(!main)return;
   var bar=document.createElement('div');bar.className='offline-toolbar container';bar.dataset.noRead='';bar.innerHTML='<button type="button" class="btn btn-secondary" id="save-page-offline">Save page offline</button> <a href="/saved/">Saved pages</a><span id="offline-save-status" role="status"></span>';main.prepend(bar);
   bar.querySelector('button').addEventListener('click',async function(e){
     var status=bar.querySelector('[role="status"]');e.target.disabled=true;status.textContent='Saving page and reading assets…';
     try{await request('SAVE_PAGE',{url:location.href,title:document.title});status.textContent=location.pathname.startsWith('/eligibility')?'Questionnaire saved. Your answers and result were not saved.':'Page saved for offline reading. Videos and external sources need a connection.';}
     catch(error){status.textContent=error.message;}finally{e.target.disabled=false;}
   });
   var container=document.querySelector('[data-saved-pages]');
   if(container)renderSaved(container);
   var banner=document.createElement('p');banner.className='offline-banner';banner.setAttribute('role','status');banner.hidden=navigator.onLine;banner.textContent='You are offline. Saved treatment and trial information is a dated snapshot. Reconnect to verify current status.';document.body.prepend(banner);
   window.addEventListener('online',function(){banner.hidden=true;});window.addEventListener('offline',function(){banner.hidden=false;});
   navigator.serviceWorker&&navigator.serviceWorker.addEventListener('message',function(e){if(e.data&&e.data.type==='OFFLINE_PAGE'){banner.hidden=false;}});
 }
 async function renderSaved(container){
   try{
     var records=(await request('LIST_PAGES')).pages||[];container.replaceChildren();
     if(!records.length){container.textContent='No pages saved yet. Open a page and choose Save page offline.';return;}
     var list=document.createElement('ul');list.className='saved-pages-list';
     records.forEach(function(p){var li=document.createElement('li'),a=document.createElement('a'),date=document.createElement('p'),remove=document.createElement('button');a.href=p.url;a.textContent=p.title;date.textContent='Saved '+new Date(p.savedAt).toLocaleString();remove.type='button';remove.className='btn btn-secondary';remove.textContent='Remove saved page';remove.addEventListener('click',async function(){try{await request('REMOVE_PAGE',{url:p.url});renderSaved(container);}catch(e){container.textContent=e.message;}});li.append(a,date,remove);list.appendChild(li);});container.appendChild(list);
   }catch(error){container.textContent=error.message;}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
