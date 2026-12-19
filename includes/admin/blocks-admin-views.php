<?php
/**
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

function blocks_admin_management_page() {
	$post = blocks_get_current();
	if ( $post ) {
		$post_id = $post->initial() ? -1 : $post->id();
		blocks_admin_edit_page( $post, $post_id );
		return;
	}

	$list_table = new Blocks_List_Table();
	$list_table->prepare_items();
	?>
	<div class="wrap">
		<h2>
			<?php
			echo esc_html__( 'Blocks', 'blocks' );
			if ( current_user_can( 'blocks_edit_cms_blocks' ) ) {
				echo ' <a href="' . esc_url( menu_page_url( 'block-new', false ) ) . '" class="add-new-h2">' . esc_html__( 'Add New', 'blocks' ) . '</a>';
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, no data modification.
			if ( ! empty( $_REQUEST['s'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$search_term = is_string( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
				printf(
					'<span class="subtitle">%s</span>',
					sprintf(
						/* translators: %s: search term */
						esc_html__( 'Search results for "%s"', 'blocks' ),
						esc_html( $search_term )
					)
				);
			}
			?>
		</h2>

		<?php do_action( 'blocks_admin_notices' ); ?>
		<?php $list_table->views(); ?>

		<form method="get" action="">
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, no data modification.
			$page_value = isset( $_REQUEST['page'] ) && is_string( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '';
			?>
			<input type="hidden" name="page" value="<?php echo esc_attr( $page_value ); ?>" />
			<?php if ( $list_table->is_trash_view() ) : ?>
				<input type="hidden" name="post_status" value="trash" />
			<?php endif; ?>
			<?php $list_table->search_box( esc_html__( 'Search Block', 'blocks' ), 'blocks-search' ); ?>
			<?php $list_table->display(); ?>
		</form>
	</div>
	<?php
}

function blocks_admin_add_new_page() {
	$post    = Blocks::get_template();
	$post_id = -1;
	blocks_admin_edit_page( $post, $post_id );
}

function blocks_admin_edit_page( $post, $post_id ) {
	?>
	<div class="wrap">
		<h2>
			<?php
			if ( $post->initial() ) {
				echo esc_html__( 'Add New Block', 'blocks' );
			} else {
				echo esc_html__( 'Edit Block', 'blocks' );
				if ( current_user_can( 'blocks_edit_cms_blocks' ) ) {
					echo ' <a href="' . esc_url( menu_page_url( 'block-new', false ) ) . '" class="add-new-h2">' . esc_html__( 'Add New', 'blocks' ) . '</a>';
				}
			}
			?>
		</h2>

		<?php do_action( 'blocks_admin_notices' ); ?>

		<?php if ( $post ) : ?>
		<form method="post" action="<?php echo esc_url( add_query_arg( array( 'post' => $post_id ), menu_page_url( 'block', false ) ) ); ?>" id="blocks-admin-form-element"<?php do_action( 'blocks_post_edit_form_tag' ); ?>>
			<?php
			if ( current_user_can( 'blocks_edit_cms_block', $post_id ) ) {
				wp_nonce_field( 'blocks-save-cms-block_' . $post_id );
			}
			?>
			<input type="hidden" id="post_ID" name="post_ID" value="<?php echo (int) $post_id; ?>" />
			<input type="hidden" id="blocks-locale" name="blocks-locale" value="<?php echo esc_attr( $post->locale ); ?>" />
			<input type="hidden" id="hiddenaction" name="action" value="save" />
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, reading active-tab for UI state.
			$active_tab = isset( $_GET['active-tab'] ) ? absint( is_scalar( $_GET['active-tab'] ) || is_array( $_GET['active-tab'] ) ? $_GET['active-tab'] : 0 ) : 0;
			?>
			<input type="hidden" id="active-tab" name="active-tab" value="<?php echo esc_attr( (string) $active_tab ); ?>" />

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">

					<div id="post-body-content">
						<?php blocks_admin_title_area( $post, $post_id ); ?>
						<?php blocks_admin_content_editor( $post ); ?>
					</div>

					<div id="postbox-container-1" class="postbox-container">
						<div id="side-sortables" class="meta-box-sortables">
							<?php blocks_admin_status_box( $post, $post_id ); ?>
							<?php
							if ( ! $post->initial() ) {
								blocks_admin_categories_box( $post, $post_id );
							}
							?>
							<?php
							if ( ! $post->initial() ) {
								blocks_admin_tags_box( $post, $post_id );
							}
							?>
						</div>
					</div>

					<div id="postbox-container-2" class="postbox-container">
						<div id="normal-sortables" class="meta-box-sortables">
							<?php blocks_admin_settings_box( $post, $post_id ); ?>
						</div>
					</div>

				</div>
				<br class="clear" />
			</div>
		</form>
		<?php endif; ?>
	</div>
	<?php
	do_action( 'blocks_admin_footer', $post );
}

function blocks_admin_title_area( $post, $post_id ) {
	?>
	<div id="titlediv">
		<div id="titlewrap">
			<label class="screen-reader-text" id="title-prompt-text" for="title">
				<?php echo esc_html__( 'Enter title here', 'blocks' ); ?>
			</label>
			<?php
			$posttitle_atts = array(
				'type'         => 'text',
				'name'         => 'post_title',
				'size'         => 30,
				'value'        => $post->initial() ? '' : $post->title(),
				'id'           => 'title',
				'spellcheck'   => 'true',
				'autocomplete' => 'off',
				'disabled'     => current_user_can( 'blocks_edit_cms_block', $post_id ) ? '' : 'disabled',
			);
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks_format_atts escapes all values.
			printf( '<input %s />', blocks_format_atts( $posttitle_atts ) );
			?>
		</div>
		<div class="inside">
			<?php if ( ! $post->initial() ) : ?>
			<p class="description">
				<label for="blocks-shortcode">
					<?php echo esc_html__( 'Copy this shortcode and paste it into your post, page, or text widget content:', 'blocks' ); ?>
				</label>
				<span class="shortcode wp-ui-highlight">
					<input type="text" id="blocks-shortcode" onfocus="this.select();" readonly="readonly" class="large-text code" value="<?php echo esc_attr( $post->shortcode() ); ?>" />
					<button type="button" class="shortcode-copy" title="<?php esc_attr_e( 'Copy', 'blocks' ); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg><?php esc_html_e( 'Copy', 'blocks' ); ?></button>
				</span>
			</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function blocks_admin_content_editor( $post ) {
	$wsbtabvisual = $post->prop( 'wsbtabvisual' );
	?>
	<div id="cms-block-editor">
		<?php
		$args = array(
			'textarea_rows' => 6,
			'teeny'         => false,
			'tinymce'       => $wsbtabvisual,
			'quicktags'     => true,
			'wpautop'       => true,
		);

		$content = $post->prop( 'form' );
		$content = wp_unslash( $content );

		wp_editor(
			$content,
			'blocks-form',
			$args
		);
		?>
	</div>
	<?php
}

function blocks_admin_status_box( $post, $post_id ) {
	if ( ! current_user_can( 'blocks_edit_cms_block', $post_id ) ) {
		return;
	}

	$post_obj    = $post->initial() ? null : get_post( $post_id );
	$post_obj    = $post_obj instanceof WP_Post ? $post_obj : null;
	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );
	$date_format = is_scalar( $date_format ) ? (string) $date_format : '';
	$time_format = is_scalar( $time_format ) ? (string) $time_format : '';
	$post_status = $post_obj ? $post_obj->post_status : 'publish';
	$post_date   = $post_obj ? (string) get_post_time( $date_format . ' @ ' . $time_format, false, $post_obj ) : '';
	?>
	<div id="submitdiv" class="postbox">
		<div class="postbox-header">
			<h2 class="hndle ui-sortable-handle"><span><?php echo esc_html__( 'Publish', 'blocks' ); ?></span></h2>
		</div>
		<div class="inside">
			<div class="submitbox" id="submitpost">
				<?php if ( ! $post->initial() ) : ?>
				<div id="minor-publishing">
					<div id="misc-publishing-actions">

						<div class="misc-pub-section misc-pub-post-status">
							<label for="post_status"><?php echo esc_html__( 'Status:', 'blocks' ); ?></label>
							<span id="post-status-display">
								<?php
								$status_labels = array(
									'publish' => __( 'Published', 'blocks' ),
									'draft'   => __( 'Draft', 'blocks' ),
									'pending' => __( 'Pending Review', 'blocks' ),
								);
								echo esc_html( $status_labels[ $post_status ] ?? ucfirst( $post_status ) );
								?>
							</span>
							<a href="#post_status" class="edit-post-status hide-if-no-js button-link" role="button">
								<span aria-hidden="true"><?php echo esc_html__( 'Edit', 'blocks' ); ?></span>
							</a>
							<div id="post-status-select" class="hide-if-js">
								<input type="hidden" name="hidden_post_status" id="hidden_post_status" value="<?php echo esc_attr( $post_status ); ?>" />
								<select name="post_status" id="post_status">
									<option value="publish"<?php selected( $post_status, 'publish' ); ?>><?php echo esc_html__( 'Published', 'blocks' ); ?></option>
									<option value="pending"<?php selected( $post_status, 'pending' ); ?>><?php echo esc_html__( 'Pending Review', 'blocks' ); ?></option>
									<option value="draft"<?php selected( $post_status, 'draft' ); ?>><?php echo esc_html__( 'Draft', 'blocks' ); ?></option>
								</select>
								<a href="#post_status" class="save-post-status hide-if-no-js button"><?php echo esc_html__( 'OK', 'blocks' ); ?></a>
								<a href="#post_status" class="cancel-post-status hide-if-no-js button-cancel"><?php echo esc_html__( 'Cancel', 'blocks' ); ?></a>
							</div>
						</div>

						<div class="misc-pub-section misc-pub-visibility">
							<?php echo esc_html__( 'Visibility:', 'blocks' ); ?> <span id="post-visibility-display"><?php echo esc_html__( 'Public', 'blocks' ); ?></span>
						</div>

						<div class="misc-pub-section curtime misc-pub-curtime">
							<span id="timestamp">
								<?php
								printf(
									/* translators: %s: publication date */
									esc_html__( 'Published on: %s', 'blocks' ),
									'<b>' . esc_html( $post_date ) . '</b>'
								);
								?>
							</span>
						</div>

						<div class="misc-pub-section">
							<button type="button"
								id="blocks-duplicate-btn"
								class="button button-secondary button-large"
								style="width: 100%;"
								data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
								data-action-url="<?php echo esc_url( add_query_arg( array( 'post' => $post_id ), menu_page_url( 'block', false ) ) ); ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'blocks-copy-cms-block_' . $post_id ) ); ?>">
								<?php echo esc_html__( 'Duplicate', 'blocks' ); ?>
							</button>
						</div>

					</div>
					<div class="clear"></div>
				</div>
				<?php endif; ?>

				<div id="major-publishing-actions">
					<?php if ( ! $post->initial() ) : ?>
						<?php $delete_nonce = wp_create_nonce( 'blocks-delete-cms-block_' . $post_id ); ?>
						<div id="delete-action">
							<a class="submitdelete deletion blocks-delete-btn" href="#"
								data-confirm="<?php echo esc_attr( __( 'Move this Block to Trash?', 'blocks' ) ); ?>"
								data-nonce="<?php echo esc_attr( $delete_nonce ); ?>">
								<?php echo esc_html__( 'Move to Trash', 'blocks' ); ?>
							</a>
						</div>
					<?php endif; ?>
					<div id="publishing-action">
						<span class="spinner"></span>
						<?php blocks_admin_save_button( $post_id ); ?>
					</div>
					<div class="clear"></div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function blocks_admin_categories_box( $post, $post_id ) {
	$taxonomy   = 'blocks_category';
	$terms      = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	$post_terms = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );

	$most_used = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 10,
			'hide_empty' => false,
		)
	);

	$terms      = is_wp_error( $terms ) ? array() : $terms;
	$post_terms = is_wp_error( $post_terms ) ? array() : $post_terms;
	$most_used  = is_wp_error( $most_used ) ? array() : $most_used;
	?>
	<div id="blocks-categories" class="postbox">
		<div class="postbox-header">
			<h2 class="hndle ui-sortable-handle"><span><?php echo esc_html__( 'Categories', 'blocks' ); ?></span></h2>
			<div class="handle-actions hide-if-no-js">
				<button type="button" class="handlediv" aria-expanded="true">
					<span class="screen-reader-text"><?php echo esc_html__( 'Toggle panel: Categories', 'blocks' ); ?></span>
					<span class="toggle-indicator" aria-hidden="true"></span>
				</button>
			</div>
		</div>
		<div class="inside">
			<div class="categorydiv" id="blocks-category-all">
				<ul id="blocks-category-tabs" class="category-tabs">
					<li class="tabs"><a href="#blocks-category-all-tab" class="blocks-category-tab"><?php echo esc_html__( 'All Categories', 'blocks' ); ?></a></li>
					<li class="hide-if-no-js"><a href="#blocks-category-most-used-tab" class="blocks-category-tab"><?php echo esc_html__( 'Most Used', 'blocks' ); ?></a></li>
				</ul>

				<div id="blocks-category-all-tab" class="tabs-panel">
					<ul class="categorychecklist form-no-clear">
						<?php if ( ! empty( $terms ) ) : ?>
							<?php foreach ( $terms as $term ) : ?>
								<li id="blocks-category-<?php echo esc_attr( (string) $term->term_id ); ?>">
									<label class="selectit">
										<input type="checkbox" name="blocks_category[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" id="in-blocks-category-<?php echo esc_attr( (string) $term->term_id ); ?>"<?php checked( in_array( $term->term_id, $post_terms, true ) ); ?> />
										<?php echo esc_html( $term->name ); ?>
									</label>
								</li>
							<?php endforeach; ?>
						<?php else : ?>
							<li><?php echo esc_html__( 'No categories', 'blocks' ); ?></li>
						<?php endif; ?>
					</ul>
				</div>

				<div id="blocks-category-most-used-tab" class="tabs-panel blocks-hidden">
					<ul class="categorychecklist form-no-clear">
						<?php if ( ! empty( $most_used ) ) : ?>
							<?php foreach ( $most_used as $term ) : ?>
								<li id="blocks-category-most-used-<?php echo esc_attr( (string) $term->term_id ); ?>" class="popular-category">
									<label class="selectit">
										<input type="checkbox" name="blocks_category[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>"<?php checked( in_array( $term->term_id, $post_terms, true ) ); ?> />
										<?php echo esc_html( $term->name ); ?>
									</label>
								</li>
							<?php endforeach; ?>
						<?php else : ?>
							<li><?php echo esc_html__( 'No categories', 'blocks' ); ?></li>
						<?php endif; ?>
					</ul>
				</div>

				<div id="blocks-category-adder" class="wp-hidden-children">
					<a id="blocks-category-add-toggle" href="#blocks-category-add" class="hide-if-no-js taxonomy-add-new">
						<?php echo esc_html__( '+ Add New Category', 'blocks' ); ?>
					</a>
					<p id="blocks-category-add" class="category-add wp-hidden-child">
						<label class="screen-reader-text" for="new-blocks-category"><?php echo esc_html__( 'Add New Category', 'blocks' ); ?></label>
						<input type="text" name="new_category_name" id="new-blocks-category" class="form-required form-input-tip" placeholder="<?php esc_attr_e( 'New category name', 'blocks' ); ?>" />
						<input type="button" id="blocks-category-add-submit" class="button category-add-submit" value="<?php esc_attr_e( 'Add', 'blocks' ); ?>" />
					</p>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function blocks_admin_tags_box( $post, $post_id ) {
	$taxonomy    = 'blocks_tag';
	$post_tags   = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
	$tags_string = ! is_wp_error( $post_tags ) ? implode( ', ', $post_tags ) : '';

	$most_used = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 10,
			'hide_empty' => false,
		)
	);

	$most_used = is_wp_error( $most_used ) ? array() : $most_used;
	?>
	<div id="blocks-tags" class="postbox">
		<div class="postbox-header">
			<h2 class="hndle ui-sortable-handle"><span><?php echo esc_html__( 'Tags', 'blocks' ); ?></span></h2>
			<div class="handle-actions hide-if-no-js">
				<button type="button" class="handlediv" aria-expanded="true">
					<span class="screen-reader-text"><?php echo esc_html__( 'Toggle panel: Tags', 'blocks' ); ?></span>
					<span class="toggle-indicator" aria-hidden="true"></span>
				</button>
			</div>
		</div>
		<div class="inside">
			<div class="tagsdiv" id="blocks-tag">
				<div class="jaxtag">
					<div class="nojs-tags hide-if-js">
						<label for="blocks-tags-input"><?php echo esc_html__( 'Add or remove tags', 'blocks' ); ?></label>
						<p><textarea name="blocks_tags" rows="3" cols="20" class="the-tags" id="blocks-tags-input" aria-describedby="new-tag-desc"><?php echo esc_textarea( $tags_string ); ?></textarea></p>
					</div>
					<div class="ajaxtag hide-if-no-js">
						<label class="screen-reader-text" for="new-tag-blocks-tag"><?php echo esc_html__( 'Add New Tag', 'blocks' ); ?></label>
						<input type="text" id="new-tag-blocks-tag" name="newtag[blocks_tag]" class="newtag form-input-tip" size="16" autocomplete="off" placeholder="<?php esc_attr_e( 'Add New Tag', 'blocks' ); ?>" />
						<input type="button" class="button tagadd" value="<?php esc_attr_e( 'Add', 'blocks' ); ?>" />
					</div>
					<p class="howto" id="new-tag-desc"><?php echo esc_html__( 'Separate tags with commas', 'blocks' ); ?></p>
				</div>
				<div class="tagchecklist"></div>
			</div>
			<?php if ( ! empty( $most_used ) ) : ?>
			<p class="hide-if-no-js">
				<button type="button" class="button-link tagcloud-link" id="link-blocks-tag" aria-expanded="false"><?php echo esc_html__( 'Choose from the most used tags', 'blocks' ); ?></button>
			</p>
			<div class="tagcloud blocks-hidden" id="tagcloud-blocks-tag">
				<?php
				foreach ( $most_used as $tag ) {
					$tag_link  = '#';
					$tag_name  = $tag->name;
					$tag_count = $tag->count;
					$font_size = 8 + ( $tag_count * 2 );
					$font_size = min( $font_size, 22 );
					echo '<a href="' . esc_url( $tag_link ) . '" class="tag-cloud-link" data-tag-name="' . esc_attr( $tag_name ) . '" style="font-size: ' . esc_attr( (string) $font_size ) . 'pt;">' . esc_html( $tag_name ) . '</a> ';
				}
				?>
			</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function blocks_admin_save_button( $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- WP meta box callback signature requires $post_id.
	printf(
		'<input type="submit" class="button button-primary button-large" name="blocks-save" value="%s" />',
		esc_attr__( 'Update', 'blocks' )
	);
}

function blocks_admin_settings_box( $post, $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP meta box callback signature requires $post_id.
	$wsbenvolver           = $post->prop( 'wsbenvolver' );
	$wsbtipoenvol          = $post->prop( 'wsbtipoenvol' );
	$wsbclaseenvol         = $post->prop( 'wsbclaseenvol' );
	$wsbautop              = $post->prop( 'wsbautop' );
	$wsbtabvisual          = $post->prop( 'wsbtabvisual' );
	$visibility            = $post->prop( 'visibility' ) ? $post->prop( 'visibility' ) : 'all';
	$popup_enabled         = $post->prop( 'popup_enabled' );
	$popup_delay           = $post->prop( 'popup_delay' ) ?? 5;
	$popup_scroll          = $post->prop( 'popup_scroll' ) ?? 50;
	$popup_cookie          = $post->prop( 'popup_cookie' ) ?? 7;
	$popup_close_delay     = $post->prop( 'popup_close_delay' ) ?? 5.5;
	$popup_overlay_color   = $post->prop( 'popup_overlay_color' ) ? $post->prop( 'popup_overlay_color' ) : '#000000';
	$popup_overlay_opacity = $post->prop( 'popup_overlay_opacity' ) ?? 0.8;
	$popup_close_button    = $post->prop( 'popup_close_button' ) !== null ? $post->prop( 'popup_close_button' ) : 1;
	$popup_close_overlay   = $post->prop( 'popup_close_overlay' ) !== null ? $post->prop( 'popup_close_overlay' ) : 1;
	$popup_close_escape    = $post->prop( 'popup_close_escape' ) !== null ? $post->prop( 'popup_close_escape' ) : 1;

	$banner_enabled     = $post->prop( 'banner_enabled' );
	$banner_position    = $post->prop( 'banner_position' ) ? $post->prop( 'banner_position' ) : 'bottom';
	$banner_bg_color    = $post->prop( 'banner_bg_color' ) ? $post->prop( 'banner_bg_color' ) : '#1e3a5f';
	$banner_text_color  = $post->prop( 'banner_text_color' ) ? $post->prop( 'banner_text_color' ) : '#ffffff';
	$banner_dismissible = $post->prop( 'banner_dismissible' ) !== null ? $post->prop( 'banner_dismissible' ) : 1;
	$banner_cookie      = $post->prop( 'banner_cookie' ) !== null ? $post->prop( 'banner_cookie' ) : 7;
	$banner_sticky      = $post->prop( 'banner_sticky' ) !== null ? $post->prop( 'banner_sticky' ) : 1;
	$banner_padding     = $post->prop( 'banner_padding' ) ?? '12';
	$banner_font_size   = $post->prop( 'banner_font_size' ) ? $post->prop( 'banner_font_size' ) : '14';
	$banner_bg_opacity  = $post->prop( 'banner_bg_opacity' ) ?? '0.8';
	$banner_bg_blur     = $post->prop( 'banner_bg_blur' ) !== null ? $post->prop( 'banner_bg_blur' ) : '6';

	$banner_countdown_enabled = $post->prop( 'banner_countdown_enabled' );
	$banner_countdown_end     = $post->prop( 'banner_countdown_end' ) ? $post->prop( 'banner_countdown_end' ) : '';
	$banner_countdown_label   = $post->prop( 'banner_countdown_label' ) ? $post->prop( 'banner_countdown_label' ) : __( 'Ends in:', 'blocks' );

	$banner_product_id    = $post->prop( 'banner_product_id' ) ? $post->prop( 'banner_product_id' ) : '';
	$banner_variation_ids = $post->prop( 'banner_variation_ids' ) ? $post->prop( 'banner_variation_ids' ) : '';
	$banner_button_text   = $post->prop( 'banner_button_text' ) ? $post->prop( 'banner_button_text' ) : __( 'Shop Now', 'blocks' );
	$banner_button_style  = $post->prop( 'banner_button_style' ) ? $post->prop( 'banner_button_style' ) : 'rainbow-shimmer';
	$banner_discount      = $post->prop( 'banner_discount' ) ? $post->prop( 'banner_discount' ) : '35';
	$banner_expiry        = $post->prop( 'banner_expiry' ) ? $post->prop( 'banner_expiry' ) : '2H';
	?>
	<div id="blocks-settings" class="postbox">
		<div class="postbox-header">
			<h2 class="hndle ui-sortable-handle"><span><?php echo esc_html__( 'Additional Settings', 'blocks' ); ?></span></h2>
		</div>
		<div class="inside">
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Block wrap', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-wsbenvolver">
									<input type="checkbox" id="blocks-wsbenvolver" name="blocks-wsbenvolver" value="1"<?php checked( $wsbenvolver, 1 ); ?> />
									<?php echo esc_html__( 'Wrap', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-wsbtipoenvol"><?php echo esc_html__( 'Wrap tag', 'blocks' ); ?></label></th>
						<td>
							<select id="blocks-wsbtipoenvol" name="blocks-wsbtipoenvol">
								<option value="1"<?php selected( $wsbtipoenvol, 1 ); ?>>&lt;div&gt;</option>
								<option value="2"<?php selected( $wsbtipoenvol, 2 ); ?>>&lt;p&gt;</option>
								<option value="3"<?php selected( $wsbtipoenvol, 3 ); ?>>&lt;span&gt;</option>
							</select>
							<p class="description"><?php echo esc_html__( 'Choose the HTML tag for your content: <div>, <p> or <span>', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-wsbclaseenvol"><?php echo esc_html__( 'Wrap classes', 'blocks' ); ?></label></th>
						<td>
							<input type="text" id="blocks-wsbclaseenvol" name="blocks-wsbclaseenvol" value="<?php echo esc_attr( $wsbclaseenvol ); ?>" class="regular-text" placeholder="my-custom-class" />
							<p class="description"><?php echo esc_html__( 'Additional classes you want to add to the block wrapper.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'WPautop', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-wsbautop">
									<input type="checkbox" id="blocks-wsbautop" name="blocks-wsbautop" value="1"<?php checked( $wsbautop, 1 ); ?> />
									<?php echo esc_html__( 'Makes double line-breaks in the text into HTML paragraphs (<p>...</p>)', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Active Visual Tab', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-wsbtabvisual">
									<input type="checkbox" id="blocks-wsbtabvisual" name="blocks-wsbtabvisual" value="1"<?php checked( $wsbtabvisual, 1 ); ?> />
									<?php echo esc_html__( 'Activates Tiny MCE for this block', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Visibility', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><span><?php echo esc_html__( 'Visibility', 'blocks' ); ?></span></legend>
								<label>
									<input type="radio" name="blocks-visibility" value="all"<?php checked( $visibility, 'all' ); ?> />
									<?php echo esc_html__( 'Everyone', 'blocks' ); ?>
								</label><br>
								<label>
									<input type="radio" name="blocks-visibility" value="logged_in"<?php checked( $visibility, 'logged_in' ); ?> />
									<?php echo esc_html__( 'Logged In Users Only', 'blocks' ); ?>
								</label><br>
								<label>
									<input type="radio" name="blocks-visibility" value="logged_out"<?php checked( $visibility, 'logged_out' ); ?> />
									<?php echo esc_html__( 'Logged Out Users Only', 'blocks' ); ?>
								</label><br>
								<label>
									<input type="radio" name="blocks-visibility" value="admin"<?php checked( $visibility, 'admin' ); ?> />
									<?php echo esc_html__( 'Administrators Only', 'blocks' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Control who can see this block on the frontend.', 'blocks' ); ?></p>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row" colspan="2">
							<h3 style="margin: 0; padding: 10px 0 0; border-top: 1px solid #ccd0d4;"><?php echo esc_html__( 'Popup Settings', 'blocks' ); ?></h3>
						</th>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Popup', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-popup-enabled">
									<input type="checkbox" id="blocks-popup-enabled" name="blocks-popup-enabled" value="1"<?php checked( $popup_enabled, 1 ); ?> />
									<?php echo esc_html__( 'Display this block as a popup', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-delay"><?php echo esc_html__( 'Delay (seconds)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-popup-delay" name="blocks-popup-delay" value="<?php echo esc_attr( $popup_delay ); ?>" class="small-text" min="0" max="300" />
							<p class="description"><?php echo esc_html__( 'Show popup after this many seconds. Set to 0 to disable time trigger.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-scroll"><?php echo esc_html__( 'Scroll trigger (%)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-popup-scroll" name="blocks-popup-scroll" value="<?php echo esc_attr( $popup_scroll ); ?>" class="small-text" min="0" max="100" />
							<p class="description"><?php echo esc_html__( 'Show popup when user scrolls this percentage. Set to 0 to disable scroll trigger.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-cookie"><?php echo esc_html__( 'Cookie expiry (days)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-popup-cookie" name="blocks-popup-cookie" value="<?php echo esc_attr( $popup_cookie ); ?>" class="small-text" min="0" max="365" />
							<p class="description"><?php echo esc_html__( 'Days to remember dismissal. Set to 0 for session only.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-close-delay"><?php echo esc_html__( 'Close button delay (seconds)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-popup-close-delay" name="blocks-popup-close-delay" value="<?php echo esc_attr( $popup_close_delay ); ?>" class="small-text" min="0" max="60" step="0.5" />
							<p class="description"><?php echo esc_html__( 'Delay before showing the close button. Set to 0 to show immediately.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-overlay-color"><?php echo esc_html__( 'Overlay color', 'blocks' ); ?></label></th>
						<td>
							<input type="color" id="blocks-popup-overlay-color" name="blocks-popup-overlay-color" value="<?php echo esc_attr( $popup_overlay_color ); ?>" />
							<p class="description"><?php echo esc_html__( 'Background color of the popup overlay.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-popup-overlay-opacity"><?php echo esc_html__( 'Overlay opacity', 'blocks' ); ?></label></th>
						<td>
							<input type="range" id="blocks-popup-overlay-opacity" name="blocks-popup-overlay-opacity" value="<?php echo esc_attr( $popup_overlay_opacity ); ?>" min="0" max="1" step="0.01" style="width: 200px; vertical-align: middle;" />
							<span id="blocks-popup-overlay-opacity-value" style="margin-left: 10px;"><?php echo esc_html( $popup_overlay_opacity ); ?></span>
							<p class="description"><?php echo esc_html__( 'Transparency of the overlay (0 = fully transparent, 1 = fully opaque).', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Close Options', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="blocks-popup-close-button" value="1"<?php checked( $popup_close_button, 1 ); ?> />
									<?php echo esc_html__( 'Show close button (X)', 'blocks' ); ?>
								</label><br>
								<label>
									<input type="checkbox" name="blocks-popup-close-overlay" value="1"<?php checked( $popup_close_overlay, 1 ); ?> />
									<?php echo esc_html__( 'Click overlay to close', 'blocks' ); ?>
								</label><br>
								<label>
									<input type="checkbox" name="blocks-popup-close-escape" value="1"<?php checked( $popup_close_escape, 1 ); ?> />
									<?php echo esc_html__( 'Press Escape to close', 'blocks' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( 'Control how visitors can dismiss the popup.', 'blocks' ); ?></p>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row" colspan="2">
							<h3 style="margin: 0; padding: 10px 0 0; border-top: 1px solid #ccd0d4;"><?php echo esc_html__( 'Banner Settings', 'blocks' ); ?></h3>
						</th>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Banner', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-banner-enabled">
									<input type="checkbox" id="blocks-banner-enabled" name="blocks-banner-enabled" value="1"<?php checked( $banner_enabled, 1 ); ?> />
									<?php echo esc_html__( 'Display this block as a site-wide banner', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-position"><?php echo esc_html__( 'Position', 'blocks' ); ?></label></th>
						<td>
							<select id="blocks-banner-position" name="blocks-banner-position">
								<option value="top"<?php selected( $banner_position, 'top' ); ?>><?php echo esc_html__( 'Top of page', 'blocks' ); ?></option>
								<option value="bottom"<?php selected( $banner_position, 'bottom' ); ?>><?php echo esc_html__( 'Bottom of page (Recommended)', 'blocks' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Bottom placement has 19x higher conversion rate than top placement.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Sticky', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-banner-sticky">
									<input type="checkbox" id="blocks-banner-sticky" name="blocks-banner-sticky" value="1"<?php checked( $banner_sticky, 1 ); ?> />
									<?php echo esc_html__( 'Keep banner fixed while scrolling', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-bg-color"><?php echo esc_html__( 'Background color', 'blocks' ); ?></label></th>
						<td>
							<input type="color" id="blocks-banner-bg-color" name="blocks-banner-bg-color" value="<?php echo esc_attr( $banner_bg_color ); ?>" />
							<p class="description"><?php echo esc_html__( 'Avoid red/orange - they trigger banner blindness.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-text-color"><?php echo esc_html__( 'Text color', 'blocks' ); ?></label></th>
						<td>
							<input type="color" id="blocks-banner-text-color" name="blocks-banner-text-color" value="<?php echo esc_attr( $banner_text_color ); ?>" />
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-padding"><?php echo esc_html__( 'Padding (px)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-banner-padding" name="blocks-banner-padding" value="<?php echo esc_attr( $banner_padding ); ?>" class="small-text" min="0" max="50" />
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-font-size"><?php echo esc_html__( 'Font size (px)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-banner-font-size" name="blocks-banner-font-size" value="<?php echo esc_attr( $banner_font_size ); ?>" class="small-text" min="10" max="24" />
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-bg-opacity"><?php echo esc_html__( 'Background opacity', 'blocks' ); ?></label></th>
						<td>
							<input type="range" id="blocks-banner-bg-opacity" name="blocks-banner-bg-opacity" value="<?php echo esc_attr( $banner_bg_opacity ); ?>" min="0" max="1" step="0.05" style="width: 200px; vertical-align: middle;" />
							<span id="blocks-banner-bg-opacity-value" style="margin-left: 10px;"><?php echo esc_html( $banner_bg_opacity ); ?></span>
							<p class="description"><?php echo esc_html__( 'Transparency of the background (0 = fully transparent, 1 = fully opaque).', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-bg-blur"><?php echo esc_html__( 'Background blur (px)', 'blocks' ); ?></label></th>
						<td>
							<input type="range" id="blocks-banner-bg-blur" name="blocks-banner-bg-blur" value="<?php echo esc_attr( $banner_bg_blur ); ?>" min="0" max="20" step="1" style="width: 200px; vertical-align: middle;" />
							<span id="blocks-banner-bg-blur-value" style="margin-left: 10px;"><?php echo esc_html( $banner_bg_blur ); ?>px</span>
							<p class="description"><?php echo esc_html__( 'Frosted glass blur effect. Set to 0 to disable.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Dismissible', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-banner-dismissible">
									<input type="checkbox" id="blocks-banner-dismissible" name="blocks-banner-dismissible" value="1"<?php checked( $banner_dismissible, 1 ); ?> />
									<?php echo esc_html__( 'Allow visitors to close the banner', 'blocks' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-cookie"><?php echo esc_html__( 'Remember dismissal (days)', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-banner-cookie" name="blocks-banner-cookie" value="<?php echo esc_attr( $banner_cookie ); ?>" class="small-text" min="0" max="365" />
							<p class="description"><?php echo esc_html__( 'Days to remember dismissal. Set to 0 for session only.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row" colspan="2">
							<h4 style="margin: 0; padding: 10px 0 0; border-top: 1px dashed #ccd0d4;"><?php echo esc_html__( 'Countdown Timer', 'blocks' ); ?></h4>
						</th>
					</tr>

					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Countdown', 'blocks' ); ?></th>
						<td>
							<fieldset>
								<label for="blocks-banner-countdown-enabled">
									<input type="checkbox" id="blocks-banner-countdown-enabled" name="blocks-banner-countdown-enabled" value="1"<?php checked( $banner_countdown_enabled, 1 ); ?> />
									<?php echo esc_html__( 'Show countdown timer in banner', 'blocks' ); ?>
								</label>
							</fieldset>
							<p class="description"><?php echo esc_html__( 'Countdown timers can increase conversions by 30-50%.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-countdown-end"><?php echo esc_html__( 'End date/time', 'blocks' ); ?></label></th>
						<td>
							<input type="datetime-local" id="blocks-banner-countdown-end" name="blocks-banner-countdown-end" value="<?php echo esc_attr( $banner_countdown_end ); ?>" />
							<p class="description"><?php echo esc_html__( 'When the countdown reaches zero, timer will hide. Use real deadlines only.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="blocks-banner-countdown-label"><?php echo esc_html__( 'Timer label', 'blocks' ); ?></label></th>
						<td>
							<input type="text" id="blocks-banner-countdown-label" name="blocks-banner-countdown-label" value="<?php echo esc_attr( $banner_countdown_label ); ?>" class="regular-text" />
							<p class="description"><?php echo esc_html__( 'Text before the countdown (e.g., "Sale ends in:", "Offer expires in:").', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row" colspan="2">
							<h4 style="margin: 0; padding: 10px 0 0; border-top: 1px dashed #ccd0d4;"><?php echo esc_html__( 'CTA Button Dropdown', 'blocks' ); ?></h4>
						</th>
					</tr>

					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<tr>
						<th scope="row"><label for="blocks-banner-product-id"><?php echo esc_html__( 'Product', 'blocks' ); ?></label></th>
						<td>
							<select id="blocks-banner-product-id" name="blocks-banner-product-id" class="regular-text">
								<option value=""><?php echo esc_html__( 'Select a product...', 'blocks' ); ?></option>
								<?php
								$products_handler = Blocks_Banner_Products::instance();
								$products         = $products_handler->get_variable_products();
								foreach ( $products as $product ) :
									?>
								<option value="<?php echo esc_attr( (string) $product['id'] ); ?>" <?php selected( $banner_product_id, $product['id'] ); ?>>
									<?php echo esc_html( $product['name'] ); ?>
								</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Select a variable product to show variations in the dropdown.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr id="blocks-banner-variations-row" style="<?php echo empty( $banner_product_id ) ? 'display:none;' : ''; ?>">
						<th scope="row"><?php echo esc_html__( 'Variations', 'blocks' ); ?></th>
						<td>
							<div id="blocks-banner-variations-container">
								<?php
								if ( ! empty( $banner_product_id ) ) :
									$variations   = $products_handler->get_product_variations( (int) $banner_product_id );
									$selected_ids = ! empty( $banner_variation_ids ) ? array_map( 'absint', explode( ',', $banner_variation_ids ) ) : array();
									foreach ( $variations as $variation ) :
										?>
								<label style="display:block;margin-bottom:8px;">
									<input type="checkbox" name="blocks-banner-variation-ids[]" value="<?php echo esc_attr( (string) $variation['id'] ); ?>" <?php checked( in_array( $variation['id'], $selected_ids, true ) ); ?> />
										<?php echo esc_html( $variation['name'] ); ?> - <?php echo wp_kses_post( $variation['price_html'] ); ?>
										<?php if ( ! $variation['in_stock'] ) : ?>
									<span style="color:#dc3232;font-size:11px;">(<?php echo esc_html__( 'Out of Stock', 'blocks' ); ?>)</span>
									<?php endif; ?>
								</label>
										<?php
									endforeach;
								endif;
								?>
							</div>
							<input type="hidden" id="blocks-banner-variation-ids" name="blocks-banner-variation-ids" value="<?php echo esc_attr( $banner_variation_ids ); ?>" />
							<p class="description"><?php echo esc_html__( 'Select which variations to show in the CTA dropdown.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr id="blocks-banner-button-row" style="<?php echo empty( $banner_product_id ) ? 'display:none;' : ''; ?>">
						<th scope="row"><label for="blocks-banner-button-text"><?php echo esc_html__( 'Button text', 'blocks' ); ?></label></th>
						<td>
							<input type="text" id="blocks-banner-button-text" name="blocks-banner-button-text" value="<?php echo esc_attr( $banner_button_text ); ?>" class="regular-text" />
						</td>
					</tr>

					<tr id="blocks-banner-style-row" style="<?php echo empty( $banner_product_id ) ? 'display:none;' : ''; ?>">
						<th scope="row"><label for="blocks-banner-button-style"><?php echo esc_html__( 'Button style', 'blocks' ); ?></label></th>
						<td>
							<select id="blocks-banner-button-style" name="blocks-banner-button-style">
								<option value="rainbow-shimmer" <?php selected( $banner_button_style, 'rainbow-shimmer' ); ?>><?php echo esc_html__( 'Rainbow Shimmer (Animated)', 'blocks' ); ?></option>
								<option value="gold-solid" <?php selected( $banner_button_style, 'gold-solid' ); ?>><?php echo esc_html__( 'Gold Solid', 'blocks' ); ?></option>
								<option value="gold-gradient" <?php selected( $banner_button_style, 'gold-gradient' ); ?>><?php echo esc_html__( 'Gold Gradient', 'blocks' ); ?></option>
								<option value="gold-outline" <?php selected( $banner_button_style, 'gold-outline' ); ?>><?php echo esc_html__( 'Gold Outline', 'blocks' ); ?></option>
								<option value="white-solid" <?php selected( $banner_button_style, 'white-solid' ); ?>><?php echo esc_html__( 'White Solid', 'blocks' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Visual style for the CTA button.', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr id="blocks-banner-discount-row" style="<?php echo empty( $banner_product_id ) ? 'display:none;' : ''; ?>">
						<th scope="row"><label for="blocks-banner-discount"><?php echo esc_html__( 'Discount %', 'blocks' ); ?></label></th>
						<td>
							<input type="number" id="blocks-banner-discount" name="blocks-banner-discount" value="<?php echo esc_attr( $banner_discount ); ?>" class="small-text" min="5" max="90" step="5" /> %
							<p class="description"><?php echo esc_html__( 'Discount percentage for auto-generated coupon (5-90%).', 'blocks' ); ?></p>
						</td>
					</tr>

					<tr id="blocks-banner-expiry-row" style="<?php echo empty( $banner_product_id ) ? 'display:none;' : ''; ?>">
						<th scope="row"><label for="blocks-banner-expiry"><?php echo esc_html__( 'Expiry Duration', 'blocks' ); ?></label></th>
						<td>
							<select id="blocks-banner-expiry" name="blocks-banner-expiry">
								<option value="30M" <?php selected( $banner_expiry, '30M' ); ?>><?php echo esc_html__( '30 minutes', 'blocks' ); ?></option>
								<option value="1H" <?php selected( $banner_expiry, '1H' ); ?>><?php echo esc_html__( '1 hour', 'blocks' ); ?></option>
								<option value="2H" <?php selected( $banner_expiry, '2H' ); ?>><?php echo esc_html__( '2 hours (Recommended)', 'blocks' ); ?></option>
								<option value="3H" <?php selected( $banner_expiry, '3H' ); ?>><?php echo esc_html__( '3 hours', 'blocks' ); ?></option>
								<option value="24H" <?php selected( $banner_expiry, '24H' ); ?>><?php echo esc_html__( '24 hours', 'blocks' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'How long the coupon stays valid. 2-3 hours drives 59% higher conversions.', 'blocks' ); ?></p>
						</td>
					</tr>

					<?php else : ?>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Product Dropdown', 'blocks' ); ?></th>
						<td>
							<p class="description" style="color:#dc3232;"><?php echo esc_html__( 'WooCommerce is required for the product dropdown feature.', 'blocks' ); ?></p>
						</td>
					</tr>
					<?php endif; ?>

				</tbody>
			</table>
		</div>
	</div>
	<?php
}
