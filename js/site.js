/* MEN'S CODE: shared script for all pages (home, services, approach, privacy) */
{
  /* Service details: folded behind "Τι περιλαμβάνει" on phones, always open on wider screens */
  const wide=matchMedia('(min-width:640px)');
  const setMore=()=>document.querySelectorAll('details.more').forEach(d=>d.open=wide.matches);
  setMore();wide.addEventListener('change',setMore);


  const bar=document.getElementById('bar'),seen=new Set();
  if('IntersectionObserver' in window){
    const io=new IntersectionObserver(es=>{es.forEach(e=>e.isIntersecting?seen.add(e.target):seen.delete(e.target));bar.classList.toggle('off',seen.size>0);},{rootMargin:'0px'});
    [document.querySelector('.hero .cta'),document.getElementById('contact'),document.querySelector('footer')].forEach(el=>el&&io.observe(el));
  }

  /* Scroll reveal on touch devices (desktop keeps the hover effects) */
  const touch=matchMedia('(hover:none),(pointer:coarse)').matches,still=matchMedia('(prefers-reduced-motion:reduce)').matches;
  if(touch&&!still&&'IntersectionObserver' in window){
    document.documentElement.classList.add('rv');
    const rio=new IntersectionObserver(es=>{let i=0;es.forEach(e=>{if(!e.isIntersecting)return;const t=e.target;t.style.transitionDelay=Math.min(i++,4)*70+'ms';t.classList.remove('rvi');rio.unobserve(t);setTimeout(()=>{t.style.transitionDelay='';},900);});},{rootMargin:'0px 0px -8% 0px'});
    document.querySelectorAll('main .card,main details:not(.more)').forEach(el=>{el.classList.add('rvi');rio.observe(el);});
  }

  const f=document.getElementById('f');
  if(f){
  /* ---------- Contact form: sends to DataMaster's platform (booking.datamaster.gr, Contact forms) ----------
     Setup (see README, "Contact form"): on the platform create the client, switch on Contact forms,
     add this site's domain to the allowed origins and create a form with the default fields
     (name, email, phone, message, consent). Paste the site key and the form code below. */
  const DM_API='https://booking.datamaster.gr/api/v1';
  const DM_SITE_KEY='pk_live_XXXX';   // the site's public key (Websites & keys)
  const DM_FORM='contact';            // the form code (Messages → Contact forms)

  const ok=document.getElementById('ok'),send=document.getElementById('send');
  const sendLabel=send.innerHTML;
  const show=(msg,isErr)=>{ok.hidden=false;ok.classList.toggle('err',!!isErr);ok.textContent=msg;};
  const dm=(path,opt={})=>fetch(DM_API+path,{...opt,credentials:'omit',mode:'cors',
    headers:{Accept:'application/json','X-DM-Site-Key':DM_SITE_KEY,...(opt.body?{'Content-Type':'application/json'}:{})}});
  const hex=b=>Array.from(new Uint8Array(b),x=>x.toString(16).padStart(2,'0')).join('');
  /* ALTCHA proof of work: find n with sha256(salt+n) == challenge (runs in the browser, under a second). */
  let altchaJob=null;
  const solveAltcha=()=>altchaJob||(altchaJob=(async()=>{
    const r=await dm('/altcha?locale=el');if(!r.ok)throw new Error('altcha '+r.status);
    const c=await r.json(),enc=new TextEncoder(),max=c.maxnumber||1e6,want=String(c.challenge).toLowerCase();
    for(let i=0;i<=max;i+=500){
      const hs=await Promise.all(Array.from({length:Math.min(500,max-i+1)},(_,k)=>crypto.subtle.digest('SHA-256',enc.encode(c.salt+(i+k)))));
      const k=hs.findIndex(h=>hex(h)===want);
      if(k>=0)return btoa(JSON.stringify({algorithm:c.algorithm,challenge:c.challenge,number:i+k,salt:c.salt,signature:c.signature}));
    }
    throw new Error('altcha unsolved');
  })().catch(e=>{altchaJob=null;throw e;}));
  const configured=!DM_SITE_KEY.includes('XXXX');
  /* Start the check when the visitor starts filling the form, so sending is instant. */
  if(configured)f.addEventListener('focusin',()=>{solveAltcha().catch(()=>{});},{once:true});

  f.addEventListener('submit',async e=>{
    e.preventDefault();
    const v=id=>f.querySelector('#'+id).value.trim();
    const email=f.querySelector('#email');
    if(!v('name')||!email.value||!email.validity.valid||!f.querySelector('#consent').checked){
      show('Συμπλήρωσε ονοματεπώνυμο, έγκυρο email και αποδέξου την Πολιτική Απορρήτου.',true);return;}
    if(v('website'))return;
    if(!configured){
      show('Η φόρμα δεν έχει ρυθμιστεί ακόμα (λείπει το site key), οπότε το μήνυμα δεν στάλθηκε.',true);return;}
    send.disabled=true;send.textContent='Αποστολή…';
    try{
      const altcha=await solveAltcha();altchaJob=null;   // a solution is used once
      const res=await dm('/forms/'+encodeURIComponent(DM_FORM)+'/submissions?locale=el',{method:'POST',body:JSON.stringify({
        answers:{name:v('name'),email:v('email'),phone:v('phone'),message:v('msg'),consent:true},
        locale:'el',page_url:location.origin+location.pathname,altcha,website:''})});
      const data=await res.json().catch(()=>({}));
      if(!res.ok){
        const code=data.error&&data.error.code;
        if(code==='rate_limited')throw new Error('Πολλές προσπάθειες σε λίγο χρόνο. Δοκίμασε ξανά σε λίγα λεπτά.');
        if(code==='validation_failed')throw new Error('Έλεγξε τα στοιχεία της φόρμας και δοκίμασε ξανά.');
        throw new Error('');
      }
      f.reset();
      show('Ευχαριστώ! Το μήνυμά σου στάλθηκε. Θα επικοινωνήσω μαζί σου σύντομα για να κανονίσουμε τη δωρεάν γνωριμία.');
    }catch(err){
      show(err.message||'Κάτι πήγε στραβά και το μήνυμα δεν στάλθηκε. Δοκίμασε ξανά σε λίγο.',true);
    }finally{send.disabled=false;send.innerHTML=sendLabel;}
  });
  }
}
