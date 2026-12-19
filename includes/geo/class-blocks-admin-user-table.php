<?php
/**
 * Admin User Table Customization
 *
 * Adds ID, Registration date, and Location columns to the WordPress Users admin table.
 * Location is based on IP geolocation, not billing address.
 *
 * @package    Blocks
 * @subpackage Geo
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin user table handler.
 *
 * @since 1.0.0
 */
final class Blocks_Admin_User_Table {

	/** @var string */
	const COLUMN_USER_ID = 'user_id';

	/** @var string */
	const COLUMN_REGISTRATION = 'registration_date';

	/** @var string */
	const COLUMN_LOCATION = 'user_location';

	/** @var string */
	const DATE_FORMAT = 'j M, Y H:i';

	/** @var string */
	const META_REGISTRATION_IP = '_blocks_registration_ip';

	/** @return void */
	public function register_hooks() {
		add_filter( 'manage_users_columns', array( $this, 'add_columns' ) );
		add_filter( 'manage_users_custom_column', array( $this, 'render_column' ), 10, 3 );
		add_filter( 'manage_users_sortable_columns', array( $this, 'make_sortable' ) );
		add_action( 'pre_get_users', array( $this, 'set_default_order' ) );
		add_action( 'pre_get_users', array( $this, 'handle_location_sort' ) );
		add_action( 'user_register', array( $this, 'capture_registration_ip' ) );
	}

	/**
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function capture_registration_ip( $user_id ) {
		$ip = Blocks_Geolocation::get_ip_address();
		if ( ! empty( $ip ) ) {
			update_user_meta( $user_id, self::META_REGISTRATION_IP, $ip );
		}
	}

	/**
	 * @param \WP_User_Query $query User query.
	 * @return void
	 */
	public function set_default_order( $query ) {
		if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'users' !== $screen->id ) {
			return;
		}

		if ( empty( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$query->set( 'orderby', 'ID' );
			$query->set( 'order', 'DESC' );
		}
	}

	/**
	 * @param \WP_User_Query $query User query.
	 * @return void
	 */
	public function handle_location_sort( $query ) {
		if ( ! is_admin() ) {
			return;
		}

		$orderby = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'registration_ip' === $orderby ) {
			$query->set( 'meta_key', self::META_REGISTRATION_IP );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	/**
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_columns( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			if ( 'username' === $key ) {
				$new_columns[ self::COLUMN_USER_ID ] = __( 'ID', 'blocks' );
			}

			$new_columns[ $key ] = $value;

			if ( 'username' === $key ) {
				$new_columns[ self::COLUMN_REGISTRATION ] = __( 'Registered', 'blocks' );
			}

			if ( 'email' === $key ) {
				$new_columns[ self::COLUMN_LOCATION ] = __( 'Location', 'blocks' );
			}
		}

		return $new_columns;
	}

	/**
	 * @param string $output      Custom column output.
	 * @param string $column_id   Column identifier.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public function render_column( $output, $column_id, $user_id ) {
		if ( self::COLUMN_USER_ID === $column_id ) {
			return (string) $user_id;
		}

		if ( self::COLUMN_REGISTRATION === $column_id ) {
			$registered = get_the_author_meta( 'registered', $user_id );
			$timestamp  = strtotime( $registered );
			return false === $timestamp ? '' : gmdate( self::DATE_FORMAT, $timestamp );
		}

		if ( self::COLUMN_LOCATION === $column_id ) {
			return $this->get_location_display( $user_id );
		}

		return $output;
	}

	/**
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function make_sortable( $columns ) {
		$columns[ self::COLUMN_USER_ID ]      = 'ID';
		$columns[ self::COLUMN_REGISTRATION ] = 'registered';
		$columns[ self::COLUMN_LOCATION ]     = 'registration_ip';

		return $columns;
	}

	/**
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function get_location_display( $user_id ) {
		$ip = $this->get_user_ip( $user_id );

		if ( empty( $ip ) ) {
			return '<span style="color:#999;">—</span>';
		}

		$location = Blocks_Geolocation::get_location( $ip );

		if ( empty( $location->country ) ) {
			return '<span style="color:#999;" title="IP: ' . esc_attr( $ip ) . '">—</span>';
		}

		$parts = array();

		if ( ! empty( $location->city ) ) {
			$parts[] = esc_html( $location->city );
		}

		if ( ! empty( $location->state_full ) ) {
			$parts[] = esc_html( $location->state_full );
		} elseif ( ! empty( $location->state ) ) {
			$parts[] = esc_html( $location->state );
		}

		$country_name = $location->country;
		if ( function_exists( 'WC' ) && WC()->countries ) {
			$countries = WC()->countries->get_countries();
			if ( ! empty( $countries[ $location->country ] ) ) {
				$country_name = $countries[ $location->country ];
			}
		}
		$parts[] = esc_html( $country_name );

		$display = implode( ', ', $parts );

		return '<span title="IP: ' . esc_attr( $ip ) . '">' . $display . '</span>';
	}

	/**
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function get_user_ip( $user_id ) {
		$ip = get_user_meta( $user_id, self::META_REGISTRATION_IP, true );

		if ( empty( $ip ) ) {
			$ip = get_user_meta( $user_id, '_zen_registration_ip', true );
		}

		if ( is_string( $ip ) && '' !== $ip ) {
			return $ip;
		}

		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'limit'       => 1,
					'orderby'     => 'date',
					'order'       => 'ASC',
				)
			);

			if ( is_array( $orders ) && ! empty( $orders ) ) {
				$order    = $orders[0];
				$order_ip = $order->get_customer_ip_address();
				if ( ! empty( $order_ip ) ) {
					update_user_meta( $user_id, self::META_REGISTRATION_IP, $order_ip );
					return $order_ip;
				}
			}
		}

		return '';
	}
}
