<?php
/**
 * Product title card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product name, and the card's only link.
 *
 * CSS stretches this link across the whole card, so the card is clickable
 * everywhere while a keyboard user meets exactly one link per product and hears
 * the product name rather than "link, link, link".
 *
 * @since 1.0.0
 */
class Title extends Element {

	/**
	 * Permitted heading tags.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );

	/**
	 * Highest word limit a title may be trimmed to.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_WORDS = 40;

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'title';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Title', 'loopkit-product-carousel' );
	}

	/**
	 * Render the title for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$name = $product->get_name();

		if ( '' === $name ) {
			return '';
		}

		$tag     = $this->get_enum_setting( 'tag', self::TAGS, 'h3' );
		$limit   = $this->get_int_setting( 'word_limit', 0, 0, self::MAX_WORDS );
		$display = $limit > 0 ? wp_trim_words( $name, $limit, '&hellip;' ) : $name;

		return '<' . $tag . ' class="' . esc_attr( $this->get_element_classes() ) . '">'
			. '<a class="loopkit-card__link" href="' . esc_url( $product->get_permalink() ) . '">'
			. wp_kses_post( $display )
			. '</a>'
			. '</' . $tag . '>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# var loopkitTag = ' . wp_json_encode( self::TAGS ) . '.indexOf( loopkitItem.settings.tag ) > -1 ? loopkitItem.settings.tag : "h3";'
			. ' var loopkitLimit = parseInt( loopkitItem.settings.word_limit, 10 ) || 0;'
			. ' var loopkitWords = product.name.split( /\s+/ );'
			. ' var loopkitName = ( loopkitLimit > 0 && loopkitWords.length > loopkitLimit )'
			. ' ? loopkitWords.slice( 0, loopkitLimit ).join( " " ) + "\u2026"'
			. ' : product.name; #>'
			. '<{{{ loopkitTag }}} class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">'
			. '<a class="loopkit-card__link" href="{{ product.permalink }}">{{{ loopkitName }}}</a>'
			. '</{{{ loopkitTag }}}>';
	}

	/**
	 * The product name and permalink for the Elementor canvas.
	 *
	 * The name is contributed untrimmed so the word limit slider can be dragged
	 * without a server round trip, and passed through `wp_kses_post()` here so
	 * the template can print it unescaped and stay identical to the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{name: string, permalink: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array(
			'name'      => wp_kses_post( $product->get_name() ),
			'permalink' => $product->get_permalink(),
		);
	}
}
