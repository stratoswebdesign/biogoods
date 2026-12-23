/*
 * 1Min (OneMin) → Bio-Goods webshop rendelésszinkron, böngészőből.
 *
 * Használat: a bejelentkezett OneMin admin (https://admin.onemin.hu) egyik lapján, a konzolban vagy
 * automatizált böngészőből futtatva. A szkript:
 *   1. letölti a megadott időszak rendeléseit (lista + rendelésenként a tételek) a OneMin admin API-ról,
 *      a lap saját bejelentkezésével (a token a lapon marad, sehova nem küldjük);
 *   2. kitesz egy „BG szinkron indítása” gombot; a gombra kattintva megnyílik a webshop
 *      „1Min archívum” oldala (wp-admin/admin.php?page=bg-legacy), amely jelzi, hogy kész;
 *   3. postMessage-dzsel 25-ös adagokban átküldi a rendeléseket; a webshop az újakat létrehozza, a meglévőket
 *      frissíti (kiszállítási nap, sztornó, nyitott/lezárt), e-mail, számlázás és készletmozgás nélkül.
 *
 * Nyitott rendelés: nem sztornó, és a kiszámolt kiszállítási nap ma vagy később van → a webshopban
 * „Feldolgozás alatt”, így a Friss rendelésekben, a járat- és komissiózó listán is megjelenik.
 * Kiszállítási nap: a OneMin régiónév napjai („Tiszaújváros - szerda, péntek”) közül az első, amelynek
 * határideje (előző nap 12:00, Budapest) a rendelés leadása után van.
 *
 * Paraméterek: BG_SYNC = { days: 45 } – az utolsó ennyi nap rendelései (a végső szinkronhoz elég 45 nap;
 * teljes újraküldéshez { from: '2023-12-21' }).
 */
(async function () {
	'use strict';
	const CFG = Object.assign( { days: 45, from: null, wp: 'https://biogoodsmangalicawebshop.kinsta.cloud', partner: 823, restaurant: 921 }, window.BG_SYNC || {} );
	const API = 'https://api.oneminorder.online/api/v3/admin/partners/' + CFG.partner + '/restaurants/' + CFG.restaurant + '/orders';
	let tok = localStorage.onemin_auth_token;
	try { tok = JSON.parse( tok ); } catch ( e ) { /* sima szöveg */ }
	const H = { headers: { Authorization: 'Bearer ' + tok, Accept: 'application/json' } };
	const S = window.BG_SYNC_STATE = { phase: 'list', orders: [], det: {}, sent: 0, created: 0, updated: 0, skipped: 0, errors: [] };
	const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
	async function get( url ) {
		for ( let a = 0; a < 5; a++ ) {
			try {
				const r = await fetch( url, H );
				if ( 429 === r.status ) { await sleep( 3000 ); continue; }
				return await r.json();
			} catch ( e ) { await sleep( 1500 ); }
		}
		throw new Error( 'OneMin API nem válaszol: ' + url );
	}

	// 1. Lista (oldalanként legfeljebb 40)
	const from = CFG.from ? new Date( CFG.from + 'T00:00:00Z' ) : new Date( Date.now() - CFG.days * 864e5 );
	const till = new Date( Date.now() + 864e5 );
	for ( let p = 0; ; p++ ) {
		const j = await get( API + '?limit=40&date_filter_by=created_at&from=' + from.toISOString() + '&till=' + till.toISOString() + '&page=' + p );
		if ( ! Array.isArray( j ) || ! j.length ) { break; }
		S.orders.push( ...j );
	}
	// 2. Tételek (4 párhuzamos szál)
	S.phase = 'details';
	let i = 0;
	async function worker() {
		while ( i < S.orders.length ) {
			const o = S.orders[ i++ ];
			const j = await get( API + '/' + o.id );
			S.det[ o.id ] = ( j.items || [] ).filter( ( it ) => ! it.archived_at ).map( ( it ) => ( {
				q: it.quantity, base: it.base_price, total: it.total_price, vat: it.vat_id,
				name: ( it.product && it.product.name || '' ).replace( /\s+/g, ' ' ).trim(),
				cat: it.product_category && it.product_category.name || '', pid: it.product && it.product.id,
				opts: ( it.item_options || [] ).map( ( x ) => x.option && x.option.name || x.name || '' ).filter( Boolean ),
				msg: it.message || '', gift: !! it.is_gift,
			} ) );
		}
	}
	await Promise.all( [ worker(), worker(), worker(), worker() ] );

	// 3. Leképezés: OneMin terméknév → webshop termék (slug)
	const WC = { szuz: 'Szűzpecsenye', 'csontos-karaj': 'Csontos karaj', 'karaj-csont-nelkul': 'Karaj csont nélkül', 'csontos-tarja': 'Csontos tarja', 'tarja-csont-nelkul': 'Tarja csont nélkül', comb: 'Comb', lapocka: 'Lapocka', oldalas: 'Oldalas', 'bbq-oldalas': 'BBQ oldalas', dagado: 'Dagadó', csulok: 'Csülök', 'csulok-csont-nelkul': 'Csülök csont nélkül', daralthus: 'Darálthús (70% hús)', csaszarhus: 'Császárhús', tomahawk: 'Tomahawk szelet', 't-bone': 'T-bone szelet', hamburgerhus: 'Hamburgerhús (4 × 15 dkg)', 'fredi-szelet': 'Frédi szelet', 'mangalica-maj': 'Mangalica máj', 'husos-csont': 'Húsos csont', zsirnakvalo: 'Zsírnakvaló', 'kocsonya-csomag': 'Kocsonya csomag', korom: 'Köröm', 'zsirnakvalo-akcio': 'Zsírnakvaló AKCIÓ (5 kg)', 'korom-akcio': 'Köröm csomag AKCIÓ (5 kg)', 'fustolt-csemege-kolbasz': 'Füstölt csemege kolbász', 'fustolt-csipos-kolbasz': 'Füstölt csípős kolbász', 'miskolci-kolbasz': 'Füstölt miskolci kolbász (paprikamentes)', 'csipos-snack-kolbasz': 'Füstölt csípős snack kolbász', 'paprikas-szalami': 'Paprikás szalámi', 'csipos-paprikas-szalami': 'Csípős paprikás szalámi', teliszalami: 'Téliszalámi', 'mangalica-turista': 'Mangalica turista', 'grillkolbasz-magyaros': 'Grillkolbász (magyaros)', 'grillkolbasz-bajor': 'Grillkolbász (bajor jellegű)', 'debreceni-paros': 'Debreceni páros', 'gesztelyi-paros': 'Gesztelyi páros', 'kolozsvari-szalonna': 'Kolozsvári szalonna', 'fustolt-csemege-szalonna': 'Füstölt csemege szalonna', 'abalt-szalonna': 'Abált szalonna', 'formazott-nyers-szalonna': 'Formázott nyers szalonna', 'sos-szalonna': 'Sós szalonna', 'fustolt-sonka': 'Füstölt sonka', 'fott-fustolt-tarja': 'Főtt-füstölt tarja', 'fustolt-oldalas': 'Füstölt oldalas / bordaporc', 'angol-szalonna': 'Angol szalonna, szeletelve', 'dobozos-kenomajas': 'Dobozos kenőmájas', 'tomlos-kenomajas': 'Tömlős kenőmájas (kenhető)', parasztmajas: 'Parasztmájas (darabos)', parizsi: 'Párizsi', 'chilis-parizsi': 'Chilis párizsi', 'fustolt-parizsi': 'Füstölt párizsi', 'nyelves-felvagott': 'Nyelves felvágott', uzsonnasonka: 'Uzsonnasonka', virsli: 'Virsli, 5 pár (ehető kollagénben)', 'fustolt-virsli': 'Füstölt virsli, 5 pár', tepertokrem: 'Tepertőkrém', 'fokhagymas-rilette': 'Fokhagymás rilette', 'chilis-rilette': 'Chilis rilette', hurka: 'Hurka', 'veres-hurka': 'Véres hurka', sutokolbasz: 'Sütőkolbász', teperto: 'Tepertő', 'zsir-05kg': 'Mangalicazsír, 0,5 kg', 'zsir-1kg': 'Mangalicazsír', 'zsir-5kg': 'Mangalicazsír, 5 kg', 'rakott-fej': 'Rakott fej', csuloksajt: 'Csülöksajt', 'tepett-hus': 'Tépett hús', 'ajandekdoboz-10': 'Mangalica ajándékdoboz (10 féle termékkel)', 'hagyomany-izei': 'Hagyomány Ízei ajándékcsomag', 'mangalica-orokseg': 'Mangalica Örökség ajándékcsomag', 'ajandekdoboz-nagy': 'Nagy ajándékdoboz', bosegtal: 'Bőségtál' };
	const OVR = { 'Szűz': 'szuz', 'Darálthús 70%hús': 'daralthus', '5 kilós zsír': 'zsir-5kg', 'Zsír': 'zsir-1kg', 'Virsli 5pár': 'virsli', 'Füstölt virsli 5pár': 'fustolt-virsli', 'Füstölt csemege kolbász': 'fustolt-csemege-kolbasz', 'Füstölt csípős kolbász': 'fustolt-csipos-kolbasz', 'Füstölt miskolci kolbász': 'miskolci-kolbasz', 'Füstölt oldalas/bordaporc': 'fustolt-oldalas', 'Főtt-füstölt tarja szelet': 'fott-fustolt-tarja', 'Angol szalonna szeletelve': 'angol-szalonna', 'Parasztmájas': 'parasztmajas', 'Tömlős kenőmájas': 'tomlos-kenomajas', 'Köröm csomag AKCIÓ': 'korom-akcio', 'Zsírnakvaló AKCIÓ': 'zsirnakvalo-akcio', 'Hagyomány Ízei - 12 termék papírtasakban': 'hagyomany-izei', 'Fehér papír ajándékdoboz': 'ajandekdoboz-10', 'Fekete papír ajándékdoboz': 'ajandekdoboz-10' };
	const norm = ( s ) => s.toLowerCase().replace( /\([^)]*\)/g, ' ' ).replace( /[^a-záéíóöőúüű0-9 ]/g, ' ' ).replace( /\s+/g, ' ' ).trim();
	const base = ( s ) => s.replace( /\s*\([^)]*\)\s*/g, ' ' ).replace( /\s+/g, ' ' ).trim();
	const slugFor = ( n ) => OVR[ base( n ) ] || ( Object.entries( WC ).find( ( w ) => norm( w[ 1 ] ) === norm( n ) ) || [ '' ] )[ 0 ];

	// Kiszállítási nap a régiónévből
	const DOW = { 'vasárnap': 0, 'hétfő': 1, 'kedd': 2, 'szerda': 3, 'csütörtök': 4, 'péntek': 5, 'szombat': 6 };
	const fmt = new Intl.DateTimeFormat( 'en-CA', { timeZone: 'Europe/Budapest', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', hour12: false } );
	const bud = ( d ) => { const p = Object.fromEntries( fmt.formatToParts( d ).map( ( x ) => [ x.type, x.value ] ) ); return { ymd: p.year + '-' + p.month + '-' + p.day, h: +p.hour % 24 }; };
	const today = bud( new Date() ).ymd;
	// Ünnepi járatrend a régi bolt hirdetése szerint: dec. 22. és 29. Budapest, Debrecen, Nyíregyháza; dec. 23. és 30. Miskolc.
	// A pénteki Pest környéki települések a budapesti, a többi pénteki a miskolci járattal megy.
	const PEST = /budapest|csömör|gyál|gödöllő|halásztelek|kistarcsa|mogyoród|nagytarcsa|szentjakab|szigetszentmiklós|vecsés|veresegyház|érd/;
	const HOLIDAY = {
		'2026-12-24': () => '2026-12-22',
		'2026-12-25': ( city ) => ( PEST.test( city ) ? '2026-12-22' : '2026-12-23' ),
		'2026-12-31': () => '2026-12-29',
		'2027-01-01': ( city ) => ( PEST.test( city ) ? '2026-12-29' : '2026-12-30' ),
	};
	function day( o ) {
		const city = ( o.city || '' ).toLowerCase();
		const ds = [ ...new Set( ( city.match( /(hétfő|kedd|szerda|csütörtök|péntek|szombat|vasárnap)/g ) || [] ).map( ( x ) => DOW[ x ] ) ) ];
		if ( ! ds.length ) { return ''; }
		const b = bud( new Date( o.created_at ) );
		const b0 = new Date( b.ymd + 'T12:00:00Z' );
		for ( let k = 1; k <= 14; k++ ) {
			const w = new Date( b0.getTime() + k * 864e5 );
			if ( ! ds.includes( w.getUTCDay() ) ) { continue; }
			const wy = w.toISOString().slice( 0, 10 );
			const ymd = HOLIDAY[ wy ] ? HOLIDAY[ wy ]( city ) : wy;
			const prev = new Date( new Date( ymd + 'T12:00:00Z' ).getTime() - 864e5 ).toISOString().slice( 0, 10 );
			if ( b.ymd < prev || ( b.ymd === prev && b.h < 12 ) ) { return ymd; }
		}
		return '';
	}
	function row( o ) {
		const dd = day( o );
		const storno = !! o.archived_at;
		return {
			id: o.id, counter: o.counter, created: o.created_at, updated: o.paid_at || o.updated_at, storno: storno,
			day: dd, open: ! storno && !! dd && dd >= today, pm: o.payment_method, platform: o.platform,
			first: o.first_name || '', last: o.last_name || '', email: o.email || '', phone: o.phone_1 || '',
			city: o.city || '', street: o.street || '', premise: o.premise_number || '', building: o.building || '',
			floor: o.floor || '', door: o.door_number || '', notes: o.address_notes || '', message: o.message || '',
			coupon: o.coupon_code || '', total: o.total_price, delivery: o.delivery_price,
			items: ( S.det[ o.id ] || [] ).map( ( it ) => Object.assign( {}, it, {
				slug: slugFor( it.name ),
				vat: 3 === it.vat ? '5' : ( 2 === it.vat ? '27' : ( 'Tőkehúsok' === it.cat ? '5' : '27' ) ),
			} ) ),
		};
	}

	// 4. Küldés a webshop „1Min archívum” oldalára (a gombra kattintva nyílik meg)
	S.phase = 'ready';
	const rows = S.orders.slice().reverse().map( row );
	async function send( w ) {
		S.phase = 'sending';
		for ( let k = 0; k < rows.length; k += 25 ) {
			const batch = rows.slice( k, k + 25 );
			let ack = null;
			for ( let a = 0; a < 5 && ! ( ack && ack.ok ); a++ ) {
				ack = await new Promise( ( res ) => {
					const h = ( e ) => {
						if ( e.origin === CFG.wp && e.data && 'bg1min-ack' === e.data.type && e.data.seq === k ) { window.removeEventListener( 'message', h ); res( e.data ); }
					};
					window.addEventListener( 'message', h );
					w.postMessage( { type: 'bg1min-batch', seq: k, orders: batch }, CFG.wp );
					setTimeout( () => { window.removeEventListener( 'message', h ); res( { ok: false, data: 'időtúllépés' } ); }, 180000 );
				} );
				if ( ! ack.ok ) { await sleep( 5000 ); }
			}
			if ( ! ack.ok ) { S.errors.push( 'adag ' + k + ': ' + JSON.stringify( ack.data ) ); S.phase = 'error'; return; }
			S.sent += batch.length; S.created += ack.data.created; S.updated += ack.data.updated || 0; S.skipped += ack.data.skipped; S.errors.push( ...ack.data.errors );
		}
		S.phase = 'done';
	}
	let win = null;
	window.addEventListener( 'message', ( e ) => {
		if ( e.origin === CFG.wp && e.data && 'bg1min-ready' === e.data.type && 'ready' === S.phase ) { send( win ); }
	} );
	const b = document.createElement( 'button' );
	b.id = 'bg-sync';
	b.textContent = 'BG szinkron indítása (' + rows.length + ' rendelés)';
	b.style.cssText = 'position:fixed;top:60px;right:20px;z-index:99999;padding:14px 20px;background:#E3AF00;color:#161615;font:600 16px sans-serif;border:0;border-radius:8px';
	b.onclick = () => { win = window.open( CFG.wp + '/wp-admin/admin.php?page=bg-legacy', 'bglegacy' ); };
	document.body.appendChild( b );
})();
