<?php
/**
 * What Pro adds, described for the free build.
 *
 * This file is deliberately *not* `__premium_only`. The free build needs to
 * know the names of the Pro presets so it can show them in the panel, greyed
 * and tagged, because a locked control a user cannot see is not an upgrade
 * surface — it is just a missing feature. What the free build must never have
 * is the presets themselves, and those live in
 * `includes/pro/presets__premium_only.php`, which Freemius strips.
 *
 * So: labels here, arrangements there.
 *
 * @package LoopKit
 * @since   1.4.0
 */

namespace LoopKit;

defined( 'ABSPATH' ) || exit;

/**
 * The catalogue of Pro additions, as names and labels only.
 *
 * @since 1.4.0
 */
class Pro_Catalog {

	/**
	 * Pro preset names mapped to their labels.
	 *
	 * The keys must match the keys in the premium preset file exactly, or a
	 * locked option would promise a preset that does not arrive with a licence.
	 * `Test_LoopKit_Pro_Catalog` asserts they stay in step.
	 *
	 * @since 1.4.0
	 *
	 * @return array<string, string>
	 */
	public static function get_preset_labels() {
		return array(
			'countdown_deal' => esc_html__( 'Countdown deal', 'loopkit-product-carousel' ),
			'last_few'       => esc_html__( 'Last few', 'loopkit-product-carousel' ),
			'flash_sale'     => esc_html__( 'Flash sale', 'loopkit-product-carousel' ),
			'scarcity'       => esc_html__( 'Scarcity', 'loopkit-product-carousel' ),
			'catalogue'      => esc_html__( 'Catalogue', 'loopkit-product-carousel' ),
			'spec_sheet'     => esc_html__( 'Spec sheet', 'loopkit-product-carousel' ),
			'brand_led'      => esc_html__( 'Brand led', 'loopkit-product-carousel' ),
			'wholesale'      => esc_html__( 'Wholesale', 'loopkit-product-carousel' ),
			'reviewed_plus'  => esc_html__( 'Reviewed plus', 'loopkit-product-carousel' ),
			'magazine'       => esc_html__( 'Magazine', 'loopkit-product-carousel' ),
			'quiet'          => esc_html__( 'Quiet', 'loopkit-product-carousel' ),
			'gallery'        => esc_html__( 'Gallery', 'loopkit-product-carousel' ),
			'hover_detail'   => esc_html__( 'Hover detail', 'loopkit-product-carousel' ),
			'badge_stack'    => esc_html__( 'Badge stack', 'loopkit-product-carousel' ),
			'price_first'    => esc_html__( 'Price first', 'loopkit-product-carousel' ),
			'everything'     => esc_html__( 'Everything', 'loopkit-product-carousel' ),
		);
	}

	/**
	 * Whether a preset name belongs to Pro.
	 *
	 * @since 1.4.0
	 *
	 * @param string $name Preset name.
	 * @return bool
	 */
	public static function is_pro_preset( $name ) {
		return isset( self::get_preset_labels()[ sanitize_key( (string) $name ) ] );
	}

	/**
	 * Whether this site may use Pro features.
	 *
	 * Admin and editor only. Callers guard with loopkit_is_building_panel();
	 * before 1.4.1 the card controls did not, so this ran on every page view. A
	 * missing `loopkit_is_pro()` means the licensing file did not load, which
	 * is treated as "not licensed" rather than as an error.
	 *
	 * @since 1.4.0
	 *
	 * @return bool
	 */
	public static function is_active() {
		return function_exists( 'loopkit_is_pro' ) && loopkit_is_pro();
	}

	/**
	 * Preset options for the panel, with the Pro ones shown and tagged.
	 *
	 * Two different situations end up here, and both have to be handled.
	 *
	 * In the free build the premium file is gone, so the Pro presets are not
	 * registered at all and are appended as locked entries — otherwise there
	 * would be nothing to show and no upgrade surface.
	 *
	 * In the premium build the file is present whatever the licence says,
	 * because that is what lets an expired licence keep rendering. The presets
	 * are therefore already registered and usable, so an unlicensed site must
	 * have them *relabelled* rather than skipped. Leaving them untagged would
	 * hand every Pro preset to anyone who installed the premium zip.
	 *
	 * @since 1.4.0
	 *
	 * @param array<string, string> $options Options the site can use, name to label.
	 * @return array<string, string>
	 */
	public static function add_locked_preset_options( array $options ) {
		if ( self::is_active() ) {
			return $options;
		}

		foreach ( self::get_preset_labels() as $name => $label ) {
			$options[ $name ] = sprintf(
				/* translators: %s: the name of a preset that requires LoopKit Pro. */
				esc_html__( '%s (Pro)', 'loopkit-product-carousel' ),
				$label
			);
		}

		return $options;
	}

	/**
	 * Where to send someone who wants Pro.
	 *
	 * Freemius' own pricing screen when the SDK is present, so the upgrade
	 * stays inside wp-admin rather than bouncing through the marketing site.
	 *
	 * @since 1.4.0
	 *
	 * @return string
	 */
	public static function get_upgrade_url() {
		if ( function_exists( 'loopkit_fs' ) ) {
			$fs = loopkit_fs();

			if ( method_exists( $fs, 'get_upgrade_url' ) ) {
				return (string) $fs->get_upgrade_url();
			}
		}

		return 'https://modinatheme.com/loopkit/pricing/';
	}
}
