<?php
/**
 * Brand card element.
 *
 * @package LoopKit
 * @since   1.2.0
 */

namespace LoopKit\Card\Elements;

use LoopKit\Card\Card_Schema;
use LoopKit\Card\Element;

defined( 'ABSPATH' ) || exit;

/**
 * The brands a product belongs to, as text.
 *
 * WooCommerce 9.6 added a `product_brand` taxonomy; before that, brands came
 * from third-party plugins with taxonomies of their own. The taxonomy name is
 * filterable for exactly that reason, and the element renders nothing at all
 * when the taxonomy is missing or the product has no brand — an empty row in a
 * card is worse than no row.
 *
 * The brand is deliberately not a link. A card carries exactly one link, the
 * title stretched across it, so a keyboard user hears the product once; adding
 * a brand link would put a second tab stop in every card.
 *
 * @since 1.2.0
 */
class Brand extends Element {

	/**
	 * The taxonomy WooCommerce stores brands in.
	 *
	 * @since 1.2.0
	 * @var   string
	 */
	const TAXONOMY = 'product_brand';

	/**
	 * The element's machine name.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'brand';
	}

	/**
	 * The element's translated label.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Brand', 'loopkit-product-carousel' );
	}

	/**
	 * Brands read as a subtitle, so they sit in the content area.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_default_zone() {
		return Card_Schema::ZONE_CONTENT;
	}

	/**
	 * The taxonomy brands are read from.
	 *
	 * @since 1.2.0
	 *
	 * @return string Taxonomy name, or an empty string when none is registered.
	 */
	public static function get_taxonomy() {
		/**
		 * Filters the taxonomy the brand element reads.
		 *
		 * Brand plugins that predate WooCommerce's own taxonomy register theirs
		 * here, for example `pwb-brand` or `yith_product_brand`.
		 *
		 * @since 1.2.0
		 *
		 * @param string $taxonomy Taxonomy name.
		 */
		$taxonomy = sanitize_key( (string) apply_filters( 'loopkit_brand_taxonomy', self::TAXONOMY ) );

		return taxonomy_exists( $taxonomy ) ? $taxonomy : '';
	}

	/**
	 * The product's brand names.
	 *
	 * @since 1.2.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string[] Brand names, in the order WordPress returns them.
	 */
	public static function get_names( \WC_Product $product ) {
		$taxonomy = self::get_taxonomy();

		if ( '' === $taxonomy ) {
			return array();
		}

		// A variation inherits its parent's brands; ask the parent so a variable
		// product's card is not silently blank.
		$product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$terms      = get_the_terms( $product_id, $taxonomy );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		return array_values( wp_list_pluck( $terms, 'name' ) );
	}

	/**
	 * Render the brand for the frontend.
	 *
	 * @since 1.2.0
	 *
	 * @param \WC_Product $product The product being rendered.
	 * @return string
	 */
	public function render( \WC_Product $product ) {
		$names = self::get_names( $product );

		if ( empty( $names ) ) {
			return '';
		}

		$limit = $this->get_int_setting( 'brand_limit', 0, 0, 10 );

		if ( $limit > 0 ) {
			$names = array_slice( $names, 0, $limit );
		}

		$text = implode( ', ', $names );

		return '<div class="' . esc_attr( $this->get_element_classes() ) . '">' . esc_html( $text ) . '</div>';
	}

	/**
	 * The Backbone template equivalent.
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function get_template() {
		return '<# var loopkitBrands = product.brands || [];'
			. ' var loopkitBrandLimit = parseInt( loopkitItem.settings.brand_limit, 10 ) || 0;'
			. ' if ( loopkitBrandLimit > 0 ) { loopkitBrands = loopkitBrands.slice( 0, loopkitBrandLimit ); }'
			. ' if ( loopkitBrands.length ) { #>'
			. '<div class="' . esc_attr( $this->get_element_classes() ) . '{{ loopkitItem.hidden }}">'
			. '{{ loopkitBrands.join( ", " ) }}'
			. '</div>'
			. '<# } #>';
	}

	/**
	 * The brand names for the Elementor canvas.
	 *
	 * @since 1.2.0
	 *
	 * @param \WC_Product $product The product being described.
	 * @return array{brands: string[]}
	 */
	public function get_editor_data( \WC_Product $product ) {
		return array( 'brands' => self::get_names( $product ) );
	}
}
