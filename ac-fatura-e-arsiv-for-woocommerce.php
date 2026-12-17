<?php
/**
 * Plugin Name:       AC Fatura – Yapay Zekâ Destekli e-Arşiv Fatura for WooCommerce
 * Plugin URI:        https://alpercengiz.com/acfatura/
 * Description:       For merchants in Türkiye: issue GİB e-Arşiv invoices for your WooCommerce orders from your own GİB e-Arşiv Portal account, signed with GİB's SMS code. KankAI™, the AI assistant, lines up the invoices ready to sign. No integrator, no credits. 10 invoices a month free.
 * Version:           1.4.6
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            AC Studio
 * Author URI:        https://alpercengiz.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ac-fatura-e-arsiv-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 7.1
 * WC tested up to:   11.3
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;

define( 'ACFATURA_VERSION', '1.4.6' );
define( 'ACFATURA_FILE', __FILE__ );
define( 'ACFATURA_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Address of the AC Fatura service. The plugin sends order data there only after the site
 * administrator has agreed to it on the plugin's first screen (see readme: External services).
 * A different address can be set in wp-config.php for testing.
 */
if ( ! defined( 'ACFATURA_API_URL' ) ) {
	define( 'ACFATURA_API_URL', 'https://api.faturaservisi.com' );
}

// The Turkish translation ships inside the plugin until WordPress.org delivers its language pack; a language pack
// in wp-content/languages/plugins is loaded first when there is one.
add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'ac-fatura-e-arsiv-for-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);

// Works with WooCommerce's order tables (HPOS): orders are read and written through WC_Order only.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
					if ( ! $screen || 'plugins' !== $screen->id ) {
						return;
					}
					echo '<div class="notice notice-error"><p>' . esc_html__( 'AC Fatura does not work without WooCommerce being active.', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</p></div>';
				}
			);
			return;
		}
		require_once ACFATURA_DIR . 'includes/class-acfatura-api.php';
		require_once ACFATURA_DIR . 'includes/class-acfatura-orders.php';
		require_once ACFATURA_DIR . 'includes/class-acfatura-admin.php';
		require_once ACFATURA_DIR . 'includes/class-acfatura-kankai.php';
		ACFatura_Orders::init();
		ACFatura_Admin::init();
		ACFatura_Kankai::init();
	}
);

/**
 * The service proves that a registration really comes from this site by reading this value back.
 * Only the SHA-256 of the challenge is served, never the challenge itself, so reading it gives a
 * stranger nothing to register with. It exists only for the minute a registration takes.
 */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'ac-fatura/v1',
			'/verify',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function () {
					$challenge = get_transient( 'acfatura_challenge' );
					return new WP_REST_Response( array( 'challenge_sha256' => is_string( $challenge ) && '' !== $challenge ? hash( 'sha256', $challenge ) : '' ), 200 );
				},
			)
		);
	}
);

// Once a day the plugin asks the service for the site's plan, so the administrator is told in time when a paid period is ending.
register_activation_hook(
	__FILE__,
	static function () {
		if ( ! wp_next_scheduled( 'acfatura_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'acfatura_daily' );
		}
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'acfatura_daily' );
	}
);
add_action(
	'acfatura_daily',
	static function () {
		if ( class_exists( 'ACFatura_Api' ) && ACFatura_Api::registered() ) {
			$state = ACFatura_Api::call( array( 'action' => 'state' ) );
			if ( ! empty( $state['ok'] ) && isset( $state['plan'] ) ) {
				update_option( 'acfatura_plan', ACFatura_Admin::clean_plan( $state['plan'] ), false );
			}
		}
	}
);
