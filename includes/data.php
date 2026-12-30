<?php
/**
 * Reads which posts carry which categories, applies the outline, and serves the
 * Topics page: counts for the whole outline, one heading's posts when it is
 * opened, and title search. Results are cached until a post, a category or the
 * outline changes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bomt_clear_cache() {
	delete_transient( 'bomt_catmap' );
	delete_transient( 'bomt_struct' );
}
add_action( 'save_post_post', 'bomt_clear_cache' );
add_action( 'deleted_post', 'bomt_clear_cache' );
add_action( 'trashed_post', 'bomt_clear_cache' );
add_action( 'set_object_terms', 'bomt_clear_cache' );
add_action( 'created_category', 'bomt_clear_cache' );
add_action( 'edited_category', 'bomt_clear_cache' );
add_action( 'delete_category', 'bomt_clear_cache' );

/** Every category with its published posts: [ terms => [id => [name, count]], posts => [id => [post ids]] ]. */
function bomt_category_map() {
	$cached = get_transient( 'bomt_catmap' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$rows  = $wpdb->get_results(
		"SELECT tr.object_id AS p, tt.term_id AS t
		 FROM {$wpdb->term_relationships} tr
		 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		 INNER JOIN {$wpdb->posts} po ON po.ID = tr.object_id
		 WHERE tt.taxonomy = 'category' AND po.post_type = 'post' AND po.post_status = 'publish'",
		ARRAY_A
	);
	$posts = array();
	foreach ( (array) $rows as $r ) {
		$posts[ (int) $r['t'] ][] = (int) $r['p'];
	}
	$terms = array();
	$all   = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	if ( ! is_wp_error( $all ) ) {
		foreach ( $all as $term ) {
			$terms[ (int) $term->term_id ] = array(
				'name'   => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				'slug'   => $term->slug,
				'parent' => (int) $term->parent,
				'n'      => isset( $posts[ (int) $term->term_id ] ) ? count( $posts[ (int) $term->term_id ] ) : 0,
			);
		}
	}
	$map = array( 'terms' => $terms, 'posts' => $posts );
	set_transient( 'bomt_catmap', $map, DAY_IN_SECONDS );
	return $map;
}

/** A post ID for a subtopic entry: a post ID or a post's web address. 0 if not a published post. */
function bomt_entry_to_post( $entry ) {
	$entry = trim( (string) $entry );
	$id    = ctype_digit( $entry ) ? (int) $entry : (int) url_to_postid( esc_url_raw( $entry ) );
	$p     = $id ? get_post( $id ) : null;
	return ( $p && 'post' === $p->post_type && 'publish' === $p->post_status ) ? (int) $id : 0;
}

/**
 * The outline with categories matched and posts counted. Each heading carries
 * the post IDs it holds; groups and top categories carry their counts.
 */
function bomt_structure() {
	$text   = bomt_outline_text();
	$hash   = md5( $text );
	$cached = get_transient( 'bomt_struct' );
	if ( is_array( $cached ) && isset( $cached['hash'] ) && $cached['hash'] === $hash ) {
		return $cached;
	}
	$map    = bomt_category_map();
	$byname = array();
	foreach ( $map['terms'] as $id => $t ) {
		$byname[ bomt_norm( $t['name'] ) ] = $id;
		$byname[ bomt_norm( $t['slug'] ) ] = isset( $byname[ bomt_norm( $t['slug'] ) ] ) ? $byname[ bomt_norm( $t['slug'] ) ] : $id;
	}
	$parsed  = bomt_parse_outline( $text );
	$unknown = array();
	$used    = array();
	$missing = array();
	$resolve = function ( $names ) use ( $byname, $map, &$unknown, &$used ) {
		$out = array();
		foreach ( $names as $nm ) {
			$k = bomt_norm( $nm );
			if ( ! isset( $byname[ $k ] ) ) {
				$unknown[ $nm ] = true;
				continue;
			}
			$id          = $byname[ $k ];
			$used[ $id ] = true;
			$out[]       = array(
				'id'   => $id,
				'name' => $map['terms'][ $id ]['name'],
				'ids'  => isset( $map['posts'][ $id ] ) ? $map['posts'][ $id ] : array(),
			);
		}
		return $out;
	};
	$tops     = array();
	$placed   = array();
	$where    = array();
	foreach ( $parsed['tops'] as $ti => $top ) {
		$tset   = array();
		$groups = array();
		foreach ( $top['groups'] as $gi => $grp ) {
			$gset  = array();
			$heads = array();
			foreach ( $grp['heads'] as $hi => $head ) {
				$cats = $resolve( $head['cats'] );
				$opp  = $resolve( $head['opp'] );
				$subs = array();
				foreach ( $head['subs'] as $sub ) {
					$ids = array();
					foreach ( $sub['posts'] as $entry ) {
						$pid = bomt_entry_to_post( $entry );
						if ( $pid ) {
							$ids[ $pid ] = true;
						} else {
							$missing[] = $entry;
						}
					}
					$subs[] = array( 'name' => $sub['name'], 'ids' => array_keys( $ids ), 'desc' => $sub['desc'] );
				}
				$hset = array();
				foreach ( array_merge( $cats, $opp, $subs ) as $part ) {
					foreach ( $part['ids'] as $pid ) {
						$hset[ $pid ] = true;
					}
				}
				$key = $ti . '-' . $gi . '-' . $hi;
				foreach ( array_keys( $hset ) as $pid ) {
					$where[ $pid ][] = $key;
					$gset[ $pid ]    = true;
				}
				$heads[] = array(
					'key'  => $key,
					'name' => $head['name'],
					'cats' => $cats,
					'opp'  => $opp,
					'subs' => $subs,
					'desc' => $head['desc'],
					'n'    => count( $hset ),
				);
			}
			foreach ( array_keys( $gset ) as $pid ) {
				$tset[ $pid ] = true;
			}
			$groups[] = array( 'name' => $grp['name'], 'own' => $grp['own'], 'desc' => $grp['desc'], 'heads' => $heads, 'n' => count( $gset ) );
		}
		foreach ( array_keys( $tset ) as $pid ) {
			$placed[ $pid ] = true;
		}
		$tops[] = array( 'name' => $top['name'], 'desc' => $top['desc'], 'groups' => $groups, 'n' => count( $tset ) );
	}
	$struct = array(
		'hash'    => $hash,
		'tops'    => $tops,
		'placed'  => count( $placed ),
		'where'   => $where,
		'used'    => array_keys( $used ),
		'unknown' => array_keys( $unknown ),
		'missing' => $missing,
		'errors'  => $parsed['errors'],
	);
	set_transient( 'bomt_struct', $struct, DAY_IN_SECONDS );
	return $struct;
}

/** The heading with this key ("top-group-heading"), or null. */
function bomt_find_heading( $struct, $key ) {
	if ( ! preg_match( '/^(\d+)-(\d+)-(\d+)$/', (string) $key, $m ) ) {
		return null;
	}
	$t = (int) $m[1];
	$g = (int) $m[2];
	$h = (int) $m[3];
	return isset( $struct['tops'][ $t ]['groups'][ $g ]['heads'][ $h ] ) ? $struct['tops'][ $t ]['groups'][ $g ]['heads'][ $h ] : null;
}

/** Title, address, date and one-sentence summary for each post, newest first. */
function bomt_post_rows( $ids ) {
	$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return array();
	}
	_prime_post_caches( $ids, false, true );
	$rows = array();
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p || 'publish' !== $p->post_status ) {
			continue;
		}
		$rows[] = array(
			't' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'u' => get_permalink( $p ),
			'd' => get_the_date( 'Y-m-d', $p ),
			's' => (string) get_post_meta( $id, '_bpv_summary', true ),
		);
	}
	usort( $rows, function ( $a, $b ) {
		return strcmp( $b['d'], $a['d'] );
	} );
	return $rows;
}

/** One heading's posts in sections: subtopics first, then each category; opposites marked. */
function bomt_heading_sections( $head ) {
	$taken    = array();
	$sections = array();
	foreach ( $head['subs'] as $sub ) {
		foreach ( $sub['ids'] as $pid ) {
			$taken[ $pid ] = true;
		}
		$sections[] = array( 'name' => $sub['name'], 'kind' => 'sub', 'desc' => $sub['desc'], 'posts' => bomt_post_rows( $sub['ids'] ) );
	}
	$single = 1 === count( $head['cats'] ) + count( $head['opp'] ) && ! $head['subs'];
	foreach ( array( 'cats' => 'cat', 'opp' => 'opp' ) as $field => $kind ) {
		foreach ( $head[ $field ] as $cat ) {
			$ids = array();
			foreach ( $cat['ids'] as $pid ) {
				if ( ! isset( $taken[ $pid ] ) ) {
					$ids[] = $pid;
				}
			}
			if ( ! $ids ) {
				continue;
			}
			$sections[] = array( 'name' => $single ? '' : $cat['name'], 'kind' => $kind, 'posts' => bomt_post_rows( $ids ) );
		}
	}
	return $sections;
}

/** Published posts whose titles contain the words searched for, with the topic headings that hold them (none for a post in no topic). */
function bomt_search( $q ) {
	$q = trim( wp_strip_all_tags( (string) $q ) );
	if ( strlen( $q ) < 2 ) {
		return array();
	}
	$struct = bomt_structure();
	$heads  = array();
	foreach ( $struct['tops'] as $top ) {
		foreach ( $top['groups'] as $grp ) {
			foreach ( $grp['heads'] as $head ) {
				$heads[ $head['key'] ] = $head['name'];
			}
		}
	}
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $q ) . '%';
	$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_title LIKE %s ORDER BY post_date DESC LIMIT 400", $like ) );
	$out  = array();
	foreach ( $ids as $id ) {
		$id  = (int) $id;
		$row = bomt_post_rows( array( $id ) );
		if ( ! $row ) {
			continue;
		}
		$row      = $row[0];
		$row['w'] = array();
		foreach ( ( isset( $struct['where'][ $id ] ) ? $struct['where'][ $id ] : array() ) as $key ) {
			$row['w'][] = array( 'k' => $key, 'n' => $heads[ $key ] );
		}
		$out[] = $row;
		if ( count( $out ) >= 60 ) {
			break;
		}
	}
	return $out;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'bom-topics/v2', '/heading', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'k' => array( 'type' => 'string', 'required' => true ) ),
		'callback'            => function ( $req ) {
			$head = bomt_find_heading( bomt_structure(), (string) $req['k'] );
			if ( ! $head ) {
				return new WP_Error( 'bomt_no_heading', 'That topic was not found. Reload the page.', array( 'status' => 404 ) );
			}
			return rest_ensure_response( array( 'name' => $head['name'], 'sections' => bomt_heading_sections( $head ) ) );
		},
	) );
	register_rest_route( 'bom-topics/v2', '/search', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'q' => array( 'type' => 'string', 'required' => true ) ),
		'callback'            => function ( $req ) {
			return rest_ensure_response( bomt_search( (string) $req['q'] ) );
		},
	) );
} );
