<?php
/**
 * Admin screens and the actions behind their buttons.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce → AC Fatura.
 */
class ACFatura_Admin {

	const SLUG = 'ac-fatura';
	const CAP  = 'manage_woocommerce';

	/**
	 * The service's answer to "state", fetched at most once per page load.
	 *
	 * @var array|null
	 */
	private static $state = null;

	/**
	 * Message of the last action, until the page has shown it.
	 *
	 * @var array|null
	 */
	private static $flash = null;

	/**
	 * Action being handled; kept with its message so that the page can show it in place.
	 *
	 * @var string
	 */
	private static $doing = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_post_acfatura', array( __CLASS__, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'plan_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ACFATURA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', 'AC Fatura', 'AC Fatura', self::CAP, self::SLUG, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Faturalar', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$on_page   = 'woocommerce_page_' . self::SLUG === $hook;
		$on_orders = in_array( $hook, array( 'edit.php', 'woocommerce_page_wc-orders' ), true );
		// The file's change time joins the version, so a cache in front of the site never serves an old copy after an update.
		$ver = static function ( $file ) {
			return ACFATURA_VERSION . '.' . (int) filemtime( ACFATURA_DIR . $file );
		};
		if ( $on_page || $on_orders ) {
			wp_enqueue_style( 'acfatura-admin', plugins_url( 'assets/admin.css', ACFATURA_FILE ), array(), $ver( 'assets/admin.css' ) );
		}
		if ( $on_page ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
			if ( isset( $_GET['tab'] ) && 'settings' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
				wp_enqueue_media(); // The logo is picked from the media library.
			}
			wp_enqueue_script( 'acfatura-admin', plugins_url( 'assets/admin.js', ACFATURA_FILE ), array(), $ver( 'assets/admin.js' ), true );
		}
	}

	/**
	 * Address of one of the plugin's screens.
	 *
	 * @param string $tab  invoices | order | settings | plan | help.
	 * @param array  $args Extra query arguments.
	 */
	public static function url( $tab = 'invoices', array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Address that runs an action. Used for links; forms carry the same fields as hidden inputs.
	 *
	 * @param string $do   Action name.
	 * @param array  $args Extra arguments.
	 */
	public static function action_url( $do, array $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'acfatura', 'do' => $do ), $args ), admin_url( 'admin-post.php' ) ), 'acfatura' );
	}

	/**
	 * Opening of a form that runs an action.
	 *
	 * @param string $do     Action name.
	 * @param string $back   Tab to return to.
	 * @param array  $hidden Extra hidden fields.
	 */
	public static function form_open( $do, $back = 'invoices', array $hidden = array() ) {
		self::flash_at( $do );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'acfatura' );
		echo '<input type="hidden" name="action" value="acfatura">';
		echo '<input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		echo '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
		foreach ( $hidden as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
	}

	/**
	 * The plan as kept in the options table: only the fields the notice and screens read, cleaned.
	 *
	 * @param mixed $plan The service's answer.
	 */
	public static function clean_plan( $plan ) {
		$plan = is_array( $plan ) ? $plan : array();
		return array(
			'label'       => isset( $plan['label'] ) ? sanitize_text_field( (string) $plan['label'] ) : '',
			'until'       => isset( $plan['until'] ) ? sanitize_text_field( (string) $plan['until'] ) : '',
			'provisional' => ! empty( $plan['provisional'] ),
			'used'        => isset( $plan['used'] ) ? absint( $plan['used'] ) : 0,
			'limit'       => isset( $plan['limit'] ) ? absint( $plan['limit'] ) : 0,
		);
	}

	public static function state() {
		if ( null === self::$state ) {
			self::$state = ACFatura_Api::call( array( 'action' => 'state' ), 30 );
			if ( ! empty( self::$state['ok'] ) && isset( self::$state['plan'] ) ) {
				update_option( 'acfatura_plan', self::clean_plan( self::$state['plan'] ), false );
			}
		}
		return self::$state;
	}

	private static function flash( $ok, $message, array $extra = array() ) {
		set_transient( 'acfatura_flash_' . get_current_user_id(), array_merge( array( 'ok' => (bool) $ok, 'message' => (string) $message, 'do' => self::$doing ), $extra ), 120 );
	}

	/**
	 * Shows the message left by the last action next to the part of the page it belongs to, so
	 * that it is seen where the user was working instead of at the top of a long page. Called
	 * with the name of an action (each form does this for its own) or of a page section; with
	 * no name it shows a message nothing has claimed.
	 *
	 * @param string|null $place Action or section name.
	 */
	public static function flash_at( $place = null ) {
		$flash = self::$flash;
		if ( ! is_array( $flash ) || '' === $flash['message'] ) {
			return;
		}
		if ( null !== $place ) {
			$alias = array(
				'disconnect'      => 'connect',
				'sms-test'        => 'phone',
				'phone-confirmed' => 'phone',
				'sign-resend'     => 'sign-finish',
				'billing-claim'   => 'billing',
				'billing-cancel'  => 'billing',
			);
			$from  = isset( $flash['do'] ) ? (string) $flash['do'] : '';
			$from  = isset( $alias[ $from ] ) ? $alias[ $from ] : $from;
			if ( '' === $from || $from !== $place ) {
				return;
			}
		}
		self::$flash = null;
		echo '<div id="acfatura-flash" class="notice ' . ( $flash['ok'] ? 'notice-success' : 'notice-error' ) . ' inline"><p>' . esc_html( $flash['message'] ) . '</p>';
		if ( ! empty( $flash['skipped'] ) ) {
			foreach ( $flash['skipped'] as $s ) {
				echo '<p>' . esc_html( ( isset( $s['orderName'] ) ? $s['orderName'] : '' ) . ': ' . ( isset( $s['reason'] ) ? $s['reason'] : '' ) ) . '</p>';
			}
		}
		echo '</div>';
	}

	/**
	 * Turns a service answer into the message shown after the redirect, and keeps any invoice
	 * statuses it carries on the orders.
	 *
	 * @param array $answer Service answer.
	 */
	private static function flash_answer( $answer ) {
		if ( ! empty( $answer['invoices'] ) ) {
			ACFatura_Orders::store_statuses( $answer['invoices'] );
		}
		self::flash(
			! empty( $answer['ok'] ),
			isset( $answer['message'] ) ? $answer['message'] : '',
			array( 'skipped' => isset( $answer['skipped'] ) && is_array( $answer['skipped'] ) ? $answer['skipped'] : array() )
		);
	}

	/**
	 * A paid period that is about to end, or has ended: said on the plugin's page and the
	 * WooCommerce order screens only, never across the rest of the dashboard.
	 */
	public static function plan_notice() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// Only on the plugin's own page (WordPress.org guideline 11: notices stay where they belong).
		$ours   = array( 'woocommerce_page_' . self::SLUG );
		if ( ! $screen || ! in_array( $screen->id, $ours, true ) ) {
			return;
		}
		$plan = get_option( 'acfatura_plan' );
		if ( ! is_array( $plan ) || empty( $plan['until'] ) || ! empty( $plan['provisional'] ) ) {
			return;
		}
		$left = ( strtotime( $plan['until'] ) - time() ) / DAY_IN_SECONDS;
		if ( $left > 7 ) {
			return;
		}
		$date = wp_date( get_option( 'date_format' ), strtotime( $plan['until'] ) );
		/* translators: 1: plan name, 2: date */
		$text = $left > 0 ? __( 'AC Fatura: %1$s paketinizin süresi %2$s tarihinde doluyor.', 'ac-fatura-e-arsiv-for-woocommerce' ) : __( 'AC Fatura: %1$s paketinizin süresi %2$s tarihinde doldu; kısa bir ek sürenin ardından Ücretsiz pakete dönülecek.', 'ac-fatura-e-arsiv-for-woocommerce' );
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( $text, $plan['label'], $date ) ) . ' <a href="' . esc_url( self::url( 'plan' ) ) . '">' . esc_html__( 'Paketi yenile', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</a></p></div>';
	}

	// ------------------------------------------------------------------ screens

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Bu sayfayı görme yetkiniz yok.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'invoices';

		$wide = in_array( $tab, array( 'invoices', 'plan', 'order' ), true );
		echo '<div class="wrap acfatura acfatura-wp ' . ( $wide ? 'acfatura-wide' : 'acfatura-narrow' ) . '">';
		echo '<h1 class="acfatura-title"><img src="' . esc_url( plugins_url( 'assets/icon.png', ACFATURA_FILE ) ) . '" alt="" width="32" height="32"> AC Fatura</h1>';

		$flash = get_transient( 'acfatura_flash_' . get_current_user_id() );
		if ( is_array( $flash ) ) {
			delete_transient( 'acfatura_flash_' . get_current_user_id() );
			self::$flash = $flash;
		}

		// The body is built first: a form or section that the message belongs to shows it in
		// place, and only a message nothing claimed goes on top.
		ob_start();
		self::body( $tab );
		$body = ob_get_clean();
		self::flash_at();
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
		echo '</div>';
	}

	/**
	 * Everything on the page under the title.
	 *
	 * @param string $tab Current tab.
	 */
	private static function body( $tab ) {
		if ( ! ACFatura_Api::registered() ) {
			include ACFATURA_DIR . 'includes/views/consent.php';
			return;
		}

		$state = self::state();
		if ( empty( $state['ok'] ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( isset( $state['message'] ) ? $state['message'] : '' ) . '</p></div>';
			if ( ! ACFatura_Api::registered() ) {
				include ACFATURA_DIR . 'includes/views/consent.php';
			}
			return;
		}

		$tabs = array(
			'invoices' => __( 'Faturalar', 'ac-fatura-e-arsiv-for-woocommerce' ),
			'settings' => __( 'Ayarlar', 'ac-fatura-e-arsiv-for-woocommerce' ),
			'plan'     => __( 'Paketler', 'ac-fatura-e-arsiv-for-woocommerce' ),
			'help'     => __( 'Yardım', 'ac-fatura-e-arsiv-for-woocommerce' ),
		);
		// The same four sections as the Shopify app's menu, drawn as its pill tabs.
		echo '<nav class="acfatura-tabs" aria-label="' . esc_attr__( 'AC Fatura bölümleri', 'ac-fatura-e-arsiv-for-woocommerce' ) . '">';
		foreach ( $tabs as $key => $label ) {
			$active = $key === $tab || ( 'order' === $tab && 'invoices' === $key );
			echo '<a class="acfatura-tab" href="' . esc_url( self::url( $key ) ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';

		if ( ! empty( $state['demo'] ) ) {
			/* translators: %s: the demo SMS code */
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Demo modu', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</strong> ' . esc_html( sprintf( __( 'Bu site demo hesabına bağlı: hiçbir fatura GİB\'e gönderilmez ve SMS gelmez. SMS kodu istendiğinde %s yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ), $state['demo'] ) ) . '</p></div>';
		}
		if ( ! empty( $state['broken'] ) ) {
			echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'GİB bağlantısı düştü.', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</strong> ' . esc_html__( 'GİB kayıtlı şifrenizle girişi kabul etmedi; Ayarlar\'dan yeniden bağlanın.', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</p></div>';
		}

		$view = in_array( $tab, array( 'invoices', 'order', 'settings', 'plan', 'help' ), true ) ? $tab : 'invoices';
		include ACFATURA_DIR . 'includes/views/' . $view . '.php';
	}

	// ------------------------------------------------------------------ actions

	/**
	 * Reads a posted text field.
	 *
	 * @param string $name Field name.
	 */
	private static function field( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- verified in handle().
		return isset( $_REQUEST[ $name ] ) && is_scalar( $_REQUEST[ $name ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $name ] ) ) : '';
	}

	/**
	 * Reads a posted multi-line field.
	 *
	 * @param string $name Field name.
	 */
	private static function textarea( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- verified in handle().
		return isset( $_POST[ $name ] ) && is_scalar( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
	}

	/**
	 * Payloads of the orders with the given ids.
	 *
	 * @param array $ids Order ids.
	 */
	public static function payloads( array $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			$order = wc_get_order( absint( $id ) );
			if ( $order ) {
				$out[] = ACFatura_Orders::payload( $order );
			}
		}
		return $out;
	}

	public static function handle() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
		}
		check_admin_referer( 'acfatura' );

		$do       = sanitize_key( self::field( 'do' ) );
		self::$doing = $do;
		$back     = sanitize_key( self::field( 'back' ) );
		$order_id = absint( self::field( 'order_id' ) );
		$redirect = self::url( $back ? $back : 'invoices', $order_id && 'order' === $back ? array( 'order_id' => $order_id ) : array() );

		switch ( $do ) {
			case 'register':
				if ( '1' !== self::field( 'consent' ) ) {
					self::flash( false, __( 'Devam etmek için veri aktarımını onaylamanız gerekir.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
					break;
				}
				$answer = ACFatura_Api::register();
				self::flash( ! empty( $answer['ok'] ), ! empty( $answer['ok'] ) ? __( 'Siteniz AC Fatura\'ya bağlandı. Şimdi GİB hesabınızı bağlayın.', 'ac-fatura-e-arsiv-for-woocommerce' ) : ( isset( $answer['message'] ) ? $answer['message'] : '' ) );
				$redirect = self::url( ! empty( $answer['ok'] ) ? 'settings' : 'invoices' );
				break;

			case 'connect':
				// The GİB password is passed on as typed and is not kept in WordPress.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
				$password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'connect', 'userCode' => self::field( 'user_code' ), 'password' => $password ) ) );
				break;

			case 'disconnect':
			case 'sms-test':
			case 'phone-confirmed':
			case 'sign-resend':
				self::flash_answer( ACFatura_Api::call( array( 'action' => $do ) ) );
				if ( 'sms-test' === $do ) {
					$redirect = add_query_arg( 'sms', '1', $redirect );
				}
				break;

			case 'rules':
				self::flash_answer(
					ACFatura_Api::call(
						array(
							'action'         => 'rules',
							'invoiceTrigger' => self::field( 'invoice_trigger' ),
							'defaultVatRate' => (int) self::field( 'default_vat_rate' ),
							'vatExemptNote'  => self::field( 'vat_exempt_note' ),
						)
					)
				);
				break;

			case 'carriers':
				$carriers = array();
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
				$names = isset( $_POST['carrier_name'] ) && is_array( $_POST['carrier_name'] ) ? wp_unslash( $_POST['carrier_name'] ) : array();
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$tax_ids = isset( $_POST['carrier_tax_id'] ) && is_array( $_POST['carrier_tax_id'] ) ? wp_unslash( $_POST['carrier_tax_id'] ) : array();
				foreach ( $names as $i => $name ) {
					$carriers[] = array(
						'name'  => sanitize_text_field( $name ),
						'taxId' => isset( $tax_ids[ $i ] ) ? sanitize_text_field( $tax_ids[ $i ] ) : '',
					);
				}
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'carriers', 'carriers' => $carriers ) ) );
				break;

			case 'pdf-template':
			case 'templates':
				self::flash_answer(
					ACFatura_Api::call(
						array(
							'action'    => 'templates',
							'autoEmail' => '1' === self::field( 'auto_email' ),
							'templates' => array(
								'email' => array(
									'theme'        => sanitize_key( self::field( 'email_theme' ) ),
									'subject'      => self::field( 'email_subject' ),
									'body'         => self::textarea( 'email_body' ),
									'showBranding' => '1' === self::field( 'show_branding' ),
								),
								'pdf'   => array(
									'theme'             => sanitize_key( self::field( 'pdf_theme' ) ),
									'logoUrl'           => esc_url_raw( self::field( 'logo_url' ), array( 'https' ) ),
									'accentColor'       => self::field( 'accent_color' ),
									'footer'            => self::textarea( 'pdf_footer' ),
									'showReturnSection' => '1' === self::field( 'show_return' ),
									'showNote'          => '1' === self::field( 'show_note' ),
								),
							),
						)
					)
				);
				break;

			case 'sign-start':
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$ids   = isset( $_POST['order_ids'] ) && is_array( $_POST['order_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['order_ids'] ) ) : array();
				$ids   = $order_id ? array( $order_id ) : $ids;
				$items = array();
				foreach ( self::payloads( $ids ) as $payload ) {
					$items[] = array(
						'order'   => $payload,
						'typedId' => $order_id ? self::field( 'typed_id' ) : '',
						'rate'    => $order_id ? self::field( 'rate' ) : '',
					);
				}
				if ( empty( $items ) ) {
					self::flash( false, __( 'Önce listeden sipariş seçin.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
					break;
				}
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'sign-start', 'items' => $items ), 120 ) );
				break;

			case 'sign-finish':
				// The orders waiting for the code go along so that the invoice e-mail can be sent to their buyers.
				$state   = self::state();
				$waiting = ! empty( $state['pending']['orderIds'] ) ? (array) $state['pending']['orderIds'] : array();
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'sign-finish', 'code' => self::field( 'code' ), 'orders' => self::payloads( $waiting ) ), 180 ) );
				break;

			case 'sign-abort':
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'sign-abort' ), 60 ) );
				break;

			case 'kankai-pref':
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'kankai-pref', 'on' => '1' === self::field( 'kankai_on' ) ) ) );
				break;

			case 'cancel':
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'cancel', 'orderId' => (string) $order_id, 'reason' => self::field( 'reason' ) ), 90 ) );
				break;

			case 'skip':
				$order = wc_get_order( $order_id );
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'skip', 'orderId' => (string) $order_id, 'name' => $order ? '#' . $order->get_order_number() : '', 'reason' => sanitize_key( self::field( 'skip_reason' ) ) ) ) );
				break;

			case 'unskip':
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'unskip', 'orderId' => (string) $order_id ) ) );
				break;

			case 'email':
				$payloads = self::payloads( array( $order_id ) );
				if ( $payloads ) {
					self::flash_answer( ACFatura_Api::call( array( 'action' => 'email', 'order' => $payloads[0] ), 120 ) );
				}
				break;

			case 'document':
				self::document( $order_id, sanitize_key( self::field( 'format' ) ) );
				break;

			case 'billing-request':
				self::flash_answer(
					ACFatura_Api::call(
						array(
							'action'  => 'billing-request',
							'plan'    => sanitize_key( self::field( 'plan' ) ),
							'months'  => (int) self::field( 'months' ),
							'founder' => '1' === self::field( 'founder' ) ? '1' : '',
							'method'  => 'card' === self::field( 'method' ) ? 'card' : 'transfer',
							'billing' => array(
								'name'      => self::field( 'billing_name' ),
								'taxId'     => self::field( 'billing_tax_id' ),
								'taxOffice' => self::field( 'billing_tax_office' ),
								'address'   => self::field( 'billing_address' ),
								'email'     => sanitize_email( self::field( 'billing_email' ) ),
								'phone'     => self::field( 'billing_phone' ),
							),
						)
					)
				);
				break;

			case 'promo-redeem':
				self::flash_answer( ACFatura_Api::call( array( 'action' => 'promo-redeem', 'code' => self::field( 'promo_code' ) ) ) );
				break;

			case 'billing-claim':
			case 'billing-cancel':
				self::flash_answer( ACFatura_Api::call( array( 'action' => $do, 'id' => self::field( 'payment_id' ) ) ) );
				break;

			case 'support':
				self::flash_answer(
					ACFatura_Api::call(
						array(
							'action'  => 'support',
							'kind'    => sanitize_key( self::field( 'kind' ) ),
							'topic'   => sanitize_key( self::field( 'topic' ) ),
							'subject' => self::field( 'subject' ),
							'message' => self::textarea( 'message' ),
							'email'   => sanitize_email( self::field( 'email' ) ),
						)
					)
				);
				break;

			case 'forget':
				delete_option( 'acfatura_api_key' );
				self::flash( true, __( 'Bu sitenin AC Fatura bağlantısı kaldırıldı.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				break;
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Sends GİB's own document for an order's invoice to the browser. The file comes from the
	 * service on request and is not kept in WordPress.
	 *
	 * @param int    $order_id Order id.
	 * @param string $format   html | pdf | zip.
	 */
	private static function document( $order_id, $format ) {
		self::send_file( ACFatura_Api::call( array( 'action' => 'document', 'orderId' => (string) $order_id, 'format' => $format ), 120 ), $format );
	}

	/**
	 * Sends a file the service returned as base64, or leaves its error message for the page.
	 *
	 * @param array  $answer Service answer.
	 * @param string $format html | pdf | zip.
	 */
	private static function send_file( $answer, $format ) {
		if ( empty( $answer['ok'] ) || empty( $answer['base64'] ) ) {
			self::flash( false, isset( $answer['message'] ) ? $answer['message'] : __( 'Belge alınamadı.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
			return;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- file content from the service.
		$bytes = base64_decode( $answer['base64'], true );
		if ( false === $bytes ) {
			self::flash( false, __( 'Belge okunamadı.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
			return;
		}
		$mimes    = array( 'html' => 'text/html; charset=utf-8', 'pdf' => 'application/pdf', 'zip' => 'application/zip' );
		$format   = isset( $mimes[ $format ] ) ? $format : 'html';
		$filename = sanitize_file_name( isset( $answer['filename'] ) ? $answer['filename'] : 'fatura.' . $format );
		nocache_headers();
		header( 'Content-Type: ' . $mimes[ $format ] );
		header( 'X-Content-Type-Options: nosniff' );
		if ( 'html' === $format ) {
			// GİB's document is shown as is, but may not run scripts or load anything from elsewhere.
			header( "Content-Security-Policy: sandbox allow-modals; default-src 'none'; style-src 'unsafe-inline'; img-src data:" );
		} else {
			header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		}
		header( 'Content-Length: ' . strlen( $bytes ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary/HTML document sent as a file, sandboxed by the header above.
		echo $bytes;
		exit;
	}
}
