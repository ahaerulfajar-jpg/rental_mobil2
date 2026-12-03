/* ============================================================
   SIMPATI TRANS — Halaman Kontak
   Form kontak → dikirim ke WhatsApp
   ============================================================ */
(function () {
  'use strict';

  /* ---------- Progress bar baca halaman ---------- */
  var prog = document.getElementById('scrollProg');
  function onScroll() {
    if (!prog) return;
    var h = document.documentElement;
    var max = h.scrollHeight - h.clientHeight;
    prog.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  function i18nRefresh() {
    if (window.SimpatiI18n && typeof window.SimpatiI18n.refresh === 'function') {
      window.SimpatiI18n.refresh();
    }
  }

  /* ---------- Form kontak → simpan ke database + WhatsApp ---------- */
  var form = document.getElementById('kontakForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    var nama = (document.getElementById('kNama') || {}).value || '';
    var hp = (document.getElementById('kHp') || {}).value || '';
    var perlu = (document.getElementById('kKebutuhan') || {}).value || '';
    var tanggal = (document.getElementById('kTanggal') || {}).value || '';
    var pesan = (document.getElementById('kPesan') || {}).value || '';
    var armadaEl = document.getElementById('kArmada');
    var armada = armadaEl && armadaEl.value ? armadaEl.options[armadaEl.selectedIndex].text : '';
    var waNumber = form.getAttribute('data-wa') || '6281242265207';

    if (!nama.trim() || !hp.trim()) {
      alert('Mohon isi nama dan nomor WhatsApp Anda.');
      return;
    }

    var button = form.querySelector('button[type="submit"]');
    var original = button ? button.innerHTML : '';
    if (button) {
      button.disabled = true;
      button.innerHTML = 'Mengirim...';
      i18nRefresh();
    }

    // Buka tab lebih dulu agar tidak diblokir popup blocker.
    var waWin = window.open('', '_blank');

    fetch('api/contact.php', {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' }
    })
      .then(function (r) {
        return r.json().then(function (data) { return { ok: r.ok, data: data }; });
      })
      .then(function (res) {
        if (!res.ok || !res.data || !res.data.ok) {
          throw new Error((res.data && res.data.message) || 'Gagal menyimpan permintaan.');
        }

        var lines = [
          'Halo CV. Simpati Trans, saya ingin bertanya.',
          '',
          'Nama       : ' + nama,
          'No. WA     : ' + hp,
          'Kebutuhan  : ' + perlu
        ];
        if (armada) lines.push('Armada     : ' + armada);
        if (tanggal) lines.push('Tanggal    : ' + tanggal);
        if (pesan.trim()) lines.push('Pesan      : ' + pesan);
        if (res.data.code) lines.push('No. Permintaan : ' + res.data.code);

        var url = 'https://wa.me/' + waNumber + '?text=' + encodeURIComponent(lines.join('\n'));
        if (waWin && !waWin.closed) {
          waWin.location.href = url;
        } else {
          window.location.href = url;
        }
        form.reset();
      })
      .catch(function (err) {
        if (waWin && !waWin.closed) waWin.close();
        alert(err.message || 'Terjadi kesalahan. Silakan coba lagi.');
      })
      .finally(function () {
        if (button) {
          button.disabled = false;
          button.innerHTML = original;
          i18nRefresh();
        }
      });
  });
})();
