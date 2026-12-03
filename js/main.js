/* =========================================================
   CV. SIMPATI TRANS MAKASSAR — Main Script
   ========================================================= */
(function () {
  "use strict";

  /* ---------- Sticky navbar shadow + scroll progress ---------- */
  const navbar = document.querySelector(".navbar");
  const btnTop = document.querySelector(".float-top");
  const scrollProg = document.getElementById("scrollProg");

  function onScroll() {
    const y = window.scrollY;
    if (navbar) navbar.classList.toggle("scrolled", y > 20);
    if (btnTop) btnTop.classList.toggle("show", y > 450);
    if (scrollProg) {
      const h = document.documentElement;
      const max = h.scrollHeight - h.clientHeight;
      scrollProg.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + "%";
    }
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  if (btnTop) {
    btnTop.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
  }

  /* ---------- Mobile menu ---------- */
  const burger = document.querySelector(".hamburger");
  const menu = document.querySelector(".nav-menu");
  if (burger && menu) {
    const setMenu = (open) => {
      burger.classList.toggle("open", open);
      menu.classList.toggle("open", open);
      burger.setAttribute("aria-expanded", String(open));
      document.body.classList.toggle("menu-open", open);
    };
    burger.addEventListener("click", () => {
      setMenu(!menu.classList.contains("open"));
    });
    menu.querySelectorAll("a").forEach((a) =>
      a.addEventListener("click", () => setMenu(false))
    );
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && menu.classList.contains("open")) {
        setMenu(false);
        burger.focus();
      }
    });
    document.addEventListener("click", (e) => {
      if (!menu.classList.contains("open")) return;
      if (menu.contains(e.target) || burger.contains(e.target)) return;
      setMenu(false);
    });
  }

  /* ---------- Hero slider ---------- */
  const slides = Array.from(document.querySelectorAll(".hero-slide"));
  const dotsWrap = document.querySelector(".hero-dots");
  const prevBtn = document.querySelector(".hero-arrows .prev");
  const nextBtn = document.querySelector(".hero-arrows .next");
  let current = 0;
  let timer = null;
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (slides.length) {
    slides.forEach((_, i) => {
      const b = document.createElement("button");
      b.type = "button";
      b.setAttribute("aria-label", "Slide " + (i + 1) + " dari " + slides.length);
      b.addEventListener("click", () => go(i, true));
      dotsWrap.appendChild(b);
    });
    const dots = Array.from(dotsWrap.children);

    function go(i, manual) {
      slides[current].classList.remove("active");
      slides[current].setAttribute("aria-hidden", "true");
      dots[current].classList.remove("active");
      dots[current].removeAttribute("aria-current");
      current = (i + slides.length) % slides.length;
      slides[current].classList.add("active");
      slides[current].setAttribute("aria-hidden", "false");
      dots[current].classList.add("active");
      dots[current].setAttribute("aria-current", "true");
      if (manual && !reduceMotion) restart();
    }
    function next() { go(current + 1); }
    function restart() {
      clearInterval(timer);
      if (!reduceMotion) timer = setInterval(next, 6000);
    }

    prevBtn && prevBtn.addEventListener("click", () => go(current - 1, true));
    nextBtn && nextBtn.addEventListener("click", () => go(current + 1, true));

    const hero = document.querySelector(".hero");
    if (hero) {
      hero.addEventListener("mouseenter", () => clearInterval(timer));
      hero.addEventListener("mouseleave", () => { if (!reduceMotion) restart(); });
      hero.addEventListener("focusin", () => clearInterval(timer));
      hero.addEventListener("focusout", () => { if (!reduceMotion) restart(); });
    }

    go(0);
    restart();

    document.addEventListener("visibilitychange", () => {
      if (document.hidden) clearInterval(timer);
      else restart();
    });
  }

  /* ---------- Testimoni slider (otomatis) ---------- */
  const reduceTestiMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  document.querySelectorAll("[data-testi-slider]").forEach((root) => {
    const testiTrack = root.querySelector(".testi-track");
    const testiSlides = Array.from(root.querySelectorAll(".testi-slide"));
    if (!testiTrack || testiSlides.length === 0) return;

    const dotsWrapEl = root.querySelector(".testi-dots");
    const prevEl = root.querySelector(".testi-nav.prev");
    const nextEl = root.querySelector(".testi-nav.next");
    const delay = Math.max(2500, parseInt(root.dataset.autoplay || "5500", 10));
    let idx = 0;
    let testiTimer = null;

    testiSlides.forEach((s, i) =>
      s.setAttribute("aria-hidden", i === 0 ? "false" : "true")
    );

    if (dotsWrapEl) {
      testiSlides.forEach((_, i) => {
        const b = document.createElement("button");
        b.type = "button";
        b.setAttribute("aria-label", "Testimoni " + (i + 1) + " dari " + testiSlides.length);
        b.addEventListener("click", () => {
          showTesti(i);
          restartTesti();
        });
        dotsWrapEl.appendChild(b);
      });
    }
    const testiDots = dotsWrapEl ? Array.from(dotsWrapEl.children) : [];

    function showTesti(i) {
      idx = (i + testiSlides.length) % testiSlides.length;
      testiTrack.style.transform = "translateX(" + (-idx * 100) + "%)";
      testiSlides.forEach((s, n) =>
        s.setAttribute("aria-hidden", n === idx ? "false" : "true")
      );
      testiDots.forEach((d, n) => d.classList.toggle("active", n === idx));
    }
    const nextTesti = () => showTesti(idx + 1);
    const prevTesti = () => showTesti(idx - 1);

    function stopTesti() {
      if (testiTimer) {
        clearInterval(testiTimer);
        testiTimer = null;
      }
    }
    function restartTesti() {
      stopTesti();
      if (!reduceTestiMotion && testiSlides.length > 1 && !document.body.classList.contains("testi-lightbox-open")) {
        testiTimer = setInterval(nextTesti, delay);
      }
    }

    nextEl && nextEl.addEventListener("click", () => { nextTesti(); restartTesti(); });
    prevEl && prevEl.addEventListener("click", () => { prevTesti(); restartTesti(); });

    root.addEventListener("mouseenter", stopTesti);
    root.addEventListener("mouseleave", restartTesti);
    root.addEventListener("focusin", stopTesti);
    root.addEventListener("focusout", restartTesti);

    let testiTouchX = null;
    root.addEventListener("touchstart", (e) => {
      testiTouchX = e.touches[0].clientX;
      stopTesti();
    }, { passive: true });
    root.addEventListener("touchend", (e) => {
      if (testiTouchX === null) return;
      const dx = e.changedTouches[0].clientX - testiTouchX;
      if (Math.abs(dx) > 40) { dx < 0 ? nextTesti() : prevTesti(); }
      testiTouchX = null;
      restartTesti();
    }, { passive: true });

    root.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft") { prevTesti(); restartTesti(); }
      if (e.key === "ArrowRight") { nextTesti(); restartTesti(); }
    });

    document.addEventListener("visibilitychange", () => {
      if (document.hidden) stopTesti();
      else restartTesti();
    });
    document.addEventListener("testi-lightbox:close", restartTesti);

    showTesti(0);
    restartTesti();
  });

  /* ---------- Lightbox foto perjalanan testimoni ---------- */
  (function () {
    const lightbox = document.getElementById("testiLightbox");
    if (!lightbox) return;

    const img = document.getElementById("tlImg");
    const titleEl = document.getElementById("tlTitle");
    const countEl = document.getElementById("tlCount");
    const closeBtn = lightbox.querySelector(".tl-close");
    const prevBtn = lightbox.querySelector(".tl-prev");
    const nextBtn = lightbox.querySelector(".tl-next");
    let list = [];
    let pos = 0;
    let lastTrigger = null;

    function render() {
      if (!img || !list.length) return;
      const button = list[pos];
      const thumb = button.querySelector("img");
      img.src = button.dataset.full || (thumb ? thumb.src : "");
      img.alt = thumb ? thumb.alt : "Foto perjalanan pelanggan";
      if (titleEl) titleEl.textContent = button.dataset.caption || "";
      if (countEl) countEl.textContent = (pos + 1) + " / " + list.length;
      const multi = list.length > 1;
      if (prevBtn) prevBtn.hidden = !multi;
      if (nextBtn) nextBtn.hidden = !multi;
    }

    function open(button) {
      const gallery = button.dataset.testiGallery;
      list = Array.from(document.querySelectorAll("[data-testi-gallery]")).filter(
        (el) => el.dataset.testiGallery === gallery
      );
      pos = Math.max(0, list.indexOf(button));
      lastTrigger = button;
      render();
      lightbox.classList.add("open");
      lightbox.setAttribute("aria-hidden", "false");
      document.body.classList.add("testi-lightbox-open");
      if (closeBtn) closeBtn.focus();
    }

    function close() {
      lightbox.classList.remove("open");
      lightbox.setAttribute("aria-hidden", "true");
      document.body.classList.remove("testi-lightbox-open");
      if (lastTrigger) lastTrigger.focus();
      document.dispatchEvent(new Event("testi-lightbox:close"));
    }

    function step(delta) {
      if (list.length < 2) return;
      pos = (pos + delta + list.length) % list.length;
      render();
    }

    document.querySelectorAll("[data-testi-gallery]").forEach((button) => {
      button.addEventListener("click", () => open(button));
    });
    if (closeBtn) closeBtn.addEventListener("click", close);
    if (prevBtn) prevBtn.addEventListener("click", () => step(-1));
    if (nextBtn) nextBtn.addEventListener("click", () => step(1));
    lightbox.addEventListener("click", (e) => {
      if (e.target === lightbox) close();
    });
    document.addEventListener("keydown", (e) => {
      if (!lightbox.classList.contains("open")) return;
      if (e.key === "Escape") close();
      if (e.key === "ArrowLeft") step(-1);
      if (e.key === "ArrowRight") step(1);
    });
  })();

  /* ---------- Reveal on scroll ---------- */
  const revealEls = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window && revealEls.length) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((e) => {
          if (e.isIntersecting) {
            e.target.classList.add("in");
            io.unobserve(e.target);
          }
        });
      },
      { threshold: 0.14 }
    );
    revealEls.forEach((el) => io.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add("in"));
  }

  /* ---------- Animated counters ---------- */
  const counters = document.querySelectorAll("[data-count]");
  if ("IntersectionObserver" in window && counters.length) {
    const cio = new IntersectionObserver(
      (entries) => {
        entries.forEach((e) => {
          if (!e.isIntersecting) return;
          const el = e.target;
          const target = parseInt(el.dataset.count, 10);
          const suffix = el.dataset.suffix || "";
          const dur = 1800;
          const start = performance.now();
          (function tick(now) {
            const p = Math.min((now - start) / dur, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString("id-ID") + suffix;
            if (p < 1) requestAnimationFrame(tick);
          })(start);
          cio.unobserve(el);
        });
      },
      { threshold: 0.5 }
    );
    counters.forEach((c) => cio.observe(c));
  }

  /* ---------- Tour carousel ---------- */
  const track = document.querySelector(".tour-track");
  if (track) {
    const step = () => {
      const card = track.querySelector(".tour-card");
      return card ? card.offsetWidth + 24 : 300;
    };
    document.querySelector(".tour-arrow.next")?.addEventListener("click", () =>
      track.scrollBy({ left: step() * 2, behavior: "smooth" })
    );
    document.querySelector(".tour-arrow.prev")?.addEventListener("click", () =>
      track.scrollBy({ left: -step() * 2, behavior: "smooth" })
    );
  }

  /* ---------- Active nav link by path ---------- */
  const parts = location.pathname.replace(/\/+$/, "").split("/").filter(Boolean);
  let path = parts.length ? parts[parts.length - 1] : "index";
  if (path === "index.php") path = "index";
  // halaman detail artikel (/artikel/<slug>) tetap menandai menu "Artikel"
  let linkPath = path;
  if (parts[0] === "artikel" && parts[1]) linkPath = "artikel";
  if (path.indexOf("artikel-") === 0 || path === "artikel-detail.php") linkPath = "artikel";
  const normalize = (v) => {
    v = (v || "").split("?")[0].split("#")[0].replace(/\/+$/, "");
    if (v === "." || v === "" || v === "index" || v === "index.php") return "index";
    return v.split("/").pop().replace(/\.php$/i, "");
  };
  document.querySelectorAll(".nav-menu a").forEach((a) => {
    const href = normalize(a.getAttribute("href") || "");
    if (href === normalize(linkPath)) a.classList.add("active");
  });

  /* ---------- Current year ---------- */
  document.querySelectorAll("[data-year]").forEach((el) => {
    el.textContent = new Date().getFullYear();
  });
})();
