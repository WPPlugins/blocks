<?php
/**
 * Custom Login Page
 *
 * Styles the native WordPress login page with a branded
 * two-panel design when enabled in Blocks settings.
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

final class Blocks_Custom_Login {

	const OPTION_NAME = 'blocks_custom_login';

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

	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_styles' ), 99 );
		add_action( 'login_header', array( $this, 'open_layout' ) );
		add_action( 'login_footer', array( $this, 'close_layout' ), 1 );
		add_filter( 'login_headerurl', array( $this, 'logo_url' ) );
		add_filter( 'login_headertext', array( $this, 'logo_text' ) );
	}

	public function logo_url(): string {
		return home_url( '/' );
	}

	public function logo_text(): string {
		return get_bloginfo( 'name' );
	}

	public function open_layout(): void {
		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );
		$logo_url  = $this->settings->get_image_url( 'blocks_logo_inverse' );

		if ( '' === $logo_url ) {
			$logo_url = $this->settings->get_image_url( 'blocks_logo' );
		}

		?>
		<div class="bcl-layout">
			<div class="bcl-panel-left">
				<div class="bcl-glow-1"></div>
				<div class="bcl-glow-2"></div>
				<div class="bcl-glow-3"></div>
				<div class="bcl-glow-fade"></div>
				<div class="bcl-glow-noise"></div>

				<?php if ( $logo_url ) : ?>
					<img class="bcl-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>">
				<?php endif; ?>

				<div class="bcl-left-content">
					<div class="bcl-left-inner">
						<h1><?php echo esc_html( $site_name ); ?></h1>
						<?php if ( $site_desc ) : ?>
							<p class="bcl-tagline"><?php echo esc_html( $site_desc ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<div class="bcl-panel-right">
		<?php
	}

	public function close_layout(): void {
		?>
			</div>
		</div>
		<?php
	}

	public function enqueue_styles(): void {
		wp_dequeue_style( 'login' );
		wp_dequeue_style( 'mercurial-login' );
		wp_enqueue_style( 'dashicons' );

		?>
		<style>
			@keyframes bclFadeIn { from { opacity: 0; } to { opacity: 1; } }
			*, *::before, *::after { box-sizing: border-box; }

			body.login {
				opacity: 0; animation: bclFadeIn .2s ease .05s forwards;
				margin: 0; padding: 0;
				font-family: "SF Pro Text", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
				font-size: 16px; line-height: 24px; color: #000;
				-webkit-font-smoothing: antialiased;
				background: #fff !important;
			}

			/* ── Layout ── */
			.bcl-layout { display: flex; min-height: 100vh; flex-direction: column; }
			@media (min-width: 1024px) { .bcl-layout { flex-direction: row; } }

			/* ── Left panel ── */
			.bcl-panel-left {
				position: relative; display: flex; flex-direction: column;
				width: 100%; overflow: hidden;
				background-color: #121212; padding: 32px;
			}
			@media (min-width: 1024px) { .bcl-panel-left { width: 50%; padding: 48px; } }

			.bcl-glow-1 { pointer-events: none; position: absolute; bottom: -25%; left: -25%; height: 60%; width: 50%; background: radial-gradient(rgb(229,160,26) 0%, transparent 70%); opacity: .3; filter: blur(100px); }
			.bcl-glow-2 { pointer-events: none; position: absolute; bottom: -25%; right: -25%; height: 100%; width: 90%; background: linear-gradient(240deg, rgb(55,128,233) 0%, rgb(55,128,233) 30%, transparent 70%); opacity: .35; filter: blur(120px); }
			.bcl-glow-3 { pointer-events: none; position: absolute; bottom: -33%; left: 25%; height: 70%; width: 80%; background: radial-gradient(at 50% 100%, rgb(55,128,233) 0%, transparent 60%); opacity: .25; filter: blur(100px); }
			.bcl-glow-fade { pointer-events: none; position: absolute; inset: 0; background: linear-gradient(#121212 0%, #121212 25%, transparent 55%); }
			.bcl-glow-noise { pointer-events: none; position: absolute; inset: 0; z-index: 1; background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='2.0' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)'/%3E%3C/svg%3E"); opacity: .12; -webkit-mask-image: linear-gradient(transparent 0%, transparent 30%, black 60%); mask-image: linear-gradient(transparent 0%, transparent 30%, black 60%); }

			.bcl-logo { position: relative; z-index: 10; max-height: 40px; max-width: 200px; margin-bottom: 24px; align-self: flex-start; }
			@media (min-width: 1024px) { .bcl-logo { margin-bottom: 0; } }
			.bcl-left-content { position: relative; z-index: 10; display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; }
			.bcl-left-inner { display: flex; max-width: 576px; flex-direction: column; gap: 24px; }
			@media (min-width: 1024px) { .bcl-left-inner { gap: 40px; } }
			.bcl-left-inner h1 { font-size: 24px; font-weight: 600; line-height: 1.25; color: #fff; margin: 0; }
			@media (min-width: 1024px) { .bcl-left-inner h1 { font-size: 36px; line-height: 45px; } }
			.bcl-tagline { font-size: 16px; line-height: 24px; color: rgba(255,255,255,.7); margin: 0; }

			/* ── Right panel ── */
			.bcl-panel-right {
				display: flex; width: 100%; flex-direction: column;
				align-items: center; justify-content: center;
				background-color: #fff; padding: 32px;
			}
			@media (min-width: 1024px) { .bcl-panel-right { width: 50%; } }

			/* ── Hide WP chrome ── */
			body.login .wp-login-logo { display: none !important; }
			body.login #backtoblog { display: none !important; }
			body.login .language-switcher { display: none !important; }
			body.login .privacy-policy-page-link { display: none !important; }
			body.login .forgetmenot { display: none !important; }

			/* ── Form card — 400px total including padding ── */
			body.login #login {
				width: 400px; max-width: 100%; padding: 32px;
				margin: 0; overflow: hidden;
				background: #fff;
				border: 1px solid #e7e7e7; border-radius: 8px;
				box-shadow: 0 1px 3px rgba(10,13,18,.1), 0 1px 2px -1px rgba(10,13,18,.1);
			}

			/* ── Form reset ── */
			body.login #login form { margin: 0; padding: 0; width: 100%; }
			body.login #login form p,
			body.login #login form .user-pass-wrap { margin: 0 0 12px; }
			body.login #login form .submit { margin: 12px 0 0; padding: 0; }

			/* ── Labels ── */
			body.login #login form label {
				display: block; font-size: 14px; font-weight: 600;
				color: #181d27; margin-bottom: 4px;
			}

			/* ── Inputs — constrained to 100% of parent ── */
			body.login #login form input[type="text"],
			body.login #login form input[type="password"] {
				width: 100% !important; max-width: 100% !important;
				padding: 8px 12px !important; margin: 0 !important;
				border: 1px solid #d0d5dd !important; border-radius: 8px !important;
				font-size: 16px !important; font-family: inherit !important;
				line-height: 24px !important; outline: none !important;
				box-shadow: none !important;
				transition: border-color .15s ease, box-shadow .15s ease;
			}
			body.login #login form input[type="text"]:focus,
			body.login #login form input[type="password"]:focus {
				border-color: #0070c9 !important;
				box-shadow: 0 0 0 3px rgba(0,112,201,.15) !important;
			}

			/* ── Password eye toggle ── */
			body.login .user-pass-wrap label { margin-bottom: 4px; }
			body.login .wp-pwd { position: relative; width: 100%; }
			body.login .wp-hide-pw {
				position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
				background: transparent !important; border: none !important;
				cursor: pointer; color: #535862; padding: 4px;
				box-shadow: none !important; outline: none !important; z-index: 2;
			}
			body.login .wp-hide-pw .dashicons {
				font-family: dashicons !important;
				font-size: 20px; width: 20px; height: 20px;
				line-height: 1; display: inline-block;
			}
			body.login .wp-hide-pw .dashicons-visibility::before { content: "\f177"; }
			body.login .wp-hide-pw .dashicons-hidden::before { content: "\f530"; }

			/* ── Submit button ── */
			body.login #login form .button-primary, body.login #wp-submit {
				display: flex !important; width: 100% !important; height: 44px;
				cursor: pointer; align-items: center; justify-content: center;
				border-radius: 8px !important; border: none !important;
				background-color: #0070c9 !important; color: #fff !important;
				padding: 10px 16px !important; font-size: 16px !important;
				font-weight: 600 !important; line-height: 24px !important;
				font-family: inherit !important;
				transition: background-color .1s ease;
				text-shadow: none !important; box-shadow: none !important;
				float: none !important; margin: 0 !important;
			}
			body.login #login form .button-primary, body.login #wp-submit:hover { background-color: #005ba1 !important; }

			/* ── Nav links ── */
			body.login #nav {
				font-size: 14px; line-height: 20px; text-align: left;
				padding: 12px 0 0; margin: 0;
			}
			body.login #nav a {
				color: #004da5; font-weight: 600;
				text-decoration: underline; text-decoration-color: transparent;
				text-underline-offset: 2px; transition: text-decoration-color .1s ease;
			}
			body.login #nav a:hover { text-decoration-color: currentColor; }

			/* ── Notices ── */
			body.login #login_error {
				background: #fef2f2 !important; border-left: 3px solid #dc2626 !important;
				padding: 10px 14px !important; font-size: 14px; color: #7f1d1d;
				border-radius: 4px; margin: 0 0 12px; box-shadow: none !important;
			}
			body.login #login-message,
			body.login .message,
			body.login .notice {
				background: #f0f6ff !important; border-left: 3px solid #0070c9 !important;
				padding: 10px 14px !important; font-size: 14px; color: #181d27;
				border-radius: 4px; margin: 0 0 12px; box-shadow: none !important;
			}

			/* ── Caps lock ── */
			body.login .caps-warning { display: none; }

			/* ── Utility ── */
			body.login p.submit input[type="hidden"] { display: none; }
			body.login .screen-reader-text {
				clip: rect(1px,1px,1px,1px); position: absolute;
				height: 1px; width: 1px; overflow: hidden;
			}
		</style>
		<?php
	}
}
