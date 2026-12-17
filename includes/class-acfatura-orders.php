<?php
/**
 * Orders: what is sent to the service for an invoice, and the invoice status kept on the order.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order helpers and hooks.
 */
class ACFatura_Orders {

	public static function init() {
		// "Ready to sign" queue: the service decides by the shop's own rule which event counts.
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'on_paid' ) );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_paid' ) );
		add_action( self::EVENT_HOOK, array( __CLASS__, 'send_event' ), 10, 3 );
		add_action( self::EMAIL_HOOK, array( __CLASS__, 'send_email' ), 10, 3 );

		// Invoice status in WooCommerce's own order list (both the classic and the HPOS screen).
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'column' ), 20 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'column_cell_legacy' ), 10, 2 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'column_cell' ), 10, 2 );
	}

	public static function on_completed( $order_id ) {
		self::event( $order_id, 'fulfilled' );
	}

	public static function on_paid( $order_id ) {
		self::event( $order_id, 'paid' );
	}

	/** Background action that tells the service about a shipped or paid order. */
	const EVENT_HOOK = 'acfatura_order_event';

	/** Background action that has one signed invoice e-mailed to its buyer. */
	const EMAIL_HOOK = 'acfatura_invoice_email';

	/** How often a background action is tried again when the service cannot be reached. */
	const TRIES = 4;

	/**
	 * Whether WooCommerce's Action Scheduler can run the e-mails after the signature.
	 */
	public static function can_queue() {
		return function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_schedule_single_action' );
	}

	/**
	 * Queues the e-mails of the invoices just signed, one job per order, so that signing many invoices
	 * does not have to wait for them.
	 *
	 * @param array $answer Service answer to "sign-finish".
	 */
	public static function queue_emails( $answer ) {
		// Also after a refused call: GİB may have turned out to have signed some of the invoices.
		if ( empty( $answer['emailOrders'] ) || ! is_array( $answer['emailOrders'] ) || ! self::can_queue() ) {
			return;
		}
		foreach ( $answer['emailOrders'] as $order_id ) {
			as_enqueue_async_action( self::EMAIL_HOOK, array( absint( $order_id ), 1 ), 'ac-fatura' );
		}
	}

	/**
	 * Has the service e-mail one signed invoice. The service sends it once per invoice; when it cannot be
	 * reached, or is busy with another one, the job is tried again a little later.
	 *
	 * @param int $order_id Order id.
	 * @param int $try      Which try this is.
	 * @param int $waits    How often it has waited for a signing that was open.
	 */
	public static function send_email( $order_id, $try = 1, $waits = 0 ) {
		$order = ACFatura_Api::registered() ? wc_get_order( $order_id ) : false;
		if ( ! $order ) {
			return;
		}
		$answer = ACFatura_Api::call(
			array(
				'action' => 'email-auto',
				'order'  => self::payload( $order ),
			),
			90
		);
		if ( ! empty( $answer['ok'] ) ) {
			if ( ! empty( $answer['invoices'] ) ) {
				self::store_statuses( $answer['invoices'] );
			}
			return;
		}
		// A signing is open (the merchant may leave it so for hours) or another e-mail is being made: waiting is
		// not a failed try. Given up after about two days.
		if ( ! empty( $answer['busy'] ) && $waits < 200 && self::can_queue() ) {
			as_schedule_single_action( time() + 15 * MINUTE_IN_SECONDS, self::EMAIL_HOOK, array( (int) $order_id, (int) $try, $waits + 1 ), 'ac-fatura' );
			return;
		}
		if ( $try < self::TRIES && self::can_queue() ) {
			as_schedule_single_action( time() + $try * 3 * MINUTE_IN_SECONDS, self::EMAIL_HOOK, array( (int) $order_id, $try + 1, (int) $waits ), 'ac-fatura' );
		}
	}

	/**
	 * Queues the notice for the service instead of sending it here: these hooks run while the
	 * customer is checking out, and waiting for the service (normally 0.4 s, after an idle spell
	 * a few seconds) would slow the checkout. WooCommerce's Action Scheduler runs it right after
	 * the request. Without Action Scheduler the notice is sent at once, as before.
	 *
	 * @param int    $order_id Order id.
	 * @param string $event    "fulfilled" or "paid".
	 */
	private static function event( $order_id, $event ) {
		if ( ! ACFatura_Api::registered() ) {
			return;
		}
		$args = array( (int) $order_id, (string) $event );
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			// payment_complete and status_processing both fire for one payment: queue it once.
			if ( ! function_exists( 'as_has_scheduled_action' ) || ! as_has_scheduled_action( self::EVENT_HOOK, $args, 'ac-fatura' ) ) {
				as_enqueue_async_action( self::EVENT_HOOK, $args, 'ac-fatura' );
			}
			return;
		}
		self::send_event( $order_id, $event );
	}

	/**
	 * Tells the service that an order was shipped or paid. Only the order number is sent.
	 *
	 * @param int    $order_id Order id.
	 * @param string $event    "fulfilled" or "paid".
	 * @param int    $try      Which try this is.
	 */
	public static function send_event( $order_id, $event, $try = 1 ) {
		if ( ! ACFatura_Api::registered() || ! in_array( $event, array( 'fulfilled', 'paid' ), true ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_acfatura_status' ) ) {
			return;
		}
		$answer = ACFatura_Api::call(
			array(
				'action' => 'order-event',
				'event'  => $event,
				'id'     => (string) $order->get_id(),
				'name'   => '#' . $order->get_order_number(),
			),
			15
		);
		if ( ! empty( $answer['invoices'] ) ) {
			self::store_statuses( $answer['invoices'] );
		}
		// Not reached (or not answered): the order would silently miss the queue, so it is told again later.
		if ( empty( $answer['ok'] ) && $try < self::TRIES && self::can_queue() && ACFatura_Api::registered() ) {
			as_schedule_single_action( time() + $try * 10 * MINUTE_IN_SECONDS, self::EVENT_HOOK, array( (int) $order_id, (string) $event, $try + 1 ), 'ac-fatura' );
		}
	}

	public static function column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$out['acfatura'] = __( 'Invoice', 'ac-fatura-e-arsiv-for-woocommerce' );
			}
		}
		if ( ! isset( $out['acfatura'] ) ) {
			$out['acfatura'] = __( 'Invoice', 'ac-fatura-e-arsiv-for-woocommerce' );
		}
		return $out;
	}

	public static function column_cell_legacy( $column, $post_id ) {
		if ( 'acfatura' === $column ) {
			self::column_cell( $column, wc_get_order( $post_id ) );
		}
	}

	public static function column_cell( $column, $order ) {
		if ( 'acfatura' !== $column || ! $order ) {
			return;
		}
		echo wp_kses_post( self::badge( $order ) );
	}

	/**
	 * Status badge with a link to the order's invoice page.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function badge( $order ) {
		$status = (string) $order->get_meta( '_acfatura_status' );
		$label  = (string) $order->get_meta( '_acfatura_label' );
		$number = (string) $order->get_meta( '_acfatura_number' );
		$url    = ACFatura_Admin::url( 'order', array( 'order_id' => $order->get_id() ) );
		if ( '' === $status ) {
			return '<a href="' . esc_url( $url ) . '" class="acfatura-badge acfatura-none">' . esc_html__( 'Not issued', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</a>';
		}
		$text = $label . ( '' !== $number && in_array( $status, array( 'signed', 'cancelled', 'returned', 'partially_returned' ), true ) ? ' · ' . $number : '' );
		return '<a href="' . esc_url( $url ) . '" class="acfatura-badge acfatura-' . esc_attr( $status ) . '">' . esc_html( $text ) . '</a>';
	}

	/**
	 * Keeps the invoice status the service answered with on the orders themselves.
	 *
	 * @param array $invoices Map of order id to status data (or null when there is no invoice).
	 */
	public static function store_statuses( $invoices ) {
		if ( ! is_array( $invoices ) ) {
			return;
		}
		foreach ( $invoices as $order_id => $inv ) {
			$order = wc_get_order( absint( $order_id ) );
			if ( ! $order ) {
				continue;
			}
			$status = is_array( $inv ) && ! empty( $inv['status'] ) ? sanitize_key( $inv['status'] ) : '';
			$label  = is_array( $inv ) && ! empty( $inv['label'] ) ? sanitize_text_field( $inv['label'] ) : '';
			$number = is_array( $inv ) && ! empty( $inv['number'] ) ? sanitize_text_field( $inv['number'] ) : '';
			if ( $status === (string) $order->get_meta( '_acfatura_status' ) && $number === (string) $order->get_meta( '_acfatura_number' ) ) {
				continue;
			}
			if ( '' === $status ) {
				$order->delete_meta_data( '_acfatura_status' );
				$order->delete_meta_data( '_acfatura_label' );
				$order->delete_meta_data( '_acfatura_number' );
			} else {
				$order->update_meta_data( '_acfatura_status', $status );
				$order->update_meta_data( '_acfatura_label', $label );
				$order->update_meta_data( '_acfatura_number', $number );
			}
			$order->save_meta_data();
		}
	}

	/**
	 * KDV rate of an amount from the tax charged on it. Null when no tax was charged.
	 *
	 * @param float $net Amount without tax.
	 * @param float $tax Tax on it.
	 */
	private static function rate( $net, $tax ) {
		$net = (float) $net;
		$tax = (float) $tax;
		if ( $net <= 0 || $tax <= 0 ) {
			return null;
		}
		$rate = $tax / $net * 100;
		// Rounding in the shop can leave 19.98 or 10.02; snap to the rates in force.
		foreach ( array( 1, 10, 20 ) as $known ) {
			if ( abs( $rate - $known ) < 0.6 ) {
				return $known;
			}
		}
		return round( $rate, 2 );
	}

	/**
	 * Takes an amount off the lines as discount, in proportion to what each costs, to the kuruş.
	 *
	 * @param array $lines  Lines as in payload().
	 * @param float $amount Amount to take off (same tax basis as the lines' prices).
	 */
	public static function spread_discount( array $lines, $amount ) {
		$amount = round( (float) $amount, 2 );
		$costs  = array();
		foreach ( $lines as $i => $line ) {
			$costs[ $i ] = max( 0, $line['unitPrice'] * $line['originalQuantity'] - $line['discount'] );
		}
		$sum = array_sum( $costs );
		if ( $amount <= 0 || $sum <= 0 ) {
			return $lines;
		}
		$amount = min( $amount, round( $sum, 2 ) );
		arsort( $costs );
		$left = $amount;
		// Smallest first: the largest line takes what rounding leaves over.
		foreach ( array_reverse( array_keys( $costs ) ) as $i ) {
			$share                  = array_key_first( $costs ) === $i ? $left : min( $left, round( $amount * $costs[ $i ] / $sum, 2 ) );
			$lines[ $i ]['discount'] = round( $lines[ $i ]['discount'] + $share, 6 );
			$left                   = round( $left - $share, 2 );
		}
		return $lines;
	}

	/**
	 * Tax numbers and titles a Turkish checkout plugin may have saved on the order, by the usual
	 * meta key spellings. Returned under the names the service understands.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function attributes( $order ) {
		$out = array();
		foreach ( $order->get_meta_data() as $meta ) {
			$data  = $meta->get_data();
			$key   = strtolower( (string) $data['key'] );
			$value = $data['value'];
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) || 0 === strpos( $key, '_acfatura' ) ) {
				continue;
			}
			$value = trim( (string) $value );
			if ( false !== strpos( $key, 'vergi_dairesi' ) || false !== strpos( $key, 'tax_office' ) || false !== strpos( $key, 'vergidairesi' ) ) {
				$out['vergi dairesi'] = $value;
			} elseif ( false !== strpos( $key, 'vkn' ) || false !== strpos( $key, 'vergi_no' ) || false !== strpos( $key, 'vergi_numara' ) || false !== strpos( $key, 'tax_number' ) || false !== strpos( $key, 'tax_no' ) ) {
				$out['vkn'] = $value;
			} elseif ( false !== strpos( $key, 'tckn' ) || false !== strpos( $key, 'tc_kimlik' ) || false !== strpos( $key, 'tc_no' ) || false !== strpos( $key, 'kimlik_no' ) || preg_match( '/(^|_)tc$/', $key ) ) {
				$out['tckn'] = $value;
			}
		}
		/**
		 * Lets a shop supply the buyer's tax details from wherever it keeps them.
		 * Keys: "tckn", "vkn", "vergi dairesi", "unvan".
		 */
		return (array) apply_filters( 'acfatura_order_attributes', $out, $order );
	}

	/**
	 * Carrier and tracking number, when a shipment-tracking plugin saved them.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function shipment( $order ) {
		$carrier  = '';
		$tracking = '';
		$items    = $order->get_meta( '_wc_shipment_tracking_items' );
		if ( is_array( $items ) && ! empty( $items ) ) {
			$first    = (array) reset( $items );
			$carrier  = ! empty( $first['custom_tracking_provider'] ) ? $first['custom_tracking_provider'] : ( isset( $first['tracking_provider'] ) ? $first['tracking_provider'] : '' );
			$tracking = isset( $first['tracking_number'] ) ? $first['tracking_number'] : '';
		}
		return (array) apply_filters(
			'acfatura_order_shipment',
			array(
				'carrier'        => (string) $carrier,
				'trackingNumber' => (string) $tracking,
			),
			$order
		);
	}

	/**
	 * The order as the service needs it to prepare an invoice. Sent for the request at hand; the
	 * service does not store it.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function payload( $order ) {
		$incl  = (bool) $order->get_prices_include_tax();
		$lines = array();
		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			$qty = (float) $item->get_quantity();
			if ( $qty <= 0 ) {
				continue;
			}
			$refunded     = abs( (float) $order->get_qty_refunded_for_item( $item_id ) );
			$subtotal     = (float) $item->get_subtotal();
			$subtotal_tax = (float) $item->get_subtotal_tax();
			$total        = (float) $item->get_total();
			$total_tax    = (float) $item->get_total_tax();
			$lines[]      = array(
				'name'             => wp_strip_all_tags( $item->get_name() ),
				'quantity'         => max( 0, $qty - $refunded ),
				'originalQuantity' => $qty,
				'unitPrice'        => ( $subtotal + ( $incl ? $subtotal_tax : 0 ) ) / $qty,
				'discount'         => max( 0, ( $subtotal - $total ) + ( $incl ? ( $subtotal_tax - $total_tax ) : 0 ) ),
				'vatRate'          => self::rate( $subtotal, $subtotal_tax ),
			);
		}
		// Fees charged on the order (cash on delivery and the like) are invoiced as their own lines; a
		// negative fee (a loyalty discount and the like) is a discount on what was sold.
		$negative = 0.0;
		foreach ( $order->get_items( 'fee' ) as $fee ) {
			$total     = (float) $fee->get_total();
			$total_tax = (float) $fee->get_total_tax();
			if ( $total <= 0 ) {
				$negative += abs( $total + ( $incl ? $total_tax : 0 ) );
				continue;
			}
			$lines[] = array(
				'name'             => wp_strip_all_tags( $fee->get_name() ),
				'quantity'         => 1,
				'originalQuantity' => 1,
				'unitPrice'        => $total + ( $incl ? $total_tax : 0 ),
				'discount'         => 0,
				'vatRate'          => self::rate( $total, $total_tax ),
			);
		}

		$lines = self::spread_discount( $lines, $negative );

		$shipping_total = (float) $order->get_shipping_total();
		$shipping_tax   = (float) $order->get_shipping_tax();
		$shipping       = null;
		if ( $shipping_total > 0 ) {
			$shipping = array(
				'title'   => wp_strip_all_tags( $order->get_shipping_method() ),
				'price'   => $shipping_total + ( $incl ? $shipping_tax : 0 ),
				'vatRate' => self::rate( $shipping_total, $shipping_tax ),
			);
		}

		// Turkish addresses in WooCommerce: the state is the province, the city field the district.
		$country = (string) $order->get_billing_country();
		$state   = (string) $order->get_billing_state();
		$states  = $country ? WC()->countries->get_states( $country ) : array();
		$city    = is_array( $states ) && isset( $states[ $state ] ) ? $states[ $state ] : '';
		$town    = (string) $order->get_billing_city();
		$names   = WC()->countries->get_countries();

		$shipment = self::shipment( $order );
		$paid     = $order->get_date_paid();
		$done     = $order->get_date_completed();
		$created  = $order->get_date_created();

		return array(
			'id'             => (string) $order->get_id(),
			'name'           => '#' . $order->get_order_number(),
			'createdAt'      => $created ? $created->format( 'c' ) : gmdate( 'c' ),
			'taxesIncluded'  => $incl,
			'currency'       => $order->get_currency(),
			'total'          => (float) $order->get_total() - (float) $order->get_total_refunded(),
			'refunded'       => (float) $order->get_total_refunded(),
			'status'         => $order->get_status(),
			'lines'          => $lines,
			'shipping'       => $shipping,
			'buyer'          => array(
				'firstName' => (string) $order->get_billing_first_name(),
				'lastName'  => (string) $order->get_billing_last_name(),
				'company'   => (string) $order->get_billing_company(),
				'address'   => trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() ),
				'district'  => '' !== $city && $city !== $town ? $town : '',
				'city'      => '' !== $city ? $city : $town,
				'zip'       => (string) $order->get_billing_postcode(),
				'country'   => isset( $names[ $country ] ) ? $names[ $country ] : $country,
				'phone'     => (string) $order->get_billing_phone(),
				'email'     => (string) $order->get_billing_email(),
			),
			'attributes'     => self::attributes( $order ),
			'paymentMethod'  => (string) $order->get_payment_method_title(),
			'paidAt'         => $paid ? $paid->format( 'c' ) : null,
			'carrier'        => '' !== $shipment['carrier'] ? $shipment['carrier'] : null,
			'trackingNumber' => '' !== $shipment['trackingNumber'] ? $shipment['trackingNumber'] : null,
			'shippedAt'      => $done ? $done->format( 'c' ) : null,
			'site'           => array(
				'name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'url'   => home_url(),
				'email' => (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			),
		);
	}
}
