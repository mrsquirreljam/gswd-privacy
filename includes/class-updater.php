<?php
/**
 * Updates from GitHub. Each new release (a tag such as v1.0.1, with
 * gswd-privacy.zip attached) shows up under Plugins like any other update.
 *
 * Private repo: add this line to wp-config.php on each site, using a
 * fine-grained GitHub token that can only read this one repo:
 *   define( 'GSWD_PRIVACY_GITHUB_TOKEN', 'github_pat_...' );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GSWD_Privacy_Updater {

	public static function init() {
		if ( ! GSWD_PRIVACY_REPO ) {
			return;
		}
		$lib = GSWD_PRIVACY_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
		if ( ! file_exists( $lib ) ) {
			return;
		}
		require_once $lib;

		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			GSWD_PRIVACY_REPO,
			GSWD_PRIVACY_FILE,
			'gswd-privacy'
		);
		$checker->setBranch( 'main' );

		$api = $checker->getVcsApi();
		if ( $api && method_exists( $api, 'enableReleaseAssets' ) ) {
			// Use the attached gswd-privacy.zip so the plugin folder keeps its name.
			$api->enableReleaseAssets( '/gswd-privacy\.zip/' );
		}

		if ( defined( 'GSWD_PRIVACY_GITHUB_TOKEN' ) && GSWD_PRIVACY_GITHUB_TOKEN ) {
			$checker->setAuthentication( GSWD_PRIVACY_GITHUB_TOKEN );
		}
	}
}
