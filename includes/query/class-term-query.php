<?php
/**
 * Fetches the product categories or brands a term carousel shows.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Query;

defined( 'ABSPATH' ) || exit;

/**
 * Centralises every term query LoopKit makes, the way {@see Product_Query} does
 * for products: validate the settings, build the arguments, hand back objects.
 *
 * It never echoes, and it returns `WP_Term` objects rather than ids so callers
 * do not have to fetch each one again.
 *
 * @since 1.1.0
 */
class Term_Query {

	/**
	 * Taxonomies offered before any plugin adds its own.
	 *
	 * @since 1.1.0
	 * @var   string[]
	 */
	const TAXONOMIES = array( 'product_cat', 'product_brand' );

	/**
	 * Accepted `orderby` values.
	 *
	 * @since 1.1.0
	 * @var   string[]
	 */
	const ORDERBY = array( 'name', 'count', 'slug', 'term_order', 'include' );

	/**
	 * Most terms a carousel will fetch.
	 *
	 * @since 1.1.0
	 * @var   int
	 */
	const MAX_LIMIT = 100;

	/**
	 * Term meta holding the image id, for categories and for WooCommerce brands.
	 *
	 * @since 1.1.0
	 * @var   string
	 */
	const THUMBNAIL_META = 'thumbnail_id';

	/**
	 * Taxonomies a term carousel may show.
	 *
	 * Registered taxonomies are checked as they are read: a brand plugin that is
	 * deactivated must not leave a carousel asking for a taxonomy that no longer
	 * exists.
	 *
	 * @since 1.1.0
	 *
	 * @return string[] Taxonomy names that exist on this site.
	 */
	public static function get_taxonomies() {
		/**
		 * Filters the taxonomies a term carousel can show.
		 *
		 * Brand plugins that register their own taxonomy add it here.
		 *
		 * @since 1.1.0
		 *
		 * @param string[] $taxonomies Taxonomy names.
		 */
		$taxonomies = (array) apply_filters( 'loopkit_term_taxonomies', self::TAXONOMIES );
		$allowed    = array();

		foreach ( $taxonomies as $taxonomy ) {
			$taxonomy = sanitize_key( (string) $taxonomy );

			if ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) && ! in_array( $taxonomy, $allowed, true ) ) {
				$allowed[] = $taxonomy;
			}
		}

		return $allowed;
	}

	/**
	 * Taxonomies mapped to their labels, for use in Elementor controls.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, string>
	 */
	public static function get_taxonomy_options() {
		$options = array();

		foreach ( self::get_taxonomies() as $taxonomy ) {
			$object = get_taxonomy( $taxonomy );

			$options[ $taxonomy ] = $object && isset( $object->labels->name ) ? $object->labels->name : $taxonomy;
		}

		return $options;
	}

	/**
	 * Orderby values mapped to translated labels.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, string>
	 */
	public static function get_orderby_options() {
		return array(
			'name'       => esc_html__( 'Name', 'loopkit-product-carousel' ),
			'count'      => esc_html__( 'Product count', 'loopkit-product-carousel' ),
			'slug'       => esc_html__( 'Slug', 'loopkit-product-carousel' ),
			'term_order' => esc_html__( 'Custom order', 'loopkit-product-carousel' ),
			'include'    => esc_html__( 'The order I chose', 'loopkit-product-carousel' ),
		);
	}

	/**
	 * The image attached to a term, if it has one.
	 *
	 * WooCommerce stores category and brand images in the same meta key, so one
	 * helper covers both and anything that follows the same convention.
	 *
	 * @since 1.1.0
	 *
	 * @param \WP_Term|int $term Term or term id.
	 * @return int Attachment id, or 0 when the term has no image.
	 */
	public static function get_thumbnail_id( $term ) {
		$term_id = $term instanceof \WP_Term ? $term->term_id : (int) $term;

		if ( $term_id <= 0 ) {
			return 0;
		}

		return (int) get_term_meta( $term_id, self::THUMBNAIL_META, true );
	}

	/**
	 * Translate widget settings into this query's own shape.
	 *
	 * Lives here rather than on the widget so the REST preview and the rendered
	 * page read the same controls the same way.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array
	 */
	public static function widget_settings( array $settings ) {
		return array(
			'taxonomy'      => isset( $settings['loopkit_taxonomy'] ) ? $settings['loopkit_taxonomy'] : '',
			'scope'         => isset( $settings['loopkit_term_scope'] ) ? $settings['loopkit_term_scope'] : 'all',
			'parent'        => isset( $settings['loopkit_term_parent'] ) ? $settings['loopkit_term_parent'] : 0,
			'include_ids'   => isset( $settings['loopkit_terms'] ) ? $settings['loopkit_terms'] : array(),
			'limit'         => isset( $settings['loopkit_term_limit'] ) ? $settings['loopkit_term_limit'] : 8,
			'orderby'       => isset( $settings['loopkit_term_orderby'] ) ? $settings['loopkit_term_orderby'] : 'name',
			'order'         => isset( $settings['loopkit_term_order'] ) ? $settings['loopkit_term_order'] : 'ASC',
			'hide_empty'    => ! isset( $settings['loopkit_term_hide_empty'] ) || 'yes' === $settings['loopkit_term_hide_empty'],
			'require_image' => isset( $settings['loopkit_term_require_image'] ) && 'yes' === $settings['loopkit_term_require_image'],
		);
	}

	/**
	 * The widget controls that change what this query returns.
	 *
	 * The canvas uses this to decide when a change needs the server.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public static function get_control_names() {
		return array(
			'loopkit_taxonomy',
			'loopkit_term_scope',
			'loopkit_term_parent',
			'loopkit_terms',
			'loopkit_term_limit',
			'loopkit_term_orderby',
			'loopkit_term_order',
			'loopkit_term_hide_empty',
			'loopkit_term_require_image',
		);
	}

	/**
	 * The terms a set of settings asks for.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return \WP_Term[] Terms in display order. Empty when there is nothing to show.
	 */
	public function get_terms( array $settings ) {
		$args = $this->get_args( $settings );

		if ( empty( $args ) ) {
			return array();
		}

		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		$config = $this->normalize( $settings );

		if ( $config['require_image'] ) {
			$terms = array_values(
				array_filter(
					$terms,
					static function ( $term ) {
						return self::get_thumbnail_id( $term ) > 0;
					}
				)
			);
		}

		return $terms;
	}

	/**
	 * Build the arguments for `get_terms()`.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Arguments, or an empty array when the query cannot return anything.
	 */
	public function get_args( array $settings ) {
		$settings = $this->normalize( $settings );

		if ( '' === $settings['taxonomy'] ) {
			return array();
		}

		$args = array(
			'taxonomy'   => $settings['taxonomy'],
			'number'     => $settings['limit'],
			'orderby'    => $settings['orderby'],
			'order'      => $settings['order'],
			'hide_empty' => $settings['hide_empty'],
		);

		if ( 'include' === $settings['orderby'] && empty( $settings['include_ids'] ) ) {
			// Nothing was chosen, so there is no order to honour.
			$args['orderby'] = 'name';
		}

		if ( $settings['include_ids'] ) {
			$args['include'] = $settings['include_ids'];
		} elseif ( 'manual' === $settings['scope'] ) {
			// Manual scope with nothing chosen shows nothing, rather than
			// quietly falling back to the whole taxonomy.
			return array();
		}

		if ( $settings['exclude_ids'] ) {
			$args['exclude'] = $settings['exclude_ids'];
		}

		if ( 'top' === $settings['scope'] ) {
			$args['parent'] = 0;
		} elseif ( 'children' === $settings['scope'] && $settings['parent'] > 0 ) {
			$args['parent'] = $settings['parent'];
		}

		/**
		 * Filters the arguments passed to `get_terms()`.
		 *
		 * @since 1.1.0
		 *
		 * @param array $args     Term query arguments.
		 * @param array $settings Normalised widget settings.
		 */
		return (array) apply_filters( 'loopkit_term_query_args', $args, $settings );
	}

	/**
	 * Validate and clamp raw widget settings.
	 *
	 * Elementor settings are user input: every value is cast, clamped or checked
	 * against a whitelist before it reaches a query.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Normalised settings.
	 */
	private function normalize( array $settings ) {
		$taxonomies = self::get_taxonomies();
		$taxonomy   = isset( $settings['taxonomy'] ) ? sanitize_key( (string) $settings['taxonomy'] ) : '';

		if ( ! in_array( $taxonomy, $taxonomies, true ) ) {
			$taxonomy = isset( $taxonomies[0] ) ? $taxonomies[0] : '';
		}

		$orderby = isset( $settings['orderby'] ) ? sanitize_key( (string) $settings['orderby'] ) : '';

		if ( ! in_array( $orderby, self::ORDERBY, true ) ) {
			$orderby = 'name';
		}

		$order = isset( $settings['order'] ) ? strtoupper( sanitize_key( (string) $settings['order'] ) ) : '';

		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'count' === $orderby ? 'DESC' : 'ASC';
		}

		// Cast rather than absint(), which would turn -40 into a plausible 40.
		$limit = isset( $settings['limit'] ) ? (int) $settings['limit'] : 8;
		$limit = max( 1, min( self::MAX_LIMIT, $limit ) );

		$scope = isset( $settings['scope'] ) ? sanitize_key( (string) $settings['scope'] ) : 'all';

		if ( ! in_array( $scope, array( 'all', 'top', 'children', 'manual' ), true ) ) {
			$scope = 'all';
		}

		return array(
			'taxonomy'      => $taxonomy,
			'orderby'       => $orderby,
			'order'         => $order,
			'limit'         => $limit,
			'scope'         => $scope,
			'parent'        => isset( $settings['parent'] ) ? max( 0, (int) $settings['parent'] ) : 0,
			'include_ids'   => $this->to_ids( isset( $settings['include_ids'] ) ? $settings['include_ids'] : array() ),
			'exclude_ids'   => $this->to_ids( isset( $settings['exclude_ids'] ) ? $settings['exclude_ids'] : array() ),
			'hide_empty'    => ! isset( $settings['hide_empty'] ) || ! empty( $settings['hide_empty'] ),
			'require_image' => ! empty( $settings['require_image'] ),
		);
	}

	/**
	 * Turn a mixed value into a list of positive term ids.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $value Raw control value: array, comma separated string or single id.
	 * @return int[]
	 */
	private function to_ids( $value ) {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$ids = array();

		foreach ( $value as $id ) {
			$id = (int) $id;

			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}
}
