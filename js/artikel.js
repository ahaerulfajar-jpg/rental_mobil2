/* =========================================================
   CV. SIMPATI TRANS — Artikel JS
   - Progress bar scroll untuk halaman daftar & baca artikel
   - Interaksi daftar artikel kini ditangani server-side
   ========================================================= */
(function () {
  'use strict';

  var prog = document.getElementById('scrollProg');
  function onScroll() {
    if (!prog) return;
    var h = document.documentElement;
    var max = h.scrollHeight - h.clientHeight;
    prog.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll();
})();
