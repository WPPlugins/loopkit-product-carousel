<?php
/**
 * Controls for the category carousel.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;
use LoopKit\Query\Term_Query;
use LoopKit\Render\Term_Card_Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * The controls that decide which categories appear, and what each card shows.
 *
 * Terms have far fewer moving parts than products, so this is one short section
 * for the query and one for the card, rather than a Card Builder.
 *
 * @since 1.1.0
 */
trait Term_Query_Controls {

	use Panel_Options;

	/**
	 * Register the categories section.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	protected function register_term_query_controls() {
		$this->start_controls_section(
			'loopkit_section_terms',
			array(
				'label' => esc_html__( 'Categories', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$taxonomies = Term_Query::get_taxonomy_options();

		$this->add_control(
			'loopkit_taxonomy',
			array(
				'label'   => esc_html__( 'Show', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'product_cat',
				'options' => $taxonomies,
			)
		);

		$this->add_control(
			'loopkit_term_scope',
			array(
				'label'   => esc_html__( 'Which ones', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'      => esc_html__( 'All of them', 'loopkit-product-carousel' ),
					'top'      => esc_html__( 'Top level only', 'loopkit-product-carousel' ),
					'children' => esc_html__( 'Children of one category', 'loopkit-product-carousel' ),
					'manual'   => esc_html__( 'The ones I choose', 'loopkit-product-carousel' ),
				),
			)
		);

		$this->add_control(
			'loopkit_term_parent',
			array(
				'label'     => esc_html__( 'Parent category', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $this->loopkit_get_term_options( 'product_cat', 'term_id' ),
				'condition' => array( 'loopkit_term_scope' => 'children' ),
			)
		);

		$this->add_control(
			'loopkit_terms',
			array(
				'label'       => esc_html__( 'Categories', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->loopkit_get_term_options( 'product_cat', 'term_id' ),
				'condition'   => array( 'loopkit_term_scope' => 'manual' ),
				'description' => esc_html__( 'Pair this with the ordering below to show them in the order you chose.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_term_limit',
			array(
				'label'   => esc_html__( 'Categories to show', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => Term_Query::MAX_LIMIT,
			)
		);

		$this->add_control(
			'loopkit_term_orderby',
			array(
				'label'   => esc_html__( 'Order by', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'name',
				'options' => Term_Query::get_orderby_options(),
			)
		);

		$this->add_control(
			'loopkit_term_order',
			array(
				'label'     => esc_html__( 'Order', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ASC',
				'options'   => array(
					'ASC'  => esc_html__( 'Ascending', 'loopkit-product-carousel' ),
					'DESC' => esc_html__( 'Descending', 'loopkit-product-carousel' ),
				),
				'condition' => array( 'loopkit_term_orderby!' => 'include' ),
			)
		);

		$this->add_control(
			'loopkit_term_hide_empty',
			array(
				'label'        => esc_html__( 'Hide empty categories', 'loopkit-product-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'A category with no products links to an empty page, so this is on by default.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_term_require_image',
			array(
				'label'        => esc_html__( 'Only categories with an image', 'loopkit-product-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Register the card section.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	protected function register_term_card_controls() {
		$this->start_controls_section(
			'loopkit_section_term_card',
			array(
				'label' => esc_html__( 'Card', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loopkit_term_show_image',
			array(
				'label'        => esc_html__( 'Show image', 'loopkit-product-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'loopkit_term_image_size',
			array(
				'label'     => esc_html__( 'Image size', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'woocommerce_thumbnail',
				'options'   => array(
					'thumbnail'             => esc_html__( 'Thumbnail', 'loopkit-product-carousel' ),
					'medium'                => esc_html__( 'Medium', 'loopkit-product-carousel' ),
					'medium_large'          => esc_html__( 'Medium large', 'loopkit-product-carousel' ),
					'large'                 => esc_html__( 'Large', 'loopkit-product-carousel' ),
					'woocommerce_thumbnail' => esc_html__( 'WooCommerce thumbnail', 'loopkit-product-carousel' ),
					'full'                  => esc_html__( 'Full', 'loopkit-product-carousel' ),
				),
				'condition' => array( 'loopkit_term_show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_term_tag',
			array(
				'label'   => esc_html__( 'Name HTML tag', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
			)
		);

		$this->add_control(
			'loopkit_term_show_count',
			array(
				'label'        => esc_html__( 'Show product count', 'loopkit-product-carousel' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The term query settings these controls describe.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array
	 */
	protected function loopkit_get_term_query_settings( array $settings ) {
		return Term_Query::widget_settings( $settings );
	}

	/**
	 * The card settings these controls describe.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array
	 */
	protected function loopkit_get_term_card_settings( array $settings ) {
		return Term_Card_Renderer::widget_settings( $settings );
	}
}
