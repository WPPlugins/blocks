<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $name
 */
final class Requirement {
	use \RenzoJohnson\Blocks\Compatibility\ReadOnlyProperties;

	private const READABLE_PROPERTIES = array( 'name' );

	/** @var array<string, self> */
	private static array $instances = array();
	private string $name;

	private function __construct( string $name ) {
		$this->name = $name;
	}

	private function __clone() {
	}

	public static function always(): self {
		if ( ! isset( self::$instances['Always'] ) ) {
			self::$instances['Always'] = new self( 'Always' );
		}
		return self::$instances['Always'];
	}

	public static function woo_commerce(): self {
		if ( ! isset( self::$instances['WooCommerce'] ) ) {
			self::$instances['WooCommerce'] = new self( 'WooCommerce' );
		}
		return self::$instances['WooCommerce'];
	}

	public static function woo_commerce_subscriptions(): self {
		if ( ! isset( self::$instances['WooCommerceSubscriptions'] ) ) {
			self::$instances['WooCommerceSubscriptions'] = new self( 'WooCommerceSubscriptions' );
		}
		return self::$instances['WooCommerceSubscriptions'];
	}

	/** @return list<self> */
	public static function cases(): array {
		return array( self::always(), self::woo_commerce(), self::woo_commerce_subscriptions() );
	}

	public function satisfied(): bool {
		if ( self::always() === $this ) {
			return true;
		}
		return \class_exists( 'WooCommerce' ) && ( self::woo_commerce() === $this || \class_exists( 'WC_Subscriptions' ) );
	}
}
