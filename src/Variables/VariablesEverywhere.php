<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Variables;

\defined( 'ABSPATH' ) || exit;

final class VariablesEverywhere {

	private VariableResolver $resolver;
	private \Blocks_Settings_Repository $settings;
	public const OPTION_NAME = 'blocks_variables_everywhere';

	private bool $buffer_started = false;

	public function __construct( VariableResolver $resolver, \Blocks_Settings_Repository $settings ) {
		$this->resolver = $resolver;
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		\add_filter( 'the_content', \Closure::fromCallable( array( $this, 'filter_content' ) ), 12 );
		\add_filter( 'widget_text', \Closure::fromCallable( array( $this, 'filter_content' ) ), 12 );
		\add_filter( 'widget_block_content', \Closure::fromCallable( array( $this, 'filter_content' ) ), 12 );
		\add_filter( 'bricks/frontend/render_data', \Closure::fromCallable( array( $this, 'filter_content' ) ), 12 );
		\add_filter( 'breakdance_singular_content', \Closure::fromCallable( array( $this, 'filter_content' ) ), 12 );
		\add_action( 'template_redirect', \Closure::fromCallable( array( $this, 'start_output_pass' ) ), 2 );
	}

	public function enabled(): bool {
		return $this->settings->get_bool( self::OPTION_NAME );
	}

	/**
	 * @param mixed $content
	 * @return mixed
	 */
	public function filter_content( $content ) {
		if ( ! \is_string( $content ) || '' === $content || ! $this->enabled() ) {
			return $content;
		}

		return $this->resolver->replace_html( $content );
	}

	public function start_output_pass(): void {
		if ( ! $this->should_start_output_pass() ) {
			return;
		}

		$this->buffer_started = true;
		\ob_start( \Closure::fromCallable( array( $this, 'filter_output' ) ) );
	}

	public function filter_output( string $html ): string {
		foreach ( \headers_list() as $header ) {
			if ( 0 !== \stripos( $header, 'Content-Type:' ) ) {
				continue;
			}

			if ( false === \stripos( $header, 'text/html' ) && false === \stripos( $header, 'application/xhtml+xml' ) ) {
				return $html;
			}
		}

		return $this->resolver->replace_html( $html );
	}

	private function should_start_output_pass(): bool {
		if ( $this->buffer_started || ! $this->enabled() ) {
			return false;
		}

		if (
			\is_admin()
			|| \is_feed()
			|| \is_robots()
			|| \is_trackback()
			|| \wp_doing_ajax()
			|| ( \defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( \defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
		) {
			return false;
		}

		$status = \http_response_code();

		if ( \is_int( $status ) && ( 204 === $status || 304 === $status ) ) {
			return false;
		}

		return (bool) \apply_filters( 'blocks_variables_output_buffer_enabled', true );
	}
}
