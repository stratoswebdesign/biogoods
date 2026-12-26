<?php
/**
 * Kosár: a sablon kosároldala a böngészőben épül (gyors, gyorsítótárazható), a pénztár előtt
 * pedig ez a végpont átmásolja a WooCommerce kosarába. Az árakat, a készletet és a
 * választható kivitelt itt, a szerveren ellenőrizzük – a böngészőből érkező árat nem használjuk.
 */

defined( 'ABSPATH' ) || exit;

/** A termék választható kivitelei (pl. Egészben / Szeletelve). */
function bg_product_options( $product_id ) {
	$opts = get_post_meta( $product_id, '_bg_options', true );
	return is_array( $opts ) ? array_values( array_filter( array_map( 'strval', $opts ) ) ) : array();
}

/** A választás kérdése (a OneMin opciócsoportjai szerint), pl. „Szeletelve kéred?”. */
function bg_product_options_label( $product_id ) {
	$q = trim( (string) get_post_meta( $product_id, '_bg_options_q', true ) );
	if ( '' !== $q ) {
		return bg_t( $q );
	}
	$all = implode( ' ', bg_product_options( $product_id ) );
	if ( false !== mb_stripos( $all, 'bőr' ) ) {
		return bg_t( 'Bőr nélkül kéred?' );
	}
	if ( false !== mb_stripos( $all, 'darabol' ) ) {
		return bg_t( 'Darabolva kéred?' );
	}
	if ( false !== mb_stripos( $all, 'szelet' ) ) {
		return bg_t( 'Szeletelve kéred?' );
	}
	return bg_t( 'Hogyan kéred?' );
}

/* Termékszerkesztő: a választható kivitel (kötelező választás a webshopban). */
add_action( 'woocommerce_product_options_general_product_data', function () {
	global $post;
	echo '<div class="options_group">';
	woocommerce_wp_textarea_input( array(
		'id'          => '_bg_options_text',
		'label'       => 'Választható kivitel',
		'value'       => implode( "\n", bg_product_options( $post->ID ) ),
		'placeholder' => "Egészben\nSzeletelve",
		'desc_tip'    => true,
		'description' => 'Soronként egy lehetőség. Ha van megadva, a vásárlónak kötelező választania (a OneMin opciócsoportjai szerint). Üresen hagyva nincs választás.',
		'rows'        => 3,
	) );
	woocommerce_wp_text_input( array(
		'id'          => '_bg_options_q',
		'label'       => 'Választás kérdése',
		'placeholder' => bg_product_options_label( $post->ID ),
		'desc_tip'    => true,
		'description' => 'Pl. „Szeletelve kéred?”. Üresen hagyva a lehetőségekből adódik.',
	) );
	echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	// phpcs:disable WordPress.Security.NonceVerification -- a WooCommerce termékmentése ellenőrzi
	if ( isset( $_POST['_bg_options_text'] ) ) {
		$lines = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', wp_unslash( $_POST['_bg_options_text'] ) ) ) ) ) );
		$product->update_meta_data( '_bg_options', $lines );
	}
	if ( isset( $_POST['_bg_options_q'] ) ) {
		$product->update_meta_data( '_bg_options_q', sanitize_text_field( wp_unslash( $_POST['_bg_options_q'] ) ) );
	}
	// phpcs:enable
} );

/* Egyszeri pótlás a OneMin opciócsoportjai alapján (2026-12-21): a Füstölt sonkánál is választható a szeletelés. */
add_action( 'init', function () {
	if ( '1' === get_option( 'bg_opts_seeded' ) || ! post_type_exists( 'product' ) ) {
		return;
	}
	$p = get_page_by_path( 'fustolt-sonka', OBJECT, 'product' );
	if ( $p && ! bg_product_options( $p->ID ) ) {
		update_post_meta( $p->ID, '_bg_options', array( 'Egészben', 'Szeletelve' ) );
	}
	update_option( 'bg_opts_seeded', '1', false );
	if ( function_exists( 'bg_catalog_flush' ) ) {
		bg_catalog_flush();
	}
}, 40 );

/** Azonos eredetű kérés-e (CSRF elleni védelem gyorsítótárazott oldalakhoz, nonce nélkül). */
function bg_same_origin_request() {
	$site = wp_parse_url( home_url(), PHP_URL_HOST );
	foreach ( array( 'HTTP_ORIGIN', 'HTTP_REFERER' ) as $h ) {
		if ( ! empty( $_SERVER[ $h ] ) ) {
			$host = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ), PHP_URL_HOST );
			return $host && strtolower( $host ) === strtolower( $site );
		}
	}
	return false;
}

function bg_ajax_sync_cart() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! bg_same_origin_request() ) {
		wp_send_json_error( array( 'message' => bg_t( 'Érvénytelen kérés.' ) ), 403 );
	}
	$raw  = file_get_contents( 'php://input', false, null, 0, 65536 );
	$body = json_decode( (string) $raw, true );
	if ( ! is_array( $body ) || empty( $body['items'] ) || ! is_array( $body['items'] ) || count( $body['items'] ) > 80 ) {
		wp_send_json_error( array( 'message' => bg_t( 'Üres vagy hibás kosár.' ) ), 400 );
	}

	if ( ! WC()->cart ) {
		wc_load_cart();
	}
	WC()->cart->empty_cart();

	$skipped = array();
	$missing = array();
	foreach ( $body['items'] as $item ) {
		$slug = sanitize_title( $item['id'] ?? '' );
		$qty  = max( 0, min( 99, (int) ( $item['qty'] ?? 0 ) ) );
		if ( ! $slug || ! $qty ) {
			continue;
		}
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		$prod = $post ? wc_get_product( $post->ID ) : null;
		if ( ! $prod || 'publish' !== $prod->get_status() || ! $prod->is_purchasable() || ! $prod->is_in_stock() ) {
			$skipped[] = $slug;
			continue;
		}
		$data = array();
		$opts = bg_product_options( $prod->get_id() );
		if ( $opts ) {
			$opt = isset( $item['opt'] ) ? (string) $item['opt'] : '';
			if ( ! in_array( $opt, $opts, true ) ) {
				// Kötelező választás (OneMin: min. 1, max. 1): választás nélkül nem megy tovább.
				$missing[] = $prod->get_name() . ' – ' . bg_product_options_label( $prod->get_id() );
				continue;
			}
			$data['bg_opt'] = $opt;
		}
		// Szabad mennyiség (dkg): 1 tétel a kért grammal, az árat a custom-weight.php számolja.
		if ( function_exists( 'bg_cw_enabled' ) && bg_cw_enabled( $prod->get_id() ) && ! empty( $item['g'] ) ) {
			$g = bg_cw_sanitize( $item['g'] );
			if ( ! $g ) {
				$skipped[] = $slug;
				continue;
			}
			$data['bg_g'] = $g;
			$qty          = 1;
		}
		WC()->cart->add_to_cart( $prod->get_id(), $qty, 0, array(), $data );
	}

	if ( $missing ) {
		wp_send_json_error( array( 'message' => bg_t( 'Válaszd ki a kosárban:' ) . ' ' . implode( '; ', $missing ) . '.', 'missing' => $missing ), 400 );
	}
	// Házhozszállításnál a település (irányítószám) kötelező.
	if ( ( $body['mode'] ?? 'ship' ) !== 'pickup' && ! BG_Delivery::town( sanitize_text_field( $body['town'] ?? '' ) ) ) {
		wp_send_json_error( array( 'message' => bg_t( 'Add meg az irányítószámodat vagy a településedet a kosárban.' ), 'town' => true ), 400 );
	}

	// település és nap: a pénztár előtölti, de ott újra ellenőrizzük
	$town = sanitize_text_field( $body['town'] ?? '' );
	if ( $town && BG_Delivery::town( $town ) ) {
		WC()->session->set( 'bg_town', $town );
	}
	// kosár oldal: „Személyes átvétellel Gesztelyen” → a pénztárban az átvétel előválasztva
	if ( isset( $body['mode'] ) && function_exists( 'bg_set_chosen_mode' ) ) {
		bg_set_chosen_mode( 'pickup' === $body['mode'] ? 'pickup' : 'ship' );
	}
	$day = sanitize_text_field( $body['day'] ?? '' );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
		WC()->session->set( 'bg_day', $day );
	}
	wc_clear_notices();

	WC()->cart->calculate_totals();
	wp_send_json_success(
		array(
			'checkout' => wc_get_checkout_url(),
			'count'    => WC()->cart->get_cart_contents_count(),
			'skipped'  => $skipped,
		)
	);
}
add_action( 'wp_ajax_bg_sync_cart', 'bg_ajax_sync_cart' );
add_action( 'wp_ajax_nopriv_bg_sync_cart', 'bg_ajax_sync_cart' );

/* A választott kivitel megjelenik a kosárban, a pénztárban, a rendelésben és az e-mailekben. */
add_filter( 'woocommerce_get_item_data', function ( $data, $cart_item ) {
	if ( ! empty( $cart_item['bg_opt'] ) ) {
		$data[] = array( 'key' => bg_t( 'Kivitel' ), 'value' => esc_html( bg_t( $cart_item['bg_opt'] ) ) );
	}
	return $data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['bg_opt'] ) ) {
		$item->add_meta_data( 'Kivitel', $values['bg_opt'], true );
	}
}, 10, 3 );
