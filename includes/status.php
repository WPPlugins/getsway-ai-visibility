<?php
/**
 * /wp-json/sway/v1/status: what Sway needs to know before it writes anything here. Administrators
 * only, so nobody else learns which plugins a site runs. /wp-json/sway/v1/ping is public and says only that this plugin is here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return void
 */
function sway_connector_register_routes() {
	register_rest_route(
		'sway/v1',
		'/ping',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'sway_connector_ping',
		)
	);
	register_rest_route(
		'sway/v1',
		'/status',
		array(
			'methods'             => 'GET',
			'permission_callback' => 'sway_connector_can_read_site_data',
			'callback'            => 'sway_connector_status',
		)
	);
}

/**
 * @return WP_REST_Response
 */
function sway_connector_ping() {
	return new WP_REST_Response( array( 'plugin' => 'sway-connector', 'version' => SWAY_CONNECTOR_VERSION ) );
}

/**
 * Site-wide data (the setup report and the crawler history) is for administrators only: it is not
 * tied to one post, so being allowed to write posts is not enough to read it.
 *
 * @return bool
 */
function sway_connector_can_read_site_data() {
	return current_user_can( 'manage_options' );
}

/**
 * The site's readiness for Sway, as data. Each check names what is wrong in words the site owner
 * can act on; Sway shows the same words.
 *
 * @return array<string, mixed>
 */
function sway_connector_status_data() {
	$seo_slug = sway_connector_active_seo();
	$own      = sway_connector_own_seo();
	// No SEO plugin: this one keeps and prints the two fields itself.
	$seo      = array(
		'slug'        => 'getsway',
		'name'        => $own['name'],
		'writable'    => true,
		'title'       => $own['title'],
		'description' => $own['description'],
	);
	if ( null !== $seo_slug ) {
		$plugin = sway_connector_seo_plugins()[ $seo_slug ];
		$seo    = array(
			'slug'        => $seo_slug,
			'name'        => $plugin['name'],
			'writable'    => null !== $plugin['title'],
			'title'       => $plugin['title'],
			'description' => $plugin['description'],
		);
	}
	$builders = sway_connector_builders();
	$blocked  = array_values( array_filter( $builders, function ( $builder ) {
		return ! $builder['editable'];
	} ) );

	$checks = array(
		array(
			'id'   => 'https',
			'ok'   => sway_connector_https(),
			'fix'  => 'Serve your site over https. Your host can turn on a free certificate.',
		),
		array(
			'id'   => 'app_passwords',
			'ok'   => sway_connector_app_passwords(),
			'fix'  => 'A security plugin or your host turned them off. Allow them for administrators.',
		),
		array(
			'id'   => 'seo',
			'ok'   => $seo['writable'],
			'fix'  => $seo['name'] . ' keeps its fields where Sway cannot write them. Sway will give you the text to paste.',
		),
		array(
			'id'   => 'builder',
			'ok'   => empty( $blocked ),
			'fix'  => empty( $blocked ) ? '' : 'Sway cannot edit pages built with ' . implode( ', ', wp_list_pluck( $blocked, 'name' ) ) . ' yet. It will give you the text to paste for those.',
		),
	);

	// A passing check needs no advice.
	$checks = array_map( function ( $check ) {
		return $check['ok'] ? array_merge( $check, array( 'fix' => '' ) ) : $check;
	}, $checks );

	return array(
		'plugin'    => 'sway-connector',
		'version'   => SWAY_CONNECTOR_VERSION,
		'wordpress' => get_bloginfo( 'version' ),
		'site'      => home_url(),
		'https'     => sway_connector_https(),
		'appPasswords' => sway_connector_app_passwords(),
		'seo'       => $seo,
		'builders'  => $builders,
		'checks'    => $checks,
	);
}

/**
 * @return WP_REST_Response
 */
function sway_connector_status() {
	return new WP_REST_Response( sway_connector_status_data() );
}
