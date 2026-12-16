<?php
/**
 * Uninstall: remove the plugin's options and OTP transients.
 *
 * Order meta (_wcop_*) is kept on purpose: it is part of each order's
 * history, and removing it would make earlier refused orders invisible if
 * the plugin is installed again.
 *
 * @package AsimSaleem\WooCodOtp
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete everything for the current site.
 *
 * @return void
 */
function wcop_uninstall_site() {
	global $wpdb;

	$options = array(
		'enabled',
		'otp_provider',
		'otp_length',
		'otp_ttl',
		'otp_max_attempts',
		'otp_resend_cooldown',
		'threshold_otp',
		'threshold_confirm',
		'threshold_block',
		'high_value',
		'recent_window_hours',
		'min_total',
		'max_total',
		'max_total_new_customer',
		'fee_flat',
		'fee_percent',
		'fee_min',
		'fee_max',
		'fee_free_above',
		'fee_label',
		'whatsapp_template',
		'blacklist',
	);
	foreach ( $options as $option ) {
		delete_option( 'wcop_' . $option );
	}

	// OTP challenges, counters and verified flags (short-lived anyway).
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_wcop_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_wcop_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$wcop_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wcop_site_ids as $wcop_site_id ) {
		switch_to_blog( (int) $wcop_site_id );
		wcop_uninstall_site();
		restore_current_blog();
	}
} else {
	wcop_uninstall_site();
}
