/* =========================================================
   CV. SIMPATI TRANS — Halaman baca artikel
   - Salin tautan + toast
   - Bungkus tabel agar bisa digeser di layar kecil
   - Daftar isi: smooth scroll & penanda bagian aktif
   ========================================================= */
(function () {
  'use strict';

  /* ---------- Toast ---------- */
  var toast = document.getElementById('readToast');
  var toastTimer = null;

  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.classList.remove('show');
    }, 2400);
    if (window.SimpatiI18n && typeof window.SimpatiI18n.refresh === 'function') {
      window.SimpatiI18n.refresh();
    }
  }

  /* ---------- Salin tautan ---------- */
  var copyBtn = document.querySelector('.read-copy');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var link = copyBtn.getAttribute('data-copy') || window.location.href;

      function done() { showToast('Tautan artikel berhasil disalin.'); }

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(done).catch(function () {
          fallbackCopy(link, done);
        });
      } else {
        fallbackCopy(link, done);
      }
    });
  }

  function fallbackCopy(text, done) {
    var area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';
    document.body.appendChild(area);
    area.select();
    try {
      document.execCommand('copy');
      done();
    } catch (err) {
      showToast('Gagal menyalin. Salin manual dari address bar.');
    }
    document.body.removeChild(area);
  }

  /* ---------- Tabel responsif ---------- */
  var content = document.querySelector('.read-content');
  if (content) {
    content.querySelectorAll('table').forEach(function (table) {
      if (table.parentElement && table.parentElement.classList.contains('table-scroll')) return;
      var wrap = document.createElement('div');
      wrap.className = 'table-scroll';
      table.parentNode.insertBefore(wrap, table);
      wrap.appendChild(table);
    });
  }

  /* ---------- Daftar isi: smooth scroll ---------- */
  var tocLinks = Array.prototype.slice.call(document.querySelectorAll('.read-toc a'));
  tocLinks.forEach(function (link) {
    link.addEventListener('click', function (e) {
      var id = (link.getAttribute('href') || '').replace(/^#/, '');
      if (!id) return;
      var target = document.getElementById(id);
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', '#' + id);
    });
  });

  /* ---------- Penanda bagian aktif ---------- */
  if (tocLinks.length && 'IntersectionObserver' in window) {
    var map = {};
    tocLinks.forEach(function (link) {
      var id = (link.getAttribute('href') || '').replace(/^#/, '');
      if (id) map[id] = link;
    });

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        tocLinks.forEach(function (link) { link.classList.remove('is-active'); });
        var active = map[entry.target.id];
        if (active) active.classList.add('is-active');
      });
    }, { rootMargin: '-110px 0px -65% 0px', threshold: 0 });

    Object.keys(map).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) observer.observe(el);
    });
  }
})();
