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

final class GeneralTab implements TabProvider {

	public function definition(): TabDefinition {
		return new TabDefinition(
			'general',
			\__( 'General', 'blocks' ),
			array(
				new SectionDefinition(
					'blocks_site_info',
					\__( 'Site Info', 'blocks' ),
					array(
						\__( 'Configure site branding and identity settings.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_favicon',
							\__( 'Favicon', 'blocks' ),
							'',
							FieldType::image(),
							array(
								new SettingDefinition( 'blocks_favicon', 'integer', 0, SanitizerType::absolute_integer(), false, true, 'favicon_url' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_logo',
							\__( 'Logo', 'blocks' ),
							'',
							FieldType::image(),
							array(
								new SettingDefinition( 'blocks_logo', 'integer', 0, SanitizerType::absolute_integer(), false, true, 'logo_url' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_logo_inverse',
							\__( 'Logo Inverse', 'blocks' ),
							'',
							FieldType::image(),
							array(
								new SettingDefinition( 'blocks_logo_inverse', 'integer', 0, SanitizerType::absolute_integer(), false, true, 'logo_inverse_url' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_default_social_image',
							\__( 'Default Social Image', 'blocks' ),
							'',
							FieldType::image(),
							array(
								new SettingDefinition( 'blocks_default_social_image', 'integer', 0, SanitizerType::absolute_integer(), false, true, 'social_image_url' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_place_id',
							\__( 'Place ID', 'blocks' ),
							\__( 'Google Places ID for reviews and maps.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_place_id', 'string', '', SanitizerType::text(), false, true, 'place_id' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_site_title',
							\__( 'Site Title', 'blocks' ),
							\__( 'Site title for branding.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_site_title', 'string', '', SanitizerType::text(), false, true, 'site_title' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_tagline',
							\__( 'Tagline', 'blocks' ),
							\__( 'Site tagline or slogan.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_tagline', 'string', '', SanitizerType::text(), false, true, 'tagline' ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_contact_info',
					\__( 'Contact Info', 'blocks' ),
					array(
						\__( 'Enter your company contact information. This data can be used in your blocks.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_company_name',
							\__( 'Business Name', 'blocks' ),
							\__( 'Your company or business name.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_company_name', 'string', '', SanitizerType::text(), false, true, 'company_name' ),
							),
							array(),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_email',
							\__( 'Contact Email', 'blocks' ),
							\__( 'Contact email address.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_email', 'string', '', SanitizerType::email(), false, true, 'email' ),
							),
							array( 'type' => 'email' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_phone',
							\__( 'Phone Number', 'blocks' ),
							\__( 'Contact phone number.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_phone', 'string', '', SanitizerType::text(), false, true, 'phone' ),
							),
							array( 'type' => 'tel' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_address',
							\__( 'Address', 'blocks' ),
							\__( 'Physical address or location.', 'blocks' ),
							FieldType::textarea(),
							array(
								new SettingDefinition( 'blocks_address', 'string', '', SanitizerType::textarea(), false, true, 'address' ),
							),
							array(),
							Requirement::always(),
						),
					),
					false,
				),
				new SectionDefinition(
					'blocks_social_media',
					\__( 'Social Media', 'blocks' ),
					array(
						\__( 'Add your social media profile URLs.', 'blocks' ),
					),
					array(
						new FieldDefinition(
							'blocks_facebook',
							\__( 'Facebook', 'blocks' ),
							\__( 'Facebook page URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_facebook', 'string', '', SanitizerType::url(), false, true, 'facebook' ),
							),
							array( 'type' => 'url' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_twitter',
							\__( 'Twitter / X', 'blocks' ),
							\__( 'Twitter/X profile URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_twitter', 'string', '', SanitizerType::url(), false, true, 'twitter' ),
							),
							array( 'type' => 'url' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_instagram',
							\__( 'Instagram', 'blocks' ),
							\__( 'Instagram profile URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_instagram', 'string', '', SanitizerType::url(), false, true, 'instagram' ),
							),
							array( 'type' => 'url' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_linkedin',
							\__( 'LinkedIn', 'blocks' ),
							\__( 'LinkedIn company or profile URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_linkedin', 'string', '', SanitizerType::url(), false, true, 'linkedin' ),
							),
							array( 'type' => 'url' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_youtube',
							\__( 'YouTube', 'blocks' ),
							\__( 'YouTube channel URL.', 'blocks' ),
							FieldType::text(),
							array(
								new SettingDefinition( 'blocks_youtube', 'string', '', SanitizerType::url(), false, true, 'youtube' ),
							),
							array( 'type' => 'url' ),
							Requirement::always(),
						),
						new FieldDefinition(
							'blocks_variables_everywhere',
							\__( 'Variable Resolution', 'blocks' ),
							\__( 'Resolve these public tokens in regular post content, widgets, and supported page-builder output in addition to Blocks content.', 'blocks' ),
							FieldType::checkbox(),
							array(
								new SettingDefinition( 'blocks_variables_everywhere', 'boolean', false, SanitizerType::boolean(), false, true, null ),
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
