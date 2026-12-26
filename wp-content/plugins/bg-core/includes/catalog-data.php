<?php
/**
 * Termékadatok a sablon JavaScriptjének (a demóból örökölt felület ugyanabban a
 * formában kapja a termékeket, mint a demó data.js-e), de a forrás már a WooCommerce:
 * ár, akciós ár, készlet, láthatóság az adminból szerkeszthető.
 */

defined( 'ABSPATH' ) || exit;

const BG_CATALOG_CACHE = 'bg_catalog_v6';

/** A termék képeinek ujjlenyomata: kiemelt kép + galéria azonosítói. */
function bg_photo_signature( WC_Product $p ) {
	return (int) $p->get_image_id() . ':' . implode( ',', array_map( 'intval', $p->get_gallery_image_ids() ) );
}

/**
 * Az adminban cserélt (vagy új terméknél feltöltött) képek URL-jei.
 *
 * A webshop alapból a sablon optimalizált fotóit mutatja. Az import a termékhez elmenti a képek
 * ujjlenyomatát (_bg_photo_base): amíg ez egyezik, üres tömböt adunk, és a sablon fotója marad.
 * Ha valaki a termékszerkesztőben képet cserél, a WooCommerce képei mennek ki a webshopba.
 */
function bg_product_photos( WC_Product $p ) {
	$ids = array_filter( array_merge( array( (int) $p->get_image_id() ), array_map( 'intval', $p->get_gallery_image_ids() ) ) );
	if ( $ids && bg_photo_signature( $p ) === (string) get_post_meta( $p->get_id(), '_bg_photo_base', true ) ) {
		return array();
	}
	$out = array_values( array_filter( array_map( function ( $id ) {
		return wp_get_attachment_image_url( $id, 'large' );
	}, array_unique( $ids ) ) ) );
	if ( $out ) {
		return $out;
	}
	// Nincs saját kép: marad a sablon fotója, ha van ilyen fájl; különben helykitöltő.
	$img = (string) ( get_post_meta( $p->get_id(), '_bg_img', true ) ?: $p->get_slug() );
	foreach ( array( 'foto/termek', 'termekek-feher', 'termekek' ) as $dir ) {
		if ( file_exists( get_template_directory() . "/assets/img/{$dir}/{$img}.jpg" ) ) {
			return array();
		}
	}
	return array( wc_placeholder_img_src( 'large' ) );
}

/** A magyar terméklista. Angol kérésben is magyar adatokkal és címekkel épül, mert közös a gyorsítótára. */
function bg_catalog_products() {
	return BG_I18n::in( 'hu', 'bg_catalog_products_build' );
}
function bg_catalog_products_build() {
	$cached = get_transient( BG_CATALOG_CACHE );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$ids = wc_get_products(
		array(
			'status'  => 'publish',
			'limit'   => -1,
			'orderby' => 'menu_order',
			'order'   => 'ASC',
			'return'  => 'ids',
		)
	);
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || 'hidden' === $p->get_catalog_visibility() ) {
			continue;
		}
		$slug  = $p->get_slug();
		$cats  = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'slugs' ) );
		$price = (float) $p->get_price();
		$reg   = (float) $p->get_regular_price();
		$item  = array(
			'id'    => $slug,
			'wid'   => $id,
			'name'  => $p->get_name(),
			'cat'   => $cats ? $cats[0] : '',
			'occ'   => array_values( (array) get_post_meta( $id, '_bg_occ', true ) ),
			'pack'  => (string) get_post_meta( $id, '_bg_pack', true ),
			'price' => $price,
			'unit'  => ( $u = get_post_meta( $id, '_bg_unit', true ) ) ? (float) $u : null,
			'img'   => (string) ( get_post_meta( $id, '_bg_img', true ) ?: $slug ),
			'url'   => get_permalink( $id ),
			'stock' => $p->is_in_stock(),
		);
		if ( $p->is_on_sale() && $reg > $price ) {
			$item['old'] = $reg;
			if ( ! empty( $item['unit'] ) ) { // Akció idején a kilóár is az akciós árhoz igazodik.
				$item['oldunit'] = $item['unit'];
				$item['unit']    = round( $item['unit'] * $price / $reg );
			}
			if ( empty( get_post_meta( $id, '_bg_tag', true ) ) ) {
				$item['tag'] = 'Akció';
			}
		}
		foreach ( array( 'tag', 'ingr', 'allergen', 'variant', 'desc' ) as $k ) {
			$v = get_post_meta( $id, '_bg_' . $k, true );
			if ( '' !== $v && null !== $v ) {
				$item[ $k ] = $v;
			}
		}
		if ( function_exists( 'bg_cw_enabled' ) && bg_cw_enabled( $id ) ) {
			$item['w'] = BG_CW_MIN; // Szabad mennyiség: a legkisebb rendelhető gramm.
		}
		if ( function_exists( 'bg_cw_unit_display' ) && ! empty( $item['unit'] ) && 100 === bg_cw_unit_display( $id ) ) {
			$item['ud'] = 100; // Egységár Ft/10 dkg-ban.
		}
		$imgs = bg_product_photos( $p );
		if ( $imgs ) {
			$item['imgs'] = $imgs; // Az adminban cserélt fotó.
		}
		$opts = function_exists( 'bg_product_options' ) ? bg_product_options( $id ) : array();
		if ( $opts ) {
			$item['opts'] = $opts; // Kötelező választás.
			$item['optq'] = bg_product_options_label( $id );
		}
		if ( get_post_meta( $id, '_bg_giftcard', true ) ) {
			$item['giftcard'] = true;
		}
		$out[] = $item;
	}
	if ( $out ) {
		set_transient( BG_CATALOG_CACHE, $out, DAY_IN_SECONDS );
	}
	return $out;
}

/** A terméklista angolul: ugyanazok a termékek és árak, lefordított szövegekkel. `hu`: a magyar név (keresés, termékoldal). */
function bg_catalog_products_en() {
	return array_map( function ( $p ) {
		$p['hu']   = $p['name'];
		$p['name'] = bg_t( $p['name'] );
		$p['pack'] = bg_en_pack( $p['pack'] );
		$p['url']  = get_permalink( $p['wid'] );
		foreach ( array( 'tag', 'desc' ) as $k ) {
			if ( isset( $p[ $k ] ) ) {
				$p[ $k ] = bg_t( $p[ $k ], 'desc' === $k ? '' : null );
			}
		}
		foreach ( array( 'ingr', 'allergen' ) as $k ) {
			if ( isset( $p[ $k ] ) ) {
				$p[ $k ] = bg_en_list( $p[ $k ] );
			}
		}
		if ( isset( $p['optq'] ) ) {
			$p['optq'] = bg_product_options_label( $p['wid'] );
		}
		return $p;
	}, bg_catalog_products() );
}

/** Adatlap angolul. A választható kivitel (opciok) magyar marad: azt a rendelés tárolja, a feliratát a BG.optL adja. */
function bg_adatlap_en( array $a ) {
	foreach ( $a as $k => $v ) {
		if ( ! is_string( $v ) ) {
			continue;
		}
		if ( in_array( $k, array( 'ossz', 'allerg' ), true ) ) {
			$a[ $k ] = bg_en_list( $v );
		} elseif ( in_array( $k, array( 'szav', 'felb', 'fagyI' ), true ) ) {
			$a[ $k ] = bg_en_duration( $v );
		} else {
			$a[ $k ] = bg_t( $v );
		}
	}
	return $a;
}

/** A termékadatlapok (összetevők, tárolás, kivitel) a sablonnak. */
function bg_catalog_adatlap() {
	$out = array();
	foreach ( bg_catalog_products() as $p ) {
		$a = get_post_meta( $p['wid'], '_bg_adatlap', true );
		if ( is_array( $a ) && $a ) {
			$out[ $p['id'] ] = bg_is_en() ? bg_adatlap_en( $a ) : $a;
		}
	}
	return $out;
}

function bg_catalog_flush() {
	delete_transient( BG_CATALOG_CACHE );
	delete_transient( 'bg_catalog_hash_v2' );
}
add_action( 'save_post_product', 'bg_catalog_flush' );
add_action( 'woocommerce_update_product', 'bg_catalog_flush' );
add_action( 'woocommerce_product_set_stock_status', 'bg_catalog_flush' );
add_action( 'woocommerce_variation_set_stock_status', 'bg_catalog_flush' );
add_action( 'deleted_post', 'bg_catalog_flush' );
add_action( 'woocommerce_scheduled_sales', 'bg_catalog_flush', 20 );

/** A sablon termékadat-szkriptje: tartalom-hash a verzió, így a böngésző és a CDN hosszan gyorsítótárazhatja. */
function bg_catalog_script_body() {
	$adatlap = (object) bg_catalog_adatlap();
	$js  = '(function(B,P,A){if(!P||!P.length)return;B.products=P;B.adatlap=Object.assign({},B.adatlap||{},A||{});';
	$js .= 'var ok={};P.forEach(function(p){ok[p.id]=1;});B.featured=(B.featured||[]).filter(function(i){return ok[i];});';
	$js .= '(B.recipes||[]).forEach(function(r){if(r.shop)r.shop=r.shop.filter(function(s){return ok[s[0]];});});})(window.BG,';
	$js .= wp_json_encode( bg_is_en() ? bg_catalog_products_en() : bg_catalog_products() ) . ',' . wp_json_encode( $adatlap ) . ');';
	$delivery = array_merge( BG_Delivery::data(), array( 'towns' => BG_Delivery::towns() ) );
	if ( bg_is_en() ) {
		foreach ( $delivery['areas'] as &$area ) {
			$area['name'] = bg_t( $area['name'] );
		}
		unset( $area );
		$opts = array();
		foreach ( bg_catalog_products() as $p ) {
			foreach ( $p['opts'] ?? array() as $o ) {
				$opts[ $o ] = bg_t( $o );
			}
		}
		$js .= 'window.BG.optL=' . wp_json_encode( (object) $opts ) . ';';
	}
	$js .= '(function(B,D){B.cutoffHour=D.cutoffHour;B.areas=D.areas;B.towns=D.towns.map(function(t){t.min=Math.min.apply(null,t.runs.map(function(r){return r.min;}));return t;});})(window.BG,' . wp_json_encode( $delivery ) . ');';
	$js .= 'window.BG.closed=' . wp_json_encode( bg_delivery_closed_days() ) . ';window.BG.notice=' . wp_json_encode( bg_notice_text() ) . ';';
	return $js;
}

/** Az értesítősáv szövege (a fejléc felett), vagy '' ha ki van kapcsolva. */
function bg_notice_text() {
	$n = bg_notice();
	return $n['on'] ? bg_t( $n['text'] ) : '';
}
function bg_notice() {
	$n = get_option( 'bg_notice' );
	return is_array( $n ) ? $n + array( 'on' => false, 'text' => '' ) : array(
		'on'   => true,
		'text' => 'Megújult a honlapunk! Bármi kérdésed van, hívd ezt a számot: 06 70 947 0077',
	);
}

function bg_catalog_script_url() {
	// Nyelvenként külön hash, egy tárolóban: a bg_catalog_hash_v2 törlése mindkettőt frissíti.
	$all  = get_transient( 'bg_catalog_hash_v2' );
	$all  = is_array( $all ) ? $all : array();
	$key  = bg_lang() . BG_CORE_VERSION;
	$hash = $all[ $key ] ?? '';
	if ( ! $hash ) {
		$hash        = substr( md5( bg_catalog_script_body() ), 0, 12 );
		$all[ $key ] = $hash;
		set_transient( 'bg_catalog_hash_v2', $all, DAY_IN_SECONDS );
	}
	return add_query_arg( 'bg_catalog', $hash, home_url( '/' ) );
}

add_action( 'init', function () {
	if ( empty( $_GET['bg_catalog'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$body = bg_catalog_script_body();
	$hash = substr( md5( $body ), 0, 12 );
	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	if ( sanitize_key( wp_unslash( $_GET['bg_catalog'] ) ) === $hash ) { // phpcs:ignore WordPress.Security.NonceVerification
		header( 'Cache-Control: public, max-age=31536000, immutable' );
	} else {
		header( 'Cache-Control: public, max-age=300' );
	}
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON-kódolt adat
	exit;
}, 99 ); // a WooCommerce termék-típusai és taxonómiái már regisztrálva

/* Tartalomváltozáskor új hash (új URL), így a régi gyorsítótár nem számít. */
add_action( 'update_option_bg_towns', function () {
	delete_transient( 'bg_catalog_hash_v2' );
} );
add_action( 'add_option_bg_towns', function () {
	delete_transient( 'bg_catalog_hash_v2' );
} );
add_action( 'delete_option_bg_towns', function () {
	delete_transient( 'bg_catalog_hash_v2' );
} );

/**
 * Az oldal-gyorsítótár ürítése (Kinsta), hogy egy beállítás (pl. új település) azonnal látsszon.
 * Ha nincs Kinsta MU-bővítmény (helyi gép), nem csinál semmit.
 */
function bg_purge_page_cache() {
	global $kinsta_cache;
	if ( isset( $kinsta_cache->kinsta_cache_purge ) && method_exists( $kinsta_cache->kinsta_cache_purge, 'purge_complete_caches' ) ) {
		$kinsta_cache->kinsta_cache_purge->purge_complete_caches();
	}
	do_action( 'bg_purge_page_cache' );
}
