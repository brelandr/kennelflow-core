<?php
/**
 * Global wrappers for namespaced KennelFlow Core API (spokes and function_exists checks).
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'ltkf_is_core_active' ) ) {
	function ltkf_is_core_active() {
		return \Landtech\KennelFlow\Core\ltkf_is_core_active();
	}
}

if ( ! function_exists( 'ltkf_get_pet_post_type' ) ) {
	function ltkf_get_pet_post_type() {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_post_type();
	}
}

if ( ! function_exists( 'ltkf_get_location_post_type' ) ) {
	function ltkf_get_location_post_type() {
		return \Landtech\KennelFlow\Core\ltkf_get_location_post_type();
	}
}

if ( ! function_exists( 'ltkf_get_hub_menu_slug' ) ) {
	function ltkf_get_hub_menu_slug() {
		return \Landtech\KennelFlow\Core\ltkf_get_hub_menu_slug();
	}
}

if ( ! function_exists( 'ltkf_get_hub_page_hook_suffix' ) ) {
	function ltkf_get_hub_page_hook_suffix( $page_slug ) {
		return \Landtech\KennelFlow\Core\ltkf_get_hub_page_hook_suffix( $page_slug );
	}
}

if ( ! function_exists( 'ltkf_get_owner_pet_ids_meta_key' ) ) {
	function ltkf_get_owner_pet_ids_meta_key() {
		return \Landtech\KennelFlow\Core\ltkf_get_owner_pet_ids_meta_key();
	}
}

if ( ! function_exists( 'ltkf_get_pet_owner_user_meta_key' ) ) {
	function ltkf_get_pet_owner_user_meta_key() {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_owner_user_meta_key();
	}
}

if ( ! function_exists( 'ltkf_get_pet_owner_user_id' ) ) {
	function ltkf_get_pet_owner_user_id( $post_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_owner_user_id( $post_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_owner_display_name' ) ) {
	function ltkf_get_pet_owner_display_name( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_owner_display_name( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_select_label' ) ) {
	function ltkf_get_pet_select_label( $pet_id, $pet_title = '' ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_select_label( $pet_id, $pet_title );
	}
}

if ( ! function_exists( 'ltkf_get_calendar_booking_record_links' ) ) {
	/**
	 * @param array<string, mixed> $booking Calendar booking row.
	 * @return array<string, mixed>
	 */
	function ltkf_get_calendar_booking_record_links( $booking ) {
		return \Landtech\KennelFlow\Core\ltkf_get_calendar_booking_record_links( $booking );
	}
}

if ( ! function_exists( 'ltkf_get_user_phone_for_sms' ) ) {
	function ltkf_get_user_phone_for_sms( $user_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_user_phone_for_sms( $user_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_meta_key_allergies' ) ) {
	function ltkf_get_pet_meta_key_allergies() {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_meta_key_allergies();
	}
}

if ( ! function_exists( 'ltkf_get_pet_meta_key_behavioral_tags' ) ) {
	function ltkf_get_pet_meta_key_behavioral_tags() {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_meta_key_behavioral_tags();
	}
}

if ( ! function_exists( 'ltkf_get_pet_meta_key_default_diet' ) ) {
	function ltkf_get_pet_meta_key_default_diet() {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_meta_key_default_diet();
	}
}

if ( ! function_exists( 'ltkf_get_pet_care_defaults_allergies' ) ) {
	function ltkf_get_pet_care_defaults_allergies( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_care_defaults_allergies( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_care_defaults_behavioral_tags' ) ) {
	function ltkf_get_pet_care_defaults_behavioral_tags( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_care_defaults_behavioral_tags( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_care_defaults_diet' ) ) {
	function ltkf_get_pet_care_defaults_diet( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_care_defaults_diet( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_pet_care_warning_should_show' ) ) {
	function ltkf_pet_care_warning_should_show( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_care_warning_should_show( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_table_exists' ) ) {
	function ltkf_table_exists( $table ) {
		return \Landtech\KennelFlow\Core\ltkf_table_exists( $table );
	}
}

if ( ! function_exists( 'ltkf_bookings_table_name' ) ) {
	function ltkf_bookings_table_name() {
		return \Landtech\KennelFlow\Core\ltkf_bookings_table_name();
	}
}

if ( ! function_exists( 'ltkf_resolve_timezone' ) ) {
	/**
	 * @param string|\DateTimeZone|null $timezone Timezone.
	 * @return \DateTimeZone
	 */
	function ltkf_resolve_timezone( $timezone = null ) {
		return \Landtech\KennelFlow\Core\ltkf_resolve_timezone( $timezone );
	}
}

if ( ! function_exists( 'ltkf_format_gmt_datetime' ) ) {
	/**
	 * @param string                    $mysql_gmt UTC MySQL datetime.
	 * @param string|\DateTimeZone|null $timezone  Display timezone.
	 * @param string|null               $format    Optional date format.
	 * @return string
	 */
	function ltkf_format_gmt_datetime( $mysql_gmt, $timezone = null, $format = null ) {
		return \Landtech\KennelFlow\Core\ltkf_format_gmt_datetime( $mysql_gmt, $timezone, $format );
	}
}

if ( ! function_exists( 'ltkf_gmt_to_local_mysql' ) ) {
	/**
	 * @param string                    $mysql_gmt UTC MySQL datetime.
	 * @param string|\DateTimeZone|null $timezone  Target timezone.
	 * @return string
	 */
	function ltkf_gmt_to_local_mysql( $mysql_gmt, $timezone = null ) {
		return \Landtech\KennelFlow\Core\ltkf_gmt_to_local_mysql( $mysql_gmt, $timezone );
	}
}

if ( ! function_exists( 'ltkf_local_mysql_to_gmt' ) ) {
	/**
	 * @param string                    $local_mysql Local wall-clock datetime.
	 * @param string|\DateTimeZone|null $timezone    Source timezone.
	 * @return string
	 */
	function ltkf_local_mysql_to_gmt( $local_mysql, $timezone = null ) {
		return \Landtech\KennelFlow\Core\ltkf_local_mysql_to_gmt( $local_mysql, $timezone );
	}
}

if ( ! function_exists( 'ltkf_get_hub_location_timezone_string' ) ) {
	function ltkf_get_hub_location_timezone_string( $location_post_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_hub_location_timezone_string( $location_post_id );
	}
}

if ( ! function_exists( 'ltkf_get_cached_portal_location_rows' ) ) {
	function ltkf_get_cached_portal_location_rows() {
		return \Landtech\KennelFlow\Core\ltkf_get_cached_portal_location_rows();
	}
}

if ( ! function_exists( 'ltkf_on_hub_location_post_change' ) ) {
	function ltkf_on_hub_location_post_change( $post_id, $post = null ) {
		return \Landtech\KennelFlow\Core\ltkf_on_hub_location_post_change( $post_id, $post );
	}
}

if ( ! function_exists( 'ltkf_get_hub_location_id_for_kennelflow_vet_location_term' ) ) {
	function ltkf_get_hub_location_id_for_kennelflow_vet_location_term( $term_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_hub_location_id_for_kennelflow_vet_location_term( $term_id );
	}
}

if ( ! function_exists( 'ltkf_clinician_has_global_booking_overlap' ) ) {
	function ltkf_clinician_has_global_booking_overlap( $user_id, $start_gmt, $end_gmt, $exclude_post_id = 0 ) {
		return \Landtech\KennelFlow\Core\ltkf_clinician_has_global_booking_overlap( $user_id, $start_gmt, $end_gmt, $exclude_post_id );
	}
}

if ( ! function_exists( 'ltkf_waitlist_table_name' ) ) {
	function ltkf_waitlist_table_name() {
		return \Landtech\KennelFlow\Core\ltkf_waitlist_table_name();
	}
}

if ( ! function_exists( 'ltkf_medical_records_table_name' ) ) {
	function ltkf_medical_records_table_name() {
		return \Landtech\KennelFlow\Core\ltkf_medical_records_table_name();
	}
}

if ( ! function_exists( 'ltkf_legacy_vet_medical_upload_subdir_hook' ) ) {
	function ltkf_legacy_vet_medical_upload_subdir_hook() {
		return \Landtech\KennelFlow\Core\ltkf_legacy_vet_medical_upload_subdir_hook();
	}
}

if ( ! function_exists( 'ltkf_get_total_kennel_capacity' ) ) {
	function ltkf_get_total_kennel_capacity() {
		return \Landtech\KennelFlow\Core\ltkf_get_total_kennel_capacity();
	}
}

if ( ! function_exists( 'ltkf_get_current_occupancy_percentage' ) ) {
	function ltkf_get_current_occupancy_percentage() {
		return \Landtech\KennelFlow\Core\ltkf_get_current_occupancy_percentage();
	}
}

if ( ! function_exists( 'ltkf_get_deposit_percentage' ) ) {
	function ltkf_get_deposit_percentage() {
		return \Landtech\KennelFlow\Core\ltkf_get_deposit_percentage();
	}
}

if ( ! function_exists( 'ltkf_clear_kennelflow_cart_items' ) ) {
	function ltkf_clear_kennelflow_cart_items() {
		return \Landtech\KennelFlow\Core\ltkf_clear_kennelflow_cart_items();
	}
}

if ( ! function_exists( 'ltkf_add_booking_to_cart' ) ) {
	function ltkf_add_booking_to_cart( $booking_id ) {
		return \Landtech\KennelFlow\Core\ltkf_add_booking_to_cart( $booking_id );
	}
}

if ( ! function_exists( 'ltkf_add_balance_to_cart' ) ) {
	function ltkf_add_balance_to_cart( $parent_order_id, $amount, $booking_post_id ) {
		return \Landtech\KennelFlow\Core\ltkf_add_balance_to_cart( $parent_order_id, $amount, $booking_post_id );
	}
}

if ( ! function_exists( 'ltkf_db_column_exists' ) ) {
	function ltkf_db_column_exists( $table, $column ) {
		return \Landtech\KennelFlow\Core\ltkf_db_column_exists( $table, $column );
	}
}

if ( ! function_exists( 'ltkf_medical_records_where_not_archived_for_prepare' ) ) {
	function ltkf_medical_records_where_not_archived_for_prepare() {
		return \Landtech\KennelFlow\Core\ltkf_medical_records_where_not_archived_for_prepare();
	}
}

if ( ! function_exists( 'ltkf_get_portal_dashboard_url' ) ) {
	function ltkf_get_portal_dashboard_url() {
		return \Landtech\KennelFlow\Core\ltkf_get_portal_dashboard_url();
	}
}

if ( ! function_exists( 'ltkf_get_public_booking_page_url' ) ) {
	function ltkf_get_public_booking_page_url() {
		return \Landtech\KennelFlow\Core\ltkf_get_public_booking_page_url();
	}
}

if ( ! function_exists( 'ltkf_get_required_vaccines' ) ) {
	function ltkf_get_required_vaccines() {
		return \Landtech\KennelFlow\Core\ltkf_get_required_vaccines();
	}
}

if ( ! function_exists( 'ltkf_get_boarding_required_vaccines' ) ) {
	function ltkf_get_boarding_required_vaccines() {
		return \Landtech\KennelFlow\Core\ltkf_get_boarding_required_vaccines();
	}
}

if ( ! function_exists( 'ltkf_get_effective_boarding_required_vaccines' ) ) {
	function ltkf_get_effective_boarding_required_vaccines() {
		return \Landtech\KennelFlow\Core\ltkf_get_effective_boarding_required_vaccines();
	}
}

if ( ! function_exists( 'ltkf_get_pet_compliance_status' ) ) {
	function ltkf_get_pet_compliance_status( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_compliance_status( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_pending_compliance_vaccine_norms' ) ) {
	function ltkf_get_pet_pending_compliance_vaccine_norms( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_pending_compliance_vaccine_norms( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_pet_has_pending_compliance_upload_for_required_vaccines' ) ) {
	function ltkf_pet_has_pending_compliance_upload_for_required_vaccines( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_has_pending_compliance_upload_for_required_vaccines( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_compliance_vaccine_rows_for_labels' ) ) {
	function ltkf_get_pet_compliance_vaccine_rows_for_labels( $pet_id, array $required_labels ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_compliance_vaccine_rows_for_labels( $pet_id, $required_labels );
	}
}

if ( ! function_exists( 'ltkf_get_portal_pet_compliance_vaccines' ) ) {
	function ltkf_get_portal_pet_compliance_vaccines( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_portal_pet_compliance_vaccines( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_boarding_wizard_pet_compliance_vaccines' ) ) {
	function ltkf_get_boarding_wizard_pet_compliance_vaccines( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_boarding_wizard_pet_compliance_vaccines( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_pet_has_pending_compliance_upload_for_labels' ) ) {
	function ltkf_pet_has_pending_compliance_upload_for_labels( $pet_id, array $required_labels ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_has_pending_compliance_upload_for_labels( $pet_id, $required_labels );
	}
}

if ( ! function_exists( 'ltkf_pet_requires_vaccine_compliance_for_labels' ) ) {
	function ltkf_pet_requires_vaccine_compliance_for_labels( $pet_id, array $required_labels ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_requires_vaccine_compliance_for_labels( $pet_id, $required_labels );
	}
}

if ( ! function_exists( 'ltkf_pet_requires_boarding_compliance_action' ) ) {
	function ltkf_pet_requires_boarding_compliance_action( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_requires_boarding_compliance_action( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_pet_requires_compliance_action' ) ) {
	function ltkf_pet_requires_compliance_action( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_pet_requires_compliance_action( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_get_pet_owner_compliance_action_messages' ) ) {
	function ltkf_get_pet_owner_compliance_action_messages( $pet_id ) {
		return \Landtech\KennelFlow\Core\ltkf_get_pet_owner_compliance_action_messages( $pet_id );
	}
}

if ( ! function_exists( 'ltkf_is_owner_online_boarding_enabled' ) ) {
	function ltkf_is_owner_online_boarding_enabled() {
		return \Landtech\KennelFlow\Core\ltkf_is_owner_online_boarding_enabled();
	}
}

if ( ! function_exists( 'ltkf_owner_may_request_online_boarding' ) ) {
	function ltkf_owner_may_request_online_boarding( $pet_id, $user_id = 0 ) {
		return \Landtech\KennelFlow\Core\ltkf_owner_may_request_online_boarding( $pet_id, $user_id );
	}
}

if ( ! function_exists( 'ltkf_rest_guard_owner_online_boarding' ) ) {
	function ltkf_rest_guard_owner_online_boarding( $pet_id, $user_id = 0 ) {
		return \Landtech\KennelFlow\Core\ltkf_rest_guard_owner_online_boarding( $pet_id, $user_id );
	}
}

if ( ! function_exists( 'ltkf_booking_row_is_boarding_stay_for_vaccine_compliance' ) ) {
	function ltkf_booking_row_is_boarding_stay_for_vaccine_compliance( $row ) {
		return \Landtech\KennelFlow\Core\ltkf_booking_row_is_boarding_stay_for_vaccine_compliance( $row );
	}
}

if ( ! function_exists( 'ltkf_compliance_gatekeeper_e2e_allow_noncompliant_checkout' ) ) {
	function ltkf_compliance_gatekeeper_e2e_allow_noncompliant_checkout() {
		return \Landtech\KennelFlow\Core\ltkf_compliance_gatekeeper_e2e_allow_noncompliant_checkout();
	}
}

if ( ! function_exists( 'ltkf_hub_calendar_bundle_readable' ) ) {
	function ltkf_hub_calendar_bundle_readable() {
		return \Landtech\KennelFlow\Core\ltkf_hub_calendar_bundle_readable();
	}
}

if ( ! function_exists( 'ltkf_enqueue_hub_calendar_bundle' ) ) {
	function ltkf_enqueue_hub_calendar_bundle( $script_handle ) {
		return \Landtech\KennelFlow\Core\ltkf_enqueue_hub_calendar_bundle( $script_handle );
	}
}

if ( ! function_exists( 'ltkf_get_hub_calendar_shell_markup' ) ) {
	function ltkf_get_hub_calendar_shell_markup( $args = array() ) {
		return \Landtech\KennelFlow\Core\ltkf_get_hub_calendar_shell_markup( $args );
	}
}

if ( ! function_exists( 'ltkf_calendar_debug_enabled' ) ) {
	function ltkf_calendar_debug_enabled() {
		return \Landtech\KennelFlow\Core\ltkf_calendar_debug_enabled();
	}
}

if ( ! function_exists( 'ltkf_get_calendar_add_booking_diagnostics' ) ) {
	function ltkf_get_calendar_add_booking_diagnostics( $localized = array() ) {
		return \Landtech\KennelFlow\Core\ltkf_get_calendar_add_booking_diagnostics( $localized );
	}
}

if ( ! function_exists( 'ltkf_get_calendar_localized_settings' ) ) {
	function ltkf_get_calendar_localized_settings() {
		return \Landtech\KennelFlow\Core\ltkf_get_calendar_localized_settings();
	}
}

if ( ! function_exists( 'ltkf_register_toast_assets' ) ) {
	function ltkf_register_toast_assets() {
		return \Landtech\KennelFlow\Core\ltkf_register_toast_assets();
	}
}

if ( ! function_exists( 'ltkf_get_migration_owner_role_default' ) ) {
	function ltkf_get_migration_owner_role_default() {
		return \Landtech\KennelFlow\Core\ltkf_get_migration_owner_role_default();
	}
}

if ( ! function_exists( 'ltkf_migration_ensure_pet_owner_role' ) ) {
	function ltkf_migration_ensure_pet_owner_role( $user_id ) {
		return \Landtech\KennelFlow\Core\ltkf_migration_ensure_pet_owner_role( $user_id );
	}
}
