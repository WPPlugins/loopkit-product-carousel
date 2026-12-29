<?php
/**
 * Editor preview data.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

use LoopKit\Card\Card_Renderer;
use LoopKit\Render\Preset_Store;
use LoopKit\Query\Term_Query;
use LoopKit\Render\Term_Card_Renderer;
use LoopKit\Render\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Supplies the Elementor canvas with product data.
 *
 * The canvas draws cards in JavaScript, so it needs product data rather than
 * product markup. This route returns exactly that: one object per product,
 * shaped by {@see Card_Renderer::get_product_data()}.
 *
 * It is deliberately the only network call the editor makes. Style, motion and
 * card-layout controls all redraw from data already in the browser; only a
 * change to the query itself comes back here.
 *
 * The route is registered on every request rather than only when the editor
 * loads — a REST call arrives as its own request, long after the editor page
 * was served, so there is no editor context to gate registration on. Access is
 * gated where it belongs, on the capability.
 *
 * @since 1.0.0
 */
class Preview {

	/**
	 * REST namespace.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const REST_NAMESPACE = 'loopkit/v1';

	/**
	 * REST route, relative to the namespace.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const REST_ROUTE = '/preview';

	/**
	 * Per-element settings that change the payload the server builds.
	 *
	 * Everything else a card element offers — word limits, badge formats,
	 * visibility, which zone it sits in — is applied to existing data in the
	 * browser. Only these force a fresh payload, so reordering or removing an
	 * element never touches the network.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const PAYLOAD_ELEMENT_SETTINGS = array( 'image_size' );

	/**
	 * Carousel renderer, used for its settings mapping.
	 *
	 * @since 1.0.0
	 * @var   Renderer
	 */
	private $renderer;

	/**
	 * Build the preview provider.
	 *
	 * @since 1.0.0
	 *
	 * @param Renderer|null $renderer Renderer to use. A default one is built when omitted.
	 */
	public function __construct( ?Renderer $renderer = null ) {
		$this->renderer = $renderer instanceof Renderer ? $renderer : new Renderer();
	}

	/**
	 * Register the route and the editor configuration.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_config' ), 20 );
	}

	/**
	 * Register the preview route.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'get_preview' ),
					'permission_callback' => array( $this, 'check_permission' ),
					'args'                => array(
						'settings' => array(
							'description'       => __( 'Widget settings to build the preview from.', 'loopkit-product-carousel' ),
							'type'              => 'object',
							'required'          => true,
							'validate_callback' => static function ( $value ) {
								return is_array( $value );
							},
						),
						'type'     => array(
							'description' => __( 'What the preview should return: products or terms.', 'loopkit-product-carousel' ),
							'type'        => 'string',
							'default'     => 'products',
							'enum'        => array( 'products', 'terms' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Whether the current user may request a preview.
	 *
	 * A nonce alone is not authorisation. Previewing exposes product data for
	 * unpublished and catalogue-hidden products, so it needs the same capability
	 * Elementor requires to open the editor at all.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function check_permission() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Build the preview payload for a set of widget settings.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response
	 */
	public function get_preview( \WP_REST_Request $request ) {
		$settings = (array) $request->get_param( 'settings' );

		if ( 'terms' === $request->get_param( 'type' ) ) {
			return rest_ensure_response( $this->get_term_preview( $settings ) );
		}

		$cards    = $this->renderer->get_card_renderer();
		$stack    = $this->renderer->get_card_stack( $settings );
		$products = $this->renderer->get_product_query()->get_products(
			$this->renderer->get_query_settings( $settings )
		);

		$payload = array();

		foreach ( $products as $product ) {
			$payload[] = $cards->get_product_data( $product, $stack );
		}

		return rest_ensure_response(
			array(
				'products' => $payload,
				'total'    => count( $payload ),
			)
		);
	}

	/**
	 * The payload a category carousel needs to draw itself.
	 *
	 * @since 1.1.0
	 *
	 * @param array $settings Raw widget settings.
	 * @return array{terms: array, total: int}
	 */
	private function get_term_preview( array $settings ) {
		$query = new Term_Query();
		$cards = new Term_Card_Renderer();
		$card  = Term_Card_Renderer::widget_settings( $settings );

		$payload = array();

		foreach ( $query->get_terms( Term_Query::widget_settings( $settings ) ) as $term ) {
			$payload[] = $cards->get_term_data( $term, $card );
		}

		return array(
			'terms' => $payload,
			'total' => count( $payload ),
		);
	}

	/**
	 * Hand the canvas everything it needs to draw without asking again.
	 *
	 * Attached to the editor panel bundle, because that is the window in which
	 * `content_template()` runs.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_editor_config() {
		wp_add_inline_script(
			Assets::EDITOR_SCRIPT,
			'window.LoopKitEditorConfig = ' . wp_json_encode( $this->get_editor_config() ) . ';',
			'before'
		);
	}

	/**
	 * The configuration object handed to the editor bundle.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_editor_config() {
		$library = $this->renderer->get_preset_library();

		return array(
			'path'              => '/' . self::REST_NAMESPACE . self::REST_ROUTE,
			'schema'            => $this->renderer->get_normalization_schema(),
			'queryControls'     => array_values( Renderer::get_query_control_map() ),
			'termControls'      => array_merge( Term_Query::get_control_names(), Term_Card_Renderer::get_control_names() ),
			'stackControl'      => Card_Renderer::STACK_CONTROL,
			'layoutControl'     => Card_Renderer::LAYOUT_CONTROL,
			'presetControl'     => Card_Renderer::PRESET_CONTROL,
			'payloadKeys'       => self::PAYLOAD_ELEMENT_SETTINGS,
			'engine'            => Renderer::ENGINE,
			'defaultPreset'     => \LoopKit\Render\Preset_Library::DEFAULT_PRESET,
			'presets'           => $library->get_stack_map(),
			// Locked Pro options go through the same path as the usable ones.
			// applyPresets() in editor.js rewrites this dropdown at runtime, so
			// anything missing here is silently dropped from the panel the
			// first time someone saves or deletes a preset.
			'presetOptions'     => \LoopKit\Pro_Catalog::add_locked_preset_options( $library->get_options() ),
			'lockedPresets'     => \LoopKit\Pro_Catalog::is_active() ? array() : array_keys( \LoopKit\Pro_Catalog::get_preset_labels() ),
			'upgradeUrl'        => \LoopKit\Pro_Catalog::get_upgrade_url(),
			'presetsPath'       => '/' . self::REST_NAMESPACE . Preset_Store::REST_ROUTE,
			'savedPrefix'       => Preset_Store::ID_PREFIX,
			'presetNameControl' => Preset_Store::NAME_CONTROL,
			'presetEvents'      => array(
				'save'   => Preset_Store::SAVE_EVENT,
				'delete' => Preset_Store::DELETE_EVENT,
			),
			'i18n'              => array(
				'nameRequired'  => __( 'Give the preset a name first.', 'loopkit-product-carousel' ),
				'saved'         => __( 'Preset saved. Choose it from Preset on any carousel.', 'loopkit-product-carousel' ),
				'saveFailed'    => __( 'The preset could not be saved.', 'loopkit-product-carousel' ),
				'deleteBuiltIn' => __( 'Only presets you saved can be deleted.', 'loopkit-product-carousel' ),
				'presetIsPro'   => __( 'That preset is part of LoopKit Pro. The carousel has been set back to Classic.', 'loopkit-product-carousel' ),
				/* translators: %s: name of the saved preset. */
				'deleteConfirm' => __( 'Delete the saved preset "%s"? Carousels using it will switch to Classic.', 'loopkit-product-carousel' ),
				'deleted'       => __( 'Preset deleted.', 'loopkit-product-carousel' ),
				'deleteFailed'  => __( 'The preset could not be deleted.', 'loopkit-product-carousel' ),
			),
		);
	}
}
