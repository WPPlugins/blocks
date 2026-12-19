<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\LiveChat;

\defined( 'ABSPATH' ) || exit;

final class LegacyProviderIdMigration {

	private const MIGRATION_OPTION = 'blocks_livechat_provider_ids_migrated';

	/** @var array<string, string> Account IDs retained for legacy-option migration. */
	private const LEGACY_IDS = array(
		'olark' => '6608-403-10-3768',
		'crisp' => '26b7387f-4911-4a4a-b1c3-fda5793b973b',
		'tawk'  => '68ff949c6b37cd19503f214e/1j8j5p13g',
	);

	public function migrate(): void {
		if ( false !== \get_option( self::MIGRATION_OPTION, false ) ) {
			return;
		}

		if ( $this->has_legacy_configuration() ) {
			foreach ( self::LEGACY_IDS as $provider => $identifier ) {
				\add_option( 'blocks_livechat_' . $provider . '_id', $identifier, '', false );
			}
		}

		\add_option( self::MIGRATION_OPTION, 1, '', false );
	}

	public function mark_fresh_install(): void {
		if ( ! $this->has_legacy_configuration() ) {
			\add_option( self::MIGRATION_OPTION, 1, '', false );
			return;
		}

		$this->migrate();
	}

	private function has_legacy_configuration(): bool {
		foreach ( array( 'enabled', 'olark', 'crisp', 'tawk' ) as $option_suffix ) {
			if ( false !== \get_option( 'blocks_livechat_' . $option_suffix, false ) ) {
				return true;
			}
		}

		return false;
	}
}
