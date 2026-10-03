<?php
/**
 * Built-in card presets.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Render;

use LoopKit\Card\Card_Schema;

defined( 'ABSPATH' ) || exit;

/**
 * The starter presets.
 *
 * A preset is a saved element arrangement and nothing more — the same element
 * stack the Card Builder produces, written down. It is deliberately not a
 * separate template: presets and custom cards run through one renderer, so a
 * preset can never gain a capability the Card Builder lacks, and switching
 * between them cannot change how anything is drawn.
 *
 * Because they are plain data, the editor resolves them in the browser, which is
 * what lets a preset change redraw the canvas with no server round trip.
 *
 * That is also why a preset cannot be a PHP template a theme swaps in. A
 * template would only exist on the server, so the Elementor canvas could not
 * draw it, and the preview would stop matching the page — the one thing this
 * plugin refuses to allow. Themes and plugins extend presets through the
 * `loopkit_preset_templates` filter instead, which yields data both sides can
 * render. Use {@see Preset_Library::row()} to build the rows.
 *
 * @since 1.0.0
 */
class Preset_Library {

	/**
	 * The preset used when none is chosen.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const DEFAULT_PRESET = 'classic';

	/**
	 * Cached preset definitions.
	 *
	 * @since 1.0.0
	 * @var   array<string, array>|null
	 */
	private $presets = null;

	/**
	 * Every available preset.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array{label: string, stack: array}>
	 */
	public function get_presets() {
		if ( null !== $this->presets ) {
			return $this->presets;
		}

		$presets = array(
			'classic'   => array(
				'label' => esc_html__( 'Classic', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'sale_badge', Card_Schema::ZONE_IMAGE ),
					self::row( 'title' ),
					self::row( 'rating' ),
					self::row( 'price' ),
					self::row( 'add_to_cart' ),
				),
			),
			'minimal'   => array(
				'label' => esc_html__( 'Minimal', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'title' ),
					self::row( 'price' ),
				),
			),
			'overlay'   => array(
				'label' => esc_html__( 'Overlay', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'sale_badge', Card_Schema::ZONE_IMAGE ),
					self::row( 'title' ),
					self::row( 'price' ),
					self::row( 'add_to_cart', Card_Schema::ZONE_HOVER ),
				),
			),
			'compact'   => array(
				'label' => esc_html__( 'Compact', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'title', Card_Schema::ZONE_CONTENT, array( 'word_limit' => 4 ) ),
					self::row( 'price' ),
				),
			),
			'editorial' => array(
				'label' => esc_html__( 'Editorial', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'title', Card_Schema::ZONE_CONTENT, array( 'tag' => 'h2' ) ),
					self::row( 'short_description', Card_Schema::ZONE_CONTENT, array( 'word_limit' => 18 ) ),
					self::row( 'price' ),
				),
			),
			'promo'     => array(
				'label' => esc_html__( 'Promo', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'sale_badge', Card_Schema::ZONE_IMAGE, array( 'badge_format' => 'percentage' ) ),
					self::row( 'stock_badge', Card_Schema::ZONE_IMAGE, array( 'show_in_stock' => '' ) ),
					self::row( 'title' ),
					self::row( 'price' ),
					self::row( 'add_to_cart' ),
				),
			),
			'reviewed'  => array(
				'label' => esc_html__( 'Reviewed', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE ),
					self::row( 'rating', Card_Schema::ZONE_CONTENT, array( 'show_when_empty' => 'yes' ) ),
					self::row( 'title' ),
					self::row( 'price' ),
					self::row( 'add_to_cart' ),
				),
			),
			'showcase'  => array(
				'label' => esc_html__( 'Showcase', 'loopkit-product-carousel' ),
				'stack' => array(
					self::row( 'image', Card_Schema::ZONE_IMAGE, array( 'hover_flip' => 'yes' ) ),
					self::row( 'title' ),
					self::row( 'price' ),
					self::row( 'short_description', Card_Schema::ZONE_HOVER, array( 'word_limit' => 12 ) ),
					self::row( 'add_to_cart', Card_Schema::ZONE_HOVER ),
				),
			),
		);

		/**
		 * Filters the card presets available in the panel.
		 *
		 * A registered preset is an array with a `label` and a `stack`, where the
		 * stack is the same shape the Card Builder repeater produces. Anything
		 * malformed is discarded rather than trusted, and every stack is validated
		 * through {@see Card_Schema::sanitize_stack()} before it renders.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, array> $presets Preset name to definition.
		 */
		$presets = (array) apply_filters( 'loopkit_preset_templates', $presets );

		$this->presets = array();

		foreach ( $presets as $name => $preset ) {
			$name = sanitize_key( $name );

			if ( '' === $name || ! is_array( $preset ) || empty( $preset['stack'] ) || ! is_array( $preset['stack'] ) ) {
				continue;
			}

			$this->presets[ $name ] = array(
				'label' => isset( $preset['label'] ) ? sanitize_text_field( (string) $preset['label'] ) : $name,
				'stack' => $preset['stack'],
			);
		}

		return $this->presets;
	}

	/**
	 * The element stack a preset describes.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Preset name.
	 * @return array Stack rows, or the default preset's rows when the name is unknown.
	 */
	public function get_stack( $name ) {
		$presets = $this->get_presets();
		$name    = sanitize_key( (string) $name );

		if ( isset( $presets[ $name ] ) ) {
			return $presets[ $name ]['stack'];
		}

		if ( isset( $presets[ self::DEFAULT_PRESET ] ) ) {
			return $presets[ self::DEFAULT_PRESET ]['stack'];
		}

		return array();
	}

	/**
	 * Every preset's stack, keyed by name, for the canvas to resolve locally.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array>
	 */
	public function get_stack_map() {
		$map = array();

		foreach ( $this->get_presets() as $name => $preset ) {
			$map[ $name ] = $preset['stack'];
		}

		return $map;
	}

	/**
	 * Preset names mapped to translated labels, for use in Elementor controls.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function get_options() {
		$options = array();

		foreach ( $this->get_presets() as $name => $preset ) {
			$options[ $name ] = $preset['label'];
		}

		return $options;
	}

	/**
	 * Whether a name refers to a registered preset.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Preset name.
	 * @return bool
	 */
	public function exists( $name ) {
		$presets = $this->get_presets();

		return isset( $presets[ sanitize_key( (string) $name ) ] );
	}

	/**
	 * Build one row of a preset's element stack.
	 *
	 * Public because it is the supported way to register a preset from a theme
	 * or another plugin:
	 *
	 *     add_filter( 'loopkit_preset_templates', function ( $presets ) {
	 *         $presets['house_style'] = array(
	 *             'label' => __( 'House style', 'my-theme' ),
	 *             'stack' => array(
	 *                 Preset_Library::row( 'image', Card_Schema::ZONE_IMAGE ),
	 *                 Preset_Library::row( 'title', Card_Schema::ZONE_CONTENT, array( 'tag' => 'h2' ) ),
	 *                 Preset_Library::row( 'price' ),
	 *             ),
	 *         );
	 *
	 *         return $presets;
	 *     } );
	 *
	 * Element and zone names are validated when the card is built, so an unknown
	 * one is dropped rather than trusted. Per-element settings use the same key
	 * names the Card Builder repeater uses.
	 *
	 * @since 1.0.0
	 *
	 * @param string $element  Element name, from {@see Card_Schema::get_element_names()}.
	 * @param string $zone     Zone name, from {@see Card_Schema::ZONES}.
	 * @param array  $settings Per-element settings.
	 * @return array A stack row.
	 */
	public static function row( $element, $zone = Card_Schema::ZONE_CONTENT, array $settings = array() ) {
		return array_merge(
			array(
				'element' => $element,
				'zone'    => $zone,
				'visible' => 'yes',
			),
			$settings
		);
	}
}
