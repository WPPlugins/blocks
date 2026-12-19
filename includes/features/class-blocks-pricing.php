<?php
/**
 * Variable-product pricing card grid.
 *
 * Two shortcodes:
 *   [blocks-pricing-special] — variations rendered with discount badge.
 *   [blocks-pricing]         — variations rendered at regular price.
 *
 * Discount % is read from Blocks_Specials::get_current_discount() so cards
 * always match the Specials engine. Site-specific values (anchor id, schema
 * URL, schema brand, aggregate rating, application category, operating
 * system, variation subtitle) are filter-overridable.
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * @since 026.05.11
 */
final class Blocks_Pricing {

	public const OPTION_CARD_IMAGE = 'blocks_pricing_card_image_enabled';

	const OPTION_ENABLED    = 'blocks_pricing_enabled';
	const OPTION_PRODUCT_ID = 'blocks_pricing_product_id';
	const SHORTCODE_REGULAR = 'blocks-pricing';
	const SHORTCODE_SPECIAL = 'blocks-pricing-special';

	/** @var string */
	private const SVG_CHECK = '<span class="check" aria-hidden="true"><svg aria-hidden="true" viewBox="0 0 2048 2048" fill="#00be28"><path d="M808 2053Q714 2053 654 1984L251 1517Q222 1484 211 1455Q200 1425 200 1392Q200 1317 250 1268Q300 1218 377 1218Q459 1218 512 1280L805 1623L1393 703Q1425 654 1461 633Q1497 613 1548 613Q1624 613 1675 662Q1726 711 1726 785Q1726 811 1718 840Q1709 868 1689 898L970 1973Q916 2053 808 2053Z"/></svg></span>';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @since 026.11.16
	 * @var array<int,string>
	 */
	private array $billing_attributes = array();

	/**
	 * @since 026.11.16
	 * @var int
	 */
	private int $plan_position = 0;

	/**
	 * @since 026.11.16
	 * @var bool
	 */
	private bool $card_offer = true;

	/**
	 * @since 026.11.17
	 * @var array{args:array<string,string>,variation_id:int}|array{}
	 */
	private array $switch = array();

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_ENABLED ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	/**
	 * @since 026.05.11
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_shortcodes' ), 15 );
		add_filter( 'woocommerce_subscriptions_switch_url', array( $this, 'switch_url' ), 10, 1 );
		add_filter( 'woocommerce_get_checkout_order_received_url', array( $this, 'switch_return_url' ), 10, 2 );
	}

	/**
	 * @since 026.05.11
	 * @return void
	 */
	public function register_shortcodes(): void {
		add_shortcode( self::SHORTCODE_REGULAR, array( $this, 'render_regular' ) );
		add_shortcode( self::SHORTCODE_SPECIAL, array( $this, 'render_special' ) );
	}

	/**
	 * @since 026.05.11
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_special( $atts = array() ): string {
		return $this->render( true, is_array( $atts ) ? $atts : array() );
	}

	/**
	 * @since 026.05.11
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_regular( $atts = array() ): string {
		return $this->render( false, is_array( $atts ) ? $atts : array() );
	}

	/**
	 * @since 026.05.11
	 * @param bool                $show_discount True for special render, false for regular.
	 * @param array<string,mixed> $atts          Shortcode attributes.
	 * @return string
	 */
	private function render( bool $show_discount, array $atts ): string {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Variable' ) ) {
			return '';
		}

		$product_id = $this->get_product_id( $atts );
		if ( $product_id <= 0 ) {
			return '';
		}

		$product = new WC_Product_Variable( $product_id );
		if ( ! $product->get_id() ) {
			return '';
		}

		$variations = $product->get_children();
		if ( empty( $variations ) ) {
			return '';
		}

		$this->switch = $this->get_switch_request( $product_id );
		if ( array() !== $this->switch ) {
			$show_discount = false;
		}

		$discount_pct = $show_discount ? $this->get_discount_pct() : 0.0;
		$row_class    = $show_discount ? 'row' : 'row wrpr-eqh';

		$anchor_id = $this->filtered_string( apply_filters( 'blocks_pricing_anchor_id', '' ) );

		$html = '';
		if ( '' !== $anchor_id ) {
			$html .= sprintf( '<span id="%s" class="anchor"></span>', esc_attr( $anchor_id ) );
		}
		$order    = isset( $atts['order'] ) && is_string( $atts['order'] ) ? sanitize_key( $atts['order'] ) : '';
		$filtered = apply_filters( 'blocks_pricing_order', $order, $product_id );
		$order    = is_string( $filtered ) ? $filtered : $order;
		$periods  = $this->group_by_billing_period( $variations, $order );
		$toggle   = count( $periods ) > 1;
		if ( $toggle ) {
			$html .= $this->render_billing_toggle( $product_id, $periods );
		}
		$html .= sprintf( '<div class="%s">', esc_attr( $row_class ) );

		$offers = array();

		$this->billing_attributes = $toggle ? $this->get_billing_attributes( $periods ) : array();

		$offer_ids = class_exists( 'Blocks_Banner_Products' ) ? Blocks_Banner_Products::get_offer_plans( $product_id )['ids'] : array();

		foreach ( $periods as $period => $period_variations ) {
			$ranks = $this->rank_by_price( $period_variations );
			foreach ( $period_variations as $variation_id ) {
				$variation_id        = (int) $variation_id;
				$this->plan_position = $ranks[ $variation_id ] ?? 0;
				$this->card_offer    = array() === $this->switch && ( ! $toggle || in_array( $variation_id, $offer_ids, true ) );
				$card_discount       = $this->card_offer ? $discount_pct : 0.0;
				$html               .= $this->render_variation( $variation_id, $card_discount, $show_discount, $product, $toggle ? (string) $period : '' );

				$variation  = new WC_Product_Variation( $variation_id );
				$price      = (float) $variation->get_price();
				$discounted = $price - ( $price * $card_discount / 100 );

				$description = (string) wp_strip_all_tags( (string) $variation->get_description() );
				$description = (string) preg_replace( '/[\r\n]+/', ' ', $description );
				$description = (string) preg_replace( '/\s+/', ' ', trim( $description ) );

				$image_id  = $this->resolve_image_id( $variation, $product );
				$image_url = $image_id ? (string) wp_get_attachment_url( $image_id ) : '';

				$offer = array(
					'@type'                   => 'Offer',
					'name'                    => implode( ' / ', $variation->get_variation_attributes() ),
					'description'             => $description,
					'price'                   => number_format( $discounted, 2, '.', '' ),
					'priceCurrency'           => get_woocommerce_currency(),
					'priceValidUntil'         => gmdate( 'Y-m-d', strtotime( '+90 days' ) ),
					'availability'            => 'https://schema.org/InStock',
					'url'                     => $this->filtered_string( apply_filters( 'blocks_pricing_schema_offer_url', home_url( '/#pricing' ) ) ),

					'sku'                     => (string) ( $variation->get_sku() !== '' ? $variation->get_sku() : 'chimpmatic-pro-' . $variation_id ),
					'hasMerchantReturnPolicy' => (array) apply_filters(
						'blocks_pricing_schema_return_policy',
						array(
							'@type'                => 'MerchantReturnPolicy',
							'applicableCountry'    => 'US',
							'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
						)
					),
					'shippingDetails'         => (array) apply_filters(
						'blocks_pricing_schema_shipping_details',
						array(
							'@type'               => 'OfferShippingDetails',
							'shippingRate'        => array(
								'@type'    => 'MonetaryAmount',
								'value'    => '0',
								'currency' => 'USD',
							),
							'shippingDestination' => array(
								'@type'          => 'DefinedRegion',
								'addressCountry' => 'US',
							),
							'deliveryTime'        => array(
								'@type'        => 'ShippingDeliveryTime',
								'handlingTime' => array(
									'@type'    => 'QuantitativeValue',
									'minValue' => 0,
									'maxValue' => 0,
									'unitCode' => 'DAY',
								),
								'transitTime'  => array(
									'@type'    => 'QuantitativeValue',
									'minValue' => 0,
									'maxValue' => 0,
									'unitCode' => 'DAY',
								),
							),
						)
					),
				);
				if ( '' !== $image_url ) {
					$offer['image'] = $image_url;
				}
				$offers[] = $offer;
			}
		}

		$html .= $this->render_schema( $product, $offers );
		$html .= '</div>';
		if ( $toggle ) {
			$html .= '</div>';
		}
		$html .= $this->render_footer();

		do_action( 'blocks_pricing_rendered', $product_id, $offers, $show_discount );

		return $html;
	}

	/**
	 * @since 026.05.11
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return int
	 */
	private function get_product_id( array $atts ): int {
		$from_attr   = isset( $atts['product_id'] ) && is_numeric( $atts['product_id'] ) ? (int) $atts['product_id'] : 0;
		$from_option = $this->settings->get_int( self::OPTION_PRODUCT_ID, 0 );
		$default     = $from_attr > 0 ? $from_attr : $from_option;
		return $this->filtered_int( apply_filters( 'blocks_pricing_product_id', $default ) );
	}

	/**
	 * @since 026.05.11
	 * @return float
	 */
	private function get_discount_pct(): float {
		if ( class_exists( 'Blocks_Specials' ) ) {
			return (float) Blocks_Specials::get_current_discount( 0 );
		}
		return 0.0;
	}

	/**
	 * @since 026.05.11
	 * @param int   $variation_id WC variation post ID.
	 * @param float $discount_pct Discount percentage to apply (0 = no discount).
	 * @param bool  $show_discount Whether to show the discount badge / crossed-out price.
	 * @param WC_Product|null $parent Parent product, for the card image fallback.
	 * @param string $billing_period The card's billing period when the table has a billing toggle, else ''.
	 * @return string
	 */
	private function render_variation( int $variation_id, float $discount_pct, bool $show_discount, ?WC_Product $parent = null, string $billing_period = '' ): string {
		$variation = new WC_Product_Variation( $variation_id );
		if ( ! $variation->get_id() ) {
			return '';
		}

		$attributes = $variation->get_variation_attributes();
		$title      = implode( ' / ', $attributes );
		$plan_title = implode( ' / ', array_diff_key( $attributes, array_flip( $this->billing_attributes ) ) );
		$plan_title = '' !== $plan_title ? $plan_title : $title;
		$price      = (float) $variation->get_price();
		$symbol     = get_woocommerce_currency_symbol();
		$currency   = get_woocommerce_currency();
		$site_name  = (string) get_bloginfo( 'name' );

		$discounted  = $price - ( $price * $discount_pct / 100 );
		$price_parts = explode( '.', number_format( $discounted, 2, '.', '' ) );
		$dollars     = $price_parts[0];
		$cents       = $price_parts[1] ?? '00';

		$subtitle = $this->get_variation_subtitle( $variation, $plan_title );

		$wrapper_class = $show_discount
			? 'col-sm-4 prods'
			: sprintf( 'col-sm-4 eqh bxsh prods wrpr-pro-%d', $variation_id );
		if ( '' !== $billing_period ) {
			$wrapper_class .= ' blocks-billing-card is-billing-' . sanitize_html_class( $billing_period );
		}
		$plan_class   = $this->plan_position > 0 ? ' blocks-plan-' . $this->plan_position : '';
		$period_label = $this->get_period_label( $variation );

		$html = sprintf(
			'<div class="%s"><article class="plugin-box pro-%d%s" itemscope itemtype="https://schema.org/Product">',
			esc_attr( $wrapper_class ),
			$variation_id,
			esc_attr( $plan_class )
		);

		$html .= $this->render_card_image( $this->resolve_image_id( $variation, $parent ), $subtitle );

		$html .= '<header>';
		$html .= sprintf(
			'<h2 class="product-title" itemprop="name"><span class="pname product-subtitle">%s</span></h2>',
			esc_html( $subtitle )
		);
		$html .= '</header>';

		$html .= '<div class="price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">';

		if ( $show_discount && $this->card_offer ) {
			$html .= sprintf(
				'<span class="price-regular dollar"><span class="usd">%s</span><span class="amount">%s</span></span>',
				esc_html( $symbol ),
				esc_html( (string) $price )
			);
			$html .= sprintf(
				'<span class="price-current"><span class="usd" itemprop="priceCurrency" content="%s">%s</span><span class="dollars" itemprop="price" content="%s">%s</span><span class="cents">.%s</span></span><span class="period">/ %s</span>',
				esc_attr( $currency ),
				esc_html( $symbol ),
				esc_attr( number_format( $discounted, 2, '.', '' ) ),
				esc_html( $dollars ),
				esc_html( $cents ),
				esc_html( ucfirst( $period_label ) )
			);
			$html .= sprintf( '<span class="discount">Save %d%% Now!</span>', (int) $discount_pct );
		} else {
			$html .= sprintf(
				'<span class="price-current"><span class="usd" itemprop="priceCurrency" content="%s">%s</span><span class="dollars" itemprop="price" content="%s">%s</span><span class="period">/ %s</span></span>',
				esc_attr( $currency ),
				esc_html( $symbol ),
				esc_attr( number_format( $discounted, 2, '.', '' ) ),
				esc_html( $dollars ),
				esc_html( $period_label )
			);
		}

		$html .= '<meta itemprop="availability" content="https://schema.org/InStock">';
		$html .= sprintf(
			'<meta itemprop="priceValidUntil" content="%s">',
			esc_attr( gmdate( 'Y-m-d', strtotime( '+90 days' ) ) )
		);
		$html .= sprintf(
			'<link itemprop="url" href="%s">',
			esc_url( $this->filtered_string( apply_filters( 'blocks_pricing_schema_offer_url', home_url( '/#pricing' ) ) ) )
		);

		$html .= '</div>';

		$desc  = wp_kses_post( (string) $variation->get_description() );
		$desc  = str_replace( '<li>', '<li>' . self::SVG_CHECK, $desc );
		$html .= sprintf(
			'<div class="product-description" itemprop="description">%s</div>',
			$desc
		);

		$purchase_url   = home_url( '/?add-to-cart=' . $variation_id );
		$purchase_class = 'button btn btn-blue add_to_cart_button ajax_add_to_cart';
		if ( $show_discount && $discount_pct > 0 ) {
			$purchase_url   = wp_nonce_url(
				add_query_arg( 'blocks_pricing_offer', $variation_id, home_url( '/' ) ),
				'blocks-pricing-offer-' . $variation_id . '-' . (int) $discount_pct
			);
			$purchase_class = 'button btn btn-blue';
		}

		if ( array() !== $this->switch ) {
			$html .= $this->render_switch_action( $variation_id );
		} else {
			$html .= sprintf(
				'<p class="get-started"><a href="%s" title="Buy %s %s License" aria-label="Get %s — %s License" data-value="%s" data-quantity="1" data-product_id="%d" class="%s">Get %s</a></p>',
				esc_url( $purchase_url ),
				esc_attr( $site_name ),
				esc_attr( $title ),
				esc_attr( $site_name ),
				esc_attr( $title ),
				esc_attr( $title ),
				$variation_id,
				esc_attr( $purchase_class ),
				esc_html( $site_name )
			);
		}

		$html .= '</article></div>';

		return $html;
	}

	/**
	 * @since 026.11.17
	 * @param int $product_id Product the table shows.
	 * @return array{args:array<string,string>,variation_id:int}|array{}
	 */
	private function get_switch_request( int $product_id ): array {
		if ( ! function_exists( 'wcs_get_subscription' ) || ! function_exists( 'wcs_get_order_item' ) || ! is_user_logged_in() ) {
			return array();
		}
		$subscription_id = absint( $this->query_value( 'switch-subscription' ) );
		$item_id         = absint( $this->query_value( 'item' ) );
		$nonce           = $this->query_value( '_wcsnonce' );
		if ( $subscription_id <= 0 || $item_id <= 0 || '' === $nonce || ! wp_verify_nonce( $nonce, 'wcs_switch_request' ) ) {
			return array();
		}
		$subscription = wcs_get_subscription( $subscription_id );
		if ( ! $subscription || ! current_user_can( 'switch_shop_subscription', $subscription_id ) ) {
			return array();
		}
		$item = wcs_get_order_item( $item_id, $subscription );
		if ( ! $item instanceof WC_Order_Item_Product || (int) $item->get_product_id() !== $product_id ) {
			return array();
		}

		return array(
			'args'         => array(
				'switch-subscription' => (string) $subscription_id,
				'item'                => (string) $item_id,
				'_wcsnonce'           => $nonce,
			),
			'variation_id' => (int) $item->get_variation_id(),
		);
	}

	/**
	 * @since 026.11.17
	 * @param string $key Query argument.
	 * @return string
	 */
	private function query_value( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only; get_switch_request() verifies the WooCommerce Subscriptions nonce.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * @since 026.11.17
	 * @param int $variation_id Plan shown on the card.
	 * @return string
	 */
	private function render_switch_action( int $variation_id ): string {
		if ( array() === $this->switch ) {
			return '';
		}
		if ( $variation_id === $this->switch['variation_id'] ) {
			return sprintf( '<p class="get-started"><span class="button btn blocks-plan-current" aria-disabled="true">%s</span></p>', esc_html__( 'Your current plan', 'blocks' ) );
		}

		return sprintf(
			'<p class="get-started"><a href="%s" data-product_id="%d" class="button btn btn-blue blocks-plan-switch">%s</a></p>',
			esc_url( add_query_arg( array_merge( array( 'add-to-cart' => (string) $variation_id ), $this->switch['args'] ), wc_get_checkout_url() ) ),
			$variation_id,
			esc_html__( 'Switch to this plan', 'blocks' )
		);
	}

	/**
	 * @since 026.11.17
	 * @param mixed $url Switch link built by WooCommerce Subscriptions.
	 * @return mixed
	 */
	public function switch_url( $url ) {
		$page = apply_filters( 'blocks_pricing_switch_page_url', '' );
		if ( ! is_string( $url ) || ! is_string( $page ) || '' === $page ) {
			return $url;
		}
		$query_string = wp_parse_url( $url, PHP_URL_QUERY );
		$query        = array();
		wp_parse_str( is_string( $query_string ) ? $query_string : '', $query );
		$args = array();
		foreach ( array( 'switch-subscription', 'item', '_wcsnonce' ) as $key ) {
			if ( ! isset( $query[ $key ] ) || ! is_string( $query[ $key ] ) || '' === $query[ $key ] ) {
				return $url;
			}
			$args[ $key ] = rawurlencode( $query[ $key ] );
		}

		return add_query_arg( $args, $page );
	}

	/**
	 * @since 026.11.17
	 * @param mixed $url   Order received address.
	 * @param mixed $order Order just paid.
	 * @return mixed
	 */
	public function switch_return_url( $url, $order ) {
		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_order_contains_switch' ) || ! wcs_order_contains_switch( $order ) ) {
			return $url;
		}
		$target = apply_filters( 'blocks_pricing_switch_return_url', '', $order );
		if ( ! is_string( $target ) || '' === $target ) {
			return $url;
		}

		return add_query_arg( 'plan-switched', (string) $order->get_id(), $target );
	}

	/** @return int Attachment ID, or 0 when neither product carries an image. */
	private function resolve_image_id( WC_Product_Variation $variation, ?WC_Product $parent = null ): int {
		$image_id = (int) $variation->get_image_id( 'edit' );

		if ( $image_id <= 0 && $parent instanceof WC_Product ) {
			$image_id = (int) $parent->get_image_id();
		}

		return $image_id > 0 ? $image_id : 0;
	}


	private function render_card_image( int $image_id, string $subtitle ): string {
		if ( $image_id <= 0 ) {
			return '';
		}

		if ( ! $this->settings->get_bool( self::OPTION_CARD_IMAGE, false ) ) {
			return '';
		}

		$stored_alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		$alt        = is_string( $stored_alt ) ? trim( $stored_alt ) : '';
		if ( '' === $alt ) {
			$alt = $subtitle;
		}

		return (string) wp_get_attachment_image(
			$image_id,
			'full',
			false,
			array(
				'class'    => 'blocks-pricing-card-image',
				'itemprop' => 'image',
				'alt'      => $alt,
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}


	/**
	 * @since 026.11.16
	 * @param WC_Product_Variation $variation Plan.
	 * @return string
	 */
	private function get_billing_period( WC_Product_Variation $variation ): string {

		$period = $variation->get_meta( '_subscription_period' );
		return in_array( $period, array( 'day', 'week', 'month', 'year' ), true ) ? $period : 'year';
	}

	/**
	 * @since 026.11.16
	 * @param WC_Product_Variation $variation Plan.
	 * @return string
	 */
	private function get_period_label( WC_Product_Variation $variation ): string {
		$labels = array(
			'day'   => __( 'day', 'blocks' ),
			'week'  => __( 'week', 'blocks' ),
			'month' => __( 'month', 'blocks' ),
			'year'  => __( 'year', 'blocks' ),
		);
		return $labels[ $this->get_billing_period( $variation ) ];
	}

	/**
	 * @since 026.11.16
	 * @param array<int,int|string> $variations Variation IDs.
	 * @param string                $order      '' keeps the table's usual order; 'price' is cheapest first;
	 * @return array<string,array<int,int>>
	 */
	private function group_by_billing_period( array $variations, string $order = '' ): array {
		$groups = array();
		foreach ( array_reverse( $variations ) as $variation_id ) {
			$variation = new WC_Product_Variation( (int) $variation_id );
			if ( ! $variation->get_id() || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$groups[ $this->get_billing_period( $variation ) ][] = (int) $variation_id;
		}
		$sorted = array();
		foreach ( array( 'year', 'month', 'week', 'day' ) as $period ) {
			if ( ! isset( $groups[ $period ] ) ) {
				continue;
			}
			$ids = $groups[ $period ];
			if ( 'price' === $order || 'price-desc' === $order ) {
				$ranks = $this->rank_by_price( $ids );
				usort(
					$ids,
					static function ( int $a, int $b ) use ( $ranks, $order ): int {
						return 'price' === $order ? $ranks[ $a ] <=> $ranks[ $b ] : $ranks[ $b ] <=> $ranks[ $a ];
					}
				);
			}
			$sorted[ $period ] = $ids;
		}
		return $sorted;
	}

	/**
	 * @since 026.11.16
	 * @param array<int,int> $variation_ids Plans of one billing period.
	 * @return array<int,int> Variation ID => rank.
	 */
	private function rank_by_price( array $variation_ids ): array {
		$prices = array();
		foreach ( array_values( $variation_ids ) as $index => $variation_id ) {
			$prices[ (int) $variation_id ] = array( (float) ( new WC_Product_Variation( (int) $variation_id ) )->get_price(), $index );
		}
		uasort(
			$prices,
			static function ( array $a, array $b ): int {
				return $a <=> $b;
			}
		);
		$ranks = array();
		$rank  = 0;
		foreach ( array_keys( $prices ) as $variation_id ) {
			$ranks[ (int) $variation_id ] = ++$rank;
		}
		return $ranks;
	}

	/**
	 * @since 026.11.16
	 * @param array<string,array<int,int>> $periods Plans by billing period.
	 * @return array<int,string>
	 */
	private function get_billing_attributes( array $periods ): array {
		$groups = array_values( $periods );
		if ( count( $groups ) < 2 || empty( $groups[0][0] ) || empty( $groups[1][0] ) ) {
			return array();
		}
		$first  = ( new WC_Product_Variation( $groups[0][0] ) )->get_variation_attributes();
		$second = ( new WC_Product_Variation( $groups[1][0] ) )->get_variation_attributes();
		$keys   = array();
		foreach ( $first as $key => $value ) {
			if ( ( $second[ $key ] ?? null ) !== $value ) {
				$keys[] = (string) $key;
			}
		}
		return $keys;
	}

	/**
	 * @since 026.11.16
	 * @param array<string,array<int,int>> $periods Plans by billing period.
	 * @return array{pct:int,up_to:bool}
	 */
	private function get_period_saving( array $periods ): array {
		$per_year = array(
			'day'   => 365,
			'week'  => 52,
			'month' => 12,
			'year'  => 1,
		);
		$keys     = array_keys( $periods );
		$long     = (string) reset( $keys );
		$short    = (string) end( $keys );
		$savings  = array();
		foreach ( $periods[ $long ] as $index => $long_id ) {
			if ( ! isset( $periods[ $short ][ $index ] ) ) {
				continue;
			}
			$long_year  = (float) ( new WC_Product_Variation( $long_id ) )->get_price() * $per_year[ $long ];
			$short_year = (float) ( new WC_Product_Variation( $periods[ $short ][ $index ] ) )->get_price() * $per_year[ $short ];
			if ( $short_year > 0 && $long_year < $short_year ) {

				$savings[] = (int) floor( round( ( 1 - $long_year / $short_year ) * 100, 4 ) );
			}
		}
		if ( array() === $savings ) {
			return array(
				'pct'   => 0,
				'up_to' => false,
			);
		}
		return array(
			'pct'   => (int) max( $savings ),
			'up_to' => min( $savings ) !== max( $savings ),
		);
	}

	/**
	 * @since 026.11.16
	 * @param int                          $product_id Product ID, for unique input names.
	 * @param array<string,array<int,int>> $periods    Plans by billing period.
	 * @return string
	 */
	private function render_billing_toggle( int $product_id, array $periods ): string {
		$names  = array(
			'day'   => __( 'Daily', 'blocks' ),
			'week'  => __( 'Weekly', 'blocks' ),
			'month' => __( 'Monthly', 'blocks' ),
			'year'  => __( 'Yearly', 'blocks' ),
		);
		$keys   = array_keys( $periods );
		$long   = (string) reset( $keys );
		$saving = $this->get_period_saving( $periods );
		$group  = 'blocks-billing-' . $product_id;

		$css  = '.blocks-billing{display:block}'
			. '.blocks-billing-input{position:absolute;opacity:0;pointer-events:none}'
			. '.blocks-billing-toggle{display:flex;justify-content:center;margin:0 0 28px}'
			. '.blocks-billing-toggle-inner{display:inline-flex;gap:4px;padding:4px;border-radius:999px;background:#e9eef1}'
			. '.blocks-billing-toggle label{display:inline-flex;align-items:center;gap:8px;margin:0;padding:8px 18px;border-radius:999px;font-size:15px;font-weight:600;line-height:1.2;color:#526d7c;cursor:pointer;transition:background-color .15s ease,color .15s ease,box-shadow .15s ease}'
			. '.blocks-billing-toggle label:hover{color:#1a212b}'
			. '.blocks-billing-save{padding:2px 8px;border-radius:999px;background:#1a212b;color:#fff;font-size:12px;font-weight:600}';
		$html = '';
		foreach ( $keys as $period ) {
			$period = sanitize_html_class( (string) $period );
			$id     = $group . '-' . $period;
			$css   .= sprintf( '#%1$s:checked~.blocks-billing-toggle label[for="%1$s"]{background:#fff;color:#1a212b;box-shadow:0 1px 3px rgba(26,33,43,.15)}', $id )
				. sprintf( '#%1$s:focus-visible~.blocks-billing-toggle label[for="%1$s"]{outline:2px solid #1a212b;outline-offset:2px}', $id )
				. sprintf( '#%s:not(:checked)~.row .is-billing-%s{display:none}', $id, $period );
			$html  .= sprintf(
				'<input type="radio" class="blocks-billing-input" name="%s" id="%s" value="%s"%s>',
				esc_attr( $group ),
				esc_attr( $id ),
				esc_attr( $period ),
				$period === $long ? ' checked' : ''
			);
		}
		$html .= '<div class="blocks-billing-toggle" role="group" aria-label="' . esc_attr__( 'Billing period', 'blocks' ) . '"><div class="blocks-billing-toggle-inner">';
		foreach ( array_reverse( $keys ) as $period ) {
			$period = sanitize_html_class( (string) $period );
			$badge  = '';
			if ( $period === $long && $saving['pct'] > 0 ) {
				$text = $saving['up_to']
					/* translators: %d: largest percentage saved by paying for the longer billing period. */
					? sprintf( __( 'Save up to %d%%', 'blocks' ), $saving['pct'] )
					/* translators: %d: percentage saved by paying for the longer billing period. */
					: sprintf( __( 'Save %d%%', 'blocks' ), $saving['pct'] );
				$badge = '<span class="blocks-billing-save">' . esc_html( $text ) . '</span>';
			}
			$html .= sprintf( '<label for="%s">%s%s</label>', esc_attr( $group . '-' . $period ), esc_html( $names[ $period ] ), $badge );
		}
		$html .= '</div></div>';

		return '<div class="blocks-billing"><style>' . $css . '</style>' . $html;
	}

	private function get_variation_subtitle( WC_Product_Variation $variation, string $title ): string {
		$default = $title . ' License';
		return $this->filtered_string( apply_filters( 'blocks_pricing_variation_subtitle', $default, $variation, $title ) );
	}

	/**
	 * @since 026.05.11
	 * @param WC_Product_Variable      $product Main variable product.
	 * @param array<int,array<string,mixed>> $offers Offer entries built during render().
	 * @return string
	 */
	private function render_schema( WC_Product_Variable $product, array $offers ): string {

		$schema_type = $this->filtered_string( apply_filters( 'blocks_pricing_schema_type', 'Product' ) );
		$schema_url  = $this->filtered_string( apply_filters( 'blocks_pricing_schema_url', home_url() ) );
		$brand       = $this->filtered_string( apply_filters( 'blocks_pricing_schema_brand_name', (string) get_bloginfo( 'name' ) ) );

		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => $schema_type,
			'@id'         => $schema_url . '#product-' . $product->get_id(),
			'name'        => $product->get_name(),
			'url'         => $schema_url,
			'description' => wp_strip_all_tags( (string) $product->get_short_description() ),
			'brand'       => array(
				'@type' => 'Organization',
				'name'  => $brand,
			),
		);

		$image_url = (int) $product->get_image_id() > 0
			? (string) wp_get_attachment_url( (int) $product->get_image_id() )
			: '';
		if ( '' === $image_url ) {
			foreach ( $offers as $offer ) {
				if ( isset( $offer['image'] ) && is_string( $offer['image'] ) && '' !== $offer['image'] ) {
					$image_url = $offer['image'];
					break;
				}
			}
		}
		if ( '' !== $image_url ) {
			$schema['image'] = $image_url;
		}

		$rating = apply_filters( 'blocks_pricing_schema_aggregate_rating', null );
		if ( is_array( $rating ) && isset( $rating['ratingValue'], $rating['reviewCount'] )
			&& is_numeric( $rating['ratingValue'] ) && is_numeric( $rating['reviewCount'] )
			&& (int) $rating['reviewCount'] > 0
		) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (string) $rating['ratingValue'],
				'reviewCount' => (string) (int) $rating['reviewCount'],
			);
		}

		$schema['offers'] = $offers;

		return sprintf(
			'<script type="application/ld+json">%s</script>',
			(string) wp_json_encode( $schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES )
		);
	}

	/**
	 * @since 026.05.11
	 * @return string
	 */
	private function render_footer(): string {
		$html  = '<div class="row"><div class="col-sm-12">';
		$html .= '<div class="divider h30"></div>';

		if ( class_exists( 'Blocks_Geo_Popup' ) ) {
			$html .= Blocks_Geo_Popup::build_payment_icons();
		}

		$html .= '<p class="prices tac">** Prices shown here are in US dollars.</p>';
		$html .= '</div></div>';

		return $html;
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private function filtered_string( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * @param mixed $value
	 * @return int
	 */
	private function filtered_int( $value ): int {
		return is_scalar( $value ) || is_array( $value ) ? (int) $value : 0;
	}
}
