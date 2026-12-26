<?php
/**
 * Kiszállítás: települések, járatok, rendelési határidő és minimum.
 *
 * Szabály (a mostani bgmangalica.hu szerint): kiszállítás a település járatnapján,
 * rendelés a kiszállítást megelőző napon déli 12 óráig. Egy település
 * rendelési minimuma minden járatnapján ugyanannyi (az admin mentéskor ellenőrzi). Szállítási díj nincs.
 *
 * Az adatok a data/towns.json-ból jönnek; a `bg_towns` opció (ha létezik) felülírja,
 * így az admin felületről is szerkeszthető lesz.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( '2' !== get_option( 'bg_towns_merged' ) ) {
		BG_Delivery::merge_new_towns();
	}
}, 5 );

/** Napok (Y-m-d), amikor nincs heti járat, de személyes átvétel van (admin: Kiszállítási területek → Járat nélküli napok). */
function bg_no_run_days() {
	$opt = get_option( 'bg_delivery_closed' );
	return is_array( $opt ) ? $opt : array();
}

/** Minden nap, amikor nincs heti járat: a szünnapok és a csak a kiszállítást érintő napok. */
function bg_delivery_closed_days() {
	$days = array_values( array_unique( array_merge( bg_pickup_closed_days(), bg_no_run_days() ) ) );
	sort( $days );
	return $days;
}

final class BG_Delivery {

	/** @var array|null */
	private static $data = null;

	public static function data() {
		if ( null === self::$data ) {
			$opt = get_option( 'bg_towns' );
			if ( is_array( $opt ) && ! empty( $opt['towns'] ) ) {
				self::$data = $opt;
			} else {
				$json       = file_get_contents( BG_CORE_DIR . '/data/towns.json' );
				self::$data = json_decode( $json, true );
			}
		}
		return self::$data;
	}

	/** A rendelhető (aktív) települések. A kikapcsolt (`off`) települések csak az adminban látszanak. */
	public static function towns() {
		return array_values( array_filter( self::data()['towns'], function ( $t ) {
			return empty( $t['off'] );
		} ) );
	}

	/** Minden település, a kikapcsoltakkal együtt (admin). */
	public static function all_towns() {
		return self::data()['towns'];
	}

	/**
	 * Egyszeri bővítés: ha a táblát már szerkesztették (bg_towns opció), a csomagban új, kikapcsolt
	 * települések (pl. Békéscsaba, a OneMin inaktív régiói) és területek bekerülnek, a meglévők változatlanok.
	 */
	public static function merge_new_towns() {
		$opt = get_option( 'bg_towns' );
		if ( '2' === get_option( 'bg_towns_merged' ) || ! is_array( $opt ) || empty( $opt['towns'] ) ) {
			update_option( 'bg_towns_merged', '2', false );
			return;
		}
		$pkg   = json_decode( (string) file_get_contents( BG_CORE_DIR . '/data/towns.json' ), true );
		$have  = wp_list_pluck( $opt['towns'], 'name' );
		$areas = wp_list_pluck( $opt['areas'], 'id' );
		foreach ( $pkg['areas'] as $a ) {
			if ( ! in_array( $a['id'], $areas, true ) ) {
				$opt['areas'][] = $a;
			}
		}
		foreach ( $pkg['towns'] as $t ) {
			if ( ! empty( $t['off'] ) && ! in_array( $t['name'], $have, true ) ) {
				$opt['towns'][] = $t;
			}
		}
		usort( $opt['towns'], function ( $a, $b ) {
			return strcoll( $a['name'], $b['name'] );
		} );
		update_option( 'bg_towns', $opt, false );
		update_option( 'bg_towns_merged', '2', false );
		self::$data = null;
	}

	/** A betöltött tábla eldobása (a bg_towns opció közvetlen módosítása után). */
	public static function reset() {
		self::$data = null;
	}

	public static function areas() {
		return self::data()['areas'];
	}

	public static function cutoff_hour() {
		return (int) ( self::data()['cutoffHour'] ?? 12 );
	}

	public static function town( $name ) {
		foreach ( self::towns() as $t ) {
			if ( $t['name'] === $name ) {
				return $t;
			}
		}
		return null;
	}

	/** Település irányítószám alapján (Budapest: '1' előtag). */
	public static function town_by_zip( $zip ) {
		$zip = preg_replace( '/\D/', '', (string) $zip );
		if ( '' === $zip ) {
			return null;
		}
		foreach ( self::towns() as $t ) {
			foreach ( $t['zips'] as $z ) {
				if ( $z === $zip || ( strlen( $z ) < 4 && 0 === strpos( $zip, $z ) ) ) {
					return $t;
				}
			}
		}
		return null;
	}

	private static function tz() {
		return new DateTimeZone( 'Europe/Budapest' );
	}

	public static function now() {
		return new DateTimeImmutable( 'now', self::tz() );
	}

	/**
	 * A járat az adott napon (Y-m-d), vagy null.
	 */
	public static function run_for_date( array $town, $ymd ) {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, self::tz() );
		if ( ! $day ) {
			return null;
		}
		$dow    = (int) $day->format( 'w' ); // 0 = vasárnap … 6 = szombat (mint a JS getDay)
		$closed = in_array( $ymd, bg_delivery_closed_days(), true ); // Szünnapon és járat nélküli napon csak a dátummal felvett egyszeri járat megy.
		foreach ( $town['runs'] as $run ) {
			if ( isset( $run['date'] ) ? $run['date'] === $ymd : ( ! $closed && isset( $run['day'] ) && (int) $run['day'] === $dow ) ) {
				return $run;
			}
		}
		return null;
	}

	/** A rendelési határidő az adott szállítási napra: előző nap 12:00. */
	public static function cutoff_for( $ymd ) {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, self::tz() );
		return $day->modify( '-1 day' )->setTime( self::cutoff_hour(), 0 );
	}

	/**
	 * A következő rendelhető járatok.
	 *
	 * @return array[] [ 'date' => 'Y-m-d', 'min' => int, 'cutoff' => DateTimeImmutable, 'once' => bool ]
	 */
	public static function next_deliveries( array $town, $count = 4, ?DateTimeImmutable $now = null ) {
		$now   = $now ?: self::now();
		$today = $now->setTime( 0, 0 );
		$out   = array();
		for ( $i = 1; $i <= 70 && count( $out ) < $count; $i++ ) {
			$day = $today->modify( "+{$i} day" );
			$ymd = $day->format( 'Y-m-d' );
			$run = self::run_for_date( $town, $ymd );
			if ( ! $run ) {
				continue;
			}
			$cutoff = self::cutoff_for( $ymd );
			if ( $now < $cutoff ) {
				$out[] = array(
					'date'   => $ymd,
					'min'    => (int) $run['min'],
					'cutoff' => $cutoff,
					'once'   => isset( $run['date'] ),
				);
			}
		}
		return $out;
	}

	/**
	 * Ellenőrzi a kiválasztott települést és napot. Hibaüzenetet ad vissza, vagy null-t.
	 */
	public static function validate( $town_name, $ymd, $subtotal, ?DateTimeImmutable $now = null ) {
		$town = self::town( $town_name );
		if ( ! $town ) {
			return bg_t( 'Erre a településre jelenleg nem szállítunk. Válassz a listából.' );
		}
		if ( ! $ymd || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
			return bg_t( 'Válassz kiszállítási napot.' );
		}
		$run = self::run_for_date( $town, $ymd );
		if ( ! $run ) {
			return bg_t( 'Ezen a napon nincs járat a településedre. Válassz másik napot.' );
		}
		$now = $now ?: self::now();
		if ( $now >= self::cutoff_for( $ymd ) ) {
			return bg_t( 'Erre a napra már lejárt a rendelési határidő (előző nap 12:00). Válassz egy későbbi napot.' );
		}
		if ( $subtotal < (int) $run['min'] ) {
			/* translators: %s: minimum összeg */
			return sprintf( bg_t( 'Erre a településre a rendelési minimum %s. Tegyél még a kosárba.' ), self::ft( (int) $run['min'] ) );
		}
		return null;
	}

	public static function ft( $n ) {
		return number_format( (float) $n, 0, bg_is_en() ? '.' : ',', bg_is_en() ? ',' : "\u{00a0}" ) . "\u{00a0}Ft";
	}

	public static function date_label( $ymd ) {
		$d    = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, self::tz() );
		if ( bg_is_en() ) {
			return $d->format( 'l, j F' );
		}
		$days = array( 'vasárnap', 'hétfő', 'kedd', 'szerda', 'csütörtök', 'péntek', 'szombat' );
		$mon  = array( '', 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december' );
		return $mon[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'j' ) . '., ' . $days[ (int) $d->format( 'w' ) ];
	}
}

/**
 * Szállítási mód: saját hűtött autós kiszállítás, díjmentes.
 * Csak akkor érhető el, ha a település a listán van (ezt a pénztár ellenőrzi).
 */
add_action( 'woocommerce_shipping_init', function () {
	if ( class_exists( 'BG_Shipping_Method' ) ) {
		return;
	}
	class BG_Shipping_Method extends WC_Shipping_Method {
		public function __construct( $instance_id = 0 ) {
			$this->id                 = 'bg_delivery';
			$this->instance_id        = absint( $instance_id );
			$this->method_title       = 'Bio-Goods kiszállítás';
			$this->method_description = 'Saját hűtött autós kiszállítás a járatnapokon, díjmentesen.';
			$this->supports           = array( 'shipping-zones', 'instance-settings' );
			$this->title              = 'Házhozszállítás saját hűtött autóval (ingyenes)';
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
	$methods['bg_delivery'] = 'BG_Shipping_Method';
	return $methods;
} );
