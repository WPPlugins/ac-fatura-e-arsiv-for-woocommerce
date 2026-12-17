<?php
/**
 * Asks the service to delete the site's data (GİB password included; refused there for a copy of the site, which
 * has another address) and removes what the plugin stored in
 * WordPress. The invoices themselves are at GİB and are not touched. The invoice number and status kept on each
 * order (_acfatura_* order meta) stay: they belong to the shop's own order records, and they show which orders
 * already have an invoice if the plugin is installed again.
 *
 * @package ACFatura
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'acfatura_uninstall_site' ) ) {
	/**
	 * Cleans up one site.
	 */
	function acfatura_uninstall_site() {
		$key = (string) get_option( 'acfatura_api_key', '' );
		if ( '' !== $key ) {
			// Best effort: when the service cannot be reached the uninstall still goes on (see readme).
			wp_remote_post(
				untrailingslashit( defined( 'ACFATURA_API_URL' ) ? ACFATURA_API_URL : 'https://api.faturaservisi.com' ) . '/woo/api',
				array(
					'timeout'             => 10,
					'redirection'         => 0,
					'limit_response_size' => MB_IN_BYTES,
					'headers'             => array(
						'Content-Type'  => 'application/json; charset=utf-8',
						'Authorization' => 'Bearer ' . $key,
					),
					'body'                => wp_json_encode( array( 'action' => 'delete-data', 'siteUrl' => (string) get_option( 'home' ) ) ),
				)
			);
		}
		delete_option( 'acfatura_api_key' );
		delete_option( 'acfatura_consent_at' );
		delete_option( 'acfatura_plan' );
		delete_transient( 'acfatura_challenge' );
		foreach ( get_users( array( 'fields' => 'ID', 'capability' => 'manage_woocommerce' ) ) as $user_id ) {
			delete_transient( 'acfatura_flash_' . (int) $user_id );
		}
		wp_clear_scheduled_hook( 'acfatura_daily' );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'acfatura_order_event', array(), 'ac-fatura' );
			as_unschedule_all_actions( 'acfatura_invoice_email', array(), 'ac-fatura' );
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $acfatura_site_id ) {
		switch_to_blog( $acfatura_site_id );
		acfatura_uninstall_site();
		restore_current_blog();
	}
} else {
	acfatura_uninstall_site();
}
