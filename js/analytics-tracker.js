(function () {
  'use strict';
  if (window.__simpatiAnalyticsLoaded) return;
  window.__simpatiAnalyticsLoaded = true;
  if (new URLSearchParams(location.search).has('preview')) return;

  const endpoint = new URL('api/analytics-track.php', document.baseURI).toString();
  const visitorStorageKey = 'st_analytics_visitor_v1';
  const sessionStorageKey = 'st_analytics_session_v1';
  const attributionKey = 'st_analytics_attribution_v1';

  function randomKey() {
    if (window.crypto && typeof crypto.getRandomValues === 'function') {
      const bytes = new Uint8Array(32);
      crypto.getRandomValues(bytes);
      return Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
    }
    return 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'.replace(/x/g, () => Math.floor(Math.random() * 16).toString(16));
  }
  function getStored(storage, key) {
    try {
      let value = storage.getItem(key);
      if (!value || !/^[a-f0-9_-]{16,64}$/i.test(value)) {
        value = randomKey();
        storage.setItem(key, value);
      }
      return value;
    } catch (e) {
      return randomKey();
    }
  }
  let visitorKey;
  let sessionKey;
  try { visitorKey = getStored(window.localStorage, visitorStorageKey); }
  catch (e) { visitorKey = randomKey(); }
  try { sessionKey = getStored(window.sessionStorage, sessionStorageKey); }
  catch (e) { sessionKey = randomKey(); }

  function hostOf(value) {
    try { return value ? new URL(value).hostname.toLowerCase() : ''; }
    catch (e) { return ''; }
  }
  function classifySource() {
    try {
      const current = new URL(location.href);
      const saved = sessionStorage.getItem(attributionKey);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (parsed && parsed.source) return parsed;
      }
      const p = current.searchParams;
      const utmSource = p.get('utm_source');
      const utmMedium = p.get('utm_medium');
      const campaign = p.get('utm_campaign') || '';
      const refHost = hostOf(document.referrer);
      const ownHost = location.hostname.toLowerCase();
      let source = 'Direct';
      let medium = 'none';
      if (utmSource) {
        source = utmSource.trim().slice(0, 100);
        medium = (utmMedium || 'campaign').trim().slice(0, 100);
      } else if (refHost && refHost !== ownHost && !refHost.endsWith('.' + ownHost)) {
        const rules = [
          [/google\./, 'Google', 'organic'], [/bing\./, 'Bing', 'organic'],
          [/yahoo\./, 'Yahoo', 'organic'], [/facebook\.com|fb\.com|l\.facebook\.com/, 'Facebook', 'social'],
          [/instagram\.com/, 'Instagram', 'social'], [/tiktok\.com/, 'TikTok', 'social'],
          [/youtube\.com|youtu\.be/, 'YouTube', 'social'], [/whatsapp\.com|wa\.me/, 'WhatsApp', 'referral']
        ];
        const found = rules.find(item => item[0].test(refHost));
        source = found ? found[1] : refHost;
        medium = found ? found[2] : 'referral';
      }
      const result = { source, medium, campaign, referrer_host: refHost && refHost !== ownHost ? refHost : '' };
      try { sessionStorage.setItem(attributionKey, JSON.stringify(result)); } catch (e) {}
      return result;
    } catch (e) {
      return { source: 'Direct', medium: 'none', campaign: '', referrer_host: '' };
    }
  }
  const attribution = classifySource();

  function deviceType() {
    const ua = navigator.userAgent || '';
    if (/ipad|tablet|playbook|silk/i.test(ua)) return 'tablet';
    if (/mobile|iphone|ipod|android.*mobile|windows phone/i.test(ua)) return 'mobile';
    return 'desktop';
  }
  function pageKey() {
    const parts = location.pathname.split('/').filter(Boolean);
    let key = parts.length ? parts[parts.length - 1] : 'index';
    if (key === 'index.php') key = 'index';
    if (key === 'artikel-detail.php') {
      const slug = new URL(location.href).searchParams.get('slug');
      if (slug && /^[a-zA-Z0-9_-]{1,120}$/.test(slug)) key += '::' + slug;
    } else if (parts[0] === 'artikel' && parts[1] && /^[a-zA-Z0-9_-]{1,120}$/.test(parts[1])) {
      key = 'artikel-detail.php::' + parts[1];
    }
    return key.slice(0, 190);
  }
  const currentPageKey = pageKey();
  const pageTitle = (document.title || currentPageKey).slice(0, 255);

  function send(eventType, extra) {
    const payload = Object.assign({
      event_type: eventType,
      visitor_key: visitorKey,
      session_key: sessionKey,
      page_key: currentPageKey,
      page_title: pageTitle,
      referrer_host: attribution.referrer_host || '',
      traffic_source: attribution.source || 'Direct',
      traffic_medium: attribution.medium || 'none',
      campaign: attribution.campaign || '',
      device_type: deviceType()
    }, extra || {});
    const body = JSON.stringify(payload);
    try {
      if (navigator.sendBeacon) {
        const blob = new Blob([body], { type: 'text/plain;charset=UTF-8' });
        if (navigator.sendBeacon(endpoint, blob)) return;
      }
    } catch (e) {}
    fetch(endpoint, { method: 'POST', body, headers: { 'Content-Type': 'text/plain;charset=UTF-8' }, credentials: 'same-origin', keepalive: true }).catch(() => {});
  }

  // Satu page_view setiap pemuatan halaman.
  send('page_view', { content_type: 'page', content_id: currentPageKey, content_name: pageTitle });

  // Produk dihitung dilihat ketika kartu benar-benar masuk viewport.
  const itemSelector = '[data-analytics-type][data-analytics-id][data-analytics-name]';
  const seenItems = new Set();
  function recordItem(element) {
    const type = element.dataset.analyticsType;
    const id = element.dataset.analyticsId;
    const name = element.dataset.analyticsName;
    if (!type || !id || !name) return;
    const dedupeKey = 'st_analytics_seen_' + type + '_' + id;
    try {
      if (sessionStorage.getItem(dedupeKey)) return;
      sessionStorage.setItem(dedupeKey, '1');
    } catch (e) {
      if (seenItems.has(dedupeKey)) return;
      seenItems.add(dedupeKey);
    }
    send('item_view', { content_type: type, content_id: id, content_name: name });
  }
  const items = document.querySelectorAll(itemSelector);
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
          recordItem(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: [0.5] });
    items.forEach(item => observer.observe(item));
  } else {
    items.forEach(recordItem);
  }

  // Semua tautan konsultasi WhatsApp dicatat. Tautan share wa.me tanpa nomor tujuan dikecualikan.
  document.addEventListener('click', function (event) {
    const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
    if (!link) return;
    let target;
    try { target = new URL(link.href, location.href); } catch (e) { return; }
    const host = target.hostname.toLowerCase();
    const isWa = host === 'wa.me' || host === 'api.whatsapp.com' || host === 'web.whatsapp.com';
    if (!isWa) return;
    if (host === 'wa.me' && !/^\/\d{7,15}/.test(target.pathname)) return;
    if ((host === 'api.whatsapp.com' || host === 'web.whatsapp.com') && !target.pathname.toLowerCase().includes('send')) return;

    const item = link.closest(itemSelector);
    const label = (link.getAttribute('aria-label') || link.textContent || 'WhatsApp').replace(/\s+/g, ' ').trim().slice(0, 255);
    if (item) {
      send('whatsapp_click', {
        content_type: item.dataset.analyticsType,
        content_id: item.dataset.analyticsId,
        content_name: item.dataset.analyticsName || label
      });
    } else {
      send('whatsapp_click', {
        content_type: 'page',
        content_id: currentPageKey,
        content_name: label
      });
    }
  }, true);
})();
