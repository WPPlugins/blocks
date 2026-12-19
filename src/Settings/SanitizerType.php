<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

/**
 * @property-read string $name
 * @property-read string $value
 */
final class SanitizerType {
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

	public static function absolute_integer(): self {
		if ( ! isset( self::$instances['AbsoluteInteger'] ) ) {
			self::$instances['AbsoluteInteger'] = new self( 'AbsoluteInteger', 'absolute-integer' );
		}
		return self::$instances['AbsoluteInteger'];
	}

	public static function bcc_list(): self {
		if ( ! isset( self::$instances['BccList'] ) ) {
			self::$instances['BccList'] = new self( 'BccList', 'bcc-list' );
		}
		return self::$instances['BccList'];
	}

	public static function boolean(): self {
		if ( ! isset( self::$instances['Boolean'] ) ) {
			self::$instances['Boolean'] = new self( 'Boolean', 'boolean' );
		}
		return self::$instances['Boolean'];
	}

	public static function email(): self {
		if ( ! isset( self::$instances['Email'] ) ) {
			self::$instances['Email'] = new self( 'Email', 'email' );
		}
		return self::$instances['Email'];
	}

	public static function ga4_domain_list(): self {
		if ( ! isset( self::$instances['Ga4DomainList'] ) ) {
			self::$instances['Ga4DomainList'] = new self( 'Ga4DomainList', 'ga4-domain-list' );
		}
		return self::$instances['Ga4DomainList'];
	}

	public static function ga4_measurement_id(): self {
		if ( ! isset( self::$instances['Ga4MeasurementId'] ) ) {
			self::$instances['Ga4MeasurementId'] = new self( 'Ga4MeasurementId', 'ga4-measurement-id' );
		}
		return self::$instances['Ga4MeasurementId'];
	}

	public static function ga4_product_identifier(): self {
		if ( ! isset( self::$instances['Ga4ProductIdentifier'] ) ) {
			self::$instances['Ga4ProductIdentifier'] = new self( 'Ga4ProductIdentifier', 'ga4-product-identifier' );
		}
		return self::$instances['Ga4ProductIdentifier'];
	}

	public static function hour(): self {
		if ( ! isset( self::$instances['Hour'] ) ) {
			self::$instances['Hour'] = new self( 'Hour', 'hour' );
		}
		return self::$instances['Hour'];
	}

	public static function login_slug(): self {
		if ( ! isset( self::$instances['LoginSlug'] ) ) {
			self::$instances['LoginSlug'] = new self( 'LoginSlug', 'login-slug' );
		}
		return self::$instances['LoginSlug'];
	}

	public static function live_chat_crisp_id(): self {
		if ( ! isset( self::$instances['LiveChatCrispId'] ) ) {
			self::$instances['LiveChatCrispId'] = new self( 'LiveChatCrispId', 'livechat-crisp-id' );
		}
		return self::$instances['LiveChatCrispId'];
	}

	public static function live_chat_olark_id(): self {
		if ( ! isset( self::$instances['LiveChatOlarkId'] ) ) {
			self::$instances['LiveChatOlarkId'] = new self( 'LiveChatOlarkId', 'livechat-olark-id' );
		}
		return self::$instances['LiveChatOlarkId'];
	}

	public static function live_chat_tawk_id(): self {
		if ( ! isset( self::$instances['LiveChatTawkId'] ) ) {
			self::$instances['LiveChatTawkId'] = new self( 'LiveChatTawkId', 'livechat-tawk-id' );
		}
		return self::$instances['LiveChatTawkId'];
	}

	public static function secret(): self {
		if ( ! isset( self::$instances['Secret'] ) ) {
			self::$instances['Secret'] = new self( 'Secret', 'secret' );
		}
		return self::$instances['Secret'];
	}

	public static function script_handle_list(): self {
		if ( ! isset( self::$instances['ScriptHandleList'] ) ) {
			self::$instances['ScriptHandleList'] = new self( 'ScriptHandleList', 'script-handle-list' );
		}
		return self::$instances['ScriptHandleList'];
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

	public static function timecheck_seconds(): self {
		if ( ! isset( self::$instances['TimecheckSeconds'] ) ) {
			self::$instances['TimecheckSeconds'] = new self( 'TimecheckSeconds', 'timecheck-seconds' );
		}
		return self::$instances['TimecheckSeconds'];
	}

	public static function url(): self {
		if ( ! isset( self::$instances['Url'] ) ) {
			self::$instances['Url'] = new self( 'Url', 'url' );
		}
		return self::$instances['Url'];
	}

	/** @return list<self> */
	public static function cases(): array {
		return array( self::absolute_integer(), self::bcc_list(), self::boolean(), self::email(), self::ga4_domain_list(), self::ga4_measurement_id(), self::ga4_product_identifier(), self::hour(), self::login_slug(), self::live_chat_crisp_id(), self::live_chat_olark_id(), self::live_chat_tawk_id(), self::secret(), self::script_handle_list(), self::text(), self::textarea(), self::timecheck_seconds(), self::url() );
	}
}
