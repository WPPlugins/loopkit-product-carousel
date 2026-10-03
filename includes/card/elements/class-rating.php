<?php
/**
 * Rating card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's average star rating.
 *
 * Rendered through `wc_get_rating_html()`, which emits the stars alongside a
 * visually hidden "Rated 4.00 out of 5" sentence. Screen reader users get the
 * value in words; the stars are decoration on top of it.
 *
 * @since 1.0.0
 */
class Rating extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'rating';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Rating', 'loopkit-product-carousel' );
	}

	/**
	 * Render the rating for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$count = (int) $product->get_review_count();

		if ( 0 === $count && ! $this->get_setting( 'show_when_empty', false ) ) {
			return '';
		}

		$rating_html = self::get_rating_html( $product );

		if ( '' === $rating_html ) {
			return '';
		}

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '">' . wp_kses( $rating_html, self::allowed_html() ) . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# if ( product.rating_html && ( product.review_count > 0 || loopkitItem.settings.show_when_empty ) ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">{{{ product.rating_html }}}</div>'
			. '<# } #>';
	}

	/**
	 * Star rating markup for a product, rated or not.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public static function get_rating_html( \WC_Product $product ) {
		if ( ! function_exists( 'wc_get_rating_html' ) ) {
			return '';
		}

		$html = (string) wc_get_rating_html( (float) $product->get_average_rating(), (int) $product->get_review_count() );

		if ( '' !== $html ) {
			return $html;
		}

		// WooCommerce returns nothing at all for a product with no rating. That
		// would make "show with no reviews" a control that does nothing, and
		// leave cards at different heights in a row where some products have
		// been reviewed and some have not. An empty row of stars is the honest
		// answer: it says there is a rating scale and this product has no score
		// on it yet.
		return self::get_empty_rating_html();
	}

	/**
	 * A rating row for a product nobody has reviewed.
	 *
	 * Matches WooCommerce's own markup so one stylesheet covers both, and names
	 * itself accurately rather than claiming a rating of zero.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_empty_rating_html() {
		return '<div class="star-rating" role="img" aria-label="'
			. esc_attr__( 'No reviews yet', 'loopkit-product-carousel' )
			. '"><span style="width:0%"></span></div>';
	}

	/**
	 * The rendered rating markup and review count for the Elementor canvas.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{rating_html: string, review_count: int}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array(
			'rating_html'  => wp_kses( self::get_rating_html( $product ), self::allowed_html() ),
			'review_count' => (int) $product->get_review_count(),
		);
	}
}
