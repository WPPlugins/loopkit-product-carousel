<?php
/**
 * Query controls.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;
use LoopKit\Query\Product_Query;

defined( 'ABSPATH' ) || exit;

/**
 * The controls that decide which products appear.
 *
 * Term and product options are only built inside the editor. `register_controls()`
 * also runs when a page is rendered on the frontend, and populating a select with
 * every product there would put a needless query on every page view.
 *
 * @since 1.0.0
 */
trait Query_Controls {

	/**
	 * Highest number of options a product or term select will offer.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	protected static $loopkit_option_limit = 100;

	/**
	 * Register the query section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_query_controls() {
		$this->start_controls_section(
			'loopkit_section_query',
			array(
				'label' => esc_html__( 'Products', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loopkit_source',
			array(
				'label'   => esc_html__( 'Source', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => Product_Query::get_source_options(),
			)
		);

		$this->add_control(
			'loopkit_products',
			array(
				'label'       => esc_html__( 'Products', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->loopkit_get_product_options(),
				'condition'   => array( 'loopkit_source' => 'manual' ),
				'description' => esc_html__( 'The carousel shows these products in the order you choose them.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_limit',
			array(
				'label'     => esc_html__( 'Products to show', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 8,
				'min'       => 1,
				'max'       => Product_Query::MAX_LIMIT,
				'condition' => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_orderby',
			array(
				'label'     => esc_html__( 'Order by', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => Product_Query::get_orderby_options(),
				'condition' => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_order',
			array(
				'label'     => esc_html__( 'Order', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => array(
					'DESC' => esc_html__( 'Descending', 'loopkit-product-carousel' ),
					'ASC'  => esc_html__( 'Ascending', 'loopkit-product-carousel' ),
				),
				'condition' => array(
					'loopkit_source!'  => 'manual',
					'loopkit_orderby!' => 'rand',
				),
			)
		);

		$this->add_control(
			'loopkit_filters_heading',
			array(
				'label'     => esc_html__( 'Filter', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_categories',
			array(
				'label'       => esc_html__( 'Categories', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->loopkit_get_term_options( 'product_cat' ),
				'condition'   => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_tags',
			array(
				'label'       => esc_html__( 'Tags', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->loopkit_get_term_options( 'product_tag' ),
				'condition'   => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_product_types',
			array(
				'label'       => esc_html__( 'Product types', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => array(
					'simple'   => esc_html__( 'Simple', 'loopkit-product-carousel' ),
					'variable' => esc_html__( 'Variable', 'loopkit-product-carousel' ),
					'grouped'  => esc_html__( 'Grouped', 'loopkit-product-carousel' ),
					'external' => esc_html__( 'External', 'loopkit-product-carousel' ),
				),
				'condition'   => array( 'loopkit_source!' => 'manual' ),
			)
		);

		$this->add_control(
			'loopkit_exclude_out_of_stock',
			array(
				'label'     => esc_html__( 'Hide out of stock', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'loopkit_exclude_hidden',
			array(
				'label'       => esc_html__( 'Respect catalog visibility', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Leave this on so products hidden from the catalog stay hidden here too.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_require_thumbnail',
			array(
				'label'   => esc_html__( 'Only products with an image', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Whether the panel is currently being built for the editor.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function loopkit_is_building_panel() {
		if ( is_admin() ) {
			return true;
		}

		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$elementor = \Elementor\Plugin::$instance;

		return isset( $elementor->editor ) && $elementor->editor->is_edit_mode();
	}

	/**
	 * Products offered by the manual selection control.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, string> Product ID to name.
	 */
	protected function loopkit_get_product_options() {
		if ( ! $this->loopkit_is_building_panel() || ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => self::$loopkit_option_limit,
				'orderby' => 'title',
				'order'   => 'ASC',
				'return'  => 'objects',
			)
		);

		$options = array();

		foreach ( $products as $product ) {
			if ( $product instanceof \WC_Product ) {
				$options[ $product->get_id() ] = $product->get_name();
			}
		}

		return $options;
	}

	/**
	 * Terms offered by a taxonomy filter control.
	 *
	 * @since 1.0.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return array<string, string> Term slug to name.
	 */
	protected function loopkit_get_term_options( $taxonomy ) {
		if ( ! $this->loopkit_is_building_panel() ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => self::$loopkit_option_limit,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$options = array();

		foreach ( $terms as $term ) {
			$options[ $term->slug ] = $term->name;
		}

		return $options;
	}
}
