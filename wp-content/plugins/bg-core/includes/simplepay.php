<?php
/**
 * SimplePay online bankkártyás fizetés (API v2), saját bekötés.
 *
 * - Indítás: /start, a vásárló a SimplePay fizetőoldalára kerül.
 * - Visszatérés (back URL): aláírt r/s paraméter; a SimplePay által előírt üzenetek
 *   (sikeres / sikertelen / megszakított / időtúllépés + SimplePay tranzakcióazonosító).
 * - IPN: aláírás-ellenőrzés, a rendelés állapotának frissítése, aláírt visszaigazolás receiveDate-tel.
 * - Kétlépcsős fizetés, ha a kosárban súly szerint számolt termék van: a SimplePay csak zárol,
 *   a végleges terhelés (/finish) a lemért súlyok után, a rendelés „Teljesítve” állapotra
 *   állításakor vagy a rendelésműveletek közül indítva történik; lemondáskor a zárolás feloldódik.
 * - Visszatérítés (/refund) a WooCommerce saját visszatérítés-gombjáról.
 *
 * A kereskedői azonosító és a titkos kulcs a WooCommerce → Beállítások → Fizetések → SimplePay
 * oldalon adható meg; a kódban nincs kulcs.
 */

defined( 'ABSPATH' ) || exit;

const BG_SP_SDK = 'SimplePayV2.1_BGCore';

/* ---------------- alacsony szintű segédek ---------------- */

function bg_sp_settings() {
	$s = get_option( 'woocommerce_bg_simplepay_settings', array() );
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'sandbox'  => 'yes',
			'merchant' => '',
			'key'      => '',
			'twostep'  => 'auto',
			'debug'    => 'no',
		)
	);
}

function bg_sp_base() {
	return 'yes' === bg_sp_settings()['sandbox'] ? 'https://sandbox.simplepay.hu/payment/v2/' : 'https://secure.simplepay.hu/payment/v2/';
}

function bg_sp_sign( $body, $key = null ) {
	$key = null === $key ? trim( (string) bg_sp_settings()['key'] ) : $key;
	return base64_encode( hash_hmac( 'sha384', $body, $key, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- a SimplePay előírása
}

function bg_sp_check( $body, $signature, $key = null ) {
	if ( ! is_string( $signature ) || '' === $signature ) {
		return false;
	}
	return hash_equals( bg_sp_sign( $body, $key ), str_replace( ' ', '+', trim( $signature ) ) );
}

function bg_sp_salt() {
	return bin2hex( random_bytes( 16 ) );
}

function bg_sp_log( $msg ) {
	if ( 'yes' === bg_sp_settings()['debug'] && function_exists( 'wc_get_logger' ) ) {
		wc_get_logger()->info( $msg, array( 'source' => 'bg-simplepay' ) );
	}
}

/**
 * Aláírt kérés a SimplePay felé. Visszaad: array( 'ok' => bool, 'data' => array, 'error' => string ).
 */
function bg_sp_request( $endpoint, array $payload ) {
	$s = bg_sp_settings();
	if ( ! $s['merchant'] || ! $s['key'] ) {
		return array( 'ok' => false, 'data' => array(), 'error' => 'Hiányzik a SimplePay kereskedői azonosító vagy titkos kulcs.' );
	}
	$payload = array_merge(
		array(
			'salt'       => bg_sp_salt(),
			'merchant'   => $s['merchant'],
			'sdkVersion' => BG_SP_SDK . '_' . BG_CORE_VERSION,
		),
		$payload
	);
	$body = wp_json_encode( $payload );
	bg_sp_log( $endpoint . ' → ' . $body );
	$res = wp_remote_post(
		bg_sp_base() . $endpoint,
		array(
			'timeout' => 30,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Signature'    => bg_sp_sign( $body ),
			),
			'body'    => $body,
		)
	);
	if ( is_wp_error( $res ) ) {
		return array( 'ok' => false, 'data' => array(), 'error' => 'Kapcsolódási hiba: ' . $res->get_error_message() );
	}
	$raw  = wp_remote_retrieve_body( $res );
	$data = json_decode( $raw, true );
	bg_sp_log( $endpoint . ' ← ' . wp_remote_retrieve_response_code( $res ) . ' ' . $raw );
	if ( ! is_array( $data ) ) {
		return array( 'ok' => false, 'data' => array(), 'error' => 'Érvénytelen válasz (HTTP ' . wp_remote_retrieve_response_code( $res ) . ').' );
	}
	if ( ! empty( $data['errorCodes'] ) ) {
		return array( 'ok' => false, 'data' => $data, 'error' => 'SimplePay hibakód: ' . implode( ', ', (array) $data['errorCodes'] ) );
	}
	if ( ! bg_sp_check( $raw, wp_remote_retrieve_header( $res, 'signature' ) ) ) {
		return array( 'ok' => false, 'data' => $data, 'error' => 'A SimplePay válasz aláírása nem egyezik.' );
	}
	return array( 'ok' => true, 'data' => $data, 'error' => '' );
}

function bg_sp_order_from_ref( $ref ) {
	$id    = absint( strtok( (string) $ref, '-' ) );
	$order = $id ? wc_get_order( $id ) : false;
	if ( ! $order || (string) $order->get_meta( '_bg_sp_ref' ) !== (string) $ref ) {
		return false;
	}
	return $order;
}

function bg_sp_has_weighted( $order ) {
	if ( ! function_exists( 'bg_is_weighted' ) ) {
		return false;
	}
	foreach ( $order->get_items() as $item ) {
		if ( $item instanceof WC_Order_Item_Product && $item->get_product_id() && bg_is_weighted( $item->get_product_id() ) ) {
			return true;
		}
	}
	return false;
}

/* ---------------- fizetési mód ---------------- */

add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return $gateways;
	}
	if ( ! class_exists( 'BG_Gateway_SimplePay' ) ) {
		class BG_Gateway_SimplePay extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'bg_simplepay';
				$this->has_fields         = true;
				$this->method_title       = 'SimplePay bankkártya';
				$this->method_description = 'Online bankkártyás fizetés a SimplePay (OTP) rendszerén keresztül, API v2. IPN URL, amit a SimplePay fiók technikai beállításainál meg kell adni: <code>' . esc_html( home_url( '/?wc-api=bg_simplepay_ipn' ) ) . '</code>';
				$this->supports           = array( 'products', 'refunds' );
				$this->icon               = get_stylesheet_directory_uri() . '/assets/img/simplepay-kartyalogok.png';
				$this->init_form_fields();
				$this->init_settings();
				$this->title       = $this->get_option( 'title' );
				$this->description = $this->get_option( 'description' );
				$this->enabled     = $this->get_option( 'enabled' );
				add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			}

			public function init_form_fields() {
				$this->form_fields = array(
					'enabled'     => array(
						'title'   => 'Bekapcsolva',
						'type'    => 'checkbox',
						'label'   => 'SimplePay bankkártyás fizetés',
						'default' => 'no',
					),
					'title'       => array(
						'title'   => 'Név a pénztárban',
						'type'    => 'text',
						'default' => 'Online bankkártyás fizetés (SimplePay)',
					),
					'description' => array(
						'title'   => 'Leírás',
						'type'    => 'textarea',
						'default' => 'A rendelés leadása után a SimplePay biztonságos fizetőoldalán fizetsz bankkártyával. A kártyaadatok nem jutnak el hozzánk.',
					),
					'sandbox'     => array(
						'title'   => 'Teszt (sandbox) mód',
						'type'    => 'checkbox',
						'label'   => 'A sandbox.simplepay.hu tesztrendszert használja',
						'default' => 'yes',
					),
					'merchant'    => array(
						'title' => 'Kereskedői azonosító (MERCHANT)',
						'type'  => 'text',
					),
					'key'         => array(
						'title' => 'Titkos kulcs (SECRET KEY)',
						'type'  => 'password',
					),
					'twostep'     => array(
						'title'       => 'Kétlépcsős fizetés',
						'type'        => 'select',
						'options'     => array(
							'auto'   => 'Csak ha súly szerint számolt termék van a kosárban',
							'always' => 'Mindig',
							'never'  => 'Soha',
						),
						'default'     => 'auto',
						'description' => 'Kétlépcsős fizetésnél a SimplePay csak zárolja az összeget; a terhelés a lemért súlyok után, a rendelés „Teljesítve” állapotra állításakor (vagy a „SimplePay: végleges terhelés” rendelésművelettel) történik, legfeljebb a zárolt összegig. A zárolás 21 nap után magától feloldódik.',
					),
					'debug'       => array(
						'title'   => 'Napló',
						'type'    => 'checkbox',
						'label'   => 'Kérések és válaszok naplózása (WooCommerce → Állapot → Naplók, bg-simplepay)',
						'default' => 'no',
					),
				);
			}

			public function is_available() {
				$s = bg_sp_settings();
				return parent::is_available() && $s['merchant'] && $s['key'] && 'HUF' === get_woocommerce_currency();
			}

			public function payment_fields() {
				if ( $this->description ) {
					echo wp_kses_post( wpautop( wptexturize( apply_filters( 'woocommerce_gateway_description', $this->description, $this->id ) ) ) );
				}
				echo '<p class="form-row validate-required" style="margin-top:8px"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="input-checkbox" name="bg_sp_accept" value="1"> <span>' . esc_html( bg_t( 'Elfogadom a fenti adattovábbítási nyilatkozatot.' ) ) . '</span> <abbr class="required" title="' . esc_attr( bg_t( 'kötelező' ) ) . '">*</abbr></label></p>';
			}

			public function validate_fields() {
				if ( empty( $_POST['bg_sp_accept'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- a WooCommerce pénztár ellenőrzi
					wc_add_notice( bg_t( 'A bankkártyás fizetéshez el kell fogadnod a SimplePay adattovábbítási nyilatkozatot.' ), 'error' );
					return false;
				}
				return true;
			}

			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$total = (int) round( (float) $order->get_total() );
				if ( $total <= 0 ) {
					wc_add_notice( bg_t( 'Nulla összegű rendelést nem lehet bankkártyával fizetni.' ), 'error' );
					return array( 'result' => 'failure' );
				}
				$mode    = bg_sp_settings()['twostep'];
				$twostep = 'always' === $mode || ( 'auto' === $mode && bg_sp_has_weighted( $order ) );
				$try     = (int) $order->get_meta( '_bg_sp_try' ) + 1;
				$ref     = $order->get_id() . '-' . $try;

				$invoice = array_filter(
					array(
						'name'     => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
						'company'  => $order->get_billing_company(),
						'country'  => $order->get_billing_country() ?: 'HU',
						'state'    => $order->get_billing_state(),
						'city'     => $order->get_billing_city(),
						'zip'      => $order->get_billing_postcode(),
						'address'  => $order->get_billing_address_1(),
						'address2' => $order->get_billing_address_2(),
						'phone'    => $order->get_billing_phone(),
					)
				);

				$start = function ( $twostep, $ref ) use ( $order, $total, $invoice ) {
					return bg_sp_request(
						'start',
						array(
						'orderRef'      => $ref,
						'currency'      => 'HUF',
						'customerEmail' => $order->get_billing_email(),
						'language'      => 'en' === bg_order_lang( $order ) ? 'EN' : 'HU',
						'methods'       => array( 'CARD' ),
						'total'         => $total,
						'timeout'       => wp_date( 'c', time() + 30 * MINUTE_IN_SECONDS ),
						'url'           => home_url( '/?wc-api=bg_simplepay_back' ),
						'twoStep'       => $twostep,
						'invoice'       => $invoice,
						)
					);
				};
				$r = $start( $twostep, $ref );
				// 5308: a kereskedői fiókban nincs engedélyezve a kétlépcsős fizetés → egylépcsős fizetés a rendelt összeggel.
				if ( $twostep && ! $r['ok'] && in_array( 5308, array_map( 'intval', (array) ( $r['data']['errorCodes'] ?? array() ) ), true ) ) {
					$order->add_order_note( 'SimplePay: a kétlépcsős fizetés nincs engedélyezve a SimplePay-fiókban (5308), egylépcsős fizetés indul a rendelt összeggel. Ha a lemért végösszeg kevesebb, a különbözetet visszatérítéssel kell rendezni.' );
					$twostep = false;
					$ref     = $order->get_id() . '-' . ( ++$try );
					$r       = $start( false, $ref );
				}
				if ( ! $r['ok'] || empty( $r['data']['paymentUrl'] ) ) {
					$order->add_order_note( 'SimplePay indítás sikertelen: ' . $r['error'] );
					wc_add_notice( bg_t( 'A bankkártyás fizetést most nem sikerült elindítani. Kérjük, próbáld újra pár perc múlva, vagy válassz másik fizetési módot.' ), 'error' );
					return array( 'result' => 'failure' );
				}
				$order->update_meta_data( '_bg_sp_try', $try );
				$order->update_meta_data( '_bg_sp_ref', $ref );
				$order->update_meta_data( '_bg_sp_twostep', $twostep ? 'yes' : 'no' );
				$order->update_meta_data( '_bg_sp_tid', (string) ( $r['data']['transactionId'] ?? '' ) );
				$order->update_meta_data( '_bg_sp_total', $total );
				$order->save();
				$order->add_order_note( 'SimplePay fizetés indítva' . ( $twostep ? ' (kétlépcsős: zárolás, terhelés a lemért súly után)' : '' ) . '. Tranzakció: ' . ( $r['data']['transactionId'] ?? '?' ) . ', orderRef: ' . $ref . '.' );
				return array(
					'result'   => 'success',
					'redirect' => $r['data']['paymentUrl'],
				);
			}

			public function process_refund( $order_id, $amount = null, $reason = '' ) {
				$order = wc_get_order( $order_id );
				if ( ! $order || ! $order->get_meta( '_bg_sp_tid' ) ) {
					return new WP_Error( 'bg_sp', 'Ehhez a rendeléshez nincs SimplePay tranzakció.' );
				}
				if ( 'authorized' === $order->get_meta( '_bg_sp_state' ) ) {
					return new WP_Error( 'bg_sp', 'Ez a fizetés még csak zárolás. Előbb a „SimplePay: végleges terhelés” művelettel terheld (kisebb összeggel is lehet), vagy mondd le a rendelést, ami feloldja a zárolást.' );
				}
				$amount = (int) round( (float) $amount );
				if ( $amount <= 0 ) {
					return new WP_Error( 'bg_sp', 'A visszatérítendő összeg nem lehet nulla.' );
				}
				$r = bg_sp_request(
					'refund',
					array(
						'orderRef'    => $order->get_meta( '_bg_sp_ref' ),
						'transactionId' => (int) $order->get_meta( '_bg_sp_tid' ),
						'refundTotal' => $amount,
						'currency'    => 'HUF',
					)
				);
				if ( ! $r['ok'] ) {
					return new WP_Error( 'bg_sp', 'SimplePay visszatérítés sikertelen: ' . $r['error'] );
				}
				$order->add_order_note( 'SimplePay visszatérítés: ' . BG_Delivery::ft( $amount ) . ( $reason ? ' (' . $reason . ')' : '' ) . '. Visszatérítési tranzakció: ' . ( $r['data']['refundTransactionId'] ?? '?' ) . ', még visszatéríthető: ' . BG_Delivery::ft( (float) ( $r['data']['remainingTotal'] ?? 0 ) ) . '.' );
				return true;
			}
		}
	}
	$gateways[] = 'BG_Gateway_SimplePay';
	return $gateways;
} );

/* A fizetési mód logója a pénztárban: a SimplePay + kártyalogók, a SimplePay tájékoztatójára mutató linkkel. */
add_filter( 'woocommerce_gateway_icon', function ( $icon, $id ) {
	if ( 'bg_simplepay' !== $id ) {
		return $icon;
	}
	return '<a href="https://simplepay.hu/vasarlo-aszf/" target="_blank" rel="noopener" style="display:block;margin:6px 0 0"><img src="' . esc_url( get_stylesheet_directory_uri() . '/assets/img/simplepay-kartyalogok.png' ) . '" alt="SimplePay – Mastercard, Maestro, Visa" style="height:36px;width:auto;max-width:100%;float:none;margin:0"></a>';
}, 10, 2 );

/* ---------------- visszatérés a fizetőoldalról ---------------- */

add_action( 'woocommerce_api_bg_simplepay_back', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- a SimplePay aláírása véd
	$r = isset( $_GET['r'] ) ? sanitize_text_field( wp_unslash( $_GET['r'] ) ) : '';
	$s = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	// phpcs:enable
	$json = base64_decode( $r, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	$data = $json ? json_decode( $json, true ) : null;
	if ( ! is_array( $data ) || ! bg_sp_check( $json, $s ) ) {
		wc_add_notice( bg_t( 'Érvénytelen visszatérés a fizetőoldalról.' ), 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
	$order = bg_sp_order_from_ref( $data['o'] ?? '' );
	$tid   = (string) ( $data['t'] ?? '' );
	$event = (string) ( $data['e'] ?? '' );
	if ( ! $order ) {
		wc_add_notice( bg_t( 'A rendelés nem található.' ) . ' ' . bg_t( 'SimplePay tranzakcióazonosító:' ) . ' ' . esc_html( $tid ), 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
	$order->update_meta_data( '_bg_sp_back', $event . ' ' . $tid );
	$order->save();

	if ( 'SUCCESS' === $event ) {
		if ( $order->has_status( 'pending' ) ) {
			$order->add_order_note( 'SimplePay: a vásárló sikeres fizetéssel tért vissza (' . $tid . '), a végleges visszaigazolás (IPN) érkezik.' );
		}
		WC()->cart && WC()->cart->empty_cart();
		wp_safe_redirect( add_query_arg( 'sp', rawurlencode( $tid ), $order->get_checkout_order_received_url() ) );
		exit;
	}

	$tid_line = '<br>' . esc_html( bg_t( 'SimplePay tranzakcióazonosító:' ) ) . ' ' . esc_html( $tid ) . '<br>';
	$messages = array(
		'FAIL'    => '<strong>' . bg_t( 'Sikertelen tranzakció.' ) . '</strong>' . $tid_line . bg_t( 'Kérjük, ellenőrizd a tranzakció során megadott adatok helyességét. Amennyiben minden adatot helyesen adtál meg, a visszautasítás okának kivizsgálása érdekében kérjük, lépj kapcsolatba a kártyakibocsátó bankoddal.' ),
		'CANCEL'  => '<strong>' . bg_t( 'Megszakított fizetés.' ) . '</strong>' . $tid_line . bg_t( 'Megszakítottad a fizetést, vagy lejárt a fizetésre rendelkezésre álló idő. A rendelésed nem lett kifizetve, a kártyádról nem vontunk le összeget.' ),
		'TIMEOUT' => '<strong>' . bg_t( 'Időtúllépés.' ) . '</strong>' . $tid_line . bg_t( 'Túllépted a tranzakció elindításának lehetséges maximális idejét. A kártyádról nem vontunk le összeget.' ),
	);
	$msg = $messages[ $event ] ?? $messages['FAIL'];
	$order->add_order_note( 'SimplePay: ' . $event . ' (' . $tid . ').' );
	if ( 'FAIL' === $event && $order->has_status( 'pending' ) ) {
		$order->update_status( 'failed', 'SimplePay: sikertelen fizetés (' . $tid . ').' );
	}
	wc_add_notice( $msg . '<br>' . bg_t( 'A rendelést újra kifizetheted, vagy választhatsz másik fizetési módot.' ), 'FAIL' === $event ? 'error' : 'notice' );
	wp_safe_redirect( $order->get_checkout_payment_url() );
	exit;
} );

/* Köszönőoldal: a SimplePay által előírt „Sikeres tranzakció” üzenet. */
add_action( 'woocommerce_before_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || 'bg_simplepay' !== $order->get_payment_method() || 0 !== strpos( (string) $order->get_meta( '_bg_sp_back' ), 'SUCCESS' ) ) {
		return;
	}
	$state = $order->get_meta( '_bg_sp_state' );
	echo '<div class="woocommerce-message bg-sp-result" role="status"><strong>' . esc_html( bg_t( 'Sikeres tranzakció.' ) ) . '</strong><br>' . esc_html( bg_t( 'SimplePay tranzakcióazonosító:' ) ) . ' ' . esc_html( $order->get_meta( '_bg_sp_tid' ) );
	if ( 'authorized' === $state || 'yes' === $order->get_meta( '_bg_sp_twostep' ) ) {
		echo '<br>' . esc_html( bg_t( 'A rendelés összegét a bankod zárolta. A tőkehúsok lemérése után a tényleges végösszeget terheljük, legfeljebb a zárolt összeget; a különbözet zárolása feloldódik.' ) );
	}
	echo '</div>';
} );

/* Sikeres visszatérés után, amíg a visszaigazolás (IPN) úton van, a rendelés még „Fizetés függőben”:
   ilyenkor ne jelenjen meg a Fizetés és a Mégsem gomb, nehogy a vásárló kétszer fizessen vagy lemondja. */
add_filter( 'woocommerce_my_account_my_orders_actions', function ( $actions, $order ) {
	if ( 'bg_simplepay' === $order->get_payment_method() && $order->has_status( 'pending' ) && 0 === strpos( (string) $order->get_meta( '_bg_sp_back' ), 'SUCCESS' ) ) {
		unset( $actions['pay'], $actions['cancel'] );
	}
	return $actions;
}, 20, 2 );

/* ---------------- IPN ---------------- */

add_action( 'woocommerce_api_bg_simplepay_ipn', function () {
	$raw = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$sig = isset( $_SERVER['HTTP_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_SIGNATURE'] ) ) : '';
	bg_sp_log( 'IPN ← ' . $raw );
	$data = json_decode( (string) $raw, true );
	if ( ! is_array( $data ) || ! bg_sp_check( (string) $raw, $sig ) ) {
		status_header( 400 );
		exit;
	}
	$order = bg_sp_order_from_ref( $data['orderRef'] ?? '' );
	if ( $order ) {
		bg_sp_apply_status( $order, (string) ( $data['status'] ?? '' ), (string) ( $data['transactionId'] ?? '' ), 'IPN' );
	}

	// Visszaigazolás: ugyanaz a JSON receiveDate-tel, aláírva.
	$body = rtrim( (string) $raw );
	$body = substr( $body, 0, -1 ) . ( count( $data ) ? ',' : '' ) . '"receiveDate":"' . wp_date( 'c' ) . '"}';
	status_header( 200 );
	header( 'Content-Type: application/json' );
	header( 'Signature: ' . bg_sp_sign( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- aláírt JSON, változtatás nélkül kell kiküldeni
	exit;
} );

function bg_sp_apply_status( $order, $status, $tid, $source ) {
	if ( $tid ) {
		$order->update_meta_data( '_bg_sp_tid', $tid );
	}
	$prev = $order->get_meta( '_bg_sp_state' );
	switch ( $status ) {
		case 'FINISHED':
			if ( 'finished' === $prev ) {
				break;
			}
			$order->update_meta_data( '_bg_sp_state', 'finished' );
			$order->save();
			if ( 'authorized' === $prev ) {
				$order->add_order_note( 'SimplePay (' . $source . '): a zárolt összeg terhelése megtörtént.' );
			} elseif ( ! $order->is_paid() ) {
				$order->payment_complete( $tid );
				$order->add_order_note( 'SimplePay (' . $source . '): sikeres fizetés, tranzakció ' . $tid . '.' );
			}
			break;
		case 'AUTHORIZED':
			if ( in_array( $prev, array( 'authorized', 'finished' ), true ) ) {
				break;
			}
			$order->update_meta_data( '_bg_sp_state', 'authorized' );
			$order->update_meta_data( '_bg_sp_authorized_at', time() );
			$order->save();
			if ( ! $order->is_paid() ) {
				$order->payment_complete( $tid );
			}
			$order->add_order_note( 'SimplePay (' . $source . '): az összeg (' . BG_Delivery::ft( (float) $order->get_meta( '_bg_sp_total' ) ) . ') zárolva, tranzakció ' . $tid . '. A terhelés a lemért súlyok beírása után, „Teljesítve” állapotra állításkor történik (21 napon belül).' );
			break;
		case 'REVERSED':
			$order->update_meta_data( '_bg_sp_state', 'reversed' );
			$order->save();
			$order->add_order_note( 'SimplePay (' . $source . '): a zárolás feloldva.' );
			break;
		case 'NOTAUTHORIZED':
		case 'CANCELLED':
		case 'TIMEOUT':
			$order->save();
			if ( $order->has_status( 'pending' ) ) {
				$order->update_status( 'failed', 'SimplePay (' . $source . '): ' . $status . ', tranzakció ' . $tid . '.' );
			} else {
				$order->add_order_note( 'SimplePay (' . $source . '): ' . $status . ', tranzakció ' . $tid . '.' );
			}
			break;
		default:
			$order->save();
			$order->add_order_note( 'SimplePay (' . $source . '): ' . ( $status ?: 'ismeretlen' ) . ' állapot, tranzakció ' . $tid . '.' );
	}
}

/* ---------------- kétlépcsős fizetés: terhelés / feloldás ---------------- */

function bg_sp_finish( $order, $approve = null ) {
	if ( 'authorized' !== $order->get_meta( '_bg_sp_state' ) ) {
		return new WP_Error( 'bg_sp', 'Nincs zárolt SimplePay összeg ennél a rendelésnél.' );
	}
	$original = (int) $order->get_meta( '_bg_sp_total' );
	$approve  = null === $approve ? (int) round( (float) $order->get_total() - (float) $order->get_total_refunded() ) : (int) $approve;
	$approve  = max( 0, min( $approve, $original ) );
	$r        = bg_sp_request(
		'finish',
		array(
			'orderRef'      => $order->get_meta( '_bg_sp_ref' ),
			'transactionId' => (int) $order->get_meta( '_bg_sp_tid' ),
			'originalTotal' => $original,
			'approveTotal'  => $approve,
			'currency'      => 'HUF',
		)
	);
	if ( ! $r['ok'] ) {
		$order->add_order_note( 'SimplePay végleges terhelés sikertelen: ' . $r['error'] );
		return new WP_Error( 'bg_sp', $r['error'] );
	}
	$order->update_meta_data( '_bg_sp_state', $approve > 0 ? 'finished' : 'reversed' );
	$order->update_meta_data( '_bg_sp_charged', $approve );
	$order->save();
	$over = (int) round( (float) $order->get_total() ) - $original;
	if ( $approve > 0 ) {
		$order->add_order_note( 'SimplePay: terhelve ' . BG_Delivery::ft( $approve ) . ' (zárolva volt ' . BG_Delivery::ft( $original ) . ', a különbözet zárolása feloldva).' . ( $over > 0 ? ' FIGYELEM: a lemért végösszeg ' . BG_Delivery::ft( $over ) . '-tal több a zárolt összegnél; a különbözetet a kártyáról nem lehetett terhelni.' : '' ) );
	} else {
		$order->add_order_note( 'SimplePay: a teljes zárolás feloldva (' . BG_Delivery::ft( $original ) . '), terhelés nem történt.' );
	}
	return true;
}

add_action( 'woocommerce_order_status_completed', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order && 'authorized' === $order->get_meta( '_bg_sp_state' ) ) {
		bg_sp_finish( $order );
	}
}, 5 );

add_action( 'woocommerce_order_status_cancelled', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order && 'authorized' === $order->get_meta( '_bg_sp_state' ) ) {
		bg_sp_finish( $order, 0 );
	}
}, 5 );

add_filter( 'woocommerce_order_actions', function ( $actions, $order = null ) {
	if ( $order instanceof WC_Order && 'authorized' === $order->get_meta( '_bg_sp_state' ) ) {
		$actions['bg_sp_finish']  = 'SimplePay: végleges terhelés a mostani végösszeggel';
		$actions['bg_sp_release'] = 'SimplePay: zárolás feloldása terhelés nélkül';
	}
	return $actions;
}, 10, 2 );
add_action( 'woocommerce_order_action_bg_sp_finish', function ( $order ) {
	bg_sp_finish( $order );
} );
add_action( 'woocommerce_order_action_bg_sp_release', function ( $order ) {
	bg_sp_finish( $order, 0 );
} );

/* Figyelmeztetés a rendeléslistán: 18 napnál régebbi, még csak zárolt fizetés. */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}
	$orders = wc_get_orders(
		array(
			'limit'        => 20,
			'meta_key'     => '_bg_sp_state', // phpcs:ignore WordPress.DB.SlowDBQuery -- a meta_query-t a régi (posts) rendeléstár nem ismeri, az összeset adná
			'meta_value'   => 'authorized', // phpcs:ignore WordPress.DB.SlowDBQuery
			'date_created' => '<' . ( time() - 18 * DAY_IN_SECONDS ),
		)
	);
	if ( $orders ) {
		$nums = array_map( function ( $o ) {
			return '#' . $o->get_order_number();
		}, $orders );
		echo '<div class="notice notice-warning"><p><strong>SimplePay:</strong> ezeknél a rendeléseknél a kártyás összeg még csak zárolva van, és 21 nap után magától feloldódik: ' . esc_html( implode( ', ', $nums ) ) . '. Állítsd őket „Teljesítve” állapotra a terheléshez.</p></div>';
	}
} );

/* Admin: a rendelés oldalán látszódjon a SimplePay állapot. */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	if ( 'bg_simplepay' !== $order->get_payment_method() ) {
		return;
	}
	$labels = array(
		'authorized' => 'zárolva (terhelésre vár)',
		'finished'   => 'terhelve',
		'reversed'   => 'zárolás feloldva',
	);
	$state = $order->get_meta( '_bg_sp_state' );
	echo '<p><strong>SimplePay:</strong> ' . esc_html( $labels[ $state ] ?? 'fizetésre vár' ) . '<br>Tranzakció: ' . esc_html( $order->get_meta( '_bg_sp_tid' ) ?: '–' ) . ', zárolt/indított összeg: ' . esc_html( BG_Delivery::ft( (float) $order->get_meta( '_bg_sp_total' ) ) ) . '</p>';
} );
