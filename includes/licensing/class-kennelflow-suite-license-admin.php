<?php
/**
 * Admin UI for KennelFlow Business Suite licensing.
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'KennelFlow_Suite_License_Admin', false ) ) {

	/**
	 * Class KennelFlow_Suite_License_Admin
	 */
	class KennelFlow_Suite_License_Admin {

		const PAGE_SLUG = 'kf-kennelflow-licensing';

		/**
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 12 );
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		}

		/**
		 * @return string
		 */
		public static function required_cap() {
			return apply_filters( 'ltkf_suite_licensing_capability', 'manage_options' );
		}

		/**
		 * @return void
		 */
		public static function register_menu() {
			if ( ! function_exists( 'ltkf_get_hub_menu_slug' ) ) {
				return;
			}

			add_submenu_page(
				ltkf_get_hub_menu_slug(),
				__( 'KennelFlow Licensing', 'kennelflow-core' ),
				__( 'Licensing', 'kennelflow-core' ),
				self::required_cap(),
				self::PAGE_SLUG,
				array( __CLASS__, 'render_page' )
			);
		}

		/**
		 * @return void
		 */
		public static function register_settings() {
			register_setting(
				'ltkf_suite_licensing',
				'ltkf_suite_lmfwc_consumer_key',
				array(
					'type'              => 'string',
					'sanitize_callback' => 'ltkf_sanitize_lmfwc_credential',
				)
			);
			register_setting(
				'ltkf_suite_licensing',
				'ltkf_suite_lmfwc_consumer_secret',
				array(
					'type'              => 'string',
					'sanitize_callback' => 'ltkf_sanitize_lmfwc_credential',
				)
			);
		}

		/**
		 * @return void
		 */
		public static function render_page() {
			if ( ! current_user_can( self::required_cap() ) ) {
				return;
			}

			$notice = '';
			$type   = 'info';
			$license = new KennelFlow_Suite_License();

			if ( isset( $_POST['ltkf_suite_license_action'] ) ) {
				check_admin_referer( 'ltkf_suite_license', 'ltkf_suite_license_nonce' );
				$action = sanitize_key( wp_unslash( $_POST['ltkf_suite_license_action'] ) );

				if ( 'activate' === $action ) {
					$key    = isset( $_POST['kennelflow_suite_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['kennelflow_suite_license_key'] ) ) : '';
					$result = $license->activate( $key );
					$notice = $result['message'];
					$type   = ! empty( $result['success'] ) ? 'success' : 'error';
				} elseif ( 'deactivate' === $action ) {
					$result = $license->deactivate();
					$notice = $result['message'];
					$type   = ! empty( $result['success'] ) ? 'success' : 'error';
				} elseif ( 'save_rest' === $action ) {
					$key = isset( $_POST['ltkf_suite_lmfwc_consumer_key'] ) ? ltkf_sanitize_lmfwc_credential( wp_unslash( $_POST['ltkf_suite_lmfwc_consumer_key'] ) ) : '';
					$sec = isset( $_POST['ltkf_suite_lmfwc_consumer_secret'] ) ? ltkf_sanitize_lmfwc_credential( wp_unslash( $_POST['ltkf_suite_lmfwc_consumer_secret'] ) ) : '';
					update_option( 'ltkf_suite_lmfwc_consumer_key', $key, false );
					update_option( 'ltkf_suite_lmfwc_consumer_secret', $sec, false );
					$notice = __( 'REST credentials saved. Saved values override bundled Pro zip credentials.', 'kennelflow-core' );
					$type   = 'success';
				} elseif ( 'test_rest' === $action ) {
					$key = isset( $_POST['ltkf_suite_lmfwc_consumer_key'] ) ? ltkf_sanitize_lmfwc_credential( wp_unslash( $_POST['ltkf_suite_lmfwc_consumer_key'] ) ) : '';
					$sec = isset( $_POST['ltkf_suite_lmfwc_consumer_secret'] ) ? ltkf_sanitize_lmfwc_credential( wp_unslash( $_POST['ltkf_suite_lmfwc_consumer_secret'] ) ) : '';
					$result = $license->test_lmfwc_credentials( $key, $sec );
					$notice = $result['message'];
					$type   = ! empty( $result['success'] ) ? 'success' : 'error';
				}
			}

			$license_key      = KennelFlow_Suite_License::get_license_key();
			$is_valid         = KennelFlow_Suite_License::is_licensed();
			$store_url        = ltkf_get_suite_license_store_url();
			$rest_credentials = ltkf_get_suite_lmfwc_credentials_for_edit();
			$rest_source      = ltkf_suite_lmfwc_credentials_source();
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'KennelFlow Licensing', 'kennelflow-core' ); ?></h1>
				<p><?php esc_html_e( 'Enter your KennelFlow Business Suite license key once. Vet Pro, Groom Pro, and Boarding Pro share this key for updates.', 'kennelflow-core' ); ?></p>

				<?php if ( '' !== $notice ) : ?>
					<div class="notice notice-<?php echo esc_attr( isset( $type ) ? $type : 'info' ); ?> is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
				<?php endif; ?>

				<form method="post">
					<?php wp_nonce_field( 'ltkf_suite_license', 'ltkf_suite_license_nonce' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="kennelflow_suite_license_key"><?php esc_html_e( 'License key', 'kennelflow-core' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="kennelflow_suite_license_key" name="kennelflow_suite_license_key" value="<?php echo esc_attr( $license_key ); ?>" autocomplete="off" />
								<p class="description">
									<?php
									if ( $is_valid ) {
										esc_html_e( 'Status: active', 'kennelflow-core' );
									} else {
										esc_html_e( 'Status: not activated', 'kennelflow-core' );
									}
									?>
								</p>
							</td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" name="ltkf_suite_license_action" value="activate" class="button button-primary"><?php esc_html_e( 'Activate license', 'kennelflow-core' ); ?></button>
						<?php if ( '' !== $license_key ) : ?>
							<button type="submit" name="ltkf_suite_license_action" value="deactivate" class="button"><?php esc_html_e( 'Deactivate', 'kennelflow-core' ); ?></button>
						<?php endif; ?>
					</p>
				</form>

				<hr />

				<h2><?php esc_html_e( 'License server REST credentials', 'kennelflow-core' ); ?></h2>
				<p><?php esc_html_e( 'Paste the Read/Write key pair from WooCommerce → Settings → License Manager → REST API on landtechwebdesigns.com. Saved values here override bundled Pro zip credentials.', 'kennelflow-core' ); ?></p>
				<?php if ( 'saved' === $rest_source ) : ?>
					<p class="description"><?php esc_html_e( 'Active source: values saved on this page.', 'kennelflow-core' ); ?></p>
				<?php elseif ( 'code' === $rest_source ) : ?>
					<p class="description"><?php esc_html_e( 'Active source: bundled in a KennelFlow Pro plugin zip (or wp-config.php). Save different values below to override.', 'kennelflow-core' ); ?></p>
				<?php else : ?>
					<div class="notice notice-error inline"><p>
						<?php esc_html_e( 'LMFWC REST credentials are missing. Paste the store key pair below, or reinstall KennelFlow Pro from a current build zip.', 'kennelflow-core' ); ?>
					</p></div>
				<?php endif; ?>
				<form method="post">
					<?php wp_nonce_field( 'ltkf_suite_license', 'ltkf_suite_license_nonce' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="ltkf_suite_lmfwc_consumer_key"><?php esc_html_e( 'Consumer key', 'kennelflow-core' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="ltkf_suite_lmfwc_consumer_key" name="ltkf_suite_lmfwc_consumer_key" value="<?php echo esc_attr( $rest_credentials['key'] ); ?>" autocomplete="off" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ltkf_suite_lmfwc_consumer_secret"><?php esc_html_e( 'Consumer secret', 'kennelflow-core' ); ?></label></th>
							<td>
								<input type="password" class="regular-text" id="ltkf_suite_lmfwc_consumer_secret" name="ltkf_suite_lmfwc_consumer_secret" value="<?php echo esc_attr( $rest_credentials['secret'] ); ?>" autocomplete="off" />
							</td>
						</tr>
					</table>
					<p class="description">
						<?php
						printf(
							/* translators: %s: store URL */
							esc_html__( 'Store: %s — Advanced LandTech settings are under Settings → General.', 'kennelflow-core' ),
							esc_html( $store_url )
						);
						?>
					</p>
					<p class="submit">
						<button type="submit" name="ltkf_suite_license_action" value="test_rest" class="button"><?php esc_html_e( 'Test REST connection', 'kennelflow-core' ); ?></button>
						<button type="submit" name="ltkf_suite_license_action" value="save_rest" class="button button-primary"><?php esc_html_e( 'Save REST credentials', 'kennelflow-core' ); ?></button>
					</p>
				</form>
			</div>
			<?php
		}
	}
}
