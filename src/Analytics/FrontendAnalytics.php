<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Analytics;

\defined( 'ABSPATH' ) || exit;

final class FrontendAnalytics {
	private \Blocks_Settings_Repository $settings;
	private MeasurementProtocolClient $transport;
	private const MEASUREMENT = 'blocks_ga4_measurement_id';
	private const ENABLED     = 'blocks_ga4_ecommerce_enabled';
	private const DELAYED     = 'blocks_perf_delay_analytics';
	private const ZARAZ       = 'blocks_ga4_zaraz_enabled';
	/** @var array<int, array{name:string,params:array<string,mixed>}> */
	private array $initial_events = array();

	public function __construct( \Blocks_Settings_Repository $settings, MeasurementProtocolClient $transport ) {
		$this->settings  = $settings;
		$this->transport = $transport;
	}

	public function register_hooks(): void {
		if ( \is_admin() || ( \function_exists( 'wp_get_current_user' ) && \current_user_can( 'manage_options' ) ) || ! $this->active() ) {
			return;
		}
		\add_filter( 'woocommerce_ga_disable_tracking', '__return_true' );
		\add_action( 'wp_enqueue_scripts', \Closure::fromCallable( array( $this, 'enqueue' ) ), 5 );
		\add_action( 'wp_enqueue_scripts', \Closure::fromCallable( array( $this, 'remove_legacy' ) ), 999 );
		\add_action( 'wp_footer', \Closure::fromCallable( array( $this, 'footer_config' ) ), 1 );
		\add_filter( 'script_loader_tag', \Closure::fromCallable( array( $this, 'zaraz_script_tag' ) ), 10, 2 );
		\add_action( 'woocommerce_add_to_cart', \Closure::fromCallable( array( $this, 'add_to_cart' ) ), 30, 6 );
		\add_action( 'blocks_pricing_rendered', \Closure::fromCallable( array( $this, 'pricing' ) ), 20, 3 );
	}

	private function active(): bool {
		return $this->settings->get_bool( self::ENABLED ) && 1 === \preg_match( '/^G-[A-Z0-9]+$/', \strtoupper( $this->settings->get_string( self::MEASUREMENT ) ) );
	}

	public function enqueue(): void {
		$measurement  = \strtoupper( $this->settings->get_string( self::MEASUREMENT ) );
		$dependencies = array();

		if ( $this->use_zaraz() ) {
			\wp_register_script( 'blocks-zaraz', 'https://' . $this->zaraz_host() . '/cdn-cgi/zaraz/i.js', array(), defined( 'BLOCKS_VERSION' ) ? BLOCKS_VERSION : '1.0.0', false );
			\wp_enqueue_script( 'blocks-zaraz' );
			$dependencies[] = 'blocks-zaraz';
			\wp_enqueue_script( 'blocks-analytics', \blocks_plugin_url( 'assets/js/blocks-analytics.js' ), $dependencies, defined( 'BLOCKS_VERSION' ) ? BLOCKS_VERSION : null, true );
			return;
		}

		\wp_register_script( 'blocks-analytics-stub', '', array(), defined( 'BLOCKS_VERSION' ) ? BLOCKS_VERSION : '1.0.0', false );
		\wp_add_inline_script( 'blocks-analytics-stub', 'window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments);};gtag("js",new Date);gtag("config",' . \wp_json_encode( $measurement ) . ');' );
		\wp_enqueue_script( 'blocks-analytics-stub' );
		$gtag_src = 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $measurement );
		if ( $this->settings->get_bool( self::DELAYED ) ) {
			\wp_add_inline_script( 'blocks-analytics-stub', $this->delayed_loader( $gtag_src ) );
		} else {
			\wp_register_script( 'blocks-google-tag', $gtag_src, array(), defined( 'BLOCKS_VERSION' ) ? BLOCKS_VERSION : null, false );
			\wp_enqueue_script( 'blocks-google-tag' );
		}
		\wp_enqueue_script( 'blocks-analytics', \blocks_plugin_url( 'assets/js/blocks-analytics.js' ), array( 'blocks-analytics-stub' ), defined( 'BLOCKS_VERSION' ) ? BLOCKS_VERSION : null, true );
	}

	public function zaraz_script_tag( string $tag, string $handle ): string {
		if ( 'blocks-zaraz' !== $handle ) {
			return $tag;
		}

		return \str_replace( '<script ', '<script referrerpolicy="origin" ', $tag );
	}


	private function delayed_loader( string $src ): string {
		return '(function(){var d=false;function g(){if(d){return;}d=true;'
			. 'var s=document.createElement("script");s.src=' . \wp_json_encode( $src ) . ';s.async=true;document.head.appendChild(s);}'
			. 'var e=["pointerdown","keydown","touchstart","wheel","scroll"],i;'
			. 'function o(){for(i=0;i<e.length;i++){removeEventListener(e[i],o,true);}g();}'
			. 'for(i=0;i<e.length;i++){addEventListener(e[i],o,{capture:true,passive:true});}'
			. 'if(!(navigator.connection&&navigator.connection.saveData)){'
			. 'addEventListener("load",function(){var c=window.requestIdleCallback||function(f){setTimeout(f,1);};c(function(){setTimeout(g,4000);});});'
			. '}})();';
	}

	private function use_zaraz(): bool {
		return $this->settings->get_bool( self::ZARAZ );
	}

	private function zaraz_host(): string {
		$site_host = \wp_parse_url( \home_url( '/' ), PHP_URL_HOST );
		$site_host = \is_string( $site_host ) ? \strtolower( \preg_replace( '/^www\./', '', $site_host ) ?? '' ) : '';
		$host      = \apply_filters( 'blocks_zaraz_host', 'zaraz.' . $site_host );
		$host      = \is_scalar( $host ) ? (string) $host : '';

		return 1 === \preg_match( '/^([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host ) ? $host : 'zaraz.invalid';
	}

	public function remove_legacy(): void {
		foreach ( array( 'woocommerce-google-analytics-integration', 'woocommerce-google-analytics-integration-data', 'woocommerce-google-analytics-integration-gtag', 'google-tag-manager', 'wc-blocks-google-analytics' ) as $handle ) {
			\wp_dequeue_script( $handle );
			\wp_deregister_script( $handle );
		}
	}

	public function footer_config(): void {
		$this->queue_context_events();

		$config = array(
			'measurementId' => \strtoupper( $this->settings->get_string( self::MEASUREMENT ) ),
			'transport'     => $this->use_zaraz() ? 'zaraz' : 'google_tag',
			'customEvents'  => ! $this->use_zaraz(),
			'currency'      => \function_exists( 'get_woocommerce_currency' ) ? \get_woocommerce_currency() : '',
			'events'        => array(
				'page_not_found'      => $this->enabled( 'blocks_ga4_404_enabled' ),
				'purchase'            => $this->enabled( 'blocks_ga4_purchase_enabled' ),
				'add_to_cart'         => $this->enabled( 'blocks_ga4_add_to_cart_enabled' ),
				'remove_from_cart'    => $this->enabled( 'blocks_ga4_remove_from_cart_enabled' ),
				'view_item_list'      => $this->enabled( 'blocks_ga4_view_item_list_enabled' ),
				'select_item'         => $this->enabled( 'blocks_ga4_select_content_enabled' ),
				'view_item'           => $this->enabled( 'blocks_ga4_view_item_enabled' ),
				'view_cart'           => $this->enabled( 'blocks_ga4_begin_checkout_enabled' ),
				'begin_checkout'      => $this->enabled( 'blocks_ga4_begin_checkout_enabled' ),
				'add_shipping_info'   => $this->enabled( 'blocks_ga4_begin_checkout_enabled' ),
				'add_payment_info'    => $this->enabled( 'blocks_ga4_begin_checkout_enabled' ),
				'view_search_results' => true,
				'select_content'      => true,
				'form_start'          => true,
				'form_submit'         => true,
				'generate_lead'       => true,
				'form_error'          => true,
				'scroll'              => true,
				'click'               => true,
				'file_download'       => true,
			),
			'initialEvents' => $this->initial_events,
		);
		\wp_add_inline_script( 'blocks-analytics', 'window.blocksAnalyticsConfig=' . \wp_json_encode( $config ) . ';', 'before' );
	}

	private function queue_context_events(): void {
		if ( $this->enabled( 'blocks_ga4_404_enabled' ) && \is_404() ) {
			$this->initial_events[] = array(
				'name'   => 'page_not_found',
				'params' => array( 'page_type' => '404' ),
			);
		}

		if ( \is_search() ) {
			$this->initial_events[] = array(
				'name'   => 'view_search_results',
				'params' => array( 'page_type' => 'search' ),
			);
		}

		if ( ! \function_exists( 'wc_get_product' ) ) {
			return;
		}

		if ( \function_exists( 'is_product' ) && \is_product() && $this->enabled( 'blocks_ga4_view_item_enabled' ) ) {
			$product = \wc_get_product( \get_queried_object_id() );
			if ( $product ) {
				$item                   = $this->product_item( $product, 1 );
				$this->initial_events[] = array(
					'name'   => 'view_item',
					'params' => array(
						'currency' => \get_woocommerce_currency(),
						'value'    => (float) $item['price'],
						'items'    => array( $item ),
					),
				);
			}
		}

		$cart = $this->cart_params();
		if ( \function_exists( 'is_cart' ) && \is_cart() && $cart ) {
			$this->initial_events[] = array(
				'name'   => 'view_cart',
				'params' => $cart,
			);
		}

		if ( \function_exists( 'is_checkout' ) && \is_checkout() && ! \is_order_received_page() && $cart ) {
			$this->initial_events[] = array(
				'name'   => 'begin_checkout',
				'params' => $cart,
			);
		}

		if ( \function_exists( 'is_order_received_page' ) && \is_order_received_page() && $this->enabled( 'blocks_ga4_purchase_enabled' ) ) {
			$query_order_id = \get_query_var( 'order-received' );
			$order_id       = \is_scalar( $query_order_id ) ? \absint( $query_order_id ) : 0;
			$order          = 0 < $order_id && \function_exists( 'wc_get_order' ) ? \wc_get_order( $order_id ) : false;
			if ( $order instanceof \WC_Order ) {
				$items = array();
				foreach ( $order->get_items() as $order_item ) {
					if ( ! $order_item instanceof \WC_Order_Item_Product ) {
						continue;
					}
					$product = $order_item->get_product();
					if ( $product instanceof \WC_Product ) {
						$items[] = $this->product_item( $product, max( 1, (int) $order_item->get_quantity() ) );
					}
				}
				$this->initial_events[] = array(
					'name'   => 'purchase',
					'params' => array(
						'transaction_id' => (string) $order->get_order_number(),
						'currency'       => (string) $order->get_currency(),
						'value'          => (float) $order->get_total(),
						'shipping'       => (float) $order->get_shipping_total(),
						'tax'            => (float) $order->get_total_tax(),
						'coupon'         => \implode( ',', $order->get_coupon_codes() ),
						'items'          => $items,
					),
				);
			}
		}
	}

	/** @return array<string, mixed> */
	private function cart_params(): array {
		if ( ! \function_exists( 'WC' ) || ! \WC()->cart ) {
			return array();
		}

		$items = array();
		foreach ( \WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'] ?? null;
			if ( $product && \is_object( $product ) ) {
				$items[] = $this->product_item( $product, max( 1, (int) ( $cart_item['quantity'] ?? 1 ) ) );
			}
		}

		return $items ? array(
			'currency' => \get_woocommerce_currency(),
			'value'    => (float) \WC()->cart->get_total( 'edit' ),
			'items'    => $items,
		) : array();
	}

	/** @return array<string, int|float|string> */
	private function product_item( object $product, int $quantity ): array {
		$sku = \method_exists( $product, 'get_sku' ) ? (string) $product->get_sku() : '';
		$id  = \method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;

		return array(
			'item_id'   => 'product_sku' === $this->settings->get_string( 'blocks_ga4_product_identifier' ) && '' !== $sku ? $sku : (string) $id,
			'item_name' => \method_exists( $product, 'get_name' ) ? (string) $product->get_name() : '',
			'item_sku'  => $sku,
			'price'     => \method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0,
			'quantity'  => $quantity,
		);
	}

	/**
	 * @param mixed $variation
	 * @param mixed $cart_data
	 */
	public function add_to_cart( string $key, int $product_id, int $quantity, int $variation_id, $variation, $cart_data ): void {
		unset( $key, $variation, $cart_data );
		if ( $this->use_zaraz() ) {
			return;
		}
		if ( ! \function_exists( 'wc_get_product' ) ) {
			return; }
		$product = \wc_get_product( $variation_id > 0 ? $variation_id : $product_id );
		if ( ! $product ) {
			return; }
		$qty = max( 1, $quantity );
		$this->transport->queue(
			'add_to_cart',
			array(
				'currency' => \get_woocommerce_currency(),
				'value'    => round( (float) $product->get_price() * $qty, 2 ),
				'items'    => array(
					array(
						'item_id'   => (string) $product->get_id(),
						'item_name' => (string) $product->get_name(),
						'price'     => (float) $product->get_price(),
						'quantity'  => $qty,
					),
				),
			)
		);
	}

	/** @param array<int|string, array<string, mixed>> $offers */
	public function pricing( int $product_id, array $offers, bool $discount ): void {
		unset( $product_id, $discount );
		$items = array();
		foreach ( $offers as $index => $offer ) {
			$sku     = isset( $offer['sku'] ) && is_scalar( $offer['sku'] ) ? (string) $offer['sku'] : (string) $index;
			$name    = isset( $offer['name'] ) && is_scalar( $offer['name'] ) ? (string) $offer['name'] : '';
			$price   = isset( $offer['price'] ) && is_numeric( $offer['price'] ) ? (float) $offer['price'] : 0.0;
			$items[] = array(
				'item_id'   => $sku,
				'item_name' => $name,
				'price'     => $price,
				'index'     => $index,
				'quantity'  => 1,
			);
		}
		if ( $items ) {
			$this->initial_events[] = array(
				'name'   => 'view_item_list',
				'params' => array(
					'item_list_id'   => 'pricing',
					'item_list_name' => 'Pricing',
					'items'          => $items,
				),
			); }
	}

	private function enabled( string $option ): bool {
		return $this->settings->get_bool( $option ); }
}
