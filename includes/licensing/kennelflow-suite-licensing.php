<?php
/**
 * KennelFlow Business Suite licensing bootstrap (shared key + LandTech SDK).
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'LTKF_SUITE_LICENSING_LOADED' ) ) {
	return;
}
define( 'LTKF_SUITE_LICENSING_LOADED', true );

if ( ! defined( 'LTKF_SUITE_LICENSE_STORE_URL' ) ) {
	define( 'LTKF_SUITE_LICENSE_STORE_URL', 'https://landtechwebdesigns.com' );
}

if ( ! defined( 'LTKF_SUITE_LICENSE_PRODUCT_ID' ) ) {
	define( 'LTKF_SUITE_LICENSE_PRODUCT_ID', 9918 );
}

$ltkf_licensing_dir = dirname( __FILE__ ) . '/';

require_once $ltkf_licensing_dir . 'class-kennelflow-landtech-license-site-token-store.php';
require_once $ltkf_licensing_dir . 'class-kennelflow-landtech-license-client-sdk.php';
require_once $ltkf_licensing_dir . 'class-landtech-premium-update-offer.php';
require_once $ltkf_licensing_dir . 'class-kennelflow-landtech-license-admin-settings-helper.php';
require_once $ltkf_licensing_dir . 'class-kennelflow-suite-license.php';
/*
 * KennelFlow_Pro_Updater is owned by each Pro plugin (not shipped in WordPress.org Core).
 * Pro bootstraps the class before calling ltkf_register_kennelflow_pro_updater().
 */
require_once $ltkf_licensing_dir . 'class-kennelflow-suite-license-admin.php';

/**
 * Store base URL for LMFWC / LandTech calls.
 *
 * @return string
 */
function ltkf_get_suite_license_store_url() {
	if ( defined( 'LTKF_SUITE_LICENSE_STORE_URL' ) && '' !== (string) LTKF_SUITE_LICENSE_STORE_URL ) {
		return esc_url_raw( (string) LTKF_SUITE_LICENSE_STORE_URL );
	}

	return esc_url_raw( (string) get_option( 'ltkf_suite_license_store_url', '' ) );
}

/**
 * Suite product identifier (entitlement row on LandTech server).
 *
 * @return string
 */
function ltkf_get_suite_license_product_id() {
	if ( defined( 'LTKF_SUITE_LICENSE_PRODUCT_ID' ) && '' !== (string) LTKF_SUITE_LICENSE_PRODUCT_ID ) {
		return sanitize_text_field( (string) LTKF_SUITE_LICENSE_PRODUCT_ID );
	}

	return sanitize_text_field( (string) get_option( 'ltkf_suite_license_product_id', '' ) );
}

/**
 * LandTech HMAC shared secret (optional wp-config override).
 *
 * @return string
 */
function ltkf_get_suite_license_shared_secret() {
	if ( defined( 'LTKF_SUITE_LANDTECH_SHARED_SECRET' ) && '' !== (string) constant( 'LTKF_SUITE_LANDTECH_SHARED_SECRET' ) ) {
		return sanitize_text_field( (string) constant( 'LTKF_SUITE_LANDTECH_SHARED_SECRET' ) );
	}

	return sanitize_text_field( (string) get_option( 'ltkf_suite_license_shared_secret', '' ) );
}

/**
 * Trim LMFWC REST credential values without stripping valid secret characters.
 *
 * @param mixed $value Raw credential.
 * @return string
 */
function ltkf_sanitize_lmfwc_credential( $value ) {
	return trim( (string) $value );
}

/**
 * Load bundled LMFWC/HMAC defaults from an active KennelFlow Pro plugin.
 *
 * @return void
 */
function ltkf_load_suite_bundled_credentials_from_pro_plugins() {
	if ( defined( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) && defined( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) ) {
		return;
	}

	$candidates = array(
		WP_PLUGIN_DIR . '/kennelflow-boarding-pro/includes/ltkf-pro-lmfwc-defaults.php',
		WP_PLUGIN_DIR . '/kennelflow-vet-pro/includes/ltkf-pro-lmfwc-defaults.php',
		WP_PLUGIN_DIR . '/kennelflow-groom-pro/includes/ltkf-pro-lmfwc-defaults.php',
	);

	foreach ( $candidates as $path ) {
		if ( ! is_readable( $path ) ) {
			continue;
		}
		require_once $path;
		if ( defined( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) && defined( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) ) {
			return;
		}
	}
}
add_action( 'plugins_loaded', 'ltkf_load_suite_bundled_credentials_from_pro_plugins', 5 );

/**
 * LMFWC REST consumer key (active credentials for API calls).
 *
 * Saved admin options override bundled Pro zip defaults so a site can be fixed
 * without rebuilding zips. wp-config.php constants still win at define-time.
 *
 * @return string
 */
function ltkf_get_suite_lmfwc_consumer_key() {
	$saved = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_key', '' ) );
	if ( '' !== $saved ) {
		return $saved;
	}

	if ( defined( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) && '' !== (string) constant( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) ) {
		return ltkf_sanitize_lmfwc_credential( constant( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) );
	}

	return '';
}

/**
 * LMFWC REST consumer secret (active credentials for API calls).
 *
 * @return string
 */
function ltkf_get_suite_lmfwc_consumer_secret() {
	$saved = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_secret', '' ) );
	if ( '' !== $saved ) {
		return $saved;
	}

	if ( defined( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) && '' !== (string) constant( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) ) {
		return ltkf_sanitize_lmfwc_credential( constant( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) );
	}

	return '';
}

/**
 * Where active LMFWC REST credentials come from.
 *
 * @return string saved|code|none
 */
function ltkf_suite_lmfwc_credentials_source() {
	$key = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_key', '' ) );
	$sec = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_secret', '' ) );
	if ( '' !== $key && '' !== $sec ) {
		return 'saved';
	}

	if ( defined( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) && defined( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' )
		&& '' !== (string) constant( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' )
		&& '' !== (string) constant( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) ) {
		return 'code';
	}

	return 'none';
}

/**
 * Values for the Licensing admin form (saved first, then bundled/code fallback).
 *
 * @return array{key:string,secret:string}
 */
function ltkf_get_suite_lmfwc_credentials_for_edit() {
	$key = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_key', '' ) );
	$sec = ltkf_sanitize_lmfwc_credential( get_option( 'ltkf_suite_lmfwc_consumer_secret', '' ) );

	if ( '' === $key && defined( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) ) {
		$key = ltkf_sanitize_lmfwc_credential( constant( 'LTKF_SUITE_LMFWC_CONSUMER_KEY' ) );
	}
	if ( '' === $sec && defined( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) ) {
		$sec = ltkf_sanitize_lmfwc_credential( constant( 'LTKF_SUITE_LMFWC_CONSUMER_SECRET' ) );
	}

	return array(
		'key'    => $key,
		'secret' => $sec,
	);
}

/**
 * Whether LMFWC REST credentials are available for license activation.
 *
 * @return bool
 */
function ltkf_suite_lmfwc_credentials_configured() {
	return '' !== ltkf_get_suite_lmfwc_consumer_key() && '' !== ltkf_get_suite_lmfwc_consumer_secret();
}

/**
 * Shared KennelFlow Business Suite license key (one key for Vet/Groom/Boarding Pro).
 *
 * @return string
 */
function ltkf_get_suite_license_key() {
	return sanitize_text_field( (string) get_option( KennelFlow_Suite_License::OPT_LICENSE_KEY, '' ) );
}

/**
 * Whether the suite license is marked valid locally.
 *
 * @return bool
 */
function ltkf_suite_license_is_valid() {
	return KennelFlow_Suite_License::is_licensed();
}

/**
 * Hostnames where KennelFlow Pro runs without an activated license (demo/staging).
 *
 * @return string[]
 */
function ltkf_get_pro_license_demo_hosts() {
	$hosts = array(
		'kennelflow.demo.wedding.landtechsvc.com',
	);

	/**
	 * Filter demo hosts that bypass Pro license activation.
	 *
	 * @param string[] $hosts Hostnames (no scheme, no path).
	 */
	return apply_filters( 'ltkf_pro_license_demo_hosts', $hosts );
}

/**
 * Normalize a hostname for comparison (lowercase, no port).
 *
 * @param string $host Raw host.
 * @return string
 */
function ltkf_normalize_site_host( $host ) {
	$host = strtolower( trim( (string) $host ) );
	if ( false !== strpos( $host, ':' ) ) {
		$host = explode( ':', $host, 2 )[0];
	}
	return $host;
}

/**
 * Whether this site bypasses Pro license activation (demo domain or wp-config flag).
 *
 * @return bool
 */
function ltkf_is_pro_license_demo_bypass() {
	if ( defined( 'LTKF_PRO_LICENSE_DEMO_BYPASS' ) && LTKF_PRO_LICENSE_DEMO_BYPASS ) {
		return true;
	}

	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! is_string( $host ) || '' === $host ) {
		if ( isset( $_SERVER['HTTP_HOST'] ) ) {
			$host = sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_HOST'] ) );
		} else {
			$host = '';
		}
	}

	$host = ltkf_normalize_site_host( $host );
	if ( '' === $host ) {
		return false;
	}

	foreach ( ltkf_get_pro_license_demo_hosts() as $demo_host ) {
		if ( $host === ltkf_normalize_site_host( $demo_host ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whether KennelFlow Pro plugin features (admin UI, REST, WooCommerce Pro hooks) may load.
 *
 * @return bool
 */
function ltkf_pro_features_allowed() {
	$allowed = ltkf_is_pro_license_demo_bypass() || ltkf_suite_license_is_valid();

	/**
	 * Filter whether Pro features are allowed on this site.
	 *
	 * @param bool $allowed True when demo bypass or suite license is valid.
	 */
	return (bool) apply_filters( 'ltkf_pro_features_allowed', $allowed );
}

/**
 * Whether any KennelFlow Pro plugin is active.
 *
 * @return bool
 */
function ltkf_site_has_active_kennelflow_pro_plugin() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$basenames = array(
		'kennelflow-boarding-pro/kennelflow-boarding-pro.php',
		'kennelflow-vet-pro/kennelflow-vet-pro.php',
		'kennelflow-groom-pro/kennelflow-groom-pro.php',
	);

	foreach ( $basenames as $basename ) {
		if ( is_plugin_active( $basename ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Admin notice when Pro plugins are active but the suite license is not activated.
 *
 * @return void
 */
function ltkf_render_pro_license_required_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ltkf_pro_features_allowed() || ! ltkf_site_has_active_kennelflow_pro_plugin() ) {
		return;
	}

	$licensing_url = admin_url( 'admin.php?page=kf-kennelflow-licensing' );
	if ( ! function_exists( 'ltkf_get_hub_menu_slug' ) ) {
		$licensing_url = admin_url( 'options-general.php' );
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
		esc_html__( 'KennelFlow Pro:', 'kennelflow-core' ),
		esc_html__( 'Activate your Business Suite license to enable Pro features. Premium menus and integrations stay hidden until the license is valid.', 'kennelflow-core' ),
		esc_url( $licensing_url ),
		esc_html__( 'Enter license key', 'kennelflow-core' )
	);
}

/**
 * Register the Pro license required notice when appropriate.
 *
 * @return void
 */
function ltkf_maybe_pro_license_admin_notice() {
	if ( ! is_admin() || ltkf_pro_features_allowed() || ! ltkf_site_has_active_kennelflow_pro_plugin() ) {
		return;
	}

	if ( ! empty( $GLOBALS['ltkf_pro_license_required_notice'] ) ) {
		return;
	}

	$GLOBALS['ltkf_pro_license_required_notice'] = true;
	add_action( 'admin_notices', 'ltkf_render_pro_license_required_admin_notice' );
}
add_action( 'plugins_loaded', 'ltkf_maybe_pro_license_admin_notice', 25 );

/**
 * Ensure legacy pro_active flags respect suite license (free-plugin UI hints).
 *
 * @param bool $active Prior flag.
 * @return bool
 */
function ltkf_filter_pro_active_ui_flag( $active ) {
	if ( ! $active ) {
		return false;
	}

	return ltkf_pro_features_allowed();
}
add_filter( 'kfvet_pro_active', 'ltkf_filter_pro_active_ui_flag' );
add_filter( 'kennelflow_boarding_pro_active', 'ltkf_filter_pro_active_ui_flag' );
add_filter( 'kennelflow_groom_pro_active', 'ltkf_filter_pro_active_ui_flag' );

/**
 * Register LandTech server fields under Settings → General.
 *
 * @return void
 */
function ltkf_register_suite_license_server_settings() {
	if ( ! class_exists( 'KennelFlow_Landtech_License_Admin_Settings_Helper', false ) ) {
		return;
	}

	KennelFlow_Landtech_License_Admin_Settings_Helper::register_general_settings(
		array(
			'section_id'           => 'ltkf_suite_license_server_section',
			'section_title'        => __( 'KennelFlow Suite License Server', 'kennelflow-core' ),
			'option_store_url'     => 'ltkf_suite_license_store_url',
			'option_product_id'    => 'ltkf_suite_license_product_id',
			'option_shared_secret' => 'ltkf_suite_license_shared_secret',
			'default_store_url'    => defined( 'LTKF_SUITE_LICENSE_STORE_URL' ) ? LTKF_SUITE_LICENSE_STORE_URL : '',
			'default_product_id'   => defined( 'LTKF_SUITE_LICENSE_PRODUCT_ID' ) ? LTKF_SUITE_LICENSE_PRODUCT_ID : '',
		)
	);
}

/**
 * Register a KennelFlow Pro plugin updater (uses shared suite key + module product_id).
 *
 * @param array<string,mixed> $args Updater config.
 * @return KennelFlow_Pro_Updater|null
 */
function ltkf_register_kennelflow_pro_updater( $args ) {
	if ( ! class_exists( 'KennelFlow_Pro_Updater', false ) ) {
		return null;
	}

	if ( ! ltkf_suite_license_is_valid() ) {
		return null;
	}

	return new KennelFlow_Pro_Updater( $args );
}

/**
 * Bootstrap suite licensing admin + license manager.
 *
 * @return void
 */
function ltkf_bootstrap_suite_licensing() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	new KennelFlow_Suite_License();

	if ( is_admin() ) {
		KennelFlow_Suite_License_Admin::init();
	}
}
add_action( 'plugins_loaded', 'ltkf_bootstrap_suite_licensing', 12 );
add_action( 'admin_init', 'ltkf_register_suite_license_server_settings' );
