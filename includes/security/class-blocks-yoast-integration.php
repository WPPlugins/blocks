<?php
/**
 * Yoast SEO admin-chrome cleanups.
 *
 * Two independently-toggleable behaviors for sites running Yoast SEO:
 *   - Hide the Yoast item from the WP admin bar.
 *   - Silence four Yoast notification types (post trash, term delete,
 *     term slug change, indexables page).
 *
 * Auto-gated: hooks only attach when Yoast is detected (class_exists check).
 * Neither toggle affects Yoast's actual SEO output — Article schema, OG tags,
 * sitemaps, indexables all continue to work. This is purely admin UI silencing.
 *
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Yoast admin-chrome silencer.
 *
 * @since 026.05.11
 */
final class Blocks_Yoast_Integration {

	const OPTION_HIDE_ADMIN_BAR     = 'blocks_yoast_hide_admin_bar';
	const OPTION_DISABLE_NOTIFY     = 'blocks_yoast_disable_notifications';

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * Constructor.
	 *
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks if at least one toggle is on. Yoast presence checked
	 * lazily inside callbacks — Yoast loads later than us.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		$hide_bar     = $this->settings->get_bool( self::OPTION_HIDE_ADMIN_BAR );
		$silence_note = $this->settings->get_bool( self::OPTION_DISABLE_NOTIFY );

		if ( ! $hide_bar && ! $silence_note ) {
			return;
		}

		add_action(
			'plugins_loaded',
			function () use ( $hide_bar, $silence_note ): void {
				if ( ! $this->yoast_active() ) {
					return;
				}
				if ( $hide_bar ) {
					add_action( 'wp_before_admin_bar_render', array( $this, 'remove_admin_bar_item' ), 999 );
				}
				if ( $silence_note ) {
					add_filter( 'wpseo_enable_notification_indexables_page_type', '__return_false' );
					add_filter( 'wpseo_enable_notification_post_trash',           '__return_false' );
					add_filter( 'wpseo_enable_notification_term_delete',          '__return_false' );
					add_filter( 'wpseo_enable_notification_term_slug_change',     '__return_false' );
				}
			},
			20
		);
	}

	/**
	 * Strip the `wpseo-menu` node from the admin bar.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function remove_admin_bar_item(): void {
		global $wp_admin_bar;
		if ( ! $wp_admin_bar instanceof WP_Admin_Bar ) {
			return;
		}
		$wp_admin_bar->remove_menu( 'wpseo-menu' );
	}

	/**
	 * Detect Yoast SEO presence (free or premium).
	 *
	 * @since 026.05.11
	 * @return bool
	 */
	private function yoast_active(): bool {
		return class_exists( 'WPSEO_Options' ) || defined( 'WPSEO_VERSION' );
	}
}
