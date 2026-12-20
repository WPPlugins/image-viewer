<?php
/**
 * Plugins screen links, the same as the Video Player Block row.
 * Action links: a bold orange "Dashboard!" last.
 * Row meta: Docs, Support, Rate. Only links that point to a live page are added.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/image-viewer.php' ), function ( $links ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return $links;
	}

	$links['bpivb-dashboard'] = sprintf(
		'<a href="%s" target="_blank" rel="noopener" style="font-weight:700;color:#f18500;">%s</a>',
		esc_url( admin_url( 'edit.php?post_type=bpivb&page=image_viewer_block' ) ),
		esc_html__( 'Dashboard!', 'image-viewer' )
	);

	return $links;
}, 30 );

add_filter( 'plugin_row_meta', function ( $meta, $file ) {
	if ( plugin_basename( dirname( __DIR__ ) . '/image-viewer.php' ) !== $file ) {
		return $meta;
	}

	$link = function ( $url, $label ) {
		return sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $url ), esc_html( $label ) );
	};

	$meta[] = $link( 'https://bplugins.com/docs/image-viewer/', __( 'Docs', 'image-viewer' ) );
	$meta[] = $link( 'https://wordpress.org/support/plugin/image-viewer/', __( 'Support', 'image-viewer' ) );
	$meta[] = $link( 'https://wordpress.org/support/plugin/image-viewer/reviews/#new-post', __( 'Rate ★★★★★', 'image-viewer' ) );

	return $meta;
}, 10, 2 );
