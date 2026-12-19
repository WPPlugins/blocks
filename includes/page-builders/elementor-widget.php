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

class Blocks_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'blocks';
	}

	public function get_title() {
		return __( 'Block', 'blocks' );
	}

	public function get_icon() {
		return 'eicon-code';
	}

	public function get_categories() {
		return array( 'general' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Content', 'blocks' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$blocks = blocks_get_all_blocks_for_dropdown();

		$this->add_control(
			'block_id',
			array(
				'label'   => __( 'Select Block', 'blocks' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $blocks,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_render_for_builder returns pre-escaped shortcode output.
		echo blocks_render_for_builder( $settings['block_id'] );
	}

	protected function content_template() {
		$placeholder = esc_html__( 'Please select a block.', 'blocks' );
		?>
		<#
		if ( settings.block_id ) {
			print( '[block id="' + settings.block_id + '"]' );
		} else {
			print( '<?php echo esc_js( $placeholder ); ?>' );
		}
		#>
		<?php
	}
}