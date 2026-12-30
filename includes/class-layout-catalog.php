<?php
/**
 * The carousel layouts LoopKit can draw, free and Pro.
 *
 * @package LoopKit
 */

namespace LoopKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names every layout, and says which engine draws it.
 *
 * This class is deliberately NOT suffixed `__premium_only`. The free build
 * needs the Pro labels so the panel can offer them as locked options, exactly
 * as it does for presets — a buyer should be able to see what Pro adds without
 * the free build containing any of it.
 *
 * A layout is a pair: a name the panel offers, and the engine that draws it.
 * Keeping the two apart is what lets several layouts share one engine — the
 * vertical and coverflow layouts planned for Pro are both Swiper with
 * different options, while the ticker is its own engine entirely.
 *
 * @since 1.5.0
 */
class Layout_Catalog {

	/**
	 * The widget control that chooses a layout.
	 *
	 * @since 1.5.0
	 * @var string
	 */
	const CONTROL = 'loopkit_layout';

	/**
	 * The layout every build can draw.
	 *
	 * @since 1.5.0
	 * @var string
	 */
	const DEFAULT_LAYOUT = 'slider';

	/**
	 * The engine the default layout uses.
	 *
	 * @since 1.5.0
	 * @var string
	 */
	const DEFAULT_ENGINE = 'swiper';

	/**
	 * Layouts the free build draws.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, array<string, string>> Name => definition.
	 */
	public static function get_free_layouts() {
		return array(
			self::DEFAULT_LAYOUT => array(
				'label'  => esc_html__( 'Slider', 'loopkit-product-carousel' ),
				'engine' => self::DEFAULT_ENGINE,
			),
		);
	}

	/**
	 * Pro layout names and their labels.
	 *
	 * The free build renders these as locked options. Keep it in step with
	 * includes/pro/layouts__premium_only.php: a name here that Pro does not
	 * register is an option that silently falls back to Slider, and a name Pro
	 * registers that is missing here is a layout the free panel never mentions.
	 * tests/test-layout-catalog.php holds both ends to each other.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, string> Name => label.
	 */
	public static function get_pro_layout_labels() {
		return array(
			'ticker'     => esc_html__( 'Ticker', 'loopkit-product-carousel' ),
			'vertical'   => esc_html__( 'Vertical', 'loopkit-product-carousel' ),
			'coverflow'  => esc_html__( 'Coverflow', 'loopkit-product-carousel' ),
			'multi_row'  => esc_html__( 'Multi-row', 'loopkit-product-carousel' ),
			'thumbnails' => esc_html__( 'Thumbnails', 'loopkit-product-carousel' ),
		);
	}

	/**
	 * Every layout available in this build.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, array<string, string>> Name => definition.
	 */
	public static function get_layouts() {
		/**
		 * Register a carousel layout.
		 *
		 * Each entry is keyed by name and holds a `label` and the `engine`
		 * that draws it. An engine needs a matching factory registered in JS
		 * through `window.LoopKit.register()`.
		 *
		 * @since 1.5.0
		 *
		 * @param array<string, array<string, string>> $layouts Name => definition.
		 */
		$layouts = apply_filters( 'loopkit_layouts', self::get_free_layouts() );

		return is_array( $layouts ) ? $layouts : self::get_free_layouts();
	}

	/**
	 * Options for the Layout select, with Pro names tagged when locked.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, string> Name => label.
	 */
	public static function get_options() {
		$options = array();

		foreach ( self::get_layouts() as $name => $layout ) {
			$options[ $name ] = isset( $layout['label'] ) ? $layout['label'] : $name;
		}

		if ( Pro_Catalog::is_active() ) {
			return $options;
		}

		foreach ( self::get_pro_layout_labels() as $name => $label ) {
			if ( isset( $options[ $name ] ) ) {
				continue;
			}

			/* translators: %s: layout name. */
			$options[ $name ] = sprintf( esc_html__( '%s (Pro)', 'loopkit-product-carousel' ), $label );
		}

		return $options;
	}

	/**
	 * The layout a setting asks for, or the default when it is not available.
	 *
	 * Never trust the stored value: a page saved with a Pro layout keeps that
	 * value after a licence lapses, and the only safe thing to do is draw the
	 * default rather than refuse to draw. The stored setting is left alone so
	 * re-licensing restores the layout without the page being edited.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $name Requested layout name.
	 * @return string A layout this build can draw.
	 */
	public static function resolve( $name ) {
		$name    = is_string( $name ) ? sanitize_key( $name ) : '';
		$layouts = self::get_layouts();

		return isset( $layouts[ $name ] ) ? $name : self::DEFAULT_LAYOUT;
	}

	/**
	 * The Swiper options a layout adds, and the modules it needs.
	 *
	 * Several layouts share the `swiper` engine and differ only in how Swiper
	 * is configured — vertical, multi-row and coverflow are all the same
	 * engine. Keeping the difference as data means those layouts need no new
	 * JavaScript at all, and the ones that do need a Swiper module name it
	 * here so the engine can fetch just that module rather than bundling every
	 * module into every page.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $name Requested layout name.
	 * @return array{options: array, modules: array, columns: string} Overrides, module names, column mode.
	 */
	public static function settings_for( $name ) {
		$layouts = self::get_layouts();
		$name    = self::resolve( $name );
		$layout  = isset( $layouts[ $name ] ) ? $layouts[ $name ] : array();

		return array(
			'options' => ( isset( $layout['options'] ) && is_array( $layout['options'] ) ) ? $layout['options'] : array(),
			'modules' => ( isset( $layout['modules'] ) && is_array( $layout['modules'] ) ) ? array_values( array_filter( array_map( 'sanitize_key', $layout['modules'] ) ) ) : array(),
			// How the layout wants its columns: 'numeric' when it measures
			// slides itself and cannot use the stylesheet's sizing. Anything
			// else, including nothing, leaves columns to CSS.
			'columns' => isset( $layout['columns'] ) ? (string) $layout['columns'] : '',
		);
	}

	/**
	 * The engine that draws a layout.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $name Requested layout name.
	 * @return string Engine name.
	 */
	public static function engine_for( $name ) {
		$layouts = self::get_layouts();
		$name    = self::resolve( $name );

		if ( empty( $layouts[ $name ]['engine'] ) ) {
			return self::DEFAULT_ENGINE;
		}

		return (string) $layouts[ $name ]['engine'];
	}
}
