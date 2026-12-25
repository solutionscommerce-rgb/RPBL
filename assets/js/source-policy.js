(function(root,factory){if(typeof module==='object'&&module.exports)module.exports=factory();else root.SourcePolicy=factory();})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 var shorteners=['bit.ly','t.co','tinyurl.com','goo.gl','amzn.to','amzn.eu','shorturl.at','ow.ly','buff.ly','rb.gy','lnkd.in'];
 function clean(value){
   try{
     var u=new URL(value);if(u.protocol!=='https:'||u.username||u.password)return '';
     if(shorteners.includes(u.hostname.toLowerCase().replace(/^www\./,'')))return '';
     Array.from(u.searchParams.keys()).forEach(function(k){if(/^(utm_.+|fbclid|gclid|dclid|msclkid|mc_cid|mc_eid|igshid|affiliate.*|aff.*|tag|ref|ref_|referrer|tracking.*|campaign.*|clickid|irclickid|irgwc|partner.*)$/i.test(k))u.searchParams.delete(k);});
     return u.href;
   }catch(_){return '';}
 }
 function label(value){
   try{var h=new URL(value).hostname.toLowerCase();if(h==='clinicaltrials.gov'||h.endsWith('.clinicaltrials.gov'))return 'Trial Registry';if(['fda.gov','ema.europa.eu','gov.uk','tga.gov.au','health-products.canada.ca'].some(function(d){return h===d||h.endsWith('.'+d);}))return 'Regulator';}catch(_){}
   return 'Official Source';
 }
 function enhance(scope){
   if(typeof document==='undefined')return;
   scope.querySelectorAll('a[href^="http:"] , a[href^="https:"] , a[href^="//"]').forEach(function(a){
     if(a.dataset.sourceChecked===a.getAttribute('href'))return;
     if(a.origin===location.origin)return;
     var cleaned=clean(a.href);
     if(!cleaned){a.removeAttribute('href');a.removeAttribute('target');a.setAttribute('aria-disabled','true');a.title='Only direct official HTTPS source links are published.';a.dataset.sourceChecked='';return;}
     a.href=cleaned;a.dataset.sourceChecked=a.getAttribute('href');a.rel='noopener noreferrer';a.removeAttribute('data-event');
     if(a.closest('.header-actions, .video-platform-links, .source-links'))return;
     var tag=label(cleaned),existing=a.querySelector('.source-label');
     if(existing){existing.textContent=' ['+tag+']';return;}
     if(!a.textContent.includes('['+tag+']')){var span=document.createElement('span');span.className='source-label';span.textContent=' ['+tag+']';a.appendChild(span);}
   });
 }
 function init(){enhance(document);new MutationObserver(function(records){records.forEach(function(m){if(m.type==='attributes')enhance(m.target.parentElement||document);else m.addedNodes.forEach(function(n){if(n.nodeType===1){if(n.matches('a'))enhance(n.parentElement||document);else enhance(n);}});});}).observe(document.body,{subtree:true,childList:true,attributes:true,attributeFilter:['href']});}
 if(typeof document!=='undefined'){if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();}
 return {clean:clean,label:label};
});
