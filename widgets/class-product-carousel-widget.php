<?php
/**
 * The product carousel widget.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Widgets;

use Elementor\Widget_Base;
use LoopKit\Assets;
use LoopKit\Elementor;
use LoopKit\Render\Renderer;
use LoopKit\Traits\Card_Controls;
use LoopKit\Traits\Carousel_Controls;
use LoopKit\Traits\Motion_Controls;
use LoopKit\Traits\Query_Controls;
use LoopKit\Traits\Style_Controls;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widget that renders a WooCommerce product carousel.
 *
 * This class owns identity and asset dependencies only. Controls arrive through
 * traits and markup through the renderer, so the class stays short.
 *
 * @since 1.0.0
 */
class Product_Carousel_Widget extends Widget_Base {

	use Query_Controls;
	use Card_Controls;
	use Carousel_Controls;
	use Motion_Controls;
	use Style_Controls;

	/**
	 * The renderer that produces all of this widget's markup.
	 *
	 * @since 1.0.0
	 * @var   Renderer|null
	 */
	private $loopkit_renderer = null;

	/**
	 * The renderer, built on first use.
	 *
	 * @since 1.0.0
	 *
	 * @return Renderer
	 */
	protected function get_renderer() {
		if ( null === $this->loopkit_renderer ) {
			$this->loopkit_renderer = new Renderer();
		}

		return $this->loopkit_renderer;
	}

	/**
	 * The widget's machine name, used in Elementor's saved data.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'loopkit-product-carousel';
	}

	/**
	 * The widget's label in the Elementor panel.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Product Carousel', 'loopkit-product-carousel' );
	}

	/**
	 * The widget's panel icon.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-slider-push';
	}

	/**
	 * Panel categories this widget appears in.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( Elementor::CATEGORY );
	}

	/**
	 * Search terms that surface this widget in the panel.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'product', 'carousel', 'slider', 'shop', 'loopkit' );
	}

	/**
	 * Scripts this widget depends on.
	 *
	 * Returning the handle here is what keeps the bundle off pages that do not
	 * contain a carousel.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( Assets::FRONTEND_SCRIPT );
	}

	/**
	 * Styles this widget depends on.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( Assets::FRONTEND_STYLE );
	}

	/**
	 * Register the widget's controls.
	 *
	 * Control definitions live in the traits under `includes/traits/`. The widget
	 * itself defines no controls, which is what keeps this class short as the
	 * panel grows.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_query_controls();
		$this->register_card_controls();
		$this->register_layout_controls();
		$this->register_carousel_controls();
		$this->register_motion_controls();
		$this->register_style_controls();
	}

	/**
	 * Render the widget on the frontend.
	 *
	 * Markup is produced by the renderer, never by this class.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function render() {
		$html = $this->get_renderer()->render( $this->get_settings_for_display() );

		if ( '' === $html ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes every dynamic value as it assembles this markup. Running wp_kses here would strip the CSS custom properties the layout and stagger depend on.
		echo $html;
	}

	/**
	 * Render the widget in the Elementor canvas.
	 *
	 * This Backbone template is what makes control changes appear without a page
	 * reload, and it must stay equivalent in output to
	 * {@see Product_Carousel_Widget::render()}.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function content_template() {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A Backbone template built by Renderer, which escapes at construction. Escaping again would destroy the {{ }} and <# #> delimiters and break live editing.
		echo $this->get_renderer()->get_template();
	}
}
