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

/** A Bio-Goods Admin saját oldalai: slug => [ cím, jog, callback ]. */
function bg_con_pages() {
	return array(
		'bg-fresh'        => array( 'Friss rendelések', 'edit_shop_orders', 'bg_con_fresh' ),
		'bg-orders'       => array( 'Összes rendelés', 'edit_shop_orders', 'bg_con_orders' ),
		'bg-products'     => array( 'Termékek', 'edit_products', 'bg_con_products' ),
		'bg-featured'     => array( 'Kiemelt termékek', 'edit_products', 'bg_con_featured' ),
		'bg-stock'        => array( 'Eladható mennyiség', 'edit_products', 'bg_con_stock' ),
		'bg-sales'        => array( 'Akciók', 'edit_products', 'bg_con_sales' ),
		'bg-stats'        => array( 'Összesítő', 'view_woocommerce_reports', 'bg_st_summary' ),
		'bg-st-detailed'  => array( 'Részletes bevétel', 'view_woocommerce_reports', 'bg_st_detailed' ),
		'bg-st-sales'     => array( 'Eladás összesítő', 'view_woocommerce_reports', 'bg_st_sales' ),
		'bg-st-income'    => array( 'Teljes bevétel', 'view_woocommerce_reports', 'bg_st_income' ),
		'bg-st-regions'   => array( 'Régiók', 'view_woocommerce_reports', 'bg_st_regions' ),
		'bg-st-customers' => array( 'Vásárló statisztika', 'view_woocommerce_reports', 'bg_st_customers' ),
		'bg-st-heatmap'   => array( 'Termék hőtérkép', 'view_woocommerce_reports', 'bg_st_heatmap' ),
		'bg-st-orderheat' => array( 'Rendelés hőtérkép', 'view_woocommerce_reports', 'bg_st_orderheat' ),
		'bg-st-shipping'  => array( 'Szállítási mód', 'view_woocommerce_reports', 'bg_st_shipping' ),
		'bg-st-vat'       => array( 'ÁFA bontás', 'view_woocommerce_reports', 'bg_st_vat' ),
		'bg-customers'    => array( 'Vásárlók', 'edit_shop_orders', 'bg_con_customers' ),
		'bg-shop'         => array( 'Bolt adatai', 'edit_shop_orders', 'bg_con_shop' ),
		'bg-export'       => array( 'Export', 'edit_shop_orders', 'bg_con_export' ),
		'bg-news'         => array( 'Újdonságok', 'read', 'bg_con_news' ),
		'bg-help'         => array( 'Ügyfélszolgálat', 'read', 'bg_con_help' ),
	);
}

add_action( 'admin_menu', function () {
	foreach ( bg_con_pages() as $slug => $p ) {
		add_submenu_page( 'bg-route', $p[0], $p[0], $p[1], $slug, $p[2] );
	}
}, 12 );

/* ---------- Menüszerkezet (a OneMin admin menüje szerint) ---------- */

/**
 * A sáv csoportjai: [ felirat, ikon, elemek, egyelemes ]. Egy elem: [ felirat, URL, jog, egyezés ].
 * Az egyezés: 'page:<slug>' (és 'page:<slug>&<param>=<érték>'), 'screen:<screen id>' vagy ezek tömbje.
 */
function bg_con_nav() {
	$a      = function ( $q ) {
		return admin_url( 'admin.php?page=' . $q );
	};
	$orders = function_exists( 'bg_staff_orders_url' ) ? bg_staff_orders_url() : admin_url( 'edit.php?post_type=shop_order' );
	$nav    = array(
		array( 'Vezérlőpult', 'dashboard', array(
			array( 'Vezérlőpult', $a( 'bg-today' ), 'edit_shop_orders', 'page:bg-today' ),
		), true ),
		array( 'Rendelések', 'clock', array(
			array( 'Friss rendelések', $a( 'bg-fresh' ), 'edit_shop_orders', 'page:bg-fresh' ),
			array( 'Összes rendelés', $a( 'bg-orders' ), 'edit_shop_orders', array( 'page:bg-orders', 'screen:woocommerce_page_wc-orders', 'screen:shop_order', 'screen:edit-shop_order' ) ),
			array( 'Elállási nyilatkozatok', admin_url( 'edit.php?post_type=bg_withdrawal' ), 'edit_shop_orders', array( 'screen:edit-bg_withdrawal', 'screen:bg_withdrawal' ) ),
		) ),
		array( 'Termékek', 'carrot', array(
			array( 'Termékek', $a( 'bg-products' ), 'edit_products', array( 'page:bg-products', 'screen:edit-product', 'screen:product' ) ),
			array( 'Kategóriák', admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ), 'manage_product_terms', 'screen:edit-product_cat' ),
			array( 'Kiemelt termékek', $a( 'bg-featured' ), 'edit_products', 'page:bg-featured' ),
			array( 'Eladható mennyiség', $a( 'bg-stock' ), 'edit_products', 'page:bg-stock' ),
			array( 'Akciók', $a( 'bg-sales' ), 'edit_products', 'page:bg-sales' ),
		) ),
		array( 'Statisztikák', 'chart-line', array(
			array( 'Összesítő', $a( 'bg-stats' ), 'view_woocommerce_reports', 'page:bg-stats' ),
			array( 'Részletes bevétel', $a( 'bg-st-detailed' ), 'view_woocommerce_reports', 'page:bg-st-detailed' ),
			array( 'Eladás összesítő', $a( 'bg-st-sales' ), 'view_woocommerce_reports', 'page:bg-st-sales' ),
			array( 'Teljes bevétel', $a( 'bg-st-income' ), 'view_woocommerce_reports', 'page:bg-st-income' ),
			array( 'Régiók', $a( 'bg-st-regions' ), 'view_woocommerce_reports', 'page:bg-st-regions' ),
			array( 'Vásárló statisztika', $a( 'bg-st-customers' ), 'view_woocommerce_reports', 'page:bg-st-customers' ),
			array( 'Termék hőtérkép', $a( 'bg-st-heatmap' ), 'view_woocommerce_reports', 'page:bg-st-heatmap' ),
			array( 'Rendelés hőtérkép', $a( 'bg-st-orderheat' ), 'view_woocommerce_reports', 'page:bg-st-orderheat' ),
			array( 'Szállítási mód', $a( 'bg-st-shipping' ), 'view_woocommerce_reports', 'page:bg-st-shipping' ),
			array( 'ÁFA bontás', $a( 'bg-st-vat' ), 'view_woocommerce_reports', 'page:bg-st-vat' ),
		) ),
		array( 'Vásárlók', 'groups', array(
			array( 'Vásárlók', $a( 'bg-customers' ), 'edit_shop_orders', 'page:bg-customers' ),
		), true ),
		array( 'Kiszállítás', 'car', array(
			array( 'Járatlista', $a( 'bg-route' ), 'edit_shop_orders', 'page:bg-route' ),
			array( 'Komissiózó lista', $a( 'bg-pick' ), 'edit_shop_orders', 'page:bg-pick' ),
			array( 'Kiszállítási területek', $a( 'bg-zones' ), 'edit_shop_orders', 'page:bg-zones' ),
		) ),
		array( 'Bolt adatai', 'store', array(
			array( 'Általános', $a( 'bg-shop' ), 'edit_shop_orders', 'page:bg-shop' ),
			array( 'Bolt és cím (WooCommerce)', admin_url( 'admin.php?page=wc-settings' ), 'manage_woocommerce', array( 'screen:woocommerce_page_wc-settings' ) ),
			array( 'E-mail értesítések', admin_url( 'admin.php?page=wc-settings&tab=email' ), 'manage_woocommerce', '' ),
			array( 'Médiatár', admin_url( 'upload.php' ), 'upload_files', array( 'screen:upload' ) ),
		) ),
		array( 'Fizetési módok', 'money-alt', array(
			array( 'Webes fizetési módok', admin_url( 'admin.php?page=wc-settings&tab=checkout' ), 'manage_woocommerce', '' ),
			array( 'Szállítási módok', admin_url( 'admin.php?page=wc-settings&tab=shipping' ), 'manage_woocommerce', '' ),
		) ),
		array( 'Kedvezmények', 'tag', array(
			array( 'Kedvezmények', admin_url( 'edit.php?post_type=shop_coupon' ), 'edit_shop_coupons', array( 'screen:edit-shop_coupon', 'screen:shop_coupon' ) ),
		), true ),
		array( 'Export', 'download', array(
			array( 'Rendelés export', $a( 'bg-export' ), 'edit_shop_orders', 'page:bg-export' ),
			array( 'Vásárló export', $a( 'bg-export&type=customers' ), 'edit_shop_orders', 'page:bg-export&type=customers' ),
		) ),
		array( 'Felhasználók', 'admin-users', array(
			array( 'Felhasználók', admin_url( 'users.php' ), 'list_users', array( 'screen:users', 'screen:user-edit', 'screen:user' ) ),
		), true ),
		array( 'Rendszer', 'admin-generic', array(
			array( 'Bio-Goods telepítő', admin_url( 'tools.php?page=bg-installer' ), 'manage_options', 'screen:tools_page_bg-installer' ),
			array( 'WordPress vezérlőpult', admin_url( 'index.php?bg=wp' ), 'manage_options', '' ),
		) ),
		array( 'Kapcsolat', 'format-chat', array(
			array( 'Újdonságok', $a( 'bg-news' ), 'read', 'page:bg-news' ),
			array( 'Ügyfélszolgálat', $a( 'bg-help' ), 'read', 'page:bg-help' ),
			array( 'Profilom', admin_url( 'profile.php' ), 'read', 'screen:profile' ),
		) ),
	);
	return apply_filters( 'bg_console_nav', $nav );
}

/** Kapja-e a felhasználó a Bio-Goods Admin felületet (a klasszikus WP-menü helyett). */
function bg_con_enabled() {
	if ( ! is_admin() || ! current_user_can( 'edit_shop_orders' ) ) {
		return false;
	}
	if ( function_exists( 'bg_is_staff' ) && bg_is_staff() ) {
		return true;
	}
	return ! get_user_meta( get_current_user_id(), 'bg_classic_menu', true );
}

/** Saját (bg-) oldalon vagyunk-e. */
function bg_con_is_own_page() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return 0 === strpos( $page, 'bg-' ) && 'bg-installer' !== $page;
}

function bg_con_is_active( $match ) {
	if ( ! $match ) {
		return false;
	}
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	foreach ( (array) $match as $m ) {
		if ( 0 === strpos( $m, 'page:' ) ) {
			$parts = explode( '&', substr( $m, 5 ) );
			if ( $page !== $parts[0] ) {
				continue;
			}
			$ok = true;
			if ( isset( $parts[1] ) ) {
				list( $k, $v ) = explode( '=', $parts[1] );
				$ok            = bg_req( $k ) === $v;
			} elseif ( 'bg-export' === $page ) {
				$ok = '' === bg_req( 'type' );
			}
			if ( $ok ) {
				return true;
			}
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
		$to = admin_url( 'index.php?bg=wp' );
	}
	wp_safe_redirect( $to );
	exit;
} );

/* Felső sáv: a klasszikus nézetben gomb vissza; a Bio-Goods Adminban csak a lényeg marad. */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! is_admin() ) {
		return;
	}
	if ( bg_con_enabled() ) {
		foreach ( array( 'wp-logo', 'comments', 'new-content', 'updates', 'customize', 'search', 'woocommerce-site-visibility-badge', 'command-palette' ) as $node ) {
			$bar->remove_node( $node );
		}
		$bar->add_node( array( 'id' => 'bg-brand', 'title' => '<span class="bg-brand-mark">BG</span> BIO-GOODS <b>Admin</b>', 'href' => admin_url( 'admin.php?page=bg-today' ), 'meta' => array( 'class' => 'bg-brand' ) ) );
		return;
	}
	if ( current_user_can( 'manage_options' ) && current_user_can( 'edit_shop_orders' ) ) {
		$bar->add_node( array(
			'id'    => 'bg-console',
			'title' => 'Bio-Goods Admin',
			'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_toggle' ), 'bg_con_toggle' ),
		) );
	}
}, 999 );

add_filter( 'admin_body_class', function ( $c ) {
	if ( ! bg_con_enabled() ) {
		return $c;
	}
	return $c . ' bg-con' . ( bg_con_is_own_page() ? ' bg-own' : '' );
} );

/* ---------- Arculat (a OneMin admin kiosztása, Bio-Goods színekkel) ---------- */

add_action( 'admin_head', function () {
	if ( ! bg_con_enabled() ) {
		return;
	}
	?>
	<style id="bg-con-css">
		:root{--bg-yellow:#E3AF00;--bg-black:#161615;--bg-red:#B30024;--bg-red-2:#D4002B;--bg-cream:#F5F0E6;--bg-line:#ECE7DD;--bg-muted:#6B6E73;--bg-page:#F7F6F3;--bg-radius:16px}
		body.bg-con{background:var(--bg-page)}
		body.bg-con #adminmenumain{display:none}
		body.bg-con #wpcontent,body.bg-con #wpfooter{margin-left:250px}
		body.bg-con #wpcontent{padding-left:0}
		body.bg-con #wpbody-content{padding-bottom:48px}
		body.bg-con #wpfooter{display:none}

		/* felső sáv */
		body.bg-con #wpadminbar{background:var(--bg-black)}
		body.bg-con #wpadminbar .ab-item,body.bg-con #wpadminbar a.ab-item,body.bg-con #wpadminbar>#wp-toolbar span.ab-label{color:#F5F0E6}
		body.bg-con #wpadminbar #wp-admin-bar-site-name>.ab-item:before{color:#F5F0E6}
		body.bg-con #wpadminbar #wp-admin-bar-bg-brand{position:absolute;left:50%;transform:translateX(-50%)}
		body.bg-con #wpadminbar #wp-admin-bar-bg-brand>.ab-item{font-weight:800;letter-spacing:.08em;color:#fff;display:flex;align-items:center;gap:8px}
		body.bg-con #wpadminbar #wp-admin-bar-bg-brand b{color:var(--bg-yellow);font-weight:600;letter-spacing:0;margin-left:2px}
		body.bg-con #wpadminbar .bg-brand-mark{display:inline-grid;place-items:center;width:22px;height:22px;border-radius:6px;background:var(--bg-yellow);color:var(--bg-black);font-size:11px;letter-spacing:0}

		/* oldalsáv */
		.bg-side{position:fixed;top:32px;bottom:0;left:0;width:250px;background:#fff;border-right:1px solid var(--bg-line);z-index:9990;display:flex;flex-direction:column;font-size:13px}
		.bg-side__brand{display:flex;align-items:center;gap:10px;padding:12px 16px;background:var(--bg-black);color:#F5F0E6;text-decoration:none;border-top:1px solid #2a2a28}
		.bg-side__brand:hover,.bg-side__brand:focus{color:#fff}
		.bg-side__brand b{display:block;font-size:13px;color:#fff;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:170px}
		.bg-side__brand small{display:block;color:#bdb7aa;font-size:11px}
		.bg-side__logo{flex:0 0 30px;width:30px;height:30px;border-radius:8px;background:var(--bg-yellow);color:var(--bg-black);display:grid;place-items:center;font-weight:800;font-size:12px}
		.bg-side__nav{flex:1;overflow-y:auto;padding:12px 10px 16px;scrollbar-width:thin}
		.bg-side a.bg-side__link,.bg-side summary{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;color:#1d2327;text-decoration:none;cursor:pointer;font-weight:600;list-style:none;line-height:1.3;margin:1px 0}
		.bg-side summary::-webkit-details-marker{display:none}
		.bg-side summary::after{content:"";margin-left:auto;width:6px;height:6px;border-right:1.6px solid #8c8f94;border-bottom:1.6px solid #8c8f94;transform:rotate(45deg);transition:transform .15s;margin-right:4px}
		.bg-side details[open]>summary::after{transform:rotate(-135deg)}
		.bg-side .dashicons{font-size:17px;width:17px;height:17px;color:#50575e}
		.bg-side a.bg-side__link:hover,.bg-side summary:hover{background:var(--bg-cream)}
		.bg-side details>div{padding:2px 0 6px}
		.bg-side a.bg-side__sub{display:block;padding:6px 10px 6px 37px;border-radius:10px;color:#3c434a;text-decoration:none;margin:1px 0;font-size:12.5px}
		.bg-side a.bg-side__sub:hover{background:var(--bg-cream);color:#1d2327}
		.bg-side a.is-active{background:var(--bg-yellow)!important;color:var(--bg-black)!important;font-weight:700}
		.bg-side a.is-active .dashicons{color:var(--bg-black)}
		.bg-side details.is-open>summary,.bg-side details.is-open>summary .dashicons{color:var(--bg-red)}
		.bg-side__foot{border-top:1px solid var(--bg-line);padding:10px 16px;color:var(--bg-muted);font-size:11px;display:flex;justify-content:space-between;gap:8px;align-items:center}
		.bg-side__foot a{color:var(--bg-muted)}
		@media screen and (max-width:782px){
			body.bg-con #wpcontent,body.bg-con #wpfooter{margin-left:0}
			.bg-side{top:46px;transform:translateX(-100%);transition:transform .2s;box-shadow:0 0 30px rgba(0,0,0,.25)}
			body.bg-side-open .bg-side{transform:none}
			.bg-side-toggle{display:inline-flex!important}
			body.bg-con #wpadminbar #wp-admin-bar-bg-brand{display:none}
		}
		.bg-side-toggle{display:none;position:fixed;left:12px;bottom:14px;z-index:9991;background:var(--bg-black);color:var(--bg-yellow);border:0;border-radius:24px;padding:10px 16px;font-weight:700;box-shadow:0 4px 16px rgba(0,0,0,.25)}
		@media print{.bg-side,.bg-side-toggle{display:none!important}body.bg-con #wpcontent{margin-left:0!important}}

		/* saját oldalak: a WordPress figyelmeztetései nem kellenek a munkafelületen */
		body.bg-own #wpbody-content>.notice,body.bg-own #wpbody-content>.update-nag,body.bg-own .bg-c>.notice,body.bg-own .bg-c>.update-nag,body.bg-own .bg-c .bg-head~.notice,body.bg-own .wrap>.notice:not(.bg-keep),body.bg-own .update-nag{display:none!important}
		body.bg-own #screen-meta-links{display:none}

		/* tartalom: középre zárt oszlop, kártyák */
		.bg-c{max-width:1180px;margin:28px auto 0!important;padding:0 28px!important;color:#1d2327;font-size:13px}
		.bg-c.bg-narrow{max-width:900px}
		.bg-c .bg-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 18px}
		.bg-c h1{font-size:24px;line-height:1.2;font-weight:700;margin:0 0 4px;padding:0}
		.bg-c .bg-lead{color:var(--bg-muted);margin:0;font-size:13px}
		.bg-c h2{font-size:15px;font-weight:700;margin:0 0 12px}
		.bg-c .bg-panel,.bg-c .bg-tile,.bg-c .bg-list,.bg-c .bg-cat-card{background:#fff;border:1px solid var(--bg-line);border-radius:var(--bg-radius);box-shadow:0 1px 2px rgba(22,22,21,.04)}
		.bg-c .bg-panel{padding:18px 20px;margin:0 0 16px}
		.bg-c .bg-panel.bg-filter{background:linear-gradient(100deg,#fff 55%,#FFF6DD 100%)}
		.bg-c .bg-row{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
		.bg-c .bg-row label{display:flex;flex-direction:column;gap:5px;font-weight:600;font-size:11.5px;color:#50575e}
		.bg-c input[type=date],.bg-c input[type=search],.bg-c input[type=text],.bg-c input[type=number],.bg-c select{background:#F4F3F0;border:1px solid transparent;border-radius:10px;min-height:36px;padding:0 10px;font-size:13px;box-shadow:none;color:#1d2327}
		.bg-c select{padding-right:28px}
		.bg-c input:focus,.bg-c select:focus{border-color:var(--bg-yellow);box-shadow:0 0 0 2px rgba(227,175,0,.25);outline:0;background:#fff}
		.bg-c .button{border-radius:10px;min-height:36px;line-height:34px;padding:0 14px;border-color:#dcdcde;background:#fff;color:#1d2327;font-weight:600}
		.bg-c .button:hover{border-color:var(--bg-yellow);color:#1d2327;background:#fff}
		.bg-c .button-primary,.bg-c .button.button-primary{background:var(--bg-red);border-color:var(--bg-red);color:#fff}
		.bg-c .button-primary:hover,.bg-c .button.button-primary:hover,.bg-c .button-primary:focus{background:var(--bg-red-2);border-color:var(--bg-red-2);color:#fff}
		.bg-c .button-small{min-height:28px;line-height:26px;padding:0 10px;font-size:12px}
		.bg-c .bg-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
		.bg-c .bg-chip{display:inline-block;padding:4px 12px;border-radius:999px;border:1px solid #e2ddd2;background:#fff;color:#1d2327;text-decoration:none;font-size:12px;font-weight:600}
		.bg-c .bg-chip:hover{border-color:var(--bg-red);color:var(--bg-red)}
		.bg-c .bg-chip.is-on{background:var(--bg-red);border-color:var(--bg-red);color:#fff}
		.bg-c .bg-seg{display:inline-flex;background:#F4F3F0;border-radius:10px;padding:3px;gap:2px}
		.bg-c .bg-seg a{padding:5px 12px;border-radius:8px;text-decoration:none;color:#3c434a;font-weight:600;font-size:12px}
		.bg-c .bg-seg a.is-on{background:var(--bg-red);color:#fff}
		.bg-c .bg-seg-l{font-size:11.5px;font-weight:600;color:#50575e;margin-left:6px}
		.bg-c table.bg-kv th{width:220px;text-transform:none;letter-spacing:0;font-size:12.5px;background:transparent;color:#50575e}
		.bg-c .bg-list{overflow:hidden}
		.bg-c .bg-list__head{padding:12px 18px;font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--bg-muted);border-bottom:1px solid #f1ede5;font-weight:600}
		.bg-c .bg-ord{display:grid;grid-template-columns:52px minmax(140px,1.2fr) minmax(180px,2fr) 128px 84px minmax(140px,1fr) 118px 100px;gap:12px;align-items:center;padding:12px 18px;border-bottom:1px solid #f3efe8;border-left:4px solid var(--bg-yellow);text-decoration:none;color:#1d2327}
		.bg-c .bg-ord:last-child{border-bottom:0}
		.bg-c .bg-ord:hover{background:#FCFAF5}
		.bg-c .bg-ord.st-completed{border-left-color:#2e7d32}
		.bg-c .bg-ord.st-on-hold,.bg-c .bg-ord.st-pending{border-left-color:var(--bg-red)}
		.bg-c .bg-ord.st-cancelled,.bg-c .bg-ord.st-refunded,.bg-c .bg-ord.st-failed{border-left-color:#a7aaad;opacity:.65}
		.bg-c .bg-ord__no{font-weight:800;background:var(--bg-cream);border-radius:10px;text-align:center;padding:7px 0}
		.bg-c .bg-ord__sum{text-align:right;font-weight:800;white-space:nowrap;font-size:14px}
		.bg-c .bg-pill{display:inline-block;font-size:11px;font-weight:600;padding:3px 9px;border-radius:999px;background:#F1EFEA;color:#3c434a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
		.bg-c .bg-pill.ok{background:#E7F4EA;color:#1e6b2a}.bg-c .bg-pill.warn{background:#FFF3D1;color:#7a5a00}.bg-c .bg-pill.bad{background:#FBE7EA;color:#8a0019}
		.bg-c .bg-muted{color:var(--bg-muted)}
		.bg-c .bg-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin:0 0 16px}
		.bg-c .bg-tile{padding:16px 18px}
		.bg-c .bg-tile small{display:block;color:var(--bg-muted);font-weight:600;font-size:11px;text-transform:uppercase;letter-spacing:.06em}
		.bg-c .bg-tile b{display:block;font-size:24px;margin-top:6px;font-weight:800;letter-spacing:-.01em}
		.bg-c .bg-grid2{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px}
		.bg-c .bg-grid2.even{grid-template-columns:1fr 1fr}
		.bg-c .bg-grid-side{display:grid;grid-template-columns:260px minmax(0,1fr);gap:16px;align-items:start}
		@media (max-width:1100px){.bg-c .bg-grid2,.bg-c .bg-grid2.even,.bg-c .bg-grid-side{grid-template-columns:1fr}.bg-c .bg-ord{grid-template-columns:48px 1fr 1fr;row-gap:4px}.bg-c .bg-ord>*:nth-child(n+4){font-size:12px}}
		.bg-c table.bg-t{width:100%;border-collapse:collapse;background:#fff}
		.bg-c table.bg-t th,.bg-c table.bg-t td{padding:9px 12px;border-bottom:1px solid #f3efe8;text-align:left;vertical-align:middle}
		.bg-c table.bg-t tr:last-child td{border-bottom:0}
		.bg-c table.bg-t th{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--bg-muted);font-weight:600;background:#FBFAF7}
		.bg-c table.bg-t td.num,.bg-c table.bg-t th.num{text-align:right;white-space:nowrap}
		.bg-c table.bg-t tfoot td{font-weight:800;background:#FBFAF7;border-top:1px solid var(--bg-line)}
		.bg-c table.bg-t tr.bg-cat td{background:var(--bg-black);color:#F5F0E6;font-weight:700}
		.bg-c table.bg-t tr.is-off td{opacity:.55}
		.bg-c .bg-panel>table.bg-t{margin:0 -20px -18px;width:calc(100% + 40px)}
		.bg-c .bg-panel>table.bg-t th:first-child,.bg-c .bg-panel>table.bg-t td:first-child{padding-left:20px}
		.bg-c .bg-panel>table.bg-t th:last-child,.bg-c .bg-panel>table.bg-t td:last-child{padding-right:20px}
		.bg-c .bg-panel__head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:0 0 12px;flex-wrap:wrap}
		.bg-c .bg-panel__head h2{margin:0}
		/* oszlopdiagram */
		.bg-c .bg-vchart{display:flex;gap:10px;height:220px;padding:6px 0 0}
		.bg-c .bg-vchart__axis{display:flex;flex-direction:column;justify-content:space-between;font-size:10px;color:var(--bg-muted);text-align:right;padding-bottom:22px;min-width:38px}
		.bg-c .bg-vchart__plot{flex:1;display:flex;align-items:flex-end;gap:4px;border-left:1px solid var(--bg-line);border-bottom:1px solid var(--bg-line);position:relative;background:repeating-linear-gradient(to top,transparent 0,transparent calc(25% - 1px),#f3efe8 calc(25% - 1px),#f3efe8 25%)}
		.bg-c .bg-vchart__col{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0;position:relative}
		.bg-c .bg-vchart__bar{width:min(46px,80%);background:var(--bg-yellow);border-radius:6px 6px 0 0;min-height:2px;transition:background .15s}
		.bg-c .bg-vchart__col:hover .bg-vchart__bar,.bg-c .bg-vchart__col.is-on .bg-vchart__bar{background:var(--bg-red)}
		.bg-c .bg-vchart__lbl{position:absolute;bottom:-20px;font-size:10px;color:var(--bg-muted);white-space:nowrap;max-width:100%;overflow:hidden;text-overflow:ellipsis}
		.bg-c .bg-vchart a.bg-vchart__col{text-decoration:none}
		/* vízszintes oszlopok */
		.bg-c .bg-hrow{display:grid;grid-template-columns:minmax(120px,220px) 1fr 110px;gap:10px;align-items:center;margin:0 0 8px;font-size:12.5px}
		.bg-c .bg-hrow span:first-child{text-align:right;color:#3c434a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
		.bg-c .bg-hrow i{display:block;height:16px;background:var(--bg-red);border-radius:0 6px 6px 0;min-width:2px}
		.bg-c .bg-hrow b{text-align:right;white-space:nowrap}
		.bg-c .bg-hbar{height:8px;background:var(--bg-cream);border-radius:4px;overflow:hidden;margin-top:5px}
		.bg-c .bg-hbar i{display:block;height:100%;background:var(--bg-yellow)}
		/* hőtérkép */
		.bg-c .bg-heat{overflow-x:auto}
		.bg-c .bg-heat table{border-collapse:separate;border-spacing:3px;width:100%}
		.bg-c .bg-heat th{font-size:10.5px;color:var(--bg-muted);font-weight:600;padding:4px 6px;white-space:nowrap}
		.bg-c .bg-heat th.row{text-align:left;color:#1d2327;font-size:12px;max-width:220px;overflow:hidden;text-overflow:ellipsis}
		.bg-c .bg-heat td{height:30px;min-width:36px;border-radius:6px;background:#F4F3F0;text-align:center;font-size:11px;font-weight:700;color:#1d2327}
		.bg-c .bg-heat td.sum,.bg-c .bg-heat th.sum{background:transparent;text-align:right;font-weight:800}
		.bg-c .bg-heat-legend{display:flex;align-items:center;gap:8px;margin-top:10px;font-size:11px;color:var(--bg-muted)}
		.bg-c .bg-heat-legend i{flex:1;height:8px;border-radius:4px;background:linear-gradient(90deg,#F4F3F0,#FBE3A0,#E3AF00,#D4002B)}
		.bg-c .bg-cats{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
		.bg-c .bg-cat-card{padding:16px 18px;display:flex;flex-direction:column;gap:8px}
		.bg-c .bg-cat-card h3{margin:0;font-size:15px}
		.bg-c .bg-cat-card h3 a{color:#1d2327;text-decoration:none}
		.bg-c .bg-pager{display:flex;gap:8px;align-items:center;justify-content:center;margin:16px 0}
		.bg-c input.bg-num{width:92px;text-align:right}
		.bg-c .bg-msg{background:#E7F4EA;border-radius:12px;padding:10px 14px;margin:0 0 14px;color:#1e6b2a;font-weight:600}
		.bg-c .bg-note{background:#FFF6DD;border-radius:12px;padding:10px 14px;margin:0 0 14px;color:#5c4400}
		.bg-c .bg-empty{padding:28px;text-align:center;color:var(--bg-muted)}
		.bg-c .bg-hero{border-radius:20px;padding:24px 28px;background:linear-gradient(115deg,var(--bg-black) 0%,#3a2f12 60%,var(--bg-yellow) 140%);color:#fff;margin:0 0 18px}
		.bg-c .bg-hero h1{color:#fff}
		.bg-c .bg-hero .bg-lead{color:#e9e2d0}
		/* a régi (Mai nap, Járatlista) nézetek a saját sávval is rendben legyenek */
		body.bg-own .wrap.bg-adm{max-width:1180px;margin:28px auto 0;padding:0 28px}
	</style>
	<?php
} );

add_action( 'in_admin_header', function () {
	if ( ! bg_con_enabled() ) {
		return;
	}
	$user = wp_get_current_user();
	echo '<aside class="bg-side" aria-label="Bio-Goods Admin menü">';
	echo '<a class="bg-side__brand" href="' . esc_url( admin_url( 'admin.php?page=bg-today' ) ) . '"><span class="bg-side__logo">BG</span><span><b>Bio-Goods Mangalica</b><small>' . esc_html( $user->display_name ) . '</small></span></a>';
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
		echo '<details' . ( $open ? ' open class="is-open"' : '' ) . '><summary>' . $ico . esc_html( $label ) . '</summary><div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $items as $i ) {
			$act = bg_con_is_active( $i[3] );
			$ext = 0 !== strpos( $i[1], admin_url() );
			echo '<a class="bg-side__sub' . ( $act ? ' is-active' : '' ) . '" href="' . esc_url( $i[1] ) . '"' . ( $act ? ' aria-current="page"' : '' ) . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $i[0] ) . '</a>';
		}
		echo '</div></details>';
	}
	echo '</nav><div class="bg-side__foot"><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">Webshop ↗</a><span>v' . esc_html( BG_CORE_VERSION ) . '</span>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bg_con_toggle' ), 'bg_con_toggle' ) ) . '">Klasszikus menü</a>';
	}
	echo '</div></aside><button type="button" class="bg-side-toggle" onclick="document.body.classList.toggle(\'bg-side-open\')">☰ Menü</button>';
} );

/* Bejelentkezés után az adminisztrátor is a Vezérlőpultra (Mai nap) érkezzen; a WP vezérlőpult a ?bg=wp címen marad elérhető. */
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

function bg_con_head( $title, $lead = '', $actions = '', $narrow = false ) {
	echo '<div class="wrap bg-c' . ( $narrow ? ' bg-narrow' : '' ) . '"><div class="bg-head"><div><h1>' . esc_html( $title ) . '</h1>';
	if ( $lead ) {
		echo '<p class="bg-lead">' . esc_html( $lead ) . '</p>';
	}
	echo '</div><div class="bg-row">' . $actions . '</div></div><hr class="wp-header-end" style="display:none">'; // phpcs:ignore WordPress.Security.EscapeOutput -- a hívó escapel
}

/* ---------- Rendelések: Friss rendelések ---------- */

function bg_con_fresh() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	// Friss rendelések = a még fel nem dolgozott rendelések (Feldolgozás alatt, Függőben), a beérkezés napjától függetlenül.
	$orders = wc_get_orders( array( 'limit' => 500, 'status' => array( 'processing', 'on-hold' ), 'type' => 'shop_order', 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects' ) );
	$q      = bg_req( 'q' );
	$list   = array_values( array_filter( $orders, function ( $o ) use ( $q ) {
		return bg_con_match( $o, $q );
	} ) );
	$today  = BG_Delivery::now()->format( 'Y-m-d' );
	$sum    = array_sum( array_map( function ( $o ) {
		return (float) $o->get_total();
	}, $orders ) );
	$new    = count( array_filter( $orders, function ( $o ) use ( $today ) {
		return $o->get_date_created() && wp_date( 'Y-m-d', $o->get_date_created()->getTimestamp() ) === $today;
	} ) );
	$hold   = count( array_filter( $orders, function ( $o ) {
		return 'on-hold' === $o->get_status();
	} ) );

	bg_con_head( 'Friss rendelések', 'A még fel nem dolgozott rendelések (Feldolgozás alatt és Függőben), a legújabb elöl. Teljesítésre vagy lemondásra eltűnnek innen. Az oldal percenként frissül.', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=bg-orders' ) ) . '">Összes rendelés</a>' );
	echo '<div class="bg-tiles"><div class="bg-tile"><small>Feldolgozatlan</small><b>' . count( $orders ) . '</b></div><div class="bg-tile"><small>Ebből ma érkezett</small><b>' . (int) $new . '</b></div><div class="bg-tile"><small>Függőben</small><b>' . (int) $hold . '</b></div><div class="bg-tile"><small>Feldolgozatlan érték</small><b>' . esc_html( BG_Delivery::ft( $sum ) ) . '</b></div></div>';
	echo '<form method="get" class="bg-panel bg-filter bg-row"><input type="hidden" name="page" value="bg-fresh"><label style="flex:1">Keresés<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Név, telefonszám, település, rendelésszám, kupon…" style="width:100%"></label><button class="button button-primary">Keresés</button></form>';
	echo '<div class="bg-list"><div class="bg-list__head">Feldolgozatlan rendelések · ' . count( $list ) . '</div>';
	if ( ! $list ) {
		echo '<p style="padding:16px" class="bg-muted">' . ( $q ? 'Nincs találat ezzel a kereséssel.' : 'Nincs feldolgozatlan rendelés.' ) . '</p>';
	}
	foreach ( $list as $o ) {
		bg_con_order_row( $o, 'm.d. H:i' );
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
	echo '<form method="get" class="bg-panel bg-filter"><input type="hidden" name="page" value="bg-orders"><div class="bg-row">';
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

	bg_con_head( 'Eladható mennyiség', 'Készlet, ár, akciós ár, ÁFA-kulcs, aktív és kiemelt állapot egy táblában. Ha a készletkövetés be van kapcsolva és a készlet 0, a termék „Elfogyott” lesz, és nem rendelhető.' );
	if ( $msg ) {
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
	echo '<form method="get" class="bg-panel bg-filter bg-row"><input type="hidden" name="page" value="bg-stock"><label>Kategória<select name="cat"><option value="0">Mind</option>';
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
	echo '<table class="bg-t"><thead><tr><th>Termék</th><th>Aktív</th><th>Kiemelt</th><th class="num">Ár (Ft)</th><th class="num">Akciós ár (Ft)</th><th>ÁFA</th><th>Készletkövetés</th><th class="num">Eladható mennyiség</th><th>Állapot</th></tr></thead><tbody>';
	foreach ( $groups as $gname => $items ) {
		echo '<tr class="bg-cat"><td colspan="9">' . esc_html( $gname ) . ' (' . count( $items ) . ')</td></tr>';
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
			$vat = function_exists( 'bg_vat_for_product' ) ? bg_vat_for_product( $id ) : null;
			echo '<td><select name="vat[' . (int) $id . ']" aria-label="ÁFA-kulcs" style="min-width:96px"><option value="">' . esc_html( $vat && '' === (string) get_post_meta( $id, '_bg_vat', true ) ? ( 'utalvany' === $vat['key'] ? 'Auto (Utalvány)' : 'Kat. (' . bg_vat_label( $vat ) . ')' ) : 'Kategória szerint' ) . '</option>';
			foreach ( function_exists( 'bg_vat_choices' ) ? bg_vat_choices() : array() as $vk => $vl ) {
				echo '<option value="' . esc_attr( $vk ) . '"' . selected( (string) get_post_meta( $id, '_bg_vat', true ), (string) $vk, false ) . '>' . esc_html( 'utalvany' === $vk ? 'Utalvány' : $vl ) . '</option>';
			}
			echo '</select></td>';
			echo '<td><input type="checkbox" name="manage[' . (int) $id . ']" value="1"' . checked( $p->get_manage_stock(), true, false ) . ' aria-label="Készletkövetés"></td>';
			echo '<td class="num"><input class="bg-num" type="number" step="1" name="stock[' . (int) $id . ']" value="' . esc_attr( null === $p->get_stock_quantity() ? '' : (string) $p->get_stock_quantity() ) . '" placeholder="∞"></td>';
			$st = $p->get_stock_status();
			echo '<td><span class="bg-pill ' . ( 'instock' === $st ? 'ok' : ( 'outofstock' === $st ? 'bad' : 'warn' ) ) . '">' . esc_html( wc_get_stock_html( $p ) ? wp_strip_all_tags( wc_get_stock_html( $p ) ) : ( 'instock' === $st ? 'Készleten' : 'Elfogyott' ) ) . '</span></td></tr>';
		}
	}
	echo '</tbody></table><p style="position:sticky;bottom:0;background:#F7F6F3;border-top:1px solid #e7e2d8;padding:12px 0;margin:0;z-index:2">';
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
		if ( isset( $post['vat'][ $id ] ) && function_exists( 'bg_vat_choices' ) ) {
			$vat = sanitize_key( (string) $post['vat'][ $id ] );
			$vat = isset( bg_vat_choices()[ $vat ] ) ? $vat : '';
			if ( $vat !== (string) $p->get_meta( '_bg_vat' ) ) {
				if ( '' === $vat ) {
					$p->delete_meta_data( '_bg_vat' );
				} else {
					$p->update_meta_data( '_bg_vat', $vat );
				}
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
	echo '<form method="get" class="bg-panel bg-filter bg-row"><input type="hidden" name="page" value="bg-customers"><label style="flex:1">Keresés<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Név, e-mail, telefon, település" style="width:100%"></label><label>Rendezés<select name="sort">';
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
	$type              = 'customers' === bg_req( 'type' ) ? 'customers' : 'orders';
	bg_con_head( 'customers' === $type ? 'Vásárló export' : 'Rendelés export', 'Rendelések és vásárlók letöltése Excelben megnyitható CSV-fájlba (pontosvesszővel tagolt, UTF-8).' );
	echo '<div class="bg-seg" style="margin:0 0 14px"><a class="' . ( 'orders' === $type ? 'is-on' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=bg-export' ) ) . '">Rendelés export</a><a class="' . ( 'customers' === $type ? 'is-on' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=bg-export&type=customers' ) ) . '">Vásárló export</a></div>';
	echo '<div class="bg-narrow-in">';
	if ( 'orders' === $type ) {
		echo '<section class="bg-panel"><h2 style="margin-top:0">Rendelés export</h2><form method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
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
	echo '<p class="bg-muted">Statisztikai táblák letöltése: minden Statisztikák oldalon a „Letöltés Excelbe” gombbal.</p></div></div>';
		return;
	}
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
	echo '<li><strong>Friss rendelések</strong>: a még fel nem dolgozott rendelések, percenként frissül.</li>';
	echo '<li><strong>Járatlista / Komissiózó lista</strong>: a kiszállítási nap rendelései településenként és termékenként, nyomtatható.</li>';
	echo '<li><strong>Eladható mennyiség</strong>: készlet, ár, akció, aktív és kiemelt egy táblában.</li>';
	echo '<li><strong>Statisztikák</strong>: bevétel, top termékek, régiók, fizetési módok.</li>';
	echo '</ul></section></div></div>';
}

/* ---------- Termékek: Kiemelt termékek ---------- */

function bg_con_featured() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$msg = get_transient( 'bg_con_msg_' . get_current_user_id() );
	delete_transient( 'bg_con_msg_' . get_current_user_id() );
	$all  = wc_get_products( array( 'limit' => 500, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
	$feat = array_values( array_filter( $all, function ( $p ) {
		return $p->get_featured();
	} ) );
	usort( $feat, function ( $a, $b ) {
		return $a->get_menu_order() <=> $b->get_menu_order() ?: strcmp( $a->get_name(), $b->get_name() );
	} );
	$post = function ( $op, $id, $label, $cls = 'button button-small' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'bg_con_featured', '_wpnonce', false, false ) . '<input type="hidden" name="action" value="bg_con_featured"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="id" value="' . (int) $id . '"><button class="' . esc_attr( $cls ) . '" title="' . esc_attr( $label ) . '">' . esc_html( $label ) . '</button></form>';
	};
	bg_con_head( 'Kiemelt termékek', 'Ezek a termékek kerülnek előre a webshopban (kiemelt ajánlatok). A sorrend itt állítható.', '', true );
	if ( $msg ) {
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Kiemelt termékek · ' . count( $feat ) . '</h2></div>';
	if ( ! $feat ) {
		echo '<div class="bg-empty">Még nincs kiemelt termék. Lent választhatsz.</div>';
	} else {
		echo '<table class="bg-t"><tbody>';
		foreach ( $feat as $i => $p ) {
			$img = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), array( 40, 40 ), false, array( 'style' => 'border-radius:8px;display:block' ) ) : '';
			echo '<tr><td style="width:28px" class="bg-muted">' . (int) ( $i + 1 ) . '.</td><td style="width:44px">' . $img . '</td><td><a href="' . esc_url( get_edit_post_link( $p->get_id() ) ) . '"><strong>' . esc_html( $p->get_name() ) . '</strong></a><br><span class="bg-muted">' . esc_html( wp_strip_all_tags( wc_price( $p->get_price() ) ) ) . '</span></td><td class="num" style="white-space:nowrap">'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $i > 0 ) {
				echo $post( 'up', $p->get_id(), '↑' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( $i < count( $feat ) - 1 ) {
				echo ' ' . $post( 'down', $p->get_id(), '↓' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo ' ' . $post( 'remove', $p->get_id(), 'Eltávolítás' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
	}
	echo '</section><section class="bg-panel"><h2>Termék hozzáadása</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bg-row">';
	wp_nonce_field( 'bg_con_featured' );
	echo '<input type="hidden" name="action" value="bg_con_featured"><input type="hidden" name="op" value="add"><label style="flex:1">Termék<select name="id" style="width:100%">';
	foreach ( $all as $p ) {
		if ( ! $p->get_featured() ) {
			echo '<option value="' . (int) $p->get_id() . '">' . esc_html( $p->get_name() ) . '</option>';
		}
	}
	echo '</select></label><button class="button button-primary">Hozzáadás</button></form></section></div>';
}

add_action( 'admin_post_bg_con_featured', function () {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_featured' );
	$id = absint( $_POST['id'] ?? 0 );
	$op = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) );
	$p  = wc_get_product( $id );
	if ( $p && current_user_can( 'edit_product', $id ) ) {
		if ( 'add' === $op || 'remove' === $op ) {
			$p->set_featured( 'add' === $op );
			$p->save();
			$msg = $p->get_name() . ( 'add' === $op ? ' kiemelve.' : ' már nem kiemelt.' );
		} elseif ( 'up' === $op || 'down' === $op ) {
			// A kiemeltek sorrendje a menu_order: újraszámozzuk, majd a szomszéddal cseréljük.
			$feat = wc_get_products( array( 'limit' => 500, 'status' => 'publish', 'featured' => true ) );
			usort( $feat, function ( $a, $b ) {
				return $a->get_menu_order() <=> $b->get_menu_order() ?: strcmp( $a->get_name(), $b->get_name() );
			} );
			$ids = array_map( function ( $x ) {
				return $x->get_id();
			}, $feat );
			$i   = array_search( $id, $ids, true );
			$j   = false === $i ? false : ( 'up' === $op ? $i - 1 : $i + 1 );
			if ( false !== $j && isset( $ids[ $j ] ) ) {
				list( $ids[ $i ], $ids[ $j ] ) = array( $ids[ $j ], $ids[ $i ] );
				foreach ( $ids as $n => $fid ) {
					wp_update_post( array( 'ID' => $fid, 'menu_order' => $n + 1 ) );
				}
			}
			$msg = 'Sorrend mentve.';
		}
		if ( function_exists( 'bg_catalog_flush' ) ) {
			bg_catalog_flush();
		}
	}
	set_transient( 'bg_con_msg_' . get_current_user_id(), $msg ?? 'Nem volt változás.', 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=bg-featured' ) );
	exit;
} );

/* ---------- Bolt adatai: Általános ---------- */

function bg_con_shop() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$can  = current_user_can( 'manage_woocommerce' );
	$addr = trim( get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ) . ', ' . get_option( 'woocommerce_store_address' ) . ' ' . get_option( 'woocommerce_store_address_2' ), ' ,' );
	$rows = array(
		'Bolt neve'           => get_bloginfo( 'name' ),
		'Webshop címe'        => home_url( '/' ),
		'Üzemeltető'          => 'Selyemgubó Szociális Szövetkezet',
		'Bolt címe'           => $addr,
		'Értesítési e-mail'   => get_option( 'admin_email' ),
		'Feladó e-mail'       => get_option( 'woocommerce_email_from_address' ),
		'Időzóna'             => wp_timezone_string(),
		'Pénznem'             => get_woocommerce_currency() . ' (' . html_entity_decode( get_woocommerce_currency_symbol() ) . ')',
		'Rendelési határidő'  => 'a kiszállítás előtti napon ' . BG_Delivery::cutoff_hour() . ':00',
		'Nyelv'               => 'magyar',
	);
	$pick = function_exists( 'bg_pickup_info' ) ? bg_pickup_info() : array();
	bg_con_head( 'Bolt adatai', 'A webshop alapadatai egy helyen. Módosítani a jobb oldali hivatkozásokon lehet.', '', true );
	$msg = get_transient( 'bg_con_msg_' . get_current_user_id() );
	delete_transient( 'bg_con_msg_' . get_current_user_id() );
	if ( $msg ) {
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Általános</h2>' . ( $can ? '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=wc-settings' ) ) . '">Szerkesztés</a>' : '' ) . '</div><table class="bg-t bg-kv"><tbody>';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
	}
	echo '</tbody></table></section>';
	if ( $pick ) {
		echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Személyes átvétel</h2></div><table class="bg-t bg-kv"><tbody>';
		echo '<tr><th>Hely</th><td>' . esc_html( $pick['addr'] ) . '</td></tr><tr><th>Nyitvatartás</th><td>' . esc_html( $pick['hours'] ) . '</td></tr><tr><th>Fizetés</th><td>' . esc_html( $pick['pay'] ) . '</td></tr>';
		$closed = function_exists( 'bg_pickup_closed_days' ) ? bg_pickup_closed_days() : array();
		if ( $closed ) {
			echo '<tr><th>Zárva</th><td>' . esc_html( implode( ', ', array_map( function ( $d ) {
				return wp_date( 'Y. m. d.', strtotime( $d . ' 12:00' ) );
			}, $closed ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}
	if ( function_exists( 'bg_smtp_panel' ) ) {
		bg_smtp_panel();
	}
	echo '<section class="bg-panel"><h2>Gyors hivatkozások</h2><div class="bg-row">';
	$links = array(
		array( 'Kiszállítási területek és minimumok', admin_url( 'admin.php?page=bg-zones' ), 'edit_shop_orders' ),
		array( 'Fizetési módok', admin_url( 'admin.php?page=wc-settings&tab=checkout' ), 'manage_woocommerce' ),
		array( 'E-mail értesítések', admin_url( 'admin.php?page=wc-settings&tab=email' ), 'manage_woocommerce' ),
		array( 'Jogi oldalak (ÁSZF, adatkezelés)', admin_url( 'edit.php?post_type=page' ), 'edit_pages' ),
		array( 'Felhasználók', admin_url( 'users.php' ), 'list_users' ),
	);
	foreach ( $links as $l ) {
		if ( current_user_can( $l[2] ) ) {
			echo '<a class="button" href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . '</a>';
		}
	}
	echo '</div></section></div>';
}

/* ---------- Kapcsolat: Újdonságok ---------- */

function bg_con_news() {
	$news = array(
		array( '2026. 12. 21.', 'Statisztikák és ÁFA-bontás', array(
			'Új Statisztikák menü a OneMin mintájára: Összesítő, Részletes bevétel, Eladás összesítő, Teljes bevétel, Régiók, Vásárló statisztika, Termék és Rendelés hőtérkép, Szállítási mód, ÁFA bontás. Minden tábla letölthető Excelbe.',
			'ÁFA-kulcs termékenként és kategóriánként (Tőkehúsok 5%, a többi 27%), az Eladható mennyiség táblában is állítható.',
			'Kiemelt termékek oldal sorrenddel, Bolt adatai oldal, Vásárló export külön fülön.',
			'Megújult megjelenés: fekete felső sáv, fehér oldalsáv, középre rendezett kártyák.',
		) ),
		array( '2026. 12. 21.', 'Bio-Goods Admin', array(
			'A WordPress menüje helyett a OneMin felépítését követő oldalsáv: Friss rendelések, Összes rendelés szűrőkkel, Termékek, Eladható mennyiség, Vásárlók, Export.',
		) ),
		array( '2026. 12. 18.', 'SimplePay és jogi oldalak', array(
			'Bankkártyás fizetés SimplePay-jel, a súly szerint számolt termékeknél kétlépcsős fizetéssel.',
			'ÁSZF, adatkezelési tájékoztató, sütikezelés és online elállási nyilatkozat.',
		) ),
		array( '2026. 12. 09.', 'Személyes átvétel', array(
			'Átvétel Gesztelyen a pénztárban; kötelező kétlépcsős belépés a munkatársaknak.',
		) ),
	);
	bg_con_head( 'Újdonságok', 'Mi változott a webshopban és a kezelőfelületen.', '', true );
	foreach ( $news as $n ) {
		echo '<section class="bg-panel"><div class="bg-panel__head"><h2>' . esc_html( $n[1] ) . '</h2><span class="bg-pill">' . esc_html( $n[0] ) . '</span></div><ul style="list-style:disc;padding-left:18px;margin:0">';
		foreach ( $n[2] as $li ) {
			echo '<li>' . esc_html( $li ) . '</li>';
		}
		echo '</ul></section>';
	}
	echo '</div>';
}

/* ---------- Termékek: Akciók ---------- */

function bg_con_sales() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$msg = get_transient( 'bg_con_msg_' . get_current_user_id() );
	delete_transient( 'bg_con_msg_' . get_current_user_id() );
	$cat  = absint( bg_req( 'cat' ) );
	$only = '1' === bg_req( 'only' );
	$args = array( 'limit' => 500, 'status' => array( 'publish', 'draft', 'private' ), 'orderby' => 'title', 'order' => 'ASC', 'type' => 'simple' );
	if ( $cat ) {
		$t = get_term( $cat, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$args['category'] = array( $t->slug );
		}
	}
	$products = wc_get_products( $args );
	if ( $only ) {
		$products = array_filter( $products, function ( $p ) {
			return '' !== (string) $p->get_sale_price();
		} );
	}
	$running = count( array_filter( wc_get_products( array( 'limit' => 500, 'status' => 'publish', 'type' => 'simple' ) ), function ( $p ) {
		return $p->is_on_sale();
	} ) );
	$fmt = function ( $d ) {
		return $d ? $d->date_i18n( 'Y-m-d' ) : '';
	};

	bg_con_head( 'Akciók', 'Akciós ár termékenként, vagy egy kategóriára százalékos kedvezmény, kezdő és záró nappal. Az akciós termék a webshopban „Akció” címkét és áthúzott eredeti árat kap; a dkg-ban rendelhető termékeknél a kilóár is arányosan csökken.' );
	if ( $msg ) {
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
	bg_st_tiles( array( array( 'Most futó akció', number_format_i18n( $running ) . ' termék' ) ) );

	// Gyors akció egy kategóriára.
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bg-panel bg-filter"><h2>Kedvezmény egy kategóriára</h2><div class="bg-row">';
	wp_nonce_field( 'bg_con_sales' );
	echo '<input type="hidden" name="action" value="bg_con_sales"><input type="hidden" name="op" value="bulk"><label>Kategória<select name="bulk_cat"><option value="0">Minden termék</option>';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
		echo '<option value="' . (int) $t->term_id . '"' . selected( $cat, $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	echo '</select></label><label>Kedvezmény (%)<input type="number" name="pct" min="1" max="90" step="1" value="10" style="width:90px"></label>';
	echo '<label>Kezdete<input type="date" name="from"></label><label>Vége<input type="date" name="to"></label>';
	echo '<button class="button button-primary">Akció indítása</button><button class="button" name="op" value="bulk_clear" onclick="return confirm(\'Leveszed az akciót a kiválasztott kategória minden termékéről?\')">Akció levétele</button></div>';
	echo '<p class="bg-muted" style="margin:10px 0 0">Üres kezdőnap: azonnal indul. Üres zárónap: visszavonásig tart. A zárónap után az akció magától megszűnik.</p></form>';

	echo '<form method="get" class="bg-panel bg-filter bg-row"><input type="hidden" name="page" value="bg-sales"><label>Kategória<select name="cat"><option value="0">Mind</option>';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
		echo '<option value="' . (int) $t->term_id . '"' . selected( $cat, $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
	}
	echo '</select></label><label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="only" value="1"' . checked( $only, true, false ) . '> Csak az akciósak</label><button class="button button-primary">Szűrés</button></form>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'bg_con_sales' );
	echo '<input type="hidden" name="action" value="bg_con_sales"><input type="hidden" name="op" value="rows"><input type="hidden" name="back" value="' . esc_attr( add_query_arg( array( 'page' => 'bg-sales', 'cat' => $cat ?: null, 'only' => $only ? 1 : null ), admin_url( 'admin.php' ) ) ) . '">';
	echo '<table class="bg-t"><thead><tr><th>Termék</th><th class="num">Normál ár</th><th class="num">Akciós ár</th><th class="num">Kedvezmény</th><th>Kezdete</th><th>Vége</th><th>Állapot</th></tr></thead><tbody>';
	if ( ! $products ) {
		echo '<tr><td colspan="7" class="bg-muted">Nincs a szűrőknek megfelelő termék.</td></tr>';
	}
	foreach ( $products as $p ) {
		$id   = $p->get_id();
		$reg  = (float) $p->get_regular_price();
		$sale = (string) $p->get_sale_price();
		$pct  = '' !== $sale && $reg > 0 ? round( 100 * ( 1 - (float) $sale / $reg ) ) : '';
		$from = $p->get_date_on_sale_from();
		$to   = $p->get_date_on_sale_to();
		$st   = $p->is_on_sale() ? array( 'Fut', 'ok' ) : ( '' !== $sale && $from && $from->getTimestamp() > time() ? array( 'Ütemezve', 'warn' ) : ( '' !== $sale ? array( 'Lejárt', '' ) : array( '–', '' ) ) );
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '"><strong>' . esc_html( $p->get_name() ) . '</strong></a><input type="hidden" name="ids[]" value="' . (int) $id . '"></td>';
		echo '<td class="num">' . esc_html( BG_Delivery::ft( $reg ) ) . '</td>';
		echo '<td class="num"><input class="bg-num" type="number" min="0" step="1" name="sale[' . (int) $id . ']" value="' . esc_attr( $sale ) . '" placeholder="–"></td>';
		echo '<td class="num">' . ( '' !== $pct ? '−' . (int) $pct . '%' : '' ) . '</td>';
		echo '<td><input type="date" name="from[' . (int) $id . ']" value="' . esc_attr( $fmt( $from ) ) . '"></td><td><input type="date" name="to[' . (int) $id . ']" value="' . esc_attr( $fmt( $to ) ) . '"></td>';
		echo '<td><span class="bg-pill ' . esc_attr( $st[1] ) . '">' . esc_html( $st[0] ) . '</span></td></tr>';
	}
	echo '</tbody></table><p style="position:sticky;bottom:0;background:#F7F6F3;border-top:1px solid #e7e2d8;padding:12px 0;margin:0;z-index:2">';
	submit_button( 'Akciók mentése', 'primary', 'submit', false );
	echo ' <span class="bg-muted">Az akciós ár törlésével az akció megszűnik.</span></p></form></div>';
}

add_action( 'admin_post_bg_con_sales', function () {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_sales' );
	$post  = wp_unslash( $_POST );
	$op    = sanitize_key( $post['op'] ?? '' );
	$date  = function ( $v ) {
		$v = sanitize_text_field( (string) $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$apply = function ( WC_Product $p, $sale, $from, $to ) {
		$reg = (float) $p->get_regular_price();
		if ( '' !== $sale && ( $reg <= 0 || (float) $sale >= $reg ) ) {
			$sale = ''; // Az akciós ár kisebb kell legyen a normál árnál.
		}
		$p->set_sale_price( $sale );
		$p->set_date_on_sale_from( '' !== $sale && $from ? $from . ' 00:00:00' : '' );
		$p->set_date_on_sale_to( '' !== $sale && $to ? $to . ' 23:59:59' : '' );
		$p->save();
	};
	$n    = 0;
	$back = admin_url( 'admin.php?page=bg-sales' );
	if ( 'bulk' === $op || 'bulk_clear' === $op ) {
		$cat  = absint( $post['bulk_cat'] ?? 0 );
		$args = array( 'limit' => 500, 'status' => array( 'publish', 'draft', 'private' ), 'type' => 'simple' );
		if ( $cat ) {
			$t = get_term( $cat, 'product_cat' );
			if ( $t && ! is_wp_error( $t ) ) {
				$args['category'] = array( $t->slug );
			}
		}
		$pct = max( 0, min( 90, (int) ( $post['pct'] ?? 0 ) ) );
		foreach ( wc_get_products( $args ) as $p ) {
			if ( ! current_user_can( 'edit_product', $p->get_id() ) || get_post_meta( $p->get_id(), '_bg_giftcard', true ) ) {
				continue; // Az ajándékkártya nem akciózható.
			}
			$reg = (float) $p->get_regular_price();
			if ( 'bulk' === $op && $pct && $reg > 0 ) {
				$apply( $p, (string) round( $reg * ( 100 - $pct ) / 100 ), $date( $post['from'] ?? '' ), $date( $post['to'] ?? '' ) );
				++$n;
			} elseif ( 'bulk_clear' === $op && '' !== (string) $p->get_sale_price() ) {
				$apply( $p, '', '', '' );
				++$n;
			}
		}
		$msg  = 'bulk' === $op ? $n . ' termék akcióba téve (−' . $pct . '%).' : 'Az akció lekerült ' . $n . ' termékről.';
		$back = add_query_arg( 'cat', $cat ?: null, $back );
	} else {
		foreach ( array_map( 'absint', (array) ( $post['ids'] ?? array() ) ) as $id ) {
			$p = wc_get_product( $id );
			if ( ! $p || ! current_user_can( 'edit_product', $id ) ) {
				continue;
			}
			$raw  = isset( $post['sale'][ $id ] ) ? trim( (string) $post['sale'][ $id ] ) : '';
			$sale = '' === $raw ? '' : (string) max( 0, (int) round( (float) str_replace( array( ' ', ',' ), array( '', '.' ), $raw ) ) );
			$from = $date( $post['from'][ $id ] ?? '' );
			$to   = $date( $post['to'][ $id ] ?? '' );
			$cur  = array( (string) $p->get_sale_price(), $p->get_date_on_sale_from() ? $p->get_date_on_sale_from()->date( 'Y-m-d' ) : '', $p->get_date_on_sale_to() ? $p->get_date_on_sale_to()->date( 'Y-m-d' ) : '' );
			if ( array( $sale, '' !== $sale ? $from : '', '' !== $sale ? $to : '' ) === $cur ) {
				continue;
			}
			$apply( $p, $sale, $from, $to );
			++$n;
		}
		$msg  = $n ? $n . ' termék akciója mentve.' : 'Nem volt változás.';
		$back = isset( $post['back'] ) ? esc_url_raw( $post['back'] ) : $back;
	}
	if ( function_exists( 'bg_catalog_flush' ) ) {
		bg_catalog_flush();
	}
	if ( $n && function_exists( 'bg_purge_page_cache' ) ) {
		bg_purge_page_cache();
	}
	set_transient( 'bg_con_msg_' . get_current_user_id(), $msg, 60 );
	wp_safe_redirect( $back );
	exit;
} );
