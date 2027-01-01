(() => {
 const header=document.querySelector('.header');
 const update=()=>header?.classList.toggle('scrolled',window.scrollY>16);
 update(); window.addEventListener('scroll',update,{passive:true});
 document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',event=>{
  const target=document.querySelector(a.getAttribute('href')); if(!target)return;
  event.preventDefault(); target.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
 }));
})();
