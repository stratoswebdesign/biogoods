<?php
/**
 * Szabadon megadható mennyiség (dkg-ban).
 *
 * A vásárló a kilóáras termékeknél nem kiszerelés-darabot rendel (pl. 3 × 10 dkg párizsi), hanem
 * beírja, mennyit kér: 25 dkg párizsi, 70 dkg darálthús. A tétel ára: kilóár × kért mennyiség,
 * kerekítve. A kosárban 1 darab tétel lesz, a kért mennyiséggel (cart item: bg_g = gramm).
 *
 * Mely termékek: a `_bg_cw` termékmeta dönt (igen/nem); ha nincs megadva, az alapérték igen a
 * kilóáras tőkehúsoknál, felvágottaknál, kolbászoknál, szalámiknál és szalonnáknál, kivéve a
 * darabos/csomagolt termékeket (pár, doboz, csomag, szelet, akció, krém, rilette) és az 1 kg
 * fölötti kiszereléseket. Lépésköz 5 dkg. A darabáras tőkehúsok (dagadó, BBQ oldalas, tomahawk,
 * T-bone, csülök) darabra rendelhetők. Egységár-kijelzés (`_bg_unit_disp`): Ft/kg, a felvágottaknál
 * és a darálthúsnál Ft/10 dkg. Termékenként a termékszerkesztőben állítható.
 */

defined( 'ABSPATH' ) || exit;

const BG_CW_MIN  = 100;   // 10 dkg
const BG_CW_MAX  = 10000; // 10 kg
const BG_CW_STEP = 50;    // 5 dkg (Artúr, 2026-12-21: ötösével állítható)

function bg_cw_enabled( $product_id ) {
	$product_id = (int) $product_id;
	$unit       = (float) get_post_meta( $product_id, '_bg_unit', true );
	if ( $unit <= 0 ) {
		return false;
	}
	$v = (string) get_post_meta( $product_id, '_bg_cw', true );
	if ( '' !== $v ) {
		return 'yes' === $v;
	}
	if ( get_post_meta( $product_id, '_bg_giftcard', true ) ) {
		return false;
	}
	$cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'slugs' ) );
	if ( ! is_array( $cats ) || ! array_intersect( $cats, array( 'tokehusok', 'felvagottak', 'kolbaszok', 'szalonnak' ) ) ) {
		return false;
	}
	$name = get_the_title( $product_id );
	if ( preg_match( '/pár\b|páros|×|doboz|csomag|szelet|akció|krém|rilette|tömlős|virsli|dagadó|bbq|tomahawk|t-bone|csülök/iu', $name ) ) {
		return false;
	}
	$g = bg_cw_pack_grams( (string) get_post_meta( $product_id, '_bg_pack', true ) );
	return ! $g || $g <= 1000;
}

/** „500 g”, „1,5 kg” → gramm (0, ha nem értelmezhető). */
function bg_cw_pack_grams( $pack ) {
	if ( ! preg_match( '/([\d.,]+)\s*(kg|g)\b/i', $pack, $m ) ) {
		return 0;
	}
	$n = (float) str_replace( ',', '.', $m[1] );
	return (int) round( 'kg' === strtolower( $m[2] ) ? $n * 1000 : $n );
}

/** Az egységár kijelzése: 100 (Ft/10 dkg) vagy 1000 (Ft/kg). */
function bg_cw_unit_display( $product_id ) {
	$v = (string) get_post_meta( $product_id, '_bg_unit_disp', true );
	if ( in_array( $v, array( '100', '1000' ), true ) ) {
		return (int) $v;
	}
	return has_term( 'felvagottak', 'product_cat', $product_id ) || preg_match( '/darált/iu', get_the_title( $product_id ) ) ? 100 : 1000;
}

/** A kért mennyiség ellenőrizve (gramm, 1 dkg-ra kerekítve), vagy 0. */
function bg_cw_sanitize( $grams ) {
	$g = (int) round( (float) $grams / BG_CW_STEP ) * BG_CW_STEP;
	return $g >= BG_CW_MIN && $g <= BG_CW_MAX ? $g : 0;
}

/** 250 → „25 dkg”, 1500 → „1,5 kg” (angolul 250 g, 1.5 kg). */
function bg_cw_label( $g ) {
	$g = (int) $g;
	if ( bg_is_en() ) {
		return $g >= 1000 ? (float) round( $g / 1000, 2 ) . ' kg' : $g . ' g';
	}
	if ( $g >= 1000 ) {
		return rtrim( rtrim( number_format( $g / 1000, 2, ',', '' ), '0' ), ',' ) . ' kg';
	}
	return rtrim( rtrim( number_format( $g / 10, 1, ',', '' ), '0' ), ',' ) . ' dkg';
}

/**
 * A ténylegesen érvényes kilóár: akció idején a kilóár az akciós ár arányában csökken
 * (pl. 20%-os akció → a kilóár is 20%-kal kevesebb), így a dkg-os termékeknél is működik az akció.
 */
function bg_cw_unit( $product_id ) {
	$unit = (float) get_post_meta( $product_id, '_bg_unit', true );
	$p    = wc_get_product( $product_id );
	if ( $unit && $p && $p->is_on_sale() ) {
		$reg = (float) $p->get_regular_price();
		$now = (float) $p->get_price();
		if ( $reg > 0 && $now > 0 && $now < $reg ) {
			$unit = round( $unit * $now / $reg );
		}
	}
	return $unit;
}

function bg_cw_price( $product_id, $g ) {
	return round( bg_cw_unit( $product_id ) * (int) $g / 1000 );
}

/* Kosár: a tétel ára a kilóár × kért mennyiség. */
add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	foreach ( $cart->get_cart() as $ci ) {
		if ( ! empty( $ci['bg_g'] ) && isset( $ci['data'] ) && bg_cw_enabled( $ci['product_id'] ) ) {
			$ci['data']->set_price( bg_cw_price( $ci['product_id'], $ci['bg_g'] ) );
		}
	}
}, 20 );

/* A munkamenetből visszatöltött kosárban is megmaradjon. */
add_filter( 'woocommerce_get_cart_item_from_session', function ( $item, $values ) {
	if ( ! empty( $values['bg_g'] ) ) {
		$item['bg_g'] = (int) $values['bg_g'];
	}
	return $item;
}, 10, 2 );

add_filter( 'woocommerce_get_item_data', function ( $data, $ci ) {
	if ( ! empty( $ci['bg_g'] ) ) {
		$data[] = array( 'key' => bg_t( 'Kért mennyiség' ), 'value' => esc_html( bg_cw_label( $ci['bg_g'] ) ) );
	}
	return $data;
}, 5, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['bg_g'] ) ) {
		$item->add_meta_data( 'Kért mennyiség', BG_I18n::in( 'hu', function () use ( $values ) {
			return bg_cw_label( $values['bg_g'] );
		} ), true );
		$item->add_meta_data( '_bg_g', (int) $values['bg_g'], true );
	}
}, 10, 3 );

add_filter( 'woocommerce_hidden_order_itemmeta', function ( $hidden ) {
	$hidden[] = '_bg_g';
	return $hidden;
} );

/* Termékszerkesztő: kapcsoló az Általános fülön. */
add_action( 'woocommerce_product_options_pricing', function () {
	global $post;
	$def = bg_cw_enabled( $post->ID );
	woocommerce_wp_select( array(
		'id'          => '_bg_cw',
		'label'       => 'Szabad mennyiség (dkg)',
		'options'     => array( '' => 'Automatikus (most: ' . ( $def ? 'igen' : 'nem' ) . ')', 'yes' => 'Igen', 'no' => 'Nem' ),
		'value'       => (string) get_post_meta( $post->ID, '_bg_cw', true ),
		'desc_tip'    => true,
		'description' => 'Ha igen, a vásárló dkg-ban írja be, mennyit kér (legalább 10 dkg, 5 dkg-os lépésekben), az ár a kilóárból számolódik. Kilóár nélkül nem működik.',
	) );
	woocommerce_wp_select( array(
		'id'      => '_bg_unit_disp',
		'label'   => 'Egységár kijelzése',
		'options' => array( '' => 'Automatikus (most: ' . ( 100 === bg_cw_unit_display( $post->ID ) ? 'Ft/10 dkg' : 'Ft/kg' ) . ')', '1000' => 'Ft/kg', '100' => 'Ft/10 dkg' ),
		'value'   => (string) get_post_meta( $post->ID, '_bg_unit_disp', true ),
	) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( ! isset( $_POST['_bg_cw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- a WooCommerce termékmentése ellenőrzi
		return;
	}
	$d = isset( $_POST['_bg_unit_disp'] ) ? sanitize_key( wp_unslash( $_POST['_bg_unit_disp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $d, array( '100', '1000' ), true ) ) {
		$product->update_meta_data( '_bg_unit_disp', $d );
	} else {
		$product->delete_meta_data( '_bg_unit_disp' );
	}
	$v = sanitize_key( wp_unslash( $_POST['_bg_cw'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $v, array( 'yes', 'no' ), true ) ) {
		$product->update_meta_data( '_bg_cw', $v );
	} else {
		$product->delete_meta_data( '_bg_cw' );
	}
} );
