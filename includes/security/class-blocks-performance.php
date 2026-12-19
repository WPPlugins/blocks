<?php
/**
 * Performance Optimizations
 *
 * - Disable Gutenberg block editor
 * - Remove global styles and SVGs
 * - Dequeue/deregister unnecessary assets on front page
 * - Remove jQuery Migrate
 * - Remove WP Emoji
 * - Remove Stripe checkout CSS on homepage
 * - Dequeue Image Auto Sizes CSS
 * - Dequeue WooCommerce inline CSS on homepage
 * - Remove WooCommerce gallery noscript and no-js artifacts on homepage
 * - Disable WordPress speculation rules
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Performance optimization handler
 */
final class Blocks_Performance {

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		if ( $this->settings->get_bool( 'blocks_perf_disable_gutenberg' ) ) {
			add_filter( 'use_block_editor_for_post_type', '__return_false', 10 );
		}

		if ( $this->settings->get_bool( 'blocks_perf_remove_global_styles' ) ) {
			add_action( 'init', array( $this, 'remove_global_styles' ), 10 );
		}

		if ( $this->settings->get_bool( 'blocks_perf_remove_jquery_migrate' ) ) {
			add_action( 'wp_default_scripts', array( $this, 'remove_jquery_migrate' ) );
		}

		if ( $this->settings->get_bool( 'blocks_perf_disable_emoji' ) ) {
			add_action( 'init', array( $this, 'disable_emoji' ) );
		}

		if ( $this->settings->get_bool( 'blocks_perf_disable_speculation_rules' ) ) {
			add_filter( 'wp_speculation_rules_configuration', '__return_null' );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_img_auto_sizes' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_img_auto_sizes' ), 10000 );
		}

		if (
			$this->settings->get_bool( 'blocks_perf_dequeue_block_css' ) ||
			$this->settings->get_bool( 'blocks_perf_dequeue_woo_css' ) ||
			$this->settings->get_bool( 'blocks_perf_dequeue_woo_block_css' ) ||
			$this->settings->get_bool( 'blocks_perf_dequeue_stripe_css' ) ||
			$this->settings->get_bool( 'blocks_perf_dequeue_classic_theme_styles' ) ||
			$this->settings->get_bool( 'blocks_perf_dequeue_woo_inline_css' )
		) {

			add_action( 'wp_head', array( $this, 'deregister_front_page_assets' ), 0 );
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_front_page_assets' ), 10000 );
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_theme_fonts' ), 999 );

			add_filter( 'style_loader_tag', array( $this, 'block_late_styles' ), 10, 2 );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_cart_fragments' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_cart_fragments' ), 11 );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_woo_noscript' ) ) {
			add_action( 'template_redirect', array( $this, 'remove_woo_noscript' ) );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_apfs' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_apfs_assets' ), 10000 );
		}
	}


	public function remove_global_styles(): void {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		remove_filter( 'render_block', 'wp_render_duotone_support' );
		remove_filter( 'render_block', 'wp_restore_group_inner_container' );
		remove_filter( 'render_block', 'wp_render_layout_support_flag' );
	}


	public function disable_emoji(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		add_filter(
			'tiny_mce_plugins',
			static function ( $plugins ) {
				$kept = array();
				if ( is_array( $plugins ) ) {
					foreach ( $plugins as $key => $plugin ) {
						if ( 'wpemoji' !== $plugin ) {
							$kept[ $key ] = $plugin;
						}
					}
				}
				return $kept;
			}
		);

		add_filter(
			'wp_resource_hints',
			static function ( $urls, $relation_type ) {
				if ( 'dns-prefetch' === $relation_type ) {
					$urls = array_filter(
						$urls,
						static function ( $url ) {
							$url_str = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;
					// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- This removes WordPress's emoji CDN hint; it does not load remote content.
							return false === strpos( $url_str, 'https://s.w.org/images/core/emoji' );
						}
					);
				}
				return $urls;
			},
			10,
			2
		);
	}


	public function deregister_front_page_assets(): void {
		if ( ! is_front_page() ) {
			return;
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_woo_block_css' ) ) {
			wp_deregister_style( 'wc-block-style' );
			wp_deregister_style( 'wc-blocks-style' );
			wp_deregister_style( 'wc-blocks-vendors-style' );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_stripe_css' ) ) {
			wp_deregister_style( 'wc-stripe-blocks-checkout-style' );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_classic_theme_styles' ) ) {
			wp_deregister_style( 'classic-theme-styles' );
		}
	}

	/**
	 * @param string $tag    The link tag HTML.
	 * @param string $handle The stylesheet handle.
	 * @return string
	 */
	public function block_late_styles( string $tag, string $handle ): string {
		if ( ! is_front_page() ) {
			return $tag;
		}

		$blocked = array();

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_stripe_css' ) ) {
			$blocked[] = 'wc-stripe-blocks-checkout-style';
		}

		if ( in_array( $handle, $blocked, true ) ) {
			return '';
		}

		return $tag;
	}


	public function dequeue_front_page_assets(): void {
		if ( ! is_front_page() ) {
			return;
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_block_css' ) ) {
			wp_dequeue_style( 'contact-form-7' );
			wp_dequeue_script( 'contact-form-7' );
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_script( 'wp-block-library' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'global-styles-inline' );
			wp_dequeue_style( 'storefront-gutenberg-blocks' );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_woo_css' ) ) {
			wp_dequeue_style( 'woocommerce-layout' );
			wp_dequeue_style( 'woocommerce-smallscreen' );
			wp_dequeue_style( 'woocommerce-general' );
		}

		if ( $this->settings->get_bool( 'blocks_perf_dequeue_woo_inline_css' ) ) {
			wp_dequeue_style( 'woocommerce-inline' );
		}
	}


	public function dequeue_theme_fonts(): void {
		wp_dequeue_style( 'storefront-fonts' );
	}


	public function dequeue_cart_fragments(): void {
		if ( is_front_page() ) {
			wp_dequeue_script( 'wc-cart-fragments' );
		}
	}


	public function dequeue_apfs_assets(): void {
		if ( ! function_exists( 'is_product' ) ) {
			return;
		}
		if ( is_product() || is_cart() || is_checkout() ) {
			return;
		}
		wp_dequeue_script( 'wcsatt-frontend' );
		wp_deregister_script( 'wcsatt-frontend' );
		wp_dequeue_style( 'wcsatt-css' );
		wp_deregister_style( 'wcsatt-css' );
	}

	/** @param WP_Scripts $scripts WordPress scripts registry. */
	public function remove_jquery_migrate( WP_Scripts $scripts ): void {
		if ( is_admin() ) {
			return;
		}

		if ( ! empty( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff(
				$scripts->registered['jquery']->deps,
				array( 'jquery-migrate' )
			);
		}
	}


	public function dequeue_img_auto_sizes(): void {
		wp_dequeue_style( 'wp-img-auto-sizes-contain' );
	}


	public function remove_woo_noscript(): void {
		if ( ! is_front_page() ) {
			return;
		}

		remove_action( 'wp_head', 'wc_gallery_noscript' );

		add_filter( 'body_class', array( $this, 'filter_woo_body_class' ), 999 );
	}

	/**
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public function filter_woo_body_class( array $classes ): array {
		remove_action( 'wp_footer', 'wc_no_js' );
		return array_diff( $classes, array( 'woocommerce-no-js' ) );
	}
}
