<?php
/**
 * Egyszeri adatmódosítások frissítés után.
 *
 * A teljes Termékimport minden termékadatot felülírna (az iroda módosításait is), ezért a konkrét
 * kérések itt, terméknév szerint futnak le, egyszer. Csak akkor írunk át egy értéket, ha még a
 * régi áll benne.
 */

defined( 'ABSPATH' ) || exit;

const BG_MIGRATION = '0.15.1';

add_action( 'init', function () {
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), BG_MIGRATION, '>=' ) || wp_installing() || ! function_exists( 'wc_get_products' ) ) {
		return;
	}
	// Zár: egyszerre egy kérés futtassa; ha megszakadt, 5 perc múlva újrapróbálható (a lépések ismételhetők).
	$lock = (int) get_option( 'bg_migration_lock', 0 );
	if ( $lock && $lock > time() - 300 ) {
		return;
	}
	if ( $lock ) {
		delete_option( 'bg_migration_lock' );
	}
	if ( ! add_option( 'bg_migration_lock', time(), '', false ) ) {
		return;
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.13.0', '<' ) ) {
		bg_migrate_0130();
		update_option( 'bg_migration', '0.13.0' );
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.13.2', '<' ) ) {
		bg_migrate_0132();
		update_option( 'bg_migration', '0.13.2' );
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.13.3', '<' ) ) {
		bg_migrate_0133();
		update_option( 'bg_migration', '0.13.3' );
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.13.5', '<' ) ) {
		bg_migrate_0135();
		update_option( 'bg_migration', '0.13.5' );
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.14.0', '<' ) ) {
		bg_migrate_0140();
		update_option( 'bg_migration', '0.14.0' );
	}
	if ( version_compare( (string) get_option( 'bg_migration', '0' ), '0.15.0', '<' ) ) {
		bg_migrate_0150();
		update_option( 'bg_migration', '0.15.0' );
	}
	bg_migrate_0151();
	update_option( 'bg_migration', BG_MIGRATION );
	delete_option( 'bg_migration_lock' );
	bg_catalog_flush();
	bg_purge_page_cache();
}, 50 );

/** 2026-12-22, ügyfél-visszajelzések. */
function bg_migrate_0130() {
	$get = function ( $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		return $post ? wc_get_product( $post->ID ) : null;
	};

	// 1. A mostani képek a sablon fotóinak másolatai: ujjlenyomat, hogy a későbbi csere felismerhető legyen.
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'pending', 'private' ) ) ) as $p ) {
		$ids = array_filter( array_merge( array( (int) $p->get_image_id() ), $p->get_gallery_image_ids() ) );
		if ( ! $ids || get_post_meta( $p->get_id(), '_bg_photo_base', true ) ) {
			continue;
		}
		$imported = array_filter( $ids, function ( $id ) use ( $p ) {
			$file = pathinfo( (string) get_post_meta( $id, '_wp_attached_file', true ), PATHINFO_FILENAME );
			return preg_match( '/^' . preg_quote( $p->get_slug(), '/' ) . '(-\d+)*(-scaled)?$/', $file );
		} );
		if ( count( $imported ) === count( $ids ) ) {
			update_post_meta( $p->get_id(), '_bg_photo_base', bg_photo_signature( $p ) );
		}
	}

	// 2. A nyitott rendelések tételein maradjon a rendeléskor érvényes kilóár.
	$units = array();
	foreach ( array( 'korom-akcio', 'kocsonya-csomag' ) as $slug ) {
		$p = $get( $slug );
		if ( $p ) {
			$units[ $p->get_id() ] = (float) $p->get_meta( '_bg_unit' );
		}
	}
	if ( ! get_option( 'bg_migration_units' ) ) {
		foreach ( wc_get_orders( array( 'limit' => -1, 'status' => array( 'processing', 'on-hold', 'pending' ), 'type' => 'shop_order' ) ) as $o ) {
			foreach ( $o->get_items() as $item ) {
				$pid = $item->get_product_id();
				if ( ! empty( $units[ $pid ] ) && ! $item->get_meta( '_bg_unit' ) ) {
					$item->update_meta_data( '_bg_unit', $units[ $pid ] );
					$item->save();
				}
			}
		}
		update_option( 'bg_migration_units', 1, false );
	}

	// 3. Kiszerelések, árak. Forma: régi normál ár, régi akciós ár => új értékek.
	$changes = array(
		'szuz'            => array( 'pack' => array( '400 g', '1 db (kb. 400 g)' ), 'meta' => array( '_bg_cw' => 'no' ) ),
		'tepertokrem'     => array( 'pack' => array( '250 g', '1 db (250 g)' ), 'unit' => array( 6500, 6600 ), 'meta' => array( '_bg_unit_disp' => '1000' ) ),
		'kocsonya-csomag' => array( 'pack' => array( '1 kg', '2,5 kg' ), 'price' => array( 2650, 5000 ), 'unit' => array( 2650, 2000 ) ),
		'korom-akcio'     => array( 'sale' => array( 3500, 5500 ), 'unit' => array( 700, 1300 ) ), // 6500 / 5 kg; akcióval 1100 Ft/kg.
	);
	foreach ( $changes as $slug => $c ) {
		$p = $get( $slug );
		if ( ! $p ) {
			continue;
		}
		if ( isset( $c['price'] ) && (float) $p->get_regular_price() === (float) $c['price'][0] ) {
			$p->set_regular_price( (string) $c['price'][1] );
		}
		if ( isset( $c['sale'] ) && (float) $p->get_sale_price() === (float) $c['sale'][0] ) {
			$p->set_sale_price( (string) $c['sale'][1] );
		}
		if ( isset( $c['unit'] ) && (float) $p->get_meta( '_bg_unit' ) === (float) $c['unit'][0] ) {
			$p->update_meta_data( '_bg_unit', $c['unit'][1] );
		}
		if ( isset( $c['pack'] ) && (string) $p->get_meta( '_bg_pack' ) === $c['pack'][0] ) {
			$p->update_meta_data( '_bg_pack', $c['pack'][1] );
		}
		foreach ( $c['meta'] ?? array() as $k => $v ) {
			if ( '' === (string) $p->get_meta( $k ) ) {
				$p->update_meta_data( $k, $v );
			}
		}
		$p->save();
		$p    = wc_get_product( $p->get_id() );
		$unit = bg_cw_unit( $p->get_id() );
		$p->set_short_description( $p->get_meta( '_bg_pack' ) . ( $unit ? ' · ' . number_format( $unit, 0, ',', ' ' ) . ' Ft/kg' : '' ) );
		$p->save();
	}

	// 4. Fokhagymás rilette: a fotó a 25 dkg-os csomagról készült, a termék 50 dkg.
	$p = $get( 'fokhagymas-rilette' );
	if ( $p && '' === (string) $p->get_meta( '_bg_desc' ) ) {
		$desc = 'Fél kilós kiszerelés. A fotón a 25 dkg-os csomag látható.';
		$p->update_meta_data( '_bg_desc', $desc );
		if ( '' === $p->get_description() ) {
			$p->set_description( $desc );
		}
		$p->save();
	}

	// 5. Véres hurka: új termék, látszik a webshopban.
	$p = $get( 'veres-hurka' );
	if ( ! $p ) {
		( new BG_Installer() )->import_products( BG_CORE_DIR . '/data/bg-data.json', get_template_directory() . '/assets/img', 0, 0, array( 'veres-hurka' ) );
	} elseif ( 'draft' === $p->get_status() ) {
		$p->set_status( 'publish' );
		$p->save();
	}
}

/** 2026-12-22: a virslik neve egyszerűen Virsli / Füstölt virsli; a „5 pár” a kiszerelésbe kerül. */
function bg_migrate_0132() {
	foreach ( array( 'virsli' => 'Virsli', 'fustolt-virsli' => 'Füstölt virsli' ) as $slug => $name ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$p    = $post ? wc_get_product( $post->ID ) : null;
		if ( ! $p ) {
			continue;
		}
		$p->set_name( $name );
		if ( '500 g' === (string) $p->get_meta( '_bg_pack' ) ) {
			$p->update_meta_data( '_bg_pack', '5 pár (500 g)' );
			$p->set_short_description( '5 pár (500 g) · ' . number_format( (float) $p->get_meta( '_bg_unit' ), 0, ',', ' ' ) . ' Ft/kg' );
		}
		$p->save();
	}
}

/** 2026-12-22: az 5 kg-os köröm csomag áthúzott ára a kilós ár ötszöröse (5 × 1600 = 8000 Ft), az akciós 5500 Ft. */
function bg_migrate_0133() {
	$post = get_page_by_path( 'korom-akcio', OBJECT, 'product' );
	$p    = $post ? wc_get_product( $post->ID ) : null;
	if ( ! $p || 6500.0 !== (float) $p->get_regular_price() ) {
		return;
	}
	$p->set_regular_price( '8000' );
	$p->update_meta_data( '_bg_unit', 1600 );
	$p->save();
}

/**
 * 2026-12-23: Reggeliző csomag, a parizeres szendvics receptjéhez. Vázlat, amíg az ügyfél el nem küldi
 * a tartalmát, az árát és a fotóját; közzététel után magától megjelenik a recept ajánlatában is.
 */
function bg_migrate_0135() {
	if ( get_page_by_path( 'reggelizo-csomag', OBJECT, 'product' ) ) {
		return;
	}
	$cat = get_term_by( 'slug', 'felvagottak', 'product_cat' );
	$p   = new WC_Product_Simple();
	$p->set_name( 'Reggeliző csomag' );
	$p->set_slug( 'reggelizo-csomag' );
	$p->set_status( 'draft' );
	$p->set_tax_status( 'taxable' );
	if ( $cat ) {
		$p->set_category_ids( array( $cat->term_id ) );
	}
	$p->update_meta_data( '_bg_occ', array( 'reggelire' ) );
	$p->update_meta_data( '_bg_pack', '1 csomag' );
	$p->update_meta_data( '_bg_cw', 'no' );
	$p->save();
}

/**
 * 2026-12-23, Szűcs Csaba (Bio-Goods iroda) levelei: új termékfotók, új termékek, a fehér ajándékdoboz szünetel.
 * Minden lépés ismételhető: ha a képcsere közben megszakad a kérés, a következő innen folytatja.
 */
function bg_migrate_0140() {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	ignore_user_abort( true );
	$json = BG_CORE_DIR . '/data/bg-data.json';
	$data = json_decode( (string) file_get_contents( $json ), true );
	$inst = new BG_Installer();
	$get  = function ( $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		return $post ? wc_get_product( $post->ID ) : null;
	};

	// 1. A köröm csomag saját fotót kapott.
	$p = $get( 'korom-akcio' );
	if ( $p && 'korom' === (string) $p->get_meta( '_bg_img' ) ) {
		$p->update_meta_data( '_bg_img', 'korom-akcio' );
		$p->save();
	}

	// 2. Fokhagymás rilette: megjött a fél kilós csomag fotója, a magyarázó mondat már nem kell.
	$p   = $get( 'fokhagymas-rilette' );
	$old = 'Fél kilós kiszerelés. A fotón a 25 dkg-os csomag látható.';
	if ( $p ) {
		if ( $old === (string) $p->get_meta( '_bg_desc' ) ) {
			$p->update_meta_data( '_bg_desc', '' );
		}
		if ( $old === trim( wp_strip_all_tags( $p->get_description() ) ) ) {
			$p->set_description( '' );
		}
		$p->save();
	}

	// 3. Új termékek, és két eddig fotó híján rejtett termék közzététele. Egyszer: ha az iroda később leveszi, úgy marad.
	foreach ( array( 'aszalt-szilvas-kenomajas', 'csemege-snack-kolbasz', 'zsir-1kg', 'fott-fustolt-tarja' ) as $slug ) {
		if ( get_option( 'bg_m0140_' . $slug ) ) {
			continue;
		}
		$p = $get( $slug );
		if ( ! $p ) {
			$inst->import_products( $json, get_template_directory() . '/assets/img', 0, 0, array( $slug ) );
		} elseif ( 'draft' === $p->get_status() ) {
			$p->set_status( 'publish' );
			$p->save();
		}
		update_option( 'bg_m0140_' . $slug, 1, false );
	}

	// 4. A fehér ajándékdoboz most nem elérhető, jövőre visszakerül: vázlat lesz, minden adata megmarad.
	if ( ! get_option( 'bg_m0140_ajandekdoboz-10' ) ) {
		$p = $get( 'ajandekdoboz-10' );
		if ( $p && 'publish' === $p->get_status() ) {
			$p->set_status( 'draft' );
			$p->save();
		}
		update_option( 'bg_m0140_ajandekdoboz-10', 1, false );
	}

	// 5. Vázlatok, amelyekhez még adat kell az ügyféltől (ár, összetevők, illetve fotó).
	$drafts = array(
		'fekete-ajandekdoboz' => array(
			'name' => 'Fekete ajándékdoboz (9 féle termékkel)',
			'cat'  => 'ajandek',
			'occ'  => array(),
			'pack' => 'fekete díszdobozban',
			'ingr' => '1 pár aszalt szilvás-fahéjas kolbász, 25 dkg rilette, 25 dkg dobozos kenőmájas, 1 tömlő aszalt szilvás kenőmájas, 20 dkg kolozsvári szalonna, 20 dkg parasztmájas, 2 pár virsli, 15 dkg angol szalonna, 1 doboz tepertőkrém',
		),
		'chilis-tepertokrem'  => array(
			'name' => 'Magyaros chilis tepertőkrém',
			'cat'  => 'felvagottak',
			'occ'  => array( 'reggelire' ),
			'pack' => '',
			'ingr' => '',
		),
	);
	foreach ( $drafts as $slug => $d ) {
		if ( $get( $slug ) || get_option( 'bg_m0140_' . $slug ) ) {
			continue;
		}
		$cat = get_term_by( 'slug', $d['cat'], 'product_cat' );
		$p   = new WC_Product_Simple();
		$p->set_name( $d['name'] );
		$p->set_slug( $slug );
		$p->set_status( 'draft' );
		$p->set_tax_status( 'taxable' );
		if ( $cat ) {
			$p->set_category_ids( array( $cat->term_id ) );
		}
		$p->update_meta_data( '_bg_occ', $d['occ'] );
		$p->update_meta_data( '_bg_pack', $d['pack'] );
		$p->update_meta_data( '_bg_ingr', $d['ingr'] );
		$p->update_meta_data( '_bg_cw', 'no' );
		$p->save();
		update_option( 'bg_m0140_' . $slug, 1, false );
	}

	// 6. Médiatári képek cseréje (admin-lista, levelek); az iroda által feltöltött képekhez nem nyúlunk.
	$slugs = array( 'csipos-snack-kolbasz', 'csuloksajt', 'fokhagymas-rilette', 'fustolt-csemege-kolbasz', 'fustolt-csemege-szalonna', 'fustolt-csipos-kolbasz', 'fustolt-sonka', 'gesztelyi-paros', 'kolozsvari-szalonna', 'korom-akcio', 'hurka', 'nyelves-felvagott', 'paprikas-szalami', 'rakott-fej', 'tomlos-kenomajas', 'tomahawk', 'veres-hurka', 'zsir-1kg', 'fott-fustolt-tarja', 'chilis-tepertokrem' );
	foreach ( $slugs as $slug ) {
		$p = $get( $slug );
		if ( ! $p || get_post_meta( $p->get_id(), '_bg_photo_rev', true ) ) {
			continue;
		}
		$inst->refresh_images( $p, $data['photos'] );
		update_post_meta( $p->get_id(), '_bg_photo_rev', '2026-12-23' );
	}
}

/**
 * 2026-12-23, élesítés előtti ellenőrzés: magyar időzóna, a mangalica útja oldalcím (dr. Kovács Petra, 12-21),
 * és a régi webshopban (www.bgmangalica.hu) ma is szereplő termékadatok. Csak a még üres vagy régi értéket írjuk át.
 */
function bg_migrate_0150() {
	$get = function ( $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		return $post ? wc_get_product( $post->ID ) : null;
	};

	// 1. Időzóna: eddig UTC volt, a rendelések ideje és a napi statisztika egy órát csúszott.
	if ( '' === (string) get_option( 'timezone_string' ) && 0.0 === (float) get_option( 'gmt_offset' ) ) {
		update_option( 'timezone_string', 'Europe/Budapest' );
	}

	// 2. Oldalcím.
	$page = get_page_by_path( 'a-gazdasag' );
	if ( $page && 'A gazdaság' === $page->post_title ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_title' => 'A mangalica útja' ) );
	}

	// 3. Véres hurka: megvannak az összetevők.
	$p = $get( 'veres-hurka' );
	if ( $p && 0 === strpos( (string) $p->get_meta( '_bg_ingr' ), 'Az összetevőkről kérdezz minket' ) ) {
		$p->update_meta_data( '_bg_ingr', 'Főtt belsőség, sertésvér, rizs, vöröshagyma, étkezési só, morzsolt majoranna, őrölt bors, fűszerpaprika, őrölt kömény, őrölt szegfűbors' );
		$p->save();
	}

	// 4. Vázlatok adatai. A közzétételhez még tárolási adat, illetve fotó kell az ügyféltől.
	$p = $get( 'chilis-tepertokrem' );
	if ( $p && '' === (string) $p->get_regular_price() && '' === (string) $p->get_meta( '_bg_ingr' ) ) {
		$p->set_regular_price( '3250' );
		$p->update_meta_data( '_bg_pack', '1 db (500 g)' );
		$p->update_meta_data( '_bg_unit', 6500 );
		$p->update_meta_data( '_bg_unit_disp', '1000' );
		$p->update_meta_data( '_bg_ingr', 'Mangalica tepertő, mangalica zsír, vöröshagyma, mustár, fűszerpaprika, chili pehely, étkezési só, fokhagyma, őrölt bors' );
		$p->update_meta_data( '_bg_allergen', 'mustár' );
		$p->set_short_description( '1 db (500 g) · 6 500 Ft/kg' );
		$p->save();
	}
	$p = $get( 'fekete-ajandekdoboz' );
	if ( $p && '' === (string) $p->get_regular_price() ) {
		$p->set_regular_price( '15000' );
		$p->save();
	}

	// 5. Két termék, amely december 15. óta látszana, de az import előbb futott. Egyszer: ha az iroda leveszi, úgy marad.
	foreach ( array( 'nyelves-felvagott', 'bosegtal' ) as $slug ) {
		if ( get_option( 'bg_m0150_' . $slug ) ) {
			continue;
		}
		$p = $get( $slug );
		if ( $p && 'draft' === $p->get_status() && (float) $p->get_regular_price() > 0 ) {
			$p->set_status( 'publish' );
			$p->save();
		}
		update_option( 'bg_m0150_' . $slug, 1, false );
	}
}

/**
 * 2026-12-23, ünnepi járatok a régi bolt hirdetése szerint: a csütörtöki útvonal (Debrecen, Nyíregyháza és
 * környéke) december 31. helyett december 29-én, kedden megy. A személyes átvétel december 31-én nyitva marad.
 */
function bg_migrate_0151() {
	$from = '2026-12-31';
	$to   = '2026-12-29';

	update_option( 'bg_delivery_closed', array_values( array_unique( array_merge( bg_no_run_days(), array( $from ) ) ) ) );

	$data  = BG_Delivery::data();
	$moved = array();
	foreach ( $data['towns'] as &$t ) {
		$thursday = null;
		$has      = false;
		foreach ( $t['runs'] as $run ) {
			if ( isset( $run['date'] ) ) {
				$has = $has || $to === $run['date'];
			} elseif ( isset( $run['day'] ) ) {
				$thursday = 4 === (int) $run['day'] ? $run : $thursday;
				$has      = $has || 2 === (int) $run['day'];
			}
		}
		if ( ! $thursday || ! empty( $t['off'] ) ) {
			continue;
		}
		$moved[] = $t['name'];
		if ( ! $has ) {
			$t['runs'][] = array( 'date' => $to, 'min' => (int) $thursday['min'] );
		}
	}
	unset( $t );
	update_option( 'bg_towns', $data, false );
	BG_Delivery::reset();

	// A már leadott, december 31-re szóló nyitott rendelések átkerülnek a kedd járatára.
	$orders = wc_get_orders( array( 'limit' => -1, 'status' => array( 'processing', 'on-hold', 'pending' ), 'meta_key' => '_bg_day', 'meta_value' => $from ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $orders as $o ) {
		if ( $from !== $o->get_meta( '_bg_day' ) || ! in_array( $o->get_meta( '_bg_town' ), $moved, true ) ) {
			continue;
		}
		$o->update_meta_data( '_bg_day', $to );
		$o->save();
		$o->add_order_note( 'Kiszállítási nap: december 31. helyett december 29., kedd (ünnepi járatrend).' );
	}
}
