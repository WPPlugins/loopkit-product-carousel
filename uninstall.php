<?php
/**
 * Removes everything LoopKit stored when the plugin is deleted.
 *
 * Carousel configuration lives in Elementor's own post meta and is intentionally
 * left alone: deleting it would destroy page content. The only data LoopKit owns
 * is the saved card preset library.
 *
 * @package LoopKit
 * @since   1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Option names owned by this plugin.
 *
 * @since 1.0.0
 */
$loopkit_options = array(
	'loopkit_card_presets',
	'loopkit_version',
);

foreach ( $loopkit_options as $loopkit_option ) {
	delete_option( $loopkit_option );
}

// The welcome notice's per-user dismissal flag. User meta is shared by every
// site in a network, so this runs once, outside the per-site loop below.
delete_metadata( 'user', 0, 'loopkit_welcome_dismissed', '', true );

if ( is_multisite() ) {
	foreach ( $loopkit_options as $loopkit_option ) {
		delete_site_option( $loopkit_option );
	}

	$loopkit_site_ids = get_sites(
		array(
			'fields'                 => 'ids',
			'number'                 => 0,
			'update_site_meta_cache' => false,
		)
	);

	foreach ( $loopkit_site_ids as $loopkit_site_id ) {
		switch_to_blog( $loopkit_site_id );

		foreach ( $loopkit_options as $loopkit_option ) {
			delete_option( $loopkit_option );
		}

		restore_current_blog();
	}
}
