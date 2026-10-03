<?php
/**
 * Stock status card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * A badge describing the product's availability.
 *
 * Status is conveyed in words, not by colour alone, so it satisfies WCAG 1.4.1.
 * The colour classes are additional, never the only signal.
 *
 * @since 1.0.0
 */
class Stock_Badge extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'stock_badge';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Stock badge', 'loopkit-product-carousel' );
	}

	/**
	 * The badge sits over the image.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_IMAGE;
	}

	/**
	 * Render the badge for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$status = self::get_status( $product );

		if ( 'instock' === $status && ! $this->get_setting( 'show_in_stock', true ) ) {
			return '';
		}

		$label = $this->get_status_label( $status, self::get_remaining( $product ) );

		if ( '' === $label ) {
			return '';
		}

		$classes = array( 'loopkit-card__stock-badge--' . str_replace( '_', '-', $status ) );

		return '<span class="' . esc_attr( $this->get_element_classes( $classes ) ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# var loopkitShowInStock = ( undefined === loopkitItem.settings.show_in_stock ) ? true : loopkitItem.settings.show_in_stock;'
			. ' if ( product.stock_label && ( "instock" !== product.stock_status || loopkitShowInStock ) ) { #>'
			. '<span class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }} loopkit-card__stock-badge--{{ product.stock_status.replace( "_", "-" ) }}">'
			. '{{ product.stock_label }}'
			. '</span>'
			. '<# } #>';
	}

	/**
	 * The product's availability, reduced to three states.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string One of `instock`, `low_stock` or `outofstock`.
	 */
	public static function get_status( \WC_Product $product ) {
		if ( ! $product->is_in_stock() ) {
			return 'outofstock';
		}

		$remaining = self::get_remaining( $product );

		if ( null !== $remaining && $remaining <= self::get_low_stock_amount( $product ) ) {
			return 'low_stock';
		}

		return 'instock';
	}

	/**
	 * How many units remain, when the product manages stock.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return int|null Null when stock is not managed.
	 */
	public static function get_remaining( \WC_Product $product ) {
		if ( ! $product->managing_stock() ) {
			return null;
		}

		$quantity = $product->get_stock_quantity();

		return null === $quantity ? null : (int) $quantity;
	}

	/**
	 * The threshold below which stock counts as low.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return int
	 */
	private static function get_low_stock_amount( \WC_Product $product ) {
		if ( function_exists( 'wc_get_low_stock_amount' ) ) {
			return (int) wc_get_low_stock_amount( $product );
		}

		return 2;
	}

	/**
	 * The words shown for a status.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $status    One of `instock`, `low_stock` or `outofstock`.
	 * @param int|null $remaining Units remaining, when known.
	 * @return string
	 */
	private function get_status_label( $status, $remaining ) {
		if ( 'outofstock' === $status ) {
			return __( 'Out of stock', 'loopkit-product-carousel' );
		}

		if ( 'low_stock' === $status && null !== $remaining ) {
			return sprintf(
				/* translators: %d: number of units still available. */
				_n( 'Only %d left', 'Only %d left', $remaining, 'loopkit-product-carousel' ),
				$remaining
			);
		}

		return __( 'In stock', 'loopkit-product-carousel' );
	}

	/**
	 * The stock state for the Elementor canvas.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{stock_status: string, stock_label: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		$status = self::get_status( $product );

		return array(
			'stock_status' => $status,
			'stock_label'  => $this->get_status_label( $status, self::get_remaining( $product ) ),
		);
	}
}
