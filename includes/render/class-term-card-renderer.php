<?php
/**
 * Builds the card shown for one product category or brand.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Render;

use LoopKit\Query\Term_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a term as a card.
 *
 * A term card is deliberately not a Card Builder stack: a category has an
 * image, a name and a count, and that is the whole of it. What it does share is
 * the product card's class names, so every control in the Style tab's Card,
 * Image and Text sections styles both kinds of carousel without a second set of
 * controls to learn.
 *
 * Accessibility follows the product card's rule: one link per card, wrapping the
 * whole card, so a keyboard user hears the category name once rather than
 * tabbing past an image link and a title link that go to the same place.
 *
 * @since 1.1.0
 */
class Term_Card_Renderer {

	/**
	 * Image sizes offered for the term image.
	 *
	 * @since 1.1.0
	 * @var   string[]
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'medium_large', 'large', 'woocommerce_thumbnail', 'full' );

	/**
	 * Heading tags the name may use.
	 *
	 * @since 1.1.0
	 * @var   string[]
	 */
	const TAGS = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );

	/**
	 * Translate widget settings into this renderer's own shape.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array
	 */
	public static function widget_settings( array $settings ) {
		return array(
			'tag'        => isset( $settings['loopkit_term_tag'] ) ? $settings['loopkit_term_tag'] : 'h3',
			'image_size' => isset( $settings['loopkit_term_image_size'] ) ? $settings['loopkit_term_image_size'] : 'woocommerce_thumbnail',
			'show_image' => ! isset( $settings['loopkit_term_show_image'] ) || 'yes' === $settings['loopkit_term_show_image'],
			'show_count' => isset( $settings['loopkit_term_show_count'] ) && 'yes' === $settings['loopkit_term_show_count'],
		);
	}

	/**
	 * The widget controls that change the payload the canvas needs.
	 *
	 * Only the two that the server resolves: the image size decides the URL, and
	 * the count decides whether a label is needed.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public static function get_control_names() {
		return array( 'loopkit_term_image_size', 'loopkit_term_show_count' );
	}

	/**
	 * Render one term.
	 *
	 * @since 1.1.0
	 *
	 * @param \WP_Term $term     The term to draw.
	 * @param array    $settings Raw widget settings.
	 * @return string Escaped HTML, or an empty string when there is nothing to show.
	 */
	public function render( \WP_Term $term, array $settings = array() ) {
		$config = $this->normalize( $settings );
		$link   = get_term_link( $term );

		if ( is_wp_error( $link ) ) {
			return '';
		}

		$body = '';

		if ( $config['show_image'] ) {
			$body .= '<div class="loopkit-card__zone loopkit-card__zone--image">'
				. '<div class="loopkit-card__element loopkit-card__image loopkit-term__image">'
				. $this->render_image( $term, $config )
				. '</div></div>';
		}

		$content = '<' . $config['tag'] . ' class="loopkit-card__element loopkit-card__title loopkit-term__name">'
			. '<a class="loopkit-card__link" href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a>'
			. '</' . $config['tag'] . '>';

		if ( $config['show_count'] ) {
			$content .= '<div class="loopkit-card__element loopkit-term__count">' . esc_html( $this->get_count_label( (int) $term->count ) ) . '</div>';
		}

		$body .= '<div class="loopkit-card__zone loopkit-card__zone--content">' . $content . '</div>';

		return '<div class="loopkit-card loopkit-term loopkit-term--' . esc_attr( $term->taxonomy ) . '">' . $body . '</div>';
	}

	/**
	 * The term image, or WooCommerce's placeholder.
	 *
	 * @since 1.1.0
	 *
	 * @param \WP_Term $term   The term.
	 * @param array    $config Normalised settings.
	 * @return string
	 */
	private function render_image( \WP_Term $term, array $config ) {
		$attachment_id = Term_Query::get_thumbnail_id( $term );
		$attributes    = array(
			'class' => 'loopkit-card__image-media loopkit-card__image-media--primary',
			'alt'   => '',
		);

		// The link text already names the category, so the image is decorative
		// here. An alt repeating the name makes a screen reader say it twice.
		if ( $attachment_id > 0 ) {
			$image = wp_get_attachment_image( $attachment_id, $config['image_size'], false, $attributes );

			if ( $image ) {
				return $image;
			}
		}

		if ( function_exists( 'wc_placeholder_img' ) ) {
			return wc_placeholder_img( $config['image_size'], $attributes );
		}

		return '';
	}

	/**
	 * The product count, as text.
	 *
	 * @since 1.1.0
	 *
	 * @param int $count Number of products in the term.
	 * @return string
	 */
	private function get_count_label( $count ) {
		return sprintf(
			/* translators: %s: number of products in a category. */
			_n( '%s product', '%s products', $count, 'loopkit-product-carousel' ),
			number_format_i18n( $count )
		);
	}

	/**
	 * The term as plain data, for the Elementor canvas.
	 *
	 * The canvas draws cards client-side from this, which is what keeps control
	 * changes instant: only a query change goes back to the server.
	 *
	 * @since 1.1.0
	 *
	 * @param \WP_Term $term   The term.
	 * @param array    $config Normalised settings.
	 * @return array<string, mixed>
	 */
	public function get_term_data( \WP_Term $term, array $config = array() ) {
		$config        = $this->normalize( $config );
		$link          = get_term_link( $term );
		$attachment_id = Term_Query::get_thumbnail_id( $term );
		$image         = '';

		if ( $attachment_id > 0 ) {
			$image = wp_get_attachment_image_url( $attachment_id, $config['image_size'] );
		}

		if ( ! $image && function_exists( 'wc_placeholder_img_src' ) ) {
			$image = wc_placeholder_img_src( $config['image_size'] );
		}

		return array(
			'id'         => (int) $term->term_id,
			'name'       => $term->name,
			'taxonomy'   => $term->taxonomy,
			'count'      => (int) $term->count,
			'countLabel' => $this->get_count_label( (int) $term->count ),
			'permalink'  => is_wp_error( $link ) ? '' : $link,
			'image'      => $image ? $image : '',
		);
	}

	/**
	 * The underscore template the canvas renders each term with.
	 *
	 * Mirrors {@see Term_Card_Renderer::render()} exactly. Any divergence shows
	 * up as an editor preview that lies, which this plugin treats as a bug.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<div class="loopkit-card loopkit-term loopkit-term--{{ term.taxonomy }}">'
			. '<# if ( loopkitShowImage ) { #>'
			. '<div class="loopkit-card__zone loopkit-card__zone--image">'
			. '<div class="loopkit-card__element loopkit-card__image loopkit-term__image">'
			. '<# if ( term.image ) { #><img class="loopkit-card__image-media loopkit-card__image-media--primary" src="{{ term.image }}" alt="" /><# } #>'
			. '</div></div>'
			. '<# } #>'
			. '<div class="loopkit-card__zone loopkit-card__zone--content">'
			. '<{{{ loopkitTag }}} class="loopkit-card__element loopkit-card__title loopkit-term__name">'
			. '<a class="loopkit-card__link" href="{{ term.permalink }}">{{ term.name }}</a>'
			. '</{{{ loopkitTag }}}>'
			. '<# if ( loopkitShowCount ) { #>'
			. '<div class="loopkit-card__element loopkit-term__count">{{ term.countLabel }}</div>'
			. '<# } #>'
			. '</div>'
			. '</div>';
	}

	/**
	 * Validate the card settings.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Normalised settings.
	 */
	public function normalize( array $settings ) {
		$tag = isset( $settings['tag'] ) ? strtolower( sanitize_key( (string) $settings['tag'] ) ) : '';

		if ( ! in_array( $tag, self::TAGS, true ) ) {
			$tag = 'h3';
		}

		$size = isset( $settings['image_size'] ) ? sanitize_key( (string) $settings['image_size'] ) : '';

		if ( ! in_array( $size, self::IMAGE_SIZES, true ) ) {
			$size = 'woocommerce_thumbnail';
		}

		return array(
			'tag'        => $tag,
			'image_size' => $size,
			'show_image' => ! isset( $settings['show_image'] ) || ! empty( $settings['show_image'] ),
			'show_count' => ! empty( $settings['show_count'] ),
		);
	}
}
