<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class Blocks_CF7_Keyword_Filter {

	const OPTION_ENABLED     = 'blocks_cf7_keyword_filter_enabled';
	const OPTION_KEYWORDS    = 'blocks_cf7_keyword_filter_keywords';
	const OPTION_ALERT_EMAIL = 'blocks_cf7_keyword_filter_alert_email';

	private Blocks_Settings_Repository $settings;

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
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}
		add_filter( 'wpcf7_skip_mail', array( $this, 'maybe_skip_mail' ), 10, 2 );
	}

	public function maybe_skip_mail( $skip, $contact_form ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- WPCF7 filter signature.
		if ( $skip ) {
			return true;
		}
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return false;
		}
		$submission = \WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return false;
		}

		$posted  = $submission->get_posted_data();
		$subject = isset( $posted['your-subject'] ) ? (string) $posted['your-subject'] : '';
		$message = isset( $posted['your-message'] ) ? (string) $posted['your-message'] : '';

		if ( '' === $subject && '' === $message ) {
			return false;
		}

		$keywords = $this->get_keywords();
		if ( empty( $keywords ) ) {
			return false;
		}

		$hit = null;
		foreach ( $keywords as $kw ) {
			if ( false !== strpos( $subject, $kw ) || false !== strpos( $message, $kw ) ) {
				$hit = $kw;
				break;
			}
		}

		if ( null === $hit ) {
			return false;
		}

		$alert = $this->settings->get_string( self::OPTION_ALERT_EMAIL );
		if ( '' !== $alert && is_email( $alert ) ) {
			$this->send_alert( $alert, $hit, $subject, $message, $posted, $contact_form );
		}

		return true;
	}

	private function send_alert( string $alert, string $hit, string $subject, string $message, array $posted, $contact_form ): void {
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$host    = is_string( $host ) ? $host : '';
		$form_id = is_object( $contact_form ) && method_exists( $contact_form, 'id' ) ? (int) $contact_form->id() : 0;
		$name    = isset( $posted['your-name'] ) ? (string) $posted['your-name'] : '';
		$email   = isset( $posted['your-email'] ) ? (string) $posted['your-email'] : '';

		$alert_subject = sprintf(
			'[Blocks Spam Block] keyword: "%s" on %s',
			self::defang( $hit ),
			$host
		);

		$body = sprintf(
			"A submission to your contact form was blocked by the Blocks keyword filter.\n\n"
			. "Site:    %s\n"
			. "Form ID: %d\n"
			. "Time:    %s\n"
			. "Matched: \"%s\"\n"
			. "From:    %s\n"
			. "Email:   %s\n\n"
			. "Subject snippet:\n  %s\n\n"
			. "Message snippet (URLs and HTML defanged for safety):\n  %s\n\n"
			. "To allow this submission pattern in the future, remove the matched keyword in Settings -> Anti-Spam -> CF7 Keyword Filter.\n\n"
			. '-- Blocks Plugin',
			$host,
			$form_id,
			gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			self::defang( $hit ),
			'' !== $name ? self::defang( $name ) : '(empty)',
			'' !== $email ? self::defang( $email ) : '(empty)',
			'' !== $subject ? self::defang( self::snippet( $subject, 200 ) ) : '(empty)',
			'' !== $message ? self::defang( self::snippet( $message, 400 ) ) : '(empty)'
		);

		wp_mail( $alert, $alert_subject, $body );
	}


	private static function defang( string $text ): string {
		$text = str_replace(
			array( 'http://', 'https://', 'ftp://', '<', '>' ),
			array( 'hxxp://', 'hxxps://', 'fxp://', '\\<', '\\>' ),
			$text
		);
		$text = preg_replace( '/([a-zA-Z0-9])\.([a-zA-Z]{2,})/', '$1[.]$2', $text );
		return is_string( $text ) ? $text : '';
	}

	private static function snippet( string $text, int $max ): string {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		return mb_substr( $text, 0, $max ) . '...';
	}

	private function get_keywords(): array {
		$raw = $this->settings->get_string( self::OPTION_KEYWORDS );
		if ( '' === $raw ) {
			return array();
		}
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		if ( false === $lines ) {
			return array();
		}
		$lines = array_map( 'trim', $lines );
		$lines = array_filter(
			$lines,
			static function ( $l ) {
				return '' !== $l;
			}
		);
		return array_values( $lines );
	}
}
