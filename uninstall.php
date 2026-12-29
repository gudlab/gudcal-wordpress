<?php
/**
 * Uninstall cleanup for GudCal.
 *
 * @package GudCal
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-gudcal-sanitizer.php';
require_once __DIR__ . '/includes/class-gudcal-options.php';

GudCal_Options::delete_all();
