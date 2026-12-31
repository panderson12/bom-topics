<?php
/**
 * [topic_browser]: the Topics page in three views, each at its own address.
 * The page itself shows the top categories as boxes; a category's address shows
 * its groups as boxes holding its topics; a topic's address shows only that
 * topic, with its posts by category. Everything is written into the page, so
 * it works without scripts; the script only switches views without a reload.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many posts a section of a large topic shows before "Show all". */
define( 'BOMT_FIRST', 30 );

/** "1 post" or "12 posts". */
function bomt_posts_label( $n ) {
	return number_format_i18n( $n ) . ' ' . ( 1 === (int) $n ? 'post' : 'posts' );
}

/** A group's anchor on its category's view. */
function bomt_group_anchor( $grp ) {
	return 'bomt-g-' . sanitize_title( $grp['name'] );
}

/** True when a group holds only one heading of the same name (it shows as that heading). */
function bomt_is_solo( $grp ) {
	return 1 === count( $grp['heads'] ) && bomt_norm( $grp['heads'][0]['name'] ) === bomt_norm( $grp['name'] );
}

function bomt_render_browser( $atts ) {
	$atts   = shortcode_atts( array( 'title' => '' ), $atts, 'topic_browser' );
	$struct = bomt_structure();
	$req    = bomt_request();
	wp_enqueue_style( 'bomt', BOMT_URL . 'assets/topics.css', array(), BOMT_VERSION );
	wp_enqueue_script( 'bomt', BOMT_URL . 'assets/topics.js', array(), BOMT_VERSION, true );

	$path = array();
	if ( 'top' === $req['view'] ) {
		$top  = $struct['tops'][ $req['ti'] ];
		$view = bomt_view_top( $top, $req['ti'] );
		$path = array( array( get_the_title( bomt_page_id() ) ?: 'Topics', bomt_view_url() ), array( $top['name'], '' ) );
	} elseif ( 'topic' === $req['view'] ) {
		$top  = $struct['tops'][ $req['ti'] ];
		$grp  = $top['groups'][ $req['gi'] ];
		$head = $grp['heads'][ $req['hi'] ];
		$view = bomt_view_topic( $top, $grp, $head, $req['ti'] );
		$path = array( array( get_the_title( bomt_page_id() ) ?: 'Topics', bomt_view_url() ), array( $top['name'], bomt_view_url( $top['slug'] ) ) );
		if ( ! $top['flat'] && ! bomt_is_solo( $grp ) ) {
			$path[] = array( $grp['name'], bomt_view_url( $top['slug'] ) . '#' . bomt_group_anchor( $grp ) );
		}
		$path[] = array( $head['name'], '' );
	} else {
		$view = bomt_view_home( $struct, $atts['title'] );
	}

	$own = is_page() && (int) get_queried_object_id() === bomt_page_id();
	$h   = sprintf(
		'<div class="bomt" data-index="%s"%s>',
		esc_attr( wp_json_encode( bomt_topic_index( $struct ) ) ),
		$own ? ' data-page-title="' . esc_attr( wp_strip_all_tags( get_the_title( bomt_page_id() ) ) ) . '"' : ''
	);

	$h .= '<div class="bomt-bar">';
	$h .= '<nav class="bomt-path" aria-label="Where you are"' . ( $path ? '' : ' hidden' ) . '>';
	foreach ( $path as $i => $p ) {
		if ( $i ) {
			$h .= '<span class="bomt-sep" aria-hidden="true">›</span>';
		}
		$h .= '' !== $p[1] ? sprintf( '<a href="%s">%s</a>', esc_url( $p[1] ), esc_html( $p[0] ) ) : sprintf( '<span aria-current="page">%s</span>', esc_html( $p[0] ) );
	}
	$h .= '</nav>';
	$h .= '<div class="bomt-find" role="search"><input type="search" placeholder="Find a topic" aria-label="Find a topic" autocomplete="off"><ul class="bomt-found" hidden></ul></div>';
	$h .= '</div>';
	$h .= '<div class="bomt-view" tabindex="-1">' . $view . '</div>';
	$h .= '</div>';
	return $h;
}
add_shortcode( 'topic_browser', 'bomt_render_browser' );

/** Optional description line, shown only once it is written in the outline. */
function bomt_desc( $text ) {
	return '' !== trim( (string) $text ) ? '<p class="bomt-desc">' . esc_html( $text ) . '</p>' : '';
}

function bomt_view_home( $struct, $title ) {
	$h  = '' !== trim( $title ) ? '<h2 class="bomt-h" tabindex="-1">' . esc_html( $title ) . '</h2>' : '';
	$h .= '<div class="bomt-boxes">';
	foreach ( $struct['tops'] as $ti => $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		/* Each box lists its groups, or its topics where it has no groups, with counts. */
		$items = array();
		foreach ( $top['groups'] as $grp ) {
			if ( ! $grp['n'] ) {
				continue;
			}
			if ( $top['flat'] ) {
				foreach ( $grp['heads'] as $head ) {
					if ( $head['n'] ) {
						$items[] = array( $head['name'], $head['n'], bomt_view_url( $top['slug'], $head['slug'] ) );
					}
				}
			} elseif ( bomt_is_solo( $grp ) ) {
				$items[] = array( $grp['name'], $grp['n'], bomt_view_url( $top['slug'], $grp['heads'][0]['slug'] ) );
			} else {
				$items[] = array( $grp['name'], $grp['n'], bomt_view_url( $top['slug'] ) . '#' . bomt_group_anchor( $grp ) );
			}
		}
		$h .= sprintf(
			'<div class="bomt-box" style="--bomt-c:%s"><a class="bomt-box-head" href="%s"><strong>%s</strong><span class="bomt-n">%s</span></a><ul class="bomt-glist">',
			esc_attr( bomt_color( $ti ) ),
			esc_url( bomt_view_url( $top['slug'] ) ),
			esc_html( $top['name'] ),
			esc_html( bomt_posts_label( $top['n'] ) )
		);
		foreach ( $items as $it ) {
			$h .= sprintf( '<li><a href="%s">%s</a><span class="bomt-n">%s</span></li>', esc_url( $it[2] ), esc_html( $it[0] ), esc_html( number_format_i18n( $it[1] ) ) );
		}
		$h .= '</ul></div>';
	}
	return $h . '</div>';
}

/** One quiet color per top category, in outline order, dark enough for a thin line on light or dark pages. */
function bomt_color( $ti ) {
	$colors = array( '#3d6a9e', '#b07a2a', '#4f8a5b', '#7d5a96', '#b5584a', '#2f8a8a', '#8a6d3b', '#5a6f8a' );
	return $colors[ (int) $ti % count( $colors ) ];
}

/** The thin colored line above a category's or topic's heading. */
function bomt_band() {
	return '<div class="bomt-band" aria-hidden="true"></div>';
}

/** The small line in a topic's box: its other categories, then its opposites. */
function bomt_cats_line( $head ) {
	$own = array();
	foreach ( $head['cats'] as $c ) {
		if ( bomt_norm( $c['name'] ) !== bomt_norm( $head['name'] ) ) {
			$own[] = esc_html( $c['name'] );
		}
	}
	$s = implode( ' · ', $own );
	if ( $head['opp'] ) {
		$opp = array();
		foreach ( $head['opp'] as $c ) {
			$opp[] = esc_html( $c['name'] );
		}
		$s .= ( '' !== $s ? '<br>' : '' ) . '<b>Opposites:</b> ' . implode( ' · ', $opp );
	}
	return '' !== $s ? '<span class="bomt-cats">' . $s . '</span>' : '';
}

function bomt_cell( $top, $head ) {
	return sprintf(
		'<a class="bomt-cell" href="%s"><span class="bomt-hd"><b>%s</b><span class="bomt-n">%s</span></span>%s</a>',
		esc_url( bomt_view_url( $top['slug'], $head['slug'] ) ),
		esc_html( $head['name'] ),
		esc_html( number_format_i18n( $head['n'] ) ),
		bomt_cats_line( $head )
	);
}

function bomt_view_top( $top, $ti ) {
	$h  = '<div class="bomt-colored" style="--bomt-c:' . esc_attr( bomt_color( $ti ) ) . '">' . bomt_band();
	$h .= '<h2 class="bomt-h" tabindex="-1">' . esc_html( $top['name'] ) . '</h2>';
	$h .= '<p class="bomt-sub">' . esc_html( bomt_posts_label( $top['n'] ) ) . '</p>' . bomt_desc( $top['desc'] );
	$h .= '<div class="' . ( $top['flat'] ? 'bomt-flat' : 'bomt-cols' ) . '">';
	foreach ( $top['groups'] as $grp ) {
		if ( ! $grp['n'] ) {
			continue;
		}
		if ( $top['flat'] || bomt_is_solo( $grp ) ) {
			foreach ( $grp['heads'] as $head ) {
				if ( $head['n'] ) {
					$h .= bomt_cell( $top, $head );
				}
			}
			continue;
		}
		$h .= sprintf( '<section class="bomt-grp" id="%s"><h3>%s <span class="bomt-n">%s</span></h3>%s<div class="bomt-tiles">', esc_attr( bomt_group_anchor( $grp ) ), esc_html( $grp['name'] ), esc_html( number_format_i18n( $grp['n'] ) ), bomt_desc( $grp['desc'] ) );
		foreach ( $grp['heads'] as $head ) {
			if ( $head['n'] ) {
				$h .= sprintf(
					'<a class="bomt-tile" href="%s"><b>%s</b><span class="bomt-n">%s</span></a>',
					esc_url( bomt_view_url( $top['slug'], $head['slug'] ) ),
					esc_html( $head['name'] ),
					esc_html( number_format_i18n( $head['n'] ) )
				);
			}
		}
		$h .= '</div></section>';
	}
	return $h . '</div></div>';
}

/** One post in a topic's list. */
function bomt_post_li( $row ) {
	return sprintf(
		'<li><span class="bomt-d">%s</span><a href="%s">%s</a>%s</li>',
		esc_html( $row['d'] ),
		esc_url( $row['u'] ),
		esc_html( $row['t'] ),
		'' !== trim( $row['s'] ) ? '<span class="bomt-s">' . esc_html( $row['s'] ) . '</span>' : ''
	);
}

function bomt_section( $top, $head, $sec, $named, $wide, $all ) {
	$id    = 'bomt-s-' . sanitize_title( $sec['kind'] . '-' . $sec['name'] );
	$total = count( $sec['ids'] );
	$cut   = ! $all && $head['n'] > 100 && $total > BOMT_FIRST + 5;
	$ids   = $cut ? array_slice( $sec['ids'], 0, BOMT_FIRST ) : $sec['ids'];
	$h     = sprintf( '<section class="bomt-sec%s" id="%s">', $wide ? ' bomt-wide' : '', esc_attr( $id ) );
	if ( $named ) {
		$h .= sprintf( '<h3>%s <span class="bomt-n">%s</span></h3>', esc_html( $sec['name'] ), esc_html( number_format_i18n( $total ) ) );
	}
	$h .= bomt_desc( $sec['desc'] ) . '<ol>';
	foreach ( bomt_post_rows( $ids ) as $row ) {
		$h .= bomt_post_li( $row );
	}
	$h .= '</ol>';
	if ( $cut ) {
		$h .= sprintf(
			'<a class="bomt-more" href="%s" data-sec="%s">Show all %s</a>',
			esc_url( bomt_view_url( $top['slug'], $head['slug'], array( 'bomt_all' => 1 ) ) . '#' . $id ),
			esc_attr( $id ),
			esc_html( number_format_i18n( $total ) )
		);
	}
	return $h . '</section>';
}

function bomt_view_topic( $top, $grp, $head, $ti ) {
	$all      = '' !== (string) get_query_var( 'bomt_all' );
	$sections = bomt_topic_sections( $head );
	$main     = array();
	$opp      = array();
	foreach ( $sections as $sec ) {
		if ( 'opp' === $sec['kind'] ) {
			$opp[] = $sec;
		} else {
			$main[] = $sec;
		}
	}
	$parts = 0;
	foreach ( $sections as $sec ) {
		$parts += 'sub' === $sec['kind'] ? 0 : 1;
	}
	$h     = '<div class="bomt-colored" style="--bomt-c:' . esc_attr( bomt_color( $ti ) ) . '">' . bomt_band();
	$h    .= '<h2 class="bomt-h" tabindex="-1">' . esc_html( $head['name'] ) . '</h2>';
	$h    .= '<p class="bomt-sub">' . esc_html( bomt_posts_label( $head['n'] ) ) . ( $parts > 1 ? esc_html( ' in ' . $parts . ' categories' ) : '' ) . '</p>';
	$h    .= bomt_desc( $head['desc'] );
	$single = 1 === count( $main );
	$h    .= '<div class="bomt-pcols">';
	foreach ( $main as $sec ) {
		$named = ! $single || bomt_norm( $sec['name'] ) !== bomt_norm( $head['name'] ) || $opp;
		$h    .= bomt_section( $top, $head, $sec, $named, $single && count( $sec['ids'] ) > 12, $all );
	}
	$h .= '</div>';
	if ( $opp ) {
		$h .= '<section class="bomt-opp"><h3 class="bomt-opp-h">Opposites</h3><div class="bomt-pcols">';
		foreach ( $opp as $sec ) {
			$h .= bomt_section( $top, $head, $sec, true, false, $all );
		}
		$h .= '</div></section>';
	}
	$links = array();
	foreach ( $grp['heads'] as $other ) {
		if ( $other['slug'] !== $head['slug'] && $other['n'] ) {
			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( bomt_view_url( $top['slug'], $other['slug'] ) ), esc_html( $other['name'] ) );
		}
	}
	$where = ( $top['flat'] || bomt_is_solo( $grp ) ) ? $top['name'] : $grp['name'];
	$h    .= '<nav class="bomt-next" aria-label="More topics">';
	if ( $links ) {
		$h .= '<p><span>More in ' . esc_html( $where ) . ':</span> ' . implode( ' ', $links ) . '</p>';
	}
	$h .= sprintf( '<p><a href="%s">All of %s</a> <a href="%s">All topics</a></p>', esc_url( bomt_view_url( $top['slug'] ) ), esc_html( $top['name'] ), esc_url( bomt_view_url() ) );
	return $h . '</nav></div>';
}

/**
 * Every name a reader might look for, for the "Find a topic" box: top categories,
 * groups, topics, and the category names inside each topic (opposites too).
 * Each entry: n = name, p = where it sits, u = its address, c = category names inside it.
 */
function bomt_topic_index( $struct ) {
	$out = array();
	foreach ( $struct['tops'] as $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		$out[] = array( 'n' => $top['name'], 'p' => '', 'u' => bomt_view_url( $top['slug'] ), 'c' => array() );
		foreach ( $top['groups'] as $grp ) {
			if ( ! $grp['n'] ) {
				continue;
			}
			$solo = bomt_is_solo( $grp );
			if ( ! $top['flat'] && ! $solo ) {
				$out[] = array( 'n' => $grp['name'], 'p' => $top['name'], 'u' => bomt_view_url( $top['slug'] ) . '#' . bomt_group_anchor( $grp ), 'c' => array() );
			}
			$path = ! $top['flat'] && ! $solo ? $top['name'] . ' › ' . $grp['name'] : $top['name'];
			foreach ( $grp['heads'] as $head ) {
				if ( ! $head['n'] ) {
					continue;
				}
				$cats = array();
				foreach ( array_merge( $head['cats'], $head['opp'] ) as $c ) {
					if ( bomt_norm( $c['name'] ) !== bomt_norm( $head['name'] ) ) {
						$cats[] = $c['name'];
					}
				}
				foreach ( $head['subs'] as $sub ) {
					$cats[] = $sub['name'];
				}
				$out[] = array( 'n' => $head['name'], 'p' => $path, 'u' => bomt_view_url( $top['slug'], $head['slug'] ), 'c' => $cats );
			}
		}
	}
	return $out;
}

/** On the Topics page only, the script that fits the theme's title area loads in the head, so it acts before the page shows. */
add_action( 'wp_enqueue_scripts', function () {
	$id = bomt_page_id();
	if ( $id && is_page( $id ) ) {
		wp_enqueue_script( 'bomt-fit', BOMT_URL . 'assets/fit.js', array(), BOMT_VERSION, false );
	}
} );

/**
 * [topic_list]: the top categories only, one row each with its color, name and
 * post count, each a link to its page under the Topics page. For the home page
 * or a sidebar; it never makes its page the Topics page.
 */
function bomt_render_list() {
	wp_enqueue_style( 'bomt', BOMT_URL . 'assets/topics.css', array(), BOMT_VERSION );
	$struct = bomt_structure();
	$link   = (bool) bomt_page_id();
	$h      = '<ul class="bomt-tlist">';
	foreach ( $struct['tops'] as $ti => $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		$inner = sprintf( '<b>%s</b><span class="bomt-n">%s</span>', esc_html( $top['name'] ), esc_html( bomt_posts_label( $top['n'] ) ) );
		$h    .= sprintf(
			'<li style="--bomt-c:%s">%s</li>',
			esc_attr( bomt_color( $ti ) ),
			$link ? sprintf( '<a href="%s">%s</a>', esc_url( bomt_view_url( $top['slug'] ) ), $inner ) : '<span class="bomt-trow">' . $inner . '</span>'
		);
	}
	return $h . '</ul>';
}
add_shortcode( 'topic_list', 'bomt_render_list' );
