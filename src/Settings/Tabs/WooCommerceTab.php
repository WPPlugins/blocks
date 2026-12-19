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

final class WooCommerceTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'woocommerce',
			\__( 'WooCommerce', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_woo_coupons_section',
					\__( 'Coupons', 'blocks' ),
					array(
						\__( 'Customizations for WooCommerce coupons.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_coupon_category_enabled',
							\__( 'Coupon Category Taxonomy', 'blocks' ),
							\__( 'Does: Registers the shop-coupon-category taxonomy on shop_coupon, allowing hierarchical organization of coupons in the admin. Fires on: init action. Side effects: Adds a "Category" admin column on the Coupons list table; adds a Categories sub-menu under WooCommerce → Coupons; no rewrite rules; no public archive. Requires: WooCommerce active. Default: OFF — enable only if you want to organize coupons by category.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_coupon_category_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_coupon_shortcode_enabled',
							\__( 'Coupon-by-Category Shortcode', 'blocks' ),
							\__( 'Does: Registers [blocks-coupons] shortcode (and legacy [mercurial-posts] alias) that renders WC shop_coupon posts filtered by a shop-coupon-category taxonomy term. Each match emits <div class="specials coupon-{ID}"><div class="col-full coupon-{title-slug}">{excerpt}</div></div>. Usage: [blocks-coupons cat="Featured" count="3"]. Fires on: plugins_loaded (priority 20) → add_shortcode. Side effects: Runs one WP_Query per shortcode invocation; no caching. Requires: WooCommerce active. Most useful when the Coupon Category Taxonomy toggle above is also ON. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_coupon_shortcode_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_checkout_section',
					\__( 'Checkout', 'blocks' ),
					array(
						\__( 'Customizations for the WooCommerce checkout flow and UI.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_checkout_message_before_enabled',
							\__( 'Message Before Submit Button', 'blocks' ),
							\__( 'Does: Renders a "Safe & Secure" message above the checkout submit button with a link to your Terms & Conditions page. Fires on: woocommerce_review_order_before_submit (priority 15). Side effects: Adds <div class="checkingout-wrapper cm-before"> with a fa-lock icon (FontAwesome required) and a link to /terms-and-conditions. Requires: WooCommerce active. FontAwesome for the lock icon. A page at /terms-and-conditions. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_message_before_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_message_after_enabled',
							\__( 'Message After Submit Button', 'blocks' ),
							\__( 'Does: Renders a Priority Support message below the checkout submit button with a link to your Terms section. Fires on: woocommerce_review_order_after_submit (priority 15). Side effects: Adds <div class="checkingout-wrapper cm-after"> with a paragraph linking to /terms-and-conditions#supportservice. Requires: WooCommerce active. A page at /terms-and-conditions with #supportservice anchor. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_message_after_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_remove_added_message_enabled',
							\__( 'Suppress "Added to Cart" Notice', 'blocks' ),
							\__( 'Does: Suppresses the WooCommerce "X has been added to your cart. View Cart" success notice that appears after add-to-cart. Fires on: wc_add_to_cart_message_html filter (returns false). Side effects: No success notice is displayed. Useful when you also enable auto-redirect-to-checkout. Requires: WooCommerce active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_remove_added_message_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_redirect_to_checkout_enabled',
							\__( 'Redirect to Checkout After Add-to-Cart', 'blocks' ),
							\__( 'Does: Skips the cart page — after add-to-cart, the customer is redirected straight to the checkout page. Fires on: woocommerce_add_to_cart_redirect filter. Side effects: Cart page is bypassed on add-to-cart. Customers can still navigate to /cart manually. Requires: WooCommerce active. WooCommerce → Advanced → Page Setup → Checkout page configured. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_redirect_to_checkout_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_single_item_cart_enabled',
							\__( 'Enforce Single-Item Cart', 'blocks' ),
							\__( 'Does: Enforces one-item-at-a-time cart — each new add-to-cart empties the existing cart first. Useful for subscription-only stores. Fires on: woocommerce_add_to_cart_validation filter (priority 10, 3 args). Side effects: Customer can only have one product in cart at a time. Previous cart contents are silently removed when a new product is added. Requires: WooCommerce active. Default: OFF — only enable for subscription/single-product stores.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_single_item_cart_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_redirect_to_account_enabled',
							\__( '3-Second Redirect to My Account After Checkout', 'blocks' ),
							\__( 'Does: After successful checkout (order-received page), redirects the customer to My Account after a 3-second delay. The window lets analytics (GA4, Zaraz) fire purchase events before navigation. Fires on: template_redirect → wp_footer (priority 999) for the setTimeout script. Side effects: A <script> tag is added to the order-received page footer; customer is moved off the order details after 3s. Override the destination via the blocks_woo_checkout_redirect_url filter. Requires: WooCommerce active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_redirect_to_account_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_checkout_coupon_enabled',
							\__( 'Inline Coupon Toggle UI', 'blocks' ),
							\__( 'Does: Replaces WC\'s default coupon entry on checkout with a "Got a coupon?" link revealing an inline coupon input synced to WC\'s hidden coupon field. Fires on: woocommerce_checkout_order_review (priority 15) for markup; wp_enqueue_scripts for inline JS. Side effects: Adds <div class="blocks-coupon"> to the checkout review section; enqueues an inline <script> on checkout pages only; depends on the classic shortcode checkout (NOT the new Cart/Checkout blocks). Requires: WooCommerce active. Classic checkout shortcode. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_checkout_coupon_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_orders_section',
					\__( 'Orders', 'blocks' ),
					array(
						\__( 'Customizations for WooCommerce order processing and the thank-you page.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_auto_complete_enabled',
							\__( 'Auto-Complete Digital Orders', 'blocks' ),
							\__( 'Does: When a paid online order contains only virtual or downloadable products, the order auto-advances from "Processing" to "Completed" right after payment. Skips manual fulfillment. Fires on: woocommerce_payment_complete_order_status filter (priority 10, 3 args). Does NOT fire for offline payments (BACS, COD, Cheque). Side effects: Order status set to completed; downloadable permissions are immediately granted; "Order completed" customer email is triggered instead of "Order processing". Mixed (virtual + physical) orders are NOT auto-completed. Requires: WooCommerce active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_auto_complete_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_thank_you_enabled',
							\__( 'Custom Thank-You Page', 'blocks' ),
							\__( 'Does: Replaces the WooCommerce thank-you page content with a custom block instructing the customer to download, install, activate, and configure their purchased plugin. Fires on: woocommerce_thankyou action (priority 4 — runs before WC\'s default order details). Side effects: Custom HTML inserted at the top of the order-received page; expects the active theme\'s CSS to define .instructions, .instructions-inner, .theteam, .closer classes; assumes /my-account and /contact pages exist. Override the entire HTML via the blocks_woo_thank_you_html filter. Requires: WooCommerce active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_thank_you_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_email_section',
					\__( 'Email', 'blocks' ),
					array(
						\__( 'Customizations for WooCommerce transactional email headers and subjects.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_email_bcc_enabled',
							\__( 'BCC All WooCommerce Emails', 'blocks' ),
							\__( 'Does: Adds BCC headers to every WooCommerce transactional email so the addresses listed below receive a silent copy of each customer email (order completed, refund, cancelled, renewal, etc.). Fires on: woocommerce_email_headers filter (priority 10, 2 args). Side effects: Every WC email is silently BCC\'d to every address listed below. Requires: WooCommerce active + at least one address in the field below. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_email_bcc_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_email_bcc_addresses',
							\__( 'BCC Addresses (all WC emails)', 'blocks' ),
							\__( 'Comma-separated list of email addresses to BCC on EVERY WooCommerce transactional email. Example: admin@example.com, support@example.com. Invalid entries are silently dropped on save. Has no effect until "BCC All WooCommerce Emails" above is enabled.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_woo_email_bcc_addresses', 'string', '', SanitizerType::bcc_list(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_email_subject_completed_enabled',
							\__( 'Custom Subject — Completed Orders', 'blocks' ),
							\__( 'Does: Replaces the default subject of the customer "Order Completed" email with: "Hi {first_name}, your ${order_total} order {payment_method_letter}{order_number} is complete". Fires on: woocommerce_email_subject_customer_completed_order filter (priority 1, 2 args). Side effects: Order completion emails get a more conversational subject. Currency hardcoded as $ (USD) — only enable on USD stores. Requires: WooCommerce active. USD currency. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_email_subject_completed_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_email_subject_renewal_enabled',
							\__( 'Custom Subject — Subscription Renewal Completed', 'blocks' ),
							\__( 'Does: Replaces the subject of the "Subscription Renewal Completed" email with: "Hi {first_name}, your ${order_total} subscription renewal {payment_method_letter}{order_number} is complete". Fires on: woocommerce_email_subject_customer_completed_renewal_order filter (priority 1, 2 args). Side effects: Renewal emails get a friendly subject. Currency hardcoded $ (USD). Requires: WooCommerce + WooCommerce Subscriptions. USD currency. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_email_subject_renewal_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_email_subject_cancelled_enabled',
							\__( 'Custom Subject — Cancelled Orders', 'blocks' ),
							\__( 'Does: Replaces the subject of the "Cancelled Order" email with: "Hi {first_name}, your ${order_total} subscription renewal {payment_method_letter}{order_number} has been cancelled". Fires on: woocommerce_email_subject_cancelled_order filter (priority 10, 2 args). Side effects: Cancellation emails get a friendlier subject. Currency hardcoded $ (USD). Requires: WooCommerce active. USD currency. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_email_subject_cancelled_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_subscriptions_section',
					\__( 'Subscriptions (WooCommerce Subscriptions)', 'blocks' ),
					array(
						\__( 'Customizations for WooCommerce Subscriptions: admin views, email templates, and bug workarounds. Each toggle below requires WooCommerce Subscriptions to be active.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_upgrade_button_enabled',
							\__( 'Upgrade Button on Subscriptions', 'blocks' ),
							\__( 'Does: Adds an "Upgrade" action link to subscriptions on the customer\'s My Account → View Subscription page, opening WCS Switcher to upgrade the plan. Fires on: init action → wcs_view_subscription_actions filter (priority 10). Side effects: Adds one row to the actions list on each subscription view page. Requires: WooCommerce + WooCommerce Subscriptions + WooCommerce Subscriptions Switcher. Default: OFF — enable only if you sell upgradeable subscription plans.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_upgrade_button_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::woo_commerce_subscriptions(),
						),
						new FieldDefinition(
							'blocks_woo_subscription_upcoming_enabled',
							\__( 'Upcoming Renewals Admin View', 'blocks' ),
							\__( 'Does: Adds an "Upcoming (N)" view to the WooCommerce → Subscriptions admin list table showing active subscriptions whose next payment is within 30 days, sorted by next-payment date. Appends a small token-type badge ((pm), (src), (paypal), (none)) to the recurring total column for Stripe and PayPal subscriptions. Fires on: views_woocommerce_page_wc-orders--shop_subscription (pri 20), woocommerce_shop_subscription_list_table_prepare_items_query_args, woocommerce_subscription_list_table_column_content (pri 10, 3 args), admin_head (inline CSS). Side effects: Adds 1 view link to the list table; runs a COUNT(*) SQL each admin pageload (HPOS table); adds inline CSS for the token badges (~150 bytes). Requires: WooCommerce + WooCommerce Subscriptions + HPOS (Custom Orders Table) enabled. If HPOS is off, the count returns 0 and the view is hidden. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_subscription_upcoming_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::woo_commerce_subscriptions(),
						),
						new FieldDefinition(
							'blocks_woo_subscription_fixer_enabled',
							\__( 'HPOS Orphan Subscription Fixer', 'blocks' ),
							\__( 'Does: Workaround for WooCommerce HPOS bug #50944 (subscription orphans). Two halves: (1) PREVENT — right after a subscription is created at checkout, copies the customer_id from the parent order if the subscription was created with an empty customer (the bug symptom). (2) REPAIR — adds a "Pair" link on the Subscriptions admin list table for existing orphans, opening a one-click REST call that links the orphan to its matching order (±60s window), sets customer_id, activates the subscription, and regenerates the WC API Manager license if WC AM is installed. Fires on: woocommerce_checkout_subscription_created (priority 5) for prevention; woocommerce_subscription_list_table_column_status_content + admin_footer + rest_api_init for the repair UI; REST POST /blocks/v1/woo-subscription-fixer. Side effects: Adds order notes to repaired subscriptions; runs raw SQL against the HPOS wc_orders table to find matching orders; touches WC API Manager (WC_AM_Order::update_order) when present. Requires: WooCommerce + WooCommerce Subscriptions + HPOS enabled. WC API Manager is optional. Default: OFF — enable only if you\'ve observed orphan subscriptions.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_subscription_fixer_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::woo_commerce_subscriptions(),
						),
						new FieldDefinition(
							'blocks_woo_subscription_email_enabled',
							\__( 'Renewal Reminder Email', 'blocks' ),
							\__( 'Does: Adds an "Email" action to the WooCommerce → Subscriptions admin list table. Clicking it sends a personalized renewal-reminder email to the customer with a single-use, time-limited coupon (35% off, 48-hour expiry) auto-generated for their email address. The email contains a CTA URL that, when clicked, captures the coupon into a cookie and auto-applies it to the cart at checkout. Fires on: woocommerce_subscription_list_table_actions (admin), rest_api_init (REST POST /blocks/v1/woo-subscription-email), template_redirect (cookie capture), woocommerce_before_checkout_form (auto-apply). Side effects: Creates a WC_Coupon per click (1-use, email-restricted, 48h expiry); sends HTML email via WC mailer (optional BCC set below); sets the blocks_woo_renew_coupon cookie when the customer clicks the CTA; modifies cart contents at checkout (removes other applied coupons because the renewal coupon is individual_use). Requires: WooCommerce + WooCommerce Subscriptions + working wp_mail/SMTP. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_subscription_email_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::woo_commerce_subscriptions(),
						),
						new FieldDefinition(
							'blocks_woo_subscription_email_bcc_addresses',
							\__( 'Renewal Email BCC Addresses', 'blocks' ),
							\__( 'Comma-separated list of email addresses to BCC on the renewal-reminder email sent via the "Email" action above. Useful for the support team to track which renewal nudges went out. Example: help@example.com, support-archive@example.com. Invalid entries dropped on save.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_woo_subscription_email_bcc_addresses', 'string', '', SanitizerType::bcc_list(), false, true, null ),
							),
							array(),
							Requirement::woo_commerce_subscriptions(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_pricing_section',
					\__( 'Pricing', 'blocks' ),
					array(
						\__( 'Renders a variable product\'s variations as a 3-card pricing grid with Schema.org Product/Offer microdata. The "Save N% Now!" badge value is read live from Blocks_Specials so cards and any other Specials-driven UI stay in sync. Use shortcodes [blocks-pricing] and [blocks-pricing-special] in any page or block.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_pricing_enabled',
							\__( 'Pricing Card Shortcodes', 'blocks' ),
							\__( 'Does: Registers two shortcodes — [blocks-pricing] (regular prices) and [blocks-pricing-special] (with "Save N%" badge). Renders a 3-card grid of one WC variable product\'s variations, with Schema.org Product/Offer microdata and an inline JSON-LD SoftwareApplication block. The discount % is always read from Blocks_Specials::get_current_discount() — never drifts. Fires on: init (priority 15), after WC loads. Side effects: Adds <span id="{anchor}" class="anchor"> when blocks_pricing_anchor_id filter is set; injects a feature-list <li> with checkmark SVG for each line of every variation description. Requires: WooCommerce active + a variable product configured below. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_pricing_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_pricing_product_id',
							\__( 'Pricing Product', 'blocks' ),
							\__( 'The WooCommerce variable product whose variations are rendered as price cards. Must be a variable product type (a simple product has nothing to grid). The search uses WC\'s native product-search AJAX endpoint and supports the same UX as the Order admin screen.', 'blocks' ),
							FieldType::product(),
							array(
								new SettingDefinition( 'blocks_pricing_product_id', 'integer', 0, SanitizerType::absolute_integer(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_pricing_card_image_enabled',
							\__( 'Pricing Card Product Image', 'blocks' ),
							\__( 'Does: Renders the product image inside each pricing card as a real <img> carrying itemprop="image", so the Product microdata satisfies Google\'s Merchant listings requirement. The image is resolved from the variation first and falls back to the parent variable product; a card whose product has no image renders no image markup at all. Fires on: the pricing shortcode render. Side effects: adds one <img class="blocks-pricing-card-image"> as the first child of each card. The plugin ships NO styling for it, so on a theme with no rule for that class the image renders at its natural size and adds height to the card. Style it through the stable blocks-pricing-card-image class, for example positioned absolutely behind the card contents at low opacity. Requires: WooCommerce active and an image on the variation or its parent. The JSON-LD Offer image is emitted regardless of this setting. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_pricing_card_image_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_woo_sitemap_section',
					\__( 'Sitemaps', 'blocks' ),
					array(
						\__( 'Keep XML sitemaps consistent with the robots directives WooCommerce emits.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_woo_sitemap_guard_enabled',
							\__( 'Exclude Cart, Checkout and My Account', 'blocks' ),
							\__( 'Does: Keeps the Cart, Checkout and My Account pages out of the XML sitemap, matching the noindex directive WooCommerce already emits for them at request time. Fires on: wpseo_exclude_from_sitemap_by_post_ids (Yoast) and wp_sitemaps_posts_query_args (WordPress core). Why: WooCommerce noindexes those three pages through the wp_robots filter, but sitemap generators never see that. Yoast builds from its indexable table and core builds from a WP_Query, so both can advertise a URL whose own markup says do not index it. Yoast issue #9540 has tracked this since April 2018. Side effects: Those three page URLs disappear from the sitemap. Nothing is unpublished, redirected or noindexed that was not already. The Shop page is never touched, and neither are Terms, Refund or Privacy pages. Extend or override the list with the blocks_woo_guarded_page_ids filter. Escape hatch: the blocks_seo_woo_sitemap_enabled filter. Requires: WooCommerce active. Works with Yoast SEO or core sitemaps. Default: OFF, per the plugin-wide policy that every feature toggle ships off.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_sitemap_guard_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_woo_robots_guard_enabled',
							\__( 'Force noindex on Cart, Checkout and My Account', 'blocks' ),
							\__( 'Does: Forces noindex on the Cart, Checkout and My Account pages when Yoast SEO is active. Fires on: wpseo_robots_array (priority 20). Why: WooCommerce marks those pages noindex through the wp_robots filter, but Yoast builds its robots tag from its own indexable and discards that. On a site where nobody ticked the Yoast noindex box by hand the pages are served as index, follow, and because they are linked from every page of the store, removing them from the sitemap does not stop them being indexed. Side effects: Those three pages emit noindex. Nothing is written to the database and nothing persists after deactivation. Pages already marked noindex are left untouched. Requires: WooCommerce and Yoast SEO both active. Escape hatch: the blocks_seo_woo_robots_enabled filter. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_woo_robots_guard_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
			),
			Requirement::woo_commerce(),
		);
	}
}
