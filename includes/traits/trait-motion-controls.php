<?php
/**
 * Motion controls.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Easing, hover effects and entrance motion.
 *
 * Every value here lands in a CSS custom property on the wrapper, so changing
 * one is a variable update rather than a re-render, and the whole set collapses
 * automatically under `prefers-reduced-motion` because the tokens do.
 *
 * @since 1.0.0
 */
trait Motion_Controls {

	/**
	 * The easing curves offered, mapped to their CSS values.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	protected function loopkit_get_easing_map() {
		return array(
			'smooth'    => 'cubic-bezier(0.22, 1, 0.36, 1)',
			'snappy'    => 'cubic-bezier(0.16, 1, 0.3, 1)',
			'gentle'    => 'cubic-bezier(0.33, 1, 0.68, 1)',
			'standard'  => 'cubic-bezier(0.65, 0, 0.35, 1)',
			'overshoot' => 'cubic-bezier(0.34, 1.56, 0.64, 1)',
			'linear'    => 'linear',
		);
	}

	/**
	 * Register the motion section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_motion_controls() {
		$this->start_controls_section(
			'loopkit_section_motion',
			array(
				'label' => esc_html__( 'Motion', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loopkit_hover_effect',
			array(
				'label'       => esc_html__( 'Hover effect', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'zoom',
				'options'     => array(
					'none'     => esc_html__( 'None', 'loopkit-product-carousel' ),
					'zoom'     => esc_html__( 'Zoom image', 'loopkit-product-carousel' ),
					'lift'     => esc_html__( 'Lift card', 'loopkit-product-carousel' ),
					'tilt'     => esc_html__( 'Tilt', 'loopkit-product-carousel' ),
					'overlay'  => esc_html__( 'Overlay fade', 'loopkit-product-carousel' ),
					'slide-up' => esc_html__( 'Slide content up', 'loopkit-product-carousel' ),
					'border'   => esc_html__( 'Draw border', 'loopkit-product-carousel' ),
				),
				'description' => esc_html__( 'Every effect also runs on keyboard focus, so it is never mouse-only.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_zoom_scale',
			array(
				'label'      => esc_html__( 'Zoom amount', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min'  => 100,
						'max'  => 130,
						'step' => 1,
					),
				),
				'default'    => array(
					'size' => 106,
					'unit' => '%',
				),
				'condition'  => array( 'loopkit_hover_effect' => 'zoom' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-zoom-scale: calc({{SIZE}} / 100);',
				),
			)
		);

		$this->add_control(
			'loopkit_lift_distance',
			array(
				'label'      => esc_html__( 'Lift distance', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 32,
					),
				),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'condition'  => array( 'loopkit_hover_effect' => 'lift' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-lift-distance: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_tilt_angle',
			array(
				'label'      => esc_html__( 'Tilt angle', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'deg' ),
				'range'      => array(
					'deg' => array(
						'min'  => 0,
						'max'  => 12,
						'step' => 0.5,
					),
				),
				'default'    => array(
					'size' => 4,
					'unit' => 'deg',
				),
				'condition'  => array( 'loopkit_hover_effect' => 'tilt' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-tilt-angle: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_slide_distance',
			array(
				'label'      => esc_html__( 'Slide distance', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'condition'  => array( 'loopkit_hover_effect' => 'slide-up' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-slide-distance: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_draw_color',
			array(
				'label'     => esc_html__( 'Border colour', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'loopkit_hover_effect' => 'border' ),
				'selectors' => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-draw-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_draw_width',
			array(
				'label'      => esc_html__( 'Border width', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 8,
					),
				),
				'default'    => array(
					'size' => 2,
					'unit' => 'px',
				),
				'condition'  => array( 'loopkit_hover_effect' => 'border' ),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-draw-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_easing',
			array(
				'label'     => esc_html__( 'Easing', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'smooth',
				'separator' => 'before',
				'options'   => array(
					'smooth'    => esc_html__( 'Smooth', 'loopkit-product-carousel' ),
					'snappy'    => esc_html__( 'Snappy', 'loopkit-product-carousel' ),
					'gentle'    => esc_html__( 'Gentle', 'loopkit-product-carousel' ),
					'standard'  => esc_html__( 'Standard', 'loopkit-product-carousel' ),
					'overshoot' => esc_html__( 'Overshoot', 'loopkit-product-carousel' ),
					'linear'    => esc_html__( 'Linear', 'loopkit-product-carousel' ),
					'custom'    => esc_html__( 'Custom', 'loopkit-product-carousel' ),
				),
			)
		);

		foreach ( $this->loopkit_get_easing_map() as $name => $curve ) {
			$this->add_control(
				'loopkit_easing_' . $name,
				array(
					'type'      => Controls_Manager::HIDDEN,
					'default'   => $curve,
					'condition' => array( 'loopkit_easing' => $name ),
					'selectors' => array(
						'{{WRAPPER}} .loopkit-carousel' => '--loopkit-transition-easing: ' . $curve . ';',
					),
				)
			);
		}

		$this->add_control(
			'loopkit_easing_custom',
			array(
				'label'       => esc_html__( 'Custom curve', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'cubic-bezier(0.22, 1, 0.36, 1)',
				'placeholder' => 'cubic-bezier(0.22, 1, 0.36, 1)',
				'condition'   => array( 'loopkit_easing' => 'custom' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-transition-easing: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'loopkit_hover_duration',
			array(
				'label'      => esc_html__( 'Hover duration', 'loopkit-product-carousel' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'ms' ),
				'range'      => array(
					'ms' => array(
						'min'  => 0,
						'max'  => 1200,
						'step' => 25,
					),
				),
				'default'    => array(
					'size' => 400,
					'unit' => 'ms',
				),
				'selectors'  => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-transition-duration: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'loopkit_stagger_step',
			array(
				'label'       => esc_html__( 'Entrance stagger', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'ms' ),
				'range'       => array(
					'ms' => array(
						'min'  => 0,
						'max'  => 300,
						'step' => 10,
					),
				),
				'default'     => array(
					'size' => 60,
					'unit' => 'ms',
				),
				'separator'   => 'before',
				'description' => esc_html__( 'Delay between each card as the carousel scrolls into view. Zero reveals them together.', 'loopkit-product-carousel' ),
				'selectors'   => array(
					'{{WRAPPER}} .loopkit-carousel' => '--loopkit-stagger-step: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}
}
