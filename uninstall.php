<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes the crawler counts it kept.
 * The SEO titles and descriptions Sway set stay, because they belong to the SEO plugin and the posts.
 * Application passwords made for Sway stay too: remove them under Users, Profile.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sway_connector_crawls' );
delete_option( 'sway_connector_crawls_since' );
