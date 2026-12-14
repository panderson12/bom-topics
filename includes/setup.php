<?php
/**
 * Tools > Topic groups setup: creates the groups from data/groups.json and puts
 * each listed post in its groups. Running it again adds what is missing and
 * leaves your changes alone, unless "Replace" is ticked.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Topic groups setup', 'Topic groups setup', 'manage_options', 'bomt-setup', 'bomt_setup_page' );
} );

function bomt_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Topic groups setup</h1>';
	if ( isset( $_POST['bomt_setup_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bomt_setup_nonce'] ) ), 'bomt_setup' ) ) {
		bomt_run_setup( ! empty( $_POST['bomt_replace'] ) );
	}
	$count = wp_count_terms( array( 'taxonomy' => 'topic_group', 'hide_empty' => false ) );
	printf( '<p>Topic groups on the site right now: <strong>%d</strong>.</p>', is_wp_error( $count ) ? 0 : (int) $count );
	echo '<p>Creates the 28 lesson groups under Doctrines and the practical groups under Practical, with their main insights, and puts each post in its groups. Posts that are already in a group keep it. You can change any post\'s groups later in the post editor, and any group\'s insights under Posts, Topic groups.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'bomt_setup', 'bomt_setup_nonce' );
	echo '<p><label><input type="checkbox" name="bomt_replace" value="1"> Replace the lesson numbers, units, order and main insights of groups that already exist</label></p>';
	submit_button( 'Set up topic groups' );
	echo '</form></div>';
}

/** The post a listed ID stands for on this site: the ID itself, or the post at its old address. */
function bomt_resolve_post( $id, $urls ) {
	$post = get_post( (int) $id );
	if ( $post && 'post' === $post->post_type ) {
		return (int) $id;
	}
	$key = (string) $id;
	if ( isset( $urls[ $key ] ) ) {
		return (int) url_to_postid( $urls[ $key ] );
	}
	return 0;
}

function bomt_ensure_term( $name, $slug, $parent = 0 ) {
	$t = get_term_by( 'slug', $slug, 'topic_group' );
	if ( $t ) {
		return array( (int) $t->term_id, false );
	}
	$r = wp_insert_term( $name, 'topic_group', array( 'slug' => $slug, 'parent' => $parent ) );
	return is_wp_error( $r ) ? array( 0, false ) : array( (int) $r['term_id'], true );
}

function bomt_run_setup( $replace ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	$file = BOMT_DIR . '/data/groups.json';
	$data = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	if ( ! is_array( $data ) || empty( $data['groups'] ) ) {
		echo '<div class="notice notice-error"><p>The groups file in the plugin could not be read.</p></div>';
		return;
	}
	$urls    = isset( $data['urls'] ) ? $data['urls'] : array();
	$parents = array(
		'doctrines' => bomt_ensure_term( 'Doctrines', 'doctrines' )[0],
		'practical' => bomt_ensure_term( 'Practical', 'practical' )[0],
	);
	wp_defer_term_counting( true );
	$made = 0;
	$assigned = 0;
	$missing = array();
	$map = array();
	foreach ( $data['groups'] as $g ) {
		list( $tid, $new ) = bomt_ensure_term( $g['name'], $g['slug'], $parents[ $g['parent'] ] );
		if ( ! $tid ) {
			continue;
		}
		$made += $new ? 1 : 0;
		if ( $new || $replace ) {
			update_term_meta( $tid, 'bomt_number', $g['number'] ? (string) $g['number'] : '' );
			update_term_meta( $tid, 'bomt_unit', (string) $g['unit'] );
			update_term_meta( $tid, 'bomt_order', (string) $g['order'] );
		}
		foreach ( $g['posts'] as $id ) {
			if ( ! isset( $map[ $id ] ) ) {
				$map[ $id ] = bomt_resolve_post( $id, $urls );
			}
			if ( ! $map[ $id ] ) {
				$missing[ $id ] = true;
				continue;
			}
			$r = wp_set_object_terms( $map[ $id ], $tid, 'topic_group', true );
			if ( ! is_wp_error( $r ) ) {
				$assigned++;
			}
		}
		if ( $new || $replace || ! bomt_get_insights( $tid ) ) {
			$list = array();
			foreach ( $g['insights'] as $row ) {
				$q = isset( $map[ $row[0] ] ) ? $map[ $row[0] ] : bomt_resolve_post( $row[0], $urls );
				if ( ! $q ) {
					continue;
				}
				$members = array();
				foreach ( $row[1] as $m ) {
					if ( ! empty( $map[ $m ] ) ) {
						$members[] = $map[ $m ];
					}
				}
				$list[] = array( $q, $members );
			}
			bomt_set_insights( $tid, $list );
		}
	}
	wp_defer_term_counting( false );
	bomt_clear_cache();
	printf( '<div class="notice notice-success"><p>Groups created: %d. Group placements made: %d. Posts not found on this site: %d.</p></div>', (int) $made, (int) $assigned, count( $missing ) );
	if ( $missing ) {
		echo '<p>Listed posts that were not found (by ID, then by their old address):</p><ul>';
		foreach ( array_slice( array_keys( $missing ), 0, 50 ) as $id ) {
			$u = isset( $urls[ (string) $id ] ) ? $urls[ (string) $id ] : '';
			printf( '<li>%d %s</li>', (int) $id, esc_html( $u ) );
		}
		echo '</ul>';
	}
}
