<?php
/**
 * Plugin Name: All In One Image Viewer
 * Plugin URI: https://bplugins.com/
 * Description: Turn an image into an interactive viewer: zoom, magnify, image map and 360° panorama rotation.
 * Version: 1.1.4
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: bPlugins
 * Author URI: https://bplugins.com/
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: image-viewer
 *
 * @fs_premium_only /vendor/freemius
 * @fs_free_only /vendor/freemius-lite
 */

// ABS PATH
if (!defined('ABSPATH')) { exit; }


if ( function_exists( 'iv_fs' ) ) {
    iv_fs()->set_basename( false, __FILE__ );
} else {
    // Constant
    $bpivb_http_host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
    // Local hosts carry a port (Studio serves on localhost:PORT), so an exact
    // 'localhost' comparison never matched and asset versions stayed frozen.
    $bpivb_is_local = (bool) preg_match( '/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $bpivb_http_host );
    define( 'BPIVB_PLUGIN_VERSION', $bpivb_is_local ? time() : '1.1.4' );
    define('BPIVB_PLUGIN_PATH', plugin_dir_path(__FILE__));
    define('BPIVB_DIR', plugin_dir_url(__FILE__));
    define('BPIVB_ASSETS_DIR', plugin_dir_url(__FILE__) . 'assets/');

    if ( ! function_exists( 'iv_fs' ) ) {
        function iv_fs() {
            global $iv_fs;
            if ( ! isset( $iv_fs ) ) {
                // Freemius SDK (free build, kept in vendor/freemius-lite).
                require_once BPIVB_PLUGIN_PATH . 'vendor/freemius-lite/start.php';

                $iv_fs_Config = [
                    '__FILE__'            => __FILE__,
                    'id'                  => '21722',
                    'slug'                => 'image-viewer',
                    'type'                => 'plugin',
                    'public_key'          => 'pk_7ca36303d5522e535067f3e4632f5',
                    'is_premium'          => false,
                    'has_premium_version' => true,
                    'has_addons'          => false,
                    'has_paid_plans'      => true,
                    'is_org_compliant'    => true,
                    'menu'                => array(
                        'slug'           => 'edit.php?post_type=bpivb',
                        'first-path'     => 'edit.php?post_type=bpivb&page=image_viewer_block#/welcome',
                        'contact'        => false,
                        'support'        => false,
                    ),
                ];

                $iv_fs = fs_lite_dynamic_init($iv_fs_Config);
            }
            return $iv_fs;
        }
        // Init Freemius Lite.
        iv_fs();
        // Show this plugin's own icon on the Freemius opt-in screen. Without it the SDK
        // looks inside its own folder and falls back to a grey plug.
        if ( method_exists( iv_fs(), 'add_filter' ) ) iv_fs()->add_filter( 'plugin_icon', function () {
            return wp_normalize_path( BPIVB_PLUGIN_PATH . 'assets/icon.svg' );
        } );
        do_action( 'iv_fs_loaded' );
    }

    // Main file logic
    require_once BPIVB_PLUGIN_PATH . 'includes/class-bpivbPlugin.php';
    require_once __DIR__ . '/includes/plugin-links.php';
    require_once __DIR__ . '/includes/block-category.php';

    // Ready-made sections for the inserter.
    require_once BPIVB_PLUGIN_PATH . 'includes/patterns.php';

    // Black Friday sale: its facts, its submenu page, and its page container.
    require_once BPIVB_PLUGIN_PATH . 'includes/admin/Deal.php';

    // Promotional notices (BFCM / Black Friday).
    require_once BPIVB_PLUGIN_PATH . 'includes/bfcm-notice.php';

    new bpivbPlugin();

    // Redirect to the Help & Demo page on first activation.
    register_activation_hook( __FILE__, 'bpivb_on_activation' );
    add_action( 'admin_init', 'bpivb_maybe_redirect_after_activation' );

    /**
     * Set a flag so we know a redirect is needed on the next admin page load.
     */
    function bpivb_on_activation() {
        update_option( 'bpivb_activation_redirect', true );
    }

    /**
     * Redirect to the Help & Demo dashboard page once after activation.
     */
    function bpivb_maybe_redirect_after_activation() {
        if ( ! get_option( 'bpivb_activation_redirect', false ) ) {
            return;
        }

        delete_option( 'bpivb_activation_redirect' );

        // Don't redirect on bulk activate or WP-CLI.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $activate_multi = isset( $_GET['activate-multi'] ) ? sanitize_text_field( wp_unslash( $_GET['activate-multi'] ) ) : '';
        if ( wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! empty( $activate_multi ) ) {
            return;
        }

        // The Freemius opt-in screen hides this plugin's menu until it is answered, so the page below
        // would say "not allowed". Let Freemius show its opt-in first; it opens the first page after.
        if ( function_exists( 'iv_fs' ) && ( method_exists( iv_fs(), 'is_activation_mode' ) ? iv_fs()->is_activation_mode() : ( ! get_option( 'image-viewer-redirect', false ) || ( isset( $_GET['page'] ) && 'Image-viewer-opt-in' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) ) ) ) {
            return;
        }

        wp_safe_redirect( admin_url( 'edit.php?post_type=bpivb&page=image_viewer_block' ) );
        exit;
    }

}
