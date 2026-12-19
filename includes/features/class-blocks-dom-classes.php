<?php
/**
 * <html> / <body> version-fingerprint CSS classes.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/** Adds a server-rendered blocks-<version> class to front-end root elements. */
class Blocks_Dom_Classes {

	/**
	 * Register the body/html class filters.
	 *
	 * body_class is the native filter for <body>; the <html> tag has no dedicated
	 * filter, so language_attributes is used (see add_html_class).
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'body_class', array( $this, 'add_body_class' ) );
		add_filter( 'language_attributes', array( $this, 'add_html_class' ) );
	}

	/**
	 * Append the fingerprint class to the <body> class list.
	 *
	 * @param string[] $classes Existing body classes.
	 * @return string[] Classes with the fingerprint appended.
	 */
	public function add_body_class( $classes ) {
		return array_merge( (array) $classes, $this->classes() );
	}

	/**
	 * Splice the fingerprint class into the opening <html> tag.
	 *
	 * WordPress exposes no html_class filter, so language_attributes — the string
	 * printed inside <html ...> (for example lang="en-US") — is the only
	 * server-side seam into that tag. If a class attribute already exists the
	 * fingerprint is prepended into it; otherwise one is appended. Admin requests
	 * are skipped (front-end fingerprint only).
	 *
	 * @param string $output The language_attributes string.
	 * @return string Output with the fingerprint class merged in.
	 */
	public function add_html_class( $output ) {
		if ( is_admin() ) {
			return $output;
		}

		$classes = $this->classes();

		if ( empty( $classes ) ) {
			return $output;
		}

		$escaped = esc_attr( implode( ' ', $classes ) );

		if ( preg_match( '/class\s*=\s*"[^"]*"/i', $output ) ) {
			return (string) preg_replace( '/(class\s*=\s*")/i', '${1}' . $escaped . ' ', $output, 1 );
		}

		return $output . ' class="' . $escaped . '"';
	}

	/**
	 * Build the fingerprint classes.
	 *
	 * Produces blocks-<version> from BLOCKS_VERSION (dots stripped, passed through
	 * sanitize_html_class() so the result is always a safe single token).
	 *
	 * @return string[] Sanitized classes (may be empty).
	 */
	private function classes() {
		$classes = array();

		if ( defined( 'BLOCKS_VERSION' ) ) {
			$classes[] = sanitize_html_class( 'blocks-' . str_replace( '.', '', BLOCKS_VERSION ) );
		}

		return $classes;
	}
}
