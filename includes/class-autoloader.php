<?php
/**
 * Maps LoopKit namespaced class names onto WordPress coding standard file names.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

defined( 'ABSPATH' ) || exit;

/**
 * SPL autoloader for the LoopKit namespace.
 *
 * PSR-4 expects `Product_Query.php`; the WordPress coding standards require
 * `class-product-query.php`. This autoloader bridges the two so the plugin can
 * ship without a Composer `vendor/` directory, which WordPress.org reviewers
 * prefer.
 *
 * `LoopKit\Query\Product_Query`            -> includes/query/class-product-query.php
 * `LoopKit\Widgets\Product_Carousel_Widget` -> widgets/class-product-carousel-widget.php
 * `LoopKit\Traits\Query_Controls`          -> includes/traits/trait-query-controls.php
 *
 * @since 1.0.0
 */
final class Autoloader {

	/**
	 * Namespace prefix handled by this autoloader, including the trailing separator.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const PREFIX = 'LoopKit\\';

	/**
	 * Sub-namespaces that resolve to a directory in the plugin root rather than `includes/`.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const ROOT_NAMESPACES = array( 'widgets' );

	/**
	 * File name prefixes to try, in order.
	 *
	 * The WordPress standards use a different prefix per structure type, and a
	 * symbol's name alone does not say whether it is a class, trait or interface.
	 *
	 * @since 1.0.0
	 * @var   string[]
	 */
	const FILE_PREFIXES = array( 'class-', 'trait-', 'interface-' );

	/**
	 * Register the autoloader with SPL.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Resolve and require the file for a class name.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return;
		}

		foreach ( self::get_paths( substr( $class_name, strlen( self::PREFIX ) ) ) as $path ) {
			if ( is_readable( $path ) ) {
				require_once $path;

				return;
			}
		}
	}

	/**
	 * Build the candidate file paths for a name relative to the LoopKit namespace.
	 *
	 * @since 1.0.0
	 *
	 * @param string $relative_class Class name with the `LoopKit\` prefix removed.
	 * @return string[] Candidate absolute paths, most likely first.
	 */
	private static function get_paths( $relative_class ) {
		$segments = explode( '\\', $relative_class );
		$file     = array_pop( $segments );

		if ( '' === $file ) {
			return array();
		}

		$segments = array_map( array( __CLASS__, 'to_slug' ), $segments );
		$base     = LOOPKIT_PATH . 'includes/';

		if ( isset( $segments[0] ) && in_array( $segments[0], self::ROOT_NAMESPACES, true ) ) {
			$base = LOOPKIT_PATH;
		}

		$directory = empty( $segments ) ? '' : implode( '/', $segments ) . '/';
		$slug      = self::to_slug( $file );
		$paths     = array();

		foreach ( self::FILE_PREFIXES as $prefix ) {
			$paths[] = $base . $directory . $prefix . $slug . '.php';
		}

		return $paths;
	}

	/**
	 * Convert a namespace or class segment to its file name slug.
	 *
	 * @since 1.0.0
	 *
	 * @param string $segment Namespace or class segment.
	 * @return string Lowercase, hyphen separated slug.
	 */
	private static function to_slug( $segment ) {
		return strtolower( str_replace( '_', '-', $segment ) );
	}
}
