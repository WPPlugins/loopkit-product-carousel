<?php
/**
 * Sale countdown card element.
 *
 * @package LoopKit
 * @since   1.3.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * How long a scheduled sale has left to run.
 *
 * Three decisions shape this element:
 *
 * The server renders the end *date*, not a countdown. A countdown rendered in
 * PHP is wrong the moment the page is cached, and these pages are cached. The
 * date is true whenever it is read; JavaScript replaces it with ticking digits
 * once it can keep them honest.
 *
 * The digits never reach a screen reader. A value that changes every second
 * inside a live region is a stream of interruptions, so the visible digits
 * carry `aria-hidden` and a hidden `<time>` states the end date once. This is
 * the same reasoning the carousel applies to `aria-live` while autoplay runs.
 *
 * The timestamp handed to JavaScript is UTC. WooCommerce stores sale dates in
 * site time, and anything but a UTC timestamp puts the clock out by the site's
 * offset for every visitor.
 *
 * Renders nothing unless the product is on sale with a scheduled end.
 *
 * @since 1.3.0
 */
class Sale_Countdown extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sale_countdown';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Sale countdown', 'loopkit-product-carousel' );
	}

	/**
	 * Urgency sits with the price, in the content area.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_CONTENT;
	}

	/**
	 * When the product's sale ends.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return int|null Unix timestamp in UTC, or null when no sale end is scheduled.
	 */
	public static function get_end_timestamp( \WC_Product $product ) {
		if ( ! $product->is_on_sale() ) {
			return null;
		}

		$ends = $product->get_date_on_sale_to();

		if ( ! $ends instanceof \WC_DateTime ) {
			return null;
		}

		$timestamp = (int) $ends->getTimestamp();

		// A sale that has already ended is not a countdown. WooCommerce clears
		// expired sales on a schedule, so a product can sit in this state for
		// as long as an hour.
		return $timestamp > time() ? $timestamp : null;
	}

	/**
	 * The sentence shown before JavaScript takes over, and to screen readers.
	 *
	 * @since 1.3.0
	 *
	 * @param int $timestamp Sale end, as a UTC timestamp.
	 * @return string
	 */
	private function get_end_text( $timestamp ) {
		return sprintf(
			/* translators: %s: the date a sale ends, in the site's date format. */
			__( 'Sale ends %s', 'loopkit-product-carousel' ),
			wp_date( (string) get_option( 'date_format' ), $timestamp )
		);
	}

	/**
	 * Short unit labels and the ended sentence, for the ticking display.
	 *
	 * These ride on the element rather than through wp_localize_script. A page
	 * with no countdown then carries nothing at all, and the script needs no
	 * wp-i18n dependency to stay translatable.
	 *
	 * @since 1.3.0
	 *
	 * @return array{units: string, ended: string}
	 */
	private function get_display_labels() {
		$units = array(
			_x( 'd', 'days remaining, in a countdown', 'loopkit-product-carousel' ),
			_x( 'h', 'hours remaining, in a countdown', 'loopkit-product-carousel' ),
			_x( 'm', 'minutes remaining, in a countdown', 'loopkit-product-carousel' ),
			_x( 's', 'seconds remaining, in a countdown', 'loopkit-product-carousel' ),
		);

		return array(
			'units' => implode( '|', $units ),
			'ended' => __( 'Sale ended', 'loopkit-product-carousel' ),
		);
	}

	/**
	 * Render the countdown for the frontend.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$timestamp = self::get_end_timestamp( $product );

		if ( null === $timestamp ) {
			return '';
		}

		$text   = $this->get_end_text( $timestamp );
		$labels = $this->get_display_labels();

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '"'
			. ' data-loopkit-countdown="' . esc_attr( (string) $timestamp ) . '"'
			. ' data-loopkit-countdown-units="' . esc_attr( $labels['units'] ) . '"'
			. ' data-loopkit-countdown-ended="' . esc_attr( $labels['ended'] ) . '">'
			. '<span class="loopkit-card__countdown-value" aria-hidden="true">' . esc_html( $text ) . '</span>'
			. '<time class="loopkit-visually-hidden" datetime="' . esc_attr( gmdate( 'c', $timestamp ) ) . '">'
			. esc_html( $text )
			. '</time>'
			. '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function get_template() {
		$labels = $this->get_display_labels();

		return '<# if ( product.sale_ends ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}"'
			. ' data-loopkit-countdown="{{ product.sale_ends }}"'
			. ' data-loopkit-countdown-units="' . esc_attr( $labels['units'] ) . '"'
			. ' data-loopkit-countdown-ended="' . esc_attr( $labels['ended'] ) . '">'
			. '<span class="loopkit-card__countdown-value" aria-hidden="true">{{ product.sale_ends_text }}</span>'
			. '<time class="loopkit-visually-hidden" datetime="{{ product.sale_ends_iso }}">{{ product.sale_ends_text }}</time>'
			. '</div>'
			. '<# } #>';
	}

	/**
	 * The sale end for the Elementor canvas.
	 *
	 * @since 1.3.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{sale_ends: int|null, sale_ends_text: string, sale_ends_iso: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		$timestamp = self::get_end_timestamp( $product );

		return array(
			'sale_ends'      => $timestamp,
			'sale_ends_text' => null === $timestamp ? '' : $this->get_end_text( $timestamp ),
			'sale_ends_iso'  => null === $timestamp ? '' : gmdate( 'c', $timestamp ),
		);
	}
}
