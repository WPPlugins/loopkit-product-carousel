<?php
/**
 * Centralised product querying.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Query;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and runs every product query the plugin makes.
 *
 * All queries go through `wc_get_products()` rather than a raw `WP_Query`, so
 * WooCommerce's own filters, visibility handling and multi-currency plugins keep
 * working. This class returns `WC_Product` objects and never echoes.
 *
 * @since 1.0.0
 */
class Product_Query {

	/**
	 * The query sources available in the free version.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const SOURCES = array(
		'recent',
		'featured',
		'on_sale',
		'best_selling',
		'top_rated',
		'manual',
	);

	/**
	 * Accepted `orderby` values.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const ORDERBY = array(
		'date',
		'title',
		'menu_order',
		'price',
		'popularity',
		'rating',
		'rand',
		'include',
	);

	/**
	 * Product types that may be queried.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const PRODUCT_TYPES = array(
		'simple',
		'variable',
		'grouped',
		'external',
	);

	/**
	 * Highest number of products a single carousel may request.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_LIMIT = 100;

	/**
	 * Meta keys used to order by a numeric product property.
	 *
	 * @since 1.0.0
	 * @var   array<string, string>
	 */
	const ORDERBY_META_KEYS = array(
		'price'      => '_price',
		'popularity' => 'total_sales',
		'rating'     => '_wc_average_rating',
	);

	/**
	 * Retrieve products for a set of widget settings.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings. Unknown keys are ignored.
	 * @return \WC_Product[] Products in query order. Empty when nothing matches.
	 */
	public function get_products( array $settings ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$args = $this->get_args( $settings );

		if ( empty( $args ) ) {
			return array();
		}

		$products = wc_get_products( $args );

		if ( ! is_array( $products ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$products,
				static function ( $product ) {
					return $product instanceof \WC_Product;
				}
			)
		);
	}

	/**
	 * Build the `wc_get_products()` argument array for a set of widget settings.
	 *
	 * Separated from {@see Product_Query::get_products()} so argument building can
	 * be tested without touching the database.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Query arguments, or an empty array when the query cannot match anything.
	 */
	public function get_args( array $settings ) {
		$settings = $this->normalize( $settings );

		$args = array(
			'status'  => 'publish',
			'limit'   => $settings['limit'],
			'offset'  => $settings['offset'],
			'return'  => 'objects',
			'orderby' => $settings['orderby'],
			'order'   => $settings['order'],
		);

		$include = $settings['include_ids'];

		switch ( $settings['source'] ) {
			case 'featured':
				$args['featured'] = true;
				break;

			case 'on_sale':
				$on_sale = $this->get_on_sale_ids();

				if ( empty( $on_sale ) ) {
					return array();
				}

				$include = $include ? array_values( array_intersect( $include, $on_sale ) ) : $on_sale;

				if ( empty( $include ) ) {
					return array();
				}
				break;

			case 'manual':
				if ( empty( $include ) ) {
					return array();
				}
				break;
		}

		if ( $include ) {
			$args['include'] = $include;
		}

		if ( $settings['exclude_ids'] ) {
			$args['exclude'] = $settings['exclude_ids'];
		}

		if ( $settings['categories'] ) {
			$args['category'] = $settings['categories'];
		}

		if ( $settings['tags'] ) {
			$args['tag'] = $settings['tags'];
		}

		if ( $settings['product_types'] ) {
			$args['type'] = $settings['product_types'];
		}

		if ( $settings['exclude_hidden'] ) {
			$args['visibility'] = 'visible';
		}

		if ( $settings['exclude_out_of_stock'] ) {
			$args['stock_status'] = 'instock';
		}

		$args = $this->apply_orderby( $args, $settings['orderby'], $settings['order'] );

		if ( $settings['require_thumbnail'] ) {
			// A thumbnail cannot be tested through a WC_Product_Query argument, so
			// this drops to post meta. It runs once per carousel, not per product.
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to exclude products without a featured image at query time rather than after the limit is applied.
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
			);
		}

		$registered = self::get_registered_sources();

		if ( isset( $registered[ $settings['source'] ] ) ) {
			$args = (array) $registered[ $settings['source'] ]->get_args( $args, $settings );

			if ( empty( $args ) ) {
				return array();
			}
		}

		/**
		 * Filters the arguments passed to `wc_get_products()`.
		 *
		 * @since 1.0.0
		 *
		 * @param array $args     Query arguments.
		 * @param array $settings Normalised widget settings.
		 */
		return (array) apply_filters( 'loopkit_query_args', $args, $settings );
	}

	/**
	 * Translate a LoopKit `orderby` value into WooCommerce query arguments.
	 *
	 * `price`, `popularity` and `rating` have no first class argument and are
	 * expressed as a numeric meta ordering.
	 *
	 * Every ordering gets ID as a tiebreaker. Catalogues imported or seeded in
	 * one go share a timestamp, and without a tiebreaker MySQL is free to return
	 * tied rows in any order — which means the same query can produce a different
	 * carousel in the editor than on the page.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $args    Query arguments being built.
	 * @param string $orderby Normalised orderby value.
	 * @param string $order   Normalised sort direction.
	 * @return array Query arguments with ordering applied.
	 */
	private function apply_orderby( array $args, $orderby, $order ) {
		// Random and manual ordering are already fully determined.
		if ( in_array( $orderby, array( 'rand', 'include' ), true ) ) {
			return $args;
		}

		if ( isset( self::ORDERBY_META_KEYS[ $orderby ] ) ) {
			$args['meta_key'] = self::ORDERBY_META_KEYS[ $orderby ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce indexes these keys; there is no first class argument for this ordering.
			$args['orderby']  = array(
				'meta_value_num' => $order,
				'ID'             => $order,
			);

			return $args;
		}

		$args['orderby'] = array(
			$orderby => $order,
			'ID'     => $order,
		);

		return $args;
	}

	/**
	 * IDs of every product currently on sale.
	 *
	 * @since 1.0.0
	 *
	 * @return int[]
	 */
	private function get_on_sale_ids() {
		if ( ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
			return array();
		}

		return $this->to_ids( wc_get_product_ids_on_sale() );
	}

	/**
	 * Coerce raw widget settings into a known shape with safe values.
	 *
	 * Elementor settings are user input and are never trusted: names are matched
	 * against a whitelist, numbers are cast and clamped.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Normalised settings.
	 */
	private function normalize( array $settings ) {
		$source = isset( $settings['source'] ) ? sanitize_key( $settings['source'] ) : 'recent';

		$registered = self::get_registered_sources();

		if ( ! in_array( $source, self::SOURCES, true ) && ! array_key_exists( $source, $registered ) ) {
			$source = 'recent';
		}

		$orderby = isset( $settings['orderby'] ) ? sanitize_key( $settings['orderby'] ) : '';

		if ( ! in_array( $orderby, self::ORDERBY, true ) ) {
			$orderby = $this->get_default_orderby( $source );
		}

		$order = isset( $settings['order'] ) ? strtoupper( sanitize_key( $settings['order'] ) ) : '';

		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'title' === $orderby || 'menu_order' === $orderby ? 'ASC' : 'DESC';
		}

		// Cast rather than absint(): absint( '-40' ) is 40, which silently turns a
		// nonsense value into a plausible one instead of clamping it.
		$limit = isset( $settings['limit'] ) ? (int) $settings['limit'] : 8;
		$limit = max( 1, min( self::MAX_LIMIT, $limit ) );

		return array(
			'source'               => $source,
			'orderby'              => $orderby,
			'order'                => $order,
			'limit'                => $limit,
			'offset'               => isset( $settings['offset'] ) ? max( 0, (int) $settings['offset'] ) : 0,
			'include_ids'          => $this->to_ids( isset( $settings['include_ids'] ) ? $settings['include_ids'] : array() ),
			'exclude_ids'          => $this->to_ids( isset( $settings['exclude_ids'] ) ? $settings['exclude_ids'] : array() ),
			'categories'           => $this->to_slugs( isset( $settings['categories'] ) ? $settings['categories'] : array() ),
			'tags'                 => $this->to_slugs( isset( $settings['tags'] ) ? $settings['tags'] : array() ),
			'product_types'        => $this->to_product_types( isset( $settings['product_types'] ) ? $settings['product_types'] : array() ),
			'exclude_hidden'       => ! empty( $settings['exclude_hidden'] ),
			'exclude_out_of_stock' => ! empty( $settings['exclude_out_of_stock'] ),
			'require_thumbnail'    => ! empty( $settings['require_thumbnail'] ),
		);
	}

	/**
	 * The natural ordering for a query source.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source Normalised source name.
	 * @return string An `orderby` value from {@see Product_Query::ORDERBY}.
	 */
	private function get_default_orderby( $source ) {
		switch ( $source ) {
			case 'best_selling':
				return 'popularity';

			case 'top_rated':
				return 'rating';

			case 'manual':
				return 'include';

			default:
				return 'date';
		}
	}

	/**
	 * Cast a value to a list of unique positive integer IDs.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Comma separated string, array, or scalar.
	 * @return int[]
	 */
	private function to_ids( $value ) {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$ids = array_filter( array_map( 'absint', $value ) );

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Cast a value to a list of unique term slugs.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Comma separated string or array of slugs.
	 * @return string[]
	 */
	private function to_slugs( $value ) {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$slugs = array_filter( array_map( 'sanitize_title', array_map( 'strval', $value ) ) );

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Cast a value to a list of supported product types.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Comma separated string or array of type names.
	 * @return string[]
	 */
	private function to_product_types( $value ) {
		$types = array_intersect( $this->to_slugs( $value ), self::PRODUCT_TYPES );

		return array_values( $types );
	}

	/**
	 * Source names mapped to translated labels, for use in Elementor controls.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public static function get_source_options() {
		$options = array(
			'recent'       => esc_html__( 'Recent products', 'loopkit-product-carousel' ),
			'featured'     => esc_html__( 'Featured products', 'loopkit-product-carousel' ),
			'on_sale'      => esc_html__( 'On sale', 'loopkit-product-carousel' ),
			'best_selling' => esc_html__( 'Best selling', 'loopkit-product-carousel' ),
			'top_rated'    => esc_html__( 'Top rated', 'loopkit-product-carousel' ),
			'manual'       => esc_html__( 'Manual selection', 'loopkit-product-carousel' ),
		);

		foreach ( self::get_registered_sources() as $name => $source ) {
			$options[ $name ] = esc_html( (string) $source->get_label() );
		}

		return $options;
	}

	/**
	 * Sources registered by other plugins, keyed by name.
	 *
	 * Validated on every read rather than cached: a plugin that registers late,
	 * or one that is deactivated mid-request, must not leave a carousel asking
	 * for a source nobody can answer.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, Query_Source>
	 */
	public static function get_registered_sources() {
		/**
		 * Filters the product sources available to the Source control.
		 *
		 * @since 1.1.0
		 *
		 * @param Query_Source[] $sources Source objects.
		 */
		$registered = apply_filters( 'loopkit_query_sources', array() );
		$sources    = array();

		foreach ( (array) $registered as $source ) {
			if ( ! $source instanceof Query_Source ) {
				continue;
			}

			$name = sanitize_key( (string) $source->get_name() );

			// Built-in names win, so a third party cannot quietly change what
			// "on sale" means for every carousel on the site.
			if ( '' === $name || in_array( $name, self::SOURCES, true ) ) {
				continue;
			}

			$sources[ $name ] = $source;
		}

		return $sources;
	}

	/**
	 * Orderby values mapped to translated labels, for use in Elementor controls.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public static function get_orderby_options() {
		return array(
			'date'       => esc_html__( 'Date', 'loopkit-product-carousel' ),
			'title'      => esc_html__( 'Title', 'loopkit-product-carousel' ),
			'menu_order' => esc_html__( 'Menu order', 'loopkit-product-carousel' ),
			'price'      => esc_html__( 'Price', 'loopkit-product-carousel' ),
			'popularity' => esc_html__( 'Popularity', 'loopkit-product-carousel' ),
			'rating'     => esc_html__( 'Rating', 'loopkit-product-carousel' ),
			'rand'       => esc_html__( 'Random', 'loopkit-product-carousel' ),
		);
	}
}
