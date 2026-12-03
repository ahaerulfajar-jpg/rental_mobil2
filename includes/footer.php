<!-- ============ FOOTER ============ -->
<?php
/**
 * CATATAN (Fase 3): file ini WARISAN dan TIDAK DIPAKAI lagi.
 *
 * Footer yang tampil di situs ada langsung di tiap halaman publik dan di
 * includes/article-chrome.php. Jangan mengedit file ini untuk mengubah
 * tampilan situs karena perubahannya tidak akan muncul.
 */
?>
<footer class="footer">
  <div class="container">
    <div class="footer-top">
      <div>
        <img src="assets/logo.png" alt="CV. Simpati Trans Makassar" class="logo-img" style="margin-bottom:1rem;">
        <p>CV. Simpati Trans Makassar melayani rental mobil lepas kunci &amp; dengan driver, paket wisata, antar jemput bandara dan kebutuhan transportasi di Sulawesi Selatan.</p>
      </div>
      <div>
        <h4>Navigasi</h4>
        <ul class="footer-list">
          <li><a href="./">Beranda</a></li>
          <li><a href="rental">Rental Mobil</a></li>
          <li><a href="tour">Tour &amp; Hotel</a></li>
          <li><a href="galeri">Galeri</a></li>
          <li><a href="artikel">Artikel</a></li>
          <li><a href="kontak">Kontak</a></li>
        </ul>
      </div>
      <div>
        <h4>Kontak</h4>
        <ul class="footer-list">
          <li><span class="li-ico"><svg><use href="#i-pin"/></svg></span><span><?= get_setting('alamat','Jl. Adyaksa Baru No.40, Panakkukang, Makassar') ?></span></li>
          <li><span class="li-ico"><svg><use href="#i-wa"/></svg></span><a href="https://wa.me/<?= get_setting('wa_number','6281242265207') ?>"><?= substr(get_setting('wa_number','6281242265207'),2) ?></a></li>
          <li><span class="li-ico"><svg><use href="#i-mail"/></svg></span><a href="mailto:<?= get_setting('email','simpatitransmks03@gmail.com') ?>"><?= get_setting('email','simpatitransmks03@gmail.com') ?></a></li>
        </ul>
      </div>
      <div>
        <h4>Jam Operasional</h4>
        <p>Senin - Minggu<br><strong style="color:#fff;">08:00 - 17:00 WITA</strong></p>
        <p style="margin-top:1rem;">Booking 24 Jam via WhatsApp</p>
      </div>
    </div>
    <div class="footer-bottom">
      <div>© <span data-year></span> <?= SITE_NAME ?>. All Rights Reserved.</div>
      <div><a href="admin/login.php">Admin Login</a></div>
    </div>
  </div>
</footer>

<a class="float-wa" href="https://wa.me/<?= get_setting('wa_number','6281242265207') ?>?text=Halo%20Simpati%20Trans%2C%20saya%20mau%20sewa%20mobil" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg></a>
<button class="float-top" aria-label="Kembali ke atas"><svg><use href="#i-arrow" style="transform:rotate(-90deg)"/></svg></button>

<script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/main.js')) ?>"></script>
</body>
</html>