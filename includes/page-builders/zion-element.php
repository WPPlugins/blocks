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

use ZionBuilder\Elements\Element;

class Blocks_Zion_Element extends Element {

	public function get_type() {
		return 'blocks';
	}

	public function get_name() {
		return __( 'Block', 'blocks' );
	}

	public function get_category() {
		return 'content';
	}

	public function options( $options ) {
		$blocks = blocks_get_all_blocks_for_dropdown();

		$options->add_option(
			'block_id',
			array(
				'type'    => 'select',
				'title'   => __( 'Select Block', 'blocks' ),
				'default' => '',
				'options' => array(
					array(
						'name'    => 'blocks_list',
						'options' => $blocks,
					),
				),
			)
		);
	}

	public function render( $options ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_render_for_builder returns pre-escaped shortcode output.
		echo blocks_render_for_builder( $this->options->get_value( 'block_id' ) );
	}
}
