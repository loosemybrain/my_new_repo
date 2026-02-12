<?php
/**
 * Plugin Name:       Local Google Fonts Blocker
 * Plugin URI:        https://example.com/local-google-fonts-blocker
 * Description:       Blockiert externe Google-Fonts-Requests und ersetzt Einbindungen optional durch lokal gehostete Fonts.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Local Privacy Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       local-google-fonts-blocker
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LGFB_VERSION', '1.0.0' );
define( 'LGFB_PLUGIN_FILE', __FILE__ );
define( 'LGFB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LGFB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LGFB_OPTION_KEY', 'lgfb_settings' );

require_once LGFB_PLUGIN_DIR . 'includes/class-settings.php';
require_once LGFB_PLUGIN_DIR . 'includes/class-logger.php';
require_once LGFB_PLUGIN_DIR . 'includes/class-blocker.php';
require_once LGFB_PLUGIN_DIR . 'includes/class-rewriter.php';
require_once LGFB_PLUGIN_DIR . 'includes/class-downloader.php';
require_once LGFB_PLUGIN_DIR . 'includes/class-admin.php';

register_activation_hook( __FILE__, array( 'LGFB_Settings', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'LGFB_Settings', 'deactivate' ) );

function lgfb_bootstrap() {
	$settings   = new LGFB_Settings();
	$logger     = new LGFB_Logger( $settings );
	$blocker    = new LGFB_Blocker( $settings, $logger );
	$rewriter   = new LGFB_Rewriter( $settings, $logger );
	$downloader = new LGFB_Downloader( $settings, $logger );

	$blocker->register_hooks();
	$rewriter->register_hooks();

	if ( is_admin() ) {
		$admin = new LGFB_Admin( $settings, $downloader, $logger );
		$admin->register_hooks();
	}
}
add_action( 'plugins_loaded', 'lgfb_bootstrap' );
