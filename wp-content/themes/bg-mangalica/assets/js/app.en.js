/* Generált fájl (tools/build-en.js), kézzel ne szerkeszd. */
/* Bio-Goods demo webshop – alkalmazáslogika (build nélkül, sima böngésző-JS) */
(function () {
  'use strict';
  const BG = window.BG;
  const BASE = document.documentElement.getAttribute('data-base') || '';
  const PAGE = document.body.getAttribute('data-page') || '';

  /* ================= segédfüggvények ================= */
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const num = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  const ft = (n) => num(n) + ' Ft';
  const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
  const params = new URLSearchParams(location.search);
  // WordPress-módban a bg-wp.js adja az útvonalakat (/termek/<slug>/, /kosar/ …), a demóban a .html fájlok
  const url = (p) => (window.BG_WP && BG_WP.route ? BG_WP.route(p) : BASE + p);
  // Saját termékfotó (2026-11-17), ha van; különben a régi webshop képe
  const PHOTOS = BG.photos || {};
  const photo = (id, n) => BASE + 'assets/img/foto/termek/' + id + (n > 1 ? '-' + n : '') + '.jpg' + (BG.photosV ? '?v=' + BG.photosV : '');
  const img = (id) => (PHOTOS[id] ? photo(id) : BASE + 'assets/img/termekek/' + id + '.jpg');
  // Termékmegjelenítéshez: új fotó → fehér hátterű régi változat → eredeti régi fotó
  const WHITE = new Set(BG.whiteImg || []);
  const pimg = (id) => (PHOTOS[id] ? photo(id) : WHITE.has(id) ? BASE + 'assets/img/termekek-feher/' + id + '.jpg' : img(id));
  const gallery = (id) => { const n = PHOTOS[id] || 1; const a = []; for (let i = 1; i <= n; i++) a.push(PHOTOS[id] ? photo(id, i) : pimg(id)); return a; };
  // Az adminban lecserélt termékfotó (imgs, a WooCommerce képei) elsőbbséget kap a sablon fotóival szemben
  const ppic = (p) => (p.imgs && p.imgs.length ? p.imgs[0] : pimg(p.img));
  // Kategóriaképek: fekvő hero (16:9), kicsi csempe, közeli részlet (1:1)
  const catImg = (id, v) => BASE + 'assets/img/foto/kategoria/' + id + (v ? '-' + v : '') + '.jpg';

  const store = {
    get(k, d) { try { const v = JSON.parse(localStorage.getItem(k)); return v == null ? d : v; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* privát mód */ } },
    del(k) { try { localStorage.removeItem(k); } catch (e) { /* */ } }
  };

  const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const pl = (n, w) => n + ' ' + w + (n === 1 ? '' : 's');
  const optLabel = (v) => (BG.optL || {})[v] || v;
  const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  const fmtDate = (d) => DAYS[d.getDay()] + ', ' + d.getDate() + ' ' + MONTHS[d.getMonth()];
  const parseYmd = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  // dátummal együtt, mert szünnapok körül a járat (és a határidő) egy héttel későbbre is eshet
  const fmtCut = (d) => fmtDate(d) + ', ' + String(d.getHours()).padStart(2, '0') + ':00';
  const ymd = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

  const ICON = {
    search: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>',
    user: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>',
    cart: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11h11.2L21 8H6.2"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>',
    menu: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
    close: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    trash: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>',
    truck: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#E3AF00" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17V8h11v9"/><path d="M14 11h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>',
    home: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#E3AF00" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>',
    medal: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#E3AF00" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="M8.5 14l-1.5 7 5-3 5 3-1.5-7"/><path d="M9.5 9l1.8 1.8L14.8 7.5"/></svg>',
    leaf: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#E3AF00" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21V9"/><path d="M12 13c-3 0-5-2-5-5 3 0 5 2 5 5z"/><path d="M12 11c3 0 5-2 5-5-3 0-5 2-5 5z"/><path d="M12 17c-3 0-5-2-5-5 3 0 5 2 5 5z"/><path d="M12 15c3 0 5-2 5-5-3 0-5 2-5 5z"/></svg>',
    star: '<svg width="18" height="18" viewBox="0 0 24 24" fill="#E3AF00" aria-hidden="true"><path d="M12 2.5l2.9 6.2 6.6.7-5 4.5 1.4 6.6L12 17.2l-5.9 3.3 1.4-6.6-5-4.5 6.6-.7z"/></svg>',
    fb: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h-2.5A3.5 3.5 0 009 6.5V9H6.5v3.5H9V21h3.5v-8.5H15l.5-3.5h-3V7a1 1 0 011-1H15z"/></svg>',
    ig: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/></svg>'
  };

  /* ================= adatok ================= */
  const P = {};
  BG.products.forEach((p) => { P[p.id] = p; });
  // receptek bevásárlólistája: csak a boltban most elérhető termékek (pl. a még nem élesített csomag kimarad)
  BG.recipes.forEach((r) => { r.shop = (r.shop || []).filter(([id]) => P[id]); });
  const CAT = {};
  BG.categories.forEach((c) => { CAT[c.id] = c; });
  const OCC = {};
  BG.occasions.forEach((o) => { OCC[o.id] = o; });
  const ZONE = {};
  BG.areas.forEach((z) => { ZONE[z.id] = z; });

  // Admin felületen átírt minimumok (demó, ebben a böngészőben): kulcs = település|járatindex
  const overrides = store.get('bg_min_overrides2', {});
  const isoNow = (() => { const n = new Date(); return n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0'); })();
  BG.towns.forEach((t) => {
    const live = t.runs.filter((r) => !r.date || r.date >= isoNow); // a lejárt egyszeri járatok nem látszanak
    if (live.length) t.runs = live;
    t.runs.forEach((r, ix) => { const v = overrides[t.name + '|' + ix]; if (typeof v === 'number') r.min = v; });
    t.min = Math.min.apply(null, t.runs.map((r) => r.min));
  });
  const DAYNAMES = DAYS;
  // Egy járat címkéje: „kedd” vagy „november 5., csütörtök (egyszeri)”
  const runLabel = (r) => r.date ? fmtDate(parseYmd(r.date)) + ' (one-off delivery)' : DAYNAMES[r.day];
  // Település járatai szövegesen; ha a minimumok eltérnek, járatonként kiírva
  function runsText(t, withMin) {
    const same = t.runs.every((r) => r.min === t.runs[0].min);
    return t.runs.map((r) => runLabel(r) + (withMin && !same ? ' (min. ' + ft(r.min) + ')' : '')).join(', ');
  }
  function minText(t) {
    const same = t.runs.every((r) => r.min === t.runs[0].min);
    return same ? ft(t.min) : t.runs.map((r) => ft(r.min) + ' (' + runLabel(r) + ')').join(' · ');
  }

  const grams = (p) => {
    const m = String(p.pack).replace(',', '.').match(/([\d.]+)\s*(kg|g)/);
    if (!m) return null;
    return m[2] === 'kg' ? parseFloat(m[1]) * 1000 : parseFloat(m[1]);
  };
  const unitText = (p) => (p.unit ? (p.ud === 100 ? num(Math.round(p.unit / 10)) + '\u00a0Ft/100\u00a0g' : num(p.unit) + '\u00a0Ft/kg') : '');
  const metaText = (p) => [p.pack, unitText(p)].filter(Boolean).join(' · ');
  /* Szabad mennyiség (dkg): a kilóáras, „w” jelölésű termékeknél a vásárló beírja, mennyit kér. */
  const isW = (p) => !!(p && p.w && p.unit);
  const W_STEP = 50; // 5 dkg-os lépések (a beírt érték is 5 dkg-ra kerekedik)
  const gClamp = (p, g) => Math.max(p.w || 100, Math.min(10000, Math.round((+g || 0) / W_STEP) * W_STEP));
  const defG = (p) => gClamp(p, grams(p) || 500);
  const gLabel = (g) => (g >= 1000 ? String(+(g / 1000).toFixed(2)) + ' kg' : g + ' g');
  const wPrice = (p, g) => Math.round(p.unit * g / 1000);
  const linePrice = (i) => { const p = P[i.id]; return isW(p) && i.g ? wPrice(p, i.g) : p.price * i.qty; };
  /* Kötelező választás (OneMin opciócsoport: pl. „Szeletelve kéred?”): választás nélkül nem megy tovább. */
  const optsOf = (p) => (p && p.opts && p.opts.length ? p.opts : (((BG.adatlap || {})[p && p.id] || {}).opciok || null));
  const optQ = (p) => (p && p.optq) || 'How would you like it?';
  const needsOpt = (i) => { const o = optsOf(P[i.id]); return !!(o && !(i.opt && o.includes(i.opt))); };
  function optPickHTML(i) {
    const o = optsOf(P[i.id]);
    if (!o) return '';
    const miss = needsOpt(i);
    return '<div class="opt-pick' + (miss ? ' is-missing' : '') + '"><span class="q">' + esc(optQ(P[i.id])) + (miss ? ' <em>Please choose</em>' : '') + '</span>' +
      o.map((v) => '<button type="button" class="opt-mini' + (i.opt === v ? ' is-on' : '') + '" data-set-opt="' + esc(i.id) + '" data-opt-val="' + esc(v) + '">' + esc(optLabel(v)) + '</button>').join('') + '</div>';
  }
  const lineDesc = (i) => { const p = P[i.id]; return (isW(p) && i.g ? gLabel(i.g) + ' · ' + unitText(p) : p.pack) + optText(i); };

  /* ================= upsell, keresztajánlás ================= */
  // Ami illik egy termékhez: termékszintű lista, különben kategóriaszintű, végül a kiemeltek.
  function complements(p, exclude) {
    const ex = new Set((exclude || []).concat([p.id, p.variant].filter(Boolean)));
    const ids = (BG.pairByProduct[p.id] || []).concat(BG.pairByCat[p.cat] || [], BG.featured);
    const out = [];
    ids.forEach((id) => { if (P[id] && !ex.has(id) && !out.includes(id)) out.push(id); });
    return out.map((id) => P[id]);
  }
  // Ugyanaz a termék nagyobb kiszerelésben, kedvezőbb kilóárral (pl. zsír 1 kg → 5 kg).
  // Csak explicit párokból (BG.biggerPack), hogy ne ajánljunk más terméket „nagyobb kiszerelésként”.
  function biggerPack(p) {
    const x = P[(BG.biggerPack || {})[p.id]];
    return x && x.unit && p.unit && x.unit < p.unit && (grams(x) || 0) > (grams(p) || 0) ? x : null;
  }
  const savePct = (p, b) => Math.round((1 - b.unit / p.unit) * 100);
  function cartComplements(limit) {
    const c = getCart();
    const inCart = c.map((i) => i.id);
    const out = [];
    c.forEach((i) => complements(P[i.id], inCart).forEach((x) => { if (!out.includes(x)) out.push(x); }));
    return out.slice(0, limit || 4);
  }
  function recRow(p) {
    return '<div class="rec-row"><img src="' + ppic(p) + '" alt=""><div class="n"><a href="' + url('termek.html?id=' + p.id) + '">' + esc(p.name) + '</a><br><span class="muted">' + esc(p.pack) + ' · ' + ft(p.price) + '</span></div>' +
      '<button type="button" class="plus" data-add="' + p.id + '" aria-label="Add to basket: ' + esc(p.name) + '">+</button></div>';
  }
  function upsellBox(p) {
    const big = biggerPack(p);
    if (!big) return '';
    return '<div class="upsell-box"><img src="' + ppic(big) + '" alt=""><div class="txt"><strong>Bigger pack, better price per kilo</strong> <span class="save">−' + savePct(p, big) + '% / kg</span><br>' +
      esc(big.name) + ' · ' + esc(big.pack) + ' · ' + ft(big.price) + ' (' + num(big.unit) + '\u00a0Ft/kg instead of ' + num(p.unit) + '\u00a0Ft/kg)</div>' +
      '<button type="button" class="btn btn-dark btn-sm" data-add="' + big.id + '" data-open-after>Choose this</button></div>';
  }

  /* ================= település, járat ================= */
  function findTowns(q) {
    const n = norm(q);
    if (!n) return [];
    if (/^\d+$/.test(n)) {
      return BG.towns.filter((t) => t.zips.some((z) => n.startsWith(z) || z.startsWith(n)));
    }
    const starts = BG.towns.filter((t) => norm(t.name).startsWith(n));
    const contains = BG.towns.filter((t) => !starts.includes(t) && norm(t.name).includes(n));
    return starts.concat(contains);
  }
  const townByName = (name) => BG.towns.find((t) => t.name === name) || null;
  const getTown = () => townByName(store.get('bg_town', null));
  function setTown(name) {
    store.set('bg_town', name);
    document.dispatchEvent(new CustomEvent('bg:town'));
  }
  // A település következő járatai (a mostani webshop szerint: rendelés a kiszállítást megelőző napon délig).
  // Egy település minimuma minden járatnapján ugyanannyi (Artúr, 2026-12-22); az admin mentéskor ellenőrzi.
  function nextDeliveries(t, count, from) {
    const out = [];
    if (!t || !t.runs) return out;
    const now = from || new Date();
    const d = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    for (let i = 1; i <= 70 && out.length < (count || 1); i++) {
      const day = new Date(d.getFullYear(), d.getMonth(), d.getDate() + i);
      const run = t.runs.find((r) => (r.date ? r.date === ymd(day) : r.day === day.getDay()));
      if (!run || (!run.date && (BG.closed || []).includes(ymd(day)))) continue; // szünnapon nincs heti járat
      const cutoff = new Date(day.getFullYear(), day.getMonth(), day.getDate() - 1, BG.cutoffHour || 12, 0, 0);
      if (now < cutoff) out.push({ date: day, cutoff, min: run.min, once: !!run.date });
    }
    return out;
  }
  function townInfo(t, total) {
    if (!t) return null;
    const z = ZONE[t.zone];
    const list = nextDeliveries(t, 4);
    // az első járat, amelyhez a kosár már eléri a minimumot (ha nincs kosárösszeg: a legkorábbi)
    const next = (typeof total === 'number' ? list.find((o) => total >= o.min) : null) || list[0];
    return { town: t, zone: z, next, list, min: t.min };
  }

  /* A vevő a következő járatok közül választhat (nem csak a legközelebbit): a választás a pénztárba is átmegy. */
  function dayChoice(t, total) {
    if (!t) return { list: [], sel: null };
    const list = nextDeliveries(t, 4);
    const ok = (o) => typeof total !== 'number' || total >= o.min;
    const want = store.get('bg_day', null);
    const sel = list.find((o) => ymd(o.date) === want && ok(o)) || list.find(ok) || null;
    return { list, sel, ok };
  }
  function dayPickHTML(t, total) {
    const d = dayChoice(t, total);
    if (!d.list.length) return '';
    return '<div class="day-pick"><p class="day-pick__t">Which day would you like it?</p><div class="day-pick__list">' + d.list.map((o) => {
      const can = d.ok(o);
      return '<button type="button" class="day-opt' + (d.sel === o ? ' is-on' : '') + '" data-set-day="' + ymd(o.date) + '"' + (can ? '' : ' disabled') + ' aria-pressed="' + (d.sel === o ? 'true' : 'false') + '"><strong>' + esc(fmtDate(o.date)) + (o.once ? ' (one-off)' : '') + '</strong>' +
        '<small>' + (can ? 'Order by ' + esc(fmtCut(o.cutoff)) : 'min. ' + ft(o.min)) + '</small></button>';
    }).join('') + '</div><p class="day-pick__n">You can also choose a later day, and change it at checkout.</p></div>';
  }

  /* ================= kosár ================= */
  const getCart = () => store.get('bg_cart', []).filter((i) => P[i.id] && i.qty > 0);
  function saveCart(c) { store.set('bg_cart', c); document.dispatchEvent(new CustomEvent('bg:cart')); }
  function addToCart(id, qty, opt, g) {
    const c = getCart();
    const it = c.find((i) => i.id === id);
    const w = isW(P[id]);
    if (w) g = gClamp(P[id], g || defG(P[id]) * (qty || 1));
    if (it) { if (w) { it.qty = 1; it.g = gClamp(P[id], (it.g || defG(P[id])) + g); } else it.qty = Math.min(99, it.qty + (qty || 1)); if (opt) it.opt = opt; }
    else { const o = w ? { id, qty: 1, g } : { id, qty: qty || 1 }; if (opt) o.opt = opt; c.push(o); }
    saveCart(c);
    document.dispatchEvent(new CustomEvent('bg:add', { detail: { id: id, qty: qty || 1 } }));
  }
  // választott kivitel (pl. szeletelve) a kosársorban
  const optText = (i) => (i && i.opt ? ' · ' + optLabel(i.opt) : '');
  function setG(id, g) {
    let c = getCart();
    if (!(g > 0)) c = c.filter((i) => i.id !== id); else c.forEach((i) => { if (i.id === id) { i.qty = 1; i.g = gClamp(P[id], g); } });
    saveCart(c);
  }
  function setQty(id, qty) {
    let c = getCart();
    if (qty <= 0) c = c.filter((i) => i.id !== id); else c.forEach((i) => { if (i.id === id) i.qty = Math.min(99, qty); });
    saveCart(c);
  }
  const cartTotal = (c) => (c || getCart()).reduce((s, i) => s + linePrice(i), 0);
  const cartCount = (c) => (c || getCart()).reduce((s, i) => s + (isW(P[i.id]) ? 1 : i.qty), 0);
  function coupon() { return store.get('bg_coupon', null); }
  // Karácsonyi ajándékdobozos kártya: BG10-XXXX-XXXX, −10%, min. 15 000 Ft (kedvezmény előtt), 2027.06.30-ig,
  // akciós termékekre is, más kuponnal nem vonható össze, kódonként és vásárlónként egyszer.
  // A demóban csak a formátumot ellenőrizzük; az éles webshopban a 200 kiadott kód érvényes.
  const BG10 = { pct: 10, min: 15000, until: '2027-06-30' };
  const isBG10 = (code) => /^BG10-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/.test(code);
  const usedCoupons = () => store.get('bg_orders', []).filter((o) => o.coupon && o.status !== 'cancelled' && o.status !== 'failed' && o.status !== 'refunded').map((o) => o.coupon);
  function discountFor(total) {
    const c = coupon(); if (!c || !c.pct) return 0;
    if (c.min && total < c.min) return 0;
    return Math.round(total * c.pct / 100);
  }

  /* ================= közös UI-darabok ================= */
  function productCard(p) {
    const tag = p.tag ? '<span class="tag' + (p.tag === 'Sale' ? ' gold' : '') + '">' + esc(p.tag) + '</span>' : '';
    const old = p.old ? '<span class="old">' + ft(p.old) + '</span>' : '';
    return '<article class="pcard">' +
      '<a class="media" href="' + url('termek.html?id=' + p.id) + '"><img loading="lazy" src="' + ppic(p) + '" alt="' + esc(p.name) + '">' + tag + '</a>' +
      '<div class="body"><span class="cat">' + esc(CAT[p.cat].name) + '</span>' +
      '<h3><a href="' + url('termek.html?id=' + p.id) + '">' + esc(p.name) + '</a></h3>' +
      '<p class="meta">' + esc(metaText(p)) + '</p>' +
      '<div class="foot"><span><span class="price">' + ft(p.price) + '</span>' + old + '</span>' +
      '<button type="button" class="add-btn" data-add="' + p.id + '" aria-label="Add to basket: ' + esc(p.name) + '">Add</button></div></div></article>';
  }
  function tile(name, sub, imgId, href, small, src) {
    return '<a class="tile' + (small ? ' sm' : '') + '" href="' + href + '"><img loading="lazy" src="' + (src || img(imgId)) + '" alt="">' +
      '<div class="tile-bar"><div><p class="tile-name">' + esc(name) + '</p>' + (sub ? '<p class="tile-sub">' + esc(sub) + '</p>' : '') + '</div>' +
      (small ? '' : '<span class="arrow" aria-hidden="true">→</span>') + '</div></a>';
  }
  function toast(msg) {
    let t = $('#toast');
    if (!t) { t = document.createElement('div'); t.id = 'toast'; t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('is-show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => t.classList.remove('is-show'), 2400);
  }

  /* ---------- fejléc, felső sáv ---------- */
  function topbarHTML() {
    const info = townInfo(getTown());
    if (info && info.next) {
      return '<span><strong>' + esc(info.town.name) + ':</strong> next delivery ' + esc(fmtDate(info.next.date)) + '</span>' +
        '<span>Order by ' + esc(fmtCut(info.next.cutoff)) + '</span>' +
        '<span>Minimum order: ' + ft(info.next.min) + ' · no delivery fee</span>';
    }
    return '<span>Our own chilled delivery, Tuesday to Friday</span><span>Order by noon the day before</span><span>Free delivery once you reach the minimum order for your town</span>' +
      '<a href="' + url('szallitas.html') + '">Delivery information</a>';
  }
  // Szerkeszthető értesítősáv a fejléc felett (admin: Bolt adatai → Értesítősáv); a telefonszám hívható
  function noticeHTML() {
    if (!BG.notice) return '';
    const txt = esc(BG.notice).replace(/(?:\+36|06)[ \-/]?\d{1,2}[ \-/]?\d{3}[ \-/]?\d{3,4}/g, (m) => '<a href="tel:' + m.replace(/[^\d+]/g, '').replace(/^06/, '+36') + '">' + m + '</a>');
    return '<div class="notice-bar" role="region" aria-label="Notice"><div class="wrap">' + txt + '</div></div>';
  }
  // Nyelvváltó: ugyanaz az oldal a másik nyelven (a szerver adja a címeket, a szűrő- és azonosító-paraméterek megmaradnak)
  function langHTML() {
    const cfg = window.BG_WP_CFG || {};
    if (!cfg.alt) return '';
    const keep = new URLSearchParams();
    ['kategoria', 'alkalom', 'id', 'v'].forEach((k) => { if (params.get(k)) keep.set(k, params.get(k)); });
    const qs = keep.toString();
    return '<div class="lang-switch">' + [['hu', 'HU', 'Magyar'], ['en', 'EN', 'English']].map(([k, t, full]) =>
      '<a href="' + esc(cfg.alt[k] + (qs ? '?' + qs : '')) + '" hreflang="' + k + '" lang="' + k + '" title="' + full + '" aria-label="' + full + '"' + (cfg.lang === k ? ' aria-current="true"' : '') + '>' + t + '</a>').join('') + '</div>';
  }
  function renderChrome() {
    const nav = document.body.getAttribute('data-nav') || '';
    const navItems = [['termekek', 'Shop', 'termekek.html'], ['cegeknek', 'For business', 'cegeknek.html'], ['ajandek', 'Gift boxes', 'termekek.html?kategoria=ajandek'], ['gazdasag', 'The Mangalica\'s journey', 'a-gazdasag.html'], ['receptek', 'Recipes', 'receptek.html'], ['kapcsolat', 'Contact', 'kapcsolat.html']];
    const navHTML = navItems.map((n) => '<a href="' + url(n[2]) + '"' + (nav === n[0] ? ' aria-current="page"' : '') + '>' + n[1] + '</a>').join('');
    const head = document.createElement('div');
    head.innerHTML =
      '<a class="skip" href="#main">Skip to content</a>' +
      noticeHTML() +
      '<div class="topbar"><div class="wrap" id="topbar">' + topbarHTML() + '</div></div>' +
      '<header class="site-header"><div class="wrap">' +
      '<button class="icon-btn menu-btn" type="button" aria-label="Menu" aria-expanded="false" id="menu-btn">' + ICON.menu + '</button>' +
      '<a class="brand" href="' + url('index.html') + '" aria-label="Bio-Goods Mangalica home page"><img src="' + url('assets/img/site/logo.png') + '" alt="Bio-Goods Mangalica"></a>' +
      '<nav class="mainnav" aria-label="Main menu">' + navHTML + '</nav>' +
      '<div class="header-tools">' + langHTML() +
      '<button class="icon-btn" type="button" aria-label="Search" id="search-btn" aria-expanded="false">' + ICON.search + '</button>' +
      '<a class="icon-btn" href="' + url('fiokom.html') + '" aria-label="My account">' + ICON.user + '</a>' +
      '<button class="cart-btn" type="button" id="cart-btn" aria-label="Open basket">' + ICON.cart + '<span class="label">Basket · </span><span id="cart-sum">' + ft(cartTotal()) + '</span><span class="count" id="cart-count">' + cartCount() + '</span></button>' +
      '</div></div>' +
      '<div class="searchbar" id="searchbar"><div class="wrap"><form action="' + url('termekek.html') + '" role="search"><label class="sr-only" for="hq">Search products</label><input id="hq" name="q" type="search" placeholder="What are you looking for? e.g. neck, sausage, lard"><button class="btn btn-gold btn-sm" type="submit">Search</button></form></div></div>' +
      '<nav class="mobile-nav" id="mobile-nav" aria-label="Mobile menu">' + navHTML + '<a href="' + url('szallitas.html') + '">Delivery</a><a href="' + url('fiokom.html') + '">My account</a>' + langHTML() + '</nav>' +
      '</header>';
    document.body.prepend(head);

    const foot = document.createElement('footer');
    foot.className = 'site-footer';
    foot.innerHTML = '<div class="wrap cols">' +
      '<div class="about"><img src="' + url('assets/img/site/logo.png') + '" alt="Bio-Goods Mangalica" style="width:110px;height:auto"><p>We raise Mangalica pigs, process the meat in Gesztely and deliver it to your door.</p></div>' +
      '<nav aria-label="Products"><p class="h">Products</p>' + BG.categories.map((c) => '<a href="' + url('termekek.html?kategoria=' + c.id) + '">' + esc(c.name) + '</a>').join('') + '</nav>' +
      '<nav aria-label="Shopping"><p class="h">Shopping</p><a href="' + url('szallitas.html') + '">Delivery areas</a><a href="' + url('fizetes.html') + '">Payment methods</a><a href="' + url('gyik.html') + '">FAQ</a><a href="' + url('cegeknek.html') + '">For business</a><a href="' + url('ceges-ajandek.html') + '">Corporate gifts</a><a href="' + url('aszf.html') + '">Terms and conditions</a><a href="' + url('adatkezeles.html') + '">Privacy notice</a><a href="' + url('sutik.html') + '">Cookie notice</a><a href="#" data-cookie-settings>Cookie settings</a><a href="' + url('elallas.html') + '">Withdraw from contract</a></nav>' +
      '<nav aria-label="Bio-Goods"><p class="h">Bio-Goods</p><a href="' + url('a-gazdasag.html') + '">The Mangalica\'s journey</a><a href="' + url('dijaink.html') + '">Our awards</a><a href="' + url('receptek.html') + '">Recipes</a><a href="' + url('kapcsolat.html') + '">Contact</a></nav>' +
      '<div><p class="h">Contact</p><span>3715 Gesztely, Aradi u. 22.</span><a href="tel:+36709470077">+36 70 947 0077</a><a href="mailto:mangalica@bio-goods.hu">mangalica@bio-goods.hu</a>' +
      '<div class="social"><a href="https://www.facebook.com/biogoodsmangalica/" aria-label="Facebook" rel="noopener" target="_blank">' + ICON.fb + '</a><a href="https://www.instagram.com/mangalicatermekek/" aria-label="Instagram" rel="noopener" target="_blank">' + ICON.ig + '</a></div></div>' +
      '</div><div class="wrap sp-logo"><a href="https://simplepay.hu/vasarlo-aszf/" target="_blank" rel="noopener" title="SimplePay customer information"><img src="' + url('assets/img/simplepay-kartyalogok.png') + '" width="360" height="48" alt="SimplePay online payment – Mastercard, Maestro, Visa" loading="lazy"></a></div>' +
      '<div class="wrap bottom"><span>Online bank card (<a href="https://simplepay.hu/vasarlo-aszf/" target="_blank" rel="noopener">SimplePay</a>) · cash to the driver · pay on collection in Gesztely</span>' +
      (window.BG_WP ? '<span>© 2026 Selyemgubó Szociális Szövetkezet · Made by <a href="https://stratosweb.hu/" target="_blank" rel="noopener">Stratos Webdesign</a></span></div>'
        : '<span><span class="demo-badge">DEMO</span> Some data are sample values · <a href="' + url('admin/index.html') + '">Admin (demo)</a> · © 2026 Selyemgubó Szociális Szövetkezet · Made by Stratos Webdesign</span></div>');
    document.body.appendChild(foot);

    // mini-kosár fiók
    const dr = document.createElement('div');
    dr.innerHTML = '<div class="overlay" id="overlay"></div>' +
      '<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" aria-hidden="true">' +
      '<div class="drawer-head"><h2 id="drawer-title">Basket</h2><button class="icon-btn" type="button" id="drawer-close" aria-label="Close" style="color:var(--ink)">' + ICON.close + '</button></div>' +
      '<div class="drawer-body" id="drawer-body"></div><div class="drawer-foot" id="drawer-foot"></div></aside>' +
      '<div class="mcartbar" id="mcartbar" hidden></div>';
    document.body.appendChild(dr);

    $('#cart-btn').addEventListener('click', openDrawer);
    $('#overlay').addEventListener('click', closeDrawer);
    $('#drawer-close').addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDrawer(); });
    $('#search-btn').addEventListener('click', () => {
      const sb = $('#searchbar');
      const open = sb.classList.toggle('is-open');
      $('#search-btn').setAttribute('aria-expanded', String(open));
      if (open) $('#hq').focus();
    });
    $('#menu-btn').addEventListener('click', () => {
      const m = $('#mobile-nav');
      const open = m.classList.toggle('is-open');
      $('#menu-btn').setAttribute('aria-expanded', String(open));
    });

    if (!getConsent()) renderCookie(false);
    updateChrome();
  }

  /* ---------- sütihozzájárulás (kategóriánként; a választás 12 hónapig él) ---------- */
  const CONSENT_DAYS = 365;
  function getConsent() {
    const c = store.get('bg_cookie', null);
    if (!c || !c.at || Date.now() - c.at > CONSENT_DAYS * 864e5) return null;
    // régi formátum: { choice: 'all' | 'necessary' }
    if (c.v !== 2) return { v: 2, stat: c.choice === 'all', mkt: c.choice === 'all', at: c.at };
    return c;
  }
  window.BG_CONSENT = { get: getConsent, open: () => renderCookie(true) };

  function saveConsent(stat, mkt) {
    const prev = getConsent();
    const c = { v: 2, stat: !!stat, mkt: !!mkt, choice: stat && mkt ? 'all' : (!stat && !mkt ? 'necessary' : 'custom'), at: Date.now() };
    store.set('bg_cookie', c);
    document.dispatchEvent(new CustomEvent('bg:consent', { detail: c }));
    // visszavonásnál a már betöltött mérőkódokat csak újratöltés állítja le biztosan
    if (prev && ((prev.stat && !c.stat) || (prev.mkt && !c.mkt))) {
      ['_ga', '_gid', '_gcl_au', '_fbp', '_fbc'].forEach((n) => {
        document.cookie = n + '=; Max-Age=0; path=/';
        document.cookie = n + '=; Max-Age=0; path=/; domain=.' + location.hostname.replace(/^www\./, '');
      });
      document.cookie.split(';').map((x) => x.trim().split('=')[0]).filter((n) => /^_ga_/.test(n)).forEach((n) => {
        document.cookie = n + '=; Max-Age=0; path=/';
        document.cookie = n + '=; Max-Age=0; path=/; domain=.' + location.hostname.replace(/^www\./, '');
      });
      location.reload();
    }
  }

  function renderCookie(settings) {
    const old = $('.cookie');
    if (old) old.remove();
    const cur = getConsent() || { stat: false, mkt: false };
    const c = document.createElement('div');
    c.className = 'cookie';
    c.setAttribute('role', 'dialog');
    c.setAttribute('aria-label', 'Cookie settings');
    const info = url('sutik.html');
    c.innerHTML = '<div class="txt"><p class="t">We use cookies</p><p>Cookies needed for the site to work are always active. We use statistics and marketing cookies only with your consent. You can change your choice at any time with the “Cookie settings” link at the bottom of the page. <a href="' + info + '">Cookie notice</a></p>' +
      '<div class="cookie-opts"' + (settings ? '' : ' hidden') + '>' +
      '<label class="check"><input type="checkbox" checked disabled><span><strong>Necessary</strong> – basket, sign-in, checkout, remembering your cookie choice. Always active.</span></label>' +
      '<label class="check"><input type="checkbox" name="stat"' + (cur.stat ? ' checked' : '') + '><span><strong>Statistics</strong> – visitor statistics (Google Analytics).</span></label>' +
      '<label class="check"><input type="checkbox" name="mkt"' + (cur.mkt ? ' checked' : '') + '><span><strong>Marketing</strong> – ad measurement and remarketing (Google Ads, Meta).</span></label>' +
      '</div></div>' +
      '<div class="row"><button class="btn btn-ghost btn-sm" data-c="necessary" type="button">Reject</button>' +
      '<button class="btn btn-ghost btn-sm" data-c="' + (settings ? 'save' : 'settings') + '" type="button">' + (settings ? 'Save choice' : 'Settings') + '</button>' +
      '<button class="btn btn-gold btn-sm" data-c="all" type="button">Accept all</button></div>';
    document.body.appendChild(c);
    c.addEventListener('click', (e) => {
      const b = e.target.closest('[data-c]');
      if (!b) return;
      const a = b.getAttribute('data-c');
      if (a === 'settings') {
        $('.cookie-opts', c).hidden = false;
        b.setAttribute('data-c', 'save');
        b.textContent = 'Save choice';
        return;
      }
      if (a === 'all') saveConsent(true, true);
      else if (a === 'necessary') saveConsent(false, false);
      else saveConsent($('input[name=stat]', c).checked, $('input[name=mkt]', c).checked);
      c.remove();
    });
  }
  document.addEventListener('click', (e) => {
    const a = e.target.closest && e.target.closest('[data-cookie-settings]');
    if (!a) return;
    e.preventDefault();
    renderCookie(true);
  });

  function minState() {
    const c = getCart();
    const total = cartTotal(c);
    const info = townInfo(getTown(), total);
    const opt = c.some(needsOpt);
    if (!info) return { total, info: null, missing: null, pct: 0, opt };
    const missing = Math.max(0, info.min - total);
    return { total, info, missing, pct: Math.min(100, Math.round(total / info.min * 100)), opt };
  }

  function updateChrome() {
    const c = getCart();
    if ($('#cart-sum')) $('#cart-sum').textContent = ft(cartTotal(c));
    if ($('#cart-count')) $('#cart-count').textContent = cartCount(c);
    if ($('#topbar')) $('#topbar').innerHTML = topbarHTML();
    renderDrawer();
    renderCartBar();
  }

  function minbarHTML(compact) {
    const s = minState();
    if (!s.info) {
      return '<div class="minbar"><div class="head"><span><strong>Where should we deliver?</strong> The minimum order and the delivery day depend on your town.</span></div>' +
        '<div data-town-check="inline"></div></div>';
    }
    const t = s.info;
    const head = '<div class="head"><span><strong>' + esc(t.town.name) + '</strong> · minimum ' + esc(minText(t.town)) + (t.next ? ' · delivery: ' + esc(fmtDate(t.next.date)) : '') + '</span>' +
      '<button type="button" class="link" data-change-town>Change town</button></div>';
    const bar = '<div class="progress" role="progressbar" aria-label="Minimum order" aria-valuemin="0" aria-valuemax="' + t.min + '" aria-valuenow="' + Math.min(s.total, t.min) + '"><span style="width:' + s.pct + '%"></span></div>';
    const msg = s.missing > 0
      ? '<p class="msg">Add <strong>' + ft(s.missing) + '</strong> more to order. There is no delivery fee.</p>'
      : '<p class="msg"><strong>You have reached the minimum!</strong> ' + ((() => { const d = dayChoice(t.town, s.total); return d.sel ? (store.get('bg_day', null) === ymd(d.sel.date) ? 'Your delivery: ' : 'First available delivery: ') + esc(fmtDate(d.sel.date)) : 'There is no delivery fee.'; })()) + '</p>';
    return '<div class="minbar">' + (compact ? '' : head) + bar + msg + (compact ? head : '') + '</div>';
  }

  function renderDrawer() {
    const body = $('#drawer-body');
    if (!body) return;
    const c = getCart();
    if (!c.length) {
      body.innerHTML = '<div class="empty"><p><strong>Your basket is empty.</strong></p><p class="muted" style="margin-top:6px">Have a look at our products.</p><a class="btn btn-dark btn-sm" style="margin-top:14px" href="' + url('termekek.html') + '">Products</a></div>';
      $('#drawer-foot').innerHTML = '';
      return;
    }
    const note = renderDrawer.added ? '<div class="added-note" role="status">✓ Added to your basket: ' + esc(renderDrawer.added) + '</div>' : '';
    renderDrawer.added = null;
    const recs = cartComplements(3);
    body.innerHTML = note + minbarHTML() + c.map((i) => {
      const p = P[i.id];
      return '<div class="mini-item"><img src="' + ppic(p) + '" alt=""><div class="n"><strong>' + esc(p.name) + '</strong><br><span class="muted">' + esc(lineDesc(i)) + '</span>' + optPickHTML(i) + '</div>' +
        '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px"><span class="price" style="font-size:17px">' + ft(linePrice(i)) + '</span>' +
        qtyHTML(i.id, i.qty, true, i.g) + '</div></div>';
    }).join('') + (recs.length ? '<div class="recs"><p class="h">Goes well with it</p>' + recs.map(recRow).join('') + '</div>' : '');
    const s = minState();
    const can = s.info && s.missing === 0 && !s.opt;
    $('#drawer-foot').innerHTML = '<div class="row" style="justify-content:space-between"><span>Subtotal</span><strong>' + ft(s.total) + '</strong></div>' +
      (s.opt ? '<p class="opt-err" role="alert">Please choose how you would like the marked products.</p>' : '') +
      (can ? '<a class="btn btn-gold btn-block" href="' + url('penztar.html') + '">Go to checkout · ' + ft(s.total) + '</a>'
        : '<button class="btn btn-block" disabled>' + (!s.info ? 'Enter your postcode first' : s.opt ? 'Please choose the cut first' : ft(s.missing) + ' more to reach the minimum') + '</button>' +
          '<a class="btn btn-outline btn-block btn-sm" href="' + url('penztar.html?atvetel=gesztely') + '">Collect in Gesztely (no minimum)</a>') +
      '<a class="btn btn-outline btn-block btn-sm" href="' + url('kosar.html') + '">View basket</a>';
    bindTownChecks(body);
  }
  function openDrawer(addedName) {
    renderDrawer.added = typeof addedName === 'string' ? addedName : null;
    renderDrawer();
    $('#drawer').classList.add('is-open');
    $('#drawer').setAttribute('aria-hidden', 'false');
    $('#overlay').classList.add('is-open');
    setTimeout(() => $('#drawer-close').focus(), 50);
  }
  function closeDrawer() {
    const d = $('#drawer');
    if (!d || !d.classList.contains('is-open')) return;
    d.classList.remove('is-open');
    d.setAttribute('aria-hidden', 'true');
    $('#overlay').classList.remove('is-open');
  }

  function renderCartBar() {
    const bar = $('#mcartbar');
    if (!bar) return;
    const c = getCart();
    if (!c.length || PAGE === 'cart' || PAGE === 'checkout' || PAGE === 'thanks') { bar.hidden = true; document.body.classList.remove('has-cartbar'); return; }
    const s = minState();
    bar.hidden = false;
    document.body.classList.add('has-cartbar');
    const line2 = !s.info ? 'Choose your town to see the minimum' : (s.missing > 0 ? ft(s.missing) + ' more to reach the minimum (' + esc(s.info.town.name) + ')' : 'Minimum reached, free delivery');
    bar.innerHTML = '<div class="row"><div class="txt">' + pl(cartCount(c), 'item') + ' · <strong>' + ft(s.total) + '</strong><br>' + line2 + '</div>' +
      '<button class="btn btn-gold btn-sm" type="button" data-open-drawer>Basket</button></div>' +
      (s.info ? '<div class="progress" aria-hidden="true"><span style="width:' + s.pct + '%"></span></div>' : '');
  }

  function qtyHTML(id, qty, small, g) {
    if (isW(P[id])) {
      const dkg = String(g || defG(P[id]));
      return '<div class="qty qty-w' + (small ? ' sm' : '') + '"><button type="button" data-w-dec="' + id + '" aria-label="50 g less">−</button>' +
        '<label class="sr-only" for="w-' + (small ? 'd-' : '') + id + '">Quantity in grams</label><input id="w-' + (small ? 'd-' : '') + id + '" inputmode="decimal" value="' + dkg + '" data-w-input="' + id + '"><span class="u">g</span>' +
        '<button type="button" data-w-inc="' + id + '" aria-label="50 g more">+</button></div>';
    }
    return '<div class="qty' + (small ? ' sm' : '') + '"><button type="button" data-qty-dec="' + id + '" aria-label="Less">−</button>' +
      '<label class="sr-only" for="q-' + (small ? 'd-' : '') + id + '">Quantity</label><input id="q-' + (small ? 'd-' : '') + id + '" inputmode="numeric" value="' + qty + '" data-qty-input="' + id + '">' +
      '<button type="button" data-qty-inc="' + id + '" aria-label="More">+</button></div>';
  }

  /* ---------- település-ellenőrző widget ---------- */
  function townCheckHTML(mode) {
    const dark = mode !== 'light' && mode !== 'inline';
    const uid = 'tc' + Math.random().toString(36).slice(2, 7);
    return '<form class="' + (dark ? 'town-check' : 'stack') + '" data-tc-form autocomplete="off" style="' + (dark ? '' : 'gap:10px') + '">' +
      (mode === 'inline' ? '' : '<label class="title' + (dark ? '' : ' display') + '" for="' + uid + '" style="' + (dark ? '' : 'font-size:20px') + '">Do we deliver to you?</label>') +
      (mode === 'inline' ? '<label class="sr-only" for="' + uid + '">Postcode or town</label>' : '') +
      '<div class="row suggest"><input id="' + uid + '" class="input" type="text" placeholder="Postcode or town" aria-autocomplete="list" aria-controls="' + uid + '-l" style="flex:1 1 200px;min-width:0' + (dark ? '' : ';background:#fff;color:var(--ink)') + '">' +
      '<button type="submit" class="' + (dark ? '' : 'btn btn-gold btn-sm') + '">Check</button>' +
      '<ul class="suggest-list" id="' + uid + '-l" role="listbox" hidden></ul></div>' +
      '<div class="town-result" data-tc-result aria-live="polite" ' + (dark ? '' : 'style="border-color:var(--ink-3)"') + '></div></form>';
  }
  function townResultHTML(t) {
    const i = townInfo(t);
    if (!i) return '';
    return '<span><strong>' + esc(t.name) + '</strong> – we deliver · ' + esc(runsText(t)) + '</span>' +
      '<span>Next delivery: <strong>' + (i.next ? esc(fmtDate(i.next.date)) : 'not announced at the moment') + '</strong></span>' +
      (i.next ? '<span>Order by: ' + esc(fmtCut(i.next.cutoff)) + '</span>' : '') +
      '<span>Minimum: <strong>' + esc(minText(t)) + '</strong></span>';
  }
  function bindTownChecks(root) {
    $$('[data-town-check]', root).forEach((el) => {
      if (el.getAttribute('data-bound')) return;
      el.setAttribute('data-bound', '1');
      el.innerHTML = townCheckHTML(el.getAttribute('data-town-check'));
      const form = $('[data-tc-form]', el);
      const input = $('input', form);
      const list = $('.suggest-list', form);
      const res = $('[data-tc-result]', form);
      const cur = getTown();
      if (cur) { input.value = cur.name; res.innerHTML = townResultHTML(cur); } else res.style.display = 'none';
      let items = [];
      let active = -1;
      const choose = (t) => {
        input.value = t.name;
        list.hidden = true;
        res.style.display = '';
        res.classList.remove('no');
        res.innerHTML = townResultHTML(t);
        setTown(t.name);
      };
      const draw = () => {
        items = findTowns(input.value).slice(0, 8);
        if (!input.value.trim() || !items.length) { list.hidden = true; return; }
        list.innerHTML = items.map((t, ix) => '<li><button type="button" role="option" data-ix="' + ix + '" class="' + (ix === active ? 'is-active' : '') + '"><span>' + esc(t.name) + '</span><small>' + esc(runsText(t)) + '</small></button></li>').join('');
        list.hidden = false;
      };
      // gépelés közben az előző település eredménye eltűnik, hogy ne keveredjen a listában látható településsel
      input.addEventListener('input', () => { active = -1; res.style.display = 'none'; draw(); });
      input.addEventListener('keydown', (e) => {
        if (list.hidden) return;
        if (e.key === 'ArrowDown') { active = Math.min(items.length - 1, active + 1); draw(); e.preventDefault(); }
        if (e.key === 'ArrowUp') { active = Math.max(0, active - 1); draw(); e.preventDefault(); }
        if (e.key === 'Escape') list.hidden = true;
      });
      list.addEventListener('click', (e) => { const b = e.target.closest('[data-ix]'); if (b) choose(items[+b.getAttribute('data-ix')]); });
      const outside = (e) => { if (!form.isConnected) { document.removeEventListener('click', outside); return; } if (!form.contains(e.target)) list.hidden = true; };
      document.addEventListener('click', outside);
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const found = active >= 0 ? items[active] : findTowns(input.value)[0];
        if (found) { choose(found); return; }
        list.hidden = true;
        res.style.display = '';
        res.classList.add('no');
        res.innerHTML = '<span>We do not deliver to this town at the moment. <a href="' + url('kapcsolat.html') + '" style="color:inherit;font-weight:700">Write to us</a>and we will let you know if we start delivering there.</span>';
      });
    });
  }

  /* ---------- globális eseménykezelők ---------- */
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add]');
    if (add) {
      const id = add.getAttribute('data-add');
      const qInput = add.getAttribute('data-qty-from') ? $(add.getAttribute('data-qty-from')) : null;
      const q = qInput ? Math.max(1, parseInt(qInput.value, 10) || 1) : 1;
      const optEl = add.getAttribute('data-opt-from') ? document.querySelector(add.getAttribute('data-opt-from') + ' input:checked') : null;
      if (optsOf(P[id]) && !optEl) {
        const box = add.getAttribute('data-opt-from') ? $(add.getAttribute('data-opt-from')) : null;
        if (box) { // termékoldal: jelezzük, mit kell választani
          box.classList.add('is-missing');
          const er = $('.opt-err', box); if (er) er.hidden = false;
          box.scrollIntoView({ behavior: 'smooth', block: 'center' });
          const first = $('input', box); if (first) first.focus({ preventScroll: true });
        } else { // kártyáról: a termékoldalon lehet választani
          location.href = url('termek.html?id=' + id);
        }
        return;
      }
      const wInput = add.getAttribute('data-w-from') ? $(add.getAttribute('data-w-from')) : null;
      const g = isW(P[id]) ? (wInput ? gClamp(P[id], parseFloat(wInput.value)) : defG(P[id])) : 0;
      addToCart(id, q, optEl ? optEl.value : null, g || undefined);
      const old = add.innerHTML;
      add.classList.add('is-added');
      if (add.classList.contains('plus')) add.textContent = '✓';
      else if (!add.classList.contains('add-btn')) add.textContent = '✓ In basket';
      setTimeout(() => { add.classList.remove('is-added'); add.innerHTML = old; }, 1400);
      const what = P[id].name + (g ? ' · ' + gLabel(g) : (q > 1 ? ' × ' + q : ''));
      if (add.hasAttribute('data-open-after')) openDrawer(what);
      else toast('Added to your basket: ' + what);
      return;
    }
    const sd = e.target.closest('[data-set-day]');
    if (sd) {
      store.set('bg_day', sd.getAttribute('data-set-day'));
      document.dispatchEvent(new CustomEvent('bg:cart'));
      return;
    }
    const so = e.target.closest('[data-set-opt]');
    if (so) {
      const c = getCart();
      c.forEach((i) => { if (i.id === so.getAttribute('data-set-opt')) i.opt = so.getAttribute('data-opt-val'); });
      saveCart(c);
      return;
    }
    const sw = e.target.closest('[data-swap]');
    if (sw) {
      const [from, to] = sw.getAttribute('data-swap').split('>');
      setQty(from, 0);
      addToCart(to, 1);
      toast('Replaced with: ' + P[to].name);
      return;
    }
    const addMany = e.target.closest('[data-add-many]');
    if (addMany) {
      const list = JSON.parse(addMany.getAttribute('data-add-many'));
      list.forEach(([id, q]) => addToCart(id, q));
      toast(pl(list.length, 'product') + ' added to your basket');
      openDrawer();
      return;
    }
    const wInc = e.target.closest('[data-w-inc]');
    const wDec = e.target.closest('[data-w-dec]');
    if (wInc || wDec) {
      const id = (wInc || wDec).getAttribute(wInc ? 'data-w-inc' : 'data-w-dec');
      const local = (wInc || wDec).closest('[data-local-qty]');
      const p = P[local ? local.getAttribute('data-local-qty') : id];
      if (local) {
        const inp = $('input', local);
        const cur = gClamp(p, parseFloat(inp.value));
        inp.value = String(gClamp(p, cur + (wInc ? W_STEP : -W_STEP)));
        inp.dispatchEvent(new Event('change', { bubbles: true }));
        return;
      }
      const it = getCart().find((i) => i.id === id);
      const cur = it ? it.g || defG(p) : 0;
      setG(id, wDec && cur <= (p.w || 100) ? 0 : cur + (wInc ? W_STEP : -W_STEP));
      return;
    }
    const inc = e.target.closest('[data-qty-inc]');
    const dec = e.target.closest('[data-qty-dec]');
    if (inc || dec) {
      const id = (inc || dec).getAttribute(inc ? 'data-qty-inc' : 'data-qty-dec');
      const local = (inc || dec).closest('[data-local-qty]');
      if (local) { // termékoldal: csak a mezőt állítja
        const inp = $('input', local);
        inp.value = Math.max(1, Math.min(99, (parseInt(inp.value, 10) || 1) + (inc ? 1 : -1)));
        inp.dispatchEvent(new Event('change', { bubbles: true }));
        return;
      }
      const it = getCart().find((i) => i.id === id);
      setQty(id, (it ? it.qty : 0) + (inc ? 1 : -1));
      return;
    }
    const rm = e.target.closest('[data-remove]');
    if (rm) { setQty(rm.getAttribute('data-remove'), 0); toast('Removed from your basket'); return; }
    if (e.target.closest('[data-open-drawer]')) { openDrawer(); return; }
    if (e.target.closest('[data-change-town]')) { e.preventDefault(); store.del('bg_town'); document.dispatchEvent(new CustomEvent('bg:town')); return; }
  });
  document.addEventListener('change', (e) => {
    if (e.target.name === 'pdp-opt') { const b = $('#pdp-opt'); if (b) b.classList.remove('is-missing'); const er = $('#pdp-opt-err'); if (er) er.hidden = true; }
    const inp = e.target.closest('[data-qty-input]');
    if (inp && !inp.closest('[data-local-qty]')) setQty(inp.getAttribute('data-qty-input'), parseInt(inp.value, 10) || 0);
    const wi = e.target.closest('[data-w-input]');
    if (wi && !wi.closest('[data-local-qty]')) { const v = parseFloat(wi.value); setG(wi.getAttribute('data-w-input'), v > 0 ? v : 0); }
  });
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches('[data-contact-form]')) { e.preventDefault(); sendContact(f); return; }
    if (f.matches('[data-demo-form]')) {
      e.preventDefault();
      if (!f.checkValidity()) { f.reportValidity(); return; }
      toast(f.getAttribute('data-demo-form') || 'Thank you! (Demo: the form does not send e-mail.)');
      f.reset();
    }
  });
  document.addEventListener('bg:cart', () => { updateChrome(); if (pageRerender) pageRerender(); });
  document.addEventListener('bg:town', () => { updateChrome(); $$('[data-town-check]').forEach((el) => el.removeAttribute('data-bound')); bindTownChecks(document); if (pageRerender) pageRerender(); });

  // Kapcsolat és céges ajánlatkérés: a szerver e-mailben továbbítja (bg-core/includes/contact.php).
  // Sikert csak akkor írunk ki, ha a levél tényleg elment.
  function sendContact(f) {
    if (!f.checkValidity()) { f.reportValidity(); return; }
    const cfg = window.BG_WP_CFG;
    const out = $('[data-form-msg]', f);
    const btn = $('button[type="submit"]', f);
    const say = (t, ok) => { out.textContent = t; out.classList.toggle('ok', ok); out.classList.toggle('err', !ok); };
    const FAIL = 'We could not send your message. Please call +36 70 947 0077 or write to mangalica@bio-goods.hu.';
    if (!cfg || !cfg.ajax) { say('The form does not send e-mail in the demo.', false); return; }
    const body = new FormData(f);
    body.append('action', 'bg_contact');
    body.append('form', f.getAttribute('data-contact-form'));
    btn.disabled = true;
    say('Sending…', true);
    fetch(cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((j) => {
        const m = j && j.data && j.data.message;
        if (j && j.success) { f.reset(); say(m || 'Thank you, we have received your message.', true); } else say(m || FAIL, false);
      })
      .catch(() => say(FAIL, false))
      .finally(() => { btn.disabled = false; });
  }

  let pageRerender = null;

  /* ================= oldalak ================= */
  const pages = {};

  pages.home = function () {
    const fill = (sel, html) => { const el = $(sel); if (el) el.innerHTML = html; };
    fill('#home-cats', BG.categories.map((c) => tile(c.name, c.sub, c.img, url('termekek.html?kategoria=' + c.id), false, c.hero ? catImg(c.id, 'kicsi') : null)).join(''));
    fill('#home-occ', BG.occasions.map((o) => '<a class="chip" href="' + url('termekek.html?alkalom=' + o.id) + '">' + esc(o.name) + '</a>').join(''));
    fill('#home-featured', BG.featured.map((id) => productCard(P[id])).join(''));
    fill('#home-gifts', ['ajandekdoboz-10', 'hagyomany-izei', 'mangalica-orokseg', 'ajandekdoboz-nagy'].filter((id) => P[id]).slice(0, 3).map((id) => {
      const p = P[id];
      return '<a class="card-dark" href="' + url('termek.html?id=' + id) + '" style="padding:0;overflow:hidden;text-decoration:none;color:var(--cream);border:1px solid var(--ink-3);background:var(--ink-2)">' +
        '<img loading="lazy" src="' + ppic(p) + '" alt="' + esc(p.name) + '" style="width:100%;aspect-ratio:1/1;object-fit:cover;background:#fff">' +
        '<div style="padding:14px 16px 18px;display:flex;flex-direction:column;gap:4px"><strong>' + esc(p.name) + '</strong><span class="price" style="font-size:22px;color:var(--gold)">' + ft(p.price) + '</span></div></a>';
    }).join(''));
    fill('#home-awards', awardsHTML());
    fill('#home-reviews', reviewsHTML());
  };

  function routeCards() {
    return BG.areas.map((z) => {
      const towns = BG.towns.filter((t) => t.zone === z.id);
      if (!towns.length) return '';
      return '<div class="card route-card"><p class="display" style="font-size:24px;font-weight:500">' + esc(z.name) + '</p>' +
        '<p class="muted" style="font-size:15px">' + esc(towns.slice(0, 6).map((t) => t.name).join(', ')) + (towns.length > 6 ? ' and ' + (towns.length - 6) + ' more' : '') + '</p>' +
        '<div class="foot"><span>Delivery day: <strong>' + esc(areaDays(z.id)) + '</strong></span><span>Minimum: <strong>from ' + ft(Math.min.apply(null, towns.map((t) => t.min))) + '</strong></span></div></div>';
    }).join('');
  }
  function areaDays(zoneId) {
    const runs = [].concat.apply([], BG.towns.filter((t) => t.zone === zoneId).map((t) => t.runs));
    const once = Array.from(new Set(runs.filter((r) => r.date).map((r) => r.date))).sort().map((d) => fmtDate(parseYmd(d)) + ' (one-off)');
    const days = Array.from(new Set(runs.filter((r) => !r.date).map((r) => r.day))).sort().map((d) => DAYNAMES[d]);
    return days.concat(once).join(', ');
  }
  function reviewsHTML() {
    return BG.reviews.map((r) => '<figure class="review"><span class="stars" role="img" aria-label="5 out of 5 stars">★★★★★</span><blockquote>' + esc(r.text) + '</blockquote><figcaption>' + esc(r.name) + ' · Google</figcaption></figure>').join('');
  }
  function recipeCard(r) {
    return '<a class="rcard" href="' + url('recept.html?id=' + r.id) + '"><div style="position:relative"><img loading="lazy" src="' + (r.pic ? recipePic(r.pic) : img(r.img)) + '" alt="">' +
      (r.video ? '<span class="tag gold" style="position:absolute;top:12px;left:12px">▶ Video</span>' : '') + '</div>' +
      '<span class="meta">' + esc(r.meta) + '</span><span class="t">' + esc(r.title) + '</span></a>';
  }

  const awardsHTML = () => (BG.awards || []).map((a) => {
    const p = P[a.id];
    if (!p) return '';
    return '<a class="award" href="' + url('termek.html?id=' + a.id) + '"><img loading="lazy" src="' + ppic(p) + '" alt="">' +
      '<span class="stack" style="gap:2px"><strong>' + esc(a.name) + '</strong><span>' + esc(a.award) + '</span></span></a>';
  }).join('');
  const recipePic = (n) => BASE + 'assets/img/foto/recept/' + n + '.jpg';

  /* ---------- terméklista: kategória / alkalom / keresés ---------- */
  pages.list = function () {
    const cat = params.get('kategoria') || document.body.getAttribute('data-cat');
    const occ = params.get('alkalom');
    const q = params.get('q') || '';
    const head = $('#list-head');
    let base = BG.products.slice();
    let title = 'All products';
    let intro = 'The full range: ' + BG.products.length + ' Mangalica products from our small plant in Gesztely.';
    let crumb = 'Products';
    if (cat && CAT[cat]) { base = base.filter((p) => p.cat === cat); title = CAT[cat].name; intro = CAT[cat].intro; crumb = CAT[cat].name; }
    if (occ && OCC[occ]) { base = base.filter((p) => p.occ.includes(occ)); title = OCC[occ].name; intro = OCC[occ].intro; crumb = OCC[occ].name; }
    if (q) {
      const n = norm(q);
      base = base.filter((p) => norm(p.name + ' ' + (p.hu || '') + ' ' + (p.ingr || '') + ' ' + CAT[p.cat].name).includes(n));
      title = pl(base.length, 'result') + ' for “' + q + '”';
      intro = '';
      crumb = 'Search';
    }
    document.title = (q ? 'Search: ' + q : title) + ' – Bio-Goods Mangalica';

    const crumbsHTML = '<nav class="crumbs" aria-label="Breadcrumb"><a href="' + url('index.html') + '">Home</a><span aria-hidden="true">/</span>' +
      (cat ? '<a href="' + url('termekek.html') + '">Products</a><span aria-hidden="true">/</span>' : '') + '<span aria-current="page">' + esc(crumb) + '</span></nav>';
    const heroId = !q && !occ ? (cat && CAT[cat] && CAT[cat].hero ? cat : (!cat ? 'osszes' : null)) : null;
    if (heroId) {
      const c = CAT[cat] || {};
      const count = base.length;
      // Fekvő kategóriakép: a bal harmad sötét és nyugodt a feliratnak (fotós brief, 2026-11-10)
      head.innerHTML = '<section class="cat-hero"><div class="cat-hero-media"><picture><source media="(max-width: 760px)" srcset="' + catImg(heroId, 'allo') + '"><img src="' + catImg(heroId) + '" alt="' + esc(c.heroAlt || 'A selection of Mangalica products') + '" fetchpriority="high"></picture></div>' +
        '<div class="wrap cat-hero-in"><div class="cat-hero-text">' + crumbsHTML +
        '<h1>' + esc(title) + '</h1>' + (intro ? '<p class="lead">' + esc(intro) + '</p>' : '') +
        '<p class="cat-hero-count">' + pl(count, 'product') + (c.sub ? ' · ' + esc(c.sub) : '') + '</p>' +
        '<div data-town-check="dark" class="cat-hero-town"></div></div>' +
        (c.hero ? '<figure class="cat-hero-detail"><img src="' + catImg(heroId, 'reszlet') + '" alt="' + esc(c.detailAlt || '') + '" loading="lazy"><figcaption>Close-up: ' + esc(c.detailAlt || '') + '</figcaption></figure>' : '') +
        '</div></section>';
      headerOver(head.querySelector('.cat-hero'));
    } else if (occ && OCC[occ]) {
      head.innerHTML = '<section class="dark-head"><img class="bg" src="' + (OCC[occ].hero ? BASE + 'assets/img/foto/oldal/' + OCC[occ].hero + '.jpg' : img(OCC[occ].img)) + '" alt=""><div class="wrap">' +
        '<nav class="crumbs" aria-label="Breadcrumb"><a href="' + url('index.html') + '">Home</a><span aria-hidden="true">/</span><span>Occasions</span><span aria-hidden="true">/</span><span aria-current="page" style="color:var(--cream)">' + esc(crumb) + '</span></nav>' +
        '<h1>' + esc(title) + '</h1><p class="lead" style="color:#E8E0D2">' + esc(intro) + '</p></div></section>' + (occ === 'kerti-parti' ? bundleHTML() : '');
    } else {
      head.innerHTML = '<div class="wrap page-head"><nav class="crumbs" aria-label="Breadcrumb"><a href="' + url('index.html') + '">Home</a><span aria-hidden="true">/</span>' +
        (cat ? '<a href="' + url('termekek.html') + '">Products</a><span aria-hidden="true">/</span>' : '') + '<span aria-current="page">' + esc(crumb) + '</span></nav>' +
        '<div class="row" style="justify-content:space-between;align-items:flex-end;margin-top:16px;gap:20px"><div style="max-width:760px"><h1 style="margin:0">' + esc(title) + '</h1>' + (intro ? '<p class="lead" style="margin-top:12px">' + esc(intro) + '</p>' : '') + '</div>' +
        '<div data-town-check="light" style="flex:0 1 420px"></div></div>' +
        (q ? '<form role="search" class="row" style="margin-top:20px;max-width:640px" action="termekek.html"><label class="sr-only" for="lq">Search</label><input id="lq" class="input" name="q" type="search" value="' + esc(q) + '" style="flex:1;height:56px;border-radius:28px;padding:0 22px;border:1.5px solid var(--ink)"><button class="btn btn-dark" type="submit">Search</button></form>' : '') +
        '</div>';
    }
    // kategória-chipek
    $('#list-chips').innerHTML = '<a class="chip' + (!cat && !occ ? ' is-active' : '') + '" href="' + url('termekek.html') + '">All</a>' +
      BG.categories.map((c) => '<a class="chip' + (c.id === cat ? ' is-active' : '') + '" href="' + url('termekek.html?kategoria=' + c.id) + '"' + (c.id === cat ? ' aria-current="page"' : '') + '>' + esc(c.name) + '</a>').join('') +
      BG.occasions.map((o) => '<a class="chip' + (o.id === occ ? ' is-active' : '') + '" href="' + url('termekek.html?alkalom=' + o.id) + '"' + (o.id === occ ? ' aria-current="page"' : '') + '>' + esc(o.name) + '</a>').join('');

    // szűrők
    const maxPrice = Math.ceil(Math.max.apply(null, base.map((p) => p.price).concat([1000])) / 100) * 100;
    const occOpts = BG.occasions.filter((o) => o.id !== occ && base.some((p) => p.occ.includes(o.id)));
    $('#filters').innerHTML =
      (occOpts.length ? '<fieldset class="filter-group"><legend>Occasion</legend>' + occOpts.map((o) => '<label><input type="checkbox" name="occ" value="' + o.id + '">' + esc(o.name) + '</label>').join('') + '</fieldset>' : '') +
      '<fieldset class="filter-group"><legend>Pack size</legend><label><input type="checkbox" name="size" value="s">Under 500 g</label><label><input type="checkbox" name="size" value="m">500 g to under 1 kg</label><label><input type="checkbox" name="size" value="l">1 kg and over</label><label><input type="checkbox" name="size" value="x">By the piece / pack</label></fieldset>' +
      '<fieldset class="filter-group"><legend>Features</legend><label><input type="checkbox" name="hot" value="1">Spicy</label><label><input type="checkbox" name="grill" value="1">For the grill</label><label><input type="checkbox" name="smoked" value="1">Smoked over beech wood</label></fieldset>' +
      '<div><label class="display" for="maxp" style="font-size:18px;display:block;margin-bottom:6px">Price</label><span class="muted" id="maxp-l">Up to ' + ft(maxPrice) + '</span>' +
      '<input id="maxp" type="range" min="0" max="' + maxPrice + '" step="100" value="' + maxPrice + '" style="width:100%;accent-color:var(--ink)"></div>' +
      '<button type="button" class="btn btn-outline btn-sm" id="f-reset">Clear filters</button>';

    const sizeOf = (p) => { const g = grams(p); if (!g) return 'x'; return g < 500 ? 's' : g < 1000 ? 'm' : 'l'; };
    function apply() {
      const f = $('#filters');
      const occs = $$('input[name="occ"]:checked', f).map((i) => i.value);
      const sizes = $$('input[name="size"]:checked', f).map((i) => i.value);
      const hot = $('input[name="hot"]', f).checked;
      const grill = $('input[name="grill"]', f).checked;
      const smoked = $('input[name="smoked"]', f).checked;
      const max = +$('#maxp').value;
      $('#maxp-l').textContent = 'Up to ' + ft(max);
      let list = base.filter((p) =>
        (!occs.length || occs.some((o) => p.occ.includes(o))) &&
        (!sizes.length || sizes.includes(sizeOf(p))) &&
        (!hot || p.tag === 'Spicy') && (!grill || p.tag === 'For the grill' || p.occ.includes('kerti-parti')) &&
        (!smoked || /smoked/i.test(p.ingr || '')) && p.price <= max);
      const sort = $('#sort').value;
      if (sort === 'price') list.sort((a, b) => a.price - b.price);
      if (sort === 'price-desc') list.sort((a, b) => b.price - a.price);
      if (sort === 'unit') list.sort((a, b) => (a.unit || 1e9) - (b.unit || 1e9));
      if (sort === 'name') list.sort((a, b) => a.name.localeCompare(b.name, 'en'));
      $('#count').innerHTML = '<strong style="color:var(--ink)">' + pl(list.length, 'product') + '</strong>' + (list.length !== base.length ? ' · filtered from ' + base.length : '');
      $('#grid').innerHTML = list.length ? list.map(productCard).join('') :
        '<div class="empty" style="grid-column:1/-1"><p><strong>No products match your filters.</strong></p><p class="muted" style="margin-top:6px">Try fewer filters or <a href="' + url('kapcsolat.html') + '">ask us</a>.</p></div>';
    }
    $('#filters').addEventListener('change', apply);
    $('#filters').addEventListener('input', (e) => { if (e.target.id === 'maxp') apply(); });
    $('#sort').addEventListener('change', apply);
    $('#f-reset').addEventListener('click', () => { $$('#filters input[type=checkbox]').forEach((i) => { i.checked = false; }); $('#maxp').value = maxPrice; apply(); });
    $('#filter-toggle').addEventListener('click', () => {
      const a = $('#filters');
      const open = a.classList.toggle('is-open');
      $('#filter-toggle').setAttribute('aria-expanded', String(open));
    });
    apply();
  };

  function bundleHTML() {
    const items = [['tomahawk', 2], ['bbq-oldalas', 1], ['grillkolbasz-magyaros', 1], ['hamburgerhus', 1]];
    const total = items.reduce((s, [id, q]) => s + P[id].price * q, 0);
    return '<section class="wrap" style="padding-top:56px"><div class="card" style="display:flex;flex-wrap:wrap;gap:32px;align-items:center;padding:32px">' +
      '<div style="flex:1 1 320px;display:flex;flex-direction:column;gap:10px"><p class="kicker" style="margin:0">Our selection</p><h2 style="font-size:40px">Grill pack for 4–6 people</h2>' +
      '<p class="muted">One click adds everything to your basket, and you can change any item afterwards.</p>' +
      '<p><span class="price" style="font-size:40px">' + ft(total) + '</span> <span class="muted">' + items.length + ' products</span></p>' +
      '<button type="button" class="btn btn-gold" style="align-self:flex-start" data-add-many=\'' + JSON.stringify(items) + '\'>Add all to basket</button></div>' +
      '<ul class="grid" style="flex:2 1 520px;list-style:none;margin:0;padding:0;--min:240px">' + items.map(([id, q]) => {
        const p = P[id];
        return '<li style="display:flex;align-items:center;gap:12px;padding:10px;border-radius:14px;background:var(--cream)"><img src="' + ppic(p) + '" alt="" style="width:64px;height:64px;border-radius:10px;object-fit:cover">' +
          '<div><strong>' + esc(p.name) + '</strong><br><span class="muted">' + q + ' × ' + esc(p.pack) + ' · ' + ft(p.price * q) + '</span></div></li>';
      }).join('') + '</ul></div></section>';
  }

  /* ---------- termékoldal ---------- */
  /* Átlátszó fejléc a kategória-hero fölött: amíg a hero a fejléc alatt van, nincs háttér;
     ha a hero kigördült, visszakapja a sötét hátteret (különben a krémszínű tartalmon olvashatatlan lenne). */
  function headerOver(hero) {
    const hdr = $('.site-header');
    if (!hdr || !hero) return;
    document.body.classList.add('header-over');
    const setH = () => document.documentElement.style.setProperty('--hdr-h', hdr.offsetHeight + 'px');
    const onScroll = () => hdr.classList.toggle('is-solid', hero.getBoundingClientRect().bottom <= hdr.offsetHeight + 1);
    setH(); onScroll();
    window.addEventListener('resize', () => { setH(); onScroll(); }, { passive: true });
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Videókártya: kattintásra töltődik (preload="none"), álló 9:16
  function vcard(v, dark) {
    if (!v) return '';
    const src = BASE + 'assets/video/' + v[0];
    return '<figure class="vcard' + (dark ? ' on-dark' : '') + '"><video controls playsinline preload="none" poster="' + src + '.jpg"><source src="' + src + '.mp4" type="video/mp4"></video><figcaption>' + esc(v[1]) + '</figcaption></figure>';
  }
  const VID = BG.videos || { products: {}, recipes: {} };

  function galleryThumbs(p) {
    const g = p.imgs && p.imgs.length ? p.imgs : gallery(p.img);
    if (g.length < 2) return '';
    return '<div class="thumbs" role="list">' + g.map((src, i) => '<button type="button" role="listitem" class="thumb' + (i ? '' : ' is-active') + '" data-gal="' + src + '" aria-label="' + 'Image ' + (i + 1) + '" aria-pressed="' + (i ? 'false' : 'true') + '"><img src="' + src + '" alt="" loading="lazy"></button>').join('') + '</div>';
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-gal]');
    if (!b) return;
    const m = $('#pdp-main'); if (m) m.src = b.getAttribute('data-gal');
    $$('.thumb', b.parentNode).forEach((t) => { t.classList.toggle('is-active', t === b); t.setAttribute('aria-pressed', t === b ? 'true' : 'false'); });
  });

  function heroVideo() {
    const v = document.getElementById('hero-video');
    if (!v || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const mobile = window.matchMedia('(max-width: 860px)').matches;
    if (mobile && v.dataset.mobilePoster) v.poster = v.dataset.mobilePoster;
    v.src = mobile ? v.dataset.mobile : v.dataset.src;
    const p = v.play(); if (p && p.catch) p.catch(() => {});
  }
  document.addEventListener('DOMContentLoaded', heroVideo);

  // Mintás felületek: a szöveges blokkok mögött nincs minta, körülöttük átmenettel halványul el.
  // A maszk egy SVG: mindenhol átlátszatlan, a blokkok helyén elmosott „lyuk”; CSS-változóként (--minta-maszk) kapja meg a mintaréteg.
  function mintaKivagas() {
    const mobile = window.matchMedia('(max-width: 860px)').matches;
    const fade = mobile ? 80 : 145, pad = mobile ? 12 : 32;
    const jobs = [];
    const heroBlock = document.querySelector('.hs-biz-block');
    if (heroBlock) {
      const veil = document.querySelector('.hero-split .hs-veil-brand');
      jobs.push({ layer: mobile || !veil ? heroBlock.closest('.hs-biz') : veil, rects: [heroBlock] });
    }
    document.querySelectorAll('.aud-biz:not(.aud-biz-soft), .minta-bg').forEach((sec) => {
      const blocks = sec.querySelectorAll('.split > *');
      jobs.push({ layer: sec, rects: blocks.length ? [...blocks] : [...sec.querySelectorAll('.wrap > *')] });
    });
    document.querySelectorAll('.cta-biz').forEach((sec) => jobs.push({ layer: sec, rects: [[...sec.children]] }));
    jobs.forEach(({ layer, rects }) => {
      if (!layer) return;
      const L = layer.getBoundingClientRect();
      const W = Math.round(L.width), H = Math.round(L.height);
      if (!W || !H) return;
      const e = pad + fade / 2;
      const holes = rects.map((r) => {
        const list = Array.isArray(r) ? r : [r];
        const bs = list.map((el) => el.getBoundingClientRect()).filter((b) => b.width && b.height);
        if (!bs.length) return '';
        const x1 = Math.min(...bs.map((b) => b.left)) - L.left - e, y1 = Math.min(...bs.map((b) => b.top)) - L.top - e;
        const x2 = Math.max(...bs.map((b) => b.right)) - L.left + e, y2 = Math.max(...bs.map((b) => b.bottom)) - L.top + e;
        return '<rect x="' + Math.round(x1) + '" y="' + Math.round(y1) + '" width="' + Math.round(x2 - x1) + '" height="' + Math.round(y2 - y1) + '" rx="' + Math.round(fade / 2) + '"/>';
      }).join('');
      const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '">' +
        '<filter id="m" filterUnits="userSpaceOnUse" x="0" y="0" width="' + W + '" height="' + H + '">' +
        '<feGaussianBlur in="SourceGraphic" stdDeviation="' + (fade / 4) + '" result="b"/><feFlood flood-color="#000" result="f"/>' +
        '<feComposite in="f" in2="b" operator="out"/></filter>' +
        '<g filter="url(#m)"><rect x="-9999" y="-9999" width="1" height="1" fill-opacity="0"/>' + holes + '</g></svg>';
      layer.style.setProperty('--minta-maszk', 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")');
    });
  }
  // A mintás szekciók mintája a szomszédos szekciók színét veszi fel (mintha a szomszéd „átfolyna” bele)
  const isClear = (c) => !c || c === 'transparent' || /rgba\(.*,\s*0\)$/.test(c);
  function ownBg(el) { let e = el; while (e && e !== document.documentElement) { const c = getComputedStyle(e).backgroundColor; if (!isClear(c)) return c; e = e.parentElement; } return getComputedStyle(document.body).backgroundColor; }
  function edgeColor(el, side) {
    let color = ownBg(el), cur = el;
    for (let d = 0; d < 8; d++) {
      const R = cur.getBoundingClientRect();
      const kid = [...cur.children].find((k) => { const r = k.getBoundingClientRect(); return r.width >= R.width * 0.8 && Math.abs((side === 'bottom' ? r.bottom - R.bottom : r.top - R.top)) < 2; });
      if (!kid) break;
      const c = getComputedStyle(kid).backgroundColor; if (!isClear(c)) color = c;
      cur = kid;
    }
    return color;
  }
  function neighbour(el, dir) {
    let e = el;
    while (e && e !== document.body) { const n = dir < 0 ? e.previousElementSibling : e.nextElementSibling; if (n && n.getBoundingClientRect().height > 0) return n; e = e.parentElement; }
    return null;
  }
  function mintaSzinek() {
    document.querySelectorAll('.aud-biz:not(.aud-biz-soft), .cta-biz, .minta-bg').forEach((sec) => {
      const box = sec.classList.contains('cta-biz') ? sec.closest('.cta-split') || sec : sec;
      const up = neighbour(box, -1), down = neighbour(box, 1);
      if (up) sec.style.setProperty('--minta-felso', edgeColor(up, 'bottom'));
      if (down) sec.style.setProperty('--minta-also', edgeColor(down, 'top'));
    });
  }
  document.addEventListener('DOMContentLoaded', mintaSzinek);
  let mkT;
  const mkLater = () => { clearTimeout(mkT); mkT = setTimeout(mintaKivagas, 80); };
  document.addEventListener('DOMContentLoaded', () => {
    mintaKivagas();
    if ('ResizeObserver' in window) {
      const ro = new ResizeObserver(mkLater);
      document.querySelectorAll('.hero-split, .aud-biz, .cta-biz, .minta-bg').forEach((el) => ro.observe(el));
    }
  });
  window.addEventListener('load', mintaKivagas);
  window.addEventListener('resize', mkLater);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(mintaKivagas);

  /* „A mangalica útja” kártyák: rövid néma loop, ha látszik; kattintásra a teljes videó hanggal, felugró lejátszóban */
  function journeyVideos() {
    const cards = $$('.jv');
    if (!cards.length) return;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const io = 'IntersectionObserver' in window ? new IntersectionObserver((ents) => ents.forEach((e) => {
      const v = e.target.querySelector('video');
      if (e.isIntersecting) { if (!v.src) v.src = v.dataset.src; const p = v.play(); if (p && p.catch) p.catch(() => {}); } else v.pause();
    }), { threshold: 0.35 }) : null;
    if (io && !still) cards.forEach((c) => io.observe(c));
    let dlg = document.getElementById('vmodal');
    if (!dlg) {
      dlg = document.createElement('dialog'); dlg.id = 'vmodal'; dlg.className = 'vmodal';
      dlg.innerHTML = '<div class="vmodal-in"><button type="button" class="vmodal-x" aria-label="Close">×</button><video controls playsinline></video><p class="vmodal-t"></p></div>';
      document.body.appendChild(dlg);
      const vv = dlg.querySelector('video');
      const close = () => { vv.pause(); vv.removeAttribute('src'); vv.load(); dlg.close(); };
      dlg.querySelector('.vmodal-x').addEventListener('click', close);
      dlg.addEventListener('click', (e) => { if (e.target === dlg) close(); });
      dlg.addEventListener('cancel', (e) => { e.preventDefault(); close(); });
    }
    cards.forEach((c) => c.addEventListener('click', () => {
      const vv = dlg.querySelector('video');
      vv.src = c.dataset.full; dlg.querySelector('.vmodal-t').textContent = c.dataset.title || '';
      dlg.showModal(); const p = vv.play(); if (p && p.catch) p.catch(() => {});
    }));
  }
  document.addEventListener('DOMContentLoaded', journeyVideos);

  // „Tárolás és elkészítés” fül a termékadatlapból (BG.adatlap)
  function storageHTML(p, A) {
    if (!A) return p.cat === 'ajandek'
      ? '<dt>Storage</dt><dd>Keep refrigerated, between 0 and +5 °C. The shelf life of each product is shown on its own page.</dd>'
      : '<dt>Storage</dt><dd>Please ask us about storage and shelf life: +36 70 947 0077</dd>';
    const temp = (t) => t.replace(/^(-?\d+)–\(\+(\d+)\) °C$/, 'between $1 and +$2 °C');
    const row = (k, v) => (v ? '<dt>' + k + '</dt><dd>' + esc(v) + '</dd>' : '');
    const raw = p.cat === 'tokehusok';
    const freeze = !A.fagyH ? '' : /not recommended/i.test(A.fagyH) ? 'Not recommended, because the quality deteriorates.' : 'At ' + A.fagyH + (A.fagyI ? ', for up to ' + A.fagyI + (A.csom === 'vacuum pack' ? ' (in vacuum packaging)' : '') : '') + '.' + (A.fagyMegj ? ' ' + A.fagyMegj : '');
    return row('Storage', A.tar ? 'Keep refrigerated, ' + temp(A.tar) + '.' : '') +
      row('Shelf life', A.szav ? A.szav + ' (unopened, refrigerated).' : '') +
      row('After opening', A.felb ? A.felb + ', in the fridge.' + (raw ? ' Sliced fresh meat: 1 day.' : '') : '') +
      row('Freezing', freeze) +
      row('Thawing', raw && A.fagyH ? 'Slowly, in the fridge. Never at room temperature.' : '') +
      row('Preparation', A.hokezeles ? 'Cook before eating.' : '') +
      row('Packaging', A.csom ? A.csom.charAt(0).toUpperCase() + A.csom.slice(1) + '.' : '') +
      (raw ? '<dt>Weight</dt><dd>The weight of fresh meat may differ slightly; the invoice is based on the actual weight.</dd>' : '');
  }

  pages.product = function () {
    const p = P[params.get('id') || document.body.getAttribute('data-id')];
    const root = $('#pdp');
    if (!p) {
      root.innerHTML = '<div class="empty" style="margin:56px 0"><h1 style="font-size:36px">This product cannot be found</h1><p class="muted" style="margin-top:8px">It may no longer be available.</p><a class="btn btn-dark" style="margin-top:16px" href="' + url('termekek.html') + '">Back to the products</a></div>';
      return;
    }
    document.title = p.name + ' – Bio-Goods Mangalica';
    const c = CAT[p.cat];
    const v = p.variant ? P[p.variant] : null;
    const occNames = p.occ.map((o) => OCC[o] && OCC[o].name).filter(Boolean);
    const recipe = BG.recipes.find((r) => r.shop.some(([id]) => id === p.id));
    const comps = complements(p);
    const fbt = [p].concat(comps.slice(0, 2));
    const related = comps.slice(2).concat(BG.products.filter((x) => x.cat === p.cat && x.id !== p.id && x.id !== p.variant))
      .filter((x, i, a) => a.indexOf(x) === i && !fbt.includes(x)).slice(0, 4);
    const A = (BG.adatlap || {})[p.id];
    const OPTS = optsOf(p);
    const optionsHTML = OPTS ? '<fieldset id="pdp-opt" style="margin:0;padding:0;border:0"><legend style="padding:0;margin-bottom:8px;font-weight:700;font-size:15px">' + esc(optQ(p)) + ' <span class="muted" style="font-weight:400">(please choose one)</span></legend><div class="opt-chips">' +
      OPTS.map((o) => '<label class="opt-chip"><input type="radio" name="pdp-opt" value="' + esc(o) + '" required><span>' + esc(optLabel(o)) + '</span></label>').join('') + '</div><p class="opt-err" id="pdp-opt-err" role="alert" hidden>Please choose first: ' + esc(optQ(p)) + '</p></fieldset>' : '';
    const variantHTML = v ? '<fieldset style="margin:0;padding:0;border:0"><legend style="padding:0;margin-bottom:8px;font-weight:700;font-size:15px">Cut</legend><div class="variants">' +
      [p, v].sort((a, b) => a.name.localeCompare(b.name, 'en')).map((x) => '<a class="variant' + (x.id === p.id ? ' is-active' : '') + '" href="' + url('termek.html?id=' + x.id) + '"' + (x.id === p.id ? ' aria-current="true"' : '') + '><strong>' + (/boneless/i.test(x.name) ? 'Boneless' : 'Bone-in') + '</strong><span>' + esc(x.pack) + ' · ' + ft(x.price) + '</span></a>').join('') + '</div></fieldset>' : '';
    root.innerHTML =
      '<nav class="crumbs" aria-label="Breadcrumb" style="padding-top:24px"><a href="' + url('index.html') + '">Home</a><span aria-hidden="true">/</span><a href="' + url('termekek.html?kategoria=' + c.id) + '">' + esc(c.name) + '</a><span aria-hidden="true">/</span><span aria-current="page">' + esc(p.name) + '</span></nav>' +
      '<div class="pdp"><div class="gallery"><img class="main" id="pdp-main" src="' + ppic(p) + '" alt="' + esc(p.name) + '">' + galleryThumbs(p) + vcard(VID.products[p.id]) + '</div>' +
      '<div class="info"><p class="kicker" style="margin:0">' + esc([c.name].concat(occNames).join(' · ')) + '</p>' +
      '<h1>' + esc(p.name) + '</h1>' +
      (isW(p)
        ? '<div class="pricebox"><span class="price">' + esc(unitText(p)) + '</span>' + (p.oldunit ? '<span class="muted" style="text-decoration:line-through">' + esc(unitText(Object.assign({}, p, { unit: p.oldunit }))) + '</span>' : '') + '<span class="muted">' + esc(gLabel(defG(p))) + ': ' + ft(wPrice(p, defG(p))) + ' · order as much as you like, in 50 g steps</span></div>'
        : '<div class="pricebox"><span class="price">' + ft(p.price) + '</span>' + (p.old ? '<span class="muted" style="text-decoration:line-through">' + ft(p.old) + '</span>' : '') + '<span class="muted">' + esc(metaText(p)) + '</span></div>') +
      (p.desc ? '<p class="lead" style="font-size:17px">' + esc(p.desc) + '</p>' : '') +
      variantHTML + optionsHTML +
      (isW(p)
        ? '<p style="margin:0;font-weight:700;font-size:15px">How much would you like? <span class="muted" style="font-weight:400">Enter the weight in grams (at least ' + gLabel(p.w || 100) + ', in 50 g steps) and we will weigh it for you.</span></p>' +
          '<div class="row"><div class="qty qty-w" data-local-qty="' + p.id + '"><button type="button" data-w-dec="x" aria-label="50 g less">−</button><label class="sr-only" for="pw">Quantity in grams</label><input id="pw" inputmode="decimal" value="' + defG(p) + '"><span class="u">g</span><button type="button" data-w-inc="x" aria-label="50 g more">+</button></div>' +
          '<button type="button" class="btn btn-gold" style="flex:1 1 220px;min-height:56px" data-add="' + p.id + '" data-w-from="#pw"' + (OPTS ? ' data-opt-from="#pdp-opt"' : '') + ' data-open-after id="pdp-add">Add to basket · ' + ft(wPrice(p, defG(p))) + '</button></div>'
        : '<div class="row"><div class="qty" data-local-qty><button type="button" data-qty-dec="x" aria-label="Less">−</button><label class="sr-only" for="pq">Quantity</label><input id="pq" inputmode="numeric" value="1"><button type="button" data-qty-inc="x" aria-label="More">+</button></div>' +
          '<button type="button" class="btn btn-gold" style="flex:1 1 220px;min-height:56px" data-add="' + p.id + '" data-qty-from="#pq"' + (OPTS ? ' data-opt-from="#pdp-opt"' : '') + ' data-open-after id="pdp-add">Add to basket · ' + ft(p.price) + '</button></div>') +
      upsellBox(p) +
      '<div id="pdp-delivery"></div>' +
      '<ul class="bullets"><li>Our own farm</li><li>MOE certificate of origin</li><li>GMO-free feed</li><li>Our own chilled delivery</li></ul></div></div>';

    if ($('#pq')) $('#pq').addEventListener('change', () => { const q = Math.max(1, parseInt($('#pq').value, 10) || 1); $('#pq').value = q; $('#pdp-add').textContent = 'Add to basket · ' + ft(p.price * q); });
    if ($('#pw')) $('#pw').addEventListener('change', () => { const g = gClamp(p, parseFloat($('#pw').value)); $('#pw').value = String(g); $('#pdp-add').textContent = 'Add to basket · ' + ft(wPrice(p, g)) + ' (' + gLabel(g) + ')'; });
    const drawDelivery = () => {
      const i = townInfo(getTown());
      $('#pdp-delivery').innerHTML = i
        ? '<div class="delivery-box"><div class="row" style="justify-content:space-between"><span class="t">Delivery: ' + esc(i.town.name) + '</span><a href="#" data-change-town>Change town</a></div>' +
          '<div class="d"><span>Next delivery: <strong>' + (i.next ? esc(fmtDate(i.next.date)) : 'to be arranged') + '</strong></span>' + (i.next ? '<span>Order by: <strong>' + esc(fmtCut(i.next.cutoff)) + '</strong></span>' : '') + '<span>Minimum: <strong>' + esc(minText(i.town)) + '</strong></span></div></div>'
        : '<div data-town-check="dark"></div>';
      bindTownChecks($('#pdp-delivery'));
    };
    drawDelivery();
    pageRerender = drawDelivery;

    $('#pdp-details').innerHTML = '<div class="tabs" role="tablist" aria-label="Product information">' +
      '<button type="button" role="tab" aria-selected="true" aria-controls="tp1" id="tb1">Product details</button>' +
      '<button type="button" role="tab" aria-selected="false" aria-controls="tp2" id="tb2">Storage and preparation</button>' +
      '<button type="button" role="tab" aria-selected="false" aria-controls="tp3" id="tb3">Delivery and payment</button></div>' +
      '<div class="split" style="align-items:flex-start">' +
      '<div><div role="tabpanel" id="tp1" aria-labelledby="tb1"><dl class="spec">' +
      (p.hu && p.hu !== p.name ? '<dt>Hungarian name</dt><dd lang="hu">' + esc(p.hu) + '</dd>' : '') +
      '<dt>Pack size</dt><dd>' + esc(p.pack) + '</dd>' +
      (p.unit ? '<dt>Unit price</dt><dd>' + esc(unitText(p)) + '</dd>' : '') +
      '<dt>' + (p.cat === 'ajandek' ? 'Contents' : 'Ingredients') + '</dt><dd>' + esc(A ? A.ossz + (A.megj ? '. ' + A.megj + '.' : '') : (p.ingr || 'Please ask us about the ingredients: +36 70 947 0077')) + '</dd>' +
      (p.cat === 'ajandek' ? '' : '<dt>Allergens</dt><dd>' + esc(A ? (A.allerg || 'No declared allergens') : (p.allergen || 'Please ask us about allergens: +36 70 947 0077')) + '</dd>') +
      '<dt>Origin</dt><dd>Our own farm, processed in Gesztely, Hungary, MOE certificate of origin</dd></dl></div>' +
      '<div role="tabpanel" id="tp2" aria-labelledby="tb2" hidden><dl class="spec">' + storageHTML(p, A) + '</dl></div>' +
      '<div role="tabpanel" id="tp3" aria-labelledby="tb3" hidden><dl class="spec"><dt>Delivery</dt><dd>In our own van, on the delivery day of your town. Order by 12:00 noon on the day before. <a href="' + url('szallitas.html') + '">Delivery areas</a></dd><dt>Payment</dt><dd>Online bank card (SimplePay), cash to the driver, or payment on site when you collect. <a href="' + url('fizetes.html') + '">Details</a></dd></dl></div></div>' +
      (recipe ? '<a class="card-dark" href="' + url('recept.html?id=' + recipe.id) + '" style="padding:0;overflow:hidden;text-decoration:none;color:var(--cream)"><img src="' + img(recipe.img) + '" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover"><div style="padding:20px 22px 24px;display:flex;flex-direction:column;gap:6px"><span class="kicker light" style="margin:0">A recipe for this product</span><span class="display" style="font-size:26px;font-weight:500">' + esc(recipe.title) + '</span><span style="color:var(--on-dark)">Read it →</span></div></a>' : '<div></div>') +
      '</div>';
    $('#pdp-details').addEventListener('click', (e) => {
      const t = e.target.closest('[role=tab]');
      if (!t) return;
      $$('#pdp-details [role=tab]').forEach((b) => b.setAttribute('aria-selected', String(b === t)));
      $$('#pdp-details [role=tabpanel]').forEach((pn) => { pn.hidden = pn.id !== t.getAttribute('aria-controls'); });
    });
    $('#pdp-related').innerHTML = related.map(productCard).join('');
    // Gyakran együtt vásárolják
    const fbtEl = $('#pdp-fbt');
    if (fbtEl) {
      fbtEl.innerHTML = '<h2 style="margin-bottom:20px">Frequently bought together</h2><div class="fbt"><div class="fbt-items">' +
        fbt.map((x, ix) => (ix ? '<span class="fbt-plus" aria-hidden="true">+</span>' : '') +
          '<label class="fbt-item"><input type="checkbox" checked value="' + x.id + '" aria-label="' + esc(x.name) + '"><img src="' + ppic(x) + '" alt="">' +
          '<span class="n">' + (ix === 0 ? 'This product: ' : '') + esc(x.name) + '</span><span class="m">' + esc(x.pack) + ' · <strong style="color:var(--ink)">' + ft(x.price) + '</strong></span></label>').join('') +
        '</div><div class="fbt-sum"><p class="muted">Together</p><p class="price" style="font-size:40px" id="fbt-total"></p><button type="button" class="btn btn-gold" id="fbt-add">Add selected</button>' +
        '<p class="muted" style="font-size:13px">They arrive in one order, with the same delivery.</p></div></div>';
      const sel = () => $$('#pdp-fbt input:checked').map((i) => i.value);
      const upd = () => {
        const ids = sel();
        $('#fbt-total').textContent = ft(ids.reduce((t, id) => t + P[id].price, 0));
        $('#fbt-add').disabled = !ids.length;
        $('#fbt-add').textContent = ids.length === fbt.length ? 'Add all ' + ids.length + ' to basket' : ids.length ? 'Add selected (' + ids.length + ')' : 'Select a product';
      };
      fbtEl.addEventListener('change', upd);
      $('#fbt-add').addEventListener('click', () => {
        const ids = sel();
        ids.forEach((id) => addToCart(id, 1));
        openDrawer(pl(ids.length, 'product'));
      });
      upd();
    }
  };

  /* ---------- kosár ---------- */
  pages.cart = function () {
    const draw = () => {
      const c = getCart();
      const root = $('#cart-root');
      if (!c.length) {
        root.innerHTML = '<div class="empty" style="margin:24px 0 80px"><p class="display" style="font-size:28px">Your basket is empty</p><p class="muted" style="margin-top:6px">Browse our products. Your basket is saved in your browser.</p><a class="btn btn-dark" style="margin-top:16px" href="' + url('termekek.html') + '">Products</a></div>';
        return;
      }
      const s = minState();
      const disc = discountFor(s.total);
      const pay = s.total - disc;
      const inCart = c.map((i) => i.id);
      const need = s.missing || 0;
      const up = need > 0 ? BG.products.filter((p) => !inCart.includes(p.id) && !p.giftcard && p.price >= need && p.price <= need + 3000).sort((a, b) => a.price - b.price).slice(0, 3) : [];
      const cross = cartComplements(6).filter((x) => !up.includes(x)).slice(0, 3);
      const ok = s.info && s.missing === 0 && !s.opt;
      const cp = coupon();
      root.innerHTML = '<div class="cart-layout"><div class="main">' + minbarHTML() +
        '<div class="cart-list">' + c.map((i) => {
          const p = P[i.id];
          return '<div class="cart-item"><img src="' + ppic(p) + '" alt=""><div class="name"><a href="' + url('termek.html?id=' + p.id) + '">' + esc(p.name) + '</a><p class="muted" style="font-size:14px;margin-top:2px">' + esc(isW(p) ? lineDesc(i) : metaText(p) + optText(i)) + '</p>' + optPickHTML(i) + '</div>' +
            qtyHTML(p.id, i.qty, false, i.g) + '<span class="line-total">' + ft(linePrice(i)) + '</span><button type="button" class="icon-btn" data-remove="' + p.id + '" aria-label="Remove: ' + esc(p.name) + '" style="color:var(--muted)">' + ICON.trash + '</button>' +
            ((() => { const big = biggerPack(p); return big && !inCart.includes(big.id) ? '<div class="line-upsell"><span><strong>Tip:</strong> ' + esc(big.name) + ' (' + esc(big.pack) + ', ' + ft(big.price) + ') – ' + num(big.unit) + '\u00a0Ft/kg <span class="save">−' + savePct(p, big) + '% / kg</span></span><button type="button" data-swap="' + p.id + '>' + big.id + '">Switch to this</button></div>' : ''; })()) + '</div>';
        }).join('') + '</div>' +
        (up.length ? '<div><h2 style="font-size:28px;margin-bottom:6px">Reach the minimum with these</h2><p class="muted" style="margin-bottom:14px">' + ft(need) + ' is missing. Any of these is enough.</p><div class="grid products" style="--min:200px">' + up.map(productCard).join('') + '</div></div>' : '') +
        (cross.length ? '<div><h2 style="font-size:28px;margin-bottom:14px">Goes well with your basket</h2><div class="grid products" style="--min:200px">' + cross.map(productCard).join('') + '</div></div>' : '') +
        '</div><aside class="summary" aria-label="Summary"><h2 style="font-size:26px">Summary</h2>' +
        '<div class="line"><span>Subtotal (' + pl(cartCount(c), 'item') + ')</span><span>' + ft(s.total) + '</span></div>' +
        (disc ? '<div class="line" style="color:var(--ok)"><span>Discount (' + esc(cp.code) + ')</span><span>−' + ft(disc) + '</span></div>' : '') +
        (cp && !disc && cp.min ? '<div class="line muted" style="font-size:14px"><span>' + esc(cp.code) + ': valid from ' + ft(cp.min) + ', ' + ft(cp.min - s.total) + ' more' + '</span></div>' : '') +
        '<div class="line"><span>Home delivery</span><strong>' + (ok ? 'Free' : s.info ? 'free from the minimum' : '–') + '</strong></div>' +
        (s.info ? dayPickHTML(s.info.town, s.total) : '') +
        '<form class="field" id="coupon-form">Coupon or gift card<span class="row" style="flex-wrap:nowrap"><input name="code" class="input" style="flex:1;min-width:0;height:46px" placeholder="e.g. APP5 or BG10-…"' + (cp ? ' value="' + esc(cp.code) + '"' : '') + '><button class="btn btn-outline btn-sm" type="submit">' + (cp ? 'Remove' : 'Apply') + '</button></span></form>' +
        '<div class="line total"><strong>Total</strong><span class="price">' + ft(pay) + '</span></div>' +
        (ok ? '<a class="btn btn-gold btn-block" href="' + url('penztar.html') + '">Go to checkout</a>'
          : '<button class="btn btn-block" disabled>' + (!s.info ? 'Enter your postcode first' : s.opt ? 'Please choose the cut first' : ft(s.missing) + ' more to reach the minimum') + '</button>') +
        '<a class="btn btn-outline btn-block" href="' + url('penztar.html?atvetel=gesztely') + '">Collect in Gesztely</a>' +
        '<p class="muted" style="font-size:13px">No minimum for collection. Payment: online bank card (SimplePay) or cash to the driver; on collection cash, bank card or gift card.</p></aside></div>';
      bindTownChecks(root);
      $('#coupon-form').addEventListener('submit', (e) => {
        e.preventDefault();
        if (coupon()) { store.del('bg_coupon'); toast('Coupon removed'); draw(); return; }
        const code = norm(e.target.code.value).toUpperCase();
        if (code === 'APP5') { store.set('bg_coupon', { code: 'APP5', pct: 5 }); toast('App switch discount: −5%'); draw(); return; }
        if (isBG10(code)) {
          if (new Date().toISOString().slice(0, 10) > BG10.until) { toast('This card was valid until 30 June 2027'); return; }
          const used = usedCoupons();
          if (used.includes(code)) { toast('This code has already been used'); return; }
          if (used.some((u) => /^BG10-/.test(u))) { toast('Only one Christmas card can be used per customer'); return; }
          if (s.total < BG10.min) { toast('The Christmas card can be used from 15,000 Ft (' + ft(BG10.min - s.total) + ' more)'); return; }
          store.set('bg_coupon', { code, pct: BG10.pct, min: BG10.min }); toast('Christmas card: −10%'); draw(); return;
        }
        toast('This code is not valid');
      });
    };
    pageRerender = draw;
    draw();
  };

  /* ---------- szállítás ---------- */
  pages.shipping = function () {
    $('#zones').innerHTML = BG.areas.map((z) => {
      const towns = BG.towns.filter((t) => t.zone === z.id);
      if (!towns.length) return '';
      return '<div class="card" style="padding:0;overflow:hidden"><div style="padding:20px 22px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:baseline;gap:8px">' +
        '<h2 style="font-size:28px">' + esc(z.name) + '</h2><span style="font-size:14px;font-weight:700;color:var(--gold-text)">' + pl(towns.length, 'town') + '</span></div>' +
        '<table class="data"><thead><tr><th scope="col">Town</th><th scope="col">Delivery day</th><th scope="col" style="text-align:right">Minimum order</th></tr></thead><tbody>' +
        towns.map((t) => '<tr><td><a href="' + url('varos.html?v=' + encodeURIComponent(norm(t.name))) + '">' + esc(t.name) + '</a></td><td>' + esc(runsText(t)) + '</td><td style="text-align:right;font-weight:700">' + esc(minText(t)) + '</td></tr>').join('') + '</tbody></table></div>';
    }).join('');
  };

  pages.city = function () {
    const key = norm(params.get('v') || 'miskolc');
    const t = BG.towns.find((x) => norm(x.name) === key) || townByName('Miskolc');
    const i = townInfo(t);
    document.title = 'Mangalica home delivery – ' + t.name + ' | Bio-Goods';
    $('#city-h1').textContent = 'Mangalica home delivery – ' + t.name;
    $('#city-facts').innerHTML = [['Delivery day', runsText(t)], ['Minimum', minText(t)], ['Next delivery', i.next ? fmtDate(i.next.date) : 'not announced at the moment']]
      .map(([k, v]) => '<div style="background:var(--ink-2);border-radius:12px;padding:14px"><dt style="font-size:13px;color:var(--on-dark-muted)">' + esc(k) + '</dt><dd style="margin:2px 0 0;font-weight:700;color:var(--cream)">' + esc(v) + '</dd></div>').join('');
    $('#city-cta').addEventListener('click', () => setTown(t.name));
    $('#city-products').innerHTML = ['miskolci-kolbasz', 'tarja-csont-nelkul', 'hurka', 'zsirnakvalo'].map((id) => P[id]).filter(Boolean).map(productCard).join('');
    $('#city-faq').innerHTML = [
      ['Which day do you deliver to ' + t.name + '?', runsText(t) + '. Please order by noon on the day before delivery.'],
      ['What is the minimum order?', t.name + ': ' + minText(t) + '. There is no delivery fee.'],
      ['Can I collect my order?', 'Yes, in Gesztely (3715 Gesztely, Aradi u. 22.), Monday to Thursday 7:00–15:00, Friday 7:00–13:00. Choose “Collection in Gesztely” at checkout. Your order can be collected from the day after you place it. There is no minimum and no need to let us know in advance. You can pay on site by cash, bank card or gift card.']
    ].map(([q, a]) => '<details><summary>' + esc(q) + '</summary><p>' + esc(a) + '</p></details>').join('');
    $('#city-near').innerHTML = BG.towns.filter((x) => x.zone === t.zone && x !== t).map((x) => '<a class="chip" href="' + url('varos.html?v=' + encodeURIComponent(norm(x.name))) + '">' + esc(x.name) + '</a>').join('');
  };

  /* ---------- receptek ---------- */
  pages.recipes = function () {
    const metas = ['All'].concat(Array.from(new Set(BG.recipes.map((r) => r.video ? 'With video' : r.meta))));
    let active = 'All';
    const draw = () => {
      $('#r-filters').innerHTML = metas.map((m) => '<button type="button" class="chip' + (m === active ? ' is-active' : '') + '" data-m="' + esc(m) + '">' + esc(m) + '</button>').join('');
      const list = BG.recipes.filter((r) => active === 'All' || (active === 'With video' ? r.video : r.meta === active));
      $('#r-grid').innerHTML = list.map(recipeCard).join('');
    };
    $('#r-filters').addEventListener('click', (e) => { const b = e.target.closest('[data-m]'); if (b) { active = b.getAttribute('data-m'); draw(); } });
    draw();
  };
  pages.recipe = function () {
    const r = BG.recipes.find((x) => x.id === params.get('id')) || BG.recipes[0];
    document.title = r.title + ' – recipe | Bio-Goods';
    const shopTotal = r.shop.reduce((s, [id, q]) => s + P[id].price * q, 0);
    $('#recipe-root').innerHTML =
      '<header style="max-width:1100px;margin:0 auto;padding:48px 0 28px;display:flex;flex-direction:column;gap:14px"><nav class="crumbs" aria-label="Breadcrumb"><a href="' + url('receptek.html') + '">Recipes</a><span aria-hidden="true">/</span><span aria-current="page">' + esc(r.meta) + '</span></nav>' +
      '<h1>' + esc(r.title) + '</h1><div class="row muted" style="gap:10px 28px;font-size:15px"><span><strong style="color:var(--ink)">' + esc(r.serves) + '</strong></span><span>Preparation: <strong style="color:var(--ink)">' + esc(r.prep) + '</strong></span>' + (r.wait !== '–' ? '<span>Waiting: <strong style="color:var(--ink)">' + esc(r.wait) + '</strong></span>' : '') + (r.cook !== '–' ? '<span>Cooking: <strong style="color:var(--ink)">' + esc(r.cook) + '</strong></span>' : '') + '</div></header>' +
      '<img src="' + (r.pic ? recipePic(r.pic) : img(r.img)) + '" alt="" style="max-width:' + (r.maxw || 1100) + 'px;width:100%;margin:0 auto;aspect-ratio:' + (r.ratio || '21/9') + ';object-fit:cover;border-radius:22px">' +
      '<div style="max-width:1100px;margin:0 auto;padding:48px 0 64px;display:flex;flex-wrap:wrap;gap:48px;align-items:flex-start">' +
      '<aside style="flex:1 1 300px;max-width:360px;display:flex;flex-direction:column;gap:18px"><div class="card"><h2 style="font-size:26px;margin-bottom:12px">Ingredients</h2><ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:6px">' +
      r.ingredients.map((x, ix) => '<li><label class="check"><input type="checkbox" id="ing' + ix + '"><span>' + esc(x) + '</span></label></li>').join('') + '</ul></div>' +
      '<div class="card-dark" style="display:flex;flex-direction:column;gap:12px"><p class="display" style="font-size:20px;color:var(--cream)">From the shop</p>' +
      r.shop.map(([id, q]) => '<div class="mini-item"><img src="' + pimg(P[id].img) + '" alt=""><span class="n"><strong>' + esc(P[id].name) + '</strong><br><span style="color:var(--on-dark-muted)">' + q + ' × ' + esc(P[id].pack) + '</span></span><span>' + ft(P[id].price * q) + '</span></div>').join('') +
      '<button type="button" class="btn btn-gold" data-add-many=\'' + JSON.stringify(r.shop) + '\'>Add all to basket · ' + ft(shopTotal) + '</button></div></aside>' +
      '<div style="flex:999 1 520px;min-width:0;display:flex;flex-direction:column;gap:28px"><p class="lead" style="font-size:19px">' + esc(r.lead) + '</p><h2 style="font-size:32px">Preparation</h2>' +
      '<ol style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:22px">' + r.steps.map((s, ix) => '<li style="display:flex;gap:18px"><span style="flex:none;width:44px;height:44px;border-radius:22px;background:var(--ink);color:var(--gold);display:flex;align-items:center;justify-content:center;font-family:var(--display);font-size:20px">' + (ix + 1) + '</span><p style="margin-top:8px">' + esc(s) + '</p></li>').join('') + '</ol>' +
      (r.tip ? '<div class="card"><p><strong>Tip</strong></p><p class="muted" style="margin-top:4px">' + esc(r.tip) + '</p></div>' : '') +
      (r.pics ? r.pics.map(([n, alt]) => '<img loading="lazy" src="' + recipePic(n) + '" alt="' + esc(alt) + '" width="1200" height="1200" style="width:100%;max-width:560px;height:auto;border-radius:16px">').join('') : '') +
      (VID.recipes[r.id] ? vcard(VID.recipes[r.id]) : r.video ? '<div class="dark-ph">Video coming soon</div>' : '') + '</div></div>';
    $('#recipe-more').innerHTML = BG.recipes.filter((x) => x.id !== r.id).slice(0, 3).map(recipeCard).join('');
  };

  /* ================= indulás ================= */
  if (!document.body.classList.contains('admin-page') && PAGE !== 'checkout') renderChrome();
  else if (PAGE === 'checkout') { // minimális pénztár-fejléc, menü nélkül
    const h = document.createElement('div');
    h.innerHTML = '<a class="skip" href="#main">Skip to content</a><header class="checkout-header"><div class="wrap"><a href="' + url('index.html') + '" aria-label="Bio-Goods home page"><img src="' + url('assets/img/site/logo.png') + '" alt="Bio-Goods Mangalica" style="height:54px;width:auto"></a>' +
      '<div class="row" style="gap:22px;font-size:14px"><span style="color:var(--on-dark)">🔒 Secure payment</span><a href="' + url('kosar.html') + '">← Back to basket</a></div></div></header>';
    document.body.prepend(h);
  }
  const map = { home: 'home', list: 'list', product: 'product', cart: 'cart', checkout: 'checkout', thanks: 'thanks', account: 'account', shipping: 'shipping', city: 'city', recipes: 'recipes', recipe: 'recipe', 'admin-route': 'adminRoute', 'admin-pick': 'adminPick', 'admin-zones': 'adminZones' };
  if (map[PAGE] && pages[map[PAGE]]) pages[map[PAGE]]();
  bindTownChecks(document);
  $$('[data-reviews]').forEach((el) => { el.innerHTML = reviewsHTML(); });
  $$('[data-routes]').forEach((el) => { el.innerHTML = routeCards(); });
  $$('[data-awards]').forEach((el) => { el.innerHTML = awardsHTML(); });
  $$('[data-recipes]').forEach((el) => { el.innerHTML = BG.recipes.slice(0, +(el.getAttribute('data-recipes') || 3)).map(recipeCard).join(''); });
  $$('[data-products]').forEach((el) => { el.innerHTML = el.getAttribute('data-products').split(',').map((id) => P[id.trim()]).filter(Boolean).map(productCard).join(''); });

  window.BGApp = { getCart, addToCart, cartTotal, nextDeliveries, findTowns, fmtDate, dayChoice, ymd };
})();
