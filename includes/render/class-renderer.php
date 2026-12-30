<?php
/**
 * Carousel rendering.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Render;

use LoopKit\Card\Card_Renderer;
use LoopKit\Card\Element;
use LoopKit\Query\Product_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Turns widget settings into a carousel.
 *
 * The widget collects settings and hands them here; this class owns every piece
 * of markup. A future Gutenberg block reuses it unchanged.
 *
 * Two things are deliberate and worth knowing before changing anything here.
 *
 * Columns and gaps are CSS only. They are expressed as custom properties on the
 * wrapper and consumed by a `calc()` on the slide width, never passed to Swiper
 * as `slidesPerView` or `breakpoints`. Swiper runs with `slidesPerView: 'auto'`
 * and measures whatever the CSS produced. That means changing columns in the
 * editor, or crossing a breakpoint, is a variable update rather than a carousel
 * re-initialisation, and Elementor's own generated CSS drives the responsive
 * values for free.
 *
 * Off-screen slides are not marked `inert` here. Until the script runs the track
 * is an ordinary horizontal scroller and every slide is legitimately reachable;
 * marking them inert server-side would hide content from anyone whose script
 * failed to load. The frontend applies `inert` once Swiper is initialised.
 *
 * @since 1.0.0
 */
class Renderer {

	/**
	 * Registry key the frontend script initialises this markup with.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ENGINE = 'swiper';

	/**
	 * Permitted arrow styles.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const ARROW_STYLES = array( 'chevron', 'arrow', 'caret', 'circle', 'square', 'minimal' );

	/**
	 * Permitted arrow positions.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const ARROW_POSITIONS = array( 'outside', 'inside', 'top-right', 'top-split', 'bottom-center', 'bottom-split' );

	/**
	 * Permitted pagination types.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const PAGINATION_TYPES = array( 'none', 'bullets', 'fraction', 'progressbar' );

	/**
	 * Permitted hover effects.
	 *
	 * Each is a class on the wrapper that the stylesheet acts on, so switching
	 * between them is a class swap rather than a re-render.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const HOVER_EFFECTS = array( 'none', 'zoom', 'lift', 'tilt', 'overlay', 'slide-up', 'border' );

	/**
	 * The card assembler.
	 *
	 * @since 1.0.0
	 * @var   Card_Renderer
	 */
	private $cards;

	/**
	 * The product query.
	 *
	 * @since 1.0.0
	 * @var   Product_Query
	 */
	private $query;

	/**
	 * The built-in preset definitions.
	 *
	 * @since 1.0.0
	 * @var   Preset_Library
	 */
	private $presets;

	/**
	 * Build the renderer.
	 *
	 * @since 1.0.0
	 *
	 * @param Card_Renderer|null  $cards   Card assembler. A default one is built when omitted.
	 * @param Product_Query|null  $query   Product query. A default one is built when omitted.
	 * @param Preset_Library|null $presets Preset definitions. A default one is built when omitted.
	 */
	public function __construct( ?Card_Renderer $cards = null, ?Product_Query $query = null, ?Preset_Library $presets = null ) {
		$this->cards   = $cards instanceof Card_Renderer ? $cards : new Card_Renderer();
		$this->query   = $query instanceof Product_Query ? $query : new Product_Query();
		$this->presets = $presets instanceof Preset_Library ? $presets : new Preset_Library();
	}

	/**
	 * The preset library in use.
	 *
	 * @since 1.0.0
	 *
	 * @return Preset_Library
	 */
	public function get_preset_library() {
		return $this->presets;
	}

	/**
	 * The element stack a set of settings asks for.
	 *
	 * A carousel either uses a preset or the Card Builder repeater. Resolving
	 * that here, once, is what keeps the two paths from drifting: both end up as
	 * the same stack going into the same renderer.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Stack rows.
	 */
	public function get_card_stack( array $settings ) {
		$layout = isset( $settings[ Card_Renderer::LAYOUT_CONTROL ] ) ? $settings[ Card_Renderer::LAYOUT_CONTROL ] : '';

		if ( Card_Renderer::LAYOUT_CUSTOM === $layout ) {
			return isset( $settings[ Card_Renderer::STACK_CONTROL ] ) ? (array) $settings[ Card_Renderer::STACK_CONTROL ] : array();
		}

		$preset = isset( $settings[ Card_Renderer::PRESET_CONTROL ] ) ? $settings[ Card_Renderer::PRESET_CONTROL ] : '';

		return $this->presets->get_stack( $preset );
	}

	/**
	 * The card assembler in use.
	 *
	 * @since 1.0.0
	 *
	 * @return Card_Renderer
	 */
	public function get_card_renderer() {
		return $this->cards;
	}

	/**
	 * The product query in use.
	 *
	 * @since 1.0.0
	 *
	 * @return Product_Query
	 */
	public function get_product_query() {
		return $this->query;
	}

	/**
	 * Render a complete carousel.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return string Escaped HTML, or an empty string when there is nothing to show.
	 */
	public function render( array $settings ) {
		$products = $this->query->get_products( $this->get_query_settings( $settings ) );

		if ( empty( $products ) ) {
			return '';
		}

		return $this->render_products( $products, $settings );
	}

	/**
	 * Render a carousel around an already fetched set of products.
	 *
	 * Separated so a caller that already holds the products — the preview
	 * endpoint, or a future block — does not query twice.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product[] $products Products to render, in order.
	 * @param array         $settings Raw widget settings.
	 * @return string
	 */
	public function render_products( array $products, array $settings ) {
		$config = $this->normalize( $settings );
		$stack  = $this->get_card_stack( $settings );
		$total  = count( $products );
		$slides = '';
		$index  = 0;

		foreach ( $products as $product ) {
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			/**
			 * Filters the card element stack used for one product.
			 *
			 * Lets a single carousel draw different products differently — a sale
			 * card for discounted products, a plain card for everything else —
			 * without the caller having to render the carousel itself.
			 *
			 * @since 1.1.0
			 *
			 * @param array       $stack    Stack rows for this carousel.
			 * @param \WC_Product $product  The product about to be rendered.
			 * @param array       $settings Raw widget settings.
			 */
			$product_stack = apply_filters( 'loopkit_card_stack_for_product', $stack, $product, $settings );

			// Position counts rendered cards only, so a product that renders nothing
			// does not leave the next one believing it is second.
			$card = $this->cards->render( $product, $product_stack, array( 'position' => $index + 1 ) );

			if ( '' === $card ) {
				continue;
			}

			++$index;

			$slides .= $this->capture_before_slide( $product, $settings );
			$slides .= $this->render_slide( $card, $index, $total );
			$slides .= $this->capture_after_slide( $product, $settings );
		}

		if ( '' === $slides ) {
			return '';
		}

		return $this->render_wrapper( $slides, $config, $this->render_thumbnails( $products, $config ) );
	}

	/**
	 * Render a carousel around cards that are already markup.
	 *
	 * The carousel shell knows nothing about products: it positions slides and
	 * draws controls. Exposing that as its own entry point is what lets the
	 * category carousel reuse every piece of this class rather than copy it.
	 *
	 * Products do not come through here, because `loopkit_before_slide` and
	 * `loopkit_after_slide` print between slides and so have to be captured
	 * while the loop runs.
	 *
	 * @since 1.1.0
	 *
	 * @param string[] $cards    Rendered card markup, in order. Empty strings are skipped.
	 * @param array    $settings Raw widget settings.
	 * @return string Escaped HTML, or an empty string when there is nothing to show.
	 */
	public function render_cards( array $cards, array $settings ) {
		$config = $this->normalize( $settings );
		$total  = count( $cards );
		$slides = '';
		$index  = 0;

		foreach ( $cards as $card ) {
			if ( ! is_string( $card ) || '' === $card ) {
				continue;
			}

			++$index;

			$slides .= $this->render_slide( $card, $index, $total );
		}

		if ( '' === $slides ) {
			return '';
		}

		return $this->render_wrapper( $slides, $config );
	}

	/**
	 * Wrap the slides in the carousel region and its controls.
	 *
	 * @since 1.0.0
	 *
	 * @param string $slides Rendered slide markup.
	 * @param array  $config Normalised settings.
	 * @return string
	 */
	/**
	 * The thumbnail strip, when the layout asks for one.
	 *
	 * Rendered server-side because only the server knows the products. Each
	 * thumbnail carries the bullet class on purpose: the keyboard and ARIA
	 * handling the pagination dots already have — one Tab stop, arrow keys
	 * between them, `aria-current` on the active one — then applies unchanged,
	 * instead of a second set of tab stops pointing at the same products.
	 *
	 * @since 1.5.0
	 *
	 * @param array $products Products being drawn.
	 * @param array $config   Normalised settings.
	 * @return string
	 */
	private function render_thumbnails( array $products, array $config ) {
		if ( 'thumbnails' !== $config['layout'] ) {
			return '';
		}

		$items = '';
		$index = 0;

		foreach ( $products as $product ) {
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$image = $product->get_image(
				'woocommerce_thumbnail',
				array(
					// The strip is a control, not content: the product name is
					// already on the button, so an alt here would say it twice.
					'alt'     => '',
					'loading' => 'lazy',
				)
			);

			$items .= '<button type="button"'
				. ' class="loopkit-carousel__bullet loopkit-carousel__thumb"'
				. ' data-loopkit-thumb="' . esc_attr( (string) $index ) . '"'
				. ' tabindex="' . ( 0 === $index ? '0' : '-1' ) . '">'
				. $image
				. '<span class="screen-reader-text">' . esc_html( $product->get_name() ) . '</span>'
				. '</button>';

			++$index;
		}

		if ( '' === $items ) {
			return '';
		}

		return '<div class="loopkit-carousel__pagination loopkit-carousel__pagination--thumbnails"'
			. ' data-loopkit-pagination="thumbnails"'
			. ' role="group"'
			. ' aria-label="' . esc_attr__( 'Choose which products to display', 'loopkit-product-carousel' ) . '">'
			. $items
			. '</div>';
	}

	/**
	 * Wrap the slides in the carousel's own markup.
	 *
	 * @since 1.0.0
	 *
	 * @param string $slides     Rendered slides.
	 * @param array  $config     Normalised settings.
	 * @param string $thumbnails Thumbnail strip, when the layout draws one.
	 * @return string
	 */
	private function render_wrapper( $slides, array $config, $thumbnails = '' ) {
		$classes = array(
			'loopkit-carousel',
			'loopkit-carousel--arrows-' . $config['arrow_position'],
			'loopkit-carousel--arrow-' . $config['arrow_style'],
			'loopkit-carousel--pagination-' . $config['pagination'],
			'loopkit-carousel--hover-' . $config['hover_effect'],
			'loopkit-carousel--layout-' . $config['layout'],
		);

		if ( $config['autoplay'] ) {
			$classes[] = 'loopkit-carousel--has-rotation';
		}

		$html = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			// The engine is what JS looks up in its factory registry; the
			// layout is what CSS styles. One engine can draw several layouts,
			// so both are named rather than one standing in for the other.
			. ' data-loopkit-carousel="' . esc_attr( \LoopKit\Layout_Catalog::engine_for( $config['layout'] ) ) . '"'
			. ' data-loopkit-layout="' . esc_attr( $config['layout'] ) . '"'
			. " data-loopkit-options='" . esc_attr( wp_json_encode( $this->get_carousel_options( $config ) ) ) . "'"
			. ' role="region"'
			. ' aria-roledescription="' . esc_attr__( 'carousel', 'loopkit-product-carousel' ) . '"'
			. ' aria-label="' . esc_attr( $config['label'] ) . '">';

		$html .= $this->render_rotation_control( $config );

		$html .= '<div class="loopkit-carousel__viewport">';
		$html .= '<div class="loopkit-carousel__track" aria-live="' . esc_attr( $config['autoplay'] || 'ticker' === $config['layout'] ? 'off' : 'polite' ) . '">';
		$html .= $slides;

		/*
		 * The ticker translates the track by exactly half its width and lands
		 * on an identical frame, which is what makes the loop seamless — any
		 * other distance shows a seam. That requires a second copy of the
		 * slides, and the copy is marked `inert` and `aria-hidden` so the same
		 * products are neither announced twice nor collected twice by the Tab
		 * key. @since 1.5.0
		 */
		if ( 'ticker' === $config['layout'] ) {
			$html .= '<div class="loopkit-carousel__echo" aria-hidden="true" inert>' . $slides . '</div>';
		}

		$html .= '</div>';
		$html .= '</div>';

		$html .= $this->render_arrows( $config );
		$html .= '' === $thumbnails ? $this->render_pagination( $config ) : $thumbnails;

		return $html . '</div>';
	}

	/**
	 * Render one slide.
	 *
	 * @since 1.0.0
	 *
	 * @param string $card     Rendered card markup.
	 * @param int    $position One-based position of this slide.
	 * @param int    $total    Total number of slides.
	 * @return string
	 */
	private function render_slide( $card, $position, $total ) {
		$label = sprintf(
			/* translators: 1: slide position, 2: total number of slides. */
			__( '%1$d of %2$d', 'loopkit-product-carousel' ),
			$position,
			$total
		);

		return '<div class="loopkit-carousel__slide"'
			. ' role="group"'
			. ' aria-roledescription="' . esc_attr__( 'slide', 'loopkit-product-carousel' ) . '"'
			. ' aria-label="' . esc_attr( $label ) . '"'
			. ' style="--loopkit-index:' . esc_attr( (string) ( $position - 1 ) ) . '">'
			. $card
			. '</div>';
	}

	/**
	 * Fire `loopkit_before_slide` and return anything it printed.
	 *
	 * The carousel is assembled as a string, so an action that echoes would
	 * otherwise land outside the carousel entirely. Buffering means a handler can
	 * print markup and have it appear where the hook name promises.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product  The product being rendered.
	 * @param array       $settings Raw widget settings.
	 * @return string Whatever the action printed, filtered to the card allowlist.
	 */
	private function capture_before_slide( \WC_Product $product, array $settings ) {
		if ( ! has_action( 'loopkit_before_slide' ) ) {
			return '';
		}

		ob_start();

		/**
		 * Fires immediately before a slide's markup, inside the carousel track.
		 *
		 * Anything printed by a handler is captured and placed at this position.
		 *
		 * @since 1.0.0
		 *
		 * @param \WC_Product $product  The product being rendered.
		 * @param array       $settings Raw widget settings.
		 */
		do_action( 'loopkit_before_slide', $product, $settings );

		return $this->clean_captured_output();
	}

	/**
	 * Fire `loopkit_after_slide` and return anything it printed.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Product $product  The product being rendered.
	 * @param array       $settings Raw widget settings.
	 * @return string Whatever the action printed, filtered to the card allowlist.
	 */
	private function capture_after_slide( \WC_Product $product, array $settings ) {
		if ( ! has_action( 'loopkit_after_slide' ) ) {
			return '';
		}

		ob_start();

		/**
		 * Fires immediately after a slide's markup, inside the carousel track.
		 *
		 * Anything printed by a handler is captured and placed at this position.
		 *
		 * @since 1.0.0
		 *
		 * @param \WC_Product $product  The product being rendered.
		 * @param array       $settings Raw widget settings.
		 */
		do_action( 'loopkit_after_slide', $product, $settings );

		return $this->clean_captured_output();
	}

	/**
	 * Close the output buffer and reduce whatever a handler printed to safe markup.
	 *
	 * Third-party output is not ours, so unlike the carousel's own markup it is
	 * filtered rather than trusted.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private function clean_captured_output() {
		return wp_kses( (string) ob_get_clean(), self::allowed_html() );
	}

	/**
	 * Render the autoplay pause control.
	 *
	 * WCAG 2.2.2 requires a mechanism to stop moving content, and it has to be
	 * available without hovering or entering the carousel, so it is the first
	 * thing inside the region. It is rendered in its paused-available state; the
	 * frontend swaps the label when the user toggles it.
	 *
	 * @since 1.0.0
	 *
	 * @param array $config Normalised settings.
	 * @return string
	 */
	private function render_rotation_control( array $config ) {
		// A ticker moves whether or not autoplay is on — movement is what it
		// is — so WCAG 2.2.2 applies to it unconditionally. Hover and focus
		// pausing is not enough on its own: the control has to be available
		// without first finding the thing that moves (since 1.5.0).
		$always_moving = 'ticker' === $config['layout'];

		if ( ! $config['autoplay'] && ! $always_moving ) {
			return '';
		}

		if ( $always_moving ) {
			return '<button type="button"'
				. ' class="loopkit-carousel__rotation"'
				. ' data-loopkit-rotation'
				. ' data-loopkit-label-play="' . esc_attr__( 'Start the ticker', 'loopkit-product-carousel' ) . '"'
				. ' data-loopkit-label-pause="' . esc_attr__( 'Stop the ticker', 'loopkit-product-carousel' ) . '"'
				. ' aria-label="' . esc_attr__( 'Stop the ticker', 'loopkit-product-carousel' ) . '">'
				. '<span class="loopkit-carousel__rotation-icon" aria-hidden="true"></span>'
				. '</button>';
		}

		return '<button type="button"'
			. ' class="loopkit-carousel__rotation"'
			. ' data-loopkit-rotation'
			. ' data-loopkit-label-play="' . esc_attr__( 'Start automatic slide rotation', 'loopkit-product-carousel' ) . '"'
			. ' data-loopkit-label-pause="' . esc_attr__( 'Stop automatic slide rotation', 'loopkit-product-carousel' ) . '"'
			. ' aria-label="' . esc_attr__( 'Stop automatic slide rotation', 'loopkit-product-carousel' ) . '">'
			. '<span class="loopkit-carousel__rotation-icon" aria-hidden="true"></span>'
			. '</button>';
	}

	/**
	 * Render the previous and next controls.
	 *
	 * @since 1.0.0
	 *
	 * @param array $config Normalised settings.
	 * @return string
	 */
	private function render_arrows( array $config ) {
		if ( ! $config['arrows'] ) {
			return '';
		}

		$buttons = array(
			'prev' => __( 'Previous products', 'loopkit-product-carousel' ),
			'next' => __( 'Next products', 'loopkit-product-carousel' ),
		);

		$html = '<div class="loopkit-carousel__arrows">';

		foreach ( $buttons as $direction => $label ) {
			$html .= '<button type="button"'
				. ' class="loopkit-carousel__arrow loopkit-carousel__arrow--' . esc_attr( $direction ) . '"'
				. ' data-loopkit-arrow="' . esc_attr( $direction ) . '"'
				. ' aria-label="' . esc_attr( $label ) . '">'
				. '<span class="loopkit-carousel__arrow-icon" aria-hidden="true"></span>'
				. '</button>';
		}

		return $html . '</div>';
	}

	/**
	 * Render the pagination container.
	 *
	 * The container is rendered here with its grouping and label; the individual
	 * controls are drawn by the frontend, because how many there are depends on
	 * how many slides fit at the current breakpoint. They are real buttons with
	 * `aria-current`, never spans.
	 *
	 * @since 1.0.0
	 *
	 * @param array $config Normalised settings.
	 * @return string
	 */
	private function render_pagination( array $config ) {
		if ( 'none' === $config['pagination'] ) {
			return '';
		}

		$attributes = '';

		if ( 'bullets' === $config['pagination'] ) {
			$attributes = ' role="group" aria-label="' . esc_attr__( 'Choose which products to display', 'loopkit-product-carousel' ) . '"';
		}

		return '<div class="loopkit-carousel__pagination loopkit-carousel__pagination--' . esc_attr( $config['pagination'] ) . '"'
			. ' data-loopkit-pagination="' . esc_attr( $config['pagination'] ) . '"'
			// The frontend draws the individual controls, and their names have to
			// be translated. Carried on the element rather than in a global,
			// because the editor config that used to supply it never reaches the
			// public page - which left every one of these labelled in English.
			. ' data-loopkit-bullet-label="' . esc_attr( self::get_bullet_label() ) . '"'
			. $attributes
			. '></div>';
	}

	/**
	 * The Swiper options for a carousel.
	 *
	 * Behaviour only. Nothing about size or spacing is here, because those are
	 * CSS custom properties. Swiper's own accessibility module is switched off:
	 * LoopKit renders the ARIA itself, and letting both run produces duplicate
	 * and contradictory labelling.
	 *
	 * @since 1.0.0
	 *
	 * @param array $config Normalised settings.
	 * @return array
	 */
	public function get_carousel_options( array $config ) {
		$options = array(
			'slidesPerView'       => 'auto',
			'spaceBetween'        => 0,
			'speed'               => $config['speed'],
			'loop'                => $config['loop'],
			'allowTouchMove'      => $config['drag'],
			'freeMode'            => $config['free_mode'],
			'resistanceRatio'     => $config['resistance'] / 100,
			'watchSlidesProgress' => true,
			'a11y'                => false,
			'keyboard'            => array(
				'enabled'        => true,
				'onlyInViewport' => true,
			),
			'autoplay'            => false,
			'pagination'          => 'none' === $config['pagination'] ? false : array( 'type' => $config['pagination'] ),
			'navigation'          => $config['arrows'],
		);

		if ( $config['autoplay'] ) {
			$options['autoplay'] = array(
				'delay'                => $config['autoplay_delay'],
				'pauseOnMouseEnter'    => $config['pause_on_hover'],
				'disableOnInteraction' => false,
			);
		}

		/*
		 * What the layout changes about Swiper, and which modules it needs.
		 *
		 * Merged after the base options so a layout can override them, and
		 * before the public filter so a site can still override the layout.
		 * The two invariants LoopKit's accessibility depends on are re-applied
		 * below either way. @since 1.5.0
		 */
		$layout = \LoopKit\Layout_Catalog::settings_for( $config['layout'] );

		if ( ! empty( $layout['options'] ) ) {
			$options = array_merge( $options, $layout['options'] );
		}

		if ( ! empty( $layout['modules'] ) ) {
			$options['loopkitModules'] = $layout['modules'];
		}

		if ( ! empty( $layout['columns'] ) && 'numeric' === $layout['columns'] ) {
			$counts                   = $config['columns'];
			$options['slidesPerView'] = $counts['mobile'];
			$options['breakpoints']   = array(
				// Elementor's own default breakpoints, so a layout that cannot
				// use the stylesheet still changes where the stylesheet would.
				768  => array( 'slidesPerView' => $counts['tablet'] ),
				1025 => array( 'slidesPerView' => $counts['desktop'] ),
			);
		}

		/**
		 * Filters the Swiper options object for a carousel.
		 *
		 * The same object is dispatched on the `loopkit/carousel/options` custom
		 * event in the browser, so a change can be made from either side.
		 *
		 * @since 1.0.0
		 *
		 * @param array $options Swiper options.
		 * @param array $config  Normalised settings.
		 */
		return (array) apply_filters( 'loopkit_carousel_options', $options, $config );
	}

	/**
	 * The accessible name pattern for one pagination control.
	 *
	 * `%d` is replaced with the control's position by the frontend, which is what
	 * draws the controls: how many there are depends on how many slides fit.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_bullet_label() {
		/* translators: %d: position of the pagination control, starting at one. */
		return __( 'Show products %d', 'loopkit-product-carousel' );
	}

	/**
	 * The HTML a carousel is allowed to output.
	 *
	 * @since 1.0.0
	 *
	 * @return array Allowlist in `wp_kses()` format.
	 */
	public static function allowed_html() {
		return Element::allowed_html();
	}

	/**
	 * Extract the query portion of a widget's settings.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Settings shaped for {@see Product_Query::get_products()}.
	 */
	public function get_query_settings( array $settings ) {
		$query = array();

		foreach ( self::get_query_control_map() as $key => $control ) {
			if ( isset( $settings[ $control ] ) ) {
				$query[ $key ] = $settings[ $control ];
			}
		}

		return $query;
	}

	/**
	 * Which widget control feeds each {@see Product_Query} argument.
	 *
	 * Shared with the editor so it can tell a query change — which needs a fresh
	 * payload from the server — from a style change, which does not.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string> Query argument name to control name.
	 */
	public static function get_query_control_map() {
		return array(
			'source'               => 'loopkit_source',
			'orderby'              => 'loopkit_orderby',
			'order'                => 'loopkit_order',
			'limit'                => 'loopkit_limit',
			'offset'               => 'loopkit_offset',
			'include_ids'          => 'loopkit_products',
			'exclude_ids'          => 'loopkit_exclude',
			'categories'           => 'loopkit_categories',
			'tags'                 => 'loopkit_tags',
			'product_types'        => 'loopkit_product_types',
			'exclude_hidden'       => 'loopkit_exclude_hidden',
			'exclude_out_of_stock' => 'loopkit_exclude_out_of_stock',
			'require_thumbnail'    => 'loopkit_require_thumbnail',
		);
	}

	/**
	 * Coerce raw widget settings into a known shape with safe values.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array Normalised settings.
	 */
	public function normalize( array $settings ) {
		return array(
			'label'          => $this->get_label( $settings ),
			'autoplay'       => $this->get_flag( $settings, 'loopkit_autoplay', false ),
			'autoplay_delay' => $this->get_int( $settings, 'loopkit_autoplay_delay', 5000, 1000, 30000 ),
			'pause_on_hover' => $this->get_flag( $settings, 'loopkit_pause_on_hover', true ),
			'loop'           => $this->get_flag( $settings, 'loopkit_loop', false ),
			'speed'          => $this->get_int( $settings, 'loopkit_speed', 500, 0, 5000 ),
			'drag'           => $this->get_flag( $settings, 'loopkit_drag', true ),
			'free_mode'      => $this->get_flag( $settings, 'loopkit_free_mode', false ),
			'resistance'     => $this->get_int( $settings, 'loopkit_resistance', 85, 0, 100 ),
			'arrows'         => $this->get_flag( $settings, 'loopkit_arrows', true ),
			'arrow_style'    => $this->get_enum( $settings, 'loopkit_arrow_style', self::ARROW_STYLES, 'chevron' ),
			'arrow_position' => $this->get_enum( $settings, 'loopkit_arrow_position', self::ARROW_POSITIONS, 'outside' ),
			'pagination'     => $this->get_enum( $settings, 'loopkit_pagination', self::PAGINATION_TYPES, 'bullets' ),
			'hover_effect'   => $this->get_enum( $settings, 'loopkit_hover_effect', self::HOVER_EFFECTS, 'zoom' ),
			// Resolved rather than read: a page saved with a Pro layout keeps
			// that value when a licence lapses, and the honest thing is to draw
			// the default instead of refusing to draw. The stored setting is
			// never rewritten, so re-licensing restores it untouched.
			'columns'        => $this->get_column_counts( $settings ),
			'layout'         => \LoopKit\Layout_Catalog::resolve(
				isset( $settings[ \LoopKit\Layout_Catalog::CONTROL ] ) ? $settings[ \LoopKit\Layout_Catalog::CONTROL ] : ''
			),
		);
	}

	/**
	 * The carousel's accessible name.
	 *
	 * Never empty: a region without a name is announced as an unlabelled
	 * landmark, which is worse than no region at all.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return string
	 */
	private function get_label( array $settings ) {
		$label = isset( $settings['loopkit_label'] ) ? sanitize_text_field( (string) $settings['loopkit_label'] ) : '';

		if ( '' !== trim( $label ) ) {
			return $label;
		}

		return __( 'Products', 'loopkit-product-carousel' );
	}

	/**
	 * Read a switcher setting as a boolean.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $settings Raw widget settings.
	 * @param string $key      Control name.
	 * @param bool   $fallback Value to use when the control is absent.
	 * @return bool
	 */
	private function get_flag( array $settings, $key, $fallback ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $fallback;
		}

		return ! empty( $settings[ $key ] );
	}

	/**
	 * The column count at each breakpoint, as numbers.
	 *
	 * LoopKit normally leaves column sizing to CSS, which is what lets the
	 * canvas change columns without rebuilding the carousel. Swiper's Grid
	 * module measures slides itself and rejects `slidesPerView: 'auto'`, so a
	 * layout that uses it has to be told the counts. Only such a layout asks
	 * for this; everything else still sizes from CSS.
	 *
	 * @since 1.5.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array{desktop: int, tablet: int, mobile: int}
	 */
	private function get_column_counts( array $settings ) {
		$read = function ( $key, $fallback ) use ( $settings ) {
			if ( ! isset( $settings[ $key ] ) ) {
				return $fallback;
			}

			$value = $settings[ $key ];

			if ( is_array( $value ) ) {
				$value = isset( $value['size'] ) ? $value['size'] : null;
			}

			if ( null === $value || '' === $value ) {
				return $fallback;
			}

			return max( 1, min( 8, (int) $value ) );
		};

		$desktop = $read( 'loopkit_columns', 4 );

		return array(
			'desktop' => $desktop,
			'tablet'  => $read( 'loopkit_columns_tablet', min( 3, $desktop ) ),
			'mobile'  => $read( 'loopkit_columns_mobile', 1 ),
		);
	}

	/**
	 * Read a setting as a clamped integer.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $settings Raw widget settings.
	 * @param string $key      Control name.
	 * @param int    $fallback Value to use when the control is absent.
	 * @param int    $min      Lowest permitted value.
	 * @param int    $max      Highest permitted value.
	 * @return int
	 */
	private function get_int( array $settings, $key, $fallback, $min, $max ) {
		if ( ! isset( $settings[ $key ] ) ) {
			return $fallback;
		}

		$value = $settings[ $key ];

		// Elementor slider controls hand over array( 'size' => 5000, 'unit' => 'ms' ).
		if ( is_array( $value ) ) {
			$value = isset( $value['size'] ) ? $value['size'] : '';
		}

		if ( ! is_scalar( $value ) || '' === $value ) {
			return $fallback;
		}

		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Read a setting constrained to a whitelist.
	 *
	 * @since 1.0.0
	 *
	 * @param array    $settings Raw widget settings.
	 * @param string   $key      Control name.
	 * @param string[] $allowed  Permitted values.
	 * @param string   $fallback Value to use when the control is absent or not permitted.
	 * @return string
	 */
	private function get_enum( array $settings, $key, array $allowed, $fallback ) {
		if ( ! isset( $settings[ $key ] ) || ! is_string( $settings[ $key ] ) ) {
			return $fallback;
		}

		$value = sanitize_key( $settings[ $key ] );

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * The rules the canvas uses to normalise settings, mirroring PHP.
	 *
	 * Handed to the editor bundle so {@see Renderer::normalize()} has exactly one
	 * definition of every default, range and whitelist. The canvas applies them
	 * in JavaScript; nothing is duplicated by hand.
	 *
	 * @since 1.0.0
	 *
	 * @return array{defaults: array, flags: array, integers: array, enums: array, text: array}
	 */
	public function get_normalization_schema() {
		return array(
			'defaults' => $this->normalize( array() ),
			'flags'    => array(
				'autoplay'       => 'loopkit_autoplay',
				'pause_on_hover' => 'loopkit_pause_on_hover',
				'loop'           => 'loopkit_loop',
				'drag'           => 'loopkit_drag',
				'free_mode'      => 'loopkit_free_mode',
				'arrows'         => 'loopkit_arrows',
			),
			'integers' => array(
				'autoplay_delay' => array(
					'control' => 'loopkit_autoplay_delay',
					'min'     => 1000,
					'max'     => 30000,
				),
				'speed'          => array(
					'control' => 'loopkit_speed',
					'min'     => 0,
					'max'     => 5000,
				),
				'resistance'     => array(
					'control' => 'loopkit_resistance',
					'min'     => 0,
					'max'     => 100,
				),
			),
			'enums'    => array(
				'arrow_style'    => array(
					'control' => 'loopkit_arrow_style',
					'allowed' => self::ARROW_STYLES,
				),
				'arrow_position' => array(
					'control' => 'loopkit_arrow_position',
					'allowed' => self::ARROW_POSITIONS,
				),
				'hover_effect'   => array(
					'control' => 'loopkit_hover_effect',
					'allowed' => self::HOVER_EFFECTS,
				),
				'pagination'     => array(
					'control' => 'loopkit_pagination',
					'allowed' => self::PAGINATION_TYPES,
				),

				/*
				 * The canvas has to know the layout, or the editor draws a
				 * slider while the published page draws a ticker — the exact
				 * divergence this plugin refuses to allow.
				 *
				 * `allowed` is built from the catalogue rather than a constant,
				 * so a licensed editor offers the Pro layouts and an unlicensed
				 * one resolves them away, both without a reload. @since 1.5.0
				 */
				'layout'         => array(
					'control' => \LoopKit\Layout_Catalog::CONTROL,
					'allowed' => array_keys( \LoopKit\Layout_Catalog::get_layouts() ),
				),
			),

			/*
			 * Columns are normally CSS, which is why they are not an integer
			 * rule like the rest. A layout that cannot size from CSS — Swiper's
			 * Grid rejects `slidesPerView: 'auto'` — needs the counts as
			 * numbers, and the canvas needs the same numbers or the preview
			 * stops matching. @since 1.5.0
			 */
			'columns'  => array(
				'desktop' => 'loopkit_columns',
				'tablet'  => 'loopkit_columns_tablet',
				'mobile'  => 'loopkit_columns_mobile',
			),
			'text'     => array(
				'label' => 'loopkit_label',
			),
		);
	}

	/**
	 * The Backbone template that draws the carousel in the Elementor canvas.
	 *
	 * Mirrors {@see Renderer::render_products()} node for node, including the
	 * ARIA, so the canvas and the frontend are the same carousel.
	 *
	 * Two things come from the editor bundle rather than from here:
	 * `LoopKitPreview.normalize()` applies {@see Renderer::get_normalization_schema()},
	 * and `LoopKitPreview.products()` returns the cached payload for this widget.
	 * Both degrade to defaults and an empty list, which renders the placeholder
	 * rather than throwing.
	 *
	 * @since 1.0.0
	 *
	 * @return string Underscore template.
	 */
	public function get_template() {
		return $this->build_template(
			'( window.LoopKitPreview && window.LoopKitPreview.products ) ? window.LoopKitPreview.products( view ) : []',
			'product',
			esc_html__( 'No products match this query yet.', 'loopkit-product-carousel' ),
			$this->cards->get_template( $this->presets->get_stack_map() )
		);
	}

	/**
	 * Build a canvas template around a card template.
	 *
	 * The carousel shell is identical whatever the slides hold, so the product
	 * carousel and the category carousel share this and differ only in the four
	 * arguments below. Keeping one copy is what stops the two previews drifting
	 * apart from each other, or from the server-rendered markup.
	 *
	 * @since 1.1.0
	 *
	 * The shell's own variables are named `loopkitSlides...`, never `loopkitItems`:
	 * underscore compiles this template and the card template into a single
	 * function, so a name used in both would shadow the other and silently stop
	 * the canvas redrawing. {@see Test_LoopKit_Renderer::test_shell_and_card_templates_share_no_variables()}
	 *
	 * @param string $collection_js JavaScript expression returning the items to draw, including its own fallback.
	 * @param string $item_var      Variable name each item is bound to inside the loop.
	 * @param string $empty_text    Shown when the collection is empty.
	 * @param string $card_template Underscore template for one card.
	 * @return string
	 */
	public function build_template( $collection_js, $item_var, $empty_text, $card_template ) {
		// The placeholders are substituted in JavaScript, so the translated string
		// is passed through whole. Running it through sprintf() here would cast
		// the placeholders to integers and bake "0 of 0" into the template.
		$slide_label = wp_json_encode(
			/* translators: 1: slide position, 2: total number of slides. */
			__( '%1$d of %2$d', 'loopkit-product-carousel' )
		);

		$template  = '<# var loopkitConfig = ( window.LoopKitPreview && window.LoopKitPreview.normalize )';
		$template .= ' ? window.LoopKitPreview.normalize( settings )';
		$template .= ' : ' . wp_json_encode( $this->normalize( array() ) ) . ';';
		$template .= ' var loopkitSlides = ' . $collection_js . ';';
		$template .= ' var loopkitOptions = ( window.LoopKitPreview && window.LoopKitPreview.options )';
		$template .= ' ? window.LoopKitPreview.options( loopkitConfig ) : {}; #>';

		$template .= '<# if ( ! loopkitSlides.length ) { #>';
		$template .= '<div class="loopkit-carousel__placeholder">';
		$template .= $empty_text;
		$template .= '</div>';
		$template .= '<# } else { #>';

		/*
		 * The canvas resolves the engine from the same catalogue the server
		 * does, so a licensed editor draws a ticker and an unlicensed one draws
		 * a slider — matching what each would publish. Declared once: the shell
		 * and card templates compile into a single function, so a repeated var
		 * name collides.
		 */
		$engines = array();

		foreach ( \LoopKit\Layout_Catalog::get_layouts() as $loopkit_layout_name => $loopkit_layout ) {
			$engines[ $loopkit_layout_name ] = empty( $loopkit_layout['engine'] )
				? \LoopKit\Layout_Catalog::DEFAULT_ENGINE
				: $loopkit_layout['engine'];
		}

		$template .= '<# var loopkitEngines = ' . wp_json_encode( $engines ) . ';';
		$template .= ' var loopkitLayout = loopkitEngines[ loopkitConfig.layout ] ? loopkitConfig.layout : ' . wp_json_encode( \LoopKit\Layout_Catalog::DEFAULT_LAYOUT ) . ';';
		$template .= ' var loopkitEngine = loopkitEngines[ loopkitLayout ] || ' . wp_json_encode( \LoopKit\Layout_Catalog::DEFAULT_ENGINE ) . ';';
		$template .= ' var loopkitTicking = ( ' . wp_json_encode( 'ticker' ) . ' === loopkitLayout );';
		$template .= ' var loopkitThumbing = ( ' . wp_json_encode( 'thumbnails' ) . ' === loopkitLayout ); #>';

		$template .= '<div class="loopkit-carousel';
		$template .= ' loopkit-carousel--layout-{{ loopkitLayout }}';
		$template .= ' loopkit-carousel--arrows-{{ loopkitConfig.arrow_position }}';
		$template .= ' loopkit-carousel--arrow-{{ loopkitConfig.arrow_style }}';
		$template .= ' loopkit-carousel--pagination-{{ loopkitConfig.pagination }}';
		$template .= ' loopkit-carousel--hover-{{ loopkitConfig.hover_effect }}';
		$template .= '{{ loopkitConfig.autoplay ? " loopkit-carousel--has-rotation" : "" }}"';
		$template .= ' data-loopkit-carousel="{{ loopkitEngine }}"';
		$template .= ' data-loopkit-layout="{{ loopkitLayout }}"';
		$template .= ' data-loopkit-options="{{ JSON.stringify( loopkitOptions ) }}"';
		$template .= ' role="region"';
		$template .= ' aria-roledescription="' . esc_attr__( 'carousel', 'loopkit-product-carousel' ) . '"';
		$template .= ' aria-label="{{ loopkitConfig.label }}">';

		$template .= '<# if ( loopkitConfig.autoplay || loopkitTicking ) { #>';
		$template .= '<button type="button" class="loopkit-carousel__rotation" data-loopkit-rotation';
		$template .= ' data-loopkit-label-play="' . esc_attr__( 'Start automatic slide rotation', 'loopkit-product-carousel' ) . '"';
		$template .= ' data-loopkit-label-pause="' . esc_attr__( 'Stop automatic slide rotation', 'loopkit-product-carousel' ) . '"';
		$template .= ' aria-label="' . esc_attr__( 'Stop automatic slide rotation', 'loopkit-product-carousel' ) . '">';
		$template .= '<span class="loopkit-carousel__rotation-icon" aria-hidden="true"></span>';
		$template .= '</button>';
		$template .= '<# } #>';

		$template .= '<div class="loopkit-carousel__viewport">';
		$template .= '<div class="loopkit-carousel__track" aria-live="{{ loopkitConfig.autoplay ? \'off\' : \'polite\' }}">';
		$template .= '<# _.each( loopkitSlides, function( ' . $item_var . ', loopkitIndex ) { #>';
		$template .= '<div class="loopkit-carousel__slide"';
		$template .= ' role="group"';
		$template .= ' aria-roledescription="' . esc_attr__( 'slide', 'loopkit-product-carousel' ) . '"';
		$template .= ' aria-label="{{ ' . $slide_label . '.replace( "%1$d", loopkitIndex + 1 ).replace( "%2$d", loopkitSlides.length ) }}"';
		$template .= ' style="--loopkit-index:{{ loopkitIndex }}">';
		$template .= $card_template;
		$template .= '</div>';
		$template .= '<# } ); #>';

		// The ticker's second copy: same markup, and the same inert and
		// aria-hidden wrapper the server renders, or the preview stops matching.
		$template .= '<# if ( loopkitTicking ) { #>';
		$template .= '<div class="loopkit-carousel__echo" aria-hidden="true" inert>';
		$template .= '<# _.each( loopkitSlides, function( ' . $item_var . ', loopkitEchoIndex ) { #>';
		$template .= '<div class="loopkit-carousel__slide" style="--loopkit-index:{{ loopkitEchoIndex }}">';
		$template .= $card_template;
		$template .= '</div>';
		$template .= '<# } ); #>';
		$template .= '</div>';
		$template .= '<# } #>';

		$template .= '</div>';
		$template .= '</div>';

		/*
		 * The thumbnail strip, drawn from the same product data the cards use.
		 *
		 * The server picks the `woocommerce_thumbnail` size and the canvas
		 * reuses the card image, so the two fetch different files — but both
		 * are cropped to the same box by CSS, so what the editor shows is what
		 * the page shows. @since 1.5.0
		 */
		$template .= '<# if ( loopkitThumbing ) { #>';
		$template .= '<div class="loopkit-carousel__pagination loopkit-carousel__pagination--thumbnails"';
		$template .= ' data-loopkit-pagination="thumbnails" role="group"';
		$template .= ' aria-label="' . esc_attr__( 'Choose which products to display', 'loopkit-product-carousel' ) . '">';
		$template .= '<# _.each( loopkitSlides, function( ' . $item_var . ', loopkitThumbIndex ) { #>';
		$template .= '<button type="button" class="loopkit-carousel__bullet loopkit-carousel__thumb"';
		$template .= ' data-loopkit-thumb="{{ loopkitThumbIndex }}"';
		$template .= ' tabindex="{{ loopkitThumbIndex === 0 ? 0 : -1 }}">';
		$template .= '{{{ ' . $item_var . '.image || "" }}}';
		$template .= '<span class="screen-reader-text">{{ ' . $item_var . '.name || "" }}</span>';
		$template .= '</button>';
		$template .= '<# } ); #>';
		$template .= '</div>';
		$template .= '<# } #>';

		$template .= '<# if ( loopkitConfig.arrows ) { #>';
		$template .= '<div class="loopkit-carousel__arrows">';

		$arrows = array(
			'prev' => __( 'Previous products', 'loopkit-product-carousel' ),
			'next' => __( 'Next products', 'loopkit-product-carousel' ),
		);

		foreach ( $arrows as $direction => $label ) {
			$template .= '<button type="button"';
			$template .= ' class="loopkit-carousel__arrow loopkit-carousel__arrow--' . esc_attr( $direction ) . '"';
			$template .= ' data-loopkit-arrow="' . esc_attr( $direction ) . '"';
			$template .= ' aria-label="' . esc_attr( $label ) . '">';
			$template .= '<span class="loopkit-carousel__arrow-icon" aria-hidden="true"></span>';
			$template .= '</button>';
		}

		$template .= '</div>';
		$template .= '<# } #>';

		$template .= '<# if ( "none" !== loopkitConfig.pagination ) { #>';
		$template .= '<div class="loopkit-carousel__pagination loopkit-carousel__pagination--{{ loopkitConfig.pagination }}"';
		$template .= ' data-loopkit-pagination="{{ loopkitConfig.pagination }}"';
		$template .= ' data-loopkit-bullet-label="' . esc_attr( self::get_bullet_label() ) . '"';
		$template .= '<# if ( "bullets" === loopkitConfig.pagination ) { #>';
		$template .= ' role="group" aria-label="' . esc_attr__( 'Choose which products to display', 'loopkit-product-carousel' ) . '"';
		$template .= '<# } #>';
		$template .= '></div>';
		$template .= '<# } #>';

		$template .= '</div>';
		$template .= '<# } #>';

		return $template;
	}
}
