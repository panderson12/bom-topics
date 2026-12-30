<?php
/**
 * [topic_browser]: the Topics page. The outline and its counts are written into
 * the page, so it shows at once; a heading's posts load when it is opened.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** "1 post" or "12 posts". */
function bomt_posts_label( $n ) {
	return number_format_i18n( $n ) . ' ' . ( 1 === (int) $n ? 'post' : 'posts' );
}

function bomt_render_browser( $atts ) {
	$atts   = shortcode_atts( array( 'title' => '' ), $atts, 'topic_browser' );
	$struct = bomt_structure();
	wp_enqueue_style( 'bomt', BOMT_URL . 'assets/topics.css', array(), BOMT_VERSION );
	wp_enqueue_script( 'bomt', BOMT_URL . 'assets/topics.js', array(), BOMT_VERSION, true );

	$max = 1;
	foreach ( $struct['tops'] as $top ) {
		foreach ( $top['groups'] as $grp ) {
			foreach ( $grp['heads'] as $head ) {
				$max = max( $max, (int) $head['n'] );
			}
		}
	}
	$tmax = 1;
	foreach ( $struct['tops'] as $top ) {
		$tmax = max( $tmax, (int) $top['n'] );
	}

	$h  = sprintf( '<div class="bomt" data-heading="%s" data-search="%s">', esc_url( rest_url( 'bom-topics/v2/heading' ) ), esc_url( rest_url( 'bom-topics/v2/search' ) ) );
	if ( '' !== trim( $atts['title'] ) ) {
		$h .= '<h2 class="bomt-title">' . esc_html( $atts['title'] ) . '</h2>';
	}
	$h .= '<nav class="bomt-tops" aria-label="Top categories">';
	foreach ( $struct['tops'] as $i => $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		$h .= sprintf(
			'<a href="#bomt-top-%1$d"><strong>%2$s</strong><span>%3$s</span><i style="width:%4$s%%"></i></a>',
			(int) $i,
			esc_html( number_format_i18n( $top['n'] ) ),
			esc_html( $top['name'] ),
			esc_attr( round( 100 * $top['n'] / $tmax, 1 ) )
		);
	}
	$h .= '</nav>';
	$h .= '<div class="bomt-search" role="search"><input type="search" placeholder="Find a post by title" aria-label="Find a post by title"></div>';
	$h .= '<div class="bomt-results" aria-live="polite" hidden></div>';

	foreach ( $struct['tops'] as $i => $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		$h .= sprintf( '<section class="bomt-top" id="bomt-top-%d"><h2>%s <span>%s</span></h2>', (int) $i, esc_html( $top['name'] ), esc_html( bomt_posts_label( $top['n'] ) ) );
		if ( '' !== $top['desc'] ) {
			$h .= '<p class="bomt-desc">' . esc_html( $top['desc'] ) . '</p>';
		}
		foreach ( $top['groups'] as $grp ) {
			if ( ! $grp['n'] ) {
				continue;
			}
			$solo = 1 === count( $grp['heads'] ) && bomt_norm( $grp['heads'][0]['name'] ) === bomt_norm( $grp['name'] );
			if ( $grp['own'] && ! $solo ) {
				$h .= sprintf( '<h3>%s <span>%s</span></h3>', esc_html( $grp['name'] ), esc_html( bomt_posts_label( $grp['n'] ) ) );
				if ( '' !== $grp['desc'] ) {
					$h .= '<p class="bomt-desc">' . esc_html( $grp['desc'] ) . '</p>';
				}
			}
			foreach ( $grp['heads'] as $head ) {
				if ( ! $head['n'] ) {
					continue;
				}
				$desc = '' !== $head['desc'] ? $head['desc'] : ( $solo ? $grp['desc'] : '' );
				$h   .= bomt_render_row( $head, $max, $desc );
			}
		}
		$h .= '</section>';
	}
	$h .= '</div>';
	return $h;
}
add_shortcode( 'topic_browser', 'bomt_render_browser' );

function bomt_render_row( $head, $max, $desc ) {
	$parts = array();
	foreach ( $head['cats'] as $c ) {
		$parts[] = esc_html( $c['name'] . ' ' . count( $c['ids'] ) );
	}
	$chips = implode( ' · ', $parts );
	if ( $head['opp'] ) {
		$opp = array();
		foreach ( $head['opp'] as $c ) {
			$opp[] = esc_html( $c['name'] . ' ' . count( $c['ids'] ) );
		}
		$chips .= ' · <em>Opposites:</em> ' . implode( ' · ', $opp );
	}
	$id = 'bomt-h-' . $head['key'];
	return sprintf(
		'<div class="bomt-row" id="%1$s" data-k="%2$s"><button type="button" class="bomt-head" aria-expanded="false" aria-controls="%1$s-list"><span class="bomt-name">%3$s</span><span class="bomt-n">%4$s</span><span class="bomt-bars"><span class="bomt-bar"><i style="width:%5$s%%"></i></span><span class="bomt-cats">%6$s</span></span></button>%7$s<div class="bomt-list" id="%1$s-list" hidden></div></div>',
		esc_attr( $id ),
		esc_attr( $head['key'] ),
		esc_html( $head['name'] ),
		esc_html( number_format_i18n( $head['n'] ) ),
		esc_attr( max( 1, round( 100 * $head['n'] / $max, 1 ) ) ),
		$chips,
		'' !== $desc ? '<p class="bomt-desc">' . esc_html( $desc ) . '</p>' : ''
	);
}
