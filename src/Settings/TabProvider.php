<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

interface TabProvider {
	public function definition(): TabDefinition;
}
