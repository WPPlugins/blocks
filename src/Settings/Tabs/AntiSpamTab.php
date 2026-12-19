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

final class AntiSpamTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'anti-spam',
			\__( 'Anti-Spam', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_honeypot_section',
					\__( 'Honeypot Spam Protection', 'blocks' ),
					array(),
					array(
						new FieldDefinition(
							'blocks_honeypot_enabled',
							\__( 'Enable Honeypot', 'blocks' ),
							\__( 'Enable honeypot spam protection for Contact Form 7.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_honeypot_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array( 'default' => 1 ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_honeypot_field_name',
							\__( 'Field Name', 'blocks' ),
							\__( 'Name of the hidden honeypot field. Use a name that looks real (e.g., website-url, company-name).', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_honeypot_field_name', 'string', '', SanitizerType::text(), false, true, null ),
							),
							array( 'default' => 'user-surname' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_honeypot_timecheck_enabled',
							\__( 'Enable Time Check', 'blocks' ),
							\__( 'Reject submissions that happen faster than the threshold below (bots are fast).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_honeypot_timecheck_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array( 'default' => 1 ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_honeypot_timecheck_seconds',
							\__( 'Minimum Seconds', 'blocks' ),
							\__( 'Forms submitted faster than this are marked as spam. Range 1–60.', 'blocks' ),
							FieldType::number(),
							array(
								new SettingDefinition( 'blocks_honeypot_timecheck_seconds', 'integer', 4, SanitizerType::timecheck_seconds(), false, true, null ),
							),
							array(
								'min' => 1,
								'max' => 60,
							),
							Requirement::always(),
						),
					),
					true,
				),
				new SectionDefinition(
					'blocks_cf7_keyword_filter_section',
					\__( 'CF7 Keyword Filter', 'blocks' ),
					array(
						\__( 'Block Contact Form 7 submissions that contain spam keywords. Works alongside the honeypot above — honeypot catches bots, this catches human-typed spam.', 'blocks' ),
						\__( 'Inspects the your-subject and your-message fields against the keyword list below. A match silently skips the email send.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_cf7_keyword_filter_enabled',
							\__( 'Enable Keyword Filter', 'blocks' ),
							\__( 'Block CF7 submissions whose subject or message contains any configured keyword.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_cf7_keyword_filter_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_cf7_keyword_filter_keywords',
							\__( 'Keywords (one per line)', 'blocks' ),
							\__( 'One keyword or phrase per line. Match is case-sensitive substring against the your-subject and your-message fields. A match blocks the email send.', 'blocks' ),
							FieldType::textarea(),
							array(
								new SettingDefinition( 'blocks_cf7_keyword_filter_keywords', 'string', '', SanitizerType::textarea(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_cf7_keyword_filter_alert_email',
							\__( 'Alert Email (optional)', 'blocks' ),
							\__( 'If set, an alert email is sent when a submission is blocked. Useful for spam-pattern monitoring; leave empty to silently drop.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_cf7_keyword_filter_alert_email', 'string', '', SanitizerType::email(), false, true, null ),
							),
							array( 'type' => 'email' ),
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
