/*
 * Bio-Goods demo webshop – adatok
 * ---------------------------------------------------------------
 * A termékek, árak, kiszerelések és a települési minimumok a
 * bgmangalica.hu mostani (OneMin) webshopjából származnak (2026. november).
 * A járatok, minimumok és termékadatok a bgmangalica.hu OneMin-adataiból valók (2026-11-02).
 * A hiányzó mezők [megerősítendő] jelöléssel szerepelnek.
 */
window.BG = window.BG || {};

BG.categories = [
  { id: 'tokehusok', hero: true, heroAlt: 'Mangalica tőkehúsok válogatása sötét palán: karaj, tarja, comb, lapocka és szűzpecsenye', detailAlt: 'Márványozott mangalicatarja vágódeszkán', name: 'Tőkehúsok', sub: 'Tarja, karaj, szűz, oldalas, csülök', img: 'csontos-tarja',
    intro: 'Tarja, karaj, szűz, comb, oldalas, csülök – a saját tenyészetünkből. A mangalica húsát a márványozottság teszi szaftossá: sütéshez, grillhez és lassú főzéshez is.' },
  { id: 'kolbaszok', hero: true, heroAlt: 'Mangalica turista egészben és szeletelve, színes borssal', detailAlt: 'Füstölt csípős szalámi metszéslapja', name: 'Kolbászok, szalámik', sub: 'Füstölt, csemege, csípős, téli', img: 'fustolt-csemege-kolbasz',
    intro: 'Bükkfán füstölt kolbászok, téli- és paprikás szalámi, turista, grillkolbász – hagyományos fűszerezéssel, mangalicahúsból.' },
  { id: 'szalonnak', hero: true, heroAlt: 'Füstölt mangalicasonka, a metszéslapon jól látszik a márványozottság', detailAlt: 'Kolozsvári szalonna füstölt felülete', name: 'Szalonnák, füstöltek', sub: 'Kolozsvári, abált, füstölt sonka', img: 'kolozsvari-szalonna',
    intro: 'Kolozsvári, abált, sós és füstölt szalonna, füstölt sonka és oldalas a gesztelyi füstölőből.' },
  { id: 'felvagottak', hero: true, heroAlt: 'Füstölt párizsi egészben és szeletelve', detailAlt: 'Füstölt párizsi metszéslapja fa vágódeszkán', name: 'Felvágottak, kenhetők', sub: 'Párizsi, májas, tepertőkrém, rilette', img: 'parizsi',
    intro: 'Párizsi, virsli, uzsonnasonka, kenőmájas, tepertőkrém és rilette – reggelire, uzsonnára, hidegtálra.' },
  { id: 'hagyomanyos', hero: true, heroAlt: 'Hurka és sütőkolbász a régi piaci mérleg előtt', detailAlt: 'Rakott fej metszéslapja', name: 'Hagyományos', sub: 'Hurka, sütőkolbász, zsír, tepertő', img: 'hurka',
    intro: 'Hurka, sütőkolbász, mangalicazsír, tepertő, rakott fej és csülöksajt – a disznótoros ízek egész évben.' },
  { id: 'ajandek', hero: true, heroAlt: 'Bio-Goods ajándékdoboz fa dobozban, ünnepi tálalásban', detailAlt: 'Mangalica ajándékdoboz papír díszdobozban, zöld szalaggal', name: 'Ajándékok', sub: 'Dobozok, bőségtál, ajándékkártya', img: 'ajandekdoboz-10',
    intro: 'Összeállított ajándékdobozok, karácsonyi csomagok, bőségtál és ajándékkártya – karácsonyra, céges ajándéknak.' }
];

BG.occasions = [
  { id: 'reggelire', hero: 'alkalom-reggelire', name: 'Reggelire', img: 'parizsi', intro: 'Felvágottak, májasok és krémek a reggeli asztalra.' },
  { id: 'kerti-parti', hero: 'alkalom-kerti-parti', name: 'Kerti parti', img: 'bbq-oldalas', intro: 'Grillkolbász, tomahawk, BBQ oldalas és hamburgerhús – minden, ami a rácsra kell, egy rendeléssel.' },
  { id: 'disznotoros', hero: 'alkalom-disznotoros', name: 'Disznótoros', img: 'hurka', intro: 'Hurka, sütőkolbász, kocsonyának és zsírnak való – a téli szezon klasszikusai.' },
  { id: 'akciok', hero: 'alkalom-akciok', name: 'Akciók', img: 'zsirnakvalo', intro: 'Aktuális ajánlataink, amíg a készlet tart.' }
];

/* p(id, név, kategória, alkalmak, kiszerelés, ár, Ft/kg, extra) */
(function () {
  const L = [];
  const p = (id, name, cat, occ, pack, price, unit, x) =>
    L.push(Object.assign({ id, name, cat, occ: occ || [], pack, price, unit: unit || null, img: id }, x || {}));

  /* Tőkehúsok */
  p('szuz', 'Szűzpecsenye', 'tokehusok', [], '1 db (kb. 400 g)', 3600, 9000, { ingr: 'Mangalica szűzpecsenye', cw: false });
  p('csontos-karaj', 'Csontos karaj', 'tokehusok', [], '500 g', 3550, 7100, { ingr: 'Mangalica karaj, csontos' });
  p('karaj-csont-nelkul', 'Karaj csont nélkül', 'tokehusok', [], '500 g', 4100, 8200, { ingr: 'Mangalica karaj' });
  p('csontos-tarja', 'Csontos tarja', 'tokehusok', ['kerti-parti'], '500 g', 3550, 7100, { ingr: 'Mangalica tarja, csontos', variant: 'tarja-csont-nelkul',
    desc: 'A tarja a nyakrész, ahol a hús és a zsír rétegesen váltakozik. Csontosan sütve még szaftosabb: szeletelve grillre, egyben sütőbe.' });
  p('tarja-csont-nelkul', 'Tarja csont nélkül', 'tokehusok', ['kerti-parti'], '500 g', 4100, 8200, { ingr: 'Mangalica tarja', variant: 'csontos-tarja',
    desc: 'A tarja a nyakrész, ahol a hús és a zsír rétegesen váltakozik. Csont nélkül szeletelhető rostélyosnak, pecsenyének, gyrosnak.' });
  p('comb', 'Comb', 'tokehusok', [], '500 g', 2750, 5500, { ingr: 'Mangalica comb' });
  p('lapocka', 'Lapocka', 'tokehusok', [], '500 g', 2750, 5500, { ingr: 'Mangalica lapocka' });
  p('oldalas', 'Oldalas', 'tokehusok', [], '500 g', 2050, 4100, { ingr: 'Mangalica oldalas' });
  p('bbq-oldalas', 'BBQ oldalas', 'tokehusok', ['kerti-parti'], '1 kg', 5500, 5500, { ingr: 'Mangalica oldalas', tag: 'Grillre' });
  p('dagado', 'Dagadó', 'tokehusok', ['disznotoros'], 'kb. 1,3 kg', 5590, 4300, { ingr: 'Mangalica dagadó' });
  p('csulok', 'Csülök', 'tokehusok', ['disznotoros'], '1,5 kg', 5550, 3700, { ingr: 'Mangalica csülök, csontos' });
  p('csulok-csont-nelkul', 'Csülök csont nélkül', 'tokehusok', [], '500 g', 2400, 4800, { ingr: 'Mangalica csülök' });
  p('daralthus', 'Darálthús (70% hús)', 'tokehusok', [], '500 g', 2400, 4800, { ingr: 'Mangalica hús 70%, mangalica szalonna' });
  p('csaszarhus', 'Császárhús', 'tokehusok', [], '500 g', 2300, 4600, { ingr: 'Mangalica császárhús' });
  p('tomahawk', 'Tomahawk szelet', 'tokehusok', ['kerti-parti'], '250 g', 2175, 8700, { ingr: 'Mangalica karaj, bordával', tag: 'Grillre' });
  p('t-bone', 'T-bone szelet', 'tokehusok', ['kerti-parti'], '250 g', 2175, 8700, { ingr: 'Mangalica karaj és szűz, csonttal', tag: 'Grillre' });
  p('hamburgerhus', 'Hamburgerhús (4 × 15 dkg)', 'tokehusok', ['kerti-parti'], '600 g (4 db)', 3480, 5800, { ingr: 'Mangalica hús 80%, mangalica füstölt szalonna 10%, mangalica szalonna 10%' });
  p('fredi-szelet', 'Frédi szelet', 'tokehusok', ['kerti-parti'], '1,6 kg', 11520, 7200, { ingr: 'Mangalica comb, étkezési só, sous-vide fűszerkeverék' });
  p('mangalica-maj', 'Mangalica máj', 'tokehusok', [], '500 g', 1450, 2900, { ingr: 'Mangalica máj' });
  p('husos-csont', 'Húsos csont', 'tokehusok', ['disznotoros'], '1 kg', 1650, 1650, { ingr: 'Mangalica húsos csont' });
  p('zsirnakvalo', 'Zsírnakvaló', 'tokehusok', ['disznotoros'], '1 kg', 2800, 2800, { ingr: 'Mangalica szalonna' });
  p('kocsonya-csomag', 'Kocsonya csomag', 'tokehusok', ['disznotoros'], '2,5 kg', 5000, 2000, { ingr: 'Mangalica kocsonyának való részek [pontos összetétel az ügyféltől]' });
  p('korom', 'Köröm', 'tokehusok', ['disznotoros'], '1 kg', 1600, 1600, { ingr: 'Mangalica köröm' });

  /* Akciók */
  p('zsirnakvalo-akcio', 'Zsírnakvaló AKCIÓ (5 kg)', 'tokehusok', ['akciok', 'disznotoros'], '5 kg', 9000, 1800, { img: 'zsirnakvalo', ingr: 'Bőr nélküli mangalica szalonna', tag: 'Akció' });
  p('korom-akcio', 'Köröm csomag AKCIÓ (5 kg)', 'tokehusok', ['akciok', 'disznotoros'], '5 kg', 5500, 1100, { old: 8000, ingr: 'Konyhakész mangalica köröm', tag: 'Akció' });

  /* Kolbászok, szalámik */
  p('fustolt-csemege-kolbasz', 'Füstölt csemege kolbász', 'kolbaszok', ['disznotoros'], '1 pár (450 g)', 4410, 9800, { ingr: 'Mangalica hús, mangalica szalonna, fűszerpaprika, étkezési só, fokhagyma, őrölt bors, őrölt kömény; bükkfán füstölve' });
  p('fustolt-csipos-kolbasz', 'Füstölt csípős kolbász', 'kolbaszok', [], '1 pár (300 g)', 2940, 9800, { ingr: 'Mangalica hús, mangalica szalonna, fűszerpaprika, étkezési só, fokhagyma, őrölt bors, őrölt kömény, chiliszósz; bükkfán füstölve', tag: 'Csípős' });
  p('miskolci-kolbasz', 'Füstölt miskolci kolbász (paprikamentes)', 'kolbaszok', [], '1 pár (450 g)', 4410, 9800, { ingr: 'Mangalica hús, mangalica szalonna, étkezési só, fokhagyma, őrölt bors, őrölt kömény; bükkfán füstölve' });
  p('csemege-snack-kolbasz', 'Füstölt csemege snack kolbász', 'kolbaszok', [], '150 g', 1635, 10900, { ingr: 'Mangalica hús, mangalica szalonna, nitrites só, téliszalámi-fűszer; bükkfán füstölve', allergen: 'nitrit' }),
  p('csipos-snack-kolbasz', 'Füstölt csípős snack kolbász', 'kolbaszok', [], '150 g', 1635, 10900, { ingr: 'Mangalica hús, mangalica szalonna, nitrites só, téliszalámi-fűszer, fűszerpaprika, chiliszósz; bükkfán füstölve', allergen: 'nitrit', tag: 'Csípős' });
  p('paprikas-szalami', 'Paprikás szalámi', 'kolbaszok', [], '200 g', 2380, 11900, { ingr: '80% darálthús, fűszerpaprika, nitrites só, fokhagyma, fűszerkömény, őrölt bors', allergen: 'nitrit' });
  p('csipos-paprikas-szalami', 'Csípős paprikás szalámi', 'kolbaszok', [], '200 g', 2380, 11900, { ingr: '80% darálthús, fűszerpaprika, nitrites só, fokhagyma, fűszerkömény, őrölt bors, chiliszósz', allergen: 'nitrit', tag: 'Csípős' });
  p('teliszalami', 'Téliszalámi', 'kolbaszok', [], '200 g', 2380, 11900, { ingr: '80% darálthús, nitrites só, szalámi-fűszerkeverék', allergen: 'nitrit' });
  p('mangalica-turista', 'Mangalica turista', 'kolbaszok', [], '100 g', 680, 6800, { ingr: '70% mangalica hús, mangalica szalonna, nitrites só, szoluprát, őrölt bors, fűszerpaprika, fokhagyma-granulátum, szegfűbors', allergen: 'nitrit' });
  p('grillkolbasz-magyaros', 'Grillkolbász (magyaros)', 'kolbaszok', ['kerti-parti'], '500 g', 3050, 6100, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, bors, fűszerpaprika, fokhagyma, őrölt bors, őrölt kömény, majoránna', allergen: 'nitrit', tag: 'Grillre' });
  p('grillkolbasz-bajor', 'Grillkolbász (bajor jellegű)', 'kolbaszok', ['kerti-parti'], '500 g', 3050, 6100, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, fokhagyma, őrölt bors, őrölt kömény, majoránna', allergen: 'nitrit', tag: 'Grillre' });
  p('debreceni-paros', 'Debreceni páros', 'kolbaszok', ['reggelire'], '500 g', 2900, 5800, { ingr: 'Mangalica hús, nitrites pácsó, debreceni fűszerkeverék', allergen: 'nitrit' });
  p('gesztelyi-paros', 'Gesztelyi páros', 'kolbaszok', ['reggelire'], '500 g', 2900, 5800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, fokhagyma, őrölt bors, őrölt kömény, majoránna', allergen: 'nitrit' });

  /* Szalonnák, füstöltek */
  p('kolozsvari-szalonna', 'Kolozsvári szalonna', 'szalonnak', [], '200 g', 1220, 6100, { ingr: 'Mangalica szalonna, étkezési só; bükkfán füstölve' });
  p('fustolt-csemege-szalonna', 'Füstölt csemege szalonna', 'szalonnak', [], '200 g', 1020, 5100, { ingr: 'Mangalica szalonna, étkezési só; bükkfán füstölve' });
  p('abalt-szalonna', 'Abált szalonna', 'szalonnak', ['disznotoros'], '300 g', 1700, 5700, { ingr: 'Mangalica császárszalonna, étkezési só, őrölt bors, fokhagyma, fűszerpaprika' });
  p('formazott-nyers-szalonna', 'Formázott nyers szalonna', 'szalonnak', [], '500 g', 1850, 3700, { ingr: 'Mangalica szalonna' });
  p('sos-szalonna', 'Sós szalonna', 'szalonnak', [], '500 g', 2300, 4600, { ingr: 'Mangalica szalonna, étkezési só' });
  p('fustolt-sonka', 'Füstölt sonka', 'szalonnak', ['reggelire'], '200 g', 1940, 9700, { ingr: 'Mangalica hús, étkezési só; bükkfán füstölve' });
  p('fott-fustolt-tarja', 'Főtt-füstölt tarja', 'szalonnak', ['reggelire'], '100 g', 980, 9800, { tag: 'Új', ingr: 'Mangalica tarja, ivóvíz, étkezési só, fokhagyma', desc: 'Új termékünk: főzött, majd füstölt mangalicatarja. 100 g-tól a kért mennyiségben csomagoljuk, szeletelve vagy egészben. Ára 9 800 Ft/kg.' });
  p('fustolt-oldalas', 'Füstölt oldalas / bordaporc', 'szalonnak', [], '500 g', 1900, 3800, { ingr: 'Mangalica oldalas, bordaporc, étkezési só; bükkfán füstölve' });
  p('angol-szalonna', 'Angol szalonna, szeletelve', 'szalonnak', ['reggelire'], '100 g', 780, 7800, { ingr: 'Mangalica hátszalonna, karaj, étkezési só' });

  /* Felvágottak, kenhetők */
  p('dobozos-kenomajas', 'Dobozos kenőmájas', 'felvagottak', ['reggelire'], '250 g', 1600, 6100, { ingr: 'Mangalica máj, vegyes belsőség, mangalica szalonna, vöröshagyma, nitrites pácsó, őrölt bors, majoránna', allergen: 'nitrit' });
  p('tomlos-kenomajas', 'Tömlős kenőmájas (kenhető)', 'felvagottak', ['reggelire'], '230 g', 1340, 6100, { ingr: 'Mangalica máj, vegyes belsőség, mangalica szalonna, vöröshagyma, nitrites pácsó, őrölt bors, majoránna', allergen: 'nitrit' });
  p('aszalt-szilvas-kenomajas', 'Aszalt szilvás kenőmájas (kenhető)', 'felvagottak', ['reggelire'], '230 g', 1340, 6100, { cw: false, ingr: 'Mangalica máj, vegyes belsőség, mangalica szalonna, vöröshagyma, nitrites pácsó, őrölt bors, majoránna, aszalt szilva', allergen: 'nitrit' }),
  p('parasztmajas', 'Parasztmájas (darabos)', 'felvagottak', ['reggelire'], '100 g', 610, 6100, { ingr: 'Mangalica máj, vegyes belsőség, mangalica szalonna, vöröshagyma, étkezési só, őrölt bors, majoránna, fűszerpaprika' });
  p('parizsi', 'Párizsi', 'felvagottak', ['reggelire'], '100 g', 680, 6800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, párizsi fűszerkeverék', allergen: 'nitrit' });
  p('chilis-parizsi', 'Chilis párizsi', 'felvagottak', ['reggelire'], '100 g', 680, 6800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, chilipehely, párizsi fűszerkeverék', allergen: 'nitrit', tag: 'Csípős' });
  p('fustolt-parizsi', 'Füstölt párizsi', 'felvagottak', ['reggelire'], '100 g', 680, 6800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, párizsi fűszerkeverék; bükkfán füstölve', allergen: 'nitrit' });
  p('nyelves-felvagott', 'Nyelves felvágott', 'felvagottak', ['reggelire'], '100 g', 680, 6800, { ingr: 'Mangalica hús, mangalica nyelv, párizsi fűszerkeverék, nitrites pácsó, őrölt fehérbors', allergen: 'nitrit' });
  p('uzsonnasonka', 'Uzsonnasonka', 'felvagottak', ['reggelire'], '100 g', 680, 6800, { ingr: 'Mangalica comb, nitrites pácsó, sonka-fűszerkeverék', allergen: 'nitrit' });
  p('virsli', 'Virsli', 'felvagottak', ['reggelire'], '5 pár (500 g)', 3400, 6800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, virsli-fűszerkeverék. Nem tartalmaz szóját!', allergen: 'nitrit' });
  p('fustolt-virsli', 'Füstölt virsli', 'felvagottak', ['reggelire'], '5 pár (500 g)', 3400, 6800, { ingr: 'Mangalica hús, mangalica szalonna, nitrites pácsó, virsli-fűszerkeverék; bükkfán füstölve. Nem tartalmaz szóját!', allergen: 'nitrit' });
  p('tepertokrem', 'Tepertőkrém', 'felvagottak', ['reggelire'], '1 db (250 g)', 1650, 6600, { ud: 1000, ingr: 'Mangalica tepertő, mustár, étkezési só, bors, vöröshagyma', allergen: 'mustár' });
  p('fokhagymas-rilette', 'Fokhagymás rilette', 'felvagottak', ['reggelire'], '500 g', 3350, 6700, { ingr: 'Mangalica zsír, mangalica lapocka, fokhagyma, étkezési só' });
  p('chilis-rilette', 'Chilis rilette', 'felvagottak', ['reggelire'], '250 g', 1750, 6700, { ingr: 'Mangalica zsír, mangalica lapocka, füstölt szalonna bőr nélkül, akácméz, étkezési só, fűszerpaprika, chiliaroma, őrölt kömény', tag: 'Csípős' });

  /* Hagyományos */
  p('hurka', 'Hurka', 'hagyomanyos', ['disznotoros'], '1 kg', 3990, 3990, { ingr: 'Főtt máj, fej, belsőség, rizs, vöröshagyma, étkezési só, majoránna, őrölt bors, fűszerpaprika, kömény' });
  // 2026-12-11: új termék (Szűcs Csaba levele, Petra továbbította): 3 990 Ft/kg, a régi webshopon már rendelhető. 2026-12-22: Artúr kérésére látszik; az összetevők, allergének és a tárolás még hiányzik (Petrától kell).
  p('veres-hurka', 'Véres hurka', 'hagyomanyos', ['disznotoros'], '1 kg', 3990, 3990, { ingr: 'Főtt belsőség, sertésvér, rizs, vöröshagyma, étkezési só, morzsolt majoranna, őrölt bors, fűszerpaprika, őrölt kömény, őrölt szegfűbors', allergen: 'Az allergénekről kérdezz minket rendelés előtt: 06 70 947 0077' });
  p('sutokolbasz', 'Sütőkolbász', 'hagyomanyos', ['disznotoros'], '1 kg', 4800, 4800, { ingr: 'Mangalica hús, mangalica szalonna, fűszerpaprika, nitrites só, fokhagyma, bors, kömény', allergen: 'nitrit' });
  p('teperto', 'Tepertő', 'hagyomanyos', ['disznotoros'], '100 g', 870, 8700, { ingr: 'Mangalica szalonna, étkezési só' });
  p('zsir-05kg', 'Mangalicazsír, 0,5 kg', 'hagyomanyos', ['disznotoros'], '500 g', 1300, 2600, { ingr: 'Mangalica zsírszalonna, étkezési só' });
  p('zsir-1kg', 'Mangalicazsír', 'hagyomanyos', ['disznotoros'], '1 kg', 2500, 2500, { ingr: 'Mangalica zsírszalonna, étkezési só' });
  p('zsir-5kg', 'Mangalicazsír, 5 kg', 'hagyomanyos', ['disznotoros'], '5 kg', 10000, 2000, { ingr: 'Mangalica zsírszalonna, étkezési só' });
  p('rakott-fej', 'Rakott fej', 'hagyomanyos', ['disznotoros'], '100 g', 520, 5200, { ingr: 'Mangalica fejhús, abált lé, fokhagyma, fűszerpaprika, étkezési só, őrölt bors, őrölt kömény' });
  p('csuloksajt', 'Csülöksajt', 'hagyomanyos', ['disznotoros'], '100 g', 520, 5200, { ingr: 'Mangalica főtt első csülök, abált lé, fokhagyma, étkezési só, őrölt bors, őrölt kömény' });
  p('tepett-hus', 'Tépett hús', 'hagyomanyos', ['kerti-parti'], '500 g', 3350, 6700, { ingr: 'Mangalica hús, mangalica zsír, étkezési só, worcestershire-szósz, szójaszósz, fűszerpaprika, fokhagyma, őrölt bors, őrölt kömény, koriander, római kömény, ketchup, oregánó, majoránna, vöröshagyma, cukor, mustár', allergen: 'mustár, szója' });

  /* Ajándékok */
  /* Karácsonyi ajándékcsomagok 2026 – Petra 2026-11-20-i levele (Kálmán Attila kreatívjaihoz): név, ár, termékszám.
     Fotó: 2026-11-17. A korábbi „Mangalica Ízelítő” neve Hagyomány Ízei lett; az Ajándékdoboz KICSI (32 000 Ft, 10 féle) = Mangalica Örökség,
     az Ajándékdoboz NAGY (49 000 Ft, 14 féle) = Nagy ajándékdoboz. A 12 termékes ajándékdoboz (22 000 Ft) kikerült. */
  p('ajandekdoboz-10', 'Mangalica ajándékdoboz (10 féle termékkel)', 'ajandek', [], 'papír díszdobozban', 15000, null, { tag: 'Karácsony', ingr: '1 csomag csemege snack kolbász, 1 csomag csípős snack kolbász, 0,5 kg zsír, 25 dkg rilette, 25 dkg kenőmájas, 20 dkg kolozsvári szalonna, 20 dkg parasztmájas, 2 pár virsli, 10 dkg füstölt sonka, 1 doboz tepertőkrém', desc: 'Tíz kedvencünk fehér papír díszdobozban, zöld szalaggal: krémek, kolbász, szalonna és virsli – kézbe adható ajándék.' });
  p('hagyomany-izei', 'Hagyomány Ízei ajándékcsomag', 'ajandek', [], 'papír tasakban, 12 termék', 34000, null, { tag: 'Karácsony', ingr: '1 kg zsír, 1 db füstölt hátsó csülök, 1 pár csemege kolbász, 1 pár miskolci kolbász, 1 pár csípős kolbász, 1 pár aszalt szilvás–fahéjas kolbász, 1 kis doboz rilette, 1 doboz tepertő, kb. 0,5 kg kolozsvári szalonna, 0,6 kg csemege szalonna, 1 csomag snack kolbász, 1 tömlős májkrém (aranyszínű tömlőben)', desc: 'A disznótoros asztal klasszikusai egy fekete Bio-Goods tasakban: füstölt csülök, négyféle kolbász, kétféle szalonna, májkrém, zsír és tepertő.' });
  p('mangalica-orokseg', 'Mangalica Örökség ajándékcsomag', 'ajandek', [], 'fa díszdobozban, 11 termék', 32000, null, { tag: 'Karácsony', ingr: '1 db tömlős májas, 1 doboz rilette (25 dkg), 1 doboz tepertőkrém (25 dkg), 30 dkg abált szalonna, 1 pár csípős kolbász, 1 pár csemege kolbász, 20 dkg kolozsvári szalonna, 10 dkg füstölt sonka szelet, 0,5 kg virsli, 25 dkg parasztmájas, 20 dkg paprikás szalámi szelet', desc: 'Gravírozott fa díszdobozban, piros szalaggal: krémek, szalonnák, kolbászok és szeletelt felvágottak – a doboz az ünnepek után is megmarad.' });
  p('ajandekdoboz-nagy', 'Nagy ajándékdoboz', 'ajandek', [], 'fa díszdobozban, 14 termék', 49000, null, { tag: 'Karácsony', ingr: '1 db tömlős májas, 1 doboz rilette (25 dkg), 1 pár csípős kolbász, 1 pár csemege kolbász, 1 pár miskolci kolbász, 30 dkg kolozsvári szalonna, 30 dkg csemege szalonna, 30 dkg abált szalonna, 30 dkg füstölt sonka szelet, 20 dkg téliszalámi szelet, 20 dkg paprikás szalámi szelet, 2 × 0,5 kg virsli (sima és füstölt), 30 dkg párizsi szelet, 30 dkg uzsonnasonka szelet', desc: 'A legbővebb válogatásunk: 14 vákuumcsomagolt termék gravírozott fa díszdobozban – családi ünnepre, céges köszönetnek.' });
  p('bosegtal', 'Bőségtál', 'ajandek', [], '2,2 kg', 25990, null, { ingr: 'Kenőmájas, tepertőkrém, miskolci kolbász, füstölt csemege kolbász, tepertő, füstölt sonka' });
  p('ajandekkartya-5000', 'Ajándékkártya 5 000 Ft', 'ajandek', [], '1 db', 5000, null, { ingr: '5 000 Ft értékben levásárolható', giftcard: true, desc: 'A Bio-Goods Mangalica teljes kínálatára beváltható ajándékutalvány. Készpénzre nem váltható; egyszer használható fel, a fennmaradó összeg nem írható jóvá.' });
  p('ajandekkartya-10000', 'Ajándékkártya 10 000 Ft', 'ajandek', [], '1 db', 10000, null, { ingr: '10 000 Ft értékben levásárolható', giftcard: true, desc: 'A Bio-Goods Mangalica teljes kínálatára beváltható ajándékutalvány. Készpénzre nem váltható; egyszer használható fel, a fennmaradó összeg nem írható jóvá.' });
  p('ajandekkartya-20000', 'Ajándékkártya 20 000 Ft', 'ajandek', [], '1 db', 20000, null, { ingr: '20 000 Ft értékben levásárolható', giftcard: true, desc: 'A Bio-Goods Mangalica teljes kínálatára beváltható ajándékutalvány. Készpénzre nem váltható; egyszer használható fel, a fennmaradó összeg nem írható jóvá.' });

  BG.products = L;
})();

/* Keresztajánlás: mi illik egy termékhez (termékoldal, kosár, mini-kosár). Termékszintű lista felülírja a kategóriaszintűt. */
BG.pairByCat = {
  tokehusok: ['zsir-1kg', 'grillkolbasz-magyaros', 'kolozsvari-szalonna', 'fustolt-csemege-kolbasz'],
  kolbaszok: ['kolozsvari-szalonna', 'tepertokrem', 'paprikas-szalami', 'fustolt-sonka'],
  szalonnak: ['fustolt-csemege-kolbasz', 'tepertokrem', 'parasztmajas', 'teliszalami'],
  felvagottak: ['fustolt-sonka', 'teliszalami', 'tepertokrem', 'kolozsvari-szalonna'],
  hagyomanyos: ['sutokolbasz', 'hurka', 'zsir-1kg', 'abalt-szalonna'],
  ajandek: ['ajandekkartya-5000', 'bosegtal', 'fustolt-csemege-kolbasz', 'teliszalami']
};
BG.pairByProduct = {
  'csemege-snack-kolbasz': ['csipos-snack-kolbasz', 'teliszalami', 'mangalica-turista', 'tepertokrem'],
  'aszalt-szilvas-kenomajas': ['tomlos-kenomajas', 'dobozos-kenomajas', 'parasztmajas', 'tepertokrem'],
  'csontos-tarja': ['bbq-oldalas', 'grillkolbasz-magyaros', 'zsir-1kg', 'kolozsvari-szalonna'],
  'tarja-csont-nelkul': ['grillkolbasz-magyaros', 'bbq-oldalas', 'zsir-1kg', 'kolozsvari-szalonna'],
  'bbq-oldalas': ['grillkolbasz-bajor', 'tomahawk', 'hamburgerhus', 'csontos-tarja'],
  'tomahawk': ['t-bone', 'bbq-oldalas', 'grillkolbasz-magyaros', 'hamburgerhus'],
  't-bone': ['tomahawk', 'bbq-oldalas', 'grillkolbasz-magyaros', 'hamburgerhus'],
  'grillkolbasz-magyaros': ['grillkolbasz-bajor', 'tomahawk', 'bbq-oldalas', 'hamburgerhus'],
  'grillkolbasz-bajor': ['grillkolbasz-magyaros', 'bbq-oldalas', 'hamburgerhus', 'tomahawk'],
  'hamburgerhus': ['grillkolbasz-magyaros', 'kolozsvari-szalonna', 'bbq-oldalas', 'tomahawk'],
  'hurka': ['sutokolbasz', 'zsir-1kg', 'teperto', 'abalt-szalonna'],
  'sutokolbasz': ['hurka', 'zsir-1kg', 'teperto', 'abalt-szalonna'],
  'zsirnakvalo': ['zsir-1kg', 'teperto', 'hurka', 'sutokolbasz'],
  'kocsonya-csomag': ['korom', 'husos-csont', 'csulok', 'hurka'],
  'parizsi': ['uzsonnasonka', 'virsli', 'tepertokrem', 'parasztmajas'],
  'virsli': ['fustolt-virsli', 'parizsi', 'uzsonnasonka', 'debreceni-paros'],
  'tepertokrem': ['teperto', 'kolozsvari-szalonna', 'parasztmajas', 'fokhagymas-rilette'],
  'ajandekdoboz-10': ['ajandekkartya-5000', 'hagyomany-izei', 'mangalica-orokseg', 'fustolt-csemege-kolbasz'],
  'mangalica-orokseg': ['ajandekdoboz-nagy', 'ajandekkartya-10000', 'ajandekdoboz-10', 'teliszalami'],
  'ajandekdoboz-nagy': ['mangalica-orokseg', 'ajandekkartya-20000', 'hagyomany-izei', 'teliszalami']
};

/* Ugyanaz a termék nagyobb kiszerelésben, jobb kilóárral – csak valódi párok */
BG.biggerPack = { 'zsir-1kg': 'zsir-5kg', 'zsirnakvalo': 'zsirnakvalo-akcio', 'korom': 'korom-akcio' };

/* Fehér hátterű termékfotók (assets/img/termekek-feher/, a mostani fotókból háttéreltávolítással). A többi termék az eredeti fotót használja. */
BG.whiteImg = ['abalt-szalonna','ajandekdoboz-10','ajandekdoboz-kicsi','ajandekdoboz-nagy','ajandekdoboz-12','angol-szalonna','bbq-oldalas','bosegtal','chilis-parizsi','chilis-rilette','comb','csaszarhus','csipos-paprikas-szalami','csipos-snack-kolbasz','csontos-karaj','csontos-tarja','csulok','csulok-csont-nelkul','csuloksajt','dagado','daralthus','debreceni-paros','dobozos-kenomajas','fokhagymas-rilette','formazott-nyers-szalonna','fredi-szelet','fustolt-csemege-kolbasz','fustolt-csemege-szalonna','fustolt-csipos-kolbasz','fustolt-oldalas','fustolt-parizsi','fustolt-sonka','gesztelyi-paros','grillkolbasz-bajor','grillkolbasz-magyaros','hamburgerhus','hurka','husos-csont','karaj-csont-nelkul','kocsonya-csomag','kolozsvari-szalonna','korom','lapocka','mangalica-maj','mangalica-turista','miskolci-kolbasz','nyelves-felvagott','oldalas','paprikas-szalami','parasztmajas','parizsi','rakott-fej','sos-szalonna','sutokolbasz','szuz','t-bone','tarja-csont-nelkul','teliszalami','tepertokrem','tepett-hus','tomahawk','tomlos-kenomajas','uzsonnasonka','virsli','zsir-1kg','zsir-5kg','zsirnakvalo'];

/* Saját termékfotók – Kálmán Attila, 2026-11-17 (assets/img/foto/termek/, 1200×1200).
   Érték = képek száma: <id>.jpg a fő kép, <id>-2.jpg, <id>-3.jpg a galéria. Ahol nincs új fotó, marad a régi kép. */
BG.photos = { 'teliszalami': 2, 'chilis-parizsi': 2, 'fredi-szelet': 2, 'nyelves-felvagott': 1, 'bosegtal': 2, 'veres-hurka': 1, 'abalt-szalonna': 2, 'angol-szalonna': 2, 'bbq-oldalas': 2, 'chilis-rilette': 2, 'comb': 2, 'csaszarhus': 2, 'csipos-paprikas-szalami': 2, 'csipos-snack-kolbasz': 1, 'csontos-karaj': 2, 'csulok': 2, 'csulok-csont-nelkul': 2, 'csuloksajt': 1, 'dagado': 2, 'daralthus': 3, 'debreceni-paros': 2, 'dobozos-kenomajas': 2, 'fokhagymas-rilette': 1, 'formazott-nyers-szalonna': 1, 'fustolt-csemege-kolbasz': 1, 'fustolt-csemege-szalonna': 1, 'fustolt-csipos-kolbasz': 1, 'fustolt-oldalas': 2, 'fustolt-parizsi': 3, 'fustolt-sonka': 1, 'fustolt-virsli': 2, 'gesztelyi-paros': 1, 'grillkolbasz-bajor': 1, 'grillkolbasz-magyaros': 1, 'hagyomany-izei': 4, 'hamburgerhus': 2, 'hurka': 1, 'husos-csont': 2, 'karaj-csont-nelkul': 2, 'kocsonya-csomag': 3, 'kolozsvari-szalonna': 1, 'korom': 2, 'lapocka': 2, 'mangalica-maj': 2, 'miskolci-kolbasz': 2, 'oldalas': 3, 'parasztmajas': 2, 'parizsi': 1, 'rakott-fej': 1, 'sos-szalonna': 2, 'sutokolbasz': 2, 'szuz': 2, 't-bone': 2, 'tarja-csont-nelkul': 3, 'teperto': 1, 'tepertokrem': 1, 'tepett-hus': 2, 'tomahawk': 1, 'tomlos-kenomajas': 1, 'virsli': 2, 'zsirnakvalo': 2, 'csontos-tarja': 3, 'mangalica-turista': 3, 'uzsonnasonka': 3, 'ajandekdoboz-10': 3, 'mangalica-orokseg': 3, 'ajandekdoboz-nagy': 3, 'ajandekkartya-5000': 2, 'ajandekkartya-10000': 2, 'ajandekkartya-20000': 2, 'zsir-5kg': 1, 'aszalt-szilvas-kenomajas': 1, 'csemege-snack-kolbasz': 1, 'fott-fustolt-tarja': 1, 'zsir-1kg': 1, 'korom-akcio': 1, 'chilis-tepertokrem': 1, 'paprikas-szalami': 1 };
/* Emeld, ha egy meglévő nevű fotó tartalma cserélődik: ettől tölti újra a böngésző és a gyorsítótár (2026-12-23: Szűcs Csaba fotói). */
BG.photosV = 2;

/* Videók (assets/video/, 720×1280, H.264) – az ügyfél „02 Ügyféltől érkezett” mappájából. [fájlnév, felirat] */
BG.videos = {
  products: {
    'tomahawk': ['tomahawk-szelet', 'Így készül a tomahawk szelet'],
    'grillkolbasz-bajor': ['grillkolbasz-keszites', 'Így készül a grillkolbász'],
    'grillkolbasz-magyaros': ['grillkolbasz-keszites', 'Így készül a grillkolbász'],
    'dobozos-kenomajas': ['david-chef-kenomajas', 'Dávid chef kenőmájas szendvicse'],
    'tomlos-kenomajas': ['david-chef-kenomajas', 'Dávid chef kenőmájas szendvicse']
  },
  recipes: {
    'sonkas-zsemle': ['david-chef-uzsonna', 'Dávid chef: parizeres szendvics'],
    'mangalicaragu': ['lazar-chef-ragu', 'Lázár chef: mangalicaragu kamadóban, bográcsban']
  }
};

BG.featured = ['fustolt-csemege-kolbasz', 'kolozsvari-szalonna', 'csontos-tarja', 'grillkolbasz-magyaros', 'paprikas-szalami', 'tepertokrem', 'szuz', 'tomahawk'];

/* Szállítás – pontosan a mostani bgmangalica.hu (OneMin) szerint: kiszállítás kedd–péntek,
   rendelés a kiszállítást megelőző napon délig. Szállítási díj nincs, településenként egy rendelési minimum van, minden járatnapon ugyanannyi. */
BG.cutoffHour = 12;

BG.areas = [
  { id: 'pest', name: 'Budapest és környéke' },
  { id: 'borsod', name: 'Borsod-Abaúj-Zemplén' },
  { id: 'heves', name: 'Heves' },
  { id: 'hajdu', name: 'Hajdú-Bihar' },
  { id: 'szabolcs', name: 'Szabolcs-Szatmár-Bereg' },
  { id: 'dunantul', name: 'Dunántúl (november 5.)' }
];

/* Települések a OneMin 92 szállítási régiójából (2026-11-02): név, terület, járatok [{ day: 2 = kedd … 5 = péntek | date: egyszeri járat, min: rendelési minimum Ft }], irányítószámok (hu-postal-codes, Magyar Posta, MIT). */
BG.towns = [
  ['Biatorbágy', 'pest', [{ day: 2, min: 10000 }], ['2051']],
  ['Budakeszi', 'pest', [{ day: 2, min: 10000 }], ['2092']],
  ['Budaörs', 'pest', [{ day: 2, min: 10000 }], ['2040']],
  ['Budapest', 'pest', [{ day: 2, min: 10000 }, { day: 5, min: 10000 }], ['1']],
  ['Csömör', 'pest', [{ day: 5, min: 10000 }], ['2141']],
  ['Diósd', 'pest', [{ day: 2, min: 15000 }], ['2049']],
  ['Dunakeszi', 'pest', [{ day: 2, min: 10000 }], ['2120']],
  ['Érd', 'pest', [{ day: 2, min: 10000 }, { day: 5, min: 10000 }], ['2030']],
  ['Etyek', 'pest', [{ day: 2, min: 10000 }], ['2091']],
  ['Fót', 'pest', [{ day: 2, min: 20000 }], ['2151']],
  ['Gödöllő', 'pest', [{ day: 5, min: 20000 }], ['2100']],
  ['Gyál', 'pest', [{ day: 5, min: 10000 }], ['2360']],
  ['Halásztelek', 'pest', [{ day: 5, min: 10000 }], ['2314']],
  ['Kistarcsa', 'pest', [{ day: 5, min: 10000 }], ['2143']],
  ['Mogyoród', 'pest', [{ day: 5, min: 20000 }], ['2146']],
  ['Nagytarcsa', 'pest', [{ day: 5, min: 10000 }], ['2142']],
  ['Solymár', 'pest', [{ day: 2, min: 15000 }], ['2083']],
  ['Szentjakab Park', 'pest', [{ day: 5, min: 10000 }], []],
  ['Szigetszentmiklós', 'pest', [{ day: 5, min: 20000 }], ['2310']],
  ['Törökbálint', 'pest', [{ day: 2, min: 10000 }], ['2045']],
  ['Üröm', 'pest', [{ day: 2, min: 10000 }], ['2096']],
  ['Vecsés', 'pest', [{ day: 5, min: 20000 }], ['2220']],
  ['Veresegyház', 'pest', [{ day: 5, min: 15000 }], ['2112']],
  ['Alsózsolca', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3571']],
  ['Arnót', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3713']],
  ['Bekecs', 'borsod', [{ day: 4, min: 5000 }], ['3903']],
  ['Bőcs', 'borsod', [{ day: 5, min: 5000 }], ['3574']],
  ['Bodrogkeresztúr', 'borsod', [{ day: 4, min: 5000 }], ['3916']],
  ['Emőd', 'borsod', [{ day: 3, min: 5000 }], ['3432']],
  ['Encs', 'borsod', [{ day: 5, min: 10000 }], ['3860']],
  ['Felsőzsolca', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3561']],
  ['Gesztely', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3715', '3923']],
  ['Hernádkak', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3563']],
  ['Hernádnémeti', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3564']],
  ['Kazincbarcika', 'borsod', [{ day: 3, min: 5000 }], ['3700']],
  ['Kesznyéten', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3579']],
  ['Kistokaj', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3553']],
  ['Mád', 'borsod', [{ day: 4, min: 5000 }], ['3909']],
  ['Mályi', 'borsod', [{ day: 3, min: 10000 }, { day: 5, min: 10000 }], ['3434']],
  ['Mályinka', 'borsod', [{ day: 3, min: 10000 }], ['3645']],
  ['Mezőkövesd', 'borsod', [{ day: 3, min: 15000 }], ['3400']],
  ['Miskolc', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3500', '3501', '3508', '3515', '3516', '3517', '3518', '3519', '3521', '3524', '3525', '3526', '3527', '3528', '3529', '3530', '3531', '3532', '3533', '3534', '3535', '3558']],
  ['Monok', 'borsod', [{ day: 4, min: 5000 }], ['3905']],
  ['Nyékládháza', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3433']],
  ['Onga', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3562']],
  ['Sajóbábony', 'borsod', [{ day: 3, min: 5000 }], ['3792']],
  ['Sajóörös', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3586']],
  ['Sajószentpéter', 'borsod', [{ day: 3, min: 10000 }], ['3770']],
  ['Sajószöged', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3599']],
  ['Sárospatak', 'borsod', [{ day: 4, min: 40000 }], ['3950']],
  ['Szerencs', 'borsod', [{ day: 4, min: 5000 }], ['3900', '3902']],
  ['Tarcal', 'borsod', [{ day: 4, min: 5000 }], ['3915']],
  ['Tardona', 'borsod', [{ day: 3, min: 10000 }], ['3644']],
  ['Tiszalúc', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3565']],
  ['Tiszaújváros', 'borsod', [{ day: 3, min: 5000 }, { day: 5, min: 5000 }], ['3580']],
  ['Tokaj', 'borsod', [{ day: 4, min: 5000 }], ['3910']],
  ['Újcsanálos', 'borsod', [{ day: 2, min: 5000 }, { day: 5, min: 5000 }], ['3716']],
  ['Eger', 'heves', [{ day: 3, min: 10000 }], ['3300']],
  ['Gyöngyös', 'heves', [{ day: 2, min: 10000 }], ['3200', '3221', '3232', '3233']],
  ['Hatvan', 'heves', [{ day: 5, min: 20000 }], ['3000']],
  ['Maklár', 'heves', [{ day: 3, min: 10000 }], ['3397']],
  ['Ostoros', 'heves', [{ day: 3, min: 15000 }], ['3326']],
  ['Szihalom', 'heves', [{ day: 3, min: 5000 }], ['3377']],
  ['Szilvásvárad', 'heves', [{ day: 3, min: 10000 }], ['3348']],
  ['Bocskaikert', 'hajdu', [{ day: 4, min: 5000 }], ['4241']],
  ['Debrecen', 'hajdu', [{ day: 4, min: 5000 }], ['4000', '4002', '4024', '4025', '4026', '4027', '4028', '4029', '4030', '4031', '4032', '4033', '4034', '4042', '4063', '4078', '4079']],
  ['Görbeháza', 'hajdu', [{ day: 4, min: 5000 }], ['4075']],
  ['Hajdúböszörmény', 'hajdu', [{ day: 4, min: 5000 }], ['4074', '4086', '4220', '4224']],
  ['Hajdúhadház', 'hajdu', [{ day: 4, min: 20000 }], ['4242']],
  ['Pallag', 'hajdu', [{ day: 4, min: 5000 }], []],
  ['Polgár', 'hajdu', [{ day: 4, min: 5000 }], ['4090']],
  ['Téglás', 'hajdu', [{ day: 4, min: 20000 }], ['4243']],
  ['Vámospércs', 'hajdu', [{ day: 4, min: 10000 }], ['4287']],
  ['Nyíregyháza', 'szabolcs', [{ day: 4, min: 5000 }], ['4246', '4400', '4405', '4431', '4432', '4433', '4481', '4551']],
  ['Nyírtelek', 'szabolcs', [{ day: 4, min: 5000 }], ['4461']],
  ['Rakamaz', 'szabolcs', [{ day: 4, min: 5000 }], ['4465']],
  ['Tiszavasvári', 'szabolcs', [{ day: 4, min: 10000 }], ['4440']],
  ['Újfehértó', 'szabolcs', [{ day: 4, min: 5000 }], ['4244']],
  ['Balatonalmádi', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['8220']],
  ['Balatonfüred', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['8230']],
  ['Balatonkenese', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['8174']],
  ['Győr', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['9000', '9011', '9012', '9019', '9021', '9022', '9023', '9024', '9025', '9026', '9027', '9028', '9029', '9030']],
  ['Székesfehérvár', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['8000', '8019']],
  ['Velence', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['2481']],
  ['Veszprém', 'dunantul', [{ date: '2026-11-05', min: 10000 }], ['8200', '8411', '8412']]
].map(([name, zone, runs, zips]) => ({ name, zone, runs, zips, min: Math.min.apply(null, runs.map((r) => r.min)) }));

BG.recipes = [
  { id: 'tarja-grillen', title: 'Mangalicatarja grillen, fokhagymás páccal', meta: 'Grill', img: 'csontos-tarja', serves: '4 főre', prep: '15 perc', wait: '2 óra pácolás', cook: '15–20 perc',
    lead: 'A mangalica tarjáját a zsírrétegek viszik: ha nem sütöd túl, a grillen is szaftos marad. A titok a rövid, erős hő és a pihentetés.',
    ingredients: ['1 kg mangalica csontos tarja (2 csomag)', '4 gerezd fokhagyma', '2 evőkanál olvasztott mangalicazsír', '1 citrom leve', '1 teáskanál só', '1 teáskanál frissen őrölt bors', '1 teáskanál füstölt pirospaprika', '1 ág rozmaring'],
    shop: [['csontos-tarja', 2], ['zsir-1kg', 1]],
    steps: ['A tarját vágd kb. 2 cm vastag szeletekre. A csontos részeknél a csont mentén haladj.',
      'Keverd össze a zúzott fokhagymát, az olvasztott zsírt, a citromlevet és a fűszereket. Kend be vele a szeleteket, és pácold legalább 2 órát a hűtőben.',
      'Sütés előtt fél órával vedd ki a hűtőből, hogy szobahőmérsékletű legyen.',
      'Forró rácson oldalanként 4–5 percig süsd, majd tedd az indirekt zónára, amíg a maghőmérséklet eléri a 63 °C-ot.',
      'Vedd le, takard le lazán, és pihentesd 5 percig, mielőtt felszeleted.'],
    tip: 'Csontos tarjánál a csont melletti rész lassabban sül, ezért azt told az indirekt zónába tovább.' },
  { id: 'bbq-oldalas', title: 'BBQ oldalas lassan, füstön', meta: 'Grill', img: 'bbq-oldalas', serves: '4 főre', prep: '20 perc', wait: '1 éjszaka', cook: '3–4 óra',
    lead: 'A mangalica-oldalasnak idő kell: alacsony hőfokon, füstön puhul omlósra.',
    ingredients: ['2 kg mangalica BBQ oldalas', '2 evőkanál barna cukor', '1 evőkanál füstölt pirospaprika', '1 evőkanál só', '1 teáskanál őrölt bors', '1 teáskanál fokhagymapor', '200 ml barbecue-szósz'],
    shop: [['bbq-oldalas', 2]],
    steps: ['Húzd le az oldalas belső oldaláról a hártyát.', 'Keverd össze a száraz fűszereket, dörzsöld be vele a húst, és hagyd a hűtőben egy éjszakán át.', 'Indirekt hőn, 110–120 °C-on, füstfával süsd 3 órán át.', 'Kend meg a szósszal, és süsd még 30–40 percig, amíg ragacsos réteg nem képződik.', 'Pihentesd 10 percig, majd vágd szét a csontok mentén.'],
    tip: 'Ha a csontok végéről 1 cm-re visszahúzódott a hús, kész.' },
  { id: 'hurka-kolbasz', title: 'Hurka, sütőkolbász, párolt káposzta', meta: 'Disznótoros', img: 'hurka', serves: '4 főre', prep: '15 perc', wait: '–', cook: '45 perc',
    lead: 'A disznótoros klasszikus egyszerűen, sütőben – mangalicazsírral.',
    ingredients: ['1 kg mangalica hurka', '1 kg mangalica sütőkolbász', '2 evőkanál mangalicazsír', '1 kg savanyú káposzta', '1 fej vöröshagyma', '1 teáskanál köménymag'],
    shop: [['hurka', 1], ['sutokolbasz', 1], ['zsir-1kg', 1]],
    steps: ['A hurkát és a kolbászt tűzálló tálba tedd, locsold meg olvasztott zsírral, és szurkáld meg néhány helyen a kolbászt.', '200 °C-on süsd 35–40 percig, félidőben fordítsd meg.', 'Közben a hagymát zsíron dinszteld meg, add hozzá a kicsit átmosott káposztát és a köményt, és párold puhára.', 'Tálald forrón, mustárral és friss kenyérrel.'],
    tip: 'A hurkát ne szurkáld meg, mert kifolyik a töltelék.' },
  { id: 'zsirsutes', title: 'Házi zsírsütés mangalica zsírnakvalóból', meta: 'Alapok', img: 'zsir-1kg', serves: 'kb. 0,7 l zsír', prep: '20 perc', wait: '–', cook: '1,5–2 óra',
    lead: 'A mangalicazsír krémes, fehér és tartós – házilag is egyszerű kisütni, a végén tepertővel.',
    ingredients: ['1 kg mangalica zsírnakvaló', '1 dl víz', 'só ízlés szerint'],
    shop: [['zsirnakvalo', 1]],
    steps: ['Vágd a szalonnát 2 × 2 cm-es kockákra.', 'Széles, vastag aljú lábasba tedd a vízzel, és lassú tűzön, gyakran kevergetve olvaszd ki.', 'Amikor a kockák aranysárgák, süsd tovább, amíg a tepertő ropogós nem lesz.', 'Szűrd le a zsírt tiszta üvegekbe, a tepertőt sózd meg.'],
    tip: '' },
  // A videó feliratai alapján (2026-12-23). Az azonosító a régi maradt, hogy a meglévő linkek ne törjenek el.
  { id: 'sonkas-zsemle', title: 'Parizeres szendvics készítése', meta: 'Dávid chef · videó', img: 'parizsi', ratio: '16/9', video: true, pics: [['parizsi-fajtak', 'Mangalica párizsi: natúr, füstölt, chilis és nyelves']], serves: '1 szendvics', prep: 'pár perc', wait: '–', cook: '–',
    lead: 'Vajas, parizeres szendvics friss zöldségekkel, uzsonnára vagy az iskolatáskába. A videóban Dávid chef készíti el.',
    ingredients: ['fél ciabatta', 'mangalica párizsi, szeletelve', 'vaj', 'pár szelet paradicsom', 'pár vékony szelet kígyóuborka', 'jégsaláta', 'egy csipet tengeri só'],
    shop: [['parizsi', 1], ['reggelizo-csomag', 1]],
    steps: ['Vágd ketté a ciabattát, az egyik feléből lesz a szendvics. Ezt nyisd szét.', 'Kend meg vékonyan vajjal. Ha a gyerek jobban szereti, mehet rá több is.', 'Halmozd rá a párizsiszeleteket.', 'Tegyél rá pár szelet paradicsomot, jégsalátát és vékonyra vágott uborkát.', 'Sózd meg egy csipet tengeri sóval, és hajtsd össze.'], tip: '' },
  // Az ügyfél szendvicses képsorozata alapján (2026-12-23)
  { id: 'uzsonnasonkas-szendvics', title: 'Uzsonnasonkás szendvics', meta: 'Uzsonna', img: 'uzsonnasonka', pic: 'uzsonnasonkas-szendvics', ratio: '4/3', maxw: 820, pics: [['szendvics-retegei', 'A szendvics rétegei: pékáru, friss zöldségek, szeletelt sajt, mangalica felvágott, vaj vagy krémsajt']], serves: '1 szendvics', prep: 'pár perc', wait: '–', cook: '–',
    lead: 'Puha zsemle, friss zöldség, sajt és mangalica uzsonnasonka. Párizsival, szalámival vagy turistával is elkészítheted.',
    ingredients: ['1 puha teljes kiőrlésű zsemle vagy kovászos pékáru', 'mangalica uzsonnasonka, szeletelve', '1 szelet sajt', 'pár karika paradicsom', 'pár karika uborka', 'salátalevél', 'vaj vagy krémsajt'],
    shop: [['uzsonnasonka', 1]],
    steps: ['Vágd ketté a zsemlét, és kend meg az alját vajjal vagy krémsajttal.', 'Tedd rá a salátát, az uborkát és a paradicsomot.', 'Hajtogasd rá az uzsonnasonkát, és tegyél rá egy szelet sajtot.', 'Fedd be a zsemle tetejével.'], tip: '' },
  { id: 'mangalicaragu', title: 'Mangalicaragu kamadóban, bográcsban', meta: 'Lázár chef · videó', img: 'lapocka', video: true, serves: '6 főre', prep: '20 perc', wait: '–', cook: 'kb. 2 óra',
    lead: 'Lázár chef ünnepi fogása: kamadóba helyezett bográcsban, hickory füstölőfával ízesítve. A titok, hogy a kipirított szalonnára nem a hagyma, hanem a hús kerül – a hagyma csak a végén, így lesz krémes a szaft.',
    ingredients: ['mangalica lapocka, felcsíkozva, majd felkockázva', 'füstölt mangalica szalonna (bőrével együtt)', 'vöröshagyma', 'paradicsom', 'piros és zöld paprika', 'fokhagyma', '1 darab zeller', 'fűszerpaprika', 'őrölt kömény', 'frissen őrölt bors', '1 üveg vörösbor', 'nagy szemű tengeri só', 'hickory füstölőfa-chips'],
    shop: [['lapocka', 3], ['fustolt-csemege-szalonna', 1]],
    steps: [
      'Fűtsd fel a kamadót faszénnel, és helyezd bele a bográcsot.',
      'A kockázott füstölt mangalica szalonnát pirítsd ki a bográcsban – a bőre se maradjon ki, az is ízt ad.',
      'A kipirított szalonnára most ne a hagyma menjen, hanem a felkockázott lapocka: a pirított hús íze adja az étel alapját.',
      'Amikor a hús körbepirult, szórd a parázsra a hickory füstölőfa-chipset, zárd le a kamadót, a felső szellőzőt hagyd nyitva, és hagyd dolgozni a füstöt.',
      'Jöhet a fűszerpaprika, az őrölt kömény, a bors, majd a vörösbor.',
      'Add hozzá a fokhagymát, a zellert, a piros és zöld paprikát és a paradicsomot.',
      'A vöröshagyma a végére marad, pirítás nélkül – így krémesebb pörköltet kapsz. Sózd nagy szemű tengeri sóval.',
      'Fedd le alufóliával, és főzd kb. másfél órát, amíg a hús majdnem puha. Ezután vedd le a fóliát, és még kb. fél órán át rotyogtasd.',
      'Tálald, amikor a hús omlós és a szaft sűrű.'
    ],
    tip: 'Nem kell mindig lepirítani a hagymát: nyersen, a főzés végén hozzáadva szétfő, és krémesebb, selymesebb lesz tőle a szaft.' }
];

/* Termékdíjak – forrás: céges bemutató PDF (2026). */
BG.awards = [
  { id: 'dobozos-kenomajas', name: 'Mangalica kenőmájas', award: 'Budapesti Mangalica Fesztivál, 2018' },
  { id: 'virsli', name: 'Mangalica virsli', award: 'Év kiváló terméke, Szakmai Elit díj, 2022' },
  { id: 'fokhagymas-rilette', name: 'Fokhagymás rilette', award: 'SVÉT Gasztronómiai Fesztivál, II. hely, 2023' },
  { id: 'parizsi', name: 'Mangalica párizsi', award: 'Év kiváló terméke, 2024' }
];

BG.reviews = [
  { name: 'Gáborné Á.', text: 'A legfinomabb grillkolbászt készítik, évek óta tőlük vásárolunk. Mindig friss és nagyon finom.' },
  { name: 'Szilvi R.', text: 'Minden csillagos 5: termékek, kommunikáció, szállítás! Örülök, hogy megtaláltam ezt az oldalt.' },
  { name: 'Róbert T.', text: 'Amióta rájuk találtam, csak tőlük fogyasztok sertésterméket. Minden terméken érződik, hogy küldetésként élik meg, amit csinálnak.' }
];

// Termékadatlap – a Bio-Goods „Új weboldal termékek” táblázatából (2026-11-17): összetevők, allergének, tárolás, eltarthatóság, fagyaszthatóság, választható kivitel
BG.adatlap = {"aszalt-szilvas-kenomajas": {"ossz": "Mangalica máj, vegyes belsőség, mangalica szalonna, vöröshagyma, nitrites pácsó, őrölt bors, majoránna, aszalt szilva","allerg": "nitrit","csom": "tömlő","tar": "0–(+5) °C","szav": "30 nap","felb": "2–3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"csemege-snack-kolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, téliszalámi fűszerkeverék","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"szuz": {"ossz": "Mangalica szűz","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "12 hónap"},"csontos-karaj": {"ossz": "Mangalica karaj","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "10–12 hónap"},"karaj-csont-nelkul": {"ossz": "Mangalica karaj","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "12 hónap"},"csontos-tarja": {"ossz": "Mangalica tarja","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "8–10 hónap"},"tarja-csont-nelkul": {"ossz": "Mangalica tarja","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "9–12 hónap"},"comb": {"ossz": "Mangalica comb","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "12 hónap"},"lapocka": {"ossz": "Mangalica lapocka","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "8–12 hónap"},"oldalas": {"ossz": "Mangalica oldalas","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–9 hónap"},"bbq-oldalas": {"ossz": "Mangalica oldalas","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–9 hónap"},"dagado": {"ossz": "Mangalica dagadó","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"csulok": {"ossz": "Mangalica csülök","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"csulok-csont-nelkul": {"ossz": "Mangalica csülök","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "8–10 hónap"},"husos-csont": {"ossz": "Mangalica húsos csont","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "5 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "5–6 hónap"},"zsirnakvalo": {"ossz": "Mangalica zsírszalonna","tar": "0–(+5) °C","szav": "4 nap","fagyH": "-18 °C","opciok": ["Bőrös, egyben","Bőr nélkül, egyben","Bőr nélkül, kockázva"]},"daralthus": {"ossz": "Mangalica hús 80%, mangalica zsíradék 20%","csom": "vákuumfólia","tar": "0–(+2) °C","szav": "4 nap","felb": "1 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"csaszarhus": {"ossz": "Mangalica császárhús","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"kocsonya-csomag": {"ossz": "Mangalica darabolt csülök, köröm, bőr","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "5–6 hónap"},"tomahawk": {"ossz": "Mangalica karaj bordacsonttal","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "9–12 hónap"},"t-bone": {"ossz": "Mangalica rövid karaj csonttal, szűzzel","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "9–12 hónap"},"mangalica-maj": {"ossz": "Mangalica máj","csom": "vákuumfólia","tar": "0–(+4) °C","szav": "4–5 nap","felb": "1 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"korom": {"ossz": "Mangalica köröm","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "2 nap","fagyH": "-18 °C","fagyI": "6–8 hónap","opciok": ["Darabolva","Félbe vágva","Egészben"]},"dobozos-kenomajas": {"ossz": "Mangalica máj, belsőség, abált lé, vöröshagyma, nitrites só, őrölt bors, majoranna","allerg": "nitrit","csom": "műanyag doboz","tar": "0–(+5) °C","szav": "30 nap","felb": "2–3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"tomlos-kenomajas": {"ossz": "Mangalica máj, belsőség, abált lé, vöröshagyma, nitrites só, őrölt bors, majoranna","allerg": "nitrit","csom": "tömlő","tar": "0–(+5) °C","szav": "30 nap","felb": "2–3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"parasztmajas": {"ossz": "Mangalica máj, belsőség, vöröshagyma, étkezési só, majoranna, őrölt bors, fűszerpaprika","csom": "műbél","tar": "0–(+5) °C","szav": "20 nap","felb": "2–3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"tepertokrem": {"ossz": "Mangalica tepertő, mustár, étkezési só, őrölt bors, vöröshagyma","allerg": "mustár","csom": "műanyag doboz","tar": "0–(+5) °C","szav": "30 nap","felb": "3 nap","fagyH": "-18 °C","fagyMegj": "Felengedés után keverd át.","fagyI": "2–3 hónap"},"fokhagymas-rilette": {"ossz": "Mangalica sertéshús, fokhagyma, étkezési só","csom": "műanyag doboz","tar": "0–(+5) °C","szav": "30 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"chilis-rilette": {"ossz": "Mangalica sertéshús, mangalica füstölt szalonna bőr nélkül, akácméz, étkezési só, fűszerpaprika, őrölt kömény, chiliszósz","csom": "műanyag doboz","tar": "0–(+5) °C","szav": "30 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"parizsi": {"ossz": "Mangalica sertéshús, ipari szalonna, párizsi fűszerkeverék, nitrites só","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)","opciok": ["Egészben","Szeletelve"]},"chilis-parizsi": {"ossz": "Mangalica sertéshús, ipari szalonna, párizsi fűszerkeverék, nitrites só, chilipehely, fehér bors","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)","opciok": ["Egészben","Szeletelve"]},"fustolt-parizsi": {"ossz": "Mangalica sertéshús, ipari szalonna, párizsi fűszerkeverék, nitrites só","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)","opciok": ["Egészben","Szeletelve"]},"nyelves-felvagott": {"ossz": "Mangalica sertéshús, ipari szalonna, nyelv, párizsi fűszerkeverék, nitrites só","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)","opciok": ["Egészben","Szeletelve"]},"uzsonnasonka": {"ossz": "Mangalica sertéshús, nitrites só, sonka fűszerkeverék","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "8 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)","opciok": ["Egészben","Szeletelve"]},"virsli": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, virsli fűszerkeverék, ehető kollagénbél","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "16 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"fustolt-virsli": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, virsli fűszerkeverék, ehető kollagénbél","megj": "Bükkfán füstölve","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "16 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"debreceni-paros": {"ossz": "Mangalica sertéshús, ipari szalonna, debreceni fűszerkeverék, nitrites só, sertésbél","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "20 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–4 hónap"},"gesztelyi-paros": {"ossz": "Mangalica sertéshús, nitrites só, fokhagyma, őrölt bors, őrölt kömény, majoranna","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "20 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–4 hónap"},"hamburgerhus": {"ossz": "Mangalica hús 80%, mangalica füstölt szalonna 10%, mangalica szalonna 10%, étkezési só, őrölt feketebors","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "30 nap","felb": "1 nap","fagyH": "-18 °C","fagyI": "10–12 hónap"},"tepett-hus": {"ossz": "Mangalica sertéshús, ketchup, vöröshagyma, cukor, mustár, étkezési só, worcestershire szósz, szójaszósz, fűszerpaprika, fokhagyma, őrölt bors, őrölt kömény, koriander, római kömény, oregánó, majoranna","allerg": "mustár, szója","csom": "vákuumfólia","tar": "0–(+5) °C","felb": "3 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"fredi-szelet": {"ossz": "Mangalica bőrös comb, sous vide fűszerkeverék, étkezési só, fokhagyma, őrölt bors, oregánó, római kömény, majoranna, koriander","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","felb": "3 nap","fagyH": "-18 °C","fagyI": "8–10 hónap"},"grillkolbasz-bajor": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, fokhagyma, őrölt bors, őrölt kömény, majoranna, juhbél","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","felb": "3 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"grillkolbasz-magyaros": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, fűszerpaprika, fokhagyma, őrölt bors, őrölt kömény, majoranna, juhbél","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","felb": "3 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"kolozsvari-szalonna": {"ossz": "Mangalica császárhús, szalonna, étkezési só","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "60 nap","fagyH": "-18 °C","fagyI": "6–8 hónap","opciok": ["Egészben","Szeletelve"]},"fustolt-csemege-szalonna": {"ossz": "Mangalica hátszalonna, étkezési só","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "60 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"angol-szalonna": {"ossz": "Mangalica bőrös karaj, étkezési só","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "60 nap","felb": "4–5 nap","fagyH": "-18 °C","fagyI": "3–4 hónap"},"abalt-szalonna": {"ossz": "Mangalica császárszalonna, étkezési só, őrölt bors, fokhagyma, fűszerpaprika","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "21 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"formazott-nyers-szalonna": {"ossz": "Mangalica szalonna","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "4 nap","felb": "4–5 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"sos-szalonna": {"ossz": "Mangalica szalonna, étkezési só","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "30 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"fustolt-sonka": {"ossz": "Mangalica lapocka/comb, étkezési só","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "60 nap","fagyH": "-18 °C","fagyI": "6–8 hónap","opciok": ["Egészben","Szeletelve"]},"fott-fustolt-tarja": {"ossz": "Mangalica tarja, ivóvíz, étkezési só, fokhagyma","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "20 nap (szeletelve)","felb": "2–3 nap","opciok": ["Szeletelve","Egészben"]},"fustolt-oldalas": {"ossz": "Mangalica oldalas, étkezési só","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "60 nap","fagyH": "-18 °C","fagyI": "6–8 hónap"},"hurka": {"ossz": "Mangalica főtt fej, hús, belsőség, főtt máj, rizs, vöröshagyma, étkezési só, majoranna, őrölt bors, fűszerpaprika, őrölt kömény, sertésbél","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "14 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"sutokolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, fűszerpaprika, nitrites só, fokhagyma, őrölt bors, őrölt kömény","allerg": "nitrit","hokezeles": true,"csom": "vákuumfólia","tar": "0–(+5) °C","szav": "10 nap","felb": "3 nap","fagyH": "-18 °C","fagyI": "2–3 hónap"},"teperto": {"ossz": "Mangalica zsírszalonna, étkezési só","csom": "műanyag doboz","tar": "0–(+5) °C","szav": "14 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"zsir-1kg": {"ossz": "Mangalica zsírszalonna","csom": "műanyag vödör","tar": "0–(+5) °C","szav": "360 nap","fagyH": "-18 °C","fagyI": "8–12 hónap"},"zsir-5kg": {"ossz": "Mangalica zsírszalonna","csom": "műanyag vödör","tar": "0–(+5) °C","szav": "360 nap","fagyH": "-18 °C","fagyI": "8–12 hónap"},"rakott-fej": {"ossz": "Mangalica főtt fej, abált lé, fokhagyma, étkezési só, fűszerpaprika, őrölt bors, őrölt kömény","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "14 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"csuloksajt": {"ossz": "Mangalica főtt első csülök, abált lé, fokhagyma, étkezési só, őrölt bors, őrölt kömény","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "14 nap","felb": "3 nap","fagyH": "Nem ajánlott (minőségromlás)"},"paprikas-szalami": {"ossz": "Mangalica sertéshús, ipari szalonna, fűszerpaprika, nitrites só, fokhagyma, fűszerkömény, őrölt bors","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","felb": "4–5 nap (szeletelve)","fagyH": "-18 °C","fagyI": "4–6 hónap","opciok": ["Egészben","Szeletelve"]},"csipos-paprikas-szalami": {"ossz": "Mangalica sertéshús, ipari szalonna, fűszerpaprika, nitrites só, fokhagyma, fűszerkömény, őrölt bors, chiliszósz","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","felb": "4–5 nap (szeletelve)","fagyH": "-18 °C","fagyI": "4–6 hónap","opciok": ["Egészben","Szeletelve"]},"teliszalami": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, téliszalámi fűszerkeverék","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","felb": "4–5 nap (szeletelve)","fagyH": "-18 °C","fagyI": "4–6 hónap","opciok": ["Egészben","Szeletelve"]},"fustolt-csemege-kolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, fűszerpaprika, étkezési só, fokhagyma, őrölt bors, őrölt kömény, sertésbél","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"fustolt-csipos-kolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, fűszerpaprika, étkezési só, fokhagyma, őrölt bors, őrölt kömény, chiliszósz, sertésbél","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"miskolci-kolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, étkezési só, fokhagyma, őrölt bors, őrölt kömény, sertésbél","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"csipos-snack-kolbasz": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, téliszalámi fűszerkeverék, fűszerpaprika, chiliszósz","megj": "Bükkfán füstölve","allerg": "nitrit","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "90 nap","fagyH": "-18 °C","fagyI": "4–6 hónap"},"mangalica-turista": {"ossz": "Mangalica sertéshús, ipari szalonna, nitrites só, szoluprát, őrölt bors, fűszerpaprika, fokhagymagranulátum, szegfűbors","megj": "Bükkfán füstölve","csom": "vákuumfólia","tar": "0–(+5) °C","szav": "14 nap","felb": "2–3 nap (szeletelve)","fagyH": "-18 °C","fagyI": "2–3 hónap","opciok": ["Egészben","Szeletelve"]},"zsirnakvalo-akcio": {"ossz": "Mangalica zsírszalonna","tar": "0–(+5) °C","szav": "4 nap","opciok": ["Bőrös, egyben","Bőr nélkül, egyben","Bőr nélkül, kockázva"]},"korom-akcio": {"ossz": "Mangalica köröm","tar": "0–(+5) °C","szav": "4 nap","opciok": ["Darabolva","Félbe vágva","Egészben"]}};


/* ---------- Ideiglenesen rejtett termékek (2026-11-17) ----------
   Nincs róluk új fotó a 2026-11-17-i fotózásból, ezért egyelőre nem jelennek meg az oldalon
   (lista, keresés, ajánlók, receptek bevásárlólistája, főoldal). Visszakapcsolás: töröld az azonosítót a listából. */
BG.hidden = [
  // 2026-11-20: Petra azonosításai után. A paprikás szalámi új fotója hiányzik (a 9716–9721 téliszalámi), ezért a régi webshopképpel látszik.
  // A téliszalámi és a chilis párizsi: mindkettő új fotót kapott (a chilis párizsi 2026-12-15, Kálmán Attila).
  // 2026-12-15: a Frédi szelet, a nyelves felvágott és a bőségtál fotót kapott (Kálmán Attila, „Kimaradt fotók webre”, 12-11) → látszanak.
  // zsír: az 1 kg fotója megjött (2026-12-23), a 0,5 kg-osé még hiányzik
  'zsir-05kg',
  // 2026-12-23: a fehér ajándékdoboz most nem elérhető, jövőre visszakerül (Szűcs Csaba, Bio-Goods iroda)
  'ajandekdoboz-10'
];
(function () {
  const H = new Set(BG.hidden);
  const ok = (id) => !H.has(id);
  // képcsere, ahol egy rejtett termék fotója illusztrált valamit
  const swapImg = {};
  BG.products = BG.products.filter((p) => ok(p.id));
  BG.products.forEach((p) => { if (p.variant && H.has(p.variant)) delete p.variant; });
  Object.keys(BG.pairByCat).forEach((k) => { BG.pairByCat[k] = BG.pairByCat[k].filter(ok); });
  Object.keys(BG.pairByProduct).forEach((k) => { if (H.has(k)) delete BG.pairByProduct[k]; else BG.pairByProduct[k] = BG.pairByProduct[k].filter(ok); });
  Object.keys(BG.biggerPack).forEach((k) => { if (H.has(k) || H.has(BG.biggerPack[k])) delete BG.biggerPack[k]; });
  BG.featured = BG.featured.filter(ok);
  // receptek bevásárlólistája: a rejtett tételek kimaradnak
  const swapShop = {};
  BG.recipes.forEach((r) => { if (r.shop) r.shop = r.shop.map((s) => (swapShop[s[0]] ? [swapShop[s[0]], s[1]] : s)).filter((s) => ok(s[0])); if (swapImg[r.img]) r.img = swapImg[r.img]; });
  BG.categories.forEach((c) => { if (swapImg[c.img]) c.img = swapImg[c.img]; });
  // amíg a bőségtál és az ajándékkártya nincs fent, az Ajándékok leírása ne ígérje őket
  const gift = BG.categories.find((c) => c.id === 'ajandek');
  if (gift && H.has('bosegtal')) { gift.sub = 'Ajándékdobozok, karácsonyi csomagok, ajándékkártya'; gift.intro = 'Karácsonyi csomagok, ajándékdobozok a kedvenceinkből és ajándékkártya – ajándéknak, céges köszönetnek.'; }
})();

// a termékadatlap összetevői / allergénjei legyenek a termék keresőben és szűrőben használt mezői is
BG.products.forEach((p) => { const A = BG.adatlap[p.id]; if (!A) return; p.ingr = A.ossz + (A.megj ? '. ' + A.megj : ''); if (A.allerg) p.allergen = A.allerg; });
