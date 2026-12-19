<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

final class SettingsRegistryFactory {
	public function create(): SettingsRegistry {
		return SettingsRegistry::create_default();
	}
}
