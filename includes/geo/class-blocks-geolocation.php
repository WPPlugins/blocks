<?php
/**
 * IP Geolocation Service
 *
 * Provides visitor geolocation using GeoLite2-City database.
 * Falls back to WooCommerce country-only geolocation if City DB unavailable.
 *
 * @package    Blocks
 * @subpackage Geo
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geolocation service for IP lookups.
 *
 * @since 1.0.0
 */
final class Blocks_Geolocation {

	/** @var string */
	const CITY_DB_NAME = 'GeoLite2-City.mmdb';

	/** @var array|null */
	private static $cached_location = null;

	/** @var string|null */
	private static $cached_ip = null;

	/** @return string IP address or empty string. */
	public static function get_ip_address() {
		if ( null !== self::$cached_ip ) {
			return self::$cached_ip;
		}

		if ( class_exists( 'WC_Geolocation' ) ) {
			self::$cached_ip = \WC_Geolocation::get_ip_address();
			return self::$cached_ip;
		}

		$headers = array(
			'HTTP_X_REAL_IP',
			'HTTP_X_FORWARDED_FOR',
			'REMOTE_ADDR',
		);

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) && is_string( $_SERVER[ $header ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
				if ( strpos( $ip, ',' ) !== false ) {
					$ip = trim( explode( ',', $ip )[0] );
				}
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					self::$cached_ip = $ip;
					return self::$cached_ip;
				}
			}
		}

		self::$cached_ip = '';
		return self::$cached_ip;
	}

	/**
	 * @param string|null $ip_address Optional IP to lookup (defaults to visitor IP).
	 * @return Blocks_Geolocation_Data
	 */
	public static function get_location( $ip_address = null ) {
		$ip = null !== $ip_address ? $ip_address : self::get_ip_address();

		if ( null !== self::$cached_location && null === $ip_address ) {
			return self::create_dto( self::$cached_location );
		}

		$empty = self::get_empty_location();

		if ( empty( $ip ) ) {
			if ( null === $ip_address ) {
				self::$cached_location = $empty;
			}
			return self::create_dto( $empty );
		}

		$city_data = self::get_city_data( $ip );

		if ( $city_data ) {
			$location = array(
				'country'       => isset( $city_data['country']['iso_code'] ) ? $city_data['country']['iso_code'] : '',
				'country_lower' => isset( $city_data['country']['iso_code'] ) ? strtolower( $city_data['country']['iso_code'] ) : '',
				'country_full'  => isset( $city_data['country']['names']['en'] ) ? strtolower( $city_data['country']['names']['en'] ) : '',
				'state'         => isset( $city_data['subdivisions'][0]['iso_code'] ) ? $city_data['subdivisions'][0]['iso_code'] : '',
				'state_lower'   => isset( $city_data['subdivisions'][0]['iso_code'] ) ? strtolower( $city_data['subdivisions'][0]['iso_code'] ) : '',
				'state_full'    => isset( $city_data['subdivisions'][0]['names']['en'] ) ? $city_data['subdivisions'][0]['names']['en'] : '',
				'city'          => isset( $city_data['city']['names']['en'] ) ? $city_data['city']['names']['en'] : '',
				'timezone'      => isset( $city_data['location']['time_zone'] ) ? $city_data['location']['time_zone'] : '',
				'postal'        => isset( $city_data['postal']['code'] ) ? $city_data['postal']['code'] : '',
				'latitude'      => isset( $city_data['location']['latitude'] ) ? $city_data['location']['latitude'] : 0.0,
				'longitude'     => isset( $city_data['location']['longitude'] ) ? $city_data['location']['longitude'] : 0.0,
			);
		} else {
			$location = self::get_woocommerce_location( $ip );
		}

		if ( null === $ip_address ) {
			self::$cached_location = $location;
		}

		return self::create_dto( $location );
	}

	/** @return array */
	public static function get_empty_location() {
		return array(
			'country'       => '',
			'country_lower' => '',
			'country_full'  => '',
			'state'         => '',
			'state_lower'   => '',
			'state_full'    => '',
			'city'          => '',
			'timezone'      => '',
			'postal'        => '',
			'latitude'      => 0.0,
			'longitude'     => 0.0,
		);
	}

	/** @return bool */
	public static function has_city_database() {
		return null !== self::get_city_database_path();
	}

	/** @return void */
	public static function clear_cache() {
		self::$cached_location = null;
		self::$cached_ip       = null;
	}

	/**
	 * @param array $data Location data array.
	 * @return Blocks_Geolocation_Data
	 */
	private static function create_dto( $data ) {
		return new Blocks_Geolocation_Data(
			$data['country'],
			$data['country_lower'],
			$data['country_full'],
			$data['state'],
			$data['state_lower'],
			$data['state_full'],
			$data['city'],
			$data['timezone'],
			$data['postal'],
			(float) $data['latitude'],
			(float) $data['longitude']
		);
	}

	/**
	 * @param string $ip_address IP address to lookup.
	 * @return array|null Raw MaxMind data or null if unavailable.
	 */
	private static function get_city_data( $ip_address ) {
		if ( ! class_exists( 'MaxMind\Db\Reader' ) ) {
			return null;
		}

		$db_path = self::get_city_database_path();
		if ( ! $db_path ) {
			return null;
		}

		try {
			$reader = new \MaxMind\Db\Reader( $db_path );
			$data   = $reader->get( $ip_address );
			$reader->close();
			return is_array( $data ) ? $data : null;
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/** @return string|null Path to City database or null if not found. */
	private static function get_city_database_path() {
		static $cached_path = false;

		if ( false !== $cached_path ) {
			return $cached_path;
		}

		$uploads_dir = wp_upload_dir();
		$base_path   = trailingslashit( $uploads_dir['basedir'] ) . 'woocommerce_uploads/';

		$pattern = $base_path . '*-' . self::CITY_DB_NAME;
		$files   = glob( $pattern );

		if ( ! empty( $files ) ) {
			$cached_path = $files[0];
			return $cached_path;
		}

		$direct_path = $base_path . self::CITY_DB_NAME;
		if ( file_exists( $direct_path ) ) {
			$cached_path = $direct_path;
			return $cached_path;
		}

		$cached_path = null;
		return null;
	}

	/**
	 * @param string $ip_address IP address to lookup.
	 * @return array Location data.
	 */
	private static function get_woocommerce_location( $ip_address ) {
		$location = self::get_empty_location();

		if ( ! class_exists( 'WC_Geolocation' ) ) {
			return $location;
		}

		$wc_location = \WC_Geolocation::geolocate_ip( $ip_address );
		$country     = isset( $wc_location['country'] ) ? $wc_location['country'] : '';
		$state       = isset( $wc_location['state'] ) ? $wc_location['state'] : '';

		$country_name = '';
		if ( $country && function_exists( 'WC' ) && WC()->countries ) {
			$countries    = WC()->countries->get_countries();
			$country_name = isset( $countries[ $country ] ) ? $countries[ $country ] : '';
		}

		$location['country']       = $country;
		$location['country_lower'] = strtolower( $country );
		$location['country_full']  = strtolower( $country_name );
		$location['state']         = $state;
		$location['state_lower']   = strtolower( $state );

		return $location;
	}
}
