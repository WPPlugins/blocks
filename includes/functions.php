<?php
/**
 * Utility functions for Blocks plugin.
 *
 * Pure helpers that cannot be autoloaded (not classes).
 * Registration logic lives in Blocks_Post_Types.
 * Page builder helpers live in Blocks_Page_Builders.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

// Plugin URL.

function blocks_plugin_url( $path = '' ) {
	$url = plugins_url( $path, BLOCKS_PLUGIN );
	if ( is_ssl() && 'http:' === substr( $url, 0, 5 ) ) {
		$url = 'https:' . substr( $url, 5 );
	}
	return $url;
}

// HTML formatting.

function blocks_format_atts( $atts ) {
	$html             = '';
	$prioritized_atts = array( 'type', 'name', 'value' );

	foreach ( $prioritized_atts as $att ) {
		if ( isset( $atts[ $att ] ) ) {
			$value = trim( $atts[ $att ] );
			$html .= sprintf( ' %s="%s"', $att, esc_attr( $value ) );
			unset( $atts[ $att ] );
		}
	}

	foreach ( $atts as $key => $value ) {
		$key = strtolower( trim( $key ) );
		if ( ! preg_match( '/^[a-z_:][a-z_:.0-9-]*$/', $key ) ) {
			continue;
		}
		$value = trim( $value );
		if ( '' !== $value ) {
			$html .= sprintf( ' %s="%s"', $key, esc_attr( $value ) );
		}
	}

	return trim( $html );
}

// String utilities.

function blocks_is_valid_locale( $locale ) {
	return preg_match( '/^[a-z]{2,3}(?:_[A-Z]{2})?$/', $locale );
}

function blocks_normalize_newline( $text, $to = "\n" ) {
	if ( ! is_string( $text ) ) {
		return $text;
	}
	return str_replace( array( "\r\n", "\r", "\n" ), $to, $text );
}

function blocks_normalize_newline_deep( $arr, $to = "\n" ) {
	if ( is_array( $arr ) ) {
		$result = array();
		foreach ( $arr as $key => $text ) {
			$result[ $key ] = blocks_normalize_newline_deep( $text, $to );
		}
		return $result;
	}
	return blocks_normalize_newline( $arr, $to );
}

function blocks_array_flatten( $input ) {
	if ( ! is_array( $input ) ) {
		return array( $input );
	}

	$output = array();

	foreach ( $input as $value ) {
		if ( is_array( $value ) ) {
			$output = array_merge( $output, blocks_array_flatten( $value ) );
		} else {
			$output[] = $value;
		}
	}

	return $output;
}

// Widget text filter.

function blocks_widget_text_filter( $content ) {
	if ( ! preg_match( '/\[[\r\n\t ]*block[\r\n\t ].*?\]/', $content ) ) {
		return $content;
	}
	return do_shortcode( $content );
}

// Page-builder wrappers.

function blocks_render_for_builder( $block_id, $empty_message = '' ) {
	return Blocks_Page_Builders::render_for_builder( $block_id, $empty_message );
}

function blocks_get_all_blocks_for_dropdown() {
	return Blocks_Page_Builders::get_all_blocks_for_dropdown();
}

// Block instance helpers.

function blocks( $id ) {
	return Blocks::get_instance( $id );
}

function blocks_get_by_title( $title ) {
	$args = array(
		'post_type'   => Blocks::POST_TYPE,
		'title'       => $title,
		'post_status' => 'any',
		'numberposts' => 1,
		'fields'      => 'ids',
	);

	$posts = get_posts( $args );

	if ( empty( $posts ) ) {
		return null;
	}

	return blocks( $posts[0] );
}

function blocks_get_current() {
	$current = Blocks::get_current();
	if ( $current ) {
		return $current;
	}
}
