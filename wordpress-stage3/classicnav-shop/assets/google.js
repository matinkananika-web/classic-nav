// رویدادهای خرید برای گوگل. در حالت آزمایشی فقط در کنسول نوشته می‌شود و هیچ درخواستی به بیرون نمی‌رود.
;(() => {
  const set = window.CNS_GA;
  if (!set) return;
  const live = set.mode === 'live', layer = window.dataLayer = window.dataLayer || [];
  const load = src => { const tag = document.createElement('script'); tag.async = true; tag.src = src; document.head.append(tag); };
  function gtag() { layer.push(arguments); }
  const story = new URLSearchParams(location.search).get('story');
  const page = { page_location: set.page || location.origin + location.pathname + (story ? `?story=${encodeURIComponent(story)}` : ''), ...(set.title && { page_title: set.title }), page_referrer: document.referrer.split(/[?#]/)[0].replace(/(order-received|view-order)\/.*/, '$1/') };
  if (live && set.gtm) {
    layer.push(page, { 'gtm.start': Date.now(), event: 'gtm.js' });
    load(`https://www.googletagmanager.com/gtm.js?id=${set.gtm}`);
  } else if (live) {
    gtag('js', new Date());
    gtag('set', { ...page, allow_google_signals: false, allow_ad_personalization_signals: false });
    gtag('config', set.ga);
    load(`https://www.googletagmanager.com/gtag/js?id=${set.ga}`);
  }
  function send({ event, ecommerce }) {
    if (!live) console.info('[classicnav]', event, JSON.stringify(ecommerce));
    if (!live || set.gtm) layer.push({ ecommerce: null }, { event, ecommerce });
    else gtag('event', event, ecommerce);
  }
  if (set.event) {
    send(set.event);
    if (set.order) fetch(set.done, { method: 'POST', credentials: 'same-origin', keepalive: true, body: new URLSearchParams({ order: set.order }) }).catch(() => {});
  }
  document.addEventListener('cn-added', async ({ detail }) => {
    try {
      const item = await (await fetch(`${set.done.replace('cns_ga_sent', 'cns_ga_item')}&id=${encodeURIComponent(detail.id)}`)).json();
      if (!item) return;
      item.quantity = detail.qty;
      const value = (item.price || 0) * detail.qty;
      send({ event: 'add_to_cart', ecommerce: { currency: 'IRR', value, value_toman: Math.round(value / 10), items: [item] } });
    } catch { /* آمار نباید خرید را متوقف کند. */ }
  });
})();
