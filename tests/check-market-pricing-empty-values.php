<?php
/**
 * Ensure an unconfigured market plan safely normalizes without PHP warnings.
 */

$GLOBALS['sci_test_hooks'] = array();

function add_action( $hook, $callback, $priority = 10 ) {}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function esc_url_raw( $value ) { return filter_var( $value, FILTER_SANITIZE_URL ); }

require dirname( __DIR__ ) . '/includes/market-pricing.php';

set_error_handler(
	static function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	},
	E_ALL
);

try {
	[ $markets, $plans ] = \SCI\DesignBlocks\market_pricing_normalize(
		array(
			array(
				'id' => 'pe_pen',
				'name' => 'Perú',
				'currency' => 'PEN',
				'locale' => 'es-PE',
				'formUrl' => '',
				'flag' => '',
				'active' => true,
			),
		),
		array(
			array(
				'id' => 'starter',
				'name' => 'Starter',
				'prices' => array(),
			),
		)
	);
} finally {
	restore_error_handler();
}

$price = $plans[0]['prices']['pe_pen'] ?? null;
if ( ! is_array( $price ) || array( 'amount' => '', 'annualAmount' => '', 'period' => '', 'annualNote' => '' ) !== $price ) {
	throw new RuntimeException( 'Empty price fields did not normalize to empty strings.' );
}

fwrite( STDOUT, "Empty market pricing normalization PASS without PHP warnings.\n" );
