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

final class ContentTypesTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'content-types',
			\__( 'Content Types', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_content_types_section',
					\__( 'Custom Post Types', 'blocks' ),
					array(
						\__( 'Toggling each content type ON registers the post type, taxonomy (where applicable), and shortcodes; toggling OFF stops registration but does not delete data — the underlying wp_posts rows are preserved.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_faq_enabled',
							\__( 'FAQ', 'blocks' ),
							\__( 'Register the FAQ post type and the [blocks-faqs] shortcode.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_faq_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_feature_enabled',
							\__( 'Feature', 'blocks' ),
							\__( 'Register the Feature post type, feature_category taxonomy, and [blocks-features] / [blocks-compare] shortcodes.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_feature_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_glossary_enabled',
							\__( 'Glossary', 'blocks' ),
							\__( 'Register the Glossary and Glossary Term public post types (creates /glossary/{slug} URLs).', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_glossary_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_release_enabled',
							\__( 'Release / Changelog', 'blocks' ),
							\__( 'Register the Release post type, structured-fields metabox, changelog_plugin taxonomy, and the [changelog] shortcode.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_release_enabled', 'boolean', false, SanitizerType::boolean(), false, true, null ),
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
