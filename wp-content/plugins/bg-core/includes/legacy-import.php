<?php
/**
 * 1Min archívum: a régi OneMin webshop rendelései (2023-12 – 2026-12) visszanézhetően a WooCommerce-ben.
 *
 * Az adat a bejelentkezett OneMin admin lapjáról érkezik a böngészőben (postMessage), nem fájlként és nem
 * tokennel: a „1Min archívum” oldal csak a https://admin.onemin.hu eredetű üzeneteket fogadja, és a saját
 * nonce-ával menti őket (admin-ajax, manage_woocommerce jog).
 *
 * A régi rendelés valódi WooCommerce-rendelés („Teljesítve”, a sztornó „Lemondva”), így látszik az Összes
 * rendelésben, a Statisztikákban (ÁFA-bontás a OneMin tételenkénti kulcsával) és a Vásárlóknál, de:
 * - állapotváltás nélkül jön létre (nincs e-mail, SimplePay, számlázás, ajándékkártya-kiadás, készletcsökkenés);
 * - a tételek nincsenek ajándékkártya-termékhez kötve; a fizetési mód „onemin_*”, nem élő fizetési kapu;
 * - később sem megy róla e-mail (a WooCommerce-e-mailek címzettje üres a `_bg_1min_id`-s rendeléseknél).
 * Azonosítás: `_bg_1min_id` (OneMin rendelés-ID), újraküldéskor a meglévőt átugorja. Visszavonás: az oldal
 * „Archívum törlése” gombja.
 */

defined( 'ABSPATH' ) || exit;

const BG_LEGACY_ORIGIN = 'https://admin.onemin.hu';

/** OneMin fizetési módok: kód => cím. */
function bg_legacy_payment_titles() {
	return array(
		'simplepay'        => 'Bankkártya (SimplePay) · 1Min',
		'cash_on_delivery' => 'Fizetés átvételkor · 1Min',
		'szep_kartya_web'  => 'OTP SZÉP-kártya online · 1Min',
		'mkb_szep_web'     => 'MKB SZÉP-kártya online · 1Min',
		'kah_szep_web'     => 'K&H SZÉP-kártya online · 1Min',
	);
}

function bg_legacy_is( $order ) {
	return $order instanceof WC_Order && '' !== (string) $order->get_meta( '_bg_1min_id' );
}

/* ---------- Régi rendelésről soha nem megy e-mail ---------- */

add_filter( 'woocommerce_email_classes', function ( $emails ) {
	foreach ( $emails as $email ) {
		if ( is_object( $email ) && ! empty( $email->id ) ) {
			add_filter( 'woocommerce_email_recipient_' . $email->id, function ( $recipient, $object = null ) {
				return bg_legacy_is( $object ) ? '' : $recipient;
			}, 999, 2 );
		}
	}
	return $emails;
}, 999 );

/* ---------- Belső tételmezők elrejtése a rendelés oldalán ---------- */

add_filter( 'woocommerce_hidden_order_itemmeta', function ( $hidden ) {
	return array_merge( $hidden, array( '_bg_vat', '_bg_1min_cat', '_bg_1min_pid' ) );
} );

/**
 * A OneMin 2025 előtti tételeinél nincs ÁFA-kulcs (vat_id null): ezeknél a OneMin szabálya érvényes
 * (Tőkehúsok 5%, minden más 27%). Az első importkör „null” értékkel mentette őket; ez egyszer kijavítja.
 */
add_action( 'admin_init', function () {
	if ( '1' === get_option( 'bg_legacy_vat_fix' ) || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	global $wpdb;
	$t = $wpdb->prefix . 'woocommerce_order_itemmeta';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$ids  = array_map( 'absint', $wpdb->get_col( "SELECT order_item_id FROM {$t} WHERE meta_key = '_bg_vat' AND meta_value IN ('null', 'undefined', '')" ) );
	$meat = $ids ? array_map( 'absint', $wpdb->get_col( $wpdb->prepare( "SELECT order_item_id FROM {$t} WHERE meta_key = '_bg_1min_cat' AND meta_value = %s", 'Tőkehúsok' ) ) ) : array();
	$meat = array_flip( $meat );
	$sets = array( '5' => array(), '27' => array() );
	foreach ( $ids as $id ) {
		$sets[ isset( $meat[ $id ] ) ? '5' : '27' ][] = $id;
	}
	foreach ( $sets as $rate => $list ) {
		foreach ( array_chunk( $list, 500 ) as $chunk ) {
			$wpdb->query( "UPDATE {$t} SET meta_value = '" . $rate . "' WHERE meta_key = '_bg_vat' AND order_item_id IN (" . implode( ',', $chunk ) . ')' );
		}
	}
	// phpcs:enable
	update_option( 'bg_legacy_vat_fix', '1', false );
} );

/* ---------- Import ---------- */

/** A már importált OneMin-azonosítók a megadottak közül. */
function bg_legacy_existing( array $ids ) {
	global $wpdb;
	$ids = array_values( array_filter( array_map( 'strval', array_map( 'absint', $ids ) ) ) );
	if ( ! $ids ) {
		return array();
	}
	$in    = implode( ',', array_fill( 0, count( $ids ), '%s' ) );
	$table = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		? $wpdb->prefix . 'wc_orders_meta'
		: $wpdb->postmeta;
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$table} WHERE meta_key = '_bg_1min_id' AND meta_value IN ({$in})", $ids ) );
}

/** Termékazonosító a webshop slugja alapján (gyorsítótárazva). */
function bg_legacy_product_id( $slug ) {
	static $cache = array();
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug ) {
		return 0;
	}
	if ( ! isset( $cache[ $slug ] ) ) {
		$p              = get_page_by_path( $slug, OBJECT, 'product' );
		$cache[ $slug ] = $p && ! get_post_meta( $p->ID, '_bg_giftcard', true ) ? (int) $p->ID : 0;
	}
	return $cache[ $slug ];
}

/** Település a OneMin régiónévből („Miskolc-szerda”, „Sajószöged - kedd” → Miskolc, Sajószöged). */
function bg_legacy_town( $region ) {
	$days = 'hétfő|kedd|szerda|csütörtök|péntek|szombat|vasárnap';
	$t    = preg_replace( '/\s*[-–]\s*(' . $days . ')(\s*[,\/és ]+\s*(' . $days . '))*\s*$/iu', '', trim( (string) $region ) );
	return '' !== $t ? $t : (string) $region;
}

/**
 * Fizetési mód: a OneMin „fizetés a futárnál” a webshop utánvétje (`cod`), hogy a járatlista a beszedendő
 * összeget mutassa; a többi (SimplePay, SZÉP online) már ki van fizetve, ezek `onemin_*` kódot kapnak, így a
 * webshop SimplePay-folyamata (terhelés, feloldás) nem nyúl hozzájuk.
 */
function bg_legacy_set_payment( WC_Order $o, $pm ) {
	$titles = bg_legacy_payment_titles();
	$o->set_payment_method( 'cash_on_delivery' === $pm ? 'cod' : 'onemin_' . sanitize_key( $pm ) );
	$o->set_payment_method_title( $titles[ $pm ] ?? ( $pm . ' · 1Min' ) );
}

/**
 * Cél-állapot: sztornó → Lemondva; ha a kiszállítási nap még előttünk van (a küldő `open`-nek jelöli) →
 * Feldolgozás alatt, hogy a Friss rendelésekben, a járat- és komissiózó listán ott legyen; egyébként Teljesítve.
 */
function bg_legacy_target_status( array $r ) {
	if ( ! empty( $r['storno'] ) ) {
		return 'cancelled';
	}
	return ! empty( $r['open'] ) ? 'processing' : 'completed';
}

/**
 * Már importált rendelés frissítése a OneMin aktuális állapota szerint (utolsó szinkron): kiszállítási nap,
 * fizetési mód, állapot (sztornó, nyitott). Állapotváltás csak felfelé „nyitott → lezárt” irányba vagy a
 * import által beállított állapotról történik; ha a webshopban már kézzel lezárták (Teljesítve), nem nyitja vissza.
 */
function bg_legacy_update( WC_Order $o, array $r ) {
	$changed = false;
	if ( ! empty( $r['day'] ) && $o->get_meta( '_bg_day' ) !== $r['day'] && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r['day'] ) ) {
		$o->update_meta_data( '_bg_day', $r['day'] );
		$changed = true;
	}
	if ( 'cash_on_delivery' === ( $r['pm'] ?? '' ) && 'cod' !== $o->get_payment_method() ) {
		bg_legacy_set_payment( $o, 'cash_on_delivery' );
		$changed = true;
	}
	$target = bg_legacy_target_status( $r );
	$cur    = $o->get_status();
	$manual = 'yes' === $o->get_meta( '_bg_1min_closed' ); // a webshopban lezárva (pl. járatlista „Kiszállítva”)
	if ( $target !== $cur && ( 'cancelled' === $target || ! $manual ) ) {
		$o->set_status( $target );
		if ( 'completed' !== $target ) {
			$o->set_date_completed( null );
		}
		$changed = true;
	}
	if ( $changed ) {
		$o->save();
		return true;
	}
	return false;
}

/** Ha a webshopban zárják le a régi rendelést, a későbbi szinkron ne nyissa vissza. */
add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, $order ) {
	if ( bg_legacy_is( $order ) && in_array( $to, array( 'completed', 'cancelled', 'refunded' ), true ) && ! did_action( 'wp_ajax_bg_legacy_import' ) ) {
		$order->update_meta_data( '_bg_1min_closed', 'yes' );
		$order->save_meta_data();
	}
}, 10, 4 );

/**
 * Egy OneMin rendelés létrehozása. A bemenet a OneMin lapon összeállított tömör rekord (lásd a böngészős
 * küldő szkriptet): id, counter, created, updated, status, storno, pm, platform, first, last, email, phone,
 * city, street, premise, building, floor, door, notes, message, coupon, total, products, delivery, items[].
 */
function bg_legacy_create( array $r ) {
	$o  = new WC_Order();
	$tz = new DateTimeZone( 'UTC' );
	$o->set_created_via( 'onemin' );
	$o->set_date_created( ( new DateTimeImmutable( $r['created'], $tz ) )->getTimestamp() );
	$o->set_currency( 'HUF' );
	$o->set_prices_include_tax( true );

	$town   = bg_legacy_town( $r['city'] ?? '' );
	$addr   = trim( implode( ' ', array_filter( array( $r['street'] ?? '', $r['premise'] ?? '' ) ) ) );
	$addr2  = trim( implode( ', ', array_filter( array(
		! empty( $r['building'] ) ? $r['building'] . ' épület' : '',
		! empty( $r['floor'] ) ? $r['floor'] . ' emelet' : '',
		! empty( $r['door'] ) ? $r['door'] . ' ajtó' : '',
	) ) ) );
	$pc     = preg_match( '/\b(3\d{3}|[1-9]\d{3})\b/', (string) ( $r['notes'] ?? '' ), $m ) ? $m[1] : '';
	$fields = array(
		'first_name' => $r['first'] ?? '',
		'last_name'  => $r['last'] ?? '',
		'address_1'  => $addr,
		'address_2'  => $addr2,
		'city'       => $town,
		'postcode'   => $pc,
		'country'    => 'HU',
	);
	foreach ( $fields as $k => $v ) {
		$o->{"set_billing_$k"}( $v );
		$o->{"set_shipping_$k"}( $v );
	}
	$o->set_billing_email( sanitize_email( $r['email'] ?? '' ) );
	$o->set_billing_phone( $r['phone'] ?? '' );
	$note = trim( implode( "\n", array_filter( array( $r['message'] ?? '', ! empty( $r['notes'] ) ? 'Címhez: ' . $r['notes'] : '' ) ) ) );
	$o->set_customer_note( $note );
	$user = ! empty( $r['email'] ) ? get_user_by( 'email', $r['email'] ) : false;
	if ( $user ) {
		$o->set_customer_id( $user->ID );
	}

	bg_legacy_set_payment( $o, (string) ( $r['pm'] ?? '' ) );

	$subtotal = 0.0;
	foreach ( (array) ( $r['items'] ?? array() ) as $it ) {
		$item = new WC_Order_Item_Product();
		$qty  = max( 1, (int) $it['q'] );
		$pid  = bg_legacy_product_id( $it['slug'] ?? '' );
		$item->set_name( $pid ? get_post_field( 'post_title', $pid ) : (string) $it['name'] );
		$item->set_product_id( $pid );
		if ( $pid && get_post_field( 'post_title', $pid ) !== (string) $it['name'] ) {
			$item->add_meta_data( '1Min tétel', (string) $it['name'] );
		}
		$item->set_quantity( $qty );
		$base  = (float) $it['base'] * $qty;
		$total = (float) $it['total'];
		$item->set_subtotal( max( $base, $total ) );
		$item->set_total( $total );
		$subtotal += $total;
		if ( ! empty( $it['opts'] ) ) {
			$item->add_meta_data( 'Kivitel', implode( ', ', (array) $it['opts'] ) );
		}
		if ( ! empty( $it['msg'] ) ) {
			$item->add_meta_data( 'Megjegyzés', (string) $it['msg'] );
		}
		if ( ! empty( $it['gift'] ) ) {
			$item->add_meta_data( 'Ajándék', 'igen' );
		}
		$vat = (string) ( $it['vat'] ?? '' );
		if ( ! in_array( $vat, array( '5', '18', '27' ), true ) ) {
			$vat = 'Tőkehúsok' === ( $it['cat'] ?? '' ) ? '5' : '27';
		}
		$item->add_meta_data( '_bg_vat', $vat );
		$item->add_meta_data( '_bg_1min_cat', (string) ( $it['cat'] ?? '' ) );
		$item->add_meta_data( '_bg_1min_pid', (string) ( $it['pid'] ?? '' ) );
		$o->add_item( $item );
	}

	$ship = new WC_Order_Item_Shipping();
	$ship->set_method_title( 'Kiszállítás (1Min) · ' . (string) ( $r['city'] ?? '' ) );
	$ship->set_method_id( 'bg_delivery' );
	$ship->set_total( (float) ( $r['delivery'] ?? 0 ) );
	$o->add_item( $ship );

	$total    = (float) $r['total'];
	$discount = max( 0, round( $subtotal + (float) ( $r['delivery'] ?? 0 ) - $total ) );
	if ( ! empty( $r['coupon'] ) ) {
		$c = new WC_Order_Item_Coupon();
		$c->set_code( wc_format_coupon_code( $r['coupon'] ) );
		$c->set_discount( $discount );
		$o->add_item( $c );
	}
	$o->set_shipping_total( (float) ( $r['delivery'] ?? 0 ) );
	$o->set_discount_total( $discount );
	$o->set_total( $total );

	$o->update_meta_data( '_bg_1min_id', (string) absint( $r['id'] ) );
	$o->update_meta_data( '_bg_1min_counter', (string) ( $r['counter'] ?? '' ) );
	$o->update_meta_data( '_bg_1min_region', (string) ( $r['city'] ?? '' ) );
	$o->update_meta_data( '_bg_1min_platform', (string) ( $r['platform'] ?? '' ) );
	$o->update_meta_data( '_bg_town', $town );
	if ( method_exists( $o, 'set_order_stock_reduced' ) ) {
		$o->set_order_stock_reduced( true );
	}
	if ( method_exists( $o, 'set_recorded_sales' ) ) {
		$o->set_recorded_sales( true );
	}
	if ( method_exists( $o, 'set_recorded_coupon_usage_counts' ) ) {
		$o->set_recorded_coupon_usage_counts( true );
	}

	if ( ! empty( $r['day'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r['day'] ) ) {
		$o->update_meta_data( '_bg_day', $r['day'] );
	}
	$done   = ! empty( $r['updated'] ) ? ( new DateTimeImmutable( $r['updated'], $tz ) )->getTimestamp() : null;
	$status = bg_legacy_target_status( $r );
	$o->set_status( $status );
	if ( 'completed' === $status ) {
		$o->set_date_paid( $done );
		$o->set_date_completed( $done );
	} elseif ( 'processing' === $status && 'simplepay' === ( $r['pm'] ?? '' ) ) {
		$o->set_date_paid( ( new DateTimeImmutable( $r['created'], $tz ) )->getTimestamp() );
	}
	$o->save();
	$o->add_order_note( 'A régi OneMin webshopból átvett rendelés (OneMin azonosító: ' . absint( $r['id'] ) . ( ! empty( $r['counter'] ) ? ', napi sorszám: ' . $r['counter'] : '' ) . '). Archív adat: e-mail, fizetés, számlázás és készletmozgás nem történt.' );
	return $o->get_id();
}

/**
 * Import közben semmi ne fusson a rendelésekre: a WooCommerce az új rendelés első mentésekor „Függőben → Teljesítve”
 * állapotváltást jelez, amire e-mail, számlázás (számlázz.hu), készletcsökkentés, ajándékkártya-kiadás és SimplePay
 * akasztható. Ezeket a kéréshez tartozó horgokat itt leválasztjuk (csak az import AJAX-kérésében), és levél sem mehet.
 */
function bg_legacy_mute() {
	global $wp_filter;
	foreach ( array_keys( (array) $wp_filter ) as $hook ) {
		if ( 0 === strpos( (string) $hook, 'woocommerce_order_status_' ) ) {
			remove_all_actions( $hook ); // minden állapotváltás-horog (…_completed, …_pending_to_processing, …_changed stb.)
		}
	}
	foreach ( array( 'woocommerce_new_order', 'woocommerce_payment_complete', 'woocommerce_update_order' ) as $hook ) {
		remove_all_actions( $hook );
	}
	add_filter( 'pre_wp_mail', '__return_false', 1 );
}

add_action( 'wp_ajax_bg_legacy_import', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'bg_legacy', 'nonce', false ) ) {
		wp_send_json_error( 'Nincs jogosultság.', 403 );
	}
	$rows = json_decode( wp_unslash( $_POST['orders'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON, mezőnként tisztítva
	if ( ! is_array( $rows ) ) {
		wp_send_json_error( 'Hibás adat.', 400 );
	}
	wc_set_time_limit( 120 );
	bg_legacy_mute();
	$existing = array_flip( bg_legacy_existing( array_column( $rows, 'id' ) ) );
	$res      = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array() );
	foreach ( $rows as $r ) {
		if ( empty( $r['id'] ) ) {
			++$res['skipped'];
			continue;
		}
		if ( isset( $existing[ (string) absint( $r['id'] ) ] ) ) {
			$found = wc_get_orders( array( 'limit' => 1, 'meta_key' => '_bg_1min_id', 'meta_value' => (string) absint( $r['id'] ), 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $found && bg_legacy_update( $found[0], $r ) ) {
				++$res['updated'];
			} else {
				++$res['skipped'];
			}
			continue;
		}
		try {
			bg_legacy_create( $r );
			++$res['created'];
		} catch ( Throwable $e ) {
			$res['errors'][] = absint( $r['id'] ) . ': ' . $e->getMessage();
		}
	}
	delete_transient( 'bg_con_customers' );
	wp_send_json_success( $res );
} );

/**
 * OneMin kuponok (Kedvezmények, aktív, kosárra szóló százalék) webshop-kuponként: kód, %, felhasználási
 * korlát összesen és vásárlónként, érvényesség, nem kombinálható. Meglévő kódot nem ír felül.
 */
add_action( 'wp_ajax_bg_legacy_coupons', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'bg_legacy', 'nonce', false ) ) {
		wp_send_json_error( 'Nincs jogosultság.', 403 );
	}
	$rows = json_decode( wp_unslash( $_POST['coupons'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON, mezőnként tisztítva
	$res  = array( 'created' => array(), 'exists' => array(), 'skipped' => array() );
	foreach ( is_array( $rows ) ? $rows : array() as $r ) {
		$code = wc_format_coupon_code( (string) ( $r['code'] ?? '' ) );
		$pct  = (float) ( $r['percent'] ?? 0 );
		if ( '' === $code || $pct <= 0 || $pct > 100 ) {
			$res['skipped'][] = $code;
			continue;
		}
		if ( wc_get_coupon_id_by_code( $code ) ) {
			$res['exists'][] = $code;
			continue;
		}
		$c = new WC_Coupon();
		$c->set_code( $code );
		$c->set_description( 'Átvéve a OneMinből: ' . sanitize_text_field( (string) ( $r['name'] ?? '' ) ) . ( ! empty( $r['login'] ) ? ' (a OneMinben csak belépve volt használható)' : '' ) );
		$c->set_discount_type( 'percent' );
		$c->set_amount( $pct );
		$c->set_individual_use( empty( $r['stackable'] ) );
		if ( ! empty( $r['limit'] ) ) {
			$c->set_usage_limit( absint( $r['limit'] ) );
		}
		if ( ! empty( $r['per_user'] ) ) {
			$c->set_usage_limit_per_user( absint( $r['per_user'] ) );
		}
		if ( ! empty( $r['till'] ) ) {
			$c->set_date_expires( strtotime( $r['till'] ) );
		}
		if ( isset( $r['used'] ) ) {
			$c->set_usage_count( absint( $r['used'] ) );
		}
		$c->update_meta_data( '_bg_1min_discount', (string) absint( $r['id'] ?? 0 ) );
		$c->save();
		$res['created'][] = $code;
	}
	wp_send_json_success( $res );
} );

/** Archívum törlése adagokban (visszavonás). */
add_action( 'wp_ajax_bg_legacy_purge', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'bg_legacy', 'nonce', false ) ) {
		wp_send_json_error( 'Nincs jogosultság.', 403 );
	}
	wc_set_time_limit( 120 );
	$ids = wc_get_orders( array( 'limit' => 100, 'meta_key' => '_bg_1min_id', 'meta_compare' => 'EXISTS', 'return' => 'ids', 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $ids as $id ) {
		$o = wc_get_order( $id );
		if ( bg_legacy_is( $o ) ) {
			$o->delete( true );
		}
	}
	delete_transient( 'bg_con_customers' );
	wp_send_json_success( array( 'deleted' => count( $ids ) ) );
} );

/* ---------- Oldal ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'bg-route', '1Min archívum', '1Min archívum', 'manage_woocommerce', 'bg-legacy', 'bg_legacy_page' );
}, 13 );

add_filter( 'bg_console_nav', function ( $nav ) {
	foreach ( $nav as &$g ) {
		if ( 'Rendszer' === $g[0] ) {
			$g[2][] = array( '1Min archívum', admin_url( 'admin.php?page=bg-legacy' ), 'manage_woocommerce', 'page:bg-legacy' );
		}
	}
	return $nav;
} );

function bg_legacy_stats() {
	global $wpdb;
	$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	if ( $hpos ) {
		return $wpdb->get_row( "SELECT COUNT(*) n, MIN(o.date_created_gmt) a, MAX(o.date_created_gmt) b, SUM(IF(o.status='wc-completed', o.total_amount, 0)) s FROM {$wpdb->prefix}wc_orders o JOIN {$wpdb->prefix}wc_orders_meta m ON m.order_id = o.id AND m.meta_key = '_bg_1min_id'", ARRAY_A );
	}
	return $wpdb->get_row( "SELECT COUNT(*) n, MIN(p.post_date_gmt) a, MAX(p.post_date_gmt) b, 0 s FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bg_1min_id'", ARRAY_A );
	// phpcs:enable
}

function bg_legacy_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$s = bg_legacy_stats();
	bg_con_head( '1Min archívum', 'A régi OneMin webshop rendelései visszanézhetően: Összes rendelés, Statisztikák, Vásárlók. E-mail, fizetés, számlázás és készletmozgás nélkül.', '', true );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Állapot</h2></div><div style="padding:16px">';
	if ( (int) $s['n'] ) {
		echo '<p><strong>' . esc_html( number_format_i18n( (int) $s['n'] ) ) . ' régi rendelés</strong> az archívumban, ' . esc_html( wp_date( 'Y.m.d.', strtotime( $s['a'] . ' UTC' ) ) ) . ' – ' . esc_html( wp_date( 'Y.m.d.', strtotime( $s['b'] . ' UTC' ) ) ) . ( (float) $s['s'] ? ', teljesített forgalom ' . esc_html( BG_Delivery::ft( $s['s'] ) ) : '' ) . '.</p>';
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=bg-orders&from=' . wp_date( 'Y-m-d', strtotime( $s['a'] . ' UTC' ) ) . '&to=' . wp_date( 'Y-m-d', strtotime( $s['b'] . ' UTC' ) ) ) ) . '">Megnyitás az Összes rendelésben</a></p>';
	} else {
		echo '<p class="bg-muted">Még nincs importált régi rendelés.</p>';
	}
	echo '<p class="bg-muted">Átvétel: a OneMin admin lapjáról, a böngészőben (a Stratos végzi). Állapot: <span id="bg-legacy-log">várakozás az adatokra…</span></p>';
	echo '<p><button type="button" class="button-link-delete" id="bg-legacy-purge">Archívum törlése</button></p>';
	echo '</div></section></div>';
	?>
	<script>
	(function () {
		var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, nonce = <?php echo wp_json_encode( wp_create_nonce( 'bg_legacy' ) ); ?>, origin = <?php echo wp_json_encode( BG_LEGACY_ORIGIN ); ?>;
		var log = document.getElementById('bg-legacy-log'), tot = { created: 0, skipped: 0, errors: 0 };
		function post(action, extra) {
			var b = new FormData(); b.append('action', action); b.append('nonce', nonce);
			Object.keys(extra || {}).forEach(function (k) { b.append(k, extra[k]); });
			return fetch(ajax, { method: 'POST', body: b, credentials: 'same-origin' }).then(function (r) { return r.json(); });
		}
		window.addEventListener('message', function (e) {
			if (e.origin === origin && e.data && 'bg1min-coupons' === e.data.type) {
				post('bg_legacy_coupons', { coupons: JSON.stringify(e.data.coupons) }).then(function (j) {
					e.source.postMessage({ type: 'bg1min-coupons-ack', ok: !!(j && j.success), data: j && j.data }, origin);
				});
				return;
			}
			if (e.origin !== origin || !e.data || 'bg1min-batch' !== e.data.type) { return; }
			var src = e.source, seq = e.data.seq;
			post('bg_legacy_import', { orders: JSON.stringify(e.data.orders) }).then(function (j) {
				if (j && j.success) {
					tot.created += j.data.created; tot.updated = (tot.updated || 0) + (j.data.updated || 0); tot.skipped += j.data.skipped; tot.errors += j.data.errors.length;
					log.textContent = 'létrehozva ' + tot.created + ', frissítve ' + tot.updated + ', változatlan ' + tot.skipped + ', hiba ' + tot.errors;
				}
				src.postMessage({ type: 'bg1min-ack', seq: seq, ok: !!(j && j.success), data: j && j.data }, origin);
			}).catch(function (err) { src.postMessage({ type: 'bg1min-ack', seq: seq, ok: false, data: String(err) }, origin); });
		});
		if (window.opener) { try { window.opener.postMessage({ type: 'bg1min-ready' }, origin); } catch (x) {} }
		document.getElementById('bg-legacy-purge').addEventListener('click', function () {
			if (!window.confirm('Biztosan törlöd az összes importált 1Min-rendelést? (A webshop saját rendeléseit nem érinti.)')) { return; }
			var n = 0;
			(function step() {
				post('bg_legacy_purge').then(function (j) {
					n += j.data.deleted; log.textContent = 'törölve ' + n;
					if (j.data.deleted) { step(); } else { location.reload(); }
				});
			})();
		});
	})();
	</script>
	<?php
}
