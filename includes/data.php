<?php
/**
 * Builds the data the Topics page reads: the groups in order, and for every post in
 * them its title, link, one-sentence summary and scripture references. Served by
 * a REST route and cached until a post or group changes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bomt_clear_cache() {
	delete_transient( 'bomt_data_' . BOMT_VERSION );
}
add_action( 'save_post_post', 'bomt_clear_cache' );
add_action( 'deleted_post', 'bomt_clear_cache' );
add_action( 'set_object_terms', 'bomt_clear_cache' );
add_action( 'delete_topic_group', 'bomt_clear_cache' );

/** First reference in a "Book 1:2; Book 3:4" list. */
function bomt_first_ref( $refs ) {
	foreach ( explode( ';', (string) $refs ) as $r ) {
		$r = trim( $r, " \t()" );
		if ( '' !== $r ) {
			return $r;
		}
	}
	return '';
}

function bomt_build_data() {
	$cached = get_transient( 'bomt_data_' . BOMT_VERSION );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$parents = array();
	foreach ( array( 'doctrines', 'practical' ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'topic_group' );
		if ( $t ) {
			$parents[ $t->term_id ] = $slug;
		}
	}
	$terms  = get_terms( array( 'taxonomy' => 'topic_group', 'hide_empty' => false ) );
	$groups = array();
	$all    = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( ! isset( $parents[ $term->parent ] ) ) {
				continue;
			}
			$ids = get_posts( array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => 'topic_group', 'field' => 'term_id', 'terms' => $term->term_id, 'include_children' => false ) ),
			) );
			$ids  = array_map( 'intval', $ids );
			$set  = array_flip( $ids );
			$ins  = array();
			foreach ( bomt_get_insights( $term->term_id ) as $row ) {
				$pid = (int) $row[0];
				if ( ! isset( $set[ $pid ] ) ) {
					continue;
				}
				$members = array();
				foreach ( (array) ( isset( $row[1] ) ? $row[1] : array() ) as $m ) {
					if ( isset( $set[ (int) $m ] ) ) {
						$members[] = (int) $m;
					}
				}
				if ( ! in_array( $pid, $members, true ) ) {
					$members[] = $pid;
				}
				$ins[] = array( 'q' => $pid, 'm' => $members );
			}
			$groups[] = array(
				'slug'   => $term->slug,
				'name'   => $term->name,
				'kind'   => $parents[ $term->parent ],
				'number' => (int) get_term_meta( $term->term_id, 'bomt_number', true ),
				'unit'   => (string) get_term_meta( $term->term_id, 'bomt_unit', true ),
				'order'  => (float) get_term_meta( $term->term_id, 'bomt_order', true ),
				'ids'    => $ids,
				'ins'    => $ins,
			);
			foreach ( $ids as $id ) {
				$all[ $id ] = true;
			}
		}
	}
	usort( $groups, function ( $a, $b ) {
		if ( $a['kind'] !== $b['kind'] ) {
			return 'doctrines' === $a['kind'] ? -1 : 1;
		}
		return $a['order'] <=> $b['order'];
	} );
	$posts = array();
	if ( $all ) {
		_prime_post_caches( array_keys( $all ), false, true );
	}
	foreach ( array_keys( $all ) as $id ) {
		$refs = (string) get_post_meta( $id, '_bpv_refs', true );
		$main = (string) get_post_meta( $id, '_bpv_main', true );
		$posts[ $id ] = array(
			't' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'u' => get_permalink( $id ),
			's' => (string) get_post_meta( $id, '_bpv_summary', true ),
			'r' => bomt_first_ref( '' !== $main ? $main : $refs ),
			'R' => $refs,
			'y' => get_the_date( 'Y', $id ),
		);
	}
	$data = array( 'groups' => $groups, 'posts' => $posts );
	set_transient( 'bomt_data_' . BOMT_VERSION, $data, 12 * HOUR_IN_SECONDS );
	return $data;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'bom-topics/v1', '/browser', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			return rest_ensure_response( bomt_build_data() );
		},
	) );
} );
