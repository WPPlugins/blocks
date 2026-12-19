<?php
/**
 * Revisions control.
 *
 * Disables new post revisions and purges revisions older than one week.
 * Opt-in via `blocks_revisions_enabled`.
 *
 * Purges run in bounded batches and schedule a continuation when work remains.
 * The deprecated `zen_purge_old_revisions` event is removed once when Blocks
 * owns the schedule.
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Revisions disable + bounded weekly purge.
 *
 * @since 026.05.01
 */
final class Blocks_Revisions {

	const CRON_HOOK     = 'blocks_purge_old_revisions';
	const ZEN_CRON_HOOK = 'zen_purge_old_revisions';
	const OPTION_NAME   = 'blocks_revisions_enabled';

	private const ZEN_CLEAR_TRANSIENT = 'blocks_zen_cron_cleared';
	private const PURGE_BATCH_SIZE    = 500;
	private const MAX_BATCHES         = 20;

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * Lifecycle hooks (add_option/update_option) register UNCONDITIONALLY so
	 * the very first toggle from default-OFF is captured. Cron + filter
	 * registration are gated on the option being currently ON.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		Blocks_Lifecycle::register_for( self::OPTION_NAME, array( $this, 'on_change' ) );

		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		add_filter( 'wp_revisions_to_keep', '__return_zero' );
		add_action( 'init',          array( $this, 'maybe_unschedule_zen_cron' ), 1 );
		add_action( 'init',          array( $this, 'schedule_cron' ) );
		add_action( self::CRON_HOOK, array( $this, 'purge_old_revisions' ) );
	}

	/**
	 * Lifecycle handler — schedules or unschedules cron based on transition.
	 *
	 * Called by Blocks_Lifecycle for BOTH add_option_* AND update_option_*.
	 *
	 * @since 026.05.01
	 *
	 * @param mixed $old_value Previous value (null on first add).
	 * @param mixed $new_value New value.
	 * @return void
	 */
	public function on_change( $old_value, $new_value ): void {
		unset( $old_value );

		$enabled = is_scalar( $new_value ) && (int) $new_value > 0;

		if ( $enabled ) {
			$this->schedule_cron();
			$this->maybe_unschedule_zen_cron();
			return;
		}

		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Schedule the weekly purge cron if not already scheduled.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function schedule_cron(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'weekly', self::CRON_HOOK );
		}
	}

	/** Remove the deprecated purge event once per activation lifecycle. */
	public function maybe_unschedule_zen_cron(): void {
		if ( get_transient( self::ZEN_CLEAR_TRANSIENT ) ) {
			return;
		}
		wp_clear_scheduled_hook( self::ZEN_CRON_HOOK );
		set_transient( self::ZEN_CLEAR_TRANSIENT, 1, YEAR_IN_SECONDS );
	}

	/**
	 * Delete revisions older than one week, in bounded batches.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function purge_old_revisions(): void {
		global $wpdb;

		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
		$has_more = false;

		for ( $batch = 0; $batch < self::MAX_BATCHES; $batch++ ) {
			$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_date < %s ORDER BY ID ASC LIMIT %d",
					'revision',
					$cutoff,
					self::PURGE_BATCH_SIZE
				)
			);

			if ( empty( $ids ) ) {
				$has_more = false;
				break;
			}

			$has_more     = count( $ids ) === self::PURGE_BATCH_SIZE;
			$ids          = array_map( 'absint', $ids );
			$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

			// $placeholders is built from array_fill( '%d' ) above — a controlled
			// list of %d tokens. PHPCS can't see those tokens because they live
			// inside a variable, so we disable the relevant SQL sniffs for the
			// two queries below. Each query is correctly $wpdb->prepare()'d.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($placeholders)", $ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID IN ($placeholders)", $ids ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.NotPrepared

			if ( ! $has_more ) {
				break;
			}
		}

		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'posts' );
		}

		// Continue later instead of extending the current cron request.
		if ( $has_more && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time() + ( 5 * MINUTE_IN_SECONDS ), self::CRON_HOOK );
		}
	}
}
