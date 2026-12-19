<?php
/**
 * Blocks Banner Products Integration
 *
 * Provides WooCommerce product/variation selection for banner dropdowns.
 * Allows users to select a product and its variations to display in the banner CTA.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class Blocks_Banner_Products {

	private const REST_NAMESPACE = 'blocks/v1';

	private const CACHE_GROUP = 'blocks_products';

	private const CACHE_TIMEOUT = HOUR_IN_SECONDS;

	/** @var self|null */
	private static ?self $registered = null;


	public function __construct() {
		self::$registered = $this;
	}

	/**
	 * @return self
	 * @throws RuntimeException If bootstrap.php has not constructed the instance yet.
	 */
	public static function instance(): self {
		if ( null === self::$registered ) {
			throw new RuntimeException(
				'Blocks_Banner_Products::instance() called before bootstrap.php constructed it. '
				. 'Either wire it earlier in bootstrap, or inject it via constructor.'
			);
		}
		return self::$registered;
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'woocommerce_update_product', array( $this, 'clear_product_cache' ) );
		add_action( 'woocommerce_delete_product', array( $this, 'clear_product_cache' ) );

		add_action( 'wp_loaded', array( $this, 'capture_coupon_from_url' ), 5 );
		add_action( 'template_redirect', array( $this, 'capture_coupon_from_url' ), 5 );
		add_action( 'template_redirect', array( $this, 'handle_pricing_checkout' ), 6 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'auto_apply_coupon' ) );
		add_action( 'woocommerce_before_cart', array( $this, 'auto_apply_coupon' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'apply_coupon_after_add_to_cart' ), 20 );
		add_filter( 'woocommerce_coupon_error', array( $this, 'offer_plan_error' ), 10, 3 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'keep_offer_coupon' ), 5 );
	}


	public function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}


	public function register_routes(): void {
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		register_rest_route(
			self::REST_NAMESPACE,
			'/products',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'rest_get_products' ),
				'permission_callback' => array( $this, 'rest_permission_check' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/products/(?P<id>\d+)/variations',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'rest_get_variations' ),
				'permission_callback' => array( $this, 'rest_permission_check' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => function ( $param ) {
							return is_numeric( $param );
						},
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/generate-coupon',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_generate_coupon' ),
				'permission_callback' => array( $this, 'rest_coupon_permission_check' ),
				'args'                => array(
					'variation_id' => array(
						'required'          => true,
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'block_id'     => array(
						'required'          => true,
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);
	}

	/** @param WP_REST_Request $request Request object. */
	public function rest_coupon_permission_check( WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );

		return is_string( $nonce ) && '' !== $nonce && false !== wp_verify_nonce( $nonce, 'wp_rest' );
	}


	public function rest_permission_check(): bool {
		return current_user_can( 'edit_pages' );
	}

	/** @return WP_REST_Response */
	public function rest_get_products(): WP_REST_Response {
		$products = $this->get_variable_products();
		return new WP_REST_Response( $products, 200 );
	}

	/**
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_get_variations( WP_REST_Request $request ): WP_REST_Response {
		$product_id = $this->to_int( $request->get_param( 'id' ) );
		$variations = $this->get_product_variations( $product_id );
		return new WP_REST_Response( $variations, 200 );
	}

	/**
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private function to_int( $value ): int {
		return is_scalar( $value ) ? (int) $value : 0;
	}

	/** @return array<int, array{id: int, name: string, slug: string}> */
	public function get_variable_products(): array {
		$cache_key = 'variable_products';
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( is_array( $cached ) ) {
			/** @var array<int, array{id: int, name: string, slug: string}> $cached */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var for PHPStan.
			return $cached;
		}

		$products = array();

		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required to filter by product type.
				'tax_query'      => array(
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'variable', 'variable-subscription' ),
					),
				),
			)
		);

		foreach ( $query->posts as $product_id ) {
			$product_id = $product_id instanceof WP_Post ? $product_id->ID : (int) $product_id;
			$product    = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}

			$products[] = array(
				'id'   => $product_id,
				'name' => $product->get_name(),
				'slug' => $product->get_slug(),
			);
		}

		wp_cache_set( $cache_key, $products, self::CACHE_GROUP, self::CACHE_TIMEOUT );

		return $products;
	}

	/**
	 * @param int $product_id Product ID.
	 * @return array<int, array{id: int, name: string, price: string, price_html: string, attributes: array, in_stock: bool, url: string}>
	 */
	public function get_product_variations( int $product_id ): array {
		$cache_key = 'variations_' . $product_id;
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( is_array( $cached ) ) {
			/** @var array<int, array{id: int, name: string, price: string, price_html: string, attributes: array, in_stock: bool, url: string}> $cached */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var for PHPStan.
			return $cached;
		}

		$variations = array();
		$product    = wc_get_product( $product_id );

		if ( ! $product instanceof WC_Product_Variable || ! $product->is_type( 'variable' ) ) {
			return $variations;
		}

		$available_variations = $product->get_available_variations();

		foreach ( $available_variations as $variation_data ) {
			$variation = wc_get_product( $variation_data['variation_id'] );
			if ( ! $variation ) {
				continue;
			}

			$attributes = array();
			foreach ( $variation_data['attributes'] as $attr_key => $attr_value ) {
				$attr_key = (string) $attr_key;
				if ( ! empty( $attr_value ) ) {
					$attr_name = str_replace( 'attribute_', '', $attr_key );
					$attr_name = str_replace( array( 'pa_', '-', '_' ), array( '', ' ', ' ' ), $attr_name );
					$attr_name = ucwords( $attr_name );

					$taxonomy = str_replace( 'attribute_', '', $attr_key );
					if ( taxonomy_exists( $taxonomy ) ) {
						$term = get_term_by( 'slug', $attr_value, $taxonomy );
						if ( $term instanceof WP_Term ) {
							$attr_value = $term->name;
						}
					}

					$attributes[ $attr_name ] = $attr_value;
				}
			}

			$variation_name = implode( ' - ', array_values( $attributes ) );
			if ( empty( $variation_name ) ) {
				/* translators: %d: WooCommerce variation ID. */
				$variation_name = sprintf( __( 'Variation #%d', 'blocks' ), $variation->get_id() );
			}

			$variations[] = array(
				'id'         => $variation->get_id(),
				'name'       => $variation_name,
				'price'      => $variation->get_price(),
				'price_html' => $variation->get_price_html(),
				'attributes' => $attributes,
				'in_stock'   => $variation->is_in_stock(),
				'url'        => $this->get_add_to_cart_url( $variation->get_id() ),
			);
		}

		wp_cache_set( $cache_key, $variations, self::CACHE_GROUP, self::CACHE_TIMEOUT );

		return $variations;
	}

	/**
	 * @param int $variation_id Variation ID.
	 * @return string
	 */
	public function get_add_to_cart_url( int $variation_id ): string {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return '';
		}

		return add_query_arg(
			array(
				'add-to-cart'  => $variation->get_parent_id(),
				'variation_id' => $variation_id,
			),
			wc_get_checkout_url()
		);
	}

	/**
	 * @param int $variation_id Variation ID.
	 * @return string
	 */
	public function get_checkout_url( int $variation_id ): string {
		return $this->get_add_to_cart_url( $variation_id );
	}

	/**
	 * @param int $variation_id Variation ID.
	 * @return array|null
	 */
	public function get_variation_data( int $variation_id ): ?array {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			return null;
		}

		$attributes = array();
		foreach ( $variation->get_attributes() as $attr_key => $attr_value ) {
			if ( empty( $attr_value ) ) {
				continue;
			}
			$taxonomy = 'pa_' . $attr_key;
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $attr_value, $taxonomy );
				if ( $term instanceof WP_Term ) {
					$attr_value = $term->name;
				}
			} else {
				$attr_value = str_replace( array( '-', '_' ), ' ', $attr_value );
				$attr_value = ucwords( $attr_value );
			}
			$attributes[] = $attr_value;
		}

		$variation_name = implode( ' - ', $attributes );

		if ( empty( $variation_name ) && $variation instanceof WC_Product_Variation ) {
			$formatted      = wc_get_formatted_variation( $variation, true, false );
			$variation_name = wp_strip_all_tags( $formatted );
			$variation_name = (string) preg_replace( '/\s+/', ' ', $variation_name );
			$variation_name = trim( $variation_name );
		}

		if ( empty( $variation_name ) ) {
			$variation_name = $variation->get_description();
		}
		if ( empty( $variation_name ) ) {
			/* translators: %d: WooCommerce variation ID. */
			$variation_name = sprintf( __( 'Variation #%d', 'blocks' ), $variation->get_id() );
		}

		return array(
			'id'         => $variation->get_id(),
			'name'       => $variation_name,
			'price'      => $variation->get_price(),
			'price_raw'  => (float) $variation->get_price(),
			'price_html' => $variation->get_price_html(),
			'attributes' => $attributes,
			'in_stock'   => $variation->is_in_stock(),
			'url'        => $this->get_add_to_cart_url( $variation->get_id() ),
		);
	}

	/**
	 * @param float|string $price Price value.
	 * @return string
	 */
	public function format_price( $price ): string {
		if ( ! function_exists( 'wc_price' ) ) {
			return '$' . number_format( (float) $price, 2 );
		}
		return wc_price( (float) $price );
	}

	/**
	 * @param int    $product_id    Product ID.
	 * @param array  $variation_ids Array of variation IDs to display.
	 * @param string $button_text   Button text.
	 * @param string $button_style  Button style class.
	 * @param int    $block_id      Block ID for coupon generation.
	 * @return string HTML output.
	 */
	public function render_dropdown( int $product_id, array $variation_ids, string $button_text = 'Shop Now', string $button_style = 'pill-rainbow-shimmer', int $block_id = 0, int $discount = 35 ): string {
		if ( ! $this->is_woocommerce_active() ) {
			return '';
		}

		if ( empty( $variation_ids ) ) {
			return '';
		}

		$variations = array();
		foreach ( $variation_ids as $var_id ) {
			$data = $this->get_variation_data( (int) $var_id );
			if ( $data ) {
				$variations[] = $data;
			}
		}

		if ( empty( $variations ) ) {
			return '';
		}

		wp_enqueue_script(
			'blocks-frontend',
			blocks_plugin_url( 'assets/js/blocks.js' ),
			array(),
			BLOCKS_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$popular_index = count( $variations ) > 1 ? 1 : -1;

		ob_start();
		?>
		<div class="blocks-btn-dropdown-wrapper" data-block-id="<?php echo esc_attr( (string) $block_id ); ?>">
			<button type="button" class="blocks-btn-cta <?php echo esc_attr( $button_style ); ?>" aria-haspopup="true" aria-expanded="false">
				<?php echo esc_html( $button_text ); ?>
			</button>
			<div class="blocks-dropdown-menu blocks-popover" role="menu">
				<div class="blocks-popover-card">
					<div class="blocks-popover-header">
						<h3 class="blocks-popover-title"><?php esc_html_e( 'Choose Your License', 'blocks' ); ?></h3>
						<div class="blocks-discount-badge">
							<?php /* translators: %d: discount percentage */ ?>
							NOW<?php echo esc_html( (string) $discount ); ?> · <?php echo esc_html( sprintf( __( '%d%% off', 'blocks' ), $discount ) ); ?>
						</div>
					</div>
					<div class="blocks-tier-options">
						<?php foreach ( $variations as $index => $variation ) : ?>
							<?php
							$original_price   = $variation['price_raw'];
							$discounted_price = $original_price * ( ( 100 - $discount ) / 100 );
							$is_popular       = ( $index === $popular_index );
							?>
						<a href="<?php echo esc_url( $variation['url'] ); ?>" class="blocks-tier-option<?php echo $is_popular ? ' is-popular' : ''; ?>" role="menuitem" data-variation-id="<?php echo esc_attr( $variation['id'] ); ?>">
							<?php if ( $is_popular ) : ?>
							<span class="blocks-popular-tag"><?php esc_html_e( 'BEST VALUE', 'blocks' ); ?></span>
							<?php endif; ?>
							<div class="blocks-tier-info">
								<span class="blocks-tier-name"><?php echo esc_html( $variation['name'] ); ?></span>
								<span class="blocks-tier-sites"><?php esc_html_e( 'site license', 'blocks' ); ?></span>
							</div>
							<div class="blocks-tier-pricing">
								<span class="blocks-price-original">$<?php echo esc_html( number_format( $original_price, 2 ) ); ?></span>
								<span class="blocks-price-discounted">$<?php echo esc_html( number_format( $discounted_price, 2 ) ); ?> <span class="blocks-price-period">/yr</span></span>
							</div>
						</a>
						<?php endforeach; ?>
					</div>
					<div class="blocks-popover-footer">
						<p class="blocks-guarantee-text">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
							<?php esc_html_e( '14-day money-back guarantee', 'blocks' ); ?>
						</p>
					</div>
				</div>
				<div class="blocks-popover-arrow"></div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @param Blocks $block Block instance.
	 * @return string HTML output.
	 */
	public function get_dropdown_html( Blocks $block ): string {
		$product_id     = (int) $block->prop( 'banner_product_id' );
		$variation_ids  = $block->prop( 'banner_variation_ids' );
		$button_text    = $block->prop( 'banner_button_text' );
		$button_text    = $button_text ? $button_text : __( 'Shop Now', 'blocks' );
		$button_style   = $block->prop( 'banner_button_style' );
		$button_style   = $button_style ? $button_style : 'pill-rainbow-shimmer';
		$block_id       = (int) $block->id();
		$block_discount = $block->prop( 'banner_discount' ) ? (int) $block->prop( 'banner_discount' ) : 35;
		$discount       = class_exists( 'Blocks_Specials' ) ? Blocks_Specials::get_current_discount( $block_discount ) : $block_discount;

		if ( ! $product_id || empty( $variation_ids ) ) {
			return '';
		}

		if ( is_string( $variation_ids ) ) {
			$variation_ids = array_filter( array_map( 'absint', explode( ',', $variation_ids ) ) );
		}

		return $this->render_dropdown( $product_id, $variation_ids, $button_text, $button_style, $block_id, $discount );
	}

	/**
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_generate_coupon( WP_REST_Request $request ) {
		$variation_id  = $this->to_int( $request->get_param( 'variation_id' ) );
		$block_id      = $this->to_int( $request->get_param( 'block_id' ) );
		$authorization = $this->authorize_coupon_request( $block_id, $variation_id );

		if ( is_wp_error( $authorization ) ) {
			return $authorization;
		}

		return $this->mint_checkout_coupon( $authorization, $block_id, $variation_id );
	}

	/**
	 * @param int $product_id Variable product ID.
	 * @return array{period:string,ids:array<int,int>}
	 */
	public static function get_offer_plans( int $product_id ): array {
		$none    = array(
			'period' => '',
			'ids'    => array(),
		);
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : false;
		if ( ! $product instanceof WC_Product_Variable ) {
			return $none;
		}
		$groups = array();
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child instanceof WC_Product_Variation || 'publish' !== $child->get_status() ) {
				continue;
			}
			$period              = $child->get_meta( '_subscription_period' );
			$period              = is_string( $period ) && in_array( $period, array( 'day', 'week', 'month', 'year' ), true ) ? $period : '';
			$groups[ $period ][] = (int) $child_id;
		}
		foreach ( array( 'year', 'month', 'week', 'day', '' ) as $period ) {
			if ( isset( $groups[ $period ] ) ) {
				$ids = '' !== $period && isset( $groups[''] ) ? array_merge( $groups[ $period ], $groups[''] ) : $groups[ $period ];
				sort( $ids );
				return array(
					'period' => $period,
					'ids'    => $ids,
				);
			}
		}
		return $none;
	}

	/**
	 * @param bool|mixed $valid Whether the add-to-cart request is valid so far.
	 * @return bool|mixed
	 */
	public function keep_offer_coupon( $valid ) {
		if ( ! $valid || ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
			return $valid;
		}
		foreach ( WC()->cart->get_applied_coupons() as $code ) {
			$coupon_id = is_string( $code ) ? wc_get_coupon_id_by_code( $code ) : 0;
			if ( $coupon_id && $this->to_int( get_post_meta( $coupon_id, '_blocks_banner_product', true ) ) > 0 ) {

				WC()->session->set( 'blocks_banner_coupon', $code );
				break;
			}
		}
		return $valid;
	}

	/**
	 * @param string         $message Error message.
	 * @param int            $code    WooCommerce coupon error code.
	 * @param WC_Coupon|null $coupon  Coupon.
	 * @return string
	 */
	public function offer_plan_error( $message, $code, $coupon ) {
		if ( ! $coupon instanceof WC_Coupon || WC_Coupon::E_WC_COUPON_NOT_APPLICABLE !== (int) $code ) {
			return $message;
		}
		$product_id = $this->to_int( get_post_meta( $coupon->get_id(), '_blocks_banner_product', true ) );
		if ( $product_id <= 0 ) {
			return $message;
		}
		$names = array(
			'day'   => __( 'This offer applies to daily plans.', 'blocks' ),
			'week'  => __( 'This offer applies to weekly plans.', 'blocks' ),
			'month' => __( 'This offer applies to monthly plans.', 'blocks' ),
			'year'  => __( 'This offer applies to yearly plans.', 'blocks' ),
		);
		return $names[ self::get_offer_plans( $product_id )['period'] ] ?? $message;
	}

	public function handle_pricing_checkout(): void {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['blocks_pricing_offer'] ) ) {
			return;
		}
		$id    = is_scalar( $_GET['blocks_pricing_offer'] ) ? absint( $_GET['blocks_pricing_offer'] ) : 0;
		$nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		// phpcs:enable
		$result = $this->pricing_offer( $id, $nonce );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 403 ) );
		}
		$data = $result->get_data();
		if ( ! is_array( $data ) || ! isset( $data['checkout_url'] ) || ! is_string( $data['checkout_url'] ) ) {
			wp_die( esc_html__( 'Unable to prepare this offer.', 'blocks' ), '', array( 'response' => 500 ) );
		}
		wp_safe_redirect( $data['checkout_url'] );
		exit;
	}

	/** @return WP_REST_Response|WP_Error */
	public function pricing_offer( int $variation_id, string $nonce ) {
		$settings = new Blocks_Settings_Repository();
		$discount = class_exists( 'Blocks_Specials' ) ? (int) Blocks_Specials::get_current_discount( 0 ) : 0;
		if ( ! $settings->get_bool( 'blocks_pricing_enabled' ) || $discount <= 0 || $discount > 90
			|| ! wp_verify_nonce( $nonce, 'blocks-pricing-offer-' . $variation_id . '-' . $discount ) ) {
			return new WP_Error( 'invalid_offer', __( 'This offer has expired. Refresh the pricing page and try again.', 'blocks' ) );
		}
		if ( ! function_exists( 'wc_get_product' ) ) {
			return new WP_Error( 'invalid_offer', __( 'This offer is unavailable.', 'blocks' ) );
		}
		$variation = wc_get_product( $variation_id );
		$product   = $variation instanceof WC_Product_Variation ? wc_get_product( $variation->get_parent_id() ) : false;
		if ( ! $variation instanceof WC_Product_Variation || ! $product instanceof WC_Product
			|| 'publish' !== $product->get_status() || 'publish' !== $variation->get_status() || ! $variation->is_purchasable() ) {
			return new WP_Error( 'invalid_offer', __( 'This offer is unavailable.', 'blocks' ) );
		}
		if ( ! in_array( $variation_id, self::get_offer_plans( $product->get_id() )['ids'], true ) ) {
			return new WP_Error( 'invalid_offer', __( 'This offer does not apply to this plan.', 'blocks' ) );
		}
		return $this->mint_checkout_coupon(
			array(
				'product_id' => $product->get_id(),
				'discount'   => $discount,
				'expiry'     => '30M',
			),
			0,
			$variation_id
		);
	}

	/**
	 * @param array{product_id: int, discount: int, expiry: string} $authorization
	 * @return WP_REST_Response|WP_Error
	 */
	private function mint_checkout_coupon( array $authorization, int $block_id, int $variation_id ) {

		$ip = filter_input( INPUT_SERVER, 'REMOTE_ADDR', FILTER_VALIDATE_IP );
		if ( ! is_string( $ip ) ) {
			$ip = filter_var( (string) getenv( 'REMOTE_ADDR' ), FILTER_VALIDATE_IP );
		}
		$ip         = is_string( $ip ) && '' !== $ip ? $ip : 'unknown';
		$rate_key   = 'blocks_coupon_rate_' . substr( wp_hash( $ip ), 0, 12 );
		$rate_count = $this->to_int( get_transient( $rate_key ) );

		if ( $rate_count >= 3 ) {
			return new WP_Error( 'rate_limited', __( 'Too many coupon requests. Try again later.', 'blocks' ), array( 'status' => 429 ) );
		}

		set_transient( $rate_key, $rate_count + 1, HOUR_IN_SECONDS );

		$product_id = $authorization['product_id'];
		$discount   = $authorization['discount'];
		$expiry     = $authorization['expiry'];

		$coupon_code = $this->generate_coupon_code( $discount, $expiry );

		$coupon_id = $this->create_woocommerce_coupon( $coupon_code, $discount, $expiry, $block_id, $product_id, $variation_id );

		if ( ! $coupon_id ) {
			return new WP_Error( 'coupon_failed', __( 'Failed to create coupon.', 'blocks' ), array( 'status' => 500 ) );
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'blocks_banner_coupon', $coupon_code );
		}

		$checkout_url = $this->build_checkout_url( $variation_id, $coupon_code );

		return new WP_REST_Response(
			array(
				'success'      => true,
				'coupon_code'  => $coupon_code,
				'checkout_url' => $checkout_url,
				'discount'     => $discount,
				'expiry'       => $expiry,
			),
			200
		);
	}

	/**
	 * @param int $block_id     Blocks post ID.
	 * @param int $variation_id WooCommerce variation ID.
	 * @return array{product_id: int, discount: int, expiry: string}|WP_Error
	 */
	private function authorize_coupon_request( int $block_id, int $variation_id ) {
		$post = get_post( $block_id );
		if ( ! $post instanceof WP_Post || Blocks::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'invalid_banner', __( 'This banner offer is unavailable.', 'blocks' ), array( 'status' => 403 ) );
		}

		if ( 1 !== $this->to_int( get_post_meta( $block_id, '_blocks_banner_enabled', true ) ) ) {
			return new WP_Error( 'invalid_banner', __( 'This banner offer is unavailable.', 'blocks' ), array( 'status' => 403 ) );
		}

		$block = Blocks::get_instance( $post );
		if ( ! $block instanceof Blocks ) {
			return new WP_Error( 'invalid_banner', __( 'This banner offer is unavailable.', 'blocks' ), array( 'status' => 403 ) );
		}

		$product_id    = absint( $block->prop( 'banner_product_id' ) );
		$variation_ids = $this->normalize_variation_ids( $block->prop( 'banner_variation_ids' ) );
		if ( $product_id <= 0 || ! in_array( $variation_id, $variation_ids, true ) ) {
			return new WP_Error( 'invalid_variation', __( 'This product option is unavailable.', 'blocks' ), array( 'status' => 403 ) );
		}

		$product   = wc_get_product( $product_id );
		$variation = wc_get_product( $variation_id );
		if (
			! $product instanceof WC_Product
			|| 'publish' !== $product->get_status()
			|| ! $variation instanceof WC_Product_Variation
			|| $product_id !== $variation->get_parent_id()
			|| 'publish' !== $variation->get_status()
			|| ! $variation->is_purchasable()
		) {
			return new WP_Error( 'invalid_variation', __( 'This product option is unavailable.', 'blocks' ), array( 'status' => 403 ) );
		}

		if ( ! in_array( $variation_id, self::get_offer_plans( $product_id )['ids'], true ) ) {
			return new WP_Error( 'invalid_variation', __( 'This offer does not apply to this plan.', 'blocks' ), array( 'status' => 403 ) );
		}

		$block_discount = $this->to_int( $block->prop( 'banner_discount' ) );
		$block_discount = $block_discount > 0 ? $block_discount : 35;
		$block_discount = max( 5, min( 90, $block_discount ) );
		$discount       = class_exists( 'Blocks_Specials' ) ? Blocks_Specials::get_current_discount( $block_discount ) : $block_discount;
		$discount       = max( 5, min( 90, $discount ) );
		$expiry         = $this->normalize_expiry( $block->prop( 'banner_expiry' ) );

		return array(
			'product_id' => $product_id,
			'discount'   => $discount,
			'expiry'     => $expiry,
		);
	}

	/**
	 * @param mixed $value Saved variation IDs.
	 * @return int[]
	 */
	private function normalize_variation_ids( $value ): array {
		$values = is_array( $value ) ? $value : ( is_string( $value ) ? explode( ',', $value ) : array() );
		$ids    = array();

		foreach ( $values as $candidate ) {
			$id = is_scalar( $candidate ) ? absint( $candidate ) : 0;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/** @param mixed $value Saved expiry value. */
	private function normalize_expiry( $value ): string {
		$expiry = is_string( $value ) ? $value : '';

		return in_array( $expiry, array( '30M', '1H', '2H', '3H', '24H' ), true ) ? $expiry : '2H';
	}

	/**
	 * @param int    $discount Discount percentage.
	 * @param string $expiry   Expiry duration (30M, 1H, 2H, 3H, 24H).
	 * @return string
	 */
	private function generate_coupon_code( int $discount, string $expiry ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $expiry reserved for future coupon expiry logic.
		$prefix = 'NOW' . $discount;

		$source_tag = class_exists( 'Blocks_Specials' ) ? Blocks_Specials::get_source_tag() : 'FULL';

		$date_code = wp_date( 'ymd' );

		$hash = strtoupper( substr( bin2hex( random_bytes( 2 ) ), 0, 4 ) );

		return "{$prefix}-{$source_tag}-{$date_code}-{$hash}";
	}

	/**
	 * @param string $code     Coupon code.
	 * @param int    $discount Discount percentage.
	 * @param string $expiry   Expiry duration (30M, 1H, 2H, 3H, 24H).
	 * @param int    $block_id     Source block ID.
	 * @param int    $product_id   Authorized parent product ID.
	 * @param int    $variation_id Authorized variation ID.
	 * @return int|null Coupon ID or null on failure.
	 */
	private function create_woocommerce_coupon( string $code, int $discount, string $expiry, int $block_id, int $product_id, int $variation_id ): ?int {
		$authorized_ids = array( $variation_id > 0 ? $variation_id : $product_id );
		if ( $variation_id > 0 ) {
			$plans = self::get_offer_plans( $product_id )['ids'];
			if ( in_array( $variation_id, $plans, true ) ) {
				$authorized_ids = $plans;
			}
		}
		$existing_id = wc_get_coupon_id_by_code( $code );
		if ( $existing_id ) {
			$existing        = new WC_Coupon( $existing_id );
			$existing_source = $this->to_int( get_post_meta( $existing_id, '_blocks_banner_source', true ) );
			$existing_ids    = array_map( 'absint', $existing->get_product_ids() );
			sort( $existing_ids );
			if ( $block_id === $existing_source && $authorized_ids === $existing_ids ) {
				return $existing_id;
			}

			return null;
		}

		$expiry_seconds = $this->parse_expiry_to_seconds( $expiry );
		$expiry_time    = time() + $expiry_seconds;

		$discount_type = 'percent';
		if ( class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $variation_id ) ) {
			$discount_type = 'recurring_percent';
		}

		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( $discount_type );
		$coupon->set_amount( $discount );
		$coupon->set_description( sprintf( 'Banner CTA - %d%% Off (Block #%d)', $discount, $block_id ) );
		$coupon->set_date_expires( $expiry_time );
		$coupon->set_individual_use( true );
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		$coupon->set_free_shipping( false );
		$coupon->set_product_ids( $authorized_ids );

		$coupon_id = $coupon->save();

		if ( $coupon_id ) {
			update_post_meta( $coupon_id, '_blocks_banner_source', $block_id );
			update_post_meta( $coupon_id, '_blocks_banner_product', $product_id );
			update_post_meta( $coupon_id, '_blocks_banner_variation', $variation_id );
			update_post_meta( $coupon_id, '_created_timestamp', time() );

			if ( 'recurring_percent' === $discount_type ) {
				update_post_meta( $coupon_id, '_wcs_number_payments', '1' );
			}
		}

		return $coupon_id ? $coupon_id : null;
	}

	/**
	 * @param string $expiry Expiry duration (30M, 1H, 2H, 3H, 24H).
	 * @return int Seconds.
	 */
	private function parse_expiry_to_seconds( string $expiry ): int {
		$map = array(
			'30M' => 30 * MINUTE_IN_SECONDS,
			'1H'  => HOUR_IN_SECONDS,
			'2H'  => 2 * HOUR_IN_SECONDS,
			'3H'  => 3 * HOUR_IN_SECONDS,
			'24H' => DAY_IN_SECONDS,
		);

		return $map[ $expiry ] ?? ( 2 * HOUR_IN_SECONDS );
	}

	/**
	 * @param int    $variation_id Variation ID.
	 * @param string $coupon_code  Coupon code.
	 * @return string Checkout URL.
	 */
	private function build_checkout_url( int $variation_id, string $coupon_code ): string {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return wc_get_checkout_url();
		}

		$url = add_query_arg(
			array(
				'add-to-cart'   => $variation->get_parent_id(),
				'variation_id'  => $variation_id,
				'blocks_coupon' => $coupon_code,
			),
			wc_get_checkout_url()
		);

		return $url;
	}


	public function capture_coupon_from_url(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['blocks_coupon'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$coupon_code = is_string( $_GET['blocks_coupon'] ) ? sanitize_text_field( wp_unslash( $_GET['blocks_coupon'] ) ) : '';

		if ( empty( $coupon_code ) ) {
			return;
		}

		if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->has_discount( $coupon_code ) ) {
			$this->clear_pending_coupon();
			return;
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'blocks_banner_coupon', $coupon_code );
		}

		if ( ! headers_sent() ) {
			setcookie( 'blocks_banner_coupon', $coupon_code, time() + HOUR_IN_SECONDS, '/', '', is_ssl(), true );
		}
	}


	public function apply_coupon_after_add_to_cart(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$coupon_code = $this->get_pending_coupon();

		if ( ! $coupon_code ) {
			return;
		}

		if ( WC()->cart->has_discount( $coupon_code ) ) {
			$this->clear_pending_coupon();
			return;
		}

		WC()->cart->apply_coupon( $coupon_code );

		$this->clear_pending_coupon();
	}

	/** @return string|null */
	private function get_pending_coupon(): ?string {
		$coupon_code = null;

		if ( function_exists( 'WC' ) && WC()->session ) {
			$session_coupon = WC()->session->get( 'blocks_banner_coupon' );
			$coupon_code    = is_string( $session_coupon ) ? $session_coupon : null;
		}

		if ( ! $coupon_code && isset( $_COOKIE['blocks_banner_coupon'] ) && is_string( $_COOKIE['blocks_banner_coupon'] ) ) {
			$coupon_code = sanitize_text_field( wp_unslash( $_COOKIE['blocks_banner_coupon'] ) );
		}

		return $coupon_code ? $coupon_code : null;
	}


	private function clear_pending_coupon(): void {
		unset( $_COOKIE['blocks_banner_coupon'] );
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->__unset( 'blocks_banner_coupon' );
		}

		if ( ! headers_sent() ) {
			setcookie( 'blocks_banner_coupon', '', time() - 3600, '/', '', is_ssl(), true );
		}
	}


	public function auto_apply_coupon(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$coupon_code = $this->get_pending_coupon();

		if ( ! $coupon_code ) {
			return;
		}

		$coupon = new WC_Coupon( $coupon_code );

		if ( ! $coupon->get_id() ) {
			$this->clear_pending_coupon();
			return;
		}

		$expiry = $coupon->get_date_expires();
		if ( $expiry && time() > $expiry->getTimestamp() ) {
			wc_add_notice(
				__( 'Your promotional coupon has expired. Please select a new offer from the banner.', 'blocks' ),
				'error'
			);
			$this->clear_pending_coupon();
			return;
		}

		if ( WC()->cart->has_discount( $coupon_code ) ) {
			$this->clear_pending_coupon();
			return;
		}

		$applied = WC()->cart->apply_coupon( $coupon_code );

		if ( $applied ) {
			$this->clear_pending_coupon();
		}
	}

	/** @param int $product_id Product ID. */
	public function clear_product_cache( int $product_id = 0 ): void {
		wp_cache_delete( 'variable_products', self::CACHE_GROUP );

		if ( $product_id ) {
			wp_cache_delete( 'variations_' . $product_id, self::CACHE_GROUP );
		}
	}

	/** @param string $hook_suffix Current admin page. */
	public function enqueue_admin_scripts( string $hook_suffix ): void {
		if ( ! $this->is_blocks_edit_page( $hook_suffix ) ) {
			return;
		}

		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		wp_localize_script(
			'blocks-admin',
			'blocksBannerProducts',
			array(
				'restUrl' => rest_url( 'blocks/v1/' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'selectProduct'    => __( 'Select a product...', 'blocks' ),
					'selectVariations' => __( 'Select variations to display', 'blocks' ),
					'loading'          => __( 'Loading...', 'blocks' ),
					'noProducts'       => __( 'No variable products found.', 'blocks' ),
					'noVariations'     => __( 'No variations found.', 'blocks' ),
					'inStock'          => __( 'In Stock', 'blocks' ),
					'outOfStock'       => __( 'Out of Stock', 'blocks' ),
				),
			)
		);
	}

	/**
	 * @param string $hook_suffix Current admin page.
	 * @return bool
	 */
	private function is_blocks_edit_page( string $hook_suffix ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		return 'block' === $page || 'blocks_page_block' === $hook_suffix;
	}

	/** @return string CSS styles. */
	public function get_dropdown_css(): string {
		return '
			.blocks-btn-dropdown-wrapper{position:relative;display:inline-block}
			.blocks-dropdown-menu{position:absolute;top:calc(100% + 8px);left:50%;transform:translateX(-50%) scale(0.95);background:#fff;border-radius:8px;box-shadow:0 4px 24px rgba(0,0,0,0.12),0 1px 3px rgba(0,0,0,0.08);width:350px;opacity:0;visibility:hidden;transition:all 0.2s ease;z-index:100;overflow:hidden;border:1px solid rgba(0,0,0,0.06)}
			.blocks-dropdown-menu.is-active{opacity:1;visibility:visible;transform:translateX(-50%) scale(1)}
			.blocks-dropdown-menu::before{content:"";position:absolute;top:-8px;left:50%;transform:translateX(-50%);border-left:8px solid transparent;border-right:8px solid transparent;border-bottom:8px solid #fff}
			.blocks-dropdown-option{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;color:#2a2a2a;text-decoration:none;font-size:14px;border-bottom:1px solid #f0f0f0;transition:background 0.15s ease}
			.blocks-dropdown-option:last-child{border-bottom:none}
			.blocks-dropdown-option:hover{background:#fafafa}
			.blocks-dropdown-option-name{font-weight:500;color:#2a2a2a;font-size:15px}
			.blocks-dropdown-option-pricing{text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:2px}
			.blocks-price-original{font-size:13px;color:#a0a0a0;text-decoration:line-through;font-weight:400}
			.blocks-price-discounted{font-size:17px;font-weight:600;color:#1a1a1a}
			.blocks-savings-badge{background:#f5f5f5;color:#666;font-size:11px;font-weight:500;padding:3px 8px;border-radius:3px;margin-top:2px;border:1px solid #e0e0e0}
		';
	}

	/** @return string JavaScript code. */
	public function get_dropdown_js(): string {
		return '
			document.addEventListener("DOMContentLoaded",function(){
				document.querySelectorAll(".blocks-btn-dropdown-wrapper").forEach(function(wrapper){
					var btn=wrapper.querySelector(".blocks-btn-cta");
					var menu=wrapper.querySelector(".blocks-dropdown-menu");
					if(!btn||!menu)return;
					btn.addEventListener("click",function(e){
						e.preventDefault();
						var isOpen=menu.classList.contains("is-active");
						document.querySelectorAll(".blocks-dropdown-menu").forEach(function(m){m.classList.remove("is-active")});
						if(!isOpen){menu.classList.add("is-active");btn.setAttribute("aria-expanded","true")}
						else{btn.setAttribute("aria-expanded","false")}
					});
				});
				document.addEventListener("click",function(e){
					if(!e.target.closest(".blocks-btn-dropdown-wrapper")){
						document.querySelectorAll(".blocks-dropdown-menu").forEach(function(m){m.classList.remove("is-active")});
						document.querySelectorAll(".blocks-btn-cta").forEach(function(b){b.setAttribute("aria-expanded","false")});
					}
				});
			});
		';
	}
}
