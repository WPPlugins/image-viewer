<?php
namespace BPIVB;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Green "Upgrade" link in the plugin's admin submenu, styled like the Freemius
 * SDK's own. It opens the Pricing tab of the plugin's Help & Demos dashboard, so
 * there is only one pricing page to keep up to date.
 */
class Pricing {
    const PARENT_SLUG = 'edit.php?post_type=bpivb';
    const PRICING_URL = 'edit.php?post_type=bpivb&page=image_viewer_block#/pricing';

    function __construct() {
        add_action( 'admin_menu', [ $this, 'addMenu' ], 20 );
        add_action( 'admin_head', [ $this, 'menuStyle' ] );
    }

    function addMenu() {
        // No callback: WordPress then uses the slug itself as the link.
        add_submenu_page(
            self::PARENT_SLUG,
            __( 'Upgrade', 'image-viewer' ),
            '<span class="bpivb-upgrade-menu">' . esc_html__( 'Upgrade', 'image-viewer' ) . '&nbsp;&nbsp;&#x27A4;</span>',
            'manage_options',
            self::PRICING_URL
        );
    }

    /** Same yellow-green the Freemius SDK gives its "Upgrade" link. */
    function menuStyle() { ?>
        <style>
            #adminmenu .bpivb-upgrade-menu { color: greenyellow; }
        </style>
    <?php }
}
