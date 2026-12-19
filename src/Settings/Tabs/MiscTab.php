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

final class MiscTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'misc',
			\__( 'Misc', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_idle_redirect_section',
					\__( 'Idle Redirect', 'blocks' ),
					array(
						\__( 'Redirect inactive visitors to the homepage after a period of inactivity on single posts, archives, and taxonomy pages.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_idle_redirect_enabled',
							\__( 'Enable Idle Redirect', 'blocks' ),
							\__( 'Redirect inactive visitors to the homepage after a timeout.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_idle_redirect_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_idle_redirect_timeout',
							\__( 'Timeout (seconds)', 'blocks' ),
							\__( 'Seconds of inactivity before redirect (default: 360 = 6 minutes).', 'blocks' ),
							FieldType::number(),
							array(
								new SettingDefinition( 'blocks_idle_redirect_timeout', 'integer', 0, SanitizerType::absolute_integer(), false, true, null ),
							),
							array(
								'min'  => 0,
								'max'  => 3600,
								'step' => 30,
							),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_revisions_section',
					\__( 'Revisions', 'blocks' ),
					array(
						\__( 'Disable post revisions and run a weekly batched cron that deletes revisions older than one week. Existing revisions stay until the cron next runs. Off by default.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_revisions_enabled',
							\__( 'Disable Revisions', 'blocks' ),
							\__( 'Stop creating new post revisions and weekly-purge revisions older than one week.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_revisions_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_auto_updates_section',
					\__( 'Auto Updates', 'blocks' ),
					array(
						\__( 'WordPress\'s built-in auto-update worker can be opted into per type. Toggle below enables auto-updates for ALL plugins, ALL themes, and major core versions, and silences the per-update email. Pick this only if you actively watch the site for regressions after each update run.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_auto_updates_enabled',
							\__( 'Aggressive Auto Updates', 'blocks' ),
							\__( 'Does: Enables WordPress auto-updates for ALL plugins, ALL themes, and MAJOR core versions (6.4 → 6.5). Also disables the per-update notification email. Fires on: auto_update_plugin / auto_update_theme / allow_major_auto_core_updates / auto_core_update_send_email filters. Side effects: WordPress runs its built-in wp_version_check + auto_updater cron (twice daily) and applies all available updates without admin intervention; no emails arrive after each batch. Requires: WordPress\'s background auto-update worker to be reachable (the default; disabled only on highly customized hosts). Default: OFF — only enable on sites you actively monitor for visual regressions after auto-update.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_auto_updates_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_signls_section',
					'',
					array(),
					array(
						new FieldDefinition(
							'blocks_signls_sharing_enabled',
							\__( 'Help Us Improve', 'blocks' ),
							\__( 'Help us improve the plugin.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_signls_sharing_enabled', 'boolean', true, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
							'https://renzojohnson.com/privacy',
							\__( 'Learn about it', 'blocks' ),
						),
					),
					false,
				),
			),
			Requirement::always(),
		);
	}
}
