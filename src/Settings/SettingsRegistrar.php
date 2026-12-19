<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

final class SettingsRegistrar {
	private SettingsSanitizer $sanitizer;
	private FieldRenderer $renderer;
	public function __construct( SettingsSanitizer $sanitizer, FieldRenderer $renderer ) {
		$this->sanitizer = $sanitizer;
		$this->renderer  = $renderer;
	}

	public function register( SettingsRegistry $registry ): void {
		foreach ( $registry->available_tabs() as $tab ) {
			$this->register_tab( $tab );
		}
	}

	private function register_tab( TabDefinition $tab ): void {
		foreach ( $tab->sections as $section ) {
			\add_settings_section(
				$section->id,
				$section->label,
				function () use ( $section ): void {
					$this->renderer->render_section( $section );
				},
				SettingsPage::PAGE_SLUG . '-' . $tab->slug
			);

			foreach ( $section->fields as $field ) {
				if ( ! $field->requirement->satisfied() ) {
					continue;
				}

				foreach ( $field->settings as $setting ) {
					\register_setting(
						SettingsPage::OPTION_GROUP_PREFIX . $tab->slug,
						$setting->option_name,
						array(
							'type'              => $setting->wp_type,
							'sanitize_callback' => fn ( $value ) => $this->sanitizer->sanitize( $setting, $value ),
							'default'           => $setting->default_value,
						)
					);
				}

				\add_settings_field(
					$field->id,
					$field->label,
					function () use ( $field ): void {
						$this->renderer->render( $field );
					},
					SettingsPage::PAGE_SLUG . '-' . $tab->slug,
					$section->id,
					array( 'label_for' => $field->primary()->option_name )
				);
			}
		}
	}
}
