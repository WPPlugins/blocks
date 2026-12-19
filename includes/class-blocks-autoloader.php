<?php
/**
 * Blocks Autoloader
 *
 * Maps Blocks_* class names to WPCS-compliant file paths.
 * Uses a static classmap for O(1) lookups — no regex, no magic.
 *
 * @package Blocks
 * @since   026.02.22
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader for Blocks plugin classes.
 *
 * @since 026.02.22
 */
class Blocks_Autoloader {

	/** Namespace prefix for strict PSR-4 classes. */
	private const PSR_4_PREFIX = 'RenzoJohnson\\Blocks\\';

	/**
	 * Cached class map.
	 *
	 * @var array|null
	 */
	private static $class_map = null;

	/**
	 * Register the autoloader with SPL.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload callback.
	 *
	 * @param string $class_name Fully-qualified class name.
	 * @return void
	 */
	private static function autoload( $class_name ) {
		if ( is_string( $class_name ) && 0 === strpos( $class_name, self::PSR_4_PREFIX ) ) {
			self::autoload_psr_4( $class_name );
			return;
		}

		if ( 'Blocks' !== $class_name && 0 !== strpos( $class_name, 'Blocks_' ) ) {
			return;
		}

		$map = self::get_class_map();

		if ( isset( $map[ $class_name ] ) ) {
			$file = BLOCKS_PLUGIN_DIR . '/' . $map[ $class_name ];
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	}

	/**
	 * Load a strict namespaced class from src/.
	 *
	 * @param string $class_name Fully-qualified class name.
	 * @return void
	 */
	private static function autoload_psr_4( string $class_name ): void {
		$relative_class = substr( $class_name, strlen( self::PSR_4_PREFIX ) );

		if ( ! is_string( $relative_class ) || '' === $relative_class || 1 !== preg_match( '/^[A-Za-z0-9_\\\\]+$/', $relative_class ) ) {
			return;
		}

		$source_root = realpath( BLOCKS_PLUGIN_DIR . '/src' );

		if ( ! is_string( $source_root ) ) {
			return;
		}

		$candidate = $source_root . '/' . str_replace( '\\', '/', $relative_class ) . '.php';
		$file      = realpath( $candidate );

		if ( ! is_string( $file ) || 0 !== strpos( $file, $source_root . DIRECTORY_SEPARATOR ) ) {
			return;
		}

		require_once $file;
	}

	/**
	 * Get the class-to-file mapping.
	 *
	 * Core plugin classes ONLY. Page-builder integration classes are excluded because:
	 * - They extend third-party parent classes that may not exist.
	 * - Several files have top-level side effects (instantiation at include time).
	 * - They are loaded conditionally via Blocks_Page_Builders.
	 *
	 * @return array<string, string> Class name => relative file path.
	 */
	private static function get_class_map() {
		if ( null !== self::$class_map ) {
			return self::$class_map;
		}

		self::$class_map = array(
			// Core.
			'Blocks'                           => 'includes/core/class-blocks.php',
			'Blocks_Plugin'                    => 'includes/core/class-blocks-plugin.php',
			'Blocks_Installer'                 => 'includes/core/class-blocks-installer.php',
			'Blocks_Lifecycle'                 => 'includes/core/class-blocks-lifecycle.php',
			'Blocks_Settings_Repository'       => 'includes/core/class-blocks-settings-repository.php',
			'Blocks_List_Table'                => 'includes/core/class-blocks-list-table.php',
			'Blocks_Shortcodes'                => 'includes/core/class-blocks-shortcodes.php',
			'Blocks_Shortcode_Handler'         => 'includes/core/class-blocks-shortcode-handler.php',
			'Blocks_Capabilities'              => 'includes/core/class-blocks-capabilities.php',
			'Blocks_Post_Types'                => 'includes/core/class-blocks-post-types.php',
			'Blocks_Page_Builders'             => 'includes/core/class-blocks-page-builders.php',

			// Features.
			'Blocks_Popup'                     => 'includes/features/class-blocks-popup.php',
			'Blocks_Banner'                    => 'includes/features/class-blocks-banner.php',
			'Blocks_Banner_Products'           => 'includes/features/class-blocks-banner-products.php',
			'Blocks_Specials'                  => 'includes/features/class-blocks-specials.php',
			'Blocks_Honeypot'                  => 'includes/features/class-blocks-honeypot.php',
			'Blocks_CF7_Keyword_Filter'        => 'includes/features/class-blocks-cf7-keyword-filter.php',
			'Blocks_LiveChat'                  => 'includes/features/class-blocks-livechat.php',
			'Blocks_Idle_Redirect'             => 'includes/features/class-blocks-idle-redirect.php',
			'Blocks_SEO'                       => 'includes/features/class-blocks-seo.php',
			'Blocks_Faq_Post_Type'             => 'includes/features/class-blocks-faq-post-type.php',
			'Blocks_Faq_Shortcode'             => 'includes/features/class-blocks-faq-shortcode.php',
			'Blocks_Feature_Post_Type'         => 'includes/features/class-blocks-feature-post-type.php',
			'Blocks_Feature_Shortcode_List'    => 'includes/features/class-blocks-feature-shortcode-list.php',
			'Blocks_Feature_Shortcode_Compare' => 'includes/features/class-blocks-feature-shortcode-compare.php',
			'Blocks_Glossary_Post_Type'        => 'includes/features/class-blocks-glossary-post-type.php',
			'Blocks_Release_Post_Type'         => 'includes/features/class-blocks-release-post-type.php',
			'Blocks_Release_Metabox'           => 'includes/features/class-blocks-release-metabox.php',
			'Blocks_Changelog_Shortcode'       => 'includes/features/class-blocks-changelog-shortcode.php',
			'Blocks_Woo_Auto_Complete'         => 'includes/features/class-blocks-woo-auto-complete.php',
			'Blocks_Woo_Checkout_Coupon'       => 'includes/features/class-blocks-woo-checkout-coupon.php',
			'Blocks_Woo_Checkout_Flow'         => 'includes/features/class-blocks-woo-checkout-flow.php',
			'Blocks_Woo_Checkout_Messages'     => 'includes/features/class-blocks-woo-checkout-messages.php',
			'Blocks_Woo_Coupon_Category'       => 'includes/features/class-blocks-woo-coupon-category.php',
			'Blocks_Woo_Email_Customizer'      => 'includes/features/class-blocks-woo-email-customizer.php',
			'Blocks_Woo_Subscription_Email'    => 'includes/features/class-blocks-woo-subscription-email.php',
			'Blocks_Woo_Subscription_Fixer'    => 'includes/features/class-blocks-woo-subscription-fixer.php',
			'Blocks_Woo_Subscription_Upcoming' => 'includes/features/class-blocks-woo-subscription-upcoming.php',
			'Blocks_Woo_Thank_You'             => 'includes/features/class-blocks-woo-thank-you.php',
			'Blocks_Woo_Upgrade_Button'        => 'includes/features/class-blocks-woo-upgrade-button.php',
			'Blocks_Pricing'                   => 'includes/features/class-blocks-pricing.php',
			'Blocks_Resource_Hints'            => 'includes/features/class-blocks-resource-hints.php',
			'Blocks_Dom_Classes'               => 'includes/features/class-blocks-dom-classes.php',
			'Blocks_Auto_Updates'              => 'includes/security/class-blocks-auto-updates.php',
			'Blocks_Yoast_Integration'         => 'includes/security/class-blocks-yoast-integration.php',
			'Blocks_Coupon_Shortcode'          => 'includes/features/class-blocks-coupon-shortcode.php',

			// Security / Performance.
			'Blocks_Custom_Login'              => 'includes/security/class-blocks-custom-login.php',
			'Blocks_Hide_Login'                => 'includes/security/class-blocks-hide-login.php',
			'Blocks_User_Enumeration'          => 'includes/security/class-blocks-user-enumeration.php',
			'Blocks_Security'                  => 'includes/security/class-blocks-security.php',
			'Blocks_Performance'               => 'includes/security/class-blocks-performance.php',
			'Blocks_Disable_Comments'          => 'includes/security/class-blocks-disable-comments.php',
			'Blocks_Disable_XMLRPC'            => 'includes/security/class-blocks-disable-xmlrpc.php',
			'Blocks_Revisions'                 => 'includes/security/class-blocks-revisions.php',
			'Blocks_Svg_Upload'                => 'includes/security/class-blocks-svg-upload.php',

			// Admin.
			'Blocks_Admin_Bar'                 => 'includes/admin/class-blocks-admin-bar.php',
			'Blocks_Specials_Settings'         => 'includes/admin/class-blocks-specials-settings.php',
			'Blocks_Admin_Footer'              => 'includes/admin/class-blocks-admin-footer.php',

			// Geo.
			'Blocks_Geolocation'         => 'includes/geo/class-blocks-geolocation.php',
			'Blocks_Geolocation_Data'    => 'includes/geo/class-blocks-geolocation-data.php',
			'Blocks_Geo_Popup'           => 'includes/geo/class-blocks-geo-popup.php',
			'Blocks_Admin_User_Table'    => 'includes/geo/class-blocks-admin-user-table.php',

			// Support Hours.
			'Blocks_Support_Hours'       => 'includes/support-hours/class-blocks-support-hours.php',
			'Blocks_Support_Hours_Api'   => 'includes/support-hours/class-blocks-support-hours-api.php',

		);

		return self::$class_map;
	}
}
