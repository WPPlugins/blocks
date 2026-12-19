<?php
/**
 * Geolocation Data Transfer Object.
 *
 * @package    Blocks
 * @subpackage Geo
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geolocation Data Transfer Object.
 *
 * @since 1.0.0
 */
class Blocks_Geolocation_Data {

	/**
	 * @var string
	 */
	public $country;

	/**
	 * @var string
	 */
	public $country_lower;

	/**
	 * @var string
	 */
	public $country_full;

	/**
	 * @var string
	 */
	public $state;

	/**
	 * @var string
	 */
	public $state_lower;

	/**
	 * @var string
	 */
	public $state_full;

	/**
	 * @var string
	 */
	public $city;

	/**
	 * @var string
	 */
	public $timezone;

	/**
	 * @var string
	 */
	public $postal;

	/**
	 * @var float
	 */
	public $latitude;

	/**
	 * @var float
	 */
	public $longitude;

	/**
	 * Constructor.
	 *
	 * @param string $country       Country ISO code.
	 * @param string $country_lower Country ISO code lowercase.
	 * @param string $country_full  Country full name lowercase.
	 * @param string $state         State ISO code.
	 * @param string $state_lower   State ISO code lowercase.
	 * @param string $state_full    State full name.
	 * @param string $city          City name.
	 * @param string $timezone      Timezone string.
	 * @param string $postal        Postal code.
	 * @param float  $latitude      Latitude.
	 * @param float  $longitude     Longitude.
	 */
	public function __construct( $country, $country_lower, $country_full, $state, $state_lower, $state_full, $city, $timezone, $postal, $latitude, $longitude ) {
		$this->country       = $country;
		$this->country_lower = $country_lower;
		$this->country_full  = $country_full;
		$this->state         = $state;
		$this->state_lower   = $state_lower;
		$this->state_full    = $state_full;
		$this->city          = $city;
		$this->timezone      = $timezone;
		$this->postal        = $postal;
		$this->latitude      = $latitude;
		$this->longitude     = $longitude;
	}

	/**
	 * Get display name for the location.
	 *
	 * @return string
	 */
	public function get_display_name() {
		if ( empty( $this->city ) && empty( $this->country ) ) {
			return 'Unknown Location';
		}
		if ( empty( $this->city ) ) {
			return $this->country_full ? $this->country_full : $this->country;
		}
		return sprintf( '%s, %s', $this->city, $this->country );
	}

	/**
	 * Convert to array.
	 *
	 * @return array
	 */
	public function to_array() {
		return array(
			'country'       => $this->country,
			'country_lower' => $this->country_lower,
			'country_full'  => $this->country_full,
			'state'         => $this->state,
			'state_lower'   => $this->state_lower,
			'state_full'    => $this->state_full,
			'city'          => $this->city,
			'timezone'      => $this->timezone,
			'postal'        => $this->postal,
			'latitude'      => $this->latitude,
			'longitude'     => $this->longitude,
		);
	}
}
