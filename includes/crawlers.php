<?php
/**
 * AI crawler reads: how often ChatGPT, Claude and Perplexity's crawlers fetch each page. Crawlers do
 * not run JavaScript, so analytics never sees them; only the server can count them.
 *
 * On each front-end request (pages, posts, robots.txt, feeds; not wp-admin, the REST API or 404s)
 * whose user agent names one of these crawlers, one is added to a counter per day, crawler and
 * path, kept in one option that is not autoloaded. Nothing is sent anywhere: Sway reads
 * /wp-json/sway/v1/crawlers with the application password it connected with, and only when that
 * account is an administrator: the paths cover the whole site, not just one author's posts.
 *
 * A full-page cache that answers before WordPress runs is not counted, so the numbers are "at least".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Days of counts kept. */
define( 'SWAY_CONNECTOR_CRAWL_DAYS', 90 );
/** Paths kept per day; more than that are added up under "(other)", so the option stays small. */
define( 'SWAY_CONNECTOR_CRAWL_PATHS', 300 );
/** Day-and-path rows kept across all days; past it, new paths go under "(other)" too. */
define( 'SWAY_CONNECTOR_CRAWL_ROWS', 3000 );
/**
 * Reads written per day. A user agent is easy to fake, so a flood of fake crawler requests must not
 * turn into a database write each: past this, the day's counts stop rising (they are "at least" anyway).
 */
define( 'SWAY_CONNECTOR_CRAWL_DAY_MAX', 5000 );

/**
 * The crawlers counted: the user-agent token each one sends. Googlebot and Bingbot are left out on
 * purpose: they are not AI-only and would drown the rest.
 *
 * @return array<int, string>
 */
function sway_connector_crawlers() {
	return array( 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'Claude-SearchBot', 'Claude-User', 'ClaudeBot', 'Perplexity-User', 'PerplexityBot' );
}

/**
 * The crawler a user agent names, or null. Longer tokens first, so "Claude-User" is not read as "ClaudeBot".
 *
 * @param string $agent The request's User-Agent header.
 * @return string|null
 */
function sway_connector_crawler_of( $agent ) {
	if ( '' === $agent ) {
		return null;
	}
	foreach ( sway_connector_crawlers() as $crawler ) {
		if ( false !== stripos( $agent, $crawler ) ) {
			return $crawler;
		}
	}
	return null;
}

/**
 * Counts this request when an AI crawler made it. Runs on template_redirect, which fires for pages,
 * posts, archives, feeds and robots.txt.
 *
 * @return void
 */
function sway_connector_count_crawl() {
	if ( is_admin() || is_404() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$agent   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$crawler = sway_connector_crawler_of( $agent );
	if ( null === $crawler ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$path = substr( '/' . ltrim( untrailingslashit( $path ), '/' ), 0, 200 );

	$day    = gmdate( 'Y-m-d' );
	$counts = get_option( 'sway_connector_crawls', array() );
	if ( ! is_array( $counts ) ) {
		$counts = array();
	}
	if ( ! isset( $counts[ $day ] ) ) {
		$counts[ $day ] = array();
		// A new day: drop the days past the window.
		$oldest = gmdate( 'Y-m-d', time() - SWAY_CONNECTOR_CRAWL_DAYS * DAY_IN_SECONDS );
		foreach ( array_keys( $counts ) as $kept ) {
			if ( $kept < $oldest ) {
				unset( $counts[ $kept ] );
			}
		}
	}
	$today = 0;
	foreach ( $counts[ $day ] as $crawlers ) {
		$today += array_sum( array_map( 'intval', (array) $crawlers ) );
	}
	if ( $today >= SWAY_CONNECTOR_CRAWL_DAY_MAX ) {
		return;
	}
	if ( ! isset( $counts[ $day ][ $path ] ) ) {
		$rows = array_sum( array_map( 'count', $counts ) );
		if ( count( $counts[ $day ] ) >= SWAY_CONNECTOR_CRAWL_PATHS || $rows >= SWAY_CONNECTOR_CRAWL_ROWS ) {
			$path = '(other)';
		}
	}
	if ( ! isset( $counts[ $day ][ $path ] ) ) {
		$counts[ $day ][ $path ] = array();
	}
	$counts[ $day ][ $path ][ $crawler ] = ( isset( $counts[ $day ][ $path ][ $crawler ] ) ? (int) $counts[ $day ][ $path ][ $crawler ] : 0 ) + 1;
	update_option( 'sway_connector_crawls', $counts, false );
	if ( false === get_option( 'sway_connector_crawls_since' ) ) {
		add_option( 'sway_connector_crawls_since', $day, '', false );
	}
}

/**
 * Starts the count's clock when the plugin is turned on, so "no reads yet" can say since when.
 *
 * @return void
 */
function sway_connector_start_crawl_count() {
	if ( false === get_option( 'sway_connector_crawls_since' ) ) {
		add_option( 'sway_connector_crawls_since', gmdate( 'Y-m-d' ), '', false );
	}
}

/**
 * @return void
 */
function sway_connector_register_crawl_route() {
	register_rest_route(
		'sway/v1',
		'/crawlers',
		array(
			'methods'             => 'GET',
			'permission_callback' => 'sway_connector_can_read_site_data',
			'callback'            => 'sway_connector_crawls',
		)
	);
}

/**
 * The kept counts as rows: one per day, path and crawler.
 *
 * @return WP_REST_Response
 */
function sway_connector_crawls() {
	$counts = get_option( 'sway_connector_crawls', array() );
	$rows   = array();
	if ( is_array( $counts ) ) {
		foreach ( $counts as $day => $paths ) {
			foreach ( (array) $paths as $path => $crawlers ) {
				foreach ( (array) $crawlers as $crawler => $reads ) {
					$rows[] = array( 'day' => (string) $day, 'path' => (string) $path, 'crawler' => (string) $crawler, 'reads' => (int) $reads );
				}
			}
		}
	}
	$since = get_option( 'sway_connector_crawls_since' );
	return new WP_REST_Response(
		array(
			'plugin'   => 'sway-connector',
			'version'  => SWAY_CONNECTOR_VERSION,
			'since'    => false === $since ? null : (string) $since,
			'days'     => SWAY_CONNECTOR_CRAWL_DAYS,
			'crawlers' => sway_connector_crawlers(),
			'rows'     => $rows,
		)
	);
}
