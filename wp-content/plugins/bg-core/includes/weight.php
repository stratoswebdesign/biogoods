<?php
/**
 * Tényleges súly szerinti elszámolás.
 *
 * A „súly szerint számolt” termékeknél (alapból a tőkehúsok; termékenként kapcsolható) a
 * boltkezelő összekészítés után beírja a rendelésben a lemért súlyt, és a tétel ára a
 * kilóár × mért súly lesz. A rendelés végösszege újraszámolódik, így a járatlistán a
 * beszedendő összeg is a valós lesz. Online fizetésnél a SimplePay kétlépcsős
 * fizetése (zárolás, majd terhelés a végösszeggel) követi, lásd simplepay.php.
 */

defined( 'ABSPATH' ) || exit;

function bg_is_weighted( $product_id ) {
	$v = get_post_meta( $product_id, '_bg_weighted', true );
	if ( '' !== $v ) {
		return 'yes' === $v;
	}
	return has_term( 'tokehusok', 'product_cat', $product_id ) && (float) get_post_meta( $product_id, '_bg_unit', true ) > 0;
}

/* Termékszerkesztő: kapcsoló és kilóár */
add_action( 'woocommerce_product_options_pricing', function () {
	global $post;
	woocommerce_wp_text_input(
		array(
			'id'                => '_bg_unit',
			'label'             => 'Kilóár (Ft/kg)',
			'type'              => 'number',
			'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
			'desc_tip'          => true,
			'description'       => 'A kilóár kötelezően feltüntetendő, és a súly szerinti elszámolás alapja.',
		)
	);
	woocommerce_wp_select(
		array(
			'id'          => '_bg_weighted',
			'label'       => 'Súly szerinti elszámolás',
			'options'     => array( '' => 'Alapértelmezés (tőkehúsnál igen)', 'yes' => 'Igen', 'no' => 'Nem' ),
			'desc_tip'    => true,
			'description' => 'Ha igen, a rendelésben megadható a lemért súly, és a tétel ára ahhoz igazodik.',
			'value'       => get_post_meta( $post->ID, '_bg_weighted', true ),
		)
	);
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	// phpcs:disable WordPress.Security.NonceVerification -- a WooCommerce termékmentése ellenőrzi
	if ( isset( $_POST['_bg_unit'] ) ) {
		$product->update_meta_data( '_bg_unit', absint( $_POST['_bg_unit'] ) ?: '' );
	}
	if ( isset( $_POST['_bg_weighted'] ) ) {
		$v = sanitize_key( wp_unslash( $_POST['_bg_weighted'] ) );
		$product->update_meta_data( '_bg_weighted', in_array( $v, array( 'yes', 'no' ), true ) ? $v : '' );
	}
	// phpcs:enable
} );

/* Rendelés: „Mért súlyok” doboz */
add_action( 'add_meta_boxes', function () {
	$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
	add_meta_box( 'bg-weights', 'Mért súlyok (súly szerinti elszámolás)', 'bg_weights_box', $screen, 'normal', 'high' );
} );

function bg_weights_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}
	$rows = array();
	foreach ( $order->get_items() as $item_id => $item ) {
		$pid = $item->get_product_id();
		if ( $pid && bg_is_weighted( $pid ) ) {
			$rows[ $item_id ] = $item;
		}
	}
	if ( ! $rows ) {
		echo '<p>Ebben a rendelésben nincs súly szerint elszámolt termék.</p>';
		return;
	}
	wp_nonce_field( 'bg_weights', 'bg_weights_nonce' );
	echo '<p>Összekészítés után írd be tételenként a <strong>lemért összsúlyt grammban</strong> (ha 2 darab van, a kettő együtt). A tétel ára: kilóár × mért súly. Mentéskor a rendelés végösszege újraszámolódik.</p>';
	echo '<table class="widefat striped"><thead><tr><th>Termék</th><th>Db</th><th>Rendelt kiszerelés</th><th>Kilóár</th><th>Eredeti ár</th><th>Mért súly (g)</th><th>Új ár</th></tr></thead><tbody>';
	foreach ( $rows as $item_id => $item ) {
		$pid    = $item->get_product_id();
		$unit   = (float) ( $item->get_meta( '_bg_unit' ) ?: bg_cw_unit( $pid ) );
		$orig   = $item->get_meta( '_bg_orig_total' );
		$orig   = '' !== $orig ? (float) $orig : (float) $item->get_total();
		$weight = $item->get_meta( '_bg_weight_g' );
		echo '<tr><td>' . esc_html( $item->get_name() ) . ( $item->get_meta( 'Kivitel' ) ? '<br><span class="description">' . esc_html( $item->get_meta( 'Kivitel' ) ) . '</span>' : '' ) . '</td>';
		echo '<td>' . (int) $item->get_quantity() . '</td>';
		echo '<td>' . esc_html( $item->get_meta( '_bg_g' ) && function_exists( 'bg_cw_label' ) ? bg_cw_label( $item->get_meta( '_bg_g' ) ) . ' (kért)' : (string) get_post_meta( $pid, '_bg_pack', true ) ) . '</td>';
		echo '<td>' . esc_html( BG_Delivery::ft( $unit ) ) . '/kg</td>';
		echo '<td>' . esc_html( BG_Delivery::ft( $orig ) ) . '</td>';
		echo '<td><input type="number" min="0" step="1" name="bg_weight[' . (int) $item_id . ']" value="' . esc_attr( $weight ) . '" style="width:110px" placeholder="pl. 1320"></td>';
		echo '<td>' . ( '' !== $weight ? '<strong>' . esc_html( BG_Delivery::ft( (float) $item->get_total() ) ) . '</strong>' : '–' ) . '</td></tr>';
	}
	echo '</tbody></table><p class="description">Üresen hagyott mezőnél az eredeti ár marad. A mező törlésével visszaáll az eredeti ár.</p>';
}

/** A tétel fizetendő / kedvezmény előtti árának aránya az első mérlegeléskor (1 = nincs kedvezmény). */
function bg_weight_item_ratio( WC_Order_Item_Product $item ) {
	$sub = (float) $item->get_meta( '_bg_orig_subtotal' );
	return $sub > 0 ? min( 1, max( 0, (float) $item->get_meta( '_bg_orig_total' ) / $sub ) ) : 1;
}

/**
 * Az 1Minből áthozott rendeléseknél a kupon a rendelés végösszegében van, nem a tételeken: a kedvezmény
 * aránya (pl. 0,1), vagy 0. Az első mérlegeléskor eltároljuk, hogy ismételt mérésnél se változzon.
 */
function bg_weight_legacy_rate( WC_Order $order ) {
	if ( ! $order->get_meta( '_bg_1min_id' ) ) {
		return 0.0;
	}
	$saved = $order->get_meta( '_bg_weight_rate' );
	if ( '' !== $saved ) {
		return (float) $saved;
	}
	$items = 0.0;
	foreach ( $order->get_items() as $item ) {
		$items += (float) $item->get_total();
	}
	$off  = $items + (float) $order->get_total_fees() + (float) $order->get_shipping_total() - (float) $order->get_total();
	$rate = $items > 0 && $off >= 1 ? min( 1, $off / $items ) : 0.0;
	$order->update_meta_data( '_bg_weight_rate', (string) $rate );
	return $rate;
}

/** Végösszeg a lemért súlyok után, a kuponok és ajándékkártyák megtartásával. */
function bg_weight_recalculate( WC_Order $order, $legacy_rate ) {
	if ( $order->get_meta( '_bg_1min_id' ) ) {
		$order->calculate_totals( false );
		if ( $legacy_rate > 0 ) {
			$items = 0.0;
			foreach ( $order->get_items() as $item ) {
				$items += (float) $item->get_total();
			}
			$off = round( $items * $legacy_rate );
			$order->set_discount_total( $off );
			$order->set_total( (float) $order->get_total() - $off );
			$codes = $order->get_items( 'coupon' );
			if ( 1 === count( $codes ) ) {
				reset( $codes )->set_discount( $off );
			}
		}
		return;
	}
	if ( ! $order->get_coupon_codes() ) {
		$order->calculate_totals( false );
		return;
	}
	add_filter( 'woocommerce_order_recalculate_coupons_coupon_object', 'bg_weight_coupon_as_ordered', 10, 4 );
	$order->recalculate_coupons();
	remove_filter( 'woocommerce_order_recalculate_coupons_coupon_object', 'bg_weight_coupon_as_ordered', 10 );
	bg_weight_sync_giftcards( $order );
}

/**
 * Az újraszámolás a rendeléskori kuponértékkel fusson, ne a mostanival: a százalék közben módosulhatott,
 * az ajándékkártya egyenlegéből pedig a felhasznált összeg már le van vonva.
 */
function bg_weight_coupon_as_ordered( $coupon, $code, $coupon_item, $order ) {
	if ( ! $coupon instanceof WC_Coupon ) {
		return $coupon;
	}
	$amount = null;
	if ( bg_is_gc_coupon( $coupon ) ) {
		$used = (float) $coupon_item->get_discount() + (float) $coupon_item->get_discount_tax();
		$max  = $coupon_item->get_meta( '_bg_gc_max' );
		if ( '' === $max ) {
			$max = $used;
			$coupon_item->update_meta_data( '_bg_gc_max', $max ); // Ennyit fizetett a vevő a kártyával a rendeléskor.
		}
		$amount = min( (float) $max, $used + (float) $coupon->get_amount() );
	} else {
		$info = json_decode( (string) $coupon_item->get_meta( 'coupon_info' ), true );
		if ( is_array( $info ) && isset( $info[3] ) && ( $info[2] ?? null ) === ( 'fixed_cart' === $coupon->get_discount_type() ? null : $coupon->get_discount_type() ) ) {
			$amount = (float) $info[3];
		}
	}
	if ( null !== $amount ) {
		$coupon = clone $coupon;
		$coupon->set_amount( $amount ); // Csak a számoláshoz, nem mentjük.
	}
	return $coupon;
}

/** Ha a mért súly miatt kevesebb (vagy újra több) kell az ajándékkártyáról, az egyenleg is kövesse. */
function bg_weight_sync_giftcards( WC_Order $order ) {
	$debited = $order->get_meta( '_bg_gc_debited' );
	if ( ! is_array( $debited ) ) {
		return;
	}
	foreach ( bg_gc_used_amounts( $order ) as $id => $now ) {
		$diff = isset( $debited[ $id ] ) ? (float) $debited[ $id ] - $now : 0.0;
		if ( abs( $diff ) < 1 ) {
			continue;
		}
		$c = new WC_Coupon( $id );
		$c->set_amount( max( 0, (float) $c->get_amount() + $diff ) );
		$c->save();
		$debited[ $id ] = $now;
		$order->add_order_note( 'Ajándékkártya ' . strtoupper( $c->get_code() ) . ': a mért súly miatt ' . BG_Delivery::ft( abs( $diff ) ) . ( $diff > 0 ? ' visszaírva' : ' levonva' ) . ', egyenleg ' . BG_Delivery::ft( $c->get_amount() ) . '.' );
	}
	$order->update_meta_data( '_bg_gc_debited', $debited );
}

add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	if ( empty( $_POST['bg_weights_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bg_weights_nonce'] ) ), 'bg_weights' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_shop_orders' ) || empty( $_POST['bg_weight'] ) || ! is_array( $_POST['bg_weight'] ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$changed = array();
	$legacy  = bg_weight_legacy_rate( $order );
	$coupons = (bool) $order->get_coupon_codes();
	$order->get_items(); // A lenti get_item( …, false ) ezeket az objektumokat adja vissza, így az újraszámolás is ezeket látja.
	foreach ( wp_unslash( $_POST['bg_weight'] ) as $item_id => $grams ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- számmá alakítjuk
		$item = $order->get_item( absint( $item_id ), false );
		if ( ! $item instanceof WC_Order_Item_Product || ! bg_is_weighted( $item->get_product_id() ) ) {
			continue;
		}
		$grams = '' === trim( (string) $grams ) ? '' : absint( $grams );
		$prev  = $item->get_meta( '_bg_weight_g' );
		if ( (string) $prev === (string) $grams ) {
			continue;
		}
		$orig = $item->get_meta( '_bg_orig_total' );
		if ( '' === $orig ) {
			$orig = (float) $item->get_total();
			$item->update_meta_data( '_bg_orig_total', $orig );
			$item->update_meta_data( '_bg_orig_subtotal', (float) $item->get_subtotal() );
			if ( ! (float) $item->get_meta( '_bg_unit' ) ) {
				$item->update_meta_data( '_bg_unit', bg_cw_unit( $item->get_product_id() ) );
			}
		}
		$unit = (float) $item->get_meta( '_bg_unit' );
		if ( '' === $grams || ! $unit ) {
			$full = $item->get_meta( '_bg_orig_subtotal' );
			$new  = (float) $orig;
			$full = '' !== $full ? (float) $full : $new;
			$item->delete_meta_data( '_bg_weight_g' );
			$item->delete_meta_data( 'Mért súly' );
		} else {
			// Kedvezmény előtti és utáni ár: a tételen lévő kedvezmény aránya megmarad.
			$full = round( $unit * $grams / 1000 );
			$new  = $coupons || ! $order->get_meta( '_bg_1min_id' ) ? round( $full * bg_weight_item_ratio( $item ) ) : $full;
			$item->update_meta_data( '_bg_weight_g', $grams );
			$item->update_meta_data( 'Mért súly', number_format( $grams, 0, ',', ' ' ) . ' g × ' . number_format( $unit, 0, ',', ' ' ) . ' Ft/kg' );
		}
		$item->set_subtotal( $full );
		$item->set_total( $new );
		$item->save();
		$changed[] = $item->get_name() . ': ' . ( '' === $grams ? 'eredeti ár' : $grams . ' g' ) . ' → ' . BG_Delivery::ft( $full );
	}
	if ( $changed ) {
		$before = (float) $order->get_total();
		bg_weight_recalculate( $order, $legacy );
		$off = (float) $order->get_discount_total();
		$order->add_order_note( 'Súly szerinti elszámolás: ' . implode( '; ', $changed ) . '.' . ( $off > 0 ? ' Kedvezmény: −' . BG_Delivery::ft( $off ) . '.' : '' ) . ' Végösszeg: ' . BG_Delivery::ft( $before ) . ' → ' . BG_Delivery::ft( $order->get_total() ) . '.' );
		$order->save();
	}
}, 20 );

/* A rendeléskor érvényes (akciós) kilóár a tételen marad, így egy későbbi árváltozás nem írja át a mérlegelést. */
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['product_id'] ) && bg_is_weighted( $values['product_id'] ) ) {
		$item->update_meta_data( '_bg_unit', bg_cw_unit( $values['product_id'] ) );
	}
}, 10, 3 );

/* A belső mezők ne látszódjanak a vásárlónak (a „Mért súly” igen). */
add_filter( 'woocommerce_hidden_order_itemmeta', function ( $hidden ) {
	return array_merge( $hidden, array( '_bg_weight_g', '_bg_orig_total', '_bg_orig_subtotal', '_bg_unit' ) );
} );

/* Tájékoztatás a pénztárban, ha van súly szerint számolt termék a kosárban. */
add_action( 'woocommerce_review_order_before_payment', function () {
	if ( ! WC()->cart ) {
		return;
	}
	foreach ( WC()->cart->get_cart() as $ci ) {
		if ( bg_is_weighted( $ci['product_id'] ) ) {
			echo '<p class="bg-weight-note" style="font-size:14px;margin:12px 0">' . esc_html( bg_t( 'A tőkehúsok ára a lemért súly szerint kis mértékben eltérhet: a végösszeget a kiszerelés tényleges súlya alapján, a feltüntetett kilóárral számoljuk.' ) ) . '</p>';
			return;
		}
	}
} );
