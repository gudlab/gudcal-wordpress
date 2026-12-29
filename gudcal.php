<?php
/**
 * Plugin Name:       GudCal
 * Plugin URI:        https://www.gudcal.com/docs/embedding
 * Description:       Embed GudCal booking pages with a block or shortcode. Optional API key for event types and upcoming bookings.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            GudLab
 * Author URI:        https://www.gudcal.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gudcal
 * Domain Path:       /languages
 *
 * @package GudCal
 *
 * Distributed under GPLv2 or later (see license.txt). The GitHub repository
 * also keeps an MIT LICENSE file; MIT is GPL-compatible. The wordpress.org zip
 * ships license.txt and does not include the MIT file.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GUDCAL_VERSION', '1.0.0' );
define( 'GUDCAL_PLUGIN_FILE', __FILE__ );
define( 'GUDCAL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GUDCAL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GUDCAL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-sanitizer.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-options.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-api-client.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-assets.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-embed.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-shortcode.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-block.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-rest.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-settings.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-dashboard-widget.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-plugin.php';

GudCal_Plugin::instance();
