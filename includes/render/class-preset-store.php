<?php
/**
 * Card presets saved from the Elementor panel.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit\Render;

use LoopKit\Card\Card_Schema;
use LoopKit\Preview;

defined( 'ABSPATH' ) || exit;

/**
 * Stores card arrangements a site builder saves by name, and offers them to
 * every carousel on the site.
 *
 * Saved presets are the one piece of carousel configuration LoopKit keeps
 * outside Elementor, in a single option array that uninstall removes. They are
 * plain data, exactly like the built-in presets, and reach the library through
 * the public `loopkit_preset_templates` filter, so a saved preset renders through
 * the same code as every other card and the canvas can draw it without a reload.
 *
 * Presets are never managed from wp-admin. Saving and deleting happen from the widget panel,
 * through the REST routes below.
 *
 * @since 1.0.0
 */
class Preset_Store {

	/**
	 * Option holding every saved preset.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTION = 'loopkit_card_presets';

	/**
	 * Prefix that marks a preset as saved, and keeps it apart from built-in names.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const ID_PREFIX = 'saved_';

	/**
	 * How many presets a site can save.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_PRESETS = 50;

	/**
	 * Longest preset name accepted, in characters.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const MAX_NAME_LENGTH = 60;

	/**
	 * REST route, relative to the plugin namespace.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const REST_ROUTE = '/presets';

	/**
	 * Widget control holding the name to save the card under.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const NAME_CONTROL = 'loopkit_preset_name';

	/**
	 * Editor event the Save button fires.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const SAVE_EVENT = 'loopkit:preset:save';

	/**
	 * Editor event the Delete button fires.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const DELETE_EVENT = 'loopkit:preset:delete';

	/**
	 * Element definitions, used to validate every saved stack.
	 *
	 * @since 1.0.0
	 * @var   Card_Schema
	 */
	private $schema;

	/**
	 * Build the store.
	 *
	 * @since 1.0.0
	 *
	 * @param Card_Schema|null $schema Schema to validate against. A default one is built when omitted.
	 */
	public function __construct( ?Card_Schema $schema = null ) {
		$this->schema = $schema instanceof Card_Schema ? $schema : new Card_Schema();
	}

	/**
	 * Offer saved presets to the library and register the routes.
	 *
	 * The filter runs early, at priority 5, so a theme or plugin filtering
	 * presets at the default priority still sees, and can adjust, saved ones.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'loopkit_preset_templates', array( $this, 'add_to_library' ), 5 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Add saved presets to the library, never replacing a preset of the same name.
	 *
	 * @since 1.0.0
	 *
	 * @param array $presets Preset name to definition.
	 * @return array
	 */
	public function add_to_library( $presets ) {
		$presets = is_array( $presets ) ? $presets : array();

		foreach ( $this->get_saved() as $id => $preset ) {
			if ( ! isset( $presets[ $id ] ) ) {
				$presets[ $id ] = $preset;
			}
		}

		return $presets;
	}

	/**
	 * Every saved preset, validated as it is read.
	 *
	 * The option is re-checked on every read rather than trusted, so a hand
	 * edited or corrupted value can only ever drop presets, not break a card.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array{label: string, stack: array}>
	 */
	public function get_saved() {
		$stored = get_option( self::OPTION, array() );
		$saved  = array();

		if ( ! is_array( $stored ) ) {
			return $saved;
		}

		foreach ( $stored as $id => $preset ) {
			$id = sanitize_key( (string) $id );

			if ( 0 !== strpos( $id, self::ID_PREFIX ) || ! is_array( $preset ) || empty( $preset['stack'] ) ) {
				continue;
			}

			$rows = $this->to_rows( $preset['stack'] );

			if ( empty( $rows ) ) {
				continue;
			}

			$saved[ $id ] = array(
				'label' => isset( $preset['label'] ) ? sanitize_text_field( (string) $preset['label'] ) : $id,
				'stack' => $rows,
			);
		}

		return $saved;
	}

	/**
	 * Save a card arrangement under a name.
	 *
	 * Saving under a name that already exists replaces that preset, which is
	 * what a builder expects when they tweak a card and save it again.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name  Preset name.
	 * @param mixed  $stack Element stack, in the Card Builder repeater's shape.
	 * @return string|\WP_Error The preset id, or an error.
	 */
	public function save( $name, $stack ) {
		$name = trim( sanitize_text_field( (string) $name ) );

		if ( '' === $name ) {
			return new \WP_Error( 'loopkit_preset_name', __( 'Give the preset a name.', 'loopkit-product-carousel' ), array( 'status' => 400 ) );
		}

		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, self::MAX_NAME_LENGTH ) : substr( $name, 0, self::MAX_NAME_LENGTH );
		$rows = $this->to_rows( $stack );

		if ( empty( $rows ) ) {
			return new \WP_Error( 'loopkit_preset_empty', __( 'The card has no elements to save.', 'loopkit-product-carousel' ), array( 'status' => 400 ) );
		}

		$id    = $this->get_id( $name );
		$saved = $this->get_saved();

		if ( ! isset( $saved[ $id ] ) && count( $saved ) >= self::MAX_PRESETS ) {
			return new \WP_Error(
				'loopkit_preset_limit',
				sprintf(
					/* translators: %d: maximum number of saved presets. */
					__( 'A site can save up to %d presets. Delete one to save another.', 'loopkit-product-carousel' ),
					self::MAX_PRESETS
				),
				array( 'status' => 400 )
			);
		}

		$saved[ $id ] = array(
			'label' => $name,
			'stack' => $rows,
		);

		update_option( self::OPTION, $saved, false );

		return $id;
	}

	/**
	 * Delete a saved preset.
	 *
	 * Carousels that used it fall back to the default preset, as they would for
	 * any preset name the library no longer knows.
	 *
	 * @since 1.0.0
	 *
	 * @param string $id Preset id.
	 * @return true|\WP_Error
	 */
	public function delete( $id ) {
		$id    = sanitize_key( (string) $id );
		$saved = $this->get_saved();

		if ( ! isset( $saved[ $id ] ) ) {
			return new \WP_Error( 'loopkit_preset_missing', __( 'That preset is not a saved preset.', 'loopkit-product-carousel' ), array( 'status' => 404 ) );
		}

		unset( $saved[ $id ] );

		update_option( self::OPTION, $saved, false );

		return true;
	}

	/**
	 * Register the save and delete routes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			Preview::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'handle_save' ),
					'permission_callback' => array( $this, 'check_permission' ),
					'args'                => array(
						'name'  => array(
							'description' => __( 'Name to save the card under.', 'loopkit-product-carousel' ),
							'type'        => 'string',
							'required'    => true,
						),
						'stack' => array(
							'description'       => __( 'The card element stack to save.', 'loopkit-product-carousel' ),
							'type'              => 'array',
							'required'          => true,
							'validate_callback' => static function ( $value ) {
								return is_array( $value );
							},
						),
					),
				),
			)
		);

		register_rest_route(
			Preview::REST_NAMESPACE,
			self::REST_ROUTE . '/(?P<id>' . self::ID_PREFIX . '[a-z0-9_\-]+)',
			array(
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'handle_delete' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);
	}

	/**
	 * Whether the current user may save or delete presets.
	 *
	 * Saved presets are shared by every carousel on the site, so changing one
	 * changes pages other people wrote. That needs more than the capability to
	 * edit your own posts.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function check_permission() {
		return current_user_can( 'edit_others_posts' );
	}

	/**
	 * REST callback: save a preset.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_save( \WP_REST_Request $request ) {
		$id = $this->save( $request->get_param( 'name' ), $request->get_param( 'stack' ) );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return rest_ensure_response( $this->get_library_response( $id ) );
	}

	/**
	 * REST callback: delete a preset.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_delete( \WP_REST_Request $request ) {
		$result = $this->delete( $request->get_param( 'id' ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $this->get_library_response( '' ) );
	}

	/**
	 * The whole preset library after a change, for the canvas and the panel.
	 *
	 * Returning every preset, not just the changed one, lets the editor replace
	 * its copy outright, so it can never keep a preset the server no longer has.
	 *
	 * @since 1.0.0
	 *
	 * @param string $id The preset that changed, or an empty string.
	 * @return array{id: string, presets: array, options: array}
	 */
	private function get_library_response( $id ) {
		$library = new Preset_Library();

		return array(
			'id'      => $id,
			'presets' => $library->get_stack_map(),
			'options' => $library->get_options(),
		);
	}

	/**
	 * A stable id for a preset name.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Preset name.
	 * @return string
	 */
	private function get_id( $name ) {
		$slug = sanitize_key( sanitize_title( $name ) );

		if ( '' === $slug ) {
			$slug = substr( md5( $name ), 0, 12 );
		}

		return self::ID_PREFIX . substr( $slug, 0, 40 );
	}

	/**
	 * Validate a stack and write it back in the row shape presets use.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $stack Raw stack.
	 * @return array Rows, as {@see Preset_Library::row()} builds them.
	 */
	private function to_rows( $stack ) {
		$rows = array();

		foreach ( $this->schema->sanitize_stack( $stack ) as $entry ) {
			$rows[] = array_merge(
				array(
					'element' => $entry['element'],
					'zone'    => $entry['zone'],
					'visible' => $entry['visible'] ? 'yes' : '',
				),
				$entry['settings']
			);
		}

		return $rows;
	}
}
