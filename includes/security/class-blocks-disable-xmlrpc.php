<?php
/**
 * XML-RPC disabler.
 *
 * Hardens the site by removing all XML-RPC methods (including the pingback
 * attack surface), the X-Pingback HTTP header, and the RSD / WLW discovery
 * links from `<head>`. Always-on — no toggle, since enabling XML-RPC on
 * modern WordPress installs is almost always a security regression.
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Always-on XML-RPC hardening.
 *
 * @since 026.05.11
 */
final class Blocks_Disable_XMLRPC {

	/**
	 * Constructor — no dependencies, no options.
	 */
	public function __construct() {
	}

	/**
	 * Attach hooks.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		// Using xmlrpc_methods instead of xmlrpc_enabled because xmlrpc_enabled
		// only disables authenticated methods, leaving pingback DDoS attacks open.
		add_filter( 'xmlrpc_methods', '__return_empty_array' );

		add_filter( 'wp_headers', array( $this, 'remove_x_pingback' ) );

		add_filter( 'bloginfo_url', array( $this, 'remove_pingback_url' ), 10, 2 );

		// Must use init hook because WordPress registers these in default-filters.php.
		add_action( 'init', array( $this, 'remove_head_links' ), 1 );

		add_filter( 'xmlrpc_methods', array( $this, 'block_multicall' ), 999 );
	}

	/**
	 * Strip RSD / WLW / xmlrpc_rsd_apis head emitters.
	 *
	 * @return void
	 */
	public function remove_head_links() {
		remove_action( 'wp_head', 'rsd_link' );

		remove_action( 'wp_head', 'wlwmanifest_link' );

		remove_action( 'xmlrpc_rsd_apis', 'rest_output_rsd' );
	}

	/**
	 * Strip the X-Pingback header from outgoing responses.
	 *
	 * @param array $headers Current response headers.
	 * @return array
	 */
	public function remove_x_pingback( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Return empty string for `bloginfo('pingback_url')` so themes can't expose it.
	 *
	 * @param string $output Current value.
	 * @param string $show   Info key being requested.
	 * @return string
	 */
	public function remove_pingback_url( $output, $show ) {
		if ( 'pingback_url' === $show ) {
			return '';
		}
		return $output;
	}

	/**
	 * Drop the `system.multicall` and pingback methods from any allowed list.
	 *
	 * @param array $methods Current xmlrpc_methods array.
	 * @return array
	 */
	public function block_multicall( $methods ) {
		unset( $methods['system.multicall'] );
		unset( $methods['system.listMethods'] );
		unset( $methods['system.getCapabilities'] );
		unset( $methods['pingback.ping'] );
		unset( $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}
}
