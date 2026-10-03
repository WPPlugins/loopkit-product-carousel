<?php
/**
 * Plugin bootstrap.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton that owns the plugin's object graph and hook registration.
 *
 * Two phases deliberately:
 *
 * 1. The constructor runs while the plugin file is being included, which is the
 *    only point early enough to hook `before_woocommerce_init` for the HPOS
 *    declaration.
 * 2. {@see Plugin::boot()} runs on `plugins_loaded` once WooCommerce and
 *    Elementor have declared themselves, and wires up the rest only when the
 *    dependencies are satisfied.
 *
 * @since 1.0.0
 */
final class Plugin {

	/**
	 * Sole instance.
	 *
	 * @since 1.0.0
	 * @var   Plugin|null
	 */
	private static $instance = null;

	/**
	 * Dependency and platform compatibility handler.
	 *
	 * @since 1.0.0
	 * @var   Compat
	 */
	private $compat;

	/**
	 * Asset registry.
	 *
	 * @since 1.0.0
	 * @var   Assets|null
	 */
	private $assets = null;

	/**
	 * Elementor integration.
	 *
	 * @since 1.0.0
	 * @var   Elementor|null
	 */
	private $elementor = null;

	/**
	 * Saved card presets.
	 *
	 * @since 1.0.0
	 * @var   Render\Preset_Store|null
	 */
	private $preset_store = null;

	/**
	 * The LoopKit admin page.
	 *
	 * @since 1.0.0
	 * @var   Admin_Page|null
	 */
	private $admin_page = null;

	/**
	 * Editor preview data provider.
	 *
	 * @since 1.0.0
	 * @var   Preview|null
	 */
	private $preview = null;

	/**
	 * Retrieve the sole instance, creating it on first call.
	 *
	 * @since 1.0.0
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register the hooks that must exist before `plugins_loaded`.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->compat = new Compat();
		$this->compat->register();

		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
	}

	/**
	 * Prevent cloning of the singleton.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Instantiate the feature objects once dependencies are confirmed present.
	 *
	 * Hooked to `plugins_loaded` at priority 20 so WooCommerce and Elementor
	 * have both defined their version constants.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! $this->compat->is_satisfied() ) {
			return;
		}

		$this->assets = new Assets();
		$this->assets->register();

		// Before Elementor, so saved presets are in the library by the time the
		// widget builds its Preset control.
		$this->preset_store = new Render\Preset_Store();
		$this->preset_store->register();

		$this->elementor = new Elementor();
		$this->elementor->register();

		$this->preview = new Preview();
		$this->preview->register();

		if ( is_admin() ) {
			$this->admin_page = new Admin_Page();
			$this->admin_page->register();
		}

		/**
		 * Fires once LoopKit has booted and its dependencies are confirmed present.
		 *
		 * @since 1.0.0
		 *
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'loopkit_loaded', $this );
	}

	/**
	 * Access the compatibility handler.
	 *
	 * @since 1.0.0
	 *
	 * @return Compat
	 */
	public function compat() {
		return $this->compat;
	}

	/**
	 * Access the asset registry.
	 *
	 * @since 1.0.0
	 *
	 * @return Assets|null Null before {@see Plugin::boot()} has run.
	 */
	public function assets() {
		return $this->assets;
	}

	/**
	 * Access the Elementor integration.
	 *
	 * @since 1.0.0
	 *
	 * @return Elementor|null Null before {@see Plugin::boot()} has run.
	 */
	public function elementor() {
		return $this->elementor;
	}

	/**
	 * Access the saved preset store.
	 *
	 * @since 1.0.0
	 *
	 * @return Render\Preset_Store|null Null before {@see Plugin::boot()} has run.
	 */
	public function preset_store() {
		return $this->preset_store;
	}

	/**
	 * Access the admin page.
	 *
	 * @since 1.0.0
	 *
	 * @return Admin_Page|null Null outside wp-admin, or before {@see Plugin::boot()} has run.
	 */
	public function admin_page() {
		return $this->admin_page;
	}

	/**
	 * Access the editor preview data provider.
	 *
	 * @since 1.0.0
	 *
	 * @return Preview|null Null before {@see Plugin::boot()} has run.
	 */
	public function preview() {
		return $this->preview;
	}
}
