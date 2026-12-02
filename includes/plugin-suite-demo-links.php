<?php
/**
 * InstaWP full-suite demo URL + Plugins screen links (Live demo / Get Premium).
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LTKF_SUITE_LIVE_DEMO_URL' ) ) {
	define( 'LTKF_SUITE_LIVE_DEMO_URL', 'https://app.instawp.io/launch?s=kennelflow&d=v2' );
}

if ( ! defined( 'LTKF_SUITE_PREMIUM_STORE_URL' ) ) {
	define( 'LTKF_SUITE_PREMIUM_STORE_URL', 'https://landtechwebdesigns.com/store-licenses/' );
}

/**
 * InstaWP URL for the full KennelFlow stack demo (Core + spokes + sample data).
 *
 * @return string
 */
function ltkf_get_suite_live_demo_url() {
	/**
	 * Filters the InstaWP launch URL for the KennelFlow full-suite demo.
	 *
	 * @since 0.3.24
	 *
	 * @param string $url Default InstaWP snapshot URL.
	 */
	return (string) apply_filters( 'ltkf_suite_live_demo_url', LTKF_SUITE_LIVE_DEMO_URL );
}

/**
 * License store URL for KennelFlow Premium add-ons.
 *
 * @return string
 */
function ltkf_get_suite_premium_store_url() {
	/**
	 * Filters the store URL shown as Get Premium on free plugin rows.
	 *
	 * @since 0.3.24
	 *
	 * @param string $url Default Land Tech license store URL.
	 */
	return (string) apply_filters( 'ltkf_suite_premium_store_url', LTKF_SUITE_PREMIUM_STORE_URL );
}

/**
 * Whether the Get Premium upsell link should appear for a plugin row.
 *
 * @param string $pro_basename Optional Pro plugin basename.
 * @return bool
 */
function ltkf_should_show_suite_premium_link( $pro_basename = '' ) {
	$pro_basename = sanitize_text_field( (string) $pro_basename );

	if ( '' === $pro_basename ) {
		return true;
	}

	return ! ltkf_is_kennelflow_pro_plugin_active( $pro_basename );
}

/**
 * Whether a KennelFlow Pro plugin is active.
 *
 * @param string $pro_basename Plugin basename (e.g. kennelflow-vet-pro/kennelflow-vet-pro.php).
 * @return bool
 */
function ltkf_is_kennelflow_pro_plugin_active( $pro_basename = '' ) {
	$pro_basename = sanitize_text_field( (string) $pro_basename );
	if ( '' === $pro_basename ) {
		return false;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( $pro_basename );
}

/**
 * Plugins-screen link label with a literal text domain (Plugin Check).
 *
 * @param string $which       `live_demo` or `get_premium`.
 * @param string $text_domain KennelFlow plugin text domain slug.
 * @return string Escaped label HTML.
 */
function ltkf_suite_plugins_screen_link_label( $which, $text_domain ) {
	$which = sanitize_key( (string) $which );
	unset( $text_domain ); // Shared helper lives in Core; always use kennelflow-core domain.

	if ( 'live_demo' === $which ) {
		return esc_html__( 'Live demo', 'kennelflow-core' );
	}

	return esc_html__( 'Get Premium', 'kennelflow-core' );
}

/**
 * Append Live demo / Get Premium links under a plugin row (action links column).
 *
 * @param array<string, string> $links            Existing links.
 * @param string              $text_domain      Plugin text domain.
 * @param string              $pro_basename     Optional Pro plugin basename.
 * @return array<string, string>
 */
function ltkf_append_suite_demo_action_links( $links, $text_domain, $pro_basename = '' ) {
	if ( ! is_array( $links ) ) {
		$links = array();
	}

	$demo_url = ltkf_get_suite_live_demo_url();
	if ( '' !== $demo_url ) {
		$links['ltkf_suite_live_demo'] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( $demo_url ),
			ltkf_suite_plugins_screen_link_label( 'live_demo', $text_domain )
		);
	}

	if ( ltkf_should_show_suite_premium_link( $pro_basename ) ) {
		$premium_url = ltkf_get_suite_premium_store_url();
		if ( '' !== $premium_url ) {
			$links['ltkf_suite_get_premium'] = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $premium_url ),
				ltkf_suite_plugins_screen_link_label( 'get_premium', $text_domain )
			);
		}
	}

	return $links;
}

/**
 * Append Live demo / Get Premium to plugin row meta (below description on Plugins screen).
 *
 * @param array<int|string, string> $links           Existing meta links.
 * @param string                    $file            Plugin basename from the filter.
 * @param string                    $plugin_basename This plugin’s basename.
 * @param string                    $text_domain     Text domain.
 * @param string                    $pro_basename    Optional Pro plugin basename.
 * @return array<int|string, string>
 */
function ltkf_filter_suite_demo_plugin_row_meta( $links, $file, $plugin_basename, $text_domain, $pro_basename = '' ) {
	if ( $plugin_basename !== $file || ! is_array( $links ) ) {
		return $links;
	}

	$demo_url = ltkf_get_suite_live_demo_url();
	if ( '' !== $demo_url ) {
		$links[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( $demo_url ),
			ltkf_suite_plugins_screen_link_label( 'live_demo', $text_domain )
		);
	}

	if ( ltkf_should_show_suite_premium_link( $pro_basename ) ) {
		$premium_url = ltkf_get_suite_premium_store_url();
		if ( '' !== $premium_url ) {
			$links[] = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $premium_url ),
				ltkf_suite_plugins_screen_link_label( 'get_premium', $text_domain )
			);
		}
	}

	return $links;
}

/**
 * Register Plugins screen demo links for a free KennelFlow plugin.
 *
 * @param string $plugin_basename Plugin basename.
 * @param string $text_domain     Text domain for link labels.
 * @param string $pro_basename    Optional Pro plugin basename; Get Premium hides when that Pro is active.
 * @return void
 */
function ltkf_register_suite_demo_plugin_links( $plugin_basename, $text_domain, $pro_basename = '' ) {
	$plugin_basename = sanitize_text_field( (string) $plugin_basename );
	$text_domain     = sanitize_key( (string) $text_domain );
	$pro_basename    = sanitize_text_field( (string) $pro_basename );

	if ( '' === $plugin_basename || '' === $text_domain ) {
		return;
	}

	add_filter(
		'plugin_action_links_' . $plugin_basename,
		static function ( $links ) use ( $text_domain, $pro_basename ) {
			return ltkf_append_suite_demo_action_links( $links, $text_domain, $pro_basename );
		}
	);

	add_filter(
		'plugin_row_meta',
		static function ( $links, $file ) use ( $plugin_basename, $text_domain, $pro_basename ) {
			return ltkf_filter_suite_demo_plugin_row_meta( $links, $file, $plugin_basename, $text_domain, $pro_basename );
		},
		10,
		2
	);
}

add_action(
	'plugins_loaded',
	static function () {
		if ( defined( 'LTKF_PLUGIN_BASENAME' ) ) {
			ltkf_register_suite_demo_plugin_links( LTKF_PLUGIN_BASENAME, 'kennelflow-core' );
		}
	},
	2
);
