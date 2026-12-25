/* Each Facebook URL must point to the same video, not a channel or guessed match. */
(function(root){
  'use strict';
  function esc(v){return String(v||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
  function allowed(value, platform){
    try { const u=new URL(value); if(u.protocol!=='https:')return '';
      const host=u.hostname.replace(/^www\./,'');
      if(platform==='facebook' && host==='facebook.com' && (/^\/reel\/\d+\/?$/.test(u.pathname)||/\/videos\/\d+/.test(u.pathname)||(u.pathname==='/watch/'&&/^\d+$/.test(u.searchParams.get('v')||''))))return u.href;
      if(platform==='youtube' && ((host==='youtube.com'&&u.pathname==='/watch'&&/^[\w-]{11}$/.test(u.searchParams.get('v')||''))||(host==='youtu.be'&&/^\/[\w-]{11}$/.test(u.pathname))))return u.href;
    }catch(_){}return '';
  }
  function render(v){
    const fb=allowed(v.facebook_url,'facebook');
    const yt=allowed(v.youtube_url||v.url||(/^[\w-]{11}$/.test(v.youtube_id||'')?'https://www.youtube.com/watch?v='+v.youtube_id:''),'youtube');
    return '<div class="video-platform-links">'+[[fb,'Facebook'],[yt,'YouTube']].filter(x=>x[0]).map((x,i)=>'<a class="btn '+(i===0?'btn-primary':'btn-secondary')+' btn-sm" href="'+esc(x[0])+'" target="_blank" rel="noopener noreferrer">Watch on '+x[1]+'<span class="sr-only"> (opens in a new tab)</span></a>').join('')+'</div>';
  }
  root.VideoLinks={render,allowed};
  if(typeof module!=='undefined')module.exports={render,allowed};
})(typeof window!=='undefined'?window:globalThis);
