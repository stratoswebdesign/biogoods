<?php
/**
 * Számlázz.hu: az „Integration for Szamlazz.hu & WooCommerce” bővítmény igazítása a bolthoz.
 *
 * A WooCommerce adószámítása ki van kapcsolva (az árak bruttók), ezért a bővítmény magától nem tudná a tételek
 * ÁFA-kulcsát. Itt kapja meg a `vat.php` szerinti kulcsot, és a bruttó árból számolja vissza a nettót.
 * A Számla Agent kulcsot a bővítmény beállításainál kell megadni, itt nem tároljuk.
 */

defined( 'ABSPATH' ) || exit;

/** Tétel ÁFA-kulcsa. A bővítmény a float értéket tekinti számszerű kulcsnak. */
add_filter( 'wc_szamlazz_calculate_item_prices_args', function ( $args ) {
	if ( (float) $args['tax'] ) {
		return $args; // A WooCommerce számolt adót: nem írjuk felül.
	}
	$item = $args['order_item'];
	if ( $item instanceof WC_Order_Item_Product ) {
		$vat = bg_vat_for_product( $item->get_product_id() );
		if ( null !== $vat['rate'] ) {
			$args['vat_rate'] = (float) $vat['rate'];
		}
	} elseif ( $item instanceof WC_Order_Item_Shipping || $item instanceof WC_Order_Item_Fee ) {
		$args['vat_rate'] = (float) BG_VAT_DEFAULT;
	}
	return $args;
} );

/** A pénztárban megadott adószám. */
add_filter( 'wc_szamlazz_xml_adoszam', function ( $taxcode, $order ) {
	return $taxcode ? $taxcode : (string) $order->get_meta( '_billing_vat_number' );
}, 10, 2 );

/** Miért nem készülhet automatikus számla a rendelésről? Üres szöveg, ha készülhet. */
function bg_szamlazz_skip_reason( WC_Order $order ) {
	if ( bg_legacy_is( $order ) ) {
		return 'a régi 1Min webshopból átvett rendelés';
	}
	if ( false !== strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'kinsta.cloud' ) ) {
		return 'a webshop még a tesztcímen fut';
	}
	if ( bg_gc_used_amounts( $order ) ) {
		return 'ajándékkártyával (részben) fizetett rendelés, a számlát kézzel kell kiállítani';
	}
	foreach ( $order->get_items() as $item ) {
		if ( 'utalvany' === bg_vat_for_product( $item->get_product_id() )['key'] ) {
			return 'ajándékkártya is van a rendelésben, a bizonylatot kézzel kell kiállítani';
		}
	}
	return '';
}

add_filter( 'wc_szamlazz_should_generate_auto_invoice', function ( $should, $order_id ) {
	$order = wc_get_order( $order_id );
	return $should && $order && '' === bg_szamlazz_skip_reason( $order ) ? $should : false;
}, 10, 2 );

/** Teljesítéskor megjegyzés a rendelésen, ha a számlát kézzel kell elintézni. */
add_action( 'woocommerce_order_status_completed', function ( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( ! $order || ! function_exists( 'WC_Szamlazz' ) || bg_legacy_is( $order ) ) {
		return;
	}
	$why = bg_szamlazz_skip_reason( $order );
	if ( $why ) {
		$order->add_order_note( 'Nem készült automatikus számla: ' . $why . '.' );
	}
}, 20, 2 );
