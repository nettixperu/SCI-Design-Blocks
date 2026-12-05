<?php
/**
 * Keyboard access for the horizontally scrollable comparison table.
 *
 * @package SCI\DesignBlocks
 */

namespace SCI\DesignBlocks;

add_filter( 'render_block_core/table', __NAMESPACE__ . '\\enhance_comparison_table_scroll', 10, 2 );

/**
 * Make only the SCI comparison table's scroll region keyboard reachable.
 *
 * @param string $block_content Rendered Core Table markup.
 * @param array  $block         Parsed block data.
 * @return string
 */
function enhance_comparison_table_scroll( string $block_content, array $block ): string {
	$class_name = $block['attrs']['className'] ?? '';
	if ( ! is_string( $class_name ) || ! preg_match( '/(?:^|\s)sci-comparison-scroll-table(?:\s|$)/', $class_name ) ) {
		return $block_content;
	}

	$label = esc_attr__( 'Tabla comparativa. Usa las flechas del teclado para desplazarte horizontalmente.', 'sci-design-blocks' );
	$accessible_figure = '<figure role="region" tabindex="0" aria-label="' . $label . '"';
	$markup = preg_replace( '/<figure\b(?=[^>]*\bclass="[^"]*\bwp-block-table\b)/i', $accessible_figure, $block_content, 1 );

	if ( null === $markup ) {
		return $block_content;
	}

	enqueue_comparison_table_keyboard_script();
	return $markup;
}

/**
 * Add a tiny inline key handler only on pages rendering the SCI comparison table.
 *
 * @return void
 */
function enqueue_comparison_table_keyboard_script(): void {
	$handle = 'sci-comparison-table-keyboard';
	if ( ! wp_script_is( $handle, 'registered' ) ) {
		wp_register_script( $handle, false, array(), '1.8.5', true );
		wp_add_inline_script(
			$handle,
			'(function(){document.addEventListener("keydown",function(event){if(event.key!=="ArrowLeft"&&event.key!=="ArrowRight")return;var target=event.target;if(!(target instanceof Element))return;var region=target.closest(".sci-comparison-scroll-table[role=region]");if(!region||region.scrollWidth<=region.clientWidth)return;event.preventDefault();region.scrollBy({left:event.key==="ArrowRight"?40:-40,behavior:"auto"});});})();',
			'after'
		);
	}
	wp_enqueue_script( $handle );
}
