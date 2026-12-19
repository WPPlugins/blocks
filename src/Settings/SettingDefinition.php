<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $option_name
 * @property-read string $wp_type
 * @property-read bool|int|string $default_value
 * @property-read SanitizerType $sanitizer
 * @property-read bool $sensitive
 * @property-read bool $exportable
 * @property-read ?string $public_token
 */
final class SettingDefinition {
	private string $option_name;
	private string $wp_type;
	/**
	 * @var bool|int|string
	 */
	private $default_value;
	private SanitizerType $sanitizer;
	private bool $sensitive;
	private bool $exportable;
	private ?string $public_token;
	private const READABLE_PROPERTIES = array( 'option_name', 'wp_type', 'default_value', 'sanitizer', 'sensitive', 'exportable', 'public_token' );
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	/** @throws \InvalidArgumentException When security or naming invariants are violated.
	 * @param bool|int|string $default_value
	 * @throws \TypeError When the contract is violated.
	 */
	public function __construct(
		string $option_name,
		string $wp_type,
		$default_value,
		SanitizerType $sanitizer,
		bool $sensitive = false,
		bool $exportable = true,
		?string $public_token = null
	) {
		$this->option_name   = $option_name;
		$this->wp_type       = $wp_type;
		$this->default_value = $default_value;
		$this->sanitizer     = $sanitizer;
		$this->sensitive     = $sensitive;
		$this->exportable    = $exportable;
		$this->public_token  = $public_token;
		if ( ! ( \is_bool( $default_value ) || \is_int( $default_value ) || \is_string( $default_value ) ) ) {
			throw new \TypeError( 'Invalid type for $default_value.' );
		}
		if ( 0 !== \strpos( $option_name, 'blocks_' ) ) {
			throw new \InvalidArgumentException( 'Blocks setting names must use the blocks_ prefix.' );
		}

		if ( $sensitive && ( $exportable || null !== $public_token ) ) {
			throw new \InvalidArgumentException( 'Sensitive settings cannot be exported or public tokens.' );
		}

		if ( PublicTokenRegistry::for_option( $option_name ) !== $public_token ) {
			throw new \InvalidArgumentException( 'Setting token metadata does not match the public token registry.' );
		}
	}
}
