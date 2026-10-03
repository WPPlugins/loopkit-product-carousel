<?php
/**
 * Dependency detection, HPOS declaration and graceful failure.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Confirms WooCommerce and Elementor are present at supported versions, declares
 * HPOS compatibility, and surfaces a single dismissible notice when a
 * requirement is unmet.
 *
 * The plugin never fatals on a missing dependency: {@see Compat::is_satisfied()}
 * simply returns false and {@see Plugin::boot()} stops.
 *
 * Detection deliberately produces untranslated data. The check runs on
 * `plugins_loaded`, which is too early to translate: since WordPress 6.7 a
 * translation call before `init` raises a `_doing_it_wrong` notice. Strings are
 * built later, in {@see Compat::get_missing_messages()}.
 *
 * @since 1.0.0
 */
class Compat {

	/**
	 * Cached detection result, or null before the first check.
	 *
	 * @since 1.0.0
	 * @var   array<int, array{name: string, required: string, current: string}>|null
	 */
	private $missing = null;

	/**
	 * Register the hooks that must run regardless of whether dependencies are met.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
		add_action( 'admin_notices', array( $this, 'render_dependency_notice' ) );
		// After Elementor's image optimisation, which runs at the default priority.
		add_filter( 'wp_content_img_tag', array( $this, 'remove_duplicate_loading_attribute' ), 20 );
	}

	/**
	 * Remove a repeated `loading` attribute from a LoopKit card image.
	 *
	 * Elementor's optimised image loading prepends `loading="lazy"` to any image
	 * that already declares it lazy, so the hover image — which is hidden until
	 * hover and has to stay lazy — would reach the page with the attribute twice.
	 * The first occurrence is kept. Images that are not LoopKit's are returned
	 * untouched.
	 *
	 * @since 1.0.0
	 *
	 * @param string $image The `img` tag being filtered.
	 * @return string
	 */
	public function remove_duplicate_loading_attribute( $image ) {
		if ( ! is_string( $image ) || false === strpos( $image, 'loopkit-card__image-media' ) ) {
			return $image;
		}

		$seen = false;

		return (string) preg_replace_callback(
			'/\sloading=(["\'])[A-Za-z]+\1/',
			function ( $found ) use ( &$seen ) {
				if ( $seen ) {
					return '';
				}

				$seen = true;

				return $found[0];
			},
			$image
		);
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage.
	 *
	 * LoopKit reads products and never touches orders, cart or checkout, so both
	 * declarations are unconditional.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function declare_hpos_compatibility() {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		FeaturesUtil::declare_compatibility( 'custom_order_tables', LOOPKIT_PLUGIN_FILE, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', LOOPKIT_PLUGIN_FILE, true );
	}

	/**
	 * Whether every dependency is present at a supported version.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_satisfied() {
		return ! $this->get_missing();
	}

	/**
	 * Detect every unmet dependency.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array{name: string, required: string, current: string}> Empty when satisfied.
	 */
	public function get_missing() {
		if ( null !== $this->missing ) {
			return $this->missing;
		}

		$this->missing = array();

		$dependencies = array(
			array(
				'name'     => 'WooCommerce',
				'constant' => 'WC_VERSION',
				'required' => LOOPKIT_MIN_WC,
			),
			array(
				'name'     => 'Elementor',
				'constant' => 'ELEMENTOR_VERSION',
				'required' => LOOPKIT_MIN_ELEMENTOR,
			),
		);

		foreach ( $dependencies as $dependency ) {
			$current = defined( $dependency['constant'] ) ? (string) constant( $dependency['constant'] ) : '';

			if ( '' !== $current && version_compare( $current, $dependency['required'], '>=' ) ) {
				continue;
			}

			$this->missing[] = array(
				'name'     => $dependency['name'],
				'required' => $dependency['required'],
				'current'  => $current,
			);
		}

		return $this->missing;
	}

	/**
	 * Describe every unmet dependency in the current locale.
	 *
	 * Only safe to call on or after `init`.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Human readable requirement descriptions.
	 */
	public function get_missing_messages() {
		$messages = array();

		foreach ( $this->get_missing() as $dependency ) {
			if ( '' === $dependency['current'] ) {
				$messages[] = sprintf(
					/* translators: 1: plugin name, 2: minimum supported version. */
					__( '%1$s %2$s or higher, installed and active.', 'loopkit-product-carousel' ),
					$dependency['name'],
					$dependency['required']
				);

				continue;
			}

			$messages[] = sprintf(
				/* translators: 1: name of the required software, 2: minimum supported version, 3: version currently in use. */
				__( '%1$s %2$s or higher (you are running %3$s).', 'loopkit-product-carousel' ),
				$dependency['name'],
				$dependency['required'],
				$dependency['current']
			);
		}

		return $messages;
	}

	/**
	 * Render one dismissible notice listing every unmet dependency.
	 *
	 * This is the plugin's only admin surface. It never appears when the
	 * requirements are met, and it is not an upsell.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$messages = $this->get_missing_messages();

		if ( empty( $messages ) ) {
			return;
		}

		$items = '';

		foreach ( $messages as $message ) {
			$items .= '<li>' . esc_html( $message ) . '</li>';
		}

		printf(
			'<div class="notice notice-error is-dismissible"><p><strong>%1$s</strong> %2$s</p><ul class="ul-disc">%3$s</ul></div>',
			esc_html__( 'LoopKit is inactive.', 'loopkit-product-carousel' ),
			esc_html__( 'It needs the following to run:', 'loopkit-product-carousel' ),
			wp_kses_post( $items )
		);
	}
}
