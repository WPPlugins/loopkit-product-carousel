<?php
/**
 * Helpers shared by the control traits that populate selects.
 *
 * @package LoopKit
 * @since   1.1.0
 */

namespace LoopKit\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * Option lists for Elementor selects, built only when a panel is being drawn.
 *
 * `register_controls()` also runs when a page renders on the frontend, and
 * populating a select with every product or term there would put a needless
 * query on every page view.
 *
 * @since 1.1.0
 */
trait Panel_Options {

	/**
	 * Highest number of options a product or term select will offer.
	 *
	 * @since 1.1.0
	 * @var   int
	 */
	protected static $loopkit_option_limit = 100;

	/**
	 * Whether the panel is currently being built for the editor.
	 *
	 * @since 1.1.0
	 *
	 * @return bool
	 */
	protected function loopkit_is_building_panel() {
		if ( is_admin() ) {
			return true;
		}

		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$elementor = \Elementor\Plugin::$instance;

		return isset( $elementor->editor ) && $elementor->editor->is_edit_mode();
	}

	/**
	 * Terms offered by a taxonomy control.
	 *
	 * @since 1.1.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $key      Term property to key the options by: slug or term_id.
	 * @return array<string, string> Term key to name.
	 */
	protected function loopkit_get_term_options( $taxonomy, $key = 'slug' ) {
		if ( ! $this->loopkit_is_building_panel() || ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => self::$loopkit_option_limit,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$options = array();

		foreach ( $terms as $term ) {
			$options[ 'term_id' === $key ? $term->term_id : $term->slug ] = $term->name;
		}

		return $options;
	}
}
