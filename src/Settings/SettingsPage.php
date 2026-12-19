<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

\defined( 'ABSPATH' ) || exit;

final class SettingsPage {
	private SettingsRegistryFactory $registry_factory;
	private SettingsRegistrar $registrar;
	private SettingsSchemaBuilder $schema_builder;
	public const OPTION_GROUP_PREFIX = 'blocks_settings_';
	public const PAGE_SLUG           = 'blocks-settings';

	private ?SettingsRegistry $registry = null;

	public function __construct( SettingsRegistryFactory $registry_factory, SettingsRegistrar $registrar, SettingsSchemaBuilder $schema_builder ) {
		$this->registry_factory = $registry_factory;
		$this->registrar        = $registrar;
		$this->schema_builder   = $schema_builder;
	}

	public function register_hooks(): void {
		\add_action( 'admin_menu', \Closure::fromCallable( array( $this, 'add_page' ) ), 20 );
		\add_action( 'admin_init', \Closure::fromCallable( array( $this, 'register_settings' ) ) );
		\add_action( 'admin_enqueue_scripts', \Closure::fromCallable( array( $this, 'enqueue_assets' ) ) );
		\add_filter( 'wp_redirect', \Closure::fromCallable( array( $this, 'preserve_tab' ) ) );
	}

	public function add_page(): void {
		\add_submenu_page(
			'block',
			\__( 'Settings', 'blocks' ),
			\__( 'Settings', 'blocks' ),
			'manage_options',
			self::PAGE_SLUG,
			\Closure::fromCallable( array( $this, 'render' ) )
		);
	}

	public function register_settings(): void {
		$this->registrar->register( $this->registry() );
	}

	public function enqueue_assets( string $hook ): void {
		if ( 'blocks_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		$has_images   = $this->current_tab_has_field_type( FieldType::image() );
		$dependencies = array( 'wp-components', 'wp-compose', 'wp-element', 'wp-i18n' );
		if ( $this->current_tab_has_field_type( FieldType::product() ) ) {
			$dependencies[] = 'wp-api-fetch';
		}

		if ( $has_images ) {
			\wp_enqueue_media();
		}
		\wp_enqueue_style( 'wp-components' );
		if ( $has_images ) {
			\wp_enqueue_style( 'dashicons' );
		}
		\wp_enqueue_style(
			'blocks-settings-page',
			\blocks_plugin_url( 'assets/css/settings-page.css' ),
			$has_images ? array( 'wp-components', 'dashicons' ) : array( 'wp-components' ),
			BLOCKS_VERSION
		);
		\wp_enqueue_script(
			'blocks-settings-page',
			\blocks_plugin_url( 'assets/js/settings-page.js' ),
			$dependencies,
			BLOCKS_VERSION,
			true
		);
		\wp_set_script_translations( 'blocks-settings-page', 'blocks', BLOCKS_PLUGIN_DIR . '/languages' );
		\wp_localize_script( 'blocks-settings-page', 'blocksSettingsPage', $this->runtime_data() );

		if ( 'woocommerce' === $this->current_tab() && Requirement::woo_commerce()->satisfied() ) {
			\wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function preserve_tab( string $location ): string {
		if ( ! isset( $_POST['blocks_active_tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core Settings API verifies the options.php nonce.
			return $location;
		}

		$tab      = \is_string( $_POST['blocks_active_tab'] ) ? \sanitize_key( \wp_unslash( $_POST['blocks_active_tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core Settings API verifies the options.php nonce.
		$location = \add_query_arg( 'settings-updated', 'true', $location );
		if ( 'general' !== $tab && isset( $this->tab_map()[ $tab ] ) ) {
			return \add_query_arg( 'tab', $tab, $location );
		}

		return $location;
	}

	public function render(): void {
		if ( ! \current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = $this->current_tab();
		?>
		<div class="wrap blocks-settings-wrap">
			<h1 class="screen-reader-text"><?php echo \esc_html( \get_admin_page_title() ); ?></h1>
			<?php \settings_errors(); ?>
			<div id="blocks-settings-root">
				<p><span class="spinner is-active"></span><?php \esc_html_e( 'Loading Blocks settings…', 'blocks' ); ?></p>
			</div>
			<noscript><?php $this->render_fallback( $current ); ?></noscript>
		</div>
		<?php
	}

	/** @return array<string, TabDefinition> */
	private function tab_map(): array {
		$tabs = array();
		foreach ( $this->registry()->tabs() as $tab ) {
			$tabs[ $tab->slug ] = $tab;
		}

		return $tabs;
	}

	private function current_tab(): string {
		$tabs = $this->tab_map();
		$tab  = isset( $_GET['tab'] ) && \is_string( $_GET['tab'] ) ? \sanitize_key( \wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation.

		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	private function current_tab_has_field_type( FieldType $type ): bool {
		$tab = $this->tab_map()[ $this->current_tab() ];
		foreach ( $tab->sections as $section ) {
			foreach ( $section->fields as $field ) {
				if ( $type === $field->type ) {
					return true;
				}
			}
		}

		return false;
	}

	private function registry(): SettingsRegistry {
		if ( null === $this->registry ) {
			$this->registry = $this->registry_factory->create();
		}

		return $this->registry;
	}

	/** @return array<string, mixed> */
	private function runtime_data(): array {
		$current = $this->current_tab();
		$schema  = $this->schema_builder->build( $this->registry() );

		foreach ( $schema as &$tab ) {
			$slug       = isset( $tab['slug'] ) && \is_string( $tab['slug'] ) ? $tab['slug'] : 'general';
			$tab['url'] = $this->tab_url( $slug );
		}
		unset( $tab );

		$option_group = self::OPTION_GROUP_PREFIX . $current;

		return array(
			'schema'     => $schema,
			'currentTab' => $current,
			'pluginsUrl' => \admin_url( 'plugins.php' ),
			'saved'      => $this->save_succeeded(),
			'form'       => array(
				'action'      => \admin_url( 'options.php' ),
				'optionGroup' => $option_group,
				'nonce'       => \wp_create_nonce( $option_group . '-options' ),
				'referer'     => \wp_make_link_relative( $this->tab_url( $current ) ),
			),
		);
	}

	private function tab_url( string $slug ): string {
		$url = \menu_page_url( self::PAGE_SLUG, false );

		return 'general' === $slug ? $url : \add_query_arg( 'tab', $slug, $url );
	}

	private function save_succeeded(): bool {
		$updated = isset( $_GET['settings-updated'] ) && \is_string( $_GET['settings-updated'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect state from the Settings API.
			&& 'true' === \sanitize_text_field( \wp_unslash( $_GET['settings-updated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect state from the Settings API.
		if ( ! $updated ) {
			return false;
		}

		foreach ( \get_settings_errors() as $error ) {
			if ( isset( $error['type'] ) && 'error' === $error['type'] ) {
				return false;
			}
		}

		return true;
	}

	private function render_fallback( string $current ): void {
		$tab = $this->tab_map()[ $current ];
		?>
		<nav class="nav-tab-wrapper" aria-label="<?php \esc_attr_e( 'Settings sections', 'blocks' ); ?>">
			<?php foreach ( $this->tab_map() as $slug => $candidate ) : ?>
				<a href="<?php echo \esc_url( $this->tab_url( $slug ) ); ?>" class="nav-tab <?php echo $current === $slug ? 'nav-tab-active' : ''; ?>"><?php echo \esc_html( $candidate->label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		if ( ! $tab->requirement->satisfied() ) {
			?>
			<div class="notice notice-warning inline"><p><?php \esc_html_e( 'The required plugin is not active. These settings are available after the prerequisite is installed and activated.', 'blocks' ); ?></p></div>
			<?php
			return;
		}
		?>
		<form action="options.php" method="post">
			<input type="hidden" name="blocks_active_tab" value="<?php echo \esc_attr( $current ); ?>" />
			<?php
			\settings_fields( self::OPTION_GROUP_PREFIX . $current );
			\do_settings_sections( self::PAGE_SLUG . '-' . $current );
			\submit_button( \__( 'Save Changes', 'blocks' ) );
			?>
		</form>
		<?php
	}
}
