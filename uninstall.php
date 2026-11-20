<?php
/**
 * Removes what the plugin stored in WordPress. The invoices themselves are at GİB and are not
 * touched. To delete the GİB password kept by the service, use "Bağlantıyı kaldır" in the
 * plugin's settings before uninstalling.
 *
 * @package ACFatura
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'acfatura_api_key' );
delete_option( 'acfatura_consent_at' );
delete_option( 'acfatura_plan' );
delete_transient( 'acfatura_challenge' );
wp_clear_scheduled_hook( 'acfatura_daily' );
