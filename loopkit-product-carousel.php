<?php
/**
 * Plugin Name:       LoopKit – Product Carousel, Slider & Card Builder for WooCommerce
 * Plugin URI:        https://modinatheme.com/loopkit/
 * Description:       An Elementor-native WooCommerce product carousel. Build it where you build the page, with live editing and WCAG AA accessibility included.
 * Version:           1.4.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ModinaTheme
 * Author URI:        https://modinatheme.com/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       loopkit-product-carousel
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce, elementor
 *
 * LoopKit is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 3 of the License, or (at your option) any later
 * version.
 *
 * @package LoopKit
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin version.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_VERSION', '1.4.1' );

/**
 * Absolute path to this file. Used for HPOS declaration and plugin metadata.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_PLUGIN_FILE', __FILE__ );

/**
 * Absolute filesystem path to the plugin directory, with a trailing slash.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Public URL of the plugin directory, with a trailing slash.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename, e.g. loopkit-product-carousel/loopkit-product-carousel.php.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Licensing.
 *
 * Loaded here, before the platform requirement check below, so that a site
 * whose WooCommerce or Elementor has been deactivated can still see and manage
 * its licence rather than losing the account screen along with the carousel.
 *
 * @since 1.4.0
 */
require_once LOOPKIT_PATH . 'loopkit-fs.php';

/**
 * Minimum supported PHP version.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_MIN_PHP', '7.4' );

/**
 * Minimum supported WordPress version.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_MIN_WP', '6.0' );

/**
 * Minimum supported WooCommerce version.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_MIN_WC', '7.0' );

/**
 * Minimum supported Elementor version.
 *
 * @since 1.0.0
 */
define( 'LOOPKIT_MIN_ELEMENTOR', '3.15.0' );

/**
 * Detect the platform requirements that must be met before any plugin class loads.
 *
 * Only PHP and WordPress are checked here; WooCommerce and Elementor cannot be
 * detected this early and are handled by LoopKit\Compat on `plugins_loaded`.
 *
 * The result is deliberately untranslated. This runs while the plugin file is
 * being included, and since WordPress 6.7 a translation call that early raises a
 * `_doing_it_wrong` notice.
 *
 * @since 1.0.0
 *
 * @return array<int, array{name: string, required: string, current: string}> Empty when satisfied.
 */
function loopkit_get_unmet_platform_requirements() {
	global $wp_version;

	$unmet = array();

	if ( version_compare( PHP_VERSION, LOOPKIT_MIN_PHP, '<' ) ) {
		$unmet[] = array(
			'name'     => 'PHP',
			'required' => LOOPKIT_MIN_PHP,
			'current'  => PHP_VERSION,
		);
	}

	if ( version_compare( $wp_version, LOOPKIT_MIN_WP, '<' ) ) {
		$unmet[] = array(
			'name'     => 'WordPress',
			'required' => LOOPKIT_MIN_WP,
			'current'  => $wp_version,
		);
	}

	return $unmet;
}

/**
 * Render the admin notice shown when the PHP or WordPress requirement is unmet.
 *
 * Hooked to `admin_notices`, which runs well after `init`, so translating here
 * is safe.
 *
 * @since 1.0.0
 *
 * @return void
 */
function loopkit_render_platform_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$unmet = loopkit_get_unmet_platform_requirements();

	if ( empty( $unmet ) ) {
		return;
	}

	$items = '';

	foreach ( $unmet as $requirement ) {
		$items .= '<li>' . esc_html(
			sprintf(
				/* translators: 1: name of the required software, 2: minimum supported version, 3: version currently in use. */
				__( '%1$s %2$s or higher (you are running %3$s).', 'loopkit-product-carousel' ),
				$requirement['name'],
				$requirement['required'],
				$requirement['current']
			)
		) . '</li>';
	}

	printf(
		'<div class="notice notice-error is-dismissible"><p><strong>%1$s</strong> %2$s</p><ul class="ul-disc">%3$s</ul></div>',
		esc_html__( 'LoopKit is inactive.', 'loopkit-product-carousel' ),
		esc_html__( 'It needs the following to run:', 'loopkit-product-carousel' ),
		wp_kses_post( $items )
	);
}

if ( loopkit_get_unmet_platform_requirements() ) {
	add_action( 'admin_notices', 'loopkit_render_platform_notice' );

	return;
}

require_once LOOPKIT_PATH . 'includes/class-autoloader.php';

LoopKit\Autoloader::register();

/*
 * Premium extras.
 *
 * Guarded by file_exists() rather than a licence check, for two reasons.
 * Freemius strips every `__premium_only` file from the WordPress.org build, so
 * in the free version there is nothing here to find and no premium symbol is
 * ever named. And in the premium build the file loads whatever the licence
 * says, which is what lets a carousel built with Pro presets keep rendering
 * after a licence lapses. Editing is gated in the panel; rendering is not.
 */
$loopkit_pro_files = glob( LOOPKIT_PATH . 'includes/pro/*__premium_only.php' );

if ( is_array( $loopkit_pro_files ) ) {
	foreach ( $loopkit_pro_files as $loopkit_pro_file ) {
		require_once $loopkit_pro_file;
	}
}

LoopKit\Plugin::instance();
