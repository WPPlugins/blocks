<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Specials;

\defined( 'ABSPATH' ) || exit;

final class SpecialsCacheScheduler {
	private WpeCachePurger $cache_purger;
	public const CRON_HOOK = 'blocks_specials_cache_purge';

	private const LAST_DISCOUNT_OPTION = 'blocks_specials_last_discount';
	private const LAST_PURGE_OPTION    = 'blocks_specials_last_cache_purge';
	private const LOCK_OPTION          = 'blocks_specials_cache_purge_lock';
	private const RULES_OPTION         = 'blocks_specials_rules';
	private const LOCK_TTL             = 300;
	private const RETRY_DELAY          = 300;
	private const TRANSITION_DELAY     = 60;

	public function __construct( WpeCachePurger $cache_purger ) {
		$this->cache_purger = $cache_purger;
	}

	public function register_hooks(): void {
		\add_action( 'init', \Closure::fromCallable( array( $this, 'ensure_scheduled' ) ), 20 );
		\add_action( self::CRON_HOOK, \Closure::fromCallable( array( $this, 'handle_transition' ) ) );
		\add_action( 'updated_option', \Closure::fromCallable( array( $this, 'handle_option_update' ) ), 10, 3 );
		\add_action( 'added_option', \Closure::fromCallable( array( $this, 'handle_option_add' ) ), 10, 2 );
	}

	public function ensure_scheduled(): void {
		if ( false !== \wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}

		$this->record_current_discount();
		$this->schedule_next();
	}

	public function handle_transition(): void {
		if ( ! $this->acquire_lock() ) {
			return;
		}

		try {
			\Blocks_Specials::reset_resolution();
			$current  = \Blocks_Specials::get_current_discount( 0 );
			$previous = $this->last_discount();

			if ( null === $previous || $current === $previous ) {
				$this->store_last_discount( $current );
				$this->schedule_next();
				return;
			}

			$available = $this->cache_purger->is_available();
			$success   = ! $available || $this->cache_purger->purge();

			$this->record_purge( $previous, $current, $available, $success );

			if ( $success ) {
				$this->store_last_discount( $current );
				$this->schedule_next();
				return;
			}

			$this->schedule_at( \time() + self::RETRY_DELAY );
		} finally {
			\delete_option( self::LOCK_OPTION );
		}
	}

	/**
	 * @param mixed $old_value
	 * @param mixed $value
	 */
	public function handle_option_update( string $option, $old_value, $value ): void {
		if ( self::RULES_OPTION !== $option || $old_value === $value ) {
			return;
		}

		$this->rules_changed();
	}

	/**
	 * @param mixed $value
	 */
	public function handle_option_add( string $option, $value ): void {
		unset( $value );

		if ( self::RULES_OPTION === $option ) {
			$this->rules_changed();
		}
	}

	public function unschedule(): void {
		\wp_clear_scheduled_hook( self::CRON_HOOK );
		\delete_option( self::LOCK_OPTION );
	}

	public function next_transition( ?\DateTimeImmutable $now = null ): ?\DateTimeImmutable {
		$rules = \Blocks_Specials::get_rules();
		if ( empty( $rules['recurring'] ) && empty( $rules['overrides'] ) && empty( $rules['time_rules'] ) ) {
			return null;
		}

		$now        = $now ?? \current_datetime();
		$timezone   = $now->getTimezone();
		$start_date = $now->setTimezone( $timezone )->setTime( 0, 0 );
		$candidates = array();

		for ( $day = 0; $day <= 8; ++$day ) {
			$date         = $start_date->modify( '+' . $day . ' days' );
			$candidates[] = $date;

			foreach ( $rules['time_rules'] as $time_rule ) {
				if ( ! \is_array( $time_rule ) ) {
					continue;
				}

				foreach ( array( 'start_hour', 'end_hour' ) as $key ) {
					if ( ! isset( $time_rule[ $key ] ) ) {
						continue;
					}

					$raw_hour     = $time_rule[ $key ];
					$hour         = \max( 0, \min( 23, \is_scalar( $raw_hour ) || \is_array( $raw_hour ) ? (int) $raw_hour : 0 ) );
					$candidates[] = $date->setTime( $hour, 0 );
				}
			}
		}

		\usort( $candidates, static fn ( \DateTimeImmutable $a, \DateTimeImmutable $b ): int => $a->getTimestamp() <=> $b->getTimestamp() );

		foreach ( $candidates as $candidate ) {
			if ( $candidate > $now ) {
				return $candidate;
			}
		}

		return null;
	}

	private function rules_changed(): void {
		\Blocks_Specials::reset_resolution();
		\wp_clear_scheduled_hook( self::CRON_HOOK );
		$this->handle_transition();
	}

	private function schedule_next(): void {
		$transition = $this->next_transition();
		if ( null === $transition ) {
			return;
		}

		$this->schedule_at( $transition->getTimestamp() + self::TRANSITION_DELAY );
	}

	private function schedule_at( int $timestamp ): void {
		\wp_clear_scheduled_hook( self::CRON_HOOK );
		\wp_schedule_single_event( $timestamp, self::CRON_HOOK );
	}

	private function record_current_discount(): void {
		\Blocks_Specials::reset_resolution();
		$this->store_last_discount( \Blocks_Specials::get_current_discount( 0 ) );
	}

	private function store_last_discount( int $discount ): void {
		\update_option( self::LAST_DISCOUNT_OPTION, $discount, false );
	}

	private function last_discount(): ?int {
		$value = \get_option( self::LAST_DISCOUNT_OPTION, null );

		return \is_numeric( $value ) ? (int) $value : null;
	}

	private function acquire_lock(): bool {
		$now = \time();
		if ( \add_option( self::LOCK_OPTION, $now, '', false ) ) {
			return true;
		}

		$existing = \get_option( self::LOCK_OPTION, 0 );
		if ( ! \is_numeric( $existing ) || (int) $existing > $now - self::LOCK_TTL ) {
			return false;
		}

		\delete_option( self::LOCK_OPTION );

		return \add_option( self::LOCK_OPTION, $now, '', false );
	}

	private function record_purge( int $previous, int $current, bool $available, bool $success ): void {
		\update_option(
			self::LAST_PURGE_OPTION,
			array(
				'timestamp' => \time(),
				'previous'  => $previous,
				'current'   => $current,
				'available' => $available,
				'success'   => $success,
			),
			false
		);
	}
}
