<?php
/**
 * The Topic groups taxonomy: "Doctrines" and "Practical" at the top, one group per
 * lesson or practical topic under them. Each group keeps its lesson number, unit,
 * order and main insights as term fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_taxonomy( 'topic_group', 'post', array(
		'labels'            => array(
			'name'          => 'Topic groups',
			'singular_name' => 'Topic group',
			'menu_name'     => 'Topic groups',
			'all_items'     => 'All topic groups',
			'edit_item'     => 'Edit topic group',
			'add_new_item'  => 'Add topic group',
			'parent_item'   => 'Parent (Doctrines or Practical)',
			'search_items'  => 'Search topic groups',
		),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
} );

/** The fields kept on each group. */
function bomt_term_fields() {
	return array(
		'bomt_number' => 'Lesson number (leave empty for practical groups)',
		'bomt_unit'   => 'Unit (for example "2 The Great Plan of Redemption")',
		'bomt_order'  => 'Order on the page (smaller comes first)',
	);
}

/** Insights: an ordered list of [insight post ID, [post IDs shown under it]]. */
function bomt_get_insights( $term_id ) {
	$raw = get_term_meta( $term_id, 'bomt_insights', true );
	$val = is_string( $raw ) ? json_decode( $raw, true ) : null;
	return is_array( $val ) ? $val : array();
}

function bomt_set_insights( $term_id, $list ) {
	update_term_meta( $term_id, 'bomt_insights', wp_json_encode( array_values( $list ) ) );
}

/** Reads a post ID from a line holding an ID or a post URL. */
function bomt_line_to_post( $line ) {
	$line = trim( $line );
	if ( '' === $line ) {
		return 0;
	}
	if ( ctype_digit( $line ) ) {
		return get_post( (int) $line ) ? (int) $line : 0;
	}
	return (int) url_to_postid( $line );
}

function bomt_render_term_fields( $term = null ) {
	$is_edit = is_object( $term );
	foreach ( bomt_term_fields() as $key => $label ) {
		$value = $is_edit ? get_term_meta( $term->term_id, $key, true ) : '';
		if ( $is_edit ) {
			printf( '<tr class="form-field"><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" name="%1$s" id="%1$s" value="%3$s"></td></tr>', esc_attr( $key ), esc_html( $label ), esc_attr( $value ) );
		} else {
			printf( '<div class="form-field"><label for="%1$s">%2$s</label><input type="text" name="%1$s" id="%1$s" value=""></div>', esc_attr( $key ), esc_html( $label ) );
		}
	}
	$lines = '';
	$names = '';
	if ( $is_edit ) {
		foreach ( bomt_get_insights( $term->term_id ) as $row ) {
			$pid    = (int) $row[0];
			$lines .= $pid . "\n";
			$sum    = get_post_meta( $pid, '_bpv_summary', true );
			$names .= '<li>' . esc_html( get_the_title( $pid ) ) . ( $sum ? ': <em>' . esc_html( $sum ) . '</em>' : '' ) . '</li>';
		}
	}
	$help = 'One post per line, as a post ID or the post\'s web address, in the order to show them. Each post\'s one-sentence summary becomes an insight heading, with its related posts under it. Posts in this group that sit under no insight show under "More posts".';
	if ( $is_edit ) {
		printf( '<tr class="form-field"><th scope="row"><label for="bomt_insights">Main insights</label></th><td><textarea name="bomt_insights" id="bomt_insights" rows="6">%s</textarea><p class="description">%s</p>%s</td></tr>', esc_textarea( trim( $lines ) ), esc_html( $help ), $names ? '<ol>' . $names . '</ol>' : '' );
	} else {
		printf( '<div class="form-field"><label for="bomt_insights">Main insights</label><textarea name="bomt_insights" id="bomt_insights" rows="6"></textarea><p>%s</p></div>', esc_html( $help ) );
	}
	wp_nonce_field( 'bomt_term', 'bomt_term_nonce' );
}
add_action( 'topic_group_add_form_fields', function () {
	bomt_render_term_fields();
} );
add_action( 'topic_group_edit_form_fields', function ( $term ) {
	bomt_render_term_fields( $term );
} );

function bomt_save_term_fields( $term_id ) {
	if ( ! isset( $_POST['bomt_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bomt_term_nonce'] ) ), 'bomt_term' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	foreach ( array_keys( bomt_term_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_term_meta( $term_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	if ( isset( $_POST['bomt_insights'] ) ) {
		$old  = array();
		foreach ( bomt_get_insights( $term_id ) as $row ) {
			$old[ (int) $row[0] ] = isset( $row[1] ) ? $row[1] : array();
		}
		$new  = array();
		$text = sanitize_textarea_field( wp_unslash( $_POST['bomt_insights'] ) );
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$pid = bomt_line_to_post( $line );
			if ( $pid ) {
				$new[] = array( $pid, isset( $old[ $pid ] ) ? $old[ $pid ] : array() );
			}
		}
		bomt_set_insights( $term_id, $new );
	}
	bomt_clear_cache();
}
add_action( 'created_topic_group', 'bomt_save_term_fields' );
add_action( 'edited_topic_group', 'bomt_save_term_fields' );
