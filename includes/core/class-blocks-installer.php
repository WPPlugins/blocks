<?php
/**
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

class Blocks_Installer {

	public static function activate() {
		( new RenzoJohnson\Blocks\Analytics\LegacyAnalyticsMigration() )->mark_fresh_install();
		( new RenzoJohnson\Blocks\LiveChat\LegacyProviderIdMigration() )->mark_fresh_install();
		self::clear_transients();
		self::add_capabilities();
		self::seed_default_options();
		RenzoJohnson\Blocks\Signls\Runtime::record_activation();
		Blocks_Post_Types::register();
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Required during plugin activation to register CPT rewrites.
		flush_rewrite_rules();
	}

	public static function deactivate() {
		RenzoJohnson\Blocks\Signls\Runtime::record_deactivation();
		RenzoJohnson\Blocks\Signls\Runtime::deactivate();
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Required during plugin deactivation to clean up rewrites.
		flush_rewrite_rules();
		self::clear_transients();
		delete_transient( 'blocks_zen_cron_cleared' );
		wp_clear_scheduled_hook( RenzoJohnson\Blocks\Specials\SpecialsCacheScheduler::CRON_HOOK );
		delete_option( 'blocks_specials_cache_purge_lock' );
	}

	/**
	 * Seed default-OFF values for every opt-in feature toggle.
	 *
	 * Uses add_option (not update_option) so reactivating Blocks does not
	 * overwrite operator choices. After activation, every option exists
	 * in wp_options, so subsequent saves from the admin UI fire
	 * update_option_{name} instead of add_option_{name} — giving every
	 * feature class a single, predictable lifecycle path.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	private static function seed_default_options() {
		$defaults = array(
			'blocks_signls_sharing_enabled' => 1,
			'blocks_custom_login'           => 0,
			'blocks_revisions_enabled'      => 0,
			'blocks_admin_footer_enabled'   => 0,
			'blocks_svg_upload_enabled'     => 0,
			'blocks_faq_enabled'            => 0,
			'blocks_feature_enabled'        => 0,
			'blocks_glossary_enabled'       => 0,
			'blocks_release_enabled'        => 0,
		);

		foreach ( $defaults as $name => $value ) {
			add_option( $name, $value );
		}
	}

	private static function add_capabilities() {
		$role = get_role( 'administrator' );

		if ( $role ) {
			$role->add_cap( 'blocks_edit_cms_blocks' );
			$role->add_cap( 'blocks_read_cms_blocks' );
			$role->add_cap( 'blocks_delete_cms_block' );
			$role->add_cap( 'blocks_edit_cms_block' );
		}
	}

	private static function clear_transients() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk transient cleanup during deactivation, caching not applicable.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options}
				WHERE option_name LIKE %s
				OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_blocks_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_blocks_' ) . '%'
			)
		);
		// phpcs:enable
	}
}
