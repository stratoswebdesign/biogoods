<?php
/**
 * E-mail küldés SMTP-n keresztül (visszaigazoló e-mailek a vevőknek).
 *
 * A feladó a webshop saját domainje (rendeles@bgmangalica.hu), a válaszok a mangalica@bio-goods.hu címre
 * mennek (Artúr, 2026-12-24). Így a hitelesítés (SPF/DKIM) a bgmangalica.hu DNS-ében, a Kinstában áll,
 * a küldést a Resend SMTP-szervere végzi. Amíg nincs beállítva, a tárhely levélküldője és a WooCommerce
 * feladója (mangalica@bio-goods.hu) marad.
 * A beállítás a Bolt adatai oldalon (csak adminisztrátor), a jelszót az adminisztrátor írja be.
 * wp-config.php-ban is megadható: BG_SMTP_HOST, BG_SMTP_PORT, BG_SMTP_USER, BG_SMTP_PASS, BG_SMTP_SECURE, BG_SMTP_FROM, BG_SMTP_REPLY.
 */

defined( 'ABSPATH' ) || exit;

const BG_MAIL_FROM  = 'rendeles@bgmangalica.hu';
const BG_MAIL_REPLY = 'mangalica@bio-goods.hu';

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
		'from'   => (string) $c( 'from', BG_MAIL_FROM ),
		'reply'  => (string) $c( 'reply', BG_MAIL_REPLY ),
	);
}

/** Csak teljes beállítással küldünk SMTP-n: jelszó nélkül minden levél elakadna. */
function bg_smtp_ready( $s ) {
	return '' !== $s['host'] && '' !== $s['user'] && '' !== $s['pass'];
}

add_action( 'phpmailer_init', function ( $mailer ) {
	$s = bg_smtp_settings();
	if ( ! bg_smtp_ready( $s ) ) {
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
	if ( ! is_email( $s['from'] ) ) {
		return;
	}
	// Minden levél a hitelesített címről megy, a WordPress saját levelei (pl. jelszócsere) is.
	$old  = strtolower( $mailer->From );
	$name = in_array( $mailer->FromName, array( '', 'WordPress' ), true ) ? 'Bio-Goods Mangalica' : $mailer->FromName;
	$mailer->setFrom( $s['from'], $name, false );
	$mailer->Sender = $s['from'];
	// Válaszcím: ahol a levél a vevőét adja meg (új rendelés, űrlapok), az marad. Ahol nincs, vagy csak
	// a feladó ismétlése, ott a bolt postafiókja.
	$keep = array_diff( array_map( 'strtolower', array_column( $mailer->getReplyToAddresses(), 0 ) ), array( $old, strtolower( $s['from'] ) ) );
	if ( ! $keep && is_email( $s['reply'] ) ) {
		$mailer->clearReplyTos();
		$mailer->addReplyTo( $s['reply'], 'Bio-Goods Mangalica' );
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
	$on   = bg_smtp_ready( $s );
	echo '<section class="bg-panel"><div class="bg-panel__head"><h2>E-mail küldés (visszaigazoló e-mailek)</h2><span class="bg-pill ' . ( $on ? 'ok' : 'warn' ) . '">' . ( $on ? 'SMTP: ' . esc_html( $s['host'] ) : 'Tárhely levélküldője' ) . '</span></div>';
	echo '<p>A vevő a rendelés után automatikusan visszaigazoló e-mailt kap, a feladó most <strong>' . esc_html( $on ? $s['from'] : get_option( 'woocommerce_email_from_address' ) ) . '</strong>. Hogy a levelek ne a spambe kerüljenek, a Resend szerverén át érdemes küldeni. Előfeltétel: a feladó domainje legyen hitelesítve a Resendben. A jelszó a Resend API-kulcsa.</p>';
	if ( $lock ) {
		echo '<p class="bg-muted">A beállítás a wp-config.php-ban van megadva.</p>';
	} else {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bg-row">';
		wp_nonce_field( 'bg_smtp_save' );
		echo '<input type="hidden" name="action" value="bg_smtp_save">';
		echo '<label>SMTP-szerver<input type="text" name="host" value="' . esc_attr( $s['host'] ?: 'smtp.resend.com' ) . '"></label>';
		echo '<label>Port<input type="number" name="port" value="' . esc_attr( $s['port'] ) . '" style="width:90px"></label>';
		echo '<label>Titkosítás<select name="secure"><option value="ssl"' . selected( $s['secure'], 'ssl', false ) . '>SSL (465)</option><option value="tls"' . selected( $s['secure'], 'tls', false ) . '>TLS (587)</option><option value=""' . selected( $s['secure'], '', false ) . '>nincs</option></select></label>';
		echo '<label>Felhasználónév<input type="text" name="user" value="' . esc_attr( $s['user'] ?: 'resend' ) . '" autocomplete="off"></label>';
		echo '<label>Jelszó (API-kulcs)<input type="password" name="pass" value="" placeholder="' . ( $s['pass'] ? '•••••• (változatlan)' : '' ) . '" autocomplete="new-password"></label>';
		echo '<label>Feladó<input type="email" name="from" value="' . esc_attr( $s['from'] ) . '"></label>';
		echo '<label>Válaszcím<input type="email" name="reply" value="' . esc_attr( $s['reply'] ) . '"></label>';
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
		'from'   => sanitize_email( $p['from'] ?? '' ) ?: BG_MAIL_FROM,
		'reply'  => sanitize_email( $p['reply'] ?? '' ) ?: BG_MAIL_REPLY,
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
