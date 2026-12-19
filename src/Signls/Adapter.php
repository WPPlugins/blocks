<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Signls;

use RenzoJohnson\Blocks\LiveChat\ProviderIdValidator;

\defined( 'ABSPATH' ) || exit;

/**
 * Supplies the closed, aggregate Blocks product snapshot.
 *
 * Every emitted dimension is defined below. Option values are reduced to
 * booleans at the boundary, and no content, identifiers, secrets, errors,
 * commerce records, or visitor activity can enter the snapshot.
 */
final class Adapter implements \Signls\Sdk\V1\ProductAdapterInterface {

	private \Blocks_Settings_Repository $settings;
	private const INTEGRATIONS = array(
		'woocommerce',
		'woocommerce-subscriptions',
		'contact-form-7',
		'google-analytics-4',
		'olark',
		'crisp',
		'tawk',
	);

	private const FEATURES = array(
		'reusable_content',
		'site_variables',
		'content_transfer',
		'faq_content',
		'feature_content',
		'glossary_content',
		'release_content',
		'page_builders',
		'pricing',
		'coupons',
		'woo_checkout',
		'woo_orders',
		'woo_subscriptions',
		'ga4_configuration',
		'ga4_delivery',
		'cf7_anti_spam',
		'live_chat',
		'performance',
		'security',
		'hide_login',
		'svg_dependency',
		'compatibility',
		'lifecycle',
		'reliability',
	);

	private const COUPON_OPTIONS = array(
		'blocks_woo_coupon_category_enabled',
		'blocks_coupon_shortcode_enabled',
		'blocks_woo_checkout_coupon_enabled',
	);

	private const WOO_CHECKOUT_OPTIONS = array(
		'blocks_woo_checkout_message_before_enabled',
		'blocks_woo_checkout_message_after_enabled',
		'blocks_woo_checkout_remove_added_message_enabled',
		'blocks_woo_checkout_redirect_to_checkout_enabled',
		'blocks_woo_checkout_single_item_cart_enabled',
		'blocks_woo_checkout_redirect_to_account_enabled',
		'blocks_woo_checkout_coupon_enabled',
	);

	private const WOO_ORDER_OPTIONS = array(
		'blocks_woo_auto_complete_enabled',
		'blocks_woo_thank_you_enabled',
		'blocks_woo_email_bcc_enabled',
		'blocks_woo_email_subject_completed_enabled',
		'blocks_woo_email_subject_renewal_enabled',
		'blocks_woo_email_subject_cancelled_enabled',
	);

	private const WOO_SUBSCRIPTION_OPTIONS = array(
		'blocks_woo_upgrade_button_enabled',
		'blocks_woo_subscription_upcoming_enabled',
		'blocks_woo_subscription_fixer_enabled',
		'blocks_woo_subscription_email_enabled',
	);

	private const GA4_EVENT_OPTIONS = array(
		'blocks_ga4_404_enabled',
		'blocks_ga4_zaraz_enabled',
		'blocks_ga4_purchase_enabled',
		'blocks_ga4_add_to_cart_enabled',
		'blocks_ga4_remove_from_cart_enabled',
		'blocks_ga4_view_item_list_enabled',
		'blocks_ga4_select_content_enabled',
		'blocks_ga4_view_item_enabled',
		'blocks_ga4_begin_checkout_enabled',
	);

	private const PERFORMANCE_OPTIONS = array(
		'blocks_perf_disable_gutenberg',
		'blocks_perf_remove_global_styles',
		'blocks_perf_remove_jquery_migrate',
		'blocks_perf_disable_emoji',
		'blocks_perf_disable_speculation_rules',
		'blocks_perf_dequeue_img_auto_sizes',
		'blocks_perf_dequeue_block_css',
		'blocks_perf_dequeue_woo_css',
		'blocks_perf_dequeue_woo_block_css',
		'blocks_perf_dequeue_stripe_css',
		'blocks_perf_dequeue_classic_theme_styles',
		'blocks_perf_dequeue_woo_inline_css',
		'blocks_perf_dequeue_cart_fragments',
		'blocks_perf_dequeue_woo_noscript',
		'blocks_perf_dequeue_apfs',
		'blocks_perf_delay_analytics',
	);

	public function __construct( \Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function product_slug(): string {
		return Runtime::PRODUCT;
	}

	public function product_version(): string {
		return \defined( 'BLOCKS_VERSION' ) ? (string) BLOCKS_VERSION : 'unknown';
	}

	public function signal_sharing_enabled(): bool {
		return Runtime::enabled();
	}

	public function install_id(): string {
		return Runtime::install_id();
	}

	/** @return array<string, mixed> */
	public function contract(): array {
		return array(
			'snapshot_schema_version'   => 1,
			'snapshot_payload_revision' => 1,
			'integrations'              => self::INTEGRATIONS,
			'features'                  => self::FEATURES,
			'operations'                => array(),
			'companions'                => array(),
		);
	}

	/** @return array<string, mixed> */
	public function snapshot(): array {
		if ( ! $this->signal_sharing_enabled() ) {
			return array();
		}

		$states = $this->feature_states();
		$active = \count( \array_filter( $states ) );

		return array(
			'versions'         => array( 'wordpress' => \get_bloginfo( 'version' ) ),
			'is_multisite'     => \is_multisite(),
			'configured_units' => $active,
			'active_units'     => $active,
			'integrations'     => $this->integration_rows( $states ),
			'features'         => $this->feature_rows( $states ),
			'operation_health' => array(),
			'companions'       => array(),
		);
	}

	/** @return list<string> */
	public function observed_options(): array {
		return \array_values(
			\array_unique(
				\array_merge(
					array(
						'blocks_faq_enabled',
						'blocks_feature_enabled',
						'blocks_glossary_enabled',
						'blocks_release_enabled',
						'blocks_pricing_enabled',
						'blocks_ga4_ecommerce_enabled',
						'blocks_ga4_measurement_id',
						'blocks_honeypot_enabled',
						'blocks_cf7_keyword_filter_enabled',
						'blocks_livechat_enabled',
						'blocks_livechat_olark',
						'blocks_livechat_olark_id',
						'blocks_livechat_crisp',
						'blocks_livechat_crisp_id',
						'blocks_livechat_tawk',
						'blocks_livechat_tawk_id',
						'blocks_hide_login_enabled',
						'blocks_login_slug',
						'blocks_svg_upload_enabled',
					),
					self::COUPON_OPTIONS,
					self::WOO_CHECKOUT_OPTIONS,
					self::WOO_ORDER_OPTIONS,
					self::WOO_SUBSCRIPTION_OPTIONS,
					self::GA4_EVENT_OPTIONS,
					self::PERFORMANCE_OPTIONS
				)
			)
		);
	}

	/**
	 * @param array<string, bool> $features Feature states.
	 * @return list<array<string, int|string>>
	 */
	private function integration_rows( array $features ): array {
		$woocommerce   = \class_exists( 'WooCommerce' );
		$subscriptions = $woocommerce && \class_exists( 'WC_Subscriptions' );
		$cf7           = \class_exists( 'WPCF7_ContactForm' ) || \defined( 'WPCF7_VERSION' );
		$ga4           = $features['ga4_configuration'];
		$providers     = $this->provider_states();

		return array(
			$this->integration( 'woocommerce', $woocommerce, $features['coupons'] || $features['woo_checkout'] || $features['woo_orders'] ),
			$this->integration( 'woocommerce-subscriptions', $subscriptions, $features['woo_subscriptions'] ),
			$this->integration( 'contact-form-7', $cf7, $features['cf7_anti_spam'] ),
			$this->integration( 'google-analytics-4', $ga4, $features['ga4_delivery'] ),
			$this->integration( 'olark', $providers['olark'], $providers['olark'] ),
			$this->integration( 'crisp', $providers['crisp'], $providers['crisp'] ),
			$this->integration( 'tawk', $providers['tawk'], $providers['tawk'] ),
		);
	}

	/** @return array<string, int|string> */
	private function integration( string $slug, bool $configured, bool $active ): array {
		return array(
			'slug'              => $slug,
			'configured_units'  => $configured ? 1 : 0,
			'credential_units'  => 0,
			'oauth_units'       => 0,
			'api_key_units'     => 0,
			'destination_units' => $active ? 1 : 0,
			'mapping_count'     => 0,
			'attempts'          => 0,
			'successes'         => 0,
			'failures'          => 0,
		);
	}

	/**
	 * @param array<string, bool> $states Feature states.
	 * @return list<array{slug: string, configured_units: int, source: string}>
	 */
	private function feature_rows( array $states ): array {
		$rows = array();
		foreach ( self::FEATURES as $slug ) {
			$rows[] = array(
				'slug'             => $slug,
				'configured_units' => ! empty( $states[ $slug ] ) ? 1 : 0,
				'source'           => 'lite_config',
			);
		}
		return $rows;
	}

	/** @return array<string, bool> */
	private function feature_states(): array {
		$woocommerce   = \class_exists( 'WooCommerce' );
		$subscriptions = $woocommerce && \class_exists( 'WC_Subscriptions' );
		$cf7           = \class_exists( 'WPCF7_ContactForm' ) || \defined( 'WPCF7_VERSION' );
		$ga4           = $this->settings->get_bool( 'blocks_ga4_ecommerce_enabled' )
			&& 1 === \preg_match( '/^G-[A-Z0-9]+$/D', \strtoupper( $this->settings->get_string( 'blocks_ga4_measurement_id' ) ) );
		$providers     = $this->provider_states();

		return array(
			'reusable_content'  => true,
			'site_variables'    => true,
			'content_transfer'  => true,
			'faq_content'       => $this->settings->get_bool( 'blocks_faq_enabled' ),
			'feature_content'   => $this->settings->get_bool( 'blocks_feature_enabled' ),
			'glossary_content'  => $this->settings->get_bool( 'blocks_glossary_enabled' ),
			'release_content'   => $this->settings->get_bool( 'blocks_release_enabled' ),
			'page_builders'     => true,
			'pricing'           => $woocommerce && $this->settings->get_bool( 'blocks_pricing_enabled' ),
			'coupons'           => $woocommerce && $this->any_enabled( self::COUPON_OPTIONS ),
			'woo_checkout'      => $woocommerce && $this->any_enabled( self::WOO_CHECKOUT_OPTIONS ),
			'woo_orders'        => $woocommerce && $this->any_enabled( self::WOO_ORDER_OPTIONS ),
			'woo_subscriptions' => $subscriptions && $this->any_enabled( self::WOO_SUBSCRIPTION_OPTIONS ),
			'ga4_configuration' => $ga4,
			'ga4_delivery'      => $ga4 && $this->any_enabled( self::GA4_EVENT_OPTIONS ),
			'cf7_anti_spam'     => $cf7 && ( $this->settings->get_bool( 'blocks_honeypot_enabled' ) || $this->settings->get_bool( 'blocks_cf7_keyword_filter_enabled' ) ),
			'live_chat'         => \in_array( true, $providers, true ),
			'performance'       => $this->any_enabled( self::PERFORMANCE_OPTIONS ),
			'security'          => true,
			'hide_login'        => $this->settings->get_bool( 'blocks_hide_login_enabled' ) && '' !== $this->settings->get_string( 'blocks_login_slug' ),
			'svg_dependency'    => $this->settings->get_bool( 'blocks_svg_upload_enabled' ) && \Blocks_Svg_Upload::has_safe_svg_upload_pipeline(),
			'compatibility'     => true,
			'lifecycle'         => true,
			'reliability'       => true,
		);
	}

	/** @return array{olark: bool, crisp: bool, tawk: bool} */
	private function provider_states(): array {
		$master = $this->settings->get_bool( 'blocks_livechat_enabled' );
		$states = array();
		foreach ( array( 'olark', 'crisp', 'tawk' ) as $provider ) {
			$identifier          = $this->settings->get_string( 'blocks_livechat_' . $provider . '_id' );
			$states[ $provider ] = $master
				&& $this->settings->get_bool( 'blocks_livechat_' . $provider )
				&& ProviderIdValidator::is_valid( $provider, $identifier );
		}

		/** @var array{olark: bool, crisp: bool, tawk: bool} $states */
		return $states;
	}

	/** @param list<string> $options */
	private function any_enabled( array $options ): bool {
		foreach ( $options as $option ) {
			if ( $this->settings->get_bool( $option ) ) {
				return true;
			}
		}
		return false;
	}
}
