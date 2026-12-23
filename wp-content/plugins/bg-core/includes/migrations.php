<?php
/**
 * Egyszeri adatmódosítások frissítés után.
 *
 * A teljes Termékimport minden termékadatot felülírna (az iroda módosításait is), ezért a konkrét
 * kérések itt, terméknév szerint futnak le, egyszer. Csak akkor írunk át egy értéket, ha még a
 * régi áll benne.
 */

defined( 'ABSPATH' ) || exit;

const BG_MIGRATION = '0.13.5';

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
	bg_migrate_0135();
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
