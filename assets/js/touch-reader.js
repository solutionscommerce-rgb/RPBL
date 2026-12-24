(function () {
  'use strict';
  var synth = window.speechSynthesis, enabled = false, playing = false, paused = false;
  var target = null, sentences = [], sentenceIndex = 0, rate = 1, run = 0, ui = {}, initialized = false;
  var press = null, longTimer = null, suppressClickUntil = 0;
  var RATE_KEY = 'rpbl.tts.rate', VOICE_KEY = 'rpbl.tts.voice', selectedVoiceURI = '';
  try {
    var savedRate = Number(localStorage.getItem(RATE_KEY));
    if ([0.75, 1, 1.25, 1.5].indexOf(savedRate) >= 0) rate = savedRate;
    selectedVoiceURI = localStorage.getItem(VOICE_KEY) || '';
  } catch (_) {}

  function segments(text, language) {
    if (window.Intl && Intl.Segmenter) {
      try { return Array.from(new Intl.Segmenter(language, {granularity:'sentence'}).segment(text)).map(function(s){return {text:s.segment,start:s.index,end:s.index+s.segment.length};}).filter(function(s){return s.text.trim();}); } catch (_) {}
    }
    var found=[], regex=/[^.!?]+[.!?]+(?:\s|$)|[^.!?]+$/g, m;
    while((m=regex.exec(text))) if(m[0].trim())found.push({text:m[0],start:m.index,end:m.index+m[0].length});
    return found;
  }
  function language() { return 'en'; }
  function isEnglishVoice(v) { return v && /^en\b/i.test(v.lang || ''); }
  function naturalVoiceScore(v) {
    var name = (v.name || '').toLowerCase(), score = 0;
    if (/natural|neural|online \(natural\)/.test(name)) score += 60;
    if (/enhanced|premium|siri/.test(name)) score += 45;
    if (/aria|jenny|guy|libby|ryan|sonia|samantha|daniel|karen|moira|ava|allison|alex|google us english|google uk english/.test(name)) score += 35;
    if (v.localService !== false) score += (navigator.onLine === false ? 80 : 12);
    var sys = (navigator.language || 'en-US').toLowerCase();
    if ((v.lang || '').toLowerCase() === sys) score += 10;
    if (v.default) score += 5;
    return score;
  }
  function englishVoices() {
    var voices = synth && synth.getVoices ? synth.getVoices() : [];
    return voices.filter(isEnglishVoice).sort(function(a, b) {
      return naturalVoiceScore(b) - naturalVoiceScore(a);
    });
  }
  function voice() {
    var candidates = englishVoices();
    if (!candidates.length) {
      var all = synth && synth.getVoices ? synth.getVoices() : [];
      var local = all.filter(function(v){ return v.localService !== false; });
      return local.find(function(v){ return v.default; }) || local[0] || null;
    }
    if (selectedVoiceURI) {
      var picked = candidates.find(function(v){ return v.voiceURI === selectedVoiceURI; });
      if (picked) return picked;
    }
    return candidates[0];
  }
  function populateVoices() {
    if (!ui.voice) return;
    var candidates = englishVoices();
    var prev = selectedVoiceURI || ui.voice.value || '';
    ui.voice.innerHTML = '<option value="">Auto (Natural English)</option>';
    candidates.forEach(function(v) {
      var opt = document.createElement('option');
      opt.value = v.voiceURI;
      opt.textContent = v.name + ' (' + v.lang + ')';
      if (prev && v.voiceURI === prev) opt.selected = true;
      ui.voice.appendChild(opt);
    });
  }
  function status(text) { if(ui.status)ui.status.textContent=text; }
  function refresh() {
    if(!ui.toggle)return;
    ui.toggle.setAttribute('aria-pressed',String(enabled));
    ui.toggle.setAttribute('aria-expanded',String(enabled));
    ui.toggle.setAttribute('aria-label','Read Aloud '+(enabled?'On':'Off'));
    var full = ui.toggle.querySelector('.a11y-label-full');
    var shortEl = ui.toggle.querySelector('.a11y-label-short');
    if (full) full.textContent = 'Read Aloud ' + (enabled ? 'On' : 'Off');
    if (shortEl) shortEl.textContent = 'Read ' + (enabled ? 'On' : 'Off');
    if (!full && !shortEl) ui.toggle.querySelectorAll('span').forEach(function(s){s.textContent='Read Aloud '+(enabled?'On':'Off');});
    ui.panel.hidden=!enabled;
    if(enabled)markReadables();else document.querySelectorAll('[data-tts-readable]').forEach(function(el){el.removeAttribute('tabindex');el.removeAttribute('data-tts-readable');el.removeAttribute('aria-keyshortcuts');});
    document.body.classList.toggle('read-aloud-enabled',enabled);
    ui.play.textContent=playing&&!paused?'Pause':'Play';
    ui.play.setAttribute('aria-label',playing&&!paused?'Pause reading':'Play reading');
  }
  function clearHighlight() { document.querySelectorAll('.tts-sentence-active').forEach(function(e){e.classList.remove('tts-sentence-active');}); }
  function unwrap() {
    document.querySelectorAll('[data-tts-fragment]').forEach(function(s){var p=s.parentNode;s.replaceWith(document.createTextNode(s.textContent));if(p)p.normalize();});
  }
  function stop(keepTarget) {
    run++;playing=false;paused=false;if(synth)synth.cancel();clearHighlight();
    if(!keepTarget){unwrap();target=null;sentences=[];sentenceIndex=0;}
    status('Stopped. Tap a paragraph or card to read.');refresh();
  }
  function prepare(el) {
    unwrap();target=el;sentenceIndex=0;
    var previousBlock=null;
    var walker=document.createTreeWalker(el,NodeFilter.SHOW_TEXT,{acceptNode:function(n){
      return n.parentElement.closest('script,style,button,input,select,textarea,[aria-hidden="true"],[hidden]')?NodeFilter.FILTER_REJECT:NodeFilter.FILTER_ACCEPT;
    }}), nodes=[], text='', n;
    while((n=walker.nextNode())){var block=n.parentElement.closest('h1,h2,h3,p,dd,dt,li');if(previousBlock&&block!==previousBlock)text+='\n';previousBlock=block;nodes.push({node:n,start:text.length,end:text.length+n.textContent.length});text+=n.textContent;}
    sentences=segments(text,language());
    nodes.forEach(function(item){
      var frag=document.createDocumentFragment();
      var boundaries=[item.start,item.end];
      sentences.forEach(function(s){if(s.start>item.start&&s.start<item.end)boundaries.push(s.start);if(s.end>item.start&&s.end<item.end)boundaries.push(s.end);});
      boundaries=Array.from(new Set(boundaries)).sort(function(a,b){return a-b;});
      for(var i=0;i<boundaries.length-1;i++){
        var start=boundaries[i],end=boundaries[i+1],index=sentences.findIndex(function(s){return start>=s.start&&start<s.end;});
        var span=document.createElement('span');span.dataset.ttsFragment=String(index);span.textContent=item.node.textContent.slice(start-item.start,end-item.start);frag.appendChild(span);
      }
      item.node.replaceWith(frag);
    });
  }
  function speak(token) {
    if(token!==run||!target||!target.isConnected)return;
    if(sentenceIndex>=sentences.length){playing=false;paused=false;clearHighlight();status('Finished. Tap another paragraph or card.');refresh();return;}
    var utterance=new SpeechSynthesisUtterance(sentences[sentenceIndex].text.trim());
    var chosen=voice();utterance.lang=chosen?chosen.lang:(document.documentElement.lang||language());if(chosen)utterance.voice=chosen;utterance.rate=rate;
    clearHighlight();target.querySelectorAll('[data-tts-fragment="'+sentenceIndex+'"]').forEach(function(s){s.classList.add('tts-sentence-active');});
    status('Sentence '+(sentenceIndex+1)+' of '+sentences.length+'.');
    utterance.onend=function(){if(token!==run)return;sentenceIndex++;speak(token);};
    utterance.onerror=function(e){if(token!==run)return;playing=false;paused=false;clearHighlight();status(e.error==='not-allowed'?'Tap Play to allow speech on this device.':'Speech is unavailable. Use your device screen reader to read this page.');refresh();};
    synth.speak(utterance);
  }
  function start(el) {
    if(!synth||!window.SpeechSynthesisUtterance){status('Speech is unavailable in this browser. Use your device screen reader.');return;}
    stop(false);prepare(el);if(!sentences.length){status('No readable text here.');return;}
    playing=true;paused=false;run++;speak(run);refresh();
  }
  function togglePlay() {
    if(playing){
      if(paused){synth.resume();paused=false;status('Reading.');}
      else{synth.pause();paused=true;status('Paused. Tap again or press Play to resume.');}
      refresh();return;
    }
    var el=target&&target.isConnected?target:document.querySelector('main h1, main p');
    if(el)start(el);
  }
  function readable(e) {
    if(!enabled||!(e.target instanceof Element)||e.target.closest('a,button,input,select,textarea,label,[contenteditable="true"],nav,[data-no-read],#rpbl-tts-panel'))return null;
    var el=e.target.closest('p,article,.card,.pick-card,h1,h2,h3,li,dd,dt');
    return el&&el.closest('main')&&!el.closest('[hidden]')?el:null;
  }
  function activate(el){if(target===el&&playing)togglePlay();else start(el);}
  function markReadables(){if(!enabled)return;document.querySelectorAll('main p, main article, main .card, main .pick-card').forEach(function(el){if(el.closest('a,button,[hidden]'))return;if(!el.hasAttribute('tabindex')){el.tabIndex=0;el.dataset.ttsReadable='';el.setAttribute('aria-keyshortcuts','Enter Space');}});}
  function init() {
    if(initialized)return;initialized=true;
    ui.toggle=document.querySelector('[data-tts-trigger]');if(!ui.toggle)return;
    ui.toggle.removeAttribute('title');ui.toggle.setAttribute('aria-controls','rpbl-tts-panel');
    ui.panel=document.createElement('section');ui.panel.id='rpbl-tts-panel';ui.panel.className='touch-tts-player';ui.panel.setAttribute('role','region');ui.panel.setAttribute('aria-label','Read Aloud player');ui.panel.hidden=true;
    ui.panel.innerHTML='<p id="tts-help">Tap a paragraph or card to read; tap again to pause. Long-press to stop.</p><div class="touch-tts-controls"><button type="button" class="btn btn-primary" id="tts-play">Play</button><label>English voice <select id="tts-voice" aria-label="English voice"><option value="">Auto (Natural English)</option></select></label><label>Speed <select id="tts-speed" aria-label="Reading speed"><option value="0.75">0.75x</option><option value="1">1x</option><option value="1.25">1.25x</option><option value="1.5">1.5x</option></select></label><button type="button" class="btn btn-secondary" id="tts-stop">Stop</button><button type="button" class="btn btn-secondary" id="tts-close">Close</button></div><p id="tts-status" role="status">Ready. No speech starts until you tap text or Play.</p>';
    document.body.appendChild(ui.panel);ui.play=ui.panel.querySelector('#tts-play');ui.status=ui.panel.querySelector('#tts-status');ui.voice=ui.panel.querySelector('#tts-voice');ui.speed=ui.panel.querySelector('#tts-speed');
    if(ui.speed)ui.speed.value=String(rate);
    populateVoices();
    if(synth&&typeof synth.addEventListener==='function')synth.addEventListener('voiceschanged',populateVoices);
    else if(synth&&'onvoiceschanged'in synth)synth.onvoiceschanged=populateVoices;
    ui.toggle.addEventListener('click',function(){enabled=!enabled;if(!enabled)stop(false);refresh();});
    ui.play.addEventListener('click',togglePlay);ui.panel.querySelector('#tts-stop').addEventListener('click',function(){stop(false);});
    ui.panel.querySelector('#tts-close').addEventListener('click',function(){stop(false);enabled=false;refresh();ui.toggle.focus();});
    if(ui.voice)ui.voice.addEventListener('change',function(e){selectedVoiceURI=e.target.value;try{localStorage.setItem(VOICE_KEY,selectedVoiceURI);}catch(_){}if(playing){run++;synth.cancel();paused=false;speak(run);refresh();}});
    ui.speed.addEventListener('change',function(e){rate=Number(e.target.value);try{localStorage.setItem(RATE_KEY,String(rate));}catch(_){}if(playing){run++;synth.cancel();paused=false;speak(run);refresh();}});
    document.addEventListener('click',function(e){var el=readable(e);if(!el)return;if(Date.now()<suppressClickUntil){e.preventDefault();return;}if(window.getSelection&&!window.getSelection().isCollapsed)return;activate(el);});
    document.addEventListener('pointerdown',function(e){var el=readable(e);if(!el||e.button!==0)return;press={x:e.clientX,y:e.clientY};clearTimeout(longTimer);longTimer=setTimeout(function(){stop(false);suppressClickUntil=Date.now()+1000;press=null;},650);});
    document.addEventListener('pointermove',function(e){if(press&&(Math.abs(e.clientX-press.x)>10||Math.abs(e.clientY-press.y)>10)){clearTimeout(longTimer);press=null;}});
    ['pointerup','pointercancel'].forEach(function(type){document.addEventListener(type,function(){clearTimeout(longTimer);press=null;});});
    document.addEventListener('contextmenu',function(e){if(readable(e)&&Date.now()<suppressClickUntil)e.preventDefault();});
    document.addEventListener('keydown',function(e){
      if(e.key==='Escape'&&enabled){stop(false);return;}
      if((e.key==='Enter'||e.key===' ')&&e.target.matches('[data-tts-readable]')&&enabled){e.preventDefault();activate(e.target);}
    });
    new MutationObserver(function(records){if(records.some(function(m){return Array.from(m.addedNodes).some(function(n){return n.nodeType===1&&!n.hasAttribute('data-tts-fragment');});}))markReadables();if(target&&!target.isConnected)stop(false);}).observe(document.querySelector('main')||document.body,{childList:true,subtree:true});
    window.addEventListener('pagehide',function(){stop(false);});refresh();
    if(!synth||!window.SpeechSynthesisUtterance){ui.play.disabled=true;status('Speech is unavailable in this browser. Use your device screen reader.');}
  }
  window.RPReadAloud={init:init,startReading:function(){enabled=true;refresh();togglePlay();},togglePlayPause:togglePlay,stopSpeech:function(){stop(false);}};
})();
