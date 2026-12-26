/*
 * Az angol felület szkriptjei a magyarokból:  node tools/build-en.js
 *   assets/js/app.js  -> assets/js/app.en.js   (tools/en/app.json szótár + tools/en/app-patches.js kódcserék)
 *   assets/js/data.js -> assets/js/data.en.js  (a bővítmény data/en/products.json és content.json szótára)
 *
 * Az app.js vagy a data.js módosítása után újra kell futtatni. Ha új, még le nem fordított magyar szöveg került
 * bele, a program felsorolja, és nem ír fájlt. Függőség: npm i acorn acorn-walk (NODE_PATH is megadható).
 * Az ellenőrzéshez:  node tools/build-en.js --check   (hibát ad, ha az angol fájlok elavultak)
 */
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const acorn = require('acorn');
const walk = require('acorn-walk');

const ROOT = path.join(__dirname, '..');
const JS = path.join(ROOT, 'wp-content/themes/bg-mangalica/assets/js');
const read = (f) => fs.readFileSync(f, 'utf8');
const json = (f) => JSON.parse(read(f));
const missing = new Set();
const NOTE = '/* Generált fájl (tools/build-en.js), kézzel ne szerkeszd. */\n';

/* ---------- app.js ---------- */
let src = read(path.join(JS, 'app.js'));
const cut = (from, to) => {
  const a = src.indexOf(from), b = src.indexOf(to);
  if (a < 0 || b < a) throw new Error('Nincs ilyen szakasz: ' + from);
  src = src.slice(0, a) + src.slice(b);
};
// A demó pénztára, fiókja és adminja WordPressben nem fut
cut('/* ---------- pénztár ---------- */', '/* ---------- szállítás ---------- */');
cut('/* ---------- admin ---------- */', '/* ================= indulás');
for (const [hu, en] of require('./en/app-patches.js')) {
  const n = src.split(hu).length - 1;
  if (n !== 1) { console.error('Kódcsere: ' + n + ' találat (1 kell): ' + hu.slice(0, 110)); process.exitCode = 1; }
  src = src.split(hu).join(en);
}
const dict = json(path.join(__dirname, 'en/app.json'));
const SKIP = new Set(json(path.join(__dirname, 'en/app-skip.json')));
const patched = require('./en/app-patches.js').map((p) => p[1]).join('\n').replace(/\\u00a0/g, '\u00a0'); // a kódcserék már angolul vannak
const tr = (t) => {
  const m = /^(\s*)([\s\S]*?)(\s*)$/.exec(t);
  if (!m[2] || !/[A-Za-zÀ-ž]{2}/.test(m[2])) return t;
  if (dict[m[2]] !== undefined) return m[1] + dict[m[2]] + m[3];
  if (!SKIP.has(m[2]) && !patched.includes(m[2])) missing.add(m[2]);
  return t;
};
function literal(v) {
  if (/^[a-z0-9_:.#\[\]=>, /()*!"@$?&%-]+$/i.test(v) && !/ /.test(v) && dict[v] === undefined && !/[<>]/.test(v)) return v; // azonosító, szelektor, útvonal
  if (/^<svg|^[MZ]\d|^</.test(v) && v.startsWith('<svg')) return v;
  v = v.replace(/(aria-label|alt|title|placeholder)="([^"]*)/g, (m, k, t) => k + '="' + tr(t));
  const lt = v.indexOf('<'), gt = v.indexOf('>');
  let pre = '', rest = v;
  if (gt >= 0 && (lt < 0 || gt < lt)) { pre = v.slice(0, gt + 1); rest = v.slice(gt + 1); } // tag belsejében kezdődik
  else if (gt < 0 && lt < 0 && /^"|[a-z-]+="|^[a-z-]+:[^ ]|;[a-z-]+:/.test(v)) return v;                       // csak attribútum vagy stílus
  return pre + rest.replace(/(^|>)([^<>]+)/g, (m, a, t) => a + tr(t));
}
const edits = [];
walk.simple(acorn.parse(src, { ecmaVersion: 2022 }), {
  Literal(n) {
    if (typeof n.value !== 'string') return;
    const out = literal(n.value);
    if (/[őűŐŰ]|\b(és|egy|vagy|hogy|nem)\b/.test(out.replace(/<[^>]*>/g, ' '))) missing.add('maradt: ' + out);
    if (out !== n.value) edits.push([n.start, n.end, "'" + out.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n').replace(/\u00a0/g, '\\u00a0') + "'"]);
  }
});
edits.sort((a, b) => b[0] - a[0]).forEach(([a, b, t]) => { src = src.slice(0, a) + t + src.slice(b); });

/* ---------- data.js ---------- */
const box = {};
box.window = box;
vm.runInNewContext(read(path.join(JS, 'data.js')), box);
const BG = box.BG;
const words = Object.assign({}, json(path.join(ROOT, 'wp-content/plugins/bg-core/data/en/products.json')), json(path.join(ROOT, 'wp-content/plugins/bg-core/data/en/content.json')));
const KEEP = new Set(['id', 'img', 'pic', 'ratio', 'hero', 'shop', 'url']);
const T = (s) => {
  if (!/[A-Za-zÀ-ž]{2}/.test(s)) return s;
  if (words[s] === undefined) { missing.add('data.js: ' + s); return s; }
  return words[s];
};
const deep = (v, k) => (KEEP.has(k) ? v : typeof v === 'string' ? T(v) : Array.isArray(v) ? v.map((x) => deep(x)) : v && typeof v === 'object' ? Object.fromEntries(Object.entries(v).map(([a, b]) => [a, deep(b, a)])) : v);
// A termékek, adatlapok és települések a bővítményből jönnek (bg_catalog), itt csak a sablon saját tartalma kell.
const en = {
  categories: deep(BG.categories), occasions: deep(BG.occasions), products: [], adatlap: {},
  pairByCat: BG.pairByCat, pairByProduct: BG.pairByProduct, biggerPack: BG.biggerPack, whiteImg: BG.whiteImg, photos: BG.photos, photosV: BG.photosV,
  videos: { products: {}, recipes: {} }, featured: BG.featured, cutoffHour: BG.cutoffHour, areas: [], towns: [],
  recipes: BG.recipes.map((r) => Object.assign(deep(Object.assign({}, r, { pics: undefined })), r.pics ? { pics: r.pics.map(([n, a]) => [n, T(a)]) } : {})),
  awards: deep(BG.awards), reviews: BG.reviews.map((r) => ({ name: r.name, text: T(r.text) })), hidden: BG.hidden
};
for (const k of ['products', 'recipes']) for (const id in BG.videos[k]) en.videos[k][id] = [BG.videos[k][id][0], T(BG.videos[k][id][1])];

if (missing.size) {
  console.error(missing.size + ' lefordítatlan szöveg (tools/en/app.json, illetve content.json):');
  missing.forEach((m) => console.error(JSON.stringify(m)));
  process.exitCode = 1;
}
if (!process.exitCode) {
  const files = { 'app.en.js': NOTE + src, 'data.en.js': NOTE + 'window.BG = ' + JSON.stringify(en, null, 1) + ';\n' };
  for (const f in files) {
    const p = path.join(JS, f);
    if (process.argv.includes('--check')) {
      if (!fs.existsSync(p) || read(p) !== files[f]) { console.error(f + ' elavult, futtasd: node tools/build-en.js'); process.exitCode = 1; }
    } else fs.writeFileSync(p, files[f]);
  }
  if (!process.exitCode) console.log('Rendben.');
}
