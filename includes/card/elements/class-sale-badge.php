<?php
/**
 * Sale badge card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * A badge shown on products that are currently on sale.
 *
 * Renders either a word or the discount percentage. For variable products the
 * percentage is the largest discount across the variations, which is what a
 * shopper reads the badge as promising.
 *
 * @since 1.0.0
 */
class Sale_Badge extends Element {

	/**
	 * Permitted badge formats.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const FORMATS = array( 'text', 'percentage' );

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sale_badge';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Sale badge', 'loopkit-product-carousel' );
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
		if ( ! $product->is_on_sale() ) {
			return '';
		}

		$discount = self::get_discount_percentage( $product );
		$label    = $this->get_badge_label( $discount );

		if ( '' === $label ) {
			return '';
		}

		return '<span class="' . esc_attr( $this->get_element_classes() ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# if ( product.on_sale ) {'
			. ' var loopkitText = loopkitItem.settings.badge_text || ' . wp_json_encode( __( 'Sale', 'loopkit-product-carousel' ) ) . ';'
			. ' var loopkitLabel = ( "percentage" === loopkitItem.settings.badge_format && product.discount > 0 )'
			. ' ? "-" + product.discount + "%"'
			. ' : loopkitText; #>'
			. '<span class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">{{ loopkitLabel }}</span>'
			. '<# } #>';
	}

	/**
	 * The largest discount across a product and any variations, as a percentage.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return int Whole percent, or zero when it cannot be determined.
	 */
	public static function get_discount_percentage( \WC_Product $product ) {
		$prices = array();

		if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );

				if ( $variation instanceof \WC_Product ) {
					$prices[] = self::get_price_pair( $variation );
				}
			}
		} else {
			$prices[] = self::get_price_pair( $product );
		}

		$best = 0;

		foreach ( $prices as $pair ) {
			list( $regular, $sale ) = $pair;

			if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
				continue;
			}

			$best = max( $best, (int) round( ( ( $regular - $sale ) / $regular ) * 100 ) );
		}

		return $best;
	}

	/**
	 * A product's regular and sale price as floats.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array{0: float, 1: float}
	 */
	private static function get_price_pair( \WC_Product $product ) {
		return array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}

	/**
	 * The text to show on the badge.
	 *
	 * @since 1.0.0
	 *
	 * @param int $discount Discount percentage, or zero when unknown.
	 * @return string
	 */
	private function get_badge_label( $discount ) {
		$format = $this->get_enum_setting( 'badge_format', self::FORMATS, 'text' );

		if ( 'percentage' === $format && $discount > 0 ) {
			return sprintf(
				/* translators: %d: discount percentage. */
				__( '-%d%%', 'loopkit-product-carousel' ),
				$discount
			);
		}

		return $this->get_text_label();
	}

	/**
	 * The word shown when the badge is not displaying a percentage.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private function get_text_label() {
		$label = $this->get_setting( 'badge_text' );

		if ( is_string( $label ) && '' !== trim( $label ) ) {
			return $label;
		}

		return __( 'Sale', 'loopkit-product-carousel' );
	}

	/**
	 * The sale state for the Elementor canvas.
	 *
	 * The badge text is decided in the template rather than here, so switching
	 * between a word and a percentage needs no server round trip.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{on_sale: bool, discount: int}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array(
			'on_sale'  => (bool) $product->is_on_sale(),
			'discount' => self::get_discount_percentage( $product ),
		);
	}
}
