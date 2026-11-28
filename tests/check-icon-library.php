<?php
/**
 * Lightweight static registration smoke test. WordPress is represented by API stubs.
 * Run: php tests/check-icon-library.php
 */

$GLOBALS['sci_test_hooks']       = array();
$GLOBALS['sci_test_patterns']     = array();
$GLOBALS['sci_test_categories']   = array();
$GLOBALS['sci_test_collections']  = array();
$GLOBALS['sci_test_icons']        = array();
$GLOBALS['sci_test_block_styles'] = array();
$GLOBALS['sci_test_stylesheets']  = array();
$GLOBALS['sci_test_style_data'] = array();
$GLOBALS['sci_test_scripts']      = array();
$GLOBALS['sci_test_blocks']       = array();
$GLOBALS['sci_test_block_style_assets'] = array();
$GLOBALS['sci_test_translations'] = array();

function add_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['sci_test_hooks'][ $hook ][ $priority ][] = $callback;
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}

function __( $text, $domain = null ) {
	$GLOBALS['sci_test_translations'][] = array( $text, $domain );
	return $text;
}

function esc_html__( $text, $domain = null ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function register_block_pattern_category( $slug, $args ) {
	$GLOBALS['sci_test_categories'][ $slug ] = $args;
}

function register_block_pattern( $name, $args ) {
	$GLOBALS['sci_test_patterns'][ $name ] = $args;
}

function plugins_url( $path, $plugin = '' ) {
	return 'plugin-assets/' . ltrim( $path, '/' );
}

function wp_register_style( $handle, $src, $deps = array(), $ver = false, $media = 'all' ) {
	$GLOBALS['sci_test_stylesheets'][ $handle ] = compact( 'src', 'deps', 'ver', 'media' );
	return true;
}
function esc_attr__( $text, $domain = null ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function wp_style_add_data( $handle, $key, $value ) {
	$GLOBALS['sci_test_style_data'][ $handle ][ $key ] = $value;
	return true;
}
function wp_register_script( $handle, $src, $deps = array(), $ver = false, $args = array() ) {
	$GLOBALS['sci_test_scripts'][ $handle ] = compact( 'src', 'deps', 'ver', 'args' );
	return true;
}
function register_block_type( $name, $args ) {
	$GLOBALS['sci_test_blocks'][ $name ] = $args;
	return true;
}

function wp_enqueue_block_style( $block_name, $args ) {
	$GLOBALS['sci_test_block_style_assets'][ $block_name ][] = $args;
	return true;
}

function register_block_style( $block_name, $properties ) {
	$GLOBALS['sci_test_block_styles'][ $block_name ][ $properties['name'] ] = $properties;
	return true;
}

function wp_register_icon_collection( $slug, $args ) {
	$GLOBALS['sci_test_collections'][ $slug ] = $args;
	return true;
}

function wp_register_icon( $name, $args ) {
	if ( ! is_readable( $args['file_path'] ) ) {
		throw new RuntimeException( 'Unreadable SVG path for ' . $name );
	}
	if ( isset( $GLOBALS['sci_test_icons'][ $name ] ) ) {
		return false;
	}
	$GLOBALS['sci_test_icons'][ $name ] = $args;
	return true;
}

$plugin_root = getenv( 'SCI_PLUGIN_ROOT' ) ? rtrim( getenv( 'SCI_PLUGIN_ROOT' ), '/' ) : dirname( __DIR__ );
$plugin_file = $plugin_root . '/sci-design-blocks.php';
$plugin      = file_get_contents( $plugin_file );
$expected_plugin_version = getenv( 'SCI_EXPECTED_VERSION' ) ? getenv( 'SCI_EXPECTED_VERSION' ) : '1.8.4';
if ( PHP_VERSION_ID < 80300 ) {
	throw new RuntimeException( 'PHP 8.3 or newer is required to run the current 1.8.4 test suite.' );
}
if ( false === $plugin || ! preg_match( '/^ \* Version: ' . preg_quote( $expected_plugin_version, '/' ) . '$/m', $plugin ) || ! preg_match( '/^ \* Requires at least: 7\.1$/m', $plugin ) || ! preg_match( '/^ \* Requires PHP: 8\.3$/m', $plugin ) ) {
	throw new RuntimeException( 'Plugin release version or platform minimum is incorrect.' );
}

require $plugin_file;
ksort( $GLOBALS['sci_test_hooks']['init'] );
foreach ( $GLOBALS['sci_test_hooks']['init'] as $callbacks ) {
	foreach ( $callbacks as $callback ) {
		call_user_func( $callback );
	}
}
if ( empty( $GLOBALS['sci_test_block_style_assets']['core/group'] ) || 'sci-product-story' !== $GLOBALS['sci_test_block_style_assets']['core/group'][0]['handle'] || empty( $GLOBALS['sci_test_style_data']['sci-product-story']['path'] ) ) {
	throw new RuntimeException( 'Product Story CSS must use the Core Group stylesheet API and inline path.' );
}
if (
	! isset( $GLOBALS['sci_test_blocks']['sci-design-blocks/market-pricing'] ) ||
	! isset( $GLOBALS['sci_test_scripts']['sci-market-pricing-editor'], $GLOBALS['sci_test_scripts']['sci-market-pricing-view'] )
) {
	throw new RuntimeException( 'Expected the SCI Market Pricing block and its editor/frontend scripts to register.' );
}
$market_render_source = file_get_contents( $plugin_root . '/includes/market-pricing.php' );
$market_frontend_source = file_get_contents( $plugin_root . '/assets/js-market-pricing.js' );
if (
	false === $market_render_source ||
	false === strpos( $market_render_source, 'role="status" aria-live="polite" aria-atomic="true" data-sci-market-status' ) ||
	false === strpos( $market_frontend_source, 'if ( announce )' ) ||
	false === strpos( $market_frontend_source, "update( wrapper, event.target.value, true )" ) ||
	false === strpos( $market_frontend_source, 'status.textContent = message.replace' )
) {
	throw new RuntimeException( 'Market changes must announce their update through one polite status region.' );
}

$expected_patterns = array(
	'sci-design-blocks/features-grid',
	'sci-design-blocks/feature-icon-vertical',
	'sci-design-blocks/feature-image-vertical',
	'sci-design-blocks/feature-icon-left',
	'sci-design-blocks/feature-image-left',
	'sci-design-blocks/cta',
	'sci-design-blocks/testimonial',
	'sci-design-blocks/stats',
	'sci-design-blocks/icon-list',
	'sci-design-blocks/accordion',
	'sci-design-blocks/posts-featured-hero',
	'sci-design-blocks/posts-editorial-lead',
	'sci-design-blocks/posts-compact-list',
	'sci-design-blocks/posts-editorial-grid',
	'sci-design-blocks/posts-editorial-stack',
	'sci-design-blocks/posts-editorial-sections',
	'sci-design-blocks/pricing-cards',
	'sci-design-blocks/pricing-market-selector',
	'sci-design-blocks/pricing-featured',
	'sci-design-blocks/pricing-compact',
	'sci-design-blocks/comparison-2-options',
	'sci-design-blocks/comparison-feature-table',
	'sci-design-blocks/hero-cover',
	'sci-design-blocks/hero-split',
	'sci-design-blocks/section-intro',
	'sci-design-blocks/benefits-grid',
	'sci-design-blocks/service-cards',
	'sci-design-blocks/pricing-split',
	'sci-design-blocks/cta-horizontal',
	'sci-design-blocks/process-steps',
	'sci-design-blocks/product-story',
);
$manifest       = require $plugin_root . '/icons/manifest.php';
$expected_icons = array_map(
	static function ( $name ) {
		return 'sci-design-blocks/' . $name;
	},
	array_keys( $manifest )
);

$pattern_names = array_keys( $GLOBALS['sci_test_patterns'] );
$icon_names    = array_keys( $GLOBALS['sci_test_icons'] );
sort( $pattern_names );
sort( $expected_patterns );
sort( $icon_names );
sort( $expected_icons );

if ( 1 !== count( $GLOBALS['sci_test_categories'] ) || $pattern_names !== $expected_patterns || isset( $GLOBALS['sci_test_patterns']['sci-design-blocks/posts-visual-grid'] ) ) {
	throw new RuntimeException( 'Pattern inventory mismatch. Categories: ' . count( $GLOBALS['sci_test_categories'] ) . '; unexpected: ' . implode( ', ', array_diff( $pattern_names, $expected_patterns ) ) . '; missing: ' . implode( ', ', array_diff( $expected_patterns, $pattern_names ) ) );
}
$editorial_source = file_get_contents( $plugin_root . '/includes/editorial-query-patterns.php' );
if ( false === $editorial_source || false !== strpos( $editorial_source, 'posts-visual-grid' ) || ! preg_match_all( "/^\t\t'(sci-design-blocks\/posts-[^']+)' => array\(/m", $editorial_source, $editorial_slug_matches ) ) {
	throw new RuntimeException( 'Editorial source must not contain stale Visual Grid registration and must expose six unique pattern slugs.' );
}
$editorial_slugs = $editorial_slug_matches[1];
$unique_slugs    = array_unique( $editorial_slugs );
sort( $editorial_slugs );
sort( $unique_slugs );
if (
	array(
		'sci-design-blocks/posts-compact-list',
		'sci-design-blocks/posts-editorial-grid',
		'sci-design-blocks/posts-editorial-lead',
		'sci-design-blocks/posts-editorial-sections',
		'sci-design-blocks/posts-editorial-stack',
		'sci-design-blocks/posts-featured-hero',
	) !== $editorial_slugs ||
	$editorial_slugs !== $unique_slugs
) {
	throw new RuntimeException( 'Expected exactly six unique final editorial pattern slugs.' );
}
if (
	1 !== count( $GLOBALS['sci_test_collections'] ) ||
	! isset( $GLOBALS['sci_test_collections']['sci-design-blocks'] ) ||
	'SCI' !== $GLOBALS['sci_test_collections']['sci-design-blocks']['label']
) {
	throw new RuntimeException( 'Expected exactly one SCI icon collection.' );
}
if ( $icon_names !== $expected_icons ) {
	throw new RuntimeException( 'Registered icon handles must match the unique manifest entries.' );
}

$accordion_styles = $GLOBALS['sci_test_block_styles']['core/accordion'] ?? array();
$style_names      = array_keys( $accordion_styles );
sort( $style_names );
if ( array( 'sci-bordered', 'sci-minimal' ) !== $style_names ) {
	throw new RuntimeException( 'Expected exactly the opt-in Minimal and Bordered Core Accordion styles.' );
}
if (
	6 !== count( $GLOBALS['sci_test_stylesheets'] ) ||
	! isset( $GLOBALS['sci_test_stylesheets']['sci-design-blocks-accordion-styles'] ) ||
	! isset( $GLOBALS['sci_test_stylesheets']['sci-design-blocks-tabs-styles'] ) ||
	! isset( $GLOBALS['sci_test_stylesheets']['sci-design-blocks-editorial-image-styles'] ) ||
		! isset( $GLOBALS['sci_test_stylesheets']['sci-product-story'] ) ||
	! isset( $GLOBALS['sci_test_stylesheets']['sci-market-pricing'] )
) {
	throw new RuntimeException( 'Expected stylesheet handles for Accordion, Tabs, editorial images, button hover, and Market Pricing.' );
}
$expected_block_style_assets = array(
	'core/accordion'         => array( array( 'handle' => 'sci-design-blocks-accordion-styles' ) ),
	'core/tabs'              => array( array( 'handle' => 'sci-design-blocks-tabs-styles' ) ),
	'core/post-featured-image' => array( array( 'handle' => 'sci-design-blocks-editorial-image-styles' ) ),
	'core/group'              => array( array( 'handle' => 'sci-product-story' ) ),
	'core/button'              => array(
		array(
			'handle' => 'sci-design-blocks-button-hover',
			'src'    => 'plugin-assets/assets/css/button-styles.css',
			'path'   => $plugin_root . '/assets/css/button-styles.css',
			'ver'    => (string) filemtime( $plugin_root . '/assets/css/button-styles.css' ),
		),
	),
);
if ( $expected_block_style_assets !== $GLOBALS['sci_test_block_style_assets'] ) {
	throw new RuntimeException( 'Expected exactly one type-level Core stylesheet association per existing style asset. Actual: ' . json_encode( $GLOBALS['sci_test_block_style_assets'] ) );
}
foreach ( array( 'sci-minimal' => 'Minimal', 'sci-bordered' => 'Bordered' ) as $name => $label ) {
	$style = $accordion_styles[ $name ];
	if ( $label !== $style['label'] || 'sci-design-blocks-accordion-styles' !== $style['style_handle'] || isset( $style['is_default'] ) ) {
		throw new RuntimeException( 'Accordion style label/asset is invalid or changes the default style.' );
	}
	if ( ! in_array( array( $label, 'sci-design-blocks' ), $GLOBALS['sci_test_translations'], true ) ) {
		throw new RuntimeException( 'Accordion style labels must use the plugin text domain.' );
	}
}
if ( 'plugin-assets/assets/css/accordion-styles.css' !== $GLOBALS['sci_test_stylesheets']['sci-design-blocks-accordion-styles']['src'] ) {
	throw new RuntimeException( 'Accordion style handle must point to the local SCI stylesheet.' );
}

$tabs_styles = $GLOBALS['sci_test_block_styles']['core/tabs'] ?? array();
$tabs_names  = array_keys( $tabs_styles );
sort( $tabs_names );
if ( array( 'sci-connected', 'sci-filled', 'sci-pills', 'sci-underline' ) !== $tabs_names ) {
	throw new RuntimeException( 'Expected exactly the opt-in Underline, Pills, Connected, and Filled Core Tabs styles.' );
}
$tabs_registration_source = file_get_contents( $plugin_root . '/includes/tabs-styles.php' );
if ( false === $tabs_registration_source || 4 !== substr_count( $tabs_registration_source, 'register_block_style(' ) ) {
	throw new RuntimeException( 'Expected exactly four Core Tabs style registration calls.' );
}
if ( 'plugin-assets/assets/css/tabs-styles.css' !== $GLOBALS['sci_test_stylesheets']['sci-design-blocks-tabs-styles']['src'] ) {
	throw new RuntimeException( 'Tabs style handle must point to the local SCI stylesheet.' );
}

$image_styles = $GLOBALS['sci_test_block_styles']['core/post-featured-image'] ?? array();
if ( array( 'sci-hover-zoom' ) !== array_keys( $image_styles ) ) {
	throw new RuntimeException( 'Expected exactly one opt-in Hover Zoom style on Core Post Featured Image.' );
}
$hover_style = $image_styles['sci-hover-zoom'];
if (
	'SCI — Hover Zoom' !== $hover_style['label'] ||
	'sci-design-blocks-editorial-image-styles' !== $hover_style['style_handle'] ||
	isset( $hover_style['is_default'] ) ||
	'plugin-assets/assets/css/editorial-image-styles.css' !== $GLOBALS['sci_test_stylesheets']['sci-design-blocks-editorial-image-styles']['src']
) {
	throw new RuntimeException( 'Hover Zoom must be opt-in and use its local block style stylesheet.' );
}
$hover_css = file_get_contents( $plugin_root . '/assets/css/editorial-image-styles.css' );
if ( false === $hover_css || false === strpos( $hover_css, 'scale(1.05)' ) || false === strpos( $hover_css, 'prefers-reduced-motion: reduce' ) || false !== strpos( $hover_css, '!important' ) ) {
	throw new RuntimeException( 'Hover Zoom CSS must use a subtle scale, reduced-motion handling, and no important overrides.' );
}
foreach ( array( 'sci-underline' => 'Underline', 'sci-pills' => 'Pills', 'sci-connected' => 'Connected', 'sci-filled' => 'Filled' ) as $name => $label ) {
	$style = $tabs_styles[ $name ];
	if ( $label !== $style['label'] || 'sci-design-blocks-tabs-styles' !== $style['style_handle'] || isset( $style['is_default'] ) ) {
		throw new RuntimeException( 'Tabs style label/asset is invalid or changes the default style.' );
	}
	if ( ! in_array( array( $label, 'sci-design-blocks' ), $GLOBALS['sci_test_translations'], true ) ) {
		throw new RuntimeException( 'Tabs style labels must use the plugin text domain.' );
	}
}

$accordion_pattern = $GLOBALS['sci_test_patterns']['sci-design-blocks/accordion']['content'] ?? '';
if ( ! preg_match( '/<!-- wp:accordion \{"[^}]*autoclose":true[^}]*\} -->/', $accordion_pattern ) || false !== strpos( $accordion_pattern, 'is-style-sci-' ) ) {
	throw new RuntimeException( 'The original SCI Accordion pattern must keep Core markup and autoclose unchanged.' );
}

if ( 31 !== count( $GLOBALS['sci_test_patterns'] ) ) {
	throw new RuntimeException( 'Expected the 31 registered patterns, including the integrated Core market-pricing pattern.' );
}

foreach ( $GLOBALS['sci_test_patterns'] as $pattern_name => $pattern ) {
	preg_match_all( '/\bid=["\']([^"\']+)["\']/', $pattern['content'], $target_matches );
	$targets                  = $target_matches[1];
	$market_pricing_plan_ids  = array();
	if (
		'sci-design-blocks/pricing-market-selector' === $pattern_name &&
		preg_match( '/<!-- wp:sci-design-blocks\/market-pricing\s+(.+?)\s*-->/', $pattern['content'], $market_block )
	) {
		$market_attributes       = json_decode( $market_block[1], true );
		$market_pricing_plan_ids = array_column( is_array( $market_attributes['plans'] ?? null ) ? $market_attributes['plans'] : array(), 'id' );
	}
	preg_match_all( '/<!-- wp:button(?:\s+(\{.*?\}))?\s*-->(.*?)<!-- \/wp:button -->/s', $pattern['content'], $button_matches, PREG_SET_ORDER );
	foreach ( $button_matches as $button ) {
		$button_attributes = $button[1] ?? '';
		if ( false === stripos( $button[2], 'href=' ) && preg_match( '/["\']url["\']\s*:/', $button_attributes ) ) {
			throw new RuntimeException( 'Unlinked Core Button must not retain a stale URL attribute in ' . $pattern_name . '.' );
		}
	}

	if ( ! preg_match_all( '/<a\b([^>]*)>(.*?)<\/a>/s', $pattern['content'], $anchor_matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		continue;
	}

	foreach ( $anchor_matches as $anchor ) {
		if ( preg_match( '/\bhref=["\']#([^"\']+)["\']/', $anchor[1][0], $fragment_match ) && ! in_array( $fragment_match[1], $targets, true ) ) {
			throw new RuntimeException( 'Internal CTA fragment has no target in ' . $pattern_name . ': #' . $fragment_match[1] );
		}

		if ( preg_match( '/\bhref\s*=/', $anchor[1][0] ) ) {
			continue;
		}

		$label                    = strtolower( preg_replace( '/\s+/', ' ', trim( strip_tags( $anchor[2][0] ) ) ) );
		$is_dynamic_market_button = false;
		$before_anchor            = substr( $pattern['content'], 0, $anchor[0][1] );
		$button_start             = strrpos( $before_anchor, '<!-- wp:button' );
		$button_end               = strrpos( $before_anchor, '<!-- /wp:button' );
		if (
			'sci-design-blocks/pricing-market-selector' === $pattern_name &&
			false !== $button_start &&
			( false === $button_end || $button_start > $button_end ) &&
			preg_match( '/^<!-- wp:button\s+(\{.*?\})\s*-->/s', substr( $before_anchor, $button_start ), $button_attributes_match )
		) {
			$button_json = json_decode( $button_attributes_match[1], true );
			$plan_id     = is_array( $button_json ) ? ( $button_json['sciMarketPlanId'] ?? '' ) : '';
			$is_dynamic_market_button = '' !== $plan_id && in_array( $plan_id, $market_pricing_plan_ids, true );
		}
		if ( ! $is_dynamic_market_button && false === strpos( $label, 'configure link before publishing' ) && false === strpos( $label, 'configurar enlace antes de publicar' ) && false === strpos( $label, 'configura el enlace antes de publicar' ) ) {
			throw new RuntimeException( 'Unlinked Core Button must be clearly marked as an editor placeholder in ' . $pattern_name . '.' );
		}
	}
}

$expected_css_versions = array(
	'sci-design-blocks-accordion-styles'      => $plugin_root . '/assets/css/accordion-styles.css',
	'sci-design-blocks-tabs-styles'           => $plugin_root . '/assets/css/tabs-styles.css',
	'sci-design-blocks-editorial-image-styles' => $plugin_root . '/assets/css/editorial-image-styles.css',
);
foreach ( $expected_css_versions as $handle => $file ) {
	if ( ! is_readable( $file ) || (string) filemtime( $file ) !== $GLOBALS['sci_test_stylesheets'][ $handle ]['ver'] ) {
		throw new RuntimeException( 'CSS cache version must track the readable local asset for ' . $handle . '.' );
	}
}

if ( 83 !== count( $manifest ) ) {
	throw new RuntimeException( 'Expected exactly 83 curated manifest entries.' );
}
$categories = array(
	'Infrastructure & Cloud',
	'Security',
	'Web & Communication',
	'Files & Backup',
	'Business & SMEs',
	'Sales & Marketing',
	'People & Productivity',
	'Community & Events',
	'Photography & Multimedia',
);
$required_fields = array( 'local_name', 'label', 'source', 'source_version', 'source_name', 'conceptual_category', 'modified' );
foreach ( $manifest as $key => $entry ) {
	if ( $key !== $entry['local_name'] ) {
		throw new RuntimeException( 'Manifest key and local_name differ for ' . $key );
	}
	foreach ( $required_fields as $field ) {
		if ( ! array_key_exists( $field, $entry ) ) {
			throw new RuntimeException( 'Missing manifest field ' . $field . ' for ' . $key );
		}
	}
	if ( 'Bootstrap Icons' !== $entry['source'] || 'v1.13.1' !== $entry['source_version'] || false !== $entry['modified'] ) {
		throw new RuntimeException( 'Unexpected source provenance for ' . $key );
	}
	if ( ! in_array( $entry['conceptual_category'], $categories, true ) || '' === $entry['label'] ) {
		throw new RuntimeException( 'Invalid category or label for ' . $key );
	}
}

$notice = file_get_contents( $plugin_root . '/THIRD-PARTY-NOTICES.md' );
if ( false === $notice || false === strpos( $notice, 'Bootstrap Icons' ) || false === strpos( $notice, 'Version: v1.13.1' ) || false === strpos( $notice, 'THE SOFTWARE IS PROVIDED "AS IS"' ) ) {
	throw new RuntimeException( 'Bootstrap MIT third-party notice is missing or incomplete.' );
}

	fwrite( STDOUT, "Static registration checks PASS: WordPress 7.1, 83 icons, seven Core Block Styles, 31 patterns and the SCI Market Pricing block.\n" );
