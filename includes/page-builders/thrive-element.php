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

function blocks_thrive_element_config() {
	$blocks = blocks_get_all_blocks_for_dropdown();

	return array(
		'name'      => __( 'Block', 'blocks' ),
		'hide'      => false,
		'drag-icon' => 'blocks',
		'drop-icon' => 'blocks',
		'section'   => 'blocks',
		'html'      => function ( $attr ) {
			$block_id = $attr['block_id'] ?? '';
			return blocks_render_for_builder( $block_id );
		},
		'component' => array(
			'config' => array(
				'block_id' => array(
					'config'  => array(
						'label'   => __( 'Select Block', 'blocks' ),
						'options' => $blocks,
					),
					'extends' => 'Select',
				),
			),
		),
	);
}
