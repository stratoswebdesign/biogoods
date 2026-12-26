<?php
/**
 * Személyes átvétel Gesztelyen (Petra, 2026-11-26):
 *  - 3715 Gesztely, Aradi u. 22.; hétfőtől csütörtökig 7:00–15:00, pénteken 7:00–13:00
 *  - a leadást követő naptól, nyitástól vehető át; nincs minimum; nem kell előre jelezni
 *  - helyben fizetés: készpénz, bármilyen bankkártya, ajándékkártya
 *
 * Elemei: „Személyes átvétel Gesztelyen” szállítási mód, „Fizetés átvételkor Gesztelyen” fizetési mód
 * (csak átvételnél; a „Fizetés a sofőrnél” csak házhozszállításnál), a pénztárban nincs járatnap és
 * minimum, a rendelésben `_bg_pickup` és `_bg_pickup_from` (az első átvételi nap).
 * Az átvételes rendelés nem kerül járatlistára; a Mai nap külön mutatja.
 */

defined( 'ABSPATH' ) || exit;

const BG_PICKUP_DB = '0.5.0';

function bg_pickup_info() {
	return array(
		'name'  => bg_t( 'Személyes átvétel Gesztelyen' ),
		'addr'  => '3715 Gesztely, Aradi u. 22.',
		'hours' => bg_t( 'hétfőtől csütörtökig 7:00–15:00, pénteken 7:00–13:00' ),
		'pay'   => bg_t( 'készpénzzel, bankkártyával vagy ajándékkártyával' ),
	);
}

/**
 * Zárva tartott napok (Y-m-d). Alapérték: az ünnepi zárva tartás (Petra, 2026-12-02: dec. 24–27. és jan. 1–3.).
 * A `bg_pickup_closed` opcióval felülírható (admin: Kiszállítási területek → Szünnapok). A házhozszállításra is
 * érvényes: szünnapon nincs heti járat.
 */
function bg_pickup_closed_days() {
	$opt = get_option( 'bg_pickup_closed' );
	if ( is_array( $opt ) ) {
		return $opt;
	}
	return array( '2026-12-24', '2026-12-25', '2026-12-26', '2026-12-27', '2027-01-01', '2027-01-02', '2027-01-03' );
}

/** Az első nap, amikor az adott pillanatban leadott rendelés átvehető: a következő nyitvatartási nap. */
function bg_pickup_from_date( ?DateTimeImmutable $placed = null ) {
	$placed = $placed ?: BG_Delivery::now();
	$day    = $placed->setTime( 0, 0 );
	$closed = array_flip( bg_pickup_closed_days() );
	for ( $i = 1; $i <= 30; $i++ ) {
		$d   = $day->modify( "+{$i} day" );
		$dow = (int) $d->format( 'N' ); // 1 = hétfő … 7 = vasárnap
		if ( $dow <= 5 && ! isset( $closed[ $d->format( 'Y-m-d' ) ] ) ) {
			return $d->format( 'Y-m-d' );
		}
	}
	return $day->modify( '+1 day' )->format( 'Y-m-d' );
}

/** 'december 10., csütörtöktől' – a hétköznap ragozva. */
function bg_pickup_from_label( $ymd ) {
	$d   = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, new DateTimeZone( 'Europe/Budapest' ) );
	if ( bg_is_en() ) {
		return 'from ' . BG_Delivery::date_label( $ymd );
	}
	$abl = array( 1 => 'hétfőtől', 'keddtől', 'szerdától', 'csütörtöktől', 'péntektől', 'szombattól', 'vasárnaptól' );
	$mon = array( '', 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december' );
	return $mon[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'j' ) . '., ' . $abl[ (int) $d->format( 'N' ) ];
}

/* ---------- szállítási mód ---------- */

add_action( 'woocommerce_shipping_init', function () {
	if ( class_exists( 'BG_Pickup_Method' ) ) {
		return;
	}
	class BG_Pickup_Method extends WC_Shipping_Method {
		public function __construct( $instance_id = 0 ) {
			$this->id                 = 'bg_pickup';
			$this->instance_id        = absint( $instance_id );
			$this->method_title       = 'Bio-Goods személyes átvétel';
			$this->method_description = 'Átvétel Gesztelyen (Aradi u. 22.), a leadást követő nyitvatartási naptól. Nincs minimum.';
			$this->supports           = array( 'shipping-zones', 'instance-settings' );
			$this->title              = 'Személyes átvétel Gesztelyen (ingyenes)';
			$this->enabled            = 'yes';
		}
		public function calculate_shipping( $package = array() ) {
			$this->add_rate(
				array(
					'id'    => $this->get_rate_id(),
					'label' => $this->title,
					'cost'  => 0,
				)
			);
		}
	}
} );

add_filter( 'woocommerce_shipping_methods', function ( $methods ) {
	$methods['bg_pickup'] = 'BG_Pickup_Method';
	return $methods;
} );

/** A zóna, amelyben a Bio-Goods kiszállítás fut (alapból: „Magyarország”). */
function bg_pickup_zone() {
	foreach ( WC_Shipping_Zones::get_zones() as $z ) {
		$zone = new WC_Shipping_Zone( $z['id'] );
		foreach ( $zone->get_shipping_methods() as $m ) {
			if ( 'bg_delivery' === $m->id ) {
				return $zone;
			}
		}
	}
	return null;
}

/** Felveszi az átvételt a zónába (a házhozszállítás után), ha még nincs benne. */
function bg_pickup_ensure_method() {
	$zone = bg_pickup_zone();
	if ( ! $zone ) {
		return false;
	}
	foreach ( $zone->get_shipping_methods() as $m ) {
		if ( 'bg_pickup' === $m->id ) {
			return true;
		}
	}
	$zone->add_shipping_method( 'bg_pickup' );
	return true;
}

/** A pénztárban választható díjtétel azonosítója (bg_pickup:<példány>), vagy ''. */
function bg_rate_id( $method_id ) {
	$zone = bg_pickup_zone();
	if ( $zone ) {
		foreach ( $zone->get_shipping_methods( true ) as $m ) {
			if ( $method_id === $m->id ) {
				return $method_id . ':' . $m->get_instance_id();
			}
		}
	}
	return '';
}

/* Frissítés után (a telepítő „Frissítés” gombja admin oldalra tér vissza): a szállítási mód felvétele egyszer. */
add_action( 'admin_init', function () {
	if ( version_compare( (string) get_option( 'bg_core_db', '0' ), BG_PICKUP_DB, '>=' ) || ! class_exists( 'WC_Shipping_Zones' ) ) {
		return;
	}
	if ( bg_pickup_ensure_method() ) {
		update_option( 'bg_core_db', BG_PICKUP_DB );
	}
} );

/* ---------- melyik mód van kiválasztva ---------- */

/** Átvétel van-e kiválasztva a mostani pénztárkérésben (POST), különben a munkamenet szerint. */
function bg_is_pickup_checkout() {
	// phpcs:disable WordPress.Security.NonceVerification -- csak olvasás, a WooCommerce ellenőrzi a nonce-ot
	if ( isset( $_POST['shipping_method'] ) ) {
		foreach ( (array) wp_unslash( $_POST['shipping_method'] ) as $m ) {
			if ( 0 === strpos( (string) $m, 'bg_pickup' ) ) {
				return true;
			}
		}
		return false;
	}
	// phpcs:enable
	if ( function_exists( 'WC' ) && WC()->session ) {
		foreach ( (array) WC()->session->get( 'chosen_shipping_methods', array() ) as $m ) {
			if ( 0 === strpos( (string) $m, 'bg_pickup' ) ) {
				return true;
			}
		}
	}
	return false;
}

function bg_order_is_pickup( $order ) {
	return $order instanceof WC_Order && ( 'yes' === $order->get_meta( '_bg_pickup' ) || $order->has_shipping_method( 'bg_pickup' ) );
}

/** A kosárból érkező választás (kosár oldal „Személyes átvétellel Gesztelyen” gombja) a munkamenetbe. */
function bg_set_chosen_mode( $mode ) {
	if ( ! WC()->session ) {
		return;
	}
	$rate = bg_rate_id( 'pickup' === $mode ? 'bg_pickup' : 'bg_delivery' );
	if ( $rate ) {
		WC()->session->set( 'chosen_shipping_methods', array( $rate ) );
	}
}

/* A pénztár címe ?atvetel=gesztely paraméterrel is előválasztja az átvételt. */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() && isset( $_GET['atvetel'] ) && 'gesztely' === $_GET['atvetel'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		bg_set_chosen_mode( 'pickup' );
	}
} );

/* ---------- pénztár ---------- */

/* Átvételnél: a település szabad szöveg (számlázási cím bárhol lehet), nincs kiszállítási nap. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	if ( ! bg_is_pickup_checkout() ) {
		return $fields;
	}
	if ( isset( $fields['billing']['billing_city'] ) ) {
		$c = $fields['billing']['billing_city'];
		unset( $c['options'] );
		$c['type']                      = 'text';
		$c['default']                   = '';
		$c['class']                     = array( 'form-row-wide', 'bg-town' );
		$fields['billing']['billing_city'] = $c;
	}
	if ( isset( $fields['order']['bg_day'] ) ) {
		$fields['order']['bg_day']['required'] = false;
	}
	return $fields;
}, 20 );

/* Az átvétel díjtétele alatt: cím, nyitvatartás, első átvételi nap, helyben fizetés. */
add_action( 'woocommerce_after_shipping_rate', function ( $method ) {
	if ( 'bg_pickup' !== $method->get_method_id() ) {
		return;
	}
	$i = bg_pickup_info();
	echo '<small class="bg-pickup-note" style="display:block;margin:4px 0 0 24px;line-height:1.45">'
		. esc_html( $i['addr'] ) . '<br>'
		. esc_html( bg_t( 'Átvehető' ) ) . ' ' . esc_html( bg_pickup_from_label( bg_pickup_from_date() ) ) . '. ' . esc_html( bg_t( 'Nyitvatartás:' ) ) . ' ' . esc_html( $i['hours'] ) . '.<br>'
		. esc_html( sprintf( bg_t( 'Nincs minimum, előre jelezni nem kell. Helyben %s is fizethetsz.' ), $i['pay'] ) )
		. '</small>';
} );

/* ---------- fizetés átvételkor ---------- */

add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return $gateways;
	}
	if ( ! class_exists( 'BG_Gateway_Onsite' ) ) {
		class BG_Gateway_Onsite extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'bg_onsite';
				$this->has_fields         = false;
				$this->method_title       = 'Fizetés átvételkor (Gesztely)';
				$this->method_description = 'Személyes átvételnél: készpénz, bankkártya vagy ajándékkártya a gesztelyi átvételkor. Csak a „Személyes átvétel Gesztelyen” szállítási móddal választható.';
				$this->init_form_fields();
				$this->init_settings();
				$this->title        = $this->get_option( 'title' );
				$this->description  = $this->get_option( 'description' );
				$this->enabled      = $this->get_option( 'enabled' );
				add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			}
			public function init_form_fields() {
				$this->form_fields = array(
					'enabled'     => array(
						'title'   => 'Bekapcsolva',
						'type'    => 'checkbox',
						'label'   => 'Fizetés átvételkor',
						'default' => 'yes',
					),
					'title'       => array(
						'title'   => 'Név a pénztárban',
						'type'    => 'text',
						'default' => 'Fizetés átvételkor Gesztelyen',
					),
					'description' => array(
						'title'   => 'Leírás',
						'type'    => 'textarea',
						'default' => 'Átvételkor fizetsz, készpénzzel, bankkártyával vagy ajándékkártyával.',
					),
				);
			}
			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$order->update_status( 'processing', 'Fizetés átvételkor (Gesztely).' );
				WC()->cart->empty_cart();
				return array(
					'result'   => 'success',
					'redirect' => $this->get_return_url( $order ),
				);
			}
		}
	}
	$gateways[] = 'BG_Gateway_Onsite';
	return $gateways;
} );

/* Átvételnél nincs „Fizetés a sofőrnél”, házhozszállításnál nincs „Fizetés átvételkor”. */
add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $gateways;
	}
	if ( bg_is_pickup_checkout() ) {
		unset( $gateways['cod'] );
	} else {
		unset( $gateways['bg_onsite'] );
	}
	return $gateways;
} );

/* ---------- megjelenítés ---------- */

/** Egy sor a rendeléshez: 'Személyes átvétel Gesztelyen: december 10., csütörtöktől'. */
function bg_order_pickup_line( WC_Order $order ) {
	$from = (string) $order->get_meta( '_bg_pickup_from' );
	return bg_t( 'Személyes átvétel Gesztelyen' ) . ( $from ? ': ' . bg_pickup_from_label( $from ) : '' );
}
