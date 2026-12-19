<?php
defined( 'ABSPATH' ) || exit;

class Blocks_SEO {
	private Blocks_Settings_Repository $settings;


	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}


	public function register_hooks() {

		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_meta_box' ) );

		add_action( 'plugins_loaded', array( $this, 'maybe_register_seo_hooks' ) );
	}

	public function maybe_register_seo_hooks() {
		if ( defined( 'WPSEO_VERSION' )
			|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
			|| defined( 'RANK_MATH_VERSION' )
			|| defined( 'AIOSEO_VERSION' )
			|| defined( 'SEOPRESS_VERSION' )
		) {
			return;
		}

		add_action( 'wp_head', array( $this, 'render_meta_tags' ), 1 );
		add_action( 'wp_head', array( $this, 'render_open_graph' ), 2 );
		add_action( 'wp_head', array( $this, 'render_schema' ), 3 );
		add_filter( 'document_title_parts', array( $this, 'filter_title' ) );
		add_filter( 'wp_robots', array( $this, 'filter_robots' ) );
	}

	/**
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string
	 */
	private function meta_string( $post_id, $key ) {
		$raw = get_post_meta( $post_id, $key, true );
		return is_scalar( $raw ) ? (string) $raw : '';
	}

	public function render_meta_tags() {
		if ( is_singular() ) {
			$desc = $this->meta_string( (int) get_the_ID(), '_blocks_seo_description' );
			if ( '' === $desc ) {
				$desc = wp_trim_words( get_the_excerpt(), 25, '...' );
			}
			if ( $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
		} elseif ( is_front_page() ) {
			$desc = get_bloginfo( 'description' );
			if ( $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
			echo '<link rel="canonical" href="' . esc_url( home_url( '/' ) ) . '">' . "\n";
		}
	}

	public function render_open_graph() {
		if ( ! is_singular() && ! is_front_page() ) {
			return;
		}

		$site_name      = get_bloginfo( 'name' );
		$default_social = $this->settings->get_image_url( 'blocks_default_social_image', 'full' );

		if ( is_front_page() ) {
			$title = $site_name;
			$desc  = get_bloginfo( 'description' );
			$url   = home_url( '/' );
			$image = $default_social;
		} else {
			$title = get_the_title();
			$desc  = $this->meta_string( (int) get_the_ID(), '_blocks_seo_description' );
			if ( '' === $desc ) {
				$desc = wp_trim_words( get_the_excerpt(), 25, '...' );
			}
			$url   = (string) get_permalink();
			$image = (string) get_the_post_thumbnail_url( (int) get_the_ID(), 'large' );
			if ( '' === $image ) {
				$image = $default_social;
			}
		}

		echo '<meta property="og:type" content="website">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		}
		echo '<meta property="og:locale" content="en_US">' . "\n";

		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $image ) {
			echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
		}
	}

	public function render_schema() {
		if ( ! is_front_page() ) {
			return;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);

		$logo = $this->settings->get_image_url( 'blocks_logo' );
		$logo = $logo ? $logo : get_site_icon_url( 512 );
		if ( $logo ) {
			$schema['publisher'] = array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'logo'  => $logo,
			);
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>' . "\n";
	}

	public function filter_title( $parts ) {
		if ( is_singular() ) {
			$custom_title = $this->meta_string( (int) get_the_ID(), '_blocks_seo_title' );
			if ( $custom_title ) {
				$parts['title'] = $custom_title;
			}
		}
		return $parts;
	}

	public function filter_robots( $robots ) {
		if ( is_singular() ) {
			$noindex = get_post_meta( (int) get_the_ID(), '_blocks_seo_noindex', true );
			if ( $noindex ) {
				$robots['noindex']  = true;
				$robots['nofollow'] = true;
			}
		}
		return $robots;
	}

	public function add_meta_box() {
		$screens = array( 'post', 'page', 'glossary' );
		foreach ( $screens as $screen ) {
			add_meta_box(
				'blocks_seo',
				'SEO Settings',
				array( $this, 'render_meta_box' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'blocks_seo_save', 'blocks_seo_nonce' );

		$title   = $this->meta_string( $post->ID, '_blocks_seo_title' );
		$desc    = $this->meta_string( $post->ID, '_blocks_seo_description' );
		$noindex = get_post_meta( $post->ID, '_blocks_seo_noindex', true );
		?>
		<p>
			<label for="blocks_seo_title"><strong>SEO Title</strong> (leave blank to use post title)</label><br>
			<input type="text" id="blocks_seo_title" name="blocks_seo_title" value="<?php echo esc_attr( $title ); ?>" style="width:100%;max-width:600px" maxlength="60">
			<br><span style="color:#666;font-size:12px"><?php echo esc_html( (string) strlen( $title ) ); ?>/60 characters</span>
		</p>
		<p>
			<label for="blocks_seo_description"><strong>Meta Description</strong></label><br>
			<textarea id="blocks_seo_description" name="blocks_seo_description" rows="3" style="width:100%;max-width:600px" maxlength="160"><?php echo esc_textarea( $desc ); ?></textarea>
			<br><span style="color:#666;font-size:12px"><?php echo esc_html( (string) strlen( $desc ) ); ?>/160 characters</span>
		</p>
		<p>
			<label>
				<input type="checkbox" name="blocks_seo_noindex" value="1" <?php checked( $noindex ); ?>>
				<strong>No Index</strong> — hide this page from search engines
			</label>
		</p>
		<?php
	}

	public function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['blocks_seo_nonce'] ) || ! is_string( $_POST['blocks_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['blocks_seo_nonce'] ) ), 'blocks_seo_save' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$title   = isset( $_POST['blocks_seo_title'] ) && is_string( $_POST['blocks_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['blocks_seo_title'] ) ) : '';
		$desc    = isset( $_POST['blocks_seo_description'] ) && is_string( $_POST['blocks_seo_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['blocks_seo_description'] ) ) : '';
		$noindex = ! empty( $_POST['blocks_seo_noindex'] );

		update_post_meta( $post_id, '_blocks_seo_title', $title );
		update_post_meta( $post_id, '_blocks_seo_description', $desc );
		update_post_meta( $post_id, '_blocks_seo_noindex', $noindex ? '1' : '' );
	}
}
