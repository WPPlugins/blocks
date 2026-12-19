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

final class SupportTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'support',
			\__( 'Support', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_support_hours_section',
					\__( 'Support Hours', 'blocks' ),
					array(
						\__( 'Set your business hours for support availability. Live chat only loads during these hours.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_support_hours',
							\__( 'Monday to Friday', 'blocks' ),
							'',
							FieldType::support_hours(),
							array(
								new SettingDefinition( 'blocks_support_hours_start', 'integer', 9, SanitizerType::hour(), false, true, null ),
								new SettingDefinition( 'blocks_support_hours_end', 'integer', 17, SanitizerType::hour(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_livechat_section',
					\__( 'Live Chat', 'blocks' ),
					array(
						\__( 'Configure the live chat widget. Provider identifiers are public widget identifiers, not secret credentials.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_livechat_enabled',
							\__( 'Enable Live Chat', 'blocks' ),
							\__( 'Load the chat widget and register the REST endpoint.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_tawk',
							\__( 'Tawk.to', 'blocks' ),
							\__( 'Load the Tawk.to chat widget.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_tawk', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_tawk_id',
							\__( 'Tawk.to Property / Widget ID', 'blocks' ),
							\__( 'Enter the property and widget path shown in the Tawk.to embed URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_livechat_tawk_id', 'string', '', SanitizerType::live_chat_tawk_id(), false, true, null ),
							),
							array(
								'placeholder' => '000000000000000000000000/0000000000',
							),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_olark',
							\__( 'Olark', 'blocks' ),
							\__( 'Load the Olark chat widget.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_olark', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_olark_id',
							\__( 'Olark Site ID', 'blocks' ),
							\__( 'Enter the site ID from the Olark installation code.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_livechat_olark_id', 'string', '', SanitizerType::live_chat_olark_id(), false, true, null ),
							),
							array(
								'placeholder' => '0000-000-00-0000',
							),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_olark_trail',
							\__( 'Olark Visitor', 'blocks' ),
							'',
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_olark_trail', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_olark_commands',
							\__( 'Olark Operator', 'blocks' ),
							'',
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_olark_commands', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_crisp',
							\__( 'Crisp', 'blocks' ),
							\__( 'Load the Crisp chat widget.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_crisp', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_crisp_id',
							\__( 'Crisp Website ID', 'blocks' ),
							\__( 'Enter the website ID from the Crisp setup instructions.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_livechat_crisp_id', 'string', '', SanitizerType::live_chat_crisp_id(), false, true, null ),
							),
							array(
								'placeholder' => '00000000-0000-0000-0000-000000000000',
							),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_livechat_crisp_commands',
							\__( 'Crisp Operator', 'blocks' ),
							'',
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_livechat_crisp_commands', 'boolean', false, SanitizerType::boolean(), false, true, null ),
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
