<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $name
 * @property-read string $value
 */
final class FieldType {
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	private const READABLE_PROPERTIES = array( 'name', 'value' );

	/** @var array<string, self> */
	private static array $instances = array();
	private string $name;
	private string $value;

	private function __construct( string $name, string $value ) {
		$this->name  = $name;
		$this->value = $value;
	}

	private function __clone() {
	}

	public static function checkbox(): self {
		if ( ! isset( self::$instances['Checkbox'] ) ) {
			self::$instances['Checkbox'] = new self( 'Checkbox', 'checkbox' );
		}
		return self::$instances['Checkbox'];
	}

	public static function image(): self {
		if ( ! isset( self::$instances['Image'] ) ) {
			self::$instances['Image'] = new self( 'Image', 'image' );
		}
		return self::$instances['Image'];
	}

	public static function number(): self {
		if ( ! isset( self::$instances['Number'] ) ) {
			self::$instances['Number'] = new self( 'Number', 'number' );
		}
		return self::$instances['Number'];
	}

	public static function product(): self {
		if ( ! isset( self::$instances['Product'] ) ) {
			self::$instances['Product'] = new self( 'Product', 'product' );
		}
		return self::$instances['Product'];
	}

	public static function secret(): self {
		if ( ! isset( self::$instances['Secret'] ) ) {
			self::$instances['Secret'] = new self( 'Secret', 'secret' );
		}
		return self::$instances['Secret'];
	}

	public static function select(): self {
		if ( ! isset( self::$instances['Select'] ) ) {
			self::$instances['Select'] = new self( 'Select', 'select' );
		}
		return self::$instances['Select'];
	}

	public static function support_hours(): self {
		if ( ! isset( self::$instances['SupportHours'] ) ) {
			self::$instances['SupportHours'] = new self( 'SupportHours', 'support-hours' );
		}
		return self::$instances['SupportHours'];
	}

	public static function text(): self {
		if ( ! isset( self::$instances['Text'] ) ) {
			self::$instances['Text'] = new self( 'Text', 'text' );
		}
		return self::$instances['Text'];
	}

	public static function textarea(): self {
		if ( ! isset( self::$instances['Textarea'] ) ) {
			self::$instances['Textarea'] = new self( 'Textarea', 'textarea' );
		}
		return self::$instances['Textarea'];
	}

	/** @return list<self> */
	public static function cases(): array {
		return array( self::checkbox(), self::image(), self::number(), self::product(), self::secret(), self::select(), self::support_hours(), self::text(), self::textarea() );
	}
}
