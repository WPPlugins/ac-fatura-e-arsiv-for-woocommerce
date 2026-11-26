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
			wp_send_json( array( 'ok' => false, 'message' => __( 'Bu işlem için yetkiniz yok.', 'ac-fatura-e-arsiv-for-woocommerce' ) ), 403 );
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
					$answer['message'] .= ' ' . __( 'Onay kutusu Faturalar sayfasında, "Vazgeç, taslakları sil"e basınca çıkar.', 'ac-fatura-e-arsiv-for-woocommerce' );
				}
				self::keep( $answer );
				$answer['done'] = ! empty( $answer['ok'] );
				wp_send_json( $answer );
				break;
		}
		wp_send_json( array( 'ok' => false, 'message' => __( 'Bilinmeyen işlem.', 'ac-fatura-e-arsiv-for-woocommerce' ) ), 400 );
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
