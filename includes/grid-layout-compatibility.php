<?php
/**
 * Scoped workaround for a WebKit auto-fit grid sizing bug.
 *
 * @package SCI\DesignBlocks
 */

namespace SCI\DesignBlocks;

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_grid_layout_compatibility' );

/**
 * Remove inline-size containment only from SCI auto-fit pattern grids.
 *
 * WebKit can collapse auto-fit grid tracks when the same element is an
 * inline-size container. This inline rule preserves Core auto-fit sizing while
 * avoiding an extra stylesheet request on pages that do not use these grids.
 *
 * @return void
 */
function enqueue_grid_layout_compatibility(): void {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_queried_object();
	if (
		! ( $post instanceof \WP_Post ) ||
		false === strpos( $post->post_content, 'sci-auto-fit-grid' )
	) {
		return;
	}

	$style_handle = 'sci-grid-layout-compatibility';
	wp_register_style( $style_handle, false, array(), '1.8.2' );
	wp_enqueue_style( $style_handle );
	wp_add_inline_style(
		$style_handle,
		'.wp-block-group.sci-auto-fit-grid.is-layout-grid{container-type:normal;}'
	);
}
