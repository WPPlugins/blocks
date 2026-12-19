<?php
/**
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param mixed $value
 * @return int
 */
function blocks_absint_value( $value ): int {
	return absint( is_scalar( $value ) || is_array( $value ) ? $value : 0 );
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return int
 */
function blocks_request_absint( array $source, string $key ): int {
	return blocks_absint_value( $source[ $key ] ?? null );
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return array<int>
 */
function blocks_request_absint_list( array $source, string $key ): array {
	$ids = array();
	if ( ! isset( $source[ $key ] ) ) {
		return $ids;
	}
	foreach ( (array) wp_unslash( $source[ $key ] ) as $index => $value ) {
		$ids[ $index ] = blocks_absint_value( $value );
	}
	return $ids;
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return float
 */
function blocks_request_float( array $source, string $key ): float {
	$value = $source[ $key ] ?? null;
	if ( is_array( $value ) ) {
		return array() === $value ? 0.0 : 1.0;
	}
	return is_scalar( $value ) ? (float) $value : 0.0;
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return string
 */
function blocks_request_text( array $source, string $key ): string {
	$value = $source[ $key ] ?? null;
	return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return array<string>
 */
function blocks_request_text_list( array $source, string $key ): array {
	$texts = array();
	if ( ! isset( $source[ $key ] ) || ! is_array( $source[ $key ] ) ) {
		return $texts;
	}
	foreach ( $source[ $key ] as $index => $value ) {
		$texts[ $index ] = is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}
	return $texts;
}

/**
 * @param array<mixed> $source
 * @param string       $key
 * @return string|null
 */
function blocks_request_hex_color( array $source, string $key ) {
	$value = $source[ $key ] ?? null;
	return is_string( $value ) ? sanitize_hex_color( wp_unslash( $value ) ) : null;
}

function blocks_delete_nonce_action( int $post_id ): string {
	return 'blocks-delete-cms-block_' . $post_id;
}

function blocks_handle_save_action() {
	if ( ! isset( $_POST['post_ID'] ) ) {
		wp_die( esc_html__( 'Missing required data.', 'blocks' ) );
	}

	$id = is_scalar( $_POST['post_ID'] ) || is_array( $_POST['post_ID'] ) ? (int) $_POST['post_ID'] : 0;
	check_admin_referer( 'blocks-save-cms-block_' . $id );

	if ( ! current_user_can( 'blocks_edit_cms_block', $id ) ) {
		wp_die( esc_html__( 'You are not allowed to edit this item.', 'blocks' ) );
	}

	$id = blocks_save( $id );

	$query = array(
		'message'    => ( -1 === blocks_request_absint( $_POST, 'post_ID' ) ) ? 'created' : 'saved',
		'post'       => $id,
		'active-tab' => isset( $_POST['active-tab'] ) ? blocks_request_absint( $_POST, 'active-tab' ) : 0,
	);

	wp_safe_redirect( add_query_arg( $query, menu_page_url( 'block', false ) ) );
	exit();
}

function blocks_handle_copy_action() {
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- absint handles sanitization, nonce checked below.
	$id = empty( $_POST['post_ID'] )
		? ( isset( $_REQUEST['post'] ) ? absint( is_scalar( $_REQUEST['post'] ) || is_array( $_REQUEST['post'] ) ? $_REQUEST['post'] : 0 ) : 0 )
		: absint( is_scalar( $_POST['post_ID'] ) || is_array( $_POST['post_ID'] ) ? $_POST['post_ID'] : 0 );
	// phpcs:enable

	check_admin_referer( 'blocks-copy-cms-block_' . $id );

	if ( ! current_user_can( 'blocks_edit_cms_block', $id ) ) {
		wp_die( esc_html__( 'You are not allowed to edit this item.', 'blocks' ) );
	}

	$query = array();

	$cms_block = Blocks::get_instance( $id );
	if ( $cms_block ) {
		$new_cms_block = $cms_block->copy();
		$new_cms_block->save();
		$query['post']    = $new_cms_block->id();
		$query['message'] = 'created';
	}

	wp_safe_redirect( add_query_arg( $query, menu_page_url( 'block', false ) ) );
	exit();
}

function blocks_handle_delete_action() {
	if ( ! empty( $_POST['post_ID'] ) ) {
		check_admin_referer( blocks_delete_nonce_action( absint( is_scalar( $_POST['post_ID'] ) || is_array( $_POST['post_ID'] ) ? $_POST['post_ID'] : 0 ) ) );
	} elseif ( isset( $_REQUEST['post'] ) && ! is_array( $_REQUEST['post'] ) ) {
		check_admin_referer( blocks_delete_nonce_action( absint( is_scalar( $_REQUEST['post'] ) ? $_REQUEST['post'] : 0 ) ) );
	} else {
		check_admin_referer( 'bulk-posts' );
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint() via array_map sanitizes all values.
	$posts = ! empty( $_POST['post_ID'] )
		? blocks_request_absint_list( $_POST, 'post_ID' )
		: blocks_request_absint_list( $_REQUEST, 'post' );

	$deleted = 0;

	foreach ( $posts as $post ) {
		$post = Blocks::get_instance( absint( $post ) );

		if ( empty( $post ) ) {
			continue;
		}

		if ( ! current_user_can( 'blocks_delete_cms_block', $post->id() ) ) {
			wp_die( esc_html__( 'You are not allowed to delete this item.', 'blocks' ) );
		}

		if ( ! $post->delete() ) {
			wp_die( esc_html__( 'Error in deleting.', 'blocks' ) );
		}

		++$deleted;
	}

	$query = array();
	if ( ! empty( $deleted ) ) {
		$query['message'] = 'deleted';
	}

	wp_safe_redirect( add_query_arg( $query, menu_page_url( 'block', false ) ) );
	exit();
}

function blocks_handle_restore_action() {
	$id = isset( $_GET['post'] ) ? absint( is_scalar( $_GET['post'] ) || is_array( $_GET['post'] ) ? $_GET['post'] : 0 ) : 0;
	check_admin_referer( 'blocks-restore-cms-block_' . $id );
	$post = Blocks::get_instance( $id );
	if ( ! $post || ! current_user_can( 'blocks_delete_cms_block', $id ) || 'trash' !== get_post_status( $id ) ) {
		wp_die( esc_html__( 'You are not allowed to restore this item.', 'blocks' ) );
	}
	if ( ! wp_untrash_post( $id ) ) {
		wp_die( esc_html__( 'Unable to restore this item.', 'blocks' ) );
	}
	wp_safe_redirect( add_query_arg( 'message', 'restored', menu_page_url( 'block', false ) ) );
	exit;
}

function blocks_current_action() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Just reading action parameter.
	if ( isset( $_REQUEST['action'] ) && -1 !== $_REQUEST['action'] ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return sanitize_key( is_scalar( $_REQUEST['action'] ) ? (string) $_REQUEST['action'] : '' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_REQUEST['action2'] ) && -1 !== $_REQUEST['action2'] ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return sanitize_key( is_scalar( $_REQUEST['action2'] ) ? (string) $_REQUEST['action2'] : '' );
	}
	return false;
}

/**
 * @param array $existing_properties Existing properties.
 * @return array Processed properties.
 */
// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in blocks_handle_save_action before calling this.
function blocks_process_properties( $existing_properties ) {
	$properties = $existing_properties;

	$properties['wsbenvolver'] = isset( $_POST['blocks-wsbenvolver'] )
		? blocks_request_absint( $_POST, 'blocks-wsbenvolver' ) : 0;

	$properties['wsbautop'] = isset( $_POST['blocks-wsbautop'] )
		? blocks_request_absint( $_POST, 'blocks-wsbautop' ) : 0;

	$properties['wsbtipoenvol'] = isset( $_POST['blocks-wsbtipoenvol'] )
		? blocks_request_absint( $_POST, 'blocks-wsbtipoenvol' ) : 1;

	$properties['wsbclaseenvol'] = '';
	if ( isset( $_POST['blocks-wsbclaseenvol'] ) ) {
		$classes                     = blocks_request_text( $_POST, 'blocks-wsbclaseenvol' );
		$class_array                 = array_filter( array_map( 'sanitize_html_class', explode( ' ', $classes ) ) );
		$properties['wsbclaseenvol'] = implode( ' ', $class_array );
	}

	$properties['wsbtabvisual'] = isset( $_POST['blocks-wsbtabvisual'] )
		? blocks_request_absint( $_POST, 'blocks-wsbtabvisual' ) : 0;

	$properties['visibility'] = isset( $_POST['blocks-visibility'] )
		? blocks_request_text( $_POST, 'blocks-visibility' ) : 'all';

	$properties['popup_enabled'] = isset( $_POST['blocks-popup-enabled'] )
		? blocks_request_absint( $_POST, 'blocks-popup-enabled' ) : 0;

	$properties['popup_delay'] = isset( $_POST['blocks-popup-delay'] )
		? blocks_request_absint( $_POST, 'blocks-popup-delay' ) : 5;

	$properties['popup_scroll'] = isset( $_POST['blocks-popup-scroll'] )
		? blocks_request_absint( $_POST, 'blocks-popup-scroll' ) : 50;

	$properties['popup_cookie'] = isset( $_POST['blocks-popup-cookie'] )
		? blocks_request_absint( $_POST, 'blocks-popup-cookie' ) : 7;

	$properties['popup_close_delay'] = isset( $_POST['blocks-popup-close-delay'] )
		? blocks_request_float( $_POST, 'blocks-popup-close-delay' ) : 5.5;

	$properties['popup_overlay_color'] = isset( $_POST['blocks-popup-overlay-color'] )
		? blocks_request_hex_color( $_POST, 'blocks-popup-overlay-color' ) : '#000000';

	$properties['popup_overlay_opacity'] = isset( $_POST['blocks-popup-overlay-opacity'] )
		? max( 0, min( 1, blocks_request_float( $_POST, 'blocks-popup-overlay-opacity' ) ) ) : 0.8;

	$properties['popup_close_button'] = isset( $_POST['blocks-popup-close-button'] )
		? blocks_request_absint( $_POST, 'blocks-popup-close-button' ) : 0;

	$properties['popup_close_overlay'] = isset( $_POST['blocks-popup-close-overlay'] )
		? blocks_request_absint( $_POST, 'blocks-popup-close-overlay' ) : 0;

	$properties['popup_close_escape'] = isset( $_POST['blocks-popup-close-escape'] )
		? blocks_request_absint( $_POST, 'blocks-popup-close-escape' ) : 0;

	$properties['banner_enabled'] = isset( $_POST['blocks-banner-enabled'] )
		? blocks_request_absint( $_POST, 'blocks-banner-enabled' ) : 0;

	$properties['banner_position'] = isset( $_POST['blocks-banner-position'] )
		? blocks_request_text( $_POST, 'blocks-banner-position' ) : 'bottom';

	$properties['banner_bg_color'] = isset( $_POST['blocks-banner-bg-color'] )
		? blocks_request_hex_color( $_POST, 'blocks-banner-bg-color' ) : '#1e3a5f';

	$properties['banner_text_color'] = isset( $_POST['blocks-banner-text-color'] )
		? blocks_request_hex_color( $_POST, 'blocks-banner-text-color' ) : '#ffffff';

	$properties['banner_dismissible'] = isset( $_POST['blocks-banner-dismissible'] )
		? blocks_request_absint( $_POST, 'blocks-banner-dismissible' ) : 0;

	$properties['banner_cookie'] = isset( $_POST['blocks-banner-cookie'] )
		? blocks_request_absint( $_POST, 'blocks-banner-cookie' ) : 7;

	$properties['banner_sticky'] = isset( $_POST['blocks-banner-sticky'] )
		? blocks_request_absint( $_POST, 'blocks-banner-sticky' ) : 0;

	$properties['banner_padding'] = isset( $_POST['blocks-banner-padding'] )
		? blocks_request_absint( $_POST, 'blocks-banner-padding' ) : 12;

	$properties['banner_font_size'] = isset( $_POST['blocks-banner-font-size'] )
		? blocks_request_absint( $_POST, 'blocks-banner-font-size' ) : 14;

	$properties['banner_bg_opacity'] = isset( $_POST['blocks-banner-bg-opacity'] )
		? max( 0, min( 1, blocks_request_float( $_POST, 'blocks-banner-bg-opacity' ) ) ) : 0.8;

	$properties['banner_bg_blur'] = isset( $_POST['blocks-banner-bg-blur'] )
		? max( 0, min( 20, blocks_request_absint( $_POST, 'blocks-banner-bg-blur' ) ) ) : 6;

	$properties['banner_countdown_enabled'] = isset( $_POST['blocks-banner-countdown-enabled'] )
		? blocks_request_absint( $_POST, 'blocks-banner-countdown-enabled' ) : 0;

	$properties['banner_countdown_end'] = isset( $_POST['blocks-banner-countdown-end'] )
		? blocks_request_text( $_POST, 'blocks-banner-countdown-end' ) : '';

	$properties['banner_countdown_label'] = isset( $_POST['blocks-banner-countdown-label'] )
		? blocks_request_text( $_POST, 'blocks-banner-countdown-label' ) : __( 'Ends in:', 'blocks' );

	$properties['banner_product_id'] = isset( $_POST['blocks-banner-product-id'] )
		? blocks_request_absint( $_POST, 'blocks-banner-product-id' ) : '';

	if ( isset( $_POST['blocks-banner-variation-ids'] ) ) {
		$variation_ids = wp_unslash( $_POST['blocks-banner-variation-ids'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per-type below.
		if ( is_array( $variation_ids ) ) {
			$variation_ids                      = array_map( 'blocks_absint_value', $variation_ids );
			$variation_ids                      = array_filter( $variation_ids );
			$properties['banner_variation_ids'] = implode( ',', $variation_ids );
		} else {
			$properties['banner_variation_ids'] = is_string( $variation_ids ) ? sanitize_text_field( wp_unslash( $variation_ids ) ) : '';
		}
	} else {
		$properties['banner_variation_ids'] = '';
	}

	$properties['banner_button_text'] = isset( $_POST['blocks-banner-button-text'] )
		? blocks_request_text( $_POST, 'blocks-banner-button-text' ) : __( 'Shop Now', 'blocks' );

	$properties['banner_button_style'] = isset( $_POST['blocks-banner-button-style'] )
		? blocks_request_text( $_POST, 'blocks-banner-button-style' ) : 'rainbow-shimmer';

	$properties['banner_discount'] = isset( $_POST['blocks-banner-discount'] )
		? max( 5, min( 90, blocks_request_absint( $_POST, 'blocks-banner-discount' ) ) ) : 35;

	$valid_expiry                = array( '30M', '1H', '2H', '3H', '24H' );
	$properties['banner_expiry'] = isset( $_POST['blocks-banner-expiry'] ) && in_array( $_POST['blocks-banner-expiry'], $valid_expiry, true )
		? sanitize_text_field( wp_unslash( $_POST['blocks-banner-expiry'] ) ) : '2H';

	if ( isset( $_POST['blocks-form'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_kses_post handles sanitization.
		$content = wp_unslash( $_POST['blocks-form'] );

		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$content = wp_kses_post( is_string( $content ) ? $content : '' );
		}

		$properties['form'] = $content;
	}

	return $properties;
}
// phpcs:enable WordPress.Security.NonceVerification.Missing

/** @param int $post_id Post ID. */
// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in blocks_handle_save_action before calling this.
function blocks_save_taxonomies( $post_id ) {
	$term_ids = array();

	if ( ! empty( $_POST['new_category_name'] ) ) {
		$new_cat_name = blocks_request_text( $_POST, 'new_category_name' );
		$new_term     = wp_insert_term( $new_cat_name, 'blocks_category' );
		if ( ! is_wp_error( $new_term ) ) {
			$term_ids[] = $new_term['term_id'];
		}
	}

	if ( isset( $_POST['blocks_category_new'] ) && is_array( $_POST['blocks_category_new'] ) ) {
		$new_categories = blocks_request_text_list( $_POST, 'blocks_category_new' );
		foreach ( $new_categories as $new_cat_name ) {
			if ( ! empty( $new_cat_name ) ) {
				$existing = term_exists( $new_cat_name, 'blocks_category' );
				if ( $existing ) {
					$term_ids[] = $existing['term_id'];
				} else {
					$new_term = wp_insert_term( $new_cat_name, 'blocks_category' );
					if ( ! is_wp_error( $new_term ) ) {
						$term_ids[] = $new_term['term_id'];
					}
				}
			}
		}
	}

	if ( isset( $_POST['blocks_category'] ) && is_array( $_POST['blocks_category'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint handles sanitization.
		$existing_term_ids = blocks_request_absint_list( $_POST, 'blocks_category' );
		$term_ids          = array_merge( $term_ids, $existing_term_ids );
	}

	wp_set_post_terms( $post_id, array_unique( $term_ids ), 'blocks_category' );

	if ( isset( $_POST['blocks_tags'] ) ) {
		$tags_input = blocks_request_text( $_POST, 'blocks_tags' );
		$tags_array = array_map( 'trim', explode( ',', $tags_input ) );
		$tags_array = array_filter( $tags_array );
		wp_set_post_terms( $post_id, $tags_array, 'blocks_tag' );
	} else {
		wp_set_post_terms( $post_id, array(), 'blocks_tag' );
	}
}
// phpcs:enable WordPress.Security.NonceVerification.Missing

/**
 * @param int $post_id Post ID (-1 for new block).
 * @return int|false Saved post ID or false on failure.
 */
// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in blocks_handle_save_action before calling this.
function blocks_save( $post_id = -1 ) {
	$cms_block = null;

	if ( -1 !== $post_id ) {
		$cms_block = Blocks::get_instance( $post_id );
	}

	if ( ! $cms_block ) {
		$cms_block = Blocks::get_template();
	}

	if ( isset( $_POST['post_title'] ) ) {
		$cms_block->set_title( blocks_request_text( $_POST, 'post_title' ) );
	}

	if ( isset( $_POST['blocks-locale'] ) ) {
		$locale = blocks_request_text( $_POST, 'blocks-locale' );
		if ( blocks_is_valid_locale( $locale ) ) {
			$cms_block->locale = $locale;
		}
	}

	if ( isset( $_POST['post_status'] ) ) {
		$cms_block->post_status = is_string( $_POST['post_status'] ) ? sanitize_key( wp_unslash( $_POST['post_status'] ) ) : '';
	}

	$properties = blocks_process_properties( $cms_block->get_properties() );
	$cms_block->set_properties( $properties );

	do_action( 'blocks_save', $cms_block );

	$saved_id = $cms_block->save();

	if ( $saved_id ) {
		blocks_save_taxonomies( $saved_id );

		$popup_enabled = isset( $properties['popup_enabled'] ) ? absint( $properties['popup_enabled'] ) : 0;
		update_post_meta( $saved_id, '_blocks_popup_enabled', $popup_enabled );

		$banner_enabled = isset( $properties['banner_enabled'] ) ? absint( $properties['banner_enabled'] ) : 0;
		update_post_meta( $saved_id, '_blocks_banner_enabled', $banner_enabled );
	}

	return $saved_id;
}
// phpcs:enable WordPress.Security.NonceVerification.Missing
