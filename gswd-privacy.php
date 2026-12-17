<?php
/**
 * Plugin Name:       GSWD Privacy
 * Plugin URI:        https://gulfshorewebdesign.com/
 * Description:       Cookie consent banner and Privacy Settings by Gulf Shore Web Design. Holds Google Analytics, Google Ads and the Meta Pixel until a visitor agrees, honors Global Privacy Control, and sends Google Consent Mode v2 signals.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Gulf Shore Web Design
 * Author URI:        https://gulfshorewebdesign.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       gswd-privacy
 * Update URI:        https://github.com/mrsquirreljam/gswd-privacy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GSWD_PRIVACY_VERSION', '1.0.0' );
define( 'GSWD_PRIVACY_FILE', __FILE__ );
define( 'GSWD_PRIVACY_DIR', plugin_dir_path( __FILE__ ) );
define( 'GSWD_PRIVACY_URL', plugin_dir_url( __FILE__ ) );

// The GitHub repo that updates come from. A site can point somewhere else by
// defining GSWD_PRIVACY_REPO in wp-config.php before this file loads.
if ( ! defined( 'GSWD_PRIVACY_REPO' ) ) {
	define( 'GSWD_PRIVACY_REPO', 'https://github.com/mrsquirreljam/gswd-privacy/' );
}

require_once GSWD_PRIVACY_DIR . 'includes/class-options.php';
require_once GSWD_PRIVACY_DIR . 'includes/class-frontend.php';
require_once GSWD_PRIVACY_DIR . 'includes/class-admin.php';
require_once GSWD_PRIVACY_DIR . 'includes/class-updater.php';

GSWD_Privacy_Frontend::init();
GSWD_Privacy_Updater::init();

if ( is_admin() ) {
	GSWD_Privacy_Admin::init();
}
