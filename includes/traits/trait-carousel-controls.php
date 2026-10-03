<?php
/**
 * Carousel behaviour controls.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;
use LoopKit\Render\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Layout, navigation and autoplay controls.
 *
 * Columns and gap are written straight into CSS custom properties through
 * Elementor's own generated stylesheet, so changing them — or crossing a
 * breakpoint — never re-initialises the carousel. Everything else is behaviour
 * and reaches Swiper through {@see Renderer::get_carousel_options()}.
 *
 * @since 1.0.0
 */
trait Carousel_Controls {

	/**
	 * Register the layout section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_layout_controls() {
		$this->start_controls_section(
			'loopkit_section_layout',
			array(
				'label' => esc_html__( 'Layout', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'loopkit_columns',
			array(
				'label'          => esc_html__( 'Columns', 'loopkit-product-carousel' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array(
					'px' => array(
						'min'  => 1,
						'max'  => 8,
						'step' => 1,
					),
				),
				'default'        => array( 'size' => 4 ),
				'tablet_default' => array( 'size' => 3 ),
				'mobile_default' => array( 'size' => 1 ),
				'selectors'      => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-columns: {{SIZE}};',
				),
			)
		);

		$this->add_responsive_control(
			'loopkit_gap',
			array(
				'label'      => esc_html__( 'Gap', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array(
						'min' => 0,
						'max' => 96,
					),
					'rem' => array(
						'min'  => 0,
						'max'  => 6,
						'step' => 0.25,
					),
				),
				'default'    => array(
					'size' => 24,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_label',
			array(
				'label'       => esc_html__( 'Accessible label', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Products', 'loopkit-product-carousel' ),
				'description' => esc_html__( 'Names the carousel for screen reader users, for example "Best sellers". Every carousel on a page should have a different one.', 'loopkit-product-carousel' ),
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Register the navigation and autoplay section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_carousel_controls() {
		$this->start_controls_section(
			'loopkit_section_carousel',
			array(
				'label' => esc_html__( 'Carousel', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loopkit_arrows',
			array(
				'label'   => esc_html__( 'Arrows', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'loopkit_arrow_style',
			array(
				'label'     => esc_html__( 'Arrow style', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'chevron',
				'options'   => array(
					'chevron' => esc_html__( 'Chevron', 'loopkit-product-carousel' ),
					'arrow'   => esc_html__( 'Arrow', 'loopkit-product-carousel' ),
					'caret'   => esc_html__( 'Caret', 'loopkit-product-carousel' ),
					'circle'  => esc_html__( 'Circle', 'loopkit-product-carousel' ),
					'square'  => esc_html__( 'Square', 'loopkit-product-carousel' ),
					'minimal' => esc_html__( 'Minimal', 'loopkit-product-carousel' ),
				),
				'condition' => array( 'loopkit_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_arrow_position',
			array(
				'label'     => esc_html__( 'Arrow position', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'outside',
				'options'   => array(
					'outside'       => esc_html__( 'Outside', 'loopkit-product-carousel' ),
					'inside'        => esc_html__( 'Inside', 'loopkit-product-carousel' ),
					'top-right'     => esc_html__( 'Above, right', 'loopkit-product-carousel' ),
					'top-split'     => esc_html__( 'Above, split', 'loopkit-product-carousel' ),
					'bottom-center' => esc_html__( 'Below, centred', 'loopkit-product-carousel' ),
					'bottom-split'  => esc_html__( 'Below, split', 'loopkit-product-carousel' ),
				),
				'condition' => array( 'loopkit_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_pagination',
			array(
				'label'     => esc_html__( 'Pagination', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bullets',
				'options'   => array(
					'none'        => esc_html__( 'None', 'loopkit-product-carousel' ),
					'bullets'     => esc_html__( 'Dots', 'loopkit-product-carousel' ),
					'fraction'    => esc_html__( 'Fraction', 'loopkit-product-carousel' ),
					'progressbar' => esc_html__( 'Progress bar', 'loopkit-product-carousel' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'loopkit_drag',
			array(
				'label'     => esc_html__( 'Drag to scroll', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'loopkit_free_mode',
			array(
				'label'     => esc_html__( 'Free scrolling', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'loopkit_drag' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_resistance',
			array(
				'label'       => esc_html__( 'Edge resistance', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 5,
					),
				),
				'default'     => array(
					'size' => 85,
					'unit' => '%',
				),
				'condition'   => array( 'loopkit_drag' => 'yes' ),
				'description' => esc_html__( 'How far a drag stretches past the first or last product. Lower feels firmer; zero stops dead at the edge.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_loop',
			array(
				'label'   => esc_html__( 'Loop', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->add_control(
			'loopkit_autoplay',
			array(
				'label'       => esc_html__( 'Autoplay', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'separator'   => 'before',
				'description' => esc_html__( 'A visible pause button is always added, and autoplay is switched off for visitors who ask for reduced motion.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_autoplay_delay',
			array(
				'label'      => esc_html__( 'Autoplay delay', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'ms' ),
				'range'      => array(
					'ms' => array(
						'min'  => 1000,
						'max'  => 30000,
						'step' => 500,
					),
				),
				'default'    => array(
					'size' => 5000,
					'unit' => 'ms',
				),
				'condition'  => array( 'loopkit_autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_pause_on_hover',
			array(
				'label'     => esc_html__( 'Pause on hover', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'loopkit_autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'loopkit_speed',
			array(
				'label'      => esc_html__( 'Transition speed', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'ms' ),
				'range'      => array(
					'ms' => array(
						'min'  => 0,
						'max'  => 5000,
						'step' => 50,
					),
				),
				'default'    => array(
					'size' => 500,
					'unit' => 'ms',
				),
				'separator'  => 'before',
			)
		);

		$this->end_controls_section();
	}
}
