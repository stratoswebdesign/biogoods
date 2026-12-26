# Bio-Goods Mangalica – éles webshop (WordPress + WooCommerce)

Ez a `wordpress` ág az éles webshop kódja. A `main` ág a jóváhagyott demó (GitHub Pages).

## Felépítés

- `wp-content/themes/bg-mangalica` – saját sablon. A demó felülete egy az egyben (ugyanaz a CSS és a felületet kirajzoló `app.js`), a demó oldalai a `demo-pages/` mappában. A `bg-wp.js` a demó `*.html` hivatkozásait WordPress-címekre fordítja, és a pénztár előtt a böngésző kosarát átmásolja a WooCommerce kosarába.
- `wp-content/plugins/bg-core` – a Bio-Goods-specifikus logika:
  - `delivery.php` – 85 település, járatnapok, előző nap 12:00-s határidő, járatonkénti minimum, díjmentes szállítási mód
  - `checkout.php` – település- és napválasztás a pénztárban, szerveroldali ellenőrzés (határidő, járat, minimum, irányítószám), mentés a rendelésbe, megjelenítés az adminban és az e-mailekben
  - `cart.php` – kosárszinkron (az árat mindig a szerver számolja), kivitel (szeletelve/egészben) a rendelési tételen
  - `pickup.php` – személyes átvétel Gesztelyen: külön szállítási mód (nincs járatnap és minimum), „Fizetés átvételkor” fizetési mód csak átvételnél, első átvételi nap a rendelésben (`_bg_pickup_from`, ünnepi zárva tartással), a Mai nap külön listázza; a kosár „Személyes átvétellel Gesztelyen” gombja előválasztja
  - `coupons.php` – karácsonyi BG10 kártya: vásárlónként egyszer a kampányból, teljes visszatérítésnél felszabadul
  - `security.php` – XML-RPC ki, felhasználónév-felderítés ellen, belépéskorlát, biztonsági fejlécek, erős jelszó adminnak
  - `catalog-data.php` – élő termékadatok a sablonnak (ár, akció, készlet a WooCommerce-ből)
  - `console.php` – **Bio-Goods Admin** a OneMin admin felépítése és arculata szerint: fekete felső sáv, fehér oldalsáv sárga aktív elemmel, középre rendezett kártyák. Menü: Vezérlőpult; Rendelések (Friss, Összes, Elállási); Termékek (Termékek, Kategóriák, Kiemelt termékek, Eladható mennyiség); Statisztikák; Vásárlók; Kiszállítás; Bolt adatai; Fizetési módok; Kedvezmények; Export (rendelés, vásárló); Felhasználók; Rendszer; Kapcsolat (Újdonságok, Ügyfélszolgálat, Profilom). Az Eladható mennyiség táblában készlet, ár, akció, ÁFA-kulcs, aktív és kiemelt egyszerre menthető. Adminisztrátor a sáv aljáról visszaválthat a klasszikus WP-menüre.
  - `console-stats.php` – Statisztikák a OneMin menüje szerint: Összesítő, Részletes bevétel, Eladás összesítő, Teljes bevétel, Régiók, Vásárló statisztika, Termék hőtérkép, Rendelés hőtérkép, Szállítási mód, ÁFA bontás. Közös szűrősáv (időszak, leadás vagy kiszállítás napja, gyorsgombok), minden tábla „Letöltés Excelbe” (CSV).
  - `legacy-import.php` – **1Min archívum** (Rendszer → 1Min archívum): a régi OneMin webshop rendelései (2023-12-től) valódi, „Teljesítve”/„Lemondva” WooCommerce-rendelésként, így látszanak az Összes rendelésben, a Statisztikákban és a Vásárlóknál. Az adat a bejelentkezett OneMin admin lapjáról jön a böngészőben (postMessage, csak `https://admin.onemin.hu` eredetről), nonce-os admin-ajax mentéssel. Állapotváltás-horgok és levelezés import közben leválasztva (nincs e-mail, számlázás, SimplePay, készletcsökkenés, ajándékkártya-kiadás), később sem megy róluk e-mail. Jelölés: `_bg_1min_id`; tételen `_bg_vat` (a OneMin kulcsa, ezt használja az ÁFA bontás) és `_bg_1min_cat`. Fizetési mód `onemin_*`. „Archívum törlése” gomb a visszavonáshoz. A még ki nem szállított (a OneMin régió napjai és az előző nap 12:00-s határidő szerint ma vagy később szállítandó) rendelések „Feldolgozás alatt” állapotot és `_bg_day` napot kapnak, így a Friss rendelésekben, a járat- és komissiózó listán is ott vannak; a futárnál fizetendő rendelés fizetési módja `cod` (a járatlista a beszedendő összeget mutatja). Újraküldéskor a meglévő rendelés frissül (nap, sztornó, nyitott → lezárt), a webshopban már lezártat nem nyitja vissza. Szinkron futtatása: `tools/onemin-sync.js` a bejelentkezett OneMin admin lapján (váltás előtt utolsó szinkron).
  - `vat.php` – ÁFA-kulcs kategóriánként (`bg_vat` term meta) és termékenként (`_bg_vat`): kezdőérték a OneMin alapján (Tőkehúsok 5%, minden más 27%, Hamburgerhús 27%, ajándékkártya utalvány). A WooCommerce adószámítása ki van kapcsolva, ez nyilvántartási adat az ÁFA-bontáshoz.
  - `staff.php` – munkatársi admin: „Bio-Goods kezelő” szerepkör (boltkezelő mínusz WooCommerce-beállítások, téma, bővítmények, felhasználók, blog – szerződés 4.4.), szűkített menü (Mai nap, Rendelések, Járatlista, Komissiózó lista, Kuponok, Riport, Termékek, Profil), belépés után Mai nap áttekintő
  - `legal.php` – jogi oldalak (ÁSZF, adatkezelés, sütik) a `data/legal/*.html`-ből (telepítő 5. gomb, illetve `wp bg setup`), online elállási funkció („Elállás a szerződéstől” oldal, `[bg_elallas]`, átvételi elismervény e-mailben, WooCommerce → Elállási nyilatkozatok), SimplePay adattovábbítási nyilatkozat a fizetési módnál
  - `simplepay.php` – SimplePay API v2 bankkártyás fizetés (`bg_simplepay`): indítás, visszatérés a SimplePay által előírt üzenetekkel, IPN (`/?wc-api=bg_simplepay_ipn`), visszatérítés; súly szerint számolt terméknél kétlépcsős fizetés (zárolás, terhelés „Teljesítve” állapotra állításkor, lemondáskor feloldás). Kulcsok: WooCommerce → Beállítások → Fizetések → SimplePay bankkártya.
  - `tracking.php` – GA4/Ads/Meta előzetes blokkolással: a címkék csak a sütisávban adott kategóriánkénti (statisztika/marketing) hozzájárulás után töltődnek be
  - `i18n.php` – **angol webshop az `/en/` címek alatt**: ugyanazok a termékek, árak és rendelések, angol megjelenítéssel. `bg_t( 'magyar szöveg' )` a `data/en/*.json` szótárakból és az adminban beírt fordításokból (`bg_en_custom`); címek: `data/en/slugs.json`; jogi oldalak: `data/legal/en/`. A rendelés `_bg_lang` metája szerint a vásárló angol, az iroda magyar leveleket kap. Kikapcsolható (`bg_en_enabled`)
  - `admin-en.php` – Bolt adatai → Angol fordítások: a még lefordítatlan termékszövegek listája és az angol webshop kapcsolója
  - `cli.php` – `wp bg setup`, `wp bg import-products`, `wp bg import-coupons`
- `tools/` – a demó adatainak exportja (`export.js` → `bg-data.json`) és a böngészős tesztek (`smoke.py`, `e2e.py`)

## Termékadatok és fotók módosítása frissítéssel

- A teljes Termékimport minden termékadatot felülír (az iroda módosításait is). Egy-egy termék kért változtatása ezért egyszeri lépésként a `bg-core/includes/migrations.php`-ba kerül, és ugyanaz az érték a sablon `data.js`-ébe is; utána `node tools/export.js`, majd `cp tools/bg-data.json wp-content/plugins/bg-core/data/`.
- `_bg_unit` = a normál (nem akciós) ár szerinti kilóár. Akciónál a katalógus és a mérlegelés arányosítja (`bg_cw_unit()`).
- Fotók: a webshop a sablon képeit mutatja, amíg a termék WooCommerce-képei az importáltak (`_bg_photo_base` ujjlenyomat). Ha az adminban képet cserélnek, onnantól a WooCommerce képei látszanak mindenhol.
- Szünnapok (`bg_pickup_closed`): a házhozszállításra és az átvételre is érvényesek. Értesítősáv: `bg_notice` opció.

### Az angol felület újragenerálása

Az `assets/js/app.en.js` és a `data.en.js` generált fájl, kézzel nem szerkesztendő. Az `app.js` vagy a `data.js` módosítása után:

```
npm i --no-save acorn acorn-walk
node tools/build-en.js          # --check: csak ellenőriz
```

Ha új magyar szöveg került a fájlokba, a program kiírja; a fordítás helye `tools/en/app.json` (szövegek), `tools/en/app-patches.js` (kódrészletek), illetve `data/en/content.json`. Az angol oldalak sablonjai: `demo-pages/en/`, ezeket a magyar oldal módosításakor kézzel kell követni.

## Telepítés (Kinsta)

1. WordPress telepítése a MyKinsta felületen (PHP 8.3, magyar nyelv), WooCommerce bővítmény.
2. A sablon és a bővítmény feltöltése (SFTP vagy Kinsta Git), aktiválás.
3. `wp bg setup` – WooCommerce-beállítások, oldalak, szállítási zóna, utánvét.
4. `wp bg import-products tools/bg-data.json --images=<demó assets/img mappa>` – 76 termék (6 rejtve), fotók a médiatárba.
5. `wp bg import-coupons BG_karacsonyi_kuponkodok_200db.csv` – a 200 kód (a CSV nincs a repóban).
6. SimplePay és számlázz.hu bővítmény + kulcsok, jogi szövegek, adminfelhasználók 2FA-val.

## Tesztelt (helyi WordPress 7.1.5 + WooCommerce 11.3.1, 2026-11-24)

- főoldal, terméklista, kategória, termékoldal, szállítás: JS-hiba és 404 nélkül
- normál rendelés utánvéttel, kivitel a tételen, kiszállítási nap a rendelésben
- rossz irányítószám → hiba; minimum alatt a kosár nem enged tovább
- BG10: 15 000 Ft alatt elutasítva; kisbetűvel/szóközzel beírva is elfogadva; ugyanaz a kód másodszor elutasítva; ugyanaz az e-mail másik kóddal elutasítva; teljes visszatérítésnél a kód felszabadul
