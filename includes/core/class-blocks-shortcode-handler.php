<?php

declare(strict_types=1);

/**
 * Shortcode rendering for [block] shortcode.
 *
 * @package Blocks
 * @since   026.02.22
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles [block] shortcode parsing, rendering, and cache.
 *
 * @since 026.02.22
 */
final class Blocks_Shortcode_Handler {

	private RenzoJohnson\Blocks\Variables\VariableResolver $variables;
 /**
	 * @param RenzoJohnson\Blocks\Variables\VariableResolver $variables Variable resolver.
	 */
	public function __construct(RenzoJohnson\Blocks\Variables\VariableResolver $variables)
 {
     $this->variables = $variables;
 }

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_shortcode( 'block', \Closure::fromCallable(array($this, 'handle')) );
		add_action( 'blocks_after_save', \Closure::fromCallable(array($this, 'clear_render_cache')) );
		add_action( 'save_post_' . Blocks::POST_TYPE, array( $this, 'clear_post_cache' ) );
		add_action( 'before_delete_post', array( $this, 'clear_post_cache' ) );
	}

	/**
  * Handle [block] shortcode.
  *
  * @param array       $atts    Shortcode attributes.
  * @param string|null $content Enclosed content.
  * @param string      $code    Shortcode tag.
  * @return string Rendered block HTML.
  */
 public function handle( $atts, $content = null, string $code = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP shortcode callback signature requires $content and $code.
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'title' => '',
			),
			$atts,
			'block'
		);

		$block = null;

		if ( $atts['id'] ) {
			$block = blocks( absint( $atts['id'] ) );
		} elseif ( $atts['title'] ) {
			$block = blocks_get_by_title( sanitize_text_field( $atts['title'] ) );
		}

		if ( ! $block ) {
			return '';
		}

		return $this->render( $block );
	}

	/**
	 * Render a block with visibility checks and caching.
	 *
	 * @param Blocks $block Block instance.
	 * @return string Rendered HTML.
	 */
	public function render( Blocks $block ): string {
		$block_id   = $block->id();
		if ( 'publish' !== get_post_status( $block_id ) ) {
			return '';
		}
		$visibility = $block->prop( 'visibility' ) ?: 'all';

		if ( 'logged_in' === $visibility && ! is_user_logged_in() ) {
			return '';
		}

		if ( 'logged_out' === $visibility && is_user_logged_in() ) {
			return '';
		}

		if ( 'admin' === $visibility && ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		$user_state = is_user_logged_in() ? 'logged_in' : 'logged_out';
		$cache_key  = 'blocks_render_' . $block_id . '_' . $user_state;

		// The transient holds the pre-token render; variables resolve on every
		// return so a variable edit takes effect without a cache flush.
		$cached = get_transient( $cache_key );
		if ( is_string( $cached ) ) {
			return $this->variables->replace_html( $cached );
		}

		$content = $block->prop( 'form' );
		$content = do_shortcode( $content );

		$wrap       = $block->prop( 'wsbenvolver' );
		$wrap_tag   = (int) $block->prop( 'wsbtipoenvol' );
		$wrap_class = $block->prop( 'wsbclaseenvol' );
		$autop      = $block->prop( 'wsbautop' );

		if ( $autop ) {
			$content = wpautop( $content );
		}

		if ( $wrap ) {
			$tag = 'div';

			if ( 2 === $wrap_tag ) {
				$tag = 'p';
			} elseif ( 3 === $wrap_tag ) {
				$tag = 'span';
			}

			$class_attr = $wrap_class ? ' class="' . esc_attr( $wrap_class ) . '"' : '';
			$content    = "<{$tag}{$class_attr}>{$content}</{$tag}>";
		}

		set_transient( $cache_key, $content, HOUR_IN_SECONDS );

		return $this->variables->replace_html( $content );
	}

	/**
	 * Clear render cache for a block.
	 *
	 * @param Blocks $block Block instance.
	 * @return void
	 */
	public function clear_render_cache( Blocks $block ): void {
		$this->clear_post_cache( (int) $block->id() );
	}

	public function clear_post_cache( int $block_id ): void {
		delete_transient( 'blocks_render_' . $block_id . '_logged_in' );
		delete_transient( 'blocks_render_' . $block_id . '_logged_out' );
	}
}
