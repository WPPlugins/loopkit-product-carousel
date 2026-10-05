<?php
/**
 * Elementor integration.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

use Elementor\Elements_Manager;
use Elementor\Widgets_Manager;
use LoopKit\Widgets\Product_Carousel_Widget;
use LoopKit\Widgets\Term_Carousel_Widget;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the LoopKit widget category and its widgets.
 *
 * Every hook used here is public Elementor API and has existed since 3.5.
 * Registration is additionally guarded on the minimum Elementor version so a
 * downgrade cannot produce a fatal.
 *
 * @since 1.0.0
 */
class Elementor {

	/**
	 * Slug of the widget category shown in the Elementor panel.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const CATEGORY = 'loopkit';

	/**
	 * Register the Elementor hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		if ( ! $this->is_supported() ) {
			return;
		}

		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	/**
	 * Whether the active Elementor version is supported.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_supported() {
		return defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, LOOPKIT_MIN_ELEMENTOR, '>=' );
	}

	/**
	 * Add the LoopKit category to the Elementor panel.
	 *
	 * @since 1.0.0
	 *
	 * @param Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function register_category( Elements_Manager $elements_manager ) {
		$elements_manager->add_category(
			self::CATEGORY,
			array(
				'title' => esc_html__( 'LoopKit', 'loopkit-product-carousel' ),
				'icon'  => 'eicon-slider-push',
			)
		);
	}

	/**
	 * Register every LoopKit widget.
	 *
	 * @since 1.0.0
	 *
	 * @param Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widgets( Widgets_Manager $widgets_manager ) {
		foreach ( $this->get_widget_classes() as $widget_class ) {
			if ( class_exists( $widget_class ) ) {
				$widgets_manager->register( new $widget_class() );
			}
		}
	}

	/**
	 * The widget classes this plugin provides.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Fully qualified class names.
	 */
	public function get_widget_classes() {
		/**
		 * Filters the list of widget classes LoopKit registers with Elementor.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $classes Fully qualified widget class names.
		 */
		return (array) apply_filters(
			'loopkit_widget_classes',
			array(
				Product_Carousel_Widget::class,
				Term_Carousel_Widget::class,
			)
		);
	}
}
