<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Specials;

\defined( 'ABSPATH' ) || exit;

final class WpeCachePurger {
	public function is_available(): bool {
		return \class_exists( '\\WpeCommon' )
			&& \is_callable( array( '\\WpeCommon', 'purge_memcached' ) )
			&& \is_callable( array( '\\WpeCommon', 'purge_varnish_cache' ) )
			&& null !== $this->network_purge_method();
	}

	/**
	 * @throws \RuntimeException When the contract is violated.
	 */
	public function purge(): bool {
		if ( ! $this->is_available() ) {
			return false;
		}

		try {
			\do_action( 'blocks_specials_before_cache_purge' );

			$this->invoke( 'purge_memcached' );
			$this->invoke( 'purge_varnish_cache' );
			$network_method = $this->network_purge_method();
			if ( null === $network_method ) {
				throw new \RuntimeException( 'Required WPE network cache method is unavailable.' );
			}
			$this->invoke( $network_method );

			if ( \function_exists( 'nitropack_sdk_invalidate' ) ) {
				\nitropack_sdk_invalidate( null, null, 'Blocks Specials discount transition' );
			}

			\do_action( 'blocks_specials_after_cache_purge', true );

			return true;
		} catch ( \Throwable $error ) {
			\do_action( 'blocks_specials_after_cache_purge', false );
			\error_log( 'Blocks Specials cache purge failed.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Operational failure without sensitive context.

			return false;
		}
	}

	/**
	 * @throws \RuntimeException When the contract is violated.
	 */
	private function invoke( string $method ): void {
		$callback = array( '\\WpeCommon', $method );
		if ( ! \is_callable( $callback ) ) {
			throw new \RuntimeException( 'Required WPE cache method is unavailable.' );
		}

		\call_user_func( $callback );
	}

	private function network_purge_method(): ?string {
		if ( \is_callable( array( '\\WpeCommon', 'clear_cdn_cache' ) ) ) {
			return 'clear_cdn_cache';
		}

		return \is_callable( array( '\\WpeCommon', 'clear_maxcdn_cache' ) ) ? 'clear_maxcdn_cache' : null;
	}
}
