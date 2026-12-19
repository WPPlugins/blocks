<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class Blocks_Specials {

	private const OPTION_KEY = 'blocks_specials_rules';

	/** @var array{discount: int, label: string, source: string}|null */
	private static ?array $resolved = null;

	public function __construct() {
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
		add_shortcode( 'Blocks_Specials', array( self::class, 'shortcode_discount' ) );
	}

	public static function shortcode_discount(): string {
		return (string) self::get_current_discount( 0 );
	}

	public static function register_rest_routes(): void {
		register_rest_route(
			'specials',
			'/current',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'rest_current_discount' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function get_current_discount( int $fallback = 0 ): int {
		$discount = self::resolve()['discount'];

		return $discount > 0 ? $discount : $fallback;
	}

	public static function get_current_label(): string {
		return self::resolve()['label'];
	}

	public static function reset_resolution(): void {
		self::$resolved = null;
	}

	/**
	 * @return array{discount: int, label: string, source: string}
	 */
	private static function resolve(): array {
		if ( null !== self::$resolved ) {
			return self::$resolved;
		}

		$rules = get_option( self::OPTION_KEY, array() );

		if ( empty( $rules ) || ! is_array( $rules ) ) {
			self::$resolved = array(
				'discount' => 0,
				'label'    => '',
				'source'   => 'none',
			);
			return self::$resolved;
		}

		$today    = (int) wp_date( 'w' );
		$hour     = (int) wp_date( 'G' );
		$date_ymd = wp_date( 'Y-m-d' );

		$overrides  = isset( $rules['overrides'] ) && is_array( $rules['overrides'] ) ? $rules['overrides'] : array();
		$recurring  = isset( $rules['recurring'] ) && is_array( $rules['recurring'] ) ? $rules['recurring'] : array();
		$time_rules = isset( $rules['time_rules'] ) && is_array( $rules['time_rules'] ) ? $rules['time_rules'] : array();

		$discount    = 0;
		$label       = '';
		$source      = 'none';
		$is_override = false;

		foreach ( $overrides as $override ) {
			if ( ! is_array( $override ) || ! isset( $override['date'], $override['discount'] ) ) {
				continue;
			}
			if ( $override['date'] === $date_ymd ) {
				$discount    = self::to_int( $override['discount'] );
				$label       = isset( $override['label'] ) ? self::to_text( $override['label'] ) : '';
				$source      = 'override';
				$is_override = true;
				break;
			}
		}

		if ( ! $is_override ) {
			foreach ( $recurring as $rule ) {
				if ( ! is_array( $rule ) || ! isset( $rule['days'], $rule['discount'] ) ) {
					continue;
				}
				$days = is_array( $rule['days'] ) ? $rule['days'] : array();
				if ( in_array( $today, array_map( array( self::class, 'to_int' ), $days ), true ) && self::to_int( $rule['discount'] ) > 0 ) {
					$discount = self::to_int( $rule['discount'] );
					$label    = isset( $rule['label'] ) ? self::to_text( $rule['label'] ) : '';
					$source   = 'recurring';
					break;
				}
			}
		}

		if ( ! $is_override ) {
			foreach ( $time_rules as $time_rule ) {
				if ( ! is_array( $time_rule ) || ! isset( $time_rule['start_hour'], $time_rule['end_hour'], $time_rule['extra_discount'] ) ) {
					continue;
				}
				$start = self::to_int( $time_rule['start_hour'] );
				$end   = self::to_int( $time_rule['end_hour'] );
				$extra = self::to_int( $time_rule['extra_discount'] );

				if ( $start <= $end ) {
					if ( $hour >= $start && $hour < $end ) {
						$discount += $extra;
					}
				} elseif ( $hour >= $start || $hour < $end ) {

					$discount += $extra;
				}
			}
		}

		$discount = max( 0, min( 90, $discount ) );

		self::$resolved = array(
			'discount' => $discount,
			'label'    => $label,
			'source'   => $source,
		);

		return self::$resolved;
	}

	/** @return array{winback: int, renew: int} */
	public static function get_campaign_discounts(): array {
		$rules     = get_option( self::OPTION_KEY, array() );
		$campaigns = is_array( $rules ) && isset( $rules['campaigns'] ) && is_array( $rules['campaigns'] )
			? $rules['campaigns']
			: array();

		return array(
			'winback' => isset( $campaigns['winback'] ) ? self::to_int( $campaigns['winback'] ) : 50,
			'renew'   => isset( $campaigns['renew'] ) ? self::to_int( $campaigns['renew'] ) : 30,
		);
	}

	public static function get_current_source(): string {
		return self::resolve()['source'];
	}

	/** @return string 4-char tag: WKND, WKDY, BFRI, TIME, FULL. */
	public static function get_source_tag(): string {
		$source = self::get_current_source();

		if ( 'override' === $source ) {
			return 'BFRI';
		}

		if ( 'recurring' !== $source ) {
			return 'FULL';
		}

		$today = (int) wp_date( 'w' );

		// phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- False positive: day-of-week reference, not code.

		if ( 0 === $today || 6 === $today ) {
			return 'WKND';
		}

		return 'WKDY';
	}

	public static function rest_current_discount(): WP_REST_Response {
		$resolved  = self::resolve();
		$campaigns = self::get_campaign_discounts();

		return new WP_REST_Response(
			array(
				'discount' => $resolved['discount'],
				'label'    => $resolved['label'],
				'source'   => $resolved['source'],
				'winback'  => $campaigns['winback'],
				'renew'    => $campaigns['renew'],
			),
			200
		);
	}

	public static function get_rules(): array {
		$rules = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $rules ) ) {
			$rules = array();
		}

		return $rules + array(
			'recurring'  => array(),
			'overrides'  => array(),
			'time_rules' => array(),
		);
	}

	public static function save_rules( array $rules ): bool {
		$sanitized = array(
			'recurring'  => array(),
			'overrides'  => array(),
			'time_rules' => array(),
		);

		if ( isset( $rules['recurring'] ) && is_array( $rules['recurring'] ) ) {
			foreach ( $rules['recurring'] as $rule ) {
				if ( ! is_array( $rule ) || empty( $rule['days'] ) || ! isset( $rule['discount'] ) ) {
					continue;
				}
				$days                     = array_map( array( self::class, 'to_absint' ), (array) $rule['days'] );
				$days                     = array_filter( $days, static fn( $d ) => $d <= 6 );
				$sanitized['recurring'][] = array(
					'days'     => array_values( $days ),
					'discount' => min( 90, self::to_absint( $rule['discount'] ) ),
					'label'    => isset( $rule['label'] ) ? self::to_text( $rule['label'] ) : '',
				);
			}
		}

		if ( isset( $rules['overrides'] ) && is_array( $rules['overrides'] ) ) {
			foreach ( $rules['overrides'] as $override ) {
				if ( ! is_array( $override ) || empty( $override['date'] ) || ! isset( $override['discount'] ) ) {
					continue;
				}
				$date = self::to_text( $override['date'] );
				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
					continue;
				}
				$parts = explode( '-', $date );
				if ( ! checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ) {
					continue;
				}
				$sanitized['overrides'][] = array(
					'date'     => $date,
					'discount' => min( 90, self::to_absint( $override['discount'] ) ),
					'label'    => isset( $override['label'] ) ? self::to_text( $override['label'] ) : '',
				);
			}
		}

		if ( isset( $rules['time_rules'] ) && is_array( $rules['time_rules'] ) ) {
			foreach ( $rules['time_rules'] as $time_rule ) {
				if ( ! is_array( $time_rule ) || ! isset( $time_rule['start_hour'], $time_rule['end_hour'], $time_rule['extra_discount'] ) ) {
					continue;
				}
				$start = min( 23, self::to_absint( $time_rule['start_hour'] ) );
				$end   = min( 23, self::to_absint( $time_rule['end_hour'] ) );
				$extra = min( 20, self::to_absint( $time_rule['extra_discount'] ) );

				if ( $start === $end ) {
					continue;
				}
				$sanitized['time_rules'][] = array(
					'start_hour'     => $start,
					'end_hour'       => $end,
					'extra_discount' => $extra,
					'label'          => isset( $time_rule['label'] ) ? self::to_text( $time_rule['label'] ) : '',
				);
			}
		}

		$campaigns              = isset( $rules['campaigns'] ) && is_array( $rules['campaigns'] ) ? $rules['campaigns'] : array();
		$sanitized['campaigns'] = array(
			'winback' => min( 90, self::to_absint( $campaigns['winback'] ?? 50 ) ),
			'renew'   => min( 90, self::to_absint( $campaigns['renew'] ?? 30 ) ),
		);

		return update_option( self::OPTION_KEY, $sanitized );
	}

	/**
	 * @param mixed $value
	 * @return int
	 */
	private static function to_int( $value ): int {
		return is_scalar( $value ) || is_array( $value ) ? (int) $value : 0;
	}

	/**
	 * @param mixed $value
	 * @return int
	 */
	private static function to_absint( $value ): int {
		return absint( self::to_int( $value ) );
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function to_text( $value ): string {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}
}
