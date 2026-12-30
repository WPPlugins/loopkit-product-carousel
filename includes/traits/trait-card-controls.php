<?php
/**
 * Card Builder controls.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Traits;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use LoopKit\Card\Card_Renderer;
use LoopKit\Card\Card_Schema;
use LoopKit\Render\Preset_Library;
use LoopKit\Render\Preset_Store;
use LoopKit\Card\Elements\Short_Description;
use LoopKit\Card\Elements\Title;

defined( 'ABSPATH' ) || exit;

/**
 * The Card Builder: a repeater whose rows are the card's elements.
 *
 * Dragging a row reorders the card. The repeater's control names are read
 * verbatim by both {@see Card_Schema::sanitize_stack()} on the server and the
 * canvas template in the browser, so a row is described once and understood in
 * both places.
 *
 * @since 1.0.0
 */
trait Card_Controls {
	/*
	 * loopkit_is_building_panel() comes from here. It was reachable before
	 * only because the widget happens to compose Query_Controls, which
	 * composes Panel_Options — so this trait worked by luck of assembly
	 * order. Stating the dependency means a widget can use this trait on
	 * its own. @since 1.5.0
	 */
	use Panel_Options;

	/**
	 * Register the Card Builder section.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function register_card_controls() {
		$schema = new Card_Schema();

		$this->start_controls_section(
			'loopkit_section_card',
			array(
				'label' => esc_html__( 'Card', 'loopkit-product-carousel' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$presets = new Preset_Library();

		$this->add_control(
			Card_Renderer::LAYOUT_CONTROL,
			array(
				'label'   => esc_html__( 'Card layout', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'preset',
				'options' => array(
					'preset'                     => esc_html__( 'Start from a preset', 'loopkit-product-carousel' ),
					Card_Renderer::LAYOUT_CUSTOM => esc_html__( 'Build it myself', 'loopkit-product-carousel' ),
				),
			)
		);

		$this->add_control(
			Card_Renderer::PRESET_CONTROL,
			array(
				'label'       => esc_html__( 'Preset', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => Preset_Library::DEFAULT_PRESET,
				// Locked options are a panel affordance, and is_active() reads
				// the licence. register_controls() also runs when a page
				// renders, so without this guard every front-end page view
				// asked Freemius about the licence (since 1.4.1).
				'options'     => $this->loopkit_is_building_panel()
					? \LoopKit\Pro_Catalog::add_locked_preset_options( $presets->get_options() )
					: $presets->get_options(),
				'condition'   => array( Card_Renderer::LAYOUT_CONTROL . '!' => Card_Renderer::LAYOUT_CUSTOM ),
				'description' => esc_html__( 'Presets are element arrangements, not skins. Colours and type still come from the Style tab, so a preset always looks like your site.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			Card_Renderer::STACK_CONTROL,
			array(
				'label'       => esc_html__( 'Elements', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $this->loopkit_get_card_repeater( $schema )->get_controls(),
				'default'     => $this->loopkit_get_card_defaults( $schema ),
				// Row titles come from the elements' own labels, so acronyms read as
				// acronyms and a translated panel shows translated rows. Deriving
				// them from the machine name gave "Sku".
				'title_field' => '{{{ ' . wp_json_encode( (object) $schema->get_element_options() ) . '[ element ] || element }}}',
				'condition'   => array( Card_Renderer::LAYOUT_CONTROL => Card_Renderer::LAYOUT_CUSTOM ),
				'description' => esc_html__( 'Drag to reorder. Each element can sit in the image area, the content area, or the hover overlay.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			Preset_Store::NAME_CONTROL,
			array(
				'label'       => esc_html__( 'Save this card as a preset', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Preset name', 'loopkit-product-carousel' ),
				'label_block' => true,
				'separator'   => 'before',
				'condition'   => array( Card_Renderer::LAYOUT_CONTROL => Card_Renderer::LAYOUT_CUSTOM ),
			)
		);

		$this->add_control(
			'loopkit_preset_save',
			array(
				'type'        => Controls_Manager::BUTTON,
				'text'        => esc_html__( 'Save preset', 'loopkit-product-carousel' ),
				'event'       => Preset_Store::SAVE_EVENT,
				'condition'   => array( Card_Renderer::LAYOUT_CONTROL => Card_Renderer::LAYOUT_CUSTOM ),
				'description' => esc_html__( 'Saved presets are shared by every carousel on this site. Saving under an existing name replaces that preset.', 'loopkit-product-carousel' ),
			)
		);

		$this->add_control(
			'loopkit_preset_delete',
			array(
				'type'        => Controls_Manager::BUTTON,
				'text'        => esc_html__( 'Delete this saved preset', 'loopkit-product-carousel' ),
				'event'       => Preset_Store::DELETE_EVENT,
				'condition'   => array( Card_Renderer::LAYOUT_CONTROL . '!' => Card_Renderer::LAYOUT_CUSTOM ),
				'description' => esc_html__( 'Only presets you saved can be deleted. Carousels using a deleted preset switch to Classic.', 'loopkit-product-carousel' ),
			)
		);

		/*
		 * The second and last upgrade surface, per PRO-PLAN section 5. One row,
		 * at the foot of the section whose locked options it explains, and only
		 * when there is no licence. The dashboard notice the PRD allowed was
		 * dropped deliberately: a quiet admin is part of what this plugin is
		 * sold on.
		 */
		if ( $this->loopkit_is_building_panel() && ! \LoopKit\Pro_Catalog::is_active() ) {
			$this->add_control(
				'loopkit_go_pro',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						'<a class="loopkit-go-pro" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
						esc_url( \LoopKit\Pro_Catalog::get_upgrade_url() ),
						esc_html__( 'Sixteen more presets with LoopKit Pro', 'loopkit-product-carousel' )
					),
					'content_classes' => 'loopkit-go-pro-row',
					'separator'       => 'before',
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Build the repeater that describes one card element.
	 *
	 * @since 1.0.0
	 *
	 * @param Card_Schema $schema Element definitions.
	 * @return Repeater
	 */
	protected function loopkit_get_card_repeater( Card_Schema $schema ) {
		$repeater = new Repeater();

		$repeater->add_control(
			'element',
			array(
				'label'   => esc_html__( 'Element', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => $schema->get_element_options(),
			)
		);

		$repeater->add_control(
			'zone',
			array(
				'label'   => esc_html__( 'Zone', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SELECT,
				'default' => Card_Schema::ZONE_CONTENT,
				'options' => $schema->get_zone_options(),
			)
		);

		$repeater->add_control(
			'visible',
			array(
				'label'   => esc_html__( 'Show', 'loopkit-product-carousel' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		foreach ( Card_Schema::get_devices() as $device => $label ) {
			$repeater->add_control(
				'hide_' . $device,
				array(
					'label'     => sprintf(
						/* translators: %s: device name, such as Mobile. */
						esc_html__( 'Hide on %s', 'loopkit-product-carousel' ),
						esc_html( $label )
					),
					'type'      => Controls_Manager::SWITCHER,
					'default'   => '',
					'condition' => array( 'visible' => 'yes' ),
				)
			);
		}

		$repeater->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Image size', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'woocommerce_thumbnail',
				'options'   => $this->loopkit_get_image_size_options(),
				'condition' => array( 'element' => 'image' ),
			)
		);

		$repeater->add_control(
			'hover_flip',
			array(
				'label'       => esc_html__( 'Flip to gallery image on hover', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'condition'   => array( 'element' => 'image' ),
				'description' => esc_html__( 'Only products with a gallery image will flip.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'tag',
			array(
				'label'     => esc_html__( 'HTML tag', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array_combine( Title::TAGS, Title::TAGS ),
				'condition' => array( 'element' => 'title' ),
			)
		);

		$repeater->add_control(
			'word_limit',
			array(
				'label'       => esc_html__( 'Word limit', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => Short_Description::MAX_WORDS,
				'condition'   => array( 'element' => array( 'title', 'short_description' ) ),
				'description' => esc_html__( 'Zero shows the full text.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'badge_format',
			array(
				'label'     => esc_html__( 'Badge shows', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text'       => esc_html__( 'A word', 'loopkit-product-carousel' ),
					'percentage' => esc_html__( 'The discount', 'loopkit-product-carousel' ),
				),
				'condition' => array( 'element' => 'sale_badge' ),
			)
		);

		$repeater->add_control(
			'badge_text',
			array(
				'label'       => esc_html__( 'Badge text', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Sale', 'loopkit-product-carousel' ),
				'condition'   => array(
					'element'      => 'sale_badge',
					'badge_format' => 'text',
				),
			)
		);

		$repeater->add_control(
			'show_in_stock',
			array(
				'label'       => esc_html__( 'Show when in stock', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'condition'   => array( 'element' => 'stock_badge' ),
				'description' => esc_html__( 'Turn this off to badge only low and out of stock products.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'brand_limit',
			array(
				'label'       => esc_html__( 'Most brands to show', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 10,
				'condition'   => array( 'element' => 'brand' ),
				'description' => esc_html__( 'Zero shows every brand the product has.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'stock_bar_threshold',
			array(
				'label'       => esc_html__( 'Show only below', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 999,
				'condition'   => array( 'element' => 'stock_bar' ),
				'description' => esc_html__( 'Units remaining. Zero shows the bar whenever the product manages stock.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'show_stock_bar_text',
			array(
				'label'       => esc_html__( 'Show the units left', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'condition'   => array( 'element' => 'stock_bar' ),
				'description' => esc_html__( 'Turn this off for the bar on its own.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'show_sku_label',
			array(
				'label'       => esc_html__( 'Show the SKU label', 'loopkit-product-carousel' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'condition'   => array( 'element' => 'sku' ),
				'description' => esc_html__( 'Turn this off to show the code on its own.', 'loopkit-product-carousel' ),
			)
		);

		$repeater->add_control(
			'show_when_empty',
			array(
				'label'     => esc_html__( 'Show with no reviews', 'loopkit-product-carousel' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'element' => 'rating' ),
			)
		);

		return $repeater;
	}

	/**
	 * The rows a new carousel starts with.
	 *
	 * Taken from {@see Card_Schema::get_default_stack()} so the panel and the
	 * server agree on what a default card is.
	 *
	 * @since 1.0.0
	 *
	 * @param Card_Schema $schema Element definitions.
	 * @return array
	 */
	protected function loopkit_get_card_defaults( Card_Schema $schema ) {
		$defaults = array();

		foreach ( $schema->get_default_stack() as $entry ) {
			$defaults[] = array(
				'element' => $entry['element'],
				'zone'    => $entry['zone'],
				'visible' => 'yes',
			);
		}

		return $defaults;
	}

	/**
	 * The registered image sizes a card image can use.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	protected function loopkit_get_image_size_options() {
		$options = array();

		foreach ( array_merge( get_intermediate_image_sizes(), array( 'full' ) ) as $size ) {
			$options[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}

		return $options;
	}
}
