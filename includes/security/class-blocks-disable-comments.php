<?php
/**
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2026, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

final class Blocks_Disable_Comments {

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'disable_comments_admin' ) );
		add_action( 'admin_menu', array( $this, 'remove_comments_menu' ) );
		add_action( 'init', array( $this, 'remove_comment_support' ) );
		add_action( 'wp_before_admin_bar_render', array( $this, 'remove_admin_bar_comments' ) );

		add_filter( 'comments_open', '__return_false', 20 );
		add_filter( 'pings_open', '__return_false', 20 );
		add_filter( 'comments_array', '__return_empty_array', 10 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );

		add_filter( 'rest_endpoints', array( $this, 'remove_comments_endpoint' ) );

		add_filter( 'xmlrpc_methods', array( $this, 'remove_xmlrpc_comments' ) );

		add_filter( 'comments_template', array( $this, 'empty_comments_template' ), 20 );

		add_action( 'the_posts', array( $this, 'close_comments_on_posts' ), 20 );

		add_action( 'pre_comment_on_post', array( $this, 'block_comment_post_handler' ) );

		add_filter( 'rewrite_rules_array', array( $this, 'remove_comment_rewrite_rules' ) );

		add_action( 'widgets_init', array( $this, 'remove_comment_widgets' ) );

		add_action( 'admin_init', array( $this, 'maybe_purge_comments' ) );
	}

	public function remove_comment_support() {
		$post_types = get_post_types( array( 'public' => true ), 'names' );

		foreach ( $post_types as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}

	public function disable_comments_admin() {
		$screen = get_current_screen();

		if ( $screen && 'edit-comments' === $screen->id ) {
			wp_safe_redirect( admin_url() );
			exit;
		}

		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	public function remove_comments_menu() {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	public function remove_admin_bar_comments() {
		global $wp_admin_bar;
		$wp_admin_bar->remove_menu( 'comments' );
	}

	public function remove_comments_endpoint( $endpoints ) {
		unset( $endpoints['/wp/v2/comments'] );
		unset( $endpoints['/wp/v2/comments/(?P<id>[\\d]+)'] );
		return $endpoints;
	}

	public function remove_xmlrpc_comments( $methods ) {
		unset( $methods['wp.newComment'] );
		unset( $methods['wp.getCommentCount'] );
		unset( $methods['wp.getComment'] );
		unset( $methods['wp.getComments'] );
		unset( $methods['wp.deleteComment'] );
		unset( $methods['wp.editComment'] );
		return $methods;
	}

	public function empty_comments_template() {
		return BLOCKS_PLUGIN_DIR . '/includes/views/empty.php';
	}

	public function close_comments_on_posts( $posts ) {
		foreach ( $posts as $post ) {
			$post->comment_status = 'closed';
			$post->ping_status    = 'closed';
		}
		return $posts;
	}

	public function block_comment_post_handler() {
		wp_die(
			'Comments are disabled.',
			'Comments Disabled',
			array( 'response' => 403 )
		);
	}

	public function remove_comment_rewrite_rules( $rules ) {
		foreach ( $rules as $regex => $query ) {
			if ( false !== strpos( $regex, 'comment' ) || false !== strpos( $query, 'comment' ) ) {
				unset( $rules[ $regex ] );
			}
		}
		return $rules;
	}

	public function remove_comment_widgets() {
		unregister_widget( 'WP_Widget_Recent_Comments' );
	}

	public function maybe_purge_comments() {
		$option_key = 'blocks_comments_purged';

		if ( '' !== $this->settings->get_string( $option_key ) ) {
			return;
		}

		// Only purge if explicitly enabled in Blocks settings.
		if ( ! $this->settings->get_bool( 'blocks_disable_comments_purge' ) ) {
			return;
		}

		// Require administrator capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk purge has no WP API equivalent; runs once behind capability check.
		$wpdb->query( "TRUNCATE TABLE {$wpdb->commentmeta}" );
		$wpdb->query( "TRUNCATE TABLE {$wpdb->comments}" );
		$wpdb->query( "UPDATE {$wpdb->posts} SET comment_status = 'closed', ping_status = 'closed', comment_count = 0" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		update_option( $option_key, gmdate( 'Y-m-d H:i:s' ), false );
	}
}
