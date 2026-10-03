<?php
/**
 * Assembles card elements into a card.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card;

defined( 'ABSPATH' ) || exit;

/**
 * Walks a card's element stack and produces the card.
 *
 * Three outputs, one source of truth:
 *
 * - {@see Card_Renderer::render()} builds the frontend HTML from a `WC_Product`.
 * - {@see Card_Renderer::get_template()} builds the Backbone template that draws
 *   the same card in the Elementor canvas.
 * - {@see Card_Renderer::get_product_data()} builds the `product` object that
 *   template reads.
 *
 * The canvas template loops the element stack in JavaScript, so reordering
 * elements, hiding one, or changing a word limit redraws the card with no
 * server round trip. Only a change to the underlying product data — a different
 * query, or a different image size — needs a fresh payload.
 *
 * The Pro Loop Template Engine replaces this class with an Elementor
 * loop-template renderer behind the same three methods.
 *
 * @since 1.0.0
 */
class Card_Renderer {

	/**
	 * The Elementor repeater control that holds the element stack.
	 *
	 * The canvas template reads it straight off `settings`, so the card controls
	 * trait must use this exact name, with `element`, `zone` and `visible`
	 * fields on each row.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const STACK_CONTROL = 'loopkit_card_stack';

	/**
	 * The control that chooses between a preset and a hand-built card.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const LAYOUT_CONTROL = 'loopkit_card_layout';

	/**
	 * The control that names the preset.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const PRESET_CONTROL = 'loopkit_preset';

	/**
	 * The layout value that means "use the repeater".
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const LAYOUT_CUSTOM = 'custom';

	/**
	 * Element definitions and validation.
	 *
	 * @since 1.0.0
	 * @var   Card_Schema
	 */
	private $schema;

	/**
	 * Build the renderer.
	 *
	 * @since 1.0.0
	 *
	 * @param Card_Schema|null $schema Schema to use. A default one is built when omitted.
	 */
	public function __construct( ?Card_Schema $schema = null ) {
		$this->schema = $schema instanceof Card_Schema ? $schema : new Card_Schema();
	}

	/**
	 * The schema this renderer validates against.
	 *
	 * @since 1.0.0
	 *
	 * @return Card_Schema
	 */
	public function get_schema() {
		return $this->schema;
	}

	/**
	 * Render one product's card for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product to render.
	 * @param mixed       $stack   Raw element stack from Elementor settings or a preset.
	 * @param array       $context Optional. Where the card is rendered, for example
	 *                             `array( 'position' => 2 )`. Passed to every element.
	 * @return string Escaped HTML, or an empty string when the card would be empty.
	 */
	public function render( \WC_Product $product, $stack, array $context = array() ) {
		$zones = $this->schema->build_stack( $stack );
		$body  = '';

		foreach ( Card_Schema::ZONES as $zone ) {
			$inner = '';

			foreach ( $zones[ $zone ] as $element ) {
				$element->set_context( $context );
				$inner .= $element->render( $product );
			}

			if ( '' === $inner ) {
				continue;
			}

			$body .= '<div class="loopkit-card__zone loopkit-card__zone--' . esc_attr( $zone ) . '">' . $inner . '</div>';
		}

		if ( '' === $body ) {
			return '';
		}

		return '<div class="loopkit-card loopkit-card--type-' . esc_attr( $product->get_type() ) . '">' . $body . '</div>';
	}

	/**
	 * Describe one product for the Elementor canvas.
	 *
	 * Every registered element contributes, not just the visible ones, so toggling
	 * an element back on redraws instantly instead of waiting for a new payload.
	 *
	 * The resulting object is what {@see Element::get_template()} implementations
	 * read as `product`. Its keys are contributed by
	 * {@see Element::get_editor_data()}, plus `id` and `type` here.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product to describe.
	 * @param mixed       $stack   Raw element stack, used for per-element settings.
	 * @return array
	 */
	public function get_product_data( \WC_Product $product, $stack ) {
		$settings = array();

		foreach ( $this->schema->sanitize_stack( $stack ) as $entry ) {
			$settings[ $entry['element'] ] = $entry['settings'];
		}

		$data = array(
			'id'   => (int) $product->get_id(),
			'type' => $product->get_type(),
		);

		foreach ( $this->schema->get_element_map() as $name => $class_name ) {
			$element = new $class_name( isset( $settings[ $name ] ) ? $settings[ $name ] : array() );

			$data = array_merge( $data, $element->get_editor_data( $product ) );
		}

		return $data;
	}

	/**
	 * The Backbone template that draws a card in the Elementor canvas.
	 *
	 * Mirrors {@see Card_Renderer::render()}, including its zone order, its
	 * de-duplication of repeated elements and its omission of empty zones, so the
	 * canvas and the frontend cannot drift apart.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, array> $presets Preset name to element stack, so the
	 *                                      canvas can resolve a preset without
	 *                                      asking the server.
	 * @return string Underscore template.
	 */
	public function get_template( array $presets = array() ) {
		$zones_json    = wp_json_encode( Card_Schema::ZONES );
		$defaults_json = wp_json_encode( $this->get_default_zone_map() );

		$template  = '<# var loopkitZoneNames = ' . $zones_json . ';';
		$template .= ' var loopkitDefaultZones = ' . $defaults_json . ';';
		$template .= ' var loopkitDevices = ' . wp_json_encode( array_keys( Card_Schema::get_devices() ) ) . ';';
		// Asked of the editor first, because a preset saved during this session is
		// not in the map embedded when the editor loaded.
		$template .= ' var loopkitPresets = ( window.LoopKitPreview && window.LoopKitPreview.presets ) ? window.LoopKitPreview.presets() : ' . wp_json_encode( $presets ) . ';';
		$template .= ' var loopkitRaw = ( ' . wp_json_encode( self::LAYOUT_CUSTOM ) . ' === settings.' . self::LAYOUT_CONTROL . ' )';
		$template .= ' ? ( _.isArray( settings.' . self::STACK_CONTROL . ' ) ? settings.' . self::STACK_CONTROL . ' : [] )';
		$template .= ' : ( loopkitPresets[ settings.' . self::PRESET_CONTROL . ' ] || loopkitPresets[ ' . wp_json_encode( \LoopKit\Render\Preset_Library::DEFAULT_PRESET ) . ' ] || [] );';
		$template .= ' var loopkitSeen = {};';
		$template .= ' var loopkitItems = [];';
		$template .= ' _.each( loopkitRaw, function( loopkitRow ) {';
		$template .= ' if ( ! loopkitRow || ! _.has( loopkitDefaultZones, loopkitRow.element ) ) { return; }';
		$template .= ' if ( loopkitSeen[ loopkitRow.element ] ) { return; }';
		$template .= ' loopkitSeen[ loopkitRow.element ] = true;';
		$template .= ' if ( loopkitItems.length >= ' . (int) Card_Schema::MAX_STACK . ' ) { return; }';
		$template .= ' var loopkitVisible = ( undefined === loopkitRow.visible ) ? "yes" : loopkitRow.visible;';
		$template .= ' if ( ! loopkitVisible ) { return; }';
		$template .= ' var loopkitZone = ( -1 < loopkitZoneNames.indexOf( loopkitRow.zone ) ) ? loopkitRow.zone : loopkitDefaultZones[ loopkitRow.element ];';
		$template .= ' var loopkitHidden = "";';
		$template .= ' _.each( loopkitDevices, function( loopkitDevice ) { var loopkitHide = loopkitRow[ "hide_" + loopkitDevice ]; if ( "yes" === loopkitHide || true === loopkitHide ) { loopkitHidden += " elementor-hidden-" + loopkitDevice; } } );';
		$template .= ' loopkitItems.push( { element: loopkitRow.element, zone: loopkitZone, settings: loopkitRow, hidden: loopkitHidden } );';
		$template .= ' } ); #>';

		$body = '';

		foreach ( Card_Schema::ZONES as $zone ) {
			$body .= '<# var loopkitZoneItems = _.where( loopkitItems, { zone: ' . wp_json_encode( $zone ) . ' } ); #>';
			$body .= '<# if ( loopkitZoneItems.length ) { #>';
			$body .= '<div class="loopkit-card__zone loopkit-card__zone--' . esc_attr( $zone ) . '">';
			$body .= '<# _.each( loopkitZoneItems, function( loopkitItem ) { #>';

			foreach ( $this->schema->get_element_map() as $name => $class_name ) {
				$element = new $class_name();

				$body .= '<# if ( ' . wp_json_encode( $name ) . ' === loopkitItem.element ) { #>'
					. $element->get_template()
					. '<# } #>';
			}

			$body .= '<# } ); #>';
			$body .= '</div>';
			$body .= '<# } #>';
		}

		return $template
			. '<div class="loopkit-card loopkit-card--type-{{ product.type }}">'
			. $body
			. '</div>';
	}

	/**
	 * Every element's default zone, for the canvas template.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	private function get_default_zone_map() {
		$map = array();

		foreach ( $this->schema->get_element_map() as $name => $class_name ) {
			$element = new $class_name();

			$map[ $name ] = $element->get_default_zone();
		}

		return $map;
	}
}
