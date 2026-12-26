<?php
/**
 * Plugin Name: Bio-Goods Mangalica – webshop mag
 * Description: Kiszállítási települések és járatnapok, személyes átvétel Gesztelyen, Bio-Goods Admin (a OneMin admin felépítése szerint: csoportosított oldalsáv, friss és összes rendelés, eladható mennyiség, 10 statisztikai nézet ÁFA-bontással, ÁFA-kulcsok termékenként, vásárlók, export), munkatársi szerepkör, járatlista, komissió, rendelési határidő és minimum, kivitel (szeletelve/egészben), karácsonyi kuponszabályok, biztonsági beállítások, jogi oldalak, online elállási funkció és SimplePay bankkártyás fizetés (kétlépcsős fizetéssel a súly szerint számolt termékekhez), angol nyelvű webshop az /en/ címek alatt.
 * Version: 0.16.0
 * Author: Stratos Webdesign
 * Requires Plugins: woocommerce
 * Text Domain: bg-core
 */

defined( 'ABSPATH' ) || exit;

define( 'BG_CORE_VERSION', '0.16.0' );
define( 'BG_CORE_DIR', __DIR__ );
define( 'BG_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once BG_CORE_DIR . '/includes/i18n.php';
require_once BG_CORE_DIR . '/includes/delivery.php';
require_once BG_CORE_DIR . '/includes/cart.php';
require_once BG_CORE_DIR . '/includes/pickup.php';
require_once BG_CORE_DIR . '/includes/checkout.php';
require_once BG_CORE_DIR . '/includes/coupons.php';
require_once BG_CORE_DIR . '/includes/security.php';
require_once BG_CORE_DIR . '/includes/catalog-data.php';
require_once BG_CORE_DIR . '/includes/installer.php';
require_once BG_CORE_DIR . '/includes/tracking.php';
require_once BG_CORE_DIR . '/includes/weight.php';
require_once BG_CORE_DIR . '/includes/custom-weight.php';
require_once BG_CORE_DIR . '/includes/redirects.php';
require_once BG_CORE_DIR . '/includes/giftcards.php';
require_once BG_CORE_DIR . '/includes/seo.php';
require_once BG_CORE_DIR . '/includes/staff.php';
require_once BG_CORE_DIR . '/includes/legal.php';
require_once BG_CORE_DIR . '/includes/contact.php';
require_once BG_CORE_DIR . '/includes/simplepay.php';
require_once BG_CORE_DIR . '/includes/vat.php';
require_once BG_CORE_DIR . '/includes/szamlazz.php';
require_once BG_CORE_DIR . '/includes/mail.php';
require_once BG_CORE_DIR . '/includes/legacy-import.php';
require_once BG_CORE_DIR . '/includes/order-trash.php';
require_once BG_CORE_DIR . '/includes/migrations.php';

if ( is_admin() ) {
	require_once BG_CORE_DIR . '/includes/admin.php';
	require_once BG_CORE_DIR . '/includes/admin-views.php';
	require_once BG_CORE_DIR . '/includes/console.php';
	require_once BG_CORE_DIR . '/includes/admin-en.php';
	require_once BG_CORE_DIR . '/includes/console-stats.php';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once BG_CORE_DIR . '/includes/cli.php';
}
