<?php
/**
 * Bio-Goods Admin – Statisztikák (a OneMin admin Statisztikák menüje szerint).
 *
 * Összesítő, Részletes bevétel, Eladás összesítő, Teljes bevétel, Régiók, Vásárló statisztika,
 * Termék hőtérkép, Rendelés hőtérkép, Szállítási mód, ÁFA bontás.
 *
 * Minden oldal ugyanazt a szűrősávot használja (időszak, dátum szerint, gyorsgombok), és minden táblázat
 * „Letöltés Excelbe” gombbal CSV-be menthető: a bg_st_table() CSV-módban a táblát fájlként adja ki.
 * Bevételnek a Feldolgozás alatt, Függőben és Teljesítve állapotú rendelések számítanak (bruttó, a kedvezmények után).
 */

defined( 'ABSPATH' ) || exit;

const BG_ST_STATUSES = array( 'processing', 'on-hold', 'completed' );

/* ---------- Szűrő ---------- */

function bg_st_filter() {
	list( $from, $to ) = bg_con_range( 'month' );
	$by                = 'day' === bg_req( 'by' ) ? 'day' : 'created';
	return array( 'from' => $from, 'to' => $to, 'by' => $by );
}

function bg_st_orders( array $f ) {
	static $cache = array();
	$k = implode( '|', $f );
	if ( ! isset( $cache[ $k ] ) ) {
		$cache[ $k ] = bg_con_orders_between( $f['from'], $f['to'], $f['by'], BG_ST_STATUSES );
	}
	return $cache[ $k ];
}

/** A rendelés napja (Y-m-d) a szűrő „dátum szerint” beállítása alapján. */
function bg_st_order_day( WC_Order $o, $by ) {
	if ( 'day' === $by ) {
		$d = (string) $o->get_meta( '_bg_day' );
		$d = $d ? $d : (string) $o->get_meta( '_bg_pickup_from' );
		if ( $d ) {
			return substr( $d, 0, 10 );
		}
	}
	$c = $o->get_date_created();
	return $c ? wp_date( 'Y-m-d', $c->getTimestamp() ) : '';
}

/** Időszak-kulcs és -címke: day, week, month. */
function bg_st_bucket( $ymd, $period ) {
	$d = new DateTimeImmutable( $ymd, bg_con_tz() );
	if ( 'week' === $period ) {
		$mon = $d->modify( 'monday this week' );
		return array( $mon->format( 'o-W' ), $mon->format( 'o' ) . '. ' . (int) $mon->format( 'W' ) . '. hét (' . $mon->format( 'm.d.' ) . ')' );
	}
	if ( 'month' === $period ) {
		$m = array( 1 => 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december' );
		return array( $d->format( 'Y-m' ), $d->format( 'Y' ) . '. ' . $m[ (int) $d->format( 'n' ) ] );
	}
	return array( $d->format( 'Y-m-d' ), $d->format( 'm.d.' ) );
}

/** Az időszak összes vödre sorrendben, üresen (key => label). */
function bg_st_buckets( $from, $to, $period ) {
	$out = array();
	$d   = new DateTimeImmutable( $from, bg_con_tz() );
	$end = new DateTimeImmutable( $to, bg_con_tz() );
	$n   = 0;
	while ( $d <= $end && $n < 800 ) {
		list( $k, $l ) = bg_st_bucket( $d->format( 'Y-m-d' ), $period );
		$out[ $k ]      = $l;
		$d              = $d->modify( '+1 day' );
		++$n;
	}
	return $out;
}

function bg_st_period() {
	$p = bg_req( 'period' );
	return in_array( $p, array( 'day', 'week', 'month' ), true ) ? $p : 'day';
}

/** Egy rendelés tételei: array( product_id, név, mennyiség, bruttó ) – a kedvezmények után. */
function bg_st_lines( WC_Order $o ) {
	static $memo = array(), $n = 0;
	$id = $o->get_id();
	if ( isset( $memo[ $id ] ) ) {
		return $memo[ $id ];
	}
	$out = array();
	// Az adattárból olvasva a tételek nem ragadnak a rendelésobjektumra (sok ezer rendelésnél ez a memória nagy része).
	$items = $o->get_id() && is_callable( array( $o->get_data_store(), 'read_items' ) ) ? $o->get_data_store()->read_items( $o, 'line_item' ) : $o->get_items( 'line_item' );
	foreach ( $items as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$pid   = $item->get_product_id();
		$meta  = array( 'vat' => (string) $item->get_meta( '_bg_vat' ), 'cat' => (string) $item->get_meta( '_bg_1min_cat' ) );
		$out[] = array( $pid, $item->get_name(), (float) $item->get_quantity(), (float) $item->get_total() + (float) $item->get_total_tax(), $meta );
	}
	// Tömör másolat; a tételobjektumok gyorsítótárát időnként ürítjük (több ezer rendelés az 1Min archívummal).
	$memo[ $id ] = $out;
	if ( 0 === ++$n % 200 && function_exists( 'wp_cache_flush_runtime' ) ) {
		wp_cache_flush_runtime();
	}
	return $out;
}

function bg_st_region( WC_Order $o ) {
	if ( function_exists( 'bg_order_is_pickup' ) && bg_order_is_pickup( $o ) ) {
		return 'Személyes átvétel (Gesztely)';
	}
	$t = (string) $o->get_meta( '_bg_town' );
	$t = $t ? $t : $o->get_billing_city();
	return $t ? $t : 'Ismeretlen';
}

function bg_st_mode( WC_Order $o ) {
	return function_exists( 'bg_order_is_pickup' ) && bg_order_is_pickup( $o ) ? 'Személyes átvétel' : 'Kiszállítás';
}

/** A szűrősáv: időszak, dátum szerint, gyorsgombok, oldalfüggő szegmensek; jobbra az Excel-letöltés. */
function bg_st_toolbar( $page, array $f, array $segs = array() ) {
	$keep = array( 'by' => 'day' === $f['by'] ? 'day' : false );
	foreach ( $segs as $name => $seg ) {
		$keep[ $name ] = $seg[0];
	}
	echo '<form method="get" class="bg-panel bg-filter"><input type="hidden" name="page" value="' . esc_attr( $page ) . '">';
	foreach ( $segs as $name => $seg ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $seg[0] ) . '">';
	}
	echo '<div class="bg-row"><label>Időpont (tól)<input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label>';
	echo '<label>Időpont (ig)<input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label>';
	echo '<label>Dátum szerint<select name="by"><option value="created">Leadás napja</option><option value="day"' . selected( $f['by'], 'day', false ) . '>Kiszállítás / átvétel napja</option></select></label>';
	echo '<button class="button button-primary">Szűrés</button>';
	$csv = wp_nonce_url( add_query_arg( array_merge( array_filter( $keep ), array( 'action' => 'bg_st_csv', 'p' => $page, 'from' => $f['from'], 'to' => $f['to'] ) ), admin_url( 'admin-post.php' ) ), 'bg_st_csv' );
	echo '<span style="flex:1"></span><a class="button" href="' . esc_url( $csv ) . '"><span class="dashicons dashicons-media-spreadsheet" style="margin:7px 4px 0 -2px;font-size:16px;width:16px;height:16px"></span>Letöltés Excelbe</a></div>';
	bg_con_preset_chips( $page, array_filter( $keep ), $f['from'], $f['to'] );
	if ( $segs ) {
		echo '<div class="bg-row" style="margin-top:12px">';
		foreach ( $segs as $name => $seg ) {
			list( $cur, $opts, $label ) = $seg;
			echo '<span class="bg-seg-l">' . esc_html( $label ) . '</span><span class="bg-seg">';
			foreach ( $opts as $k => $l ) {
				$u = add_query_arg( array_merge( array_filter( $keep ), array( 'page' => $page, 'from' => $f['from'], 'to' => $f['to'], $name => $k ) ), admin_url( 'admin.php' ) );
				echo '<a class="' . ( (string) $cur === (string) $k ? 'is-on' : '' ) . '" href="' . esc_url( $u ) . '">' . esc_html( $l ) . '</a>';
			}
			echo '</span>';
		}
		echo '</div>';
	}
	echo '</form>';
}

function bg_st_periods_seg( $cur ) {
	return array( $cur, array( 'day' => 'Napi', 'week' => 'Heti', 'month' => 'Havi' ), 'Bontás' );
}

/* ---------- Megjelenítő elemek ---------- */

function bg_st_fmt( $v, $fmt ) {
	switch ( $fmt ) {
		case 'ft':
			return BG_Delivery::ft( $v );
		case 'int':
			return number_format_i18n( (float) $v, 0 );
		case 'qty':
			return number_format_i18n( (float) $v, floor( (float) $v ) == (float) $v ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons
		case 'pct':
			return number_format_i18n( (float) $v, 1 ) . '%';
		default:
			return (string) $v;
	}
}

/** Kerek tengelymaximum. */
function bg_st_nice_max( $v ) {
	if ( $v <= 0 ) {
		return 1;
	}
	$e = pow( 10, floor( log10( $v ) ) );
	foreach ( array( 1, 2, 2.5, 5, 10 ) as $m ) {
		if ( $v <= $m * $e ) {
			return $m * $e;
		}
	}
	return 10 * $e;
}

function bg_st_short( $v, $fmt ) {
	if ( 'ft' !== $fmt ) {
		return bg_st_fmt( $v, 'int' );
	}
	if ( $v >= 1000000 ) {
		return number_format_i18n( $v / 1000000, $v % 1000000 ? 1 : 0 ) . ' M';
	}
	if ( $v >= 1000 ) {
		return number_format_i18n( $v / 1000, 0 ) . ' e';
	}
	return number_format_i18n( $v, 0 );
}

/** Oszlopdiagram: $points = array( array( címke, érték, url|null, aktív ) ). */
function bg_st_vchart( array $points, $fmt = 'ft' ) {
	if ( ! $points ) {
		echo '<div class="bg-empty">Nincs adat a választott időszakban.</div>';
		return;
	}
	$max  = bg_st_nice_max( max( array_map( function ( $p ) {
		return (float) $p[1];
	}, $points ) ) );
	$step = max( 1, (int) ceil( count( $points ) / 16 ) ); // Sok oszlopnál csak minden n-edik címke.
	echo '<div class="bg-vchart"><div class="bg-vchart__axis">';
	foreach ( array( 1, .75, .5, .25, 0 ) as $r ) {
		echo '<span>' . esc_html( bg_st_short( $max * $r, $fmt ) ) . '</span>';
	}
	echo '</div><div class="bg-vchart__plot">';
	foreach ( array_values( $points ) as $i => $p ) {
		$h   = $max ? round( 100 * (float) $p[1] / $max, 2 ) : 0;
		$tag = ! empty( $p[2] ) ? 'a' : 'div';
		echo '<' . $tag . ' class="bg-vchart__col' . ( ! empty( $p[3] ) ? ' is-on' : '' ) . '"' . ( 'a' === $tag ? ' href="' . esc_url( $p[2] ) . '"' : '' ) . ' title="' . esc_attr( $p[0] . ': ' . bg_st_fmt( $p[1], $fmt ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<span class="bg-vchart__bar" style="height:' . esc_attr( $h ) . '%"></span>';
		if ( 0 === $i % $step ) {
			echo '<span class="bg-vchart__lbl">' . esc_html( $p[0] ) . '</span>';
		}
		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div></div>';
}

/** Vízszintes sávok: $rows = array( címke => érték ). */
function bg_st_hbars( array $rows, $fmt = 'ft', $limit = 10 ) {
	if ( ! $rows ) {
		echo '<div class="bg-empty">Nincs adat a választott időszakban.</div>';
		return;
	}
	arsort( $rows );
	$rows = array_slice( $rows, 0, $limit, true );
	$max  = max( $rows );
	foreach ( $rows as $l => $v ) {
		$w = $max > 0 ? round( 100 * $v / $max, 2 ) : 0;
		echo '<div class="bg-hrow"><span title="' . esc_attr( $l ) . '">' . esc_html( $l ) . '</span><span><i style="width:' . esc_attr( $w ) . '%"></i></span><b>' . esc_html( bg_st_fmt( $v, $fmt ) ) . '</b></div>';
	}
}

function bg_st_tiles( array $tiles ) {
	echo '<div class="bg-tiles">';
	foreach ( $tiles as $t ) {
		echo '<div class="bg-tile"><small>' . esc_html( $t[0] ) . '</small><b>' . esc_html( $t[1] ) . '</b>' . ( isset( $t[2] ) ? '<span class="bg-muted" style="font-size:12px">' . esc_html( $t[2] ) . '</span>' : '' ) . '</div>';
	}
	echo '</div>';
}

/**
 * Táblázat panelben. $cols = array( array( fejléc, formátum ) ), formátum: text, ft, int, qty, pct, link (érték: array( szöveg, url )).
 * CSV-módban (Letöltés Excelbe) a táblát fájlként adja ki: ha egy oldalon több tábla van, a $csv_key = true jelzi, melyik.
 */
function bg_st_table( $title, array $cols, array $rows, array $foot = array(), $csv_key = true, $extra_head = '' ) {
	global $bg_st_csv;
	if ( $bg_st_csv && $csv_key ) {
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		$rows = array_map( function ( $r ) {
			return array_map( function ( $v ) {
				return is_array( $v ) ? $v[0] : ( is_float( $v ) ? round( $v ) : $v );
			}, $r );
		}, $foot ? array_merge( $rows, array( $foot ) ) : $rows );
		bg_con_csv_out( 'bio-goods-' . sanitize_title( $title ) . '-' . gmdate( 'Ymd' ) . '.csv', array_column( $cols, 0 ), $rows );
		exit;
	}
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>' . esc_html( $title ) . '</h2>' . $extra_head . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! $rows ) {
		echo '<div class="bg-empty">Nincs adat a választott időszakban.</div></section>';
		return;
	}
	echo '<table class="bg-t"><thead><tr>';
	foreach ( $cols as $c ) {
		echo '<th' . ( in_array( $c[1], array( 'ft', 'int', 'qty', 'pct' ), true ) ? ' class="num"' : '' ) . '>' . esc_html( $c[0] ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	$cell = function ( $v, $fmt ) {
		$num = in_array( $fmt, array( 'ft', 'int', 'qty', 'pct' ), true );
		if ( 'link' === $fmt && is_array( $v ) ) {
			return '<td><a href="' . esc_url( $v[1] ) . '"><strong>' . esc_html( $v[0] ) . '</strong></a></td>';
		}
		if ( 'pill' === $fmt && is_array( $v ) ) {
			return '<td><span class="bg-pill ' . esc_attr( $v[1] ) . '">' . esc_html( $v[0] ) . '</span></td>';
		}
		if ( 'muted' === $fmt ) {
			return '<td class="bg-muted">' . esc_html( (string) $v ) . '</td>';
		}
		return '<td' . ( $num ? ' class="num"' : '' ) . '>' . esc_html( $num && '' !== $v ? bg_st_fmt( $v, $fmt ) : (string) $v ) . '</td>';
	};
	foreach ( $rows as $r ) {
		echo '<tr>';
		foreach ( array_values( $r ) as $i => $v ) {
			echo $cell( $v, $cols[ $i ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tr>';
	}
	echo '</tbody>';
	if ( $foot ) {
		echo '<tfoot><tr>';
		foreach ( array_values( $foot ) as $i => $v ) {
			echo $cell( $v, in_array( $cols[ $i ][1], array( 'link', 'pill', 'muted' ), true ) ? 'text' : $cols[ $i ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tr></tfoot>';
	}
	echo '</table></section>';
}

function bg_st_guard() {
	if ( ! current_user_can( 'view_woocommerce_reports' ) && ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
}

/* Letöltés Excelbe: az oldal függvénye CSV-módban fut, a bg_st_table() adja ki a fájlt. */
add_action( 'admin_post_bg_st_csv', function () {
	bg_st_guard();
	check_admin_referer( 'bg_st_csv' );
	$page  = sanitize_key( bg_req( 'p' ) );
	$pages = bg_con_pages();
	if ( 0 !== strpos( $page, 'bg-st' ) || ! isset( $pages[ $page ] ) ) {
		wp_die( 'Ismeretlen statisztika.' );
	}
	$GLOBALS['bg_st_csv'] = true;
	ob_start();
	call_user_func( $pages[ $page ][2] );
	ob_end_clean();
	wp_die( 'Ezen az oldalon nincs letölthető táblázat.' );
} );

/* ---------- Összesítő ---------- */

function bg_st_summary() {
	bg_st_guard();
	$f      = bg_st_filter();
	$orders = bg_st_orders( $f );
	$sum    = 0.0;
	$days   = array_fill_keys( array_keys( bg_st_buckets( $f['from'], $f['to'], 'day' ) ), 0.0 );
	$pm     = array();
	$prod   = array();
	$reg    = array();
	$emails = array();
	foreach ( $orders as $o ) {
		$t    = (float) $o->get_total();
		$sum += $t;
		$d    = bg_st_order_day( $o, $f['by'] );
		if ( isset( $days[ $d ] ) ) {
			$days[ $d ] += $t;
		}
		$k          = wp_strip_all_tags( $o->get_payment_method_title() ) ?: 'Egyéb';
		$pm[ $k ]   = ( $pm[ $k ] ?? 0 ) + $t;
		$r          = bg_st_region( $o );
		$reg[ $r ]  = ( $reg[ $r ] ?? 0 ) + $t;
		foreach ( bg_st_lines( $o ) as $l ) {
			$prod[ $l[1] ] = ( $prod[ $l[1] ] ?? 0 ) + $l[3];
		}
		$e = strtolower( $o->get_billing_email() );
		if ( $e ) {
			$emails[ $e ] = true;
		}
	}
	$index = bg_con_customer_index();
	$new   = 0;
	foreach ( array_keys( $emails ) as $e ) {
		if ( isset( $index[ $e ] ) && $index[ $e ]['first'] >= $f['from'] && $index[ $e ]['first'] <= $f['to'] ) {
			++$new;
		}
	}
	$n = count( $orders );

	bg_con_head( 'Összesítő', 'A választott időszak forgalma egy pillantásra. A részletekért nyisd meg a Statisztikák többi menüpontját.' );
	bg_st_toolbar( 'bg-stats', $f );
	bg_st_tiles( array(
		array( 'Bruttó bevétel', BG_Delivery::ft( $sum ) ),
		array( 'Rendelések', number_format_i18n( $n ) ),
		array( 'Átlagos kosárérték', BG_Delivery::ft( $n ? $sum / $n : 0 ) ),
		array( 'Vásárlók', number_format_i18n( count( $emails ) ) ),
		array( 'Új vásárlók', number_format_i18n( $new ) ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Napi bevétel</h2></div>';
	$pts = array();
	foreach ( $days as $d => $v ) {
		$pts[] = array( bg_st_bucket( $d, 'day' )[1], $v );
	}
	bg_st_vchart( $pts );
	echo '</section><div class="bg-grid2 even"><section class="bg-panel"><div class="bg-panel__head"><h2>Top 10 termék</h2><a href="' . esc_url( admin_url( 'admin.php?page=bg-st-sales' ) ) . '">Eladás összesítő ›</a></div>';
	bg_st_hbars( $prod );
	echo '</section><section class="bg-panel"><div class="bg-panel__head"><h2>Fizetési módok</h2><a href="' . esc_url( admin_url( 'admin.php?page=bg-st-detailed' ) ) . '">Részletes bevétel ›</a></div>';
	bg_st_hbars( $pm );
	echo '<div class="bg-panel__head" style="margin-top:22px"><h2>Top régiók</h2><a href="' . esc_url( admin_url( 'admin.php?page=bg-st-regions' ) ) . '">Régiók ›</a></div>';
	bg_st_hbars( $reg, 'ft', 6 );
	echo '</section></div>';
	if ( ! empty( $GLOBALS['bg_st_csv'] ) ) { // Az összesítőn a napi tábla csak a letöltésben szerepel.
		bg_st_table( 'Napi bontás', array( array( 'Nap', 'text' ), array( 'Bevétel', 'ft' ) ), array_map( null, array_keys( $days ), array_values( $days ) ), array( 'Összesen', $sum ) );
	}
	echo '</div>';
}

/* ---------- Részletes bevétel ---------- */

function bg_st_detailed() {
	bg_st_guard();
	$f      = bg_st_filter();
	$group  = 'mode' === bg_req( 'group' ) ? 'mode' : 'pm';
	$period = bg_st_period();
	$sel    = bg_req( 'g' );
	$orders = bg_st_orders( $f );
	$groups = array();
	$table  = array();
	foreach ( bg_st_buckets( $f['from'], $f['to'], $period ) as $k => $l ) {
		$table[ $k ] = array( $l, 0, 0.0 );
	}
	foreach ( $orders as $o ) {
		$g = 'mode' === $group ? bg_st_mode( $o ) : ( wp_strip_all_tags( $o->get_payment_method_title() ) ?: 'Egyéb' );
		$t = (float) $o->get_total();
		if ( ! isset( $groups[ $g ] ) ) {
			$groups[ $g ] = array( 0, 0.0 );
		}
		++$groups[ $g ][0];
		$groups[ $g ][1] += $t;
		if ( '' !== $sel && $sel !== $g ) {
			continue;
		}
		$b = bg_st_bucket( bg_st_order_day( $o, $f['by'] ), $period )[0];
		if ( isset( $table[ $b ] ) ) {
			++$table[ $b ][1];
			$table[ $b ][2] += $t;
		}
	}
	arsort( $groups );
	$base = array( 'page' => 'bg-st-detailed', 'from' => $f['from'], 'to' => $f['to'], 'by' => 'day' === $f['by'] ? 'day' : false, 'group' => $group, 'period' => $period );

	bg_con_head( 'Részletes bevétel', 'Bevétel fizetési mód vagy átvételi mód szerint. Kattints egy oszlopra, és az alsó tábla csak azt mutatja.' );
	bg_st_toolbar( 'bg-st-detailed', $f, array(
		'group'  => array( $group, array( 'pm' => 'Fizetési mód', 'mode' => 'Átvételi mód' ), 'Csoportosítás' ),
		'period' => bg_st_periods_seg( $period ),
	) );
	$total = array_sum( array_column( $groups, 1 ) );
	bg_st_tiles( array(
		array( 'Bruttó bevétel', BG_Delivery::ft( $total ) ),
		array( 'Rendelések', number_format_i18n( count( $orders ) ) ),
		array( 'Csoportok', number_format_i18n( count( $groups ) ) ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>' . ( 'mode' === $group ? 'Átvételi módok' : 'Fizetési módok' ) . '</h2>' . ( '' !== $sel ? '<a href="' . esc_url( add_query_arg( array_filter( $base ), admin_url( 'admin.php' ) ) ) . '">Szűrés törlése</a>' : '' ) . '</div>';
	$pts = array();
	foreach ( $groups as $g => $v ) {
		$pts[] = array( $g, $v[1], add_query_arg( array_filter( $base + array( 'g' => $g ) ), admin_url( 'admin.php' ) ), $g === $sel );
	}
	bg_st_vchart( $pts );
	echo '</section>';
	$rows = array();
	foreach ( $groups as $g => $v ) {
		$rows[] = array( $g, $v[0], $v[0] ? $v[1] / $v[0] : 0, $v[1], $total ? 100 * $v[1] / $total : 0 );
	}
	bg_st_table( 'mode' === $group ? 'Átvételi módok' : 'Fizetési módok', array( array( 'Megnevezés', 'text' ), array( 'Rendelések', 'int' ), array( 'Átlag', 'ft' ), array( 'Bevétel', 'ft' ), array( 'Arány', 'pct' ) ), $rows, array( 'Összesen', count( $orders ), count( $orders ) ? $total / count( $orders ) : 0, $total, 100 ), false );
	$rows = array();
	foreach ( $table as $r ) {
		$rows[] = array( $r[0], $r[1], $r[1] ? $r[2] / $r[1] : 0, $r[2] );
	}
	bg_st_table( 'Időszakok' . ( '' !== $sel ? ' · ' . $sel : '' ), array( array( 'Időszak', 'text' ), array( 'Rendelések', 'int' ), array( 'Átlag', 'ft' ), array( 'Bevétel', 'ft' ) ), $rows, array( 'Összesen', array_sum( array_column( $table, 1 ) ), 0 < array_sum( array_column( $table, 1 ) ) ? array_sum( array_column( $table, 2 ) ) / array_sum( array_column( $table, 1 ) ) : 0, array_sum( array_column( $table, 2 ) ) ) );
	echo '</div>';
}

/* ---------- Eladás összesítő ---------- */

function bg_st_product_cat( $pid ) {
	static $c = array();
	if ( ! isset( $c[ $pid ] ) ) {
		$terms     = $pid ? get_the_terms( $pid, 'product_cat' ) : false;
		$c[ $pid ] = is_array( $terms ) && $terms ? $terms[0]->name : 'Kategória nélkül';
	}
	return $c[ $pid ];
}

/** Egy tétel kategóriája; a régi (1Min) tételnél, ha nincs webshop-termékhez kötve, a OneMin kategóriája. */
function bg_st_line_cat( array $l ) {
	if ( ! $l[0] && ! empty( $l[4]['cat'] ) ) {
		return $l[4]['cat'];
	}
	return bg_st_product_cat( $l[0] );
}

/** Egy tétel ÁFA-kulcsa: a régi (1Min) tételnél a OneMinben rögzített kulcs, egyébként a termékéé. */
function bg_st_line_vat( array $l ) {
	$own = isset( $l[4]['vat'] ) ? $l[4]['vat'] : '';
	if ( '' !== $own && isset( bg_vat_choices()[ $own ] ) ) {
		return array( 'rate' => 'utalvany' === $own ? null : (int) $own, 'key' => $own, 'source' => 'tétel' );
	}
	return bg_vat_for_product( $l[0] );
}

function bg_st_sales() {
	bg_st_guard();
	$f      = bg_st_filter();
	$metric = 'qty' === bg_req( 'metric' ) ? 'qty' : 'rev';
	$group  = 'cat' === bg_req( 'group' ) ? 'cat' : 'prod';
	$data   = array();
	foreach ( bg_st_orders( $f ) as $o ) {
		foreach ( bg_st_lines( $o ) as $l ) {
			$cat = bg_st_line_cat( $l );
			$key = 'cat' === $group ? $cat : $l[1];
			if ( ! isset( $data[ $key ] ) ) {
				$data[ $key ] = array( $key, $cat, 0.0, 0.0, 0 );
			}
			$data[ $key ][2] += $l[2];
			$data[ $key ][3] += $l[3];
			++$data[ $key ][4];
		}
	}
	$idx = 'qty' === $metric ? 2 : 3;
	uasort( $data, function ( $a, $b ) use ( $idx ) {
		return $b[ $idx ] <=> $a[ $idx ];
	} );
	bg_con_head( 'Eladás összesítő', 'Mi fogyott a legjobban: termékenként vagy kategóriánként, bevétel vagy darabszám szerint.' );
	bg_st_toolbar( 'bg-st-sales', $f, array(
		'metric' => array( $metric, array( 'rev' => 'Bevétel', 'qty' => 'Darabszám' ), 'Rangsor' ),
		'group'  => array( $group, array( 'prod' => 'Termékek', 'cat' => 'Kategóriák' ), 'Csoportosítás' ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Top 10 ' . ( 'cat' === $group ? 'kategória' : 'termék' ) . ' · ' . ( 'qty' === $metric ? 'darabszám' : 'bevétel' ) . '</h2></div>';
	bg_st_hbars( wp_list_pluck( $data, $idx ), 'qty' === $metric ? 'qty' : 'ft' );
	echo '</section>';
	$rows = array();
	foreach ( $data as $r ) {
		$rows[] = 'cat' === $group ? array( $r[0], $r[4], $r[2], $r[3] ) : array( $r[0], $r[1], $r[2], $r[3] );
	}
	$cols = 'cat' === $group
		? array( array( 'Kategória', 'text' ), array( 'Tételsorok', 'int' ), array( 'Darabszám', 'qty' ), array( 'Bevétel', 'ft' ) )
		: array( array( 'Termék', 'text' ), array( 'Kategória', 'muted' ), array( 'Darabszám', 'qty' ), array( 'Bevétel', 'ft' ) );
	bg_st_table( 'Eladás összesítő', $cols, $rows, array( 'Összesen', '', array_sum( array_column( $data, 2 ) ), array_sum( array_column( $data, 3 ) ) ) );
	echo '</div>';
}

/* ---------- Teljes bevétel ---------- */

function bg_st_income() {
	bg_st_guard();
	$f      = bg_st_filter();
	$period = bg_st_period();
	$table  = array();
	foreach ( bg_st_buckets( $f['from'], $f['to'], $period ) as $k => $l ) {
		$table[ $k ] = array( $l, 0, 0.0 );
	}
	$orders = bg_st_orders( $f );
	foreach ( $orders as $o ) {
		$b = bg_st_bucket( bg_st_order_day( $o, $f['by'] ), $period )[0];
		if ( isset( $table[ $b ] ) ) {
			++$table[ $b ][1];
			$table[ $b ][2] += (float) $o->get_total();
		}
	}
	$sum = array_sum( array_column( $table, 2 ) );
	$n   = array_sum( array_column( $table, 1 ) );
	bg_con_head( 'Teljes bevétel', 'A bruttó bevétel alakulása napi, heti vagy havi bontásban.' );
	bg_st_toolbar( 'bg-st-income', $f, array( 'period' => bg_st_periods_seg( $period ) ) );
	bg_st_tiles( array(
		array( 'Bruttó bevétel', BG_Delivery::ft( $sum ) ),
		array( 'Rendelések', number_format_i18n( $n ) ),
		array( 'Átlagos kosárérték', BG_Delivery::ft( $n ? $sum / $n : 0 ) ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Bevétel időszakonként</h2></div>';
	bg_st_vchart( array_values( array_map( function ( $r ) {
		return array( $r[0], $r[2] );
	}, $table ) ) );
	echo '</section>';
	$rows = array();
	foreach ( $table as $r ) {
		$rows[] = array( $r[0], $r[1], $r[1] ? $r[2] / $r[1] : 0, $r[2] );
	}
	bg_st_table( 'Teljes bevétel', array( array( 'Időszak', 'text' ), array( 'Rendelések', 'int' ), array( 'Átlag', 'ft' ), array( 'Bevétel', 'ft' ) ), $rows, array( 'Összesen', $n, $n ? $sum / $n : 0, $sum ) );
	echo '</div>';
}

/* ---------- Régiók ---------- */

function bg_st_regions() {
	bg_st_guard();
	$f    = bg_st_filter();
	$data = array();
	foreach ( bg_st_orders( $f ) as $o ) {
		$r = bg_st_region( $o );
		if ( ! isset( $data[ $r ] ) ) {
			$data[ $r ] = array( 0, 0.0 );
		}
		++$data[ $r ][0];
		$data[ $r ][1] += (float) $o->get_total();
	}
	uasort( $data, function ( $a, $b ) {
		return $b[1] <=> $a[1];
	} );
	$sum = array_sum( array_column( $data, 1 ) );
	$n   = array_sum( array_column( $data, 0 ) );
	bg_con_head( 'Régiók', 'Melyik településről mennyi rendelés érkezik. A személyes átvétel külön sorban szerepel.' );
	bg_st_toolbar( 'bg-st-regions', $f );
	bg_st_tiles( array(
		array( 'Összes bevétel', BG_Delivery::ft( $sum ) ),
		array( 'Rendelések', number_format_i18n( $n ) ),
		array( 'Aktív régió', number_format_i18n( count( $data ) ) ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Top 15 régió bevétel szerint</h2></div>';
	bg_st_hbars( wp_list_pluck( $data, 1 ), 'ft', 15 );
	echo '</section>';
	$rows = array();
	foreach ( $data as $r => $v ) {
		$rows[] = array( $r, $v[0], $v[0] ? $v[1] / $v[0] : 0, $v[1], $sum ? 100 * $v[1] / $sum : 0 );
	}
	bg_st_table( 'Régiók', array( array( 'Régió', 'text' ), array( 'Rendelések', 'int' ), array( 'Átlag', 'ft' ), array( 'Bevétel', 'ft' ), array( 'Arány', 'pct' ) ), $rows, array( 'Összesen', $n, $n ? $sum / $n : 0, $sum, 100 ) );
	echo '</div>';
}

/* ---------- Vásárló statisztika ---------- */

function bg_st_customers() {
	bg_st_guard();
	$f      = bg_st_filter();
	$period = bg_st_period();
	$index  = bg_con_customer_index();
	$table  = array();
	foreach ( bg_st_buckets( $f['from'], $f['to'], $period ) as $k => $l ) {
		$table[ $k ] = array( 'l' => $l, 'all' => array(), 'new' => array(), 'rev' => 0.0 );
	}
	$all = array();
	$new = array();
	foreach ( bg_st_orders( $f ) as $o ) {
		$e = strtolower( $o->get_billing_email() );
		$d = bg_st_order_day( $o, $f['by'] );
		$b = bg_st_bucket( $d, $period )[0];
		if ( ! $e || ! isset( $table[ $b ] ) ) {
			continue;
		}
		$is_new                    = isset( $index[ $e ] ) && $index[ $e ]['first'] >= $f['from'] && $index[ $e ]['first'] <= $f['to'] && bg_st_bucket( $index[ $e ]['first'], $period )[0] === $b;
		$table[ $b ]['all'][ $e ] = true;
		$table[ $b ]['rev']      += (float) $o->get_total();
		$all[ $e ]                = true;
		if ( $is_new ) {
			$table[ $b ]['new'][ $e ] = true;
			$new[ $e ]                = true;
		}
	}
	$regd = count( array_filter( array_keys( $all ), function ( $e ) use ( $index ) {
		return ! empty( $index[ $e ]['registered'] );
	} ) );
	bg_con_head( 'Vásárló statisztika', 'Hány különböző vásárló rendelt, ebből hány új (aki először most rendelt) és hány visszatérő.' );
	bg_st_toolbar( 'bg-st-customers', $f, array( 'period' => bg_st_periods_seg( $period ) ) );
	bg_st_tiles( array(
		array( 'Vásárlók', number_format_i18n( count( $all ) ) ),
		array( 'Új vásárlók', number_format_i18n( count( $new ) ) ),
		array( 'Visszatérők', number_format_i18n( count( $all ) - count( $new ) ) ),
		array( 'Regisztráltak', number_format_i18n( $regd ) ),
	) );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Vásárlók időszakonként</h2></div>';
	bg_st_vchart( array_values( array_map( function ( $r ) {
		return array( $r['l'], count( $r['all'] ) );
	}, $table ) ), 'int' );
	echo '</section>';
	$rows = array();
	foreach ( $table as $r ) {
		$c      = count( $r['all'] );
		$rows[] = array( $r['l'], $c, count( $r['new'] ), $c - count( $r['new'] ), $c ? $r['rev'] / $c : 0 );
	}
	bg_st_table( 'Vásárló statisztika', array( array( 'Időszak', 'text' ), array( 'Vásárlók', 'int' ), array( 'Új', 'int' ), array( 'Visszatérő', 'int' ), array( 'Költés / fő', 'ft' ) ), $rows );
	echo '</div>';
}

/* ---------- Termék hőtérkép ---------- */

function bg_st_heat_color( $v, $max ) {
	if ( $v <= 0 || $max <= 0 ) {
		return '';
	}
	$r     = min( 1, $v / $max );
	$stops = array( array( 251, 227, 160 ), array( 227, 175, 0 ), array( 212, 0, 43 ) );
	$seg   = $r < .5 ? 0 : 1;
	$t     = $r < .5 ? $r * 2 : ( $r - .5 ) * 2;
	$c     = array();
	for ( $i = 0; $i < 3; $i++ ) {
		$c[] = (int) round( $stops[ $seg ][ $i ] + ( $stops[ $seg + 1 ][ $i ] - $stops[ $seg ][ $i ] ) * $t );
	}
	return 'background:rgb(' . implode( ',', $c ) . ');' . ( $r > .55 ? 'color:#fff' : '' );
}

/** Hőtérkép: sorok × oszlopok, a cellák értéke $m[sor][oszlop]. */
function bg_st_heat( array $row_labels, array $col_labels, array $m, $fmt, $legend = '' ) {
	$max = 0;
	foreach ( $m as $r ) {
		$max = max( $max, $r ? max( $r ) : 0 );
	}
	echo '<div class="bg-heat"><table><thead><tr><th></th>';
	foreach ( $col_labels as $l ) {
		echo '<th>' . esc_html( $l ) . '</th>';
	}
	echo '<th class="sum">Össz.</th></tr></thead><tbody>';
	foreach ( $row_labels as $rk => $rl ) {
		echo '<tr><th class="row" title="' . esc_attr( $rl ) . '">' . esc_html( $rl ) . '</th>';
		$tot = 0;
		foreach ( array_keys( $col_labels ) as $ck ) {
			$v    = $m[ $rk ][ $ck ] ?? 0;
			$tot += $v;
			echo '<td style="' . esc_attr( bg_st_heat_color( $v, $max ) ) . '" title="' . esc_attr( $rl . ' · ' . $col_labels[ $ck ] . ': ' . bg_st_fmt( $v, $fmt ) ) . '">' . ( $v ? esc_html( bg_st_short( $v, $fmt ) ) : '' ) . '</td>';
		}
		echo '<td class="sum">' . esc_html( bg_st_short( $tot, $fmt ) ) . '</td></tr>';
	}
	echo '</tbody></table></div><div class="bg-heat-legend"><span>kevés</span><i></i><span>sok</span>' . ( $legend ? '<span style="margin-left:12px">' . esc_html( $legend ) . '</span>' : '' ) . '</div>';
}

function bg_st_heatmap() {
	bg_st_guard();
	$f      = bg_st_filter();
	$period = bg_req( 'period' ) ? bg_st_period() : 'week';
	$metric = 'rev' === bg_req( 'metric' ) ? 'rev' : 'qty';
	$cols   = bg_st_buckets( $f['from'], $f['to'], $period );
	$m      = array();
	$tot    = array();
	foreach ( bg_st_orders( $f ) as $o ) {
		$b = bg_st_bucket( bg_st_order_day( $o, $f['by'] ), $period )[0];
		foreach ( bg_st_lines( $o ) as $l ) {
			$v                  = 'rev' === $metric ? $l[3] : $l[2];
			$m[ $l[1] ][ $b ]   = ( $m[ $l[1] ][ $b ] ?? 0 ) + $v;
			$tot[ $l[1] ]       = ( $tot[ $l[1] ] ?? 0 ) + $v;
		}
	}
	arsort( $tot );
	$top = array_slice( array_keys( $tot ), 0, 25 );
	bg_con_head( 'Termék hőtérkép', 'A 25 legkeresettebb termék időszakonként: minél sötétebb a cella, annál több fogyott.' );
	bg_st_toolbar( 'bg-st-heatmap', $f, array(
		'period' => array( $period, array( 'day' => 'Napi', 'week' => 'Heti', 'month' => 'Havi' ), 'Bontás' ),
		'metric' => array( $metric, array( 'qty' => 'Darabszám', 'rev' => 'Érték' ), 'Mutató' ),
	) );
	if ( count( $cols ) > 62 ) {
		echo '<div class="bg-note">Hosszú időszaknál válaszd a heti vagy havi bontást, hogy a térkép áttekinthető maradjon.</div>';
	}
	echo '<section class="bg-panel">';
	if ( $top ) {
		$labels = array_combine( $top, $top );
		bg_st_heat( $labels, $cols, $m, 'rev' === $metric ? 'ft' : 'qty', 'rev' === $metric ? 'Érték (Ft, e = ezer)' : 'Darabszám' );
	} else {
		echo '<div class="bg-empty">Nincs adat a választott időszakban.</div>';
	}
	echo '</section>';
	$rows = array();
	foreach ( $top as $p ) {
		$r = array( $p );
		foreach ( array_keys( $cols ) as $c ) {
			$r[] = round( $m[ $p ][ $c ] ?? 0, 2 );
		}
		$r[]    = $tot[ $p ];
		$rows[] = $r;
	}
	if ( ! empty( $GLOBALS['bg_st_csv'] ) ) {
		$c = array( array( 'Termék', 'text' ) );
		foreach ( $cols as $l ) {
			$c[] = array( $l, 'qty' );
		}
		$c[] = array( 'Összesen', 'qty' );
		bg_st_table( 'Termék hőtérkép', $c, $rows );
	}
	echo '</div>';
}

/* ---------- Rendelés hőtérkép ---------- */

function bg_st_orderheat() {
	bg_st_guard();
	$f    = array_merge( bg_st_filter(), array( 'by' => 'created' ) );
	$days = array( 1 => 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap' );
	$hrs  = array();
	for ( $h = 0; $h < 24; $h++ ) {
		$hrs[ $h ] = sprintf( '%02d', $h );
	}
	$m = array();
	$n = 0;
	foreach ( bg_st_orders( $f ) as $o ) {
		$c = $o->get_date_created();
		if ( ! $c ) {
			continue;
		}
		$ts                = $c->getTimestamp();
		$d                 = (int) wp_date( 'N', $ts );
		$h                 = (int) wp_date( 'G', $ts );
		$m[ $d ][ $h ]     = ( $m[ $d ][ $h ] ?? 0 ) + 1;
		++$n;
	}
	bg_con_head( 'Rendelés hőtérkép', 'Mikor rendelnek a vásárlók: a hét napjai és a nap órái szerint (a leadás időpontja alapján). Hasznos a hirdetések időzítéséhez.' );
	bg_st_toolbar( 'bg-st-orderheat', $f );
	$peak = '';
	$pv   = 0;
	foreach ( $m as $d => $r ) {
		foreach ( $r as $h => $v ) {
			if ( $v > $pv ) {
				$pv   = $v;
				$peak = $days[ $d ] . ' ' . $hrs[ $h ] . ' óra';
			}
		}
	}
	bg_st_tiles( array( array( 'Rendelések', number_format_i18n( $n ) ), array( 'Legforgalmasabb sáv', $peak ? $peak : '–' ) ) );
	echo '<section class="bg-panel">';
	bg_st_heat( $days, $hrs, $m, 'int', 'Rendelések száma' );
	echo '</section>';
	if ( ! empty( $GLOBALS['bg_st_csv'] ) ) {
		$rows = array();
		foreach ( $days as $d => $l ) {
			$r = array( $l );
			foreach ( array_keys( $hrs ) as $h ) {
				$r[] = $m[ $d ][ $h ] ?? 0;
			}
			$rows[] = $r;
		}
		bg_st_table( 'Rendelés hőtérkép', array_merge( array( array( 'Nap', 'text' ) ), array_map( function ( $h ) {
			return array( $h . ' óra', 'int' );
		}, $hrs ) ), $rows );
	}
	echo '</div>';
}

/* ---------- Szállítási mód (OneMin: Fogyasztási mód) ---------- */

function bg_st_shipping() {
	bg_st_guard();
	$f    = bg_st_filter();
	$data = array( 'Kiszállítás' => array( 0, 0.0, 0.0 ), 'Személyes átvétel' => array( 0, 0.0, 0.0 ) );
	foreach ( bg_st_orders( $f ) as $o ) {
		$k = bg_st_mode( $o );
		++$data[ $k ][0];
		$data[ $k ][1] += (float) $o->get_total();
		$data[ $k ][2] += (float) $o->get_shipping_total() + (float) $o->get_shipping_tax();
	}
	$sum = array_sum( array_column( $data, 1 ) );
	$n   = array_sum( array_column( $data, 0 ) );
	bg_con_head( 'Szállítási mód', 'Kiszállítás vagy személyes átvétel Gesztelyen: rendelésszám, bevétel és átlagos kosárérték.' );
	bg_st_toolbar( 'bg-st-shipping', $f );
	$tiles = array();
	foreach ( $data as $k => $v ) {
		$tiles[] = array( $k, BG_Delivery::ft( $v[1] ), number_format_i18n( $v[0] ) . ' rendelés · ' . ( $n ? number_format_i18n( 100 * $v[0] / $n, 0 ) : 0 ) . '%' );
	}
	bg_st_tiles( $tiles );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Bevétel szállítási mód szerint</h2></div>';
	bg_st_hbars( wp_list_pluck( $data, 1 ) );
	echo '</section>';
	$rows = array();
	foreach ( $data as $k => $v ) {
		$rows[] = array( $k, $v[0], $v[0] ? $v[1] / $v[0] : 0, $v[2], $v[1], $sum ? 100 * $v[1] / $sum : 0 );
	}
	bg_st_table( 'Szállítási mód', array( array( 'Mód', 'text' ), array( 'Rendelések', 'int' ), array( 'Átlag', 'ft' ), array( 'Szállítási díj', 'ft' ), array( 'Bevétel', 'ft' ), array( 'Arány', 'pct' ) ), $rows, array( 'Összesen', $n, $n ? $sum / $n : 0, array_sum( array_column( $data, 2 ) ), $sum, 100 ) );
	echo '</div>';
}

/* ---------- ÁFA bontás ---------- */

function bg_st_vat() {
	bg_st_guard();
	$f     = bg_st_filter();
	$view  = 'catalog' === bg_req( 'view' ) ? 'catalog' : ( 'products' === bg_req( 'view' ) ? 'products' : 'rates' );
	$rates = array();
	$prods = array();
	$ids   = array();
	$add   = function ( $key, $label, $qty, $gross, $rate ) use ( &$rates ) {
		if ( ! isset( $rates[ $key ] ) ) {
			$rates[ $key ] = array( $label, 0.0, 0.0, 0.0, 0.0 );
		}
		list( $net, $vat ) = bg_vat_split( $gross, $rate );
		$rates[ $key ][1] += $qty;
		$rates[ $key ][2] += $net;
		$rates[ $key ][3] += $vat;
		$rates[ $key ][4] += $gross;
	};
	$orders = bg_st_orders( $f );
	foreach ( $orders as $o ) {
		$ids[ $o->get_id() ] = true;
		foreach ( bg_st_lines( $o ) as $l ) {
			$v   = bg_st_line_vat( $l );
			$lbl = bg_vat_label( $v );
			$add( $v['key'], $lbl, $l[2], $l[3], $v['rate'] );
			$pk = $l[1] . '|' . $v['key'];
			if ( ! isset( $prods[ $pk ] ) ) {
				$prods[ $pk ] = array( $l[1], $lbl, 0.0, 0.0, 0.0, 0.0, $l[0] );
			}
			list( $net, $vat ) = bg_vat_split( $l[3], $v['rate'] );
			$prods[ $pk ][2] += $l[2];
			$prods[ $pk ][3] += $net;
			$prods[ $pk ][4] += $vat;
			$prods[ $pk ][5] += $l[3];
		}
		$ship = (float) $o->get_shipping_total() + (float) $o->get_shipping_tax();
		if ( $ship > 0 ) {
			$add( 'ship', 'Szállítási díj (27%)', 1, $ship, 27 );
		}
		foreach ( $o->get_fees() as $fee ) {
			$add( 'fee', 'Egyéb díj (27%)', 1, (float) $fee->get_total() + (float) $fee->get_total_tax(), 27 );
		}
	}
	uksort( $rates, function ( $a, $b ) {
		$o = array( '27' => 1, '18' => 2, '5' => 3, 'ship' => 4, 'fee' => 5, 'utalvany' => 6 );
		return ( $o[ $a ] ?? 9 ) <=> ( $o[ $b ] ?? 9 );
	} );
	$gross = array_sum( array_column( $rates, 4 ) );
	$vat   = array_sum( array_column( $rates, 3 ) );
	$base  = array( 'page' => 'bg-st-vat', 'from' => $f['from'], 'to' => $f['to'], 'by' => 'day' === $f['by'] ? 'day' : false );

	bg_con_head( 'ÁFA bontás', 'Az eladások ÁFA-kulcs szerint, és hogy melyik termék melyik kulcsba tartozik. A kulcsokat a kategóriánál vagy a terméknél lehet módosítani.' );
	bg_st_toolbar( 'bg-st-vat', $f, array( 'view' => array( $view, array( 'rates' => 'ÁFA-kulcsok', 'products' => 'Termékenként', 'catalog' => 'Termékek besorolása' ), 'Nézet' ) ) );
	bg_st_tiles( array(
		array( 'Összes bevétel (bruttó)', BG_Delivery::ft( $gross ) ),
		array( 'Rendelések', number_format_i18n( count( $ids ) ) ),
		array( 'Ebből ÁFA', BG_Delivery::ft( $vat ) ),
		array( '5%-os termékek', BG_Delivery::ft( $rates['5'][4] ?? 0 ) ),
		array( '27%-os termékek', BG_Delivery::ft( $rates['27'][4] ?? 0 ) ),
	) );

	if ( 'rates' === $view ) {
		$rows = array();
		foreach ( $rates as $r ) {
			$rows[] = array( $r[0], $r[1], $r[2], $r[3], $r[4] );
		}
		bg_st_table( 'ÁFA bontás', array( array( 'ÁFA', 'text' ), array( 'Darabszám', 'qty' ), array( 'Nettó', 'ft' ), array( 'ÁFA', 'ft' ), array( 'Bruttó', 'ft' ) ), $rows, array( 'Összesen', array_sum( array_column( $rates, 1 ) ), array_sum( array_column( $rates, 2 ) ), $vat, $gross ) );
	} elseif ( 'products' === $view ) {
		uasort( $prods, function ( $a, $b ) {
			return strcmp( $a[1], $b[1] ) ?: $b[5] <=> $a[5];
		} );
		$rows = array();
		foreach ( $prods as $p ) {
			$rows[] = array( $p[0], array( $p[1], '5%' === $p[1] ? 'ok' : ( '27%' === $p[1] ? 'warn' : '' ) ), $p[2], $p[3], $p[4], $p[5] );
		}
		bg_st_table( 'ÁFA bontás termékenként', array( array( 'Termék', 'text' ), array( 'ÁFA-kulcs', 'pill' ), array( 'Darabszám', 'qty' ), array( 'Nettó', 'ft' ), array( 'ÁFA', 'ft' ), array( 'Bruttó', 'ft' ) ), $rows );
	} else {
		$all  = wc_get_products( array( 'limit' => 1000, 'status' => array( 'publish', 'draft', 'private', 'pending' ), 'orderby' => 'title', 'order' => 'ASC' ) );
		$rows = array();
		$cnt  = array();
		foreach ( $all as $p ) {
			$v                     = bg_vat_for_product( $p->get_id() );
			$lbl                   = bg_vat_label( $v );
			$cnt[ $lbl ]           = ( $cnt[ $lbl ] ?? 0 ) + 1;
			$rows[ $lbl . $p->get_name() . $p->get_id() ] = array( array( $p->get_name(), get_edit_post_link( $p->get_id(), 'raw' ) ), bg_st_product_cat( $p->get_id() ), array( $lbl, '5%' === $lbl ? 'ok' : ( '27%' === $lbl ? 'warn' : '' ) ), 'termék' === $v['source'] ? 'a terméknél megadva' : ( 'kategória' === $v['source'] ? 'a kategóriától' : 'alapértelmezett (27%)' ), 'publish' === $p->get_status() ? 'aktív' : 'inaktív' );
		}
		ksort( $rows );
		$sumtxt = array();
		foreach ( $cnt as $k => $c ) {
			$sumtxt[] = $k . ': ' . $c;
		}
		echo '<div class="bg-note">A kulcsot a <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ) . '">kategóriánál</a> (minden termékére) vagy a termék szerkesztőjében, az Általános fülön lehet módosítani, és az <a href="' . esc_url( admin_url( 'admin.php?page=bg-stock' ) ) . '">Eladható mennyiség</a> táblában is. ' . esc_html( implode( ' · ', $sumtxt ) ) . '</div>';
		bg_st_table( 'Termékek ÁFA-besorolása', array( array( 'Termék', 'link' ), array( 'Kategória', 'muted' ), array( 'ÁFA-kulcs', 'pill' ), array( 'Forrás', 'muted' ), array( 'Állapot', 'muted' ) ), array_values( $rows ) );
	}
	echo '<p class="bg-muted" style="font-size:12px">A webshop az árakat bruttóban kezeli, a WooCommerce adószámítása ki van kapcsolva; a nettó és az ÁFA itt a bruttó árból, a termék ÁFA-kulcsával számolt érték. A szállítási díj 27%-kal szerepel. Az ajándékkártya többcélú utalvány: eladáskor nem keletkezik ÁFA, a beváltáskor a megvett termék kulcsa érvényes. A hivatalos ÁFA-analitika a számlázz.hu számláiból készül; a besorolást a könyvelő hagyja jóvá.</p>';
	echo '</div>';
}
