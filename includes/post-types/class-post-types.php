<?php
/**
 * Hub CPTs: Pet and Location (unified from legacy KennelPress / KennelFlow Vet models).
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class PostTypes
 */
class PostTypes {

	/**
	 * Register CPTs on init.
	 *
	 * @return void
	 */
	public static function register() {
		self::register_pet();
		self::register_location();

		/*
		 * Hub CPTs stay in REST for the block editor / staff calendar, but must not be
		 * anonymously listable (public => false does not gate /wp/v2 published reads).
		 */
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'guard_hub_cpt_rest' ), 10, 3 );

		/**
		 * Fires after Hub registers `kf_pet` and `kf_location`.
		 *
		 * @since 0.1.0
		 */
		do_action( 'ltkf_core_post_types_registered' );
	}

	/**
	 * Whether the current user may access Hub CPT routes under `/wp/v2/kf-*`.
	 *
	 * Owner portal pets use `/kennelflow/v1/me/pets` and are unaffected.
	 *
	 * @since 0.3.31
	 *
	 * @return bool
	 */
	public static function current_user_can_access_hub_cpt_rest() {
		$allowed = current_user_can( 'edit_posts' );

		/**
		 * Filter who may read/write Hub `kf_pet` / `kf_location` via core REST.
		 *
		 * @since 0.3.31
		 *
		 * @param bool $allowed Default: users with `edit_posts` (staff / editors).
		 */
		return (bool) apply_filters( 'ltkf_hub_cpt_rest_allowed', $allowed );
	}

	/**
	 * Block unauthenticated / non-staff access to `/wp/v2/kf-pets` and `/wp/v2/kf-locations`.
	 *
	 * WordPress allows reading any published post type that has `show_in_rest` even when
	 * `public` is false, which leaked pet/location content and owner names.
	 *
	 * @since 0.3.31
	 *
	 * @param mixed            $result Response to replace the requested. Default null.
	 * @param \WP_REST_Server  $server Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed|\WP_Error
	 */
	public static function guard_hub_cpt_rest( $result, $server, $request ) {
		unset( $server );

		if ( null !== $result ) {
			return $result;
		}

		if ( ! $request instanceof \WP_REST_Request ) {
			return $result;
		}

		$route = (string) $request->get_route();
		// WordPress matches REST routes case-insensitively, so this pattern must too.
		if ( ! preg_match( '#^/wp/v2/kf-(pets|locations)(/|$)#i', $route ) ) {
			return $result;
		}

		if ( 'OPTIONS' === $request->get_method() ) {
			return $result;
		}

		if ( self::current_user_can_access_hub_cpt_rest() ) {
			return $result;
		}

		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to access KennelFlow pets or locations via the REST API.', 'kennelflow-core' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Pets (shared across KennelFlow add-ons).
	 *
	 * @return void
	 */
	protected static function register_pet() {
		$labels = array(
			'name'               => __( 'Pets', 'kennelflow-core' ),
			'singular_name'      => __( 'Pet', 'kennelflow-core' ),
			'add_new'            => __( 'Add New', 'kennelflow-core' ),
			'add_new_item'       => __( 'Add New Pet', 'kennelflow-core' ),
			'edit_item'          => __( 'Edit Pet', 'kennelflow-core' ),
			'new_item'           => __( 'New Pet', 'kennelflow-core' ),
			'view_item'          => __( 'View Pet', 'kennelflow-core' ),
			'search_items'       => __( 'Search Pets', 'kennelflow-core' ),
			'not_found'          => __( 'No pets found', 'kennelflow-core' ),
			'not_found_in_trash' => __( 'No pets found in Trash', 'kennelflow-core' ),
			'menu_name'          => __( 'Pets', 'kennelflow-core' ),
		);

		$args = array(
			'labels'          => $labels,
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => ltkf_get_hub_menu_slug(),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor', 'thumbnail' ),
			'has_archive'     => false,
			'show_in_rest'    => true,
			'rest_base'       => 'kf-pets',
			'rewrite'         => false,
		);

		$args = apply_filters( 'ltkf_pet_post_type_args', $args );

		register_post_type( ltkf_get_pet_post_type(), $args );
	}

	/**
	 * Physical locations / sites (CPT hub model).
	 *
	 * @return void
	 */
	protected static function register_location() {
		$labels = array(
			'name'               => __( 'Locations', 'kennelflow-core' ),
			'singular_name'      => __( 'Location', 'kennelflow-core' ),
			'add_new_item'       => __( 'Add New Location', 'kennelflow-core' ),
			'edit_item'          => __( 'Edit Location', 'kennelflow-core' ),
			'new_item'           => __( 'New Location', 'kennelflow-core' ),
			'view_item'          => __( 'View Location', 'kennelflow-core' ),
			'search_items'       => __( 'Search Locations', 'kennelflow-core' ),
			'not_found'          => __( 'No locations found', 'kennelflow-core' ),
			'not_found_in_trash' => __( 'No locations found in Trash', 'kennelflow-core' ),
			'menu_name'          => __( 'Locations', 'kennelflow-core' ),
		);

		$args = array(
			'labels'          => $labels,
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => ltkf_get_hub_menu_slug(),
			'menu_icon'       => 'dashicons-location',
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor', 'thumbnail' ),
			'has_archive'     => false,
			'show_in_rest'    => true,
			'rest_base'       => 'kf-locations',
			'rewrite'         => false,
		);

		$args = apply_filters( 'ltkf_location_post_type_args', $args );

		register_post_type( ltkf_get_location_post_type(), $args );
	}
}
