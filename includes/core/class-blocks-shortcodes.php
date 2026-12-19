<?php

declare(strict_types=1);

/**
 * Shortcodes for Blocks Settings
 *
 * @package Blocks
 * @since 1.0.0
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles shortcodes for retrieving Blocks settings values.
 */
final class Blocks_Shortcodes {

	private RenzoJohnson\Blocks\Variables\VariableResolver $variables;
 private Blocks_Settings_Repository $settings;
 /**
	 * Valid field names
	 *
	 * @var array
	 */
	private array $valid_fields = array(
		// Site Info.
		'favicon',
		'logo',
		'logo_inverse',
		'default_social_image',
		'place_id',
		'site_title',
		'tagline',
		// Contact Info.
		'company_name',
		'phone',
		'phone_plain',
		'phone_link',
		'email',
		'email_link',
		'address',
		'operating_hours',
		// Social Media.
		'facebook',
		'twitter',
		'instagram',
		'linkedin',
		'youtube',
	);

	/**
	 * @param RenzoJohnson\Blocks\Variables\VariableResolver $variables Variable resolver.
	 */
	public function __construct(RenzoJohnson\Blocks\Variables\VariableResolver $variables, Blocks_Settings_Repository $settings)
 {
     $this->variables = $variables;
     $this->settings = $settings;
 }

	/**
	 * Register WordPress hooks
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_shortcode( 'blocks', \Closure::fromCallable(array($this, 'render_shortcode')) );
	}

	/**
  * Render the [blocks] shortcode
  *
  * Usage:
  * [blocks field="company_name"]
  * [blocks field="phone"]
  * [blocks field="phone_plain"]
  * [blocks field="logo"] - returns image URL
  * [blocks field="logo" size="medium"] - returns medium size image URL
  * [blocks var="support_email"] - a site variable or built-in token
  *
  * @param array $atts Shortcode attributes.
  * @return string
  */
 public function render_shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'field' => '',
				'size'  => 'full',
				'var'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'blocks'
		);

		$field = is_string( $atts['field'] ) ? sanitize_key( $atts['field'] ) : '';
		$size  = is_string( $atts['size'] ) ? sanitize_key( $atts['size'] ) : 'full';

		if ( '' !== $atts['var'] && is_string( $atts['var'] ) ) {
			return esc_html( $this->variables->resolve( strtolower( sanitize_key( $atts['var'] ) ) ) );
		}

		if ( empty( $field ) ) {
			return '';
		}

		if ( ! in_array( $field, $this->valid_fields, true ) ) {
			return '';
		}

		return $this->get_field_value( $field, $size );
	}

	/**
	 * Get the value for a field, with formatting applied
	 *
	 * @param string $field Field name.
	 * @param string $size  Image size for image fields.
	 * @return string
	 */
	private function get_field_value( string $field, string $size = 'full' ): string {
		// Image fields - return URL.
		$image_fields = array( 'favicon', 'logo', 'logo_inverse', 'default_social_image' );
		if ( in_array( $field, $image_fields, true ) ) {
			return esc_url( $this->settings->get_image_url( 'blocks_' . $field, $size ) );
		}

		// Special formatted fields.
		switch ( $field ) {
			case 'phone_plain':
				return esc_html( $this->format_phone_plain( $this->settings->get_string( 'blocks_phone' ) ) );

			case 'phone_link':
				return esc_url( 'tel:' . $this->format_phone_plain( $this->settings->get_string( 'blocks_phone' ) ) );

			case 'email_link':
				return esc_url( 'mailto:' . $this->settings->get_string( 'blocks_email' ) );

			// URL fields.
			case 'facebook':
			case 'twitter':
			case 'instagram':
			case 'linkedin':
			case 'youtube':
				return esc_url( $this->settings->get_string( 'blocks_' . $field ) );

			// Text fields.
			default:
				return esc_html( $this->settings->get_string( 'blocks_' . $field ) );
		}
	}

	/**
	 * Strip phone number to plain digits
	 *
	 * Converts "(239)-776-0018" to "2397760018"
	 *
	 * @param string $phone Formatted phone number.
	 * @return string Plain digits only.
	 */
	private function format_phone_plain( string $phone ): string {
		return (string) preg_replace( '/[^0-9]/', '', $phone );
	}
}
