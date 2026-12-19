<?php
/**
 * Blocks Popup Frontend
 *
 * Renders popup-enabled blocks and enqueues popup JS/CSS.
 * Optimized for performance with transient caching.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Blocks Popup handler.
 */
final class Blocks_Popup {

	private const CACHE_KEY     = 'blocks_popup_ids_';
	private const CACHE_TIMEOUT = HOUR_IN_SECONDS;

	/** @var array<int, array{id: int, content: string, requires_geo: bool, delay: int, scroll: int, cookie: int, close_delay: float, overlay_color: string, overlay_opacity: float, close_button: int, close_overlay: int, close_escape: int}>|null */
	private ?array $popup_blocks = null;

	private RenzoJohnson\Blocks\Variables\VariableResolver $variables;
	private RenzoJohnson\Blocks\Geo\GeoFrontendAssets $geo_assets;

	/**
	 * @param RenzoJohnson\Blocks\Variables\VariableResolver $variables  Variable resolver.
	 * @param RenzoJohnson\Blocks\Geo\GeoFrontendAssets       $geo_assets Conditional geolocation assets.
	 */
	public function __construct( RenzoJohnson\Blocks\Variables\VariableResolver $variables, RenzoJohnson\Blocks\Geo\GeoFrontendAssets $geo_assets ) {
		$this->variables  = $variables;
		$this->geo_assets = $geo_assets;
	}

	public function register_hooks(): void {
		add_action( 'wp_footer', \Closure::fromCallable( array( $this, 'render_popups' ) ), 50 );
		add_action( 'wp_enqueue_scripts', \Closure::fromCallable( array( $this, 'maybe_enqueue_assets' ) ) );

		add_action( 'blocks_after_save', \Closure::fromCallable( array( $this, 'clear_cache' ) ) );
		add_action( 'before_delete_post', \Closure::fromCallable( array( $this, 'clear_cache' ) ) );
	}


	public function clear_cache(): void {
		$this->popup_blocks = null;
		delete_transient( self::cache_key() );
	}


	private static function cache_key(): string {
		return self::CACHE_KEY . BLOCKS_VERSION;
	}

	/** @return int[] */
	private function get_popup_ids(): array {
		$popup_ids = get_transient( self::cache_key() );

		if ( false === $popup_ids ) {
			$query = new WP_Query(
				array(
					'post_type'      => 'wpcmsb_cms_block',
					'post_status'    => 'publish',
					'posts_per_page' => 10,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to find popup-enabled blocks.
					'meta_query'     => array(
						array(
							'key'   => '_blocks_popup_enabled',
							'value' => '1',
						),
					),
				)
			);

			$popup_ids = array();
			foreach ( $query->posts as $post_id ) {
				$popup_ids[] = $post_id instanceof WP_Post ? $post_id->ID : absint( $post_id );
			}
			set_transient( self::cache_key(), $popup_ids, self::CACHE_TIMEOUT );
		}

		return is_array( $popup_ids ) ? array_filter( $popup_ids, 'is_int' ) : array();
	}

	/** @return array<int, array{id: int, content: string, requires_geo: bool, delay: int, scroll: int, cookie: int, close_delay: float, overlay_color: string, overlay_opacity: float, close_button: int, close_overlay: int, close_escape: int}> */
	private function get_popup_blocks(): array {
		if ( null !== $this->popup_blocks ) {
			return $this->popup_blocks;
		}

		$this->popup_blocks = array();
		$popup_ids          = $this->get_popup_ids();

		if ( empty( $popup_ids ) ) {
			return $this->popup_blocks;
		}

		foreach ( $popup_ids as $post_id ) {
			$block = Blocks::get_instance( $post_id );
			if ( ! $block ) {
				continue;
			}

			$visibility = $block->prop( 'visibility' );
			$visibility = $visibility ? $visibility : 'all';
			if ( ! $this->check_visibility( $visibility ) ) {
				continue;
			}

			$content = $block->prop( 'form' );
			$content = do_shortcode( $content );
			$content = $this->variables->replace_html( $content );

			$wrap       = $block->prop( 'wsbenvolver' );
			$wrap_tag   = $block->prop( 'wsbtipoenvol' );
			$wrap_class = $block->prop( 'wsbclaseenvol' );
			$autop      = $block->prop( 'wsbautop' );

			if ( $autop ) {
				$content = wpautop( $content );
			}

			if ( $wrap ) {
				$tag = 'div';
				if ( 2 === (int) $wrap_tag ) {
					$tag = 'p';
				} elseif ( 3 === (int) $wrap_tag ) {
					$tag = 'span';
				}
				$class_attr = $wrap_class ? ' class="' . esc_attr( $wrap_class ) . '"' : '';
				$content    = "<{$tag}{$class_attr}>{$content}</{$tag}>";
			}

			$overlay_color = $block->prop( 'popup_overlay_color' );

			$this->popup_blocks[] = array(
				'id'              => $post_id,
				'content'         => $content,
				'requires_geo'    => false !== strpos( $content, 'visitor-locale' ),
				'delay'           => (int) ( $block->prop( 'popup_delay' ) ?? 5 ),
				'scroll'          => (int) ( $block->prop( 'popup_scroll' ) ?? 50 ),
				'cookie'          => (int) ( $block->prop( 'popup_cookie' ) ?? 7 ),
				'close_delay'     => (float) ( $block->prop( 'popup_close_delay' ) ?? 5.5 ),
				'overlay_color'   => $overlay_color ? $overlay_color : '#000000',
				'overlay_opacity' => (float) ( $block->prop( 'popup_overlay_opacity' ) ?? 0.8 ),
				'close_button'    => (int) ( $block->prop( 'popup_close_button' ) ?? 1 ),
				'close_overlay'   => (int) ( $block->prop( 'popup_close_overlay' ) ?? 1 ),
				'close_escape'    => (int) ( $block->prop( 'popup_close_escape' ) ?? 1 ),
			);
		}

		return $this->popup_blocks;
	}


	private function check_visibility( string $visibility ): bool {
		switch ( $visibility ) {
			case 'logged_in':
				return is_user_logged_in();
			case 'logged_out':
				return ! is_user_logged_in();
			case 'admin':
				return current_user_can( 'manage_options' );
			default:
				return true;
		}
	}


	public function maybe_enqueue_assets(): void {
		if ( is_admin() ) {
			return;
		}

		$popups = $this->get_popup_blocks();
		if ( array() === $popups ) {
			return;
		}

		wp_register_style( 'blocks-popup', false, array(), BLOCKS_VERSION );
		wp_enqueue_style( 'blocks-popup' );
		wp_add_inline_style( 'blocks-popup', $this->get_critical_css( $popups ) );

		$requires_geo = (bool) array_filter(
			$popups,
			static fn( array $popup ): bool => $popup['requires_geo']
		);

		$dependencies = array();
		if ( $requires_geo ) {
			$this->geo_assets->enqueue();
			$dependencies[] = RenzoJohnson\Blocks\Geo\GeoFrontendAssets::HANDLE;
		}

		wp_enqueue_script(
			'blocks-frontend',
			blocks_plugin_url( 'assets/js/blocks.js' ),
			$dependencies,
			BLOCKS_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$js_config = array();
		foreach ( $popups as $popup ) {
			$entry = array(
				'id'           => 'blocks-popup-' . $popup['id'],
				'delay'        => $popup['delay'] * 1000,
				'scroll'       => $popup['scroll'],
				'cookie'       => $popup['cookie'],
				'closeDelay'   => (int) ( $popup['close_delay'] * 1000 ),
				'closeButton'  => (bool) $popup['close_button'],
				'closeOverlay' => (bool) $popup['close_overlay'],
				'closeEscape'  => (bool) $popup['close_escape'],
				'requiresGeo'  => $popup['requires_geo'],
			);

			$js_config[] = $entry;
		}

		wp_localize_script( 'blocks-frontend', 'blocksPopupConfig', $js_config );
	}

	/** @param array $popups Popup configurations. */
	private function get_critical_css( array $popups ): string {
		$css = '.blocks-popup{position:fixed;top:0;left:0;width:100%;height:100%;z-index:2147483647;display:flex;align-items:center;justify-content:center}'
			. '.blocks-popup-overlay{position:absolute;top:0;left:0;width:100%;height:100%;backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);cursor:pointer}'
			. '.blocks-popup-container{position:relative;background:#fff;max-width:600px;max-height:90vh;width:90%;overflow-y:auto;border-radius:6px;box-shadow:rgba(23,16,159,.2) 0 48px 48px -32px,rgba(3,2,20,.6) 0 96px 96px -64px;padding:4.5rem 4.5rem 2.2rem;animation:blocksPopupFadeIn .3s ease}'
			. '.blocks-popup-close{position:absolute;top:1.2rem;right:1.2rem;width:4rem;height:4rem;padding:0;border:none;background-color:transparent;cursor:pointer;font-size:0;box-shadow:none;z-index:1}'
			. '.blocks-popup-close::before,.blocks-popup-close::after{position:absolute;display:block;content:" ";width:4rem;height:3px;background-color:#000;top:2rem;left:0;transition:.2s ease-in-out}'
			. '.blocks-popup-close::before{transform:rotate(45deg)}'
			. '.blocks-popup-close::after{transform:rotate(-45deg)}'
			. '.blocks-popup-close:hover::before,.blocks-popup-close:hover::after{background-color:#f9317c}'
			. '.blocks-popup-close:hover::before{transform:rotate(135deg)}'
			. '.blocks-popup-close:hover::after{transform:rotate(-135deg)}'
			. '.blocks-popup-content{text-align:center}'
			. '@keyframes blocksPopupFadeIn{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}'
			. '@media(max-width:768px){.blocks-popup-container{max-width:500px}}'
			. '@media(max-width:480px){.blocks-popup-container{max-width:400px;width:95%;max-height:85vh;padding:3rem 2rem 1.5rem}.blocks-popup-close{top:.8rem;right:.8rem;width:3rem;height:3rem}.blocks-popup-close::before,.blocks-popup-close::after{width:3rem;top:1.5rem}}';

		foreach ( $popups as $popup ) {
			$rgba = $this->hex_to_rgba( $popup['overlay_color'], $popup['overlay_opacity'] );
			$css .= '#blocks-popup-' . $popup['id'] . ' .blocks-popup-overlay{background-color:' . $rgba . '}';
		}

		return $css;
	}

	/**
	 * @param string $hex   Hex color code.
	 * @param float  $alpha Alpha/opacity value (0-1).
	 * @return string RGBA color string.
	 */
	private function hex_to_rgba( string $hex, float $alpha ): string {
		$hex = ltrim( $hex, '#' );

		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		return sprintf( 'rgba(%d,%d,%d,%s)', $r, $g, $b, $alpha );
	}


	public function render_popups(): void {
		if ( is_admin() ) {
			return;
		}

		$popups = $this->get_popup_blocks();
		if ( array() === $popups ) {
			return;
		}

		foreach ( $popups as $popup ) {
			$popup_id = 'blocks-popup-' . $popup['id'];
			?>
			<div id="<?php echo esc_attr( $popup_id ); ?>" class="blocks-popup" style="display:none;" role="dialog" aria-modal="true">
				<div class="blocks-popup-overlay"></div>
				<div class="blocks-popup-container">
					<?php if ( $popup['close_button'] ) : ?>
					<button type="button" class="blocks-popup-close" aria-label="<?php esc_attr_e( 'Close', 'blocks' ); ?>"></button>
					<?php endif; ?>
					<div class="blocks-popup-content">
						<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content already escaped in render_content.
						echo $popup['content'];
						?>
					</div>
				</div>
			</div>
			<?php
		}
	}
}
