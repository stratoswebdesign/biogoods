<?php
/**
 * Angol nyelvű webshop az /en/ címek alatt.
 *
 * Egy bolt, két nyelv: ugyanazok a termékek, árak, készlet, rendelések és oldalak; angolul csak a megjelenítés más.
 *  - Címek: /en/products/, /en/product/tenderloin/ … A kérés feldolgozásakor a magyar oldalra képezzük le őket
 *    (data/en/slugs.json), a kimenő címeket pedig a home_url szűrő fordítja angolra.
 *  - Szövegek: bg_t( 'magyar szöveg' ) a data/en/*.json szótárakból és az adminban beírt fordításokból
 *    (Bio-Goods Admin → Angol fordítások). Ami nincs lefordítva, magyarul jelenik meg.
 *  - Rendelés: a `_bg_lang` meta jegyzi meg a vásárló nyelvét, így a levelei angolul mennek akkor is, ha az iroda
 *    magyar adminból állítja át a rendelést. Az irodának szóló levelek és a rendelésben tárolt adatok magyarok.
 *  - Felület: assets/js/app.en.js és data.en.js, a magyar fájlokból készíti a tools/build-en.js.
 *
 * Kikapcsolás: Bio-Goods Admin → Angol fordítások; ekkor az /en/ címek a magyar oldalakra irányítanak.
 */

defined( 'ABSPATH' ) || exit;

final class BG_I18n {

	/** @var string A mostani megjelenítési nyelv: hu | en. */
	private static $lang = 'hu';
	/** @var array A korábbi nyelvek (egymásba ágyazott váltásokhoz): [ nyelv, váltott-e a WordPress nyelve ]. */
	private static $stack = array();
	/** @var array|null */
	private static $dict = null;
	/** @var array Betöltött JSON-fájlok. */
	private static $files = array();
	/** @var string Az angol kérés magyar megfelelőjének útvonala (/en/cart/ → /kosar/), vagy ''. */
	public static $hu_path = '';
	/** @var bool A böngésző angol oldalt kért-e (levélküldés közben sem változik). */
	public static $request_en = false;

	public static function lang() {
		return self::$lang;
	}

	/** Adatfájl a data/en mappából. */
	public static function data( $name ) {
		if ( ! isset( self::$files[ $name ] ) ) {
			$json                 = (string) file_get_contents( BG_CORE_DIR . '/data/en/' . $name . '.json' );
			self::$files[ $name ] = json_decode( $json, true ) ?: array();
		}
		return self::$files[ $name ];
	}

	public static function dict() {
		if ( null === self::$dict ) {
			$custom     = get_option( 'bg_en_custom', array() );
			self::$dict = array_merge( self::data( 'content' ), self::data( 'products' ), self::data( 'ui' ), is_array( $custom ) ? $custom : array() );
		}
		return self::$dict;
	}

	public static function reset() {
		self::$dict = null;
	}

	/** Nyelvváltás egy levél vagy művelet idejére; mindig pop() zárja. */
	public static function push( $lang ) {
		$locale   = 'en' === $lang ? 'en_US' : self::site_locale();
		$switched = function_exists( 'switch_to_locale' ) && isset( $GLOBALS['wp_locale_switcher'] ) && switch_to_locale( $locale );
		self::$stack[] = array( self::$lang, $switched );
		self::$lang    = $lang;
		self::after_switch( $switched );
	}

	public static function pop() {
		if ( ! self::$stack ) {
			return;
		}
		list( $lang, $switched ) = array_pop( self::$stack );
		self::$lang              = $lang;
		if ( $switched ) {
			restore_previous_locale();
		}
		self::after_switch( $switched );
	}

	private static function after_switch( $switched ) {
		if ( function_exists( 'WC' ) && isset( WC()->countries ) ) {
			WC()->countries->address_formats = array(); // a névsorrend nyelvfüggő, a WooCommerce viszont megjegyzi
		}
		if ( $switched && function_exists( 'WC' ) && did_action( 'woocommerce_init' ) ) {
			WC()->load_plugin_textdomain();
		}
		self::sync_gateways();
	}

	/** Csak a fordítás és a címek nyelve vált (a WordPress nyelve nem): adatok kiolvasásához. */
	public static function in( $lang, callable $fn ) {
		$prev       = self::$lang;
		self::$lang = $lang;
		try {
			return $fn();
		} finally {
			self::$lang = $prev;
		}
	}

	/** A bolt beállított nyelve, a szűrőnk nélkül. */
	public static function site_locale() {
		$l = (string) get_option( 'WPLANG' );
		return $l ? $l : ( defined( 'WPLANG' ) && WPLANG ? WPLANG : 'en_US' );
	}

	/** Az utánvét „instructions” szövege a fizetési mód példányában él, ezért induláskor és nyelvváltáskor átírjuk. */
	public static function sync_gateways( $gateways = null ) {
		if ( ! $gateways ) {
			if ( ! function_exists( 'WC' ) || ! did_action( 'wc_payment_gateways_initialized' ) ) {
				return;
			}
			$gateways = WC()->payment_gateways();
		}
		foreach ( $gateways->payment_gateways as $gw ) {
			if ( 'cod' === $gw->id ) {
				$raw              = (string) $gw->get_option( 'instructions' );
				$gw->instructions = '' === $raw ? '' : bg_t( $raw, 'You pay the order total to the driver on delivery.' );
			}
		}
	}

	/* ---------- címek ---------- */

	/** Magyar útvonal → angol (/termek/szuz/ → /en/product/tenderloin/); az ismeretlen részek változatlanok. */
	public static function en_path( $path ) {
		$path = '/' . ltrim( $path, '/' );
		if ( preg_match( '#^/en(/|$)#', $path ) ) {
			return $path;
		}
		$s     = self::data( 'slugs' );
		$parts = explode( '/', ltrim( $path, '/' ) );
		if ( 'termek' === $parts[0] && isset( $parts[1] ) ) {
			$parts[1] = $s['products'][ $parts[1] ] ?? $parts[1];
		} elseif ( 'kategoria' === $parts[0] && isset( $parts[1] ) ) {
			$parts[1] = $s['categories'][ $parts[1] ] ?? $parts[1];
		}
		$parts[0] = $s['pages'][ $parts[0] ] ?? $parts[0];
		return '/en/' . implode( '/', $parts );
	}

	/** Angol útvonal → magyar. A magyar slugokat is elfogadja (/en/kosar/), azokat a hívó átirányítja. */
	public static function hu_path( $path ) {
		$path = preg_replace( '#^/en(?=/|$)#', '', '/' . ltrim( $path, '/' ) );
		if ( '' === $path || '/' === $path ) {
			return '/';
		}
		$s        = self::data( 'slugs' );
		$parts    = explode( '/', ltrim( $path, '/' ) );
		$pages    = array_flip( $s['pages'] );
		$parts[0] = $pages[ $parts[0] ] ?? $parts[0];
		if ( isset( $parts[1] ) && 'termek' === $parts[0] ) {
			$parts[1] = array_flip( $s['products'] )[ $parts[1] ] ?? $parts[1];
		} elseif ( isset( $parts[1] ) && 'kategoria' === $parts[0] ) {
			$parts[1] = array_flip( $s['categories'] )[ $parts[1] ] ?? $parts[1];
		}
		return '/' . implode( '/', $parts );
	}

	/** A kérés nyelvének felismerése a címből; az űrlapoknál és az admin-ajax hívásoknál a lang mezőből. */
	public static function detect() {
		if ( ! bg_en_enabled() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- csak összehasonlítjuk
		$path = (string) strtok( $uri, '?' );
		if ( preg_match( '#^/en(/|$)#', $path ) ) {
			self::$hu_path = self::hu_path( $path );
		} elseif ( ! preg_match( '#/wp-admin/admin-(ajax|post)\.php$#', $path ) || ! isset( $_REQUEST['lang'] ) || 'en' !== $_REQUEST['lang'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		self::$lang       = 'en';
		self::$request_en = true;
	}
}

/** Be van-e kapcsolva az angol webshop. */
function bg_en_enabled() {
	return 'no' !== get_option( 'bg_en_enabled', 'yes' );
}

function bg_lang() {
	return BG_I18n::lang();
}

function bg_is_en() {
	return 'en' === BG_I18n::lang();
}

/**
 * Egy magyar szöveg a mostani nyelven.
 *
 * @param string      $hu       A magyar szöveg.
 * @param string|null $fallback Angol szöveg arra az esetre, ha nincs meg a szótárban (pl. az admin átírta); különben magyarul marad.
 */
function bg_t( $hu, $fallback = null ) {
	if ( ! bg_is_en() || ! is_string( $hu ) || '' === $hu ) {
		return $hu;
	}
	return BG_I18n::dict()[ trim( $hu ) ] ?? ( $fallback ?? $hu );
}

/** Van-e angol megfelelője (az admin fordítási listájához). */
function bg_t_has( $hu ) {
	return isset( BG_I18n::dict()[ trim( (string) $hu ) ] );
}

/** A rendelés nyelve. */
function bg_order_lang( $order ) {
	return $order instanceof WC_Abstract_Order && 'en' === $order->get_meta( '_bg_lang' ) ? 'en' : 'hu';
}

/** Magyar cím angol nyelvű kérésben is. */
function bg_hu_url( $path ) {
	return BG_I18n::in( 'hu', function () use ( $path ) {
		return home_url( $path );
	} );
}

/* ---------- szabály szerint fordítható adatok (kiszerelés, összetevők, idők) ---------- */

/** 'kb. 1,3 kg' → 'approx. 1.3 kg', '5 pár (500 g)' → '5 pairs (500 g)'. */
function bg_en_pack( $hu ) {
	$hu = trim( (string) $hu );
	if ( '' === $hu || ! bg_is_en() ) {
		return $hu;
	}
	if ( bg_t_has( $hu ) ) {
		return bg_t( $hu );
	}
	$s = preg_replace( '/(\d),(\d)/', '$1.$2', $hu );
	$s = preg_replace( '/\bkb\.\s*/u', 'approx. ', $s );
	$s = preg_replace_callback( '/(\d+(?:\.\d+)?)\s*dkg\b/u', function ( $m ) {
		return ( (float) $m[1] * 10 ) . ' g';
	}, $s );
	return preg_replace_callback( '/(\d+)\s*(db|pár|csomag|szelet|doboz)(?![\p{L}])/u', function ( $m ) {
		$w = array( 'db' => 'pc', 'pár' => 'pair', 'csomag' => 'pack', 'szelet' => 'slice', 'doboz' => 'tub' );
		return $m[1] . ' ' . $w[ $m[2] ] . ( '1' === $m[1] ? '' : 's' );
	}, $s );
}

/** '20 nap (szeletelve)' → '20 days (sliced)', '4–6 hónap' → '4–6 months'. */
function bg_en_duration( $hu ) {
	if ( ! bg_is_en() || bg_t_has( $hu ) ) {
		return bg_t( $hu );
	}
	$s = preg_replace_callback( '/([\d–-]+)\s*(nap|hónap|hét|óra|év)(?![\p{L}])/u', function ( $m ) {
		$w = array( 'nap' => 'day', 'hónap' => 'month', 'hét' => 'week', 'óra' => 'hour', 'év' => 'year' );
		return $m[1] . ' ' . $w[ $m[2] ] . ( '1' === $m[1] ? '' : 's' );
	}, (string) $hu );
	return str_replace( '(szeletelve)', '(sliced)', $s );
}

/**
 * Összetevők vagy allergének: egészben a szótárból, különben elemenként. Ha egyetlen elem fordítása is hiányzik,
 * az egész lista magyarul marad, hogy félig fordított összetevőlista soha ne jelenjen meg.
 */
function bg_en_list( $hu ) {
	$hu = trim( (string) $hu );
	if ( '' === $hu || ! bg_is_en() || bg_t_has( $hu ) ) {
		return bg_t( $hu );
	}
	$map = BG_I18n::data( 'ingredients' ) + array_change_key_case( BG_I18n::dict() );
	$out = array();
	foreach ( preg_split( '/\.\s+|\.$/u', $hu, -1, PREG_SPLIT_NO_EMPTY ) as $sentence ) {
		$items = array();
		foreach ( preg_split( '/,\s+/u', trim( $sentence ) ) as $item ) {
			if ( ! preg_match( '/^(.*?)((?:\s+\d+(?:[.,]\d+)?\s*%)?)$/u', $item, $m ) ) {
				return $hu;
			}
			$en = $map[ mb_strtolower( $m[1] ) ] ?? null;
			if ( null === $en ) {
				return $hu;
			}
			$items[] = $en . str_replace( ',', '.', $m[2] );
		}
		$line  = implode( ', ', $items );
		$out[] = mb_strtoupper( mb_substr( $line, 0, 1 ) ) . mb_substr( $line, 1 );
	}
	return implode( '. ', $out );
}

/** Egy termék kötelező választásának kérdése és a rendelésben tárolt magyar értékek angolul. */
function bg_en_item_value( $value ) {
	$v = wp_strip_all_tags( (string) $value );
	if ( ! bg_is_en() || bg_t_has( $v ) ) {
		return bg_t( $v );
	}
	if ( preg_match( '/^([\d ]+) g × ([\d ]+) Ft\/kg$/u', $v ) ) { // mért súly
		return preg_replace( '/(?<=\d) (?=\d)/', ',', $v );
	}
	return bg_en_pack( $v );
}

/* ---------- a kérés nyelve ---------- */

BG_I18n::detect();

$bg_en_locale = function ( $locale ) {
	return BG_I18n::$request_en ? 'en_US' : $locale;
};
// 5: a WordPress nyelvváltója (levélküldés közben) később fut, így az győz
add_filter( 'locale', $bg_en_locale, 5 );
add_filter( 'determine_locale', $bg_en_locale, 5 );
add_filter( 'language_attributes', function ( $out ) {
	return bg_is_en() ? preg_replace( '/lang="[^"]*"/', 'lang="en"', $out ) : $out;
} );

/* Bejövő cím: a WordPress a magyar útvonalat kapja, minden más (átirányítás, napló) az eredetit látja. */
add_filter( 'do_parse_request', function ( $do ) {
	if ( BG_I18n::$hu_path && $do ) {
		$uri                          = (string) $_SERVER['REQUEST_URI']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$q                            = strpos( $uri, '?' );
		$GLOBALS['bg_en_request_uri'] = $uri;
		unset( $_SERVER['PATH_INFO'] ); // van szerver, amelyik ebbe is beírja a címet, és a WordPress előbb ezt nézi
		$_SERVER['REQUEST_URI']       = BG_I18n::$hu_path . ( false === $q ? '' : substr( $uri, $q ) );
	}
	return $do;
}, 1 );
add_action( 'parse_request', function () {
	if ( isset( $GLOBALS['bg_en_request_uri'] ) ) {
		$_SERVER['REQUEST_URI'] = $GLOBALS['bg_en_request_uri'];
		unset( $GLOBALS['bg_en_request_uri'] );
	}
}, 0 );

add_action( 'template_redirect', function () {
	if ( ! BG_I18n::$request_en || ! BG_I18n::$hu_path ) {
		return;
	}
	remove_action( 'template_redirect', 'redirect_canonical' ); // a magyar címre vinne
	if ( is_404() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	// Magyar slug az /en/ alatt vagy hiányzó záró perjel: a helyes angol címre.
	$uri  = (string) $_SERVER['REQUEST_URI']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = (string) strtok( $uri, '?' );
	$want = trailingslashit( BG_I18n::en_path( BG_I18n::$hu_path ) );
	if ( rawurldecode( $path ) !== rawurldecode( $want ) ) {
		$q = strpos( $uri, '?' );
		wp_safe_redirect( $want . ( false === $q ? '' : substr( $uri, $q ) ), 301, 'Bio-Goods' );
		exit;
	}
}, 2 );

/* Kimenő címek. */
add_filter( 'home_url', function ( $url, $path ) {
	if ( ! bg_is_en() || ! is_string( $path ) || '' === $path ) {
		return $url;
	}
	$full  = '/' . ltrim( $path, '/' ); // a WordPress is így fűzi a kezdőcímhez
	$clean = (string) strtok( $full, '?#' );
	if ( ! str_ends_with( $url, $full ) || preg_match( '#^/(en(/|$)|wp-|index\.php)|\.[a-z0-9]{2,5}$#i', $clean ) ) {
		return $url;
	}
	return substr( $url, 0, -strlen( $full ) ) . BG_I18n::en_path( $clean ) . substr( $full, strlen( $clean ) );
}, 10, 2 );

/** A mostani oldal címe mindkét nyelven (nyelvváltó, hreflang). */
function bg_alt_urls() {
	if ( ! bg_en_enabled() ) {
		return array();
	}
	$path = BG_I18n::$hu_path ? BG_I18n::$hu_path : (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( is_404() ) {
		$path = '/';
	}
	$path = '/' . ltrim( $path, '/' );
	$urls = array(
		'hu' => esc_url_raw( bg_hu_url( $path ) ),
		'en' => esc_url_raw( BG_I18n::in( 'en', function () use ( $path ) {
			return home_url( $path );
		} ) ),
	);
	// A köszönőoldal és a rendelés újrafizetése csak a kulccsal nyílik meg.
	if ( isset( $_GET['key'] ) && function_exists( 'is_checkout' ) && is_checkout() ) { // phpcs:ignore WordPress.Security.NonceVerification
		$urls = array_map( function ( $u ) {
			return add_query_arg( array_filter( array( 'key' => sanitize_text_field( wp_unslash( $_GET['key'] ) ), 'pay_for_order' => isset( $_GET['pay_for_order'] ) ? 'true' : '' ) ), $u ); // phpcs:ignore WordPress.Security.NonceVerification
		}, $urls );
	}
	return $urls;
}

/* ---------- WordPress-tartalom ---------- */

add_filter( 'option_blogdescription', 'bg_t' );
add_filter( 'option_date_format', function ( $v ) {
	return bg_is_en() ? 'j F Y' : $v;
} );
add_filter( 'option_time_format', function ( $v ) {
	return bg_is_en() ? 'H:i' : $v;
} );

$bg_en_title = function ( $title, $post = 0 ) {
	if ( ! bg_is_en() || ! $post ) {
		return $title;
	}
	$post = get_post( $post );
	if ( ! $post ) {
		return $title;
	}
	if ( 'page' === $post->post_type ) {
		return BG_I18n::data( 'slugs' )['titles'][ $post->post_name ] ?? bg_t( $title );
	}
	return 'product' === $post->post_type ? bg_t( $title ) : $title;
};
add_filter( 'single_post_title', $bg_en_title, 10, 2 );
add_filter( 'the_title', function ( $title, $id = 0 ) use ( $bg_en_title ) {
	return bg_is_en() && 'product' !== get_post_type( $id ) ? $bg_en_title( $title, $id ) : $title; // a termékneveket a bővítmény több helyen magyarul vizsgálja
}, 10, 2 );

/** Egy jogi oldal angol szövege (data/legal/en), vagy ''. */
function bg_legal_en( $slug ) {
	$file = BG_CORE_DIR . '/data/legal/en/' . ( 'elallas' === $slug ? 'elallas-bevezeto' : sanitize_key( $slug ) ) . '.html';
	if ( ! isset( BG_LEGAL_PAGES[ $slug ] ) || ! is_readable( $file ) ) {
		return '';
	}
	// A saját oldalakra mutató magyar hivatkozások angolra, kivéve a hiteles magyar szövegét (data-lang-keep).
	$html = preg_replace_callback( '#<a href="(/[^"]*)"([^>]*)>#', function ( $m ) {
		$keep = false !== strpos( $m[2], 'data-lang-keep' );
		return '<a href="' . esc_url( $keep ? bg_hu_url( $m[1] ) : home_url( $m[1] ) ) . '"' . str_replace( ' data-lang-keep', '', $m[2] ) . '>';
	}, (string) file_get_contents( $file ) );
	return '<div class="bg-legal' . ( 'elallas' === $slug ? ' bg-withdraw' : '' ) . '">' . "\n" . $html . ( 'elallas' === $slug ? "\n[bg_elallas]" : '' ) . "\n</div>";
}
add_filter( 'the_content', function ( $content ) {
	$post = get_post();
	if ( ! bg_is_en() || ! $post || 'page' !== $post->post_type ) {
		return $content;
	}
	return bg_legal_en( $post->post_name ) ?: $content;
}, 1 );

/* A pénztárban kinyitható ÁSZF is angolul. */
add_action( 'wp', function () {
	if ( bg_is_en() && has_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content' ) ) {
		remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );
		add_action( 'woocommerce_checkout_terms_and_conditions', function () {
			echo '<div class="woocommerce-terms-and-conditions" style="display: none; max-height: 200px; overflow: auto;">' . wp_kses_post( bg_legal_en( 'aszf' ) ) . '</div>';
		}, 30 );
	}
} );
add_action( 'wc_payment_gateways_initialized', array( 'BG_I18n', 'sync_gateways' ) );

/* ---------- WooCommerce: termékek, kosár ---------- */

add_filter( 'get_term', function ( $term, $taxonomy ) {
	if ( bg_is_en() && 'product_cat' === $taxonomy && $term instanceof WP_Term ) {
		$term->name        = bg_t( $term->name );
		$term->description = bg_t( $term->description );
	}
	return $term;
}, 10, 2 );

add_filter( 'woocommerce_product_get_name', 'bg_t' );
add_filter( 'woocommerce_product_get_description', function ( $v ) {
	return bg_t( $v, '' );
} );
add_filter( 'woocommerce_product_get_short_description', function ( $v, $p ) {
	if ( ! bg_is_en() ) {
		return $v;
	}
	$unit = bg_cw_unit( $p->get_id() );
	return implode( ' · ', array_filter( array( bg_en_pack( get_post_meta( $p->get_id(), '_bg_pack', true ) ), $unit ? BG_Delivery::ft( $unit ) . '/kg' : '' ) ) );
}, 10, 2 );

add_filter( 'wc_get_price_thousand_separator', function ( $v ) {
	return bg_is_en() ? ',' : $v;
} );
add_filter( 'wc_get_price_decimal_separator', function ( $v ) {
	return bg_is_en() ? '.' : $v;
} );

add_filter( 'woocommerce_cart_shipping_method_full_label', function ( $label, $method ) {
	return bg_is_en() ? str_replace( $method->get_label(), bg_t( $method->get_label() ), $label ) : $label;
}, 10, 2 );
add_filter( 'woocommerce_order_shipping_method', 'bg_t' );

/* Magyar cím angol oldalon és levélben: keresztnév elöl. */
add_filter( 'woocommerce_localisation_address_formats', function ( $formats ) {
	if ( bg_is_en() && isset( $formats['HU'] ) ) {
		$formats['HU'] = str_replace( '{last_name} {first_name}', '{first_name} {last_name}', $formats['HU'] );
	}
	return $formats;
} );

/* Fizetési módok: a nevet és a leírást az iroda átírhatja, ilyenkor az itteni angol szöveg marad. */
function bg_en_gateway( $id, $field ) {
	$en = array(
		'cod'          => array( 'title' => 'Pay the driver (cash)', 'description' => 'You pay the order total to the driver on delivery.' ),
		'bg_onsite'    => array( 'title' => 'Pay on collection in Gesztely', 'description' => 'You pay when you collect your order: in cash, by bank card or by gift card.' ),
		'bg_simplepay' => array( 'title' => 'Online bank card payment (SimplePay)', 'description' => 'After placing the order you pay by bank card on SimplePay\'s secure payment page. We never receive your card details.' ),
	);
	return $en[ $id ][ $field ] ?? null;
}
add_filter( 'woocommerce_gateway_title', function ( $title, $id ) {
	return bg_t( $title, bg_en_gateway( $id, 'title' ) );
}, 1, 2 );
add_filter( 'woocommerce_gateway_description', function ( $desc, $id ) {
	return bg_t( $desc, bg_en_gateway( $id, 'description' ) );
}, 1, 2 );

/* ---------- rendelés: a tárolt adat magyar, a megjelenítés a vásárló nyelvén ---------- */

add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	if ( BG_I18n::$request_en ) {
		$order->update_meta_data( '_bg_lang', 'en' );
	}
}, 5 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( bg_is_en() && ! empty( $values['data'] ) ) {
		$item->set_name( $values['data']->get_name( 'edit' ) );
	}
}, 5, 3 );
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! bg_is_en() || ! $order instanceof WC_Order || ! isset( $order->get_changes()['payment_method_title'] ) ) {
		return;
	}
	$gw = WC()->payment_gateways()->payment_gateways()[ $order->get_payment_method( 'edit' ) ] ?? null;
	if ( $gw && $gw->title ) {
		$order->set_payment_method_title( $gw->title );
	}
} );
add_filter( 'woocommerce_order_get_payment_method_title', function ( $title, $order ) {
	return bg_t( $title, bg_en_gateway( $order->get_payment_method(), 'title' ) );
}, 10, 2 );
add_filter( 'woocommerce_order_item_name', function ( $html, $item ) {
	if ( ! bg_is_en() || ! $item instanceof WC_Order_Item ) {
		return $html;
	}
	$hu = $item->get_name();
	return str_replace( array( $hu, esc_html( $hu ) ), bg_t( $hu ), $html );
}, 10, 2 );
add_filter( 'woocommerce_order_item_get_formatted_meta_data', function ( $meta ) {
	if ( bg_is_en() ) {
		foreach ( $meta as $m ) {
			$m->display_key   = bg_t( $m->display_key );
			$m->display_value = wpautop( make_clickable( esc_html( bg_en_item_value( $m->display_value ) ) ) );
		}
	}
	return $meta;
} );

/* A WooCommerce saját megjegyzései a rendelésben (az iroda olvassa) angol vásárlásnál is magyarul. */
add_filter( 'woocommerce_new_order_note_data', function ( $data ) {
	if ( ! bg_is_en() || ! preg_match( '/^(.*?)Order status changed from (.+) to (.+)\.$/s', $data['comment_content'], $m ) ) {
		return $data;
	}
	$en = wc_get_order_statuses();
	BG_I18n::push( 'hu' );
	$hu   = wc_get_order_statuses();
	$from = array_search( $m[2], $en, true );
	$to   = array_search( $m[3], $en, true );
	if ( $from && $to ) {
		/* translators: 1: régi állapot 2: új állapot */
		$data['comment_content'] = $m[1] . sprintf( __( 'Order status changed from %1$s to %2$s.', 'woocommerce' ), $hu[ $from ], $hu[ $to ] ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- a WooCommerce saját fordítása
	}
	BG_I18n::pop();
	return $data;
} );

/* Admin: látszódjon, ha a vásárló angolul rendelt. */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	if ( 'en' === bg_order_lang( $order ) ) {
		echo '<p><strong>Nyelv:</strong> angol. A vásárló az angol webshopban rendelt, a leveleit angolul kapja.</p>';
	}
} );
add_action( 'woocommerce_email_order_meta', function ( $order, $sent_to_admin, $plain_text ) {
	if ( ! $sent_to_admin || 'en' !== bg_order_lang( $order ) ) {
		return;
	}
	$msg = 'A vásárló az angol webshopban rendelt. Ha felhívod, készülj angol beszélgetésre.';
	echo $plain_text ? "\n" . esc_html( $msg ) . "\n" : '<p><strong>' . esc_html( $msg ) . '</strong></p>';
}, 4, 3 );

/* ---------- levelek ---------- */

/*
 * Minden WooCommerce-levél a címzett nyelvén készül: az irodáé magyarul, a vásárlóé a rendelés nyelvén.
 * A WooCommerce a nyelvváltást a rendelés beállítása előtt kéri, ezért előbb a bolt nyelvére váltunk, és a címzett
 * lekérésekor (ekkor már ismert a rendelés) térünk át a vásárlóéra.
 */
/** Egy éppen készülő levél állapota: a hívó nyelve, és hány nyelvváltást kell a végén visszavonni. */
function bg_email_state( WC_Email $email, $set = null ) {
	static $states = null;
	$states = $states ?? new WeakMap();
	if ( null !== $set ) {
		$states[ $email ] = $set;
	}
	return $states[ $email ] ?? array( 'outer' => 'hu', 'frames' => 0 );
}

add_filter( 'woocommerce_allow_switching_email_locale', function ( $allow, $email ) {
	static $hooked = array();
	bg_email_state( $email, array( 'outer' => bg_lang(), 'frames' => 1 ) );
	BG_I18n::push( 'hu' );
	if ( empty( $hooked[ $email->id ] ) ) {
		$hooked[ $email->id ] = true;
		// A visszatérítés levele küldés közben kap új azonosítót, ha részleges.
		$ids = 'customer_refunded_order' === $email->id ? array( $email->id, 'customer_partially_refunded_order' ) : array( $email->id );
		foreach ( $ids as $id ) {
			if ( ! has_filter( 'woocommerce_email_recipient_' . $id, 'bg_email_set_lang' ) ) {
				add_filter( 'woocommerce_email_recipient_' . $id, 'bg_email_set_lang', 1, 3 );
			}
		}
	}
	return false;
}, 10, 2 );

function bg_email_set_lang( $recipient, $object = null, $email = null ) {
	$state = $email instanceof WC_Email ? bg_email_state( $email ) : array( 'frames' => 0 );
	if ( 1 !== $state['frames'] || ! $email->is_customer_email() ) {
		return $recipient;
	}
	// Fióknál (új fiók, jelszó) nincs rendelés: az a nyelv, amelyiken a vásárló a kérést küldte.
	$lang = $object instanceof WC_Abstract_Order ? bg_order_lang( $object instanceof WC_Order_Refund ? wc_get_order( $object->get_parent_id() ) : $object ) : $state['outer'];
	if ( 'en' === $lang ) {
		BG_I18n::push( 'en' );
		$state['frames'] = 2;
		bg_email_state( $email, $state );
		if ( isset( $email->placeholders['{order_date}'] ) && $object instanceof WC_Order ) {
			$email->placeholders['{order_date}'] = wc_format_datetime( $object->get_date_created() );
		}
	}
	return $recipient;
}

add_filter( 'woocommerce_allow_restoring_email_locale', function ( $allow, $email ) {
	for ( $i = bg_email_state( $email )['frames']; $i > 0; $i-- ) {
		BG_I18n::pop();
	}
	bg_email_state( $email, array( 'outer' => 'hu', 'frames' => 0 ) );
	return false;
}, 10, 2 );

/* Tárgy, fejléc, zárómondat: a beállított szöveg fordítása; ha nincs beállítva, a WooCommerce alapszövege a levél nyelvén. */
add_filter( 'woocommerce_email_get_option', function ( $value, $email, $old, $key ) {
	if ( ! in_array( $key, array( 'subject', 'heading', 'additional_content', 'subject_partial', 'heading_partial', 'subject_full', 'heading_full', 'subject_paid', 'heading_paid' ), true ) ) {
		return $value;
	}
	$saved = get_option( $email->get_option_key(), array() );
	$saved = is_array( $saved ) && isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
	if ( 'additional_content' === $key ) {
		$default = $email->get_default_additional_content();
		return '' === $saved && '' !== (string) $value ? $default : ( bg_is_en() ? bg_t( $value, $default ) : $value );
	}
	return bg_is_en() && '' !== $saved ? bg_t( $saved, '' ) : $value;
}, 10, 4 );
add_filter( 'woocommerce_email_footer_text', 'bg_t', 1 );

/* A készletjelzés az irodának szól. */
foreach ( array( 'woocommerce_low_stock', 'woocommerce_no_stock', 'woocommerce_product_on_backorder' ) as $bg_hook ) {
	add_action( $bg_hook, function () {
		BG_I18n::push( 'hu' );
	}, 0 );
	add_action( $bg_hook, array( 'BG_I18n', 'pop' ), 9999 );
}

/* ---------- keresők ---------- */

/* A termékoldal hozzászólás-hírcsatornájának címe magyar lenne, és nincs is hozzászólás. */
if ( BG_I18n::$request_en ) {
	add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false' );
}

add_action( 'wp_head', function () {
	if ( is_404() || is_search() || ( function_exists( 'is_checkout' ) && ( is_checkout() || is_account_page() ) ) || is_page( 'kosar' ) ) {
		return;
	}
	foreach ( bg_alt_urls() as $lang => $url ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( $url ) . '">' . "\n";
		if ( 'hu' === $lang ) {
			echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $url ) . '">' . "\n";
		}
	}
}, 4 );

/** Az angol oldalak a saját oldaltérképükben: /wp-sitemap-en-1.xml. */
add_action( 'init', function () {
	if ( ! bg_en_enabled() || ! class_exists( 'WP_Sitemaps_Provider' ) || ! function_exists( 'wp_register_sitemap_provider' ) ) {
		return;
	}
	require_once BG_CORE_DIR . '/includes/sitemap-en.php';
	wp_register_sitemap_provider( 'en', new BG_Sitemap_En() );
}, 20 );
