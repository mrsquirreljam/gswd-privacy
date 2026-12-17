<?php
/**
 * Removes the plugin's settings when it is deleted from the Plugins screen.
 * Visitors' consent cookies live in their browsers and expire on their own.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gswd_privacy' );
