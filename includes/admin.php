<?php
/**
 * The plugin's one screen (Settings, Sway): whether this site is ready, what to fix if not, and a
 * button to connect it in Sway. Built from the same data as /wp-json/sway/v1/status.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return void
 */
function sway_connector_admin_menu() {
	add_options_page( 'Sway', 'Sway', 'manage_options', 'getsway-ai-visibility', 'sway_connector_admin_page' );
}

/**
 * A "Settings" link on the Plugins screen, next to Deactivate.
 *
 * @param array<int, string> $links The row's links.
 * @return array<int, string>
 */
function sway_connector_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=getsway-ai-visibility' ) ) . '">' . esc_html__( 'Settings', 'getsway-ai-visibility' ) . '</a>' );
	return $links;
}

/**
 * Where the Connect button goes: the brand's integrations in Sway, with this site's address filled in.
 *
 * @return string
 */
function sway_connector_connect_url() {
	return add_query_arg( array( 'wordpress' => rawurlencode( home_url() ) ), trailingslashit( SWAY_CONNECTOR_APP_URL ) . 'settings/integrations' );
}

/**
 * The label for each check: what is true when it passes, and what is wrong when it does not.
 *
 * @return array<string, array{ok: string, not: string}>
 */
function sway_connector_check_labels() {
	return array(
		'https'         => array( 'ok' => 'Your site uses https', 'not' => 'Your site does not use https' ),
		'app_passwords' => array( 'ok' => 'Application passwords are on', 'not' => 'Application passwords are off' ),
		'seo'           => array( 'ok' => 'Sway can set the SEO title and meta description', 'not' => 'Sway cannot set the SEO title and meta description' ),
		'builder'       => array( 'ok' => 'Sway can edit your pages', 'not' => 'Sway cannot edit some of your pages' ),
	);
}

/**
 * @return void
 */
function sway_connector_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$status = sway_connector_status_data();
	$labels = sway_connector_check_labels();
	$ready  = ! in_array( false, wp_list_pluck( array_filter( $status['checks'], function ( $check ) {
		return 'https' === $check['id'] || 'app_passwords' === $check['id'];
	} ), 'ok' ), true );
	?>
	<div class="wrap">
		<h1>Sway</h1>
		<p style="max-width: 40rem;">Sway finds why AI answers and Google leave your site out, writes the fix, and puts it here for you to approve. Nothing on your site changes until you approve it in Sway.</p>

		<h2>Is this site ready?</h2>
		<table class="widefat striped" style="max-width: 44rem;">
			<tbody>
			<?php foreach ( $status['checks'] as $check ) : ?>
				<tr>
					<td style="width: 1.5rem;">
						<span class="dashicons <?php echo esc_attr( $check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning' ); ?>" style="color: <?php echo esc_attr( $check['ok'] ? '#008a20' : '#996800' ); ?>;" aria-hidden="true"></span>
					</td>
					<td>
						<strong><?php echo esc_html( isset( $labels[ $check['id'] ] ) ? $labels[ $check['id'] ][ $check['ok'] ? 'ok' : 'not' ] : $check['id'] ); ?></strong>
						<span class="screen-reader-text"><?php echo esc_html( $check['ok'] ? 'Done.' : 'Needs attention.' ); ?></span>
						<?php if ( ! $check['ok'] && '' !== $check['fix'] ) : ?>
							<br /><?php echo esc_html( $check['fix'] ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2>Connect</h2>
		<?php if ( $ready ) : ?>
			<p>Open Sway and connect this site. You will make an application password for Sway; you can remove it any time under Users, Profile.</p>
			<p><a class="button button-primary" href="<?php echo esc_url( sway_connector_connect_url() ); ?>" target="_blank" rel="noopener">Connect in Sway</a></p>
		<?php else : ?>
			<p>Fix the items marked above first. Sway needs https and application passwords to connect safely.</p>
		<?php endif; ?>
		<p class="description">GetSway AI Visibility <?php echo esc_html( SWAY_CONNECTOR_VERSION ); ?>. WordPress <?php echo esc_html( $status['wordpress'] ); ?>.</p>
	</div>
	<?php
}
