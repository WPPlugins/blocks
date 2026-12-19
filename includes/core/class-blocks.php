<?php


defined( 'ABSPATH' ) || exit;

class Blocks {

	const POST_TYPE = 'wpcmsb_cms_block';

	private static $found_items = 0;
	private static $current     = null;

	private $id;
	private $name;
	private $title;
	private $locale;
	private $properties = array();
	private $post;
	public $post_status = 'publish';

	public static function count() {
		return self::$found_items;
	}

	public static function get_current() {
		return self::$current;
	}

	public static function find( $args = '' ) {
		$defaults = array(
			'post_status'    => 'any',
			'posts_per_page' => 20,
			'offset'         => 0,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => false,
		);

		$args = wp_parse_args( $args, $defaults );

		$args['post_type'] = self::POST_TYPE;

		$q     = new WP_Query();
		$posts = $q->query( $args );

		self::$found_items = $q->found_posts;

		$objs = array();

		foreach ( (array) $posts as $post ) {
			$objs[] = new self( $post );
		}

		return $objs;
	}

	public static function get_template( $args = '' ) {
		$defaults = array(
			'locale' => null,
			'title'  => '',
		);
		$args     = wp_parse_args( $args, $defaults );

		$locale = $args['locale'];
		$title  = $args['title'];

		$cms_block         = new self();
		self::$current     = $cms_block;
		$cms_block->title  = ( $title ? $title : __( 'Untitled', 'blocks' ) );
		$cms_block->locale = ( $locale ? $locale : get_locale() );

		$properties = $cms_block->get_properties();

		$cms_block->properties = $properties;

		$cms_block = apply_filters(
			'blocks_default_pack',
			$cms_block,
			$args
		);

		return $cms_block;
	}

	public static function get_instance( $post ) {
		$post = get_post( $post );

		if ( ! $post instanceof WP_Post || self::POST_TYPE !== get_post_type( $post ) ) {
			return false;
		}

		$cms_block     = new self( $post );
		self::$current = $cms_block;

		return $cms_block;
	}

	private function __construct( $post = null ) {
		$post = get_post( $post );

		if ( $post instanceof WP_Post && self::POST_TYPE === get_post_type( $post ) ) {
			$this->id     = $post->ID;
			$this->name   = $post->post_name;
			$this->title  = $post->post_title;
			$this->post   = $post;
			$locale       = get_post_meta( $post->ID, '_locale', true );
			$this->locale = $locale ? $locale : '';

			$properties = $this->get_properties();

			foreach ( $properties as $key => $value ) {
				if ( metadata_exists( 'post', $post->ID, '_' . $key ) ) {
					$properties[ $key ] = get_post_meta( $post->ID, '_' . $key, true );
				} elseif ( metadata_exists( 'post', $post->ID, $key ) ) {
					$properties[ $key ] = get_post_meta( $post->ID, $key, true );
				}
			}

			$this->properties = $properties;
		}

		do_action( 'blocks_loaded', $this );
	}

	public function __get( $name ) {
		/* translators: %1$s: property name, %2$s: method name */
		$message = '%1$s property of a Blocks object is no longer accessible. Use %2$s method instead.';

		if ( 'id' === $name ) {
			if ( WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error -- Intentional deprecation notice for developers.
				trigger_error( esc_html( sprintf( $message, 'id', 'id()' ) ), E_USER_DEPRECATED );
			}

			return $this->id;
		} elseif ( 'title' === $name ) {
			if ( WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error -- Intentional deprecation notice for developers.
				trigger_error( esc_html( sprintf( $message, 'title', 'title()' ) ), E_USER_DEPRECATED );
			}

			return $this->title;
		}

		$prop = $this->prop( $name );
		if ( $prop ) {
			if ( WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error -- Intentional deprecation notice for developers.
				trigger_error(
					esc_html( sprintf( $message, $name, "prop('" . $name . "')" ) ),
					E_USER_DEPRECATED
				);
			}

			return $prop;
		}
	}

	public function initial() {
		return empty( $this->id );
	}

	public function prop( $name ) {
		$props = $this->get_properties();
		return $props[ $name ] ?? null;
	}

	public function get_properties() {
		$properties = (array) $this->properties;

		$properties = wp_parse_args(
			$properties,
			array(
				'wsbenvolver'              => '0',
				'wsbautop'                 => '0',
				'wsbtipoenvol'             => '1',
				'wsbclaseenvol'            => '',
				'form'                     => '',
				'wsbtabvisual'             => '0',
				'visibility'               => 'all',
				'popup_enabled'            => '0',
				'popup_delay'              => '5',
				'popup_scroll'             => '50',
				'popup_cookie'             => '7',
				'popup_close_delay'        => '5.5',
				'popup_overlay_color'      => '#000000',
				'popup_overlay_opacity'    => '0.8',
				'popup_close_button'       => '1',
				'popup_close_overlay'      => '1',
				'popup_close_escape'       => '1',
				'banner_enabled'           => '0',
				'banner_position'          => 'bottom',
				'banner_bg_color'          => '#1e3a5f',
				'banner_text_color'        => '#ffffff',
				'banner_dismissible'       => '1',
				'banner_cookie'            => '7',
				'banner_sticky'            => '1',
				'banner_padding'           => '12',
				'banner_font_size'         => '14',
				'banner_bg_opacity'        => '0.8',
				'banner_bg_blur'           => '6',
				'banner_countdown_enabled' => '0',
				'banner_countdown_end'     => '',
				'banner_countdown_label'   => 'Ends in:',
				'banner_product_id'        => '',
				'banner_variation_ids'     => '',
				'banner_button_text'       => 'Shop Now',
				'banner_button_style'      => 'rainbow-shimmer',
				'banner_discount'          => '35',
				'banner_expiry'            => '2H',
			)
		);

		$properties = (array) apply_filters(
			'blocks_properties',
			$properties,
			$this
		);

		return $properties;
	}

	public function set_properties( $properties ) {
		$defaults = $this->get_properties();

		$properties = wp_parse_args( $properties, $defaults );
		$properties = array_intersect_key( $properties, $defaults );

		$this->properties = $properties;
	}

	public function id() {
		return $this->id;
	}

	public function name() {
		return $this->name;
	}

	public function title() {
		return $this->title;
	}

	public function set_title( $title ) {
		$title = trim( $title );

		if ( '' === $title ) {
			$title = __( 'Untitled', 'blocks' );
		}

		$this->title = $title;
	}

	public function get_post() {
		if ( ! isset( $this->post ) && $this->id ) {
			$this->post = get_post( $this->id );
		}
		return $this->post;
	}

	public function save() {
		$props = $this->get_properties();

		$post_content = implode( "\n", blocks_array_flatten( $props ) );

		$post_status = ! empty( $this->post_status ) ? $this->post_status : 'publish';

		if ( $this->initial() ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => self::POST_TYPE,
					'post_status'  => $post_status,
					'post_title'   => $this->title,
					'post_content' => trim( $post_content ),
				)
			);
		} else {
			$post_id = wp_update_post(
				array(
					'ID'           => (int) $this->id,
					'post_status'  => $post_status,
					'post_title'   => $this->title,
					'post_content' => trim( $post_content ),
				)
			);
		}

		if ( $post_id ) {
			foreach ( $props as $prop => $value ) {
				update_post_meta(
					$post_id,
					'_' . $prop,
					blocks_normalize_newline_deep( $value )
				);
			}

			if ( blocks_is_valid_locale( $this->locale ) ) {
				update_post_meta( $post_id, '_locale', $this->locale );
			}

			if ( $this->initial() ) {
				$this->id = $post_id;
				do_action( 'blocks_after_create', $this );
			} else {
				do_action( 'blocks_after_update', $this );
			}

			do_action( 'blocks_after_save', $this );
		}

		return $post_id;
	}

	public function copy() {
		$new             = new self();
		$new->id         = null;
		$new->title      = $this->title . '_copy';
		$new->locale     = $this->locale;
		$new->properties = $this->properties;

		return apply_filters( 'blocks_copy', $new, $this );
	}

	public function delete( bool $force = false ) {
		if ( $this->initial() ) {
			return;
		}

		if ( ! $force && defined( 'EMPTY_TRASH_DAYS' ) && ! EMPTY_TRASH_DAYS ) {
			return false;
		}

		if ( $force ? wp_delete_post( $this->id, true ) : wp_trash_post( $this->id ) ) {
			do_action( 'blocks_after_delete', $this );
			if ( $force ) {
				$this->id = 0;
			}
			return true;
		}

		return false;
	}

	public function shortcode( $args = '' ) {
		$title     = str_replace( array( '"', '[', ']' ), '', $this->title );
		$shortcode = sprintf( '[block id="%1$d" title="%2$s"]', $this->id, $title );

		return apply_filters( 'blocks_shortcode', $shortcode, $args, $this );
	}
}
