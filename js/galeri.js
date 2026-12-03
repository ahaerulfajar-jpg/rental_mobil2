/* ============================================================
   SIMPATI TRANS — Galeri Foto Wisatawan (galeri.php)
   Filter kategori + tampil bertahap (+30) + lightbox.
   ============================================================ */
(function () {
  'use strict';

  var PAGE = 30;
  var grid = document.getElementById('galleryGrid');
  if (!grid) return;

  var items = Array.prototype.slice.call(grid.querySelectorAll('.gallery-item'));
  var pills = Array.prototype.slice.call(document.querySelectorAll('.gallery-filters .filter-pill'));
  var moreBtn = document.getElementById('galleryMore');
  var countEl = document.getElementById('galleryCount');
  var emptyEl = document.getElementById('galleryEmpty');

  var lb = document.getElementById('glightbox');
  var lbImg = document.getElementById('glImg');
  var lbTitle = document.getElementById('glTitle');
  var lbCount = document.getElementById('glCount');
  var closeBtn = lb ? lb.querySelector('.gl-close') : null;
  var prevBtn = lb ? lb.querySelector('.gl-prev') : null;
  var nextBtn = lb ? lb.querySelector('.gl-next') : null;

  var activeFilter = 'all';
  var visible = PAGE;
  var currentList = [];
  var currentPos = 0;
  var lastTrigger = null;

  function isEnglish() {
    return (document.documentElement.getAttribute('lang') || 'id').toLowerCase().indexOf('en') === 0;
  }

  function matches(item) {
    return activeFilter === 'all' || item.getAttribute('data-category') === activeFilter;
  }

  function update() {
    var pos = 0;
    var matched = 0;
    currentList = [];

    items.forEach(function (item) {
      if (!matches(item)) {
        item.hidden = true;
        return;
      }
      matched++;
      var within = pos < visible;
      item.hidden = !within;
      if (within) currentList.push(item);
      pos++;
    });

    var shown = currentList.length;
    var remaining = Math.max(matched - shown, 0);

    if (countEl) {
      countEl.textContent = isEnglish()
        ? 'Showing ' + shown + ' of ' + matched + ' photos'
        : 'Menampilkan ' + shown + ' dari ' + matched + ' foto';
    }
    if (emptyEl) emptyEl.hidden = matched !== 0;

    if (moreBtn) {
      var next = Math.min(PAGE, remaining);
      moreBtn.hidden = remaining === 0;
      var span = moreBtn.querySelector('span');
      if (span) span.textContent = '+' + next;
      moreBtn.setAttribute('aria-label', remaining === 0
        ? (isEnglish() ? 'No more photos' : 'Tidak ada foto lagi')
        : (isEnglish() ? 'Load ' + next + ' more photos' : 'Muat ' + next + ' foto lagi'));
    }

    if (lb && lb.classList.contains('open') && currentList.length) {
      if (currentPos >= currentList.length) currentPos = 0;
      render();
    }
  }

  function render() {
    if (!lb || !currentList.length) return;
    var item = currentList[currentPos];
    var img = item.querySelector('img');
    var cap = item.getAttribute('data-label');

    if (img) {
      lbImg.setAttribute('src', img.getAttribute('src'));
      lbImg.setAttribute('alt', img.getAttribute('alt') || '');
    }
    if (cap) lbTitle.textContent = cap.textContent;
    if (lbCount) lbCount.textContent = (currentPos + 1) + ' / ' + currentList.length;

    var multi = currentList.length > 1;
    if (prevBtn) prevBtn.style.display = multi ? '' : 'none';
    if (nextBtn) nextBtn.style.display = multi ? '' : 'none';
  }

  function open(item, trigger) {
    if (!lb) return;
    var pos = currentList.indexOf(item);
    if (pos < 0) return;
    currentPos = pos;
    lastTrigger = trigger || null;
    render();
    lb.classList.add('open');
    lb.setAttribute('aria-hidden', 'false');
    document.body.classList.add('gl-locked');
    if (closeBtn) closeBtn.focus();
  }

  function close() {
    if (!lb || !lb.classList.contains('open')) return;
    lb.classList.remove('open');
    lb.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('gl-locked');
    lbImg.removeAttribute('src');
    if (lastTrigger && typeof lastTrigger.focus === 'function') lastTrigger.focus();
    lastTrigger = null;
  }

  function step(dir) {
    if (!currentList.length) return;
    currentPos = (currentPos + dir + currentList.length) % currentList.length;
    render();
  }

  pills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      close();
      activeFilter = pill.getAttribute('data-filter') || 'all';
      visible = PAGE;
      pills.forEach(function (p) {
        var on = p === pill;
        p.classList.toggle('active', on);
        p.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      update();
    });
  });

  grid.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest ? e.target.closest('.gallery-media') : null;
    if (!btn) return;
    var item = btn.closest('.gallery-item');
    if (item) open(item, btn);
  });

  if (moreBtn) moreBtn.addEventListener('click', function () { visible += PAGE; update(); });
  if (closeBtn) closeBtn.addEventListener('click', close);
  if (prevBtn) prevBtn.addEventListener('click', function (e) { e.stopPropagation(); step(-1); });
  if (nextBtn) nextBtn.addEventListener('click', function (e) { e.stopPropagation(); step(1); });

  if (lb) {
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
    var touchX = null;
    lb.addEventListener('touchstart', function (e) {
      touchX = e.changedTouches[0].clientX;
    }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (touchX === null) return;
      var dx = e.changedTouches[0].clientX - touchX;
      if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
      touchX = null;
    }, { passive: true });
  }

  document.addEventListener('keydown', function (e) {
    if (!lb || !lb.classList.contains('open')) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') step(-1);
    else if (e.key === 'ArrowRight') step(1);
  });

  /* Teks dinamis (counter & tombol muat) ikut berganti saat ID/EN dipilih. */
  if (window.MutationObserver) {
    var observer = new MutationObserver(function () { update(); });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
  }

  update();
})();
