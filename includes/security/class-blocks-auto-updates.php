<?php
/**
 * Aggressive auto-updates.
 *
 * Opt-in toggle that enables auto-updates for plugins, themes, and major core
 * versions, and suppresses the per-update notification email. WordPress runs
 * the auto-update cron twice daily.
 *
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin/theme/core auto-update enabler with quiet emails.
 *
 * @since 026.05.11
 */
final class Blocks_Auto_Updates {

	const OPTION_NAME = 'blocks_auto_updates_enabled';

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
	 * Register hooks. Gated on the master toggle.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		add_filter( 'auto_update_plugin',             '__return_true' );
		add_filter( 'auto_update_theme',              '__return_true' );
		add_filter( 'allow_major_auto_core_updates',  '__return_true' );
		add_filter( 'auto_core_update_send_email',    '__return_false' );
	}
}
