<?php
/**
 * Addresses for each top category and topic, under the page that holds the
 * [topic_browser] shortcode: /topics/doctrine/ and /topics/doctrine/faith/.
 * The page is found by itself, and the rules are rebuilt by themselves when
 * the plugin version, the page's address or the outline's top categories
 * change, so a GitHub deploy needs no visit to Settings > Permalinks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The ID of the published page that holds [topic_browser], or 0. The site's
 * front page and posts page never count, so putting the browser on the home
 * page can't move every topic address there; [topic_list] is the shortcode
 * for the home page.
 */
function bomt_page_id() {
	static $found = null;
	if ( null !== $found ) {
		return $found;
	}
	$ok = function ( $page ) {
		return $page && 'page' === $page->post_type && 'publish' === $page->post_status
			&& has_shortcode( $page->post_content, 'topic_browser' )
			&& (int) $page->ID !== (int) get_option( 'page_on_front' )
			&& (int) $page->ID !== (int) get_option( 'page_for_posts' );
	};
	$id = (int) get_option( 'bomt_page_id', 0 );
	if ( ! $ok( $id ? get_post( $id ) : null ) ) {
		global $wpdb;
		$id  = 0;
		$ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[topic\\_browser%' ORDER BY ID ASC LIMIT 20"
		);
		foreach ( (array) $ids as $cand ) {
			if ( $ok( get_post( (int) $cand ) ) ) {
				$id = (int) $cand;
				break;
			}
		}
		update_option( 'bomt_page_id', $id, true );
	}
	$found = $id;
	return $found;
}

/** Look for the page again when the Topics page itself, or a page with [topic_browser], is saved, or the front page changes. */
add_action( 'save_post_page', function ( $post_id, $post ) {
	if ( (int) $post_id === (int) get_option( 'bomt_page_id', 0 ) || ( $post && has_shortcode( $post->post_content, 'topic_browser' ) ) ) {
		delete_option( 'bomt_page_id' );
	}
}, 10, 2 );
add_action( 'update_option_page_on_front', function () {
	delete_option( 'bomt_page_id' );
} );
add_action( 'update_option_page_for_posts', function () {
	delete_option( 'bomt_page_id' );
} );

/** The page's path, such as "topics" or "study/topics", or '' if there is no page. */
function bomt_base_path() {
	$id = bomt_page_id();
	return $id ? (string) get_page_uri( $id ) : '';
}

/** True when the site uses pretty permalinks, so the rules apply. */
function bomt_pretty() {
	return '' !== (string) get_option( 'permalink_structure' );
}

/** The address of the Topics page, of a top category, or of a topic. Extra query arguments go on the end. */
function bomt_view_url( $top = '', $topic = '', $args = array() ) {
	$id   = bomt_page_id();
	$base = $id ? get_permalink( $id ) : home_url( '/' );
	if ( '' !== $top ) {
		if ( bomt_pretty() ) {
			$base = trailingslashit( $base ) . $top . '/' . ( '' !== $topic ? $topic . '/' : '' );
			$base = user_trailingslashit( untrailingslashit( $base ) );
		} else {
			$base = add_query_arg( array_filter( array( 'bomt_cat' => $top, 'bomt_topic' => $topic ) ), $base );
		}
	}
	return $args ? add_query_arg( $args, $base ) : $base;
}

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'bomt_cat';
	$vars[] = 'bomt_topic';
	$vars[] = 'bomt_all';
	return $vars;
} );

/** The rules, and the fingerprint that tells when they must be rebuilt. */
function bomt_rules() {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$memo = bomt_make_rules();
	return $memo;
}

function bomt_make_rules() {
	$base = bomt_base_path();
	if ( '' === $base || ! bomt_pretty() ) {
		return array( array(), 'none|' . BOMT_VERSION . '|' . (int) bomt_pretty() );
	}
	$tops = array();
	foreach ( bomt_slugs( bomt_parse_outline( bomt_outline_text() ) )['tops'] as $slug ) {
		$tops[] = preg_quote( $slug, '#' );
	}
	if ( ! $tops ) {
		return array( array(), 'empty|' . BOMT_VERSION . '|' . $base );
	}
	$b     = preg_quote( $base, '#' );
	$alt   = '(' . implode( '|', $tops ) . ')';
	$page  = 'index.php?pagename=' . $base;
	$rules = array(
		'^' . $b . '/' . $alt . '/([^/]+)/?$' => $page . '&bomt_cat=$matches[1]&bomt_topic=$matches[2]',
		'^' . $b . '/' . $alt . '/?$'          => $page . '&bomt_cat=$matches[1]',
	);
	return array( $rules, md5( BOMT_VERSION . '|' . $base . '|' . implode( '|', $tops ) ) );
}

add_action( 'init', function () {
	$rules = bomt_rules()[0];
	foreach ( $rules as $regex => $query ) {
		add_rewrite_rule( $regex, $query, 'top' );
	}
}, 20 );

/** After everything has registered its rules, rebuild them once if ours changed. */
add_action( 'wp_loaded', function () {
	$sig = bomt_rules()[1];
	if ( get_option( 'bomt_rules_sig' ) !== $sig ) {
		update_option( 'bomt_rules_sig', $sig, true );
		flush_rewrite_rules( false );
		$base = bomt_base_path();
		$last = (string) get_option( 'bomt_base_last', '' );
		if ( '' !== $base && '' !== $last && $last !== $base ) {
			$old = (array) get_option( 'bomt_old_bases', array() );
			$old = array_values( array_diff( array_unique( array_merge( array( $last ), $old ) ), array( $base ) ) );
			update_option( 'bomt_old_bases', array_slice( $old, 0, 5 ), false );
		}
		if ( '' !== $base ) {
			update_option( 'bomt_base_last', $base, false );
		}
	}
} );

/**
 * After the Topics page is renamed or moved, its old category and topic
 * addresses lead to the new ones instead of "Page not found".
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() || ! bomt_pretty() ) {
		return;
	}
	$base = bomt_base_path();
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	}
	foreach ( (array) get_option( 'bomt_old_bases', array() ) as $old ) {
		if ( '' === $base || '' === $old || 0 !== strpos( $path . '/', $old . '/' ) ) {
			continue;
		}
		$rest  = trim( substr( $path, strlen( $old ) ), '/' );
		$parts = '' === $rest ? array() : explode( '/', $rest );
		if ( count( $parts ) > 2 ) {
			return;
		}
		wp_safe_redirect( bomt_view_url( isset( $parts[0] ) ? $parts[0] : '', isset( $parts[1] ) ? $parts[1] : '' ), 301 );
		exit;
	}
}, 1 );

register_activation_hook( BOMT_DIR . '/bom-topics.php', function () {
	delete_option( 'bomt_rules_sig' );
} );
register_deactivation_hook( BOMT_DIR . '/bom-topics.php', function () {
	delete_option( 'bomt_rules_sig' );
	add_action( 'shutdown', function () {
		flush_rewrite_rules( false );
	} );
} );

/**
 * What the request asks for: [ 'top' => index or null, 'topic' => [gi, hi] or null, 'ok' => bool ].
 * Only on the Topics page itself.
 */
function bomt_request() {
	static $req = null;
	if ( null !== $req ) {
		return $req;
	}
	$req = array( 'view' => 'home', 'ti' => null, 'gi' => null, 'hi' => null, 'ok' => true );
	$cat = (string) get_query_var( 'bomt_cat' );
	if ( '' === $cat ) {
		return $req;
	}
	$struct = bomt_structure();
	$top    = bomt_find_top( $struct, sanitize_title( $cat ) );
	if ( ! $top ) {
		$req['ok'] = false;
		return $req;
	}
	$req['view'] = 'top';
	$req['ti']   = $top[0];
	$slug        = (string) get_query_var( 'bomt_topic' );
	if ( '' !== $slug ) {
		$found = bomt_find_topic( $top[1], sanitize_title( $slug ) );
		if ( ! $found || sanitize_title( $slug ) !== $slug ) {
			$req['ok'] = false;
			return $req;
		}
		$req['view'] = 'topic';
		$req['gi']   = $found[0];
		$req['hi']   = $found[1];
	}
	return $req;
}

/** True on a category or topic view of the Topics page. */
function bomt_on_view() {
	return '' !== (string) get_query_var( 'bomt_cat' ) && is_page() && (int) get_queried_object_id() === bomt_page_id();
}

/** An unknown category or topic under the Topics page is a proper "not found". */
add_action( 'wp', function () {
	if ( '' === (string) get_query_var( 'bomt_cat' ) ) {
		return;
	}
	if ( ! is_page() || (int) get_queried_object_id() !== bomt_page_id() || ! bomt_request()['ok'] ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

/** Keep WordPress from sending a view back to the Topics page itself. */
add_filter( 'redirect_canonical', function ( $redirect ) {
	return '' !== (string) get_query_var( 'bomt_cat' ) ? false : $redirect;
} );

/** The name and path of the current view: [ name, description, address ]. */
function bomt_view_meta() {
	$req = bomt_request();
	if ( 'home' === $req['view'] || ! $req['ok'] ) {
		return null;
	}
	$top = bomt_structure()['tops'][ $req['ti'] ];
	if ( 'top' === $req['view'] ) {
		return array( $top['name'], $top['desc'], bomt_view_url( $top['slug'] ) );
	}
	$head = $top['groups'][ $req['gi'] ]['heads'][ $req['hi'] ];
	return array( $head['name'], $head['desc'], bomt_view_url( $top['slug'], $head['slug'] ) );
}

add_filter( 'get_canonical_url', function ( $url, $post ) {
	if ( bomt_on_view() && (int) $post->ID === bomt_page_id() ) {
		$meta = bomt_view_meta();
		return $meta ? $meta[2] : $url;
	}
	return $url;
}, 10, 2 );

/** The browser tab and search result title: "Faith · Topics", then the site name as the theme sets it. */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( bomt_on_view() && ( $meta = bomt_view_meta() ) ) {
		$parts['title'] = $meta[0] . ' · ' . get_the_title( bomt_page_id() );
	}
	return $parts;
}, 20 );

/** If an SEO tool writes the whole title itself, put the view's name in front of the page's. */
add_filter( 'pre_get_document_title', function ( $title ) {
	if ( '' === (string) $title || ! bomt_on_view() || ! ( $meta = bomt_view_meta() ) ) {
		return $title;
	}
	$page = get_the_title( bomt_page_id() );
	$pos  = '' !== $page ? strpos( $title, $page ) : false;
	return false === $pos ? $meta[0] . ' · ' . $title : substr_replace( $title, $meta[0] . ' · ' . $page, $pos, strlen( $page ) );
}, 999 );

/** A description for search results, only once one is written in the outline. */
add_action( 'wp_head', function () {
	if ( bomt_on_view() && ( $meta = bomt_view_meta() ) && '' !== $meta[1] ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( wp_strip_all_tags( $meta[1] ) ) );
	}
}, 1 );

/** Jetpack's sharing tags (the preview a link shows on social sites). */
add_filter( 'jetpack_open_graph_tags', function ( $tags ) {
	if ( bomt_on_view() && ( $meta = bomt_view_meta() ) ) {
		$tags['og:title'] = $meta[0];
		$tags['og:url']   = $meta[2];
		if ( '' !== $meta[1] ) {
			$tags['og:description'] = wp_strip_all_tags( $meta[1] );
		}
	}
	return $tags;
} );
add_filter( 'jetpack_seo_meta_tags', function ( $tags ) {
	if ( bomt_on_view() && ( $meta = bomt_view_meta() ) && '' !== $meta[1] ) {
		$tags['description'] = wp_strip_all_tags( $meta[1] );
	}
	return $tags;
} );

/** Every category and topic address that has posts, for the sitemaps. */
function bomt_all_view_urls() {
	if ( ! bomt_page_id() ) {
		return array();
	}
	$out = array();
	foreach ( bomt_structure()['tops'] as $top ) {
		if ( ! $top['n'] ) {
			continue;
		}
		$out[] = bomt_view_url( $top['slug'] );
		foreach ( $top['groups'] as $grp ) {
			foreach ( $grp['heads'] as $head ) {
				if ( $head['n'] ) {
					$out[] = bomt_view_url( $top['slug'], $head['slug'] );
				}
			}
		}
	}
	return $out;
}

/** Jetpack's sitemap, which WordPress.com uses, lists them with the pages. */
add_filter( 'jetpack_page_sitemap_other_urls', function ( $urls ) {
	if ( ! bomt_pretty() ) {
		return $urls;
	}
	foreach ( bomt_all_view_urls() as $u ) {
		$urls[] = array( 'loc' => $u );
	}
	return $urls;
} );

/** WordPress's own sitemap (wp-sitemap.xml), where it is on, gets a "topics" list. */
add_action( 'wp_sitemaps_init', function ( $sitemaps ) {
	if ( ! class_exists( 'WP_Sitemaps_Provider' ) || ! bomt_pretty() ) {
		return;
	}
	if ( ! class_exists( 'BOMT_Sitemap_Provider' ) ) {
		require_once BOMT_DIR . '/includes/sitemap-provider.php';
	}
	$sitemaps->registry->add_provider( 'topics', new BOMT_Sitemap_Provider() );
} );
