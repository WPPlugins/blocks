<?php
/**
 * Blocks Banner Frontend
 *
 * Renders banner-enabled blocks as sticky announcement bars.
 * Optimized for performance with transient caching.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Blocks Banner handler.
 */
final class Blocks_Banner {

	private const CACHE_KEY     = 'blocks_banner_ids_';
	private const CACHE_TIMEOUT = HOUR_IN_SECONDS;

	/** @var array<int, array{id: int, content: string, position: string, bg_color: string, text_color: string, dismissible: int, cookie: int, sticky: int, padding: int, font_size: int, bg_opacity: float, bg_blur: int, countdown_enabled: int, countdown_end: string, countdown_label: string, product_id: int, variation_ids: string, button_text: string, button_style: string, discount: int}>|null */
	private ?array $banner_blocks = null;

	/** @var Blocks_Banner_Products */
	private Blocks_Banner_Products $banner_products;

	private RenzoJohnson\Blocks\Variables\VariableResolver $variables;

	/**
	 * @param Blocks_Banner_Products                             $banner_products Products handler injected from bootstrap.
	 * @param RenzoJohnson\Blocks\Variables\VariableResolver $variables       Variable resolver.
	 */
	public function __construct( Blocks_Banner_Products $banner_products, RenzoJohnson\Blocks\Variables\VariableResolver $variables ) {
		$this->banner_products = $banner_products;
		$this->variables       = $variables;
	}

	public function register_hooks(): void {
		add_action( 'wp_footer', \Closure::fromCallable( array( $this, 'render_banners' ) ), 5 );
		add_action( 'wp_enqueue_scripts', \Closure::fromCallable( array( $this, 'maybe_enqueue_assets' ) ) );

		add_action( 'blocks_after_save', \Closure::fromCallable( array( $this, 'clear_cache' ) ) );
		add_action( 'before_delete_post', \Closure::fromCallable( array( $this, 'clear_cache' ) ) );
	}


	public function clear_cache(): void {
		$this->banner_blocks = null;
		delete_transient( self::cache_key() );
	}


	private static function cache_key(): string {
		return self::CACHE_KEY . BLOCKS_VERSION;
	}

	/** @return int[] */
	private function get_banner_ids(): array {
		$banner_ids = get_transient( self::cache_key() );

		if ( false === $banner_ids ) {
			$query = new WP_Query(
				array(
					'post_type'      => 'wpcmsb_cms_block',
					'post_status'    => 'publish',
					'posts_per_page' => 5,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to find banner-enabled blocks.
					'meta_query'     => array(
						array(
							'key'   => '_blocks_banner_enabled',
							'value' => '1',
						),
					),
				)
			);

			$banner_ids = array();
			foreach ( $query->posts as $post_id ) {
				$banner_ids[] = $post_id instanceof WP_Post ? $post_id->ID : absint( $post_id );
			}
			set_transient( self::cache_key(), $banner_ids, self::CACHE_TIMEOUT );
		}

		return is_array( $banner_ids ) ? array_filter( $banner_ids, 'is_int' ) : array();
	}

	/** @return array<int, array{id: int, content: string, position: string, bg_color: string, text_color: string, dismissible: int, cookie: int, sticky: int, padding: int, font_size: int, bg_opacity: float, bg_blur: int, countdown_enabled: int, countdown_end: string, countdown_label: string, product_id: int, variation_ids: string, button_text: string, button_style: string, discount: int}> */
	private function get_banner_blocks(): array {
		if ( null !== $this->banner_blocks ) {
			return $this->banner_blocks;
		}

		$this->banner_blocks = array();
		$banner_ids          = $this->get_banner_ids();

		if ( empty( $banner_ids ) ) {
			return $this->banner_blocks;
		}

		foreach ( $banner_ids as $post_id ) {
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

			$autop = $block->prop( 'wsbautop' );
			if ( $autop ) {
				$content = wpautop( $content );
			}

			$prop_position        = $block->prop( 'banner_position' );
			$prop_bg_color        = $block->prop( 'banner_bg_color' );
			$prop_text_color      = $block->prop( 'banner_text_color' );
			$prop_font_size       = $block->prop( 'banner_font_size' );
			$prop_countdown_end   = $block->prop( 'banner_countdown_end' );
			$prop_countdown_label = $block->prop( 'banner_countdown_label' );
			$prop_product_id      = $block->prop( 'banner_product_id' );
			$prop_variation_ids   = $block->prop( 'banner_variation_ids' );
			$prop_button_text     = $block->prop( 'banner_button_text' );
			$prop_button_style    = $block->prop( 'banner_button_style' );

			$this->banner_blocks[] = array(
				'id'                => $post_id,
				'content'           => $content,
				'position'          => $prop_position ? $prop_position : 'bottom',
				'bg_color'          => $prop_bg_color ? $prop_bg_color : '#1e3a5f',
				'text_color'        => $prop_text_color ? $prop_text_color : '#ffffff',
				'dismissible'       => (int) ( $block->prop( 'banner_dismissible' ) ?? 1 ),
				'cookie'            => (int) ( $block->prop( 'banner_cookie' ) ?? 7 ),
				'sticky'            => (int) ( $block->prop( 'banner_sticky' ) ?? 1 ),
				'padding'           => (int) ( $block->prop( 'banner_padding' ) ?? 12 ),
				'font_size'         => (int) ( $prop_font_size ? $prop_font_size : 14 ),
				'bg_opacity'        => (float) ( $block->prop( 'banner_bg_opacity' ) ?? 0.8 ),
				'bg_blur'           => (int) ( $block->prop( 'banner_bg_blur' ) ?? 6 ),
				'countdown_enabled' => (int) ( $block->prop( 'banner_countdown_enabled' ) ?? 0 ),
				'countdown_end'     => $prop_countdown_end ? $prop_countdown_end : '',
				'countdown_label'   => $prop_countdown_label ? $prop_countdown_label : __( 'Ends in:', 'blocks' ),
				'product_id'        => (int) ( $prop_product_id ? $prop_product_id : 0 ),
				'variation_ids'     => $prop_variation_ids ? $prop_variation_ids : '',
				'button_text'       => $prop_button_text ? $prop_button_text : __( 'Shop Now', 'blocks' ),
				'button_style'      => $prop_button_style ? $prop_button_style : 'rainbow-shimmer',
				'discount'          => class_exists( 'Blocks_Specials' ) ? Blocks_Specials::get_current_discount( $block->prop( 'banner_discount' ) ? (int) $block->prop( 'banner_discount' ) : 35 ) : ( $block->prop( 'banner_discount' ) ? (int) $block->prop( 'banner_discount' ) : 35 ),
			);
		}

		return $this->banner_blocks;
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

		$banners = $this->get_banner_blocks();
		if ( array() === $banners ) {
			return;
		}

		wp_register_style( 'blocks-banner', false, array(), BLOCKS_VERSION );
		wp_enqueue_style( 'blocks-banner' );
		wp_add_inline_style( 'blocks-banner', $this->get_critical_css( $banners ) );

		wp_enqueue_script(
			'blocks-frontend',
			blocks_plugin_url( 'assets/js/blocks.js' ),
			array(),
			BLOCKS_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$js_config = array();
		foreach ( $banners as $banner ) {
			$config = array(
				'id'          => 'blocks-banner-' . $banner['id'],
				'dismissible' => $banner['dismissible'],
				'cookie'      => $banner['cookie'],
			);

			if ( $banner['countdown_enabled'] && ! empty( $banner['countdown_end'] ) ) {
				$config['countdown'] = array(
					'end'   => $banner['countdown_end'],
					'label' => $banner['countdown_label'],
				);
			}

			$js_config[] = $config;
		}

		wp_localize_script( 'blocks-frontend', 'blocksBannerConfig', $js_config );

		$has_dropdown = false;
		foreach ( $banners as $banner ) {
			if ( ! empty( $banner['product_id'] ) && ! empty( $banner['variation_ids'] ) ) {
				$has_dropdown = true;
				break;
			}
		}

		if ( $has_dropdown ) {
			wp_add_inline_script(
				'blocks-frontend',
				'window.blocksBannerDropdownConfig={restUrl:"' . esc_url( rest_url( 'blocks/v1/generate-coupon' ) ) . '",nonce:"' . wp_create_nonce( 'wp_rest' ) . '"};',
				'before'
			);
		}
	}

	/**
	 * @param array $banners Array of banner configurations.
	 * @return string Minified CSS.
	 */
	private function get_critical_css( array $banners ): string {
		$css = '.blocks-banner{width:100%;z-index:99999;box-sizing:border-box;text-align:center}'
			. '.blocks-banner.is-sticky{position:fixed;left:0;right:0}'
			. '.blocks-banner.is-top{top:0}'
			. '.blocks-banner.is-bottom{bottom:0}'
			. '.blocks-banner-content{display:flex;align-items:center;justify-content:center;gap:1rem;flex-wrap:wrap}'
			. '.blocks-banner-content p{margin:0}'
			. '.blocks-banner-content a{color:inherit;text-decoration:underline}'
			. '.blocks-banner-close{position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;padding:0.5rem;opacity:0.7;transition:opacity 0.2s}'
			. '.blocks-banner-close:hover{opacity:1}'
			. '.blocks-banner-close svg{display:block;width:1.25rem;height:1.25rem}'

			. '.blocks-banner-countdown{display:flex;align-items:center;gap:0.5rem;font-weight:600}'
			. '.blocks-banner-countdown-label{opacity:0.9}'
			. '.blocks-banner-countdown-timer{display:flex;gap:0.25rem}'
			. '.blocks-banner-countdown-timer>span{display:flex;align-items:baseline}'
			. '.blocks-banner-countdown-timer .countdown-value{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:1.1em;min-width:1.8ch;text-align:right}'
			. '.blocks-banner-countdown-timer .countdown-unit{font-size:0.75em;opacity:0.8;margin-left:1px;margin-right:0.35rem}'
			. '.blocks-banner-countdown.is-urgent .countdown-value{animation:pulse 1s ease-in-out infinite}'
			. '@keyframes pulse{0%,100%{opacity:1}50%{opacity:0.6}}'
			. '@media(max-width:600px){.blocks-banner{font-size:13px!important;padding:10px 40px 10px 10px!important}.blocks-banner-content{gap:0.5rem}.blocks-banner-countdown-timer .countdown-value{min-width:1.6ch}}'

			. '.blocks-btn-dropdown-wrapper{position:relative;display:inline-block}'
			. '.blocks-dropdown-menu.blocks-popover{position:absolute;left:50%;transform:translateX(-50%) translateY(8px);opacity:0;visibility:hidden;transition:all 0.25s cubic-bezier(0.4,0,0.2,1);z-index:1000}'
			. '.blocks-dropdown-menu.blocks-popover.opens-down{top:calc(100% + 12px);bottom:auto}'
			. '.blocks-dropdown-menu.blocks-popover.opens-up{bottom:calc(100% + 12px);top:auto}'
			. '.blocks-dropdown-menu.blocks-popover.is-active{opacity:1;visibility:visible;transform:translateX(-50%) translateY(0)}'

			. '.blocks-popover-card{background:#fff;border:1px solid #c5d1d9;border-radius:12px;padding:20px;width:320px;box-shadow:0 4px 6px -1px rgba(26,33,43,0.08),0 20px 40px -12px rgba(26,33,43,0.15)}'

			. '.blocks-popover-arrow{position:absolute;left:50%;width:12px;height:12px;background:#fff;border:1px solid #c5d1d9;transform:translateX(-50%) rotate(45deg)}'
			. '.blocks-dropdown-menu.blocks-popover.opens-down .blocks-popover-arrow{top:-6px;border-bottom:none;border-right:none}'
			. '.blocks-dropdown-menu.blocks-popover.opens-up .blocks-popover-arrow{bottom:-6px;border-top:none;border-left:none}'

			. '.blocks-popover-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid #c5d1d9}'
			. '.blocks-popover-title{font-family:"Space Grotesk",sans-serif;font-size:15px;font-weight:600;color:#1a212b;margin:0}'

			. '.blocks-discount-badge{display:inline-flex;align-items:center;gap:4px;background:#f4f7f9;border:1px solid #c5d1d9;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;color:#415966}'

			. '.blocks-tier-options{display:flex;flex-direction:column;gap:8px}'
			. '.blocks-tier-option{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#f4f7f9;border:1px solid transparent;border-radius:10px;cursor:pointer;transition:all 0.15s ease;position:relative;text-decoration:none!important}'
			. '.blocks-tier-option:hover{background:#fff;border-color:#a3b5c1;box-shadow:0 2px 8px rgba(26,33,43,0.08)}'

			. '.blocks-tier-option.is-popular{background:#fff;border-color:#415966;box-shadow:0 2px 8px rgba(26,33,43,0.1)}'
			. '.blocks-tier-option.is-popular:hover{border-color:#1a212b;box-shadow:0 4px 12px rgba(26,33,43,0.12)}'
			. '.blocks-popular-tag{position:absolute;top:-7px;right:10px;background:#1a212b;color:#fff;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;padding:2px 7px;border-radius:3px}'

			. '.blocks-tier-info{display:flex;flex-direction:column;gap:2px}'
			. '.blocks-tier-name{font-weight:600;font-size:15px;color:#1a212b}'
			. '.blocks-tier-sites{font-size:11px;color:#526d7c}'

			. '.blocks-tier-pricing{text-align:right}'
			. '.blocks-price-original{font-size:11px;color:#8099a8;text-decoration:line-through;margin-bottom:2px;display:block}'
			. '.blocks-price-discounted{font-family:"Space Grotesk",sans-serif;font-size:17px;font-weight:700;color:#1a212b}'
			. '.blocks-price-period{font-size:11px;font-weight:500;color:#526d7c}'

			. '.blocks-tier-option::after{content:"";position:absolute;left:0;top:50%;transform:translateY(-50%) scaleY(0);width:3px;height:20px;background:#1a212b;border-radius:0 2px 2px 0;transition:transform 0.15s ease}'
			. '.blocks-tier-option:hover::after,.blocks-tier-option.selected::after{transform:translateY(-50%) scaleY(1)}'

			. '.blocks-popover-footer{margin-top:14px;padding-top:14px;border-top:1px solid #c5d1d9;text-align:center}'
			. '.blocks-guarantee-text{font-size:11px;color:#526d7c;display:flex;align-items:center;justify-content:center;gap:5px;margin:0}'
			. '.blocks-guarantee-text svg{width:12px;height:12px;color:#526d7c}'

			. '@property --blocks-rainbow-angle{syntax:"<angle>";initial-value:0deg;inherits:false}'
			. '.blocks-btn-cta{display:inline-block;padding:12px 32px;border-radius:50px;font-weight:700;font-size:14px;text-decoration:none;cursor:pointer;position:relative;border:none;transition:transform 0.2s,box-shadow 0.2s}'
			. '.blocks-btn-cta.rainbow-shimmer{color:#1a0a2e;border:3px solid transparent;background:linear-gradient(110deg,#FFD700 0%,#FFD700 40%,rgba(255,255,255,0.5) 50%,#FFD700 60%,#FFD700 100%) padding-box,conic-gradient(from var(--blocks-rainbow-angle),#FFD700,#FF6B35,#FF1493,#00D4AA,#00BFFF,#FFD700) border-box;background-size:200% 100%,100% 100%;animation:blocks-rainbow-spin 3s linear infinite,blocks-shimmer-slide 8s linear infinite}'
			. '@keyframes blocks-rainbow-spin{to{--blocks-rainbow-angle:360deg}}'
			. '@keyframes blocks-shimmer-slide{0%{background-position:200% 0,0 0}100%{background-position:-200% 0,0 0}}'
			. '.blocks-btn-cta.rainbow-shimmer:hover{transform:scale(1.05);box-shadow:0 0 30px rgba(255,215,0,0.5),0 0 60px rgba(255,107,53,0.3)}'
			. '.blocks-btn-cta.gold-solid{background:#FFD700;color:#1a0a2e;box-shadow:0 2px 8px rgba(255,215,0,0.4)}'
			. '.blocks-btn-cta.gold-solid:hover{background:#FFC000;transform:translateY(-2px);box-shadow:0 6px 20px rgba(255,215,0,0.5)}'
			. '.blocks-btn-cta.gold-gradient{background:linear-gradient(135deg,#FFD700 0%,#FFA500 50%,#FFD700 100%);background-size:200% 200%;color:#1a0a2e;animation:blocks-gradient-shimmer 3s ease-in-out infinite}'
			. '@keyframes blocks-gradient-shimmer{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}'
			. '.blocks-btn-cta.gold-outline{background:transparent;color:#FFD700;border:2px solid #FFD700}'
			. '.blocks-btn-cta.gold-outline:hover{background:#FFD700;color:#1a0a2e}'
			. '.blocks-btn-cta.white-solid{background:#fff;color:#460479}'
			. '.blocks-btn-cta.white-solid:hover{background:#f0f0f0;transform:translateY(-2px)}';

		foreach ( $banners as $banner ) {
			$id   = 'blocks-banner-' . $banner['id'];
			$rgba = $this->hex_to_rgba( $banner['bg_color'], $banner['bg_opacity'] );
			$css .= '#' . $id . '{';
			$css .= 'background-color:' . $rgba . ';';
			$css .= 'color:' . esc_attr( $banner['text_color'] ) . ';';
			$css .= 'padding:' . esc_attr( (string) $banner['padding'] ) . 'px ' . esc_attr( (string) ( $banner['padding'] + 40 ) ) . 'px;';
			$css .= 'font-size:' . esc_attr( (string) $banner['font_size'] ) . 'px;';
			if ( $banner['bg_blur'] > 0 ) {
				$blur = esc_attr( (string) $banner['bg_blur'] ) . 'px';
				$css .= 'backdrop-filter:blur(' . $blur . ');';
				$css .= '-webkit-backdrop-filter:blur(' . $blur . ');';
			}
			$css .= '}';
			$css .= '#' . $id . ' .blocks-banner-close svg{fill:' . esc_attr( $banner['text_color'] ) . '}';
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


	public function render_banners(): void {
		if ( is_admin() ) {
			return;
		}

		$banners = $this->get_banner_blocks();
		if ( array() === $banners ) {
			return;
		}

		foreach ( $banners as $banner ) {
			$banner_id = 'blocks-banner-' . $banner['id'];
			$classes   = array( 'blocks-banner' );

			if ( $banner['sticky'] ) {
				$classes[] = 'is-sticky';
			}

			$classes[] = 'top' === $banner['position'] ? 'is-top' : 'is-bottom';

			$has_countdown        = $banner['countdown_enabled'] && ! empty( $banner['countdown_end'] );
			$has_product_dropdown = ! empty( $banner['product_id'] ) && ! empty( $banner['variation_ids'] );
			?>
			<div id="<?php echo esc_attr( $banner_id ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" role="complementary" aria-label="<?php esc_attr_e( 'Promotional banner', 'blocks' ); ?>" style="display:none;">
				<div class="blocks-banner-content">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content already processed.
					echo $banner['content'];
					?>
					<?php if ( $has_product_dropdown ) : ?>
						<?php echo $this->render_product_dropdown( $banner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php if ( $has_countdown ) : ?>
					<div class="blocks-banner-countdown">
						<span class="blocks-banner-countdown-label"><?php echo esc_html( $banner['countdown_label'] ); ?></span>
						<span class="blocks-banner-countdown-timer" data-end="<?php echo esc_attr( $banner['countdown_end'] ); ?>">
							<span class="countdown-days"><span class="countdown-value">00</span><span class="countdown-unit"><?php esc_html_e( 'd', 'blocks' ); ?></span></span>
							<span class="countdown-hours"><span class="countdown-value">00</span><span class="countdown-unit"><?php esc_html_e( 'h', 'blocks' ); ?></span></span>
							<span class="countdown-minutes"><span class="countdown-value">00</span><span class="countdown-unit"><?php esc_html_e( 'm', 'blocks' ); ?></span></span>
							<span class="countdown-seconds"><span class="countdown-value">00</span><span class="countdown-unit"><?php esc_html_e( 's', 'blocks' ); ?></span></span>
						</span>
					</div>
					<?php endif; ?>
				</div>
				<?php if ( $banner['dismissible'] ) : ?>
				<button type="button" class="blocks-banner-close" aria-label="<?php esc_attr_e( 'Close banner', 'blocks' ); ?>">
					<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
				</button>
				<?php endif; ?>
			</div>
			<?php
		}
	}

	/**
	 * @param array $banner Banner configuration.
	 * @return string HTML output.
	 */
	private function render_product_dropdown( array $banner ): string {
		$variation_ids = array_filter( array_map( 'absint', explode( ',', $banner['variation_ids'] ) ) );

		if ( empty( $variation_ids ) ) {
			return '';
		}

		return $this->banner_products->render_dropdown(
			(int) $banner['product_id'],
			$variation_ids,
			$banner['button_text'],
			$banner['button_style'],
			(int) $banner['id'],
			(int) $banner['discount']
		);
	}
}
