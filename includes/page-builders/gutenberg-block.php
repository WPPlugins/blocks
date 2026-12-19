<?php
/**
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2026, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'blocks_register_gutenberg_block' );

function blocks_register_gutenberg_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'blocks-gutenberg-block',
		plugins_url( 'gutenberg-block.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
		BLOCKS_VERSION,
		true
	);

	$blocks_list    = blocks_get_all_blocks_for_dropdown();
	$blocks_options = array();

	foreach ( $blocks_list as $id => $title ) {
		$blocks_options[] = array(
			'label' => $title,
			'value' => (string) $id,
		);
	}

	wp_localize_script(
		'blocks-gutenberg-block',
		'blocksPluginData',
		array(
			'blocks' => $blocks_options,
		)
	);

	register_block_type(
		'blocks/block',
		array(
			'api_version'     => 3,
			'editor_script'   => 'blocks-gutenberg-block',
			'render_callback' => 'blocks_gutenberg_render_block',
			'attributes'      => array(
				'blockId' => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);
}

/**
 * Server-side render callback for Gutenberg block
 */
function blocks_gutenberg_render_block( $attributes ) {
	$block_id = $attributes['blockId'] ?? '';

	if ( ! empty( $block_id ) ) {
		return blocks_render_for_builder( $block_id );
	}

	return '<p class="blocks-gutenberg-placeholder">' .
		esc_html__( 'Please select a block from the sidebar settings.', 'blocks' ) .
		'</p>';
}
