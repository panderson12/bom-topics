<?php
/**
 * Reads which posts carry which categories and applies the outline: counts for
 * every level, each topic's posts, and the address part (slug) of each top
 * category and topic. Results are cached until a post, a category or the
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
		"SELECT tr.object_id AS p, tt.term_id AS t, po.post_date AS d
		 FROM {$wpdb->term_relationships} tr
		 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		 INNER JOIN {$wpdb->posts} po ON po.ID = tr.object_id
		 WHERE tt.taxonomy = 'category' AND po.post_type = 'post' AND po.post_status = 'publish'",
		ARRAY_A
	);
	$posts = array();
	$dates = array();
	foreach ( (array) $rows as $r ) {
		$posts[ (int) $r['t'] ][] = (int) $r['p'];
		$dates[ (int) $r['p'] ]   = $r['d'];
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
	$map = array( 'terms' => $terms, 'posts' => $posts, 'dates' => $dates );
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
	$hash   = md5( BOMT_VERSION . "\n" . $text );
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
	$slugs   = bomt_slugs( $parsed );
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
					$gset[ $pid ] = true;
				}
				$heads[] = array(
					'key'  => $key,
					'slug' => $slugs['heads'][ $ti ][ $gi ][ $hi ],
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
		$tops[] = array( 'name' => $top['name'], 'slug' => $slugs['tops'][ $ti ], 'desc' => $top['desc'], 'groups' => $groups, 'n' => count( $tset ), 'flat' => 1 === count( $groups ) && empty( $groups[0]['own'] ) );
	}
	$struct = array(
		'hash'    => $hash,
		'tops'    => $tops,
		'placed'  => count( $placed ),
		'used'    => array_keys( $used ),
		'unknown' => array_keys( $unknown ),
		'missing' => $missing,
		'errors'  => $parsed['errors'],
		'clashes' => $slugs['clashes'],
	);
	set_transient( 'bomt_struct', $struct, DAY_IN_SECONDS );
	return $struct;
}

/**
 * Address parts for the outline: each top category and each topic gets a slug
 * made from its name, so reordering the outline never changes an address. Two
 * topics with the same name in one top category both take their group's name
 * in front ("god-names", "plan-of-salvation-names"). Returns the slugs and any
 * names that still clash.
 */
function bomt_slugs( $parsed ) {
	$out     = array( 'tops' => array(), 'heads' => array(), 'clashes' => array() );
	$seen    = array();
	foreach ( $parsed['tops'] as $ti => $top ) {
		$slug = sanitize_title( $top['name'] );
		if ( '' === $slug ) {
			$slug = 'topics-' . ( $ti + 1 );
		}
		if ( isset( $seen[ $slug ] ) ) {
			$out['clashes'][] = $top['name'];
			$slug .= '-' . ( $ti + 1 );
		}
		$seen[ $slug ]       = true;
		$out['tops'][ $ti ] = $slug;
		$count = array();
		foreach ( $top['groups'] as $grp ) {
			foreach ( $grp['heads'] as $head ) {
				$s = sanitize_title( $head['name'] );
				$count[ $s ] = isset( $count[ $s ] ) ? $count[ $s ] + 1 : 1;
			}
		}
		$taken = array();
		foreach ( $top['groups'] as $gi => $grp ) {
			foreach ( $grp['heads'] as $hi => $head ) {
				$s = sanitize_title( $head['name'] );
				if ( '' === $s ) {
					$s = 'topic';
				}
				if ( $count[ sanitize_title( $head['name'] ) ] > 1 ) {
					$s = sanitize_title( $grp['name'] . ' ' . $head['name'] );
				}
				if ( isset( $taken[ $s ] ) ) {
					$out['clashes'][] = $top['name'] . ' › ' . $head['name'];
					$s .= '-' . ( $gi + 1 ) . '-' . ( $hi + 1 );
				}
				$taken[ $s ] = true;
				$out['heads'][ $ti ][ $gi ][ $hi ] = $s;
			}
		}
	}
	return $out;
}

/** [ top index, top ] for a top category slug, or null. */
function bomt_find_top( $struct, $slug ) {
	foreach ( $struct['tops'] as $i => $top ) {
		if ( $top['slug'] === $slug && $top['n'] ) {
			return array( $i, $top );
		}
	}
	return null;
}

/** [ group index, heading index, heading ] for a topic slug within a top category, or null. */
function bomt_find_topic( $top, $slug ) {
	foreach ( $top['groups'] as $gi => $grp ) {
		foreach ( $grp['heads'] as $hi => $head ) {
			if ( $head['slug'] === $slug && $head['n'] ) {
				return array( $gi, $hi, $head );
			}
		}
	}
	return null;
}

/** Post IDs, newest first, by the dates kept with the category map. */
function bomt_newest_first( $ids ) {
	$dates = bomt_category_map()['dates'];
	$ids   = array_values( array_unique( array_map( 'intval', $ids ) ) );
	usort( $ids, function ( $a, $b ) use ( $dates ) {
		$da = isset( $dates[ $a ] ) ? $dates[ $a ] : '';
		$db = isset( $dates[ $b ] ) ? $dates[ $b ] : '';
		return $da === $db ? $b - $a : strcmp( $db, $da );
	} );
	return $ids;
}

/**
 * A post's one-sentence summary: the post's own One-sentence summary field first; where that is
 * empty, the one in the Passage viewer box. The passage viewer plugin picks them the same way.
 */
function bomt_summary( $id ) {
	foreach ( array( 'one_sentence_summary', '_bpv_summary' ) as $key ) {
		$value = get_post_meta( $id, $key, true );
		$value = is_string( $value ) ? trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $value ) ) ) : '';
		if ( '' !== $value ) {
			return $value;
		}
	}
	return '';
}

/** Title, address, date and one-sentence summary for each post, in the order given. */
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
			's' => bomt_summary( $id ),
		);
	}
	return $rows;
}

/**
 * One topic's posts in sections: subtopics first, then each category, then the
 * opposites. Each section: name, kind (sub, cat or opp), desc, and its post IDs
 * newest first. Posts placed in a subtopic leave the category lists.
 */
function bomt_topic_sections( $head ) {
	$taken    = array();
	$sections = array();
	foreach ( $head['subs'] as $sub ) {
		foreach ( $sub['ids'] as $pid ) {
			$taken[ $pid ] = true;
		}
		if ( $sub['ids'] ) {
			$sections[] = array( 'name' => $sub['name'], 'kind' => 'sub', 'desc' => $sub['desc'], 'ids' => bomt_newest_first( $sub['ids'] ) );
		}
	}
	foreach ( array( 'cats' => 'cat', 'opp' => 'opp' ) as $field => $kind ) {
		foreach ( $head[ $field ] as $cat ) {
			$ids = array();
			foreach ( $cat['ids'] as $pid ) {
				if ( ! isset( $taken[ $pid ] ) ) {
					$ids[] = $pid;
				}
			}
			if ( $ids ) {
				$sections[] = array( 'name' => $cat['name'], 'kind' => $kind, 'desc' => '', 'ids' => bomt_newest_first( $ids ) );
			}
		}
	}
	return $sections;
}
