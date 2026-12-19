<?php
/**
 * Blocks Plugin Bootstrap — Initialization Only
 *
 * All class loading handled by Blocks_Autoloader.
 * Procedural files loaded in blocks.php.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;


add_filter( 'widget_text', 'blocks_widget_text_filter', 9 );

Blocks_Plugin::instance();

Blocks_Capabilities::register_hooks();

$blocks_settings_repository   = new Blocks_Settings_Repository();
$blocks_signls_runtime        = new RenzoJohnson\Blocks\Signls\Runtime( $blocks_settings_repository );
$blocks_signls_runtime->register_hooks();
$blocks_livechat_id_migration = new RenzoJohnson\Blocks\LiveChat\LegacyProviderIdMigration();
$blocks_livechat_id_migration->migrate();
$blocks_analytics_migration = new RenzoJohnson\Blocks\Analytics\LegacyAnalyticsMigration();
$blocks_analytics_migration->migrate();
$blocks_secret_store = new RenzoJohnson\Blocks\Security\SecretStore();
$blocks_secret_store->migrate_option( 'blocks_ga4_mp_api_secret' );
$blocks_measurement_protocol_client = new RenzoJohnson\Blocks\Analytics\MeasurementProtocolClient( $blocks_settings_repository, $blocks_secret_store );
$blocks_frontend_analytics = new RenzoJohnson\Blocks\Analytics\FrontendAnalytics( $blocks_settings_repository, $blocks_measurement_protocol_client );
$blocks_variable_resolver = new RenzoJohnson\Blocks\Variables\VariableResolver(
	$blocks_settings_repository,
	RenzoJohnson\Blocks\Settings\PublicTokenRegistry::all()
);

foreach ( array_keys( RenzoJohnson\Blocks\Settings\PublicTokenRegistry::all() ) as $blocks_variable_option ) {
	add_action( 'update_option_' . $blocks_variable_option, \Closure::fromCallable( array( $blocks_variable_resolver, 'flush' ) ), 10, 0 );
	add_action( 'add_option_' . $blocks_variable_option, \Closure::fromCallable( array( $blocks_variable_resolver, 'flush' ) ), 10, 0 );
}

$blocks_shortcode_handler = new Blocks_Shortcode_Handler( $blocks_variable_resolver );
$blocks_shortcode_handler->register_hooks();

Blocks_Page_Builders::register_hooks();

$blocks_admin_bar = new Blocks_Admin_Bar();
$blocks_admin_bar->register_hooks();

if ( is_admin() ) {
	$blocks_settings_sanitizer = new RenzoJohnson\Blocks\Settings\SettingsSanitizer( $blocks_secret_store );
	$blocks_field_renderer     = new RenzoJohnson\Blocks\Settings\FieldRenderer( $blocks_settings_repository, $blocks_secret_store );
	$blocks_settings_registrar = new RenzoJohnson\Blocks\Settings\SettingsRegistrar( $blocks_settings_sanitizer, $blocks_field_renderer );
	$blocks_settings_schema    = new RenzoJohnson\Blocks\Settings\SettingsSchemaBuilder( $blocks_settings_repository, $blocks_secret_store );
	$blocks_settings_page      = new RenzoJohnson\Blocks\Settings\SettingsPage( new RenzoJohnson\Blocks\Settings\SettingsRegistryFactory(), $blocks_settings_registrar, $blocks_settings_schema );
	$blocks_settings_page->register_hooks();
}

$blocks_shortcodes = new Blocks_Shortcodes( $blocks_variable_resolver, $blocks_settings_repository );
$blocks_shortcodes->register_hooks();

if ( is_admin() ) {
	$blocks_specials_settings = new Blocks_Specials_Settings();
	$blocks_specials_settings->register_hooks();

	$blocks_property_sanitizer = new RenzoJohnson\Blocks\Transfer\PropertySanitizer();
	$blocks_transfer_validator = new RenzoJohnson\Blocks\Transfer\TransferValidator( $blocks_property_sanitizer );
	$blocks_transfer_blocks    = new RenzoJohnson\Blocks\Transfer\BlockTransferRepository();
	$blocks_transfer_service   = new RenzoJohnson\Blocks\Transfer\TransferService( $blocks_transfer_validator, $blocks_transfer_blocks );
	$blocks_transfer_view      = new RenzoJohnson\Blocks\Admin\TransferView();
	$blocks_export_import      = new RenzoJohnson\Blocks\Admin\TransferPage( $blocks_transfer_service, $blocks_transfer_view );
	$blocks_export_import->register_hooks();
}

$blocks_locale_classes = new RenzoJohnson\Blocks\Geo\LocaleClassBuilder();
$blocks_geo_popup      = new Blocks_Geo_Popup();
$blocks_geo_assets     = new RenzoJohnson\Blocks\Geo\GeoFrontendAssets();

$blocks_support_hours = new Blocks_Support_Hours( new Blocks_Support_Hours_Api( $blocks_locale_classes, $blocks_geo_popup ) );
$blocks_support_hours->register_hooks();

$blocks_specials_cache_scheduler = new RenzoJohnson\Blocks\Specials\SpecialsCacheScheduler( new RenzoJohnson\Blocks\Specials\WpeCachePurger() );
$blocks_specials_cache_scheduler->register_hooks();


$blocks_woo_sitemap_guard = new RenzoJohnson\Blocks\WooCommerce\SitemapGuard( $blocks_settings_repository );
$blocks_woo_sitemap_guard->register_hooks();
$blocks_woo_robots_guard = new RenzoJohnson\Blocks\WooCommerce\RobotsGuard( $blocks_settings_repository );
$blocks_woo_robots_guard->register_hooks();

$blocks_geo_popup->register_hooks();

if ( is_admin() ) {
	$blocks_admin_user_table = new Blocks_Admin_User_Table();
	$blocks_admin_user_table->register_hooks();
}


$blocks_banner_products = new Blocks_Banner_Products();

$blocks_features = array(
	new Blocks_Revisions( $blocks_settings_repository ),

	new Blocks_Admin_Footer( $blocks_settings_repository ),
	new Blocks_Svg_Upload( $blocks_settings_repository ),

	new Blocks_Faq_Post_Type( $blocks_settings_repository ),
	new Blocks_Faq_Shortcode( $blocks_settings_repository ),

	new Blocks_Feature_Post_Type( $blocks_settings_repository ),
	new Blocks_Feature_Shortcode_List( $blocks_settings_repository ),
	new Blocks_Feature_Shortcode_Compare( $blocks_settings_repository ),

	new Blocks_Glossary_Post_Type( $blocks_settings_repository ),

	new Blocks_Release_Post_Type( $blocks_settings_repository ),
	new Blocks_Release_Metabox( $blocks_settings_repository ),
	new Blocks_Changelog_Shortcode( $blocks_settings_repository ),

	new Blocks_Woo_Coupon_Category( $blocks_settings_repository ),
	new Blocks_Woo_Auto_Complete( $blocks_settings_repository ),
	new Blocks_Woo_Thank_You( $blocks_settings_repository ),
	new Blocks_Woo_Checkout_Messages( $blocks_settings_repository ),
	new Blocks_Woo_Checkout_Flow( $blocks_settings_repository ),
	new Blocks_Woo_Checkout_Coupon( $blocks_settings_repository ),
	new Blocks_Woo_Email_Customizer( $blocks_settings_repository ),
	new Blocks_Woo_Upgrade_Button( $blocks_settings_repository ),
	new Blocks_Woo_Subscription_Upcoming( $blocks_settings_repository ),
	new Blocks_Woo_Subscription_Fixer( $blocks_settings_repository ),
	new Blocks_Woo_Subscription_Email( $blocks_settings_repository ),

	new Blocks_Pricing( $blocks_settings_repository ),

	$blocks_measurement_protocol_client,
	$blocks_frontend_analytics,

	new Blocks_Auto_Updates( $blocks_settings_repository ),

	new Blocks_Yoast_Integration( $blocks_settings_repository ),

	new Blocks_Coupon_Shortcode( $blocks_settings_repository ),

	new Blocks_Disable_XMLRPC(),

	new Blocks_Disable_Comments( $blocks_settings_repository ),

	new Blocks_Custom_Login( $blocks_settings_repository ),

	new Blocks_Idle_Redirect( $blocks_settings_repository ),

	new Blocks_LiveChat( $blocks_settings_repository, $blocks_geo_assets ),

	new Blocks_Hide_Login( $blocks_settings_repository ),

	new Blocks_User_Enumeration( $blocks_settings_repository ),

	new Blocks_Honeypot( $blocks_settings_repository ),

	new Blocks_Security( $blocks_settings_repository ),

	$blocks_banner_products,

	new Blocks_Banner( $blocks_banner_products, $blocks_variable_resolver ),

	new Blocks_Popup( $blocks_variable_resolver, $blocks_geo_assets ),

	new Blocks_Performance( $blocks_settings_repository ),
	new RenzoJohnson\Blocks\Assets\JavaScriptAssetOptimizer( $blocks_settings_repository ),

	new Blocks_Specials(),

	new RenzoJohnson\Blocks\Variables\VariablesEverywhere( $blocks_variable_resolver, $blocks_settings_repository ),

	new Blocks_SEO( $blocks_settings_repository ),

	new Blocks_CF7_Keyword_Filter( $blocks_settings_repository ),

	new Blocks_Resource_Hints( $blocks_settings_repository ),

	new Blocks_Dom_Classes(),
);

foreach ( $blocks_features as $blocks_feature ) {
	$blocks_feature->register_hooks();
}
unset( $blocks_features, $blocks_feature );


add_action(
	'admin_init',
	static function () {
		if ( get_transient( 'blocks_flush_rewrites' ) ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Soft flush after CPT toggle transition.
			flush_rewrite_rules( false );
			delete_transient( 'blocks_flush_rewrites' );
		}
	},
	99
);


if ( false === get_option( 'blocks_support_hours_start' ) || false === get_option( 'blocks_ga4_measurement_id' ) ) {
	$blocks_zen_info = get_option( 'zen_site_info', '' );
	if ( is_string( $blocks_zen_info ) ) {
		$blocks_zen_info = json_decode( $blocks_zen_info, true );
	}
	if ( is_array( $blocks_zen_info ) ) {
		if ( false === get_option( 'blocks_support_hours_start' ) && ! empty( $blocks_zen_info['support_hours'] ) ) {
			$blocks_zen_hours = $blocks_zen_info['support_hours'];
			update_option( 'blocks_support_hours_start', is_array( $blocks_zen_hours ) && isset( $blocks_zen_hours['start'] ) ? $blocks_zen_hours['start'] : 10 );
			update_option( 'blocks_support_hours_end', is_array( $blocks_zen_hours ) && isset( $blocks_zen_hours['end'] ) ? $blocks_zen_hours['end'] : 17 );
		}
		if ( false === get_option( 'blocks_ga4_measurement_id' ) && ! empty( $blocks_zen_info['ga4_measurement_id'] ) ) {
			update_option( 'blocks_ga4_measurement_id', is_scalar( $blocks_zen_info['ga4_measurement_id'] ) ? (string) $blocks_zen_info['ga4_measurement_id'] : '' );
		}
	}
}
