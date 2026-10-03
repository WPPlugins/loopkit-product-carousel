<?php
/**
 * Style controls.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Everything on the Style tab.
 *
 * Typography and border groups target their element directly, so Elementor's own
 * generated stylesheet does the work. Values the plugin's CSS reasons about —
 * control sizes, bullet colours, focus rings — go through custom properties on
 * the wrapper instead, which is what lets them change without a re-render.
 *
 * Colour and typography controls inherit Elementor's Global Colors and Global
 * Fonts, so a carousel picks up the site's design system with nothing set.
 *
 * @since 1.0.0
 */
trait Style_Controls {

	/**
	 * Register every style section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_style_controls() {
		$this->register_card_style_controls();
		$this->register_image_style_controls();
		$this->register_text_style_controls();
		$this->register_rating_style_controls();
		$this->register_badge_style_controls();
		$this->register_button_style_controls();
		$this->register_description_style_controls();
		$this->register_navigation_style_controls();
	}

	/**
	 * The card container.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_card_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_card',
			array(
				'label' => esc_html__( 'Card', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'loopkit_card_background',
			array(
				'label'     => esc_html__( 'Background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-card-background: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_card_padding',
			array(
				'label'      => esc_html__( 'Content padding', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 64,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-card-padding: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_card_element_gap',
			array(
				'label'      => esc_html__( 'Space between elements', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-card-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_card_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'loopkit_card_border',
				'selector' => '{{WRAPPER}} .loopkit-card',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'loopkit_card_shadow',
				'selector' => '{{WRAPPER}} .loopkit-card',
			)
		);

		$this->add_control(
			'loopkit_overlay_background',
			array(
				'label'       => esc_html__( 'Hover overlay', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::COLOR,
				'separator'   => 'before',
				'description' => esc_html__( 'Only visible when an element sits in the hover overlay zone.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-card-overlay: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The product image.
	 *
	 * Ratio and fit are the two that matter most: a catalogue whose photographs
	 * were not shot to one shape will otherwise produce a ragged row of cards,
	 * and no amount of typography fixes that.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_image_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_image',
			array(
				'label' => esc_html__( 'Image', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'loopkit_image_ratio',
			array(
				'label'       => esc_html__( 'Shape', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '1 / 1',
				'options'     => array(
					'var(--loopkit-image-natural, auto)' => esc_html__( 'Original proportions', 'loopkit-product-carousel' ),
					'1 / 1'                              => esc_html__( 'Square', 'loopkit-product-carousel' ),
					'4 / 3'                              => esc_html__( 'Landscape (4:3)', 'loopkit-product-carousel' ),
					'3 / 2'                              => esc_html__( 'Landscape (3:2)', 'loopkit-product-carousel' ),
					'16 / 9'                             => esc_html__( 'Wide (16:9)', 'loopkit-product-carousel' ),
					'3 / 4'                              => esc_html__( 'Portrait (3:4)', 'loopkit-product-carousel' ),
				),
				'description' => esc_html__( 'Square by default, so every card is the same height whatever shape the photographs are. Choose original proportions to let each image keep its own.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-image-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_image_fit',
			array(
				'label'       => esc_html__( 'Fit', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'cover',
				'options'     => array(
					'cover'   => esc_html__( 'Fill the shape (may crop)', 'loopkit-product-carousel' ),
					'contain' => esc_html__( 'Fit inside (may letterbox)', 'loopkit-product-carousel' ),
				),
				'condition'   => array( 'loopkit_image_ratio!' => 'var(--loopkit-image-natural, auto)' ),
				'description' => esc_html__( 'Choose "fit inside" for products photographed on a white background, where cropping would cut the product.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-image-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_image_background',
			array(
				'label'       => esc_html__( 'Background', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Sits behind transparent images, and shows in the letterboxed area when the fit is "fit inside".', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-image-background: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_image_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-image-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_image_inset',
			array(
				'label'       => esc_html__( 'Inset', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'description' => esc_html__( 'Padding around the image, so it sits inside the card rather than running to its edges.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-image-inset: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'loopkit_image_border',
				'selector' => '{{WRAPPER}} .loopkit-card__image-media',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Title and price.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_text_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_text',
			array(
				'label' => esc_html__( 'Text', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'loopkit_title_heading',
			array(
				'label' => esc_html__( 'Title', 'loopkit-product-carousel' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'loopkit_title_typography',
				'selector' => '{{WRAPPER}} .loopkit-card__title',
			)
		);

		$this->start_controls_tabs( 'loopkit_title_colors' );

		$this->start_controls_tab(
			'loopkit_title_color_normal',
			array( 'label' => esc_html__( 'Normal', 'loopkit-product-carousel' ) )
		);

		$this->add_control(
			'loopkit_title_color',
			array(
				'label'     => esc_html__( 'Colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__title, {{WRAPPER}} .loopkit-card__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'loopkit_title_color_hover',
			array( 'label' => esc_html__( 'Hover', 'loopkit-product-carousel' ) )
		);

		$this->add_control(
			'loopkit_title_color_hovered',
			array(
				'label'     => esc_html__( 'Colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card:hover .loopkit-card__link, {{WRAPPER}} .loopkit-card:focus-within .loopkit-card__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'loopkit_price_heading',
			array(
				'label'     => esc_html__( 'Price', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'loopkit_price_typography',
				'selector' => '{{WRAPPER}} .loopkit-card__price',
			)
		);

		$this->add_control(
			'loopkit_price_color',
			array(
				'label'     => esc_html__( 'Colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_price_sale_color',
			array(
				'label'       => esc_html__( 'Original price colour', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'The struck-through price shown on sale products.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-card__price del' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The star rating.
	 *
	 * LoopKit draws its own stars rather than relying on WooCommerce's icon
	 * font, so these colours apply whether or not WooCommerce's stylesheet is
	 * loaded on the page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_rating_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_rating',
			array(
				'label' => esc_html__( 'Rating', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'loopkit_rating_color',
			array(
				'label'     => esc_html__( 'Star colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-rating-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_rating_empty_color',
			array(
				'label'       => esc_html__( 'Empty star colour', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'The unfilled part of the rating. Left empty it is a faded version of the surrounding text colour.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-rating-empty-color: {{VALUE}}; --loopkit-rating-empty-opacity: 1;',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_rating_size',
			array(
				'label'      => esc_html__( 'Star size', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 40,
					),
					'em' => array(
						'min'  => 0.5,
						'max'  => 3,
						'step' => 0.05,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-rating-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_rating_align',
			array(
				'label'     => esc_html__( 'Alignment', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'  => array(
						'title' => esc_html__( 'Left', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Centre', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => esc_html__( 'Right', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__rating' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Sale and stock badges.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_badge_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_badges',
			array(
				'label' => esc_html__( 'Badges', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'loopkit_badge_typography',
				'selector' => '{{WRAPPER}} .loopkit-card__sale-badge, {{WRAPPER}} .loopkit-card__stock-badge',
			)
		);

		$this->add_control(
			'loopkit_sale_badge_background',
			array(
				'label'     => esc_html__( 'Sale background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-sale-badge-background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_sale_badge_color',
			array(
				'label'     => esc_html__( 'Sale text', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-sale-badge-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_stock_badge_background',
			array(
				'label'     => esc_html__( 'Stock background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-stock-badge-background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_stock_badge_color',
			array(
				'label'     => esc_html__( 'Stock text', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-stock-badge-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_badge_offset',
			array(
				'label'      => esc_html__( 'Distance from edge', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-badge-offset: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_badge_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 24,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-badge-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The add to cart control.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_button_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_button',
			array(
				'label' => esc_html__( 'Button', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'loopkit_button_typography',
				'selector' => '{{WRAPPER}} .loopkit-card__add-to-cart',
			)
		);

		$this->start_controls_tabs( 'loopkit_button_tabs' );

		$this->start_controls_tab(
			'loopkit_button_normal',
			array( 'label' => esc_html__( 'Normal', 'loopkit-product-carousel' ) )
		);

		$this->add_control(
			'loopkit_button_color',
			array(
				'label'     => esc_html__( 'Text', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_button_background',
			array(
				'label'     => esc_html__( 'Background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'loopkit_button_hover',
			array( 'label' => esc_html__( 'Hover', 'loopkit-product-carousel' ) )
		);

		$this->add_control(
			'loopkit_button_color_hover',
			array(
				'label'     => esc_html__( 'Text', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart:hover, {{WRAPPER}} .loopkit-card__add-to-cart:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_button_background_hover',
			array(
				'label'     => esc_html__( 'Background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart:hover, {{WRAPPER}} .loopkit-card__add-to-cart:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'loopkit_button_padding',
			array(
				'label'      => esc_html__( 'Padding', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_button_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-card__add-to-cart' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'loopkit_button_border',
				'selector' => '{{WRAPPER}} .loopkit-card__add-to-cart',
			)
		);

		$this->add_control(
			'loopkit_button_align',
			array(
				'label'     => esc_html__( 'Width', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'stretch',
				'options'   => array(
					'stretch'    => esc_html__( 'Full width', 'loopkit-product-carousel' ),
					'flex-start' => esc_html__( 'Fit to text', 'loopkit-product-carousel' ),
					'center'     => esc_html__( 'Fit, centred', 'loopkit-product-carousel' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-button-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The short description.
	 *
	 * Its own section rather than a heading inside Text: it is the one card
	 * element that is usually off, and when it is on it needs more room than a
	 * colour and a font.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_description_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_description',
			array(
				'label' => esc_html__( 'Short description', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'loopkit_description_typography',
				'selector' => '{{WRAPPER}} .loopkit-card__short-description',
			)
		);

		$this->add_control(
			'loopkit_description_color',
			array(
				'label'     => esc_html__( 'Colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__short-description' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_description_align',
			array(
				'label'     => esc_html__( 'Alignment', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'   => array(
						'title' => esc_html__( 'Left', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => esc_html__( 'Centre', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => esc_html__( 'Right', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => esc_html__( 'Justified', 'loopkit-product-carousel' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-card__short-description' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_description_spacing',
			array(
				'label'      => esc_html__( 'Space above', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-card__short-description' => 'margin-block-start: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Arrows, pagination and the focus ring.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_navigation_style_controls() {
		$this->start_controls_section(
			'loopkit_section_style_navigation',
			array(
				'label' => esc_html__( 'Navigation', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'loopkit_control_size',
			array(
				'label'      => esc_html__( 'Arrow size', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 80,
					),
				),
				'condition'  => array( 'loopkit_arrows' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-control-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_control_color',
			array(
				'label'     => esc_html__( 'Arrow colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_arrows' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-control-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_control_background',
			array(
				'label'     => esc_html__( 'Arrow background', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_arrows' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-control-background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_control_color_hover',
			array(
				'label'     => esc_html__( 'Arrow colour on hover', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_arrows' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel__arrow:hover, {{WRAPPER}} .loopkit-carousel__arrow:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_control_background_hover',
			array(
				'label'     => esc_html__( 'Arrow background on hover', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_arrows' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel__arrow:hover, {{WRAPPER}} .loopkit-carousel__arrow:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_arrow_weight',
			array(
				'label'      => esc_html__( 'Arrow thickness', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 1,
						'max'  => 6,
						'step' => 0.5,
					),
				),
				'condition'  => array( 'loopkit_arrows' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-arrow-weight: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_control_radius',
			array(
				'label'      => esc_html__( 'Arrow corner radius', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'condition'  => array( 'loopkit_arrows' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel__arrow' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'loopkit_control_border',
				'selector'  => '{{WRAPPER}} .loopkit-carousel__arrow',
				'condition' => array( 'loopkit_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_bullet_color',
			array(
				'label'     => esc_html__( 'Dot colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'condition' => array( 'loopkit_pagination!' => 'none' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-bullet-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_bullet_active_color',
			array(
				'label'     => esc_html__( 'Active dot colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_pagination!' => 'none' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-bullet-active-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_bullet_size',
			array(
				'label'      => esc_html__( 'Dot size', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 4,
						'max' => 24,
					),
				),
				'condition'  => array( 'loopkit_pagination' => 'bullets' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-bullet-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_pagination_offset',
			array(
				'label'      => esc_html__( 'Space above pagination', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 64,
					),
				),
				'condition'  => array( 'loopkit_pagination!' => 'none' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-pagination-offset: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_progress_height',
			array(
				'label'      => esc_html__( 'Progress bar height', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 16,
					),
				),
				'condition'  => array( 'loopkit_pagination' => 'progressbar' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-progress-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_focus_ring_color',
			array(
				'label'       => esc_html__( 'Focus ring', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::COLOR,
				'separator'   => 'before',
				'description' => esc_html__( 'The outline keyboard users see. It is never removed, only recoloured.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-focus-ring-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}
}
