<?php
/**
 * Pénztár: település és kiszállítási nap kiválasztása, szerveroldali ellenőrzés
 * (határidő, járat, minimum, irányítószám), mentés a rendelésbe.
 */

defined( 'ABSPATH' ) || exit;

/** A pénztár mezői: csak magyar cím, a település a listából, plusz kiszállítási nap. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$towns   = array( '' => bg_t( 'Válassz települést…' ) );
	foreach ( BG_Delivery::towns() as $t ) {
		$towns[ $t['name'] ] = $t['name'];
	}
	ksort( $towns, SORT_LOCALE_STRING );

	$session_town = WC()->session ? (string) WC()->session->get( 'bg_town' ) : '';
	$session_day  = WC()->session ? (string) WC()->session->get( 'bg_day' ) : '';

	$b = &$fields['billing'];
	unset( $b['billing_address_2'], $b['billing_state'] );
	$b['billing_country']['default'] = 'HU';
	$b['billing_last_name']['priority']  = bg_is_en() ? 20 : 10;
	$b['billing_first_name']['priority'] = bg_is_en() ? 10 : 20;
	$b['billing_company']['label']       = bg_t( 'Cégnév (céges számlához)' );
	$b['billing_postcode']['priority']   = 60;
	$b['billing_city']                  = array(
		'type'     => 'select',
		'label'    => bg_t( 'Település' ),
		'required' => true,
		'options'  => $towns,
		'default'  => $session_town,
		'class'    => array( 'form-row-wide', 'bg-town' ),
		'priority' => 65,
	);
	$b['billing_address_1']['label']    = bg_t( 'Utca, házszám' );
	$b['billing_phone']['required']     = true; // a sofőr kiszállítás előtt hívhat
	$b['billing_phone']['label']        = bg_t( 'Telefonszám' );
	$b['billing_country']['class']      = array( 'form-row-wide', 'bg-hidden' );
	$b['billing_address_1']['priority'] = 70;
	$b['billing_vat_number']            = array(
		'type'     => 'text',
		'label'    => bg_t( 'Adószám (céges számlához)' ),
		'required' => false,
		'class'    => array( 'form-row-wide' ),
		'priority' => 35,
	);

	$days = array( '' => bg_t( 'Előbb válassz települést' ) );
	if ( $session_town && ( $t = BG_Delivery::town( $session_town ) ) ) {
		$days = bg_day_options( $t );
	}
	$fields['order']['bg_day'] = array(
		'type'        => 'select',
		'label'       => bg_t( 'Melyik napra kéred a kiszállítást?' ),
		'required'    => true,
		'options'     => $days,
		'default'     => $session_day,
		'class'       => array( 'form-row-wide', 'bg-day' ),
		'priority'    => 5,
		'description' => bg_t( 'A legközelebbi és a későbbi járatok közül is választhatsz. Rendelés a kiszállítást megelőző napon 12 óráig. Ha nem vagy otthon, a csomagot a kapura akasztjuk, az ajtó elé tesszük vagy a szomszédnál hagyjuk.' ),
	);
	return $fields;
} );

/** A választható napok egy településhez: 'Y-m-d' => 'november 27., péntek · min. 5 000 Ft'. */
function bg_day_options( array $town ) {
	$out = array( '' => bg_t( 'Válassz napot…' ) );
	foreach ( BG_Delivery::next_deliveries( $town, 6 ) as $d ) {
		$out[ $d['date'] ] = BG_Delivery::date_label( $d['date'] ) . ' · min. ' . BG_Delivery::ft( $d['min'] );
	}
	if ( 1 === count( $out ) ) {
		$out = array( '' => bg_t( 'Jelenleg nincs meghirdetett járat' ) );
	}
	return $out;
}

/** A magyar címformátum „Város” címkéje helyett „Település”, és a telefonszám kötelező. */
add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
	$locale['HU']['city']  = array_merge( $locale['HU']['city'] ?? array(), array( 'label' => bg_t( 'Település' ) ) );
	$locale['HU']['state'] = array( 'required' => false, 'hidden' => true );
	if ( bg_is_en() ) { // angolul a keresztnév áll elöl
		$locale['HU']['first_name'] = array( 'class' => array( 'form-row-first' ), 'priority' => 10 );
		$locale['HU']['last_name']  = array( 'class' => array( 'form-row-last' ), 'priority' => 20 );
	}
	return $locale;
} );
add_filter( 'woocommerce_billing_fields', function ( $f ) {
	if ( isset( $f['billing_phone'] ) ) {
		$f['billing_phone']['required'] = true;
	}
	return $f;
}, 20 );

/** Csak Magyarországra szállítunk; a szállítási cím a számlázási címmel egyezik. */
add_filter( 'woocommerce_ship_to_different_address_checked', '__return_false' );
add_filter( 'pre_option_woocommerce_ship_to_destination', function () {
	return 'billing_only';
} );
add_filter( 'pre_option_woocommerce_allowed_countries', function () {
	return 'specific';
} );
add_filter( 'pre_option_woocommerce_specific_allowed_countries', function () {
	return array( 'HU' );
} );

/** Napok a pénztár JavaScriptjének: település => [ [date, label], … ]. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}
	$map = array();
	foreach ( BG_Delivery::towns() as $t ) {
		$list = array();
		foreach ( BG_Delivery::next_deliveries( $t, 6 ) as $d ) {
			$list[] = array( $d['date'], BG_Delivery::date_label( $d['date'] ) . ' · min. ' . BG_Delivery::ft( $d['min'] ), $d['min'] );
		}
		$map[ $t['name'] ] = $list;
	}
	$sub = WC()->cart ? (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax() : 0;
	wp_register_script( 'bg-checkout', BG_CORE_URL . 'assets/checkout.js', array( 'jquery' ), BG_CORE_VERSION, true );
	wp_localize_script( 'bg-checkout', 'BG_DAYS', array(
		'towns'    => $map,
		'subtotal' => $sub,
		't'        => array(
			'town1' => bg_t( 'Előbb válassz települést' ),
			'none'  => bg_t( 'Jelenleg nincs meghirdetett járat' ),
			'day'   => bg_t( 'Válassz napot…' ),
			'town'  => bg_t( 'Válassz települést…' ),
		),
	) );
	wp_enqueue_script( 'bg-checkout' );
} );

/** Szerveroldali ellenőrzés: ez dönt, nem a böngésző. */
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	if ( bg_is_pickup_checkout() ) {
		return; // személyes átvétel: nincs járat, határidő és minimum (Petra, 2026-11-26)
	}
	$town = (string) ( $data['billing_city'] ?? '' );
	$day  = isset( $_POST['bg_day'] ) ? sanitize_text_field( wp_unslash( $_POST['bg_day'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- a WooCommerce pénztár már ellenőrizte a nonce-ot
	$sub  = (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax();

	$err = BG_Delivery::validate( $town, $day, $sub );
	if ( $err ) {
		$errors->add( 'bg_delivery', $err );
		return;
	}

	$t   = BG_Delivery::town( $town );
	$zip = preg_replace( '/\D/', '', (string) ( $data['billing_postcode'] ?? '' ) );
	if ( $t && $zip ) {
		$ok = false;
		foreach ( $t['zips'] as $z ) {
			if ( $z === $zip || ( strlen( $z ) < 4 && 0 === strpos( $zip, $z ) ) ) {
				$ok = true;
				break;
			}
		}
		if ( ! $ok ) {
			$errors->add( 'bg_zip', bg_t( 'Az irányítószám nem a választott településhez tartozik. Ellenőrizd a címet.' ) );
		}
	}
}, 10, 2 );

/** Mentés a rendelésbe. */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	if ( bg_is_pickup_checkout() ) {
		$order->update_meta_data( '_bg_pickup', 'yes' );
		$order->update_meta_data( '_bg_pickup_from', bg_pickup_from_date() );
	} else {
		$day = isset( $_POST['bg_day'] ) ? sanitize_text_field( wp_unslash( $_POST['bg_day'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $day ) {
			$order->update_meta_data( '_bg_day', $day );
		}
		$order->update_meta_data( '_bg_town', $order->get_billing_city() );
	}
	if ( ! empty( $_POST['billing_vat_number'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$order->update_meta_data( '_billing_vat_number', sanitize_text_field( wp_unslash( $_POST['billing_vat_number'] ) ) );
	}
	if ( WC()->session ) {
		WC()->session->__unset( 'bg_day' );
	}
} );

/** Megjelenítés: admin rendelés, köszönőoldal, e-mailek. */
function bg_order_delivery_line( $order ) {
	if ( bg_order_is_pickup( $order ) ) {
		return bg_order_pickup_line( $order );
	}
	$day = $order->get_meta( '_bg_day' );
	if ( ! $day ) {
		return '';
	}
	return bg_t( 'Kiszállítás:' ) . ' ' . BG_Delivery::date_label( $day ) . ' · ' . $order->get_meta( '_bg_town' );
}

add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$line = bg_order_delivery_line( $order );
	if ( $line ) {
		echo '<p><strong>' . esc_html( $line ) . '</strong></p>';
	}
	$vat = $order->get_meta( '_billing_vat_number' );
	if ( $vat ) {
		echo '<p>Adószám: ' . esc_html( $vat ) . '</p>';
	}
} );

add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	$line  = $order ? bg_order_delivery_line( $order ) : '';
	if ( $line ) {
		echo '<p class="bg-delivery-line"><strong>' . esc_html( $line ) . '</strong></p>';
	}
}, 5 );

add_action( 'woocommerce_email_order_meta', function ( $order, $sent_to_admin, $plain_text ) {
	$line = bg_order_delivery_line( $order );
	if ( ! $line ) {
		return;
	}
	$note = bg_t( 'Saját hűtött autónkkal visszük ki. Ha nem vagy otthon, a csomagot a kapura akasztjuk, az ajtó elé tesszük vagy a szomszédnál hagyjuk.' );
	if ( bg_order_is_pickup( $order ) ) {
		$i    = bg_pickup_info();
		$note = sprintf( bg_t( 'Cím: %1$s. Nyitvatartás: %2$s. Előre jelezni nem kell. Helyben %3$s is fizethetsz.' ), rtrim( $i['addr'], '.' ), $i['hours'], $i['pay'] );
	}
	if ( $plain_text ) {
		echo "\n" . esc_html( $line ) . "\n" . ( $sent_to_admin ? '' : esc_html( $note ) . "\n" );
		return;
	}
	echo '<div style="margin:0 0 24px;padding:16px 18px;background:#F5F0E6;border-left:4px solid #E3AF00;border-radius:4px">';
	echo '<p style="margin:0;font-size:17px"><strong>' . esc_html( $line ) . '</strong></p>';
	if ( ! $sent_to_admin ) {
		echo '<p style="margin:8px 0 0;font-size:14px">' . esc_html( $note ) . '</p>';
	}
	echo '</div>';
}, 5, 3 );

/* Az e-mail fejlécében a logó sötét sávon jelenjen meg (a logó sárga, átlátszó hátterű). */
add_filter( 'woocommerce_email_styles', function ( $css ) {
	return $css . '#template_header_image{background:#161615;padding:24px 0 8px;border-radius:8px 8px 0 0}#template_header_image img{max-height:90px;width:auto}#template_header{border-radius:0!important}h1{font-family:Arial,Helvetica,sans-serif;text-transform:uppercase;letter-spacing:.02em}';
} );

/** Rendeléslista az adminban: oszlop a kiszállítási nappal (HPOS és régi tárolás). */
foreach ( array( 'manage_woocommerce_page_wc-orders_columns', 'manage_edit-shop_order_columns' ) as $hook ) {
	add_filter( $hook, function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'order_status' === $k ) {
				$new['bg_day'] = 'Kiszállítás';
			}
		}
		return $new;
	} );
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', function ( $col, $order ) {
	if ( 'bg_day' === $col ) {
		$d = $order->get_meta( '_bg_day' );
		if ( bg_order_is_pickup( $order ) ) {
			$from = (string) $order->get_meta( '_bg_pickup_from' );
			echo esc_html( 'Átvétel · Gesztely' . ( $from ? ' · ' . bg_pickup_from_label( $from ) : '' ) );
			return;
		}
		echo $d ? esc_html( BG_Delivery::date_label( $d ) . ' · ' . $order->get_meta( '_bg_town' ) ) : '–';
	}
}, 10, 2 );
