<?php
/**
 * Rendelés törlése a kezelőfelületről (Artúr, 2026-12-22: az iroda is tudjon rendelést törölni).
 *
 * A törlés a lomtárba tesz: a rendelés eltűnik a listákból, a járatból és a statisztikából, de
 * visszaállítható. Véglegesen törölni csak adminisztrátor tud. A SimplePay-en zárolt vagy kifizetett
 * rendelést előbb le kell mondani / vissza kell téríteni, különben a vevő pénze a törléssel „elveszne”
 * a felületről.
 */

defined( 'ABSPATH' ) || exit;

/** Miért nem törölhető a rendelés, vagy '' ha törölhető. */
function bg_order_trash_block( WC_Order $o ) {
	if ( 'bg_simplepay' !== $o->get_payment_method() || $o->has_status( array( 'cancelled', 'refunded' ) ) ) {
		return '';
	}
	$state = (string) $o->get_meta( '_bg_sp_state' );
	if ( 'authorized' === $state ) {
		return 'A(z) ' . $o->get_order_number() . '. rendelés összege a vevő kártyáján zárolva van. Előbb állítsd „Visszamondva” állapotra (ez feloldja a zárolást), utána törölhető.';
	}
	if ( 'finished' === $state && (float) $o->get_remaining_refund_amount() > 0 ) {
		return 'A(z) ' . $o->get_order_number() . '. rendelést a vevő bankkártyával kifizette. Előbb térítsd vissza az összeget, utána törölhető.';
	}
	return '';
}

function bg_order_trash_button( WC_Order $o ) {
	if ( ! current_user_can( 'delete_others_shop_orders' ) ) {
		return '';
	}
	$url  = wp_nonce_url( admin_url( 'admin-post.php?action=bg_order_trash&order=' . $o->get_id() ), 'bg_order_trash_' . $o->get_id() );
	$name = $o->get_order_number() . ' · ' . trim( $o->get_billing_last_name() . ' ' . $o->get_billing_first_name() );
	return '<a class="bg-ord-del" href="' . esc_url( $url ) . '" data-confirm="' . esc_attr( 'Törlöd ezt a rendelést? ' . $name . "\nA lomtárba kerül, onnan visszaállítható. A vevő nem kap értesítést." ) . '" onclick="return confirm(this.dataset.confirm)" aria-label="' . esc_attr( 'Törlés: ' . $name ) . '">Törlés</a>';
}

function bg_order_trash_notice() {
	$key = 'bg_con_msg_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
}

add_action( 'admin_post_bg_order_trash', function () {
	$id = absint( $_GET['order'] ?? 0 );
	check_admin_referer( 'bg_order_trash_' . $id );
	if ( ! current_user_can( 'delete_others_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$o = wc_get_order( $id );
	if ( ! $o instanceof WC_Order || $o->has_status( 'trash' ) ) {
		$msg = 'Ez a rendelés már nincs a listában.';
	} else {
		$msg = bg_order_trash_block( $o );
		if ( ! $msg ) {
			$no = $o->get_order_number();
			$o->add_order_note( 'Lomtárba tette: ' . wp_get_current_user()->display_name . '.' );
			$o->delete( false );
			$msg = 'A(z) ' . $no . '. rendelés a lomtárban van. Visszaállítás: Összes rendelés → Lomtár.';
		}
	}
	set_transient( 'bg_con_msg_' . get_current_user_id(), $msg, 60 );
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=bg-orders' ) );
	exit;
} );

/* Ugyanez a védelem a WooCommerce saját „Áthelyezés a lomtárba” hivatkozásán és tömeges műveletén. */
add_action( 'woocommerce_before_trash_order', function ( $id, $order ) {
	if ( is_admin() && is_user_logged_in() && $order instanceof WC_Order ) {
		$why = bg_order_trash_block( $order );
		if ( $why ) {
			wp_die( esc_html( $why ), 'Nem törölhető', array( 'response' => 409, 'back_link' => true ) );
		}
	}
}, 1, 2 );

/* Végleges törlés: kezelőknek nem. */
add_action( 'woocommerce_before_delete_order', function ( $id, $order ) {
	if ( is_admin() && $order instanceof WC_Order && $order->has_status( 'trash' ) && bg_is_staff() ) {
		wp_die( 'Véglegesen csak adminisztrátor törölhet rendelést. A lomtárban lévő rendelés nem számít bele semmibe.', 'Nem törölhető', array( 'response' => 403, 'back_link' => true ) );
	}
}, 1, 2 );

/* A termékek WordPress-listájában a „Vázlat” felirat helyett: Inaktív. */
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( 'product' === $post->post_type && isset( $states['draft'] ) ) {
		$states['draft'] = 'Inaktív (nem látszik a webshopban)';
	}
	return $states;
}, 10, 2 );
