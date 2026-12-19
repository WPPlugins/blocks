<?php
/**
 * WooCommerce Subscriptions HPOS orphan fixer (3-strategy implementation).
 *
 * Workaround for WooCommerce GitHub issue #50944 — HPOS order cache stale
 * across multiple objects causes new subscriptions to be created with empty
 * parent_order_id and customer_id. Three repair strategies:
 *
 *   A. PRE-INSERT normalization (priority 999) — `normalize_hpos_subscription_rows`
 *      rewrites HPOS row payload before the INSERT, so orphans never persist.
 *   B. POST-CREATE safety net (priority 5) — `checkout_subscription_created`
 *      reads back the freshly-created subscription and repairs any link still
 *      missing.
 *   C. ORDER-STATUS backstop (priority 20) — `recover_on_order_status` runs on
 *      `woocommerce_order_status_completed` / `_processing`, catches orphans
 *      that escape A+B (async webhook orders, etc.) and regenerates WC API
 *      Manager licenses for orders without one.
 *
 * Plus a manual REST pair endpoint + admin "Pair" link UI for any orphan
 * that still slips through.
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 * @see https://github.com/woocommerce/woocommerce/issues/50944
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Subscription HPOS orphan prevention + repair (3 strategies).
 *
 * @since 026.05.11
 */
final class Blocks_Woo_Subscription_Fixer {

	const OPTION_NAME    = 'blocks_woo_subscription_fixer_enabled';
	const VERSION        = '026.05.11';
	const REST_NAMESPACE = 'blocks/v1';
	const REST_ROUTE     = '/woo-subscription-fixer';
	const LOGGER_SOURCE  = 'blocks-woo-subscription-fixer';

	const CONTEXT_CREATE = 'create';

	const ORDER_TYPE_SHOP_ORDER        = 'shop_order';
	const ORDER_TYPE_SHOP_SUBSCRIPTION = 'shop_subscription';

	const SUBSCRIPTION_STATUS_ACTIVE = 'active';

	const WC_STATUS_COMPLETED  = 'wc-completed';
	const WC_STATUS_PROCESSING = 'wc-processing';

	const NOTES_SOURCE_CHECKOUT = 'checkout';
	const NOTES_SOURCE_BACKSTOP = 'completion-backstop';

	const HPOS_FILTER_ROWS = 'woocommerce_orders_table_datastore_db_rows_for_order';

	const ACTION_SUB_CREATED = 'woocommerce_checkout_subscription_created';

	const ACTION_ORDER_COMPLETED  = 'woocommerce_order_status_completed';
	const ACTION_ORDER_PROCESSING = 'woocommerce_order_status_processing';

	const FILTER_SUB_STATUS_COL      = 'woocommerce_subscription_list_table_column_status_content';
	const ADMIN_SCREEN_SUBSCRIPTIONS = 'woocommerce_page_wc-orders--shop_subscription';
	const REST_NONCE_ACTION          = 'wp_rest';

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
	 * Defers actual hook attachment to `woocommerce_loaded` so WC + WCS are
	 * guaranteed available before any class_exists check runs.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'woocommerce_loaded', array( $this, 'on_woocommerce_loaded' ) );
	}

	/**
	 * Deferred hook attach — runs after WC is fully loaded.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function on_woocommerce_loaded(): void {
		if ( ! class_exists( 'WC_Subscriptions' ) ) {
			return;
		}

		// Strategy A: normalize HPOS row data before INSERT.
		add_filter( self::HPOS_FILTER_ROWS, array( $this, 'normalize_hpos_subscription_rows' ), 999, 3 );

		// Strategy B: immediate post-create safety net during checkout.
		add_action( self::ACTION_SUB_CREATED, array( $this, 'checkout_subscription_created' ), 5, 3 );

		// Strategy C: completion/processing backstop.
		add_action( self::ACTION_ORDER_COMPLETED, array( $this, 'recover_on_order_status' ), 20, 1 );
		add_action( self::ACTION_ORDER_PROCESSING, array( $this, 'recover_on_order_status' ), 20, 1 );

		// Pair UI: manual pairing tools for admin.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( self::FILTER_SUB_STATUS_COL, array( $this, 'add_pair_link' ), 10, 3 );
		add_action( 'admin_footer', array( $this, 'render_script' ) );
	}

	/**
	 * Register manual pairing REST endpoint.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'pair_subscription' ),
				'permission_callback' => array( $this, 'can_pair_subscription' ),
				'args'                => array(
					'subscription_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'order_id'        => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * REST permission callback. Requires manage_woocommerce + valid nonce.
	 *
	 * @since 026.05.11
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool
	 */
	public function can_pair_subscription( WP_REST_Request $request ): bool {
		// phpcs:ignore WordPress.WP.Capabilities.Unknown -- manage_woocommerce is a documented WC capability.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		$nonce = (string) $request->get_header( 'X-WP-Nonce' );
		return '' !== $nonce && false !== wp_verify_nonce( $nonce, self::REST_NONCE_ACTION );
	}

	/**
	 * Strategy A: normalize subscription create payload before HPOS INSERT.
	 *
	 * @since 026.05.11
	 *
	 * @param array<mixed> $rows    HPOS row definitions.
	 * @param mixed        $order   Order object.
	 * @param string       $context Save context.
	 * @return array<mixed>
	 */
	public function normalize_hpos_subscription_rows( array $rows, $order, string $context ): array {
		if ( self::CONTEXT_CREATE !== $context ) {
			return $rows;
		}
		if ( ! $order instanceof WC_Abstract_Order ) {
			return $rows;
		}
		if ( self::ORDER_TYPE_SHOP_SUBSCRIPTION !== $order->get_type() ) {
			return $rows;
		}

		try {
			$orders_row_index = $this->find_wc_orders_row_index( $rows );
			if ( null === $orders_row_index ) {
				return $rows;
			}

			$orders_row = $rows[ $orders_row_index ];
			if ( ! is_array( $orders_row ) || ! isset( $orders_row['data'] ) || ! is_array( $orders_row['data'] ) ) {
				return $rows;
			}

			$raw_parent      = $orders_row['data']['parent_order_id'] ?? 0;
			$raw_customer    = $orders_row['data']['customer_id'] ?? 0;
			$parent_order_id = is_scalar( $raw_parent ) ? absint( $raw_parent ) : 0;
			$customer_id     = is_scalar( $raw_customer ) ? absint( $raw_customer ) : 0;
			$needs_parent    = 0 === $parent_order_id;
			$needs_customer  = 0 === $customer_id;

			if ( ! $needs_parent && ! $needs_customer ) {
				return $rows;
			}

			$resolved_parent_id = $parent_order_id;
			if ( $needs_parent ) {
				$resolved_parent_id = absint( $order->get_parent_id() );
				if ( 0 === $resolved_parent_id ) {
					$resolved_parent_id = $this->get_post_parent_id( absint( $order->get_id() ) );
				}
			}

			$resolved_customer_id = $customer_id;
			if ( $needs_customer && $resolved_parent_id > 0 ) {
				$resolved_customer_id = $this->get_customer_id_from_order( $resolved_parent_id );
			}

			$did_change = false;

			if ( $needs_parent && $resolved_parent_id > 0 ) {
				$orders_row['data']['parent_order_id'] = $resolved_parent_id;
				$did_change                            = true;
			}

			if ( $needs_customer && $resolved_customer_id > 0 ) {
				$orders_row['data']['customer_id'] = $resolved_customer_id;
				$did_change                        = true;
			}

			if ( $did_change ) {
				if ( ! isset( $orders_row['format'] ) || ! is_array( $orders_row['format'] ) ) {
					$orders_row['format'] = array();
				}

				$orders_row['format']['parent_order_id'] = '%d';
				$orders_row['format']['customer_id']     = '%d';

				$rows[ $orders_row_index ] = $orders_row;

				wc_get_logger()->info(
					sprintf(
						'Strategy A: normalized HPOS row before INSERT. subscription_id=%d parent_order_id=%d customer_id=%d',
						absint( $order->get_id() ),
						$resolved_parent_id,
						$resolved_customer_id
					),
					array( 'source' => self::LOGGER_SOURCE )
				);
			}
		} catch ( \Throwable $exception ) {
			return $rows;
		}

		return $rows;
	}

	/**
	 * Strategy B: checkout safety-net to repair parent/customer link.
	 *
	 * @since 026.05.11
	 *
	 * @param mixed $subscription   Subscription object.
	 * @param mixed $order          Parent order from checkout.
	 * @param mixed $recurring_cart Recurring cart (unused).
	 * @return void
	 */
	public function checkout_subscription_created( $subscription, $order, $recurring_cart ): void {
		unset( $recurring_cart );

		if ( ! $subscription instanceof WC_Subscription || ! $order instanceof WC_Order ) {
			return;
		}

		try {
			$current_parent_id = absint( $subscription->get_parent_id() );
			$current_customer  = absint( $subscription->get_customer_id() );

			$expected_parent_id = absint( $order->get_id() );
			if ( 0 === $expected_parent_id ) {
				$expected_parent_id = $this->get_post_parent_id( absint( $subscription->get_id() ) );
			}

			$expected_customer_id = absint( $order->get_customer_id() );
			if ( 0 === $expected_customer_id && $expected_parent_id > 0 ) {
				$expected_customer_id = $this->get_customer_id_from_order( $expected_parent_id );
			}

			$did_change = false;

			if ( $expected_parent_id > 0 && $current_parent_id !== $expected_parent_id ) {
				$subscription->set_parent_id( $expected_parent_id );
				$did_change = true;
			}

			if ( $expected_customer_id > 0 && $current_customer !== $expected_customer_id ) {
				$subscription->set_customer_id( $expected_customer_id );
				$did_change = true;
			}

			if ( ! $did_change ) {
				return;
			}

			$subscription->save();
			$this->add_repair_note( $subscription, $expected_parent_id, $expected_customer_id, self::NOTES_SOURCE_CHECKOUT );

			wc_get_logger()->warning(
				sprintf(
					'Strategy B: repaired subscription post-create. subscription_id=%d parent_order_id=%d customer_id=%d (was parent=%d customer=%d)',
					absint( $subscription->get_id() ),
					$expected_parent_id,
					$expected_customer_id,
					$current_parent_id,
					$current_customer
				),
				array( 'source' => self::LOGGER_SOURCE )
			);
		} catch ( \Throwable $exception ) {
			return;
		}
	}

	/**
	 * Strategy C: recover orphan links on parent-order status transitions.
	 *
	 * @since 026.05.11
	 *
	 * @param int|string $order_id Order ID.
	 * @return void
	 */
	public function recover_on_order_status( $order_id ): void {
		$order_id = absint( $order_id );
		if ( $order_id <= 0 ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$expected_customer_id = absint( $order->get_customer_id() );
		$subscription_ids     = $this->get_subscription_ids_for_parent_order( $order_id );

		foreach ( $subscription_ids as $subscription_id ) {
			$subscription = function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $subscription_id ) : null;
			if ( ! $subscription instanceof WC_Subscription ) {
				continue;
			}

			$current_parent   = absint( $subscription->get_parent_id() );
			$current_customer = absint( $subscription->get_customer_id() );

			$target_parent   = $order_id;
			$target_customer = $current_customer > 0 ? $current_customer : $expected_customer_id;

			$did_change = false;

			if ( $current_parent !== $target_parent ) {
				$subscription->set_parent_id( $target_parent );
				$did_change = true;
			}

			if ( $target_customer > 0 && $current_customer !== $target_customer ) {
				$subscription->set_customer_id( $target_customer );
				$did_change = true;
			}

			if ( $did_change ) {
				try {
					$subscription->save();
					$this->add_repair_note( $subscription, $target_parent, $target_customer, self::NOTES_SOURCE_BACKSTOP );

					wc_get_logger()->warning(
						sprintf(
							'Strategy C: repaired subscription on status change. order_id=%d subscription_id=%d parent_order_id=%d customer_id=%d (was parent=%d customer=%d)',
							$order_id,
							$subscription_id,
							$target_parent,
							$target_customer,
							$current_parent,
							$current_customer
						),
						array( 'source' => self::LOGGER_SOURCE )
					);
				} catch ( \Throwable $exception ) {
					continue;
				}
			}
		}

		// Regenerate WC API Manager license if order doesn't have one and AM is installed.
		if ( ! class_exists( 'WC_AM_Order' ) ) {
			return;
		}
		if ( $this->order_has_api_license( $order_id ) ) {
			return;
		}

		try {
			$api_manager_order = \WC_AM_Order::instance();
			if ( is_object( $api_manager_order ) && method_exists( $api_manager_order, 'update_order' ) ) {
				$api_manager_order->update_order( $order_id );
			}
		} catch ( \Throwable $exception ) {
			return;
		}
	}

	/**
	 * Add Pair link to orphan subscriptions in admin list table.
	 *
	 * @since 026.05.11
	 *
	 * @param string       $column_content Existing column HTML.
	 * @param mixed        $subscription   Subscription object.
	 * @param array<mixed> $actions        Row actions (unused).
	 * @return string
	 */
	public function add_pair_link( string $column_content, $subscription, array $actions ): string {
		unset( $actions );

		if ( ! $subscription instanceof WC_Subscription ) {
			return $column_content;
		}
		if ( ! $this->is_orphan( $subscription ) ) {
			return $column_content;
		}

		$matching_order = $this->find_matching_order( $subscription );
		if ( ! $matching_order instanceof WC_Order ) {
			return $column_content;
		}

		$pair_link = sprintf(
			'<a href="#" class="blocks-pair-orphan" data-tip="%1$d|%2$d" title="Link to Order #%3$s (%4$s)">Pair</a>',
			absint( $subscription->get_id() ),
			absint( $matching_order->get_id() ),
			esc_attr( (string) $matching_order->get_order_number() ),
			esc_attr( (string) $matching_order->get_billing_email() )
		);

		return str_replace(
			'<div class="row-actions">',
			'<div class="row-actions"><span class="pair">' . $pair_link . '</span> | ',
			$column_content
		);
	}

	/**
	 * Render admin JS for the Pair action.
	 *
	 * @since 026.05.11
	 * @return void
	 */
	public function render_script(): void {
		$screen = get_current_screen();
		if ( ! $screen || self::ADMIN_SCREEN_SUBSCRIPTIONS !== $screen->id ) {
			return;
		}

		$rest_url = esc_url( rest_url( self::REST_NAMESPACE . self::REST_ROUTE ) );
		$nonce    = wp_create_nonce( self::REST_NONCE_ACTION );
		?>
		<script>
		(function() {
			var restUrl = '<?php echo esc_js( $rest_url ); ?>';
			var nonce = '<?php echo esc_js( $nonce ); ?>';

			document.querySelectorAll('.blocks-pair-orphan').forEach(function(link) {
				link.addEventListener('click', function(e) {
					e.preventDefault();

					var dataTip = this.getAttribute('data-tip');
					if (!dataTip) {
						return;
					}

					var parts = dataTip.split('|');
					var subId = parts[0];
					var orderId = parts[1];

					if (!confirm('Pair subscription #' + subId + ' with order #' + orderId + '?\n\nThis will:\n- Link subscription to order\n- Set customer from order\n- Activate subscription\n- Generate API license')) {
						return;
					}

					var el = this;
					el.textContent = 'Pairing...';
					el.style.pointerEvents = 'none';

					fetch(restUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
							'X-WP-Nonce': nonce
						},
						body: JSON.stringify({
							subscription_id: parseInt(subId, 10),
							order_id: parseInt(orderId, 10)
						})
					})
					.then(function(r) { return r.json(); })
					.then(function(data) {
						if (data.success) {
							var td = el.closest('td');
							var badge = td ? td.querySelector('.order-status') : null;
							if (badge) {
								badge.className = badge.className.replace('status-pending', 'status-active');
								var span = badge.querySelector('span');
								if (span) {
									span.textContent = 'Active';
								}
							}
							var wrap = el.closest('.pair');
							if (wrap) {
								wrap.remove();
							}
							alert('Paired successfully!\n\n' + data.message);
						} else {
							alert('Error: ' + (data.message || 'Unknown error'));
							el.textContent = 'Pair';
							el.style.pointerEvents = '';
						}
					})
					.catch(function(err) {
						alert('Request failed: ' + err.message);
						el.textContent = 'Pair';
						el.style.pointerEvents = '';
					});
				});
			});
		})();
		</script>
		<?php
	}

	/**
	 * REST callback: pair an orphan subscription with its parent order.
	 *
	 * @since 026.05.11
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function pair_subscription( WP_REST_Request $request ): WP_REST_Response {
		$sub_param       = $request->get_param( 'subscription_id' );
		$order_param     = $request->get_param( 'order_id' );
		$subscription_id = is_scalar( $sub_param ) ? absint( $sub_param ) : 0;
		$order_id        = is_scalar( $order_param ) ? absint( $order_param ) : 0;

		$subscription = function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $subscription_id ) : null;
		$order        = wc_get_order( $order_id );

		if ( ! $subscription instanceof WC_Subscription || ! $order instanceof WC_Order ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Subscription or order not found',
				),
				404
			);
		}

		if ( ! $this->is_orphan( $subscription ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Subscription is not an orphan',
				),
				400
			);
		}

		$customer_id = absint( $order->get_customer_id() );
		if ( $customer_id <= 0 ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Order has no customer ID',
				),
				400
			);
		}

		try {
			$subscription->set_customer_id( $customer_id );
			$subscription->set_parent_id( $order_id );
			$subscription->update_status( self::SUBSCRIPTION_STATUS_ACTIVE );
			$subscription->save();

			$subscription->add_order_note(
				sprintf(
					'Subscription paired with order #%1$s via Blocks. Customer ID: %2$d. (HPOS cache bug fix)',
					$order->get_order_number(),
					$customer_id
				),
				0,
				true
			);

			$license_generated = false;
			if ( class_exists( 'WC_AM_Order' ) ) {
				$api_manager_order = \WC_AM_Order::instance();
				if ( is_object( $api_manager_order ) && method_exists( $api_manager_order, 'update_order' ) ) {
					$api_manager_order->update_order( $order_id );
					$license_generated = true;
				}
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => sprintf(
						'Subscription #%1$d paired with Order #%2$s. Customer: %3$d. Status: Active.%4$s',
						$subscription_id,
						$order->get_order_number(),
						$customer_id,
						$license_generated ? ' License generated.' : ''
					),
				),
				200
			);
		} catch ( \Throwable $exception ) {
			wc_get_logger()->error(
				sprintf(
					'Pair subscription failed: %1$s | subscription_id=%2$d order_id=%3$d user=%4$d',
					$exception->getMessage(),
					$subscription_id,
					$order_id,
					get_current_user_id()
				),
				array( 'source' => self::LOGGER_SOURCE )
			);

			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'An internal error occurred while pairing. Check logs.',
				),
				500
			);
		}
	}

	/**
	 * True when the subscription has no customer AND no parent.
	 *
	 * @since 026.05.11
	 *
	 * @param mixed $subscription Candidate object.
	 * @return bool
	 */
	private function is_orphan( $subscription ): bool {
		if ( ! $subscription instanceof WC_Subscription ) {
			return false;
		}
		return 0 === absint( $subscription->get_customer_id() )
			&& 0 === absint( $subscription->get_parent_id() );
	}

	/**
	 * Find the most-likely parent order (±60s of creation, customer_id > 0).
	 *
	 * @since 026.05.11
	 *
	 * @param WC_Subscription $subscription Orphan subscription.
	 * @return WC_Order|null
	 */
	private function find_matching_order( WC_Subscription $subscription ): ?WC_Order {
		if ( ! class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			|| ! \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return null;
		}

		global $wpdb;

		$sub_created = $subscription->get_date_created();
		if ( ! $sub_created ) {
			return null;
		}

		$ts           = $sub_created->getTimestamp();
		$window_start = gmdate( 'Y-m-d H:i:s', $ts - 60 );
		$window_end   = gmdate( 'Y-m-d H:i:s', $ts + 60 );

		$table = $wpdb->prefix . 'wc_orders';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$order_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i
				WHERE type = %s
				AND status IN ( %s, %s )
				AND date_created_gmt BETWEEN %s AND %s
				AND customer_id > 0
				ORDER BY ABS(TIMESTAMPDIFF(SECOND, date_created_gmt, %s)) ASC
				LIMIT 1',
				$table,
				self::ORDER_TYPE_SHOP_ORDER,
				self::WC_STATUS_COMPLETED,
				self::WC_STATUS_PROCESSING,
				$window_start,
				$window_end,
				$sub_created->format( 'Y-m-d H:i:s' )
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! $order_id ) {
			return null;
		}

		$order = wc_get_order( absint( $order_id ) );
		return $order instanceof WC_Order ? $order : null;
	}

	/**
	 * Get subscription IDs whose wp_posts.post_parent points to an order.
	 *
	 * @since 026.05.11
	 *
	 * @param int $order_id Parent order ID.
	 * @return array<int, int>
	 */
	private function get_subscription_ids_for_parent_order( int $order_id ): array {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_type = %s
				AND post_parent = %d",
				self::ORDER_TYPE_SHOP_SUBSCRIPTION,
				$order_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! is_array( $ids ) || empty( $ids ) ) {
			return array();
		}

		$result = array();
		foreach ( $ids as $id ) {
			if ( is_scalar( $id ) ) {
				$result[] = absint( $id );
			}
		}
		return $result;
	}

	/**
	 * Resolve parent post ID for a post.
	 *
	 * @since 026.05.11
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	private function get_post_parent_id( int $post_id ): int {
		if ( $post_id <= 0 ) {
			return 0;
		}

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$parent_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_parent FROM {$wpdb->posts} WHERE ID = %d LIMIT 1",
				$post_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return absint( $parent_id );
	}

	/**
	 * Resolve customer ID from an order.
	 *
	 * @since 026.05.11
	 *
	 * @param int $order_id Order ID.
	 * @return int
	 */
	private function get_customer_id_from_order( int $order_id ): int {
		if ( $order_id <= 0 ) {
			return 0;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return 0;
		}
		return absint( $order->get_customer_id() );
	}

	/**
	 * Find the wc_orders row index in HPOS row payload.
	 *
	 * @since 026.05.11
	 *
	 * @param array<mixed> $rows HPOS rows.
	 * @return int|null
	 */
	private function find_wc_orders_row_index( array $rows ): ?int {
		foreach ( $rows as $index => $row ) {
			if ( ! is_array( $row ) || empty( $row['table'] ) || ! is_scalar( $row['table'] ) ) {
				continue;
			}
			$table = (string) $row['table'];
			if ( 1 === preg_match( '/(?:^|_)wc_orders$/', $table ) ) {
				return (int) $index;
			}
		}
		return null;
	}

	/**
	 * Check if WC API Manager license already exists for an order.
	 *
	 * @since 026.05.11
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	private function order_has_api_license( int $order_id ): bool {
		if ( $order_id <= 0 ) {
			return false;
		}

		global $wpdb;

		$table_name = $wpdb->prefix . 'wc_am_api_resource';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
		);

		if ( $table_name !== $table_exists ) {
			return false;
		}

		$resource_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT api_resource_id FROM %i WHERE order_id = %d LIMIT 1',
				$table_name,
				$order_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return ! empty( $resource_id );
	}

	/**
	 * Append an order note for repaired subscription links.
	 *
	 * @since 026.05.11
	 *
	 * @param WC_Subscription $subscription Subscription object.
	 * @param int             $parent_id    Parent order ID.
	 * @param int             $customer_id  Customer ID.
	 * @param string          $source       Repair source label.
	 * @return void
	 */
	private function add_repair_note( WC_Subscription $subscription, int $parent_id, int $customer_id, string $source ): void {
		$subscription->add_order_note(
			sprintf(
				'HPOS subscription linkage repaired (%1$s). parent_order_id=%2$d, customer_id=%3$d. Blocks v%4$s.',
				$source,
				$parent_id,
				$customer_id,
				self::VERSION
			),
			0,
			true
		);
	}
}
