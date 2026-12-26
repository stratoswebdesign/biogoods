<?php
/**
 * Bio-Goods Admin → Bolt adatai → Angol fordítások.
 *
 * A még lefordítatlan (új vagy átírt) termékszövegek listája, beviteli mezőkkel, és az angol webshop kapcsolója.
 * A beírt fordítások a `bg_en_custom` opcióba kerülnek, és elsőbbséget kapnak a bővítmény szótáraival szemben.
 */

defined( 'ABSPATH' ) || exit;

/** Van-e teljes angol megfelelője egy szövegnek; a típus dönti el, melyik fordítási szabály érvényes rá. */
function bg_en_covered( $hu, $type ) {
	if ( bg_t_has( $hu ) ) {
		return true;
	}
	return BG_I18n::in( 'en', function () use ( $hu, $type ) {
		if ( 'list' === $type ) {
			return bg_en_list( $hu ) !== trim( $hu );
		}
		if ( 'pack' === $type || 'time' === $type ) { // számok, mértékegységek és a szabályból ismert szavak után nem marad magyar szó
			$en = 'pack' === $type ? bg_en_pack( $hu ) : bg_en_duration( $hu );
			return ! preg_match( '/\p{L}{2,}/u', preg_replace( '/\b(approx|pcs?|pairs?|packs?|slices?|tubs?|days?|months?|weeks?|hours?|years?|sliced|kg|g|ml|l)\b/u', '', $en ) );
		}
		return false;
	} );
}

/** Minden szöveg, ami az angol webshopban megjelenik és az adminból változhat: [ magyar, típus, hol ]. */
function bg_en_strings() {
	$out = array();
	$add = function ( $hu, $type, $where ) use ( &$out ) {
		$hu = trim( wp_strip_all_tags( (string) $hu ) );
		if ( '' !== $hu && ! isset( $out[ $hu ] ) && preg_match( '/\p{L}{2}/u', $hu ) ) {
			$out[ $hu ] = array( $hu, $type, $where );
		}
	};
	$notice = bg_notice();
	if ( $notice['on'] ) {
		$add( $notice['text'], 'text', 'Értesítősáv' );
	}
	foreach ( bg_catalog_products() as $p ) {
		$w = 'Termék: ' . $p['name'];
		$add( $p['name'], 'text', $w . ' (név)' );
		$add( $p['pack'], 'pack', $w . ' (kiszerelés)' );
		$add( $p['tag'] ?? '', 'text', $w . ' (címke)' );
		$add( $p['desc'] ?? '', 'text', $w . ' (leírás)' );
		$add( get_post_field( 'post_content', $p['wid'] ), 'text', $w . ' (leírás)' );
		$add( $p['ingr'] ?? '', 'list', $w . ' (összetevők)' );
		$add( $p['allergen'] ?? '', 'list', $w . ' (allergének)' );
		foreach ( $p['opts'] ?? array() as $o ) {
			$add( $o, 'text', $w . ' (választható kivitel)' );
		}
		$add( $p['optq'] ?? '', 'text', $w . ' (választás kérdése)' );
		$a = get_post_meta( $p['wid'], '_bg_adatlap', true );
		foreach ( is_array( $a ) ? $a : array() as $k => $v ) {
			if ( is_string( $v ) ) {
				$add( $v, in_array( $k, array( 'ossz', 'allerg' ), true ) ? 'list' : ( in_array( $k, array( 'szav', 'felb', 'fagyI' ), true ) ? 'time' : 'text' ), $w . ' (adatlap)' );
			}
		}
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) {
		$add( $t->name, 'text', 'Kategória' );
		$add( $t->description, 'text', 'Kategória: ' . $t->name . ' (leírás)' );
	}
	foreach ( BG_Delivery::areas() as $a ) {
		$add( $a['name'], 'text', 'Kiszállítási terület' );
	}
	return array_values( $out );
}

/** Azok a jogi oldalak, amelyeknek a magyar szövegét a WordPressben átírták, így az angol fordítás elavulhatott. */
function bg_en_legal_changed() {
	$norm    = function ( $html ) {
		return preg_replace( '/\s+/u', '', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	};
	$changed = array();
	foreach ( BG_LEGAL_PAGES as $slug => $title ) {
		$page = get_page_by_path( $slug );
		if ( $page && $norm( $page->post_content ) !== $norm( bg_legal_source( $slug ) ) ) {
			$changed[] = $title;
		}
	}
	return $changed;
}

function bg_con_en() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	$todo   = array_values( array_filter( bg_en_strings(), function ( $s ) {
		return ! bg_en_covered( $s[0], $s[1] );
	} ) );
	$custom = get_option( 'bg_en_custom', array() );
	$custom = is_array( $custom ) ? $custom : array();
	$legal  = bg_en_legal_changed();

	bg_con_head( 'Angol fordítások', 'A webshop angol változata a /en/ címen érhető el. Itt látszik, minek nincs még angol szövege.', '', true );
	$msg = get_transient( 'bg_con_msg_' . get_current_user_id() );
	delete_transient( 'bg_con_msg_' . get_current_user_id() );
	if ( $msg ) {
		echo '<div class="bg-msg">' . esc_html( $msg ) . '</div>';
	}
	if ( $legal ) {
		echo '<div class="bg-msg">Ezeknek az oldalaknak a magyar szövege eltér attól, amelyikből az angol fordítás készült: ' . esc_html( implode( ', ', $legal ) ) . '. Szóljatok a Stratos Webdesignnak, hogy az angol is frissüljön.</div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bg_con_en">';
	wp_nonce_field( 'bg_con_en' );

	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Angol webshop</h2><span class="bg-pill ' . ( bg_en_enabled() ? 'ok' : '' ) . '">' . ( bg_en_enabled() ? 'Látszik' : 'Kikapcsolva' ) . '</span></div>';
	echo '<div class="bg-row"><label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="on" value="1"' . checked( bg_en_enabled(), true, false ) . '> Az angol webshop elérhető</label>';
	if ( bg_en_enabled() ) {
		echo '<a class="button" href="' . esc_url( home_url( '/en/' ) ) . '" target="_blank">Angol webshop megnyitása</a>';
	}
	echo '<button class="button button-primary">Mentés</button></div><p class="bg-muted">Kikapcsolva a nyelvváltó eltűnik, és az angol címek a magyar oldalakra visznek.</p></section>';

	$row = function ( $i, $hu, $where, $en ) {
		echo '<tr><td>' . ( $where ? '<span class="bg-muted">' . esc_html( $where ) . '</span><br>' : '' ) . esc_html( $hu ) . '<input type="hidden" name="hu[' . (int) $i . ']" value="' . esc_attr( $hu ) . '"></td>';
		echo '<td><textarea name="en[' . (int) $i . ']" rows="' . ( mb_strlen( $hu ) > 70 ? 3 : 1 ) . '" style="width:100%" lang="en" aria-label="' . esc_attr( 'Angolul: ' . mb_substr( $hu, 0, 60 ) ) . '">' . esc_textarea( $en ) . '</textarea></td></tr>';
	};
	$i = 0;
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Még nincs angolul</h2><span class="bg-pill ' . ( $todo ? 'warn' : 'ok' ) . '">' . count( $todo ) . '</span></div>';
	if ( $todo ) {
		echo '<p class="bg-muted">Amíg üres, az angol webshopban is a magyar szöveg látszik (a leírás kimarad). Az összetevőket és az allergéneket pontosan, hiánytalanul írjátok be.</p>';
		echo '<table class="bg-t"><thead><tr><th style="width:50%">Magyarul</th><th>Angolul</th></tr></thead><tbody>';
		foreach ( $todo as $s ) {
			$row( $i++, $s[0], $s[2], '' );
		}
		echo '</tbody></table><p style="margin-top:16px"><button class="button button-primary">Fordítások mentése</button></p>';
	} else {
		echo '<p>Minden terméknek és feliratnak van angol szövege.</p>';
	}
	echo '</section>';
	if ( $custom ) {
		echo '<section class="bg-panel"><div class="bg-panel__head"><h2>Itt megadott fordítások</h2><span class="bg-pill">' . count( $custom ) . '</span></div><p class="bg-muted">Ha kitörlöd az angol szöveget, a fordítás törlődik.</p>';
		echo '<table class="bg-t"><thead><tr><th style="width:50%">Magyarul</th><th>Angolul</th></tr></thead><tbody>';
		foreach ( $custom as $hu => $en ) {
			$row( $i++, $hu, '', $en );
		}
		echo '</tbody></table><p style="margin-top:16px"><button class="button button-primary">Fordítások mentése</button></p></section>';
	}
	echo '</form></div>';
}

add_action( 'admin_post_bg_con_en', function () {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_con_en' );
	$custom = get_option( 'bg_en_custom', array() );
	$custom = is_array( $custom ) ? $custom : array();
	$hu     = isset( $_POST['hu'] ) ? (array) wp_unslash( $_POST['hu'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- lent tisztítjuk
	$en     = isset( $_POST['en'] ) ? (array) wp_unslash( $_POST['en'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( $hu as $i => $src ) {
		$src = trim( sanitize_textarea_field( (string) $src ) );
		$val = trim( sanitize_textarea_field( (string) ( $en[ $i ] ?? '' ) ) );
		if ( '' === $src ) {
			continue;
		}
		if ( '' === $val ) {
			unset( $custom[ $src ] );
		} else {
			$custom[ $src ] = $val;
		}
	}
	update_option( 'bg_en_custom', $custom );
	$on = ! empty( $_POST['on'] );
	update_option( 'bg_en_enabled', $on ? 'yes' : 'no' );
	BG_I18n::reset();
	bg_catalog_flush();
	bg_purge_page_cache();
	set_transient( 'bg_con_msg_' . get_current_user_id(), 'Mentve, a webshopban azonnal érvényes.', 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=bg-en' ) );
	exit;
} );
