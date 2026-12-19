<?php


defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Blocks_List_Table extends WP_List_Table {

	public static function define_columns() {
		$columns = array(
			'cb'        => '<input type="checkbox" />',
			'title'     => __( 'Title', 'blocks' ),
			'shortcode' => __( 'Shortcode', 'blocks' ),
			'author'    => __( 'Author', 'blocks' ),
			'date'      => __( 'Date', 'blocks' ),
		);

		return $columns;
	}

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'post',
				'plural'   => 'posts',
				'ajax'     => false,
			)
		);
	}

	public function prepare_items() {
		$current_screen = get_current_screen();
		$per_page       = $this->get_items_per_page( 'blocks_per_page' );

		$this->_column_headers = $this->get_column_info();

		$args = array(
			'post_status'    => $this->is_trash_view() ? 'trash' : 'any',
			'posts_per_page' => $per_page,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'offset'         => ( $this->get_pagenum() - 1 ) * $per_page,
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- List table display, no data modification.
		if ( ! empty( $_REQUEST['s'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['s'] = is_string( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- List table sorting, no data modification.
		if ( ! empty( $_REQUEST['orderby'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$orderby = is_string( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : '';
			if ( in_array( $orderby, array( 'title', 'author', 'date' ), true ) ) {
				$args['orderby'] = $orderby;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- List table sorting, no data modification.
		if ( ! empty( $_REQUEST['order'] ) ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via strtoupper and whitelist.
			$order = is_string( $_REQUEST['order'] ) ? sanitize_text_field( strtoupper( wp_unslash( $_REQUEST['order'] ) ) ) : '';
			// phpcs:enable
			if ( in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
				$args['order'] = $order;
			}
		}

		$this->items = Blocks::find( $args );

		$total_items = Blocks::count();
		$total_pages = (int) ceil( $total_items / $per_page );

		$this->set_pagination_args(
			array(
				'total_items' => (int) $total_items,
				'total_pages' => $total_pages,
				'per_page'    => $per_page,
			)
		);
	}

	public function get_columns() {
		$screen = get_current_screen();
		return $screen ? get_column_headers( $screen ) : array();
	}

	public function get_sortable_columns() {
		$columns = array(
			'title'  => array( 'title', true ),
			'author' => array( 'author', false ),
			'date'   => array( 'date', false ),
		);

		return $columns;
	}

	public function get_bulk_actions() {
		if ( $this->is_trash_view() ) {
			return array();
		}
		$actions = array(
			'delete' => __( 'Move to Trash', 'blocks' ),
		);

		return $actions;
	}

	public function is_trash_view(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		return isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'];
	}

	protected function get_views() {
		$url = admin_url( 'admin.php?page=block' );
		return array(
			'all' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'All', 'blocks' ) . '</a>',
			'trash' => '<a href="' . esc_url( add_query_arg( 'post_status', 'trash', $url ) ) . '">' . esc_html__( 'Trash', 'blocks' ) . '</a>',
		);
	}

	public function column_default( $item, $column_name ) {
		return '';
	}

	public function column_cb( $item ) {
		if ( ! $item instanceof Blocks ) {
			return '';
		}
		return sprintf(
			'<input type="checkbox" name="%1$s[]" value="%2$s" />',
			$this->_args['singular'],
			$item->id()
		);
	}

	public function column_title( $item ) {
		if ( ! $item instanceof Blocks ) {
			return '';
		}
		if ( 'trash' === get_post_status( $item->id() ) ) {
			$restore = '';
			if ( current_user_can( 'blocks_delete_cms_block', $item->id() ) ) {
				$url = wp_nonce_url( admin_url( 'admin.php?page=block&action=restore&post=' . $item->id() ), 'blocks-restore-cms-block_' . $item->id() );
				$restore = $this->row_actions( array( 'restore' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Restore', 'blocks' ) . '</a>' ) );
			}
			return '<strong>' . esc_html( $item->title() ) . '</strong> ' . $restore;
		}
		$url       = admin_url( 'admin.php?page=block&post=' . absint( $item->id() ) );
		$edit_link = add_query_arg( array( 'action' => 'edit' ), $url );

		$actions = array(
			'edit' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $edit_link ),
				esc_html( __( 'Edit', 'blocks' ) )
			),
		);

		if ( current_user_can( 'blocks_edit_cms_block', $item->id() ) ) {
			$copy_link = wp_nonce_url(
				add_query_arg( array( 'action' => 'copy' ), $url ),
				'blocks-copy-cms-block_' . absint( $item->id() )
			);

			$actions = array_merge(
				$actions,
				array(
					'copy' => sprintf(
						'<a href="%1$s">%2$s</a>',
						esc_url( $copy_link ),
						esc_html( __( 'Duplicate', 'blocks' ) )
					),
				)
			);
		}

		$a = sprintf(
			'<a class="row-title" href="%1$s" title="%2$s">%3$s</a>',
			esc_url( $edit_link ),
			esc_attr(
				sprintf(
					/* translators: %s: block title */
					__( 'Edit &#8220;%s&#8221;', 'blocks' ),
					$item->title()
				)
			),
			esc_html( $item->title() )
		);

		return '<strong>' . $a . '</strong> ' . $this->row_actions( $actions );
	}

	public function column_author( $item ) {
		if ( ! $item instanceof Blocks ) {
			return '';
		}
		$post = $item->get_post();

		if ( ! $post ) {
			return '';
		}

		$author = get_userdata( $post->post_author );

		if ( ! $author ) {
			return '';
		}

		return esc_html( $author->display_name );
	}

	public function column_shortcode( $item ) {
		if ( ! $item instanceof Blocks ) {
			return '';
		}
		$shortcodes = array( $item->shortcode() );

		$output = '';

		foreach ( $shortcodes as $shortcode ) {
			$output .= "\n" . '<span class="shortcode"><input type="text"'
				. ' onfocus="this.select();" readonly="readonly"'
				. ' value="' . esc_attr( $shortcode ) . '"'
				. ' class="large-text code" />'
				. '<button type="button" class="shortcode-copy" title="' . esc_attr__( 'Copy', 'blocks' ) . '">'
				. '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>'
				. '</button></span>';
		}

		return trim( $output );
	}

	public function column_date( $item ) {
		if ( ! $item instanceof Blocks ) {
			return '';
		}
		$post = $item->get_post();

		if ( ! $post ) {
			return '';
		}

		$t_time     = (string) get_the_time( __( 'Y/m/d g:i:s A', 'blocks' ), $post );
		$gmt_offset = get_option( 'gmt_offset' );
		$gmt_offset = is_numeric( $gmt_offset ) ? (float) $gmt_offset : 0.0;
		$time       = (int) get_post_time( 'U', true, $post ) - (int) ( $gmt_offset * HOUR_IN_SECONDS );

		$time_diff = time() - $time;

		if ( $time_diff > 0 && $time_diff < DAY_IN_SECONDS ) {
			/* translators: %s: human-readable time difference */
			$h_time = sprintf( __( '%s ago', 'blocks' ), human_time_diff( $time ) );
		} else {
			$h_time = (string) get_the_time( __( 'Y/m/d', 'blocks' ), $post );
		}

		return '<abbr title="' . esc_attr( $t_time ) . '">' . esc_html( $h_time ) . '</abbr>';
	}
}
