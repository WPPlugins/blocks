<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Geo;

\defined( 'ABSPATH' ) || exit;

final class GeoFrontendAssets {
	public const HANDLE = 'blocks-geo-init';

	public function enqueue(): void {
		if ( \wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		\wp_enqueue_script(
			self::HANDLE,
			\blocks_plugin_url( 'assets/js/geo-init.js' ),
			array(),
			BLOCKS_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		\wp_localize_script(
			self::HANDLE,
			'blocksGeoConfig',
			array(
				'initUrl'  => \rest_url( 'blocks/v1/init' ),
				'hoursUrl' => \rest_url( 'blocks/v1/hours' ),
			)
		);
	}
}
