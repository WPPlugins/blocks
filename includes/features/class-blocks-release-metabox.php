<?php
/**
 * Release editor metabox.
 *
 * Handles the five `_release_*` meta keys via classic-editor metabox.
 *
 * The metabox save handler is the only writer. The keys are not registered
 * for REST writes.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Release editor metabox.
 *
 * @since 026.05.01
 */
final class Blocks_Release_Metabox {

	const NONCE_ACTION = 'blocks_release_save';
	const NONCE_NAME   = 'blocks_release_nonce';
	const OPTION_NAME  = 'blocks_release_enabled';

	const META_TITLE        = '_release_title';
	const META_SUMMARY      = '_release_summary';
	const META_IMPROVEMENTS = '_release_improvements';
	const META_FIXES        = '_release_fixes';
	const META_PATCHES      = '_release_patches';

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_' . Blocks_Release_Post_Type::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the metabox.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_meta_box(): void {
		add_meta_box(
			'blocks-release-fields',
			__( 'Release Details', 'blocks' ),
			array( $this, 'render' ),
			Blocks_Release_Post_Type::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Enqueue JS+CSS only on the release-edit screen.
	 *
	 * @since 026.05.01
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
			return;
		}
		$screen = get_current_screen();
		if ( null === $screen || Blocks_Release_Post_Type::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script(
			'blocks-release-metabox',
			plugins_url( 'assets/js/blocks-release-metabox.js', BLOCKS_PLUGIN ),
			array(),
			BLOCKS_VERSION,
			true
		);
		wp_enqueue_style(
			'blocks-release-metabox',
			plugins_url( 'assets/css/blocks-release-metabox.css', BLOCKS_PLUGIN ),
			array(),
			BLOCKS_VERSION
		);
	}

	/**
	 * Render the metabox markup.
	 *
	 * @since 026.05.01
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$values = array(
			'release_title'        => self::meta_string( $post->ID, self::META_TITLE ),
			'release_summary'      => self::meta_string( $post->ID, self::META_SUMMARY ),
			'release_improvements' => self::meta_string( $post->ID, self::META_IMPROVEMENTS ),
			'release_fixes'        => self::meta_string( $post->ID, self::META_FIXES ),
			'release_patches'      => self::meta_string( $post->ID, self::META_PATCHES ),
		);
		?>
		<div class="blocks-release-editor">
			<div class="blocks-release-field">
				<label for="blocks-release-title"><?php esc_html_e( 'Release Title', 'blocks' ); ?></label>
				<input type="text" id="blocks-release-title" name="release_title" value="<?php echo esc_attr( $values['release_title'] ); ?>" class="widefat" autocomplete="off">
			</div>
			<div class="blocks-release-field">
				<label for="blocks-release-summary"><?php esc_html_e( 'Summary', 'blocks' ); ?></label>
				<textarea id="blocks-release-summary" name="release_summary" class="widefat" rows="2"><?php echo esc_textarea( $values['release_summary'] ); ?></textarea>
			</div>
			<div class="blocks-release-sections">
				<?php $this->render_list_field( 'blocks-release-improvements', 'release_improvements', __( 'Improvements', 'blocks' ), $values['release_improvements'] ); ?>
				<?php $this->render_list_field( 'blocks-release-fixes',        'release_fixes',        __( 'Fixes', 'blocks' ),        $values['release_fixes'] ); ?>
				<?php $this->render_list_field( 'blocks-release-patches',      'release_patches',      __( 'Patches', 'blocks' ),      $values['release_patches'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a single bullet-list textarea field.
	 *
	 * @since 026.05.01
	 *
	 * @param string $id    HTML id (and counter target).
	 * @param string $name  Form name.
	 * @param string $label Translated label.
	 * @param string $value Current textarea content.
	 * @return void
	 */
	private function render_list_field( string $id, string $name, string $label, string $value ): void {
		?>
		<div class="blocks-release-field">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<span class="blocks-release-count" data-target="<?php echo esc_attr( $id ); ?>">(<?php echo (int) $this->count_lines( $value ); ?>)</span>
			</label>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="widefat blocks-release-list" rows="5"><?php echo esc_textarea( $value ); ?></textarea>
		</div>
		<?php
	}

	/**
	 * Save the metabox fields.
	 *
	 * @since 026.05.01
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save( int $post_id, WP_Post $post ): void {
		unset( $post );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- This block IS the nonce verification.
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified on the next line via wp_verify_nonce.
		$raw_nonce    = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		$nonce_result = wp_verify_nonce( $raw_nonce, self::NONCE_ACTION );
		if ( false === $nonce_result || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		update_post_meta( $post_id, self::META_TITLE,        $this->posted_text( 'release_title' ) );
		update_post_meta( $post_id, self::META_SUMMARY,      $this->posted_textarea( 'release_summary' ) );
		update_post_meta( $post_id, self::META_IMPROVEMENTS, $this->posted_textarea( 'release_improvements' ) );
		update_post_meta( $post_id, self::META_FIXES,        $this->posted_textarea( 'release_fixes' ) );
		update_post_meta( $post_id, self::META_PATCHES,      $this->posted_textarea( 'release_patches' ) );

		// Server-side single-term enforcement (safety net for the JS radio behavior).
		$terms = wp_get_post_terms(
			$post_id,
			Blocks_Release_Post_Type::TAXONOMY,
			array(
				'fields'  => 'ids',
				'orderby' => 'term_id',
				'order'   => 'ASC',
			)
		);
		if ( is_array( $terms ) && count( $terms ) > 1 ) {
			wp_set_post_terms( $post_id, array( (int) $terms[0] ), Blocks_Release_Post_Type::TAXONOMY );
		}
	}

	/**
	 * Read a $_POST text field with type narrowing + sanitize.
	 *
	 * @since 026.05.01
	 *
	 * @param string $field Form field name.
	 * @return string
	 */
	private function posted_text( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified before caller reads fields.
		if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified before caller reads fields.
		return sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
	}

	/**
	 * Read a $_POST textarea field with type narrowing + sanitize.
	 *
	 * @since 026.05.01
	 *
	 * @param string $field Form field name.
	 * @return string
	 */
	private function posted_textarea( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified before caller reads fields.
		if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified before caller reads fields.
		return sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
	}

	/**
	 * Count non-empty lines in a textarea value.
	 *
	 * @since 026.05.01
	 *
	 * @param string $text Raw value.
	 * @return int
	 */
	/**
	 * Read a post meta value coerced to string (mixed → string).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string
	 */
	private static function meta_string( int $post_id, string $key ): string {
		$value = get_post_meta( $post_id, $key, true );
		return is_string( $value ) ? $value : '';
	}

	private function count_lines( string $text ): int {
		if ( '' === trim( $text ) ) {
			return 0;
		}
		return count( array_filter( array_map( 'trim', explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $text ) ) ) ) );
	}
}
