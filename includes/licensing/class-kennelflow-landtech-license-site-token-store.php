<?php
/**
 * Encrypted per-site G2 token (lt2_…) storage for LandTech License Server clients.
 *
 * @package LandTechLicenseServer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'KennelFlow_Landtech_License_Site_Token_Store', false ) ) {
	/**
	 * Option-backed store keyed by a plugin-specific prefix (4+ chars).
	 */
	class KennelFlow_Landtech_License_Site_Token_Store {

		/**
		 * Option key prefix, e.g. gftp_landtech_site_token.
		 *
		 * @var string
		 */
		protected $option_prefix = '';

		/**
		 * @param string $option_prefix Prefix for option names (no trailing underscore required).
		 */
		public function __construct( $option_prefix ) {
			$option_prefix = sanitize_key( (string) $option_prefix );
			$this->option_prefix = '' !== $option_prefix ? $option_prefix : 'lt_lic_site_token';
		}

		/**
		 * @param string $license_key License key.
		 * @return string
		 */
		protected function key_fingerprint_option() {
			return $this->option_prefix . '_key_fp';
		}

		/**
		 * @return string
		 */
		protected function token_encrypted_option() {
			return $this->option_prefix . '_encrypted';
		}

		/**
		 * @param string $license_key License key.
		 * @return string
		 */
		protected function license_fingerprint( $license_key ) {
			return hash( 'sha256', sanitize_text_field( (string) $license_key ) );
		}

		/**
		 * @param string $plaintext Plaintext.
		 * @return string
		 */
		protected function encrypt( $plaintext ) {
			$plaintext = (string) $plaintext;
			if ( '' === $plaintext || ! function_exists( 'openssl_encrypt' ) ) {
				return '';
			}

			$key = hash_hmac( 'sha256', 'landtech-lic-enc-v2', wp_salt( 'auth' ), true );
			$mac = hash_hmac( 'sha256', 'landtech-lic-mac-v2', wp_salt( 'nonce' ), true );
			$iv  = openssl_random_pseudo_bytes( 16 );
			if ( false === $iv ) {
				return '';
			}

			$ciphertext = openssl_encrypt( $plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
			if ( false === $ciphertext ) {
				return '';
			}

			$tag = hash_hmac( 'sha256', $ciphertext, $mac, true );
			return base64_encode( 'v2' . $iv . $tag . $ciphertext );
		}

		/**
		 * @param string $blob Encrypted blob.
		 * @return string
		 */
		protected function decrypt( $blob ) {
			$blob = (string) $blob;
			if ( '' === $blob ) {
				return '';
			}

			$raw = base64_decode( $blob, true );
			if ( ! is_string( $raw ) || strlen( $raw ) < 52 || 'v2' !== substr( $raw, 0, 2 ) ) {
				return '';
			}

			$key        = hash_hmac( 'sha256', 'landtech-lic-enc-v2', wp_salt( 'auth' ), true );
			$mac        = hash_hmac( 'sha256', 'landtech-lic-mac-v2', wp_salt( 'nonce' ), true );
			$iv         = substr( $raw, 2, 16 );
			$tag        = substr( $raw, 18, 32 );
			$ciphertext = substr( $raw, 50 );
			$check      = hash_hmac( 'sha256', $ciphertext, $mac, true );
			if ( ! hash_equals( $tag, $check ) ) {
				return '';
			}

			$plain = openssl_decrypt( $ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
			return is_string( $plain ) ? $plain : '';
		}

		/**
		 * @param string $license_key License key.
		 * @return string Raw lt2_ token or empty.
		 */
		public function get( $license_key ) {
			$license_key = sanitize_text_field( (string) $license_key );
			if ( '' === $license_key ) {
				return '';
			}

			$fp = get_option( $this->key_fingerprint_option(), '', false );
			if ( ! is_string( $fp ) || ! hash_equals( $fp, $this->license_fingerprint( $license_key ) ) ) {
				return '';
			}

			$enc = get_option( $this->token_encrypted_option(), '', false );
			if ( ! is_string( $enc ) || '' === $enc ) {
				return '';
			}

			$raw = $this->decrypt( $enc );
			if ( ! is_string( $raw ) || '' === $raw || 0 !== strpos( $raw, 'lt2_' ) ) {
				return '';
			}

			return $raw;
		}

		/**
		 * @param string $license_key License key.
		 * @param string $site_token  Site token.
		 * @return void
		 */
		public function store( $license_key, $site_token ) {
			$license_key = sanitize_text_field( (string) $license_key );
			$site_token  = sanitize_text_field( (string) $site_token );
			if ( '' === $license_key || '' === $site_token || 0 !== strpos( $site_token, 'lt2_' ) ) {
				return;
			}

			update_option( $this->key_fingerprint_option(), $this->license_fingerprint( $license_key ), false );
			update_option( $this->token_encrypted_option(), $this->encrypt( $site_token ), false );
		}

		/**
		 * @return void
		 */
		public function clear() {
			delete_option( $this->key_fingerprint_option() );
			delete_option( $this->token_encrypted_option() );
		}
	}
}