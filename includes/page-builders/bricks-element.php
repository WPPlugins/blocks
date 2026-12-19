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

class Blocks_Bricks_Element extends \Bricks\Element {

	public $category = 'general';
	public $name     = 'blocks';
	public $icon     = 'fas fa-cube';

	public function get_label() {
		return esc_html__( 'Block', 'blocks' );
	}

	public function set_controls() {
		$blocks = blocks_get_all_blocks_for_dropdown();

		$this->controls['block_id'] = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Select Block', 'blocks' ),
			'type'    => 'select',
			'options' => $blocks,
			'default' => '',
		);
	}

	public function render() {
		$block_id = ! empty( $this->settings['block_id'] ) ? $this->settings['block_id'] : '';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_render_for_builder returns pre-escaped shortcode output.
		echo blocks_render_for_builder( $block_id );
	}
}

return new Blocks_Bricks_Element();
