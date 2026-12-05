<?php
/**
 * Verify keyboard support is scoped to the SCI comparison-table pattern.
 */

$GLOBALS['sci_test_filters'] = array();
$GLOBALS['sci_test_scripts'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['sci_test_filters'][ $hook ] = $callback;
}

function esc_attr__( $text, $domain = null ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function wp_script_is( $handle, $status = 'enqueued' ) {
	return ! empty( $GLOBALS['sci_test_scripts'][ $handle ]['registered'] );
}

function wp_register_script( $handle, $src, $deps = array(), $ver = false, $in_footer = false ) {
	$GLOBALS['sci_test_scripts'][ $handle ]['registered'] = true;
}

function wp_add_inline_script( $handle, $data, $position = 'after' ) {
	$GLOBALS['sci_test_scripts'][ $handle ]['inline'][] = $data;
}

function wp_enqueue_script( $handle ) {
	$GLOBALS['sci_test_scripts'][ $handle ]['enqueued'] = true;
}

require dirname( __DIR__ ) . '/includes/comparison-table-accessibility.php';

$callback = $GLOBALS['sci_test_filters']['render_block_core/table'] ?? null;
if ( ! is_callable( $callback ) ) {
	throw new RuntimeException( 'SCI comparison table render filter was not registered.' );
}

$markup = '<figure class="wp-block-table sci-comparison-scroll-table"><table></table></figure>';
$enhanced = $callback( $markup, array( 'attrs' => array( 'className' => 'sci-comparison-scroll-table' ) ) );
foreach ( array( 'role="region"', 'tabindex="0"', 'aria-label="Tabla comparativa.' ) as $required ) {
	if ( false === strpos( $enhanced, $required ) ) {
		throw new RuntimeException( "Missing accessible table attribute: {$required}" );
	}
}
if ( false !== strpos( $enhanced, '<figure class="wp-block-table' ) ) {
	throw new RuntimeException( 'Accessible attributes were not added before the existing figure attributes.' );
}
$handle = 'sci-comparison-table-keyboard';
if ( empty( $GLOBALS['sci_test_scripts'][ $handle ]['enqueued'] ) || empty( $GLOBALS['sci_test_scripts'][ $handle ]['inline'] ) ) {
	throw new RuntimeException( 'Keyboard scrolling was not enqueued for the SCI comparison table.' );
}
$script = implode( '', $GLOBALS['sci_test_scripts'][ $handle ]['inline'] );
foreach ( array( 'ArrowLeft', 'ArrowRight', 'scrollBy' ) as $required ) {
	if ( false === strpos( $script, $required ) ) {
		throw new RuntimeException( "Keyboard scrolling handler is missing {$required}." );
	}
}

$other = '<figure class="wp-block-table"><table></table></figure>';
$before = $GLOBALS['sci_test_scripts'];
if ( $other !== $callback( $other, array( 'attrs' => array() ) ) || $before !== $GLOBALS['sci_test_scripts'] ) {
	throw new RuntimeException( 'The filter changed or enqueued assets for a non-SCI Core Table.' );
}

fwrite( STDOUT, "SCI comparison table keyboard support PASS.\n" );
