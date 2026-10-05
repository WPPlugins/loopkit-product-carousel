<?php
/**
 * The category carousel widget.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Widgets;

use Elementor\Widget_Base;
use LoopKit\Assets;
use LoopKit\Elementor;
use LoopKit\Query\Term_Query;
use LoopKit\Render\Renderer;
use LoopKit\Render\Term_Card_Renderer;
use LoopKit\Traits\Carousel_Controls;
use LoopKit\Traits\Motion_Controls;
use LoopKit\Traits\Style_Controls;
use LoopKit\Traits\Term_Query_Controls;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widget that renders a carousel of product categories or brands.
 *
 * Shares the product carousel's shell, motion and styling: the slides hold a
 * term card instead of a product card, and everything around them is the same
 * code, so the two widgets cannot drift apart in behaviour or accessibility.
 *
 * @since 1.1.0
 */
class Term_Carousel_Widget extends Widget_Base {

	use Term_Query_Controls;
	use Carousel_Controls;
	use Motion_Controls;
	use Style_Controls;

	/**
	 * The carousel shell renderer.
	 *
	 * @since 1.1.0
	 * @var   Renderer|null
	 */
	private $loopkit_renderer = null;

	/**
	 * The term card renderer.
	 *
	 * @since 1.1.0
	 * @var   Term_Card_Renderer|null
	 */
	private $loopkit_cards = null;

	/**
	 * The term query.
	 *
	 * @since 1.1.0
	 * @var   Term_Query|null
	 */
	private $loopkit_query = null;

	/**
	 * The carousel renderer, built on first use.
	 *
	 * @since 1.1.0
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
	 * The card renderer, built on first use.
	 *
	 * @since 1.1.0
	 *
	 * @return Term_Card_Renderer
	 */
	protected function get_card_renderer() {
		if ( null === $this->loopkit_cards ) {
			$this->loopkit_cards = new Term_Card_Renderer();
		}

		return $this->loopkit_cards;
	}

	/**
	 * The term query, built on first use.
	 *
	 * @since 1.1.0
	 *
	 * @return Term_Query
	 */
	protected function get_term_query() {
		if ( null === $this->loopkit_query ) {
			$this->loopkit_query = new Term_Query();
		}

		return $this->loopkit_query;
	}

	/**
	 * The widget's machine name, used in Elementor's saved data.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_name() {
		return 'loopkit-category-carousel';
	}

	/**
	 * The widget's label in the Elementor panel.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Category Carousel', 'loopkit-product-carousel' );
	}

	/**
	 * The widget's panel icon.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-categories';
	}

	/**
	 * Panel categories this widget appears in.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( Elementor::CATEGORY );
	}

	/**
	 * Search terms that surface this widget in the panel.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'category', 'categories', 'brand', 'carousel', 'slider', 'shop', 'loopkit' );
	}

	/**
	 * Scripts this widget depends on.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( Assets::FRONTEND_SCRIPT );
	}

	/**
	 * Styles this widget depends on.
	 *
	 * @since 1.1.0
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( Assets::FRONTEND_STYLE );
	}

	/**
	 * Register the widget's controls.
	 *
	 * The style sections are the ones a term card can actually use: badges,
	 * rating, button and short description belong to products.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_term_query_controls();
		$this->register_term_card_controls();
		$this->register_layout_controls();
		$this->register_carousel_controls();
		$this->register_motion_controls();
		$this->register_card_style_controls();
		$this->register_image_style_controls();
		$this->register_text_style_controls();
		$this->register_navigation_style_controls();
	}

	/**
	 * Render the widget on the frontend.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$terms    = $this->get_term_query()->get_terms( $this->loopkit_get_term_query_settings( $settings ) );

		if ( empty( $terms ) ) {
			return;
		}

		$cards = array();
		$card  = $this->loopkit_get_term_card_settings( $settings );

		foreach ( $terms as $term ) {
			$cards[] = $this->get_card_renderer()->render( $term, $card );
		}

		$html = $this->get_renderer()->render_cards( $cards, $settings );

		if ( '' === $html ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The renderers escape every dynamic value as they assemble this markup. Running wp_kses here would strip the CSS custom properties the layout and stagger depend on.
		echo $html;
	}

	/**
	 * Render the widget in the Elementor canvas.
	 *
	 * Must stay equivalent in output to {@see Term_Carousel_Widget::render()}:
	 * a preview that differs from the page is a bug, not a limitation.
	 *
	 * @since 1.1.0
	 *
	 * @return void
	 */
	protected function content_template() {
		$template  = '<# var loopkitTag = settings.loopkit_term_tag || \'h3\';';
		$template .= ' var loopkitShowImage = \'yes\' === settings.loopkit_term_show_image;';
		$template .= ' var loopkitShowCount = \'yes\' === settings.loopkit_term_show_count; #>';
		$template .= $this->get_card_renderer()->get_template();

		$markup = $this->get_renderer()->build_template(
			'( window.LoopKitPreview && window.LoopKitPreview.terms ) ? window.LoopKitPreview.terms( view ) : []',
			'term',
			esc_html__( 'No categories match this query yet.', 'loopkit-product-carousel' ),
			$template
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A Backbone template built by the renderers, which escape at construction. Escaping again would destroy the {{ }} and <# #> delimiters and break live editing.
		echo $markup;
	}
}
