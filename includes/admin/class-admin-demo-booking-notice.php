<?php
/**
 * Admin: guidance when editing demo appointment (booking) posts.
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminDemoBookingNotice
 */
class AdminDemoBookingNotice {

	/**
	 * Booking post type slug.
	 */
	const BOOKING_POST_TYPE = 'kennelpress_booking';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'edit_form_top', array( __CLASS__, 'maybe_render_booking_edit_banner' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_render_booking_edit_admin_notice' ) );
	}

	/**
	 * Whether the current screen is editing a demo-tagged booking.
	 *
	 * @return bool
	 */
	protected static function is_demo_booking_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || self::BOOKING_POST_TYPE !== $screen->post_type ) {
			return false;
		}

		global $post;
		if ( ! $post instanceof \WP_Post || self::BOOKING_POST_TYPE !== $post->post_type ) {
			return false;
		}

		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}

		/**
		 * Whether to show the demo booking meta box guidance notice.
		 *
		 * @since 0.3.24
		 *
		 * @param bool           $show   Default true when post is demo-tagged.
		 * @param \WP_Post       $post   Booking post.
		 * @param \WP_Screen|null $screen Current screen.
		 */
		return (bool) apply_filters(
			'ltkf_show_demo_booking_edit_notice',
			ltkf_is_demo_booking_post( $post ),
			$post,
			$screen
		);
	}

	/**
	 * Notice text shared by admin notice and inline banner.
	 *
	 * @return string
	 */
	protected static function get_notice_message() {
		return ltkf_get_demo_booking_edit_hint();
	}

	/**
	 * Dismissible admin notice (block editor and classic).
	 *
	 * @return void
	 */
	public static function maybe_render_booking_edit_admin_notice() {
		if ( ! self::is_demo_booking_edit_screen() ) {
			return;
		}

		echo '<div class="notice notice-info is-dismissible"><p>';
		echo esc_html( self::get_notice_message() );
		echo '</p></div>';
	}

	/**
	 * Inline banner directly under the post title for first-time editors.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public static function maybe_render_booking_edit_banner( $post ) {
		if ( ! $post instanceof \WP_Post || self::BOOKING_POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ! self::is_demo_booking_edit_screen() ) {
			return;
		}

		echo '<div class="notice notice-info inline" style="margin: 12px 0 16px;"><p>';
		echo esc_html( self::get_notice_message() );
		echo '</p></div>';
	}
}
