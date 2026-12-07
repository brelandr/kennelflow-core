<?php
/**
 * Shared KennelFlow Business Suite license (LMFWC activate/deactivate).
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'KennelFlow_Suite_License', false ) ) {

	/**
	 * Class KennelFlow_Suite_License
	 */
	class KennelFlow_Suite_License {

		const OPT_LICENSE_KEY    = 'kennelflow_suite_license_key';
		const OPT_LICENSE_STATUS = 'kennelflow_suite_license_status';

		/**
		 * @return void
		 */
		public function __construct() {
			add_action( 'admin_init', array( $this, 'maybe_revalidate_status' ), 20 );
		}

		/**
		 * @return string
		 */
		public static function get_license_key() {
			return sanitize_text_field( (string) get_option( self::OPT_LICENSE_KEY, '' ) );
		}

		/**
		 * @return bool
		 */
		public static function is_licensed() {
			return 'valid' === get_option( self::OPT_LICENSE_STATUS, '' );
		}

		/**
		 * Re-check stored key against LMFWC when status is empty but key exists.
		 *
		 * @return void
		 */
		public function maybe_revalidate_status() {
			if ( self::is_licensed() || '' === self::get_license_key() ) {
				return;
			}

			$result = $this->validate_remote( self::get_license_key() );
			if ( true === $result ) {
				update_option( self::OPT_LICENSE_STATUS, 'valid', false );
			} elseif ( false === $result ) {
				update_option( self::OPT_LICENSE_STATUS, 'invalid', false );
			}
		}

		/**
		 * Activate license via LMFWC REST API.
		 *
		 * @param string $license_key License key.
		 * @return array{success:bool,message:string,reason?:string}
		 */
		public function activate( $license_key ) {
			$license_key = sanitize_text_field( (string) $license_key );
			if ( '' === $license_key ) {
				return array(
					'success' => false,
					'message' => __( 'License key is required.', 'kennelflow-core' ),
					'reason'  => 'license_key_empty',
				);
			}

			$consumer_key    = ltkf_get_suite_lmfwc_consumer_key();
			$consumer_secret = ltkf_get_suite_lmfwc_consumer_secret();
			if ( '' === $consumer_key || '' === $consumer_secret ) {
				return array(
					'success' => false,
					'message' => __( 'License server REST credentials are not configured. Add them on KennelFlow → Licensing or in wp-config.php.', 'kennelflow-core' ),
					'reason'  => 'credentials_missing',
				);
			}

			if ( function_exists( 'ltkf_suite_landtech_license_precheck_activation_blocked_message' ) ) {
				$block = ltkf_suite_landtech_license_precheck_activation_blocked_message(
					$license_key,
					ltkf_get_suite_license_store_url(),
					ltkf_get_suite_license_product_id(),
					ltkf_get_suite_license_shared_secret(),
					'kennelflow-core',
					defined( 'LTKF_CORE_VERSION' ) ? LTKF_CORE_VERSION : ''
				);
				if ( '' !== $block ) {
					return array(
						'success' => false,
						'message' => $block,
						'reason'  => 'landtech_precheck',
					);
				}
			}

			$response = $this->request_lmfwc( 'activate', $license_key, $consumer_key, $consumer_secret );
			if ( is_wp_error( $response ) ) {
				return array(
					'success' => false,
					'message' => $response->get_error_message(),
					'reason'  => 'transport_error',
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$ok   = self::interpret_lmfwc_response( $code, $body );

			if ( true !== $ok ) {
				$message = self::extract_lmfwc_error_message( $body );
				if ( '' === $message ) {
					$message = sprintf(
						/* translators: %d: HTTP status code */
						__( 'License activation failed (HTTP %d).', 'kennelflow-core' ),
						$code
					);
				}
				$message = self::clarify_lmfwc_activation_error_message( $message, $code );
				return array(
					'success' => false,
					'message' => $message,
					'reason'  => 'lmfwc_rejected',
				);
			}

			update_option( self::OPT_LICENSE_KEY, $license_key, false );
			update_option( self::OPT_LICENSE_STATUS, 'valid', false );

			if ( class_exists( 'KennelFlow_Landtech_License_Client_SDK', false ) ) {
				$store_url  = ltkf_get_suite_license_store_url();
				$product_id = ltkf_get_suite_license_product_id();
				$secret     = ltkf_get_suite_license_shared_secret();
				if ( '' !== $store_url && '' !== $product_id ) {
					$lt_client = new KennelFlow_Landtech_License_Client_SDK(
						$store_url,
						$product_id,
						$secret,
						'kennelflow-core',
						'kennelflow_landtech_site_token'
					);
					if ( method_exists( $lt_client, 'ensure_site_activation' ) ) {
						$lt_client->ensure_site_activation( $license_key );
					}
				}
			}

			return array(
				'success' => true,
				'message' => __( 'KennelFlow Business Suite license activated.', 'kennelflow-core' ),
			);
		}

		/**
		 * Test LMFWC REST credentials against the license store (auth only).
		 *
		 * @param string $consumer_key    Optional override key.
		 * @param string $consumer_secret Optional override secret.
		 * @return array{success:bool,message:string}
		 */
		public function test_lmfwc_credentials( $consumer_key = '', $consumer_secret = '' ) {
			$consumer_key    = ltkf_sanitize_lmfwc_credential( $consumer_key );
			$consumer_secret = ltkf_sanitize_lmfwc_credential( $consumer_secret );

			if ( '' === $consumer_key ) {
				$consumer_key = ltkf_get_suite_lmfwc_consumer_key();
			}
			if ( '' === $consumer_secret ) {
				$consumer_secret = ltkf_get_suite_lmfwc_consumer_secret();
			}

			if ( '' === $consumer_key || '' === $consumer_secret ) {
				return array(
					'success' => false,
					'message' => __( 'Enter both consumer key and consumer secret first.', 'kennelflow-core' ),
				);
			}

			$response = $this->request_lmfwc( 'validate', 'ltkf-rest-auth-test', $consumer_key, $consumer_secret );
			if ( is_wp_error( $response ) ) {
				return array(
					'success' => false,
					'message' => $response->get_error_message(),
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$msg  = self::extract_lmfwc_error_message( $body );

			// Auth succeeded when LMFWC accepts the REST key (404 = fake license, not bad REST creds).
			if ( 404 === $code && false !== stripos( $msg, 'license key is invalid' ) ) {
				return array(
					'success' => true,
					'message' => __( 'REST credentials verified with the license store.', 'kennelflow-core' ),
				);
			}

			if ( in_array( $code, array( 200, 201 ), true ) ) {
				return array(
					'success' => true,
					'message' => __( 'REST credentials verified with the license store.', 'kennelflow-core' ),
				);
			}

			if ( '' === $msg ) {
				$msg = sprintf(
					/* translators: %d: HTTP status code */
					__( 'REST credential test failed (HTTP %d).', 'kennelflow-core' ),
					$code
				);
			}

			return array(
				'success' => false,
				'message' => self::clarify_lmfwc_activation_error_message( $msg, $code ),
			);
		}

		/**
		 * Deactivate license via LMFWC REST API.
		 *
		 * @param string $license_key License key.
		 * @return array{success:bool,message:string}
		 */
		public function deactivate( $license_key = '' ) {
			$license_key = '' !== $license_key ? sanitize_text_field( (string) $license_key ) : self::get_license_key();
			if ( '' === $license_key ) {
				delete_option( self::OPT_LICENSE_KEY );
				delete_option( self::OPT_LICENSE_STATUS );
				return array(
					'success' => true,
					'message' => __( 'License cleared locally.', 'kennelflow-core' ),
				);
			}

			$consumer_key    = ltkf_get_suite_lmfwc_consumer_key();
			$consumer_secret = ltkf_get_suite_lmfwc_consumer_secret();
			if ( '' !== $consumer_key && '' !== $consumer_secret ) {
				$response = $this->request_lmfwc( 'deactivate', $license_key, $consumer_key, $consumer_secret );
				if ( is_wp_error( $response ) ) {
					return array(
						'success' => false,
						'message' => $response->get_error_message(),
					);
				}
			}

			delete_option( self::OPT_LICENSE_KEY );
			delete_option( self::OPT_LICENSE_STATUS );

			return array(
				'success' => true,
				'message' => __( 'License deactivated.', 'kennelflow-core' ),
			);
		}

		/**
		 * Validate license via LMFWC.
		 *
		 * @param string $license_key License key.
		 * @return bool|null True valid, false invalid, null inconclusive.
		 */
		public function validate_remote( $license_key ) {
			$license_key = sanitize_text_field( (string) $license_key );
			if ( '' === $license_key ) {
				return false;
			}

			$consumer_key    = ltkf_get_suite_lmfwc_consumer_key();
			$consumer_secret = ltkf_get_suite_lmfwc_consumer_secret();
			if ( '' === $consumer_key || '' === $consumer_secret ) {
				return null;
			}

			$response = $this->request_lmfwc( 'validate', $license_key, $consumer_key, $consumer_secret );
			if ( is_wp_error( $response ) ) {
				return null;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			return self::interpret_lmfwc_response( $code, $body );
		}

		/**
		 * @param string $action          activate|deactivate|validate.
		 * @param string $license_key     License key.
		 * @param string $consumer_key    LMFWC consumer key.
		 * @param string $consumer_secret LMFWC consumer secret.
		 * @return array<string,mixed>|WP_Error
		 */
		protected function request_lmfwc( $action, $license_key, $consumer_key, $consumer_secret ) {
			$base = untrailingslashit( ltkf_get_suite_license_store_url() );
			if ( '' === $base ) {
				return new WP_Error( 'ltkf_no_store', __( 'License store URL is not configured.', 'kennelflow-core' ) );
			}

			$encoded = rawurlencode( $license_key );
			$encoded = str_replace( '.', '%2E', $encoded );
			$url     = $base . '/wp-json/lmfwc/v2/licenses/' . sanitize_key( $action ) . '/' . $encoded;
			if ( function_exists( 'ltkf_suite_landtech_license_append_plugin_version_to_url' ) && defined( 'LTKF_CORE_VERSION' ) ) {
				$url = ltkf_suite_landtech_license_append_plugin_version_to_url( $url, LTKF_CORE_VERSION );
			}

			$auth = base64_encode( trim( $consumer_key ) . ':' . trim( $consumer_secret ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

			return wp_remote_get(
				$url,
				array(
					'timeout' => 20,
					'headers' => array(
						'Authorization' => 'Basic ' . $auth,
						'Accept'        => 'application/json',
					),
				)
			);
		}

		/**
		 * @param int                 $response_code HTTP status.
		 * @param array<string,mixed> $body          Decoded JSON.
		 * @return bool|null
		 */
		public static function interpret_lmfwc_response( $response_code, $body ) {
			$code = (int) $response_code;
			if ( ! in_array( $code, array( 200, 201 ), true ) ) {
				if ( 404 === $code ) {
					return false;
				}
				if ( in_array( $code, array( 400, 401, 403, 408, 429, 500, 502, 503, 504 ), true ) ) {
					return null;
				}
				return null;
			}

			if ( ! is_array( $body ) ) {
				return null;
			}

			$data = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : null;

			if ( is_array( $data ) && array_key_exists( 'valid', $data ) ) {
				$v = $data['valid'];
				if ( true === $v || 1 === $v || '1' === $v ) {
					return true;
				}
				if ( false === $v || 0 === $v || '0' === $v || '' === $v ) {
					return false;
				}
				return null;
			}

			if ( is_array( $data ) && isset( $data['status'] ) ) {
				$status_value = $data['status'];
				if ( is_numeric( $status_value ) ) {
					$sn = (int) $status_value;
					if ( in_array( $sn, array( 1, 2 ), true ) ) {
						return true;
					}
					if ( $sn >= 3 ) {
						return false;
					}
					return null;
				}
				$sk = sanitize_key( (string) $status_value );
				if ( in_array( $sk, array( 'active', 'valid', 'delivered', 'sold' ), true ) ) {
					return true;
				}
				if ( in_array( $sk, array( 'inactive', 'expired', 'disabled', 'revoked' ), true ) ) {
					return false;
				}
				return null;
			}

			if ( isset( $body['success'] ) ) {
				if ( true === $body['success'] || 1 === $body['success'] || '1' === (string) $body['success'] ) {
					return true;
				}
				if ( false === $body['success'] || 0 === $body['success'] || '0' === (string) $body['success'] ) {
					return false;
				}
			}

			return null;
		}

		/**
		 * @param array<string,mixed>|null $body JSON body.
		 * @return string
		 */
		protected static function extract_lmfwc_error_message( $body ) {
			if ( ! is_array( $body ) ) {
				return '';
			}
			if ( ! empty( $body['message'] ) && is_string( $body['message'] ) ) {
				return sanitize_text_field( $body['message'] );
			}
			if ( isset( $body['data'] ) && is_array( $body['data'] ) && ! empty( $body['data']['message'] ) ) {
				return sanitize_text_field( (string) $body['data']['message'] );
			}
			return '';
		}

		/**
		 * Expand common LMFWC/WooCommerce REST auth errors with setup guidance.
		 *
		 * @param string $message       Raw API message.
		 * @param int    $response_code HTTP status.
		 * @return string
		 */
		protected static function clarify_lmfwc_activation_error_message( $message, $response_code ) {
			$needle = strtolower( $message );
			if ( false !== strpos( $needle, 'consumer key is invalid' ) || false !== strpos( $needle, 'consumer secret is invalid' ) ) {
				return __(
					'LMFWC REST credentials on this site do not match the WooCommerce REST API key on landtechwebdesigns.com. Reinstall KennelFlow Pro from a current build zip, or under License server REST credentials paste the Read/Write key from WooCommerce → Settings → License Manager → REST API on the store.',
					'kennelflow-core'
				);
			}

			if ( 401 === (int) $response_code && '' !== $message ) {
				return $message . ' ' . __(
					'Check that LMFWC REST credentials are configured on KennelFlow → Licensing.',
					'kennelflow-core'
				);
			}

			return $message;
		}
	}
}
