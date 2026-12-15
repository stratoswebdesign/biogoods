# Bio-Goods Mangalica – demo webshop

Kattintható bemutató webshop a bgmangalica.hu WooCommerce-átállásához, a Stratos Webdesign által készített designterv alapján.

**Nem éles webshop.** Nincs backend: a kosár, a választott település, a leadott rendelések és az admin beállításai a böngésző helyi tárolójában (localStorage) maradnak. Fizetés nem történik, e-mail nem megy ki.

## Mit tud a demó

- **Termékkatalógus:** 76 termék a mostani webshop valós áraival, kiszereléseivel és Ft/kg egységárával. 6 kategória és 5 alkalom (Reggelire, Kerti parti, Disznótoros, Uzsonnacsomag, Akciók), szűrők, rendezés, keresés.
- **Település és járat:** a településkereső irányítószámra vagy névre megadja a következő járatnapot, a rendelési határidőt (a járat előtti nap 12:00) és a települési minimumot.
- **Kosár:** minimumsáv és hiányzó összeg, ajánlott termékek a minimumhoz, mini-kosár fiók, mobilon rögzített kosársáv. Kupon: `APP5` (−5%, az app-felhasználók átállási kedvezménye) és a karácsonyi ajándékdobozos kártya `BG10-XXXX-XXXX` (−10%, min. 15 000 Ft kedvezmény előtt, 2027.06.30-ig, akciós termékre is, más kuponnal nem vonható össze, kódonként és vásárlónként egyszer; sikertelen fizetés, törölt rendelés és teljes visszatérítés esetén újra felhasználható, teljesített rendelésnél és részleges visszatérítésnél elhasználtnak számít). A demó csak a formátumot ellenőrzi; a 200 kódot biztonsági okból nem tesszük a nyilvános repóba.
- **Pénztár:** egyoldalas, vendégként is használható. Település-ellenőrzés, járatnap-választó, fizetési módok (bankkártya, OTP és K&H SZÉP, készpénz), céges számla, jogszerű hozzájárulások.
- **Köszönő oldal és Fiókom:** rendelési előzmények, egy kattintásos újrarendelés.
- **Tartalmi oldalak:** szállítási területek, városi oldal (`varos.html?v=miskolc`), fizetési módok, GYIK, A gazdaság, Díjaink, receptek (hozzávalók kosárba), céges ajándék, kapcsolat, ÁSZF-sablon, 404, süti-sáv.
- **Admin (`/admin/`):**
  - napi járatlista a sofőrnek: szűrés, nyomtatás, CSV, beszedendő készpénz, „Kiszállítva” jelölés
  - komissiózó lista
  - zóna- és minimumkezelő: az átírt minimum azonnal érvényes a webshopban

## Főoldal (2026-11-12)

- **Osztott hero, A változat:** egy háttérvideó, bal oldalon sötét fátyol (Otthonra), jobb oldalon sárga fátyol (Cégeknek), ferde választóvonallal. A videó helyén egyelőre a `hero-tarja.jpg` poster áll; a forrást az `index.html` heró-kommentje szerint kell bekötni.
- **Szekciósorrend:** hero → Miért mangalica? → lakossági kategóriák + szezonális sáv → céges érvek + ajánlatkérés → A mangalica útja (videóhelyekkel) → lakossági kiemelt termékek + kiszállítás és átvétel → céges referenciák → bizalmi sáv, díjak, értékelések → záró kettős CTA, kapcsolat.
- **Megkülönböztetés:** lakossági szekció = krém/papír háttér, céges szekció = arculati sárga.
- **Főmenü:** Webshop, Cégeknek, Ajándékcsomagok, A mangalica útja, Receptek, Kapcsolat. A Szállítás a láblécben és a mobilmenüben maradt.
- **Egyetlen ajánlatkérő útvonal:** minden céges CTA a `cegeknek.html#ajanlat` űrlapra visz (a céges ajándék oldalé is).
- **Szín:** a fő sárga az arculati kézikönyv szerinti `#E3AF00` (korábban `#CE8900`), az egész demóban.
- **Nyitott:** hero-videó, partnerlogók (hozzájárulás), B2B árak és feltételek, a mintabolt nyitvatartása, DIN Next LT Pro webes licenc (addig Oswald + Manrope). A hírlevél-sáv, a receptajánló és a járatkártyák lekerültek a főoldalról.
- **Még nincs átvezetve a demó többi részén:** a Selyemgubó Szociális Szövetkezet mint cégadat a pénztárban és az ÁSZF-sablonban. (A személyes átvétel 2026-11-26 óta a pénztárban is megvan, lásd lent.)

## Termékfotók és kategóriaoldalak (2026-11-17)

- **Saját fotók:** a 2026-11-17-i fotózás (Kálmán Attila) anyagából 60 termék kapott új fő képet, többségük 2–3 képes galériát is (`assets/img/foto/termek/`, `BG.photos` a `data.js`-ben). Hozzárendelés, bizonytalan azonosítások és kimaradt termékek: [FOTOK.md](FOTOK.md).
- **Képarány:** a termékkártya és a termékoldal 1:1 (a brief szerint), a termékoldalon bélyegképes galéria.
- **Kategóriaoldalak:** fekvő kategóriakép, a bal harmad sötét és nyugodt a feliratnak, jobb alsó sarokban közeli részletkép (metszéslap, márványozottság, füstölt felület). Az „Összes termék” oldal is kapott fejlécképet. A főoldali kategóriacsempék ugyanezeket a képeket használják.
- **Karácsonyi csomagok:** Mangalica Ízelítő, Hagyomány Ízei, Mangalica Örökség (Petra listája szerinti tartalom és ár), a főoldali ajándéksávban is.
- **Rejtett termékek:** a 11 termék, amelyről nincs fotó (2026-11-18 este), egyelőre nem látszik az oldalon (`BG.hidden` a `data.js` végén). A blokk a kapcsolódó ajánlókat, recepteket, a változatválasztót és az Uzsonnacsomag alkalmat is rendbe teszi. Visszakapcsolás: törölni az azonosítót a listából.

## Ügyfél-visszajelzések átvezetése (2026-11-20)

- Karácsonyi kínálat Petra 11-20-i levele szerint: Mangalica ajándékdoboz (10 termék, 15 000 Ft), Hagyomány Ízei (12 termék, 34 000 Ft), Mangalica Örökség (fa doboz, 10 termék, 32 000 Ft), Nagy ajándékdoboz (fa doboz, 14 termék, 49 000 Ft). A fotók Kálmán Attila kreatívjai alapján párosítva.
- Ajándékkártyák láthatók (5 000 / 10 000 / 20 000 Ft), az ügyfél grafikájával.
- Fotójavítások Petra azonosításai alapján (dagadó ↔ oldalas, téliszalámi, formázott szalonna, grillkolbászok) – részletek: [FOTOK.md](FOTOK.md).
- Első partnerlogó a főoldali referenciafalon: The Club Avalon (hozzájárulás: Avalon Park Kft., 2026-11-18).

## Személyes átvétel Gesztelyen (2026-11-26)

Petra 11-26-i levele alapján:

- **Hely és idő:** 3715 Gesztely, Aradi u. 22.; hétfőtől csütörtökig 7:00–15:00, pénteken 7:00–13:00 (`BG.pickup` a `data.js`-ben).
- **Helyszíni fizetés:** készpénz, bármilyen bankkártya, ajándékkártya.
- **Pénztár:** új „2 · Átvétel” lépés (Házhozszállítás / Személyes átvétel Gesztelyen). Átvételnél eltűnik a szállítási cím és a járatnap, megjelenik a számlázási cím (a számlán kötelező), a fizetésnél a „Készpénz a sofőrnél” helyett „Fizetés átvételkor Gesztelyen” áll. A kosárból is indítható (`penztar.html?atvetel=gesztely`), település és minimum nélkül.
- **Köszönőoldal:** átvételi kártya és átvételi lépések. A rendelés `mode: 'pickup'`, `zone: 'pickup'`, nap nélkül, ezért nem kerül a sofőr járatlistájára és a járatnaphoz kötött komissiózó listára.
- **Szövegek frissítve:** főoldal (mintabolt-kártya), Szállítás, Kapcsolat, Fizetési módok (új kártya), városi oldalak GYIK-ja.
- **Nyitott:** mikortól vehető át a rendelés, kell-e előre jelezni, van-e minimum személyes átvételnél (a demó most minimum nélkül engedi), hogyan értesítjük a vásárlót, és kell-e az adminban külön „átvételre vár” lista.

## Pótfotók és véres hurka (2026-12-15)

- Kálmán Attila 12-11-i pótfotói alapján **látszik** a Frédi szelet, a nyelves felvágott és a bőségtál; a chilis párizsi és a Hagyomány Ízei új fő képet, az ajándékkártyák ünnepi galériaképet kaptak. Részletek: [FOTOK.md](FOTOK.md).
- **Véres hurka** (3 990 Ft/kg) felvéve, fotóval, de rejtve, amíg az összetevők és a tárolási adatok hiányoznak.

## Éles webshop

Az éles WordPress + WooCommerce kód a `wordpress` ágon van (sablon és a `bg-core` bővítmény, benne a munkatársi admin: Bio-Goods kezelő szerepkör, Mai nap, járatlista, komissió). A demó `/admin/` oldalai ennek a látványtervei.

## Futtatás

Nincs build lépés, sima HTML/CSS/JS.

```bash
npx serve .          # vagy: python3 -m http.server 8000
```

A fájl közvetlen megnyitásával (`file://`) is működik. Telepíthető GitHub Pages-re és Netlify-ra is, gyökérből vagy `/biogoods/` alútvonalról.

## Szerkezet

```
index.html            főoldal
termekek.html         lista: ?kategoria= · ?alkalom= · ?q=
termek.html?id=       termékoldal
kosar.html · penztar.html · koszonjuk.html · fiokom.html
szallitas.html · varos.html?v= · fizetes.html · gyik.html
a-gazdasag.html · dijaink.html · receptek.html · recept.html?id=
cegeknek.html · ceges-ajandek.html · kapcsolat.html · aszf.html · 404.html
admin/                járatlista, komissió, zónák
assets/js/data.js     termékek, kategóriák, zónák, települések, receptek
assets/js/app.js      teljes logika
assets/css/styles.css arculat (fekete #161615 · arany #CE8900 · krém #F5F0E6; Oswald + Manrope)
```

## Demóadatok – élesítés előtt az ügyféllel véglegesítendő

- A szállítás pontosan a mostani webshop szerint működik (`BG.towns` a `data.js`-ben, 2026-11-02): a OneMin 92 szállítási régiója 85 településre és 104 járatra bontva, járatonkénti minimummal (pl. Budapest: kedd 10 000 Ft, péntek 5 000 Ft), a november 5-i dunántúli egyszeri járattal; rendelés a kiszállítást megelőző napon délig; szállítási díj nincs.
- Irányítószámok: hu-postal-codes (Magyar Posta-lista, MIT). Pallagnak és a Szentjakab Parknak nincs saját irányítószáma, ezek név alapján kereshetők. Megerősítendő: a /terulet oldal „Tiszalök”-öt említ, a régiók között viszont Tiszalúc szerepel.
- Megerősítve (2026-11-02): saját hűtött autók és sofőrök; csak a listán szereplő településekre; személyes átvétel ~~nincs~~ – 2026-11-08 óta van, Gesztelyen (lásd: Személyes átvétel); cégadatok a cégjegyzékből (BIO-GOODS Kft., 05-09-023530 – a cégnév megerősítendő); elérhetőség H–Cs 7–15, P 7–13 (Google-cégprofil).
- Tárolás, eltarthatóság, csomagolás. A kiszerelések, árak, összetevők és allergének a bgmangalica.hu OneMin-katalógusából valók (2026-11-02).
- A kilóár öt terméknél nem egyezik az ár és a kiszerelés hányadosával. Ezeket az ügyféllel javítani kell: dobozos kenőmájas (kiírt 6100, valós 6400 Ft/kg), tömlős kenőmájas (6100 vs. 5826), tepertőkrém (6500 vs. 6600), chilis rilette (6700 vs. 7000), abált szalonna (5700 vs. 5667). A demó most a kiírt értéket mutatja.
- A kocsonyacsomag összetevői a forrásban sem szerepelnek.
- SZÉP-kártya alszámla, számlázás, súlyeltérés elszámolása – a nyitott kérdések az ügyfél-adatbekérőben.
- Díjak, cégadatok, jogi szövegek (ügyvéd véglegesíti).

A termékfotók a mostani webshopból származnak (az ügyfél jóváhagyásával). A termékmegjelenítések (kártya, termékoldal, kosár, ajánlók) fehér hátterű változatot használnak: `assets/img/termekek-feher/`, háttéreltávolítással (rembg: isnet-general-use, 3 képnél u2net). Az eredeti fotók maradnak a kategóriacsempéken és a fejlécekben. Fehér változat nincs: az ajándékutalványoknál és a Csibész/Kalandor grafikánál (grafikák), a füstölt virslinél (feliratos hirdetéskép) és a tepertőnél (közeli felvétel) – ezekhez új, egyszerű hátterű fotó kellene.

---
Készítette: [Stratos Webdesign](https://stratosweb.hu)

## Arculati minta (háttér)

A céges felületek (főoldali hero jobb fele és mobilon a céges blokk, a „Cégeknek” sávok, a záró „Konyhádra szabva” blokk és a cegeknek.html hero) nem teli sárgák, hanem papírszínen sűrűn szedett háromszög-mintát kapnak (a főoldali hero céges oldalán: átlátszó arculati sárga fátyol, rajta fekete minta, alatta látszik a videó). Teli sárga gomb nincs az oldalon: a sárga gombok átlátszóak, sárga peremmel. A minta az arculati kézikönyv 09. oldalán lévő arculati elem: a kézikönyv PDF-jéből vektorosan kiemelt 50 háromszögforma, hézagmentesen ismétlődő csempére újrarendezve (`assets/img/site/minta.svg`). A sűrűséget a `--minta-size`, a tompítást a `--minta-fatyol` változó állítja a `styles.css`-ben. A céges szekciók mintája a fölöttük, illetve alattuk lévő szekció háttérszínét veszi fel (fent a fölötte, lent az alatta lévőét, a kettő között hosszú függőleges színátmenettel), mintha a szomszéd folyna át bele. A szöveges blokkok mögött nincs minta: az `app.js` (mintaKivagas) a blokkok tényleges helyéből egy elmosott szélű SVG-maszkot rajzol (átmenet: desktopon 145 px, mobilon 80 px), és ezt újraszámolja átméretezéskor.

## Termékadatlap (összetevők, allergének, tárolás)

Forrás: a Bio-Goods „Új weboldal termékek” Google-táblázata (2026-11-17, Petra továbbította). A `data.js` végén lévő `BG.adatlap` objektum tartalmazza termékenként: összetevők, allergének, hőkezelési igény, csomagolás, tárolási hőmérséklet, szavatosság, felbontás utáni eltarthatóság, fagyaszthatóság, valamint a választható kivitelt (pl. egészben / szeletelve; bőrös / bőr nélkül / kockázva; darabolva / félbe / egészben). A termékoldal „Termékadatok” és „Tárolás és elkészítés” füle ebből épül; a választott kivitel a kosárban, a pénztárban, a rendelésben és a komissiózó listán is megjelenik.
