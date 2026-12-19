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

class Blocks_Beaver_Module extends FLBuilderModule {

	public function __construct() {
		parent::__construct(
			array(
				'name'          => __( 'Block', 'blocks' ),
				'description'   => __( 'Display a custom block', 'blocks' ),
				'category'      => __( 'Basic', 'blocks' ),
				'dir'           => plugin_dir_path( __FILE__ ),
				'url'           => plugin_dir_url( __FILE__ ),
				'icon'          => 'icon.svg',
				'editor_export' => true,
				'enabled'       => true,
			)
		);
	}
}

FLBuilder::register_module(
	'Blocks_Beaver_Module',
	array(
		'general' => array(
			'title'    => __( 'General', 'blocks' ),
			'sections' => array(
				'general' => array(
					'title'  => '',
					'fields' => array(
						'block_id' => array(
							'type'    => 'select',
							'label'   => __( 'Select Block', 'blocks' ),
							'default' => '',
							'options' => blocks_get_all_blocks_for_dropdown(),
						),
					),
				),
			),
		),
	)
);
