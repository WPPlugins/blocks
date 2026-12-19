<?php
/**
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'blocks_admin_menu', 8 );

function blocks_admin_menu() {
	add_menu_page(
		__( 'Block', 'blocks' ),
		__( 'Blocks', 'blocks' ),
		'blocks_read_cms_blocks',
		'block',
		'blocks_admin_management_page',
		'dashicons-screenoptions'
	);

	$edit = add_submenu_page(
		'block',
		__( 'Edit Block', 'blocks' ),
		__( 'All Blocks', 'blocks' ),
		'blocks_read_cms_blocks',
		'block',
		'blocks_admin_management_page'
	);
	add_action( 'load-' . $edit, 'blocks_load_admin' );

	$addnew = add_submenu_page(
		'block',
		__( 'Add New Block', 'blocks' ),
		__( 'Add New Block', 'blocks' ),
		'blocks_edit_cms_blocks',
		'block-new',
		'blocks_admin_add_new_page'
	);
	add_action( 'load-' . $addnew, 'blocks_load_admin' );

	add_submenu_page(
		'block',
		__( 'Categories', 'blocks' ),
		__( 'Categories', 'blocks' ),
		'manage_categories',
		'edit-tags.php?taxonomy=blocks_category&post_type=wpcmsb_cms_block'
	);

	add_submenu_page(
		'block',
		__( 'Tags', 'blocks' ),
		__( 'Tags', 'blocks' ),
		'manage_categories',
		'edit-tags.php?taxonomy=blocks_tag&post_type=wpcmsb_cms_block'
	);
}

add_filter( 'parent_file', 'blocks_pin_taxonomy_parent_file' );
add_filter( 'submenu_file', 'blocks_pin_taxonomy_submenu_file', 10, 2 );

function blocks_pin_taxonomy_parent_file( $parent_file ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && in_array( $screen->taxonomy, array( 'blocks_category', 'blocks_tag' ), true ) ) {
		return 'block';
	}
	return $parent_file;
}

function blocks_pin_taxonomy_submenu_file( $submenu_file, $parent_file ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && in_array( $screen->taxonomy, array( 'blocks_category', 'blocks_tag' ), true ) ) {
		return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=wpcmsb_cms_block';
	}
	return $submenu_file;
}

add_action( 'admin_menu', 'blocks_admin_menu_update_badge', 999 );

function blocks_admin_menu_update_badge() {
	global $menu, $submenu;

	if ( ! blocks_get_update_count() ) {
		return;
	}

	$update_badge = ' <span class="awaiting-mod count-1"><span class="pending-count">1</span></span>';

	foreach ( $menu as $key => $item ) {
		if ( isset( $item[2] ) && 'block' === $item[2] ) {
			$menu[ $key ][0] .= $update_badge; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Admin menu badge requires direct $menu mutation.
			break;
		}
	}

	if ( isset( $submenu['block'] ) && current_user_can( 'update_plugins' ) ) {

		$update_item = array(
			__( 'Update Available', 'blocks' ) . $update_badge,
			'update_plugins',
			'plugins.php?plugin_status=upgrade',
			__( 'Update Available', 'blocks' ),
		);

		array_splice( $submenu['block'], 1, 0, array( $update_item ) );
	}
}

add_filter( 'set-screen-option', 'blocks_set_screen_options', 10, 3 );

function blocks_set_screen_options( $result, $option, $value ) {
	if ( 'blocks_per_page' === $option ) {
		return $value;
	}
	return $result;
}

function blocks_setup_screen_options() {
	global $plugin_page;

	if ( 'block' !== $plugin_page ) {
		return;
	}

	$current_screen = get_current_screen();

	if ( ! $current_screen ) {
		return;
	}

	if ( ! class_exists( 'Blocks_List_Table' ) ) {
		require_once BLOCKS_PLUGIN_DIR . '/includes/core/class-blocks-list-table.php';
	}

	add_filter(
		'manage_' . $current_screen->id . '_columns',
		array( 'Blocks_List_Table', 'define_columns' )
	);

	add_screen_option(
		'per_page',
		array(
			'label'   => __( 'Block', 'blocks' ),
			'default' => 20,
			'option'  => 'blocks_per_page',
		)
	);
}

function blocks_load_admin() {
	$action = blocks_current_action();

	if ( 'save' === $action ) {
		blocks_handle_save_action();
		return;
	}

	if ( 'copy' === $action ) {
		blocks_handle_copy_action();
		return;
	}

	if ( 'delete' === $action ) {
		blocks_handle_delete_action();
		return;
	}
	if ( 'restore' === $action ) {
		blocks_handle_restore_action();
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display check, no data modification.
	if ( ! empty( $_GET['post'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = absint( is_scalar( $_GET['post'] ) || is_array( $_GET['post'] ) ? $_GET['post'] : 0 );

		if ( ! current_user_can( 'blocks_read_cms_blocks' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'blocks' ) );
		}

		Blocks::get_instance( $post_id );
	}

	blocks_setup_screen_options();
}

add_action( 'admin_enqueue_scripts', 'blocks_admin_enqueue_scripts' );

function blocks_admin_enqueue_scripts( $hook_suffix ) {
	if ( 'blocks_page_blocks-specials' === $hook_suffix ) {
		wp_enqueue_style(
			'blocks-specials',
			blocks_plugin_url( 'assets/css/specials.css' ),
			array(),
			BLOCKS_VERSION,
			'all'
		);

		wp_enqueue_script(
			'blocks-specials',
			blocks_plugin_url( 'assets/js/specials.js' ),
			array(),
			BLOCKS_VERSION,
			true
		);

		return;
	}

	if ( ! in_array( $hook_suffix, array( 'toplevel_page_block', 'blocks_page_block-new' ), true ) ) {
		return;
	}

	wp_enqueue_style(
		'blocks-admin',
		blocks_plugin_url( 'assets/css/admin.css' ),
		array(),
		BLOCKS_VERSION,
		'all'
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen routing.
	$is_editor = 'blocks_page_block-new' === $hook_suffix || isset( $_GET['post'] );
	if ( $is_editor ) {
		wp_enqueue_script( 'post' );
	}

	wp_enqueue_script(
		'blocks-admin',
		blocks_plugin_url( 'assets/js/admin.js' ),
		array(),
		BLOCKS_VERSION,
		true
	);
}

add_action( 'blocks_admin_notices', 'blocks_admin_updated_message' );

function blocks_admin_updated_message() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only, shows success message after redirect.
	if ( empty( $_REQUEST['message'] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message_key = sanitize_key( is_scalar( $_REQUEST['message'] ) ? (string) $_REQUEST['message'] : '' );

	$messages = array(
		'created' => __( 'Block created.', 'blocks' ),
		'saved'   => __( 'Block saved.', 'blocks' ),
		'deleted' => __( 'Block moved to Trash.', 'blocks' ),
		'restored' => __( 'Block restored.', 'blocks' ),
	);

	$message = $messages[ $message_key ] ?? '';

	if ( $message ) {
		echo '<div id="message" class="updated"><p>' . esc_html( $message ) . '</p></div>';
	}
}

add_action( 'blocks_admin_notices', 'blocks_admin_not_allowed_notice' );

function blocks_admin_not_allowed_notice() {
	$cms_block = blocks_get_current();
	if ( ! $cms_block ) {
		return;
	}

	if ( current_user_can( 'blocks_edit_cms_block', $cms_block->id() ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html( __( 'You are not allowed to edit this Block.', 'blocks' ) )
	);
}

add_filter( 'plugin_action_links', 'blocks_plugin_action_links', 10, 2 );

function blocks_plugin_action_links( $links, $file ) {
	if ( BLOCKS_PLUGIN_BASENAME !== $file ) {
		return $links;
	}

	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=blocks-settings' ) ) . '">' . esc_html( __( 'Settings', 'blocks' ) ) . '</a>';
	array_unshift( $links, $settings_link );

	return $links;
}

/** @return int 1 if update available, 0 otherwise. */
function blocks_get_update_count() {
	$update_data = get_site_transient( 'update_plugins' );

	if ( ! is_object( $update_data ) || ! isset( $update_data->response ) ) {
		return 0;
	}

	return isset( $update_data->response[ BLOCKS_PLUGIN_BASENAME ] ) ? 1 : 0;
}
