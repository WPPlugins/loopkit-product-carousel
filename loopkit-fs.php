<?php

/**
 * Freemius SDK initialisation.
 *
 * Loaded before the plugin bootstrap, because the SDK has to be able to handle
 * activation, opt-in and licence flows before anything else runs.
 *
 * Two rules from CLAUDE.md shape everything here:
 *
 * The free build carries no premium code path. Premium files and functions use
 * the `__premium_only` suffix, which Freemius' deployment strips when it builds
 * the WordPress.org version. That is the condition of staying in the directory,
 * so nothing in this plugin may hand-roll an `if ( is_pro() )` around a block of
 * premium behaviour.
 *
 * Licence state is an admin and editor concern. The renderer never asks whether
 * a licence is valid: card presets are data, and data that has already been
 * saved into a page keeps rendering whether or not the licence behind it is
 * still in date. See `Preset_Library` and `includes/pro/`.
 *
 * @package LoopKit
 * @since   1.4.0
 */
defined( 'ABSPATH' ) || exit;
if ( !function_exists( 'loopkit_fs' ) ) {
    /**
     * The Freemius SDK instance.
     *
     * @since 1.4.0
     *
     * @return Freemius
     */
    function loopkit_fs() {
        global $loopkit_fs;
        if ( !isset( $loopkit_fs ) ) {
            // The SDK lives at the plugin root rather than under vendor/,
            // because .distignore excludes vendor/ from the released package
            // and a stripped SDK is a fatal error on activation.
            require_once __DIR__ . '/freemius/start.php';
            $loopkit_fs = fs_dynamic_init( array(
                'id'               => '51691',
                'slug'             => 'loopkit-product-carousel',
                'type'             => 'plugin',
                'public_key'       => 'pk_6676d1f3581b942494f7a5e190664',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'anonymous_mode'   => true,
                'menu'             => array(
                    'slug'       => 'loopkit',
                    'first-path' => 'admin.php?page=loopkit',
                    'contact'    => false,
                    'support'    => false,
                    'account'    => true,
                    'pricing'    => true,
                ),
                'is_live'          => true,
                'is_org_compliant' => true,
            ) );
        }
        return $loopkit_fs;
    }

    // Start it up, and signal that the SDK is ready.
    loopkit_fs();
    /*
     * Restore the quiet admin LoopKit is sold on.
     *
     * 1.4.0 shipped fs_dynamic_init() with no filters, so every Freemius
     * default applied: activation redirected to the opt-in screen, that screen
     * replaced the LoopKit page, a trial banner appeared a day later and
     * returned monthly, and clicking Deactivate opened a survey. readme.txt
     * promised the opposite of all of it, which is a reason to uninstall and a
     * reason to leave a one-star review.
     *
     * 'anonymous_mode' above stops the SDK treating a fresh install as
     * activation mode, which is what caused both the redirect and the menu
     * override. These three filters close the rest. Opting in is still offered
     * on the LoopKit page for anyone who wants it; it is just never forced.
     *
     * @since 1.4.1
     */
    loopkit_fs()->add_filter( 'redirect_on_activation', '__return_false' );
    loopkit_fs()->add_filter( 'show_trial', '__return_false' );
    loopkit_fs()->add_filter( 'show_deactivation_feedback_form', '__return_false' );
    do_action( 'loopkit_fs_loaded' );
}
if ( !function_exists( 'loopkit_uninstall_cleanup' ) ) {
    /**
     * Remove everything LoopKit stored, when the plugin is deleted.
     *
     * This lived in `uninstall.php` until 1.4.0. Freemius has to own the
     * uninstall hook so that it can clear its own data and report the
     * uninstall, and a plugin that keeps its own `uninstall.php` silently
     * prevents that — the dashboard flags it.
     *
     * Carousel configuration lives in Elementor's post meta and is left alone
     * on purpose: deleting it would destroy page content. The only data LoopKit
     * owns is the saved card preset library.
     *
     * @since 1.4.0
     *
     * @return void
     */
    function loopkit_uninstall_cleanup() {
        $options = array('loopkit_card_presets', 'loopkit_version');
        foreach ( $options as $option ) {
            delete_option( $option );
        }
        // The welcome notice's per-user dismissal flag. User meta is shared by
        // every site in a network, so this runs once, outside the loop below.
        delete_metadata(
            'user',
            0,
            'loopkit_welcome_dismissed',
            '',
            true
        );
        if ( !is_multisite() ) {
            return;
        }
        foreach ( $options as $option ) {
            delete_site_option( $option );
        }
        $site_ids = get_sites( array(
            'fields'                 => 'ids',
            'number'                 => 0,
            'update_site_meta_cache' => false,
        ) );
        foreach ( $site_ids as $site_id ) {
            switch_to_blog( $site_id );
            foreach ( $options as $option ) {
                delete_option( $option );
            }
            restore_current_blog();
        }
    }

    loopkit_fs()->add_action( 'after_uninstall', 'loopkit_uninstall_cleanup' );
}
if ( !function_exists( 'loopkit_is_pro' ) ) {
    /**
     * Whether premium features may be used on this site.
     *
     * Admin and editor only. Nothing on the front end calls this: a carousel
     * that was built with Pro presets keeps rendering after a licence lapses,
     * so a client's live site never changes because a card expired. What a
     * lapsed licence stops is *editing* — the Pro controls lock in the panel.
     *
     * In the free build Freemius strips `can_use_premium_code__premium_only()`,
     * so the `method_exists` guard is what keeps that build fatal-free.
     *
     * @since 1.4.0
     *
     * @return bool
     */
    function loopkit_is_pro() {
        $fs = loopkit_fs();
        if ( !method_exists( $fs, 'can_use_premium_code__premium_only' ) ) {
            return false;
        }
        return (bool) $fs->can_use_premium_code__premium_only();
    }

}