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

class Blocks_Divi_Module extends ET_Builder_Module {

	public $slug       = 'et_pb_blocks';
	public $vb_support = 'on';

	protected $module_credits = array(
		'module_uri' => '',
		'author'     => '',
		'author_uri' => '',
	);

	public function init() {
		$this->name      = esc_html__( 'Block', 'blocks' );
		$this->icon_path = plugin_dir_path( __FILE__ ) . 'icon.svg';
	}

	public function get_fields() {
		$blocks  = blocks_get_all_blocks_for_dropdown();
		$options = array();

		foreach ( $blocks as $id => $title ) {
			$options[ $id ] = $title;
		}

		return array(
			'block_id' => array(
				'label'           => esc_html__( 'Select Block', 'blocks' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => $options,
				'description'     => esc_html__( 'Choose which block to display', 'blocks' ),
			),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		return blocks_render_for_builder( $this->props['block_id'] );
	}
}

new Blocks_Divi_Module();
