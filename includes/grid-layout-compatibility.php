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
 * inline-size container. The small inline rule is emitted on frontend pages so
 * it also covers grids rendered from synced patterns and block templates.
 *
 * @return void
 */
function enqueue_grid_layout_compatibility(): void {
	$style_handle = 'sci-grid-layout-compatibility';
	wp_register_style( $style_handle, false, array(), '1.8.5' );
	wp_enqueue_style( $style_handle );
	wp_add_inline_style(
		$style_handle,
		'.wp-block-group.sci-auto-fit-grid.is-layout-grid{container-type:normal;}' .
		'@media (min-width:782px) and (max-width:900px){.wp-block-group.sci-center-orphan-grid.is-layout-grid>:last-child:nth-child(odd){grid-column:1/-1;justify-self:center;width:calc(50% - .75rem);}}'
	);
}
