<?php
/**
 * Honeypot Spam Protection for Contact Form 7
 *
 * Auto-injects a hidden honeypot field into every CF7 form at render time.
 * No shortcodes needed — just enable the checkbox in Blocks > Honeypot.
 *
 * @package Blocks
 * @since   026.02.19
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

final class Blocks_Honeypot {

	const FIELD_CSS = 'display:none !important;visibility:hidden !important;position:absolute !important;left:-9999px !important;top:-9999px !important;height:0 !important;width:0 !important;opacity:0 !important;z-index:-1 !important;';

	const OPTION_ENABLED           = 'blocks_honeypot_enabled';
	const OPTION_FIELD_NAME        = 'blocks_honeypot_field_name';
	const OPTION_TIMECHECK_ENABLED = 'blocks_honeypot_timecheck_enabled';
	const OPTION_TIMECHECK_SECONDS = 'blocks_honeypot_timecheck_seconds';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_ENABLED ) ) {
			return;
		}

		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
			return;
		}
		add_filter( 'wpcf7_form_elements', array( $this, 'inject_honeypot' ) );
		add_filter( 'wpcf7_spam', array( $this, 'validate_submission' ), 10, 2 );
	}

	private function get_field_name(): string {
		$name = $this->settings->get_string( self::OPTION_FIELD_NAME, 'user-surname' );
		return '' !== $name ? $name : 'user-surname';
	}

	private function is_timecheck_enabled(): bool {
		return $this->settings->get_bool( self::OPTION_TIMECHECK_ENABLED );
	}

	private function get_timecheck_seconds(): int {
		return $this->settings->get_int( self::OPTION_TIMECHECK_SECONDS, 4 );
	}

	public function inject_honeypot( $html ) {
		$name      = $this->get_field_name();
		$unique_id = wp_rand( 10000, 99999 );
		$timecheck = $this->is_timecheck_enabled()
			? $this->get_timecheck_seconds()
			: 0;

		$field  = sprintf(
			'<span id="hp-wrap-%d" class="wpcf7-form-control-wrap %s-wrap" style="%s" aria-hidden="true">',
			$unique_id,
			esc_attr( $name ),
			self::FIELD_CSS
		);
		$field .= sprintf(
			'<label for="hp-input-%d" class="hp-message">%s</label>',
			$unique_id,
			esc_html__( 'Please leave this field empty.', 'blocks' )
		);
		$field .= sprintf(
			'<input id="hp-input-%d" class="wpcf7-form-control wpcf7-text" type="text" name="%s" value="" size="40" tabindex="-1" autocomplete="new-password">',
			$unique_id,
			esc_attr( $name )
		);

		if ( $timecheck > 0 ) {
			$field .= sprintf(
				'<input type="hidden" name="%s_ts" value="%d">',
				esc_attr( $name ),
				time()
			);
			$field .= sprintf(
				'<input type="hidden" name="%s_tc" value="%d">',
				esc_attr( $name ),
				$timecheck
			);
		}

		$field .= '</span>';

		$pos = strrpos( $html, '</' );
		if ( false !== $pos ) {
			$html = substr_replace( $html, $field, $pos, 0 );
		} else {
			$html .= $field;
		}

		return $html;
	}

	public function validate_submission( $spam, $submission = null ) {
		if ( $spam ) {
			return true;
		}

		$name = $this->get_field_name();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 handles nonce.
		if ( ! isset( $_POST[ $name ] ) ) {
			$this->log_spam( $submission, sprintf( "Honeypot field '%s' was missing.", $name ) );
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value = is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
		if ( '' !== $value ) {
			$this->log_spam( $submission, sprintf( "Honeypot field '%s' was filled.", $name ) );
			return true;
		}

		if ( ! $this->is_timecheck_enabled() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST[ $name . '_ts' ], $_POST[ $name . '_tc' ] ) ) {
			$this->log_spam( $submission, 'Timecheck fields missing.' );
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$timestamp = is_scalar( $_POST[ $name . '_ts' ] ) ? (int) $_POST[ $name . '_ts' ] : (int) ! empty( $_POST[ $name . '_ts' ] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$threshold = is_scalar( $_POST[ $name . '_tc' ] ) ? (int) $_POST[ $name . '_tc' ] : (int) ! empty( $_POST[ $name . '_tc' ] );

		if ( $timestamp <= 0 || $threshold <= 0 ) {
			$this->log_spam( $submission, 'Timecheck fields invalid.' );
			return true;
		}

		$elapsed = time() - $timestamp;
		if ( $elapsed < $threshold ) {
			$this->log_spam( $submission, sprintf( 'Submission too fast (%d seconds, threshold: %d).', $elapsed, $threshold ) );
			return true;
		}

		return false;
	}

	private function log_spam( $submission, $reason ) {
		if ( is_object( $submission ) && method_exists( $submission, 'add_spam_log' ) ) {
			$submission->add_spam_log(
				array(
					'agent'  => 'blocks-honeypot',
					'reason' => $reason,
				)
			);
		}
	}
}
