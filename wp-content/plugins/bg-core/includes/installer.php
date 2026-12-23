<?php
/**
 * Telepítő: beállítások, termék- és kuponimport. A WP-CLI (cli.php) és az admin
 * telepítőoldal (admin.php) is ezt használja.
 */

defined( 'ABSPATH' ) || exit;

class BG_Installer {

	/**
	 * Alapbeállítások: pénznem, ország, oldalak, szállítási zóna, fizetési módok, fiókbeállítások.
	 */
	public function setup() {
		$opts = array(
			'woocommerce_currency'                       => 'HUF',
			'woocommerce_currency_pos'                   => 'right_space',
			'woocommerce_price_thousand_sep'             => ' ',
			'woocommerce_price_decimal_sep'              => ',',
			'woocommerce_price_num_decimals'             => 0,
			'woocommerce_default_country'                => 'HU',
			'woocommerce_store_address'                  => 'Aradi utca 22.',
			'woocommerce_store_city'                     => 'Gesztely',
			'woocommerce_store_postcode'                 => '3715',
			'woocommerce_allowed_countries'              => 'specific',
			'woocommerce_specific_allowed_countries'     => array( 'HU' ),
			'woocommerce_ship_to_countries'              => 'specific',
			'woocommerce_specific_ship_to_countries'     => array( 'HU' ),
			'woocommerce_calc_taxes'                     => 'no', // ÁFA-kulcsok: könyvelővel egyeztetendő, a számlázz.hu-bekötéssel együtt
			'woocommerce_prices_include_tax'             => 'yes',
			'woocommerce_enable_coupons'                 => 'yes',
			'woocommerce_calc_discounts_sequentially'    => 'no',
			'woocommerce_enable_guest_checkout'          => 'yes',
			'woocommerce_enable_checkout_login_reminder' => 'yes',
			'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
			'woocommerce_enable_myaccount_registration'  => 'yes',
			'woocommerce_registration_generate_password' => 'yes',
			'woocommerce_manage_stock'                   => 'yes',
			'woocommerce_hold_stock_minutes'             => 60,
			'woocommerce_weight_unit'                    => 'kg',
			'woocommerce_email_from_name'                => 'Bio-Goods Mangalica',
			'woocommerce_email_from_address'             => 'mangalica@bio-goods.hu',
			// e-mailek arculata (Bio-Goods: fekete, krém, sárga)
			'woocommerce_email_header_image'             => get_template_directory_uri() . '/assets/img/site/logo.png',
			'woocommerce_email_base_color'               => '#161615',
			'woocommerce_email_background_color'         => '#F5F0E6',
			'woocommerce_email_body_background_color'    => '#FFFFFF',
			'woocommerce_email_text_color'               => '#161615',
			'woocommerce_email_footer_text'              => 'Bio-Goods Mangalica · 3715 Gesztely, Aradi utca 22. · 06 70 947 0077 · mangalica@bio-goods.hu',
			'woocommerce_email_footer_text_color'        => '#5E574C',
			'woocommerce_email_header_alignment'         => 'center',
			'woocommerce_feature_order_attribution_enabled' => 'no',
			'woocommerce_analytics_enabled'              => 'yes',
			'woocommerce_coming_soon'                    => 'no',
			'woocommerce_checkout_phone_field'           => 'required',
			'woocommerce_checkout_company_field'         => 'optional',
			'woocommerce_checkout_address_2_field'       => 'hidden',
			'blogdescription'                            => 'Mangalica hús és hústermékek a gesztelyi tanyáról, saját hűtött autós kiszállítással.',
			'default_comment_status'                     => 'closed',
			'default_ping_status'                        => 'closed',
			'users_can_register'                         => 0,
			'permalink_structure'                        => '/%postname%/',
		);
		foreach ( $opts as $k => $v ) {
			update_option( $k, $v );
		}

		// Termék-permalink: /termek/<slug>/, kategória: /kategoria/<slug>/
		update_option(
			'woocommerce_permalinks',
			array(
				'product_base'           => '/termek',
				'category_base'          => 'kategoria',
				'tag_base'               => 'cimke',
				'attribute_base'         => '',
				'use_verbose_page_rules' => false,
			)
		);

		// Oldalak: a demó oldalai (slug => [cím, sablon, tartalom])
		$pages = array(
			'fooldal'        => array( 'Főoldal', 'index', '' ),
			'termekek'       => array( 'Termékek', 'termekek', '' ),
			'kosar'          => array( 'Kosár', 'kosar', '' ),
			'penztar'        => array( 'Pénztár', 'woo', '[woocommerce_checkout]' ),
			'fiokom'         => array( 'Fiókom', 'woo', '[woocommerce_my_account]' ),
			'szallitas'      => array( 'Szállítás', 'szallitas', '' ),
			'fizetes'        => array( 'Fizetés', 'fizetes', '' ),
			'gyik'           => array( 'Gyakori kérdések', 'gyik', '' ),
			'kapcsolat'      => array( 'Kapcsolat', 'kapcsolat', '' ),
			'a-gazdasag'     => array( 'A mangalica útja', 'a-gazdasag', '' ),
			'dijaink'        => array( 'Díjaink', 'dijaink', '' ),
			'receptek'       => array( 'Receptek', 'receptek', '' ),
			'recept'         => array( 'Recept', 'recept', '' ),
			'cegeknek'       => array( 'Cégeknek', 'cegeknek', '' ),
			'ceges-ajandek'  => array( 'Céges ajándék', 'ceges-ajandek', '' ),
			'varos'          => array( 'Kiszállítás településenként', 'varos', '' ),
			'aszf'           => array( 'Általános Szerződési Feltételek', 'woo', '' ),
			'adatkezeles'    => array( 'Adatkezelési tájékoztató', 'woo', '' ),
		);
		$ids = array();
		foreach ( $pages as $slug => $def ) {
			$existing = get_page_by_path( $slug );
			$id       = $existing ? $existing->ID : wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $def[0],
					'post_content' => $def[2],
				)
			);
			update_post_meta( $id, '_bg_demo_page', $def[1] );
			$ids[ $slug ] = $id;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['fooldal'] );
		update_option( 'woocommerce_shop_page_id', $ids['termekek'] );
		update_option( 'woocommerce_cart_page_id', $ids['kosar'] );
		update_option( 'woocommerce_checkout_page_id', $ids['penztar'] );
		update_option( 'woocommerce_myaccount_page_id', $ids['fiokom'] );
		update_option( 'woocommerce_terms_page_id', $ids['aszf'] );
		update_option( 'wp_page_for_privacy_policy', $ids['adatkezeles'] );

		// Szállítási zóna: Magyarország, Bio-Goods kiszállítás
		$zone_id = 0;
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			if ( 'Magyarország' === $z['zone_name'] ) {
				$zone_id = $z['id'];
			}
		}
		$zone = new WC_Shipping_Zone( $zone_id ?: null );
		if ( ! $zone_id ) {
			$zone->set_zone_name( 'Magyarország' );
			$zone->add_location( 'HU', 'country' );
			$zone->save();
		}
		$has = false;
		foreach ( $zone->get_shipping_methods() as $m ) {
			$has = $has || 'bg_delivery' === $m->id;
		}
		if ( ! $has ) {
			$zone->add_shipping_method( 'bg_delivery' );
		}
		// Személyes átvétel Gesztelyen (a házhozszállítás után)
		bg_pickup_ensure_method();
		update_option( 'bg_core_db', BG_PICKUP_DB );

		// Fizetés: utánvét (készpénz vagy kártya a sofőrnél). A SimplePay a kulcsok után kerül be.
		update_option(
			'woocommerce_cod_settings',
			array(
				'enabled'            => 'yes',
				'title'              => 'Fizetés a sofőrnél (készpénz)',
				'description'        => 'A rendelés összegét kiszállításkor a sofőrnek fizeted.',
				'instructions'       => 'A rendelés összegét kiszállításkor a sofőrnek fizeted.',
				'enable_for_methods' => array(),
				'enable_for_virtual' => 'no',
			)
		);
		foreach ( array( 'bacs', 'cheque' ) as $g ) {
			update_option( "woocommerce_{$g}_settings", array( 'enabled' => 'no' ) );
		}

		// App-felhasználók átállási kedvezménye (adatbekérő: 5%). Nyitott: lejárat, és hogy vásárlónként egyszer-e (most: egyszer).
		$app = new WC_Coupon( 'APP5' );
		if ( ! $app->get_id() ) {
			$app = new WC_Coupon();
			$app->set_code( 'APP5' );
			$app->set_discount_type( 'percent' );
			$app->set_amount( 5 );
			$app->set_description( 'Appos vásárlók átállási kedvezménye (5%). Vásárlónként egyszer.' );
			$app_id = $app->save();
			update_post_meta( $app_id, '_bg_campaign', 'app2026' );
		}

		flush_rewrite_rules();
		// a WooCommerce a termék-permalinket csak a következő betöltéskor veszi át: akkor is ürítsük
		update_option( 'woocommerce_queue_flush_rewrite_rules', 'yes' );
		$legal = function_exists( 'bg_legal_install' ) ? ' ' . bg_legal_install() : '';
		return 'Beállítások, oldalak (' . count( $ids ) . '), szállítás és fizetés kész.' . $legal;
	}

	/**
	 * Termékek importja a demó adataiból.
	 *
	 * ## OPTIONS
	 * <json>
	 * : A demó data.js-éből exportált JSON.
	 * ($only: csak ezek az azonosítók; ilyenkor a kategóriák nevét és leírását nem írja felül.)
	 * [--images=<mappa>]
	 * : A demó assets/img mappája; ha megadod, a fotók a médiatárba kerülnek (kiemelt kép + galéria).
	 *
	 * @subcommand import-products
	 */
	public function import_products( $json_file, $imgdir = '', $offset = 0, $limit = 0, array $only = array() ) {
		$data = json_decode( file_get_contents( $json_file ), true );
		if ( ! $data ) {
			return new WP_Error( 'bg_json', 'Nem olvasható a JSON.' );
		}
		$hidden = array_flip( $data['hidden'] ?? array() );
		$photos = $data['photos'] ?? array();
		$white  = array_flip( $data['whiteImg'] ?? array() );
		$imgdir = $imgdir ? rtrim( $imgdir, '/' ) : '';
		$total  = count( $data['products'] );

		// kategóriák
		$cat_ids = array();
		foreach ( $data['categories'] as $i => $c ) {
			$t = get_term_by( 'slug', $c['id'], 'product_cat' );
			if ( ! $t ) {
				$r = wp_insert_term( $c['name'], 'product_cat', array( 'slug' => $c['id'], 'description' => $c['intro'] ?? '' ) );
				$id = is_wp_error( $r ) ? 0 : $r['term_id'];
			} else {
				$id = $t->term_id;
				$only || wp_update_term( $id, 'product_cat', array( 'name' => $c['name'], 'description' => $c['intro'] ?? '' ) );
			}
			$only || update_term_meta( $id, 'order', $i );
			$cat_ids[ $c['id'] ] = $id;
		}

		$n = 0;
		foreach ( $data['products'] as $order => $p ) {
			if ( $order < $offset || ( $limit && $order >= $offset + $limit ) ) {
				continue;
			}
			if ( $only && ! in_array( $p['id'], $only, true ) ) {
				continue;
			}
			$existing = get_page_by_path( $p['id'], OBJECT, 'product' );
			$prod     = $existing ? wc_get_product( $existing->ID ) : new WC_Product_Simple();
			$prod->set_name( $p['name'] );
			$prod->set_slug( $p['id'] );
			$prod->set_status( isset( $hidden[ $p['id'] ] ) ? 'draft' : 'publish' );
			$prod->set_menu_order( $order );
			if ( ! empty( $p['old'] ) && $p['old'] > $p['price'] ) {
				$prod->set_regular_price( (string) $p['old'] );
				$prod->set_sale_price( (string) $p['price'] );
			} else {
				$prod->set_regular_price( (string) $p['price'] );
				$prod->set_sale_price( '' );
			}
			if ( isset( $cat_ids[ $p['cat'] ] ) ) {
				$prod->set_category_ids( array( $cat_ids[ $p['cat'] ] ) );
			}
			$desc = $p['desc'] ?? '';
			$prod->set_description( $desc );
			$prod->set_short_description( ( $p['pack'] ?? '' ) . ( ! empty( $p['unit'] ) ? ' · ' . number_format( $p['unit'], 0, ',', ' ' ) . ' Ft/kg' : '' ) );
			$prod->set_tax_status( 'taxable' );
			// az ajándékkártya fizikai kártya: a járattal megy, ezért nem „virtuális” termék
			$prod->set_virtual( false );
			$id = $prod->save();

			$A = $data['adatlap'][ $p['id'] ] ?? null;
			update_post_meta( $id, '_bg_occ', $p['occ'] ?? array() );
			update_post_meta( $id, '_bg_pack', $p['pack'] ?? '' );
			$unit = $p['unit'] ?? '';
			if ( $unit && ! empty( $p['old'] ) && $p['old'] > $p['price'] ) {
				$unit = round( $unit * $p['old'] / $p['price'] ); // A tárolt kilóár a normál árhoz tartozik, akciónál a katalógus arányosítja.
			}
			update_post_meta( $id, '_bg_unit', $unit );
			if ( isset( $p['cw'] ) ) {
				update_post_meta( $id, '_bg_cw', $p['cw'] ? 'yes' : 'no' );
			}
			if ( isset( $p['ud'] ) ) {
				update_post_meta( $id, '_bg_unit_disp', (string) $p['ud'] );
			}
			update_post_meta( $id, '_bg_img', $p['img'] ?? $p['id'] );
			foreach ( array( 'tag', 'variant' ) as $k ) {
				update_post_meta( $id, '_bg_' . $k, $p[ $k ] ?? '' );
			}
			$ingr = $A ? $A['ossz'] . ( ! empty( $A['megj'] ) ? '. ' . $A['megj'] : '' ) : ( $p['ingr'] ?? '' );
			update_post_meta( $id, '_bg_ingr', $ingr );
			update_post_meta( $id, '_bg_allergen', $A['allerg'] ?? ( $p['allergen'] ?? '' ) );
			update_post_meta( $id, '_bg_desc', $desc );
			update_post_meta( $id, '_bg_giftcard', ! empty( $p['giftcard'] ) ? 1 : '' );
			update_post_meta( $id, '_bg_adatlap', $A ?: array() );
			update_post_meta( $id, '_bg_options', $A['opciok'] ?? array() );

			if ( $imgdir && ! $prod->get_image_id() ) {
				$this->attach_images( $prod, $p, $photos, $white, $imgdir );
			}
			$n++;
		}
		bg_catalog_flush();
		return array( 'done' => $n, 'total' => $total, 'next' => $limit ? $offset + $limit : $total );
	}

	/**
	 * A termék médiatári képeinek cseréje a sablon mostani fotóira. Csak akkor nyúl hozzá, ha a képeket
	 * az import tette fel (az ujjlenyomat egyezik) vagy nincs kép; az iroda által cserélt fotó marad.
	 */
	public function refresh_images( WC_Product $prod, array $photos ) {
		$has = $prod->get_image_id() || $prod->get_gallery_image_ids();
		if ( $has && bg_photo_signature( $prod ) !== (string) get_post_meta( $prod->get_id(), '_bg_photo_base', true ) ) {
			return false;
		}
		$p = array(
			'id'   => $prod->get_slug(),
			'name' => $prod->get_name(),
			'img'  => (string) ( get_post_meta( $prod->get_id(), '_bg_img', true ) ?: $prod->get_slug() ),
		);
		$this->attach_images( $prod, $p, $photos, array(), get_template_directory() . '/assets/img' );
		return true;
	}

	private function attach_images( WC_Product $prod, array $p, array $photos, array $white, $dir ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$img   = $p['img'] ?? $p['id'];
		$files = array();
		if ( ! empty( $photos[ $img ] ) ) {
			for ( $i = 1; $i <= (int) $photos[ $img ]; $i++ ) {
				$files[] = "{$dir}/foto/termek/{$img}" . ( $i > 1 ? "-{$i}" : '' ) . '.jpg';
			}
		} elseif ( isset( $white[ $img ] ) ) {
			$files[] = "{$dir}/termekek-feher/{$img}.jpg";
		} else {
			$files[] = "{$dir}/termekek/{$img}.jpg";
		}
		$ids = array();
		foreach ( $files as $i => $f ) {
			if ( ! file_exists( $f ) ) {
				continue;
			}
			$tmp = wp_tempnam( basename( $f ) );
			copy( $f, $tmp );
			$att = media_handle_sideload( array( 'name' => $p['id'] . ( $i ? '-' . ( $i + 1 ) : '' ) . '.jpg', 'tmp_name' => $tmp ), $prod->get_id(), $p['name'] );
			if ( ! is_wp_error( $att ) ) {
				update_post_meta( $att, '_wp_attachment_image_alt', $p['name'] );
				$ids[] = $att;
			}
		}
		if ( $ids ) {
			$prod->set_image_id( array_shift( $ids ) );
			$prod->set_gallery_image_ids( $ids );
			$prod->save();
			// Frissen beolvasva: a WooCommerce a kiürített galériát a memóriában tartott példányon nem törli.
			update_post_meta( $prod->get_id(), '_bg_photo_base', bg_photo_signature( wc_get_product( $prod->get_id() ) ) );
		}
	}

	/**
	 * Karácsonyi kuponok importja (Sorszám;Kuponkód CSV).
	 *
	 * ## OPTIONS
	 * <csv>
	 * : A kuponkódok CSV-je (Sorszám;Kuponkód).
	 *
	 * [--campaign=<id>]
	 * : Kampányazonosító a „vásárlónként egyszer” szabályhoz. Alapértelmezés: xmas2026
	 *
	 * @subcommand import-coupons
	 */
	public function import_coupons( array $lines, $campaign = 'xmas2026' ) {
		$rows     = array_map( function ( $l ) { return str_getcsv( $l, ';', '"', '' ); }, $lines );
		$n        = 0;
		foreach ( $rows as $r ) {
			$code = strtoupper( trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) ( $r[1] ?? $r[0] ?? '' ) ) ) );
			if ( ! preg_match( '/^BG10-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $code ) ) {
				continue;
			}
			$c = new WC_Coupon( $code );
			if ( ! $c->get_id() ) {
				$c = new WC_Coupon();
				$c->set_code( $code );
			}
			$c->set_discount_type( 'percent' );
			$c->set_amount( 10 );
			$c->set_individual_use( true );       // más kuponnal nem vonható össze
			$c->set_exclude_sale_items( false );  // akciós termékekre is
			$c->set_minimum_amount( 15000 );      // kedvezmény előtti kosárérték
			$c->set_usage_limit( 1 );             // kódonként egyszer
			$c->set_usage_limit_per_user( 1 );
			$c->set_date_expires( strtotime( '2027-06-30 23:59:59 Europe/Budapest' ) );
			$c->set_description( 'Karácsonyi ajándékdobozos kártya 2026 (−10%, min. 15 000 Ft, 2027.06.30-ig)' );
			$id = $c->save();
			update_post_meta( $id, '_bg_campaign', $campaign );
			$n++;
		}
		return $n;
	}
}
