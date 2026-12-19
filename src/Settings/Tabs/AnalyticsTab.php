<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings\Tabs;

use RenzoJohnson\Blocks\Settings\FieldDefinition;
use RenzoJohnson\Blocks\Settings\FieldType;
use RenzoJohnson\Blocks\Settings\Requirement;
use RenzoJohnson\Blocks\Settings\SanitizerType;
use RenzoJohnson\Blocks\Settings\SectionDefinition;
use RenzoJohnson\Blocks\Settings\SettingDefinition;
use RenzoJohnson\Blocks\Settings\TabDefinition;
use RenzoJohnson\Blocks\Settings\TabProvider;

\defined( 'ABSPATH' ) || exit;

final class AnalyticsTab implements TabProvider {
	public function definition(): TabDefinition {
		return new TabDefinition(
			'analytics',
			\__( 'Analytics', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_analytics_identity',
					\__( 'GA4 Configuration', 'blocks' ),
					array( \__( 'Configure one Google Analytics 4 owner for this site.', 'blocks' ) ),
					array(
						$this->field( 'blocks_ga4_measurement_id', \__( 'GA4 Measurement ID', 'blocks' ), \__( 'Google Analytics 4 web-stream ID, for example G-ABC123XYZ.', 'blocks' ), FieldType::text(), 'string', '', SanitizerType::ga4_measurement_id(), array(), false, true, 'ga4_measurement_id' ),
						$this->checkbox( 'blocks_ga4_ecommerce_enabled', \__( 'GA4 Analytics', 'blocks' ), \__( 'Load the async Google tag and enabled analytics events. When disabled, Blocks loads no analytics assets and does not suppress another analytics owner.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_zaraz_enabled', \__( 'Cloudflare Zaraz Transport', 'blocks' ), \__( 'Send frontend analytics through the dedicated zaraz subdomain instead of loading gtag.js directly. Enable only after the proxied hostname and Zaraz GA4 tool are configured.', 'blocks' ) ),
						$this->field(
							'blocks_ga4_product_identifier',
							\__( 'Product Identification', 'blocks' ),
							\__( 'Choose the stable identifier sent for WooCommerce products. Changing it can split historical reports.', 'blocks' ),
							FieldType::select(),
							'string',
							'product_id',
							SanitizerType::ga4_product_identifier(),
							array(
								'options' => array(
									'product_id'  => \__( 'Product ID', 'blocks' ),
									'product_sku' => \__( 'Product SKU with prefixed ID fallback', 'blocks' ),
								),
							)
						),
						$this->checkbox( 'blocks_ga4_display_advertising_enabled', \__( 'Display Advertising Support', 'blocks' ), \__( 'Allow Google signals for advertising features. Leave off unless your consent and privacy policy cover this use.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_linker_allow_incoming_enabled', \__( 'Accept Incoming Linker Parameters', 'blocks' ), \__( 'Allow valid incoming Google linker parameters from configured cross-domain journeys.', 'blocks' ) ),
						$this->field( 'blocks_ga4_cross_domains', \__( 'Cross-Domain Tracking', 'blocks' ), \__( 'Comma-separated hostnames that belong to the same measured journey, for example example.com, checkout.example.com.', 'blocks' ), FieldType::text(), 'string', '', SanitizerType::ga4_domain_list() ),
					),
				),
				new SectionDefinition(
					'blocks_analytics_events',
					\__( 'Events', 'blocks' ),
					array( \__( 'Enable only the events required by this site.', 'blocks' ) ),
					array(
						$this->field( 'blocks_ga4_mp_api_secret', \__( 'GA4 Measurement Protocol API Secret', 'blocks' ), \__( 'Encrypted server credential used only for queued add-to-cart delivery. Create it in GA4 Admin → Data Streams → Measurement Protocol API secrets.', 'blocks' ), FieldType::secret(), 'string', '', SanitizerType::secret(), array(), true, false ),
						$this->checkbox( 'blocks_ga4_404_enabled', \__( 'Track 404 Errors', 'blocks' ), \__( 'Send the existing 404 Not Found analytics event on not-found pages.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_purchase_enabled', \__( 'Purchase Transactions', 'blocks' ), \__( 'Send one purchase event from a valid WooCommerce order-received page.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_add_to_cart_enabled', \__( 'Add to Cart Events', 'blocks' ), \__( 'Queue one server-side add_to_cart event after WooCommerce accepts an item. Requires the encrypted API secret.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_remove_from_cart_enabled', \__( 'Remove from Cart Events', 'blocks' ), \__( 'Send remove_from_cart when a shopper removes a known cart item.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_view_item_list_enabled', \__( 'Product Impressions', 'blocks' ), \__( 'Send view_item_list for WooCommerce lists and Blocks pricing cards in the visitor browser.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_select_content_enabled', \__( 'Product List Clicks', 'blocks' ), \__( 'Preserve the existing select_content event for product-list selections.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_view_item_enabled', \__( 'Product Detail Views', 'blocks' ), \__( 'Send view_item on a valid single-product page.', 'blocks' ) ),
						$this->checkbox( 'blocks_ga4_begin_checkout_enabled', \__( 'Checkout Process', 'blocks' ), \__( 'Send begin_checkout plus shipping and payment information events during checkout.', 'blocks' ) ),
					),
				),
			),
		);
	}

	/**
	 * @param array<string, mixed> $render_args Renderer arguments.
	 * @param bool|int|string $default_value
	 * @throws \TypeError When the contract is violated.
	 */
	private function field(
		string $option_name,
		string $label,
		string $description,
		FieldType $type,
		string $wp_type,
		$default_value,
		SanitizerType $sanitizer,
		array $render_args = array(),
		bool $sensitive = false,
		bool $exportable = true,
		?string $public_token = null
	): FieldDefinition {
		if ( ! ( \is_bool( $default_value ) || \is_int( $default_value ) || \is_string( $default_value ) ) ) {
			throw new \TypeError( 'Invalid type for $default_value.' );
		}
		return new FieldDefinition(
			$option_name,
			$label,
			$description,
			$type,
			array( new SettingDefinition( $option_name, $wp_type, $default_value, $sanitizer, $sensitive, $exportable, $public_token ) ),
			$render_args,
			Requirement::always(),
		);
	}

	private function checkbox( string $option_name, string $label, string $description ): FieldDefinition {
		return $this->field( $option_name, $label, $description, FieldType::checkbox(), 'boolean', false, SanitizerType::boolean() );
	}
}
