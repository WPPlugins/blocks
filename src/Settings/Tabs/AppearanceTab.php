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

final class AppearanceTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'appearance',
			\__( 'Appearance', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_custom_login_section',
					\__( 'Custom Login Page', 'blocks' ),
					array(
						\__( 'Customize the WordPress login page appearance.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_custom_login',
							\__( 'Custom Login Page', 'blocks' ),
							\__( 'Replace the default WordPress login page with a custom branded design.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_custom_login', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_admin_footer_section',
					\__( 'Admin Footer', 'blocks' ),
					array(
						\__( 'Replace the WordPress admin footer line with a Blocks-branded "Developed for {site}…" message. Filterable via blocks_admin_footer_developer / blocks_admin_footer_developer_url.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_admin_footer_enabled',
							\__( 'Custom Admin Footer', 'blocks' ),
							\__( 'Replace the default WordPress admin footer with a Blocks-branded message.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_admin_footer_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_yoast_integration_section',
					\__( 'Yoast SEO Integration', 'blocks' ),
					array(
						\__( 'Admin-chrome cleanups for sites running Yoast SEO. Toggles below silence Yoast\'s admin UI noise without affecting its SEO output (meta tags, schema, sitemaps, indexables all continue to work). Both toggles auto-detect Yoast — no effect when Yoast is inactive.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_yoast_hide_admin_bar',
							\__( 'Hide Yoast Admin Bar Item', 'blocks' ),
							\__( 'Does: Removes Yoast SEO\'s wpseo-menu node from the WP admin bar. Fires on: wp_before_admin_bar_render (priority 999). Side effects: The "SEO" dropdown disappears from the top admin bar for all users; Yoast\'s in-page UI (sidebar metabox on posts, settings pages under Yoast SEO menu) is unaffected. Requires: Yoast SEO (free or Premium) active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_yoast_hide_admin_bar', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_yoast_disable_notifications',
							\__( 'Silence Yoast Notifications', 'blocks' ),
							\__( 'Does: Silences four Yoast notification types (post trashed, term deleted, term slug changed, indexables page settings). Fires on: wpseo_enable_notification_post_trash, _term_delete, _term_slug_change, _indexables_page_type filters (all return false). Side effects: Yoast still tracks the underlying events for SEO indexing — only the admin notification UI is hidden. Requires: Yoast SEO active. Default: OFF.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_yoast_disable_notifications', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_svg_upload_section',
					\__( 'SVG Uploads', 'blocks' ),
					array(
						\__( 'SVG files can carry XSS payloads. Blocks does NOT add a raw MIME bypass — it requires the Safe SVG plugin to be active and own the upload sanitization pipeline. If Safe SVG is missing while this is enabled, an admin notice will warn you.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_svg_upload_enabled',
							\__( 'Enable SVG Uploads', 'blocks' ),
							\__( 'Allow SVG files in the Media Library — requires the Safe SVG plugin to be active.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_svg_upload_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
			),
			Requirement::always(),
		);
	}
}
