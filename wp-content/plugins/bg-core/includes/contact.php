<?php
/**
 * Kapcsolat és céges ajánlatkérés űrlapja: e-mail a bolt értesítési címeire.
 *
 * Nyilvános űrlap teljes oldalas gyorsítótár mögött, ezért nonce helyett csapdamező és IP-korlát védi,
 * ahogy az elállási űrlapot is (legal.php).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_bg_contact', 'bg_contact_handle' );
add_action( 'wp_ajax_nopriv_bg_contact', 'bg_contact_handle' );

function bg_contact_handle() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- lásd a fájl elejét
	$line = function ( $k, $max = 160 ) {
		return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ) : '';
	};
	$text = function ( $k ) {
		return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) ), 0, 5000 ) : '';
	};
	// phpcs:enable
	$biz = 'cegeknek' === $line( 'form' );
	$ok  = $biz ? bg_t( 'Köszönjük, megkaptuk. Hamarosan jelentkezünk az ajánlattal.' ) : bg_t( 'Köszönjük, megkaptuk az üzenetedet. Hamarosan válaszolunk.' );
	if ( '' !== $line( 'bg_website' ) ) { // csapdamező: robot
		wp_send_json_success( array( 'message' => $ok ) );
	}

	$name  = $line( 'name' );
	$email = sanitize_email( $line( 'email' ) );
	$body  = $text( $biz ? 'note' : 'msg' );
	if ( '' === $name || ! is_email( $email ) || ( $biz ? '' === $line( 'company' ) : '' === $body ) ) {
		wp_send_json_error( array( 'message' => bg_t( 'Kérjük, töltsd ki a kötelező mezőket, és ellenőrizd az e-mail-címet.' ) ), 400 );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'bg_ct_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 10 ) {
		wp_send_json_error( array( 'message' => bg_t( 'Túl sok üzenet érkezett innen rövid idő alatt. Hívj minket a 06 70 947 0077-es számon.' ) ), 429 );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$rows = $biz
		? array( 'Cégnév' => $line( 'company' ), 'Kapcsolattartó' => $name, 'E-mail' => $email, 'Telefon' => $line( 'phone', 40 ), 'Miben segíthetünk' => $line( 'type' ), 'Település' => $line( 'town' ) )
		: array( 'Név' => $name, 'E-mail' => $email, 'Téma' => $line( 'topic' ) );
	if ( bg_is_en() ) {
		$rows['Nyelv'] = 'angol (az angol webshopból írt, angolul érdemes válaszolni)';
	}
	$msg = '';
	foreach ( $rows as $label => $value ) {
		$msg .= '' !== $value ? $label . ': ' . $value . "\n" : '';
	}
	$msg    .= "\n" . ( '' !== $body ? $body : '(nem írt megjegyzést)' ) . "\n\n--\nA webshop űrlapjáról érkezett: " . bg_hu_url( $biz ? '/cegeknek/' : '/kapcsolat/' );
	$subject = $biz ? 'Céges ajánlatkérés: ' . $rows['Cégnév'] : 'Üzenet a webshopból: ' . ( $rows['Téma'] ?: $name );
	$sent    = wp_mail(
		bg_withdrawal_shop_recipients(),
		$subject,
		$msg,
		array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . str_replace( array( '<', '>', ',', '"' ), '', $name ) . ' <' . $email . '>' )
	);
	if ( ! $sent ) {
		wp_send_json_error( array( 'message' => bg_t( 'Most nem sikerült elküldeni. Hívj minket a 06 70 947 0077-es számon, vagy írj a mangalica@bio-goods.hu címre.' ) ), 500 );
	}
	wp_send_json_success( array( 'message' => $ok ) );
}
