<?php
/**
 * Live Chat handler (multi-provider)
 *
 * Supports: Olark, Crisp, Tawk
 * Enqueues blocks-livechat.js and registers REST endpoint.
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

final class Blocks_LiveChat {

	private const REST_NAMESPACE = 'blocks';

	private const CONTACT_PAGE_ID = 382;

	private const PROVIDERS = array( 'olark', 'crisp', 'tawk' );

	const OPTION_NAME = 'blocks_livechat_enabled';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @var \RenzoJohnson\Blocks\Geo\GeoFrontendAssets */
	private \RenzoJohnson\Blocks\Geo\GeoFrontendAssets $geo_assets;

	/**
	 * @param Blocks_Settings_Repository                 $settings   Repository.
	 * @param \RenzoJohnson\Blocks\Geo\GeoFrontendAssets $geo_assets Shared runtime assets.
	 */
	public function __construct( Blocks_Settings_Repository $settings, \RenzoJohnson\Blocks\Geo\GeoFrontendAssets $geo_assets ) {
		$this->settings   = $settings;
		$this->geo_assets = $geo_assets;
	}

	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_chat_loader' ) );
	}

	public function enqueue_chat_loader(): void {
		if ( is_admin() ) {
			return;
		}

		$livechat_js = BLOCKS_PLUGIN_DIR . '/assets/js/blocks-livechat.js';
		if ( ! file_exists( $livechat_js ) ) {
			return;
		}

		$this->geo_assets->enqueue();

		wp_enqueue_script(
			'blocks-livechat',
			plugins_url( 'assets/js/blocks-livechat.js', BLOCKS_PLUGIN ),
			array( \RenzoJohnson\Blocks\Geo\GeoFrontendAssets::HANDLE ),
			BLOCKS_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$providers = array();
		foreach ( self::PROVIDERS as $provider ) {
			if ( $this->settings->get_bool( 'blocks_livechat_' . $provider ) && '' !== $this->get_provider_id( $provider ) ) {
				$providers[] = $provider;
			}
		}

		$olark_trail = $this->settings->get_bool( 'blocks_livechat_olark_trail' );
		$config      = array(
			'restUrl'       => rest_url( self::REST_NAMESPACE . '/' ),
			'providers'     => $providers,
			'reloadAllowed' => $this->is_reload_allowed() ? 1 : 0,
			'olarkTrail'    => $olark_trail ? 1 : 0,
			'olarkCommands' => $this->settings->get_bool( 'blocks_livechat_olark_commands' ) ? 1 : 0,
			'crispCommands' => $this->settings->get_bool( 'blocks_livechat_crisp_commands' ) ? 1 : 0,
			'timezone'      => wp_timezone_string(),
		);

		$visitor = $olark_trail && in_array( 'olark', $providers, true ) ? $this->signed_in_visitor() : array();
		if ( array() !== $visitor ) {
			$config['visitor'] = $visitor;
		}

		wp_localize_script( 'blocks-livechat', 'blocksLivechatConfig', $config );
	}

	/**
	 * @return array{name?: string, email?: string}
	 */
	private function signed_in_visitor(): array {
		if ( ! is_user_logged_in() ) {
			return array();
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return array();
		}

		$first = get_user_meta( $user->ID, 'billing_first_name', true );
		$first = is_scalar( $first ) ? (string) $first : '';
		$last  = get_user_meta( $user->ID, 'billing_last_name', true );
		$last  = is_scalar( $last ) ? (string) $last : '';
		$name  = trim( $first . ' ' . $last );
		if ( '' === $name ) {
			$name = trim( (string) $user->display_name );
		}

		$visitor = array();
		if ( '' !== $name ) {
			$visitor['name'] = $name;
		}
		$email = sanitize_email( (string) $user->user_email );
		if ( '' !== $email && is_email( $email ) ) {
			$visitor['email'] = $email;
		}

		return $visitor;
	}

	private function is_reload_allowed(): bool {
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return false;
		}

		return (bool) apply_filters( 'blocks_livechat_reload_allowed', true );
	}

	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/livechat',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_livechat_script' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'provider' => array(
						'required'          => true,
						'validate_callback' => function ( $v ) {
							return in_array( $v, self::PROVIDERS, true );
						},
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_livechat_script( WP_REST_Request $request ): WP_REST_Response {
		$provider = $request->get_param( 'provider' );
		$provider = is_scalar( $provider ) ? (string) $provider : '';
		$script   = $this->build_script( $provider );
		$id       = $this->get_provider_id( $provider );

		if ( empty( $id ) ) {
			return new WP_REST_Response(
				array(
					'error'    => 'Provider not configured',
					'provider' => $provider,
				),
				400
			);
		}

		$response = new WP_REST_Response(
			array(
				'script'   => $script,
				'provider' => $provider,
				'id'       => $id,
				'pageId'   => self::CONTACT_PAGE_ID,
			),
			200
		);

		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );

		return $response;
	}

	/**
	 * @param string $provider Provider name.
	 * @return string
	 */
	private function build_script( string $provider ): string {
		switch ( $provider ) {
			case 'olark':
				return $this->build_olark_script();
			case 'crisp':
				return $this->build_crisp_script();
			case 'tawk':
				return $this->build_tawk_script();
			default:
				return '';
		}
	}

	/**
	 * @param string $provider Provider name.
	 * @return string
	 */
	private function get_provider_id( string $provider ): string {
		if ( ! in_array( $provider, self::PROVIDERS, true ) ) {
			return '';
		}

		$identifier = $this->settings->get_string( 'blocks_livechat_' . $provider . '_id' );
		$identifier = apply_filters( 'blocks_' . $provider . '_id', $identifier );
		$identifier = is_string( $identifier ) ? $identifier : '';

		return \RenzoJohnson\Blocks\LiveChat\ProviderIdValidator::is_valid( $provider, $identifier ) ? $identifier : '';
	}

	private function build_olark_script(): string {
		$id = $this->get_provider_id( 'olark' );
		// phpcs:disable PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Third-party SDK init requires inline JS with PHP vars.
		return <<<JS
(function(){
    var css=document.createElement('style');
    css.id='olark-hide-css';
    css.textContent='#olark-box-container,.olark-launch-button{display:none!important;visibility:hidden!important;}';
    document.head.appendChild(css);
})();
(function(o,l,a,r,k,y){
    if(o.olark)return;
    r='script';
    y=l.createElement(r);
    r=l.getElementsByTagName(r)[0];
    y.async=1;
    y.src='//'+a;
    r.parentNode.insertBefore(y,r);
    y=o.olark=function(){k.s.push(arguments);k.t.push(+new Date)};
    y.extend=function(i,j){y('extend',i,j)};
    y.identify=function(i){y('identify',k.i=i)};
    y.configure=function(i,j){y('configure',i,j);k.c[i]=j};
    k=y._={s:[],t:[+new Date],c:{},l:a};
})(window,document,'static.olark.com/jsclient/loader.js');
olark.identify('{$id}');
olark.configure('system.google_analytics.enabled', false);
olark.configure('box.start_hidden', true);
olark('api.box.hide');
olark('api.box.onShow', function(){
    window.dispatchEvent(new CustomEvent('blocks:chat-visible',{detail:{provider:'olark'}}));
});
olark('api.chat.onOperatorsAvailable', function(){
    window.dispatchEvent(new CustomEvent('blocks:chat-availability',{detail:{provider:'olark',available:true}}));
});
olark('api.chat.onOperatorsAway', function(){
    window.dispatchEvent(new CustomEvent('blocks:chat-availability',{detail:{provider:'olark',available:false}}));
});
JS;
		// phpcs:enable PluginCheck.CodeAnalysis.Heredoc.NotAllowed
	}

	private function build_crisp_script(): string {
		$id = $this->get_provider_id( 'crisp' );
		// phpcs:disable PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Third-party SDK init requires inline JS with PHP vars.
		return <<<JS
window.\$crisp=[];
window.CRISP_WEBSITE_ID="{$id}";
window.\$crisp.push(["on","website:availability:changed",function(available){
    window.dispatchEvent(new CustomEvent('blocks:chat-availability',{detail:{provider:'crisp',available:Boolean(available)}}));
}]);
window.CRISP_READY_TRIGGER=function(){\$crisp.push(["do","chat:hide"]);};
(function(){
    d=document;
    s=d.createElement("script");
    s.src="https://client.crisp.chat/l.js";
    s.async=1;
    d.getElementsByTagName("head")[0].appendChild(s);
})();
JS;
		// phpcs:enable PluginCheck.CodeAnalysis.Heredoc.NotAllowed
	}

	private function build_tawk_script(): string {
		$id = $this->get_provider_id( 'tawk' );
		if ( empty( $id ) ) {
			return '';
		}
		// phpcs:disable PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Third-party SDK init requires inline JS with PHP vars.
		return <<<JS
window.Tawk_API=window.Tawk_API||{};
window.Tawk_LoadStart=new Date();
window.Tawk_API.onLoad=function(){
    window.Tawk_API.hideWidget();
    var status=typeof window.Tawk_API.getStatus==='function'?window.Tawk_API.getStatus():'offline';
    window.dispatchEvent(new CustomEvent('blocks:chat-availability',{detail:{provider:'tawk',available:status==='online'}}));
};
window.Tawk_API.onStatusChange=function(status){
    window.dispatchEvent(new CustomEvent('blocks:chat-availability',{detail:{provider:'tawk',available:status==='online'}}));
};
(function(){
    var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
    s1.async=true;
    s1.src='https://embed.tawk.to/{$id}';
    s1.charset='UTF-8';
    s1.setAttribute('crossorigin','*');
    s0.parentNode.insertBefore(s1,s0);
})();
JS;
		// phpcs:enable PluginCheck.CodeAnalysis.Heredoc.NotAllowed
	}
}
