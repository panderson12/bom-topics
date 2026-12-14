<?php
/**
 * [topic_browser]: the Topics page. The page loads its data from the plugin's REST
 * route, so it stays light and shows changes as soon as a post or group is saved.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'topic_browser', function ( $atts ) {
	$atts = shortcode_atts( array(
		'title'   => 'Teachings and Doctrine of the Book of Mormon',
		'per_card' => '6',
	), $atts, 'topic_browser' );
	wp_enqueue_style( 'bomt', BOMT_URL . 'assets/topics.css', array(), BOMT_VERSION );
	wp_enqueue_script( 'bomt', BOMT_URL . 'assets/topics.js', array(), BOMT_VERSION, true );
	return sprintf(
		'<div class="bomt" data-api="%s" data-title="%s" data-per-card="%d"><div class="bomt-search" role="search"><input type="search" placeholder="Search titles, summaries or scriptures" aria-label="Search the posts"></div><div class="bomt-view" aria-live="polite"><p class="bomt-empty">Loading…</p></div></div>',
		esc_url( rest_url( 'bom-topics/v1/browser' ) ),
		esc_attr( $atts['title'] ),
		max( 1, (int) $atts['per_card'] )
	);
} );
