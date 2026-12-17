<?php
/**
 * Talks to the AC Fatura service.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTTP client for the service. Nothing is sent before the administrator has agreed (register()).
 */
class ACFatura_Api {

	/**
	 * Whether this site has an API key, i.e. the administrator agreed and the site was registered.
	 */
	public static function registered() {
		return '' !== (string) get_option( 'acfatura_api_key', '' );
	}

	/**
	 * Sends one request and returns the decoded answer. On a transport error the answer is
	 * array( 'ok' => false, 'message' => ... ) so callers handle a single shape.
	 *
	 * @param string $path    Path on the service.
	 * @param array  $body    JSON body.
	 * @param string $key     API key, or '' for the registration call.
	 * @param int    $timeout Seconds.
	 */
	private static function post( $path, array $body, $key, $timeout ) {
		$headers = array(
			'Content-Type' => 'application/json; charset=utf-8',
			'Accept'       => 'application/json',
		);
		if ( '' !== $key ) {
			$headers['Authorization'] = 'Bearer ' . $key;
		}
		$response = wp_remote_post(
			untrailingslashit( ACFATURA_API_URL ) . $path,
			array(
				'timeout'             => $timeout,
				// The service never redirects; the key and the data go to its own address only.
				'redirection'         => 0,
				'limit_response_size' => 20 * MB_IN_BYTES,
				'headers'             => $headers,
				'body'                => wp_json_encode( $body ),
				'user-agent'          => 'AC-Fatura-WooCommerce/' . ACFATURA_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'The AC Fatura service could not be reached. Please try again a little later.', 'ac-fatura-e-arsiv-for-woocommerce' ),
			);
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'The AC Fatura service gave an unexpected response.', 'ac-fatura-e-arsiv-for-woocommerce' ),
			);
		}
		// The key is no longer valid (site registered again elsewhere, or removed): ask to connect again.
		if ( 401 === (int) wp_remote_retrieve_response_code( $response ) && '' !== $key ) {
			delete_option( 'acfatura_api_key' );
		}
		return $data;
	}

	/**
	 * An API call for this site.
	 *
	 * @param array $body    Must contain 'action'.
	 * @param int   $timeout Seconds; signing and documents talk to GİB and can take a while.
	 */
	public static function call( array $body, $timeout = 60 ) {
		$key = (string) get_option( 'acfatura_api_key', '' );
		if ( '' === $key ) {
			return array(
				'ok'      => false,
				'message' => __( 'First set up the AC Fatura connection.', 'ac-fatura-e-arsiv-for-woocommerce' ),
			);
		}
		return self::post( '/woo/api', $body, $key, $timeout );
	}

	/**
	 * Registers the site after the administrator's consent. The service reads the challenge back
	 * from this site's REST endpoint to make sure the request is genuine.
	 */
	public static function register() {
		$challenge = wp_generate_password( 40, false, false );
		set_transient( 'acfatura_challenge', $challenge, 10 * MINUTE_IN_SECONDS );
		$answer = self::post(
			'/woo/register',
			array(
				'siteUrl'   => home_url(),
				'challenge' => $challenge,
				'email'     => get_option( 'admin_email' ),
				'consent'   => true,
				// Proves that this is still the same site; without it the stored GİB connection is not handed over.
				'oldKey'    => (string) get_option( 'acfatura_api_key', '' ),
			),
			'',
			45
		);
		delete_transient( 'acfatura_challenge' );
		if ( ! empty( $answer['ok'] ) && ! empty( $answer['apiKey'] ) ) {
			update_option( 'acfatura_api_key', sanitize_text_field( $answer['apiKey'] ), false );
			update_option( 'acfatura_consent_at', time(), false );
		}
		return $answer;
	}
}
