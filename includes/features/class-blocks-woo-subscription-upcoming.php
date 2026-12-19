<?php
/**
 * WooCommerce Subscriptions Upcoming Renewals view.
 *
 * Adds an "Upcoming (N)" view to the Subscriptions admin list table that
 * shows active subscriptions whose next payment is within 30 days. Also
 * appends payment-token-type badges (pm / src / paypal / none) to the
 * recurring total column.
 *
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upcoming-renewals admin view + token badges.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Subscription_Upcoming {

	const OPTION_NAME = 'blocks_woo_subscription_upcoming_enabled';
	const VIEW_SLUG   = 'upcoming';
	const DAYS        = 30;

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * Constructor.
	 *
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	/**
	 * Deferred attach: WC/WCS may not be loaded at bootstrap time.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Subscriptions' ) ) {
			return;
		}
		add_filter( 'views_woocommerce_page_wc-orders--shop_subscription', array( $this, 'add_upcoming_view' ), 20 );
		add_filter( 'woocommerce_shop_subscription_list_table_prepare_items_query_args', array( $this, 'filter_query' ) );
		add_filter( 'woocommerce_subscription_list_table_column_content', array( $this, 'append_token_type' ), 10, 3 );
		add_action( 'admin_head', array( $this, 'token_styles' ) );
	}

	/**
	 * Inline CSS for the token-type badges.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function token_styles(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'woocommerce_page_wc-orders--shop_subscription' !== $screen->id ) {
			return;
		}
		echo '<style>
.blocks-token { font-weight: 600; }
.blocks-token--pm { color: #28a745; }
.blocks-token--src { color: #dc3545; }
.blocks-token--paypal { color: #0070ba; }
.blocks-token--none { color: #999; }
</style>';
	}

	/**
	 * Inject the "Upcoming" link into the views list.
	 *
	 * @since 026.05.10
	 *
	 * @param array<string, string> $views Existing views.
	 * @return array<string, string>
	 */
	public function add_upcoming_view( array $views ): array {
		$count = $this->get_upcoming_count();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation flag.
		$current = isset( $_GET['status'] ) && self::VIEW_SLUG === $_GET['status'];

		$url  = admin_url( 'admin.php?page=wc-orders--shop_subscription&status=' . self::VIEW_SLUG );
		$link = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
			esc_url( $url ),
			$current ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Upcoming', 'blocks' ),
			esc_html( number_format_i18n( $count ) )
		);

		$views[ self::VIEW_SLUG ] = $link;

		return $views;
	}

	/**
	 * Filter the list-table query when the "Upcoming" view is selected.
	 *
	 * @since 026.05.10
	 *
	 * @param array<string, mixed> $query_args Query arguments for wc_get_orders().
	 * @return array<string, mixed>
	 */
	public function filter_query( array $query_args ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only nav.
		if ( ! isset( $_GET['status'] ) || self::VIEW_SLUG !== $_GET['status'] ) {
			return $query_args;
		}

		$now    = gmdate( 'Y-m-d H:i:s' );
		$future = gmdate( 'Y-m-d H:i:s', strtotime( '+' . self::DAYS . ' days' ) );

		$query_args['status']     = 'wc-active';
		$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_schedule_next_payment',
				'value'   => array( $now, $future ),
				'compare' => 'BETWEEN',
				'type'    => 'DATETIME',
			),
		);
		$query_args['orderby']    = 'meta_value';
		$query_args['meta_key']   = '_schedule_next_payment'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$query_args['order']      = 'ASC';

		return $query_args;
	}

	/**
	 * Append the payment-token-type badge to the recurring_total column.
	 *
	 * @since 026.05.10
	 *
	 * @param string $content      Column HTML.
	 * @param object $subscription Subscription instance.
	 * @param string $column       Column name.
	 * @return string
	 */
	public function append_token_type( string $content, $subscription, string $column ): string {
		if ( 'recurring_total' !== $column ) {
			return $content;
		}
		if ( ! is_object( $subscription ) || ! method_exists( $subscription, 'get_payment_method' ) ) {
			return $content;
		}

		$gateway = (string) $subscription->get_payment_method();

		if ( 'paypal' === $gateway || 'ppcp-gateway' === $gateway ) {
			return $content . ' <span class="blocks-token blocks-token--paypal">(paypal)</span>';
		}

		if ( 'stripe' !== $gateway ) {
			return $content;
		}

		$source = method_exists( $subscription, 'get_meta' )
			? (string) $subscription->get_meta( '_stripe_source_id' )
			: '';

		if ( 0 === strpos( $source, 'pm_' ) ) {
			return $content . ' <span class="blocks-token blocks-token--pm">(pm)</span>';
		}
		if ( 0 === strpos( $source, 'src_' ) ) {
			return $content . ' <span class="blocks-token blocks-token--src">(src)</span>';
		}

		return $content . ' <span class="blocks-token blocks-token--none">(none)</span>';
	}

	/**
	 * Count active subscriptions whose next payment is within 30 days.
	 *
	 * HPOS-aware: returns 0 if HPOS is not enabled (raw wc_orders SQL would fail).
	 *
	 * @since 026.05.10
	 * @return int
	 */
	private function get_upcoming_count(): int {
		if ( ! class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			|| ! \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return 0;
		}

		global $wpdb;

		$now    = gmdate( 'Y-m-d H:i:s' );
		$future = gmdate( 'Y-m-d H:i:s', strtotime( '+' . self::DAYS . ' days' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT o.id)
				FROM {$wpdb->prefix}wc_orders o
				INNER JOIN {$wpdb->prefix}wc_orders_meta om ON o.id = om.order_id AND om.meta_key = '_schedule_next_payment'
				WHERE o.type = 'shop_subscription'
				AND o.status = 'wc-active'
				AND om.meta_value BETWEEN %s AND %s",
				$now,
				$future
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return (int) $count;
	}
}
