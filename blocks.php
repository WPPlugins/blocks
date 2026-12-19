<?php
/**
Plugin Name: Blocks: Reusable Content, Shortcodes & Site Variables
Plugin URI: https://renzojohnson.com/contributions/blocks
Description: Simple and flexible content management block with a [shortcode].
Author: Renzo Johnson
Author URI: https://renzojohnson.com
Text Domain: blocks
Domain Path: /languages
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
Version: 26.12.19.11
Requires at least: 6.2
Requires PHP: 7.4
 *
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2026, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

define( 'BLOCKS_REQUIRED_PHP_VERSION', '7.4' );

if ( version_compare( PHP_VERSION, BLOCKS_REQUIRED_PHP_VERSION, '<' ) ) {
	return;
}

define( 'BLOCKS_VERSION', '26.12.19.11' );
define( 'BLOCKS_REQUIRED_WP_VERSION', '6.1' );
define( 'BLOCKS_PLUGIN', __FILE__ );
define( 'BLOCKS_PLUGIN_BASENAME', plugin_basename( BLOCKS_PLUGIN ) );
define( 'BLOCKS_PLUGIN_NAME', trim( dirname( BLOCKS_PLUGIN_BASENAME ), '/' ) );
define( 'BLOCKS_PLUGIN_DIR', untrailingslashit( dirname( BLOCKS_PLUGIN ) ) );
define( 'BLOCKS_ADMIN_READ_CAPABILITY', 'read' );
define( 'BLOCKS_ADMIN_READ_WRITE_CAPABILITY', 'edit_pages' );


require_once BLOCKS_PLUGIN_DIR . '/includes/class-blocks-autoloader.php';
Blocks_Autoloader::register();


require_once BLOCKS_PLUGIN_DIR . '/includes/functions.php';


if ( is_admin() ) {
	require_once BLOCKS_PLUGIN_DIR . '/includes/admin/blocks-admin.php';
	require_once BLOCKS_PLUGIN_DIR . '/includes/admin/blocks-admin-actions.php';
	require_once BLOCKS_PLUGIN_DIR . '/includes/admin/blocks-admin-views.php';
}


register_activation_hook( BLOCKS_PLUGIN, array( 'Blocks_Installer', 'activate' ) );
register_deactivation_hook( BLOCKS_PLUGIN, array( 'Blocks_Installer', 'deactivate' ) );


require_once BLOCKS_PLUGIN_DIR . '/includes/bootstrap.php';
