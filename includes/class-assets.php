<?php
/**
 * Asset registration.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin's scripts and styles without enqueueing them.
 *
 * Nothing here calls `wp_enqueue_script()` or `wp_enqueue_style()` on the
 * frontend. The widget declares these handles through `get_script_depends()`
 * and `get_style_depends()`, so Elementor enqueues them only on pages that
 * actually contain a LoopKit carousel.
 *
 * The one exception is the editing bridge, which is enqueued on Elementor's
 * preview hook. That hook only fires inside the Elementor editor's preview
 * iframe, which is our screen.
 *
 * @since 1.0.0
 */
class Assets {

	/**
	 * Handle for the frontend script bundle.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const FRONTEND_SCRIPT = 'loopkit-frontend';

	/**
	 * Handle for the frontend stylesheet.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const FRONTEND_STYLE = 'loopkit-frontend';

	/**
	 * Handle for the editor panel bundle.
	 *
	 * Loads in the Elementor panel (the top window), where `content_template()`
	 * is compiled and run.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const EDITOR_SCRIPT = 'loopkit-editor';

	/**
	 * Handle for the preview iframe bundle.
	 *
	 * Loads inside the canvas, alongside the frontend bundle, and rebuilds Swiper
	 * whenever Elementor swaps a widget's markup.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const PREVIEW_SCRIPT = 'loopkit-preview';

	/**
	 * Handle for the LoopKit admin page stylesheet.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ADMIN_STYLE = 'loopkit-admin';

	/**
	 * Directory of built assets, relative to the plugin root, with a trailing slash.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const BUILD_DIR = 'assets/';

	/**
	 * Whether registration has already run in this request.
	 *
	 * @since 1.0.0
	 * @var   bool
	 */
	private $registered = false;

	/**
	 * Attach registration to every hook at which Elementor may need our handles.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		$hooks = array(
			'wp_enqueue_scripts',
			'elementor/frontend/after_register_scripts',
			'elementor/frontend/after_register_styles',
			'elementor/editor/before_enqueue_scripts',
			'elementor/preview/enqueue_styles',
		);

		foreach ( $hooks as $hook ) {
			add_action( $hook, array( $this, 'register_assets' ), 5 );
		}

		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_assets' ), 5 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_preview_assets' ) );
	}

	/**
	 * Register the frontend and editor bundles. Idempotent.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( $this->registered ) {
			return;
		}

		$this->registered = true;

		$frontend = $this->get_asset_meta( 'frontend' );

		wp_register_script(
			self::FRONTEND_SCRIPT,
			LOOPKIT_URL . self::BUILD_DIR . 'frontend.js',
			$frontend['dependencies'],
			$frontend['version'],
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_register_style(
			self::FRONTEND_STYLE,
			LOOPKIT_URL . self::BUILD_DIR . 'frontend.css',
			array(),
			$frontend['version']
		);

		wp_style_add_data( self::FRONTEND_STYLE, 'rtl', 'replace' );

		$editor = $this->get_asset_meta( 'editor' );

		wp_register_script(
			self::EDITOR_SCRIPT,
			LOOPKIT_URL . self::BUILD_DIR . 'editor.js',
			array_merge( $editor['dependencies'], array( 'wp-api-fetch' ) ),
			$editor['version'],
			array(
				'in_footer' => true,
			)
		);

		$preview = $this->get_asset_meta( 'preview' );

		wp_register_script(
			self::PREVIEW_SCRIPT,
			LOOPKIT_URL . self::BUILD_DIR . 'preview.js',
			array_merge( $preview['dependencies'], array( self::FRONTEND_SCRIPT, 'elementor-frontend' ) ),
			$preview['version'],
			array(
				'in_footer' => true,
			)
		);
	}

	/**
	 * Register the LoopKit admin page stylesheet.
	 *
	 * Registration only. {@see Admin_Page::enqueue_assets()} enqueues it, and only
	 * on the LoopKit screen. The file's modification time is the version, because
	 * the build's content hash describes the entry's JavaScript, not this CSS.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_admin_assets() {
		$file = LOOPKIT_PATH . self::BUILD_DIR . 'admin.css';

		wp_register_style(
			self::ADMIN_STYLE,
			LOOPKIT_URL . self::BUILD_DIR . 'admin.css',
			array(),
			is_readable( $file ) ? (string) filemtime( $file ) : LOOPKIT_VERSION
		);

		wp_style_add_data( self::ADMIN_STYLE, 'rtl', 'replace' );
	}

	/**
	 * Enqueue the data provider in the Elementor editor panel.
	 *
	 * This is the window in which Elementor compiles and runs a widget's
	 * `content_template()`, so it is the only place the canvas template can
	 * reach `window.LoopKitPreview`.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_editor_assets() {
		$this->register_assets();

		wp_enqueue_script( self::EDITOR_SCRIPT );
	}

	/**
	 * Enqueue the carousel rebuild bridge inside the preview iframe.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_preview_assets() {
		$this->register_assets();

		wp_enqueue_script( self::PREVIEW_SCRIPT );
	}

	/**
	 * Read the build metadata emitted by @wordpress/scripts for an entry point.
	 *
	 * Falls back to the plugin version and no dependencies when the asset file is
	 * absent, so a source checkout without a build never fatals.
	 *
	 * @since 1.0.0
	 *
	 * @param string $entry Entry point name, e.g. `frontend`.
	 * @return array{dependencies: string[], version: string}
	 */
	private function get_asset_meta( $entry ) {
		$fallback = array(
			'dependencies' => array(),
			'version'      => LOOPKIT_VERSION,
		);

		$path = LOOPKIT_PATH . self::BUILD_DIR . $entry . '.asset.php';

		if ( ! is_readable( $path ) ) {
			return $fallback;
		}

		$meta = require $path;

		if ( ! is_array( $meta ) ) {
			return $fallback;
		}

		return array(
			'dependencies' => isset( $meta['dependencies'] ) && is_array( $meta['dependencies'] ) ? $meta['dependencies'] : array(),
			'version'      => isset( $meta['version'] ) ? (string) $meta['version'] : LOOPKIT_VERSION,
		);
	}
}
