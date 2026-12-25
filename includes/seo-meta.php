<?php
/**
 * The active SEO plugin's title and description, made readable and writable through the core
 * REST API (`meta` on /wp/v2/posts/<id> and /wp/v2/pages/<id>). Without this, WordPress hides
 * these keys from REST, so the SEO title cannot be changed over the API at all.
 *
 * Only someone who may edit that post can read or write them: the same rule as the post itself.
 * Only the active SEO plugin's two keys are opened, nothing else. A site with no SEO plugin gets two
 * keys of this plugin's own, printed in the page's head only where they are filled in.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the active SEO plugin's title and description keys for REST on every public post type
 * that has a REST route.
 *
 * @return void
 */
function sway_connector_register_seo_meta() {
	$slug   = sway_connector_active_seo();
	$plugin = null === $slug ? sway_connector_own_seo() : sway_connector_seo_plugins()[ $slug ];
	$keys   = array_filter( array( $plugin['title'], $plugin['description'] ) );
	if ( empty( $keys ) ) {
		return;
	}
	$types = get_post_types( array( 'public' => true, 'show_in_rest' => true ) );
	foreach ( $types as $type ) {
		if ( ! post_type_supports( $type, 'custom-fields' ) ) {
			// Core only returns `meta` for types that support custom fields.
			add_post_type_support( $type, 'custom-fields' );
		}
		foreach ( $keys as $key ) {
			if ( registered_meta_key_exists( 'post', $key, $type ) ) {
				// The SEO plugin registered it itself; its own rules stay.
				continue;
			}
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					// Returned only with context=edit, which WordPress allows only to someone who may edit the post.
					'show_in_rest'      => array( 'schema' => array( 'context' => array( 'edit' ) ) ),
					'default'           => '',
					'sanitize_callback' => 'sway_connector_clean_meta',
					'auth_callback'     => 'sway_connector_can_edit_meta',
				)
			);
		}
	}
}

/**
 * Plain text only: SEO titles and descriptions never hold markup.
 *
 * @param mixed $value The value sent.
 * @return string
 */
function sway_connector_clean_meta( $value ) {
	return sanitize_text_field( is_string( $value ) ? $value : '' );
}

/**
 * The person may change this meta only if they may edit the post it belongs to.
 *
 * @param bool   $allowed  Whether the user can add the meta, as WordPress decided so far.
 * @param string $meta_key The key.
 * @param int    $post_id  The post.
 * @return bool
 */
function sway_connector_can_edit_meta( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * The fields used when the site has no SEO plugin.
 *
 * @return array<string, string>
 */
function sway_connector_own_seo() {
	return array(
		'name'        => 'GetSway AI Visibility',
		'title'       => '_getsway_title',
		'description' => '_getsway_description',
	);
}

/**
 * What this plugin's own field holds for the page being shown, or an empty string. Empty as soon as
 * an SEO plugin is active: that plugin prints the head then, and two would contradict each other.
 *
 * @param string $field 'title' or 'description'.
 * @return string
 */
function sway_connector_own_value( $field ) {
	if ( ! is_singular() || null !== sway_connector_active_seo() ) {
		return '';
	}
	$keys  = sway_connector_own_seo();
	$value = get_post_meta( get_queried_object_id(), $keys[ $field ], true );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * @param string $title The title WordPress would use; empty to let it build one.
 * @return string
 */
function sway_connector_own_title( $title ) {
	$own = sway_connector_own_value( 'title' );
	return '' === $own ? $title : esc_html( $own );
}

/**
 * @return void
 */
function sway_connector_own_description() {
	$own = sway_connector_own_value( 'description' );
	if ( '' !== $own ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $own ) );
	}
}
