<?php
/**
 * Product image card element.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The product's featured image, optionally flipping to the first gallery image
 * on hover and keyboard focus.
 *
 * The image is deliberately not a link. The card's single link is the product
 * title, which CSS stretches across the whole card, so a keyboard user tabs
 * through one link per product rather than two identical ones.
 *
 * @since 1.0.0
 */
class Image extends Element {

	/**
	 * The element's machine name.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'image';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Image', 'loopkit-product-carousel' );
	}

	/**
	 * The image belongs in the image zone.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_IMAGE;
	}

	/**
	 * Render the image for the frontend.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$size    = $this->get_image_size();
		$primary = $this->get_primary_image( $product, $size );
		$hover   = $this->get_setting( 'hover_flip', false ) ? $this->get_gallery_image( $product, $size ) : '';

		$classes = array();

		if ( '' !== $hover ) {
			$classes[] = 'loopkit-card__image--flip';
		}

		return '<div class="' . esc_attr( $this->get_element_classes( $classes ) ) . '">'
			. $primary
			. $hover
			. '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# var loopkitFlip = loopkitItem.settings.hover_flip && product.image_hover; #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}{{ loopkitFlip ? " loopkit-card__image--flip" : "" }}">'
			. '{{{ product.image }}}'
			. '<# if ( loopkitFlip ) { #>{{{ product.image_hover }}}<# } #>'
			. '</div>';
	}

	/**
	 * The featured image, falling back to WooCommerce's placeholder.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @param string      $size    Registered image size name.
	 * @return string
	 */
	private function get_primary_image( \WC_Product $product, $size ) {
		$image_id = $product->get_image_id();

		if ( $image_id ) {
			$attr = array(
				'class'    => 'loopkit-card__image-media loopkit-card__image-media--primary',
				'decoding' => 'async',
			);

			// The first card's image is usually the page's largest paint, so it gets
			// no `loading` and WordPress (or Elementor's image optimisation) can load
			// it eagerly with high priority. Every later card is lazy: on a phone only
			// one slide shows, and eager off-screen images compete with it for the
			// connection. Measured: letting the first three load eagerly cost 0.3s LCP.
			if ( (int) $this->get_context( 'position', 1 ) > 1 ) {
				$attr['loading'] = 'lazy';
			}

			$image = self::get_attachment_image( $image_id, $size, $attr );

			if ( '' !== $image ) {
				return $image;
			}
		}

		if ( ! function_exists( 'wc_placeholder_img' ) ) {
			return '';
		}

		return wc_placeholder_img( $size, array( 'class' => 'loopkit-card__image-media loopkit-card__image-media--primary' ) );
	}

	/**
	 * The first gallery image, when the product has one.
	 *
	 * It is hidden from assistive technology: it carries no information the
	 * primary image does not, and it can never be reached by keyboard.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @param string      $size    Registered image size name.
	 * @return string
	 */
	private function get_gallery_image( \WC_Product $product, $size ) {
		$gallery = $product->get_gallery_image_ids();

		if ( empty( $gallery ) ) {
			return '';
		}

		return self::get_attachment_image(
			(int) $gallery[0],
			$size,
			array(
				'class'       => 'loopkit-card__image-media loopkit-card__image-media--hover',
				'loading'     => 'lazy',
				'decoding'    => 'async',
				'aria-hidden' => 'true',
				'alt'         => '',
			)
		);
	}

	/**
	 * The registered image size to render at.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private function get_image_size() {
		$size = $this->get_setting( 'image_size' );

		if ( ! is_string( $size ) || '' === $size ) {
			return 'woocommerce_thumbnail';
		}

		$size    = sanitize_key( $size );
		$allowed = array_merge( get_intermediate_image_sizes(), array( 'full' ) );

		return in_array( $size, $allowed, true ) ? $size : 'woocommerce_thumbnail';
	}

	/**
	 * The rendered image markup for the Elementor canvas.
	 *
	 * The gallery image is always contributed, whether or not the hover flip is
	 * currently on, so toggling the flip redraws the canvas without waiting for
	 * a new payload.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{image: string, image_hover: string}
	 */
	public function get_editor_data( \WC_Product $product ) {
		$size = $this->get_image_size();

		return array(
			'image'       => $this->get_primary_image( $product, $size ),
			'image_hover' => $this->get_gallery_image( $product, $size ),
		);
	}

	/**
	 * Render an attachment image that always has a definite aspect ratio.
	 *
	 * WordPress prepends `auto,` to `sizes` on lazy-loaded images, which makes
	 * the browser size-contain them: the image stops reporting its own
	 * dimensions and falls back to WordPress's 3000x1500 placeholder, so a
	 * 270px-wide card renders 1500px tall. That containment cannot be switched
	 * off from CSS and disabling the core feature would cost real responsive
	 * loading, so each image carries its own proportions instead, as a custom
	 * property the stylesheet can fall back to. With a ratio always present the
	 * containment has nothing left to guess at.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $attachment_id Attachment to render.
	 * @param string $size          Registered image size.
	 * @param array  $attr          Image attributes.
	 * @return string
	 */
	private static function get_attachment_image( $attachment_id, $size, array $attr ) {
		$attr['sizes'] = self::get_sizes_attribute();
		$natural       = self::get_natural_ratio( $attachment_id, $size );

		if ( '' !== $natural ) {
			$attr['style'] = '--loopkit-image-natural:' . $natural . ';';
		}

		return (string) wp_get_attachment_image( $attachment_id, $size, false, $attr );
	}

	/**
	 * An attachment's own proportions, as a CSS ratio.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $attachment_id Attachment to measure.
	 * @param string $size          Registered image size.
	 * @return string A ratio such as `4 / 3`, or an empty string when unknown.
	 */
	private static function get_natural_ratio( $attachment_id, $size ) {
		$source = wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! is_array( $source ) || empty( $source[1] ) || empty( $source[2] ) ) {
			return '';
		}

		return (int) $source[1] . ' / ' . (int) $source[2];
	}

	/**
	 * The `sizes` attribute for a card image.
	 *
	 * The estimate matches the default column counts - one card per row on a
	 * phone, two on a tablet, four on a desktop. It only guides which file the
	 * browser picks, and a wrong guess costs bandwidth rather than layout.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_sizes_attribute() {
		/**
		 * Filters the `sizes` attribute LoopKit puts on card images.
		 *
		 * Worth changing if a carousel runs at an unusual number of columns.
		 *
		 * @since 1.0.0
		 *
		 * @param string $sizes The attribute value.
		 */
		return (string) apply_filters(
			'loopkit_image_sizes_attribute',
			'(max-width: 767px) 100vw, (max-width: 1024px) 50vw, 25vw'
		);
	}
}
