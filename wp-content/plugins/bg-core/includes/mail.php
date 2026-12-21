<?php
/**
 * E-mail küldés SMTP-n keresztül (visszaigazoló e-mailek a vevőknek).
 *
 * A WooCommerce a vevőnek a „Megrendelés feldolgozása” e-mailt küldi, feladó: mangalica@bio-goods.hu.
 * A tárhely (Kinsta) saját levélküldője ezt a feladót nem hitelesítheti (SPF/DKIM), ezért a levél
 * gyakran a spambe kerül vagy el sem jut. Megoldás: a bio-goods.hu postafiók SMTP-szerverén át küldünk.
 * A beállítás a Bolt adatai oldalon (csak adminisztrátor), a jelszót az adminisztrátor írja be.
 * wp-config.php-ban is megadható: BG_SMTP_HOST, BG_SMTP_PORT, BG_SMTP_USER, BG_SMTP_PASS, BG_SMTP_SECURE.
 */

defined( 'ABSPATH' ) || exit;

function bg_smtp_settings() {
	$o = (array) get_option( 'bg_smtp', array() );
	$c = function ( $k, $def = '' ) use ( $o ) {
		$const = 'BG_SMTP_' . strtoupper( $k );
		return defined( $const ) ? constant( $const ) : ( $o[ $k ] ?? $def );
	};
	return array(
		'host'   => (string) $c( 'host' ),
		'port'   => (int) $c( 'port', 465 ),
		'user'   => (string) $c( 'user' ),
		'pass'   => (string) $c( 'pass' ),
		'secure' => (string) $c( 'secure', 'ssl' ),
	);
}

add_action( 'phpmailer_init', function ( $mailer ) {
	$s = bg_smtp_settings();
	if ( '' === $s['host'] || '' === $s['user'] ) {
		return; // Nincs beállítva: marad a tárhely levélküldője.
	}
	$mailer->isSMTP();
	$mailer->Host       = $s['host'];
	$mailer->Port       = $s['port'] ?: 465;
	$mailer->SMTPAuth   = true;
	$mailer->Username   = $s['user'];
	$mailer->Password   = $s['pass'];
	$mailer->SMTPSecure = in_array( $s['secure'], array( 'ssl', 'tls' ), true ) ? $s['secure'] : '';
	$mailer->CharSet    = 'UTF-8';
	// A feladó a hitelesített postafiók legyen, különben a szerver elutasíthatja.
	if ( is_email( $s['user'] ) && strtolower( $mailer->From ) !== strtolower( $s['user'] ) ) {
		$mailer->Sender = $s['user'];
	}
} );

/* Hibanapló: az utolsó sikertelen küldés oka a Bolt adatai oldalon látszik. */
add_action( 'wp_mail_failed', function ( $err ) {
	update_option( 'bg_mail_last_error', array( 'time' => time(), 'msg' => $err->get_error_message() ), false );
} );

/** Beállító panel (a Bolt adatai oldalon). */
function bg_smtp_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = bg_smtp_settings();
	$err  = get_option( 'bg_mail_last_error' );
	$lock = defined( 'BG_SMTP_HOST' );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>E-mail küldés (visszaigazoló e-mailek)</h2><span class="bg-pill ' . ( $s['host'] ? 'ok' : 'warn' ) . '">' . ( $s['host'] ? 'SMTP: ' . esc_html( $s['host'] ) : 'Tárhely levélküldője' ) . '</span></div>';
	echo '<p>A vevő a rendelés után automatikusan visszaigazoló e-mailt kap (WooCommerce: „Megrendelés feldolgozása”), a feladó <strong>' . esc_html( get_option( 'woocommerce_email_from_address' ) ) . '</strong>. Hogy ne a spambe kerüljön, a bio-goods.hu postafiók SMTP-szerverén át érdemes küldeni: írd be a postafiók adatait (a tárhelyszolgáltató adja meg).</p>';
	if ( $lock ) {
		echo '<p class="bg-muted">A beállítás a wp-config.php-ban van megadva.</p>';
	} else {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bg-row">';
		wp_nonce_field( 'bg_smtp_save' );
		echo '<input type="hidden" name="action" value="bg_smtp_save">';
		echo '<label>SMTP-szerver<input type="text" name="host" value="' . esc_attr( $s['host'] ) . '" placeholder="pl. mail.bio-goods.hu"></label>';
		echo '<label>Port<input type="number" name="port" value="' . esc_attr( $s['port'] ) . '" style="width:90px"></label>';
		echo '<label>Titkosítás<select name="secure"><option value="ssl"' . selected( $s['secure'], 'ssl', false ) . '>SSL (465)</option><option value="tls"' . selected( $s['secure'], 'tls', false ) . '>TLS (587)</option><option value=""' . selected( $s['secure'], '', false ) . '>nincs</option></select></label>';
		echo '<label>Felhasználónév (e-mail cím)<input type="text" name="user" value="' . esc_attr( $s['user'] ) . '" autocomplete="off"></label>';
		echo '<label>Jelszó<input type="password" name="pass" value="" placeholder="' . ( $s['pass'] ? '•••••• (változatlan)' : '' ) . '" autocomplete="new-password"></label>';
		echo '<button class="button button-primary">Mentés</button><button class="button" name="test" value="1">Mentés és teszt e-mail nekem</button></form>';
	}
	if ( is_array( $err ) && ! empty( $err['msg'] ) ) {
		echo '<p class="bg-note" style="margin-top:12px">Utolsó sikertelen küldés (' . esc_html( wp_date( 'Y. m. d. H:i', $err['time'] ) ) . '): ' . esc_html( $err['msg'] ) . '</p>';
	}
	echo '</section>';
}

add_action( 'admin_post_bg_smtp_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Nincs jogosultság.' );
	}
	check_admin_referer( 'bg_smtp_save' );
	$p   = wp_unslash( $_POST );
	$old = (array) get_option( 'bg_smtp', array() );
	$new = array(
		'host'   => sanitize_text_field( $p['host'] ?? '' ),
		'port'   => absint( $p['port'] ?? 465 ),
		'user'   => sanitize_text_field( $p['user'] ?? '' ),
		'pass'   => '' !== (string) ( $p['pass'] ?? '' ) ? (string) $p['pass'] : (string) ( $old['pass'] ?? '' ),
		'secure' => in_array( $p['secure'] ?? '', array( 'ssl', 'tls', '' ), true ) ? $p['secure'] : 'ssl',
	);
	update_option( 'bg_smtp', $new, false );
	$msg = 'E-mail beállítás mentve.';
	if ( ! empty( $p['test'] ) ) {
		delete_option( 'bg_mail_last_error' );
		$to  = wp_get_current_user()->user_email;
		$ok  = wp_mail( $to, 'Bio-Goods webshop – teszt e-mail', "Ez egy teszt e-mail a webshop levélküldéséről.\n\nHa megkaptad, a vevők visszaigazoló e-mailjei is így mennek ki." );
		$msg = $ok ? 'Teszt e-mail elküldve ide: ' . $to . '. Nézd meg a postafiókot (a spam mappát is).' : 'A teszt e-mail nem ment el, lásd a hibaüzenetet lent.';
	}
	set_transient( 'bg_con_msg_' . get_current_user_id(), $msg, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=bg-shop' ) );
	exit;
} );
