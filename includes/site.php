<?php
/**
 * What this site runs: its SEO plugin and its page builder. Sway reads these through
 * /wp-json/sway/v1/status to know which fields it can write and which pages it must not touch.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The SEO plugins whose title and description Sway can write, and the post meta keys they read.
 * All in One SEO keeps its fields in its own table, not post meta, so it is detected but not writable.
 *
 * @return array<string, array{name: string, title: string|null, description: string|null}>
 */
function sway_connector_seo_plugins() {
	return array(
		'yoast'     => array( 'name' => 'Yoast SEO', 'title' => '_yoast_wpseo_title', 'description' => '_yoast_wpseo_metadesc' ),
		'rank-math' => array( 'name' => 'Rank Math', 'title' => 'rank_math_title', 'description' => 'rank_math_description' ),
		'seopress'  => array( 'name' => 'SEOPress', 'title' => '_seopress_titles_title', 'description' => '_seopress_titles_desc' ),
		'aioseo'    => array( 'name' => 'All in One SEO', 'title' => null, 'description' => null ),
	);
}

/**
 * The active SEO plugin's slug, or null when none of the known ones is active.
 *
 * @return string|null
 */
function sway_connector_active_seo() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'yoast';
	}
	if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return 'rank-math';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return 'seopress';
	}
	if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) {
		return 'aioseo';
	}
	return null;
}

/**
 * The page builders this site runs. Sway edits classic and block-editor content and Elementor;
 * the others keep page text in their own formats, so Sway leaves those pages alone and says so.
 *
 * @return array<int, array{slug: string, name: string, editable: bool}>
 */
function sway_connector_builders() {
	$theme    = wp_get_theme();
	$template = $theme ? strtolower( (string) $theme->get_template() ) : '';
	$found    = array();
	if ( defined( 'ELEMENTOR_VERSION' ) ) {
		$found[] = array( 'slug' => 'elementor', 'name' => 'Elementor', 'editable' => true );
	}
	if ( 'bricks' === $template || defined( 'BRICKS_VERSION' ) ) {
		$found[] = array( 'slug' => 'bricks', 'name' => 'Bricks', 'editable' => false );
	}
	if ( 'divi' === $template || defined( 'ET_BUILDER_VERSION' ) ) {
		$found[] = array( 'slug' => 'divi', 'name' => 'Divi', 'editable' => false );
	}
	if ( class_exists( 'FLBuilder' ) ) {
		$found[] = array( 'slug' => 'beaver', 'name' => 'Beaver Builder', 'editable' => false );
	}
	if ( defined( 'CT_VERSION' ) ) {
		$found[] = array( 'slug' => 'oxygen', 'name' => 'Oxygen', 'editable' => false );
	}
	if ( defined( 'WPB_VC_VERSION' ) ) {
		$found[] = array( 'slug' => 'wpbakery', 'name' => 'WPBakery', 'editable' => false );
	}
	return $found;
}

/**
 * Whether this site serves its pages over https, which hosted Sway needs to send the password.
 *
 * @return bool
 */
function sway_connector_https() {
	if ( function_exists( 'wp_get_environment_type' ) && 'local' === wp_get_environment_type() ) {
		// A site on the owner's own computer: Sway connects to it over http on the same machine.
		return true;
	}
	return function_exists( 'wp_is_using_https' ) ? wp_is_using_https() : is_ssl();
}

/**
 * Whether application passwords can be made here (WordPress 5.6+, https or a local site, not
 * turned off by the host or a security plugin).
 *
 * @return bool
 */
function sway_connector_app_passwords() {
	return function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available();
}
