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

use Breakdance\Elements\Element;

class Blocks_Breakdance_Element extends Element {

	public static function slug() {
		return 'blocks_element';
	}

	public static function name() {
		return __( 'Block', 'blocks' );
	}

	public static function icon() {
		return 'SquareIcon';
	}

	public static function category() {
		return 'blocks';
	}

	public static function controls() {
		$blocks  = blocks_get_all_blocks_for_dropdown();
		$options = array();

		foreach ( $blocks as $id => $title ) {
			$options[] = array(
				'text'  => $title,
				'value' => (string) $id,
			);
		}

		return array(
			array(
				'type'    => 'dropdown',
				'label'   => __( 'Select Block', 'blocks' ),
				'name'    => 'block_id',
				'options' => $options,
			),
		);
	}

	public static function render( $attributes ) {
		$block_id = $attributes['block_id'] ?? '';
		return blocks_render_for_builder( $block_id );
	}
}
