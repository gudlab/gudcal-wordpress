<?php
/**
 * Uninstall cleanup for GudCal.
 *
 * @package GudCal
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gudcal_username' );
delete_option( 'gudcal_api_key' );

global $wpdb;

$gudcal_like_patterns = array(
	$wpdb->esc_like( '_transient_gudcal_' ) . '%',
	$wpdb->esc_like( '_transient_timeout_gudcal_' ) . '%',
	$wpdb->esc_like( '_site_transient_gudcal_' ) . '%',
	$wpdb->esc_like( '_site_transient_timeout_gudcal_' ) . '%',
);

foreach ( $gudcal_like_patterns as $gudcal_pattern ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$gudcal_pattern
		)
	);
}

if ( is_multisite() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
			$wpdb->esc_like( '_site_transient_gudcal_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_gudcal_' ) . '%'
		)
	);
}
