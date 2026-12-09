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
  /* ---------- Contact form: posts to contact.php on the same server, which e-mails it over SMTP ----------
     Settings (SMTP, recipient) are on the server only, outside the web root: see README, "Contact form".
     Static previews (GitHub Pages, Claude preview, local file) cannot run PHP, so there the form shows a demo notice. */
  const ENDPOINT='contact.php';
  const DEMO=location.protocol==='file:'||/(^|\.)(github\.io|claude\.ai|claudeusercontent\.com)$/.test(location.hostname);
  const DEMO_MSG='Η φόρμα δεν είναι ενεργή στην προεπισκόπηση του ιστότοπου. Θα λειτουργεί κανονικά όταν ο ιστότοπος ανέβει στη διεύθυνσή του.';

  const ok=document.getElementById('ok'),send=document.getElementById('send');
  const sendLabel=send.innerHTML;
  const show=(msg,isErr)=>{ok.hidden=false;ok.classList.toggle('err',!!isErr);ok.textContent=msg;};
  class Demo extends Error{}
  const call=async(opt={})=>{
    const res=await fetch(ENDPOINT,{...opt,credentials:'same-origin',cache:'no-store',
      headers:{Accept:'application/json',...(opt.body?{'Content-Type':'application/json'}:{})}});
    const type=res.headers.get('content-type')||'';
    if(!type.includes('json')){if([404,405,501].includes(res.status)||res.ok)throw new Demo();throw new Error('');}
    return {res,data:await res.json().catch(()=>({}))};
  };
  /* Signed start time from the server: it rejects forms sent faster than a person can fill them. */
  let tokenJob=null;
  const getToken=()=>tokenJob||(tokenJob=call().then(({res,data})=>{if(!res.ok||!data.token)throw new Error((data.error&&data.error.message)||'');return data.token;})
    .catch(e=>{tokenJob=null;throw e;}));
  if(!DEMO)f.addEventListener('focusin',()=>{getToken().catch(()=>{});},{once:true});

  f.addEventListener('submit',async e=>{
    e.preventDefault();
    const v=id=>f.querySelector('#'+id).value.trim();
    const email=f.querySelector('#email');
    if(!v('name')||!email.value||!email.validity.valid||!f.querySelector('#consent').checked){
      show('Συμπλήρωσε ονοματεπώνυμο, έγκυρο email και αποδέξου την Πολιτική Απορρήτου.',true);return;}
    if(v('website'))return;
    if(DEMO){show(DEMO_MSG);return;}
    send.disabled=true;send.textContent='Αποστολή…';
    try{
      const token=await getToken();
      const {res,data}=await call({method:'POST',body:JSON.stringify({
        name:v('name'),email:v('email'),phone:v('phone'),message:v('msg'),consent:true,
        website:v('website'),token,page_url:location.origin+location.pathname})});
      if(!res.ok||!data.ok){
        const er=data.error||{};
        if(er.code==='expired')tokenJob=null;   // fetch a fresh start time next try
        throw new Error(er.message||'');
      }
      f.reset();
      show(data.message||'Ευχαριστώ! Το μήνυμά σου στάλθηκε. Θα επικοινωνήσω μαζί σου σύντομα για να κανονίσουμε τη δωρεάν γνωριμία.');
    }catch(err){
      if(err instanceof Demo)show(DEMO_MSG);
      else show(err.message||'Κάτι πήγε στραβά και το μήνυμα δεν στάλθηκε. Δοκίμασε ξανά σε λίγο.',true);
    }finally{send.disabled=false;send.innerHTML=sendLabel;}
  });
  }
}
