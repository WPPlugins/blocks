<?php
/**
 * Support Hours Feature
 *
 * Orchestrates support hours display and REST routes.
 *
 * @package    Blocks
 * @subpackage SupportHours
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Main support hours orchestrator.
 *
 * Wires up the server-rendered shortcode and public REST API.
 *
 * @since 1.0.0
 */
final class Blocks_Support_Hours {

	/**
	 * Support-hours API.
	 *
	 * @var Blocks_Support_Hours_Api
	 */
	private Blocks_Support_Hours_Api $api;

	/**
	 * Create the support-hours orchestrator.
	 *
	 * @param Blocks_Support_Hours_Api $api Support-hours API.
	 */
	public function __construct( Blocks_Support_Hours_Api $api ) {
		$this->api = $api;
	}

	/**
	 * Register all WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', \Closure::fromCallable(array($this, 'register_shortcode')) );
		add_action( 'rest_api_init', \Closure::fromCallable(array($this, 'register_rest_routes')) );
	}

	/**
	 * Register the server-rendered support-hours shortcode.
	 */
	public function register_shortcode(): void {
		$this->api->register_shortcode();
	}

	/**
	 * Register REST API routes via the API class.
	 *
	 * @return void
	 */
	public function register_rest_routes(): void {
		$this->api->register_routes();
	}
}
