<?php
/**
 * Base class for card elements.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card;

defined( 'ABSPATH' ) || exit;

/**
 * One piece of a product card.
 *
 * Every element renders twice from the same class: {@see Element::render()}
 * produces the frontend HTML from a `WC_Product`, and
 * {@see Element::get_template()} produces the equivalent Backbone template for
 * the Elementor canvas. Keeping both in one file is deliberate — the editor
 * preview must be pixel-identical to the frontend, and a divergence is far
 * easier to spot in a diff than across two directories.
 *
 * The canvas template reads a `product` object whose shape is documented on
 * {@see Card_Renderer::get_product_data()}. Neither method ever echoes.
 *
 * @since 1.0.0
 */
abstract class Element {

	/**
	 * Per-element settings, already sanitised by {@see Card_Schema::sanitize_stack()}.
	 *
	 * @since 1.0.0
	 * @var   array
	 */
	protected $settings = array();

	/**
	 * Build the element.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Per-element settings.
	 */
	public function __construct( array $settings = array() ) {
		$this->settings = $settings;
	}

	/**
	 * Facts about where this card is being rendered, such as its slide position.
	 *
	 * Kept apart from {@see Element::$settings} on purpose: settings come from the
	 * user and are sanitised against the schema, while context comes from the
	 * renderer and can never be set, or overwritten, from the Elementor panel.
	 *
	 * @since 1.0.0
	 * @var   array
	 */
	protected $context = array();

	/**
	 * Tell the element where the card it belongs to is being rendered.
	 *
	 * @since 1.0.0
	 *
	 * @param array $context Render context, for example `array( 'position' => 2 )`.
	 * @return void
	 */
	public function set_context( array $context ) {
		$this->context = $context;
	}

	/**
	 * Read one value from the render context.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key      Context key.
	 * @param mixed  $fallback Value to return when the key is absent.
	 * @return mixed
	 */
	protected function get_context( $key, $fallback = null ) {
		return array_key_exists( $key, $this->context ) ? $this->context[ $key ] : $fallback;
	}

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * The element's translated label, for the Elementor panel.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Render the element for the frontend.
	 *
	 * Implementations escape their own output and return an empty string when
	 * the element has nothing to show for this product.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string Escaped HTML, or an empty string.
	 */
	abstract public function render( \WC_Product $product );

	/**
	 * The Backbone template equivalent of {@see Element::render()}.
	 *
	 * Two variables are in scope, both supplied by
	 * {@see Card_Renderer::get_template()}:
	 *
	 * - `product`, the object described by {@see Element::get_editor_data()}.
	 * - `loopkitItem`, the stack entry being drawn, whose `settings` property is
	 *   the repeater row. Read per-element settings from `loopkitItem.settings`
	 *   using the same key names {@see Element::get_setting()} reads on the PHP
	 *   side, so the two can never drift apart.
	 *
	 * @since 1.0.0
	 *
	 * @return string Underscore template fragment.
	 */
	abstract public function get_template();

	/**
	 * The zone this element sits in unless a card says otherwise.
	 *
	 * @since 1.0.0
	 *
	 * @return string One of {@see Card_Schema::ZONES}.
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_CONTENT;
	}

	/**
	 * The element's own BEM block class.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_base_class() {
		return 'loopkit-card__' . str_replace( '_', '-', $this->get_name() );
	}

	/**
	 * The full class attribute value for the element's root node.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $extra Additional classes.
	 * @return string Space separated, unescaped.
	 */
	public function get_element_classes( array $extra = array() ) {
		$classes = array_merge( array( 'loopkit-card__element', $this->get_base_class() ), $this->get_hidden_classes(), $extra );

		return implode( ' ', array_unique( array_filter( $classes ) ) );
	}

	/**
	 * Elementor's per-device hiding classes, from the row's "Hide on" switches.
	 *
	 * Canvas templates cannot read settings here, so they print
	 * `{{ loopkitItem.hidden }}`, which {@see Card_Renderer::get_template()} builds
	 * from the same switches.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	protected function get_hidden_classes() {
		$classes = array();

		foreach ( array_keys( Card_Schema::get_devices() ) as $device ) {
			$value = $this->get_setting( 'hide_' . $device );

			if ( true === $value || 'yes' === $value ) {
				$classes[] = 'elementor-hidden-' . $device;
			}
		}

		return $classes;
	}

	/**
	 * Read one of the element's settings.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key      Setting name.
	 * @param mixed  $fallback Value to return when the setting is absent.
	 * @return mixed
	 */
	protected function get_setting( $key, $fallback = null ) {
		return array_key_exists( $key, $this->settings ) ? $this->settings[ $key ] : $fallback;
	}

	/**
	 * Read one of the element's settings, constrained to a whitelist.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $key      Setting name.
	 * @param string[] $allowed  Permitted values.
	 * @param string   $fallback Value to return when the setting is absent or not permitted.
	 * @return string
	 */
	protected function get_enum_setting( $key, array $allowed, $fallback ) {
		$value = $this->get_setting( $key );

		if ( is_string( $value ) && in_array( $value, $allowed, true ) ) {
			return $value;
		}

		return $fallback;
	}

	/**
	 * Read one of the element's settings as a clamped integer.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key      Setting name.
	 * @param int    $fallback Value to return when the setting is absent.
	 * @param int    $min      Lowest permitted value.
	 * @param int    $max      Highest permitted value.
	 * @return int
	 */
	protected function get_int_setting( $key, $fallback, $min, $max ) {
		$value = $this->get_setting( $key );

		if ( ! is_scalar( $value ) || '' === $value ) {
			return $fallback;
		}

		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * The data this element needs in the Elementor canvas.
	 *
	 * Merged into the `product` object that {@see Element::get_template()} reads.
	 * Elements contribute raw values wherever a control can transform them, so a
	 * word limit or a badge format changes the canvas instantly rather than
	 * waiting on the server. Values that no control can change are contributed
	 * as finished markup, which makes the canvas identical to the frontend by
	 * construction.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array
	 */
	public function get_editor_data( \WC_Product $product ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Part of the extension point's signature. Elements that contribute data use it; the default contributes none.
		return array();
	}


	/**
	 * The HTML a card element is allowed to output.
	 *
	 * `wp_kses_post()` is too narrow here: it drops `bdi`, which WooCommerce
	 * wraps every price in for correct direction in RTL, and the ARIA and
	 * `inert` attributes the accessibility rules depend on. This starts from the
	 * post allowlist and adds exactly what a card needs.
	 *
	 * @since 1.0.0
	 *
	 * @return array Allowlist in `wp_kses()` format.
	 */
	public static function allowed_html() {
		$shared = array(
			'class'     => true,
			'id'        => true,
			'style'     => true,
			'title'     => true,
			'role'      => true,
			'tabindex'  => true,
			'hidden'    => true,
			'inert'     => true,
			'aria-*'    => true,
			'data-*'    => true,
			'itemprop'  => true,
			'itemtype'  => true,
			'itemscope' => true,
		);

		$allowed = wp_kses_allowed_html( 'post' );

		foreach ( $allowed as $tag => $attributes ) {
			$allowed[ $tag ] = array_merge( is_array( $attributes ) ? $attributes : array(), $shared );
		}

		$allowed['bdi'] = $shared;

		$allowed['img'] = array_merge(
			isset( $allowed['img'] ) ? $allowed['img'] : array(),
			array(
				'src'      => true,
				'srcset'   => true,
				'sizes'    => true,
				'alt'      => true,
				'width'    => true,
				'height'   => true,
				'loading'  => true,
				'decoding' => true,
			)
		);

		$allowed['button'] = array_merge(
			$shared,
			array(
				'type'     => true,
				'name'     => true,
				'value'    => true,
				'disabled' => true,
			)
		);

		return $allowed;
	}
}
