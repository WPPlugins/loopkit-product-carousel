<?php
/**
 * Add to cart card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's add to cart control.
 *
 * Built from WooCommerce's own per-type URL and label, so a simple product adds
 * to the cart, a variable product goes to its page to choose options, an
 * external product goes to its destination and a grouped product opens its
 * table. The AJAX classes are applied only when the product genuinely supports
 * them, which is what lets WooCommerce's own script take over.
 *
 * The accessible name always includes the product name, so a screen reader user
 * hearing a list of buttons is never told "Add to cart" eight times.
 *
 * @since 1.0.0
 */
class Add_To_Cart extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'add_to_cart';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Add to cart', 'loopkit-product-carousel' );
	}

	/**
	 * Render the button for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$data = self::get_button_data( $product );

		if ( '' === $data['url'] || '' === $data['text'] ) {
			return '';
		}

		$attributes = array(
			'href'             => esc_url( $data['url'] ),
			'class'            => esc_attr( $this->get_element_classes( $data['classes'] ) ),
			'rel'              => 'nofollow',
			'aria-label'       => esc_attr( $data['label'] ),
			'data-product_id'  => esc_attr( (string) $data['id'] ),
			'data-product_sku' => esc_attr( $data['sku'] ),
			'data-quantity'    => esc_attr( (string) $data['quantity'] ),
		);

		$markup = '';

		foreach ( $attributes as $name => $value ) {
			$markup .= ' ' . $name . '="' . $value . '"';
		}

		return '<a' . $markup . '>' . esc_html( $data['text'] ) . '</a>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# if ( product.add_to_cart && product.add_to_cart.url ) { #>'
			. '<a href="{{ product.add_to_cart.url }}"'
			. ' class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }} {{ product.add_to_cart.classes }}"'
			. ' rel="nofollow"'
			. ' aria-label="{{ product.add_to_cart.label }}"'
			. ' data-product_id="{{ product.add_to_cart.id }}"'
			. ' data-product_sku="{{ product.add_to_cart.sku }}"'
			. ' data-quantity="{{ product.add_to_cart.quantity }}">'
			. '{{ product.add_to_cart.text }}'
			. '</a>'
			. '<# } #>';
	}

	/**
	 * Everything needed to render the button, for both PHP and the canvas.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return array{url: string, text: string, label: string, classes: string[], id: int, sku: string, quantity: int}
	 */
	public static function get_button_data( \WC_Product $product ) {
		$classes = array( 'button', 'product_type_' . $product->get_type() );

		if ( $product->is_purchasable() && $product->is_in_stock() ) {
			$classes[] = 'add_to_cart_button';

			if ( $product->supports( 'ajax_add_to_cart' ) ) {
				$classes[] = 'ajax_add_to_cart';
			}
		}

		return array(
			'url'      => (string) $product->add_to_cart_url(),
			'text'     => (string) $product->add_to_cart_text(),
			'label'    => self::get_accessible_label( $product ),
			'classes'  => $classes,
			'id'       => (int) $product->get_id(),
			'sku'      => (string) $product->get_sku(),
			'quantity' => 1,
		);
	}

	/**
	 * The button's accessible name, including the product name.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	private static function get_accessible_label( \WC_Product $product ) {
		if ( method_exists( $product, 'add_to_cart_description' ) ) {
			$description = wp_strip_all_tags( (string) $product->add_to_cart_description() );

			if ( '' !== $description ) {
				return $description;
			}
		}

		return sprintf(
			/* translators: 1: add to cart label, 2: product name. */
			__( '%1$s: %2$s', 'loopkit-product-carousel' ),
			$product->add_to_cart_text(),
			$product->get_name()
		);
	}

	/**
	 * The button data for the Elementor canvas.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{add_to_cart: array}
	 */
	public function get_editor_data( \WC_Product $product ) {
		$data = self::get_button_data( $product );

		$data['classes'] = implode( ' ', $data['classes'] );

		return array( 'add_to_cart' => $data );
	}
}
