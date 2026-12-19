<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\LiveChat;

\defined( 'ABSPATH' ) || exit;

final class ProviderIdValidator {

	public static function is_valid( string $provider, string $identifier ): bool {
		if ( '' === $identifier ) {
			return false;
		}
		$matched_value = $provider;
		if ( 'olark' === $matched_value ) {
			return 1 === \preg_match( '/^\d{4}-\d{3}-\d{2}-\d{4}$/D', $identifier );
		}
		if ( 'crisp' === $matched_value ) {
			return 1 === \preg_match( '/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/Di', $identifier );
		}
		if ( 'tawk' === $matched_value ) {
			return 1 === \preg_match( '/^[a-f0-9]{24}\/[a-z0-9_-]{1,64}$/Di', $identifier );
		}
		return false;
	}
}
