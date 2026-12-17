<?php
/**
 * KankAI, the invoice assistant (same as in the Shopify app). A robot in the corner of the AC Fatura screens opens
 * a chat; the answers come from the AC Fatura service. KankAI signs nothing by itself: for a signature it shows a
 * card, the administrator requests the SMS code from the card and types the code into the card's own field.
 *
 * The chat goes to the service with the site's 30 most recent orders (order id, number, date, status, total;
 * never the buyer's name, address, e-mail, phone or tax number). The SMS code goes only to the "sign" step and is
 * never sent to the assistant, logged or stored.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;

/**
 * The assistant panel and the requests behind it.
 */
class ACFatura_Kankai {

	const NONCE = 'acfatura_kankai';

	public static function init() {
		add_action( 'wp_ajax_acfatura_kankai', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	/**
	 * True when the service runs KankAI and this site has not turned it off.
	 */
	public static function available() {
		if ( ! ACFatura_Api::registered() ) {
			return false;
		}
		$state = ACFatura_Admin::state();
		return ! empty( $state['ok'] ) && ! empty( $state['kankai'] ) && ! empty( $state['settings']['kankaiOn'] );
	}

	public static function assets( $hook ) {
		if ( 'woocommerce_page_' . ACFatura_Admin::SLUG !== $hook || ! current_user_can( ACFatura_Admin::CAP ) || ! self::available() ) {
			return;
		}
		$ver = static function ( $file ) {
			return ACFATURA_VERSION . '.' . (int) filemtime( ACFATURA_DIR . $file );
		};
		wp_enqueue_style( 'acfatura-kankai', plugins_url( 'assets/kankai.css', ACFATURA_FILE ), array(), $ver( 'assets/kankai.css' ) );
		wp_enqueue_script( 'acfatura-kankai', plugins_url( 'assets/kankai.js', ACFATURA_FILE ), array(), $ver( 'assets/kankai.js' ), true );
		$img = static function ( $file ) {
			return add_query_arg( 'ver', ACFATURA_VERSION, plugins_url( 'assets/kankai/' . $file, ACFATURA_FILE ) );
		};
		wp_localize_script(
			'acfatura-kankai',
			'acfaturaKankai',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( self::NONCE ),
				'pages' => array(
					'/app'          => ACFatura_Admin::url( 'invoices' ),
					'/app/settings' => ACFatura_Admin::url( 'settings' ),
					'/app/plans'    => ACFatura_Admin::url( 'plan' ),
					'/app/help'     => ACFatura_Admin::url( 'help' ),
					'order'         => ACFatura_Admin::url( 'order', array( 'order_id' => '__ID__' ) ),
				),
				'i18n'  => array(
					'codeInChat'   => __( 'Do not type the SMS code here; I must not see it. Enter the code yourself in the "SMS code" field on the signing card.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'note'         => __( 'KankAI does not sign invoices itself: it prepares the signing card, you request the SMS and you enter the code in the field on the card. It sees no customer data and the chat is not saved. 30 messages a day.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'invoices'     => __( 'Invoices', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'settings'     => __( 'Settings', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'plans'        => __( 'Plans', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'help'         => __( 'Help', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'unreachable'  => __( 'The AC Fatura service could not be reached. Try again a little later.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'openBot'      => __( 'Open KankAI: your invoice assistant', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'botTitle'     => __( 'KankAI: your invoice assistant. Press and hold to drag it elsewhere.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'placeholder'  => __( 'Write about your invoices', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'messageLabel' => __( 'Message to KankAI', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'send'         => __( 'Send', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'assistant'    => __( 'Your invoice assistant', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'close'        => __( 'Close', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'off'          => __( 'KankAI is off at the moment.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'hello'        => __( 'Hello! Ask about your invoices or tell me which ones you want to sign.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'openOrder'    => __( 'Open order', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'thinking'     => __( 'KankAI is thinking…', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'limitReached' => __( 'Today\'s messages are used up', 'ac-fatura-e-arsiv-for-woocommerce' ),
					/* translators: %d: a number */
					'leftToday'    => __( 'Left today: %d.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'clearChat'    => __( 'Delete chat', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'noAnswer'     => __( 'I could not answer just now.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'signCard'     => __( 'Signing card', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'sign'         => __( 'Sign', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'waitingCode'  => __( 'Waiting for the SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ),
					/* translators: %d: a number */
					'invoiceCount' => __( '%d invoices', 'ac-fatura-e-arsiv-for-woocommerce' ),
					/* translators: %d: a number */
					'showMore'     => __( 'Show %d more orders', 'ac-fatura-e-arsiv-for-woocommerce' ),
					/* translators: %d: a number */
					'moreReady'    => __( '%d more orders are ready; this is the most that can be signed at once.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'requesting'   => __( 'Requesting…', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'requestSms'   => __( 'Request SMS', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'cancel'       => __( 'Cancel', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'expired'      => __( 'The card has expired. Ask KankAI again.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'cardFoot'     => __( 'When you press Request SMS, drafts are created at GİB and a code comes to your phone. The card is valid for 15 minutes.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'signing'      => __( 'Signing…', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'smsCode'      => __( 'SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ),
					/* translators: %s: masked phone number */
					'sentTo'       => __( '(GİB sent it to %s)', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'codeFoot'     => __( 'When you enter the code the invoices are signed and this cannot be undone. Enter the code only in this field; KankAI does not see it.', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'resending'    => __( 'Sending…', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'resend'       => __( 'Resend the code', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'stopSigning'  => __( 'Stop signing', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'stopConfirm'  => __( 'Stop signing? The drafts at GİB will be deleted.', 'ac-fatura-e-arsiv-for-woocommerce' ),
				),
				'img'   => array(
					'idle'      => $img( 'F1-anim.webp' ),
					'idleStill' => $img( 'F1.webp' ),
					'busy'      => $img( 'M05-anim.webp' ),
					'busyStill' => $img( 'M05.webp' ),
				),
			)
		);
	}

	/**
	 * The site's most recent orders as KankAI sees them: no buyer data. Statuses are given in the words the
	 * service uses for both platforms (PAID, REFUNDED, VOIDED, PENDING; FULFILLED, UNFULFILLED).
	 */
	private static function recent_orders() {
		$out    = array();
		$orders = wc_get_orders(
			array(
				'limit'   => 30,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
			)
		);
		foreach ( $orders as $order ) {
			$status = $order->get_status();
			if ( 'refunded' === $status ) {
				$financial = 'REFUNDED';
			} elseif ( in_array( $status, array( 'cancelled', 'failed' ), true ) ) {
				$financial = 'VOIDED';
			} elseif ( $order->is_paid() ) {
				$financial = 'PAID';
			} else {
				$financial = 'PENDING';
			}
			$created = $order->get_date_created();
			$out[]   = array(
				'id'          => (string) $order->get_id(),
				'name'        => '#' . $order->get_order_number(),
				'date'        => $created ? $created->date( 'c' ) : '',
				'financial'   => $financial,
				'fulfillment' => 'completed' === $status ? 'FULFILLED' : 'UNFULFILLED',
				'total'       => (float) $order->get_total(),
				'currency'    => $order->get_currency(),
			);
		}
		return $out;
	}

	/**
	 * Reads the request: one JSON field, so that the chat keeps its shape.
	 */
	private static function input() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified in ajax(); each value is sanitized where it is used.
		$raw  = isset( $_POST['payload'] ) && is_string( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : array();
	}

	public static function ajax() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( ACFatura_Admin::CAP ) ) {
			wp_send_json( array( 'ok' => false, 'message' => __( 'You are not allowed to do this.', 'ac-fatura-e-arsiv-for-woocommerce' ) ), 403 );
		}
		$in = self::input();
		$op = isset( $in['op'] ) ? sanitize_key( $in['op'] ) : '';

		switch ( $op ) {
			case 'state':
				wp_send_json( ACFatura_Api::call( array( 'action' => 'kankai-state' ), 30 ) );
				break;

			case 'chat':
				$messages = array();
				foreach ( isset( $in['messages'] ) && is_array( $in['messages'] ) ? array_slice( $in['messages'], -8 ) : array() as $m ) {
					if ( is_array( $m ) && isset( $m['role'], $m['text'] ) && in_array( $m['role'], array( 'user', 'assistant' ), true ) && is_string( $m['text'] ) ) {
						$messages[] = array(
							'role' => $m['role'],
							'text' => mb_substr( sanitize_textarea_field( $m['text'] ), 0, 700 ),
						);
					}
				}
				wp_send_json(
					ACFatura_Api::call(
						array(
							'action'   => 'kankai-chat',
							'messages' => $messages,
							'recent'   => self::recent_orders(),
						),
						60
					)
				);
				break;

			case 'sms':
				$ids   = isset( $in['ids'] ) && is_array( $in['ids'] ) ? array_slice( array_map( 'absint', $in['ids'] ), 0, 20 ) : array();
				$items = array();
				foreach ( ACFatura_Admin::payloads( $ids ) as $payload ) {
					$items[] = array( 'order' => $payload );
				}
				$answer = ACFatura_Api::call(
					array(
						'action' => 'kankai-sms',
						'card'   => isset( $in['card'] ) ? sanitize_text_field( (string) $in['card'] ) : '',
						'items'  => $items,
					),
					120
				);
				self::keep( $answer );
				wp_send_json( $answer );
				break;

			case 'sign':
				// The code goes from the card's field to the signing step only. The waiting orders go along so that
				// the invoice e-mail can be sent to their buyers, as on the invoice list.
				$state   = ACFatura_Admin::state();
				$waiting = ! empty( $state['pending']['orderIds'] ) ? (array) $state['pending']['orderIds'] : array();
				$answer  = ACFatura_Api::call(
					array(
						'action'     => 'sign-finish',
						'code'       => isset( $in['code'] ) ? sanitize_text_field( (string) $in['code'] ) : '',
						'orders'     => ACFatura_Admin::payloads( $waiting ),
						'deferEmail' => ACFatura_Orders::can_queue(),
					),
					180
				);
				ACFatura_Orders::queue_emails( $answer );
				self::keep( $answer );
				$answer['done'] = ! empty( $answer['ok'] );
				wp_send_json( $answer );
				break;

			case 'resend':
				$answer = ACFatura_Api::call( array( 'action' => 'sign-resend' ), 90 );
				ACFatura_Orders::queue_emails( $answer );
				wp_send_json( $answer );
				break;

			case 'abort':
				$answer = ACFatura_Api::call( array( 'action' => 'sign-abort' ), 90 );
				ACFatura_Orders::queue_emails( $answer );
				if ( ! empty( $answer['missing'] ) ) {
					$answer['message'] .= ' ' . __( 'The confirmation box appears on the Invoices page when you press "Cancel, delete the drafts".', 'ac-fatura-e-arsiv-for-woocommerce' );
				}
				self::keep( $answer );
				$answer['done'] = ! empty( $answer['ok'] );
				wp_send_json( $answer );
				break;
		}
		wp_send_json( array( 'ok' => false, 'message' => __( 'Unknown action.', 'ac-fatura-e-arsiv-for-woocommerce' ) ), 400 );
	}

	/**
	 * Writes the invoice statuses an answer carries into the orders, as the invoice list does.
	 *
	 * @param array $answer Service answer.
	 */
	private static function keep( $answer ) {
		if ( ! empty( $answer['invoices'] ) && is_array( $answer['invoices'] ) ) {
			ACFatura_Orders::store_statuses( $answer['invoices'] );
		}
	}
}
