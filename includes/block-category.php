<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Group the block in its own inserter category instead of the shared "widgets" one.
add_filter( 'block_categories_all', function ( $categories ) {
	foreach ( $categories as $category ) {
		if ( isset( $category['slug'] ) && 'imageviewerblocks' === $category['slug'] ) {
			return $categories;
		}
	}
	array_unshift( $categories, [
		'slug'  => 'imageviewerblocks',
		'title' => __( 'Image Viewer', 'image-viewer' ),
		'icon'  => 'categories-icon dashicons dashicons-visibility',
	] );
	return $categories;
} );
