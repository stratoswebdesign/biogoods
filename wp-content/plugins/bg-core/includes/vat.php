<?php
/**
 * ÁFA-kulcsok termékenként (a OneMin admin mintájára: kategória szintű alapérték, termékszintű felülírás).
 *
 * A WooCommerce adószámítása ki van kapcsolva (az árak bruttók, a számlát a számlázz.hu állítja ki),
 * ezért az ÁFA-kulcs itt nyilvántartási adat: ebből számol az ÁFA-bontás statisztika (nettó = bruttó / (1 + kulcs)),
 * és ezt látja a munkatárs a termékeknél.
 *
 * - Kategória: `bg_vat` term meta (5, 18, 27); termék: `_bg_vat` post meta (5, 18, 27 vagy „utalvany”).
 * - Kezdőértékek a OneMin admin alapján (2026-12-21): a Tőkehúsok 5%, minden más 27%; a Hamburgerhús 27%
 *   (a OneMinben a Kerti parti kategóriában volt). Az ajándékkártya többcélú utalvány: az eladásakor nincs ÁFA,
 *   az a beváltáskor keletkezik. A végleges besorolás a könyvelő döntése.
 */

defined( 'ABSPATH' ) || exit;

const BG_VAT_DEFAULT = 27;
const BG_VAT_SEED    = '1';

/** A választható kulcsok. */
function bg_vat_choices() {
	return array(
		'5'        => '5%',
		'18'       => '18%',
		'27'       => '27%',
		'utalvany' => 'Utalvány (ÁFA a beváltáskor)',
	);
}

/** Egy kategória kulcsa (szám), vagy null, ha nincs megadva. */
function bg_vat_term_rate( $term_id ) {
	$v = get_term_meta( (int) $term_id, 'bg_vat', true );
	return '' === $v || null === $v ? null : (int) $v;
}

/**
 * Egy termék kulcsa: array( 'rate' => int|null, 'key' => '5'|'27'|'utalvany', 'source' => 'termék'|'kategória'|'alapértelmezett' ).
 * Utalványnál a rate null (az eladáskor nincs ÁFA).
 */
function bg_vat_for_product( $product_id ) {
	static $cache = array();
	$product_id = (int) $product_id;
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	$own = (string) get_post_meta( $product_id, '_bg_vat', true );
	if ( '' === $own && get_post_meta( $product_id, '_bg_giftcard', true ) ) {
		$own = 'utalvany';
	}
	if ( '' !== $own && isset( bg_vat_choices()[ $own ] ) ) {
		$r = array( 'rate' => 'utalvany' === $own ? null : (int) $own, 'key' => $own, 'source' => 'termék' );
	} else {
		$r     = array( 'rate' => BG_VAT_DEFAULT, 'key' => (string) BG_VAT_DEFAULT, 'source' => 'alapértelmezett' );
		$terms = get_the_terms( $product_id, 'product_cat' );
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$tr = bg_vat_term_rate( $t->term_id );
			if ( null !== $tr ) {
				$r = array( 'rate' => $tr, 'key' => (string) $tr, 'source' => 'kategória' );
				break;
			}
		}
	}
	$cache[ $product_id ] = $r;
	return $r;
}

function bg_vat_label( array $v ) {
	return 'utalvany' === $v['key'] ? 'Utalvány' : $v['rate'] . '%';
}

/** Bruttóból nettó és ÁFA. */
function bg_vat_split( $gross, $rate ) {
	$gross = (float) $gross;
	if ( ! $rate ) {
		return array( $gross, 0.0 );
	}
	$net = $gross / ( 1 + $rate / 100 );
	return array( $net, $gross - $net );
}

/* ---------- Kezdőértékek (egyszer) ---------- */

add_action( 'init', function () {
	if ( get_option( 'bg_vat_seeded' ) === BG_VAT_SEED || ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return; // Még nincs kategória (friss telepítés): a termékimport után próbálja újra.
	}
	foreach ( $terms as $t ) {
		if ( '' === (string) get_term_meta( $t->term_id, 'bg_vat', true ) ) {
			$fresh = false !== strpos( $t->slug, 'tokehus' ) || false !== mb_stripos( $t->name, 'tőkehús' );
			update_term_meta( $t->term_id, 'bg_vat', $fresh ? 5 : BG_VAT_DEFAULT );
		}
	}
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 's' => 'Hamburgerhús', 'fields' => 'ids' ) ) as $id ) {
		if ( '' === (string) get_post_meta( $id, '_bg_vat', true ) ) {
			update_post_meta( $id, '_bg_vat', '27' );
		}
	}
	update_option( 'bg_vat_seeded', BG_VAT_SEED, false );
}, 30 );

/* ---------- Kategória: ÁFA-mező az új és a szerkesztő űrlapon ---------- */

function bg_vat_term_select( $current ) {
	$out = '<select name="bg_vat" id="bg_vat"><option value="">– nincs megadva (27%) –</option>';
	foreach ( array( '5', '18', '27' ) as $k ) {
		$out .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $current, $k, false ) . '>' . esc_html( $k ) . '%</option>';
	}
	return $out . '</select>';
}

add_action( 'product_cat_add_form_fields', function () {
	echo '<div class="form-field"><label for="bg_vat">ÁFA-kulcs</label>' . bg_vat_term_select( '' ) . '<p>A kategória termékeinek ÁFA-kulcsa, ha a terméknél nincs külön megadva.</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );
add_action( 'product_cat_edit_form_fields', function ( $term ) {
	echo '<tr class="form-field"><th scope="row"><label for="bg_vat">ÁFA-kulcs</label></th><td>' . bg_vat_term_select( get_term_meta( $term->term_id, 'bg_vat', true ) ) . '<p class="description">A kategória termékeinek ÁFA-kulcsa, ha a terméknél nincs külön megadva.</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
} );
foreach ( array( 'created_product_cat', 'edited_product_cat' ) as $bg_vat_hook ) {
	add_action( $bg_vat_hook, function ( $term_id ) {
		if ( ! isset( $_POST['bg_vat'] ) || ! current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- a WordPress term-űrlap saját nonce-át ellenőrzi
			return;
		}
		$v = sanitize_key( wp_unslash( $_POST['bg_vat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $v, array( '5', '18', '27' ), true ) ) {
			update_term_meta( $term_id, 'bg_vat', (int) $v );
		} else {
			delete_term_meta( $term_id, 'bg_vat' );
		}
	} );
}
unset( $bg_vat_hook );

/* ---------- Termék: ÁFA-mező a termékszerkesztő Általános fülén ---------- */

add_action( 'woocommerce_product_options_general_product_data', function () {
	global $post;
	$v    = bg_vat_for_product( $post->ID );
	$opts = array( '' => 'Kategória szerint' . ( 'termék' !== $v['source'] ? ' (most: ' . bg_vat_label( $v ) . ')' : '' ) ) + bg_vat_choices();
	woocommerce_wp_select( array(
		'id'          => '_bg_vat',
		'label'       => 'ÁFA-kulcs',
		'options'     => $opts,
		'value'       => (string) get_post_meta( $post->ID, '_bg_vat', true ),
		'desc_tip'    => true,
		'description' => 'Nyilvántartási adat az ÁFA-bontás statisztikához és a könyveléshez. Üresen hagyva a kategória kulcsa érvényes.',
	) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( ! isset( $_POST['_bg_vat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- a WooCommerce termékmentése ellenőrzi
		return;
	}
	$v = sanitize_key( wp_unslash( $_POST['_bg_vat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( bg_vat_choices()[ $v ] ) ) {
		$product->update_meta_data( '_bg_vat', $v );
	} else {
		$product->delete_meta_data( '_bg_vat' );
	}
} );
