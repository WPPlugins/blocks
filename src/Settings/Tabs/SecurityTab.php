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

final class SecurityTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'security',
			\__( 'Security', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_security_section',
					\__( 'Security Hardening', 'blocks' ),
					array(
						\__( 'Harden your site by hiding version info, cleaning up unnecessary head tags, and enabling HSTS.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_security_hsts',
							\__( 'HSTS Headers', 'blocks' ),
							\__( 'Send Strict-Transport-Security header (1 year, includeSubDomains, preload).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_hsts', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_hide_versions',
							\__( 'Hide Asset Versions', 'blocks' ),
							\__( 'Strip ?ver= from third-party CSS and JS URLs. Blocks keeps its release version to prevent stale CDN assets after updates.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_hide_versions', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_hide_generator',
							\__( 'Hide WP Generator', 'blocks' ),
							\__( 'Remove WordPress version from meta generator tag and RSS feeds.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_hide_generator', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_remove_feeds',
							\__( 'Remove Feed Links', 'blocks' ),
							\__( 'Remove RSS and Atom feed links from the HTML head.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_remove_feeds', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_remove_rsd_wlw',
							\__( 'Remove RSD / WLW Links', 'blocks' ),
							\__( 'Remove Really Simple Discovery and Windows Live Writer links from head.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_remove_rsd_wlw', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_remove_oembed',
							\__( 'Remove oEmbed Links', 'blocks' ),
							\__( 'Remove oEmbed discovery links (JSON and XML) from the HTML head.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_remove_oembed', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_remove_rest_api_link',
							\__( 'Remove REST API Links', 'blocks' ),
							\__( 'Remove WP REST API and WP JSON page links from head and HTTP headers.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_remove_rest_api_link', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_remove_shortlink',
							\__( 'Remove Shortlink', 'blocks' ),
							\__( 'Remove the shortlink tag from the HTML head and HTTP headers.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_remove_shortlink', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_user_enum_section',
					\__( 'User Enumeration Protection', 'blocks' ),
					array(
						\__( 'Stop attackers from discovering usernames via the REST API, author URLs, sitemaps, oEmbed, and login errors.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_security_stop_user_enum',
							\__( 'Stop User Enumeration', 'blocks' ),
							\__( 'Remove the REST /wp/v2/users endpoints for logged-out visitors and block ?author=N probing.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_stop_user_enum', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_disable_author_archives',
							\__( 'Disable Author Archives', 'blocks' ),
							\__( 'Return 404 for /author/{slug}/ archive pages (closes the pretty-permalink enumeration path).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_disable_author_archives', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_strip_oembed_author',
							\__( 'Strip oEmbed Author', 'blocks' ),
							\__( 'Remove author_name / author_url from oEmbed endpoint responses.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_strip_oembed_author', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_disable_user_sitemap',
							\__( 'Disable User Sitemap', 'blocks' ),
							\__( 'Remove the core users provider from wp-sitemap (wp-sitemap-users-*.xml).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_disable_user_sitemap', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_generic_login_errors',
							\__( 'Generic Login Errors', 'blocks' ),
							\__( 'Replace login error messages with a single generic message (no username-exists oracle).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_generic_login_errors', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_security_disable_app_passwords',
							\__( 'Disable Application Passwords', 'blocks' ),
							\__( 'Turn off WordPress Application Passwords (a REST auth surface). Leave off if you use headless or app-password integrations.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_security_disable_app_passwords', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_hide_login_section',
					\__( 'Hide Login URL', 'blocks' ),
					array(
						\__( 'Replace the default /wp-login.php URL with a custom path. Both the toggle and a non-empty Login Path must be set for the rewrite to be active.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_hide_login_enabled',
							\__( 'Enable Custom Login URL', 'blocks' ),
							\__( 'Replace wp-login.php with a custom path. Requires a Login Path below to be active.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_hide_login_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_login_slug',
							\__( 'Login Path', 'blocks' ),
							\__( 'Required when "Enable Custom Login URL" is on. Choose a unique path (e.g. "secret-door"). Reserved values like "admin" or "login" are rejected.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_login_slug', 'string', '', SanitizerType::login_slug(), false, true, null ),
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
