<?php
/**
 * Price card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's price.
 *
 * Always rendered through `get_price_html()`, never by formatting a raw number.
 * That is what keeps price ranges, sale strikethroughs, tax suffixes and
 * multi-currency plugins working.
 *
 * @since 1.0.0
 */
class Price extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'price';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Price', 'loopkit-product-carousel' );
	}

	/**
	 * Render the price for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$price_html = $product->get_price_html();

		if ( '' === $price_html ) {
			return '';
		}

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '">' . wp_kses( $price_html, self::allowed_html() ) . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# if ( product.price_html ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">{{{ product.price_html }}}</div>'
			. '<# } #>';
	}

	/**
	 * The rendered price markup for the Elementor canvas.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{price_html: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array( 'price_html' => wp_kses( $product->get_price_html(), self::allowed_html() ) );
	}
}
