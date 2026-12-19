<?php
/**
 * SVG upload integration guard.
 *
 * Blocks does NOT add a `upload_mimes` filter for SVGs. SVG files can carry
 * `<script>` and other XSS vectors; allowing them without sanitization is
 * a documented security hole.
 *
 * Instead, this class verifies that Safe SVG (https://wordpress.org/plugins/safe-svg)
 * is active and owns BOTH `wp_handle_upload_prefilter` and
 * `wp_handle_sideload_prefilter`. If Safe SVG is not active, Blocks emits
 * an admin notice and refuses to participate — the user must install
 * Safe SVG to use SVGs.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/** @since 026.05.01 */
final class Blocks_Svg_Upload {

	const OPTION_NAME = 'blocks_svg_upload_enabled';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		if ( ! self::has_safe_svg_upload_pipeline() ) {
			add_action( 'admin_notices', array( $this, 'render_missing_sanitizer_notice' ) );
		}
	}

	/**
	 * @since 026.05.01
	 * @return bool
	 */
	public static function has_safe_svg_upload_pipeline(): bool {
		return defined( 'SAFE_SVG_VERSION' )
			&& ( class_exists( 'SafeSvg\\safe_svg' ) || class_exists( 'safe_svg' ) )
			&& has_filter( 'wp_handle_upload_prefilter' )
			&& has_filter( 'wp_handle_sideload_prefilter' );
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function render_missing_sanitizer_notice(): void {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				esc_html_e(
					'Blocks: SVG uploads are enabled, but Safe SVG is not active. Install and activate Safe SVG; Blocks will not add an unsanitized SVG MIME bypass.',
					'blocks'
				);
				?>
			</p>
		</div>
		<?php
	}
}
