<?php
/**
 * Short description card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's short description, trimmed to a word limit.
 *
 * Markup is stripped before trimming so a limit can never cut a tag in half and
 * leave unbalanced HTML in the card.
 *
 * @since 1.0.0
 */
class Short_Description extends Element {

	/**
	 * Highest word limit a description may be trimmed to.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_WORDS = 100;

	/**
	 * Word limit applied when the element has no setting of its own.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const DEFAULT_WORDS = 14;

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'short_description';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Short description', 'loopkit-product-carousel' );
	}

	/**
	 * Render the description for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$text = self::get_text( $product );

		if ( '' === $text ) {
			return '';
		}

		$limit = $this->get_int_setting( 'word_limit', self::DEFAULT_WORDS, 0, self::MAX_WORDS );

		if ( $limit > 0 ) {
			$text = wp_trim_words( $text, $limit, '&hellip;' );
		}

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '">' . wp_kses_post( $text ) . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# if ( product.short_description ) {'
			. ' var loopkitLimit = parseInt( loopkitItem.settings.word_limit, 10 );'
			. ' loopkitLimit = isNaN( loopkitLimit ) ? ' . (int) self::DEFAULT_WORDS . ' : loopkitLimit;'
			. ' var loopkitWords = product.short_description.split( /\s+/ );'
			. ' var loopkitText = ( loopkitLimit > 0 && loopkitWords.length > loopkitLimit )'
			. ' ? loopkitWords.slice( 0, loopkitLimit ).join( " " ) + "\u2026"'
			. ' : product.short_description; #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">{{{ loopkitText }}}</div>'
			. '<# } #>';
	}

	/**
	 * The product's short description, falling back to its excerpt.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string Plain text with markup and shortcodes removed.
	 */
	public static function get_text( \WC_Product $product ) {
		$text = $product->get_short_description();

		if ( '' === $text ) {
			return '';
		}

		return trim( wp_strip_all_tags( strip_shortcodes( $text ), true ) );
	}

	/**
	 * The untrimmed short description for the Elementor canvas.
	 *
	 * Contributed untrimmed so the word limit slider updates the canvas without
	 * a server round trip.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{short_description: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array( 'short_description' => wp_kses_post( self::get_text( $product ) ) );
	}
}
