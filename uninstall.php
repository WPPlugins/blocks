<?php

declare(strict_types=1);

/**
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2026, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function blocks_uninstall(): void {
	if ( ! defined( 'BLOCKS_PLUGIN_DIR' ) ) {
		define( 'BLOCKS_PLUGIN_DIR', untrailingslashit( __DIR__ ) );
	}
	if ( ! defined( 'BLOCKS_PLUGIN' ) ) {
		define( 'BLOCKS_PLUGIN', BLOCKS_PLUGIN_DIR . '/blocks.php' );
	}
	require_once BLOCKS_PLUGIN_DIR . '/includes/class-blocks-autoloader.php';
	Blocks_Autoloader::register();
	RenzoJohnson\Blocks\Signls\Runtime::uninstall();
	RenzoJohnson\Blocks\Assets\JavaScriptAssetOptimizer::uninstall();

	delete_option( 'blocks' );
	delete_option( 'blocks_ga4_mp_api_secret' );
	delete_option( 'blocks_perf_minify_js' );
	delete_option( 'blocks_perf_minify_js_handles' );
	delete_option( 'blocks_variables' );
	delete_option( 'blocks_variables_everywhere' );

	$posts = get_posts(
		array(
			'numberposts' => -1,
			'post_type'   => 'wpcmsb_cms_block',
			'post_status' => 'any',
		)
	);

	foreach ( $posts as $post ) {
		wp_delete_post( $post->ID, true );
	}
}

blocks_uninstall();
