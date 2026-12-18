<?php
/**
 * Stock bar card element.
 *
 * @package LoopKit
 * @since   1.3.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * How much of a product's stock has gone, as a bar and a count.
 *
 * The bar fills as units sell, which is the convention shoppers already read on
 * a product page. The share it shows is `sales / ( sales + remaining )`: an
 * approximation of the original stock, because a restock raises the remainder
 * without lowering lifetime sales. It is the only figure WooCommerce keeps
 * without a stock ledger, and it is close enough for the one thing the bar is
 * for — showing that something is running out. The exact number beside it is
 * never approximate.
 *
 * Renders nothing when the product does not manage stock. A bar with no
 * quantity behind it would be decoration pretending to be data.
 *
 * @since 1.3.0
 */
class Stock_Bar extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'stock_bar';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Stock bar', 'loopkit-product-carousel' );
	}

	/**
	 * Stock urgency belongs with the price and the button.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_CONTENT;
	}

	/**
	 * The units sold, remaining, and the sold share as a percentage.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return array{remaining: int, sold: int, percent: int}|null Null when stock is not managed.
	 */
	public static function get_levels( \WC_Product $product ) {
		$remaining = Stock_Badge::get_remaining( $product );

		if ( null === $remaining ) {
			return null;
		}

		// A backordered product reports a negative quantity. Nothing is left to
		// show a bar for, so treat it as empty rather than drawing a bar
		// backwards.
		$remaining = max( 0, $remaining );
		$sold      = max( 0, (int) $product->get_total_sales() );
		$total     = $sold + $remaining;

		return array(
			'remaining' => $remaining,
			'sold'      => $sold,
			'percent'   => $total > 0 ? (int) round( $sold / $total * 100 ) : 0,
		);
	}

	/**
	 * Whether the bar should appear for this product.
	 *
	 * @since 1.3.0
	 *
	 * @param array{remaining: int, sold: int, percent: int} $levels Levels from {@see self::get_levels()}.
	 * @return bool
	 */
	private function is_visible_at( array $levels ) {
		$threshold = $this->get_int_setting( 'stock_bar_threshold', 0, 0, 999 );

		return 0 === $threshold || $levels['remaining'] <= $threshold;
	}

	/**
	 * The words shown beside the bar.
	 *
	 * @since 1.3.0
	 *
	 * @param int $remaining Units still available.
	 * @return string
	 */
	private function get_text( $remaining ) {
		return sprintf(
			/* translators: %s: number of units still available. */
			_n( '%s left', '%s left', $remaining, 'loopkit-product-carousel' ),
			number_format_i18n( $remaining )
		);
	}

	/**
	 * Render the stock bar for the frontend.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$levels = self::get_levels( $product );

		if ( null === $levels || ! $this->is_visible_at( $levels ) ) {
			return '';
		}

		// The percentage is per-product data, so it rides on the element as a
		// custom property rather than a per-instance <style> block.
		$markup = '<div class="' . esc_attr( $this->get_element_classes() ) . '"'
			. ' style="--loopkit-stock-percent:' . esc_attr( (string) $levels['percent'] ) . '%">'
			. '<span class="loopkit-card__stock-bar-track" aria-hidden="true">'
			. '<span class="loopkit-card__stock-bar-fill"></span>'
			. '</span>';

		if ( $this->get_setting( 'show_stock_bar_text', true ) ) {
			$markup .= '<span class="loopkit-card__stock-bar-text">'
				. esc_html( $this->get_text( $levels['remaining'] ) )
				. '</span>';
		}

		return $markup . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * The sentence is sent formatted rather than assembled in JavaScript, so a
	 * translation that reorders it still reads correctly in the canvas.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_template() {
		/* translators: %s: number of units still available. */
		$singular = wp_json_encode( _n( '%s left', '%s left', 1, 'loopkit-product-carousel' ) );
		/* translators: %s: number of units still available. */
		$plural = wp_json_encode( _n( '%s left', '%s left', 2, 'loopkit-product-carousel' ) );

		return '<# var loopkitStock = product.stock_levels || null;'
			. ' var loopkitStockThreshold = parseInt( loopkitItem.settings.stock_bar_threshold, 10 ) || 0;'
			. ' var loopkitStockText = ( undefined === loopkitItem.settings.show_stock_bar_text ) ? true : loopkitItem.settings.show_stock_bar_text;'
			. ' if ( loopkitStock && ( 0 === loopkitStockThreshold || loopkitStock.remaining <= loopkitStockThreshold ) ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}"'
			. ' style="--loopkit-stock-percent:{{ loopkitStock.percent }}%">'
			. '<span class="loopkit-card__stock-bar-track" aria-hidden="true">'
			. '<span class="loopkit-card__stock-bar-fill"></span>'
			. '</span>'
			. '<# if ( loopkitStockText ) { #>'
			. '<span class="loopkit-card__stock-bar-text">'
			. '{{ ( 1 === loopkitStock.remaining ? ' . $singular . ' : ' . $plural . ' ).replace( "%s", loopkitStock.remaining ) }}'
			. '</span>'
			. '<# } #>'
			. '</div>'
			. '<# } #>';
	}

	/**
	 * The stock levels for the Elementor canvas.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{stock_levels: array|null}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array( 'stock_levels' => self::get_levels( $product ) );
	}
}
