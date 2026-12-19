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
class Blocks_Oxygen_Element extends OxyEl {

	public function name() {
		return __( 'Block', 'blocks' );
	}

	public function slug() {
		return 'blocks_element';
	}

	public function icon() {
		return plugin_dir_url( __FILE__ ) . 'icon.svg';
	}

	public function controls() {
		$blocks  = blocks_get_all_blocks_for_dropdown();
		$options = array();

		foreach ( $blocks as $id => $title ) {
			$options[ $id ] = $title;
		}

		$this->addOptionControl(
			array(
				'type'    => 'dropdown',
				'name'    => __( 'Select Block', 'blocks' ),
				'slug'    => 'block_id',
				'default' => '',
			)
		)->setValue( $options );
	}

	public function render( $options, $defaults, $content ) {
		$block_id = $options['block_id'] ?? '';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_render_for_builder returns pre-escaped shortcode output.
		echo blocks_render_for_builder( $block_id );
	}
}

new Blocks_Oxygen_Element();
