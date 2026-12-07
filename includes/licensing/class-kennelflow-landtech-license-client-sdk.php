<?php
/**
 * Drop-in client SDK for premium plugins.
 *
 * @package LandTechLicenseServer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'KennelFlow_Landtech_License_Client_SDK', false ) ) {
	/**
	 * Minimal client for LandTech licensing update checks.
	 *
	 * When a G2 site token (lt2_…) is stored, it is preferred over G1 Bearer/HMAC on all routes.
	 * When a shared secret is set, obtains a 24h (filterable server-side) Bearer token via
	 * POST /landtech-license/v1/access-token (HMAC bootstrap) and uses it on /check-update and /status,
	 * falling back to per-request HMAC if the token is missing or rejected.
	 *
	 * Product ID may be a positive WooCommerce product ID (int) or a string slug (e.g. wedding-party-rsvp-pro).
	 * Do not use absint() alone — slugs must be sent as strings to the API.
	 */
	class KennelFlow_Landtech_License_Client_SDK {

		/**
		 * Seconds before token expiry to refresh.
		 *
		 * @var int
		 */
		const TOKEN_REFRESH_BUFFER = 600;

		/**
		 * License server URL.
		 *
		 * @var string
		 */
		protected $server_url = '';

		/**
		 * Product ID for API JSON: positive int or non-empty string slug; null if invalid/unset.
		 *
		 * @var int|string|null
		 */
		protected $product_id = null;

		/**
		 * Shared secret (optional).
		 *
		 * @var string
		 */
		protected $shared_secret = '';

		/**
		 * Adoption telemetry slug (X-Landtech-Client-Slug).
		 *
		 * @var string
		 */
		protected $client_slug = '';

		/**
		 * Optional encrypted G2 token store.
		 *
		 * @var KennelFlow_Landtech_License_Site_Token_Store|null
		 */
		protected $site_token_store = null;

		/**
		 * Constructor.
		 *
		 * @param string     $server_url              Server URL.
		 * @param int|string $product_id              Numeric WC product ID or string slug.
		 * @param string     $shared_secret           Shared secret (optional for G2-first greenfield zips).
		 * @param string     $client_slug             X-Landtech-Client-Slug for adoption telemetry.
		 * @param string     $site_token_option_prefix Option prefix for G2 storage; empty = no auto storage.
		 */
		public function __construct( $server_url, $product_id, $shared_secret = '', $client_slug = '', $site_token_option_prefix = '' ) {
			$this->server_url    = trailingslashit( esc_url_raw( $server_url ) );
			$this->product_id    = self::normalize_product_id( $product_id );
			$this->shared_secret = sanitize_text_field( (string) $shared_secret );
			$this->client_slug   = sanitize_key( (string) $client_slug );

			$site_token_option_prefix = sanitize_key( (string) $site_token_option_prefix );
			if ( '' !== $site_token_option_prefix && class_exists( 'KennelFlow_Landtech_License_Site_Token_Store', false ) ) {
				$this->site_token_store = new KennelFlow_Landtech_License_Site_Token_Store( $site_token_option_prefix );
			}
		}

		/**
		 * Normalize product id: positive integer or non-empty string slug; null if missing/invalid.
		 *
		 * @param mixed $product_id Raw from wp-config or option.
		 * @return int|string|null
		 */
		protected static function normalize_product_id( $product_id ) {
			if ( is_int( $product_id ) ) {
				return $product_id > 0 ? $product_id : null;
			}

			$s = '';
			if ( is_string( $product_id ) ) {
				$s = trim( $product_id );
			} elseif ( is_scalar( $product_id ) && ! is_bool( $product_id ) ) {
				$s = trim( (string) $product_id );
			}

			if ( '' === $s ) {
				return null;
			}

			if ( is_numeric( $s ) ) {
				$n = absint( $s );
				return $n > 0 ? $n : null;
			}

			return sanitize_text_field( $s );
		}

		/**
		 * @return bool
		 */
		protected function has_valid_product_id() {
			return null !== $this->product_id;
		}

		/**
		 * Stable fragment for transient/cache keys.
		 *
		 * @return string
		 */
		protected function product_id_cache_key() {
			if ( null === $this->product_id ) {
				return '';
			}
			return is_int( $this->product_id ) ? (string) $this->product_id : (string) $this->product_id;
		}

		/**
		 * Check update eligibility and retrieve package URL.
		 *
		 * @param string $license_key     License key.
		 * @param string $current_version Current plugin version (installed or requested release, per product).
		 * @param string $target_version  Optional explicit release the server should treat as latest/offered.
		 * @return array<string,mixed>|WP_Error
		 */
		public function check_update( $license_key, $current_version, $target_version = '' ) {
			$license_key = sanitize_text_field( $license_key );

			if ( empty( $license_key ) || empty( $this->server_url ) || ! $this->has_valid_product_id() ) {
				return new WP_Error( 'invalid_client_configuration', __( 'License client is not configured correctly.', 'kennelflow-core' ) );
			}

			$body = array(
				'license_key'     => $license_key,
				'product_id'      => $this->product_id,
				'current_version' => sanitize_text_field( (string) $current_version ),
			);

			$target_version = sanitize_text_field( (string) $target_version );
			if ( '' !== $target_version ) {
				$body['target_version'] = $target_version;
			}

			return $this->post_landtech_endpoint( 'check-update', $license_key, $body, true );
		}

		/**
		 * POST /status — same auth as check_update.
		 *
		 * @param string $license_key     License key.
		 * @param string $plugin_version  Optional installed plugin version for ceiling checks.
		 * @return array<string,mixed>|WP_Error
		 */
		public function get_license_status( $license_key, $plugin_version = '' ) {
			$license_key = sanitize_text_field( $license_key );

			if ( empty( $license_key ) || empty( $this->server_url ) || ! $this->has_valid_product_id() ) {
				return new WP_Error( 'invalid_client_configuration', __( 'License client is not configured correctly.', 'kennelflow-core' ) );
			}

			$body = array(
				'license_key' => $license_key,
				'product_id'  => $this->product_id,
			);

			$plugin_version = sanitize_text_field( (string) $plugin_version );
			if ( '' !== $plugin_version ) {
				$body['plugin_version'] = landtech_license_normalize_semver( $plugin_version );
			}

			return $this->post_landtech_endpoint( 'status', $license_key, $body, true );
		}

		/**
		 * POST /activate — issue or refresh G2 site token.
		 *
		 * @param string $license_key License key.
		 * @return array<string,mixed>|WP_Error
		 */
		public function activate_site( $license_key ) {
			$license_key = sanitize_text_field( $license_key );

			if ( empty( $license_key ) || empty( $this->server_url ) || ! $this->has_valid_product_id() ) {
				return new WP_Error( 'invalid_client_configuration', __( 'License client is not configured correctly.', 'kennelflow-core' ) );
			}

			$body = array(
				'license_key' => $license_key,
				'site_url'    => $this->get_site_url_for_api(),
				'product_id'  => is_int( $this->product_id ) ? $this->product_id : 0,
			);

			return $this->post_landtech_endpoint( 'activate', $license_key, $body, true );
		}

		/**
		 * POST /deactivate — revoke G2 site token for this site.
		 *
		 * @param string $license_key License key.
		 * @return array<string,mixed>|WP_Error
		 */
		public function deactivate_site( $license_key ) {
			$license_key = sanitize_text_field( $license_key );

			if ( empty( $license_key ) || empty( $this->server_url ) || ! $this->has_valid_product_id() ) {
				return new WP_Error( 'invalid_client_configuration', __( 'License client is not configured correctly.', 'kennelflow-core' ) );
			}

			$body = array(
				'license_key' => $license_key,
				'site_url'    => $this->get_site_url_for_api(),
			);

			return $this->post_landtech_endpoint( 'deactivate', $license_key, $body, true );
		}

		/**
		 * POST /enroll: join a fleet (DNS-suffix) license without a pasted key.
		 *
		 * The server checks that this site's domain is covered, calls back to prove the site controls the
		 * domain (see register_enroll_verify_route), then returns the fleet key and a G2 site token.
		 *
		 * @param int $numeric_product_id WooCommerce product ID (parent or variation) of the product line.
		 * @return array<string,mixed>|WP_Error Payload with license_key and site_token on success.
		 */
		public function enroll_fleet_site( $numeric_product_id ) {
			$numeric_product_id = absint( $numeric_product_id );
			if ( empty( $this->server_url ) || '' === $this->shared_secret || $numeric_product_id < 1 ) {
				return new WP_Error( 'invalid_client_configuration', __( 'License client is not configured correctly.', 'kennelflow-core' ) );
			}

			$timestamp = (string) time();
			$site_url  = $this->get_site_url_for_api();
			$response  = wp_remote_post(
				$this->server_url . 'wp-json/landtech-license/v1/enroll',
				array(
					'timeout' => 30,
					'headers' => array(
						'Content-Type'            => 'application/json',
						'Accept'                  => 'application/json',
						'X-Landtech-Site'         => $site_url,
						'X-Landtech-Client-Slug'  => $this->get_client_slug_header(),
						'X-Landtech-Timestamp'    => $timestamp,
						'X-Landtech-Signature'    => hash_hmac( 'sha256', 'enroll|' . $numeric_product_id . '|' . $timestamp, $this->shared_secret ),
					),
					'body'    => wp_json_encode(
						array(
							'site_url'   => $site_url,
							'product_id' => $numeric_product_id,
						)
					),
				)
			);
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( $code < 200 || $code >= 300 || ! is_array( $data ) || empty( $data['success'] ) || empty( $data['license_key'] ) || empty( $data['site_token'] ) ) {
				$reason  = is_array( $data ) && isset( $data['code'] ) ? sanitize_key( (string) $data['code'] ) : 'enroll_failed';
				$message = is_array( $data ) && isset( $data['message'] ) ? sanitize_text_field( (string) $data['message'] ) : __( 'Fleet enrollment failed.', 'kennelflow-core' );
				return new WP_Error( $reason, $message, array( 'status' => $code ) );
			}

			$this->persist_site_token_from_payload( sanitize_text_field( (string) $data['license_key'] ), $data );

			return $data;
		}

		/**
		 * Answer the license server's domain-control check for fleet enrollment.
		 *
		 * Registers GET /wp-json/landtech-license-client/v1/verify/{slug}. The route is public on purpose: it only
		 * returns hash_hmac( nonce|host|slug ) and an HMAC cannot be forged without the shared secret, which the
		 * server alone sends nonces for. Call once from the plugin bootstrap.
		 *
		 * @param string   $client_slug      Same slug passed to the SDK constructor.
		 * @param callable $secret_callback  Returns the shared secret (string).
		 * @return void
		 */
		public static function register_enroll_verify_route( $client_slug, $secret_callback ) {
			$client_slug = sanitize_key( (string) $client_slug );
			if ( '' === $client_slug || ! is_callable( $secret_callback ) ) {
				return;
			}

			add_action(
				'rest_api_init',
				static function () use ( $client_slug, $secret_callback ) {
					register_rest_route(
						'landtech-license-client/v1',
						'/verify/' . $client_slug,
						array(
							'methods'             => 'GET',
							'permission_callback' => '__return_true', // Public by design: see docblock; returns only an HMAC proof.
							'args'                => array(
								'nonce' => array(
									'required'          => true,
									'sanitize_callback' => 'sanitize_text_field',
									'validate_callback' => static function ( $value ) {
										return is_string( $value ) && 1 === preg_match( '/^[a-f0-9]{32,128}$/', $value );
									},
								),
							),
							'callback'            => static function ( $request ) use ( $client_slug, $secret_callback ) {
								$secret = (string) call_user_func( $secret_callback );
								if ( '' === $secret ) {
									return new WP_Error( 'not_configured', 'Not configured.', array( 'status' => 404 ) );
								}
								$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
								if ( 0 === strpos( $host, 'www.' ) ) {
									$host = substr( $host, 4 );
								}
								return rest_ensure_response(
									array(
										'proof' => hash_hmac( 'sha256', (string) $request->get_param( 'nonce' ) . '|' . $host . '|' . $client_slug, $secret ),
									)
								);
							},
						)
					);
				}
			);
		}

		/**
		 * Ensure a G2 site token exists (activate when missing).
		 *
		 * @param string $license_key License key.
		 * @return true|WP_Error
		 */
		public function ensure_site_activation( $license_key ) {
			$license_key = sanitize_text_field( $license_key );
			if ( '' === $license_key ) {
				return new WP_Error( 'missing_license_key', __( 'License key is required.', 'kennelflow-core' ) );
			}

			$existing = $this->get_stored_site_token( $license_key );
			if ( '' !== $existing ) {
				return true;
			}

			$result = $this->activate_site( $license_key );
			if ( is_wp_error( $result ) ) {
				return $result;
			}

			$this->persist_site_token_from_payload( $license_key, $result );

			return true;
		}

		/**
		 * @return string
		 */
		protected function get_site_url_for_api() {
			$url = home_url( '/' );
			$url = untrailingslashit( esc_url_raw( (string) $url ) );

			return (string) apply_filters( 'landtech_license_site_url_for_api', $url, $this->client_slug );
		}

		/**
		 * @return string
		 */
		protected function get_client_slug_header() {
			$slug = $this->client_slug;
			if ( '' === $slug ) {
				$slug = (string) apply_filters( 'landtech_license_client_slug', 'unknown', $this );
			}

			return sanitize_key( $slug );
		}

		/**
		 * @param string $license_key License key.
		 * @return string
		 */
		protected function get_stored_site_token( $license_key ) {
			$token = '';
			if ( $this->site_token_store instanceof KennelFlow_Landtech_License_Site_Token_Store ) {
				$token = $this->site_token_store->get( $license_key );
			}

			$token = (string) apply_filters( 'landtech_license_get_site_token', $token, $license_key, $this );

			return sanitize_text_field( $token );
		}

		/**
		 * @param string              $license_key License key.
		 * @param array<string,mixed> $payload     Response body.
		 * @return void
		 */
		protected function persist_site_token_from_payload( $license_key, array $payload ) {
			if ( empty( $payload['site_token'] ) ) {
				return;
			}

			$token = sanitize_text_field( (string) $payload['site_token'] );
			if ( $this->site_token_store instanceof KennelFlow_Landtech_License_Site_Token_Store ) {
				$this->site_token_store->store( $license_key, $token );
			}

			do_action( 'landtech_license_store_site_token', $license_key, $token, $this );
		}

		/**
		 * @param string|array<string> $response      WP HTTP response.
		 * @param string               $license_key   License key.
		 * @param array<string,mixed>  $parsed_body Parsed JSON body.
		 * @return void
		 */
		protected function maybe_persist_rotated_site_token( $response, $license_key, array $parsed_body ) {
			$rotate = '';
			if ( is_array( $response ) ) {
				$rotate = wp_remote_retrieve_header( $response, 'x-landtech-token-rotate' );
				if ( is_array( $rotate ) ) {
					$rotate = (string) end( $rotate );
				}
			}
			if ( ! is_string( $rotate ) || '' === $rotate ) {
				if ( ! empty( $parsed_body['site_token'] ) ) {
					$rotate = (string) $parsed_body['site_token'];
				}
			}
			if ( '' !== $rotate && 0 === strpos( $rotate, 'lt2_' ) ) {
				$this->persist_site_token_from_payload( $license_key, array( 'site_token' => $rotate ) );
			}
		}

		/**
		 * Drop stored G2 site token (invalid auth or local deactivate).
		 *
		 * @param string $license_key License key (unused; API symmetry).
		 * @return void
		 */
		public function clear_site_token_cache( $license_key ) {
			unset( $license_key );
			if ( $this->site_token_store instanceof KennelFlow_Landtech_License_Site_Token_Store ) {
				$this->site_token_store->clear();
			}

			do_action( 'landtech_license_clear_site_token', $this );
		}

		/**
		 * Convenience helper for package URL extraction.
		 *
		 * @param string $license_key     License key.
		 * @param string $current_version Current version.
		 * @param string $target_version  Optional explicit release for server latest_version resolution.
		 * @return string|WP_Error
		 */
		public function get_package_url( $license_key, $current_version, $target_version = '' ) {
			$result = $this->check_update( $license_key, $current_version, $target_version );
			if ( is_wp_error( $result ) ) {
				return $result;
			}

			if ( empty( $result['package_url'] ) ) {
				return new WP_Error( 'missing_package_url', __( 'No package URL returned by licensing server.', 'kennelflow-core' ) );
			}

			return esc_url_raw( (string) $result['package_url'] );
		}

		/**
		 * Transient key for cached Bearer token.
		 *
		 * @param string $license_key License key.
		 * @return string
		 */
		protected function access_token_transient_name( $license_key ) {
			return 'lt_lic_at_' . md5( $this->server_url . '|' . $this->product_id_cache_key() . '|' . $license_key );
		}

		/**
		 * Clear cached token (e.g. after invalid_auth).
		 *
		 * @param string $license_key License key.
		 * @return void
		 */
		public function clear_access_token_cache( $license_key ) {
			delete_transient( $this->access_token_transient_name( $license_key ) );
		}

		/**
		 * POST JSON to a landtech-license/v1 route with Bearer/HMAC auth and one HMAC retry on invalid_auth.
		 *
		 * @param string $route       Route segment (e.g. check-update).
		 * @param string $license_key License key.
		 * @param array  $body        JSON body.
		 * @param bool   $retry_hmac       Retry with HMAC only after invalid_auth.
		 * @param bool   $force_hmac_only  Skip Bearer; use timestamp signature only.
		 * @param bool   $skip_g2          Skip G2 bearer (retry path).
		 * @return array<string,mixed>|WP_Error
		 */
		protected function post_landtech_endpoint( $route, $license_key, $body, $retry_hmac = true, $force_hmac_only = false, $skip_g2 = false ) {
			$request_url = $this->server_url . 'wp-json/landtech-license/v1/' . ltrim( (string) $route, '/' );
			$headers     = $this->build_auth_headers( $license_key, $force_hmac_only, $skip_g2 );
			$headers['X-Landtech-Client-Slug'] = $this->get_client_slug_header();
			$headers['X-Landtech-Site']        = $this->get_site_url_for_api();

			$response = wp_safe_remote_post(
				$request_url,
				array(
					'timeout' => 20,
					'headers' => array_merge(
						array(
							'Content-Type' => 'application/json',
							'Accept'       => 'application/json',
						),
						$headers
					),
					'body'    => wp_json_encode( $body ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( $code >= 400 ) {
				$error_code    = isset( $data['code'] ) ? sanitize_text_field( (string) $data['code'] ) : 'license_api_error';
				$error_message = isset( $data['message'] ) ? sanitize_text_field( (string) $data['message'] ) : __( 'License API request failed.', 'kennelflow-core' );
				$error_data    = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
				$reason_code   = isset( $error_data['reason_code'] ) ? sanitize_key( (string) $error_data['reason_code'] ) : '';

				if ( $retry_hmac && 'invalid_auth' === $reason_code ) {
					$used_g2 = ! $skip_g2 && '' !== $this->get_stored_site_token( $license_key );
					if ( $used_g2 ) {
						$this->clear_site_token_cache( $license_key );
						return $this->post_landtech_endpoint( $route, $license_key, $body, true, false, true );
					}
					if ( ! empty( $this->shared_secret ) && ! $force_hmac_only && in_array( $route, array( 'check-update', 'status', 'activate', 'deactivate' ), true ) ) {
						$this->clear_access_token_cache( $license_key );
						return $this->post_landtech_endpoint( $route, $license_key, $body, false, true, true );
					}
				}

				if ( 'check-update' === $route ) {
					$error_message = $this->build_human_error_message( $error_message, $reason_code, $error_data );
				}

				return new WP_Error( $error_code, $error_message, $error_data );
			}

			if ( ! is_array( $data ) ) {
				return new WP_Error( 'invalid_license_response', __( 'License server returned an invalid response.', 'kennelflow-core' ) );
			}

			if ( in_array( $route, array( 'activate', 'check-update', 'status' ), true ) ) {
				$this->maybe_persist_rotated_site_token( $response, $license_key, $data );
				if ( 'activate' === $route && ! empty( $data['site_token'] ) ) {
					$this->persist_site_token_from_payload( $license_key, $data );
				}
			}

			return $data;
		}

		/**
		 * Build Authorization / HMAC headers.
		 *
		 * @param string $license_key       License key.
		 * @param bool   $force_hmac_only   Only HMAC (no Bearer).
		 * @param bool   $skip_g2           Skip G2 bearer.
		 * @return array<string,string>
		 */
		protected function build_auth_headers( $license_key, $force_hmac_only, $skip_g2 = false ) {
			$headers = array();

			if ( ! $skip_g2 && ! $force_hmac_only ) {
				$site_token = $this->get_stored_site_token( $license_key );
				if ( '' !== $site_token ) {
					$headers['Authorization'] = 'Bearer ' . $site_token;
					return $headers;
				}
			}

			if ( ! empty( $this->shared_secret ) && ! $force_hmac_only ) {
				$token = $this->get_cached_or_fetch_access_token( $license_key );
				if ( is_string( $token ) && '' !== $token ) {
					$headers['Authorization'] = 'Bearer ' . $token;
					return $headers;
				}
			}

			if ( ! empty( $this->shared_secret ) ) {
				$timestamp                       = time();
				$headers['X-Landtech-Timestamp'] = (string) $timestamp;
				$headers['X-Landtech-Signature'] = hash_hmac( 'sha256', $license_key . '|' . $timestamp, $this->shared_secret );
			}

			return $headers;
		}

		/**
		 * Return Bearer token string or empty if unavailable.
		 *
		 * @param string $license_key License key.
		 * @return string
		 */
		protected function get_cached_or_fetch_access_token( $license_key ) {
			$name = $this->access_token_transient_name( $license_key );
			$now  = time();
			$buf  = (int) apply_filters( 'landtech_license_client_token_refresh_buffer', self::TOKEN_REFRESH_BUFFER );

			$cached = get_transient( $name );
			if ( is_array( $cached ) && ! empty( $cached['token'] ) && ! empty( $cached['exp'] ) && (int) $cached['exp'] > ( $now + $buf ) ) {
				return (string) $cached['token'];
			}

			$fetched = $this->fetch_access_token_remote( $license_key );
			if ( is_wp_error( $fetched ) || empty( $fetched['access_token'] ) || empty( $fetched['expires_at'] ) ) {
				return '';
			}

			$expires_at = (int) $fetched['expires_at'];
			$ttl        = max( 300, $expires_at - $now - $buf );
			$ttl        = min( $ttl, DAY_IN_SECONDS );

			set_transient(
				$name,
				array(
					'token' => (string) $fetched['access_token'],
					'exp'   => $expires_at,
				),
				$ttl
			);

			return (string) $fetched['access_token'];
		}

		/**
		 * POST /access-token with HMAC only.
		 *
		 * @param string $license_key License key.
		 * @return array<string,mixed>|WP_Error
		 */
		protected function fetch_access_token_remote( $license_key ) {
			if ( empty( $this->shared_secret ) ) {
				return new WP_Error( 'no_shared_secret', __( 'Shared secret is not configured.', 'kennelflow-core' ) );
			}

			$url  = $this->server_url . 'wp-json/landtech-license/v1/access-token';
			$body = array(
				'license_key' => $license_key,
				'product_id'  => $this->product_id,
			);

			$timestamp                       = time();
			$headers                         = array(
				'Content-Type'                 => 'application/json',
				'Accept'                       => 'application/json',
				'X-Landtech-Timestamp'         => (string) $timestamp,
				'X-Landtech-Signature'         => hash_hmac( 'sha256', $license_key . '|' . $timestamp, $this->shared_secret ),
			);

			$response = wp_remote_post(
				$url,
				array(
					'timeout' => 20,
					'headers' => $headers,
					'body'    => wp_json_encode( $body ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( $code >= 400 || ! is_array( $data ) || empty( $data['access_token'] ) ) {
				return new WP_Error( 'token_fetch_failed', __( 'Could not obtain access token from license server.', 'kennelflow-core' ) );
			}

			return $data;
		}

		/**
		 * Human-readable errors for check-update.
		 *
		 * @param string              $fallback_message Message from API.
		 * @param string              $reason_code      Machine reason code.
		 * @param array<string,mixed> $error_data       Error payload data.
		 * @return string
		 */
		protected function build_human_error_message( $fallback_message, $reason_code, $error_data ) {
			$message = sanitize_text_field( (string) $fallback_message );

			if ( 'revoked' === $reason_code ) {
				$reason = isset( $error_data['revocation_reason'] ) ? sanitize_text_field( (string) $error_data['revocation_reason'] ) : '';
				$url    = isset( $error_data['renewal_url'] ) ? esc_url_raw( (string) $error_data['renewal_url'] ) : '';
				$message = __( 'This license has been revoked.', 'kennelflow-core' );
				if ( ! empty( $reason ) ) {
					$message .= ' ' . sprintf(
						/* translators: %s: revocation reason */
						__( 'Reason: %s.', 'kennelflow-core' ),
						$reason
					);
				}
				if ( ! empty( $url ) ) {
					$message .= ' ' . sprintf(
						/* translators: %s: renewal URL */
						__( 'Resolve access: %s', 'kennelflow-core' ),
						$url
					);
				}
				return $message;
			}

			if ( 'updates_expired' === $reason_code ) {
				$url = isset( $error_data['renewal_url'] ) ? esc_url_raw( (string) $error_data['renewal_url'] ) : '';
				$message = __( 'Your update entitlement has expired.', 'kennelflow-core' );
				if ( ! empty( $url ) ) {
					$message .= ' ' . sprintf(
						/* translators: %s: renewal URL */
						__( 'Renew here: %s', 'kennelflow-core' ),
						$url
					);
				}
				return $message;
			}

			if ( 'subscription_expired' === $reason_code ) {
				$url = isset( $error_data['renewal_url'] ) ? esc_url_raw( (string) $error_data['renewal_url'] ) : '';
				$message = __( 'Your subscription is not active. Renew to restore updates and license activation.', 'kennelflow-core' );
				if ( ! empty( $url ) ) {
					$message .= ' ' . sprintf(
						/* translators: %s: renewal URL */
						__( 'Renew here: %s', 'kennelflow-core' ),
						$url
					);
				}
				return $message;
			}

			if ( 'license_not_found' === $reason_code ) {
				return __(
					'The LandTech license server has no entitlement row for this key. LMFWC/store activation can still show valid; updates require this license to exist in the server database (sync from WooCommerce/LMFWC) and the client to use the same license URL, product ID, and shared secret as configured on the server.',
					'kennelflow-core'
				);
			}

			return $message;
		}
	}
}

if ( ! function_exists( 'landtech_license_normalize_semver' ) ) {
	/**
	 * Normalize semver for comparisons (trim, strip leading v/V).
	 *
	 * @param mixed $version Raw version string.
	 * @return string
	 */
	function landtech_license_normalize_semver( $version ) {
		$version = is_string( $version ) ? trim( $version ) : trim( (string) $version );
		if ( '' === $version ) {
			return '';
		}

		if ( preg_match( '/^(?:ver(?:sion)?\.?)\s*([0-9].*)$/i', $version, $matches ) ) {
			$version = trim( $matches[1] );
		} elseif ( preg_match( '/^v([0-9].*)$/i', $version, $matches ) ) {
			$version = trim( $matches[1] );
		}

		return sanitize_text_field( ltrim( $version, 'vV' ) );
	}
}

if ( ! function_exists( 'landtech_license_append_plugin_version_to_url' ) ) {
	/**
	 * Append plugin_version query arg for LMFWC activate/validate URLs.
	 *
	 * @param string $url            Request URL.
	 * @param string $plugin_version Installed plugin version constant.
	 * @return string
	 */
	function landtech_license_append_plugin_version_to_url( $url, $plugin_version ) {
		$url            = esc_url_raw( (string) $url );
		$plugin_version = landtech_license_normalize_semver( $plugin_version );
		if ( '' === $url || '' === $plugin_version ) {
			return $url;
		}

		return add_query_arg( 'plugin_version', rawurlencode( $plugin_version ), $url );
	}
}

if ( ! function_exists( 'landtech_license_lmfwc_request_url_with_plugin_version' ) ) {
	/**
	 * Append plugin_version to an LMFWC REST URL (after query-auth helpers if used).
	 *
	 * @param string $url            LMFWC REST URL.
	 * @param string $plugin_version Installed plugin version.
	 * @return string
	 */
	function landtech_license_lmfwc_request_url_with_plugin_version( $url, $plugin_version ) {
		return landtech_license_append_plugin_version_to_url( $url, $plugin_version );
	}
}

if ( ! function_exists( 'landtech_license_precheck_activation_blocked_message' ) ) {
	/**
	 * Optional client-side check before LMFWC activate: block when LandTech reports revoked
	 * or when an expired key targets a plugin version above last_eligible_version.
	 * Server-side REST enforcement remains authoritative when the store runs LandTech License Server.
	 *
	 * @param string               $license_key     Key to activate.
	 * @param string               $server_url      Store base URL.
	 * @param int|string           $product_id      Product ID (numeric) or slug.
	 * @param string               $shared_secret   LandTech HMAC secret (empty = skip check).
	 * @param string               $text_domain     Text domain for translated strings in this helper.
	 * @param string               $plugin_version  Installed plugin version (required for expired ceiling checks).
	 * @return string Empty to allow LMFWC activation; non-empty user-facing message if blocked.
	 */
	function landtech_license_precheck_activation_blocked_message( $license_key, $server_url, $product_id, $shared_secret, $text_domain = 'default', $plugin_version = '' ) {
		$license_key   = sanitize_text_field( (string) $license_key );
		$server_url    = esc_url_raw( (string) $server_url );
		$shared_secret = sanitize_text_field( (string) $shared_secret );
		$text_domain   = sanitize_text_field( (string) $text_domain );

		if ( '' === $text_domain ) {
			$text_domain = 'default';
		}

		if ( '' === $license_key || '' === $server_url || '' === $shared_secret ) {
			return '';
		}

		if ( ! class_exists( 'KennelFlow_Landtech_License_Client_SDK', false ) ) {
			return '';
		}

		$client = new KennelFlow_Landtech_License_Client_SDK( $server_url, $product_id, $shared_secret );
		$st     = $client->get_license_status( $license_key, $plugin_version );

		if ( is_wp_error( $st ) ) {
			$code = $st->get_error_code();
			if ( in_array( $code, array( 'license_revoked', 'invalid_product' ), true ) ) {
				return sanitize_text_field( $st->get_error_message() );
			}
			$data = $st->get_error_data();
			if ( is_array( $data ) ) {
				$reason = isset( $data['reason_code'] ) ? sanitize_key( (string) $data['reason_code'] ) : '';
				if ( 'revoked' === $reason ) {
					$msg = __( 'This license has been revoked on the entitlement server and cannot be activated.', $text_domain );
					if ( ! empty( $data['revocation_reason'] ) ) {
						$msg .= ' ' . sprintf(
							/* translators: %s: revocation reason */
							__( 'Reason: %s', $text_domain ),
							sanitize_text_field( (string) $data['revocation_reason'] )
						);
					}
					return $msg;
				}
			}
			return '';
		}

		if ( ! is_array( $st ) ) {
			return '';
		}

		$reason  = isset( $st['reason_code'] ) ? sanitize_key( (string) $st['reason_code'] ) : '';
		$revoked = ! empty( $st['is_revoked'] ) || 'revoked' === $reason;
		if ( $revoked ) {
			$msg = __( 'This license has been revoked on the entitlement server and cannot be activated.', $text_domain );
			if ( ! empty( $st['revocation_reason'] ) ) {
				$msg .= ' ' . sprintf(
					/* translators: %s: revocation reason */
					__( 'Reason: %s', $text_domain ),
					sanitize_text_field( (string) $st['revocation_reason'] )
				);
			}
			return $msg;
		}

		if ( ! empty( $st['version_above_ceiling'] ) || 'version_exceeds_entitlement' === $reason ) {
			$ceiling = isset( $st['last_eligible_version'] ) ? landtech_license_normalize_semver( (string) $st['last_eligible_version'] ) : '';
			$attempt = landtech_license_normalize_semver( $plugin_version );
			if ( '' !== $ceiling && '' !== $attempt ) {
				return sprintf(
					/* translators: 1: attempted version, 2: max entitled version */
					__( 'This license cannot activate version %1$s. Your update entitlement has ended; the highest entitled version is %2$s.', $text_domain ),
					$attempt,
					$ceiling
				);
			}
		}

		if ( isset( $st['activation_allowed'] ) && empty( $st['activation_allowed'] ) ) {
			if ( 'subscription_expired' === $reason || ( isset( $st['purchase_type'] ) && 'subscription' === sanitize_text_field( (string) $st['purchase_type'] ) ) ) {
				$renewal = isset( $st['renewal_url'] ) ? esc_url_raw( (string) $st['renewal_url'] ) : '';
				$msg     = __( 'This subscription license is not active and cannot be activated. Renew your subscription to continue.', $text_domain );
				if ( ! empty( $renewal ) ) {
					$msg .= ' ' . sprintf(
						/* translators: %s: renewal URL */
						__( 'Renew here: %s', $text_domain ),
						$renewal
					);
				}
				return $msg;
			}
		}

		return '';
	}
}
