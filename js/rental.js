/* ============ Rental JS ============ */
(function(){
  'use strict';

  const prog = document.getElementById('scrollProg');
  function onScroll(){
    if(!prog) return;
    const h = document.documentElement;
    const p = (h.scrollTop / (h.scrollHeight - h.clientHeight)) * 100;
    prog.style.width = p + '%';
  }
  window.addEventListener('scroll', onScroll, {passive:true}); onScroll();

  /* Reveal */
  const rev = document.querySelectorAll('.reveal');
  if('IntersectionObserver' in window){
    const io = new IntersectionObserver(es=>es.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('in'); io.unobserve(e.target);} }),{threshold:.16});
    rev.forEach(el=>io.observe(el));
  }else rev.forEach(el=>el.classList.add('in'));

  /* Tilt */
  document.querySelectorAll('.car-card.tilt').forEach(card=>{
    card.addEventListener('mousemove', e=>{
      const r = card.getBoundingClientRect();
      const x = (e.clientX - r.left)/r.width - .5;
      const y = (e.clientY - r.top)/r.height - .5;
      card.style.transform = 'perspective(900px) rotateY('+(x*6)+'deg) rotateX('+(-y*6)+'deg) translateY(-8px)';
    });
    card.addEventListener('mouseleave', ()=>{ card.style.transform=''; });
    card.addEventListener('touchend', ()=>{ card.style.transform=''; });
  });

  /* Filter */
  const grid = document.getElementById('fleetGrid');
  const pills = document.querySelectorAll('.pill[data-filter]');
  const search = document.getElementById('searchCar');
  const count = document.getElementById('countShow');

  function update(){
    if(!grid) return;
    grid.classList.add('is-filtering');
    setTimeout(()=>{
      const f = document.querySelector('.pill.active')?.dataset.filter || 'all';
      const q = (search.value||'').toLowerCase().trim();
      let shown=0;
      grid.querySelectorAll('.car-card').forEach(card=>{
        const cats = (card.dataset.cats||'').split(/\s+/);
        const name = card.dataset.name||'';
        const okF = f==='all' || cats.includes(f);
        const okQ = !q || name.includes(q);
        card.style.display = (okF&&okQ)?'flex':'none';
        if(okF&&okQ) shown++;
      });
      if(count){ count.textContent = shown.toLocaleString('id-ID'); }
      grid.classList.remove('is-filtering');
    }, 180);
  }
  pills.forEach(p=>p.addEventListener('click', ()=>{
    pills.forEach(x=>x.classList.remove('active'));
    p.classList.add('active');
    update();
  }));
  search?.addEventListener('input', update);
  update();

  /* FAQ */
  document.querySelectorAll('.faq-q').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const item = btn.parentElement;
      const open = item.classList.contains('open');
      document.querySelectorAll('.faq-item').forEach(i=>i.classList.remove('open'));
      if(!open) item.classList.add('open');
    });
  });

  /* Calc */
  const selCar = document.getElementById('carSel');
  const dur = document.getElementById('dur');
  const harga = document.getElementById('harga');
  const waBtn = document.getElementById('waCalc');
  function calc(){
    if(!selCar || !dur || !harga) return;
    const option = selCar.options[selCar.selectedIndex];
    const days = Math.max(1, parseInt(dur.value)||1);
    const basePrice = parseInt(option?.dataset.price || '0', 10);
    const total = basePrice * days;
    const name = option?.dataset.name || option?.text || 'unit mobil';
    harga.textContent = 'Rp ' + total.toLocaleString('id-ID');
    if(waBtn){
      const txt = encodeURIComponent('Halo CV. Simpati Trans, saya mau sewa '+name+' selama '+days+' hari. Estimasi: Rp '+total.toLocaleString('id-ID')+'. Mohon cek ketersediaan.');
      const number = waBtn.dataset.waNumber || '6281242265207';
      waBtn.href = 'https://wa.me/'+number+'?text='+txt;
    }
  }
  selCar?.addEventListener('change', calc);
  dur?.addEventListener('input', calc);
  calc();

  /* Tombol "Kalkulasi" pada kartu armada memilih mobil di kalkulator */
  document.querySelectorAll('[data-calc-vehicle]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      if(!selCar) return;
      selCar.value = btn.dataset.calcVehicle || '';
      calc();
    });
  });

  /* Year */
  document.querySelectorAll('[data-year]').forEach(el=>el.textContent = new Date().getFullYear());
})();