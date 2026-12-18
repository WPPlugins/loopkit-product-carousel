<?php
/**
 * SKU card element.
 *
 * @package LoopKit
 * @since   1.2.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's stock keeping unit.
 *
 * Wholesale, industrial and parts catalogues are shopped by code rather than by
 * name, so the SKU belongs on the card there. Products without one render
 * nothing rather than an empty line or a stray "SKU:" label.
 *
 * @since 1.2.0
 */
class Sku extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sku';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'SKU', 'loopkit-product-carousel' );
	}

	/**
	 * The SKU reads as product detail, so it sits in the content area.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_CONTENT;
	}

	/**
	 * Render the SKU for the frontend.
	 *
	 * @since 1.2.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$sku = (string) $product->get_sku();

		if ( '' === $sku ) {
			return '';
		}

		$text = $this->get_setting( 'show_sku_label', true )
			? sprintf(
				/* translators: %s: the product's SKU code. */
				__( 'SKU: %s', 'loopkit-product-carousel' ),
				$sku
			)
			: $sku;

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '">' . esc_html( $text ) . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * The label is sent as a formatted string rather than assembled in
	 * JavaScript, so a translation that reorders it still reads correctly in the
	 * canvas.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_template() {
		$labelled = wp_json_encode(
			/* translators: %s: the product's SKU code. */
			__( 'SKU: %s', 'loopkit-product-carousel' )
		);

		return '<# var loopkitShowSkuLabel = ( undefined === loopkitItem.settings.show_sku_label ) ? true : loopkitItem.settings.show_sku_label;'
			. ' if ( product.sku ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">'
			. '{{ loopkitShowSkuLabel ? ' . $labelled . '.replace( "%s", product.sku ) : product.sku }}'
			. '</div>'
			. '<# } #>';
	}

	/**
	 * The SKU for the Elementor canvas.
	 *
	 * @since 1.2.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{sku: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array( 'sku' => (string) $product->get_sku() );
	}
}
