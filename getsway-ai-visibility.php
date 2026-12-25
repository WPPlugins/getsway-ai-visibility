<?php
/**
 * Plugin Name:       GetSway AI Visibility
 * Plugin URI:        https://getsway.ai/agents
 * Description:       Lets Sway update the SEO title and meta description, in your SEO plugin or on its own, checks that your site is ready to connect, and counts how often AI crawlers read your pages. Nothing changes on your site until you approve it in Sway.
 * Version:           0.3.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Sway
 * Author URI:        https://getsway.ai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       getsway-ai-visibility
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWAY_CONNECTOR_VERSION', '0.3.0' );

if ( ! defined( 'SWAY_CONNECTOR_APP_URL' ) ) {
	// The Sway app this site connects to. A local test site can set its own in wp-config.php.
	define( 'SWAY_CONNECTOR_APP_URL', 'https://app.getsway.ai' );
}

require_once __DIR__ . '/includes/site.php';
require_once __DIR__ . '/includes/seo-meta.php';
require_once __DIR__ . '/includes/status.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/crawlers.php';

add_action( 'init', 'sway_connector_register_seo_meta', 99 );
add_filter( 'pre_get_document_title', 'sway_connector_own_title', 20 );
add_action( 'wp_head', 'sway_connector_own_description', 1 );
add_action( 'rest_api_init', 'sway_connector_register_routes' );
add_action( 'rest_api_init', 'sway_connector_register_crawl_route' );
add_action( 'template_redirect', 'sway_connector_count_crawl', 1 );
register_activation_hook( __FILE__, 'sway_connector_start_crawl_count' );
add_action( 'admin_menu', 'sway_connector_admin_menu' );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sway_connector_action_links' );
