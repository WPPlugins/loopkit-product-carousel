<?php
/**
 * Contract for a product source a plugin can add to the Source control.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Query;

defined( 'ABSPATH' ) || exit;

/**
 * A named way of choosing which products a carousel shows.
 *
 * LoopKit ships six sources. A plugin that wants a seventh — related products,
 * cross-sells, recently viewed — implements this and registers it through the
 * `loopkit_query_sources` filter. The source then appears in the widget's Source
 * control and is queried through {@see Product_Query} like any built-in one, so
 * every filter, limit and ordering control keeps working.
 *
 * Implementations never query or echo. They adjust the arguments LoopKit is
 * about to pass to `wc_get_products()`, which keeps WooCommerce's own filters
 * and multi-currency plugins in the loop.
 *
 * @since 1.1.0
 */
interface Query_Source {

	/**
	 * The machine name stored on the widget.
	 *
	 * Must be unique, and must not reuse one of {@see Product_Query::SOURCES}.
	 * Prefix it, the way LoopKit prefixes its own names.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_name();

	/**
	 * The label shown in the Source control.
	 *
	 * @since 1.1.0
	 *
	 * @return string Translated, ready to display.
	 */
	public function get_label();

	/**
	 * Adjust the query arguments for this source.
	 *
	 * Receives the arguments LoopKit has already built from the shared controls
	 * — limit, ordering, category and tag filters, stock and visibility — so an
	 * implementation only has to express what makes its source different.
	 *
	 * Return an empty array to render nothing at all. That is the honest answer
	 * when a source has no products to offer, such as related products on a page
	 * that is not a product.
	 *
	 * @since 1.1.0
	 *
	 * @param array $args     Query arguments built so far.
	 * @param array $settings Normalised widget settings.
	 * @return array Query arguments, or an empty array for nothing to show.
	 */
	public function get_args( array $args, array $settings );
}
