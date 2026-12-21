<?php
/**
 * Bio-Goods Admin: a OneMin admin felépítését követő kezelőfelület a WordPress-admin fölött.
 *
 * - Saját, csoportosított oldalsáv (a OneMin menüje szerint: Vezérlőpult, Rendelések, Termékek,
 *   Kiszállítás, Statisztikák, Vásárlók, Kedvezmények, Export, Beállítások, Kapcsolat). A WordPress
 *   saját menüjét elrejti; a WooCommerce szerkesztőoldalai (rendelés, termék, kupon) a saját sáv
 *   mellett nyílnak meg, így a munkatárs egy felületet lát.
 * - Új nézetek: Friss rendelések, Összes rendelés (szűrők, időszak-gombok), Termékek (kategóriák),
 *   Eladható mennyiség (készlet, ár, akció, aktív, kiemelt egy táblában), Statisztikai összesítő,
 *   Vásárlók (a rendelésekből), Export (rendelés, vásárló CSV), Ügyfélszolgálat.
 * - Adminisztrátor a sáv aljáról visszaválthat a klasszikus WordPress-menüre (felhasználónként).
 *
 * Jogosultság: a nézetek edit_shop_orders (rendelések) / edit_products (termékek) /
 * view_woocommerce_reports (statisztika) joggal érhetők el; a beállítások csak manage_woocommerce-szel.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Oldalak regisztrálása ---------- */

add_action( 'admin_menu', function () {
	$p = 'bg-route';
	add_submenu_page( $p, 'Friss rendelések', 'Friss rendelések', 'edit_shop_orders', 'bg-fresh', 'bg_con_fresh' );
	add_submenu_page( $p, 'Összes rendelés', 'Összes rendelés', 'edit_shop_orders', 'bg-orders', 'bg_con_orders' );
	add_submenu_page( $p, 'Termékek', 'Termékek', 'edit_products', 'bg-products', 'bg_con_products' );
	add_submenu_page( $p, 'Eladható mennyiség', 'Eladható mennyiség', 'edit_products', 'bg-stock', 'bg_con_stock' );
	add_submenu_page( $p, 'Statisztikák', 'Statisztikák', 'view_woocommerce_reports', 'bg-stats', 'bg_con_stats' );
	add_submenu_page( $p, 'Vásárlók', 'Vásárlók', 'edit_shop_orders', 'bg-customers', 'bg_con_customers' );
	add_submenu_page( $p, 'Export', 'Export', 'edit_shop_orders', 'bg-export', 'bg_con_export' );
	add_submenu_page( $p, 'Ügyfélszolgálat', 'Ügyfélszolgálat', 'read', 'bg-help', 'bg_con_help' );
}, 12 );

/* ---------- Menüszerkezet ---------- */

/**
 * A sáv csoportjai. Egy elem: [ felirat, URL, jog, egyezés ].
 * Az egyezés: 'page:<slug>', 'screen:<screen id>' vagy ezek tömbje – ez dönti el, mi aktív.
 */
function bg_con_nav() {
	$a      = function ( $q ) {
		return admin_url( 'admin.php?page=' . $q );
	};
	$orders = function_exists( 'bg_staff_orders_url' ) ? bg_staff_orders_url() : admin_url( 'edit.php?post_type=shop_order' );
	$nav    = array(
		array( 'Vezérlőpult', 'dashboard', array(
			array( 'Mai nap', $a( 'bg-today' ), 'edit_shop_orders', 'page:bg-today' ),
		), true ),
		array( 'Rendelések', 'cart', array(
			array( 'Friss rendelések', $a( 'bg-fresh' ), 'edit_shop_orders', 'page:bg-fresh' ),
			array( 'Összes rendelés', $a( 'bg-orders' ), 'edit_shop_orders', array( 'page:bg-orders', 'screen:woocommerce_page_wc-orders', 'screen:shop_order', 'screen:edit-shop_order' ) ),
			array( 'WooCommerce rendeléslista', $orders, 'edit_shop_orders', '' ),
			array( 'Elállási nyilatkozatok', admin_url( 'edit.php?post_type=bg_withdrawal' ), 'edit_shop_orders', array( 'screen:edit-bg_withdrawal', 'screen:bg_withdrawal' ) ),
		) ),
		array( 'Termékek', 'products', array(
			array( 'Termékek', $a( 'bg-products' ), 'edit_products', array( 'page:bg-products', 'screen:edit-product', 'screen:product' ) ),
			array( 'Eladható mennyiség', $a( 'bg-stock' ), 'edit_products', 'page:bg-stock' ),
			array( 'Kategóriák', admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ), 'manage_product_terms', 'screen:edit-product_cat' ),
			array( 'Új termék', admin_url( 'post-new.php?post_type=product' ), 'edit_products', '' ),
		) ),
		array( 'Kiszállítás', 'car', array(
			array( 'Járatlista', $a( 'bg-route' ), 'edit_shop_orders', 'page:bg-route' ),
			array( 'Komissiózó lista', $a( 'bg-pick' ), 'edit_shop_orders', 'page:bg-pick' ),
			array( 'Kiszállítási területek', $a( 'bg-zones' ), 'manage_woocommerce', 'page:bg-zones' ),
		) ),
		array( 'Statisztikák', 'chart-bar', array(
			array( 'Összesítő', $a( 'bg-stats' ), 'view_woocommerce_reports', 'page:bg-stats' ),
			array( 'WooCommerce elemzés', admin_url( 'admin.php?page=wc-admin&path=/analytics/overview' ), 'view_woocommerce_reports', '' ),
		) ),
		array( 'Vásárlók', 'groups', array(
			array( 'Vásárlók', $a( 'bg-customers' ), 'edit_shop_orders', 'page:bg-customers' ),
		), true ),
		array( 'Kedvezmények', 'tickets-alt', array(
			array( 'Kuponok és ajándékkártyák', admin_url( 'edit.php?post_type=shop_coupon' ), 'edit_shop_coupons', array( 'screen:edit-shop_coupon', 'screen:shop_coupon' ) ),
		), true ),
		array( 'Export', 'download', array(
			array( 'Export', $a( 'bg-export' ), 'edit_shop_orders', 'page:bg-export' ),
		), true ),
		array( 'Beállítások', 'admin-generic', array(
			array( 'Fizetési módok', admin_url( 'admin.php?page=wc-settings&tab=checkout' ), 'manage_woocommerce', '' ),
			array( 'Szállítás', admin_url( 'admin.php?page=wc-settings&tab=shipping' ), 'manage_woocommerce', '' ),
			array( 'Bolt adatai', admin_url( 'admin.php?page=wc-settings' ), 'manage_woocommerce', 'screen:woocommerce_page_wc-settings' ),
			array( 'E-mail értesítések', admin_url( 'admin.php?page=wc-settings&tab=email' ), 'manage_woocommerce', '' ),
			array( 'Felhasználók', admin_url( 'users.php' ), 'list_users', array( 'screen:users', 'screen:user-edit' ) ),
			array( 'Bio-Goods telepítő', admin_url( 'tools.php?page=bg-installer' ), 'manage_options', 'screen:tools_page_bg-installer' ),
		) ),
		array( 'Kapcsolat', 'sos', array(
			array( 'Ügyfélszolgálat', $a( 'bg-help' ), 'read', 'page:bg-help' ),
			array( 'Profilom', admin_url( 'profile.php' ), 'read', 'screen:profile' ),
			array( 'Webshop megnyitása', home_url( '/' ), 'read', '' ),
		) ),
	);
	return apply_filters( 'bg_console_nav', $nav );
}

/** Kapja-e a felhasználó a Bio-Goods Admin sávot (a klasszikus menü helyett). */
function bg_con_enabled() {
	if ( ! is_admin() || ! current_user_can( 'edit_shop_orders' ) ) {
		return false;
	}
	if ( function_exists( 'bg_is_staff' ) && bg_is_staff() ) {
		return true;
	}
	return ! get_user_meta( get_current_user_id(), 'bg_classic_menu', true );
}

function bg_con_is_active( $match ) {
	if ( ! $match ) {
		return false;
	}
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	foreach ( (array) $match as $m ) {
		if ( 0 === strpos( $m, 'page:' ) && $page === substr( $m, 5 ) ) {
			return true;
		}
		if ( 0 === strpos( $m, 'screen:' ) && $screen && $screen->id === substr( $m, 7 ) ) {
			return true;
		}
	}
	return false;
}

/* Klasszikus menü / Bio-Goods Admin váltás (csak adminisztrátor). */
add_action( 'admin_post_bg_con_toggle', function () {
	check_admin_referer( 'bg_con_toggle' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$uid = get_current_user_id();
	if ( get_user_meta( $uid, 'bg_classic_menu', true ) ) {
		delete_user_meta( $uid, 'bg_classic_menu' );
		$to = admin_url( 'admin.php?page=bg-today' );
	} else {
		update_user_meta( $uid, 'bg_classic_menu', 1 );
		$to = admin_url();
	}
	wp_safe_redirect( $to );
	exit;
} );

/* A klasszikus nézetben az admin sávon egy gomb vissza a Bio-Goods Adminra. */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) || bg_con_enabled() ) {
		return;
	}
	$bar->add_node( array(
		'id'    => 'bg-console',
		'title' => 'Bio-Goods Admin',
		'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_toggle' ), 'bg_con_toggle' ),
	) );
}, 100 );

add_filter( 'admin_body_class', function ( $c ) {
	return bg_con_enabled() ? $c . ' bg-con' : $c;
} );

/* ---------- Az oldalsáv kirajzolása ---------- */

add_action( 'admin_head', function () {
	if ( ! bg_con_enabled() ) {
		return;
	}
	?>
	<style id="bg-con-css">
		body.bg-con #adminmenumain{display:none}
		body.bg-con #wpcontent,body.bg-con #wpfooter{margin-left:248px}
		body.bg-con #wpbody-content{padding-bottom:40px}
		.bg-side{position:fixed;top:32px;bottom:0;left:0;width:248px;background:#fff;border-right:1px solid #e7e2d8;z-index:9990;display:flex;flex-direction:column;font-size:13px}
		.bg-side__brand{display:flex;align-items:center;gap:10px;padding:14px 16px;background:#161615;color:#F5F0E6;text-decoration:none}
		.bg-side__brand:hover,.bg-side__brand:focus{color:#E3AF00}
		.bg-side__brand b{display:block;font-size:14px;color:#E3AF00;line-height:1.2}
		.bg-side__brand small{display:block;opacity:.75;font-size:11px}
		.bg-side__logo{width:32px;height:32px;border-radius:8px;background:#E3AF00;color:#161615;display:grid;place-items:center;font-weight:800}
		.bg-side__nav{flex:1;overflow-y:auto;padding:10px 8px}
		.bg-side a.bg-side__link,.bg-side summary{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;color:#1d2327;text-decoration:none;cursor:pointer;font-weight:600;list-style:none;line-height:1.3}
		.bg-side summary::-webkit-details-marker{display:none}
		.bg-side summary::after{content:"";margin-left:auto;width:7px;height:7px;border-right:2px solid #8c8f94;border-bottom:2px solid #8c8f94;transform:rotate(45deg);transition:transform .15s}
		.bg-side details[open]>summary::after{transform:rotate(-135deg)}
		.bg-side .dashicons{font-size:18px;width:18px;height:18px;color:#646970}
		.bg-side a.bg-side__link:hover,.bg-side summary:hover{background:#F5F0E6}
		.bg-side a.bg-side__sub{display:block;padding:6px 10px 6px 38px;border-radius:8px;color:#3c434a;text-decoration:none;margin:1px 0}
		.bg-side a.bg-side__sub:hover{background:#F5F0E6;color:#1d2327}
		.bg-side a.is-active{background:#E3AF00!important;color:#161615!important;font-weight:700}
		.bg-side a.is-active .dashicons{color:#161615}
		.bg-side details.is-open>summary{color:#B30024}
		.bg-side__foot{border-top:1px solid #e7e2d8;padding:10px 16px;color:#646970;font-size:11px;display:flex;justify-content:space-between;gap:8px;align-items:center}
		.bg-side__foot a{color:#646970}
		@media screen and (max-width:782px){
			body.bg-con #wpcontent,body.bg-con #wpfooter{margin-left:0}
			.bg-side{top:46px;transform:translateX(-100%);transition:transform .2s;box-shadow:0 0 30px rgba(0,0,0,.25)}
			body.bg-side-open .bg-side{transform:none}
			.bg-side-toggle{display:inline-flex!important}
		}
		.bg-side-toggle{display:none;position:fixed;left:10px;bottom:14px;z-index:9991;background:#161615;color:#E3AF00;border:0;border-radius:24px;padding:10px 16px;font-weight:700;box-shadow:0 4px 16px rgba(0,0,0,.25)}
		@media print{.bg-side,.bg-side-toggle{display:none!important}body.bg-con #wpcontent{margin-left:0!important}}

		/* közös komponensek a nézetekhez */
		.bg-c{max-width:1240px}
		.bg-c h1{font-size:24px;font-weight:700;margin:6px 0 2px}
		.bg-c .bg-lead{color:#646970;margin:0 0 16px}
		.bg-c .bg-panel{background:#fff;border:1px solid #e7e2d8;border-radius:12px;padding:16px;margin:0 0 16px}
		.bg-c .bg-row{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
		.bg-c .bg-row label{display:flex;flex-direction:column;gap:4px;font-weight:600;font-size:12px;color:#3c434a}
		.bg-c .bg-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
		.bg-c .bg-chip{display:inline-block;padding:4px 12px;border-radius:999px;border:1px solid #dcdcde;background:#fff;color:#1d2327;text-decoration:none;font-size:12px}
		.bg-c .bg-chip:hover{border-color:#E3AF00}
		.bg-c .bg-chip.is-on{background:#161615;border-color:#161615;color:#E3AF00}
		.bg-c .bg-list{background:#fff;border:1px solid #e7e2d8;border-radius:12px;overflow:hidden}
		.bg-c .bg-list__head{padding:10px 16px;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#646970;border-bottom:1px solid #f0ece4}
		.bg-c .bg-ord{display:grid;grid-template-columns:56px minmax(140px,1.2fr) minmax(180px,2fr) 130px 90px minmax(140px,1fr) 110px 110px;gap:10px;align-items:center;padding:10px 16px;border-bottom:1px solid #f0ece4;border-left:4px solid #E3AF00;text-decoration:none;color:#1d2327}
		.bg-c .bg-ord:hover{background:#FBF8F2}
		.bg-c .bg-ord.st-completed{border-left-color:#2e7d32}
		.bg-c .bg-ord.st-on-hold{border-left-color:#B30024}
		.bg-c .bg-ord.st-cancelled,.bg-c .bg-ord.st-refunded,.bg-c .bg-ord.st-failed{border-left-color:#8c8f94;opacity:.7}
		.bg-c .bg-ord__no{font-weight:800;background:#F5F0E6;border-radius:8px;text-align:center;padding:6px 0}
		.bg-c .bg-ord__sum{text-align:right;font-weight:800;white-space:nowrap}
		.bg-c .bg-pill{display:inline-block;font-size:11px;padding:3px 8px;border-radius:999px;background:#f0f0f1;color:#3c434a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
		.bg-c .bg-pill.ok{background:#e6f4ea;color:#1e6b2a}.bg-c .bg-pill.warn{background:#fff4d6;color:#7a5a00}.bg-c .bg-pill.bad{background:#fbe9eb;color:#8a0019}
		.bg-c .bg-muted{color:#646970}
		.bg-c .bg-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:0 0 16px}
		.bg-c .bg-tile{background:#fff;border:1px solid #e7e2d8;border-radius:12px;padding:14px 16px}
		.bg-c .bg-tile small{display:block;color:#646970;font-weight:600}
		.bg-c .bg-tile b{display:block;font-size:22px;margin-top:4px}
		.bg-c .bg-grid2{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px}
		@media (max-width:1100px){.bg-c .bg-grid2{grid-template-columns:1fr}.bg-c .bg-ord{grid-template-columns:48px 1fr 1fr;row-gap:4px}.bg-c .bg-ord>*:nth-child(n+4){font-size:12px}}
		.bg-c table.bg-t{width:100%;border-collapse:collapse;background:#fff}
		.bg-c table.bg-t th,.bg-c table.bg-t td{padding:8px 10px;border-bottom:1px solid #f0ece4;text-align:left;vertical-align:middle}
		.bg-c table.bg-t th{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#646970;background:#FBF8F2}
		.bg-c table.bg-t td.num,.bg-c table.bg-t th.num{text-align:right;white-space:nowrap}
		.bg-c table.bg-t tr.bg-cat td{background:#161615;color:#F5F0E6;font-weight:700}
		.bg-c table.bg-t tr.is-off td{opacity:.55}
		.bg-c .bg-bars{display:flex;align-items:flex-end;gap:3px;height:180px;padding-top:10px}
		.bg-c .bg-bars div{flex:1;background:#E3AF00;border-radius:4px 4px 0 0;min-height:2px;position:relative}
		.bg-c .bg-bars div:hover{background:#B30024}
		.bg-c .bg-hbar{height:8px;background:#F5F0E6;border-radius:4px;overflow:hidden;margin-top:4px}
		.bg-c .bg-hbar i{display:block;height:100%;background:#E3AF00}
		.bg-c .bg-cats{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
		.bg-c .bg-cat-card{background:#fff;border:1px solid #e7e2d8;border-radius:12px;padding:14px 16px;display:flex;flex-direction:column;gap:6px}
		.bg-c .bg-cat-card h3{margin:0;font-size:15px}
		.bg-c .bg-pager{display:flex;gap:8px;align-items:center;justify-content:center;margin:14px 0}
		.bg-c input.bg-num{width:90px}
	</style>
	<?php
} );

add_action( 'in_admin_header', function () {
	if ( ! bg_con_enabled() ) {
		return;
	}
	$user = wp_get_current_user();
	echo '<aside class="bg-side" aria-label="Bio-Goods Admin menü">';
	echo '<a class="bg-side__brand" href="' . esc_url( admin_url( 'admin.php?page=bg-today' ) ) . '"><span class="bg-side__logo">BG</span><span><b>Bio-Goods Admin</b><small>' . esc_html( $user->display_name ) . '</small></span></a>';
	echo '<nav class="bg-side__nav">';
	foreach ( bg_con_nav() as $group ) {
		list( $label, $icon, $items ) = $group;
		$single = ! empty( $group[3] );
		$items  = array_values( array_filter( $items, function ( $i ) {
			return current_user_can( $i[2] );
		} ) );
		if ( ! $items ) {
			continue;
		}
		$ico = '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
		if ( $single && 1 === count( $items ) ) {
			$act = bg_con_is_active( $items[0][3] );
			echo '<a class="bg-side__link' . ( $act ? ' is-active' : '' ) . '" href="' . esc_url( $items[0][1] ) . '"' . ( $act ? ' aria-current="page"' : '' ) . '>' . $ico . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			continue;
		}
		$open = false;
		foreach ( $items as $i ) {
			$open = $open || bg_con_is_active( $i[3] );
		}
		echo '<details' . ( $open ? ' open class="is-open"' : '' ) . '><summary>' . $ico . esc_html( $label ) . '</summary>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $items as $i ) {
			$act  = bg_con_is_active( $i[3] );
			$ext  = 0 !== strpos( $i[1], admin_url() );
			echo '<a class="bg-side__sub' . ( $act ? ' is-active' : '' ) . '" href="' . esc_url( $i[1] ) . '"' . ( $act ? ' aria-current="page"' : '' ) . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $i[0] ) . '</a>';
		}
		echo '</details>';
	}
	echo '</nav><div class="bg-side__foot"><span>bg-core ' . esc_html( BG_CORE_VERSION ) . '</span>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_toggle' ), 'bg_con_toggle' ) ) . '">Klasszikus WP-menü</a>';
	}
	echo '</div></aside><button type="button" class="bg-side-toggle" onclick="document.body.classList.toggle(\'bg-side-open\')">☰ Menü</button>';
} );

/* Bejelentkezés után az adminisztrátor is a Mai napra érkezzen, ha a Bio-Goods Admint használja. */
add_action( 'load-index.php', function () {
	if ( bg_con_enabled() && current_user_can( 'manage_options' ) && empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( admin_url( 'admin.php?page=bg-today' ) );
		exit;
	}
}, 5 );

/* ---------- Közös segédek ---------- */

function bg_con_tz() {
	return new DateTimeZone( 'Europe/Budapest' );
}

/** Időszak-gombok (OneMin: Mai nap, Tegnap, Ez a hét, Múlt hét, Ez a hónap, Múlt hónap). */
function bg_con_presets() {
	$t = BG_Delivery::now()->setTime( 0, 0 );
	$w = $t->modify( 'monday this week' );
	$m = $t->modify( 'first day of this month' );
	return array(
		'today'      => array( 'Mai nap', $t, $t ),
		'yesterday'  => array( 'Tegnap', $t->modify( '-1 day' ), $t->modify( '-1 day' ) ),
		'week'       => array( 'Ez a hét', $w, $w->modify( '+6 days' ) ),
		'last_week'  => array( 'Múlt hét', $w->modify( '-7 days' ), $w->modify( '-1 day' ) ),
		'month'      => array( 'Ez a hónap', $m, $m->modify( 'last day of this month' ) ),
		'last_month' => array( 'Múlt hónap', $m->modify( '-1 month' ), $m->modify( '-1 day' ) ),
		'30d'        => array( 'Utolsó 30 nap', $t->modify( '-29 days' ), $t ),
	);
}

/** A kért időszak (from, to) Y-m-d formában; alapértelmezés: $default preset. */
function bg_con_range( $default = 'today' ) {
	$presets = bg_con_presets();
	$p       = bg_req( 'range' );
	$from    = bg_req( 'from' );
	$to      = bg_req( 'to' );
	$ok      = function ( $d ) {
		return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d );
	};
	if ( ! $ok( $from ) || ! $ok( $to ) ) {
		$k    = isset( $presets[ $p ] ) ? $p : $default;
		$from = $presets[ $k ][1]->format( 'Y-m-d' );
		$to   = $presets[ $k ][2]->format( 'Y-m-d' );
	}
	if ( $from > $to ) {
		list( $from, $to ) = array( $to, $from );
	}
	return array( $from, $to );
}

function bg_con_preset_chips( $page, array $keep, $from, $to ) {
	echo '<div class="bg-chips">';
	foreach ( bg_con_presets() as $k => $p ) {
		$on = $p[1]->format( 'Y-m-d' ) === $from && $p[2]->format( 'Y-m-d' ) === $to;
		$u  = add_query_arg( array_merge( $keep, array( 'page' => $page, 'range' => $k, 'from' => false, 'to' => false, 'paged' => false ) ), admin_url( 'admin.php' ) );
		echo '<a class="bg-chip' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $u ) . '">' . esc_html( $p[0] ) . '</a>';
	}
	echo '</div>';
}

/** Rendelések egy időszakban: by = created (leadás napja) vagy day (kiszállítás/átvétel napja). */
function bg_con_orders_between( $from, $to, $by = 'created', $statuses = null ) {
	$statuses = $statuses ? $statuses : array_keys( wc_get_order_statuses() );
	$statuses = array_map( function ( $s ) {
		return 0 === strpos( $s, 'wc-' ) ? substr( $s, 3 ) : $s;
	}, $statuses );
	$args = array( 'limit' => 3000, 'status' => $statuses, 'return' => 'objects', 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' );
	if ( 'day' === $by ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array( 'key' => '_bg_day', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
			array( 'key' => '_bg_pickup_from', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
		);
	} else {
		$a                    = new DateTimeImmutable( $from . ' 00:00:00', bg_con_tz() );
		$b                    = new DateTimeImmutable( $to . ' 23:59:59', bg_con_tz() );
		$args['date_created'] = $a->getTimestamp() . '...' . $b->getTimestamp();
	}
	return array_values( array_filter( wc_get_orders( $args ), function ( $o ) {
		return $o instanceof WC_Order && ! $o instanceof WC_Order_Refund;
	} ) );
}

function bg_con_name( WC_Order $o ) {
	$n = trim( $o->get_billing_last_name() . ' ' . $o->get_billing_first_name() );
	return '' !== $n ? $n : ( $o->get_billing_company() ? $o->get_billing_company() : '(név nélkül)' );
}

function bg_con_where( WC_Order $o ) {
	if ( function_exists( 'bg_order_is_pickup' ) && bg_order_is_pickup( $o ) ) {
		$from = (string) $o->get_meta( '_bg_pickup_from' );
		return 'Átvétel · Gesztely' . ( $from && function_exists( 'bg_pickup_from_label' ) ? ' · ' . bg_pickup_from_label( $from ) : '' );
	}
	$d = (string) $o->get_meta( '_bg_day' );
	$t = (string) $o->get_meta( '_bg_town' );
	return ( $t ? $t : $o->get_billing_city() ) . ( $d ? ' · ' . BG_Delivery::date_label( $d ) : '' );
}

function bg_con_status_pill( WC_Order $o ) {
	$s   = $o->get_status();
	$cls = array( 'completed' => 'ok', 'processing' => 'warn', 'on-hold' => 'bad', 'pending' => 'bad' );
	return '<span class="bg-pill ' . esc_attr( $cls[ $s ] ?? '' ) . '">' . esc_html( wc_get_order_status_name( $s ) ) . '</span>';
}

/** Rendelés-sor a OneMin kártyás listája szerint. */
function bg_con_order_row( WC_Order $o, $time_fmt = 'H:i' ) {
	$created = $o->get_date_created();
	$address = trim( $o->get_billing_postcode() . ' ' . $o->get_billing_city() . ', ' . $o->get_billing_address_1() . ' ' . $o->get_billing_address_2(), ' ,' );
	echo '<a class="bg-ord st-' . esc_attr( $o->get_status() ) . '" href="' . esc_url( $o->get_edit_order_url() ) . '">';
	echo '<span class="bg-ord__no">' . esc_html( $o->get_order_number() ) . '</span>';
	echo '<span><strong>' . esc_html( bg_con_name( $o ) ) . '</strong>' . ( $o->get_billing_company() ? '<br><span class="bg-muted">' . esc_html( $o->get_billing_company() ) . '</span>' : '' ) . '</span>';
	echo '<span>' . esc_html( bg_con_where( $o ) ) . '<br><span class="bg-muted">' . esc_html( $address ) . '</span></span>';
	echo '<span style="white-space:nowrap">' . esc_html( $o->get_billing_phone() ) . '</span>';
	echo '<span class="bg-muted">' . esc_html( $created ? wp_date( $time_fmt, $created->getTimestamp() ) : '' ) . '</span>';
	echo '<span><span class="bg-pill">' . esc_html( $o->get_payment_method_title() ) . '</span></span>';
	echo '<span>' . bg_con_status_pill( $o ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<span class="bg-ord__sum">' . esc_html( BG_Delivery::ft( $o->get_total() ) ) . '</span>';
	echo '</a>';
}

function bg_con_match( WC_Order $o, $q ) {
	if ( '' === $q ) {
		return true;
	}
	$hay = implode( ' ', array(
		$o->get_order_number(), bg_con_name( $o ), $o->get_billing_company(), $o->get_billing_email(), $o->get_billing_phone(),
		preg_replace( '/\D/', '', $o->get_billing_phone() ), $o->get_billing_city(), $o->get_billing_address_1(), $o->get_billing_postcode(),
		(string) $o->get_meta( '_bg_town' ), implode( ' ', $o->get_coupon_codes() ),
	) );
	return false !== mb_stripos( $hay, $q );
}

function bg_con_head( $title, $lead = '', $actions = '' ) {
	echo '<div class="wrap bg-c"><div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap"><div><h1>' . esc_html( $title ) . '</h1>';
	if ( $lead ) {
		echo '<p class="bg-lead">' . esc_html( $lead ) . '</p>';
	}
	echo '</div><div class="bg-row">' . $actions . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- a hívó escapel
}

/* ---------- Rendelések: Friss rendelések ---------- */

function bg_con_fresh() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$today  = BG_Delivery::now()->format( 'Y-m-d' );
	$orders = bg_con_orders_between( $today, $today, 'created', array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'failed', 'refunded' ) );
	$q      = bg_req( 'q' );
	$list   = array_values( array_filter( $orders, function ( $o ) use ( $q ) {
		return bg_con_match( $o, $q );
	} ) );
	$valid  = array_filter( $orders, function ( $o ) {
		return in_array( $o->get_status(), array( 'processing', 'on-hold', 'completed' ), true );
	} );
	$sum    = array_sum( array_map( function ( $o ) {
		return (float) $o->get_total();
	}, $valid ) );
	$new    = count( array_filter( $orders, function ( $o ) {
		return 'processing' === $o->get_status();
	} ) );

	bg_con_head( 'Friss rendelések', 'A mai rendelések, ahogy beérkeznek. Az oldal percenként frissül.', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=bg-orders' ) ) . '">Összes rendelés</a>' );
	echo '<div class="bg-tiles"><div class="bg-tile"><small>Mai rendelés</small><b>' . count( $valid ) . '</b></div><div class="bg-tile"><small>Feldolgozásra vár</small><b>' . (int) $new . '</b></div><div class="bg-tile"><small>Mai forgalom</small><b>' . esc_html( BG_Delivery::ft( $sum ) ) . '</b></div><div class="bg-tile"><small>Átlagos kosár</small><b>' . esc_html( BG_Delivery::ft( $valid ? $sum / count( $valid ) : 0 ) ) . '</b></div></div>';
	echo '<form method="get" class="bg-panel bg-row"><input type="hidden" name="page" value="bg-fresh"><label style="flex:1">Keresés<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Név, telefonszám, település, rendelésszám, kupon…" style="width:100%"></label><button class="button button-primary">Keresés</button></form>';
	echo '<div class="bg-list"><div class="bg-list__head">Ma beérkezett · ' . count( $list ) . '</div>';
	if ( ! $list ) {
		echo '<p style="padding:16px" class="bg-muted">Ma még nincs rendelés' . ( $q ? ' ezzel a kereséssel' : '' ) . '.</p>';
	}
	foreach ( $list as $o ) {
		bg_con_order_row( $o );
	}
	echo '</div></div><script>setTimeout(function(){if(!document.querySelector("input:focus"))location.reload()},60000);</script>';
}

/* ---------- Rendelések: Összes rendelés ---------- */

function bg_con_orders_filters() {
	list( $from, $to ) = bg_con_range( 'today' );
	return array(
		'from'   => $from,
		'to'     => $to,
		'by'     => 'day' === bg_req( 'by' ) ? 'day' : 'created',
		'status' => bg_req( 'status' ),
		'pm'     => bg_req( 'pm' ),
		'coupon' => bg_req( 'coupon' ),
		'q'      => bg_req( 'q' ),
	);
}

function bg_con_orders_query( array $f ) {
	$statuses = $f['status'] ? array( $f['status'] ) : null;
	$orders   = bg_con_orders_between( $f['from'], $f['to'], $f['by'], $statuses );
	return array_values( array_filter( $orders, function ( $o ) use ( $f ) {
		if ( $f['pm'] && $o->get_payment_method() !== $f['pm'] ) {
			return false;
		}
		if ( 'yes' === $f['coupon'] && ! $o->get_coupon_codes() ) {
			return false;
		}
		if ( 'no' === $f['coupon'] && $o->get_coupon_codes() ) {
			return false;
		}
		return bg_con_match( $o, $f['q'] );
	} ) );
}

function bg_con_gateways() {
	$out = array();
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
			if ( 'yes' === $g->enabled ) {
				$out[ $id ] = wp_strip_all_tags( $g->get_title() );
			}
		}
	}
	return $out;
}

function bg_con_orders() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$f      = bg_con_orders_filters();
	$orders = bg_con_orders_query( $f );
	$per    = 50;
	$pages  = max( 1, (int) ceil( count( $orders ) / $per ) );
	$paged  = min( $pages, max( 1, absint( bg_req( 'paged', '1' ) ) ) );
	$shown  = array_slice( $orders, ( $paged - 1 ) * $per, $per );
	$sum    = array_sum( array_map( function ( $o ) {
		return in_array( $o->get_status(), array( 'processing', 'on-hold', 'completed' ), true ) ? (float) $o->get_total() : 0;
	}, $orders ) );
	$csv    = wp_nonce_url( add_query_arg( array_merge( $f, array( 'action' => 'bg_con_orders_csv' ) ), admin_url( 'admin-post.php' ) ), 'bg_con_csv' );

	bg_con_head( 'Összes rendelés', count( $orders ) . ' találat a jelenlegi szűrőkkel · ' . BG_Delivery::ft( $sum ) . ' (lemondott és sikertelen nélkül)', '<a class="button" href="' . esc_url( $csv ) . '">CSV export</a>' );
	echo '<form method="get" class="bg-panel"><input type="hidden" name="page" value="bg-orders"><div class="bg-row">';
	echo '<label>Dátum szerint<select name="by"><option value="created">Leadás napja</option><option value="day"' . selected( $f['by'], 'day', false ) . '>Kiszállítás / átvétel napja</option></select></label>';
	echo '<label>Időpont (tól)<input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label>';
	echo '<label>Időpont (ig)<input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label>';
	echo '<label>Állapot<select name="status"><option value="">Mind</option>';
	foreach ( wc_get_order_statuses() as $k => $v ) {
		$k = substr( $k, 3 );
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['status'], $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></label><label>Fizetési mód<select name="pm"><option value="">Mind</option>';
	foreach ( bg_con_gateways() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['pm'], $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></label><label>Kedvezmény<select name="coupon"><option value="">Mind</option><option value="yes"' . selected( $f['coupon'], 'yes', false ) . '>Kuponnal</option><option value="no"' . selected( $f['coupon'], 'no', false ) . '>Kupon nélkül</option></select></label>';
	echo '<label style="flex:1;min-width:220px">Keresés<input type="search" name="q" value="' . esc_attr( $f['q'] ) . '" placeholder="Név, telefon, e-mail, település, rendelésszám"></label>';
	echo '<button class="button button-primary">Szűrés</button> <a class="button-link" href="' . esc_url( admin_url( 'admin.php?page=bg-orders' ) ) . '">Szűrők alaphelyzetbe</a></div>';
	echo '</form>';
	bg_con_preset_chips( 'bg-orders', array_filter( array( 'by' => $f['by'], 'status' => $f['status'], 'pm' => $f['pm'], 'coupon' => $f['coupon'], 'q' => $f['q'] ) ), $f['from'], $f['to'] );
	echo '<div class="bg-list" style="margin-top:12px"><div class="bg-list__head">Minden rendelés · ' . count( $orders ) . '</div>';
	if ( ! $shown ) {
		echo '<p style="padding:16px" class="bg-muted">Nincs a szűrőknek megfelelő rendelés.</p>';
	}
	foreach ( $shown as $o ) {
		bg_con_order_row( $o, 'm.d. H:i' );
	}
	echo '</div>';
	if ( $pages > 1 ) {
		echo '<div class="bg-pager">';
		$base = array_merge( $f, array( 'page' => 'bg-orders' ) );
		if ( $paged > 1 ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $base, array( 'paged' => $paged - 1 ) ), admin_url( 'admin.php' ) ) ) . '">‹ Előző</a>';
		}
		echo '<span>Oldal ' . (int) $paged . ' / ' . (int) $pages . '</span>';
		if ( $paged < $pages ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $base, array( 'paged' => $paged + 1 ) ), admin_url( 'admin.php' ) ) ) . '">Következő ›</a>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/* ---------- CSV exportok ---------- */

function bg_con_csv_out( $filename, array $head, array $rows ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // Excel-barát UTF-8.
	fputcsv( $out, $head, ';' );
	foreach ( $rows as $r ) {
		// Képletinjekció ellen: a =, +, -, @ kezdetű cellák elé aposztróf.
		fputcsv( $out, array_map( function ( $v ) {
			$v = (string) $v;
			return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $v ) ) ? "'" . $v : $v;
		}, $r ), ';' );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}

function bg_con_order_csv_rows( array $orders ) {
	$rows = array();
	foreach ( $orders as $o ) {
		$c      = $o->get_date_created();
		$rows[] = array(
			$o->get_order_number(),
			$c ? wp_date( 'Y-m-d H:i', $c->getTimestamp() ) : '',
			wc_get_order_status_name( $o->get_status() ),
			bg_con_name( $o ),
			$o->get_billing_company(),
			$o->get_billing_email(),
			$o->get_billing_phone(),
			$o->get_billing_postcode(),
			$o->get_billing_city(),
			trim( $o->get_billing_address_1() . ' ' . $o->get_billing_address_2() ),
			bg_order_is_pickup( $o ) ? 'Személyes átvétel' : (string) $o->get_meta( '_bg_town' ),
			bg_order_is_pickup( $o ) ? (string) $o->get_meta( '_bg_pickup_from' ) : (string) $o->get_meta( '_bg_day' ),
			$o->get_payment_method_title(),
			implode( ', ', $o->get_coupon_codes() ),
			bg_items_text( $o ),
			round( (float) $o->get_discount_total() ),
			round( (float) $o->get_shipping_total() ),
			round( (float) $o->get_total() ),
			$o->get_customer_note(),
		);
	}
	return $rows;
}

const BG_CON_ORDER_CSV_HEAD = array( 'Rendelés', 'Leadva', 'Állapot', 'Név', 'Cég', 'E-mail', 'Telefon', 'Irsz.', 'Város', 'Cím', 'Település (járat)', 'Kiszállítás / átvétel napja', 'Fizetési mód', 'Kupon', 'Tételek', 'Kedvezmény (Ft)', 'Szállítás (Ft)', 'Végösszeg (Ft)', 'Megjegyzés' );

add_action( 'admin_post_bg_con_orders_csv', function () {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_csv' );
	$f = bg_con_orders_filters();
	bg_con_csv_out( 'rendelesek_' . $f['from'] . '_' . $f['to'] . '.csv', BG_CON_ORDER_CSV_HEAD, bg_con_order_csv_rows( bg_con_orders_query( $f ) ) );
} );

add_action( 'admin_post_bg_con_customers_csv', function () {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_csv' );
	$rows = array();
	foreach ( bg_con_customer_index() as $c ) {
		$rows[] = array( $c['name'], $c['company'], $c['email'], $c['phone'], $c['postcode'], $c['city'], $c['address'], $c['orders'], round( $c['spent'] ), $c['first'], $c['last'], $c['registered'] ? 'igen' : 'nem' );
	}
	bg_con_csv_out( 'vasarlok_' . BG_Delivery::now()->format( 'Y-m-d' ) . '.csv', array( 'Név', 'Cég', 'E-mail', 'Telefon', 'Irsz.', 'Város', 'Cím', 'Rendelések', 'Összesen (Ft)', 'Első rendelés', 'Utolsó rendelés', 'Regisztrált' ), $rows );
} );

/* ---------- Termékek ---------- */

/** Kategóriák a termékszámokkal (aktív / inaktív). */
function bg_con_categories() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ); // A WooCommerce a kategóriák saját sorrendjében adja vissza.
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$out = array();
	foreach ( $terms as $t ) {
		$ids          = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $t->term_id, 'include_children' => false ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$active       = 0;
		foreach ( $ids as $id ) {
			$active += 'publish' === get_post_status( $id ) ? 1 : 0;
		}
		$out[] = array( 'term' => $t, 'total' => count( $ids ), 'active' => $active );
	}
	return $out;
}

function bg_con_products() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$new = '<a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">+ Új termék</a>';
	if ( current_user_can( 'manage_product_terms' ) ) {
		$new = '<a class="button" href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ) . '">+ Új kategória</a> ' . $new;
	}
	$new .= ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=bg-stock' ) ) . '">Tömeges módosítás</a>';
	bg_con_head( 'Termékek', 'Termékkategóriák és termékek. Ár, készlet, aktív és kiemelt állapot egy helyen: Eladható mennyiség / Tömeges módosítás.', $new );
	echo '<form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '" class="bg-panel bg-row"><input type="hidden" name="post_type" value="product"><label style="flex:1">Termék keresése<input type="search" name="s" placeholder="Terméknév vagy cikkszám" style="width:100%"></label><button class="button button-primary">Keresés</button></form>';
	echo '<div class="bg-cats">';
	foreach ( bg_con_categories() as $c ) {
		$t        = $c['term'];
		$inactive = $c['total'] - $c['active'];
		$list     = admin_url( 'edit.php?post_type=product&product_cat=' . rawurlencode( $t->slug ) );
		echo '<div class="bg-cat-card"><h3><a href="' . esc_url( $list ) . '">' . esc_html( $t->name ) . '</a></h3>';
		echo '<span class="bg-muted">' . (int) $c['total'] . ' termék' . ( $inactive ? ' · <span style="color:#B30024">' . (int) $inactive . ' inaktív</span>' : '' ) . '</span>';
		echo '<div class="bg-row" style="gap:6px"><a class="button button-small" href="' . esc_url( $list ) . '">Termékek</a>';
		echo '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=bg-stock&cat=' . $t->term_id ) ) . '">Készlet és ár</a>';
		if ( current_user_can( 'manage_product_terms' ) ) {
			echo '<a class="button button-small" href="' . esc_url( get_edit_term_link( $t->term_id, 'product_cat', 'product' ) ) . '">Szerkesztés</a>';
		}
		echo '</div></div>';
	}
	echo '</div></div>';
}

/* ---------- Eladható mennyiség (készlet, ár, akció, aktív, kiemelt) ---------- */

function bg_con_stock() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$cat     = absint( bg_req( 'cat' ) );
	$q       = bg_req( 'q' );
	$tracked = '1' === bg_req( 'tracked' );
	$msg     = get_transient( 'bg_con_msg_' . get_current_user_id() );
	delete_transient( 'bg_con_msg_' . get_current_user_id() );

	$args = array( 'limit' => 500, 'status' => array( 'publish', 'draft', 'pending', 'private' ), 'orderby' => 'title', 'order' => 'ASC' );
	if ( $cat ) {
		$term = get_term( $cat, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$args['category'] = array( $term->slug );
		}
	}
	$products = wc_get_products( $args );
	if ( '' !== $q ) {
		$products = array_filter( $products, function ( $p ) use ( $q ) {
			return false !== mb_stripos( $p->get_name() . ' ' . $p->get_sku(), $q );
		} );
	}
	if ( $tracked ) {
		$products = array_filter( $products, function ( $p ) {
			return $p->get_manage_stock();
		} );
	}
	// Kategóriánként csoportosítva (az első kategória szerint).
	$groups = array();
	foreach ( $products as $p ) {
		$ids  = $p->get_category_ids();
		$name = 'Kategória nélkül';
		if ( $ids ) {
			$t    = get_term( $ids[0], 'product_cat' );
			$name = $t && ! is_wp_error( $t ) ? $t->name : $name;
		}
		$groups[ $name ][] = $p;
	}
	ksort( $groups );

	bg_con_head( 'Eladható mennyiség', 'Készlet, ár, akciós ár, aktív és kiemelt állapot egy táblában. Ha a készletkövetés be van kapcsolva és a készlet 0, a termék „Elfogyott” lesz, és nem rendelhető.' );
	if ( $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<form method="get" class="bg-panel bg-row"><input type="hidden" name="page" value="bg-stock"><label>Kategória<select name="cat"><option value="0">Mind</option>';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
		echo '<option value="' . (int) $t->term_id . '"' . selected( $cat, $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	echo '</select></label><label style="flex:1">Keresés<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Terméknév vagy cikkszám"></label><label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="tracked" value="1"' . checked( $tracked, true, false ) . '> Csak készletkövetett</label><button class="button button-primary">Szűrés</button></form>';

	if ( ! $products ) {
		echo '<p class="bg-muted">Nincs a szűrőknek megfelelő termék.</p></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bg_con_stock' );
	echo '<input type="hidden" name="action" value="bg_con_stock"><input type="hidden" name="back" value="' . esc_attr( add_query_arg( array( 'page' => 'bg-stock', 'cat' => $cat, 'q' => $q, 'tracked' => $tracked ? 1 : null ), admin_url( 'admin.php' ) ) ) . '">';
	echo '<table class="bg-t"><thead><tr><th>Termék</th><th>Aktív</th><th>Kiemelt</th><th class="num">Ár (Ft)</th><th class="num">Akciós ár (Ft)</th><th>Készletkövetés</th><th class="num">Eladható mennyiség</th><th>Állapot</th></tr></thead><tbody>';
	foreach ( $groups as $gname => $items ) {
		echo '<tr class="bg-cat"><td colspan="8">' . esc_html( $gname ) . ' (' . count( $items ) . ')</td></tr>';
		foreach ( $items as $p ) {
			$id     = $p->get_id();
			$active = 'publish' === $p->get_status();
			$simple = $p->is_type( 'simple' );
			echo '<tr class="' . ( $active ? '' : 'is-off' ) . '"><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '"><strong>' . esc_html( $p->get_name() ) . '</strong></a>' . ( $p->get_sku() ? '<br><span class="bg-muted">' . esc_html( $p->get_sku() ) . '</span>' : '' ) . '<input type="hidden" name="ids[]" value="' . (int) $id . '"></td>';
			echo '<td><input type="checkbox" name="active[' . (int) $id . ']" value="1"' . checked( $active, true, false ) . ' aria-label="Aktív"></td>';
			echo '<td><input type="checkbox" name="featured[' . (int) $id . ']" value="1"' . checked( $p->get_featured(), true, false ) . ' aria-label="Kiemelt"></td>';
			if ( $simple ) {
				echo '<td class="num"><input class="bg-num" type="number" min="0" step="1" name="price[' . (int) $id . ']" value="' . esc_attr( $p->get_regular_price() ) . '"></td>';
				echo '<td class="num"><input class="bg-num" type="number" min="0" step="1" name="sale[' . (int) $id . ']" value="' . esc_attr( $p->get_sale_price() ) . '" placeholder="–"></td>';
			} else {
				echo '<td class="num" colspan="2"><span class="bg-muted">változatos termék: a termékoldalon</span></td>';
			}
			echo '<td><input type="checkbox" name="manage[' . (int) $id . ']" value="1"' . checked( $p->get_manage_stock(), true, false ) . ' aria-label="Készletkövetés"></td>';
			echo '<td class="num"><input class="bg-num" type="number" step="1" name="stock[' . (int) $id . ']" value="' . esc_attr( null === $p->get_stock_quantity() ? '' : (string) $p->get_stock_quantity() ) . '" placeholder="∞"></td>';
			$st = $p->get_stock_status();
			echo '<td><span class="bg-pill ' . ( 'instock' === $st ? 'ok' : ( 'outofstock' === $st ? 'bad' : 'warn' ) ) . '">' . esc_html( wc_get_stock_html( $p ) ? wp_strip_all_tags( wc_get_stock_html( $p ) ) : ( 'instock' === $st ? 'Készleten' : 'Elfogyott' ) ) . '</span></td></tr>';
		}
	}
	echo '</tbody></table><p style="position:sticky;bottom:0;background:#f0f0f1;padding:12px 0;margin:0">';
	submit_button( 'Változások mentése', 'primary', 'submit', false );
	echo ' <span class="bg-muted">Csak a megváltozott mezőket menti.</span></p></form></div>';
}

add_action( 'admin_post_bg_con_stock', function () {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_stock' );
	$post    = wp_unslash( $_POST );
	$ids     = array_map( 'absint', (array) ( $post['ids'] ?? array() ) );
	$changed = 0;
	$num     = function ( $arr, $id ) {
		$v = isset( $arr[ $id ] ) ? trim( (string) $arr[ $id ] ) : '';
		return '' === $v ? '' : (string) max( 0, (int) round( (float) str_replace( array( ' ', ',' ), array( '', '.' ), $v ) ) );
	};
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ! current_user_can( 'edit_product', $id ) ) {
			continue;
		}
		$dirty  = false;
		$active = ! empty( $post['active'][ $id ] );
		if ( $active !== ( 'publish' === $p->get_status() ) ) {
			$p->set_status( $active ? 'publish' : 'draft' );
			$dirty = true;
		}
		$feat = ! empty( $post['featured'][ $id ] );
		if ( $feat !== (bool) $p->get_featured() ) {
			$p->set_featured( $feat );
			$dirty = true;
		}
		if ( $p->is_type( 'simple' ) ) {
			$price = $num( $post['price'] ?? array(), $id );
			$sale  = $num( $post['sale'] ?? array(), $id );
			if ( '' !== $price && $price !== (string) $p->get_regular_price() ) {
				$p->set_regular_price( $price );
				$dirty = true;
			}
			if ( '' !== $sale && '' !== $price && (int) $sale >= (int) $price ) {
				$sale = ''; // Az akciós ár nem lehet nagyobb a normál árnál.
			}
			if ( $sale !== (string) $p->get_sale_price() ) {
				$p->set_sale_price( $sale );
				$dirty = true;
			}
		}
		$manage = ! empty( $post['manage'][ $id ] );
		if ( $manage !== (bool) $p->get_manage_stock() ) {
			$p->set_manage_stock( $manage );
			$dirty = true;
		}
		$stock_raw = isset( $post['stock'][ $id ] ) ? trim( (string) $post['stock'][ $id ] ) : '';
		if ( $manage && '' !== $stock_raw ) {
			$stock = (int) $stock_raw;
			if ( $stock !== (int) $p->get_stock_quantity() || null === $p->get_stock_quantity() ) {
				$p->set_stock_quantity( $stock );
				$dirty = true;
			}
		}
		if ( $dirty ) {
			$p->save();
			++$changed;
		}
	}
	if ( $changed && function_exists( 'bg_catalog_flush' ) ) {
		bg_catalog_flush();
	}
	set_transient( 'bg_con_msg_' . get_current_user_id(), $changed ? $changed . ' termék mentve.' : 'Nem volt változás.', 60 );
	$back = isset( $post['back'] ) ? esc_url_raw( $post['back'] ) : admin_url( 'admin.php?page=bg-stock' );
	wp_safe_redirect( $back );
	exit;
} );

/* ---------- Statisztikák ---------- */

function bg_con_stats() {
	if ( ! current_user_can( 'view_woocommerce_reports' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	list( $from, $to ) = bg_con_range( 'month' );
	$by     = 'day' === bg_req( 'by' ) ? 'day' : 'created';
	$orders = bg_con_orders_between( $from, $to, $by, array( 'processing', 'on-hold', 'completed' ) );

	$gross    = 0.0;
	$daily    = array();
	$by_pm    = array();
	$by_town  = array();
	$products = array();
	$vat      = array();
	$emails   = array();
	$d        = new DateTimeImmutable( $from, bg_con_tz() );
	$end      = new DateTimeImmutable( $to, bg_con_tz() );
	$span     = (int) $d->diff( $end )->days;
	if ( $span <= 62 ) {
		for ( $x = $d; $x <= $end; $x = $x->modify( '+1 day' ) ) {
			$daily[ $x->format( 'Y-m-d' ) ] = array( 0.0, 0 );
		}
	}
	foreach ( $orders as $o ) {
		$total  = (float) $o->get_total();
		$gross += $total;
		if ( 'day' === $by ) {
			$key = (string) ( $o->get_meta( '_bg_day' ) ? $o->get_meta( '_bg_day' ) : $o->get_meta( '_bg_pickup_from' ) );
		} else {
			$key = $o->get_date_created() ? wp_date( 'Y-m-d', $o->get_date_created()->getTimestamp() ) : '';
		}
		if ( $span > 62 ) {
			$key = substr( $key, 0, 7 );
		}
		if ( ! isset( $daily[ $key ] ) ) {
			$daily[ $key ] = array( 0.0, 0 );
		}
		$daily[ $key ][0] += $total;
		++$daily[ $key ][1];
		$pm             = $o->get_payment_method_title() ? $o->get_payment_method_title() : 'Egyéb';
		$by_pm[ $pm ]   = ( $by_pm[ $pm ] ?? 0 ) + $total;
		$town           = bg_order_is_pickup( $o ) ? 'Személyes átvétel (Gesztely)' : ( $o->get_meta( '_bg_town' ) ? (string) $o->get_meta( '_bg_town' ) : $o->get_billing_city() );
		$by_town[ $town ] = array( ( $by_town[ $town ][0] ?? 0 ) + $total, ( $by_town[ $town ][1] ?? 0 ) + 1 );
		foreach ( $o->get_items() as $item ) {
			$n                = $item->get_name();
			$products[ $n ]   = array( ( $products[ $n ][0] ?? 0 ) + $item->get_quantity(), ( $products[ $n ][1] ?? 0 ) + (float) $item->get_total() + (float) $item->get_total_tax() );
		}
		foreach ( $o->get_tax_totals() as $tax ) {
			$vat[ $tax->label ] = ( $vat[ $tax->label ] ?? 0 ) + (float) $tax->amount;
		}
		$emails[ strtolower( $o->get_billing_email() ) ] = true;
	}
	ksort( $daily );
	arsort( $by_pm );
	uasort( $by_town, function ( $a, $b ) {
		return $b[0] <=> $a[0];
	} );
	uasort( $products, function ( $a, $b ) {
		return $b[0] <=> $a[0];
	} );
	// Új vásárló: az időszak előtt nem rendelt.
	$new_c = 0;
	if ( $emails ) {
		$before = new DateTimeImmutable( $from . ' 00:00:00', bg_con_tz() );
		foreach ( array_keys( $emails ) as $e ) {
			if ( '' === $e ) {
				continue;
			}
			$prev = wc_get_orders( array( 'limit' => 1, 'billing_email' => $e, 'status' => array( 'processing', 'on-hold', 'completed' ), 'date_created' => '<' . $before->getTimestamp(), 'return' => 'ids' ) );
			$new_c += $prev ? 0 : 1;
		}
	}
	$n = count( $orders );

	bg_con_head( 'Statisztikai összesítő', 'A kiválasztott időszak bevétele, vásárlói és legkelendőbb termékei. Lemondott, sikertelen és függő rendelések nélkül.' );
	echo '<form method="get" class="bg-panel"><input type="hidden" name="page" value="bg-stats"><div class="bg-row">';
	echo '<label>Időpont (tól)<input type="date" name="from" value="' . esc_attr( $from ) . '"></label><label>Időpont (ig)<input type="date" name="to" value="' . esc_attr( $to ) . '"></label>';
	echo '<label>Szűrés<select name="by"><option value="created">Leadás napja</option><option value="day"' . selected( $by, 'day', false ) . '>Kiszállítás / átvétel napja</option></select></label><button class="button button-primary">Lekérdezés</button></div>';
	echo '</form>';
	bg_con_preset_chips( 'bg-stats', array( 'by' => $by ), $from, $to );
	echo '<div class="bg-tiles" style="margin-top:12px">';
	foreach ( array( 'Bruttó bevétel' => BG_Delivery::ft( $gross ), 'Rendelések' => (string) $n, 'Átlagos kosárérték' => BG_Delivery::ft( $n ? $gross / $n : 0 ), 'Vásárlók' => (string) count( $emails ), 'Új vásárlók' => (string) $new_c ) as $k => $v ) {
		echo '<div class="bg-tile"><small>' . esc_html( $k ) . '</small><b>' . esc_html( $v ) . '</b></div>';
	}
	echo '</div><div class="bg-grid2"><section class="bg-panel"><h2 style="margin-top:0">' . ( $span > 62 ? 'Havi' : 'Napi' ) . ' alakulás</h2>';
	$max = max( array_merge( array( 1 ), array_map( function ( $x ) {
		return $x[0];
	}, $daily ) ) );
	echo '<div class="bg-bars">';
	foreach ( $daily as $k => $v ) {
		echo '<div style="height:' . esc_attr( (string) round( $v[0] / $max * 100, 1 ) ) . '%" title="' . esc_attr( $k . ': ' . BG_Delivery::ft( $v[0] ) . ' · ' . $v[1] . ' rendelés' ) . '"></div>';
	}
	echo '</div><p class="bg-muted" style="display:flex;justify-content:space-between;margin:6px 0 0"><span>' . esc_html( (string) array_key_first( $daily ) ) . '</span><span>' . esc_html( (string) array_key_last( $daily ) ) . '</span></p></section>';
	echo '<section class="bg-panel"><h2 style="margin-top:0">Bevétel fizetési módonként</h2>';
	if ( ! $by_pm ) {
		echo '<p class="bg-muted">Nincs adat.</p>';
	}
	foreach ( $by_pm as $k => $v ) {
		echo '<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between"><span>' . esc_html( $k ) . '</span><strong>' . esc_html( BG_Delivery::ft( $v ) ) . '</strong></div><div class="bg-hbar"><i style="width:' . esc_attr( (string) round( $v / max( 1, $gross ) * 100, 1 ) ) . '%"></i></div></div>';
	}
	if ( $vat ) {
		echo '<h2>ÁFA bontás</h2><table class="bg-t">';
		foreach ( $vat as $k => $v ) {
			echo '<tr><td>' . esc_html( $k ) . '</td><td class="num">' . esc_html( BG_Delivery::ft( $v ) ) . '</td></tr>';
		}
		echo '</table>';
	}
	echo '</section></div><div class="bg-grid2"><section class="bg-panel"><h2 style="margin-top:0">Top 10 termék</h2><table class="bg-t"><thead><tr><th>Termék</th><th class="num">Darab</th><th class="num">Bevétel</th></tr></thead><tbody>';
	foreach ( array_slice( $products, 0, 10, true ) as $k => $v ) {
		echo '<tr><td>' . esc_html( $k ) . '</td><td class="num">' . esc_html( (string) $v[0] ) . '</td><td class="num">' . esc_html( BG_Delivery::ft( $v[1] ) ) . '</td></tr>';
	}
	echo '</tbody></table></section><section class="bg-panel"><h2 style="margin-top:0">Régiók (települések)</h2><table class="bg-t"><thead><tr><th>Település</th><th class="num">Rendelés</th><th class="num">Bevétel</th></tr></thead><tbody>';
	foreach ( array_slice( $by_town, 0, 15, true ) as $k => $v ) {
		echo '<tr><td>' . esc_html( $k ) . '</td><td class="num">' . (int) $v[1] . '</td><td class="num">' . esc_html( BG_Delivery::ft( $v[0] ) ) . '</td></tr>';
	}
	echo '</tbody></table></section></div></div>';
}

/* ---------- Vásárlók ---------- */

/** Vásárlók a rendelésekből (e-mail szerint összevonva), 10 percig gyorsítótárazva. */
function bg_con_customer_index() {
	$cached = get_transient( 'bg_con_customers' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$out  = array();
	$page = 1;
	do {
		$orders = wc_get_orders( array( 'limit' => 500, 'paged' => $page, 'status' => array( 'processing', 'on-hold', 'completed' ), 'orderby' => 'date', 'order' => 'ASC', 'type' => 'shop_order', 'return' => 'objects' ) );
		foreach ( $orders as $o ) {
			$e = strtolower( trim( $o->get_billing_email() ) );
			if ( '' === $e ) {
				continue;
			}
			$c = $o->get_date_created() ? wp_date( 'Y-m-d', $o->get_date_created()->getTimestamp() ) : '';
			if ( ! isset( $out[ $e ] ) ) {
				$out[ $e ] = array( 'email' => $e, 'orders' => 0, 'spent' => 0.0, 'first' => $c, 'registered' => false );
			}
			$row             = &$out[ $e ];
			$row['name']     = bg_con_name( $o );
			$row['company']  = $o->get_billing_company();
			$row['phone']    = $o->get_billing_phone();
			$row['postcode'] = $o->get_billing_postcode();
			$row['city']     = $o->get_billing_city();
			$row['address']  = trim( $o->get_billing_address_1() . ' ' . $o->get_billing_address_2() );
			$row['last']     = $c;
			$row['orders']  += 1;
			$row['spent']   += (float) $o->get_total();
			$row['registered'] = $row['registered'] || $o->get_customer_id() > 0;
			unset( $row );
		}
		++$page;
	} while ( count( $orders ) === 500 && $page < 40 );
	set_transient( 'bg_con_customers', $out, 10 * MINUTE_IN_SECONDS );
	return $out;
}

/* Új vagy módosított rendelésnél a vásárlólista újraszámolódik. */
foreach ( array( 'woocommerce_new_order', 'woocommerce_order_status_changed', 'woocommerce_update_order' ) as $bg_con_hook ) {
	add_action( $bg_con_hook, function () {
		delete_transient( 'bg_con_customers' );
	} );
}
unset( $bg_con_hook );

function bg_con_customers() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$q     = bg_req( 'q' );
	$sort  = in_array( bg_req( 'sort' ), array( 'spent', 'orders', 'name', 'last' ), true ) ? bg_req( 'sort' ) : 'last';
	$all   = bg_con_customer_index();
	$rows  = array_values( array_filter( $all, function ( $c ) use ( $q ) {
		return '' === $q || false !== mb_stripos( implode( ' ', array( $c['name'], $c['company'], $c['email'], $c['phone'], preg_replace( '/\D/', '', $c['phone'] ), $c['city'], $c['postcode'] ) ), $q );
	} ) );
	usort( $rows, function ( $a, $b ) use ( $sort ) {
		if ( 'name' === $sort ) {
			return strcoll( $a['name'], $b['name'] );
		}
		return $b[ $sort ] <=> $a[ $sort ];
	} );
	$per   = 50;
	$pages = max( 1, (int) ceil( count( $rows ) / $per ) );
	$paged = min( $pages, max( 1, absint( bg_req( 'paged', '1' ) ) ) );
	$csv   = wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_customers_csv' ), 'bg_con_csv' );

	bg_con_head( 'Vásárlók', count( $all ) . ' vásárló a rendelések alapján (e-mail cím szerint összevonva).', '<a class="button" href="' . esc_url( $csv ) . '">Vásárló export (CSV)</a>' );
	echo '<form method="get" class="bg-panel bg-row"><input type="hidden" name="page" value="bg-customers"><label style="flex:1">Keresés<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Név, e-mail, telefon, település" style="width:100%"></label><label>Rendezés<select name="sort">';
	foreach ( array( 'last' => 'Utolsó rendelés', 'spent' => 'Költés', 'orders' => 'Rendelésszám', 'name' => 'Név' ) as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $sort, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></label><button class="button button-primary">Szűrés</button></form>';
	echo '<table class="bg-t"><thead><tr><th>Vásárló</th><th>Elérhetőség</th><th>Település</th><th class="num">Rendelések</th><th class="num">Összesen</th><th>Első</th><th>Utolsó</th><th></th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="8" class="bg-muted">Nincs találat.</td></tr>';
	}
	foreach ( array_slice( $rows, ( $paged - 1 ) * $per, $per ) as $c ) {
		$orders_url = add_query_arg( array( 'page' => 'bg-orders', 'q' => $c['email'], 'from' => $c['first'], 'to' => BG_Delivery::now()->format( 'Y-m-d' ) ), admin_url( 'admin.php' ) );
		echo '<tr><td><strong>' . esc_html( $c['name'] ) . '</strong>' . ( $c['company'] ? '<br><span class="bg-muted">' . esc_html( $c['company'] ) . '</span>' : '' ) . ( $c['registered'] ? ' <span class="bg-pill ok">regisztrált</span>' : '' ) . '</td>';
		echo '<td><a href="mailto:' . esc_attr( $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a><br>' . esc_html( $c['phone'] ) . '</td>';
		echo '<td>' . esc_html( trim( $c['postcode'] . ' ' . $c['city'] ) ) . '</td><td class="num">' . (int) $c['orders'] . '</td><td class="num">' . esc_html( BG_Delivery::ft( $c['spent'] ) ) . '</td>';
		echo '<td>' . esc_html( $c['first'] ) . '</td><td>' . esc_html( $c['last'] ) . '</td><td><a class="button button-small" href="' . esc_url( $orders_url ) . '">Rendelései</a></td></tr>';
	}
	echo '</tbody></table>';
	if ( $pages > 1 ) {
		$base = array( 'page' => 'bg-customers', 'q' => $q, 'sort' => $sort );
		echo '<div class="bg-pager">';
		if ( $paged > 1 ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $base, array( 'paged' => $paged - 1 ) ), admin_url( 'admin.php' ) ) ) . '">‹ Előző</a>';
		}
		echo '<span>Oldal ' . (int) $paged . ' / ' . (int) $pages . '</span>';
		if ( $paged < $pages ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $base, array( 'paged' => $paged + 1 ) ), admin_url( 'admin.php' ) ) ) . '">Következő ›</a>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/* ---------- Export ---------- */

function bg_con_export() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	list( $from, $to ) = bg_con_range( 'month' );
	bg_con_head( 'Export', 'Rendelések és vásárlók letöltése Excelben megnyitható CSV-fájlba (pontosvesszővel tagolt, UTF-8).' );
	echo '<div class="bg-grid2"><section class="bg-panel"><h2 style="margin-top:0">Rendelés export</h2><form method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bg_con_csv', '_wpnonce', false );
	echo '<input type="hidden" name="action" value="bg_con_orders_csv"><div class="bg-row">';
	echo '<label>Dátum szerint<select name="by"><option value="created">Leadás napja</option><option value="day">Kiszállítás / átvétel napja</option></select></label>';
	echo '<label>Tól<input type="date" name="from" value="' . esc_attr( $from ) . '"></label><label>Ig<input type="date" name="to" value="' . esc_attr( $to ) . '"></label>';
	echo '<label>Állapot<select name="status"><option value="">Mind</option>';
	foreach ( wc_get_order_statuses() as $k => $v ) {
		echo '<option value="' . esc_attr( substr( $k, 3 ) ) . '">' . esc_html( $v ) . '</option>';
	}
	echo '</select></label><button class="button button-primary">Letöltés</button></div></form>';
	echo '<p class="bg-muted">Oszlopok: ' . esc_html( implode( ', ', BG_CON_ORDER_CSV_HEAD ) ) . '.</p></section>';
	echo '<section class="bg-panel"><h2 style="margin-top:0">Vásárló export</h2><p>Minden vásárló a teljesített és folyamatban lévő rendelések alapján: név, elérhetőség, cím, rendelésszám, költés, első és utolsó rendelés.</p>';
	echo '<a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_customers_csv' ), 'bg_con_csv' ) ) . '">Letöltés</a>';
	echo '<p class="bg-muted">A fájl személyes adatokat tartalmaz: csak a munkához szükséges helyen tárold, és ne küldd tovább titkosítás nélkül.</p></section></div></div>';
}

/* ---------- Kapcsolat: Ügyfélszolgálat ---------- */

function bg_con_help() {
	bg_con_head( 'Ügyfélszolgálat', 'Kérdésed van a webshop kezelésével kapcsolatban, vagy valami nem működik?' );
	echo '<div class="bg-grid2"><section class="bg-panel"><h2 style="margin-top:0">Stratos Webdesign – webshop-támogatás</h2>';
	echo '<p>A webshopot a Stratos Webdesign fejlesztette és tartja karban. Hibabejelentésnél írd meg, melyik oldalon, melyik rendelésnél vagy terméknél jelentkezett a gond, és ha lehet, csatolj képernyőképet.</p>';
	echo '<p><a class="button button-primary" href="https://stratosweb.hu" target="_blank" rel="noopener">stratosweb.hu</a></p></section>';
	echo '<section class="bg-panel"><h2 style="margin-top:0">Gyors útmutató</h2><ul style="list-style:disc;padding-left:18px">';
	echo '<li><strong>Mai nap</strong>: belépés után itt látod, mi vár feldolgozásra, és mi megy a következő járattal.</li>';
	echo '<li><strong>Friss rendelések</strong>: a ma beérkezett rendelések, percenként frissül.</li>';
	echo '<li><strong>Járatlista / Komissiózó lista</strong>: a kiszállítási nap rendelései településenként és termékenként, nyomtatható.</li>';
	echo '<li><strong>Eladható mennyiség</strong>: készlet, ár, akció, aktív és kiemelt egy táblában.</li>';
	echo '<li><strong>Statisztikák</strong>: bevétel, top termékek, régiók, fizetési módok.</li>';
	echo '</ul></section></div></div>';
}
