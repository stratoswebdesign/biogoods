<?php
/**
 * Jogi oldalak és online elállási funkció.
 *
 * - Jogi oldalak: ÁSZF (/aszf/), Adatkezelési tájékoztató (/adatkezeles/), Süti-tájékoztató (/sutik/),
 *   Elállás a szerződéstől (/elallas/). A szövegek forrása a `data/legal/*.html` (a Selyemgubó által küldött,
 *   kitöltött dokumentumok); a telepítő „Jogi oldalak frissítése” gombja írja be őket az oldalakba.
 *   Az oldalak utána a WordPressben is szerkeszthetők.
 * - Elállási funkció (45/2014. Korm. rendelet 22. § (1a)–(1c), 2026. június 19-től kötelező):
 *   „Elállás a szerződéstől” oldal, a láblécben és a Fiókom rendelései mellett mindig elérhető;
 *   név, rendelésszám, e-mail-cím, az érintett termékek; küldés az „Elállás megerősítése” gombbal.
 *   A beküldés után azonnal megy a vásárlónak az átvételi elismervény e-mailben (tartós adathordozó)
 *   a nyilatkozat tartalmával, napjával és időpontjával; a bolt e-mailt kap, a rendeléshez megjegyzés
 *   kerül, a nyilatkozat pedig a WooCommerce → Elállási nyilatkozatok listában marad meg.
 */

defined( 'ABSPATH' ) || exit;

const BG_LEGAL_PAGES = array(
	'aszf'        => 'Általános Szerződési Feltételek',
	'adatkezeles' => 'Adatkezelési tájékoztató',
	'sutik'       => 'Süti-tájékoztató',
	'elallas'     => 'Elállás a szerződéstől',
);

/** A jogi oldalak tartalma a data/legal mappából (az elállási oldalé a rövidkód). */
function bg_legal_source( $slug ) {
	if ( 'elallas' === $slug ) {
		$file = BG_CORE_DIR . '/data/legal/elallas-bevezeto.html';
		$intro = is_readable( $file ) ? file_get_contents( $file ) : '';
		return $intro . "\n[bg_elallas]";
	}
	$file = BG_CORE_DIR . '/data/legal/' . $slug . '.html';
	return is_readable( $file ) ? file_get_contents( $file ) : '';
}

/**
 * Oldalak létrehozása / frissítése. A WordPress-tartalmat használják (sablon: 'woo'), nem a demó aszf.html-t.
 *
 * @return string Összefoglaló a telepítőnek.
 */
function bg_legal_install() {
	$done = array();
	foreach ( BG_LEGAL_PAGES as $slug => $title ) {
		$content = bg_legal_source( $slug );
		if ( '' === trim( $content ) ) {
			continue;
		}
		$page = get_page_by_path( $slug );
		$data = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => '<div class="bg-legal' . ( 'elallas' === $slug ? ' bg-withdraw' : '' ) . '">' . "\n" . $content . "\n</div>",
		);
		if ( $page ) {
			$data['ID'] = $page->ID;
			$id         = wp_update_post( wp_slash( $data ) );
		} else {
			$id = wp_insert_post( wp_slash( $data ) );
		}
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_bg_demo_page', 'woo' );
			$done[ $slug ] = $id;
		}
	}
	if ( isset( $done['aszf'] ) ) {
		update_option( 'woocommerce_terms_page_id', $done['aszf'] );
	}
	if ( isset( $done['adatkezeles'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $done['adatkezeles'] );
	}
	if ( function_exists( 'bg_catalog_flush' ) ) {
		bg_catalog_flush();
	}
	return 'Jogi oldalak frissítve: ' . implode( ', ', array_map( function ( $s ) { return '/' . $s . '/'; }, array_keys( $done ) ) ) . '.';
}

/* Pénztár: az ÁSZF-jelölőnégyzet szövege az adatkezelési tájékoztatóval együtt. */
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', function () {
	if ( bg_is_en() ) {
		return 'I have read and accept the [terms] and I have read the <a href="' . esc_url( home_url( '/adatkezeles/' ) ) . '" target="_blank">privacy notice</a>.';
	}
	return 'Elolvastam és elfogadom az [terms], valamint megismertem az <a href="' . esc_url( home_url( '/adatkezeles/' ) ) . '" target="_blank">adatkezelési tájékoztatót</a>.';
} );
add_filter( 'woocommerce_get_privacy_policy_text', function ( $text, $type ) {
	if ( 'checkout' === $type ) {
		return bg_t( 'A rendelés teljesítéséhez szükséges adataidat az [privacy_policy] szerint kezeljük.' );
	}
	return $text;
}, 10, 2 );

/* SimplePay: az adattovábbítási nyilatkozat a fizetési mód leírásában (a SimplePay elfogadási feltétele). */
add_filter( 'woocommerce_gateway_description', function ( $desc, $gateway_id ) {
	if ( false === stripos( (string) $gateway_id, 'simple' ) || false !== stripos( (string) $desc, 'adatfeldolgozó' ) || false !== stripos( (string) $desc, 'data processor' ) ) {
		return $desc;
	}
	if ( bg_is_en() ) {
		return $desc . '<p class="bg-sp-note" style="font-size:13px;margin-top:8px">I acknowledge that the following personal data stored in the user database of ' .
			esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . ' by the data controller Selyemgubó Szociális Szövetkezet (3715 Gesztely, Aradi utca 22., Hungary) will be transferred to SimplePay Zrt. as data processor: name, e-mail address, phone number, billing address, order ID and order total. ' .
			'The nature and purpose of the data processing activity performed by the data processor can be found in the SimplePay Privacy Policy: <a href="https://simplepay.hu/vasarlo-aszf/" target="_blank" rel="noopener">simplepay.hu/vasarlo-aszf</a></p>';
	}
	$text = 'Tudomásul veszem, hogy a Selyemgubó Szociális Szövetkezet (3715 Gesztely, Aradi utca 22.) adatkezelő által a ' .
		esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . ' felhasználói adatbázisában tárolt alábbi személyes adataim átadásra kerülnek a SimplePay Zrt., mint adatfeldolgozó részére: név, e-mail-cím, telefonszám, számlázási cím, a rendelés azonosítója és összege. ' .
		'Az adatfeldolgozó által végzett adatfeldolgozási tevékenység jellege és célja a SimplePay Adatkezelési tájékoztatóban tekinthető meg: <a href="https://simplepay.hu/vasarlo-aszf/" target="_blank" rel="noopener">simplepay.hu/vasarlo-aszf</a>';
	return $desc . '<p class="bg-sp-note" style="font-size:13px;margin-top:8px">' . $text . '</p>';
}, 10, 2 );

/* ---------------- Elállási nyilatkozatok ---------------- */

add_action( 'init', function () {
	register_post_type(
		'bg_withdrawal',
		array(
			'labels'          => array(
				'name'          => 'Elállási nyilatkozatok',
				'singular_name' => 'Elállási nyilatkozat',
				'menu_name'     => 'Elállási nyilatkozatok',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'woocommerce',
			'capability_type' => 'shop_order',
			'map_meta_cap'    => true,
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'supports'        => array( 'title', 'editor' ),
		)
	);
} );

/** Az elállási oldal URL-je (rendelésszámmal előtöltve). */
function bg_withdrawal_url( $order_number = '' ) {
	$url = home_url( '/elallas/' );
	return $order_number ? add_query_arg( 'rendeles', rawurlencode( (string) $order_number ), $url ) : $url;
}

/* Fiókom → Rendelések: „Elállás” gomb a rendelés mellett (az elállási időszak alatt, a rendeléstől 30 napig). */
add_filter( 'woocommerce_my_account_my_orders_actions', function ( $actions, $order ) {
	$created = $order->get_date_created();
	if ( $created && ( time() - $created->getTimestamp() ) < 30 * DAY_IN_SECONDS && ! $order->has_status( array( 'cancelled', 'refunded', 'failed' ) ) ) {
		$actions['bg_withdraw'] = array(
			'url'  => bg_withdrawal_url( $order->get_order_number() ),
			'name' => bg_t( 'Elállás a szerződéstől' ),
		);
	}
	return $actions;
}, 10, 2 );

/** Rendelés keresése a vásárló által beírt számmal (a # és a szóközök nem számítanak). */
function bg_withdrawal_find_order( $number, $email ) {
	$number = preg_replace( '/[^0-9A-Za-z-]/', '', (string) $number );
	if ( '' === $number || ! ctype_digit( $number ) ) {
		return null;
	}
	$order = wc_get_order( (int) $number );
	if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
		return null;
	}
	return 0 === strcasecmp( trim( $order->get_billing_email() ), trim( $email ) ) ? $order : null;
}

/** A bolt értesítési címei (az „Új rendelés” e-mail címzettjei). */
function bg_withdrawal_shop_recipients() {
	$s  = get_option( 'woocommerce_new_order_settings', array() );
	$to = ! empty( $s['recipient'] ) ? $s['recipient'] : get_option( 'admin_email' );
	return $to;
}

/** Az elállási nyilatkozat szöveges összefoglalója (e-mailhez és a rendelési megjegyzéshez). */
function bg_withdrawal_summary( $d ) {
	$lines   = array();
	$lines[] = bg_t( 'Nyilatkozat: elállok a szerződéstől.' );
	$lines[] = bg_t( 'Név:' ) . ' ' . $d['name'];
	$lines[] = bg_t( 'Rendelésszám:' ) . ' ' . $d['order'];
	$lines[] = bg_t( 'E-mail-cím (a visszaigazoláshoz):' ) . ' ' . $d['email'];
	$lines[] = bg_t( 'Érintett termékek:' ) . ' ' . ( '' !== $d['items'] ? $d['items'] : bg_t( 'a rendelés egésze' ) );
	if ( '' !== $d['note'] ) {
		$lines[] = bg_t( 'Megjegyzés:' ) . ' ' . $d['note'];
	}
	$lines[] = bg_t( 'Megküldés időpontja:' ) . ' ' . $d['time'];
	return implode( "\n", $lines );
}

add_action( 'admin_post_nopriv_bg_withdraw', 'bg_withdrawal_handle' );
add_action( 'admin_post_bg_withdraw', 'bg_withdrawal_handle' );

function bg_withdrawal_handle() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nyilvános űrlap, oldalgyorsítótár mellett a nonce elavulna; védelem: csapda mező + IP-korlát
	$back = bg_withdrawal_url();
	$get  = function ( $k, $max = 200 ) {
		return isset( $_POST[ $k ] ) ? mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) ), 0, $max ) : '';
	};
	if ( '' !== $get( 'bg_website' ) ) { // csapda mező: robot
		wp_safe_redirect( $back );
		exit;
	}
	$d = array(
		'name'  => $get( 'bg_name', 120 ),
		'order' => ltrim( $get( 'bg_order', 40 ), "# \t" ),
		'email' => sanitize_email( $get( 'bg_email', 160 ) ),
		'items' => $get( 'bg_items', 1000 ),
		'note'  => $get( 'bg_note', 1000 ),
	);
	// phpcs:enable
	if ( '' === $d['name'] || '' === $d['order'] || ! is_email( $d['email'] ) ) {
		wp_safe_redirect( add_query_arg( array( 'hiba' => 1, 'rendeles' => rawurlencode( $d['order'] ) ), $back ) );
		exit;
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'bg_wd_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 10 ) {
		wp_safe_redirect( add_query_arg( 'hiba', 2, $back ) );
		exit;
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$now       = new DateTimeImmutable( 'now', wp_timezone() );
	$d['time'] = $now->format( 'Y. m. d. H:i:s' ) . ' (' . wp_timezone_string() . ')';
	$order     = bg_withdrawal_find_order( $d['order'], $d['email'] );
	$mine      = bg_withdrawal_summary( $d ); // a vásárló nyelvén
	$summary   = BG_I18n::in( 'hu', function () use ( $d ) {
		return bg_withdrawal_summary( $d );
	} );
	if ( bg_is_en() ) {
		$summary .= "\nNyelv: angol (az elismervényt angolul kapta)";
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'bg_withdrawal',
			'post_status'  => 'private',
			'post_title'   => 'Elállás – #' . $d['order'] . ' – ' . $d['name'] . ( $order ? '' : ' (nem azonosított rendelés)' ),
			'post_content' => $summary,
		)
	);
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_bg_order_id', $order ? $order->get_id() : 0 );
		if ( bg_is_en() ) {
			update_post_meta( $post_id, '_bg_summary_en', wp_slash( $mine ) );
		}
		update_post_meta( $post_id, '_bg_received', $now->format( DATE_ATOM ) );
	}
	if ( $order ) {
		$order->add_order_note( "Elállási nyilatkozat érkezett az online elállási funkcióval.\n" . $summary );
		$order->update_meta_data( '_bg_withdrawal', $now->format( DATE_ATOM ) );
		$order->save();
	}

	$shop    = get_bloginfo( 'name' );
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	// Átvételi elismervény a vásárlónak (tartós adathordozó: e-mail)
	$body = "Kedves {$d['name']}!\n\nMegkaptuk az elállási nyilatkozatodat. Ez az e-mail az átvételi elismervény, amely tartalmazza a nyilatkozatod tartalmát, valamint a megküldés napját és időpontját.\n\n" .
		$summary . "\n\nA vételárat az elállás kézhezvételétől számított 14 napon belül, az eredeti fizetési móddal térítjük vissza, az Általános Szerződési Feltételek 9–10. pontja szerint. Ha az áru visszaküldésével kapcsolatban teendőd van, rövidesen felvesszük veled a kapcsolatot.\n\n" .
		"Üdvözlettel:\n{$shop}\nSelyemgubó Szociális Szövetkezet · 3715 Gesztely, Aradi utca 22.\n" . home_url( '/' );
	if ( bg_is_en() ) {
		$body = "Dear {$d['name']},\n\nWe have received your withdrawal statement. This e-mail is your acknowledgement of receipt. It contains the content of your statement and the date and time it was sent.\n\n" .
			$mine . "\n\nWe will refund the purchase price within 14 days of receiving your withdrawal, using the original payment method, in accordance with sections 9–10 of the Terms and Conditions. If there is anything you need to do about returning the goods, we will contact you shortly.\n\n" .
			"Kind regards,\n{$shop}\nSelyemgubó Szociális Szövetkezet · 3715 Gesztely, Aradi utca 22., Hungary\n" . home_url( '/' );
	}
	wp_mail( $d['email'], bg_t( 'Elállási nyilatkozatod megérkezett' ) . ' – #' . $d['order'], $body, $headers );
	// Értesítés a boltnak
	$admin = "Elállási nyilatkozat érkezett a webshopon keresztül.\n\n" . $summary . "\n\n" .
		( $order ? 'Rendelés: ' . $order->get_edit_order_url() : 'A rendelésszám és az e-mail-cím nem egyezett meglévő rendeléssel – kézzel kell azonosítani. A nyilatkozat ettől még érvényesen megérkezett.' ) .
		"\n\nAz elállási nyilatkozatok listája: " . admin_url( 'edit.php?post_type=bg_withdrawal' );
	wp_mail( bg_withdrawal_shop_recipients(), 'Elállási nyilatkozat – #' . $d['order'] . ' – ' . $d['name'], $admin, array_merge( $headers, array( 'Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>' ) ) );

	$token = wp_hash( $post_id . '|' . $d['email'] );
	wp_safe_redirect( add_query_arg( array( 'elkuldve' => $post_id, 'k' => substr( $token, 0, 16 ) ), $back ) );
	exit;
}

/* Rövidkód: [bg_elallas] – az elállási űrlap, illetve beküldés után az átvételi elismervény. */
add_shortcode( 'bg_elallas', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( ! headers_sent() ) {
		nocache_headers();
	}
	if ( isset( $_GET['elkuldve'], $_GET['k'] ) ) {
		$id   = absint( $_GET['elkuldve'] );
		$post = $id ? get_post( $id ) : null;
		if ( $post && 'bg_withdrawal' === $post->post_type ) {
			preg_match( '/E-mail-cím[^:]*: (.+)/u', $post->post_content, $m );
			$ok = $m && hash_equals( substr( wp_hash( $id . '|' . trim( $m[1] ) ), 0, 16 ), sanitize_text_field( wp_unslash( $_GET['k'] ) ) );
			if ( $ok ) {
				return '<div class="receipt" role="status"><h2 style="margin-top:0">' . esc_html( bg_t( 'Megkaptuk az elállási nyilatkozatodat' ) ) . '</h2><p>' . esc_html( bg_t( 'Az átvételi elismervényt elküldtük a megadott e-mail-címre. A nyilatkozat tartalma:' ) ) . '</p><pre style="white-space:pre-wrap;font:inherit">' . esc_html( ( bg_is_en() ? get_post_meta( $id, '_bg_summary_en', true ) : '' ) ?: $post->post_content ) . '</pre></div>';
			}
		}
	}
	$order = isset( $_GET['rendeles'] ) ? sanitize_text_field( wp_unslash( $_GET['rendeles'] ) ) : '';
	$err   = isset( $_GET['hiba'] ) ? absint( $_GET['hiba'] ) : 0;
	// phpcs:enable
	$user  = wp_get_current_user();
	$name  = $user && $user->ID ? trim( $user->first_name . ' ' . $user->last_name ) : '';
	$email = $user && $user->ID ? $user->user_email : '';

	$h  = '';
	if ( 1 === $err ) {
		$h .= '<p class="err" role="alert">' . esc_html( bg_t( 'Kérjük, add meg a neved, a rendelésszámot és egy érvényes e-mail-címet.' ) ) . '</p>';
	} elseif ( 2 === $err ) {
		$h .= '<p class="err" role="alert">' . esc_html( bg_t( 'Túl sok beküldés érkezett erről a hálózatról. Kérjük, próbáld újra egy óra múlva, vagy írj nekünk e-mailben.' ) ) . '</p>';
	}
	$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	$h .= '<input type="hidden" name="action" value="bg_withdraw">' . ( bg_is_en() ? '<input type="hidden" name="lang" value="en">' : '' );
	$h .= '<p style="margin:0"><strong>' . esc_html( bg_t( 'Nyilatkozat:' ) ) . '</strong> ' . esc_html( bg_t( 'elállok az alább megjelölt szerződéstől (rendeléstől).' ) ) . '</p>';
	$h .= '<label>' . esc_html( bg_t( 'Név' ) ) . ' *<input type="text" name="bg_name" required autocomplete="name" value="' . esc_attr( $name ) . '"></label>';
	$h .= '<label>' . esc_html( bg_t( 'Rendelésszám' ) ) . ' *<input type="text" name="bg_order" required inputmode="numeric" placeholder="' . esc_attr( bg_t( 'pl. 1234' ) ) . '" value="' . esc_attr( $order ) . '"></label>';
	$h .= '<label>' . esc_html( bg_t( 'E-mail-cím, ahová az elállás visszaigazolását kéred' ) ) . ' *<input type="email" name="bg_email" required autocomplete="email" value="' . esc_attr( $email ) . '"></label>';
	$h .= '<label>' . esc_html( bg_t( 'Mely termékektől állsz el?' ) ) . ' <span style="font-weight:400">' . esc_html( bg_t( '(Ha üresen hagyod, a teljes rendeléstől.)' ) ) . '</span><textarea name="bg_items" rows="3"></textarea></label>';
	$h .= '<label>' . esc_html( bg_t( 'Megjegyzés' ) ) . ' <span style="font-weight:400">' . esc_html( bg_t( '(nem kötelező)' ) ) . '</span><textarea name="bg_note" rows="2"></textarea></label>';
	$h .= '<label class="hp" aria-hidden="true">Weboldal<input type="text" name="bg_website" tabindex="-1" autocomplete="off"></label>';
	$h .= '<button type="submit" class="btn btn-gold">' . esc_html( bg_t( 'Elállás megerősítése' ) ) . '</button>';
	$h .= '</form>';
	return $h;
} );

/* Az elállási oldal soha ne kerüljön oldalgyorsítótárba (Kinsta: Cache-Control alapján). */
add_action( 'template_redirect', function () {
	if ( is_page( 'elallas' ) ) {
		nocache_headers();
	}
} );
