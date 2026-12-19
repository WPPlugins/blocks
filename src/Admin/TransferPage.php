<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Admin;

use JsonException;
use RenzoJohnson\Blocks\Transfer\TransferService;

\defined( 'ABSPATH' ) || exit;

final class TransferPage {

	private TransferService $service;
	private TransferView $view;
	private const PAGE_SLUG        = 'blocks-tools';
	private const MAX_UPLOAD_BYTES = 5_242_880;

	public function __construct( TransferService $service, TransferView $view ) {
		$this->service = $service;
		$this->view    = $view;
	}

	public function register_hooks(): void {
		\add_action( 'admin_menu', \Closure::fromCallable( array( $this, 'add_settings_page' ) ), 22 );
		\add_action( 'admin_post_blocks_export', \Closure::fromCallable( array( $this, 'handle_export' ) ) );
		\add_action( 'admin_post_blocks_import', \Closure::fromCallable( array( $this, 'handle_import' ) ) );
	}

	public function add_settings_page(): void {
		\add_submenu_page(
			'block',
			\__( 'Import / Export', 'blocks' ),
			\__( 'Import / Export', 'blocks' ),
			'manage_options',
			self::PAGE_SLUG,
			\Closure::fromCallable( array( $this->view, 'render' ) ),
		);
	}

	/**
	 * @return never
	 */
	public function handle_export(): void {
		$this->authorize( 'blocks_export', 'blocks_export_nonce' );

		$json = \wp_json_encode( $this->service->export_payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		if ( ! \is_string( $json ) ) {
			\wp_die( \esc_html__( 'Export failed.', 'blocks' ) );
		}

		$host     = \wp_parse_url( \home_url(), PHP_URL_HOST );
		$host     = \is_string( $host ) ? $host : 'site';
		$filename = \sanitize_file_name( 'blocks-export-' . $host . '-' . \gmdate( 'Ymd-His' ) . '.json' );

		\nocache_headers();
		\header( 'Content-Type: application/json; charset=utf-8' );
		\header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON attachment encoded by wp_json_encode().
		exit;
	}

	/**
	 * @return never
	 */
	public function handle_import(): void {
		$this->authorize( 'blocks_import', 'blocks_import_nonce' );

		$file = $this->uploaded_file();

		if ( \is_wp_error( $file ) ) {
			$this->redirect_with( array( 'import_error' => 'nofile' ) );
		}

		$result = $this->process_upload( $file );

		if ( \is_wp_error( $result ) ) {
			$this->redirect_with( array( 'import_error' => 'invalid' ) );
		}

		$this->redirect_with(
			array(
				'imported' => 1,
				'created'  => $result['created'],
				'updated'  => $result['updated'],
				'skipped'  => $result['skipped'],
			),
		);
	}

	/**
	 * @param array<string, mixed> $file
	 * @return array{created: int, updated: int, skipped: int, variables: int}|\WP_Error
	 */
	private function process_upload( array $file ) {

		$path = $file['tmp_name'] ?? null;
		$name = $file['name'] ?? null;
		if (
			! \is_string( $path ) || ! \is_uploaded_file( $path )
			|| ! \is_string( $name ) || 'json' !== \strtolower( \pathinfo( $name, PATHINFO_EXTENSION ) )
			|| UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE )
		) {
			return new \WP_Error( 'blocks_import_upload' );
		}

		try {
			$size = \filesize( $path );

			if ( ! \is_int( $size ) || 0 >= $size || self::MAX_UPLOAD_BYTES < $size ) {
				return new \WP_Error( 'blocks_import_size' );
			}

			$raw = \file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Genuine temporary HTTP upload; never moved into public uploads.

			if ( ! \is_string( $raw ) ) {
				return new \WP_Error( 'blocks_import_read' );
			}

			$payload = \json_decode( $raw, true, 512, JSON_THROW_ON_ERROR );

			if ( ! \is_array( $payload ) ) {
				return new \WP_Error( 'blocks_import_invalid' );
			}

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- handle_import() verifies the import nonce before calling this private method.
			$result = $this->service->import_payload( $payload, isset( $_POST['blocks_import_overwrite'] ) );
			// phpcs:enable

			return $result;
		} catch ( JsonException $error ) {
			return new \WP_Error( 'blocks_import_json' );
		} finally {
			if ( \is_file( $path ) ) {
				\wp_delete_file( $path );
			}
		}
	}

	private function authorize( string $action, string $nonce_name ): void {
		if ( ! \current_user_can( 'manage_options' ) ) {
			\wp_die( \esc_html__( 'Permission denied.', 'blocks' ) );
		}

		\check_admin_referer( $action, $nonce_name );
	}

	/** @return array<string, mixed>|\WP_Error
	 */
	private function uploaded_file() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- authorize() verified the nonce; process_upload verifies the genuine temporary upload before reading it.
		$file = $_FILES['blocks_import_file'] ?? null;

		if ( ! \is_array( $file ) ) {
			return new \WP_Error( 'blocks_import_no_file' );
		}

		$error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
		$size  = $file['size'] ?? 0;

		if ( UPLOAD_ERR_OK !== $error || ! \is_int( $size ) || 0 >= $size || self::MAX_UPLOAD_BYTES < $size ) {
			return new \WP_Error( 'blocks_import_no_file' );
		}

		return $file;
	}

	/**
	 * @param array<string, int|string> $parameters
	 * @return never
	 */
	private function redirect_with( array $parameters ): void {
		\wp_safe_redirect( \add_query_arg( $parameters, \admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) );
		exit;
	}
}
