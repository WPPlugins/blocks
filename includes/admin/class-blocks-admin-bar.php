<?php
/**
 * Admin bar menu integration.
 *
 * @package   Blocks
 * @author    renzo.johnson@gmail.com
 * @copyright 2010-2026 https://renzojohnson.com
 * @license   GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

class Blocks_Admin_Bar {

	/** @var string */
	const MENU_ID = 'blocks-menu';

	public function __construct() {
	}

	/** @return void */
	public function register_hooks() {
		add_action( 'admin_bar_menu', array( $this, 'add_menu' ), 95 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/** @return bool */
	private function can_show_menu() {
		return current_user_can( 'manage_options' ) && is_admin_bar_showing();
	}

	/** @return bool */
	private function has_plugin_update() {
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) || ! isset( $updates->response ) ) {
			return false;
		}
		return isset( $updates->response[ BLOCKS_PLUGIN_BASENAME ] );
	}

	/** @return string */
	private function get_update_url() {
		return admin_url( 'plugins.php?plugin_status=upgrade' );
	}

	/** @return string */
	private function get_settings_url() {
		return admin_url( 'admin.php?page=blocks-settings' );
	}

	/** @return string */
	private function get_all_blocks_url() {
		return admin_url( 'admin.php?page=block' );
	}

	/**
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_menu( WP_Admin_Bar $wp_admin_bar ) {
		if ( ! $this->can_show_menu() ) {
			return;
		}

		$this->add_root_menu( $wp_admin_bar );
		$this->add_submenu_items( $wp_admin_bar );
	}

	/**
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	private function add_root_menu( WP_Admin_Bar $wp_admin_bar ) {
		$badge_count = $this->has_plugin_update() ? 1 : 0;

		$title  = '<div id="blocks-ab-icon" class="ab-item blocks-logo svg">';
		$title .= '<span class="screen-reader-text">' . esc_html__( 'Blocks', 'blocks' ) . '</span>';
		$title .= '</div>';

		if ( $badge_count > 0 ) {
			$title .= $this->get_notification_counter( $badge_count );
		}

		$wp_admin_bar->add_menu(
			array(
				'id'    => self::MENU_ID,
				'title' => $title,
				'href'  => false,
			)
		);
	}

	/**
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	private function add_submenu_items( WP_Admin_Bar $wp_admin_bar ) {
		if ( $this->has_plugin_update() ) {
			$wp_admin_bar->add_menu(
				array(
					'parent' => self::MENU_ID,
					'id'     => 'blocks-update',
					'title'  => esc_html__( 'Update Available', 'blocks' ) . ' ' . $this->get_notification_counter( 1 ),
					'href'   => $this->get_update_url(),
					'meta'   => array(
						'title' => esc_attr__( 'Update strongly recommended', 'blocks' ),
					),
				)
			);
		}

		$this->add_blocks_submenu( $wp_admin_bar );

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-add-new',
				'title'  => esc_html__( 'Add Block', 'blocks' ),
				'href'   => admin_url( 'admin.php?page=block-new' ),
			)
		);

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-settings',
				'title'  => esc_html__( 'Settings', 'blocks' ),
				'href'   => $this->get_settings_url(),
			)
		);

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-docs',
				'title'  => esc_html__( 'Documentation', 'blocks' ),
				'href'   => 'https://renzojohnson.com/contributions/blocks?utm_source=plugin&utm_medium=adminbar&utm_campaign=docs',
				'meta'   => array(
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				),
			)
		);

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-support',
				'title'  => esc_html__( 'Support', 'blocks' ),
				'href'   => self::to_string( apply_filters( 'blocks_admin_bar_support_url', 'https://wordpress.org/support/plugin/blocks' ) ),
				'meta'   => array(
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				),
			)
		);

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-reviews',
				'title'  => esc_html__( 'Reviews', 'blocks' ),
				'href'   => 'https://wordpress.org/support/plugin/blocks/reviews#new-post',
				'meta'   => array(
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				),
			)
		);
	}

	/**
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	private function add_blocks_submenu( WP_Admin_Bar $wp_admin_bar ) {
		$blocks = get_posts(
			array(
				'post_type'      => 'wpcmsb_cms_block',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		if ( empty( $blocks ) ) {
			return;
		}

		$wp_admin_bar->add_menu(
			array(
				'parent' => self::MENU_ID,
				'id'     => 'blocks-list-header',
				'title'  => esc_html__( 'Your Blocks', 'blocks' ),
				'href'   => $this->get_all_blocks_url(),
			)
		);

		foreach ( $blocks as $block ) {
			$block_url = admin_url(
				sprintf(
					'admin.php?page=block&post=%d&action=edit',
					$block->ID
				)
			);

			$status_badge = $this->get_block_status( $block );

			$wp_admin_bar->add_menu(
				array(
					'parent' => self::MENU_ID,
					'id'     => 'blocks-item-' . $block->ID,
					'title'  => '&nbsp;&nbsp;' . esc_html( $block->post_title ) . $status_badge,
					'href'   => $block_url,
					'meta'   => array(
						'class' => 'blocks-block-item',
					),
				)
			);
		}
	}

	/**
	 * @param WP_Post $block Block post object.
	 * @return string HTML badge markup.
	 */
	private function get_block_status( WP_Post $block ) {
		$is_popup  = '1' === get_post_meta( $block->ID, '_blocks_popup_enabled', true );
		$is_banner = '1' === get_post_meta( $block->ID, '_blocks_banner_enabled', true );

		if ( $is_popup ) {
			return '<span class="blocks-status blocks-status-popup" title="' . esc_attr__( 'Popup block', 'blocks' ) . '">' . esc_html__( 'Popup', 'blocks' ) . '</span>';
		}

		if ( $is_banner ) {
			return '<span class="blocks-status blocks-status-banner" title="' . esc_attr__( 'Banner block', 'blocks' ) . '">' . esc_html__( 'Banner', 'blocks' ) . '</span>';
		}

		return '<span class="blocks-status blocks-status-block" title="' . esc_attr__( 'Content block', 'blocks' ) . '">' . esc_html__( 'Block', 'blocks' ) . '</span>';
	}

	/**
	 * @param int $count Number of notifications.
	 * @return string HTML badge markup.
	 */
	private function get_notification_counter( int $count ) {
		if ( $count < 1 ) {
			return '';
		}

		$screen_reader_text = sprintf(
			/* translators: %s: number of notifications */
			_n( '%s notification', '%s notifications', $count, 'blocks' ),
			number_format_i18n( $count )
		);

		return sprintf(
			'<div class="wp-core-ui wp-ui-notification blocks-issue-counter"><span aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></div>',
			$count,
			esc_html( $screen_reader_text )
		);
	}

	/** @return void */
	public function enqueue_assets() {
		if ( ! $this->can_show_menu() ) {
			return;
		}

		$css = $this->get_inline_css();
		wp_add_inline_style( 'admin-bar', $css );
	}

	/** @return string CSS rules. */
	private function get_inline_css() {
		$icon_base64 = $this->get_icon_base64();

		return '
			#wpadminbar .blocks-logo.svg {
				background-image: url("data:image/svg+xml;base64,' . $icon_base64 . '");
				background-position: center;
				background-repeat: no-repeat;
				background-size: 20px;
				float: left;
				height: 30px;
				width: 26px;
				margin-top: 2px;
			}
			#wpadminbar #wp-admin-bar-blocks-menu .blocks-block-item .ab-item {
				background-color: rgba(255,255,255,0.04) !important;
				padding-left: 20px !important;
				display: flex;
				justify-content: space-between;
				align-items: center;
			}
			#wpadminbar #wp-admin-bar-blocks-menu .blocks-block-item .ab-item:hover {
				background-color: rgba(255,255,255,0.1) !important;
			}
			#wpadminbar .blocks-status {
				font-size: 10px;
				font-weight: 600;
				text-transform: uppercase;
				letter-spacing: 0.5px;
				margin-left: 15px;
				flex-shrink: 0;
			}
			#wpadminbar .blocks-status-popup {
				color: #d63638;
			}
			#wpadminbar .blocks-status-banner {
				color: #dba617;
			}
			#wpadminbar .blocks-status-block {
				color: #00ba37;
			}
			#wpadminbar .blocks-issue-counter {
				background-color: #d63638;
				border-radius: 9px;
				color: #fff;
				display: inline;
				padding: 1px 7px 1px 6px !important;
			}
			@media screen and (max-width: 782px) {
				#wpadminbar .blocks-logo.svg {
					background-position: center 8px;
					background-size: 30px;
					height: 46px;
					width: 52px;
				}
				#wpadminbar .blocks-logo + .blocks-issue-counter {
					margin-left: -5px;
					margin-right: 10px;
				}
			}
		';
	}

	/** @return string Base64 string. */
	private function get_icon_base64() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%2382878c">'
			. '<path d="M21 16.5c0 .38-.21.71-.53.88l-7.9 4.44c-.16.12-.36.18-.57.18-.21 0-.41-.06-.57-.18l-7.9-4.44A.991.991 0 0 1 3 16.5v-9c0-.38.21-.71.53-.88l7.9-4.44c.16-.12.36-.18.57-.18.21 0 .41.06.57.18l7.9 4.44c.32.17.53.5.53.88v9zM12 4.15L6.04 7.5 12 10.85l5.96-3.35L12 4.15zM5 15.91l6 3.38v-6.71L5 9.21v6.7zm14 0v-6.7l-6 3.37v6.71l6-3.38z"/>'
			. '</svg>';

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required for SVG data URI.
		return base64_encode( $svg );
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function to_string( $value ): string {
		if ( is_scalar( $value ) || ( is_object( $value ) && method_exists( $value, '__toString' ) ) ) {
			return (string) $value;
		}
		return '';
	}
}
