<?php
/**
 * Card element definitions, zones and defaults.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Card;

use LoopKit\Card\Elements\Add_To_Cart;
use LoopKit\Card\Elements\Brand;
use LoopKit\Card\Elements\Image;
use LoopKit\Card\Elements\Price;
use LoopKit\Card\Elements\Rating;
use LoopKit\Card\Elements\Sale_Badge;
use LoopKit\Card\Elements\Sale_Countdown;
use LoopKit\Card\Elements\Short_Description;
use LoopKit\Card\Elements\Sku;
use LoopKit\Card\Elements\Stock_Badge;
use LoopKit\Card\Elements\Stock_Bar;
use LoopKit\Card\Elements\Title;

defined( 'ABSPATH' ) || exit;

/**
 * The single source of truth for what a card can contain.
 *
 * A card is an ordered list of elements distributed across three zones. This
 * class knows which elements exist, where they sit by default, and how to turn
 * untrusted Elementor settings into a list of real {@see Element} objects.
 *
 * Presets are saved element arrangements, not separate templates, so they are
 * validated through exactly the same path.
 *
 * @since 1.0.0
 */
class Card_Schema {

	/**
	 * The image area at the top of the card.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ZONE_IMAGE = 'image';

	/**
	 * The text area below the image.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ZONE_CONTENT = 'content';

	/**
	 * The overlay revealed on hover and keyboard focus.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ZONE_HOVER = 'hover';

	/**
	 * Every zone, in render order.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const ZONES = array( self::ZONE_IMAGE, self::ZONE_CONTENT, self::ZONE_HOVER );

	/**
	 * Highest number of entries a single card stack may contain.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_STACK = 24;

	/**
	 * Cached element map.
	 *
	 * @since 1.0.0
	 * @var   array<string, string>|null
	 */
	private $elements = null;

	/**
	 * Every available element, mapped to the class that renders it.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string> Element name to fully qualified class name.
	 */
	public function get_element_map() {
		if ( null !== $this->elements ) {
			return $this->elements;
		}

		$elements = array(
			'image'             => Image::class,
			'sale_badge'        => Sale_Badge::class,
			'sale_countdown'    => Sale_Countdown::class,
			'stock_badge'       => Stock_Badge::class,
			'stock_bar'         => Stock_Bar::class,
			'title'             => Title::class,
			'brand'             => Brand::class,
			'sku'               => Sku::class,
			'price'             => Price::class,
			'rating'            => Rating::class,
			'short_description' => Short_Description::class,
			'add_to_cart'       => Add_To_Cart::class,
		);

		/**
		 * Filters the card elements available to the Card Builder.
		 *
		 * Every registered class must extend {@see Element}; anything else is
		 * discarded rather than trusted.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $elements Element name to class name.
		 */
		$elements = (array) apply_filters( 'loopkit_card_elements', $elements );

		$this->elements = array();

		foreach ( $elements as $name => $class_name ) {
			$name = sanitize_key( $name );

			if ( '' === $name || ! is_string( $class_name ) || ! is_subclass_of( $class_name, Element::class, true ) ) {
				continue;
			}

			$this->elements[ $name ] = $class_name;
		}

		return $this->elements;
	}

	/**
	 * The names of every available element.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function get_element_names() {
		return array_keys( $this->get_element_map() );
	}

	/**
	 * Zone names mapped to translated labels, for use in Elementor controls.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function get_zone_options() {
		return array(
			self::ZONE_IMAGE   => esc_html__( 'Image area', 'loopkit-product-carousel' ),
			self::ZONE_CONTENT => esc_html__( 'Content area', 'loopkit-product-carousel' ),
			self::ZONE_HOVER   => esc_html__( 'Hover overlay', 'loopkit-product-carousel' ),
		);
	}

	/**
	 * Element names mapped to translated labels, for use in Elementor controls.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function get_element_options() {
		$options = array();

		foreach ( $this->get_element_map() as $name => $class_name ) {
			$element = new $class_name();

			$options[ $name ] = $element->get_label();
		}

		return $options;
	}

	/**
	 * The element stack a new carousel starts with.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array{element: string, zone: string, visible: bool, settings: array}>
	 */
	public function get_default_stack() {
		$defaults = array(
			array( 'element' => 'image' ),
			array( 'element' => 'sale_badge' ),
			array( 'element' => 'title' ),
			array( 'element' => 'rating' ),
			array( 'element' => 'price' ),
			array( 'element' => 'add_to_cart' ),
		);

		return $this->sanitize_stack( $defaults );
	}

	/**
	 * The devices an element can be hidden on, largest first.
	 *
	 * Taken from Elementor's active breakpoints, so a site with custom breakpoints
	 * gets a switch for each of them, and the classes an element carries are
	 * Elementor's own `elementor-hidden-{device}`. Elementor's stylesheet already
	 * hides those at the right widths, in the canvas as well as on the page, so
	 * the preview and the frontend agree without any CSS of LoopKit's.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string> Device name to label.
	 */
	public static function get_devices() {
		static $devices = null;

		if ( null !== $devices ) {
			return $devices;
		}

		$devices = array(
			'desktop' => __( 'Desktop', 'loopkit-product-carousel' ),
			'tablet'  => __( 'Tablet', 'loopkit-product-carousel' ),
			'mobile'  => __( 'Mobile', 'loopkit-product-carousel' ),
		);

		if ( ! class_exists( '\\Elementor\\Plugin' ) || empty( \Elementor\Plugin::$instance->breakpoints ) ) {
			return $devices;
		}

		$breakpoints = \Elementor\Plugin::$instance->breakpoints;
		$active      = $breakpoints->get_active_breakpoints();
		$found       = array();

		foreach ( $breakpoints->get_active_devices_list( array( 'reverse' => true ) ) as $name ) {
			$name = sanitize_key( $name );

			if ( 'desktop' === $name ) {
				$found[ $name ] = $devices['desktop'];
			} elseif ( isset( $active[ $name ] ) ) {
				$found[ $name ] = $active[ $name ]->get_label();
			}
		}

		if ( ! empty( $found ) ) {
			$devices = $found;
		}

		return $devices;
	}

	/**
	 * Turn untrusted stack data into a validated, normalised stack.
	 *
	 * Unknown element names are dropped rather than corrected, duplicates are
	 * collapsed so two copies of an element can never appear on one card, and
	 * zones are constrained to {@see Card_Schema::ZONES}.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $raw Raw stack data from Elementor settings or a saved preset.
	 * @return array<int, array{element: string, zone: string, visible: bool, settings: array}>
	 */
	public function sanitize_stack( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$available = $this->get_element_map();
		$stack     = array();
		$seen      = array();

		foreach ( $raw as $entry ) {
			if ( count( $stack ) >= self::MAX_STACK ) {
				break;
			}

			if ( ! is_array( $entry ) || ! isset( $entry['element'] ) ) {
				continue;
			}

			$name = sanitize_key( $entry['element'] );

			if ( ! isset( $available[ $name ] ) || isset( $seen[ $name ] ) ) {
				continue;
			}

			$seen[ $name ] = true;

			$class_name = $available[ $name ];
			$element    = new $class_name();
			$zone       = isset( $entry['zone'] ) ? sanitize_key( $entry['zone'] ) : '';

			if ( ! in_array( $zone, self::ZONES, true ) ) {
				$zone = $element->get_default_zone();
			}

			$stack[] = array(
				'element'  => $name,
				'zone'     => $zone,
				'visible'  => ! isset( $entry['visible'] ) || (bool) $entry['visible'],
				'settings' => $this->sanitize_element_settings( $entry ),
			);
		}

		return $stack;
	}

	/**
	 * Instantiate the elements of a stack, grouped by zone and in stack order.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $raw Raw or already sanitised stack data.
	 * @return array<string, Element[]> Zone name to elements. Every zone key is present.
	 */
	public function build_stack( $raw ) {
		$zones = array_fill_keys( self::ZONES, array() );

		foreach ( $this->sanitize_stack( $raw ) as $entry ) {
			if ( ! $entry['visible'] ) {
				continue;
			}

			$element = $this->create_element( $entry['element'], $entry['settings'] );

			if ( $element instanceof Element ) {
				$zones[ $entry['zone'] ][] = $element;
			}
		}

		return $zones;
	}

	/**
	 * Build one element by name.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name     Element name.
	 * @param array  $settings Per-element settings.
	 * @return Element|null Null when the name is not registered.
	 */
	public function create_element( $name, array $settings = array() ) {
		$available = $this->get_element_map();
		$name      = sanitize_key( $name );

		if ( ! isset( $available[ $name ] ) ) {
			return null;
		}

		$class_name = $available[ $name ];

		return new $class_name( $settings );
	}

	/**
	 * Reduce a stack row to the sanitised scalar settings its element can read.
	 *
	 * An Elementor repeater row is flat: its per-element controls sit alongside
	 * `element`, `zone` and `visible`. Those three are structural and stripped
	 * here; everything else scalar becomes a setting. A nested `settings` array
	 * is merged on top, which keeps presets and programmatic cards readable.
	 *
	 * The canvas template reads the same row object, so a setting has exactly
	 * one name on both sides and the two cannot drift apart.
	 *
	 * Individual elements additionally constrain their own settings to a
	 * whitelist or a numeric range when they read them.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $raw Raw stack row.
	 * @return array
	 */
	private function sanitize_element_settings( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$nested = isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : array();

		unset( $raw['element'], $raw['zone'], $raw['visible'], $raw['settings'] );

		$settings = array();

		foreach ( array_merge( $raw, $nested ) as $key => $value ) {
			$key = sanitize_key( $key );

			if ( '' === $key || is_array( $value ) || is_object( $value ) ) {
				continue;
			}

			if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
				$settings[ $key ] = $value;

				continue;
			}

			$settings[ $key ] = sanitize_text_field( (string) $value );
		}

		return $settings;
	}
}
