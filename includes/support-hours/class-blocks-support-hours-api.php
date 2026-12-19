<?php
/**
 * Support Hours REST API
 *
 * Provides a public endpoint that returns real-time support availability
 * based on configurable business hours (America/New_York timezone).
 *
 * @package    Blocks
 * @subpackage SupportHours
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * REST API handler for support hours.
 *
 * Registers GET /blocks/v1/hours and computes open/closed status
 * from the blocks_support_hours_start and blocks_support_hours_end options.
 *
 * @since 1.0.0
 */
final class Blocks_Support_Hours_Api {
	private RenzoJohnson\Blocks\Geo\LocaleClassBuilder $locale_classes;
	private Blocks_Geo_Popup $geo_popup;

	public function __construct( RenzoJohnson\Blocks\Geo\LocaleClassBuilder $locale_classes, Blocks_Geo_Popup $geo_popup ) {
		$this->locale_classes = $locale_classes;
		$this->geo_popup      = $geo_popup;
	}

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'blocks/v1';

	/**
	 * Default timezone for support hours calculation.
	 *
	 * @var string
	 */
	const TIMEZONE = 'America/New_York';

	/**
	 * Default geographic label displayed in the footer.
	 *
	 * @var string
	 */
	const GEO_LABEL = 'Orlando, Florida';

	/**
	 * Default start hour (24h format).
	 *
	 * @var int
	 */
	const DEFAULT_START = 10;

	/**
	 * Default end hour (24h format).
	 *
	 * @var int
	 */
	const DEFAULT_END = 17;

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/hours',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_hours' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/locale',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_locale' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/init',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_init' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Register the server-rendered support-hours shortcode.
	 */
	public function register_shortcode(): void {
		add_shortcode( 'blocks-hours', \Closure::fromCallable(array($this, 'shortcode_hours')) );
	}

	/**
	 * GET /blocks/init
	 *
	 * Combined endpoint: hours + locale + coupon-popup in one request.
	 * Single geolocation lookup instead of three.
	 *
	 * @param \WP_REST_Request $request REST request object.
	 * @return \WP_REST_Response
	 */
	public function get_init( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$tz      = new \DateTimeZone( self::TIMEZONE );
		$now     = new \DateTime( 'now', $tz );
		$geo     = Blocks_Geolocation::get_location();
		$hours   = self::hours_payload( $now );

		// Locale.
		$locale = array(
			'classes' => $this->locale_classes->build_string( $geo ),
			'id'      => $geo->city ? sanitize_title( $geo->city ) : '',
		);

		// Coupon popup.
		$popup_result = $this->geo_popup->get_coupon_popup( $request );
		$popup        = $popup_result->get_data();

		$response = new \WP_REST_Response(
			array(
				'hours'  => $hours,
				'locale' => $locale,
				'popup'  => $popup,
			),
			200
		);

		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', '0' );

		return $response;
	}

	/**
	 * GET /blocks/v1/locale
	 *
	 * Returns visitor geolocation data and CSS body classes.
	 *
	 * @param \WP_REST_Request $request REST request object.
	 * @return \WP_REST_Response
	 */
	public function get_locale( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$tz  = new \DateTimeZone( self::TIMEZONE );
		$now = new \DateTime( 'now', $tz );

		$geo = Blocks_Geolocation::get_location();

		$response = new \WP_REST_Response(
			array(
				'classes'   => $this->locale_classes->build_string( $geo ),
				'id'        => $geo->city ? sanitize_title( $geo->city ) : '',
				'country'   => $geo->country,
				'state'     => $geo->state,
				'city'      => $geo->city,
				'timezone'  => $geo->timezone,
				'postal'    => $geo->postal,
				'timestamp' => $now->format( 'c' ),
				'readable'  => $now->format( 'D M jS, Y g:iA T' ),
			),
			200
		);

		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', '0' );

		return $response;
	}

	/**
	 * Shortcode [blocks-hours] renders the current support status in PHP.
	 *
	 * @return string HTML fragment.
	 */
	public function shortcode_hours(): string {
		$tz      = new \DateTimeZone( self::TIMEZONE );
		$now     = new \DateTime( 'now', $tz );
		$is_open = self::is_open( $now );

		return self::format_html( $is_open, $now );
	}

	/**
	 * GET /blocks/v1/hours
	 *
	 * Returns support availability status, formatted HTML, and metadata.
	 * Response is never cached (time-sensitive).
	 *
	 * @param \WP_REST_Request $request REST request object.
	 * @return \WP_REST_Response
	 */
	public function get_hours( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Required by WordPress REST API callback signature.
		$tz      = new \DateTimeZone( self::TIMEZONE );
		$now     = new \DateTime( 'now', $tz );
		$hours   = self::hours_payload( $now );

		$response = new \WP_REST_Response(
			$hours,
			200
		);

		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', '0' );

		return $response;
	}

	/**
	 * Build the canonical support-hours state consumed by REST clients.
	 *
	 * @param \DateTime $now Current time in the configured support timezone.
	 * @return array<string, bool|string|null>
	 */
	private static function hours_payload( \DateTime $now ): array {
		$is_open = self::is_open( $now );

		return array(
			'isOpen'          => $is_open,
			'status'          => $is_open ? 'Open' : 'Closed',
			'html'            => self::format_html( $is_open, $now ),
			'timestamp'       => $now->format( 'c' ),
			'readable'        => $now->format( 'D M jS, Y g:iA T' ),
			'nextTransitionAt' => self::next_transition_at( $now ),
		);
	}

	/**
	 * Return the next opening or closing boundary in the support timezone.
	 *
	 * The existing schedule supports one Monday-Friday window. Invalid or
	 * explicitly closed windows have no transition to schedule.
	 *
	 * @param \DateTime $now Current time in the configured support timezone.
	 */
	private static function next_transition_at( \DateTime $now ): ?string {
		$start = self::hour_option( 'blocks_support_hours_start', self::DEFAULT_START );
		$end   = self::hour_option( 'blocks_support_hours_end', self::DEFAULT_END );

		if ( $start >= $end ) {
			return null;
		}

		$candidates = array();
		for ( $offset = 0; $offset <= 7; $offset++ ) {
			$day = ( clone $now )->modify( sprintf( '+%d days', $offset ) )->setTime( 0, 0, 0 );
			if ( (int) $day->format( 'N' ) > 5 ) {
				continue;
			}

			$candidates[] = ( clone $day )->setTime( $start, 0, 0 );
			$candidates[] = ( clone $day )->setTime( $end, 0, 0 );
		}

		foreach ( $candidates as $candidate ) {
			if ( $candidate > $now ) {
				return $candidate->format( 'c' );
			}
		}

		return null;
	}

	/**
	 * Check if support is currently open.
	 *
	 * Rules:
	 * - Weekdays only (Monday to Friday).
	 * - Current hour must be >= start and < end.
	 * - Both set to 0 means explicitly closed.
	 *
	 * @param \DateTime|null $now Optional DateTime for testing. Defaults to current time.
	 * @return bool
	 */
	public static function is_open( ?\DateTime $now = null ): bool {
		$start = self::hour_option( 'blocks_support_hours_start', self::DEFAULT_START );
		$end   = self::hour_option( 'blocks_support_hours_end', self::DEFAULT_END );

		if ( 0 === $start && 0 === $end ) {
			return false;
		}

		if ( null === $now ) {
			$now = new \DateTime( 'now', new \DateTimeZone( self::TIMEZONE ) );
		}

		$day  = (int) $now->format( 'N' );
		$hour = (int) $now->format( 'G' );

		if ( $day > 5 ) {
			return false;
		}

		return $hour >= $start && $hour < $end;
	}

	/**
	 * Format the support hours HTML block.
	 *
	 * @param bool      $is_open Whether support is currently open.
	 * @param \DateTime $now     Current DateTime in support timezone.
	 * @return string HTML fragment.
	 */
	public static function format_html( bool $is_open, \DateTime $now ): string {
		$now = ( clone $now )->setTimezone( new \DateTimeZone( self::TIMEZONE ) );
		$status = $is_open ? 'Open' : 'Closed';
		$start  = self::hour_option( 'blocks_support_hours_start', self::DEFAULT_START );
		$end    = self::hour_option( 'blocks_support_hours_end', self::DEFAULT_END );

		return sprintf(
			'Support is currently <b class="%1$s">%1$s</b><br>' .
			'Support Hours: Mon to Fri %2$s to %3$s %6$s (%4$s)<br>' .
			'Current time in Orlando is %5$s',
			esc_attr( $status ),
			esc_html( self::format_hour( $start ) ),
			esc_html( self::format_hour( $end ) ),
			esc_html( self::GEO_LABEL ),
			esc_html( $now->format( 'D M jS, Y g:iA' ) ),
			esc_html( $now->format( 'T' ) )
		);
	}

	/**
	 * Read an hour option coerced to non-negative int.
	 *
	 * @param string $option_name   Option name.
	 * @param int    $default_value Default when absent or non-scalar.
	 * @return int
	 */
	private static function hour_option( string $option_name, int $default_value ): int {
		$raw = get_option( $option_name, $default_value );
		return absint( is_scalar( $raw ) ? $raw : $default_value );
	}

	/**
	 * Convert 24-hour integer to AM/PM string.
	 *
	 * @param int $hour Hour in 0-23 range.
	 * @return string Formatted hour string.
	 */
	private static function format_hour( int $hour ): string {
		if ( 0 === $hour ) {
			return '12AM';
		}
		if ( 12 === $hour ) {
			return '12PM';
		}
		if ( $hour < 12 ) {
			return $hour . 'AM';
		}
		return ( $hour - 12 ) . 'PM';
	}
}
