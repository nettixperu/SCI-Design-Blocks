<?php
/**
 * Register static Core-only commercial composition patterns.
 *
 * @package SCI\DesignBlocks
 */

namespace SCI\DesignBlocks;

add_action( 'init', __NAMESPACE__ . '\\register_product_story_styles', 20 );

/**
 * Register the Product Story styling through the Core Group block asset API.
 *
 * WordPress can load this style only when a Core Group is rendered and inline
 * the small stylesheet, avoiding a separate render-blocking request.
 *
 * @return void
 */
function register_product_story_styles(): void {
	$style_handle = 'sci-product-story';
	$plugin_file  = dirname( __DIR__ ) . '/sci-design-blocks.php';
	$style_file   = dirname( __DIR__ ) . '/assets/css/product-story.css';

	if ( ! is_readable( $style_file ) ) {
		return;
	}

	$version = (string) filemtime( $style_file );
	wp_register_style(
		$style_handle,
		plugins_url( 'assets/css/product-story.css', $plugin_file ),
		array(),
		$version
	);
	wp_style_add_data( $style_handle, 'path', $style_file );
	wp_enqueue_block_style( 'core/group', array( 'handle' => $style_handle ) );
}

/** Register the M7 section, service, pricing and CTA patterns. */
function register_commercial_patterns(): void {
	$patterns = array(
		'sci-design-blocks/product-story' => array(
			'title'       => __( 'SCI Product — Story Page', 'sci-design-blocks' ),
			'description' => __( 'Complete product landing page with hero, benefits, product story, and closing call to action.', 'sci-design-blocks' ),
			'file'        => 'sci-product-story.html',
		),
		'sci-design-blocks/section-intro' => array(
			'title'       => __( 'SCI Section — Intro', 'sci-design-blocks' ),
			'description' => __( 'Centered static introduction for a page section using editable Core text blocks.', 'sci-design-blocks' ),
			'file'        => 'sci-section-intro.html',
		),
		'sci-design-blocks/process-steps' => array(
			'title'       => __( 'SCI Process — 3 Steps', 'sci-design-blocks' ),
			'description' => __( 'Three centered, responsive steps that use the available wide content area without leaving empty grid tracks.', 'sci-design-blocks' ),
			'file'        => 'sci-process-steps.html',
		),
		'sci-design-blocks/benefits-grid' => array(
			'title'       => __( 'SCI Benefits — Grid', 'sci-design-blocks' ),
			'description' => __( 'A section introduction and three editable benefit cards in a responsive Core Grid.', 'sci-design-blocks' ),
			'file'        => 'sci-benefits-grid.html',
		),
		'sci-design-blocks/service-cards' => array(
			'title'       => __( 'SCI Services — Image Cards', 'sci-design-blocks' ),
			'description' => __( 'Three image-led service cards with editable descriptions and example links.', 'sci-design-blocks' ),
			'file'        => 'sci-service-cards.html',
		),
		'sci-design-blocks/pricing-split' => array(
			'title'       => __( 'SCI Pricing — Split Offer', 'sci-design-blocks' ),
			'description' => __( 'One editable offer beside a supporting feature explanation and list.', 'sci-design-blocks' ),
			'file'        => 'sci-pricing-split.html',
		),
		'sci-design-blocks/cta-horizontal' => array(
			'title'       => __( 'SCI CTA — Horizontal', 'sci-design-blocks' ),
			'description' => __( 'A compact message and action composition that stacks on mobile.', 'sci-design-blocks' ),
			'file'        => 'sci-cta-horizontal.html',
		),
	);

	foreach ( $patterns as $name => $pattern ) {
		$content = file_get_contents( dirname( __DIR__ ) . '/patterns/' . $pattern['file'] );
		if ( false === $content ) {
			continue;
		}

		register_block_pattern(
			$name,
			array(
				'title'       => $pattern['title'],
				'description' => $pattern['description'],
				'categories'  => array( 'sci-design-blocks' ),
				'content'     => $content,
			)
		);
	}
}
